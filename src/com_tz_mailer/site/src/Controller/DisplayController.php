<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * The component has no front-end pages of its own; visitors are sent to the home page.
 */
class DisplayController extends BaseController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public function display($cachable = false, $urlparams = [])
    {
        $this->setRedirect(Uri::root());

        return $this;
    }
}
