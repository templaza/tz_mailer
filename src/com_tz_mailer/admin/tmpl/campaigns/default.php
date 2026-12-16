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

/** @var \Templaza\Component\TzMailer\Administrator\View\Campaigns\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');

$user      = \Joomla\CMS\Factory::getApplication()->getIdentity();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canEdit   = $user->authorise('core.edit', 'com_tz_mailer');
$badges    = [
    'draft'     => 'bg-secondary',
    'queued'    => 'bg-info',
    'sending'   => 'bg-primary',
    'paused'    => 'bg-warning text-dark',
    'completed' => 'bg-success',
];
?>
<form action="<?php echo Route::_('index.php?option=com_tz_mailer&view=campaigns'); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span>
            <?php echo Text::_('COM_TZ_MAILER_CAMPAIGNS_EMPTY'); ?>
        </div>
    <?php else : ?>
        <table class="table" id="campaignList">
            <caption class="visually-hidden"><?php echo Text::_('COM_TZ_MAILER_CAMPAIGNS_TITLE'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-10"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.status', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-25"><?php echo Text::_('COM_TZ_MAILER_HEADING_PROGRESS'); ?></th>
                    <th scope="col" class="w-10 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_MAILER_HEADING_QUEUED_AT', 'a.queued_at', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-5 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $done    = (int) $item->sent + (int) $item->failed;
                    $percent = $item->total > 0 ? (int) floor($done * 100 / $item->total) : 0;
                    ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->title); ?></td>
                        <th scope="row">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'campaigns.', true); ?>
                            <?php endif; ?>
                            <?php if ($canEdit) : ?>
                                <a href="<?php echo Route::_('index.php?option=com_tz_mailer&task=campaign.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->title); ?></a>
                            <?php else : ?>
                                <?php echo $this->escape($item->title); ?>
                            <?php endif; ?>
                            <div class="small text-muted"><?php echo Text::_('COM_TZ_MAILER_FIELD_TEMPLATE'); ?>: <?php echo $this->escape($item->template_title ?: '-'); ?></div>
                        </th>
                        <td>
                            <span class="badge <?php echo $badges[$item->status] ?? 'bg-secondary'; ?>">
                                <?php echo Text::_('COM_TZ_MAILER_STATUS_' . strtoupper($item->status)); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($item->status !== 'draft') : ?>
                                <div class="progress" role="progressbar" aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar" style="width: <?php echo $percent; ?>%"><?php echo $percent; ?>%</div>
                                </div>
                                <div class="small">
                                    <?php echo Text::sprintf('COM_TZ_MAILER_PROGRESS_TEXT', (int) $item->sent, (int) $item->total); ?>
                                    <?php if ((int) $item->failed > 0) : ?>
                                        &middot; <a class="text-danger" href="<?php echo Route::_('index.php?option=com_tz_mailer&view=queue&filter[campaign_id]=' . (int) $item->id . '&filter[status]=2'); ?>"><?php echo Text::sprintf('COM_TZ_MAILER_PROGRESS_FAILED', (int) $item->failed); ?></a>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell"><?php echo $item->queued_at ? HTMLHelper::_('date', $item->queued_at, Text::_('DATE_FORMAT_LC5')) : '-'; ?></td>
                        <td class="d-none d-md-table-cell"><?php echo (int) $item->id; ?></td>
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
