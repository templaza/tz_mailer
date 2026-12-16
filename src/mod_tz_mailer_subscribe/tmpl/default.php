<?php

/**
 * @package     mod_tz_mailer_subscribe
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * @var \Joomla\Registry\Registry  $params
 * @var string                     $returnUrl
 * @var string                     $formId
 */

$user        = \Joomla\CMS\Factory::getApplication()->getIdentity();
$showName    = (int) $params->get('show_name', 1) === 1;
$showConsent = (int) $params->get('show_consent', 0) === 1;
$buttonText  = trim((string) $params->get('button_text', '')) ?: Text::_('MOD_TZ_MAILER_SUBSCRIBE_BUTTON');
$consentText = trim((string) $params->get('consent_text', '')) ?: Text::_('MOD_TZ_MAILER_SUBSCRIBE_CONSENT_DEFAULT');
$intro       = trim((string) $params->get('intro_text', ''));
?>
<div class="mod-tz-mailer-subscribe">
    <?php if ($intro !== '') : ?>
        <div class="mod-tz-mailer-subscribe__intro mb-2"><?php echo $intro; ?></div>
    <?php endif; ?>

    <form action="<?php echo Route::_('index.php?option=com_tz_mailer&task=subscription.subscribe'); ?>" method="post" id="<?php echo $formId; ?>" class="mod-tz-mailer-subscribe__form">
        <?php if ($showName) : ?>
            <div class="mb-2">
                <label class="form-label visually-hidden" for="<?php echo $formId; ?>-name"><?php echo Text::_('MOD_TZ_MAILER_SUBSCRIBE_NAME'); ?></label>
                <input type="text" class="form-control" name="name" id="<?php echo $formId; ?>-name" maxlength="255" autocomplete="name"
                       placeholder="<?php echo Text::_('MOD_TZ_MAILER_SUBSCRIBE_NAME', true); ?>"
                       value="<?php echo $user && !$user->guest ? htmlspecialchars($user->name, ENT_QUOTES, 'UTF-8') : ''; ?>">
            </div>
        <?php endif; ?>
        <div class="mb-2">
            <label class="form-label visually-hidden" for="<?php echo $formId; ?>-email"><?php echo Text::_('MOD_TZ_MAILER_SUBSCRIBE_EMAIL'); ?></label>
            <input type="email" class="form-control" name="email" id="<?php echo $formId; ?>-email" required maxlength="190" autocomplete="email"
                   placeholder="<?php echo Text::_('MOD_TZ_MAILER_SUBSCRIBE_EMAIL', true); ?>"
                   value="<?php echo $user && !$user->guest ? htmlspecialchars($user->email, ENT_QUOTES, 'UTF-8') : ''; ?>">
        </div>

        <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
            <label for="<?php echo $formId; ?>-website">Website</label>
            <input type="text" name="tzm_website" id="<?php echo $formId; ?>-website" tabindex="-1" autocomplete="off" value="">
        </div>

        <?php if ($showConsent) : ?>
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="consent" value="1" id="<?php echo $formId; ?>-consent" required>
                <label class="form-check-label small" for="<?php echo $formId; ?>-consent"><?php echo $consentText; ?></label>
            </div>
            <input type="hidden" name="consent_required" value="1">
        <?php endif; ?>

        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($buttonText, ENT_QUOTES, 'UTF-8'); ?></button>

        <input type="hidden" name="return" value="<?php echo $returnUrl; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
