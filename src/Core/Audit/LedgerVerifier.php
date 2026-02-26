<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Doctrine\DBAL\Connection;

class LedgerVerifier
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LedgerHasher $hasher
    ) {
    }

    /**
     * @return array{ok: bool, checked: int, issues: list<string>}
     */
    public function verify(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT `sequence_no`, `payload`, `payload_hash`, `previous_hash`, `entry_hash` FROM `fib_immutable_ledger_entry` ORDER BY `sequence_no` ASC'
        );

        $expectedPrevious = str_repeat('0', 64);
        $previousSequence = 0;
        $issues = [];
        $checked = 0;

        foreach ($rows as $row) {
            ++$checked;

            $sequenceNo = (int) ($row['sequence_no'] ?? 0);
            if ($previousSequence > 0 && $sequenceNo !== ($previousSequence + 1)) {
                $issues[] = sprintf(
                    'Sequence gap or reorder detected at sequence %d (expected %d).',
                    $sequenceNo,
                    $previousSequence + 1
                );
            }
            $previousSequence = $sequenceNo;

            $payloadJson = (string) ($row['payload'] ?? '{}');
            try {
                $payload = json_decode($payloadJson, true, 512, \JSON_THROW_ON_ERROR);
            } catch (\Throwable $exception) {
                $issues[] = sprintf('Invalid payload JSON at sequence %d: %s', $sequenceNo, $exception->getMessage());

                continue;
            }

            if (!\is_array($payload)) {
                $issues[] = sprintf('Invalid payload JSON type at sequence %d.', $sequenceNo);

                continue;
            }

            $calculatedPayloadHash = $this->hasher->payloadHash($payload);
            $storedPayloadHash = (string) ($row['payload_hash'] ?? '');
            if (!hash_equals($storedPayloadHash, $calculatedPayloadHash)) {
                $issues[] = sprintf('Payload hash mismatch at sequence %d.', $sequenceNo);
            }

            $storedPreviousHash = (string) ($row['previous_hash'] ?? '');
            if (!hash_equals($storedPreviousHash, $expectedPrevious)) {
                $issues[] = sprintf('Previous hash mismatch at sequence %d.', $sequenceNo);
            }

            $calculatedEntryHash = $this->hasher->entryHash($expectedPrevious, $calculatedPayloadHash);
            $storedEntryHash = (string) ($row['entry_hash'] ?? '');
            if (!hash_equals($storedEntryHash, $calculatedEntryHash)) {
                $issues[] = sprintf('Entry hash mismatch at sequence %d.', $sequenceNo);
            }

            $expectedPrevious = $storedEntryHash;
        }

        return [
            'ok' => empty($issues),
            'checked' => $checked,
            'issues' => $issues,
        ];
    }
}
