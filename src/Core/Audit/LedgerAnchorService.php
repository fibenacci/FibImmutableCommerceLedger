<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Doctrine\DBAL\Connection;
use Fib\ImmutableCommerceLedger\Core\Config\LedgerSettings;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LedgerAnchorService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LedgerReadService $ledgerReadService,
        private readonly LedgerVerifier $verifier,
        private readonly LedgerSettings $settings,
        private readonly LoggerInterface $logger,
        private readonly HttpClientInterface $httpClient
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function createAndPublishAnchor(string $trigger = 'manual', bool $force = false): array
    {
        $latest = $this->ledgerReadService->getLatestHashState();
        if ($latest === null) {
            return [
                'ok' => true,
                'status' => 'skipped-empty-ledger',
                'trigger' => $trigger,
            ];
        }

        $verification = null;
        if ($this->settings->shouldAnchorRequireCleanChain()) {
            $verification = $this->verifier->verify();

            if (!$verification['ok'] && !$force) {
                return [
                    'ok' => false,
                    'status' => 'blocked-integrity-failure',
                    'trigger' => $trigger,
                    'verification' => $verification,
                ];
            }
        }

        $anchorPayload = [
            'schemaVersion' => 1,
            'anchorDate' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d'),
            'anchoredAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            'trigger' => $trigger,
            'tail' => [
                'sequenceNo' => $latest['sequenceNo'],
                'entryHash' => $latest['entryHash'],
            ],
            'verification' => $verification ? [
                'ok' => $verification['ok'],
                'checked' => $verification['checked'],
                'issues' => $verification['issues'],
            ] : null,
        ];

        $payloadJson = json_encode($anchorPayload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        $payloadHash = hash('sha256', $payloadJson);
        $anchorId = bin2hex(random_bytes(16));

        $transport = 'local';
        $status = 'stored';
        $responseCode = null;
        $errorMessage = null;
        $publishedAt = null;

        $webhookUrl = $this->settings->getAnchorWebhookUrl();
        if (!empty($webhookUrl)) {
            $transport = 'webhook';

            $headers = ['Content-Type' => 'application/json'];
            $secret = $this->settings->getWebhookSharedSecret();
            if ($secret !== null) {
                $headers['X-Fib-Ledger-Signature'] = hash_hmac('sha256', $payloadJson, $secret);
            }

            try {
                $response = $this->httpClient->request('POST', $webhookUrl, [
                    'headers' => $headers,
                    'body' => $payloadJson,
                    'timeout' => $this->settings->getWebhookTimeoutSeconds(),
                ]);
                $responseCode = $response->getStatusCode();
                $status = $responseCode >= 200 && $responseCode < 300 ? 'published' : 'failed';
                $publishedAt = $status === 'published' ? (new \DateTimeImmutable())->format('Y-m-d H:i:s.v') : null;
            } catch (\Throwable $exception) {
                $status = 'failed';
                $errorMessage = $exception->getMessage();
                $this->logger->error('Ledger anchor webhook failed', ['exception' => $exception, 'url' => $webhookUrl]);
            }
        }

        $anchoredAt = new \DateTimeImmutable();

        $this->connection->insert('fib_immutable_ledger_anchor', [
            'id' => $anchorId,
            'anchor_date' => $anchorPayload['anchorDate'],
            'last_sequence_no' => $latest['sequenceNo'],
            'last_entry_hash' => $latest['entryHash'],
            'payload' => $payloadJson,
            'payload_hash' => $payloadHash,
            'status' => $status,
            'transport' => $transport,
            'anchored_at' => $anchoredAt->format('Y-m-d H:i:s.v'),
            'published_at' => $publishedAt,
            'response_code' => $responseCode,
            'error_message' => $errorMessage,
            'created_at' => $anchoredAt->format('Y-m-d H:i:s.v'),
        ]);

        return [
            'ok' => $status !== 'failed',
            'status' => $status,
            'trigger' => $trigger,
            'transport' => $transport,
            'anchorId' => $anchorId,
            'tail' => $anchorPayload['tail'],
            'responseCode' => $responseCode,
            'errorMessage' => $errorMessage,
            'verification' => $verification,
        ];
    }
}
