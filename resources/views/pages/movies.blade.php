<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" x-data="moviesPage()">
        <header class="mb-6">
            <h1 class="text-title-sm font-bold text-heading" x-text="$t('movies.title')"></h1>
            <p class="mt-1 text-sm text-muted" x-text="$t('movies.subtitle')"></p>
        </header>

        <x-ui.filter-bar search="search" searchPlaceholder="$t('movies.searchPlaceholder')">
            <x-ui.filter-select model="genreSlug" label="$t('common.genre')" change="syncUrl()">
                <option value="" x-text="$t('common.all')"></option>
                <template x-for="genre in store.genres" :key="genre.id">
                    <option :value="genre.slug" x-text="genre.name"></option>
                </template>
            </x-ui.filter-select>
            <x-ui.filter-select model="format" label="$t('common.format')" change="syncUrl()">
                <option value="" x-text="$t('common.all')"></option>
                <template x-for="f in formats" :key="f">
                    <option :value="f" x-text="f"></option>
                </template>
            </x-ui.filter-select>
            <x-ui.filter-select model="day" label="$t('common.day')" change="syncUrl()">
                <option value="" x-text="$t('common.all')"></option>
                <template x-for="d in days" :key="d">
                    <option :value="String(d)" x-text="dayLabel(d)"></option>
                </template>
            </x-ui.filter-select>
            <x-ui.filter-select model="sort" label="$t('common.sortBy')">
                <template x-for="s in sorts" :key="s">
                    <option :value="s" x-text="$t('movies.sort.' + s)"></option>
                </template>
            </x-ui.filter-select>

            <x-slot:action>
                <div class="flex items-center gap-2">
                    <template x-if="hasFilters">
                        <button type="button" @click="clearAll()"
                            class="rounded-lg border border-themed px-3 py-2 text-xs font-medium text-body transition hover:text-brand-600"
                            x-text="$t('common.clearFilters')"></button>
                    </template>
                    <div class="flex rounded-lg border border-themed p-0.5">
                        <button type="button" @click="$store.ui.setMovieView('grid')" :aria-label="$t('common.grid')"
                            class="rounded-md p-1.5 transition"
                            :class="$store.ui.movieView === 'grid' ? 'bg-brand-500 text-white' : 'text-muted hover:text-body'">
                            <x-icon name="grid" :size="16" />
                        </button>
                        <button type="button" @click="$store.ui.setMovieView('list')" :aria-label="$t('common.list')"
                            class="rounded-md p-1.5 transition"
                            :class="$store.ui.movieView === 'list' ? 'bg-brand-500 text-white' : 'text-muted hover:text-body'">
                            <x-icon name="list" :size="16" />
                        </button>
                    </div>
                </div>
            </x-slot:action>
        </x-ui.filter-bar>

        <p class="mb-4 text-sm text-muted" x-text="$t('movies.count', { count: rows.length })"></p>

        <template x-if="rows.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="film" title="$t('movies.empty')" description="$t('movies.emptyDesc')">
                    <button type="button" @click="clearAll()"
                        class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('common.clearFilters')"></button>
                </x-ui.empty-state>
            </div>
        </template>

        <template x-if="rows.length > 0 && $store.ui.movieView === 'grid'">
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <template x-for="movie in rows" :key="movie.id">
                    <div>
                        <x-cn.movie-card movie="movie" sessions="sessionsOf(movie)" sessionCount="sessionCountOf(movie)" />
                    </div>
                </template>
            </div>
        </template>

        <template x-if="rows.length > 0 && $store.ui.movieView === 'list'">
            <div class="surface-card divide-y divide-[color:var(--tx-border)] rounded-2xl border">
                <template x-for="movie in rows" :key="movie.id">
                    <div class="flex gap-4 p-4">
                        <a :href="'{{ url('/filme') }}/' + movie.slug" class="w-16 shrink-0 sm:w-20">
                            <x-cn.movie-poster movie="movie" size="sm" />
                        </a>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <a :href="'{{ url('/filme') }}/' + movie.slug"
                                    class="font-semibold text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                    x-text="movie.title"></a>
                                <x-cn.status-pill kind="movie" value="movie.status" />
                            </div>
                            <p class="mt-1 line-clamp-2 text-sm text-muted" x-text="movie.synopsis"></p>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                                <x-cn.rating-badge rating="movie.rating" size="sm" />
                                <span class="inline-flex items-center gap-1">
                                    <x-icon name="clock" :size="13" />
                                    <span x-text="$duration(movie.durationMin)"></span>
                                </span>
                                <span class="truncate" x-text="$q.genreNames(movie, store.genres)"></span>
                                <span x-text="$t('movies.sessionsCount', { count: sessionCountOf(movie) })"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function moviesPage() {
                const params = new URLSearchParams(window.location.search);
                return {
                    now: Date.now(),
                    search: '',
                    sort: 'estreia',
                    sorts: ['estreia', 'nota', 'titulo', 'duracao'],
                    genreSlug: params.get('genero') || '',
                    format: params.get('formato') || '',
                    day: params.get('dia') || '',

                    get store() {
                        return $store.cinema;
                    },
                    get days() {
                        return $q.scheduleDays(this.store.sessions, this.now);
                    },
                    get formats() {
                        return $q.formatsAvailable(this.store.sessions);
                    },
                    get hasFilters() {
                        return Boolean(this.genreSlug || this.format || this.day || this.search);
                    },

                    /**
                     * O filtro por dia e por formato não olha o cadastro do filme: ele
                     * olha a grade. Um filme só aparece em "sexta, IMAX" se existir
                     * sessão IMAX na sexta — é assim que o espectador raciocina.
                     */
                    get rows() {
                        const store = this.store;
                        const dayMs = this.day ? Number(this.day) : null;
                        const idsOnDay =
                            dayMs !== null
                                ? new Set($q.sessionsOfDay(store.sessions, dayMs).map((s) => s.movieId))
                                : null;
                        const idsOnFormat = this.format
                            ? new Set(store.sessions.filter((s) => s.format === this.format).map((s) => s.movieId))
                            : null;

                        let list = store.movies.filter((m) => m.status !== 'encerrado');
                        if (this.genreSlug) {
                            const genre = store.genres.find((g) => g.slug === this.genreSlug);
                            list = genre ? list.filter((m) => m.genreIds.includes(genre.id)) : [];
                        }
                        if (idsOnDay) list = list.filter((m) => idsOnDay.has(m.id));
                        if (idsOnFormat) list = list.filter((m) => idsOnFormat.has(m.id));
                        return $q.sortMovies($q.searchMovies(list, this.search), this.sort);
                    },

                    dayLabel(dayMs) {
                        const today = new Date(this.now);
                        today.setHours(0, 0, 0, 0);
                        const diff = Math.round((dayMs - today.getTime()) / 86400000);
                        if (diff === 0) return $t('common.today');
                        if (diff === 1) return $t('common.tomorrow');
                        return $date(new Date(dayMs).toISOString());
                    },
                    sessionsOf(movie) {
                        return $q.sessionsOfMovie(this.store.sessions, movie.id, true, this.now);
                    },
                    sessionCountOf(movie) {
                        return $q.sessionCountOfMovie(this.store.sessions, movie.id, this.now);
                    },

                    /** Os filtros da vitrine vivem na URL, como no React. */
                    syncUrl() {
                        const next = new URLSearchParams();
                        if (this.genreSlug) next.set('genero', this.genreSlug);
                        if (this.format) next.set('formato', this.format);
                        if (this.day) next.set('dia', this.day);
                        const qs = next.toString();
                        window.history.replaceState({}, '', qs ? `?${qs}` : window.location.pathname);
                    },
                    clearAll() {
                        this.genreSlug = '';
                        this.format = '';
                        this.day = '';
                        this.search = '';
                        this.sort = 'estreia';
                        this.syncUrl();
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
