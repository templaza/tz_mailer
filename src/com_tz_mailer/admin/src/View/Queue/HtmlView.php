<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\View\Queue;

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

        ToolbarHelper::title(Text::_('COM_TZ_MAILER_QUEUE_TITLE'), 'envelope');

        if ($user->authorise('tzmailer.send', 'com_tz_mailer')) {
            $toolbar->standardButton('process', 'COM_TZ_MAILER_TOOLBAR_PROCESS', 'queue.process')->icon('icon-play');
            $toolbar->standardButton('retry', 'COM_TZ_MAILER_TOOLBAR_RETRY', 'queue.retry')->icon('icon-refresh');
        }

        if ($user->authorise('core.delete', 'com_tz_mailer')) {
            $toolbar->delete('queue.delete')->message('JGLOBAL_CONFIRM_DELETE')->listCheck(true);
        }

        if ($user->authorise('core.admin', 'com_tz_mailer') || $user->authorise('core.options', 'com_tz_mailer')) {
            $toolbar->preferences('com_tz_mailer');
        }
    }
}
