@props([
    'movie' => 'movie',
    'size' => 'md',
    'showRating' => false,
    'wrapperClass' => '',
])
{{-- Cartaz em 2:3, a proporção de pôster de cinema. O `aspect` fica no
     elemento, não na imagem, para a grade não pular enquanto o Unsplash
     carrega. Porte de components/cn/MoviePoster.tsx. --}}
@php
    $widths = ['sm' => 200, 'md' => 400, 'lg' => 640];
    $w = $widths[$size] ?? $widths['md'];
    $h = (int) round($w * 1.5);
@endphp
<div class="relative aspect-[2/3] overflow-hidden rounded-xl bg-gray-100 dark:bg-gray-800 {{ $wrapperClass }}"
    x-data="{ get poster() { return {{ $movie }} } }">
    <img :src="$img(poster.posterSeed, {{ $w }}, {{ $h }})" :alt="poster.title" loading="lazy"
        class="h-full w-full object-cover" />
    @if ($showRating)
        <span class="absolute top-2 left-2">
            <x-cn.rating-badge rating="poster.rating" size="sm" />
        </span>
    @endif
</div>
