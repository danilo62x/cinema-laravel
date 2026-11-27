<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="dashboardPage()">
        <x-app.page-header title="$t('dashboard.title')" subtitle="$t('dashboard.subtitle')" />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-cn.kpi-card title="$t('dashboard.kpi.tickets')" value="$number(soldToday)"
                hint="$t('dashboard.kpi.ticketsHint')" icon="ticket" accent="'brand'" />
            <x-cn.kpi-card title="$t('dashboard.kpi.occupancy')" value="$percent(occupancy)"
                hint="$t('dashboard.kpi.occupancyHint')" icon="seat" accent="'info'" />
            <x-cn.kpi-card title="$t('dashboard.kpi.boxOffice')" value="$moneyCompact(revenueToday)"
                hint="$t('dashboard.kpi.boxOfficeHint')" icon="banknote" accent="'success'" />
            <x-cn.kpi-card title="$t('dashboard.kpi.average')" value="$money(avgTicket)"
                hint="$t('dashboard.kpi.averageHint')" icon="trending-up" accent="'warning'" />
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-3">
            {{-- ---- Bilheteria por dia ---- --}}
            <section class="surface-card min-w-0 rounded-2xl border p-5 xl:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.chart.title')"></h2>
                    <p class="text-xs text-muted" x-text="$t('dashboard.chart.window', { count: daysAhead })"></p>
                </div>
                <div class="mt-4 min-w-0" x-ref="boxOffice"></div>
            </section>

            {{-- ---- Ocupação por faixa de horário ---- --}}
            <section class="surface-card min-w-0 rounded-2xl border p-5">
                <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.slots.title')"></h2>
                <p class="mt-1 text-xs text-muted" x-text="$t('dashboard.slots.hint')"></p>
                <template x-if="slots.length > 0">
                    <div class="mt-4 min-w-0" x-ref="slots"></div>
                </template>
                <template x-if="slots.length === 0">
                    <div>
                        <x-ui.empty-state icon="chart" title="$t('common.noResults')" />
                    </div>
                </template>
            </section>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            {{-- ---- Próximas sessões ---- --}}
            <section class="surface-card min-w-0 rounded-2xl border p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.upcoming.title')"></h2>
                    <a href="{{ url('/app/sessoes') }}" class="text-xs font-medium text-brand-500 hover:text-brand-600"
                        x-text="$t('common.viewAll')"></a>
                </div>

                <template x-if="upcoming.length > 0">
                    <div class="mt-2">
                        <template x-for="session in upcoming" :key="session.id">
                            <div>
                                <x-cn.session-row session="session" movie="movieOf(session)" room="roomOf(session)"
                                    theater="theaterOf(session)" occupancy="occupancyOf(session)"
                                    seatsLeft="seatsLeftOf(session)" endsAt="endsAtOf(session)"
                                    href="'{{ url('/app/sessoes') }}/' + session.id" :showMovie="true" />
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="upcoming.length === 0">
                    <div>
                        <x-ui.empty-state icon="calendar" title="$t('dashboard.upcoming.empty')"
                            description="$t('dashboard.upcoming.emptyDesc')" />
                    </div>
                </template>
            </section>

            {{-- ---- Ranking de filmes ---- --}}
            <section class="surface-card min-w-0 rounded-2xl border p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('dashboard.ranking.title')"></h2>
                    <p class="text-xs text-muted" x-text="$t('dashboard.ranking.window')"></p>
                </div>

                <template x-if="ranking.length > 0">
                    <ul class="mt-4 space-y-4">
                        <template x-for="(row, i) in ranking" :key="row.movie.id">
                            <li class="flex items-center gap-3">
                                <span class="w-4 shrink-0 text-sm font-bold text-muted" x-text="i + 1"></span>
                                <div class="w-10 shrink-0">
                                    <x-cn.movie-poster movie="row.movie" size="sm" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <a :href="'{{ url('/filme') }}/' + row.movie.slug"
                                        class="block truncate text-sm font-medium text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                        x-text="row.movie.title"></a>
                                    <p class="text-xs text-muted"
                                        x-text="$t('common.ticketsCount', { count: row.tickets }) + ' · ' + $money(row.revenue)"></p>
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                        <span class="block h-full rounded-full bg-brand-500"
                                            :style="`width: ${(row.revenue / maxRevenue) * 100}%`"></span>
                                    </div>
                                </div>
                                <div class="w-20 shrink-0">
                                    <x-cn.occupancy-bar value="row.occupancy" size="sm" />
                                </div>
                            </li>
                        </template>
                    </ul>
                </template>
                <template x-if="ranking.length === 0">
                    <div>
                        <x-ui.empty-state icon="film" title="$t('dashboard.ranking.empty')" />
                    </div>
                </template>
            </section>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-3">
            <a href="{{ url('/app/sessoes') }}"
                class="surface-card flex items-center gap-3 rounded-2xl border p-5 transition hover:shadow-theme-md">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                    <x-icon name="calendar" :size="20" />
                </span>
                <div class="min-w-0">
                    <p class="font-medium text-heading" x-text="$t('dashboard.shortcuts.schedule')"></p>
                    <p class="truncate text-xs text-muted" x-text="$t('dashboard.shortcuts.scheduleDesc')"></p>
                </div>
            </a>
            <a href="{{ url('/app/filmes') }}"
                class="surface-card flex items-center gap-3 rounded-2xl border p-5 transition hover:shadow-theme-md">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/15">
                    <x-icon name="film" :size="20" />
                </span>
                <div class="min-w-0">
                    <p class="font-medium text-heading" x-text="$t('dashboard.shortcuts.movies')"></p>
                    <p class="truncate text-xs text-muted" x-text="$t('dashboard.shortcuts.moviesDesc')"></p>
                </div>
            </a>
            <a href="{{ url('/app/vendas') }}"
                class="surface-card flex items-center gap-3 rounded-2xl border p-5 transition hover:shadow-theme-md">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-500/15">
                    <x-icon name="cash-register" :size="20" />
                </span>
                <div class="min-w-0">
                    <p class="font-medium text-heading" x-text="$t('dashboard.shortcuts.sales')"></p>
                    <p class="truncate text-xs text-muted" x-text="$t('dashboard.shortcuts.salesDesc')"></p>
                </div>
            </a>
        </div>
    </div>

    @push('scripts')
        <script>
            function dashboardPage() {
                return {
                    // Toda a página lê o mesmo instante: KPI de hoje, gráfico e ranking
                    // têm de fechar entre si.
                    now: Date.now(),
                    days: 7,
                    daysAhead: 6,
                    boxOfficeChart: null,
                    slotsChart: null,

                    get store() {
                        return $store.cinema;
                    },
                    get soldToday() {
                        return $q.ticketsToday(this.store.tickets, this.store.sessions, this.now).length;
                    },
                    get revenueToday() {
                        return $q.boxOfficeToday(this.store.tickets, this.store.sessions, this.now);
                    },
                    get occupancy() {
                        return $q.averageOccupancyToday(
                            this.store.sessions,
                            this.store.rooms,
                            this.store.tickets,
                            this.now
                        );
                    },
                    get avgTicket() {
                        return $q.averageTicket(this.store.tickets, this.store.sessions, this.now);
                    },
                    /**
                     * A grade é publicada com dias de antecedência, então o gráfico
                     * olha da véspera para a frente: só para trás esconderia metade da
                     * semana já vendida.
                     */
                    get series() {
                        return $q.boxOfficeWindow(this.store.tickets, this.store.sessions, 1, this.daysAhead, this.now);
                    },
                    get upcoming() {
                        return $q.upcomingSessions(this.store.sessions, 6, this.now);
                    },
                    get ranking() {
                        return $q.movieRanking(
                            this.store.sessions,
                            this.store.rooms,
                            this.store.tickets,
                            this.store.movies,
                            this.days,
                            5,
                            this.now
                        );
                    },
                    get maxRevenue() {
                        return Math.max(1, ...this.ranking.map((r) => r.revenue));
                    },
                    get slots() {
                        return $q.occupancyBySlot(
                            this.store.sessions,
                            this.store.rooms,
                            this.store.tickets,
                            this.days,
                            this.now
                        );
                    },

                    movieOf(session) {
                        return $q.movieById(this.store.movies, session.movieId);
                    },
                    roomOf(session) {
                        return $q.roomById(this.store.rooms, session.roomId);
                    },
                    theaterOf(session) {
                        const room = this.roomOf(session);
                        return room ? $q.theaterById(this.store.theaters, room.theaterId) : null;
                    },
                    occupancyOf(session) {
                        const room = this.roomOf(session);
                        return room ? $q.sessionOccupancy(room, this.store.tickets, session.id) : null;
                    },
                    seatsLeftOf(session) {
                        const room = this.roomOf(session);
                        return room ? $q.seatsLeft(room, this.store.tickets, session.id) : null;
                    },
                    endsAtOf(session) {
                        return $q.movieEndsAt(session, this.store.movies);
                    },

                    chartBase() {
                        const dark = $store.ui.darkMode;
                        const fg = dark ? '#98a2b3' : '#667085';
                        const grid = dark ? '#1f2937' : '#e4e7ec';
                        return {
                            fg,
                            colors: ['#465fff', '#12b76a', '#f79009', '#f04438', '#0ba5ec'],
                            grid: { borderColor: grid, strokeDashArray: 4 },
                            tooltip: { theme: dark ? 'dark' : 'light' },
                            legend: { labels: { colors: fg } },
                            dataLabels: { enabled: false },
                        };
                    },
                    boxOfficeOptions() {
                        const base = this.chartBase();
                        const series = this.series;
                        return {
                            chart: {
                                type: 'area',
                                height: 280,
                                fontFamily: 'Outfit, sans-serif',
                                foreColor: base.fg,
                                toolbar: { show: false },
                                zoom: { enabled: false },
                            },
                            colors: base.colors,
                            grid: base.grid,
                            tooltip: base.tooltip,
                            legend: base.legend,
                            dataLabels: base.dataLabels,
                            stroke: { curve: 'smooth', width: 2 },
                            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
                            xaxis: {
                                categories: series.map((p) => cnFormat.dayMonth(p.label)),
                                labels: { rotate: 0, hideOverlappingLabels: true },
                                tooltip: { enabled: false },
                            },
                            yaxis: { labels: { formatter: (v) => cnFormat.currencyCompact(v) } },
                            series: [{ name: $t('dashboard.chart.series'), data: series.map((p) => Math.round(p.value)) }],
                        };
                    },
                    slotsOptions() {
                        const base = this.chartBase();
                        const slots = this.slots;
                        return {
                            chart: {
                                type: 'bar',
                                height: 240,
                                fontFamily: 'Outfit, sans-serif',
                                foreColor: base.fg,
                                toolbar: { show: false },
                                zoom: { enabled: false },
                            },
                            colors: base.colors,
                            grid: base.grid,
                            tooltip: base.tooltip,
                            legend: base.legend,
                            dataLabels: base.dataLabels,
                            plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                            xaxis: { categories: slots.map((s) => String(s.hour).padStart(2, '0') + 'h') },
                            yaxis: { labels: { formatter: (v) => Math.round(v) + '%' }, max: 100 },
                            series: [
                                {
                                    name: $t('dashboard.slots.series'),
                                    data: slots.map((s) => Math.round(s.occupancy * 100)),
                                },
                            ],
                        };
                    },

                    init() {
                        this.$nextTick(() => this.render());
                        // Refaz os gráficos quando muda a bilheteria, o tema ou o idioma.
                        Alpine.effect(() => {
                            this.store.tickets.length;
                            $store.ui.darkMode;
                            $store.ui.lang;
                            this.$nextTick(() => this.render());
                        });
                    },
                    render() {
                        this.boxOfficeChart = this.mount(this.$refs.boxOffice, this.boxOfficeChart, this.boxOfficeOptions());
                        this.slotsChart = this.mount(this.$refs.slots, this.slotsChart, this.slotsOptions());
                    },
                    mount(el, chart, options) {
                        if (!el) return null;
                        if (chart) chart.destroy();
                        const next = new ApexCharts(el, options);
                        next.render();
                        return next;
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
