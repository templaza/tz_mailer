<?php

/**
 * @package     plg_console_tzmailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Plugin\Console\TzMailer\Extension;

use Joomla\Application\ApplicationEvents;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Templaza\Plugin\Console\TzMailer\Command\SendCommand;

\defined('_JEXEC') or die;

/**
 * Registers the "tzmailer:send" command in cli/joomla.php.
 */
final class TzMailer extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_EXECUTE => 'registerCommands'];
    }

    public function registerCommands(): void
    {
        $this->getApplication()->addCommand(new SendCommand());
    }
}
