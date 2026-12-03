@php
    $initialAlerts = [];
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        if (session()->has($type)) {
            $initialAlerts[] = [
                'id' => uniqid('alert_', true),
                'type' => $type,
                'message' => (string) session($type),
            ];
        }
    }

    $toneClasses = [
        'success' => 'bg-success/10 text-success ring-success/20',
        'error' => 'bg-danger/10 text-danger ring-danger/20',
        'warning' => 'bg-warning/10 text-warning ring-warning/20',
        'info' => 'bg-info/10 text-info ring-info/20',
    ];

    $iconNames = [
        'success' => 'check-circle-2',
        'error' => 'alert-circle',
        'warning' => 'alert-triangle',
        'info' => 'info',
    ];
@endphp

<div class="space-y-3">
    {{-- Render flash alert dari server secara langsung agar tampil di semua layout (termasuk halaman tanpa Livewire/Alpine) --}}
    @foreach ($initialAlerts as $alert)
        <div
            role="alert"
            class="mb-4 flex items-start gap-3 rounded-2xl backdrop-blur-xl ring-1 px-4 py-3 text-sm shadow-soft {{ $toneClasses[$alert['type']] ?? $toneClasses['info'] }}"
        >
            <i data-lucide="{{ $iconNames[$alert['type']] ?? 'info' }}" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div class="flex-1 font-medium">{{ $alert['message'] }}</div>
            <button
                type="button"
                onclick="this.closest('[role=alert]').remove()"
                class="shrink-0 opacity-70 hover:opacity-100 rounded-full p-0.5 cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current"
                aria-label="Tutup pemberitahuan"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endforeach

    {{-- Toast dinamis Livewire (Alpine) --}}
    <div
        x-data="{
            alerts: [],
            add(type, message) {
                const id = 'lw_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7);
                this.alerts.push({ id, type, message });
                this.$nextTick(() => window.lucide && window.lucide.createIcons());
                setTimeout(() => this.dismiss(id), 5000);
            },
            dismiss(id) {
                this.alerts = this.alerts.filter((a) => a.id !== id);
            }
        }"
        x-on:sigap-toast.window="add($event.detail.type || 'info', $event.detail.message || '')"
        class="space-y-3"
        aria-live="polite"
        aria-atomic="false"
    >
        <template x-for="alert in alerts" :key="alert.id">
            <div
                role="alert"
                :class="{
                    'bg-success/10 text-success ring-success/20': alert.type === 'success',
                    'bg-danger/10 text-danger ring-danger/20': alert.type === 'error',
                    'bg-warning/10 text-warning ring-warning/20': alert.type === 'warning',
                    'bg-info/10 text-info ring-info/20': alert.type === 'info'
                }"
                class="mb-4 flex items-start gap-3 rounded-2xl backdrop-blur-xl ring-1 px-4 py-3 text-sm shadow-soft"
            >
                <span class="shrink-0 mt-0.5">
                    <template x-if="alert.type === 'success'"><i data-lucide="check-circle-2" class="w-5 h-5"></i></template>
                    <template x-if="alert.type === 'error'"><i data-lucide="alert-circle" class="w-5 h-5"></i></template>
                    <template x-if="alert.type === 'warning'"><i data-lucide="alert-triangle" class="w-5 h-5"></i></template>
                    <template x-if="alert.type === 'info'"><i data-lucide="info" class="w-5 h-5"></i></template>
                </span>
                <div class="flex-1 font-medium" x-text="alert.message"></div>
                <button type="button" @click="dismiss(alert.id)" class="shrink-0 opacity-70 hover:opacity-100 rounded-full p-0.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-current" aria-label="Tutup pemberitahuan">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </template>
    </div>

    @if ($errors->any())
        <div role="alert" class="mb-5 flex items-start gap-3 rounded-2xl bg-danger/10 text-danger ring-1 ring-danger/20 backdrop-blur-xl px-4 py-3 text-sm shadow-soft">
            <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
            <div class="flex-1">
                <p class="font-semibold">Terdapat kesalahan pada data yang dikirim:</p>
                <ul class="mt-1 list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
