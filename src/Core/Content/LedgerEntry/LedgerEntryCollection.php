<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger\Core\Content\LedgerEntry;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<LedgerEntryEntity>
 */
class LedgerEntryCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return LedgerEntryEntity::class;
    }
}
