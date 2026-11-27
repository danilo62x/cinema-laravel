@props([
    'ticket' => 'ticket',
    'session' => 'null',
    'movie' => 'null',
    'room' => 'null',
    'theater' => 'null',
    'cancel' => null,
    'canCancel' => 'true',
])
{{-- Ingresso do espectador. O código de retirada fica em destaque porque é o
     que o totem pede — o resto do cartão é contexto para achar o ingresso
     certo. $cancel é o corpo do @click do botão de cancelar (só o ingresso de
     sessão futura pode ser cancelado). Porte de components/cn/TicketCard.tsx. --}}
<article class="surface-card overflow-hidden rounded-2xl border"
    x-data="{
        get card() { return {{ $ticket }} },
        get session() { return {{ $session }} },
        get movie() { return {{ $movie }} },
        get room() { return {{ $room }} },
        get theater() { return {{ $theater }} },
    }">
    <div class="flex gap-4 p-4">
        <template x-if="movie">
            <a :href="'{{ url('/filme') }}/' + movie.slug" class="w-20 shrink-0">
                <x-cn.movie-poster movie="movie" size="sm" />
            </a>
        </template>

        <div class="flex min-w-0 flex-1 flex-col">
            <div class="flex items-start justify-between gap-2">
                <h3 class="min-w-0 flex-1 truncate font-semibold text-heading"
                    x-text="movie ? movie.title : '—'"></h3>
                <x-cn.status-pill kind="ticket" value="card.status" />
            </div>

            <p class="mt-1 truncate text-xs text-muted"
                x-text="(theater ? theater.name : '—') + ' · ' + (room ? room.name : '—')"></p>

            <template x-if="session">
                <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-body">
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="calendar" :size="14" />
                        <span x-text="$date(session.startsAt)"></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <x-icon name="clock" :size="14" />
                        <span x-text="$time(session.startsAt)"></span>
                    </span>
                </p>
            </template>

            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <template x-if="session">
                    <span class="contents">
                        <x-cn.status-pill kind="format" value="session.format" />
                        <x-cn.status-pill kind="audio" value="session.audio" />
                    </span>
                </template>
                <x-cn.status-pill kind="ticketKind" value="card.kind" />
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-dashed border-themed bg-gray-50 px-4 py-3 dark:bg-white/5">
        <div class="flex items-center gap-4">
            <div>
                <p class="text-[11px] tracking-wider text-muted uppercase" x-text="$t('tickets.seat')"></p>
                <p class="font-bold text-heading" x-text="card.seat"></p>
            </div>
            <div>
                <p class="text-[11px] tracking-wider text-muted uppercase" x-text="$t('tickets.code')"></p>
                <p class="inline-flex items-center gap-1.5 font-mono font-bold text-heading">
                    <x-icon name="qr" :size="14" />
                    <span x-text="card.code"></span>
                </p>
            </div>
            <div>
                <p class="text-[11px] tracking-wider text-muted uppercase" x-text="$t('common.total')"></p>
                <p class="font-bold text-heading" x-text="$money(card.price)"></p>
            </div>
        </div>

        @if ($cancel)
            <template x-if="card.status === 'valido' && ({{ $canCancel }})">
                <button type="button" @click="{{ $cancel }}"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-themed px-3 py-1.5 text-xs font-medium text-body transition hover:border-error-300 hover:text-error-500">
                    <x-icon name="ban" :size="14" />
                    <span x-text="$t('tickets.cancel')"></span>
                </button>
            </template>
        @endif
    </div>
</article>
