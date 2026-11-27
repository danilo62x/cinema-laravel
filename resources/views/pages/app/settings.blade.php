<x-layout.app :pageTitle="$pageTitle ?? null">
    <div x-data="settingsPage()">
        <x-app.page-header title="$t('settings.title')" subtitle="$t('settings.subtitle')" />

        <div class="surface-card rounded-2xl border p-5 sm:p-6">
            <x-ui.tabs model="tab" :tabs="[
                ['label' => '$t(\'settings.tabs.profile\')', 'icon' => 'user'],
                ['label' => '$t(\'settings.tabs.network\')', 'icon' => 'store'],
                ['label' => '$t(\'settings.tabs.prices\')', 'icon' => 'banknote'],
                ['label' => '$t(\'settings.tabs.prefs\')', 'icon' => 'settings'],
            ]" />

            <div class="pt-5 text-sm text-body" role="tabpanel">
                {{-- ---- Perfil ---- --}}
                <div x-show="tab === 0" class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.profile.name')"></label>
                        <input x-model="profile.name"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.profile.email')"></label>
                        <input type="email" x-model="profile.email"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.profile.role')"></label>
                        <input x-model="profile.role"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.profile.theater')"></label>
                        <select x-model="profile.theater"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                            <template x-for="item in store.theaters" :key="item.id">
                                <option :value="item.name" x-text="item.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.profile.phone')"></label>
                        <input x-model="profile.phone"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div class="sm:col-span-2">
                        <button type="button" @click="saveProfile()"
                            class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                            <x-icon name="check" :size="16" />
                            <span x-text="$t('common.save')"></span>
                        </button>
                    </div>
                </div>

                {{-- ---- Rede ---- --}}
                <div x-show="tab === 1" x-cloak class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.network.name')"></label>
                        <input x-model="network.name"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.network.document')"></label>
                        <input x-model="network.document"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.network.city')"></label>
                        <input x-model="network.city"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.network.address')"></label>
                        <input x-model="network.address"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.network.site')"></label>
                        <input x-model="network.site"
                            class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                    </div>

                    <div class="rounded-xl border border-themed p-4 sm:col-span-2">
                        <p class="text-sm font-medium text-heading" x-text="$t('settings.network.units')"></p>
                        <ul class="mt-3 space-y-2 text-sm">
                            <template x-for="item in store.theaters" :key="item.id">
                                <li class="flex items-center justify-between gap-3">
                                    <span class="min-w-0">
                                        <span class="block truncate font-medium text-body" x-text="item.name"></span>
                                        <span class="block truncate text-xs text-muted" x-text="item.address"></span>
                                    </span>
                                    <span class="shrink-0 text-xs text-muted"
                                        x-text="$t('settings.network.roomsCount', { count: roomCountOf(item) })"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="sm:col-span-2">
                        <button type="button" @click="$store.ui.notifySuccess($t('settings.saved'))"
                            class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                            <x-icon name="check" :size="16" />
                            <span x-text="$t('common.save')"></span>
                        </button>
                    </div>
                </div>

                {{-- ---- Preços ---- --}}
                <div x-show="tab === 2" x-cloak class="space-y-5">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[32rem] text-left text-sm">
                            <thead>
                                <tr class="border-b border-themed text-xs tracking-wider text-muted uppercase">
                                    <th class="px-3 py-3 font-medium" x-text="$t('common.format')"></th>
                                    <th class="px-3 py-3 font-medium" x-text="$t('sessionsAdmin.form.priceFull')"></th>
                                    <th class="px-3 py-3 font-medium" x-text="$t('sessionsAdmin.form.priceHalf')"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in defaults" :key="row.format">
                                    <tr class="border-b border-themed last:border-0">
                                        <td class="px-3 py-3"><x-cn.status-pill kind="format" value="row.format" /></td>
                                        <td class="px-3 py-3">
                                            <input type="number" min="0" x-model.number="prices[row.format].full"
                                                class="focus-ring h-11 w-full max-w-32 rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                                        </td>
                                        <td class="px-3 py-3">
                                            <input type="number" min="0" x-model.number="prices[row.format].half"
                                                class="focus-ring h-11 w-full max-w-32 rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.rules.cleanup')"></label>
                            <input type="number" min="0" max="90" step="5" x-model.number="rules.cleanupMin"
                                class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.rules.onlineFee')"></label>
                            <input type="number" min="0" step="0.5" x-model.number="rules.onlineFee"
                                class="focus-ring h-11 w-full rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300" />
                        </div>
                    </div>

                    <div class="space-y-3 rounded-xl border border-themed p-4">
                        <div class="flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-heading" x-text="$t('settings.rules.halfShare')"></p>
                                <p class="text-xs text-muted"
                                    x-text="$t('settings.rules.halfShareHint', { percent: $percent(halfShare) })"></p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-warning-50 px-3 py-1 text-sm font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400"
                                x-text="$percent(halfShare)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-t border-themed pt-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-heading" x-text="$t('settings.rules.maxSeats')"></p>
                                <p class="text-xs text-muted" x-text="$t('settings.rules.maxSeatsHint')"></p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-brand-50 px-3 py-1 text-sm font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400"
                                x-text="maxSeats"></span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <template x-for="key in switches" :key="key">
                            <div class="flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-heading" x-text="$t('settings.rules.' + key)"></p>
                                    <p class="text-xs text-muted" x-text="$t('settings.rules.' + key + 'Hint')"></p>
                                </div>
                                <x-ui.switch-toggle checked="rules[key]" change="rules[key] = !rules[key]" />
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="$store.ui.notifySuccess($t('settings.saved'))"
                        class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-medium text-white transition hover:bg-brand-600">
                        <x-icon name="check" :size="16" />
                        <span x-text="$t('common.save')"></span>
                    </button>
                </div>

                {{-- ---- Preferências ---- --}}
                <div x-show="tab === 3" x-cloak class="space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-heading" x-text="$t('settings.prefs.dark')"></p>
                            <p class="text-xs text-muted" x-text="$t('settings.prefs.darkHint')"></p>
                        </div>
                        <x-ui.switch-toggle checked="$store.ui.darkMode" change="$store.ui.toggleDarkMode()" />
                    </div>

                    <div class="flex items-center justify-between gap-4 border-t border-themed pt-5">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-heading" x-text="$t('settings.prefs.emailAlerts')"></p>
                            <p class="text-xs text-muted" x-text="$t('settings.prefs.emailAlertsHint')"></p>
                        </div>
                        <x-ui.switch-toggle checked="emailAlerts" change="emailAlerts = !emailAlerts" />
                    </div>

                    <div class="border-t border-themed pt-5">
                        <label class="mb-1.5 block text-sm font-medium text-heading" x-text="$t('settings.prefs.language')"></label>
                        <select :value="$store.ui.lang" @change="$store.ui.setLang($event.target.value)"
                            class="focus-ring h-11 w-full max-w-xs rounded-lg border border-themed bg-transparent px-3 text-sm text-body outline-none focus:border-brand-300">
                            <template x-for="item in $store.ui.languages" :key="item.code">
                                <option :value="item.code" x-text="item.flag + ' ' + item.label"></option>
                            </template>
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-3 border-t border-themed pt-5">
                        <button type="button" @click="$store.ui.openCookieBanner()"
                            class="inline-flex h-11 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:bg-gray-50 dark:hover:bg-gray-800">
                            <x-icon name="cookie" :size="16" />
                            <span x-text="$t('settings.prefs.cookies')"></span>
                        </button>
                        <button type="button" @click="resetSeed()"
                            class="inline-flex h-11 items-center gap-2 rounded-lg border border-themed px-4 text-sm font-medium text-body transition hover:border-error-300 hover:text-error-500">
                            <x-icon name="refresh-cw" :size="16" />
                            <span x-text="$t('settings.prefs.reset')"></span>
                        </button>
                    </div>
                    <p class="text-xs text-muted" x-text="$t('settings.prefs.resetHint')"></p>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function settingsPage() {
                return {
                    tab: 0,
                    emailAlerts: true,
                    halfShare: $q.HALF_PRICE_SHARE,
                    maxSeats: window.MAX_SEATS_PER_PURCHASE,
                    switches: ['allowRefund', 'requireDocument', 'autoRelease'],
                    profile: {
                        name: ($store.auth.user && $store.auth.user.name) || '',
                        email: ($store.auth.user && $store.auth.user.email) || '',
                        role: ($store.auth.user && $store.auth.user.role) || '',
                        theater: ($store.auth.user && $store.auth.user.theater) || '',
                        phone: '(11) 3255-4180',
                    },
                    network: {
                        name: 'Rede Sessão Cinemas Ltda.',
                        document: '27.***.***/0001-14',
                        address: 'Rua Barão de Itapetininga, 255 — República',
                        city: 'São Paulo/SP',
                        site: 'sessao.com.br',
                    },
                    rules: {
                        cleanupMin: 20,
                        onlineFee: 2,
                        allowRefund: true,
                        requireDocument: true,
                        autoRelease: true,
                    },
                    prices: {},

                    init() {
                        // Os preços padrão nascem da grade real, não de números
                        // escritos à mão.
                        for (const row of this.defaults) {
                            this.prices[row.format] = { full: row.full, half: row.half };
                        }
                    },

                    get store() {
                        return $store.cinema;
                    },
                    get defaults() {
                        return $q.priceRows(this.store.sessions, this.store.rooms);
                    },

                    roomCountOf(theater) {
                        return this.store.rooms.filter((r) => r.theaterId === theater.id).length;
                    },
                    saveProfile() {
                        $store.auth.updateProfile({
                            name: this.profile.name,
                            email: this.profile.email,
                            role: this.profile.role,
                            theater: this.profile.theater,
                        });
                        $store.ui.notifySuccess($t('settings.saved'));
                    },
                    resetSeed() {
                        this.store.resetSeed();
                        $store.ui.notify($t('settings.prefs.resetDone'), 'warning');
                    },
                };
            }
        </script>
    @endpush
</x-layout.app>
