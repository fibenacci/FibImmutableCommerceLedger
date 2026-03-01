<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Controller\Api;

use Fib\ImmutableCommerceLedger\Core\Audit\LedgerAnchorService;
use Fib\ImmutableCommerceLedger\Core\Audit\LedgerExportService;
use Fib\ImmutableCommerceLedger\Core\Audit\LedgerMonitoringService;
use Fib\ImmutableCommerceLedger\Core\Audit\LedgerReadService;
use Shopware\Core\Framework\Context;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['api']])]
class LedgerAdminActionController extends AbstractController
{
    public function __construct(
        private readonly LedgerReadService $ledgerReadService,
        private readonly LedgerMonitoringService $monitoringService,
        private readonly LedgerAnchorService $anchorService,
        private readonly LedgerExportService $exportService
    ) {
    }

    #[Route(
        path: '/api/_action/fib-immutable-ledger/summary',
        name: 'api.action.fib_immutable_ledger.summary',
        defaults: ['_acl' => ['fib_immutable_ledger_entry:read']],
        methods: ['GET']
    )]
    public function summary(Context $context): JsonResponse
    {
        unset($context);

        return new JsonResponse($this->ledgerReadService->getSummary());
    }

    #[Route(
        path: '/api/_action/fib-immutable-ledger/verify',
        name: 'api.action.fib_immutable_ledger.verify',
        defaults: ['_acl' => ['fib_immutable_ledger_entry:read']],
        methods: ['POST']
    )]
    public function verify(Context $context): JsonResponse
    {
        unset($context);

        return new JsonResponse($this->monitoringService->verifyAndAlert('admin-manual'));
    }

    #[Route(
        path: '/api/_action/fib-immutable-ledger/anchor',
        name: 'api.action.fib_immutable_ledger.anchor',
        defaults: ['_acl' => ['fib_immutable_ledger_entry:read']],
        methods: ['POST']
    )]
    public function anchor(Request $request, Context $context): JsonResponse
    {
        unset($context);

        $payload = $this->decodeJsonRequest($request);
        $force = (bool) ($payload['force'] ?? false);
        $result = $this->anchorService->createAndPublishAnchor('admin-manual', $force);

        return new JsonResponse($result, ($result['ok'] ?? false) ? Response::HTTP_OK : Response::HTTP_CONFLICT);
    }

    #[Route(
        path: '/api/_action/fib-immutable-ledger/export',
        name: 'api.action.fib_immutable_ledger.export',
        defaults: ['_acl' => ['fib_immutable_ledger_entry:read']],
        methods: ['POST']
    )]
    public function export(Request $request, Context $context): JsonResponse
    {
        unset($context);

        $payload = $this->decodeJsonRequest($request);
        $format = \is_string($payload['format'] ?? null) ? $payload['format'] : 'jsonl';
        $directory = \is_string($payload['directory'] ?? null) ? $payload['directory'] : null;

        $result = $this->exportService->export($directory, $format);

        return new JsonResponse($result);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonRequest(Request $request): array
    {
        $content = (string) $request->getContent();
        if ($content === '') {
            return [];
        }

        $decoded = json_decode($content, true);

        return \is_array($decoded) ? $decoded : [];
    }
}
