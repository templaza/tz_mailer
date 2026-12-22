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
use Joomla\CMS\Uri\Uri;

/** @var \Templaza\Component\TzMailer\Administrator\View\Template\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')->useScript('form.validate');

if ($this->aiEnabled) {
    $this->getDocument()->addScriptOptions('com_tz_mailer.ai', [
        'url'   => Route::_('index.php?option=com_tz_mailer&task=ai.generate', false),
        'token' => Session::getFormToken(),
    ]);

    foreach (['COM_TZ_MAILER_AI_WORKING', 'COM_TZ_MAILER_AI_DONE', 'COM_TZ_MAILER_AI_ERROR_EMPTY_PROMPT', 'COM_TZ_MAILER_AI_CONFIRM_REPLACE', 'COM_TZ_MAILER_AI_ERROR_INVALID'] as $key) {
        Text::script($key);
    }

    $wa->registerAndUseScript('com_tz_mailer.ai-writer', 'com_tz_mailer/ai-writer.js', [], ['defer' => true], ['core']);
}

$placeholders = ['{name}', '{email}', '{username}', '{site_name}', '{site_url}', '{date}', '{unsubscribe_link}'];
$isBuilder    = $this->form->getValue('editor', null, 'builder') === 'builder';
// A saved builder template stays in the builder: its compiled HTML would not survive the HTML editor.
$canSwitch    = empty($this->item->id) || ($this->item->editor ?? 'html') !== 'builder';

$this->getDocument()->addScriptOptions('com_tz_mailer.builder', [
    'root'        => Uri::root(),
    'placeholder' => 'media/com_tz_mailer/images/placeholder.png',
    'variables'   => $placeholders,
]);

$builderStrings = [
    'IMAGE', 'TAB_BLOCK', 'TAB_STYLE', 'SELECT_HINT', 'UNDO', 'REDO', 'DESKTOP', 'MOBILE', 'PREVIEW', 'FULLSCREEN',
    'CAT_HEADER', 'CAT_HERO', 'CAT_SECTIONS', 'CAT_ELEMENTS', 'CAT_FOOTER', 'B_LOGO', 'B_LOGO_MENU', 'B_HERO',
    'B_HERO_TITLE', 'B_SIDE', 'B_SIDE_REVERSE', 'B_COL1', 'B_COL2', 'B_COL3', 'B_CARDS2', 'B_CARDS3', 'B_HEADING',
    'B_TEXT', 'B_BUTTON', 'B_DIVIDER', 'B_SPACER', 'B_SOCIAL', 'B_FOOTER', 'B_FOOTER_SOCIAL', 'T_TITLE', 'T_TEXT',
    'T_SHORT', 'T_ITEM', 'T_BUTTON', 'T_ABOUT', 'T_NEWS', 'T_CONTACT', 'T_REASON', 'T_UNSUBSCRIBE', 'N_BODY',
    'N_SECTION', 'N_COLUMN', 'N_LINK', 'N_MENU', 'N_MENU_LINK', 'N_SOCIAL_LINK', 'S_BODY_BG', 'S_CONTENT_BG', 'S_FONT',
    'S_TEXT', 'S_LINK', 'S_BUTTON_BG', 'S_BUTTON_TEXT', 'S_WIDTH', 'S_NOTE', 'P_CONTENT', 'P_SPACING', 'P_LOOK',
    'P_SIZE', 'P_WEIGHT', 'P_NORMAL', 'P_BOLD', 'P_LINE_HEIGHT', 'P_ALIGN', 'P_LEFT', 'P_CENTER', 'P_RIGHT', 'P_COLOR',
    'P_WIDTH', 'P_HEIGHT', 'P_ICON_SIZE', 'P_TOP', 'P_BOTTOM', 'P_PAD_LEFT', 'P_PAD_RIGHT', 'P_VALIGN', 'P_MIDDLE',
    'P_BG', 'P_BG_IMAGE', 'P_RADIUS', 'P_LINE_COLOR', 'P_LINE_WIDTH', 'L_HREF', 'L_ALT', 'L_CHOOSE', 'L_NETWORK',
    'L_FULL_WIDTH', 'R_BOLD', 'R_ITALIC', 'R_UNDERLINE', 'R_LIST', 'R_LINK', 'R_LINK_PROMPT', 'R_VARIABLE',
    'CONFIRM_REPLACE', 'ERROR_COMPILE', 'ERROR_LOAD',
];

foreach ($builderStrings as $key) {
    Text::script('COM_TZ_MAILER_BUILDER_' . $key);
}

Text::script('JCLOSE');

$vendor = 'media/com_tz_mailer/vendor/';
$wa->registerAndUseStyle('com_tz_mailer.grapesjs', $vendor . 'grapesjs/grapes.min.css')
    ->registerAndUseStyle('com_tz_mailer.builder', 'com_tz_mailer/builder.css', [], [], ['com_tz_mailer.grapesjs'])
    ->registerAndUseScript('com_tz_mailer.grapesjs', $vendor . 'grapesjs/grapes.min.js', [], ['defer' => true])
    ->registerAndUseScript('com_tz_mailer.grapesjs-mjml', $vendor . 'grapesjs-mjml/grapesjs-mjml.min.js', [], ['defer' => true], ['com_tz_mailer.grapesjs'])
    ->registerAndUseScript('com_tz_mailer.builder', 'com_tz_mailer/builder.js', [], ['defer' => true], ['core', 'com_tz_mailer.grapesjs-mjml']);
?>
<form action="<?php echo Route::_('index.php?option=com_tz_mailer&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="adminForm" class="form-validate" aria-label="<?php echo Text::_('COM_TZ_MAILER_TEMPLATE_' . (empty($this->item->id) ? 'NEW' : 'EDIT'), true); ?>">

    <div class="row">
        <div class="col-lg-6"><?php echo $this->form->renderField('title'); ?></div>
        <div class="col-lg-6"><?php echo $this->form->renderField('subject'); ?></div>
    </div>

    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'templateTab', ['active' => 'content', 'recall' => false, 'breakpoint' => 768]); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'templateTab', 'content', Text::_('COM_TZ_MAILER_TAB_CONTENT')); ?>

            <?php if ($canSwitch) : ?>
                <div class="btn-group mb-3" role="group" aria-label="<?php echo Text::_('COM_TZ_MAILER_EDITOR_MODE', true); ?>">
                    <?php foreach (['builder' => 'COM_TZ_MAILER_EDITOR_BUILDER', 'html' => 'COM_TZ_MAILER_EDITOR_HTML'] as $mode => $label) : ?>
                        <input type="radio" class="btn-check" name="tzmailer_mode" id="tzmailer-mode-<?php echo $mode; ?>" value="<?php echo $mode; ?>" autocomplete="off"<?php echo $isBuilder === ($mode === 'builder') ? ' checked' : ''; ?>>
                        <label class="btn btn-outline-primary" for="tzmailer-mode-<?php echo $mode; ?>"><?php echo Text::_($label); ?></label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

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

            <div id="tzmailer-pane-builder"<?php echo $isBuilder ? '' : ' hidden'; ?>>
                <div id="tzmailer-builder" class="tzb"></div>
                <div hidden><?php echo $this->form->getInput('builder_image'); ?></div>
            </div>
            <?php echo $this->form->getInput('editor'); ?>
            <?php echo $this->form->getInput('design'); ?>
            <?php echo $this->form->getInput('builder_html'); ?>

            <?php if ($canSwitch) : ?>
                <div id="tzmailer-pane-html"<?php echo $isBuilder ? ' hidden' : ''; ?>>
                    <div class="row">
                        <div class="col-lg-9"><?php echo $this->form->renderField('body'); ?></div>
                        <div class="col-lg-3">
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
                </div>
            <?php endif; ?>

        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'templateTab', 'publishing', Text::_('JGLOBAL_FIELDSET_PUBLISHING')); ?>
            <?php echo $this->form->renderFieldset('publishing'); ?>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
