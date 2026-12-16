<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Campaigns;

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

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_CAMPAIGNS_TITLE'), 'envelope');

        if ($user->authorise('core.create', 'com_tz_mailer')) {
            $toolbar->addNew('campaign.add');
        }

        if ($user->authorise('tzmailer.send', 'com_tz_mailer')) {
            $toolbar->confirmButton('send', 'COM_TZ_MAILER_TOOLBAR_QUEUE', 'campaigns.queue')
                ->icon('icon-envelope')->listCheck(true)->message('COM_TZ_MAILER_CONFIRM_QUEUE');
            $toolbar->standardButton('test', 'COM_TZ_MAILER_TOOLBAR_SEND_TEST', 'campaigns.sendTest')
                ->icon('icon-mail')->listCheck(true);

            $dropdown = $toolbar->dropdownButton('status-group', 'COM_TZ_MAILER_TOOLBAR_SENDING')
                ->toggleSplit(false)->icon('icon-ellipsis-h')->buttonClass('btn btn-action')->listCheck(true);
            $child = $dropdown->getChildToolbar();
            $child->standardButton('pause', 'COM_TZ_MAILER_TOOLBAR_PAUSE', 'campaigns.pause')->icon('icon-pause')->listCheck(true);
            $child->standardButton('resume', 'COM_TZ_MAILER_TOOLBAR_RESUME', 'campaigns.resume')->icon('icon-play')->listCheck(true);
            $child->confirmButton('reset', 'COM_TZ_MAILER_TOOLBAR_RESET', 'campaigns.reset')->icon('icon-undo')->listCheck(true)->message('COM_TZ_MAILER_CONFIRM_RESET');
            $child->checkin('campaigns.checkin')->listCheck(true);
        }

        if ($user->authorise('core.delete', 'com_tz_mailer')) {
            $toolbar->delete('campaigns.delete')->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
        }

        if ($user->authorise('core.admin', 'com_tz_mailer') || $user->authorise('core.options', 'com_tz_mailer')) {
            $toolbar->preferences('com_tz_mailer');
        }
    }
}
