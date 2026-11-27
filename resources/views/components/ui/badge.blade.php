@props([
    'color' => "'brand'",
    'variant' => 'soft',
    'variantExpr' => null,
    'icon' => null,
    'iconExpr' => null,
    'iconNames' => [],
    'dot' => false,
])
{{-- $color é uma expressão Alpine ('brand'|'success'|'warning'|'error'|'gray').
     $variant é estático ('soft'|'solid'); $variantExpr troca a variante por
     expressão, que é o que o selo de formato precisa (IMAX e VIP sólidos).
     Porte de components/ui/Badge.tsx. --}}
<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
    x-data="{
        get badgeColor() { return {{ $color }} },
        get badgeVariant() { return {{ $variantExpr ?? "'".$variant."'" }} },
    }"
    :class="({
        soft: {
            brand: 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
            success: 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
            warning: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500',
            error: 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500',
            gray: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        },
        solid: {
            brand: 'bg-brand-500 text-white',
            success: 'bg-success-500 text-white',
            warning: 'bg-warning-500 text-white',
            error: 'bg-error-500 text-white',
            gray: 'bg-gray-500 text-white',
        },
    })[badgeVariant][badgeColor]">
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full"
            :class="badgeVariant === 'solid' ? 'bg-white' : ({ brand: 'bg-brand-500', success: 'bg-success-500', warning: 'bg-warning-500', error: 'bg-error-500', gray: 'bg-gray-400' })[badgeColor]"></span>
    @endif
    @if ($icon)
        <x-icon :name="$icon" :size="12" :strokeWidth="2.2" />
    @elseif ($iconExpr)
        <x-ui.icon-dyn :expr="$iconExpr" :names="$iconNames" :size="12" :strokeWidth="2.2" />
    @endif
    {{ $slot }}
</span>
