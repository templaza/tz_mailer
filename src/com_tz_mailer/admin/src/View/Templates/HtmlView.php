<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Templates;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected $items = [];

    protected $pagination;

    protected $state;

    public $filterForm;

    public $activeFilters = [];

    public function display($tpl = null): void
    {
        $model               = $this->getModel();
        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar(): void
    {
        $user    = Factory::getApplication()->getIdentity();
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_TEMPLATES_TITLE'), 'envelope');

        if ($user->authorise('core.create', 'com_tz_mailer')) {
            $toolbar->addNew('template.add');
        }

        if ($user->authorise('core.edit.state', 'com_tz_mailer')) {
            $toolbar->publish('templates.publish')->listCheck(true);
            $toolbar->unpublish('templates.unpublish')->listCheck(true);
            $toolbar->checkin('templates.checkin')->listCheck(true);
        }

        if ($user->authorise('core.delete', 'com_tz_mailer')) {
            $toolbar->delete('templates.delete')->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
        }

        if ($user->authorise('core.admin', 'com_tz_mailer') || $user->authorise('core.options', 'com_tz_mailer')) {
            $toolbar->preferences('com_tz_mailer');
        }
    }
}
