<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Content\LedgerEntry;

use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

class LedgerEntryEntity extends Entity
{
    use EntityIdTrait;

    protected int $sequenceNo;

    protected string $entityName;

    protected string $entityPk;

    protected string $operation;

    protected string $action;

    protected ?string $userId = null;

    protected ?string $integrationId = null;

    protected string $sourceType;

    protected string $contextScope;

    protected string $versionId;

    /**
     * @var array<string, mixed>
     */
    protected array $payload = [];

    protected string $payloadHash;

    protected string $previousHash;

    protected string $entryHash;

    protected \DateTimeInterface $occurredAt;

    protected ?string $tamperNote = null;

    public function getSequenceNo(): int
    {
        return $this->sequenceNo;
    }

    public function setSequenceNo(int $sequenceNo): void
    {
        $this->sequenceNo = $sequenceNo;
    }

    public function getEntityName(): string
    {
        return $this->entityName;
    }

    public function setEntityName(string $entityName): void
    {
        $this->entityName = $entityName;
    }

    public function getEntityPk(): string
    {
        return $this->entityPk;
    }

    public function setEntityPk(string $entityPk): void
    {
        $this->entityPk = $entityPk;
    }

    public function getOperation(): string
    {
        return $this->operation;
    }

    public function setOperation(string $operation): void
    {
        $this->operation = $operation;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function setAction(string $action): void
    {
        $this->action = $action;
    }

    public function getUserId(): ?string
    {
        return $this->userId;
    }

    public function setUserId(?string $userId): void
    {
        $this->userId = $userId;
    }

    public function getIntegrationId(): ?string
    {
        return $this->integrationId;
    }

    public function setIntegrationId(?string $integrationId): void
    {
        $this->integrationId = $integrationId;
    }

    public function getSourceType(): string
    {
        return $this->sourceType;
    }

    public function setSourceType(string $sourceType): void
    {
        $this->sourceType = $sourceType;
    }

    public function getContextScope(): string
    {
        return $this->contextScope;
    }

    public function setContextScope(string $contextScope): void
    {
        $this->contextScope = $contextScope;
    }

    public function getVersionId(): string
    {
        return $this->versionId;
    }

    public function setVersionId(string $versionId): void
    {
        $this->versionId = $versionId;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPayload(): array
    {
        return $this->payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function setPayload(array $payload): void
    {
        $this->payload = $payload;
    }

    public function getPayloadHash(): string
    {
        return $this->payloadHash;
    }

    public function setPayloadHash(string $payloadHash): void
    {
        $this->payloadHash = $payloadHash;
    }

    public function getPreviousHash(): string
    {
        return $this->previousHash;
    }

    public function setPreviousHash(string $previousHash): void
    {
        $this->previousHash = $previousHash;
    }

    public function getEntryHash(): string
    {
        return $this->entryHash;
    }

    public function setEntryHash(string $entryHash): void
    {
        $this->entryHash = $entryHash;
    }

    public function getOccurredAt(): \DateTimeInterface
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(\DateTimeInterface $occurredAt): void
    {
        $this->occurredAt = $occurredAt;
    }

    public function getTamperNote(): ?string
    {
        return $this->tamperNote;
    }

    public function setTamperNote(?string $tamperNote): void
    {
        $this->tamperNote = $tamperNote;
    }
}
