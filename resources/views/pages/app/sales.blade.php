<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="salesPage()">
        <x-app.page-header title="$t('sales.title')" subtitle="$t('sales.subtitle')" />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-cn.kpi-card title="$t('sales.kpi.tickets')" value="$number(inRange.length)"
                hint="$t('sales.kpi.ticketsHint', { count: Number(days) })" icon="ticket" accent="'brand'" />
            <x-cn.kpi-card title="$t('sales.kpi.revenue')" value="$money(revenue)"
                hint="$t('sales.kpi.revenueHint')" icon="banknote" accent="'success'" />
            <x-cn.kpi-card title="$t('sales.kpi.half')" value="$number(split.meia)"
                hint="$t('sales.kpi.halfHint', { count: split.inteira })" icon="percent" accent="'warning'" />
            <x-cn.kpi-card title="$t('sales.kpi.canceled')" value="$number(canceled)"
                hint="$t('sales.kpi.canceledHint')" icon="ban" accent="'error'" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            <section class="surface-card min-w-0 rounded-2xl border p-5">
                <h2 class="text-base font-semibold text-heading" x-text="$t('sales.channels.title')"></h2>
                <p class="mt-1 text-xs text-muted" x-text="$t('sales.channels.hint')"></p>
                <template x-if="channelRows.length > 0">
                    <div class="mt-4 min-w-0" x-ref="channels"></div>
                </template>
                <template x-if="channelRows.length === 0">
                    <p class="mt-6 text-center text-sm text-muted" x-text="$t('common.noResults')"></p>
                </template>
            </section>

            <section class="surface-card min-w-0 rounded-2xl border p-5 xl:col-span-2">
                <h2 class="text-base font-semibold text-heading" x-text="$t('sales.channels.table')"></h2>
                <ul class="mt-4 divide-y divide-[color:var(--tx-border)]">
                    <template x-for="row in channelRows" :key="row.channel">
                        <li class="flex items-center justify-between gap-3 py-3">
                            <x-cn.status-pill kind="channel" value="row.channel" />
                            <div class="flex items-center gap-6 text-sm">
                                <span class="text-muted" x-text="$t('common.ticketsCount', { count: row.tickets })"></span>
                                <span class="font-semibold text-heading" x-text="$money(row.revenue)"></span>
                            </div>
                        </li>
                    </template>
                    <template x-if="channelRows.length === 0">
                        <li class="py-6 text-center text-sm text-muted" x-text="$t('common.noResults')"></li>
                    </template>
                </ul>
            </section>
        </div>

        <div class="mt-6">
            <x-ui.filter-bar>
                <x-ui.filter-select model="days" label="$t('sales.range')">
                    <template x-for="value in ranges" :key="value">
                        <option :value="value" x-text="$t('sales.rangeDays', { count: value })"></option>
                    </template>
                </x-ui.filter-select>
                <x-ui.filter-select model="channel" label="$t('sales.columns.channel')">
                    <option value="" x-text="$t('common.all')"></option>
                    <template x-for="value in channels" :key="value">
                        <option :value="value" x-text="$t('channel.' + value)"></option>
                    </template>
                </x-ui.filter-select>
                <x-ui.filter-select model="status" label="$t('common.status')">
                    <option value="" x-text="$t('common.all')"></option>
                    <template x-for="value in statuses" :key="value">
                        <option :value="value" x-text="$t('status.ticket.' + value)"></option>
                    </template>
                </x-ui.filter-select>
            </x-ui.filter-bar>

            {{-- Tabela com busca, ordenação e paginação no cliente — porte do
                 DataTable (TanStack) usado no React. --}}
            <div class="surface-card overflow-hidden rounded-xl border">
                <div class="flex items-center gap-2 border-b border-themed p-4">
                    <div class="relative w-full max-w-xs">
                        <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted">
                            <x-icon name="search" :size="16" />
                        </span>
                        <input x-model="search" :placeholder="$t('common.search')"
                            class="focus-ring w-full rounded-lg border border-themed bg-transparent py-2 pr-3 pl-9 text-sm text-body" />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[60rem] text-left text-sm">
                        <thead>
                            <tr class="border-b border-themed">
                                <template x-for="column in columns" :key="column.id">
                                    <th class="px-5 py-3 font-medium text-muted">
                                        <button type="button" @click="column.sortable && toggleSort(column.id)"
                                            class="flex items-center gap-1"
                                            :class="column.sortable ? 'cursor-pointer select-none' : 'cursor-default'">
                                            <span x-text="column.label"></span>
                                            <template x-if="sort === column.id">
                                                <span>
                                                    <x-ui.icon-dyn expr="direction === 'asc' ? 'arrow-up' : 'arrow-down'"
                                                        :names="['arrow-up', 'arrow-down']" :size="14" />
                                                </span>
                                            </template>
                                        </button>
                                    </th>
                                </template>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="rows.length === 0">
                                <tr>
                                    <td :colspan="columns.length" class="px-5 py-10 text-center text-muted"
                                        x-text="$t('common.noResults')"></td>
                                </tr>
                            </template>
                            <template x-for="row in pageRows" :key="row.ticket.id">
                                <tr class="border-b border-themed last:border-0 hover:bg-gray-50 dark:hover:bg-white/5">
                                    <td class="px-5 py-3 text-body">
                                        <div class="flex items-center gap-2.5">
                                            <x-ui.avatar src="row.customerAvatar" name="row.customerName" size="xs" />
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-heading" x-text="row.customerName"></p>
                                                <p class="truncate font-mono text-[11px] text-muted" x-text="row.ticket.code"></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-body">
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-heading" x-text="row.movieTitle"></p>
                                            <p class="truncate text-xs text-muted"
                                                x-text="(row.sessionAt ? $datetime(row.sessionAt) : '—') + ' · ' + row.roomName"></p>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 font-semibold text-body" x-text="row.ticket.seat"></td>
                                    <td class="px-5 py-3"><x-cn.status-pill kind="ticketKind" value="row.ticket.kind" /></td>
                                    <td class="px-5 py-3"><x-cn.status-pill kind="channel" value="row.ticket.channel" /></td>
                                    <td class="px-5 py-3 font-medium whitespace-nowrap text-body" x-text="$money(row.ticket.price)"></td>
                                    <td class="px-5 py-3"><x-cn.status-pill kind="ticket" value="row.ticket.status" /></td>
                                    <td class="px-5 py-3">
                                        <template x-if="row.ticket.status !== 'valido'">
                                            <span class="text-xs text-muted">—</span>
                                        </template>
                                        <template x-if="row.ticket.status === 'valido'">
                                            <div class="flex items-center gap-1">
                                                <button type="button" @click="markUsed(row.ticket)"
                                                    :title="$t('sales.markUsed')" :aria-label="$t('sales.markUsed')"
                                                    class="rounded-lg border border-themed p-2 text-muted transition hover:text-success-600">
                                                    <x-icon name="check" :size="15" />
                                                </button>
                                                <button type="button" @click="refund(row.ticket)"
                                                    :title="$t('sales.refund')" :aria-label="$t('sales.refund')"
                                                    class="rounded-lg border border-themed p-2 text-muted transition hover:border-error-300 hover:text-error-500">
                                                    <x-icon name="ban" :size="15" />
                                                </button>
                                            </div>
                                        </template>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-themed p-4 text-sm text-muted">
                    <span x-text="rangeLabel"></span>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="page = Math.max(1, page - 1)" :disabled="page <= 1"
                            class="focus-ring rounded-lg border border-themed px-3 py-1.5 disabled:opacity-40"
                            x-text="$t('common.previous')"></button>
                        <button type="button" @click="page = Math.min(totalPages, page + 1)" :disabled="page >= totalPages"
                            class="focus-ring rounded-lg border border-themed px-3 py-1.5 disabled:opacity-40"
                            x-text="$t('common.next')"></button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const SALES_PER_PAGE = 10;

            /**
             * Linhas memorizadas — o `useMemo` do React.
             *
             * A tabela cruza cada ingresso do período com sessão, sala, filme e
             * cliente; sem esta memória, cada leitura de `rows` (paginação,
             * contador, cabeçalho) refaria o cruzamento sobre milhares de
             * ingressos. O cache fica fora do objeto reativo de propósito:
             * guardá-lo no componente faria o efeito que lê o valor gravar nele
             * e disparar a si mesmo.
             */
            let salesRowsCache = null;

            function sameSalesKey(a, b) {
                return (
                    a &&
                    b &&
                    a.tickets === b.tickets &&
                    a.sessions === b.sessions &&
                    a.days === b.days &&
                    a.channel === b.channel &&
                    a.status === b.status &&
                    a.search === b.search &&
                    a.sort === b.sort &&
                    a.direction === b.direction
                );
            }

            function salesPage() {
                return {
                    now: Date.now(),
                    days: 7,
                    ranges: [1, 7, 14],
                    channels: ['site', 'app', 'bilheteria', 'totem'],
                    statuses: ['valido', 'usado', 'cancelado'],
                    channel: '',
                    status: '',
                    search: '',
                    sort: 'session',
                    direction: 'desc',
                    page: 1,
                    chart: null,

                    init() {
                        this.$watch('days', () => {
                            this.page = 1;
                        });
                        this.$watch('channel', () => {
                            this.page = 1;
                        });
                        this.$watch('status', () => {
                            this.page = 1;
                        });
                        this.$watch('search', () => {
                            this.page = 1;
                        });
                        this.$nextTick(() => this.render());
                        Alpine.effect(() => {
                            this.store.tickets.length;
                            this.days;
                            $store.ui.darkMode;
                            $store.ui.lang;
                            this.$nextTick(() => this.render());
                        });
                    },

                    get store() {
                        return $store.cinema;
                    },
                    get columns() {
                        return [
                            { id: 'customer', label: $t('sales.columns.customer'), sortable: true },
                            { id: 'session', label: $t('sales.columns.session'), sortable: true },
                            { id: 'seat', label: $t('tickets.seat'), sortable: true },
                            { id: 'kind', label: $t('sales.columns.kind'), sortable: true },
                            { id: 'channel', label: $t('sales.columns.channel'), sortable: true },
                            { id: 'price', label: $t('sales.columns.price'), sortable: true },
                            { id: 'status', label: $t('common.status'), sortable: true },
                            { id: 'actions', label: $t('common.actions'), sortable: false },
                        ];
                    },
                    get inRange() {
                        return $q.ticketsInRange(this.store.tickets, this.store.sessions, Number(this.days), this.now);
                    },
                    get filtered() {
                        let list = this.inRange;
                        if (this.channel) list = list.filter((t) => t.channel === this.channel);
                        if (this.status) list = list.filter((t) => t.status === this.status);
                        return list;
                    },
                    get rows() {
                        const store = this.store;
                        const key = {
                            tickets: store.tickets,
                            sessions: store.sessions,
                            days: Number(this.days),
                            channel: this.channel,
                            status: this.status,
                            search: this.search,
                            sort: this.sort,
                            direction: this.direction,
                        };
                        if (sameSalesKey(salesRowsCache && salesRowsCache.key, key)) return salesRowsCache.value;

                        const term = this.search.trim().toLowerCase();
                        let list = this.filtered.map((ticket) => {
                            const session = $q.sessionById(store.sessions, ticket.sessionId);
                            const room = session ? $q.roomById(store.rooms, session.roomId) : undefined;
                            const customer = $q.customerById(store.customers, ticket.customerId);
                            const movie = session ? $q.movieById(store.movies, session.movieId) : undefined;
                            return {
                                ticket,
                                movieTitle: movie ? movie.title : '—',
                                sessionAt: session ? session.startsAt : '',
                                roomName: room ? room.name : '—',
                                customerName: customer ? customer.name : '—',
                                customerAvatar: customer ? customer.avatar : null,
                            };
                        });

                        if (term) {
                            list = list.filter(
                                (row) =>
                                    row.customerName.toLowerCase().includes(term) ||
                                    row.ticket.code.toLowerCase().includes(term) ||
                                    row.movieTitle.toLowerCase().includes(term) ||
                                    row.ticket.seat.toLowerCase().includes(term)
                            );
                        }

                        const dir = this.direction === 'asc' ? 1 : -1;
                        const value = (row) => {
                            switch (this.sort) {
                                case 'customer':
                                    return row.customerName;
                                case 'seat':
                                    return row.ticket.seat;
                                case 'kind':
                                    return row.ticket.kind;
                                case 'channel':
                                    return row.ticket.channel;
                                case 'price':
                                    return row.ticket.price;
                                case 'status':
                                    return row.ticket.status;
                                default:
                                    return row.sessionAt;
                            }
                        };
                        const sorted = list.sort((a, b) => {
                            const x = value(a);
                            const y = value(b);
                            if (typeof x === 'number' && typeof y === 'number') return (x - y) * dir;
                            return String(x).localeCompare(String(y), 'pt-BR') * dir;
                        });

                        salesRowsCache = { key, value: sorted };
                        return sorted;
                    },
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.rows.length / SALES_PER_PAGE));
                    },
                    get pageRows() {
                        const current = Math.min(this.page, this.totalPages);
                        return this.rows.slice((current - 1) * SALES_PER_PAGE, current * SALES_PER_PAGE);
                    },
                    get rangeLabel() {
                        const total = this.rows.length;
                        if (total === 0) return '0 / 0';
                        const current = Math.min(this.page, this.totalPages);
                        const from = (current - 1) * SALES_PER_PAGE + 1;
                        const to = Math.min(current * SALES_PER_PAGE, total);
                        return from + '–' + to + ' / ' + total;
                    },
                    get channelRows() {
                        return $q.salesByChannel(this.inRange);
                    },
                    get split() {
                        return $q.ticketKindSplit(this.inRange);
                    },
                    get revenue() {
                        return $q.ticketsRevenue(this.inRange);
                    },
                    get canceled() {
                        return this.inRange.filter((t) => t.status === 'cancelado').length;
                    },

                    toggleSort(id) {
                        if (this.sort === id) {
                            this.direction = this.direction === 'asc' ? 'desc' : 'asc';
                            return;
                        }
                        this.sort = id;
                        this.direction = 'asc';
                    },
                    markUsed(ticket) {
                        this.store.useTicket(ticket.id);
                        $store.ui.notify($t('sales.used', { code: ticket.code }), 'info');
                    },
                    refund(ticket) {
                        this.store.cancelTicket(ticket.id);
                        $store.ui.notify($t('sales.refunded', { code: ticket.code }), 'warning');
                    },

                    render() {
                        const el = this.$refs.channels;
                        if (!el) return;
                        if (this.chart) this.chart.destroy();
                        const dark = $store.ui.darkMode;
                        const fg = dark ? '#98a2b3' : '#667085';
                        const rows = this.channelRows;
                        this.chart = new ApexCharts(el, {
                            chart: {
                                type: 'donut',
                                height: 260,
                                fontFamily: 'Outfit, sans-serif',
                                foreColor: fg,
                                toolbar: { show: false },
                            },
                            colors: ['#465fff', '#12b76a', '#f79009', '#f04438', '#0ba5ec'],
                            labels: rows.map((row) => $t('channel.' + row.channel)),
                            series: rows.map((row) => row.tickets),
                            legend: { position: 'bottom', labels: { colors: fg } },
                            stroke: { width: 0 },
                            dataLabels: { enabled: false },
                            tooltip: { theme: dark ? 'dark' : 'light' },
                        });
                        this.chart.render();
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
