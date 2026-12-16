<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Template;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected $form;

    protected $item;

    protected $state;

    public bool $aiEnabled = false;

    public function display($tpl = null): void
    {
        $model       = $this->getModel();
        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->state = $model->getState();

        $this->aiEnabled = (string) \Templaza\Component\TzMailer\Administrator\Helper\MailerHelper::params()->get('ai_provider', '') !== ''
            && Factory::getApplication()->getIdentity()->authorise('tzmailer.ai', 'com_tz_mailer');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew   = empty($this->item->id);
        $user    = Factory::getApplication()->getIdentity();
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_TEMPLATE_' . ($isNew ? 'NEW' : 'EDIT')), 'envelope');

        if ($user->authorise($isNew ? 'core.create' : 'core.edit', 'com_tz_mailer')) {
            $toolbar->apply('template.apply');
            $toolbar->save('template.save');
        }

        if ($user->authorise('core.create', 'com_tz_mailer')) {
            $toolbar->save2new('template.save2new');
        }

        $toolbar->cancel('template.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
