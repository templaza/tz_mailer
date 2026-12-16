<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Subscribers;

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

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_SUBSCRIBERS_TITLE'), 'envelope');

        if ($user->authorise('core.create', 'com_tz_mailer')) {
            $toolbar->addNew('subscriber.add');
        }

        if ($user->authorise('core.edit.state', 'com_tz_mailer')) {
            $toolbar->publish('subscribers.publish', 'COM_TZ_MAILER_TOOLBAR_ACTIVATE')->listCheck(true);
            $toolbar->standardButton('unsubscribe', 'COM_TZ_MAILER_TOOLBAR_UNSUBSCRIBE', 'subscribers.unsubscribe')
                ->icon('icon-unpublish')->listCheck(true);
        }

        $toolbar->standardButton('export', 'COM_TZ_MAILER_TOOLBAR_EXPORT', 'subscribers.export')->icon('icon-download');

        if ($user->authorise('core.delete', 'com_tz_mailer')) {
            $toolbar->delete('subscribers.delete')->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
        }

        if ($user->authorise('core.admin', 'com_tz_mailer') || $user->authorise('core.options', 'com_tz_mailer')) {
            $toolbar->preferences('com_tz_mailer');
        }
    }
}
