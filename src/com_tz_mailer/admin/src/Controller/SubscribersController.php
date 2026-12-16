<?php

/**
 * @package     com_tz_mailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Component\TzMailer\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Router\Route;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

class SubscribersController extends AdminController
{
    /**
     * The component name; Joomla would otherwise guess com_tzmailer from the namespace.
     *
     * @var string
     */
    protected $option = 'com_tz_mailer';

    protected $text_prefix = 'COM_TZ_MAILER_SUBSCRIBERS';

    public function getModel($name = 'Subscriber', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * Marks the selected subscribers as unsubscribed so they never receive newsletters.
     */
    public function unsubscribe(): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_tz_mailer')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $ids = array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array')));

        if ($ids) {
            $db = MailerHelper::db();
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__tz_mailer_subscribers'))
                    ->set([
                        $db->quoteName('state') . ' = ' . MailerHelper::SUBSCRIBER_UNSUBSCRIBED,
                        $db->quoteName('unsubscribed_at') . ' = ' . $db->quote(\Joomla\CMS\Factory::getDate()->toSql()),
                    ])
                    ->whereIn($db->quoteName('id'), $ids)
            )->execute();
        }

        $this->setMessage(Text::plural('COM_TZ_MAILER_SUBSCRIBERS_N_UNSUBSCRIBED', \count($ids)));
        $this->setRedirect(Route::_('index.php?option=com_tz_mailer&view=subscribers', false));
    }

    /**
     * Downloads all subscribers as a CSV file.
     */
    public function export(): void
    {
        $this->checkToken();

        if (!$this->app->getIdentity()->authorise('core.manage', 'com_tz_mailer')) {
            throw new \Joomla\CMS\Access\Exception\NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $db   = MailerHelper::db();
        $rows = $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName(['email', 'name', 'state', 'created', 'confirmed_at', 'unsubscribed_at']))
                ->from($db->quoteName('#__tz_mailer_subscribers'))
                ->order($db->quoteName('id'))
        )->loadRowList();

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="subscribers-' . date('Ymd') . '.csv"', true);
        $this->app->sendHeaders();

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['email', 'name', 'state', 'created', 'confirmed_at', 'unsubscribed_at'], ',', '"', '\\');

        $states = [1 => 'subscribed', 0 => 'pending', -1 => 'unsubscribed'];

        foreach ($rows as $row) {
            $row[2] = $states[(int) $row[2]] ?? (string) $row[2];

            // Neutralise spreadsheet formulas.
            $row = array_map(static fn ($v) => \is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $row);
            fputcsv($out, $row, ',', '"', '\\');
        }

        fclose($out);
        $this->app->close();
    }
}
