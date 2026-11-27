{{-- Corpo de <x-cn.session-row>: usado pela versão com link e pela sem. --}}
<div class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center sm:gap-4">
    <div class="flex shrink-0 items-baseline gap-2">
        <span class="text-lg font-bold text-heading" x-text="$time(row.startsAt)"></span>
        <template x-if="rowEndsAt">
            <span class="text-xs text-muted" x-text="'→ ' + $time(rowEndsAt)"></span>
        </template>
    </div>

    <div class="min-w-0 flex-1">
        @if ($showMovie)
            <template x-if="rowMovie">
                <p class="truncate text-sm font-medium text-heading" x-text="rowMovie.title"></p>
            </template>
        @endif
        <div class="flex flex-wrap items-center gap-1.5">
            <x-cn.status-pill kind="format" value="row.format" />
            <x-cn.status-pill kind="audio" value="row.audio" />
            <template x-if="rowRoom">
                <span class="inline-flex items-center gap-1 text-xs text-muted">
                    <x-icon name="seat" :size="13" />
                    <span x-text="rowRoom.name"></span>
                </span>
            </template>
            <template x-if="rowTheater">
                <span class="truncate text-xs text-muted" x-text="'· ' + rowTheater.name"></span>
            </template>
        </div>
    </div>

    <template x-if="rowOccupancy !== null">
        <div class="w-full shrink-0 sm:w-40">
            <x-cn.occupancy-bar value="rowOccupancy" size="sm" />
        </div>
    </template>

    <div class="shrink-0 text-left sm:text-right">
        <p class="text-sm font-semibold text-heading" x-text="$money(row.priceFull)"></p>
        <p class="text-xs text-muted"
            x-text="rowSeatsLeft !== null
                ? $t('sessions.seatsLeft', { count: rowSeatsLeft })
                : $t('sessions.halfFrom', { price: $money(row.priceHalf) })"></p>
    </div>
</div>
