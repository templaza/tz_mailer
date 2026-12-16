<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Dashboard;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    public array $stats = [];

    public string $cronUrl = '';

    public string $cliCommand = '';

    public bool $cronEnabled = true;

    public int $batchSize = 50;

    public bool $canSend = false;

    public function display($tpl = null): void
    {
        $params            = MailerHelper::params();
        $this->stats       = $this->getModel()->getStats();
        $this->cronEnabled = (bool) $params->get('cron_enabled', 1);
        $this->batchSize   = (int) $params->get('batch_size', 50);
        $this->canSend     = Factory::getApplication()->getIdentity()->authorise('tzmailer.send', 'com_tz_mailer');

        $key = (string) $params->get('cron_key', '');

        if ($key !== '') {
            $this->cronUrl = rtrim(Uri::root(), '/') . '/index.php?option=com_tz_mailer&task=cron.send&key=' . rawurlencode($key);
        }

        $this->cliCommand = 'php ' . JPATH_ROOT . '/cli/joomla.php tzmailer:send';

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_DASHBOARD_TITLE'), 'envelope');

        $user = Factory::getApplication()->getIdentity();

        if ($user->authorise('core.admin', 'com_tz_mailer') || $user->authorise('core.options', 'com_tz_mailer')) {
            $this->getDocument()->getToolbar()->preferences('com_tz_mailer');
        }

        parent::display($tpl);
    }
}
