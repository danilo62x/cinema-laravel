@props([
    'rating' => 'movie.rating',
    'size' => 'md',
    'withLabel' => false,
])
{{-- Classificação indicativa brasileira: verde para livre, azul, amarelo,
     laranja, vermelho e preto conforme a faixa etária sobe.
     $rating é uma expressão Alpine. Porte de components/cn/RatingBadge.tsx. --}}
@php
    $sizeMap = [
        'sm' => 'h-5 w-5 text-[10px] rounded',
        'md' => 'h-7 w-7 text-xs rounded-md',
        'lg' => 'h-10 w-10 text-base rounded-lg',
    ];
    $dim = $sizeMap[$size] ?? $sizeMap['md'];
@endphp
<span class="inline-flex items-center gap-2" x-data="{ get value() { return String({{ $rating }}) } }">
    <span class="inline-flex shrink-0 items-center justify-center font-bold leading-none text-white {{ $dim }}"
        :title="$t('rating.' + value)"
        :class="({
            L: 'bg-success-500',
            '10': 'bg-blue-light-500',
            '12': 'bg-warning-400',
            '14': 'bg-warning-600',
            '16': 'bg-error-500',
            '18': 'bg-gray-900 dark:bg-gray-950',
        })[value]"
        x-text="value"></span>
    @if ($withLabel)
        <span class="text-sm text-body" x-text="$t('rating.' + value)"></span>
    @endif
</span>
