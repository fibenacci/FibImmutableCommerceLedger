<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\ScheduledTask;

use Fib\ImmutableCommerceLedger\Core\Audit\LedgerMonitoringService;
use Fib\ImmutableCommerceLedger\Core\Config\LedgerSettings;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: VerifyLedgerIntegrityTask::class)]
class VerifyLedgerIntegrityTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $exceptionLogger,
        private readonly LedgerMonitoringService $monitoringService,
        private readonly LedgerSettings $settings
    ) {
        parent::__construct($scheduledTaskRepository, $exceptionLogger);
    }

    public function run(): void
    {
        if (!$this->settings->isVerifyTaskEnabled()) {
            return;
        }

        $this->monitoringService->verifyAndAlert('scheduled-task');
    }
}
