<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

/**
 * Cron endpoint: index.php?option=com_tz_mailer&task=cron.send&key=SECRET
 */
class CronController extends BaseController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public function send(): void
    {
        $params = MailerHelper::params();
        $key    = (string) $params->get('cron_key', '');
        $given  = (string) $this->input->getString('key', '');

        if (!(int) $params->get('cron_enabled', 1)) {
            $this->respond(503, ['success' => false, 'message' => 'Cron sending is disabled.']);
        }

        if ($key === '' || !hash_equals($key, $given)) {
            // Slow down guessing.
            usleep(random_int(200000, 600000));
            $this->respond(403, ['success' => false, 'message' => 'Invalid cron key.']);
        }

        $limit  = $this->input->getInt('limit', 0);
        $result = MailerHelper::processQueue($limit > 0 ? $limit : null);

        $this->respond(200, ['success' => !$result['locked']] + $result);
    }

    /**
     * @param   array<string, mixed>  $data
     */
    private function respond(int $status, array $data): never
    {
        $this->app->setHeader('status', $status, true);
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();

        echo json_encode($data);

        $this->app->close();
    }
}
