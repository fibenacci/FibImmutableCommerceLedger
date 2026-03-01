import './page/fib-immutable-ledger-list';

const { Module } = Shopware;

Module.register('fib-immutable-ledger', {
    type: 'plugin',
    name: 'fib-immutable-ledger',
    title: 'fib-immutable-ledger.module.title',
    description: 'fib-immutable-ledger.module.description',
    color: '#0f766e',
    icon: 'regular-shield-check',
    version: '1.0.0',
    targetVersion: '1.0.0',
    entity: 'fib_immutable_ledger_entry',

    routes: {
        list: {
            component: 'fib-immutable-ledger-list',
            path: 'list',
            meta: { privilege: 'fib_immutable_ledger_entry:read' },
        },
    },

    navigation: [{
        id: 'fib-immutable-ledger',
        label: 'fib-immutable-ledger.module.navigation',
        color: '#0f766e',
        icon: 'regular-shield-check',
        parent: 'sw-settings',
        path: 'fib.immutable.ledger.list',
        privilege: 'fib_immutable_ledger_entry:read',
        position: 96,
    }],
});
