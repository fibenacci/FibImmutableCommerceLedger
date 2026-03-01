<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Fib\ImmutableCommerceLedger\Core\Config\LedgerSettings;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class LedgerAlertService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly LedgerSettings $settings,
        private readonly HttpClientInterface $httpClient
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function notify(string $event, array $payload): void
    {
        $message = [
            'event' => $event,
            'occurredAt' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'payload' => $payload,
        ];

        $this->logger->critical('Immutable ledger alert', $message);

        $webhookUrl = $this->settings->getAlertWebhookUrl();
        if (empty($webhookUrl)) {
            return;
        }

        $body = json_encode($message, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        $headers = ['Content-Type' => 'application/json'];
        $secret = $this->settings->getWebhookSharedSecret();

        if ($secret !== null) {
            $headers['X-Fib-Ledger-Signature'] = hash_hmac('sha256', $body, $secret);
        }

        try {
            $this->httpClient->request('POST', $webhookUrl, [
                'headers' => $headers,
                'body' => $body,
                'timeout' => $this->settings->getWebhookTimeoutSeconds(),
            ])->getStatusCode();
        } catch (\Throwable $exception) {
            $this->logger->error('Immutable ledger alert webhook failed', [
                'exception' => $exception,
                'url' => $webhookUrl,
            ]);
        }
    }
}
