<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;

\defined('_JEXEC') or die;

class CampaignModel extends AdminModel
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public $typeAlias = 'com_tz_mailer.campaign';

    protected $text_prefix = 'COM_TZ_MAILER';

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_tz_mailer.campaign', 'campaign', ['control' => 'jform', 'load_data' => $loadData]);

        return $form ?: false;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_tz_mailer.edit.campaign.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        $this->preprocessData('com_tz_mailer.campaign', $data);

        return $data;
    }

    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item && isset($item->usergroups) && \is_string($item->usergroups)) {
            $item->usergroups = (array) json_decode($item->usergroups ?: '[]', true);
        }

        return $item;
    }
}
