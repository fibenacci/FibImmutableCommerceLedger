<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Config;

use Shopware\Core\System\SystemConfig\SystemConfigService;

class LedgerSettings
{
    private const CONFIG_PREFIX = 'FibImmutableCommerceLedger.config.';

    public function __construct(
        private readonly SystemConfigService $systemConfigService
    ) {
    }

    public function isVerifyTaskEnabled(): bool
    {
        return $this->systemConfigService->getBool(self::CONFIG_PREFIX . 'enableVerifyTask');
    }

    public function isAnchorTaskEnabled(): bool
    {
        return $this->systemConfigService->getBool(self::CONFIG_PREFIX . 'enableAnchorTask');
    }

    public function shouldAnchorRequireCleanChain(): bool
    {
        return $this->systemConfigService->getBool(self::CONFIG_PREFIX . 'anchorRequireCleanChain');
    }

    public function getAlertWebhookUrl(): ?string
    {
        $value = trim($this->systemConfigService->getString(self::CONFIG_PREFIX . 'alertWebhookUrl'));

        return $value === '' ? null : $value;
    }

    public function getAnchorWebhookUrl(): ?string
    {
        $value = trim($this->systemConfigService->getString(self::CONFIG_PREFIX . 'anchorWebhookUrl'));

        return $value === '' ? null : $value;
    }

    public function getWebhookSharedSecret(): ?string
    {
        $value = trim($this->systemConfigService->getString(self::CONFIG_PREFIX . 'webhookSharedSecret'));

        return $value === '' ? null : $value;
    }

    public function getExportDirectory(): string
    {
        $value = trim($this->systemConfigService->getString(self::CONFIG_PREFIX . 'exportDirectory'));

        if ($value === '') {
            return 'var/fib-ledger-exports';
        }

        return $value;
    }

    public function getExportHmacSecret(): ?string
    {
        $value = trim($this->systemConfigService->getString(self::CONFIG_PREFIX . 'exportHmacSecret'));

        return $value === '' ? null : $value;
    }

    public function getWebhookTimeoutSeconds(): int
    {
        $value = $this->systemConfigService->getInt(self::CONFIG_PREFIX . 'webhookTimeoutSeconds');

        return max(1, min(60, $value > 0 ? $value : 5));
    }
}
