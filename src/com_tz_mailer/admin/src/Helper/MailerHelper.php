<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Queue building, rendering and sending logic shared by the admin, the cron endpoint and the CLI command.
 */
final class MailerHelper
{
    public const QUEUE_PENDING = 0;
    public const QUEUE_SENT    = 1;
    public const QUEUE_FAILED  = 2;

    public const SUBSCRIBER_PENDING      = 0;
    public const SUBSCRIBER_ACTIVE       = 1;
    public const SUBSCRIBER_UNSUBSCRIBED = -1;

    public static function params(): Registry
    {
        return ComponentHelper::getParams('com_tz_mailer');
    }

    public static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * Builds the recipient list of a draft campaign and puts it into the sending queue.
     *
     * @return  int  Number of queued recipients
     *
     * @throws  \RuntimeException
     */
    public static function queueCampaign(int $campaignId): int
    {
        $db       = self::db();
        $campaign = self::loadRow('#__tz_mailer_campaigns', $campaignId);

        if (!$campaign) {
            throw new \RuntimeException(Text::_('COM_TZ_MAILER_ERROR_CAMPAIGN_NOT_FOUND'));
        }

        if ($campaign->status !== 'draft') {
            throw new \RuntimeException(Text::sprintf('COM_TZ_MAILER_ERROR_CAMPAIGN_NOT_DRAFT', $campaign->title));
        }

        $template = self::loadRow('#__tz_mailer_templates', (int) $campaign->template_id);

        if (!$template) {
            throw new \RuntimeException(Text::sprintf('COM_TZ_MAILER_ERROR_TEMPLATE_MISSING', $campaign->title));
        }

        $subject = trim((string) $campaign->subject) !== '' ? $campaign->subject : $template->subject;

        if (trim((string) $subject) === '' || trim(strip_tags((string) $template->body)) === '') {
            throw new \RuntimeException(Text::sprintf('COM_TZ_MAILER_ERROR_TEMPLATE_EMPTY', $template->title));
        }

        $recipients = self::collectRecipients($campaign);

        if (!$recipients) {
            throw new \RuntimeException(Text::sprintf('COM_TZ_MAILER_ERROR_NO_RECIPIENTS', $campaign->title));
        }

        $now = Factory::getDate()->toSql();

        $db->transactionStart();

        try {
            // Remove any leftovers of an earlier attempt.
            $delete = $db->getQuery(true)
                ->delete($db->quoteName('#__tz_mailer_queue'))
                ->where($db->quoteName('campaign_id') . ' = :cid')
                ->bind(':cid', $campaignId, ParameterType::INTEGER);
            $db->setQuery($delete)->execute();

            foreach (array_chunk($recipients, 500) as $chunk) {
                $insert = $db->getQuery(true)
                    ->insert($db->quoteName('#__tz_mailer_queue'))
                    ->columns($db->quoteName(['campaign_id', 'email', 'name', 'user_id', 'subscriber_id', 'status', 'created']));

                foreach ($chunk as $r) {
                    $insert->values(implode(',', [
                        $campaignId,
                        $db->quote($r['email']),
                        $db->quote(mb_substr($r['name'], 0, 255)),
                        (int) $r['user_id'],
                        (int) $r['subscriber_id'],
                        self::QUEUE_PENDING,
                        $db->quote($now),
                    ]));
                }

                $db->setQuery($insert)->execute();
            }

            $update = $db->getQuery(true)
                ->update($db->quoteName('#__tz_mailer_campaigns'))
                ->set([
                    $db->quoteName('status') . ' = ' . $db->quote('queued'),
                    $db->quoteName('mail_subject') . ' = ' . $db->quote($subject),
                    $db->quoteName('mail_body') . ' = ' . $db->quote($template->body),
                    $db->quoteName('base_url') . ' = ' . $db->quote(rtrim(Uri::root(), '/') . '/'),
                    $db->quoteName('total') . ' = ' . \count($recipients),
                    $db->quoteName('sent') . ' = 0',
                    $db->quoteName('failed') . ' = 0',
                    $db->quoteName('queued_at') . ' = ' . $db->quote($now),
                    $db->quoteName('completed_at') . ' = NULL',
                ])
                ->where($db->quoteName('id') . ' = ' . $campaignId);
            $db->setQuery($update)->execute();

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw new \RuntimeException($e->getMessage(), 0, $e);
        }

        return \count($recipients);
    }

    /**
     * Returns the unique list of recipients for a campaign, without unsubscribed addresses.
     *
     * @return  array<int, array{email: string, name: string, user_id: int, subscriber_id: int}>
     */
    public static function collectRecipients(object $campaign): array
    {
        $db     = self::db();
        $groups = array_filter(array_map('intval', (array) json_decode((string) $campaign->usergroups, true)));
        $list   = [];

        if ($groups) {
            // A selected group also covers its child groups (Registered includes Author, Editor...).
            $sub = $db->getQuery(true)
                ->select('DISTINCT ' . $db->quoteName('c.id'))
                ->from($db->quoteName('#__usergroups', 'p'))
                ->join('INNER', $db->quoteName('#__usergroups', 'c'), $db->quoteName('c.lft') . ' >= ' . $db->quoteName('p.lft') . ' AND ' . $db->quoteName('c.rgt') . ' <= ' . $db->quoteName('p.rgt'))
                ->whereIn($db->quoteName('p.id'), $groups);
            $groups = array_map('intval', $db->setQuery($sub)->loadColumn()) ?: $groups;

            $query = $db->getQuery(true)
                ->select('DISTINCT ' . implode(', ', $db->quoteName(['u.id', 'u.name', 'u.email'])))
                ->from($db->quoteName('#__users', 'u'))
                ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm'), $db->quoteName('m.user_id') . ' = ' . $db->quoteName('u.id'))
                ->whereIn($db->quoteName('m.group_id'), $groups)
                ->where($db->quoteName('u.block') . ' = 0')
                ->where('(' . $db->quoteName('u.activation') . ' = ' . $db->quote('') . ' OR ' . $db->quoteName('u.activation') . ' = ' . $db->quote('0') . ')');

            foreach ($db->setQuery($query)->loadObjectList() as $user) {
                $list[] = ['email' => $user->email, 'name' => $user->name, 'user_id' => (int) $user->id, 'subscriber_id' => 0];
            }
        }

        if ((int) $campaign->include_subscribers === 1) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'name', 'email', 'user_id']))
                ->from($db->quoteName('#__tz_mailer_subscribers'))
                ->where($db->quoteName('state') . ' = ' . self::SUBSCRIBER_ACTIVE);

            foreach ($db->setQuery($query)->loadObjectList() as $sub) {
                $list[] = ['email' => $sub->email, 'name' => $sub->name, 'user_id' => (int) $sub->user_id, 'subscriber_id' => (int) $sub->id];
            }
        }

        $query = $db->getQuery(true)
            ->select('LOWER(' . $db->quoteName('email') . ')')
            ->from($db->quoteName('#__tz_mailer_subscribers'))
            ->where($db->quoteName('state') . ' = ' . self::SUBSCRIBER_UNSUBSCRIBED);
        $blocked = array_flip($db->setQuery($query)->loadColumn());

        $unique = [];

        foreach ($list as $r) {
            $key = strtolower(trim($r['email']));

            if ($key === '' || isset($unique[$key]) || isset($blocked[$key]) || !MailHelper::isEmailAddress($key)) {
                continue;
            }

            $r['email']   = $key;
            $unique[$key] = $r;
        }

        return array_values($unique);
    }

    /**
     * Sends the next batch of queued emails. Used by the cron URL and the CLI command.
     *
     * @return  array{locked: bool, processed: int, sent: int, failed: int, remaining: int}
     */
    public static function processQueue(?int $limit = null): array
    {
        $params = self::params();
        $limit  = $limit ?: max(1, (int) $params->get('batch_size', 50));
        $max    = max(1, (int) $params->get('max_attempts', 3));
        $delay  = max(0, (int) $params->get('send_delay', 0));
        $result = ['locked' => false, 'processed' => 0, 'sent' => 0, 'failed' => 0, 'remaining' => 0];

        $tmp      = (string) Factory::getApplication()->get('tmp_path', sys_get_temp_dir());
        $lockFile = (is_dir($tmp) && is_writable($tmp) ? $tmp : sys_get_temp_dir()) . '/tz_mailer_cron.lock';
        $lock     = @fopen($lockFile, 'c');

        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            $result['locked'] = true;

            return $result;
        }

        @set_time_limit(0);
        ignore_user_abort(true);

        try {
            $db    = self::db();
            $query = $db->getQuery(true)
                ->select([
                    $db->quoteName('q') . '.*',
                    $db->quoteName('c.mail_subject'),
                    $db->quoteName('c.mail_body'),
                    $db->quoteName('c.base_url'),
                    $db->quoteName('u.username'),
                    $db->quoteName('s.state', 'subscriber_state'),
                ])
                ->from($db->quoteName('#__tz_mailer_queue', 'q'))
                ->join('INNER', $db->quoteName('#__tz_mailer_campaigns', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('q.campaign_id'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('q.user_id'))
                ->join('LEFT', $db->quoteName('#__tz_mailer_subscribers', 's'), $db->quoteName('s.email') . ' = ' . $db->quoteName('q.email'))
                ->where($db->quoteName('q.status') . ' = ' . self::QUEUE_PENDING)
                ->whereIn($db->quoteName('c.status'), ['queued', 'sending'], ParameterType::STRING)
                ->order($db->quoteName('q.id') . ' ASC');

            $rows      = $db->setQuery($query, 0, $limit)->loadObjectList();
            $campaigns = [];

            foreach ($rows as $row) {
                $campaigns[(int) $row->campaign_id] = true;
                $result['processed']++;

                if ($row->subscriber_state !== null && (int) $row->subscriber_state === self::SUBSCRIBER_UNSUBSCRIBED) {
                    self::markQueueItem((int) $row->id, self::QUEUE_FAILED, (int) $row->attempts, 'Unsubscribed');
                    $result['failed']++;
                    continue;
                }

                $vars = [
                    'name'     => $row->name !== '' ? $row->name : $row->email,
                    'email'    => $row->email,
                    'username' => (string) ($row->username ?? ''),
                ];

                $error = self::sendMail(
                    $row->email,
                    $vars['name'],
                    self::render((string) $row->mail_subject, $vars, $row->base_url, false),
                    self::render((string) $row->mail_body, $vars, $row->base_url, true),
                    self::unsubscribeUrl($row->email, $row->base_url)
                );

                $attempts = (int) $row->attempts + 1;

                if ($error === null) {
                    self::markQueueItem((int) $row->id, self::QUEUE_SENT, $attempts, '');
                    $result['sent']++;
                } else {
                    $status = $attempts >= $max ? self::QUEUE_FAILED : self::QUEUE_PENDING;
                    self::markQueueItem((int) $row->id, $status, $attempts, $error);

                    if ($status === self::QUEUE_FAILED) {
                        $result['failed']++;
                    }
                }

                if ($delay > 0) {
                    usleep($delay * 1000);
                }
            }

            foreach (array_keys($campaigns) as $cid) {
                self::refreshCampaign($cid);
            }

            $count = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__tz_mailer_queue', 'q'))
                ->join('INNER', $db->quoteName('#__tz_mailer_campaigns', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('q.campaign_id'))
                ->where($db->quoteName('q.status') . ' = ' . self::QUEUE_PENDING)
                ->whereIn($db->quoteName('c.status'), ['queued', 'sending'], ParameterType::STRING);
            $result['remaining'] = (int) $db->setQuery($count)->loadResult();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $result;
    }

    /**
     * Recalculates the counters of a campaign and closes it when nothing is left to send.
     */
    public static function refreshCampaign(int $campaignId): void
    {
        $db    = self::db();
        $query = $db->getQuery(true)
            ->select([$db->quoteName('status'), 'COUNT(*) AS ' . $db->quoteName('total')])
            ->from($db->quoteName('#__tz_mailer_queue'))
            ->where($db->quoteName('campaign_id') . ' = ' . $campaignId)
            ->group($db->quoteName('status'));
        $counts = $db->setQuery($query)->loadAssocList('status', 'total');

        $pending = (int) ($counts[self::QUEUE_PENDING] ?? 0);
        $sent    = (int) ($counts[self::QUEUE_SENT] ?? 0);
        $failed  = (int) ($counts[self::QUEUE_FAILED] ?? 0);

        $campaign = self::loadRow('#__tz_mailer_campaigns', $campaignId);

        if (!$campaign) {
            return;
        }

        $status = $campaign->status;

        if (\in_array($status, ['queued', 'sending'], true)) {
            $status = $pending === 0 ? 'completed' : 'sending';
        } elseif ($status === 'completed' && $pending > 0) {
            // Failed items were put back into the queue.
            $status = 'sending';
        }

        $update = $db->getQuery(true)
            ->update($db->quoteName('#__tz_mailer_campaigns'))
            ->set([
                $db->quoteName('sent') . ' = ' . $sent,
                $db->quoteName('failed') . ' = ' . $failed,
                $db->quoteName('status') . ' = ' . $db->quote($status),
            ])
            ->where($db->quoteName('id') . ' = ' . $campaignId);

        if ($status === 'completed' && $campaign->status !== 'completed') {
            $update->set($db->quoteName('completed_at') . ' = ' . $db->quote(Factory::getDate()->toSql()));
        }

        $db->setQuery($update)->execute();
    }

    /**
     * Sends one email with the Joomla mailer.
     *
     * @return  string|null  Error message, or null on success
     */
    public static function sendMail(string $email, string $name, string $subject, string $body, string $unsubscribeUrl = ''): ?string
    {
        try {
            $params = self::params();
            $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();

            $fromEmail = trim((string) $params->get('from_email', ''));

            if ($fromEmail !== '') {
                $fromName = trim((string) $params->get('from_name', '')) ?: (string) Factory::getApplication()->get('fromname');
                $mailer->setSender([$fromEmail, $fromName]);
            }

            $mailer->addRecipient($email, $name);
            $mailer->setSubject($subject);
            $mailer->isHtml(true);
            $mailer->setBody($body);

            if (property_exists($mailer, 'AltBody')) {
                $mailer->AltBody = self::htmlToText($body);
            }

            if ($unsubscribeUrl !== '' && method_exists($mailer, 'addCustomHeader')) {
                $mailer->addCustomHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>');
            }

            $sent = $mailer->send();

            return $sent === false ? 'The mailer returned false.' : null;
        } catch (\Throwable $e) {
            return mb_substr($e->getMessage() ?: \get_class($e), 0, 1000);
        }
    }

    /**
     * Replaces placeholders and makes relative links and image paths absolute.
     *
     * @param   array<string, string>  $vars
     */
    public static function render(string $text, array $vars, string $baseUrl, bool $html): string
    {
        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : Uri::root(), '/') . '/';
        $email   = $vars['email'] ?? '';
        $escape  = static fn (string $v): string => $html ? htmlspecialchars($v, ENT_QUOTES, 'UTF-8') : $v;

        $replace = [
            '{name}'             => $escape($vars['name'] ?? ''),
            '{email}'            => $escape($email),
            '{username}'         => $escape($vars['username'] ?? ''),
            '{site_name}'        => $escape((string) Factory::getApplication()->get('sitename')),
            '{site_url}'         => $escape($baseUrl),
            '{date}'             => $escape(Factory::getDate()->format('Y-m-d')),
            '{unsubscribe_link}' => $escape($email !== '' ? self::unsubscribeUrl($email, $baseUrl) : '#'),
        ];

        $text = strtr($text, $replace);

        if ($html) {
            $text = preg_replace_callback(
                '#\s(src|href|background)=(["\'])(?!https?:|mailto:|tel:|data:|\#|//|\{)([^"\']+)\2#i',
                static fn (array $m): string => ' ' . $m[1] . '=' . $m[2] . $baseUrl . ltrim($m[3], '/') . $m[2],
                $text
            );

            // Background images inside style attributes.
            $text = preg_replace_callback(
                '#\sstyle=(["\']).*?\1#is',
                static fn (array $style): string => preg_replace_callback(
                    '#url\((["\']?)(?!https?:|data:|\#|//|\{)([^"\')]+)\1\)#i',
                    static fn (array $m): string => 'url(' . $m[1] . $baseUrl . ltrim($m[2], '/') . $m[1] . ')',
                    $style[0]
                ),
                $text
            );
        }

        return $text;
    }

    public static function token(string $action, string $email): string
    {
        $secret = (string) Factory::getApplication()->get('secret');

        return hash_hmac('sha256', $action . '|' . strtolower(trim($email)), $secret . '|com_tz_mailer');
    }

    public static function checkToken(string $action, string $email, string $token): bool
    {
        return $token !== '' && hash_equals(self::token($action, $email), $token);
    }

    public static function unsubscribeUrl(string $email, string $baseUrl = ''): string
    {
        return self::actionUrl('unsubscribe', $email, $baseUrl);
    }

    public static function confirmUrl(string $email, string $baseUrl = ''): string
    {
        return self::actionUrl('confirm', $email, $baseUrl);
    }

    private static function actionUrl(string $action, string $email, string $baseUrl): string
    {
        $baseUrl = rtrim($baseUrl !== '' ? $baseUrl : Uri::root(), '/') . '/';

        return $baseUrl . 'index.php?' . http_build_query([
            'option' => 'com_tz_mailer',
            'task'   => 'subscription.' . $action,
            'email'  => strtolower(trim($email)),
            'token'  => self::token($action, $email),
        ]);
    }

    public static function htmlToText(string $html): string
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<a\s[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)</a>#is', '$3 ($2)', $html);
        $html = preg_replace('#<(br|/p|/div|/tr|/h[1-6]|/li)[^>]*>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');

        // Table layouts leave many lines with nothing but spaces.
        $text = preg_replace('/\h+/u', ' ', str_replace("\r", '', $text));
        $text = preg_replace('/ ?\n ?/', "\n", $text);

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    /**
     * Inserts or updates a subscriber row and returns it.
     */
    public static function saveSubscriber(string $email, string $name, int $state, string $ip = ''): object
    {
        $db    = self::db();
        $email = strtolower(trim($email));
        $now   = Factory::getDate()->toSql();

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__tz_mailer_subscribers'))
            ->where($db->quoteName('email') . ' = :email')
            ->bind(':email', $email);
        $row = $db->setQuery($query)->loadObject();

        $userQuery = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__users'))
            ->where('LOWER(' . $db->quoteName('email') . ') = :email')
            ->bind(':email', $email);
        $userId = (int) $db->setQuery($userQuery)->loadResult();

        $data = (object) [
            'email'   => $email,
            'state'   => $state,
            'user_id' => $userId,
        ];

        if ($name !== '') {
            $data->name = mb_substr($name, 0, 255);
        }

        if ($state === self::SUBSCRIBER_ACTIVE) {
            $data->confirmed_at = $now;
        }

        if ($state === self::SUBSCRIBER_UNSUBSCRIBED) {
            $data->unsubscribed_at = $now;
        }

        if ($row) {
            $data->id = $row->id;
            $db->updateObject('#__tz_mailer_subscribers', $data, 'id');
        } else {
            $data->name    = $data->name ?? '';
            $data->ip      = mb_substr($ip, 0, 45);
            $data->created = $now;
            $db->insertObject('#__tz_mailer_subscribers', $data, 'id');
        }

        return self::loadRow('#__tz_mailer_subscribers', (int) $data->id);
    }

    private static function markQueueItem(int $id, int $status, int $attempts, string $error): void
    {
        $db    = self::db();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__tz_mailer_queue'))
            ->set([
                $db->quoteName('status') . ' = ' . $status,
                $db->quoteName('attempts') . ' = ' . min(255, $attempts),
                $db->quoteName('last_error') . ' = ' . $db->quote(mb_substr($error, 0, 1000)),
            ])
            ->where($db->quoteName('id') . ' = ' . $id);

        if ($status === self::QUEUE_SENT) {
            $query->set($db->quoteName('sent_at') . ' = ' . $db->quote(Factory::getDate()->toSql()));
        }

        $db->setQuery($query)->execute();
    }

    private static function loadRow(string $table, int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $db    = self::db();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName($table))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }
}
