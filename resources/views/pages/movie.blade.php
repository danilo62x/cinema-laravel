<x-layout.public :pageTitle="$pageTitle ?? null">
    <div x-data="moviePage(@js($slug))">
        <template x-if="!movie">
            <div>@include('partials.not-found-body')</div>
        </template>

        <template x-if="movie">
            <div>
                {{-- ---- Capa ---- --}}
                <section class="relative isolate overflow-hidden border-b border-themed">
                    <img :src="$img(movie.backdropSeed, 1600, 900)" alt=""
                        class="absolute inset-0 h-full w-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-r from-gray-900/95 via-gray-900/85 to-gray-900/60"></div>

                    <div class="relative mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                        <div class="mb-6 [&_*]:!text-white/70">
                            <nav aria-label="Breadcrumb">
                                <ol class="flex flex-wrap items-center gap-1.5 text-sm">
                                    <li class="flex min-w-0 items-center gap-1.5">
                                        <a href="{{ url('/') }}" class="inline-flex min-w-0 items-center gap-1.5">
                                            <x-icon name="home" :size="15" />
                                            <span class="truncate" x-text="$t('nav.home')"></span>
                                        </a>
                                        <x-icon name="chevron-right" :size="14" />
                                    </li>
                                    <li class="flex min-w-0 items-center gap-1.5">
                                        <a href="{{ url('/filmes') }}" class="inline-flex min-w-0 items-center gap-1.5">
                                            <span class="truncate" x-text="$t('nav.movies')"></span>
                                        </a>
                                        <x-icon name="chevron-right" :size="14" />
                                    </li>
                                    <li class="flex min-w-0 items-center gap-1.5">
                                        <span aria-current="page" class="truncate font-medium" x-text="movie.title"></span>
                                    </li>
                                </ol>
                            </nav>
                        </div>

                        <div class="grid gap-8 lg:grid-cols-[auto_1fr]">
                            <div class="w-40 shrink-0 sm:w-52">
                                <div class="overflow-hidden rounded-2xl border border-white/15 shadow-theme-xl">
                                    <x-cn.movie-poster movie="movie" size="lg" />
                                </div>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-cn.status-pill kind="movie" value="movie.status" />
                                    <template x-for="f in movieFormats" :key="f">
                                        <span><x-cn.status-pill kind="format" value="f" /></span>
                                    </template>
                                </div>

                                <h1 class="mt-3 text-3xl font-bold text-white sm:text-title-md" x-text="movie.title"></h1>
                                <template x-if="movie.originalTitle !== movie.title">
                                    <p class="mt-1 text-sm text-white/60" x-text="movie.originalTitle"></p>
                                </template>

                                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-white/75">
                                    <span class="inline-flex items-center gap-2">
                                        <x-cn.rating-badge rating="movie.rating" size="sm" />
                                        <span x-text="$t('rating.' + movie.rating)"></span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-icon name="clock" :size="15" />
                                        <span x-text="$duration(movie.durationMin)"></span>
                                    </span>
                                    <template x-if="movie.score > 0">
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icon name="star" :size="15" />
                                            <span x-text="movie.score.toFixed(1)"></span>
                                        </span>
                                    </template>
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-icon name="calendar" :size="15" />
                                        <span x-text="$date(movie.releaseAt)"></span>
                                    </span>
                                </div>

                                <p class="mt-5 max-w-3xl text-base text-white/80" x-text="movie.synopsis"></p>

                                <div class="mt-6 flex flex-wrap gap-2">
                                    <template x-for="genre in movieGenres" :key="genre.id">
                                        <a :href="'{{ url('/filmes') }}?genero=' + genre.slug"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-white/25 px-3 py-1 text-xs font-medium text-white/85 transition hover:bg-white/10">
                                            <x-ui.icon-dyn expr="genre.icon"
                                                :names="['zap', 'smile', 'sun', 'book', 'moon', 'cpu', 'camera', 'eye']" :size="13" />
                                            <span x-text="genre.name"></span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <div class="grid gap-8 lg:grid-cols-[1.6fr_1fr]">
                        {{-- ---- Sessões ---- --}}
                        <section class="surface-card min-w-0 rounded-2xl border p-5 sm:p-6">
                            <h2 class="text-lg font-semibold text-heading" x-text="$t('movie.sessionsTitle')"></h2>
                            <p class="mt-1 text-sm text-muted" x-text="$t('movie.sessionsSubtitle')"></p>
                            <div class="mt-5">
                                <x-cn.session-picker sessions="movieSessions" now="now" />
                            </div>
                        </section>

                        {{-- ---- Ficha técnica ---- --}}
                        <aside class="min-w-0 space-y-6">
                            <section class="surface-card rounded-2xl border p-5">
                                <h2 class="text-base font-semibold text-heading" x-text="$t('movie.sheet')"></h2>
                                <dl class="mt-4 space-y-3 text-sm">
                                    <div class="flex justify-between gap-3 border-b border-themed pb-3">
                                        <dt class="text-muted" x-text="$t('movie.director')"></dt>
                                        <dd class="text-right font-medium text-body" x-text="movie.director"></dd>
                                    </div>
                                    <div class="flex justify-between gap-3 border-b border-themed pb-3">
                                        <dt class="text-muted" x-text="$t('movie.distributor')"></dt>
                                        <dd class="text-right font-medium text-body" x-text="movie.distributor"></dd>
                                    </div>
                                    <div class="flex justify-between gap-3 border-b border-themed pb-3">
                                        <dt class="text-muted" x-text="$t('movie.duration')"></dt>
                                        <dd class="text-right font-medium text-body" x-text="$duration(movie.durationMin)"></dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-muted" x-text="$t('movie.rating')"></dt>
                                        <dd class="text-right font-medium text-body" x-text="$t('rating.' + movie.rating)"></dd>
                                    </div>
                                </dl>

                                <template x-if="movie.cast.length > 0">
                                    <div class="mt-5 border-t border-themed pt-4">
                                        <h3 class="text-sm font-semibold text-heading" x-text="$t('movie.cast')"></h3>
                                        <ul class="mt-2 space-y-1 text-sm text-muted">
                                            <template x-for="person in movie.cast" :key="person">
                                                <li x-text="person"></li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                            </section>

                            <template x-if="similar.length > 0">
                                <section class="surface-card rounded-2xl border p-5">
                                    <h2 class="text-base font-semibold text-heading" x-text="$t('movie.similar')"></h2>
                                    <ul class="mt-4 space-y-4">
                                        <template x-for="other in similar" :key="other.id">
                                            <li>
                                                <a :href="'{{ url('/filme') }}/' + other.slug" class="group flex gap-3">
                                                    <div class="w-12 shrink-0">
                                                        <x-cn.movie-poster movie="other" size="sm" />
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <p class="line-clamp-2 text-sm font-medium text-heading transition group-hover:text-brand-600 dark:group-hover:text-brand-400"
                                                            x-text="other.title"></p>
                                                        <p class="mt-0.5 truncate text-xs text-muted"
                                                            x-text="$q.genreNames(other, store.genres)"></p>
                                                    </div>
                                                </a>
                                            </li>
                                        </template>
                                    </ul>
                                </section>
                            </template>
                        </aside>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script>
            function moviePage(slug) {
                return {
                    slug,
                    now: Date.now(),

                    get store() {
                        return $store.cinema;
                    },
                    get movie() {
                        return $q.movieBySlug(this.store.movies, this.slug);
                    },
                    get movieSessions() {
                        const movie = this.movie;
                        return movie ? $q.sessionsOfMovie(this.store.sessions, movie.id, true, this.now) : [];
                    },
                    get movieGenres() {
                        const movie = this.movie;
                        return movie ? $q.genresOf(movie, this.store.genres) : [];
                    },
                    get movieFormats() {
                        const movie = this.movie;
                        return movie ? $q.formatsAvailable(this.movieSessions, movie.id) : [];
                    },
                    get similar() {
                        const movie = this.movie;
                        return movie ? $q.similarMovies(this.store.movies, movie, 4) : [];
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
