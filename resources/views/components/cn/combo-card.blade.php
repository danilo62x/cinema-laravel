@props(['combo' => 'combo'])
{{-- Cartão da bomboniere: foto, o que vem no combo e o desconto de balcão.
     Porte de components/cn/ComboCard.tsx. --}}
<article class="surface-card flex overflow-hidden rounded-2xl border transition hover:shadow-theme-md"
    x-data="{
        get item() { return {{ $combo }} },
        get off() {
            return this.item.priceOriginal && this.item.priceOriginal > this.item.price
                ? Math.round((1 - this.item.price / this.item.priceOriginal) * 100)
                : 0;
        },
    }">
    <img :src="$img(item.seed, 240, 240)" :alt="item.name" loading="lazy"
        class="h-auto w-24 shrink-0 object-cover sm:w-28" />
    <div class="flex min-w-0 flex-1 flex-col justify-between p-4">
        <div class="min-w-0">
            <div class="flex items-start gap-2">
                <h3 class="min-w-0 flex-1 font-semibold text-heading" x-text="item.name"></h3>
                <template x-if="off > 0">
                    <span class="shrink-0 rounded-full bg-success-50 px-2 py-0.5 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-500"
                        x-text="'-' + off + '%'"></span>
                </template>
            </div>
            <p class="mt-1 line-clamp-2 text-xs text-muted" x-text="item.description"></p>
        </div>

        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-lg font-bold text-heading" x-text="$money(item.price)"></span>
            <template x-if="item.priceOriginal && item.priceOriginal > item.price">
                <span class="text-xs text-muted line-through" x-text="$money(item.priceOriginal)"></span>
            </template>
            <span class="ml-auto text-[11px] text-muted" x-text="$t('combos.atCounter')"></span>
        </div>
    </div>
</article>
