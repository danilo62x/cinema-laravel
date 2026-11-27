<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="roomsPage()">
        <x-app.page-header title="$t('rooms.title')" subtitle="$t('rooms.subtitle')">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="18" />
                    <span x-text="$t('rooms.new')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <template x-if="store.rooms.length > 0">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <template x-for="room in store.rooms" :key="room.id">
                    <article class="surface-card rounded-2xl border p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate font-semibold text-heading" x-text="room.name"></h2>
                                <p class="truncate text-xs text-muted" x-text="theaterName(room)"></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <x-cn.status-pill kind="format" value="room.kind" />
                                <button type="button" @click="openEdit(room)" :title="$t('common.edit')"
                                    :aria-label="$t('common.edit')"
                                    class="rounded-lg border border-themed p-2 text-muted transition hover:text-brand-600">
                                    <x-icon name="edit" :size="15" />
                                </button>
                            </div>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                            <div class="rounded-xl border border-themed p-3">
                                <dt class="text-xs text-muted" x-text="$t('rooms.capacity')"></dt>
                                <dd class="mt-0.5 text-lg font-bold text-heading" x-text="$q.roomCapacity(room)"></dd>
                            </div>
                            <div class="rounded-xl border border-themed p-3">
                                <dt class="text-xs text-muted" x-text="$t('rooms.layout')"></dt>
                                <dd class="mt-0.5 text-lg font-bold text-heading"
                                    x-text="room.rows.length + '×' + room.seatsPerRow"></dd>
                            </div>
                        </dl>

                        <ul class="mt-4 space-y-2 text-xs text-muted">
                            <li class="flex items-center justify-between gap-2">
                                <span x-text="$t('rooms.aisles')"></span>
                                <span class="font-medium text-body"
                                    x-text="room.aisleAfter.length ? room.aisleAfter.join(', ') : $t('common.none')"></span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span x-text="$t('rooms.cleanup')"></span>
                                <span class="font-medium text-body"
                                    x-text="$t('rooms.minutes', { count: room.cleanupMin })"></span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span x-text="$t('rooms.special')"></span>
                                <span class="font-medium text-body" x-text="room.special.length"></span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span x-text="$t('rooms.blocked')"></span>
                                <span class="font-medium text-body"
                                    x-text="room.blocked.length ? room.blocked.join(', ') : $t('common.none')"></span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span x-text="$t('rooms.halfCap')"></span>
                                <span class="font-medium text-body" x-text="$q.halfPriceCap(room)"></span>
                            </li>
                        </ul>

                        <div class="mt-4 border-t border-themed pt-4">
                            <x-cn.occupancy-bar value="occupancyOf(room)" label="$t('rooms.occupancy', { count: days })" />
                            <p class="mt-2 text-xs text-muted"
                                x-text="$t('rooms.upcoming', { count: upcomingOf(room) })"></p>
                        </div>

                        <a href="{{ url('/app/sessoes') }}"
                            class="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-brand-500 hover:text-brand-600">
                            <span x-text="$t('rooms.seeSchedule')"></span>
                            <x-icon name="arrow-right" :size="14" />
                        </a>
                    </article>
                </template>
            </div>
        </template>

        <template x-if="store.rooms.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="seat" title="$t('rooms.empty')" description="$t('rooms.emptyDesc')" />
            </div>
        </template>

        <x-ui.modal open="open" close="open = false" size="lg"
            title="form.id ? $t('rooms.edit') : $t('rooms.create')" subtitle="$t('rooms.formSubtitle')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.name')"></label>
                    <input x-model="form.name"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.theater')"></label>
                    <select x-model.number="form.theaterId"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                        <template x-for="theater in store.theaters" :key="theater.id">
                            <option :value="theater.id" x-text="theater.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.kind')"></label>
                    <select x-model="form.kind"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                        <template x-for="kind in kinds" :key="kind">
                            <option :value="kind" x-text="kind"></option>
                        </template>
                    </select>
                    <p class="mt-1 text-xs text-muted" x-text="$t('rooms.form.kindHint')"></p>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.cleanup')"></label>
                    <input type="number" min="0" max="90" step="5" x-model.number="form.cleanupMin"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    <p class="mt-1 text-xs text-muted" x-text="$t('rooms.form.cleanupHint')"></p>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.rows')"></label>
                    <input type="number" min="1" max="16" x-model.number="form.rowCount"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.seatsPerRow')"></label>
                    <input type="number" min="4" max="30" x-model.number="form.seatsPerRow"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('rooms.form.aisles')"></label>
                    <input x-model="form.aisleAfter" placeholder="4, 12"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    <p class="mt-1 text-xs text-muted" x-text="$t('rooms.form.aislesHint')"></p>
                </div>

                <p class="rounded-lg bg-brand-50 px-4 py-3 text-xs text-brand-700 sm:col-span-2 dark:bg-brand-500/10 dark:text-brand-300"
                    x-text="$t('rooms.form.preview', {
                        seats: Math.max(1, Number(form.rowCount) || 1) * Math.max(4, Number(form.seatsPerRow) || 4),
                    })"></p>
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
            const ROOM_ROW_LABELS = 'ABCDEFGHIJKLMNOP'.split('');

            function roomForm(room, fallbackTheater) {
                if (!room) {
                    return {
                        id: null,
                        theaterId: fallbackTheater,
                        name: '',
                        kind: '2D',
                        rowCount: 8,
                        seatsPerRow: 14,
                        aisleAfter: '4, 10',
                        cleanupMin: 20,
                    };
                }
                return {
                    id: room.id,
                    theaterId: room.theaterId,
                    name: room.name,
                    kind: room.kind,
                    rowCount: room.rows.length,
                    seatsPerRow: room.seatsPerRow,
                    aisleAfter: room.aisleAfter.join(', '),
                    cleanupMin: room.cleanupMin,
                };
            }

            function roomsPage() {
                return {
                    now: Date.now(),
                    days: 7,
                    open: false,
                    kinds: ['2D', '3D', 'IMAX', 'VIP'],
                    form: roomForm(null, 1),

                    get store() {
                        return $store.cinema;
                    },

                    theaterName(room) {
                        const theater = $q.theaterById(this.store.theaters, room.theaterId);
                        return theater ? theater.name : '—';
                    },
                    occupancyOf(room) {
                        return $q.roomOccupancy(room, this.store.sessions, this.store.tickets, this.days, this.now);
                    },
                    upcomingOf(room) {
                        return $q.sessionsOfRoom(this.store.sessions, room.id, true, this.now).length;
                    },

                    openNew() {
                        this.form = roomForm(null, this.store.theaters[0] ? this.store.theaters[0].id : 1);
                        this.open = true;
                    },
                    openEdit(room) {
                        this.form = roomForm(room, room.theaterId);
                        this.open = true;
                    },

                    /**
                     * As fileiras são geradas a partir da quantidade: o gerente pensa em
                     * "dez fileiras", não em ['A','B',...]. Os corredores entram como uma
                     * lista de números de assento, do jeito que a planta da sala mostra.
                     */
                    submit() {
                        const rowCount = Math.max(1, Math.min(ROOM_ROW_LABELS.length, Number(this.form.rowCount) || 1));
                        const aisleAfter = String(this.form.aisleAfter || '')
                            .split(',')
                            .map((piece) => Number(piece.trim()))
                            .filter((n) => Number.isFinite(n) && n > 0);

                        this.store.saveRoom({
                            id: this.form.id || undefined,
                            theaterId: Number(this.form.theaterId),
                            name: (this.form.name || '').trim() || $t('rooms.new'),
                            kind: this.form.kind,
                            rows: ROOM_ROW_LABELS.slice(0, rowCount),
                            seatsPerRow: Math.max(4, Number(this.form.seatsPerRow) || 10),
                            aisleAfter,
                            cleanupMin: Math.max(0, Number(this.form.cleanupMin) || 0),
                        });
                        this.open = false;
                        $store.ui.notifySuccess($t('rooms.saved'));
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
