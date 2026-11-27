<x-layout.public :pageTitle="$pageTitle ?? null">
    <div x-data="homePage()">
        {{-- ---- Filme em destaque ---- --}}
        <template x-if="featured">
            <section class="relative isolate overflow-hidden border-b border-themed">
                <img :src="$img(featured.backdropSeed, 1600, 900)" alt=""
                    class="absolute inset-0 h-full w-full object-cover" />
                {{-- Degradê em vez de véu chapado: o texto fica legível à esquerda e a
                     cena do filme continua aparecendo à direita. --}}
                <div class="absolute inset-0 bg-gradient-to-r from-gray-900/95 via-gray-900/85 to-gray-900/55"></div>

                <div class="relative mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-20">
                    <div class="grid items-center gap-10 lg:grid-cols-[1.25fr_1fr]">
                        <div class="min-w-0">
                            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90 backdrop-blur">
                                <x-icon name="star" :size="13" />
                                <span x-text="$t('home.hero.eyebrow')"></span>
                            </p>
                            <h1 class="mt-5 text-3xl font-bold text-white sm:text-title-md lg:text-title-lg"
                                x-text="featured.title"></h1>
                            <template x-if="featured.originalTitle !== featured.title">
                                <p class="mt-1 text-sm text-white/60" x-text="featured.originalTitle"></p>
                            </template>
                            <p class="mt-4 max-w-2xl text-base text-white/80" x-text="featured.synopsis"></p>

                            <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-white/70">
                                <span class="inline-flex items-center gap-2">
                                    <x-cn.rating-badge rating="featured.rating" size="sm" />
                                    <span x-text="$t('rating.' + featured.rating)"></span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="clock" :size="15" />
                                    <span x-text="$duration(featured.durationMin)"></span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <x-icon name="star" :size="15" />
                                    <span x-text="featured.score.toFixed(1)"></span>
                                </span>
                                <span class="truncate" x-text="$q.genreNames(featured, store.genres)"></span>
                            </div>

                            <div class="mt-7 flex flex-wrap items-center gap-3">
                                <a :href="'{{ url('/filme') }}/' + featured.slug"
                                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                                    <x-icon name="ticket" :size="16" />
                                    <span x-text="$t('home.hero.cta', { count: featuredSessions.length })"></span>
                                </a>
                                <button type="button" @click="trailerOpen = true"
                                    class="inline-flex h-11 items-center gap-2 rounded-lg border border-white/30 px-5 text-sm font-medium text-white transition hover:bg-white/10">
                                    <x-icon name="play" :size="16" />
                                    <span x-text="$t('home.hero.trailer')"></span>
                                </button>
                            </div>
                        </div>

                        <div class="mx-auto w-52 sm:w-64 lg:w-full lg:max-w-xs">
                            <div class="overflow-hidden rounded-2xl border border-white/15 shadow-theme-xl">
                                <x-cn.movie-poster movie="featured" size="lg" />
                            </div>
                            <p class="mt-3 text-center text-xs text-white/60"
                                x-text="$t('home.hero.distributor', { name: featured.distributor })"></p>
                        </div>
                    </div>
                </div>
            </section>
        </template>

        {{-- ---- Em cartaz hoje ---- --}}
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.today.title')"></h2>
                    <p class="mt-1 text-sm text-muted" x-text="$t('home.today.subtitle')"></p>
                </div>
                <a href="{{ url('/filmes') }}"
                    class="inline-flex items-center gap-1 text-sm font-medium text-brand-500 hover:text-brand-600">
                    <span x-text="$t('common.viewAll')"></span>
                    <x-icon name="arrow-right" :size="15" />
                </a>
            </div>

            <template x-if="today.length > 0">
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <template x-for="movie in today" :key="movie.id">
                        <div>
                            <x-cn.movie-card movie="movie" sessions="sessionsOf(movie)" sessionCount="sessionCountOf(movie)" />
                        </div>
                    </template>
                </div>
            </template>
            <template x-if="today.length === 0">
                <div class="surface-card mt-6 rounded-2xl border">
                    <x-ui.empty-state icon="calendar" title="$t('home.today.empty')" description="$t('home.today.emptyDesc')" />
                </div>
            </template>
        </section>

        {{-- ---- Estreias ---- --}}
        <section class="border-y border-themed bg-gray-50 py-14 dark:bg-gray-900/40">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.soon.title')"></h2>
                <p class="mt-1 text-sm text-muted" x-text="$t('home.soon.subtitle')"></p>

                <template x-if="soon.length > 0">
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <template x-for="movie in soon" :key="movie.id">
                            <a :href="'{{ url('/filme') }}/' + movie.slug"
                                class="surface-card group flex gap-4 rounded-2xl border p-4 transition hover:shadow-theme-md">
                                <div class="w-16 shrink-0">
                                    <x-cn.movie-poster movie="movie" size="sm" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="line-clamp-2 text-sm font-semibold text-heading transition group-hover:text-brand-600 dark:group-hover:text-brand-400"
                                        x-text="movie.title"></h3>
                                    <p class="mt-1 truncate text-xs text-muted"
                                        x-text="$q.genreNames(movie, store.genres)"></p>
                                    <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-medium text-brand-600 dark:text-brand-400">
                                        <x-icon name="calendar" :size="13" />
                                        <span x-text="$date(movie.releaseAt)"></span>
                                    </p>
                                </div>
                            </a>
                        </template>
                    </div>
                </template>
                <template x-if="soon.length === 0">
                    <div class="surface-card mt-6 rounded-2xl border">
                        <x-ui.empty-state icon="film" title="$t('home.soon.empty')" />
                    </div>
                </template>
            </div>
        </section>

        {{-- ---- Bomboniere ---- --}}
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.combos.title')"></h2>
                    <p class="mt-1 text-sm text-muted" x-text="$t('home.combos.subtitle')"></p>
                </div>
                <span class="inline-flex items-center gap-1.5 text-sm text-muted">
                    <x-icon name="popcorn" :size="16" />
                    <span x-text="$t('home.combos.hint')"></span>
                </span>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="combo in store.combos" :key="combo.id">
                    <div>
                        <x-cn.combo-card combo="combo" />
                    </div>
                </template>
            </div>
        </section>

        {{-- ---- Cinemas da rede ---- --}}
        <section class="border-t border-themed bg-gray-50 py-14 dark:bg-gray-900/40">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-title-sm font-bold text-heading" x-text="$t('home.theaters.title')"></h2>
                <p class="mt-1 text-sm text-muted" x-text="$t('home.theaters.subtitle')"></p>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <template x-for="theater in store.theaters" :key="theater.id">
                        <article class="surface-card rounded-2xl border p-5">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                <x-icon name="store" :size="20" />
                            </span>
                            <h3 class="mt-4 font-semibold text-heading" x-text="theater.name"></h3>
                            <p class="mt-1 text-sm text-muted" x-text="theater.city"></p>
                            <p class="mt-2 text-xs text-muted" x-text="theater.address"></p>
                            <div class="mt-4 flex flex-wrap gap-1.5">
                                <template x-for="room in roomsOf(theater)" :key="room.id">
                                    <span class="rounded-lg border border-themed px-2 py-1 text-[11px] font-medium text-body"
                                        x-text="room.name"></span>
                                </template>
                            </div>
                        </article>
                    </template>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <template x-for="stat in stats" :key="stat.key">
                        <div class="surface-card flex items-center gap-4 rounded-2xl border p-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-500 dark:bg-brand-500/15">
                                <x-ui.icon-dyn expr="stat.icon" :names="['film', 'calendar', 'store', 'seat']" :size="20" />
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xl font-bold text-heading" x-text="stat.value"></p>
                                <p class="truncate text-xs text-muted" x-text="stat.label"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        {{-- ---- Trailer ---- --}}
        <x-ui.modal open="trailerOpen" close="trailerOpen = false" size="xl"
            title="featured ? $t('home.hero.trailerOf', { title: featured.title }) : ''">
            <template x-if="featured">
                <div class="relative isolate overflow-hidden rounded-xl">
                    <img :src="$img(featured.backdropSeed, 1280, 720)" :alt="featured.title"
                        class="aspect-video w-full object-cover" />
                    <div class="absolute inset-0 flex items-center justify-center bg-gray-900/50">
                        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-white/90 text-gray-900">
                            <x-icon name="play" :size="28" />
                        </span>
                    </div>
                    <p class="relative bg-gray-900 px-4 py-3 text-xs text-white/70" x-text="$t('home.hero.trailerHint')"></p>
                </div>
            </template>
        </x-ui.modal>
    </div>

    @push('scripts')
        <script>
            function homePage() {
                return {
                    // Um único "agora" para a página inteira: a home mistura grade de
                    // hoje, estreias e contagem de sessões, e todas essas contas têm
                    // de olhar para o mesmo instante.
                    now: Date.now(),
                    trailerOpen: false,

                    get store() {
                        return $store.cinema;
                    },
                    get featured() {
                        return $q.featuredMovie(this.store.movies);
                    },
                    get featuredSessions() {
                        const movie = this.featured;
                        return movie ? $q.sessionsOfMovie(this.store.sessions, movie.id, true, this.now) : [];
                    },
                    get today() {
                        return $q
                            .moviesOnDay(this.store.sessions, this.store.movies, $q.startOfDay(this.now))
                            .slice(0, 8);
                    },
                    get soon() {
                        return $q.comingSoon(this.store.movies).slice(0, 4);
                    },
                    get stats() {
                        return [
                            {
                                key: 'movies',
                                icon: 'film',
                                label: $t('home.stats.movies'),
                                value: $number(this.store.movies.filter((m) => m.status === 'em-cartaz').length),
                            },
                            {
                                key: 'sessionsToday',
                                icon: 'calendar',
                                label: $t('home.stats.sessionsToday'),
                                value: $number($q.sessionCountToday(this.store.sessions, this.now)),
                            },
                            {
                                key: 'theaters',
                                icon: 'store',
                                label: $t('home.stats.theaters'),
                                value: $number(this.store.theaters.length),
                            },
                            {
                                key: 'rooms',
                                icon: 'seat',
                                label: $t('home.stats.rooms'),
                                value: $number(this.store.rooms.length),
                            },
                        ];
                    },
                    sessionsOf(movie) {
                        return $q.sessionsOfMovie(this.store.sessions, movie.id, true, this.now);
                    },
                    sessionCountOf(movie) {
                        return $q.sessionCountOfMovie(this.store.sessions, movie.id, this.now);
                    },
                    roomsOf(theater) {
                        return this.store.rooms.filter((r) => r.theaterId === theater.id);
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
