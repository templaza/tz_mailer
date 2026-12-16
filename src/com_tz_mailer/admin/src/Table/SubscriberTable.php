<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class SubscriberTable extends Table
{
    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->setColumnAlias('published', 'state');

        parent::__construct('#__tz_mailer_subscribers', 'id', $db, $dispatcher);
    }

    public function check()
    {
        $this->email = strtolower(trim((string) $this->email));
        $this->name  = trim((string) $this->name);

        if (!MailHelper::isEmailAddress($this->email)) {
            $this->setError(Text::_('COM_TZ_MAILER_ERROR_INVALID_EMAIL'));

            return false;
        }

        $db    = $this->getDbo();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName($this->_tbl))
            ->where($db->quoteName('email') . ' = ' . $db->quote($this->email))
            ->where($db->quoteName('id') . ' <> ' . (int) $this->id);

        if ($db->setQuery($query)->loadResult()) {
            $this->setError(Text::_('COM_TZ_MAILER_ERROR_EMAIL_EXISTS'));

            return false;
        }

        return parent::check();
    }

    public function store($updateNulls = true)
    {
        $now = Factory::getDate()->toSql();

        if (!$this->id) {
            $this->created = $this->created ?: $now;
        }

        if ((int) $this->state === 1 && empty($this->confirmed_at)) {
            $this->confirmed_at = $now;
        }

        if ((int) $this->state === -1 && empty($this->unsubscribed_at)) {
            $this->unsubscribed_at = $now;
        }

        return parent::store($updateNulls);
    }
}
