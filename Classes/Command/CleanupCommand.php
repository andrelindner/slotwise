<?php

declare(strict_types=1);

namespace AndreLindner\Slotwise\Command;

use AndreLindner\Slotwise\Domain\Config;
use AndreLindner\Slotwise\Domain\Store;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * Datensparsamkeit: vergangene Buchungen nach Ablauf der Aufbewahrungsfrist löschen.
 */
final class CleanupCommand extends Command
{
    public function __construct(private readonly Store $store, private readonly SiteFinder $siteFinder)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('days', null, InputOption::VALUE_REQUIRED, 'Aufbewahrung in Tagen (Standard: Einstellung slotwise.retentionDays)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = (int)$input->getOption('days');
        if ($days <= 0) {
            $sites = $this->siteFinder->getAllSites();
            $days = $sites ? Config::fromSite(reset($sites))->retentionDays() : 180;
        }
        $count = $this->store->deleteBookingsBefore(time() - $days * 86400);
        $output->writeln(sprintf('%d Buchung(en) gelöscht, die vor mehr als %d Tagen endeten.', $count, $days));
        return Command::SUCCESS;
    }
}
