<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

class LedgerWriter
{
    private const LOCK_NAME = 'fib_immutable_ledger_chain_lock';

    public function __construct(
        private readonly Connection $connection,
        private readonly LedgerHasher $hasher
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function append(array $payload): void
    {
        $payloadHash = $this->hasher->payloadHash($payload);

        $this->connection->beginTransaction();
        $lockAcquired = false;

        try {
            $lockAcquired = $this->acquireLock();

            $previousHash = (string) ($this->connection->fetchOne(
                'SELECT `entry_hash` FROM `fib_immutable_ledger_entry` ORDER BY `sequence_no` DESC LIMIT 1'
            ) ?: str_repeat('0', 64));

            $entryHash = $this->hasher->entryHash($previousHash, $payloadHash);

            $this->connection->insert('fib_immutable_ledger_entry', [
                'id' => bin2hex(random_bytes(16)),
                'entity_name' => (string) $payload['entity'],
                'entity_pk' => (string) $payload['entityPk'],
                'operation' => (string) $payload['operation'],
                'action' => (string) $payload['action'],
                'user_id' => $this->nullableString($payload['actor']['userId'] ?? null),
                'integration_id' => $this->nullableString($payload['actor']['integrationId'] ?? null),
                'source_type' => (string) $payload['actor']['sourceType'],
                'context_scope' => (string) $payload['context']['scope'],
                'version_id' => (string) $payload['context']['versionId'],
                'payload' => json_encode($payload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                'payload_hash' => $payloadHash,
                'previous_hash' => $previousHash,
                'entry_hash' => $entryHash,
                'occurred_at' => (string) $payload['occurredAt'],
                'created_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s.v'),
            ]);

            $this->connection->commit();
        } catch (\Throwable $exception) {
            if ($this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }

            throw $exception;
        } finally {
            if ($lockAcquired) {
                $this->releaseLock();
            }
        }
    }

    /**
     * @throws Exception
     */
    private function acquireLock(): bool
    {
        $locked = $this->connection->fetchOne('SELECT GET_LOCK(:name, 5)', ['name' => self::LOCK_NAME]);

        if ((int) $locked !== 1) {
            throw new \RuntimeException('Could not acquire immutable ledger chain lock.');
        }

        return true;
    }

    private function releaseLock(): void
    {
        try {
            $this->connection->fetchOne('SELECT RELEASE_LOCK(:name)', ['name' => self::LOCK_NAME]);
        } catch (\Throwable) {
        }
    }

    private function nullableString(mixed $value): ?string
    {
        if (!\is_string($value) || $value === '') {
            return null;
        }

        return $value;
    }
}
