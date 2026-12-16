<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Model;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

class DashboardModel extends BaseDatabaseModel
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    /**
     * @return  array<string, int>
     */
    public function getStats(): array
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([$db->quoteName('status'), 'COUNT(*) AS ' . $db->quoteName('total')])
            ->from($db->quoteName('#__tz_mailer_queue'))
            ->group($db->quoteName('status'));
        $queue = $db->setQuery($query)->loadAssocList('status', 'total');

        $query = $db->getQuery(true)
            ->select([$db->quoteName('state'), 'COUNT(*) AS ' . $db->quoteName('total')])
            ->from($db->quoteName('#__tz_mailer_subscribers'))
            ->group($db->quoteName('state'));
        $subs = $db->setQuery($query)->loadAssocList('state', 'total');

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tz_mailer_campaigns'))
            ->whereIn($db->quoteName('status'), ['queued', 'sending'], \Joomla\Database\ParameterType::STRING);
        $active = (int) $db->setQuery($query)->loadResult();

        return [
            'pending'          => (int) ($queue[MailerHelper::QUEUE_PENDING] ?? 0),
            'sent'             => (int) ($queue[MailerHelper::QUEUE_SENT] ?? 0),
            'failed'           => (int) ($queue[MailerHelper::QUEUE_FAILED] ?? 0),
            'subscribers'      => (int) ($subs[MailerHelper::SUBSCRIBER_ACTIVE] ?? 0),
            'unconfirmed'      => (int) ($subs[MailerHelper::SUBSCRIBER_PENDING] ?? 0),
            'unsubscribed'     => (int) ($subs[MailerHelper::SUBSCRIBER_UNSUBSCRIBED] ?? 0),
            'active_campaigns' => $active,
        ];
    }
}
