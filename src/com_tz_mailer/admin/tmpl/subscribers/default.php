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

/** @var \Templaza\Component\TzMailer\Administrator\View\Subscribers\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');

$user      = \Joomla\CMS\Factory::getApplication()->getIdentity();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canEdit   = $user->authorise('core.edit', 'com_tz_mailer');
$states    = [
    1  => ['bg-success', 'COM_TZ_MAILER_SUBSCRIBER_STATE_ACTIVE'],
    0  => ['bg-warning text-dark', 'COM_TZ_MAILER_SUBSCRIBER_STATE_PENDING'],
    -1 => ['bg-secondary', 'COM_TZ_MAILER_SUBSCRIBER_STATE_UNSUBSCRIBED'],
];
?>
<form action="<?php echo Route::_('index.php?option=com_tz_mailer&view=subscribers'); ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

    <?php if (empty($this->items)) : ?>
        <div class="alert alert-info">
            <span class="icon-info-circle" aria-hidden="true"></span>
            <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
        </div>
    <?php else : ?>
        <table class="table" id="subscriberList">
            <caption class="visually-hidden"><?php echo Text::_('COM_TZ_MAILER_SUBSCRIBERS_TITLE'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_EMAIL', 'a.email', $listDirn, $listOrder); ?></th>
                    <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_TZ_MAILER_FIELD_NAME', 'a.name', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-10"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-10 d-none d-md-table-cell"><?php echo Text::_('COM_TZ_MAILER_HEADING_USER'); ?></th>
                    <th scope="col" class="w-10 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.created', $listDirn, $listOrder); ?></th>
                    <th scope="col" class="w-5 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) :
                    $state = $states[(int) $item->state] ?? $states[0];
                    ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->email); ?></td>
                        <th scope="row">
                            <?php if ($item->checked_out) : ?>
                                <?php echo HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'subscribers.', true); ?>
                            <?php endif; ?>
                            <?php if ($canEdit) : ?>
                                <a href="<?php echo Route::_('index.php?option=com_tz_mailer&task=subscriber.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->email); ?></a>
                            <?php else : ?>
                                <?php echo $this->escape($item->email); ?>
                            <?php endif; ?>
                        </th>
                        <td><?php echo $this->escape($item->name); ?></td>
                        <td><span class="badge <?php echo $state[0]; ?>"><?php echo Text::_($state[1]); ?></span></td>
                        <td class="d-none d-md-table-cell"><?php echo $item->username ? $this->escape($item->username) : '-'; ?></td>
                        <td class="d-none d-md-table-cell"><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?></td>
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
