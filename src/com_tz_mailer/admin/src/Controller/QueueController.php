<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

class QueueController extends BaseController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public function retry(): void
    {
        $this->guard();

        $ids   = array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array')));
        $count = $this->getModel('Queue', 'Administrator')->retry($ids);

        $this->setMessage(Text::plural('COM_TZ_MAILER_QUEUE_N_RETRIED', $count));
        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=queue', false));
    }

    public function delete(): void
    {
        $this->guard('core.delete');

        $ids   = array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array')));
        $count = $this->getModel('Queue', 'Administrator')->delete($ids);

        $this->setMessage(Text::plural('COM_TZ_MAILER_QUEUE_N_DELETED', $count));
        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=queue', false));
    }

    /**
     * Sends one batch right away, the same way the cron job does.
     */
    public function process(): void
    {
        $this->guard();

        $result = MailerHelper::processQueue();

        if ($result['locked']) {
            $this->setMessage(Text::_('COM_TZ_MAILER_QUEUE_LOCKED'), 'warning');
        } else {
            $this->setMessage(Text::sprintf('COM_TZ_MAILER_QUEUE_PROCESSED', $result['sent'], $result['failed'], $result['remaining']));
        }

        $return = $this->input->getCmd('return') === 'dashboard' ? 'dashboard' : 'queue';
        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=' . $return, false));
    }

    private function guard(string $action = 'tzmailer.send'): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise($action, 'com_tz_mailer')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
