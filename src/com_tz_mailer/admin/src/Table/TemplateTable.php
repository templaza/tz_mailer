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

class TemplateTable extends Table
{
    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        $this->setColumnAlias('published', 'state');

        parent::__construct('#__tz_mailer_templates', 'id', $db, $dispatcher);
    }

    public function check()
    {
        $this->title = trim((string) $this->title);

        if ($this->title === '') {
            $this->setError(Text::_('COM_TZ_MAILER_ERROR_TITLE_REQUIRED'));

            return false;
        }

        $this->body   = (string) $this->body;
        $this->editor = $this->editor === 'builder' ? 'builder' : 'html';

        if ($this->editor === 'html') {
            $this->design = null;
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
