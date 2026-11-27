@props([
    'sessions' => 'sessions',
    'now' => 'Date.now()',
])
{{-- Seleção de sessão como a bilheteria pensa: primeiro o dia, depois o
     cinema, depois a sala. Agrupar por dia antes de tudo evita a lista
     quilométrica de horários que mistura hoje com sábado.
     Porte de components/cn/SessionPicker.tsx. --}}
<div x-data="{
        dayIndex: 0,
        pickerNow: {{ $now }},
        get sessionList() { return ({{ $sessions }}) || [] },
        get days() { return $q.groupByDay(this.sessionList) },
        get active() {
            if (!this.days.length) return null;
            return this.days[Math.min(this.dayIndex, this.days.length - 1)];
        },
        get byTheater() {
            if (!this.active) return [];
            const store = $store.cinema;
            const map = new Map();
            for (const session of this.active.sessions) {
                const room = $q.roomById(store.rooms, session.roomId);
                if (!room) continue;
                const list = map.get(room.theaterId);
                if (list) list.push(session);
                else map.set(room.theaterId, [session]);
            }
            return [...map.entries()].map(([theaterId, list]) => ({
                theater: $q.theaterById(store.theaters, theaterId),
                sessions: list,
            }));
        },
        dayLabel(dayMs) {
            const today = new Date(this.pickerNow);
            today.setHours(0, 0, 0, 0);
            const diff = Math.round((dayMs - today.getTime()) / 86400000);
            if (diff === 0) return $t('common.today');
            if (diff === 1) return $t('common.tomorrow');
            const locale = $lang === 'pt-BR' ? 'pt-BR' : $lang === 'es' ? 'es-ES' : 'en-US';
            return new Intl.DateTimeFormat(locale, { weekday: 'short', day: '2-digit', month: '2-digit' })
                .format(new Date(dayMs));
        },
        seatsLeftOf(session) {
            const room = $q.roomById($store.cinema.rooms, session.roomId);
            return room ? $q.seatsLeft(room, $store.cinema.tickets, session.id) : 0;
        },
        roomOf(session) {
            return $q.roomById($store.cinema.rooms, session.roomId);
        },
    }">
    <template x-if="days.length === 0">
        <div>
            <x-ui.empty-state icon="calendar" title="$t('movie.noSessions')" description="$t('movie.noSessionsDesc')" />
        </div>
    </template>

    <template x-if="days.length > 0">
        <div>
            <div class="no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
                <template x-for="(group, i) in days" :key="group.day">
                    <button type="button" @click="dayIndex = i"
                        class="focus-ring shrink-0 rounded-xl border px-4 py-2.5 text-sm font-medium capitalize transition"
                        :class="active && group.day === active.day
                            ? 'border-brand-500 bg-brand-500 text-white'
                            : 'border-themed text-body hover:border-brand-300 hover:text-brand-600'">
                        <span x-text="dayLabel(group.day)"></span>
                        <span class="ml-2 text-xs"
                            :class="active && group.day === active.day ? 'text-white/70' : 'text-muted'"
                            x-text="group.sessions.length"></span>
                    </button>
                </template>
            </div>

            <div class="mt-5 space-y-6">
                <template x-for="entry in byTheater" :key="entry.theater ? entry.theater.id : 'x'">
                    <section>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h3 class="text-sm font-semibold text-heading" x-text="entry.theater ? entry.theater.name : '—'"></h3>
                            <p class="text-xs text-muted" x-text="entry.theater ? entry.theater.address : ''"></p>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2.5">
                            <template x-for="session in entry.sessions" :key="session.id">
                                <a :href="'{{ url('/sessao') }}/' + session.id"
                                    class="surface-card min-w-[8.5rem] rounded-xl border p-3 transition"
                                    :class="seatsLeftOf(session) <= 0
                                        ? 'pointer-events-none opacity-50'
                                        : 'hover:border-brand-400 hover:shadow-theme-sm'">
                                    <p class="text-base font-bold text-heading" x-text="$time(session.startsAt)"></p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                        <x-cn.status-pill kind="format" value="session.format" />
                                        <x-cn.status-pill kind="audio" value="session.audio" />
                                    </div>
                                    <p class="mt-2 flex items-center gap-1 text-[11px] text-muted">
                                        <x-icon name="seat" :size="12" />
                                        <span x-text="roomOf(session) ? roomOf(session).name : ''"></span>
                                    </p>
                                    <p class="mt-0.5 text-[11px] font-medium"
                                        :class="seatsLeftOf(session) <= 0 ? 'text-error-500' : 'text-muted'"
                                        x-text="seatsLeftOf(session) <= 0
                                            ? $t('sessions.soldOut')
                                            : $t('sessions.seatsLeft', { count: seatsLeftOf(session) })"></p>
                                </a>
                            </template>
                        </div>
                    </section>
                </template>
            </div>
        </div>
    </template>
</div>
