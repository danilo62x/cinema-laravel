<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" x-data="myTicketsPage()">
        <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="text-title-sm font-bold text-heading" x-text="$t('myTickets.title')"></h1>
                <p class="mt-1 text-sm text-muted" x-text="$t('myTickets.subtitle')"></p>
            </div>

            <template x-if="customer">
                <div class="surface-card flex items-center gap-3 rounded-2xl border p-4">
                    <x-ui.avatar src="customer.avatar" name="customer.name" size="md" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-heading" x-text="customer.name"></p>
                        <p class="truncate text-xs text-muted"
                            x-text="$t('myTickets.since', { date: $date(customer.joinedAt) })"></p>
                    </div>
                    <div class="ml-4 shrink-0 border-l border-themed pl-4 text-right">
                        <p class="text-xs text-muted" x-text="$t('myTickets.points')"></p>
                        <p class="font-bold text-heading" x-text="customer.points"></p>
                    </div>
                </div>
            </template>
        </header>

        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="surface-card flex items-center gap-3 rounded-2xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                    <x-icon name="ticket" :size="18" />
                </span>
                <div>
                    <p class="text-lg font-bold text-heading" x-text="mine.length"></p>
                    <p class="text-xs text-muted" x-text="$t('myTickets.stats.total')"></p>
                </div>
            </div>
            <div class="surface-card flex items-center gap-3 rounded-2xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/15">
                    <x-icon name="calendar" :size="18" />
                </span>
                <div>
                    <p class="text-lg font-bold text-heading" x-text="counts.proximos"></p>
                    <p class="text-xs text-muted" x-text="$t('myTickets.stats.upcoming')"></p>
                </div>
            </div>
            <div class="surface-card flex items-center gap-3 rounded-2xl border p-4">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-500/15">
                    <x-icon name="banknote" :size="18" />
                </span>
                <div>
                    <p class="text-lg font-bold text-heading" x-text="$money($q.ticketsRevenue(mine))"></p>
                    <p class="text-xs text-muted" x-text="$t('myTickets.stats.spent')"></p>
                </div>
            </div>
        </div>

        <div class="surface-card rounded-2xl border p-5">
            <x-ui.tabs model="tab" :tabs="[
                ['label' => '$t(\'myTickets.groups.proximos\') + \' (\' + counts.proximos + \')\'', 'icon' => 'ticket'],
                ['label' => '$t(\'myTickets.groups.usados\') + \' (\' + counts.usados + \')\'', 'icon' => 'check-circle'],
                ['label' => '$t(\'myTickets.groups.cancelados\') + \' (\' + counts.cancelados + \')\'', 'icon' => 'ban'],
            ]" />

            <div class="pt-5 text-sm text-body" role="tabpanel">
                <template x-if="list.length === 0">
                    <div>
                        <x-ui.empty-state iconExpr="groupIcon" :iconNames="['ticket', 'check-circle', 'ban']"
                            title="$t('myTickets.empty.' + activeGroup)" description="$t('myTickets.emptyDesc')">
                            <a href="{{ url('/filmes') }}"
                                class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                                x-text="$t('myTickets.browse')"></a>
                        </x-ui.empty-state>
                    </div>
                </template>

                <template x-if="list.length > 0">
                    <div>
                        <div class="grid gap-4 lg:grid-cols-2">
                            <template x-for="ticket in slice" :key="ticket.id">
                                <div>
                                    <x-cn.ticket-card ticket="ticket" session="sessionOf(ticket)" movie="movieOf(ticket)"
                                        room="roomOf(ticket)" theater="theaterOf(ticket)"
                                        cancel="onCancel(ticket)" canCancel="activeGroup === 'proximos'" />
                                </div>
                            </template>
                        </div>

                        <div class="mt-6">
                            <x-ui.pagination page="page" totalPages="totalPages" change="page = $event" />
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            /**
             * Cliente fiel acumula centenas de ingressos na demonstração. Paginar
             * mantém a página leve e ainda deixa o histórico inteiro acessível.
             */
            const MY_TICKETS_PER_PAGE = 6;

            /**
             * Agrupamento memorizado — o `useMemo` do React.
             *
             * Getter do Alpine não guarda resultado: sem esta memória, cada
             * `x-text` da página varreria os ~14 mil ingressos de novo. O cache
             * vive fora do objeto reativo de propósito: guardá-lo no componente
             * faria o efeito que lê o valor gravar nele e disparar a si mesmo.
             */
            let myTicketsCache = null;

            function groupMyTickets(store, now) {
                if (
                    myTicketsCache &&
                    myTicketsCache.tickets === store.tickets &&
                    myTicketsCache.sessions === store.sessions
                ) {
                    return myTicketsCache.value;
                }

                const mine = $q.ticketsOfCustomer(store.tickets, window.VISITOR_ID);
                const startsAt = new Map(store.sessions.map((s) => [s.id, new Date(s.startsAt).getTime()]));
                const value = { mine, proximos: [], usados: [], cancelados: [] };

                for (const ticket of mine) {
                    if (ticket.status === 'cancelado') {
                        value.cancelados.push(ticket);
                        continue;
                    }
                    const at = startsAt.get(ticket.sessionId);
                    if (at !== undefined && at > now) value.proximos.push(ticket);
                    else value.usados.push(ticket);
                }

                myTicketsCache = { tickets: store.tickets, sessions: store.sessions, value };
                return value;
            }

            function myTicketsPage() {
                return {
                    now: Date.now(),
                    tab: 0,
                    page: 1,
                    groups: ['proximos', 'usados', 'cancelados'],

                    init() {
                        this.$watch('tab', () => {
                            this.page = 1;
                        });
                    },

                    get store() {
                        return $store.cinema;
                    },
                    get customer() {
                        return $q.customerById(this.store.customers, window.VISITOR_ID);
                    },
                    get byGroup() {
                        return groupMyTickets(this.store, this.now);
                    },
                    get mine() {
                        return this.byGroup.mine;
                    },
                    get counts() {
                        const groups = this.byGroup;
                        return {
                            proximos: groups.proximos.length,
                            usados: groups.usados.length,
                            cancelados: groups.cancelados.length,
                        };
                    },
                    get activeGroup() {
                        return this.groups[this.tab];
                    },
                    get groupIcon() {
                        return ({ proximos: 'ticket', usados: 'check-circle', cancelados: 'ban' })[this.activeGroup];
                    },
                    get list() {
                        return this.byGroup[this.activeGroup];
                    },
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.list.length / MY_TICKETS_PER_PAGE));
                    },
                    get slice() {
                        const current = Math.min(this.page, this.totalPages);
                        return this.list.slice(
                            (current - 1) * MY_TICKETS_PER_PAGE,
                            current * MY_TICKETS_PER_PAGE
                        );
                    },

                    sessionOf(ticket) {
                        return $q.sessionById(this.store.sessions, ticket.sessionId);
                    },
                    movieOf(ticket) {
                        const session = this.sessionOf(ticket);
                        return session ? $q.movieById(this.store.movies, session.movieId) : undefined;
                    },
                    roomOf(ticket) {
                        const session = this.sessionOf(ticket);
                        return session ? $q.roomById(this.store.rooms, session.roomId) : undefined;
                    },
                    theaterOf(ticket) {
                        const room = this.roomOf(ticket);
                        return room ? $q.theaterById(this.store.theaters, room.theaterId) : undefined;
                    },
                    onCancel(ticket) {
                        this.store.cancelTicket(ticket.id);
                        $store.ui.notify($t('myTickets.canceled', { code: ticket.code }), 'warning');
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
