<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;

\defined('_JEXEC') or die;

class TemplateModel extends AdminModel
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    public $typeAlias = 'com_tz_mailer.template';

    protected $text_prefix = 'COM_TZ_MAILER';

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_tz_mailer.template', 'template', ['control' => 'jform', 'load_data' => $loadData]);

        return $form ?: false;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_tz_mailer.edit.template.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        $this->preprocessData('com_tz_mailer.template', $data);

        return $data;
    }

    /**
     * Uses the HTML compiled by the drag and drop builder as the body of builder templates.
     */
    public function save($data)
    {
        $isBuilder = ($data['editor'] ?? 'html') === 'builder';
        $html      = trim((string) ($data['builder_html'] ?? ''));
        unset($data['builder_html'], $data['builder_image']);

        if ($isBuilder) {
            $design = json_decode((string) ($data['design'] ?? ''), true);

            // Without both parts the email could not be sent or edited again, so keep what is stored.
            if ($html === '' || !\is_array($design) || empty($design['mjml'])) {
                $this->setError(Text::_('COM_TZ_MAILER_BUILDER_ERROR_NO_CONTENT'));

                return false;
            }

            $data['body'] = $html;
        }

        if (!parent::save($data)) {
            return false;
        }

        if ($isBuilder) {
            $app = Factory::getApplication();

            if (str_contains($html, 'com_tz_mailer/images/placeholder.png')) {
                $app->enqueueMessage(Text::_('COM_TZ_MAILER_BUILDER_WARNING_PLACEHOLDER_IMAGE'), 'warning');
            }

            if (!str_contains($html, '{unsubscribe_link}')) {
                $app->enqueueMessage(Text::_('COM_TZ_MAILER_BUILDER_WARNING_UNSUBSCRIBE'), 'warning');
            }
        }

        return true;
    }
}
