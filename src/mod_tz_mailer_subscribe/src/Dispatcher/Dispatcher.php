<?php

/**
 * @package     mod_tz_mailer_subscribe
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Module\TzMailerSubscribe\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

class Dispatcher extends AbstractModuleDispatcher
{
    public function dispatch()
    {
        $params = new Registry($this->module->params ?? '');
        $user   = $this->getApplication()->getIdentity();

        if ((int) $params->get('hide_for_users', 0) === 1 && $user && !$user->guest) {
            return;
        }

        parent::dispatch();
    }

    protected function getLayoutData()
    {
        $data = parent::getLayoutData();

        $this->getApplication()->getLanguage()->load('com_tz_mailer', JPATH_SITE);

        $data['returnUrl'] = base64_encode(Uri::getInstance()->toString());
        $data['formId']    = 'tzmailer-subscribe-' . (int) $this->module->id;

        return $data;
    }
}
