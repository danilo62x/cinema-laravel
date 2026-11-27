<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="sessionsAdminPage()">
        <x-app.page-header title="$t('sessionsAdmin.title')" subtitle="$t('sessionsAdmin.subtitle')">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="18" />
                    <span x-text="$t('sessionsAdmin.new')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        {{-- ---- Dia e cinema ---- --}}
        <div class="surface-card mb-5 rounded-2xl border p-4">
            <div class="no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1">
                <template x-for="value in days" :key="value">
                    <button type="button" @click="day = value"
                        class="focus-ring shrink-0 rounded-xl border px-4 py-2 text-sm font-medium capitalize transition"
                        :class="value === day
                            ? 'border-brand-500 bg-brand-500 text-white'
                            : 'border-themed text-body hover:border-brand-300 hover:text-brand-600'">
                        <span x-text="dayLabel(value)"></span>
                        <span class="ml-2 text-xs" :class="value === day ? 'text-white/70' : 'text-muted'"
                            x-text="$q.sessionsOfDay(store.sessions, value).length"></span>
                    </button>
                </template>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-themed pt-4">
                <template x-for="theater in store.theaters" :key="theater.id">
                    <button type="button" @click="theaterId = theater.id"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                        :class="theater.id === theaterId
                            ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                            : 'text-muted hover:text-body'"
                        x-text="theater.name"></button>
                </template>
                <span class="ml-auto text-xs text-muted"
                    x-text="$t('sessionsAdmin.dayCount', { count: dayCount })"></span>
            </div>
        </div>

        {{-- ---- Grade por sala ---- --}}
        <div class="space-y-4">
            <template x-for="room in theaterRooms" :key="room.id">
                <section class="surface-card rounded-2xl border p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="flex items-center gap-2 font-semibold text-heading">
                                <x-icon name="seat" :size="17" class="text-muted" />
                                <span x-text="room.name"></span>
                            </h2>
                            <p class="mt-0.5 text-xs text-muted"
                                x-text="$t('sessionsAdmin.roomMeta', {
                                    kind: room.kind,
                                    rows: room.rows.length,
                                    seats: room.seatsPerRow,
                                    cleanup: room.cleanupMin,
                                })"></p>
                        </div>
                        <button type="button" @click="openNew(room.id)"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-body transition hover:border-brand-400 hover:text-brand-600">
                            <x-icon name="plus" :size="14" />
                            <span x-text="$t('sessionsAdmin.addHere')"></span>
                        </button>
                    </div>

                    <template x-if="sessionsOfRoom(room).length > 0">
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                            <template x-for="session in sessionsOfRoom(room)" :key="session.id">
                                <article class="rounded-xl border border-themed p-4 transition hover:border-brand-300">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-lg font-bold text-heading" x-text="$time(session.startsAt)"></p>
                                            <p class="text-[11px] text-muted"
                                                x-text="$t('sessionsAdmin.endsAt', {
                                                    movie: $time($q.movieEndsAt(session, store.movies)),
                                                    free: $time($q.sessionEndsAt(session, store.movies, store.rooms)),
                                                })"></p>
                                        </div>
                                        <div class="flex shrink-0 gap-1">
                                            <button type="button" @click="openEdit(session)" :title="$t('common.edit')"
                                                :aria-label="$t('common.edit')"
                                                class="rounded-lg border border-themed p-1.5 text-muted transition hover:text-brand-600">
                                                <x-icon name="edit" :size="14" />
                                            </button>
                                            <button type="button" @click="remove(session)" :title="$t('common.remove')"
                                                :aria-label="$t('common.remove')"
                                                class="rounded-lg border border-themed p-1.5 text-muted transition hover:border-error-300 hover:text-error-500">
                                                <x-icon name="trash" :size="14" />
                                            </button>
                                        </div>
                                    </div>

                                    <a :href="'{{ url('/app/sessoes') }}/' + session.id"
                                        class="mt-2 block truncate text-sm font-medium text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                        x-text="movieOf(session) ? movieOf(session).title : '—'"></a>

                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <x-cn.status-pill kind="format" value="session.format" />
                                        <x-cn.status-pill kind="audio" value="session.audio" />
                                        <span class="text-xs font-medium text-body" x-text="$money(session.priceFull)"></span>
                                        <span class="text-xs text-muted" x-text="'/ ' + $money(session.priceHalf)"></span>
                                    </div>

                                    <div class="mt-3">
                                        <x-cn.occupancy-bar value="$q.sessionOccupancy(room, store.tickets, session.id)"
                                            size="sm"
                                            label="$t('sessions.seatsLeft', { count: $q.seatsLeft(room, store.tickets, session.id) })" />
                                    </div>
                                </article>
                            </template>
                        </div>
                    </template>
                    <template x-if="sessionsOfRoom(room).length === 0">
                        <p class="mt-4 rounded-xl border border-dashed border-themed px-4 py-6 text-center text-sm text-muted"
                            x-text="$t('sessionsAdmin.emptyRoom')"></p>
                    </template>
                </section>
            </template>

            <template x-if="theaterRooms.length === 0">
                <div class="surface-card rounded-2xl border">
                    <x-ui.empty-state icon="seat" title="$t('sessionsAdmin.noRooms')" />
                </div>
            </template>
        </div>

        <x-ui.modal open="open" close="open = false" size="lg"
            title="form.id ? $t('sessionsAdmin.edit') : $t('sessionsAdmin.create')"
            subtitle="$t('sessionsAdmin.formSubtitle')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.movie')"></label>
                    <select x-model.number="form.movieId"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                        <template x-for="movie in store.movies.filter((m) => m.status !== 'encerrado')" :key="movie.id">
                            <option :value="movie.id" x-text="movie.title + ' (' + movie.durationMin + ' min)'"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.room')"></label>
                    <select x-model.number="form.roomId" @change="syncFormat()"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                        <template x-for="theater in store.theaters" :key="theater.id">
                            <optgroup :label="theater.name">
                                <template x-for="room in store.rooms.filter((r) => r.theaterId === theater.id)" :key="room.id">
                                    <option :value="room.id" x-text="room.name"></option>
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
                    <input type="number" min="0" step="1" x-model.number="form.priceFull"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('sessionsAdmin.form.priceHalf')"></label>
                    <input type="number" min="0" step="1" x-model.number="form.priceHalf"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>

                <template x-if="conflictMessage">
                    <p class="flex items-start gap-2 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 sm:col-span-2 dark:bg-error-500/15 dark:text-error-400">
                        <x-icon name="alert-triangle" :size="16" class="mt-0.5 shrink-0" />
                        <span x-text="conflictMessage"></span>
                    </p>
                </template>
            </div>

            <x-slot:footer>
                <button type="button" @click="open = false"
                    class="rounded-lg border border-themed px-4 py-2 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800"
                    x-text="$t('common.cancel')"></button>
                <button type="button" @click="submit()"
                    class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                    x-text="$t('common.save')"></button>
            </x-slot:footer>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function sessionsAdminPage() {
                return {
                    now: Date.now(),
                    day: $q.startOfDay(Date.now()),
                    theaterId: null,
                    open: false,
                    conflictMessage: '',
                    formats: ['2D', '3D', 'IMAX', 'VIP'],
                    audios: ['dublado', 'legendado'],
                    form: {
                        id: null,
                        movieId: null,
                        roomId: null,
                        startsAt: cnFormat.toInputDateTime(new Date().toISOString()),
                        format: '2D',
                        audio: 'legendado',
                        priceFull: 34,
                        priceHalf: 17,
                    },

                    init() {
                        this.theaterId = this.store.theaters[0] ? this.store.theaters[0].id : 1;
                    },

                    get store() {
                        return $store.cinema;
                    },
                    get days() {
                        return $q.groupByDay(this.store.sessions).map((g) => g.day);
                    },
                    get theaterRooms() {
                        return this.store.rooms.filter((r) => r.theaterId === this.theaterId);
                    },
                    get daySessions() {
                        return $q.sessionsOfDay(this.store.sessions, this.day);
                    },
                    get dayCount() {
                        const ids = this.theaterRooms.map((r) => r.id);
                        return this.daySessions.filter((s) => ids.includes(s.roomId)).length;
                    },

                    sessionsOfRoom(room) {
                        return this.daySessions.filter((s) => s.roomId === room.id);
                    },
                    movieOf(session) {
                        return $q.movieById(this.store.movies, session.movieId);
                    },
                    dayLabel(value) {
                        const today = $q.startOfDay(this.now);
                        const diff = Math.round((value - today) / 86400000);
                        if (diff === 0) return $t('common.today');
                        if (diff === 1) return $t('common.tomorrow');
                        if (diff === -1) return $t('common.yesterday');
                        return $date(new Date(value).toISOString());
                    },

                    openNew(roomId) {
                        const room = this.store.rooms.find(
                            (r) => r.id === (roomId || (this.theaterRooms[0] ? this.theaterRooms[0].id : null))
                        );
                        const start = new Date(this.day);
                        start.setHours(19, 0, 0, 0);
                        const playing = this.store.movies.find((m) => m.status === 'em-cartaz');
                        this.conflictMessage = '';
                        this.form = {
                            id: null,
                            movieId: playing ? playing.id : this.store.movies[0].id,
                            roomId: room ? room.id : this.store.rooms[0].id,
                            startsAt: cnFormat.toInputDateTime(start.toISOString()),
                            format: room ? room.kind : '2D',
                            audio: 'legendado',
                            priceFull: 34,
                            priceHalf: 17,
                        };
                        this.open = true;
                    },
                    openEdit(session) {
                        this.conflictMessage = '';
                        this.form = {
                            id: session.id,
                            movieId: session.movieId,
                            roomId: session.roomId,
                            startsAt: cnFormat.toInputDateTime(session.startsAt),
                            format: session.format,
                            audio: session.audio,
                            priceFull: session.priceFull,
                            priceHalf: session.priceHalf,
                        };
                        this.open = true;
                    },
                    syncFormat() {
                        const room = $q.roomById(this.store.rooms, Number(this.form.roomId));
                        if (room) this.form.format = room.kind;
                    },

                    /**
                     * A recusa por conflito não é um "erro genérico": ela diz com qual
                     * sessão a candidata bateu e a que horas a sala vagaria, que é o que
                     * o gerente precisa para escolher o próximo horário.
                     */
                    submit() {
                        const result = this.store.saveSession({
                            id: this.form.id || undefined,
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
                        this.open = false;
                        this.day = $q.startOfDay(new Date(result.session.startsAt).getTime());
                        $store.ui.notifySuccess($t('sessionsAdmin.saved'));
                    },
                    remove(session) {
                        const movie = this.movieOf(session);
                        const question = $t('sessionsAdmin.confirmRemove', {
                            title: movie ? movie.title : '',
                            time: $time(session.startsAt),
                        });
                        if (!window.confirm(question)) return;
                        this.store.removeSession(session.id);
                        $store.ui.notify($t('sessionsAdmin.removed'), 'warning');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
