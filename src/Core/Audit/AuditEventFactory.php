<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Audit;

use Shopware\Core\Framework\Api\Context\AdminApiSource;
use Shopware\Core\Framework\Api\Context\AdminSalesChannelApiSource;
use Shopware\Core\Framework\Api\Context\SalesChannelApiSource;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\ChangeSet;

class AuditEventFactory
{
    /**
     * @param array<string, mixed> $decodedPrimaryKey
     */
    public function build(Context $context, EntityWriteResult $result, array $decodedPrimaryKey): ?array
    {
        $entity = $result->getEntityName();
        $operation = $result->getOperation();
        $payload = $this->sanitizePayload($result->getPayload());
        $changeSet = $result->getChangeSet();

        if ($operation === EntityWriteResult::OPERATION_UPDATE && empty($payload)) {
            return null;
        }

        if ($operation === EntityWriteResult::OPERATION_UPDATE && empty(array_diff(array_keys($payload), ['updated_at']))) {
            return null;
        }

        $changes = $this->buildChanges($operation, $payload, $changeSet);
        $action = $this->resolveAction($entity, $operation, $payload);
        $actor = $this->resolveActor($context);

        return [
            'schemaVersion' => 1,
            'occurredAt' => (new \DateTimeImmutable())->format('Y-m-d H:i:s.v'),
            'entity' => $entity,
            'entityPk' => $this->normalizePrimaryKey($decodedPrimaryKey),
            'operation' => $operation,
            'action' => $action,
            'actor' => $actor,
            'context' => [
                'scope' => $context->getScope(),
                'versionId' => $context->getVersionId(),
                'states' => $context->getStates(),
            ],
            'changes' => $changes,
            'rawPayload' => $payload,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payload): array
    {
        unset($payload['updated_at'], $payload['created_at']);

        return $this->redactSensitiveValues($payload);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function redactSensitiveValues(array $payload): array
    {
        foreach ($payload as $key => $value) {
            if (\is_array($value)) {
                $payload[$key] = $this->redactSensitiveValues($value);

                continue;
            }

            if (!$this->isSensitiveKey($key)) {
                continue;
            }

            $payload[$key] = '[REDACTED]';
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $decodedPrimaryKey
     */
    private function normalizePrimaryKey(array $decodedPrimaryKey): string
    {
        if (\count($decodedPrimaryKey) === 1) {
            $first = current($decodedPrimaryKey);

            return \is_scalar($first) ? (string) $first : json_encode($decodedPrimaryKey, \JSON_THROW_ON_ERROR);
        }

        ksort($decodedPrimaryKey);

        return (string) json_encode($decodedPrimaryKey, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function buildChanges(string $operation, array $payload, ?ChangeSet $changeSet): array
    {
        if ($operation === EntityWriteResult::OPERATION_INSERT) {
            return [
                'before' => null,
                'after' => $payload,
            ];
        }

        if ($operation === EntityWriteResult::OPERATION_DELETE) {
            $before = $changeSet?->getBefore(null);
            if (\is_array($before)) {
                $before = $this->redactSensitiveValues($before);
            }

            return [
                'before' => $before,
                'after' => null,
            ];
        }

        $before = $changeSet?->getBefore(null);
        $after = $changeSet?->getAfter(null) ?? $payload;

        if (\is_array($before)) {
            $before = $this->redactSensitiveValues($before);
        }

        if (\is_array($after)) {
            $after = $this->redactSensitiveValues($after);
        }

        return [
            'before' => $before,
            'after' => $after,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveAction(string $entity, string $operation, array $payload): string
    {
        if ($operation === EntityWriteResult::OPERATION_INSERT) {
            return $entity . '.created';
        }

        if ($operation === EntityWriteResult::OPERATION_DELETE) {
            return $entity . '.deleted';
        }

        if ($entity === 'product' && \array_key_exists('stock', $payload)) {
            return 'product.stock_adjusted';
        }

        if ($entity === 'product' && \array_key_exists('price', $payload)) {
            return 'product.price_changed';
        }

        if ($entity === 'order' && (\array_key_exists('amount_total', $payload) || \array_key_exists('shipping_total', $payload))) {
            return 'order.price_adjusted';
        }

        if (\in_array($entity, ['rule', 'rule_condition', 'promotion'], true)) {
            return 'pricing.rule_changed';
        }

        if (\in_array($entity, ['acl_role', 'acl_user_role', 'user_access_key'], true)) {
            return 'acl.permissions_changed';
        }

        if ($entity === 'user') {
            return 'user.account_changed';
        }

        return $entity . '.updated';
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        return \in_array($normalized, [
            'password',
            'password_hash',
            'access_key',
            'accesskey',
            'api_key',
            'apikey',
            'secret',
            'token',
            'refresh_token',
        ], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveActor(Context $context): array
    {
        $source = $context->getSource();

        if ($source instanceof AdminApiSource) {
            return [
                'sourceType' => $source->type,
                'userId' => $source->getUserId(),
                'integrationId' => $source->getIntegrationId(),
            ];
        }

        if ($source instanceof AdminSalesChannelApiSource) {
            return [
                'sourceType' => $source->type,
                'userId' => null,
                'integrationId' => null,
                'salesChannelId' => $source->getSalesChannelId(),
            ];
        }

        if ($source instanceof SalesChannelApiSource) {
            return [
                'sourceType' => $source->type,
                'userId' => null,
                'integrationId' => null,
                'salesChannelId' => $source->getSalesChannelId(),
            ];
        }

        if ($source instanceof SystemSource) {
            return [
                'sourceType' => 'system',
                'userId' => null,
                'integrationId' => null,
            ];
        }

        return [
            'sourceType' => $source::class,
            'userId' => null,
            'integrationId' => null,
        ];
    }
}
