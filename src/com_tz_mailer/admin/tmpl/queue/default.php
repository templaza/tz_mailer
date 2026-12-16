<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \Templaza\Component\TzMailer\Administrator\View\Queue\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$statuses  = [
    0 => ['bg-info', 'COM_TZ_MAILER_QUEUE_STATUS_PENDING'],
    1 => ['bg-success', 'COM_TZ_MAILER_QUEUE_STATUS_SENT'],
    2 => ['bg-danger', 'COM_TZ_MAILER_QUEUE_STATUS_FAILED'],
];
?>
<form action="<?php echo Route::_('index.php?option=com_tz_mailer&view=queue'); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span>
            <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
        </div>
    <?php else : ?>
        <table class="table" id="queueList">
            <caption class="visually-hidden"><?php echo Text::_('COM_TZ_MAILER_QUEUE_TITLE'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_EMAIL', 'a.email', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo Text::_('COM_TZ_MAILER_FIELD_CAMPAIGN'); ?></th>
                    <th scope="col" class="w-10"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.status', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-5 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_MAILER_HEADING_ATTEMPTS', 'a.attempts', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-25 d-none d-md-table-cell"><?php echo Text::_('COM_TZ_MAILER_HEADING_ERROR'); ?></th>
                    <th scope="col" class="w-10 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_MAILER_HEADING_SENT_AT', 'a.sent_at', $listDirn, $listOrder); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $status = $statuses[(int) $item->status] ?? $statuses[0];
                    ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->email); ?></td>
                        <th scope="row">
                            <?php echo $this->escape($item->email); ?>
                            <?php if ($item->name !== '') : ?>
                                <div class="small text-muted"><?php echo $this->escape($item->name); ?></div>
                            <?php endif; ?>
                        </th>
                        <td class="d-none d-md-table-cell"><?php echo $this->escape($item->campaign_title ?? ''); ?></td>
                        <td><span class="badge <?php echo $status[0]; ?>"><?php echo Text::_($status[1]); ?></span></td>
                        <td class="d-none d-md-table-cell"><?php echo (int) $item->attempts; ?></td>
                        <td class="d-none d-md-table-cell small text-break"><?php echo $this->escape($item->last_error); ?></td>
                        <td class="d-none d-md-table-cell"><?php echo $item->sent_at ? HTMLHelper::_('date', $item->sent_at, Text::_('DATE_FORMAT_LC5')) : '-'; ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php echo $this->pagination->getListFooter(); ?>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
