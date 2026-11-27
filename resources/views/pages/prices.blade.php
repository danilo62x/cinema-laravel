<x-layout.public :pageTitle="$pageTitle ?? null">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8" x-data="pricesPage()">
        <header class="mb-8 max-w-2xl">
            <h1 class="text-title-sm font-bold text-heading" x-text="$t('prices.title')"></h1>
            <p class="mt-2 text-sm text-muted" x-text="$t('prices.subtitle')"></p>
        </header>

        {{-- ---- Preço por formato ---- --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <template x-for="row in rows" :key="row.format">
                <article class="surface-card rounded-2xl border p-5">
                    <x-cn.status-pill kind="format" value="row.format" />
                    <p class="mt-4 text-2xl font-bold text-heading" x-text="$money(row.full)"></p>
                    <p class="text-sm text-muted" x-text="$t('prices.halfLabel', { price: $money(row.half) })"></p>
                    <dl class="mt-4 space-y-1.5 border-t border-themed pt-3 text-xs text-muted">
                        <div class="flex justify-between">
                            <dt x-text="$t('prices.roomsCount')"></dt>
                            <dd class="font-medium text-body" x-text="row.rooms"></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt x-text="$t('prices.sessionsCount')"></dt>
                            <dd class="font-medium text-body" x-text="row.sessions"></dd>
                        </div>
                    </dl>
                </article>
            </template>
        </section>

        {{-- ---- Tabela por dia ---- --}}
        <section class="surface-card mt-8 overflow-hidden rounded-2xl border">
            <div class="border-b border-themed px-5 py-4">
                <h2 class="text-lg font-semibold text-heading" x-text="$t('prices.tableTitle')"></h2>
                <p class="mt-1 text-sm text-muted" x-text="$t('prices.tableSubtitle')"></p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[40rem] text-left text-sm">
                    <thead>
                        <tr class="border-b border-themed text-xs tracking-wider text-muted uppercase">
                            <th class="px-5 py-3 font-medium" x-text="$t('prices.weekday')"></th>
                            <template x-for="format in formats" :key="format">
                                <th class="px-5 py-3 font-medium" x-text="format"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="row in matrix" :key="row.weekday">
                            <tr class="border-b border-themed last:border-0">
                                <td class="px-5 py-3 font-medium whitespace-nowrap text-heading capitalize"
                                    x-text="weekdayName(row.weekday)"></td>
                                <template x-for="format in formats" :key="format">
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <template x-if="row.prices[format]">
                                            <span>
                                                <span class="font-semibold text-body" x-text="$money(row.prices[format].full)"></span>
                                                <span class="ml-2 text-xs text-muted" x-text="$money(row.prices[format].half)"></span>
                                            </span>
                                        </template>
                                        <template x-if="!row.prices[format]">
                                            <span class="text-muted">—</span>
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <p class="border-t border-themed px-5 py-3 text-xs text-muted" x-text="$t('prices.tableNote')"></p>
        </section>

        {{-- ---- Meia-entrada ---- --}}
        <section class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_1fr]">
            <div class="surface-card rounded-2xl border p-6">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-500/15">
                    <x-icon name="percent" :size="20" />
                </span>
                <h2 class="mt-4 text-lg font-semibold text-heading" x-text="$t('prices.half.title')"></h2>
                <p class="mt-2 text-sm text-muted"
                    x-text="$t('prices.half.intro', { percent: $percent(halfShare) })"></p>

                <ul class="mt-4 space-y-2.5 text-sm text-body">
                    <template x-for="key in halfItems" :key="key">
                        <li class="flex gap-2.5">
                            <x-icon name="check-circle" :size="16" class="mt-0.5 shrink-0 text-success-500" />
                            <span x-text="$t('prices.half.items.' + key)"></span>
                        </li>
                    </template>
                </ul>

                <p class="mt-5 rounded-xl bg-brand-50 p-3 text-xs text-brand-700 dark:bg-brand-500/10 dark:text-brand-300"
                    x-text="$t('prices.half.note', { count: maxSeats })"></p>
            </div>

            <div class="surface-card overflow-hidden rounded-2xl border">
                <div class="border-b border-themed px-5 py-4">
                    <h2 class="text-base font-semibold text-heading" x-text="$t('prices.quota.title')"></h2>
                    <p class="mt-1 text-xs text-muted" x-text="$t('prices.quota.subtitle')"></p>
                </div>
                <ul class="divide-y divide-[color:var(--tx-border)]">
                    <template x-for="room in store.rooms" :key="room.id">
                        <li class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-heading" x-text="room.name"></p>
                                <p class="text-xs text-muted"
                                    x-text="$t('prices.quota.capacity', { count: $q.roomCapacity(room) })"></p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400"
                                x-text="$t('prices.quota.seats', { count: $q.halfPriceCap(room) })"></span>
                        </li>
                    </template>
                </ul>
            </div>
        </section>

        {{-- ---- FAQ ---- --}}
        <section class="mt-8">
            <h2 class="text-lg font-semibold text-heading" x-text="$t('prices.faq.title')"></h2>
            <div class="surface-card mt-4 divide-y divide-[color:var(--tx-border)] rounded-2xl border">
                <template x-for="key in faqKeys" :key="key">
                    <div>
                        <button type="button" @click="openFaq = openFaq === key ? null : key"
                            :aria-expanded="openFaq === key"
                            class="flex w-full items-center justify-between gap-4 px-5 py-4 text-left">
                            <span class="font-medium text-heading" x-text="$t('prices.faq.' + key + '.q')"></span>
                            <span class="shrink-0 text-muted transition-transform"
                                :class="openFaq === key ? 'rotate-180' : ''">
                                <x-icon name="chevron-down" :size="18" />
                            </span>
                        </button>
                        <p x-show="openFaq === key" x-collapse class="px-5 pb-4 text-sm text-muted"
                            x-text="$t('prices.faq.' + key + '.a')"></p>
                    </div>
                </template>
            </div>
        </section>

        <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-brand-500 px-6 py-6 text-white">
            <div class="min-w-0">
                <p class="text-lg font-semibold" x-text="$t('prices.cta.title')"></p>
                <p class="mt-1 text-sm text-white/80" x-text="$t('prices.cta.subtitle')"></p>
            </div>
            <a href="{{ url('/filmes') }}"
                class="inline-flex h-11 shrink-0 items-center gap-2 rounded-lg bg-white px-5 text-sm font-medium text-brand-600 transition hover:bg-brand-50">
                <x-icon name="ticket" :size="16" />
                <span x-text="$t('prices.cta.button')"></span>
            </a>
        </div>
    </div>

    @push('scripts')
        <script>
            function pricesPage() {
                return {
                    openFaq: 'half',
                    faqKeys: ['half', 'refund', 'child', 'combo', 'seats', 'payment'],
                    halfItems: ['student', 'senior', 'youth', 'disability', 'teacher'],
                    halfShare: $q.HALF_PRICE_SHARE,
                    maxSeats: window.MAX_SEATS_PER_PURCHASE,

                    get store() {
                        return $store.cinema;
                    },
                    get formats() {
                        return $q.formatsAvailable(this.store.sessions);
                    },
                    get rows() {
                        return $q.priceRows(this.store.sessions, this.store.rooms);
                    },
                    get matrix() {
                        return $q.priceMatrix(this.store.sessions);
                    },
                    weekdayName(weekday) {
                        // 2026-03-01 é um domingo: serve de âncora para nomear os dias sem
                        // depender do dia em que a demonstração está sendo aberta.
                        const anchor = new Date(2026, 2, 1 + weekday);
                        const locale = $lang === 'pt-BR' ? 'pt-BR' : $lang === 'es' ? 'es-ES' : 'en-US';
                        return new Intl.DateTimeFormat(locale, { weekday: 'long' }).format(anchor);
                    },
                };
            }
        </script>
    @endpush
</x-layout.public>
