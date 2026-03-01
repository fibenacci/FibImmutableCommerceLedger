<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\ScheduledTask;

use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask;

class DailyLedgerAnchorTask extends ScheduledTask
{
    public static function getTaskName(): string
    {
        return 'fib_immutable_commerce_ledger.daily_anchor';
    }

    public static function getDefaultInterval(): int
    {
        return self::DAILY;
    }

    public static function shouldRescheduleOnFailure(): bool
    {
        return true;
    }
}
