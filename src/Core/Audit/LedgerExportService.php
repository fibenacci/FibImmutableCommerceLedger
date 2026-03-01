<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Fib\ImmutableCommerceLedger\Core\Config\LedgerSettings;

class LedgerExportService
{
    public function __construct(
        private readonly LedgerReadService $ledgerReadService,
        private readonly LedgerSettings $settings
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function export(?string $directory = null, string $format = 'jsonl'): array
    {
        $rows = $this->ledgerReadService->fetchExportRows();
        $format = strtolower($format);
        if (!\in_array($format, ['jsonl', 'csv'], true)) {
            throw new \InvalidArgumentException('Unsupported export format. Use jsonl or csv.');
        }

        $targetDir = $directory;
        if (empty($targetDir)) {
            $targetDir = $this->settings->getExportDirectory();
        }

        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new \RuntimeException(sprintf('Could not create export directory: %s', $targetDir));
        }

        $stamp = (new \DateTimeImmutable())->format('Ymd_His');
        $baseName = 'fib_immutable_ledger_export_' . $stamp;
        $dataFile = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $baseName . '.' . $format;
        $manifestFile = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $baseName . '.manifest.json';
        $checksumFile = rtrim($targetDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $baseName . '.sha256';

        if ($format === 'jsonl') {
            $this->writeJsonl($dataFile, $rows);
        } else {
            $this->writeCsv($dataFile, $rows);
        }

        $checksum = hash_file('sha256', $dataFile);
        if ($checksum === false) {
            throw new \RuntimeException('Could not calculate export checksum.');
        }

        file_put_contents($checksumFile, $checksum . '  ' . basename($dataFile) . \PHP_EOL);

        $firstSequence = isset($rows[0]['sequence_no']) ? (int) $rows[0]['sequence_no'] : null;
        $lastSequence = !empty($rows) ? (int) $rows[\count($rows) - 1]['sequence_no'] : null;
        $manifest = [
            'schemaVersion' => 1,
            'generatedAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            'format' => $format,
            'rowCount' => \count($rows),
            'firstSequenceNo' => $firstSequence,
            'lastSequenceNo' => $lastSequence,
            'checksumSha256' => $checksum,
            'dataFile' => basename($dataFile),
            'checksumFile' => basename($checksumFile),
        ];

        $secret = $this->settings->getExportHmacSecret();
        if ($secret !== null) {
            $manifest['hmacSha256'] = hash_hmac('sha256', json_encode($manifest, \JSON_THROW_ON_ERROR), $secret);
            $manifest['signatureType'] = 'hmac-sha256';
        }

        file_put_contents(
            $manifestFile,
            json_encode($manifest, \JSON_THROW_ON_ERROR | \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . \PHP_EOL
        );

        return [
            'ok' => true,
            'directory' => $targetDir,
            'dataFile' => $dataFile,
            'manifestFile' => $manifestFile,
            'checksumFile' => $checksumFile,
            'rowCount' => \count($rows),
            'checksumSha256' => $checksum,
            'format' => $format,
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function writeJsonl(string $filePath, array $rows): void
    {
        $handle = fopen($filePath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Could not open JSONL export file.');
        }

        try {
            foreach ($rows as $row) {
                fwrite($handle, json_encode($row, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . \PHP_EOL);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function writeCsv(string $filePath, array $rows): void
    {
        $handle = fopen($filePath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('Could not open CSV export file.');
        }

        try {
            $columns = [
                'id',
                'sequence_no',
                'entity_name',
                'entity_pk',
                'operation',
                'action',
                'user_id',
                'integration_id',
                'source_type',
                'context_scope',
                'version_id',
                'payload',
                'payload_hash',
                'previous_hash',
                'entry_hash',
                'occurred_at',
                'created_at',
            ];

            fputcsv($handle, $columns);

            foreach ($rows as $row) {
                $line = [];
                foreach ($columns as $column) {
                    $line[] = isset($row[$column]) ? (string) $row[$column] : '';
                }
                fputcsv($handle, $line);
            }
        } finally {
            fclose($handle);
        }
    }
}
