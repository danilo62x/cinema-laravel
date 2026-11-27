@props([
    'movie' => 'movie',
    'sessions' => '[]',
    'sessionCount' => 'null',
])
{{-- Cartão da vitrine. O que decide a compra é o próximo horário, então ele
     fica no cartão — o espectador não deveria abrir a página do filme só para
     descobrir que a próxima sessão é amanhã.
     Porte de components/cn/MovieCard.tsx. --}}
<article class="surface-card group flex flex-col overflow-hidden rounded-2xl border transition hover:shadow-theme-md"
    x-data="{
        get card() { return {{ $movie }} },
        get list() { return ({{ $sessions }}) || [] },
        get shown() { return this.list.slice(0, 3) },
        get extra() {
            const total = {{ $sessionCount }} === null ? this.list.length : {{ $sessionCount }};
            return Math.max(0, total - this.shown.length);
        },
    }">
    <a :href="'{{ url('/filme') }}/' + card.slug" class="block">
        <x-cn.movie-poster movie="card" size="md" :showRating="true" />
    </a>

    <div class="flex min-w-0 flex-1 flex-col p-4">
        <div class="flex items-start gap-2">
            <h3 class="min-w-0 flex-1">
                <a :href="'{{ url('/filme') }}/' + card.slug"
                    class="line-clamp-2 font-semibold text-heading transition group-hover:text-brand-600 dark:group-hover:text-brand-400"
                    x-text="card.title"></a>
            </h3>
            <template x-if="card.score > 0">
                <span class="inline-flex shrink-0 items-center gap-1 rounded-lg bg-warning-50 px-1.5 py-0.5 text-xs font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400">
                    <x-icon name="star" :size="12" />
                    <span x-text="card.score.toFixed(1)"></span>
                </span>
            </template>
        </div>

        <p class="mt-1 truncate text-xs text-muted"
            x-text="$q.genreNames(card, $store.cinema.genres) || $t('common.none')"></p>

        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
            <span class="inline-flex items-center gap-1">
                <x-icon name="clock" :size="13" />
                <span x-text="$duration(card.durationMin)"></span>
            </span>
            <x-cn.rating-badge rating="card.rating" size="sm" />
        </div>

        <template x-if="card.status === 'em-breve'">
            <p class="mt-4 rounded-lg bg-warning-50 px-3 py-2 text-xs font-medium text-warning-700 dark:bg-warning-500/15 dark:text-warning-400"
                x-text="$t('movies.releaseOn', { date: $date(card.releaseAt) })"></p>
        </template>
        <template x-if="card.status !== 'em-breve' && shown.length > 0">
            <div class="mt-4 flex flex-wrap gap-1.5">
                <template x-for="session in shown" :key="session.id">
                    <a :href="'{{ url('/sessao') }}/' + session.id"
                        class="rounded-lg border border-themed px-2 py-1 text-xs font-medium text-body transition hover:border-brand-400 hover:text-brand-600"
                        x-text="$time(session.startsAt)"></a>
                </template>
                <template x-if="extra > 0">
                    <a :href="'{{ url('/filme') }}/' + card.slug"
                        class="rounded-lg px-2 py-1 text-xs font-medium text-brand-500 transition hover:text-brand-600"
                        x-text="'+' + extra"></a>
                </template>
            </div>
        </template>
        <template x-if="card.status !== 'em-breve' && shown.length === 0">
            <p class="mt-4 text-xs text-muted" x-text="$t('movies.noSessions')"></p>
        </template>
    </div>
</article>
