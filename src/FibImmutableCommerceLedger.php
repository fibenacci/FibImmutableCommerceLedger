<?php declare(strict_types=1);

namespace Fib\ImmutableCommerceLedger;

use Shopware\Core\Framework\Api\Acl\Role\AclRoleDefinition;
use Shopware\Core\Framework\Plugin;

class FibImmutableCommerceLedger extends Plugin
{
    public function enrichPrivileges(): array
    {
        return [
            AclRoleDefinition::ALL_ROLE_KEY => [
                'fib_immutable_ledger_entry:read',
            ],
        ];
    }
}
