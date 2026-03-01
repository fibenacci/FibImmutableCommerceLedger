<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\ScheduledTask;

use Fib\ImmutableCommerceLedger\Core\Audit\LedgerAnchorService;
use Fib\ImmutableCommerceLedger\Core\Config\LedgerSettings;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: DailyLedgerAnchorTask::class)]
class DailyLedgerAnchorTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $exceptionLogger,
        private readonly LedgerAnchorService $anchorService,
        private readonly LedgerSettings $settings
    ) {
        parent::__construct($scheduledTaskRepository, $exceptionLogger);
    }

    public function run(): void
    {
        if (!$this->settings->isAnchorTaskEnabled()) {
            return;
        }

        $this->anchorService->createAndPublishAnchor('scheduled-task', false);
    }
}
