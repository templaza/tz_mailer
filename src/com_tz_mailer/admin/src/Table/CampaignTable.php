<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

\defined('_JEXEC') or die;

class CampaignTable extends Table
{
    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__tz_mailer_campaigns', 'id', $db, $dispatcher);
    }

    public function bind($src, $ignore = [])
    {
        $src = (array) $src;

        if (isset($src['usergroups']) && \is_array($src['usergroups'])) {
            $src['usergroups'] = json_encode(array_values(array_unique(array_map('intval', $src['usergroups']))));
        }

        return parent::bind($src, $ignore);
    }

    public function check()
    {
        $this->title = trim((string) $this->title);

        if ($this->title === '') {
            $this->setError(Text::_('COM_TZ_MAILER_ERROR_TITLE_REQUIRED'));

            return false;
        }

        if ((int) $this->template_id <= 0) {
            $this->setError(Text::_('COM_TZ_MAILER_ERROR_TEMPLATE_REQUIRED'));

            return false;
        }

        if (!$this->usergroups) {
            $this->usergroups = '[]';
        }

        if (!$this->status) {
            $this->status = 'draft';
        }

        return parent::check();
    }

    public function store($updateNulls = true)
    {
        $date = Factory::getDate()->toSql();
        $user = Factory::getApplication()->getIdentity();

        if ($this->id) {
            $this->modified    = $date;
            $this->modified_by = $user ? (int) $user->id : 0;
        } else {
            $this->created    = $this->created ?: $date;
            $this->created_by = $this->created_by ?: ($user ? (int) $user->id : 0);
        }

        return parent::store($updateNulls);
    }
}
