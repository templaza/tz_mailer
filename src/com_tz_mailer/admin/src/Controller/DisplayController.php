<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = [])
    {
        $view   = $this->input->get('view', $this->default_view);
        $layout = $this->input->get('layout', 'default');
        $id     = $this->input->getInt('id');
        $map    = ['template' => 'templates', 'campaign' => 'campaigns', 'subscriber' => 'subscribers'];

        // Do not allow direct access to an edit form without going through the controller.
        if (isset($map[$view]) && $layout === 'edit' && !$this->checkEditId('com_tz_mailer.edit.' . $view, $id)) {
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(\Joomla\CMS\Language\Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_tz_mailer&view=' . $map[$view], false));

            return $this;
        }

        return parent::display($cachable, $urlparams);
    }
}
