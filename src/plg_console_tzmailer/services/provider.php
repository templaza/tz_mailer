<?php

/**
 * @package     plg_console_tzmailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Templaza\Plugin\Console\TzMailer\Extension\TzMailer;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            function (Container $container) {
                $plugin = new TzMailer((array) PluginHelper::getPlugin('console', 'tzmailer'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
