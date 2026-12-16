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
use Joomla\CMS\Session\Session;

/** @var \Templaza\Component\TzMailer\Administrator\View\Template\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')->useScript('form.validate');

if ($this->aiEnabled) {
    $this->getDocument()->addScriptOptions('com_tz_mailer.ai', [
        'url'   => Route::_('index.php?option=com_tz_mailer&task=ai.generate', false),
        'token' => Session::getFormToken(),
    ]);

    foreach (['COM_TZ_MAILER_AI_WORKING', 'COM_TZ_MAILER_AI_DONE', 'COM_TZ_MAILER_AI_ERROR_EMPTY_PROMPT', 'COM_TZ_MAILER_AI_CONFIRM_REPLACE'] as $key) {
        Text::script($key);
    }

    $wa->registerAndUseScript('com_tz_mailer.ai-writer', 'com_tz_mailer/ai-writer.js', [], ['defer' => true], ['core']);
}

$placeholders = ['{name}', '{email}', '{username}', '{site_name}', '{site_url}', '{date}', '{unsubscribe_link}'];
?>
<form action="<?php echo Route::_('index.php?option=com_tz_mailer&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="adminForm" class="form-validate" aria-label="<?php echo Text::_('COM_TZ_MAILER_TEMPLATE_' . (empty($this->item->id) ? 'NEW' : 'EDIT'), true); ?>">

    <div class="row">
        <div class="col-lg-9">
            <?php echo $this->form->renderField('title'); ?>
            <?php echo $this->form->renderField('subject'); ?>

            <?php if ($this->aiEnabled) : ?>
                <div class="card mb-3 border-primary" id="tzmailer-ai">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <strong><span class="icon-lightbulb" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_MAILER_AI_TITLE'); ?></strong>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#tzmailer-ai-body" aria-expanded="false" aria-controls="tzmailer-ai-body">
                            <?php echo Text::_('COM_TZ_MAILER_AI_TOGGLE'); ?>
                        </button>
                    </div>
                    <div class="collapse" id="tzmailer-ai-body">
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="tzmailer-ai-prompt" class="form-label"><?php echo Text::_('COM_TZ_MAILER_AI_PROMPT'); ?></label>
                                <textarea id="tzmailer-ai-prompt" class="form-control" rows="4" placeholder="<?php echo Text::_('COM_TZ_MAILER_AI_PROMPT_HINT', true); ?>"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="tzmailer-ai-tone" class="form-label"><?php echo Text::_('COM_TZ_MAILER_AI_TONE'); ?></label>
                                    <select id="tzmailer-ai-tone" class="form-select">
                                        <option value=""><?php echo Text::_('COM_TZ_MAILER_AI_TONE_AUTO'); ?></option>
                                        <option value="friendly"><?php echo Text::_('COM_TZ_MAILER_AI_TONE_FRIENDLY'); ?></option>
                                        <option value="professional"><?php echo Text::_('COM_TZ_MAILER_AI_TONE_PROFESSIONAL'); ?></option>
                                        <option value="enthusiastic, promotional"><?php echo Text::_('COM_TZ_MAILER_AI_TONE_PROMO'); ?></option>
                                        <option value="short and direct"><?php echo Text::_('COM_TZ_MAILER_AI_TONE_SHORT'); ?></option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label for="tzmailer-ai-language" class="form-label"><?php echo Text::_('COM_TZ_MAILER_AI_LANGUAGE'); ?></label>
                                    <input type="text" id="tzmailer-ai-language" class="form-control" placeholder="<?php echo Text::_('COM_TZ_MAILER_AI_LANGUAGE_HINT', true); ?>">
                                </div>
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="tzmailer-ai-revise">
                                        <label class="form-check-label" for="tzmailer-ai-revise"><?php echo Text::_('COM_TZ_MAILER_AI_REVISE'); ?></label>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-primary" id="tzmailer-ai-generate">
                                <span class="icon-lightbulb" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_MAILER_AI_GENERATE'); ?>
                            </button>
                            <span class="ms-2" id="tzmailer-ai-status" role="status" aria-live="polite"></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php echo $this->form->renderField('body'); ?>
        </div>
        <div class="col-lg-3">
            <div class="card mb-3">
                <div class="card-body">
                    <?php echo $this->form->renderFieldset('publishing'); ?>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><?php echo Text::_('COM_TZ_MAILER_PLACEHOLDERS'); ?></div>
                <div class="card-body">
                    <p class="small"><?php echo Text::_('COM_TZ_MAILER_PLACEHOLDERS_DESC'); ?></p>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach ($placeholders as $ph) : ?>
                            <li><code><?php echo $ph; ?></code> <?php echo Text::_('COM_TZ_MAILER_PH_' . strtoupper(trim($ph, '{}'))); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
