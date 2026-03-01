<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class VerifyLedgerIntegrityTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'fib_immutable_commerce_ledger.verify_integrity';
    }

    public static function getDefaultInterval(): int
    {
        return self::HOURLY;
    }

    public static function shouldRescheduleOnFailure(): bool
    {
        return true;
    }
}
