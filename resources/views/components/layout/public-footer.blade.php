{{-- Rodapé do site público — porte de components/layout/PublicFooter.tsx. --}}
@php $theaters = \App\Support\CnData::theaters(); @endphp
<footer class="surface-card border-t border-themed">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-[1.2fr_1fr_1fr]">
            <div class="max-w-sm min-w-0">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white">
                        <x-icon name="film" :size="18" />
                    </span>
                    <span class="text-lg font-bold text-heading" x-text="$t('brand')"></span>
                </a>
                <p class="mt-4 text-sm text-muted" x-text="$t('footer.tagline')"></p>
            </div>

            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-heading" x-text="$t('footer.theaters')"></h3>
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach ($theaters as $theater)
                        <li>
                            <span class="block font-medium text-body">{{ $theater['name'] }}</span>
                            <span class="block text-xs text-muted">{{ $theater['address'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="min-w-0">
                <h3 class="text-sm font-semibold text-heading" x-text="$t('footer.links')"></h3>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ url('/filmes') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.movies')"></a></li>
                    <li><a href="{{ url('/precos') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.prices')"></a></li>
                    <li><a href="{{ url('/meus-ingressos') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.myTickets')"></a></li>
                    <li><a href="{{ route('login') }}" class="text-muted transition hover:text-brand-600" x-text="$t('nav.dashboard')"></a></li>
                </ul>
            </div>
        </div>

        <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-themed pt-6 sm:flex-row">
            <p class="text-xs text-muted" x-text="`© {{ date('Y') }} ${$t('brand')}. ${$t('footer.rights')}`"></p>
            <div class="flex flex-wrap items-center justify-center gap-4 text-xs text-muted">
                <a href="{{ url('/precos') }}" class="hover:text-brand-500" x-text="$t('footer.priceTable')"></a>
                <a href="#" class="hover:text-brand-500" x-text="$t('footer.privacy')"></a>
                <a href="#" class="hover:text-brand-500" x-text="$t('footer.terms')"></a>
            </div>
        </div>
    </div>
</footer>
