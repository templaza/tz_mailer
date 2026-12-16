<?php

/**
 * @package     plg_console_tzmailer
 * @copyright   Copyright (C) 2026 TemPlaza. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Templaza\Plugin\Console\TzMailer\Command;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\Console\Command\AbstractCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Templaza\Component\TzMailer\Administrator\Helper\MailerHelper;

\defined('_JEXEC') or die;

/**
 * php cli/joomla.php tzmailer:send [--limit=N]
 */
class SendCommand extends AbstractCommand
{
    protected static $defaultName = 'tzmailer:send';

    protected function configure(): void
    {
        $this->setDescription('Send the next batch of queued TZ Mailer newsletters.');
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Number of emails to send (defaults to the component setting).');
        $this->setHelp("<info>%command.name%</info> sends the next batch of queued newsletter emails.\n\n  <info>php %command.full_name% --limit=100</info>");
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!ComponentHelper::isEnabled('com_tz_mailer')) {
            $io->error('The TZ Mailer component is not installed or is disabled.');

            return 1;
        }

        $limit  = (int) $input->getOption('limit');
        $result = MailerHelper::processQueue($limit > 0 ? $limit : null);

        if ($result['locked']) {
            $io->warning('Another TZ Mailer run is still in progress.');

            return 0;
        }

        $io->success(sprintf(
            'Processed %d: %d sent, %d failed, %d left in the queue.',
            $result['processed'],
            $result['sent'],
            $result['failed'],
            $result['remaining']
        ));

        return 0;
    }
}
