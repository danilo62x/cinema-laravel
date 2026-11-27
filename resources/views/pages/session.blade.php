<x-layout.public :pageTitle="$pageTitle ?? null">
    <div x-data="sessionPage({{ $sessionId }})">
        <template x-if="!session || !movie || !room">
            <div>@include('partials.not-found-body')</div>
        </template>

        <template x-if="session && movie && room">
            <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <nav aria-label="Breadcrumb">
                    <ol class="flex flex-wrap items-center gap-1.5 text-sm">
                        <li class="flex min-w-0 items-center gap-1.5">
                            <a href="{{ url('/') }}"
                                class="inline-flex min-w-0 items-center gap-1.5 text-muted transition hover:text-brand-600 dark:hover:text-brand-400">
                                <x-icon name="home" :size="15" />
                                <span class="truncate" x-text="$t('nav.home')"></span>
                            </a>
                            <x-icon name="chevron-right" :size="14" class="text-gray-400" />
                        </li>
                        <li class="flex min-w-0 items-center gap-1.5">
                            <a href="{{ url('/filmes') }}"
                                class="inline-flex min-w-0 items-center gap-1.5 text-muted transition hover:text-brand-600 dark:hover:text-brand-400">
                                <span class="truncate" x-text="$t('nav.movies')"></span>
                            </a>
                            <x-icon name="chevron-right" :size="14" class="text-gray-400" />
                        </li>
                        <li class="flex min-w-0 items-center gap-1.5">
                            <a :href="'{{ url('/filme') }}/' + movie.slug"
                                class="inline-flex min-w-0 items-center gap-1.5 text-muted transition hover:text-brand-600 dark:hover:text-brand-400">
                                <span class="truncate" x-text="movie.title"></span>
                            </a>
                            <x-icon name="chevron-right" :size="14" class="text-gray-400" />
                        </li>
                        <li class="flex min-w-0 items-center gap-1.5">
                            <span aria-current="page" class="truncate font-medium text-heading"
                                x-text="$time(session.startsAt)"></span>
                        </li>
                    </ol>
                </nav>

                {{-- ---- Cabeçalho da sessão ---- --}}
                <header class="surface-card mt-5 flex flex-col gap-4 rounded-2xl border p-5 sm:flex-row sm:items-center">
                    <a :href="'{{ url('/filme') }}/' + movie.slug" class="w-16 shrink-0">
                        <x-cn.movie-poster movie="movie" size="sm" />
                    </a>

                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-xl font-bold text-heading" x-text="movie.title"></h1>
                        <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="calendar" :size="14" />
                                <span x-text="$date(session.startsAt)"></span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="clock" :size="14" />
                                <span x-text="$time(session.startsAt) + ' → ' + $time(endsAt) + ' · ' + $duration(movie.durationMin)"></span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <x-icon name="store" :size="14" />
                                <span x-text="(theater ? theater.name : '—') + ' · ' + room.name"></span>
                            </span>
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                            <x-cn.status-pill kind="format" value="session.format" />
                            <x-cn.status-pill kind="audio" value="session.audio" />
                        </div>
                    </div>

                    <div class="w-full shrink-0 sm:w-48">
                        <x-cn.occupancy-bar value="occupancy" label="$t('session.occupancy')" />
                        <p class="mt-2 text-xs text-muted" x-text="$t('sessions.seatsLeft', { count: seatsLeft })"></p>
                    </div>
                </header>

                <div class="mt-6 grid gap-6 lg:grid-cols-[1.55fr_1fr]">
                    {{-- ---- Mapa ---- --}}
                    <section class="surface-card min-w-0 rounded-2xl border p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-lg font-semibold text-heading" x-text="$t('session.pickSeats')"></h2>
                            <p class="text-xs text-muted"
                                x-text="$t('session.maxSeats', { count: maxSeats })"></p>
                        </div>

                        <div class="mt-6">
                            <x-cn.seat-map rows="grid" selected="pickedCodes" click="onSeatClick(seat)" mode="buy" />
                        </div>

                        <div class="mt-6 border-t border-themed pt-4">
                            <x-cn.seat-legend />
                        </div>
                    </section>

                    {{-- ---- Resumo ---- --}}
                    <aside class="min-w-0">
                        <div class="surface-card sticky top-24 rounded-2xl border p-5">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-lg font-semibold text-heading" x-text="$t('session.summary')"></h2>
                                <template x-if="mine.length > 0">
                                    <button type="button" @click="store.clearSelection()"
                                        class="text-xs font-medium text-muted transition hover:text-error-500"
                                        x-text="$t('session.clear')"></button>
                                </template>
                            </div>

                            <template x-if="mine.length === 0">
                                <p class="mt-4 rounded-xl border border-dashed border-themed px-4 py-6 text-center text-sm text-muted"
                                    x-text="$t('session.emptySelection')"></p>
                            </template>

                            <template x-if="mine.length > 0">
                                <ul class="mt-4 space-y-3">
                                    <template x-for="pick in mine" :key="pick.code">
                                        <li class="rounded-xl border border-themed p-3">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="inline-flex items-center gap-2 font-semibold text-heading">
                                                    <x-icon name="seat" :size="16" />
                                                    <span x-text="pick.code"></span>
                                                </span>
                                                <button type="button" @click="store.toggleSeat(session.id, pick.code)"
                                                    :aria-label="$t('common.remove')"
                                                    class="rounded-lg p-1 text-muted transition hover:text-error-500">
                                                    <x-icon name="x" :size="15" />
                                                </button>
                                            </div>

                                            <div class="mt-2.5 grid grid-cols-2 gap-1.5">
                                                <template x-for="kind in ['inteira', 'meia']" :key="kind">
                                                    <button type="button"
                                                        :disabled="kind === 'meia' && pick.kind !== 'meia' && halfLeft <= 0"
                                                        @click="onSetKind(pick.code, kind)"
                                                        class="focus-ring rounded-lg border px-2 py-2 text-left text-xs transition"
                                                        :class="pick.kind === kind
                                                            ? 'border-brand-500 bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                                                            : (kind === 'meia' && halfLeft <= 0)
                                                                ? 'cursor-not-allowed border-themed text-gray-400 dark:text-gray-600'
                                                                : 'border-themed text-body hover:border-brand-300'">
                                                        <span class="block font-medium" x-text="$t('ticketKind.' + kind)"></span>
                                                        <span class="block font-semibold"
                                                            x-text="$money(kind === 'meia' ? session.priceHalf : session.priceFull)"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </li>
                                    </template>
                                </ul>
                            </template>

                            {{-- A cota de meia é a regra que mais gera briga no balcão, então
                                 fica visível o tempo todo, e não escondida num aviso de erro. --}}
                            <div class="mt-4 flex items-start gap-2 rounded-xl bg-warning-50 p-3 text-xs text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">
                                <x-icon name="info" :size="15" class="mt-0.5 shrink-0" />
                                <p x-text="$t('session.halfLeft', { count: halfLeft })"></p>
                            </div>

                            <dl class="mt-4 space-y-2 border-t border-themed pt-4 text-sm">
                                <div class="flex items-center justify-between">
                                    <dt class="text-muted" x-text="$t('session.seatsChosen')"></dt>
                                    <dd class="font-medium text-body" x-text="mine.length"></dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-muted" x-text="$t('ticketKind.meia')"></dt>
                                    <dd class="font-medium text-body" x-text="pickedHalf"></dd>
                                </div>
                                <div class="flex items-center justify-between border-t border-themed pt-2">
                                    <dt class="font-medium text-heading" x-text="$t('common.total')"></dt>
                                    <dd class="text-xl font-bold text-heading" x-text="$money(total)"></dd>
                                </div>
                            </dl>

                            <button type="button" :disabled="mine.length === 0" @click="buy()"
                                class="focus-ring mt-4 flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600 disabled:cursor-not-allowed disabled:opacity-50">
                                <x-icon name="ticket" :size="16" />
                                <span x-text="$t('session.buy')"></span>
                            </button>
                            <p class="mt-2 text-center text-[11px] text-muted" x-text="$t('session.buyHint')"></p>
                        </div>
                    </aside>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function sessionPage(sessionId) {
                return {
                    sessionId,
                    maxSeats: window.MAX_SEATS_PER_PURCHASE,

                    init() {
                        if (this.session) this.store.openSelection(this.session.id);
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
                    get mine() {
                        return this.session && this.store.selectionSessionId === this.session.id
                            ? this.store.selection
                            : [];
                    },
                    get pickedCodes() {
                        return this.mine.map((s) => s.code);
                    },
                    get pickedHalf() {
                        return this.mine.filter((s) => s.kind === 'meia').length;
                    },
                    /** Cota legal restante já descontando as meias desta seleção. */
                    get halfLeft() {
                        if (!this.room || !this.session) return 0;
                        const sold = $q.halfPriceLeft(this.room, this.store.tickets, this.session.id);
                        return Math.max(0, sold - this.pickedHalf);
                    },
                    get occupancy() {
                        return this.room && this.session
                            ? $q.sessionOccupancy(this.room, this.store.tickets, this.session.id)
                            : 0;
                    },
                    get seatsLeft() {
                        return this.room && this.session
                            ? $q.seatsLeft(this.room, this.store.tickets, this.session.id)
                            : 0;
                    },
                    get endsAt() {
                        return this.session ? $q.movieEndsAt(this.session, this.store.movies) : null;
                    },
                    get total() {
                        return this.store.selectionTotal();
                    },

                    onSeatClick(seat) {
                        if (!this.session) return;
                        const result = this.store.toggleSeat(this.session.id, seat.code);
                        if (result.ok) return;
                        if (result.error === 'limite') {
                            $store.ui.notifyWarning(
                                $t('session.errors.limit', { count: result.limit || this.maxSeats })
                            );
                            return;
                        }
                        $store.ui.notifyError($t('session.errors.' + (result.error || 'ocupada')));
                    },
                    onSetKind(code, kind) {
                        if (kind === 'meia' && this.halfLeft <= 0) {
                            $store.ui.notifyWarning($t('session.errors.halfSoldOut'));
                            return;
                        }
                        this.store.setSeatKind(code, kind);
                    },
                    buy() {
                        const result = this.store.buySelection(window.VISITOR_ID);
                        if (!result.ok) {
                            $store.ui.notifyError($t('session.errors.noSeats'));
                            return;
                        }
                        $store.ui.notifySuccess($t('session.bought', { count: result.tickets.length }));
                        window.location.href = '{{ url('/meus-ingressos') }}';
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
