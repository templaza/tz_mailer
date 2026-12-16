<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Templaza\Component\TzMailer\Administrator\View\Campaign\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

$status = $this->item->status ?? 'draft';
?>
<form action="<?php echo Route::_('index.php?option=com_tz_mailer&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="adminForm" class="form-validate">

    <?php if (!empty($this->item->id) && $status !== 'draft') : ?>
        <div class="alert alert-warning">
            <?php echo Text::sprintf('COM_TZ_MAILER_CAMPAIGN_LOCKED_NOTICE', Text::_('COM_TZ_MAILER_STATUS_' . strtoupper($status))); ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><?php echo Text::_('COM_TZ_MAILER_CAMPAIGN_CONTENT'); ?></div>
                <div class="card-body"><?php echo $this->form->renderFieldset('details'); ?></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><?php echo Text::_('COM_TZ_MAILER_CAMPAIGN_RECIPIENTS'); ?></div>
                <div class="card-body">
                    <?php echo $this->form->renderFieldset('recipients'); ?>
                    <p class="small text-muted mb-0"><?php echo Text::_('COM_TZ_MAILER_CAMPAIGN_RECIPIENTS_NOTE'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
