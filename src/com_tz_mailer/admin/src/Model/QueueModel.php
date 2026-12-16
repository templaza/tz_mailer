<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Model;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

class QueueModel extends ListModel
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
            $config['filter_fields'] = ['id', 'a.id', 'email', 'a.email', 'status', 'a.status', 'campaign_id', 'a.campaign_id', 'sent_at', 'a.sent_at', 'attempts', 'a.attempts'];
        }

        parent::__construct($config, ...$args);
    }

    protected function populateState($ordering = 'a.id', $direction = 'desc')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->getState('filter.search') . ':' . $this->getState('filter.status') . ':' . $this->getState('filter.campaign_id');

        return parent::getStoreId($id);
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->select($db->quoteName('c.title', 'campaign_title'))
            ->from($db->quoteName('#__tz_mailer_queue', 'a'))
            ->join('LEFT', $db->quoteName('#__tz_mailer_campaigns', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.campaign_id'));

        $status = (string) $this->getState('filter.status');

        if (is_numeric($status)) {
            $status = (int) $status;
            $query->where($db->quoteName('a.status') . ' = :status')->bind(':status', $status, ParameterType::INTEGER);
        }

        $campaign = (int) $this->getState('filter.campaign_id');

        if ($campaign > 0) {
            $query->where($db->quoteName('a.campaign_id') . ' = :cid')->bind(':cid', $campaign, ParameterType::INTEGER);
        }

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where('(' . $db->quoteName('a.email') . ' LIKE :s1 OR ' . $db->quoteName('a.name') . ' LIKE :s2)')
                ->bind(':s1', $like)
                ->bind(':s2', $like);
        }

        $query->order($db->escape($this->getState('list.ordering', 'a.id')) . ' ' . $db->escape($this->getState('list.direction', 'DESC')));

        return $query;
    }

    /**
     * Puts failed items back into the queue.
     *
     * @param   int[]  $ids  Queue ids; empty means every failed item.
     */
    public function retry(array $ids = []): int
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__tz_mailer_queue'))
            ->set([
                $db->quoteName('status') . ' = ' . MailerHelper::QUEUE_PENDING,
                $db->quoteName('attempts') . ' = 0',
                $db->quoteName('last_error') . ' = ' . $db->quote(''),
            ])
            ->where($db->quoteName('status') . ' = ' . MailerHelper::QUEUE_FAILED);

        if ($ids) {
            $query->whereIn($db->quoteName('id'), array_map('intval', $ids));
        }

        $db->setQuery($query)->execute();
        $count = $db->getAffectedRows();

        foreach ($this->campaignIds($ids) as $cid) {
            MailerHelper::refreshCampaign($cid);
        }

        return $count;
    }

    /**
     * @param   int[]  $ids
     */
    public function delete(array $ids): int
    {
        if (!$ids) {
            return 0;
        }

        $ids       = array_map('intval', $ids);
        $campaigns = $this->campaignIds($ids);
        $db        = $this->getDatabase();
        $query     = $db->getQuery(true)
            ->delete($db->quoteName('#__tz_mailer_queue'))
            ->whereIn($db->quoteName('id'), $ids);
        $db->setQuery($query)->execute();
        $count = $db->getAffectedRows();

        foreach ($campaigns as $cid) {
            MailerHelper::refreshCampaign($cid);
        }

        return $count;
    }

    /**
     * @param   int[]  $ids
     *
     * @return  int[]
     */
    private function campaignIds(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('campaign_id'))
            ->from($db->quoteName('#__tz_mailer_queue'));

        if ($ids) {
            $query->whereIn($db->quoteName('id'), array_map('intval', $ids));
        }

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }
}
