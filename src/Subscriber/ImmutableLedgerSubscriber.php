<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Subscriber;

use Fib\ImmutableCommerceLedger\Core\Audit\AuditEventFactory;
use Fib\ImmutableCommerceLedger\Core\Audit\LedgerWriter;
use Fib\ImmutableCommerceLedger\Core\Content\LedgerEntry\LedgerEntryDefinition;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityWriteResult;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenContainerEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\ChangeSetAware;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Validation\PreWriteValidationEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ImmutableLedgerSubscriber implements EventSubscriberInterface
{
    /**
     * @var array<string>
     */
    private const AUDITED_ENTITIES = [
        'order',
        'order_line_item',
        'order_transaction',
        'order_delivery',
        'product',
        'rule',
        'rule_condition',
        'promotion',
        'user',
        'acl_role',
        'acl_user_role',
        'user_access_key',
    ];

    public function __construct(
        private readonly AuditEventFactory $auditEventFactory,
        private readonly LedgerWriter $ledgerWriter,
        private readonly LoggerInterface $logger
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            PreWriteValidationEvent::class => 'onPreWriteValidation',
            EntityWrittenContainerEvent::class => 'onEntityWrittenContainer',
        ];
    }

    public function onPreWriteValidation(PreWriteValidationEvent $event): void
    {
        foreach ($event->getCommands() as $command) {
            $entityName = $command->getEntityName();

            if ($entityName === LedgerEntryDefinition::ENTITY_NAME) {
                $event->getExceptions()->add(
                    new \RuntimeException('Ledger entries are write-protected and can only be appended by the internal DB writer.')
                );

                continue;
            }

            if (!$command instanceof ChangeSetAware
                || !\in_array($entityName, self::AUDITED_ENTITIES, true)
            ) {
                continue;
            }

            if ($command instanceof DeleteCommand) {
                $command->requestChangeSet();

                continue;
            }

            $command->requestChangeSet();
        }
    }

    public function onEntityWrittenContainer(EntityWrittenContainerEvent $event): void
    {
        $events = $event->getEvents();
        if ($events === null) {
            return;
        }

        foreach ($events as $nestedEvent) {
            if (!$nestedEvent instanceof EntityWrittenEvent) {
                continue;
            }

            if (!\in_array($nestedEvent->getEntityName(), self::AUDITED_ENTITIES, true)) {
                continue;
            }

            $this->appendWriteResults($event, $nestedEvent);
        }
    }

    private function appendWriteResults(
        EntityWrittenContainerEvent $containerEvent,
        EntityWrittenEvent $event
    ): void {
        foreach ($event->getWriteResults() as $result) {
            if (!$this->shouldRecord($result)) {
                continue;
            }

            try {
                $payload = $this->auditEventFactory->build(
                    $containerEvent->getContext(),
                    $result,
                    $this->decodePrimaryKey($result->getPrimaryKey())
                );

                if (empty($payload)) {
                    continue;
                }

                $this->ledgerWriter->append($payload);
            } catch (\Throwable $exception) {
                $this->logger->error('Immutable ledger write failed', [
                    'entity' => $result->getEntityName(),
                    'operation' => $result->getOperation(),
                    'exception' => $exception,
                ]);
            }
        }
    }

    private function shouldRecord(EntityWriteResult $result): bool
    {
        if ($result->getEntityName() === LedgerEntryDefinition::ENTITY_NAME) {
            return false;
        }

        if ($result->getOperation() === EntityWriteResult::OPERATION_UPDATE
            && empty($result->getPayload())
        ) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, string>|string $primaryKey
     *
     * @return array<string, mixed>
     */
    private function decodePrimaryKey(array|string $primaryKey): array
    {
        if (\is_string($primaryKey)) {
            return ['id' => $this->normalizePrimaryKeyValue($primaryKey)];
        }

        $decoded = [];

        foreach ($primaryKey as $key => $value) {
            $decoded[$key] = $this->normalizePrimaryKeyValue($value);
        }

        return $decoded;
    }

    private function normalizePrimaryKeyValue(string $value): string
    {
        if (\strlen($value) === 16) {
            try {
                return Uuid::fromBytesToHex($value);
            } catch (\Throwable) {
            }
        }

        return $value;
    }
}
