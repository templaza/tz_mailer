<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use Templaza\Component\TzMailer\Administrator\Helper\AiHelper;

\defined('_JEXEC') or die;

/**
 * AJAX endpoint used by the "Write with AI" panel of the template editor.
 */
class AiController extends BaseController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public function generate(): void
    {
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);

        try {
            if (!Session::checkToken('post')) {
                throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
            }

            $user = $this->app->getIdentity();

            if (!$user->authorise('tzmailer.ai', 'com_tz_mailer')
                || !($user->authorise('core.create', 'com_tz_mailer') || $user->authorise('core.edit', 'com_tz_mailer'))) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }

            $result = AiHelper::generate(
                $this->input->post->getString('prompt', ''),
                $this->input->post->getString('tone', ''),
                $this->input->post->getString('language', ''),
                $this->input->post->getString('subject', ''),
                $this->input->post->get('body', '', 'raw'),
                $this->input->post->getCmd('body_format', 'html') === 'mjml'
            );

            $output = (string) new JsonResponse($result);
        } catch (\Throwable $e) {
            $code = (int) $e->getCode();
            $this->app->setHeader('status', $code >= 400 && $code < 600 ? $code : 500, true);
            $output = (string) new JsonResponse(null, $e->getMessage(), true);
        }

        $this->app->sendHeaders();
        echo $output;
        $this->app->close();
    }
}
