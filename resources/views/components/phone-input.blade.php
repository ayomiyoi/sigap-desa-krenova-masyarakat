@props([
    'label' => 'Nomor Telepon',
    'name' => 'no_hp',
    'value' => null,
    'required' => false,
    'helper' => null,
])

@php
    $dotName = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $stored = old($dotName, $value);
    $initial = \App\Support\PhoneNumber::split(is_string($stored) ? $stored : null);
@endphp

<div
    class="relative"
    x-data="sigapPhoneInput({
        iso: @js($initial['iso']),
        national: @js($initial['national']),
        countries: @js(\App\Support\Countries::all()),
        flags: @js(collect(\App\Support\Countries::all())->mapWithKeys(fn ($c) => [$c['iso'] => \App\Support\Countries::flag($c['iso'])])->all()),
    })"
    x-on:keydown.escape="open = false"
>
    @if ($label)
        <label for="{{ $name }}_national" class="block text-xs font-semibold text-ink mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div class="flex items-center gap-2">
        <button
            type="button"
            x-ref="trigger"
            @click.stop="toggle()"
            :aria-expanded="open.toString()"
            aria-haspopup="listbox"
            class="h-10 shrink-0 inline-flex items-center gap-1.5 pl-3 pr-2.5 rounded-full bg-white/90 text-xs font-semibold text-ink ring-1 transition-all cursor-pointer hover:bg-primary-softer focus:outline-none focus:ring-2 focus:ring-primary/30 {{ $errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]' }}"
            aria-label="Pilih kode negara"
        >
            <span class="text-base leading-none" x-text="flags[iso] || '🏳️'">🇮🇩</span>
            <span class="tabular-nums" x-text="'+' + dial">+{{ $initial['dial'] }}</span>
            <i data-lucide="chevron-down" class="w-3 h-3 text-ink-muted"></i>
        </button>

        <input
            id="{{ $name }}_national"
            type="tel"
            inputmode="numeric"
            autocomplete="tel-national"
            x-ref="number"
            x-model="national"
            @if ($required) required @endif
            placeholder="81234567890"
            maxlength="18"
            {{ $attributes->merge([
                'class' => 'min-w-0 flex-1 h-10 px-4 rounded-full bg-white/90 text-sm text-ink placeholder-ink-muted ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all '
                    .($errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]'),
            ]) }}
        >
    </div>

    {{-- Nilai yang dikirim selalu format internasional (+62...). --}}
    <input type="hidden" name="{{ $name }}" value="{{ $initial['full'] }}" x-bind:value="fullNumber">

    <div
        x-show="open"
        x-cloak
        x-ref="panel"
        @click.outside="open = false"
        @keydown.escape.stop="open = false"
        :style="panelStyle"
        class="fixed z-[110] flex flex-col overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-primary/[0.08]"
        role="listbox"
        aria-label="Daftar negara"
    >
        <div class="p-2 border-b border-primary/[0.06]">
            <div class="relative">
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-ink-muted"></i>
                <input
                    type="search"
                    x-ref="search"
                    x-model="query"
                    placeholder="Cari negara atau kode (+62)..."
                    class="w-full h-9 pl-8 pr-3 rounded-full bg-primary-softer/70 text-xs text-ink placeholder-ink-muted ring-1 ring-primary/[0.08] focus:outline-none focus:ring-2 focus:ring-primary/30"
                    aria-label="Cari negara"
                >
            </div>
        </div>

        <ul class="overflow-y-auto overscroll-contain p-1.5 space-y-0.5" style="max-height: 240px;">
            <template x-for="country in filteredCountries" :key="country.iso">
                <li>
                    <button
                        type="button"
                        @click="select(country)"
                        class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-xl text-left text-xs transition-colors cursor-pointer"
                        :class="country.iso === iso ? 'bg-primary-light/70 text-primary font-semibold' : 'text-ink hover:bg-primary-softer'"
                        role="option"
                        :aria-selected="(country.iso === iso).toString()"
                    >
                        <span class="text-base leading-none shrink-0" x-text="flags[country.iso] || '🏳️'"></span>
                        <span class="min-w-0 flex-1 truncate" x-text="country.name"></span>
                        <span class="tabular-nums text-ink-soft" x-text="'+' + country.dial"></span>
                    </button>
                </li>
            </template>
            <li x-show="filteredCountries.length === 0" class="px-3 py-4 text-center text-[11px] text-ink-soft">
                Negara tidak ditemukan.
            </li>
        </ul>
    </div>

    @if ($helper)
        <p class="mt-1.5 text-xs text-ink-soft">{{ $helper }}</p>
    @endif

    @error($dotName)
        <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
    @enderror
</div>

@once
    <script>
        window.sigapPhoneInput = window.sigapPhoneInput || function (config) {
            return {
                iso: config.iso || 'ID',
                national: config.national || '',
                countries: config.countries || [],
                flags: config.flags || {},
                open: false,
                query: '',
                panelStyle: '',

                init() {
                    this.$watch('open', (value) => {
                        if (!value) return;
                        this.query = '';
                        this.positionPanel();
                        this.$nextTick(() => this.$refs.search && this.$refs.search.focus());
                    });
                },

                get dial() {
                    const found = this.countries.find((c) => c.iso === this.iso);
                    return found ? found.dial : '62';
                },

                get fullNumber() {
                    const raw = String(this.national || '').trim();
                    if (raw === '') return '';
                    const digits = raw.replace(/\D+/g, '');
                    if (digits === '') return '';
                    if (raw.startsWith('+')) return '+' + digits;
                    const local = digits.replace(/^0+/, '');
                    if (local.startsWith(this.dial) && local.length - this.dial.length >= 6) {
                        return '+' + local;
                    }
                    return '+' + this.dial + local;
                },

                get filteredCountries() {
                    const q = this.query.trim().toLowerCase();
                    if (q === '') return this.countries;
                    const needle = q.replace(/\s+/g, '');
                    return this.countries.filter((c) => {
                        return c.name.toLowerCase().includes(q)
                            || ('+' + c.dial).includes(needle)
                            || c.iso.toLowerCase() === q;
                    });
                },

                toggle() {
                    this.open = !this.open;
                    if (!this.open) return;
                    this.positionPanel();
                    this.$nextTick(() => this.$refs.search && this.$refs.search.focus());
                },

                positionPanel() {
                    const trigger = this.$refs.trigger;
                    if (!trigger) return;
                    const rect = trigger.getBoundingClientRect();
                    const gap = 8;
                    const viewportH = window.innerHeight;
                    const viewportW = window.innerWidth;
                    const maxH = Math.min(320, viewportH - rect.bottom - gap - 12);

                    if (viewportW < 640) {
                        this.panelStyle = `left: 16px; right: 16px; top: ${rect.bottom + gap}px; max-height: ${Math.max(200, maxH)}px;`;
                        return;
                    }

                    const width = 320;
                    const left = Math.max(12, Math.min(rect.left, viewportW - width - 12));
                    this.panelStyle = `left: ${left}px; width: ${width}px; top: ${rect.bottom + gap}px; max-height: ${Math.max(200, maxH)}px;`;
                },

                select(country) {
                    this.iso = country.iso;
                    this.open = false;
                    this.$nextTick(() => this.$refs.number && this.$refs.number.focus());
                },
            };
        };
    </script>
@endonce
