<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="sessionEditorPage({{ $sessionId }})">
        <template x-if="!session || !room || !movie">
            <div>@include('partials.not-found-body')</div>
        </template>

        <template x-if="session && room && movie">
            <div>
                <x-app.page-header title="movie.title"
                    subtitle="$t('sessionEditor.subtitle', { date: $date(session.startsAt), time: $time(session.startsAt), room: room.name })"
                    :crumbs="[
                        ['label' => 'Visão geral', 'expr' => '$t(\'appNav.dashboard\')', 'href' => url('/app'), 'icon' => 'dashboard'],
                        ['label' => 'Sessões', 'expr' => '$t(\'appNav.sessions\')', 'href' => url('/app/sessoes')],
                        ['label' => '', 'expr' => '$time(session.startsAt)'],
                    ]">
                    <x-slot:action>
                        <a :href="'{{ url('/sessao') }}/' + session.id"
                            class="inline-flex h-11 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-icon name="external-link" :size="16" />
                            <span x-text="$t('sessionEditor.viewPublic')"></span>
                        </a>
                    </x-slot:action>
                </x-app.page-header>

                <div class="surface-card mb-6 flex flex-wrap items-center gap-4 rounded-2xl border p-5">
                    <div class="w-14 shrink-0">
                        <x-cn.movie-poster movie="movie" size="sm" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-heading" x-text="movie.title"></p>
                        <p class="mt-0.5 truncate text-xs text-muted"
                            x-text="(theater ? theater.name : '—') + ' · ' + room.name + ' · ' + $datetime(session.startsAt)"></p>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <x-cn.status-pill kind="format" value="session.format" />
                            <x-cn.status-pill kind="audio" value="session.audio" />
                        </div>
                    </div>
                    <div class="w-full sm:w-56">
                        <x-cn.occupancy-bar value="occupancy" sold="sold" capacity="capacity" />
                        <p class="mt-1.5 text-xs text-muted" x-text="$t('sessions.seatsLeft', { count: seatsLeft })"></p>
                    </div>
                </div>

                <div class="surface-card rounded-2xl border p-5">
                    <x-ui.tabs model="tab" :tabs="[
                        ['label' => '$t(\'sessionEditor.tabs.data\')', 'icon' => 'file-text'],
                        ['label' => '$t(\'sessionEditor.tabs.seats\')', 'icon' => 'seat'],
                        ['label' => '$t(\'sessionEditor.tabs.sales\') + \' (\' + sessionTickets.length + \')\'', 'icon' => 'cash-register'],
                    ]" />

                    <div class="pt-5 text-sm text-body" role="tabpanel">
                        {{-- ---- Dados ---- --}}
                        <div x-show="tab === 0" class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.movie')"></label>
                                <select x-model.number="form.movieId"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                                    <template x-for="m in store.movies" :key="m.id">
                                        <option :value="m.id" x-text="m.title + ' (' + m.durationMin + ' min)'"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.room')"></label>
                                <select x-model.number="form.roomId" @change="syncFormat()"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                                    <template x-for="th in store.theaters" :key="th.id">
                                        <optgroup :label="th.name">
                                            <template x-for="r in store.rooms.filter((x) => x.theaterId === th.id)" :key="r.id">
                                                <option :value="r.id" x-text="r.name"></option>
                                            </template>
                                        </optgroup>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.startsAt')"></label>
                                <input type="datetime-local" x-model="form.startsAt"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('common.format')"></label>
                                <select x-model="form.format"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                                    <template x-for="f in formats" :key="f">
                                        <option :value="f" x-text="f"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.audio')"></label>
                                <select x-model="form.audio"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                                    <template x-for="a in audios" :key="a">
                                        <option :value="a" x-text="$t('audio.' + a)"></option>
                                    </template>
                                </select>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.priceFull')"></label>
                                <input type="number" min="0" x-model.number="form.priceFull"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.priceHalf')"></label>
                                <input type="number" min="0" x-model.number="form.priceHalf"
                                    class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                            </div>

                            <div class="rounded-xl border border-themed p-4 text-sm sm:col-span-2">
                                <p class="font-medium text-heading" x-text="$t('sessionEditor.window')"></p>
                                <p class="mt-1 text-muted"
                                    x-text="$t('sessionEditor.windowDesc', {
                                        start: $time(session.startsAt),
                                        movie: $time($q.movieEndsAt(session, store.movies)),
                                        cleanup: room.cleanupMin,
                                        free: $time($q.sessionEndsAt(session, store.movies, store.rooms)),
                                    })"></p>
                            </div>

                            <template x-if="conflictMessage">
                                <p class="flex items-start gap-2 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 sm:col-span-2 dark:bg-error-500/15 dark:text-error-400">
                                    <x-icon name="alert-triangle" :size="16" class="mt-0.5 shrink-0" />
                                    <span x-text="conflictMessage"></span>
                                </p>
                            </template>

                            <div class="sm:col-span-2">
                                <button type="button" @click="submit()"
                                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                                    <x-icon name="check" :size="16" />
                                    <span x-text="$t('common.save')"></span>
                                </button>
                            </div>
                        </div>

                        {{-- ---- Poltronas ---- --}}
                        <div x-show="tab === 1" x-cloak>
                            <div class="grid gap-4 sm:grid-cols-4">
                                <div class="rounded-xl border border-themed p-4">
                                    <p class="text-xs text-muted" x-text="$t('sessionEditor.stats.capacity')"></p>
                                    <p class="mt-1 text-xl font-bold text-heading" x-text="capacity"></p>
                                </div>
                                <div class="rounded-xl border border-themed p-4">
                                    <p class="text-xs text-muted" x-text="$t('sessionEditor.stats.sold')"></p>
                                    <p class="mt-1 text-xl font-bold text-heading" x-text="sold"></p>
                                </div>
                                <div class="rounded-xl border border-themed p-4">
                                    <p class="text-xs text-muted" x-text="$t('sessionEditor.stats.blocked')"></p>
                                    <p class="mt-1 text-xl font-bold text-heading" x-text="room.blocked.length"></p>
                                </div>
                                <div class="rounded-xl border border-themed p-4">
                                    <p class="text-xs text-muted" x-text="$t('sessionEditor.stats.half')"></p>
                                    <p class="mt-1 text-xl font-bold text-heading">
                                        <span x-text="$q.halfPriceLeft(room, store.tickets, session.id)"></span>
                                        <span class="ml-1 text-sm font-normal text-muted"
                                            x-text="'/ ' + $q.halfPriceCap(room)"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4">
                                <x-cn.occupancy-bar value="occupancy" label="$t('session.occupancy')" sold="sold" capacity="capacity" />
                            </div>

                            <p class="mt-5 flex items-start gap-2 rounded-xl bg-blue-light-50 p-3 text-xs text-blue-light-700 dark:bg-blue-light-500/10 dark:text-blue-light-200">
                                <x-icon name="info" :size="15" class="mt-0.5 shrink-0" />
                                <span x-text="$t('sessionEditor.seats.hint')"></span>
                            </p>

                            <div class="mt-6">
                                <x-cn.seat-map rows="grid" click="onSeatClick(seat)" mode="manage" />
                            </div>

                            <div class="mt-6 border-t border-themed pt-4">
                                <x-cn.seat-legend />
                            </div>
                        </div>

                        {{-- ---- Vendas ---- --}}
                        <div x-show="tab === 2" x-cloak>
                            <template x-if="sessionTickets.length > 0">
                                <div>
                                    <div class="mb-4 grid gap-4 sm:grid-cols-3">
                                        <div class="rounded-xl border border-themed p-4">
                                            <p class="text-xs text-muted" x-text="$t('sessionEditor.stats.revenue')"></p>
                                            <p class="mt-1 text-xl font-bold text-heading" x-text="$money(revenue)"></p>
                                        </div>
                                        <div class="rounded-xl border border-themed p-4">
                                            <p class="text-xs text-muted" x-text="$t('ticketKind.inteira')"></p>
                                            <p class="mt-1 text-xl font-bold text-heading" x-text="split.inteira"></p>
                                        </div>
                                        <div class="rounded-xl border border-themed p-4">
                                            <p class="text-xs text-muted" x-text="$t('ticketKind.meia')"></p>
                                            <p class="mt-1 text-xl font-bold text-heading" x-text="split.meia"></p>
                                        </div>
                                    </div>

                                    <div class="overflow-x-auto">
                                        <table class="w-full min-w-[46rem] text-left text-sm">
                                            <thead>
                                                <tr class="border-b border-themed text-xs tracking-wider text-muted uppercase">
                                                    <th class="px-4 py-3 font-medium" x-text="$t('sales.columns.customer')"></th>
                                                    <th class="px-4 py-3 font-medium" x-text="$t('tickets.seat')"></th>
                                                    <th class="px-4 py-3 font-medium" x-text="$t('sales.columns.kind')"></th>
                                                    <th class="px-4 py-3 font-medium" x-text="$t('sales.columns.channel')"></th>
                                                    <th class="px-4 py-3 font-medium" x-text="$t('sales.columns.price')"></th>
                                                    <th class="px-4 py-3 font-medium" x-text="$t('common.status')"></th>
                                                    <th class="px-4 py-3 text-right font-medium" x-text="$t('common.actions')"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="ticket in sessionTickets" :key="ticket.id">
                                                    <tr class="border-b border-themed last:border-0">
                                                        <td class="px-4 py-3">
                                                            <div class="flex items-center gap-2.5">
                                                                <x-ui.avatar src="customerOf(ticket)?.avatar" name="customerOf(ticket)?.name" size="xs" />
                                                                <div class="min-w-0">
                                                                    <p class="truncate font-medium text-heading"
                                                                        x-text="customerOf(ticket) ? customerOf(ticket).name : '—'"></p>
                                                                    <p class="truncate font-mono text-[11px] text-muted" x-text="ticket.code"></p>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="px-4 py-3 font-semibold text-body" x-text="ticket.seat"></td>
                                                        <td class="px-4 py-3"><x-cn.status-pill kind="ticketKind" value="ticket.kind" /></td>
                                                        <td class="px-4 py-3"><x-cn.status-pill kind="channel" value="ticket.channel" /></td>
                                                        <td class="px-4 py-3 whitespace-nowrap text-body" x-text="$money(ticket.price)"></td>
                                                        <td class="px-4 py-3"><x-cn.status-pill kind="ticket" value="ticket.status" /></td>
                                                        <td class="px-4 py-3">
                                                            <div class="flex items-center justify-end gap-1">
                                                                <template x-if="ticket.status === 'valido'">
                                                                    <span class="contents">
                                                                        <button type="button" @click="markUsed(ticket)"
                                                                            :title="$t('sales.markUsed')" :aria-label="$t('sales.markUsed')"
                                                                            class="rounded-lg border border-themed p-2 text-muted transition hover:text-success-600">
                                                                            <x-icon name="check" :size="15" />
                                                                        </button>
                                                                        <button type="button" @click="refund(ticket)"
                                                                            :title="$t('sales.refund')" :aria-label="$t('sales.refund')"
                                                                            class="rounded-lg border border-themed p-2 text-muted transition hover:border-error-300 hover:text-error-500">
                                                                            <x-icon name="ban" :size="15" />
                                                                        </button>
                                                                    </span>
                                                                </template>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>
                            <template x-if="sessionTickets.length === 0">
                                <div>
                                    <x-ui.empty-state icon="ticket" title="$t('sessionEditor.sales.empty')"
                                        description="$t('sessionEditor.sales.emptyDesc')" />
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function sessionEditorPage(sessionId) {
                return {
                    sessionId,
                    tab: 0,
                    conflictMessage: '',
                    formats: ['2D', '3D', 'IMAX', 'VIP'],
                    audios: ['dublado', 'legendado'],
                    form: {
                        movieId: null,
                        roomId: null,
                        startsAt: cnFormat.toInputDateTime(new Date().toISOString()),
                        format: '2D',
                        audio: 'legendado',
                        priceFull: 34,
                        priceHalf: 17,
                    },

                    init() {
                        const session = this.session;
                        if (!session) return;
                        this.form = {
                            movieId: session.movieId,
                            roomId: session.roomId,
                            startsAt: cnFormat.toInputDateTime(session.startsAt),
                            format: session.format,
                            audio: session.audio,
                            priceFull: session.priceFull,
                            priceHalf: session.priceHalf,
                        };
                    },

                    get store() {
                        return $store.cinema;
                    },
                    get session() {
                        return $q.sessionById(this.store.sessions, this.sessionId);
                    },
                    get movie() {
                        return this.session ? $q.movieById(this.store.movies, this.session.movieId) : undefined;
                    },
                    get room() {
                        return this.session ? $q.roomById(this.store.rooms, this.session.roomId) : undefined;
                    },
                    get theater() {
                        return this.room ? $q.theaterById(this.store.theaters, this.room.theaterId) : undefined;
                    },
                    get grid() {
                        return this.room && this.session
                            ? $q.seatMap(this.room, this.store.tickets, this.session.id)
                            : [];
                    },
                    get sessionTickets() {
                        return this.session ? $q.ticketsOfSession(this.store.tickets, this.session.id) : [];
                    },
                    get capacity() {
                        return this.room ? $q.roomCapacity(this.room) : 0;
                    },
                    get sold() {
                        return this.session ? $q.activeTickets(this.store.tickets, this.session.id).length : 0;
                    },
                    get seatsLeft() {
                        return this.room && this.session
                            ? $q.seatsLeft(this.room, this.store.tickets, this.session.id)
                            : 0;
                    },
                    get occupancy() {
                        return this.room && this.session
                            ? $q.sessionOccupancy(this.room, this.store.tickets, this.session.id)
                            : 0;
                    },
                    get split() {
                        return $q.ticketKindSplit(this.sessionTickets);
                    },
                    get revenue() {
                        return $q.ticketsRevenue(this.sessionTickets);
                    },

                    customerOf(ticket) {
                        return $q.customerById(this.store.customers, ticket.customerId);
                    },
                    syncFormat() {
                        const room = $q.roomById(this.store.rooms, Number(this.form.roomId));
                        if (room) this.form.format = room.kind;
                    },
                    submit() {
                        const result = this.store.saveSession({
                            id: this.sessionId,
                            movieId: Number(this.form.movieId),
                            roomId: Number(this.form.roomId),
                            startsAt: cnFormat.fromInputDateTime(this.form.startsAt),
                            format: this.form.format,
                            audio: this.form.audio,
                            priceFull: Number(this.form.priceFull) || 0,
                            priceHalf: Number(this.form.priceHalf) || 0,
                        });
                        if (!result.ok) {
                            this.conflictMessage = $t('sessionsAdmin.conflict', {
                                title: result.conflict.movieTitle,
                                start: $time(result.conflict.session.startsAt),
                                free: $time(result.conflict.endsAt),
                            });
                            return;
                        }
                        this.conflictMessage = '';
                        $store.ui.notifySuccess($t('sessionsAdmin.saved'));
                    },

                    /**
                     * No painel o clique no mapa não vende: ele tira a poltrona de
                     * circulação. Uma poltrona ocupada não pode ser bloqueada — o
                     * ingresso já foi vendido.
                     */
                    onSeatClick(seat) {
                        if (!this.room) return;
                        if (seat.state === 'ocupada') {
                            $store.ui.notify($t('sessionEditor.seats.occupied', { seat: seat.code }), 'warning');
                            return;
                        }
                        this.store.toggleSeatBlock(this.room.id, seat.code);
                        $store.ui.notify(
                            seat.state === 'bloqueada'
                                ? $t('sessionEditor.seats.released', { seat: seat.code })
                                : $t('sessionEditor.seats.blocked', { seat: seat.code }),
                            'info'
                        );
                    },
                    markUsed(ticket) {
                        this.store.useTicket(ticket.id);
                        $store.ui.notify($t('sales.used', { code: ticket.code }), 'info');
                    },
                    refund(ticket) {
                        this.store.cancelTicket(ticket.id);
                        $store.ui.notify($t('sales.refunded', { code: ticket.code }), 'warning');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
