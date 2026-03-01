<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1761800100CreateImmutableLedgerAnchorTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1761800100;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<SQL
            CREATE TABLE IF NOT EXISTS `fib_immutable_ledger_anchor` (
                `id` VARCHAR(32) NOT NULL,
                `anchor_date` DATE NOT NULL,
                `last_sequence_no` BIGINT NOT NULL,
                `last_entry_hash` CHAR(64) NOT NULL,
                `payload` JSON NOT NULL,
                `payload_hash` CHAR(64) NOT NULL,
                `status` VARCHAR(32) NOT NULL,
                `transport` VARCHAR(32) NOT NULL,
                `anchored_at` DATETIME(3) NOT NULL,
                `published_at` DATETIME(3) NULL,
                `response_code` INT NULL,
                `error_message` LONGTEXT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx.fib_immutable_ledger_anchor.anchor_date` (`anchor_date`),
                KEY `idx.fib_immutable_ledger_anchor.status` (`status`),
                KEY `idx.fib_immutable_ledger_anchor.anchored_at` (`anchored_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
