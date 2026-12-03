@extends('layouts.admin')

@section('title', 'Backup Data — Admin SIGAP')
@section('page-title', 'Backup & Pemulihan Data')
@section('page-subtitle', 'Buat arsip cadangan database serta berkas publik desa secara terjadwal dan manual')

@section('content')
    <div class="space-y-5" x-data="{ deleteAction: '' }" data-gsap="fade-up">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="p-4 rounded-2xl bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft text-xs text-ink-soft">
                Jadwal otomatis: <strong class="text-ink">Harian (`backup:run` &amp; `backup:clean`)</strong> pada disk privat <code class="font-mono text-primary">backups</code>.
            </div>

            <form method="POST" action="{{ route('admin.backup.run') }}" class="w-full sm:w-auto">
                @csrf
                <x-button type="submit" variant="primary" size="md" icon="hard-drive-download" class="w-full sm:w-auto">
                    Jalankan Backup Sekarang
                </x-button>
            </form>
        </div>

        <x-card :flush="true">
            @if ($files->isEmpty())
                <x-empty-state icon="archive" title="Belum ada arsip backup" description="Klik 'Jalankan Backup Sekarang' untuk membuat cadangan database dan berkas." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Nama Berkas</th>
                                <th class="px-6 py-3.5">Ukuran</th>
                                <th class="px-6 py-3.5">Waktu Dibuat</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($files as $file)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-mono text-xs font-semibold text-ink">{{ $file['path'] }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ number_format($file['size'] / 1024, 1) }} KB</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ date('d M Y H:i:s', $file['last_modified']) }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-button :href="route('admin.backup.download', ['file' => $file['path']])" variant="outline" size="sm" icon="download">
                                                Unduh
                                            </x-button>
                                            <x-button
                                                type="button"
                                                @click="deleteAction = '{{ route('admin.backup.destroy', ['file' => $file['path']]) }}'; $dispatch('open-modal', 'confirm-delete-backup')"
                                                variant="ghost"
                                                size="sm"
                                                class="text-danger hover:bg-danger/10"
                                            >
                                                Hapus
                                            </x-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-primary/[0.06]">
                    @foreach ($files as $file)
                        <div class="p-4 space-y-2">
                            <p class="font-mono text-xs font-semibold text-ink break-all">{{ $file['path'] }}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft">
                                <span class="tabular-nums">{{ number_format($file['size'] / 1024, 1) }} KB</span>
                                <span aria-hidden="true">&middot;</span>
                                <span class="tabular-nums">{{ date('d M Y H:i:s', $file['last_modified']) }}</span>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <x-button :href="route('admin.backup.download', ['file' => $file['path']])" variant="outline" size="sm" icon="download" class="flex-1">
                                    Unduh
                                </x-button>
                                <x-button
                                    type="button"
                                    @click="deleteAction = '{{ route('admin.backup.destroy', ['file' => $file['path']]) }}'; $dispatch('open-modal', 'confirm-delete-backup')"
                                    variant="ghost"
                                    size="sm"
                                    class="text-danger hover:bg-danger/10"
                                >
                                    Hapus
                                </x-button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-modal name="confirm-delete-backup" title="Hapus Arsip Backup?" maxWidth="md">
            <p class="text-sm text-ink-soft">Arsip backup yang dihapus tidak dapat dikembalikan. Lanjutkan?</p>
            <form :action="deleteAction" method="POST" class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
                @csrf
                @method('DELETE')
                <x-button type="button" @click="$dispatch('close-modal', 'confirm-delete-backup')" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="danger" size="md">Ya, Hapus</x-button>
            </form>
        </x-modal>
    </div>
@endsection
