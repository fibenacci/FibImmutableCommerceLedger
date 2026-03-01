<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Command;

use Fib\ImmutableCommerceLedger\Core\Audit\LedgerExportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'fib:ledger:export',
    description: 'Exports immutable ledger entries with checksum/manifest (JSONL or CSV).'
)]
class ExportLedgerCommand extends Command
{
    public function __construct(
        private readonly LedgerExportService $exportService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'format',
            null,
            InputOption::VALUE_REQUIRED,
            'Export format: jsonl|csv',
            'jsonl'
        );

        $this->addOption(
            'dir',
            null,
            InputOption::VALUE_REQUIRED,
            'Target directory (optional)'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->exportService->export(
            $input->getOption('dir') ?: null,
            (string) $input->getOption('format')
        );

        $output->writeln(sprintf(
            'ok rowCount=%d format=%s file=%s manifest=%s checksum=%s',
            $result['rowCount'],
            $result['format'],
            $result['dataFile'],
            $result['manifestFile'],
            $result['checksumFile']
        ));

        return self::SUCCESS;
    }
}
