<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1761800000CreateImmutableLedgerTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1761800000;
    }

    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<SQL
            CREATE TABLE IF NOT EXISTS `fib_immutable_ledger_entry` (
                `id` VARCHAR(32) NOT NULL,
                `sequence_no` BIGINT NOT NULL AUTO_INCREMENT,
                `entity_name` VARCHAR(128) NOT NULL,
                `entity_pk` VARCHAR(255) NOT NULL,
                `operation` VARCHAR(16) NOT NULL,
                `action` VARCHAR(64) NOT NULL,
                `user_id` VARCHAR(32) NULL,
                `integration_id` VARCHAR(32) NULL,
                `source_type` VARCHAR(64) NOT NULL,
                `context_scope` VARCHAR(32) NOT NULL,
                `version_id` VARCHAR(32) NOT NULL,
                `payload` JSON NOT NULL,
                `payload_hash` CHAR(64) NOT NULL,
                `previous_hash` CHAR(64) NOT NULL,
                `entry_hash` CHAR(64) NOT NULL,
                `occurred_at` DATETIME(3) NOT NULL,
                `tamper_note` LONGTEXT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq.fib_immutable_ledger_entry.sequence_no` (`sequence_no`),
                UNIQUE KEY `uniq.fib_immutable_ledger_entry.entry_hash` (`entry_hash`),
                KEY `idx.fib_immutable_ledger_entry.entity` (`entity_name`, `entity_pk`),
                KEY `idx.fib_immutable_ledger_entry.occurred_at` (`occurred_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function updateDestructive(Connection $connection): void
    {
    }
}
