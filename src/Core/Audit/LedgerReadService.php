<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Doctrine\DBAL\Connection;

class LedgerReadService
{
    public function __construct(
        private readonly Connection $connection
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        $row = $this->connection->fetchAssociative(<<<SQL
            SELECT
                COUNT(*) AS total_entries,
                COALESCE(MAX(sequence_no), 0) AS last_sequence_no,
                MAX(entry_hash) AS any_last_hash_unsafe,
                MAX(occurred_at) AS last_occurred_at
            FROM fib_immutable_ledger_entry
        SQL) ?: [];

        $latest = $this->getLatestHashState();

        return [
            'totalEntries' => (int) ($row['total_entries'] ?? 0),
            'lastSequenceNo' => (int) ($latest['sequenceNo'] ?? 0),
            'lastEntryHash' => $latest['entryHash'] ?? null,
            'lastOccurredAt' => $row['last_occurred_at'] ?? null,
            'operationCounts' => $this->getOperationCounts(),
            'topEntities' => $this->getTopEntities(),
            'latestAnchor' => $this->getLatestAnchor(),
        ];
    }

    /**
     * @return array{sequenceNo:int,entryHash:string}|null
     */
    public function getLatestHashState(): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT `sequence_no`, `entry_hash` FROM `fib_immutable_ledger_entry` ORDER BY `sequence_no` DESC LIMIT 1'
        );

        if ($row === false) {
            return null;
        }

        return [
            'sequenceNo' => (int) $row['sequence_no'],
            'entryHash' => (string) $row['entry_hash'],
        ];
    }

    /**
     * @return array<string, int>
     */
    public function getOperationCounts(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT `operation`, COUNT(*) AS `cnt` FROM `fib_immutable_ledger_entry` GROUP BY `operation`'
        );

        $counts = [
            'insert' => 0,
            'update' => 0,
            'delete' => 0,
        ];

        foreach ($rows as $row) {
            $operation = (string) ($row['operation'] ?? '');
            if ($operation === '') {
                continue;
            }

            $counts[$operation] = (int) ($row['cnt'] ?? 0);
        }

        return $counts;
    }

    /**
     * @return list<array{name:string,count:int}>
     */
    public function getTopEntities(int $limit = 10): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT `entity_name`, COUNT(*) AS `cnt` FROM `fib_immutable_ledger_entry` GROUP BY `entity_name` ORDER BY `cnt` DESC, `entity_name` ASC LIMIT :limit',
            ['limit' => $limit],
            ['limit' => \PDO::PARAM_INT]
        );

        $result = [];

        foreach ($rows as $row) {
            $result[] = [
                'name' => (string) ($row['entity_name'] ?? ''),
                'count' => (int) ($row['cnt'] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLatestAnchor(): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT `anchor_date`, `last_sequence_no`, `last_entry_hash`, `status`, `transport`, `published_at`, `anchored_at`, `response_code`, `error_message` FROM `fib_immutable_ledger_anchor` ORDER BY `anchored_at` DESC LIMIT 1'
        );

        if ($row === false) {
            return null;
        }

        return [
            'anchorDate' => $row['anchor_date'] ?? null,
            'lastSequenceNo' => (int) ($row['last_sequence_no'] ?? 0),
            'lastEntryHash' => $row['last_entry_hash'] ?? null,
            'status' => $row['status'] ?? null,
            'transport' => $row['transport'] ?? null,
            'publishedAt' => $row['published_at'] ?? null,
            'anchoredAt' => $row['anchored_at'] ?? null,
            'responseCode' => isset($row['response_code']) ? (int) $row['response_code'] : null,
            'errorMessage' => $row['error_message'] ?? null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchExportRows(): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT * FROM `fib_immutable_ledger_entry` ORDER BY `sequence_no` ASC'
        );
    }
}
