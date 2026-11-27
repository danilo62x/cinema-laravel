<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="moviesAdminPage()">
        <x-app.page-header title="$t('moviesAdmin.title')" subtitle="$t('moviesAdmin.subtitle')">
            <x-slot:action>
                <button type="button" @click="openNew()"
                    class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition hover:bg-brand-600">
                    <x-icon name="plus" :size="18" />
                    <span x-text="$t('moviesAdmin.new')"></span>
                </button>
            </x-slot:action>
        </x-app.page-header>

        <x-ui.filter-bar search="search" searchPlaceholder="$t('moviesAdmin.searchPlaceholder')">
            <x-ui.filter-select model="status" label="$t('common.status')">
                <option value="" x-text="$t('common.all')"></option>
                <template x-for="s in statuses" :key="s.value">
                    <option :value="s.value" x-text="$t('status.movie.' + s.key)"></option>
                </template>
            </x-ui.filter-select>
        </x-ui.filter-bar>

        <template x-if="rows.length > 0">
            <div class="surface-card overflow-hidden rounded-2xl border">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[54rem] text-left text-sm">
                        <thead>
                            <tr class="border-b border-themed text-xs tracking-wider text-muted uppercase">
                                <th class="px-5 py-3 font-medium" x-text="$t('moviesAdmin.columns.movie')"></th>
                                <th class="px-5 py-3 font-medium" x-text="$t('moviesAdmin.columns.distributor')"></th>
                                <th class="px-5 py-3 font-medium" x-text="$t('moviesAdmin.columns.duration')"></th>
                                <th class="px-5 py-3 font-medium" x-text="$t('moviesAdmin.columns.rating')"></th>
                                <th class="px-5 py-3 font-medium" x-text="$t('moviesAdmin.columns.release')"></th>
                                <th class="px-5 py-3 font-medium" x-text="$t('moviesAdmin.columns.sessions')"></th>
                                <th class="px-5 py-3 font-medium" x-text="$t('common.status')"></th>
                                <th class="px-5 py-3 text-right font-medium" x-text="$t('common.actions')"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="movie in rows" :key="movie.id">
                                <tr class="border-b border-themed last:border-0">
                                    <td class="max-w-[22rem] px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 shrink-0">
                                                <x-cn.movie-poster movie="movie" size="sm" />
                                            </div>
                                            <div class="min-w-0">
                                                <a :href="'{{ url('/filme') }}/' + movie.slug"
                                                    class="block truncate font-medium text-heading hover:text-brand-600 dark:hover:text-brand-400"
                                                    x-text="movie.title"></a>
                                                <span class="block truncate text-xs text-muted"
                                                    x-text="$q.genreNames(movie, store.genres) || '—'"></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="max-w-[12rem] truncate px-5 py-3 text-body" x-text="movie.distributor || '—'"></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-body" x-text="$duration(movie.durationMin)"></td>
                                    <td class="px-5 py-3"><x-cn.rating-badge rating="movie.rating" size="sm" /></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-muted" x-text="$date(movie.releaseAt)"></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-body"
                                        x-text="$q.sessionCountOfMovie(store.sessions, movie.id, now)"></td>
                                    <td class="px-5 py-3"><x-cn.status-pill kind="movie" value="movie.status" /></td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button" @click="openEdit(movie)" :title="$t('common.edit')"
                                                :aria-label="$t('common.edit')"
                                                class="rounded-lg border border-themed p-2 text-muted transition hover:text-brand-600">
                                                <x-icon name="edit" :size="15" />
                                            </button>
                                            <button type="button" @click="remove(movie)" :title="$t('common.remove')"
                                                :aria-label="$t('common.remove')"
                                                class="rounded-lg border border-themed p-2 text-muted transition hover:border-error-300 hover:text-error-500">
                                                <x-icon name="trash" :size="15" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <template x-if="rows.length === 0">
            <div class="surface-card rounded-2xl border">
                <x-ui.empty-state icon="film" title="$t('moviesAdmin.empty')" description="$t('moviesAdmin.emptyDesc')">
                    <button type="button" @click="openNew()"
                        class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-600"
                        x-text="$t('moviesAdmin.new')"></button>
                </x-ui.empty-state>
            </div>
        </template>

        <x-ui.modal open="open" close="open = false" size="xl"
            title="form.id ? $t('moviesAdmin.edit') : $t('moviesAdmin.create')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.title')"></label>
                    <input x-model="form.title" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.originalTitle')"></label>
                    <input x-model="form.originalTitle" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.synopsis')"></label>
                    <textarea rows="3" x-model="form.synopsis"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent p-3 text-sm text-body outline-none focus:border-brand-300"></textarea>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.director')"></label>
                    <input x-model="form.director" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.distributor')"></label>
                    <input x-model="form.distributor" class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.duration')"></label>
                    <input type="number" min="40" max="260" x-model.number="form.durationMin"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    <p class="mt-1 text-xs text-muted" x-text="$t('moviesAdmin.form.durationHint')"></p>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.rating')"></label>
                    <select x-model="form.rating"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                        <template x-for="r in ratings" :key="r">
                            <option :value="r" x-text="$t('rating.' + r)"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.release')"></label>
                    <input type="date" x-model="form.releaseAt"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('common.status')"></label>
                    <select x-model="form.status"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                        <template x-for="s in statuses" :key="s.value">
                            <option :value="s.value" x-text="$t('status.movie.' + s.key)"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.score')"></label>
                    <input type="number" min="0" max="10" step="0.1" x-model.number="form.score"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.poster')"></label>
                    <input x-model="form.posterSeed" placeholder="poster-nome-do-filme"
                        class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    <p class="mt-1 text-xs text-muted" x-text="$t('moviesAdmin.form.posterHint')"></p>
                </div>

                <div class="sm:col-span-2">
                    <p class="mb-1.5 text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.genres')"></p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="genre in store.genres" :key="genre.id">
                            <button type="button" @click="toggleGenre(genre.id)"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition"
                                :class="form.genreIds.includes(genre.id)
                                    ? 'border-brand-500 bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                                    : 'border-themed text-body hover:text-heading'">
                                <x-ui.icon-dyn expr="genre.icon"
                                    :names="['zap', 'smile', 'sun', 'book', 'moon', 'cpu', 'camera', 'eye']" :size="13" />
                                <span x-text="genre.name"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('moviesAdmin.form.cast')"></label>
                    <textarea rows="4" x-model="form.cast"
                        class="focus-ring w-full rounded-lg border border-themed bg-transparent p-3 text-sm text-body outline-none focus:border-brand-300"></textarea>
                    <p class="mt-1 text-xs text-muted" x-text="$t('moviesAdmin.form.castHint')"></p>
                </div>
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
            /** Data de estreia no formato do input[type=date]. */
            function toInputDate(iso) {
                const d = new Date(iso);
                const pad = (n) => String(n).padStart(2, '0');
                return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            }

            function movieForm(movie) {
                if (!movie) {
                    return {
                        id: null,
                        title: '',
                        originalTitle: '',
                        synopsis: '',
                        cast: '',
                        director: '',
                        distributor: '',
                        durationMin: 100,
                        rating: '12',
                        genreIds: [],
                        status: 'em-breve',
                        releaseAt: toInputDate(new Date().toISOString()),
                        posterSeed: '',
                        score: 0,
                    };
                }
                return {
                    id: movie.id,
                    title: movie.title,
                    originalTitle: movie.originalTitle,
                    synopsis: movie.synopsis,
                    cast: movie.cast.join('\n'),
                    director: movie.director,
                    distributor: movie.distributor,
                    durationMin: movie.durationMin,
                    rating: movie.rating,
                    genreIds: [...movie.genreIds],
                    status: movie.status,
                    releaseAt: toInputDate(movie.releaseAt),
                    posterSeed: movie.posterSeed,
                    score: movie.score,
                };
            }

            function moviesAdminPage() {
                return {
                    now: Date.now(),
                    open: false,
                    search: '',
                    status: '',
                    form: movieForm(null),
                    ratings: ['L', '10', '12', '14', '16', '18'],
                    statuses: [
                        { value: 'em-cartaz', key: 'emCartaz' },
                        { value: 'em-breve', key: 'emBreve' },
                        { value: 'encerrado', key: 'encerrado' },
                    ],

                    get store() {
                        return $store.cinema;
                    },
                    get rows() {
                        let list = this.store.movies;
                        if (this.status) list = list.filter((m) => m.status === this.status);
                        return $q
                            .searchMovies(list, this.search)
                            .sort((a, b) => new Date(b.releaseAt).getTime() - new Date(a.releaseAt).getTime());
                    },

                    openNew() {
                        this.form = movieForm(null);
                        this.open = true;
                    },
                    openEdit(movie) {
                        this.form = movieForm(movie);
                        this.open = true;
                    },
                    toggleGenre(id) {
                        this.form.genreIds = this.form.genreIds.includes(id)
                            ? this.form.genreIds.filter((g) => g !== id)
                            : [...this.form.genreIds, id];
                    },
                    submit() {
                        const title = (this.form.title || '').trim() || $t('moviesAdmin.new');
                        this.store.saveMovie({
                            id: this.form.id || undefined,
                            title,
                            originalTitle: (this.form.originalTitle || '').trim() || title,
                            synopsis: this.form.synopsis,
                            cast: (this.form.cast || '')
                                .split('\n')
                                .map((line) => line.trim())
                                .filter(Boolean),
                            director: this.form.director,
                            distributor: this.form.distributor,
                            durationMin: Number(this.form.durationMin) || 90,
                            rating: this.form.rating,
                            genreIds: this.form.genreIds,
                            status: this.form.status,
                            releaseAt: new Date(this.form.releaseAt + 'T12:00:00').toISOString(),
                            posterSeed: (this.form.posterSeed || '').trim() || 'poster-' + title.toLowerCase(),
                            score: Number(this.form.score) || 0,
                        });
                        this.open = false;
                        $store.ui.notifySuccess($t('moviesAdmin.saved'));
                    },
                    remove(movie) {
                        if (!window.confirm($t('moviesAdmin.confirmRemove', { title: movie.title }))) return;
                        this.store.removeMovie(movie.id);
                        $store.ui.notify($t('moviesAdmin.removed'), 'warning');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
