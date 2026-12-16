<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Site\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

/**
 * Newsletter subscription: subscribe (from the module), confirm and unsubscribe links.
 */
class SubscriptionController extends BaseController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public function subscribe(): void
    {
        $return = $this->returnUrl();

        if (!Session::checkToken('post')) {
            $this->finish($return, Text::_('JINVALID_TOKEN_NOTICE'), 'error');

            return;
        }

        // Bots fill in the hidden field.
        if ($this->input->post->getString('tzm_website', '') !== '') {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_CHECK_EMAIL'), 'message');

            return;
        }

        $email = strtolower(trim($this->input->post->getString('email', '')));
        $name  = trim(strip_tags($this->input->post->getString('name', '')));

        if (!MailHelper::isEmailAddress($email) || \strlen($email) > 190) {
            $this->finish($return, Text::_('COM_TZ_MAILER_ERROR_INVALID_EMAIL'), 'error');

            return;
        }

        if ($this->input->post->getInt('consent_required', 0) && !$this->input->post->getInt('consent', 0)) {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_CONSENT_REQUIRED'), 'error');

            return;
        }

        // Limit how often one session can submit the form.
        $session = $this->app->getSession();
        $last    = (int) $session->get('tz_mailer.last_subscribe', 0);

        if (time() - $last < 10) {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_TOO_FAST'), 'warning');

            return;
        }

        $session->set('tz_mailer.last_subscribe', time());

        $db       = MailerHelper::db();
        $existing = $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName('state'))
                ->from($db->quoteName('#__tz_mailer_subscribers'))
                ->where($db->quoteName('email') . ' = ' . $db->quote($email))
        )->loadResult();

        if ($existing !== null && (int) $existing === MailerHelper::SUBSCRIBER_ACTIVE) {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_ALREADY'), 'message');

            return;
        }

        $doubleOptin = (bool) MailerHelper::params()->get('double_optin', 1);
        $ip          = (string) ($this->input->server->getString('REMOTE_ADDR', ''));

        try {
            MailerHelper::saveSubscriber($email, $name, $doubleOptin ? MailerHelper::SUBSCRIBER_PENDING : MailerHelper::SUBSCRIBER_ACTIVE, $ip);
        } catch (\Throwable $e) {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_FAILED'), 'error');

            return;
        }

        if (!$doubleOptin) {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_DONE'), 'message');

            return;
        }

        $siteName = (string) $this->app->get('sitename');
        $link     = MailerHelper::confirmUrl($email);
        $body     = Text::sprintf(
            'COM_TZ_MAILER_CONFIRM_EMAIL_BODY',
            htmlspecialchars($name !== '' ? $name : $email, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($link, ENT_QUOTES, 'UTF-8')
        );

        $error = MailerHelper::sendMail($email, $name, Text::sprintf('COM_TZ_MAILER_CONFIRM_EMAIL_SUBJECT', $siteName), $body);

        if ($error !== null) {
            $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_MAIL_FAILED'), 'error');

            return;
        }

        $this->finish($return, Text::_('COM_TZ_MAILER_SUBSCRIBE_CHECK_EMAIL'), 'message');
    }

    public function confirm(): void
    {
        $email = strtolower(trim($this->input->getString('email', '')));

        if (!MailerHelper::checkToken('confirm', $email, $this->input->getString('token', ''))) {
            $this->finish(Uri::root(), Text::_('COM_TZ_MAILER_LINK_INVALID'), 'error');

            return;
        }

        MailerHelper::saveSubscriber($email, '', MailerHelper::SUBSCRIBER_ACTIVE);
        $this->finish(Uri::root(), Text::_('COM_TZ_MAILER_SUBSCRIBE_CONFIRMED'), 'message');
    }

    public function unsubscribe(): void
    {
        $email = strtolower(trim($this->input->getString('email', '')));

        if (!MailerHelper::checkToken('unsubscribe', $email, $this->input->getString('token', ''))) {
            $this->finish(Uri::root(), Text::_('COM_TZ_MAILER_LINK_INVALID'), 'error');

            return;
        }

        MailerHelper::saveSubscriber($email, '', MailerHelper::SUBSCRIBER_UNSUBSCRIBED);
        $this->finish(Uri::root(), Text::_('COM_TZ_MAILER_UNSUBSCRIBED'), 'message');
    }

    private function returnUrl(): string
    {
        $return = base64_decode($this->input->post->getBase64('return', ''), true);

        if ($return === false || $return === '' || !Uri::isInternal($return)) {
            return Uri::root();
        }

        return $return;
    }

    private function finish(string $url, string $message, string $type): void
    {
        $this->app->enqueueMessage($message, $type);
        $this->setRedirect($url);
    }
}
