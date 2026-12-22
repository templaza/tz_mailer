<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/**
 * Installer script: checks requirements and generates a cron secret key on first install.
 */
class Com_Tz_MailerInstallerScript
{
    /**
     * OpenAI models that have been shut down, mapped to the replacement OpenAI recommends.
     * See https://developers.openai.com/api/docs/deprecations
     */
    private const RETIRED_OPENAI_MODELS = [
        'gpt-5'                 => 'gpt-6.2-sol',
        'gpt-5-2025-08-07'      => 'gpt-6.2-sol',
        'gpt-5-mini'            => 'gpt-6.1-terra',
        'gpt-5-mini-2025-08-07' => 'gpt-6.1-terra',
        'gpt-5-nano'            => 'gpt-6-luna',
        'gpt-5-nano-2025-08-07' => 'gpt-6-luna',
        'gpt-5-chat-latest'     => 'gpt-5.6-sol',
    ];

    private string $minimumJoomla = '5.0.0';

    private string $minimumPhp = '8.1.0';

    public function preflight(string $type, InstallerAdapter $parent): bool
    {
        if (version_compare(PHP_VERSION, $this->minimumPhp, '<')) {
            Factory::getApplication()->enqueueMessage(sprintf('TZ Mailer requires PHP %s or later.', $this->minimumPhp), 'error');

            return false;
        }

        if (version_compare(JVERSION, $this->minimumJoomla, '<')) {
            Factory::getApplication()->enqueueMessage(sprintf('TZ Mailer requires Joomla %s or later.', $this->minimumJoomla), 'error');

            return false;
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $parent): void
    {
        if ($type !== 'install' && $type !== 'update') {
            return;
        }

        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['extension_id', 'params']))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_tz_mailer'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'));
        $row = $db->setQuery($query)->loadObject();

        if (!$row) {
            return;
        }

        $params  = new Registry($row->params ?: '{}');
        $changed = false;

        // Move sites off OpenAI models that have been shut down, so AI writing keeps working after an update.
        $openAiModel = trim((string) $params->get('openai_model', ''));

        if (isset(self::RETIRED_OPENAI_MODELS[$openAiModel])) {
            $params->set('openai_model', self::RETIRED_OPENAI_MODELS[$openAiModel]);
            $changed = true;
        }

        if ((string) $params->get('cron_key', '') !== '') {
            if ($changed) {
                $this->saveParams($db, (int) $row->extension_id, $params);
            }

            return;
        }

        $defaults = [
            'batch_size'      => 50,
            'send_delay'      => 0,
            'max_attempts'    => 3,
            'cron_enabled'    => 1,
            'double_optin'    => 1,
            'ai_provider'     => 'anthropic',
            'anthropic_model' => 'claude-opus-5-5',
            'openai_model'    => 'gpt-6.2-sol',
            'openai_base_url' => 'https://api.openai.com/v1',
            'ai_timeout'      => 180,
        ];

        foreach ($defaults as $key => $value) {
            if (!$params->exists($key)) {
                $params->set($key, $value);
            }
        }

        $params->set('cron_key', bin2hex(random_bytes(24)));

        $this->saveParams($db, (int) $row->extension_id, $params);
    }

    private function saveParams(DatabaseInterface $db, int $extensionId, Registry $params): void
    {
        $update = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote($params->toString()))
            ->where($db->quoteName('extension_id') . ' = ' . $extensionId);
        $db->setQuery($update)->execute();
    }
}
