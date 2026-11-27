@props([
    'kind' => 'movie',
    'value' => "''",
])
{{-- Selos do vertical — porte de components/cn/StatusPill.tsx.
     $value é uma expressão Alpine; $kind escolhe o selo:
       movie   → em cartaz / em breve / encerrado (chaves sem hífen)
       ticket  → válido / usado / cancelado
       format  → 2D, 3D, IMAX e VIP (IMAX e VIP saem sólidos: o formato é a
                 informação que muda o preço, então ganha peso visual)
       audio   → dublado / legendado
       channel → site, aplicativo, bilheteria e totem
       ticketKind → inteira / meia-entrada --}}
@switch($kind)
    @case('movie')
        <x-ui.badge
            :color="'({ \'em-cartaz\': \'success\', \'em-breve\': \'warning\', encerrado: \'gray\' })[' . $value . ']'"
            dot>
            <span x-text="$t('status.movie.' + ({ 'em-cartaz': 'emCartaz', 'em-breve': 'emBreve', encerrado: 'encerrado' })[{{ $value }}])"></span>
        </x-ui.badge>
        @break

    @case('ticket')
        <x-ui.badge
            :color="'({ valido: \'success\', usado: \'gray\', cancelado: \'error\' })[' . $value . ']'"
            dot>
            <span x-text="$t('status.ticket.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break

    @case('format')
        <x-ui.badge
            :color="'(' . $value . ') === \'IMAX\' || (' . $value . ') === \'VIP\' ? \'brand\' : \'gray\''"
            :variantExpr="'(' . $value . ') === \'IMAX\' || (' . $value . ') === \'VIP\' ? \'solid\' : \'soft\''">
            <span x-text="{{ $value }}"></span>
        </x-ui.badge>
        @break

    @case('audio')
        <x-ui.badge color="'gray'">
            <span x-text="$t('audio.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break

    @case('channel')
        <x-ui.badge color="'gray'">
            <span x-text="$t('channel.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break

    @case('ticketKind')
        <x-ui.badge :color="'(' . $value . ') === \'meia\' ? \'warning\' : \'brand\''">
            <span x-text="$t('ticketKind.' + ({{ $value }}))"></span>
        </x-ui.badge>
        @break
@endswitch
