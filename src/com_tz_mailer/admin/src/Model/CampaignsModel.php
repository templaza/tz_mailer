<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Model;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class CampaignsModel extends ListModel
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public function __construct($config = [], ...$args)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'a.id', 'title', 'a.title', 'status', 'a.status', 'created', 'a.created', 'queued_at', 'a.queued_at'];
        }

        parent::__construct($config, ...$args);
    }

    protected function populateState($ordering = 'a.id', $direction = 'desc')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search') . ':' . $this->getState('filter.status');

        return parent::getStoreId($id);
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['a.id', 'a.title', 'a.template_id', 'a.status', 'a.total', 'a.sent', 'a.failed', 'a.created', 'a.queued_at', 'a.completed_at', 'a.checked_out', 'a.checked_out_time']))
            ->select($db->quoteName('t.title', 'template_title'))
            ->select($db->quoteName('uc.name', 'editor'))
            ->from($db->quoteName('#__tz_mailer_campaigns', 'a'))
            ->join('LEFT', $db->quoteName('#__tz_mailer_templates', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('a.template_id'))
            ->join('LEFT', $db->quoteName('#__users', 'uc'), $db->quoteName('uc.id') . ' = ' . $db->quoteName('a.checked_out'));

        $status = (string) $this->getState('filter.status');

        if ($status !== '') {
            $query->where($db->quoteName('a.status') . ' = :status')->bind(':status', $status);
        }

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $id = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
            } else {
                $like = '%' . $search . '%';
                $query->where($db->quoteName('a.title') . ' LIKE :s')->bind(':s', $like);
            }
        }

        $query->order($db->escape($this->getState('list.ordering', 'a.id')) . ' ' . $db->escape($this->getState('list.direction', 'DESC')));

        return $query;
    }
}
