<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

class LedgerMonitoringService
{
    public function __construct(
        private readonly LedgerVerifier $verifier,
        private readonly LedgerAlertService $alertService
    ) {
    }

    /**
     * @return array{ok: bool, checked: int, issues: list<string>, trigger: string}
     */
    public function verifyAndAlert(string $trigger): array
    {
        $result = $this->verifier->verify();
        $result['trigger'] = $trigger;

        if (!$result['ok']) {
            $this->alertService->notify('ledger.integrity_failed', [
                'trigger' => $trigger,
                'checked' => $result['checked'],
                'issues' => $result['issues'],
            ]);
        }

        return $result;
    }
}
