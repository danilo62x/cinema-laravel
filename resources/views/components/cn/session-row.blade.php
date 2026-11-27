@props([
    'session' => 'session',
    'movie' => 'null',
    'room' => 'null',
    'theater' => 'null',
    'occupancy' => 'null',
    'seatsLeft' => 'null',
    'endsAt' => 'null',
    'href' => null,
    'showMovie' => false,
])
{{-- Uma linha da grade: horário, formato, sala, ocupação e preço.
     Porte de components/cn/SessionRow.tsx. Nas listas do painel o filme
     aparece; na página do filme, não. Todas as props são expressões Alpine;
     $href é a expressão do link (sem link, a linha vira um <div>). O corpo
     vive num parcial para não ser escrito duas vezes nas duas cascas. --}}
@php
    $scope = "{
        get row() { return {$session} },
        get rowMovie() { return {$movie} },
        get rowRoom() { return {$room} },
        get rowTheater() { return {$theater} },
        get rowOccupancy() { return {$occupancy} },
        get rowSeatsLeft() { return {$seatsLeft} },
        get rowEndsAt() { return {$endsAt} },
    }";
@endphp
@if ($href)
    <a :href="{{ $href }}" x-data="{{ $scope }}"
        class="block border-b border-themed px-1 transition last:border-0 hover:bg-gray-50 dark:hover:bg-white/5">
        @include('partials.session-row-body', ['showMovie' => $showMovie])
    </a>
@else
    <div x-data="{{ $scope }}" class="border-b border-themed last:border-0">
        @include('partials.session-row-body', ['showMovie' => $showMovie])
    </div>
@endif
