<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

class CampaignsController extends AdminController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    protected $text_prefix = 'COM_TZ_MAILER_CAMPAIGNS';

    public function getModel($name = 'Campaign', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * Builds the recipient list of the selected draft campaigns and starts sending.
     */
    public function queue(): void
    {
        $this->checkToken();
        $this->authoriseSend();

        foreach ($this->selectedIds() as $id) {
            try {
                $count = MailerHelper::queueCampaign($id);
                $this->app->enqueueMessage(Text::sprintf('COM_TZ_MAILER_CAMPAIGN_QUEUED', $count));
            } catch (\Throwable $e) {
                $this->app->enqueueMessage($e->getMessage(), 'error');
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=campaigns', false));
    }

    public function pause(): void
    {
        $this->changeStatus(['queued', 'sending'], 'paused', 'COM_TZ_MAILER_CAMPAIGN_PAUSED');
    }

    public function resume(): void
    {
        $this->changeStatus(['paused'], 'sending', 'COM_TZ_MAILER_CAMPAIGN_RESUMED');
    }

    /**
     * Stops a campaign for good and moves it back to draft so it can be changed and sent again.
     */
    public function reset(): void
    {
        $this->checkToken();
        $this->authoriseSend();

        $ids = $this->selectedIds();
        $db  = MailerHelper::db();

        $changed = 0;

        foreach ($ids as $id) {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__tz_mailer_campaigns'))
                    ->set($db->quoteName('status') . ' = ' . $db->quote('draft'))
                    ->where($db->quoteName('id') . ' = ' . $id)
                    ->where($db->quoteName('status') . ' <> ' . $db->quote('draft'))
            )->execute();

            if (!$db->getAffectedRows()) {
                continue;
            }

            $changed++;

            $db->setQuery(
                $db->getQuery(true)
                    ->delete($db->quoteName('#__tz_mailer_queue'))
                    ->where($db->quoteName('campaign_id') . ' = ' . $id)
                    ->where($db->quoteName('status') . ' = ' . MailerHelper::QUEUE_PENDING)
            )->execute();
        }

        $this->setMessage(Text::plural('COM_TZ_MAILER_CAMPAIGNS_N_RESET', $changed), $changed ? 'message' : 'warning');
        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=campaigns', false));
    }

    /**
     * Sends the campaign's email to the current administrator.
     */
    public function sendTest(): void
    {
        $this->checkToken();
        $this->authoriseSend();

        $user = $this->app->getIdentity();
        $db   = MailerHelper::db();

        foreach ($this->selectedIds() as $id) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['c.title', 'c.subject', 't.subject', 't.body'], ['title', 'campaign_subject', 'template_subject', 'body']))
                ->from($db->quoteName('#__tz_mailer_campaigns', 'c'))
                ->join('LEFT', $db->quoteName('#__tz_mailer_templates', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('c.template_id'))
                ->where($db->quoteName('c.id') . ' = ' . $id);
            $row = $db->setQuery($query)->loadObject();

            if (!$row || trim((string) $row->body) === '') {
                $this->app->enqueueMessage(Text::_('COM_TZ_MAILER_ERROR_TEMPLATE_MISSING_SHORT'), 'error');
                continue;
            }

            $vars    = ['name' => $user->name, 'email' => $user->email, 'username' => $user->username];
            $subject = trim((string) $row->campaign_subject) !== '' ? $row->campaign_subject : $row->template_subject;
            $error   = MailerHelper::sendMail(
                $user->email,
                $user->name,
                '[TEST] ' . MailerHelper::render((string) $subject, $vars, '', false),
                MailerHelper::render((string) $row->body, $vars, '', true)
            );

            if ($error === null) {
                $this->app->enqueueMessage(Text::sprintf('COM_TZ_MAILER_TEST_SENT', $user->email));
            } else {
                $this->app->enqueueMessage(Text::sprintf('COM_TZ_MAILER_TEST_FAILED', $error), 'error');
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=campaigns', false));
    }

    /**
     * @param   string[]  $from
     */
    private function changeStatus(array $from, string $to, string $message): void
    {
        $this->checkToken();
        $this->authoriseSend();

        $ids     = $this->selectedIds();
        $db      = MailerHelper::db();
        $changed = 0;

        if ($ids) {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__tz_mailer_campaigns'))
                ->set($db->quoteName('status') . ' = ' . $db->quote($to))
                ->whereIn($db->quoteName('id'), $ids)
                ->whereIn($db->quoteName('status'), $from, \Joomla\Database\ParameterType::STRING);
            $db->setQuery($query)->execute();
            $changed = (int) $db->getAffectedRows();

            foreach ($ids as $id) {
                MailerHelper::refreshCampaign($id);
            }
        }

        $this->setMessage(Text::plural($message, $changed), $changed ? 'message' : 'warning');
        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=campaigns', false));
    }

    /**
     * @return  int[]
     */
    private function selectedIds(): array
    {
        $ids = array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array')));

        if (!$ids) {
            $this->app->enqueueMessage(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');
        }

        return array_values($ids);
    }

    private function authoriseSend(): void
    {
        if (!$this->app->getIdentity()->authorise('tzmailer.send', 'com_tz_mailer')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
