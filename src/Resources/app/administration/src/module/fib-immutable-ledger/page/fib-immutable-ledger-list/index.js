import template from './fib-immutable-ledger-list.html.twig';

const {Component, Context, Data, Mixin} = Shopware;
const {Criteria} = Data;

Component.register('fib-immutable-ledger-list', {
    template,

    inject: ['repositoryFactory', 'fibImmutableLedgerApiService'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            repository: null,
            items: [],
            total: 0,
            page: 1,
            limit: 25,
            sortBy: 'sequenceNo',
            sortDirection: 'DESC',
            isLoading: false,
            summaryLoading: false,
            actionLoading: false,
            searchTerm: '',
            entityFilter: '',
            operationFilter: '',
            exportFormat: 'jsonl',
            summary: {
                totalEntries: 0,
                lastSequenceNo: 0,
                lastEntryHash: null,
                lastOccurredAt: null,
                operationCounts: {},
                topEntities: [],
                latestAnchor: null,
            },
            lastVerify: null,
            lastExport: null,
        };
    },

    computed: {
        columns() {
            return [
                {
                    property: 'sequenceNo',
                    label: this.$tc('fib-immutable-ledger.list.columns.sequenceNo'),
                    sortable: true,
                    align: 'right'
                },
                {
                    property: 'entityName',
                    label: this.$tc('fib-immutable-ledger.list.columns.entityName'),
                    sortable: true,
                    primary: true
                },
                {property: 'action', label: this.$tc('fib-immutable-ledger.list.columns.action'), sortable: true},
                {property: 'operation', label: this.$tc('fib-immutable-ledger.list.columns.operation'), sortable: true},
                {
                    property: 'sourceType',
                    label: this.$tc('fib-immutable-ledger.list.columns.sourceType'),
                    sortable: true
                },
                {property: 'userId', label: this.$tc('fib-immutable-ledger.list.columns.userId')},
                {property: 'entityPk', label: this.$tc('fib-immutable-ledger.list.columns.entityPk')},
                {
                    property: 'occurredAt',
                    label: this.$tc('fib-immutable-ledger.list.columns.occurredAt'),
                    sortable: true
                },
                {property: 'entryHash', label: this.$tc('fib-immutable-ledger.list.columns.entryHash')},
            ];
        },

        operationOptions() {
            return [
                {value: '', label: this.$tc('fib-immutable-ledger.list.filters.allOperations')},
                {value: 'insert', label: 'insert'},
                {value: 'update', label: 'update'},
                {value: 'delete', label: 'delete'},
            ];
        },
    },

    created() {
        this.repository = this.repositoryFactory.create('fib_immutable_ledger_entry');
        this.refreshAll();
    },

    methods: {
        buildCriteria() {
            const criteria = new Criteria(this.page, this.limit);
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));

            if (this.searchTerm) {
                criteria.setTerm(this.searchTerm);
            }

            if (this.entityFilter) {
                criteria.addFilter(Criteria.equals('entityName', this.entityFilter));
            }

            if (this.operationFilter) {
                criteria.addFilter(Criteria.equals('operation', this.operationFilter));
            }

            return criteria;
        },

        loadItems() {
            if (!this.repository) {
                return Promise.resolve();
            }

            this.isLoading = true;

            return this.repository.search(this.buildCriteria(), Context.api).then((result) => {
                this.items = result;
                this.total = result.total ?? 0;
            }).catch(() => {
                this.createNotificationError({message: this.$tc('fib-immutable-ledger.list.notifications.loadError')});
            }).finally(() => {
                this.isLoading = false;
            });
        },

        loadSummary() {
            this.summaryLoading = true;

            return this.fibImmutableLedgerApiService.getSummary().then((result) => {
                this.summary = result ?? this.summary;
            }).catch(() => {
                this.createNotificationError({message: this.$tc('fib-immutable-ledger.list.notifications.summaryError')});
            }).finally(() => {
                this.summaryLoading = false;
            });
        },

        refreshAll() {
            return Promise.all([
                this.loadItems(),
                this.loadSummary(),
            ]);
        },

        onPageChange(page) {
            this.page = page;
            this.loadItems();
        },

        onLimitChange(limit) {
            this.limit = limit;
            this.page = 1;
            this.loadItems();
        },

        onSortColumn({sortBy, sortDirection}) {
            this.sortBy = sortBy;
            this.sortDirection = sortDirection;
            this.loadItems();
        },

        onSearchTermChange() {
            this.page = 1;
            this.loadItems();
        },

        onEntityFilterChange() {
            this.page = 1;
            this.loadItems();
        },

        onOperationFilterChange(value) {
            this.operationFilter = value ?? '';
            this.page = 1;
            this.loadItems();
        },

        clearFilters() {
            this.searchTerm = '';
            this.entityFilter = '';
            this.operationFilter = '';
            this.page = 1;
            this.refreshAll();
        },

        runVerify() {
            this.actionLoading = true;

            return this.fibImmutableLedgerApiService.verify()
                .then((result) => {
                    this.lastVerify = result;
                    this.createNotificationSuccess({
                        message: result?.ok
                            ? this.$tc('fib-immutable-ledger.list.notifications.verifyOk')
                            : this.$tc('fib-immutable-ledger.list.notifications.verifyFailed'),
                    });
                    return this.loadSummary();
                })
                .catch(() => {
                    this.createNotificationError({message: this.$tc('fib-immutable-ledger.list.notifications.verifyRequestError')});
                })
                .finally(() => {
                    this.actionLoading = false;
                });
        },

        runAnchor() {
            this.actionLoading = true;

            return this.fibImmutableLedgerApiService.anchor({force: false})
                .then((result) => {
                    this.createNotificationSuccess({
                        message: this.$tc('fib-immutable-ledger.list.notifications.anchorDone'),
                    });
                    return Promise.all([this.loadSummary(), Promise.resolve(result)]);
                })
                .catch(() => {
                    this.createNotificationError({message: this.$tc('fib-immutable-ledger.list.notifications.anchorError')});
                })
                .finally(() => {
                    this.actionLoading = false;
                });
        },

        runExport() {
            this.actionLoading = true;

            return this.fibImmutableLedgerApiService.export({format: this.exportFormat}).then((result) => {
                this.lastExport = result;
                this.createNotificationSuccess({
                    message: this.$tc('fib-immutable-ledger.list.notifications.exportDone'),
                });
            }).catch(() => {
                this.createNotificationError({message: this.$tc('fib-immutable-ledger.list.notifications.exportError')});
            }).finally(() => {
                this.actionLoading = false;
            });
        },

        formatDate(value) {
            return value ? (Shopware.Utils.format.date(value) || value) : '—';
        },

        operationVariant(operation) {
            if (operation === 'insert') {
                return 'success';
            }
            if (operation === 'update') {
                return 'info';
            }
            if (operation === 'delete') {
                return 'danger';
            }

            return 'neutral';
        },

        shortText(value, max = 24) {
            if (!value) {
                return '—';
            }

            const text = String(value);
            if (text.length <= max) {
                return text;
            }

            return `${text.slice(0, max)}…`;
        },

        topEntitiesLabel() {
            const items = this.summary?.topEntities ?? [];

            if (!items.length) {
                return '—';
            }

            return items.map((item) => `${item?.name}: ${item?.count}`).join(', ');
        },

        verifyIssuesLabel() {
            const issues = this.lastVerify?.issues ?? [];
            if (!issues.length) {
                return '—';
            }

            return issues.join(' | ');
        },
    },
});
