<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

class SubscriberController extends FormController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    protected $text_prefix = 'COM_TZ_MAILER_SUBSCRIBER';
}
