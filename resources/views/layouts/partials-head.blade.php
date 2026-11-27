{{-- <head> compartilhado + bootstrap de window.CN para todos os layouts. --}}
<meta charset="UTF-8" />
<link rel="icon" type="image/svg+xml" href="/favicon.svg" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="/manifest.webmanifest" />
<meta name="theme-color" content="#465fff" />
<title>{{ isset($pageTitle) && $pageTitle ? $pageTitle . ' · ' : '' }}Sessão — Cinema</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<script>
    // Dados canônicos compartilhados com os stores do Alpine
    // (espelha cinema/react src/data + src/stores). Os ingressos não vêm aqui:
    // são ~13 mil, e `buildTickets` os recria no cliente a partir da grade, com
    // a mesma base de tempo (`seededAt`) — veja resources/js/app.js.
    window.CN = {
        genres: @json(\App\Support\CnData::genres()),
        theaters: @json(\App\Support\CnData::theaters()),
        rooms: @json(\App\Support\CnData::rooms()),
        movies: @json(\App\Support\CnData::movies()),
        sessions: @json(\App\Support\CnData::sessions()),
        customers: @json(\App\Support\CnData::customers()),
        combos: @json(\App\Support\CnData::combos()),
        seededAt: {{ \App\Support\CnData::nowMs() }},
        seedTtlMs: {{ \App\Support\CnData::SEED_TTL_MS }},
        visitorId: {{ \App\Support\CnData::VISITOR_ID }},
        maxSeatsPerPurchase: {{ \App\Support\CnData::MAX_SEATS_PER_PURCHASE }},
        halfPriceShare: {{ \App\Support\CnData::HALF_PRICE_SHARE }},
        user: @json(session('user')),
        demo: { email: @json(\App\Support\MockUsers::DEMO_EMAIL), password: @json(\App\Support\MockUsers::DEMO_PASSWORD) },
    };
</script>
@stack('head')
