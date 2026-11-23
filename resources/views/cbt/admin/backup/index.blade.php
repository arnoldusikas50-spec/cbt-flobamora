@extends('layouts.cbt_admin')
@section('title', 'Backup & Restore Database')
@section('page-title', 'Backup & Restore Database')
@section('page-icon', 'bi-database-fill-gear')
@section('page-subtitle', 'Manajemen pencadangan data otomatis, pengunduhan arsip SQL/ZIP, dan pemulihan database CBT')

@section('content')
<div x-data="backupManager({
    backups: @js($backups),
})" class="space-y-5">

    {{-- ── Quick Actions Bar ────────────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl border border-line bg-surface shadow-xs">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary text-xl shrink-0">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <h5 class="text-sm font-bold text-ink-strong">Pemeliharaan &amp; Cadangan Data CBT</h5>
                <p class="text-xs text-slate-400 mt-0.5">Disarankan mencadangkan basis data sebelum dan sesudah pelaksanaan sesi ujian.</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            {{-- Tombol Cadangkan Database --}}
            <form method="POST" action="{{ route('cbt.admin.backup.create') }}" @submit="isBackingUp = true">
                @csrf
                <input type="hidden" name="format" value="zip">
                <button type="submit" :disabled="isBackingUp"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold rounded-xl bg-primary text-white shadow-xs hover:bg-primary-hover transition focus:outline-none focus:ring-1 focus:ring-primary disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="bi" :class="isBackingUp ? 'bi-arrow-repeat animate-spin' : 'bi-cloud-arrow-down-fill'"></i>
                    <span x-text="isBackingUp ? 'Sedang Mencadangkan…' : 'Cadangkan Sekarang (ZIP)'"></span>
                </button>
            </form>

            {{-- Tombol Restore Modal --}}
            <button type="button" @click="openRestoreModal()"
                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold rounded-xl border border-rose-300 dark:border-rose-900/50 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition focus:outline-none focus:ring-1 focus:ring-rose-500 shadow-xs">
                <i class="bi bi-arrow-counterclockwise"></i>
                <span>Restore Database</span>
            </button>
        </div>
    </div>

    {{-- ── Info Metric Cards (4 Kolom) ────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Nama Basis Data</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 text-base">
                    <i class="bi bi-database"></i>
                </span>
            </div>
            <div class="text-lg font-bold text-ink-strong font-mono tracking-tight truncate" title="{{ $databaseName }}">
                {{ $databaseName }}
            </div>
            <p class="text-[0.7rem] text-slate-400 mt-1">Target database aktif sistem</p>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Driver Database</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-base">
                    <i class="bi bi-hdd-network"></i>
                </span>
            </div>
            <div class="text-lg font-bold text-ink-strong tracking-tight uppercase">
                {{ $dbDriver }}
            </div>
            <p class="text-[0.7rem] text-slate-400 mt-1">Engine database server</p>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Jumlah Arsip</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 text-base">
                    <i class="bi bi-files"></i>
                </span>
            </div>
            <div class="text-lg font-bold text-ink-strong font-heading tracking-tight">
                {{ count($backups) }} <span class="text-xs font-normal text-slate-400">berkas</span>
            </div>
            <p class="text-[0.7rem] text-slate-400 mt-1">Cadangan tersimpan di server</p>
        </div>

        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Kapasitas Arsip</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 text-base">
                    <i class="bi bi-pie-chart"></i>
                </span>
            </div>
            <div class="text-lg font-bold text-ink-strong font-heading tracking-tight">
                {{ $totalSize }}
            </div>
            <p class="text-[0.7rem] text-slate-400 mt-1">
                @if ($latestBackup)
                    Terbaru: {{ $latestBackup['diff_for_humans'] }}
                @else
                    Belum ada riwayat cadangan
                @endif
            </p>
        </div>
    </div>

    {{-- ── Backup List Table ────────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Berkas Cadangan Database" icon="bi bi-archive-fill" padding="p-0">
        <div class="px-5 py-3 text-slate-500 dark:text-slate-400 text-xs border-b border-line bg-slate-50/60 dark:bg-slate-850/60 flex flex-wrap items-center justify-between gap-2">
            <div>
                <i class="bi bi-folder2-open mr-1 text-primary"></i>
                Lokasi berkas server: <code class="font-mono text-ink-strong bg-surface px-1.5 py-0.5 rounded border border-line">storage/app/backups/</code>
            </div>
            <div class="text-slate-400 text-[0.7rem]">
                Format kompresi ZIP menghemat ruang penyimpanan hingga 80%
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-slate-50/80 dark:bg-slate-850/80 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="ps-5 py-3">Nama Berkas Cadangan</th>
                        <th class="px-4 py-3 w-32">Ukuran</th>
                        <th class="px-4 py-3 w-44">Waktu Dibuat</th>
                        <th class="px-4 py-3 text-center w-28">Format</th>
                        <th class="pe-5 py-3 text-center w-40">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($backups as $b)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-850/50 transition">
                            <td class="ps-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $b['extension'] === 'zip' ? 'bg-primary/10 text-primary' : 'bg-amber-500/10 text-amber-600' }} text-base shrink-0">
                                        <i class="bi {{ $b['extension'] === 'zip' ? 'bi-file-earmark-zip-fill' : 'bi-filetype-sql' }}"></i>
                                    </span>
                                    <div>
                                        <span class="font-mono font-bold text-ink-strong text-xs block leading-tight">{{ $b['filename'] }}</span>
                                        <span class="text-[0.68rem] text-slate-400">{{ $b['diff_for_humans'] }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-ink-strong font-medium">
                                {{ $b['size'] }}
                            </td>
                            <td class="px-4 py-3 text-slate-500 dark:text-slate-400">
                                {{ $b['created_at'] }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[0.68rem] font-bold uppercase {{ $b['extension'] === 'zip' ? 'bg-primary/10 text-primary border border-primary/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-line' }}">
                                    {{ $b['extension'] }}
                                </span>
                            </td>
                            <td class="pe-5 py-3 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    {{-- Unduh --}}
                                    <a href="{{ route('cbt.admin.backup.download', ['filename' => $b['filename']]) }}"
                                       class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line bg-surface text-slate-500 hover:text-primary hover:border-primary/40 hover:bg-primary/5 transition shadow-xs"
                                       title="Unduh Berkas Cadangan">
                                        <i class="bi bi-download text-xs"></i>
                                    </a>

                                    {{-- Pulihkan Langsung dari Berkas Ini --}}
                                    <button type="button" @click="restoreFromExisting('{{ $b['filename'] }}')"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 dark:border-rose-900/40 bg-surface text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition shadow-xs"
                                            title="Pulihkan Database dari Berkas Ini">
                                        <i class="bi bi-arrow-counterclockwise text-xs"></i>
                                    </button>

                                    {{-- Hapus --}}
                                    <form method="POST" action="{{ route('cbt.admin.backup.destroy', ['filename' => $b['filename']]) }}"
                                          class="inline" @submit.prevent="confirmDelete($event, '{{ $b['filename'] }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-line bg-surface text-slate-400 hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/20 transition shadow-xs"
                                                title="Hapus Cadangan">
                                            <i class="bi bi-trash text-xs"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 text-2xl mb-2">
                                        <i class="bi bi-database-slash"></i>
                                    </span>
                                    <div class="text-sm font-bold text-ink-strong mb-0.5">Belum Ada Berkas Cadangan</div>
                                    <p class="text-xs text-slate-400 max-w-sm mb-3">Klik tombol "Cadangkan Sekarang" di atas untuk membuat arsip database CBT pertama Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>

    {{-- ── Restore Modal Terpadu ────────────────────────────────────────────────── --}}
    <div x-show="restoreModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
         @keydown.escape.window="restoreModalOpen = false">

        <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl transition-all"
             @click.outside="restoreModalOpen = false">

            {{-- Modal Header --}}
            <div class="flex items-center justify-between border-b border-line bg-slate-50/80 dark:bg-slate-850/80 px-5 py-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 text-lg shrink-0">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-bold text-ink-strong">Pemulihan (Restore) Database CBT</h4>
                        <p class="text-xs text-slate-400">Kembalikan data dan skema sistem dari berkas cadangan</p>
                    </div>
                </div>
                <button type="button" @click="restoreModalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:text-ink-strong hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            {{-- Form Pembungkus Restore (Fix logic issue) --}}
            <form method="POST" action="{{ route('cbt.admin.backup.restore') }}" enctype="multipart/form-data" @submit="isRestoring = true">
                @csrf
                <div class="p-5 space-y-4">
                    {{-- Warning Box --}}
                    <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/50 text-rose-800 dark:text-rose-200 text-xs">
                        <div class="flex items-start gap-2.5">
                            <i class="bi bi-exclamation-triangle-fill text-rose-600 dark:text-rose-400 text-base shrink-0 mt-0.5"></i>
                            <div class="leading-relaxed">
                                <strong class="font-bold block mb-0.5 text-rose-900 dark:text-rose-200">PERINGATAN OPERASI KRUSIAL!</strong>
                                Proses pemulihan akan <strong>menimpa seluruh data dan struktur tabel saat ini</strong> dengan data dari berkas cadangan. Pastikan sistem sedang tidak digunakan untuk ujian aktif.
                            </div>
                        </div>
                    </div>

                    {{-- Mode Tab Selection --}}
                    <div>
                        <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5 block">Sumber Berkas Cadangan</label>
                        <div class="grid grid-cols-2 gap-2 p-1 rounded-xl border border-line bg-slate-50 dark:bg-slate-850">
                            <button type="button" @click="restoreMode = 'existing'"
                                    class="py-1.5 text-xs font-semibold rounded-lg transition"
                                    :class="restoreMode === 'existing' ? 'bg-surface text-ink-strong shadow-xs border border-line' : 'text-slate-500 hover:text-ink-strong'">
                                <i class="bi bi-hdd mr-1"></i> Dari Server ({{ count($backups) }})
                            </button>
                            <button type="button" @click="restoreMode = 'upload'"
                                    class="py-1.5 text-xs font-semibold rounded-lg transition"
                                    :class="restoreMode === 'upload' ? 'bg-surface text-ink-strong shadow-xs border border-line' : 'text-slate-500 hover:text-ink-strong'">
                                <i class="bi bi-upload mr-1"></i> Unggah Berkas Baru
                            </button>
                        </div>
                        <input type="hidden" name="restore_mode" :value="restoreMode">
                    </div>

                    {{-- Opsi A: Pilih dari Server --}}
                    <div x-show="restoreMode === 'existing'" x-cloak>
                        <label for="existing_filename" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                            Pilih Berkas Cadangan Server <span class="text-rose-500">*</span>
                        </label>
                        <select name="existing_filename" id="existing_filename" x-model="selectedExistingFile"
                                class="w-full text-xs rounded-lg border border-line bg-surface py-2 px-3 text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary font-mono">
                            <option value="">-- Pilih Berkas Cadangan --</option>
                            @foreach ($backups as $b)
                                <option value="{{ $b['filename'] }}">{{ $b['filename'] }} ({{ $b['size'] }} - {{ $b['created_at'] }})</option>
                            @endforeach
                        </select>
                        <p class="text-[0.7rem] text-slate-400 mt-1">Berkas tersimpan di direktori cadangan server CBT.</p>
                    </div>

                    {{-- Opsi B: Upload Berkas Baru --}}
                    <div x-show="restoreMode === 'upload'" x-cloak>
                        <label for="backup_file" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                            Pilih Berkas Komputer (.sql atau .zip) <span class="text-rose-500">*</span>
                        </label>
                        <input id="backup_file" type="file" name="backup_file" accept=".sql,.zip,.gz,.txt"
                               class="w-full text-xs rounded-lg border border-line bg-surface file:mr-3 file:py-2 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 text-ink-strong">
                        <p class="text-[0.7rem] text-slate-400 mt-1">Maksimal ukuran file: 100 MB (.sql atau .sql.zip).</p>
                    </div>

                    {{-- Konfirmasi Ketik Kata RESTORE --}}
                    <div class="pt-2 border-t border-line">
                        <label for="confirm_restore" class="text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5 block">
                            Konfirmasi Keamanan: Ketik kata <span class="font-mono font-bold text-rose-600 dark:text-rose-400">RESTORE</span> di bawah ini <span class="text-rose-500">*</span>
                        </label>
                        <input id="confirm_restore" type="text" name="confirm_restore" x-model="confirmKeyword"
                               @input="confirmKeyword = $event.target.value.toUpperCase()"
                               required placeholder="Ketik: RESTORE"
                               class="w-full text-xs font-mono font-bold tracking-wider rounded-lg border border-line bg-surface px-3 py-2 text-ink-strong shadow-xs transition focus:border-rose-500 focus:outline-none focus:ring-1 focus:ring-rose-500">
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-between border-t border-line bg-slate-50/60 dark:bg-slate-850/60 px-5 py-3.5">
                    <button type="button" @click="restoreModalOpen = false"
                            class="px-3.5 py-1.5 text-xs font-semibold rounded-lg border border-line bg-surface text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Batal
                    </button>
                    <button type="submit"
                            :disabled="confirmKeyword !== 'RESTORE' || isRestoring || (restoreMode === 'existing' && !selectedExistingFile)"
                            class="inline-flex items-center gap-2 px-4 py-1.5 text-xs font-bold rounded-lg bg-rose-600 text-white shadow-xs hover:bg-rose-700 transition focus:outline-none focus:ring-1 focus:ring-rose-500 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="bi" :class="isRestoring ? 'bi-arrow-repeat animate-spin' : 'bi-arrow-counterclockwise'"></i>
                        <span x-text="isRestoring ? 'Sedang Memulihkan Database…' : 'Mulai Pemulihan Database'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function backupManager(config) {
    return {
        restoreModalOpen: false,
        restoreMode: 'existing', // 'existing' | 'upload'
        selectedExistingFile: '',
        confirmKeyword: '',
        isBackingUp: false,
        isRestoring: false,

        openRestoreModal() {
            this.restoreModalOpen = true;
            this.confirmKeyword = '';
            this.isRestoring = false;
        },

        restoreFromExisting(filename) {
            this.restoreMode = 'existing';
            this.selectedExistingFile = filename;
            this.openRestoreModal();
        },

        confirmDelete(event, filename) {
            Swal.fire({
                title: 'Hapus Berkas Cadangan?',
                html: `Apakah Anda yakin ingin menghapus berkas <br><code class="text-xs bg-slate-100 px-1 py-0.5 rounded font-mono">${filename}</code>?<br><small class="text-slate-400">Tindakan ini tidak dapat dibatalkan.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Hapus Berkas!',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    event.target.submit();
                }
            });
        }
    };
}
</script>
@endpush
