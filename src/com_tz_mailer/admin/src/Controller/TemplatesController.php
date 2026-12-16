<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;

\defined('_JEXEC') or die;

class TemplatesController extends AdminController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    protected $text_prefix = 'COM_TZ_MAILER_TEMPLATES';

    public function getModel($name = 'Template', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
