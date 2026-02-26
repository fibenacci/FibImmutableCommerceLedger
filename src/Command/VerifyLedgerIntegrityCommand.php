<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Command;

use Fib\ImmutableCommerceLedger\Core\Audit\LedgerVerifier;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'fib:ledger:verify',
    description: 'Verifies immutable ledger hash chain integrity.'
)]
class VerifyLedgerIntegrityCommand extends Command
{
    public function __construct(
        private readonly LedgerVerifier $verifier
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->verifier->verify();

        $output->writeln(sprintf(
            'checked=%d status=%s',
            $result['checked'],
            $result['ok'] ? 'ok' : 'tampered'
        ));

        foreach ($result['issues'] as $issue) {
            $output->writeln(' - ' . $issue);
        }

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
