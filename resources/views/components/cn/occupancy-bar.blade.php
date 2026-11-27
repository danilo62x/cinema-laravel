@props([
    'value' => '0',
    'label' => null,
    'sold' => null,
    'capacity' => null,
    'size' => 'md',
])
{{-- Barra de ocupação da sessão.

     A cor é a leitura rápida do gerente: verde é sessão cheia, âmbar é a que
     ainda dá para empurrar com desconto e cinza é a que provavelmente vai
     rodar vazia. $value, $label, $sold e $capacity são expressões Alpine.
     Porte de components/cn/OccupancyBar.tsx. --}}
<div class="min-w-0" x-data="{ get pct() { return Math.max(0, Math.min(1, {{ $value }})) } }">
    <div class="flex items-center justify-between gap-2">
        @if ($label)
            <span class="truncate text-xs text-muted" x-text="{{ $label }}"></span>
        @endif
        <span class="ml-auto shrink-0 text-xs font-semibold text-body">
            <span x-text="$percent(pct)"></span>
            @if ($sold !== null && $capacity !== null)
                {{-- Nada de template literal aqui: o Blade come o `{{` de dentro
                     de `${...}` e o texto sairia literal. --}}
                <span class="ml-1 font-normal text-muted"
                    x-text="'(' + ({{ $sold }}) + '/' + ({{ $capacity }}) + ')'"></span>
            @endif
        </span>
    </div>
    <div class="mt-1 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800 {{ $size === 'sm' ? 'h-1.5' : 'h-2' }}">
        <span class="block h-full rounded-full transition-[width]"
            :class="pct >= 0.75 ? 'bg-success-500' : pct >= 0.45 ? 'bg-brand-500' : pct >= 0.2 ? 'bg-warning-500' : 'bg-gray-400 dark:bg-gray-600'"
            :style="`width: ${pct * 100}%`"></span>
    </div>
</div>
