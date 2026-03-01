<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Command;

use Fib\ImmutableCommerceLedger\Core\Audit\LedgerAnchorService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'fib:ledger:anchor',
    description: 'Creates and publishes a ledger hash anchor (webhook/local).'
)]
class AnchorLedgerCommand extends Command
{
    public function __construct(
        private readonly LedgerAnchorService $anchorService
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'force',
            null,
            InputOption::VALUE_NONE,
            'Force anchoring even if integrity verification fails.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->anchorService->createAndPublishAnchor('cli', (bool) $input->getOption('force'));

        $output->writeln(json_encode($result, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES));

        return ($result['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }
}
