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

/** @var \Templaza\Component\TzMailer\Administrator\View\Dashboard\HtmlView $this */

$cards = [
    ['COM_TZ_MAILER_STAT_PENDING', $this->stats['pending'], 'info', 'index.php?option=com_tz_mailer&view=queue&filter[status]=0'],
    ['COM_TZ_MAILER_STAT_SENT', $this->stats['sent'], 'success', 'index.php?option=com_tz_mailer&view=queue&filter[status]=1'],
    ['COM_TZ_MAILER_STAT_FAILED', $this->stats['failed'], 'danger', 'index.php?option=com_tz_mailer&view=queue&filter[status]=2'],
    ['COM_TZ_MAILER_STAT_SUBSCRIBERS', $this->stats['subscribers'], 'primary', 'index.php?option=com_tz_mailer&view=subscribers&filter[state]=1'],
    ['COM_TZ_MAILER_STAT_ACTIVE_CAMPAIGNS', $this->stats['active_campaigns'], 'secondary', 'index.php?option=com_tz_mailer&view=campaigns&filter[status]=sending'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as [$label, $value, $color, $link]) : ?>
        <div class="col-6 col-md-4 col-xl">
            <a class="card h-100 text-decoration-none border-<?php echo $color; ?>" href="<?php echo Route::_($link); ?>">
                <div class="card-body">
                    <div class="small text-muted"><?php echo Text::_($label); ?></div>
                    <div class="fs-2 fw-bold text-<?php echo $color; ?>"><?php echo number_format((int) $value); ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><span class="icon-clock" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_MAILER_CRON_TITLE'); ?></div>
            <div class="card-body">
                <?php if (!$this->cronEnabled) : ?>
                    <div class="alert alert-warning"><?php echo Text::_('COM_TZ_MAILER_CRON_DISABLED'); ?></div>
                <?php endif; ?>

                <p><?php echo Text::sprintf('COM_TZ_MAILER_CRON_INTRO', $this->batchSize); ?></p>

                <h3 class="h6"><?php echo Text::_('COM_TZ_MAILER_CRON_URL'); ?></h3>
                <?php if ($this->cronUrl !== '') : ?>
                    <pre class="bg-light p-2 border rounded text-break" style="white-space: pre-wrap;">*/5 * * * * curl -fsS "<?php echo $this->escape($this->cronUrl); ?>" &gt;/dev/null 2&gt;&amp;1</pre>
                <?php else : ?>
                    <div class="alert alert-danger"><?php echo Text::_('COM_TZ_MAILER_CRON_NO_KEY'); ?></div>
                <?php endif; ?>

                <h3 class="h6"><?php echo Text::_('COM_TZ_MAILER_CRON_CLI'); ?></h3>
                <pre class="bg-light p-2 border rounded text-break" style="white-space: pre-wrap;">*/5 * * * * <?php echo $this->escape($this->cliCommand); ?> &gt;/dev/null 2&gt;&amp;1</pre>
                <p class="small text-muted mb-0"><?php echo Text::_('COM_TZ_MAILER_CRON_CLI_NOTE'); ?></p>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><span class="icon-list" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_MAILER_QUICKSTART'); ?></div>
            <div class="card-body">
                <ol>
                    <li><a href="<?php echo Route::_('index.php?option=com_tz_mailer&view=templates'); ?>"><?php echo Text::_('COM_TZ_MAILER_QUICKSTART_1'); ?></a></li>
                    <li><a href="<?php echo Route::_('index.php?option=com_tz_mailer&view=campaigns'); ?>"><?php echo Text::_('COM_TZ_MAILER_QUICKSTART_2'); ?></a></li>
                    <li><?php echo Text::_('COM_TZ_MAILER_QUICKSTART_3'); ?></li>
                    <li><?php echo Text::_('COM_TZ_MAILER_QUICKSTART_4'); ?></li>
                </ol>

                <?php if ($this->canSend) : ?>
                    <form action="<?php echo Route::_('index.php?option=com_tz_mailer'); ?>" method="post">
                        <button type="submit" class="btn btn-primary">
                            <span class="icon-play" aria-hidden="true"></span> <?php echo Text::_('COM_TZ_MAILER_TOOLBAR_PROCESS'); ?>
                        </button>
                        <input type="hidden" name="task" value="queue.process">
                        <input type="hidden" name="return" value="dashboard">
                        <?php echo HTMLHelper::_('form.token'); ?>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
