@props(['compact' => false])
{{-- Legenda do mapa: estados à esquerda, assentos especiais à direita.
     As classes são as mesmas do <x-cn.seat-map> — legenda e mapa não podem
     divergir de cor. Porte de components/cn/SeatLegend.tsx. --}}
@php
    $states = [
        'livre' => 'border-themed bg-transparent',
        'selecionada' => 'border-brand-500 bg-brand-500',
        'ocupada' => 'border-transparent bg-gray-300 dark:bg-gray-700',
        'bloqueada' => 'border-dashed border-gray-300 bg-transparent dark:border-gray-700',
    ];
    $kinds = [
        'pcd' => 'ring-2 ring-blue-light-500 ring-offset-1',
        'acompanhante' => 'ring-2 ring-blue-light-200 ring-offset-1 dark:ring-blue-light-500/40',
        'obeso' => 'ring-2 ring-warning-400 ring-offset-1',
    ];
@endphp
<div class="flex flex-wrap items-center gap-x-5 gap-y-2.5 text-xs text-muted">
    @foreach ($states as $state => $classes)
        <span class="inline-flex items-center gap-1.5">
            <span class="h-4 w-4 shrink-0 rounded border {{ $classes }}" aria-hidden="true"></span>
            <span x-text="$t('seat.state.{{ $state }}')"></span>
        </span>
    @endforeach

    @unless ($compact)
        @foreach ($kinds as $kind => $classes)
            <span class="inline-flex items-center gap-1.5">
                <span class="h-4 w-4 shrink-0 rounded border border-themed {{ $classes }}"
                    style="--tw-ring-offset-color: var(--tx-card-bg)" aria-hidden="true"></span>
                <span x-text="$t('seat.kind.{{ $kind }}')"></span>
            </span>
        @endforeach
    @endunless
</div>
