<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Content\LedgerEntry;

use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\CreatedAtField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\DateTimeField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class LedgerEntryDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'fib_immutable_ledger_entry';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return LedgerEntryEntity::class;
    }

    public function getCollectionClass(): string
    {
        return LedgerEntryCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new StringField('id', 'id', 32))->addFlags(new ApiAware(), new PrimaryKey(), new Required()),
            (new IntField('sequence_no', 'sequenceNo'))->addFlags(new ApiAware(), new Required()),
            (new StringField('entity_name', 'entityName', 128))->addFlags(new ApiAware(), new Required()),
            (new StringField('entity_pk', 'entityPk', 255))->addFlags(new ApiAware(), new Required()),
            (new StringField('operation', 'operation', 16))->addFlags(new ApiAware(), new Required()),
            (new StringField('action', 'action', 64))->addFlags(new ApiAware(), new Required()),
            (new StringField('user_id', 'userId', 32))->addFlags(new ApiAware()),
            (new StringField('integration_id', 'integrationId', 32))->addFlags(new ApiAware()),
            (new StringField('source_type', 'sourceType', 64))->addFlags(new ApiAware(), new Required()),
            (new StringField('context_scope', 'contextScope', 32))->addFlags(new ApiAware(), new Required()),
            (new StringField('version_id', 'versionId', 32))->addFlags(new ApiAware(), new Required()),
            (new JsonField('payload', 'payload'))->addFlags(new ApiAware(), new Required()),
            (new StringField('payload_hash', 'payloadHash', 64))->addFlags(new ApiAware(), new Required()),
            (new StringField('previous_hash', 'previousHash', 64))->addFlags(new ApiAware(), new Required()),
            (new StringField('entry_hash', 'entryHash', 64))->addFlags(new ApiAware(), new Required()),
            (new DateTimeField('occurred_at', 'occurredAt'))->addFlags(new ApiAware(), new Required()),
            (new CreatedAtField())->addFlags(new ApiAware()),
            (new LongTextField('tamper_note', 'tamperNote'))->addFlags(new ApiAware()),
        ]);
    }
}
