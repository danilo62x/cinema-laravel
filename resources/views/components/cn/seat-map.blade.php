@props([
    'rows' => 'rows',
    'selected' => '[]',
    'click' => '',
    'mode' => 'buy',
    'showScreen' => true,
])
{{-- Mapa de poltronas — porte de components/cn/SeatMap.tsx.

     `mode="buy"` é o site: ocupada e bloqueada não respondem ao clique.
     `mode="manage"` é o painel: o clique liga e desliga a manutenção.
     $rows e $selected são expressões Alpine; $click é o corpo do @click, que
     recebe `seat`. As classes de estado são as mesmas da legenda — mapa e
     legenda não podem divergir de cor. --}}
<div class="w-full"
    x-data="{
        get seatRows() { return {{ $rows }} },
        get picked() { return new Set({{ $selected }}) },
        seatState(seat) { return this.picked.has(seat.code) ? 'selecionada' : seat.state },
        seatDisabled(seat) {
            return '{{ $mode }}' === 'buy' && (seat.state === 'ocupada' || seat.state === 'bloqueada');
        },
        stateClass(state) {
            return ({
                livre: 'border-themed bg-transparent text-muted hover:border-brand-400 hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-brand-500/15',
                selecionada: 'border-brand-500 bg-brand-500 text-white shadow-theme-xs',
                ocupada: 'border-transparent bg-gray-300 text-gray-500 dark:bg-gray-700 dark:text-gray-500',
                bloqueada: 'border-dashed border-gray-300 bg-transparent text-gray-300 dark:border-gray-700 dark:text-gray-700',
            })[state];
        },
        kindRing(kind) {
            return ({
                normal: '',
                pcd: 'ring-2 ring-blue-light-500 ring-offset-1',
                acompanhante: 'ring-2 ring-blue-light-200 ring-offset-1 dark:ring-blue-light-500/40',
                obeso: 'ring-2 ring-warning-400 ring-offset-1',
            })[kind];
        },
    }">
    @if ($showScreen)
        <div class="mx-auto mb-7 max-w-2xl">
            {{-- A tela é um trapézio achatado: dá o &quot;para onde é a frente&quot; sem
                 precisar de rótulo em cada fileira. --}}
            <div class="h-2.5 w-full rounded-t-full bg-gradient-to-b from-brand-400 to-brand-200 dark:from-brand-500 dark:to-brand-500/20"
                style="clip-path: polygon(6% 100%, 94% 100%, 100% 0, 0 0)"></div>
            <p class="mt-2 text-center text-[11px] tracking-[0.3em] text-muted uppercase" x-text="$t('seat.screen')"></p>
        </div>
    @endif

    <div class="overflow-x-auto pb-2">
        <div class="mx-auto flex min-w-max flex-col items-center gap-1.5">
            <template x-for="row in seatRows" :key="row.row">
                <div class="flex items-center gap-1.5">
                    <span class="w-5 shrink-0 text-right text-[11px] font-semibold text-muted" x-text="row.row"></span>

                    <template x-for="seat in row.seats" :key="seat.code">
                        <span class="flex items-center">
                            <button type="button" :disabled="seatDisabled(seat)"
                                @click="{{ $click ?: 'null' }}"
                                :title="seat.code + ' · ' + $t('seat.kind.' + seat.kind) + ' · ' + $t('seat.state.' + seat.state)"
                                :aria-label="seat.code" :aria-pressed="picked.has(seat.code)"
                                :style="seat.kind === 'normal' ? null : '--tw-ring-offset-color: var(--tx-card-bg)'"
                                class="focus-ring flex h-7 items-center justify-center rounded-md border text-[10px] font-semibold transition"
                                :class="[
                                    seat.kind === 'obeso' ? 'w-10' : 'w-7',
                                    stateClass(seatState(seat)),
                                    kindRing(seat.kind),
                                    seatDisabled(seat) ? 'cursor-not-allowed' : 'cursor-pointer',
                                ].join(' ')"
                                x-text="seat.number"></button>
                            <template x-if="seat.aisleAfter">
                                <span class="w-5 shrink-0" aria-hidden="true"></span>
                            </template>
                        </span>
                    </template>

                    <span class="w-5 shrink-0 text-[11px] font-semibold text-muted" x-text="row.row"></span>
                </div>
            </template>
        </div>
    </div>
</div>
