<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Subscriber;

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

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew   = empty($this->item->id);
        $user    = Factory::getApplication()->getIdentity();
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_SUBSCRIBER_' . ($isNew ? 'NEW' : 'EDIT')), 'envelope');

        if ($user->authorise($isNew ? 'core.create' : 'core.edit', 'com_tz_mailer')) {
            $toolbar->apply('subscriber.apply');
            $toolbar->save('subscriber.save');
        }

        if ($user->authorise('core.create', 'com_tz_mailer')) {
            $toolbar->save2new('subscriber.save2new');
        }

        $toolbar->cancel('subscriber.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
