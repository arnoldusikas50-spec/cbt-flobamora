@extends('layouts.cbt_admin')

@section('title', 'Pembersihan File Media Bank Soal')
@section('page-title', 'Pembersihan File Media')
@section('page-icon', 'bi-trash3-fill')
@section('page-subtitle', 'Pindai dan bersihkan berkas gambar atau audio yatim yang sudah tidak terpakai dalam butir soal')

@section('content')
<div x-data="cleanupManager({
    files: @js($orphanedFiles ?? []),
    deleteUrl: @js(route('cbt.question_banks.cleanup.do')),
    csrfToken: @js(csrf_token())
})" class="space-y-5">

    {{-- ── Quick Header / Info Box ─────────────────────────────────────────────── --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl border border-line bg-surface shadow-xs">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 text-xl shrink-0">
                <i class="bi bi-shield-exclamation"></i>
            </div>
            <div>
                <h5 class="text-sm font-bold text-default">Pembersihan Media Yatim (Orphaned Assets)</h5>
                <p class="text-xs text-slate-400 mt-0.5">Membuang berkas media yang tidak lagi ditautkan pada butir soal, opsi jawaban, atau kartu soal.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.admin.bank_soal') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-line bg-surface hover:bg-slate-50 dark:hover:bg-slate-800 text-default transition shadow-xs">
                <i class="bi bi-arrow-left"></i> Kembali ke Bank Soal
            </a>
        </div>
    </div>

    {{-- ── Summary Stat Cards (3 Kolom) ───────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        {{-- Card 1: File Yatim --}}
        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">File Yatim (Tidak Terpakai)</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 text-base">
                    <i class="bi bi-file-earmark-x"></i>
                </span>
            </div>
            <div class="text-xl font-bold text-default font-heading tracking-tight">
                {{ count($orphanedFiles ?? []) }} <span class="text-xs font-normal text-slate-400">berkas</span>
            </div>
            <p class="text-[0.7rem] text-slate-400 mt-1">Ditemukan di direktori penyimpanan media</p>
        </div>

        {{-- Card 2: Total Ukuran --}}
        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Ruang Disk Terbuang</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary/10 text-primary text-base">
                    <i class="bi bi-pie-chart-fill"></i>
                </span>
            </div>
            <div class="text-xl font-bold text-default font-heading tracking-tight">
                @php
                    $bytes = $totalOrphanSize ?? 0;
                    $kb = round($bytes / 1024, 2);
                    $mb = round($bytes / (1024 * 1024), 2);
                    $ukuranTampil = $mb >= 1 ? "{$mb} MB" : "{$kb} KB";
                @endphp
                {{ $ukuranTampil }}
            </div>
            <p class="text-[0.7rem] text-slate-400 mt-1">Dapat dihemat setelah pembersihan</p>
        </div>

        {{-- Card 3: Berkas Aktif --}}
        <div class="rounded-2xl border border-line bg-surface p-4 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-2">
                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Berkas Aktif Digunakan</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-base">
                    <i class="bi bi-check-circle-fill"></i>
                </span>
            </div>
            <div class="text-xl font-bold text-default font-heading tracking-tight">
                {{ $jumlahTerpakai ?? 0 }} <span class="text-xs font-normal text-slate-400">berkas aman</span>
            </div>
            <p class="text-[0.7rem] text-emerald-600 dark:text-emerald-400 mt-1">Terikat aktif pada butir soal di database</p>
        </div>
    </div>

    {{-- ── Main Table Card with Alpine Controls ────────────────────────────────── --}}
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-xs">
        {{-- Card Header & Filter Toolbar --}}
        <div class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                {{-- Left: Bulk Actions --}}
                <div class="flex items-center gap-2 flex-wrap">
                    @if(count($orphanedFiles ?? []) > 0)
                        {{-- Tombol Hapus Terpilih --}}
                        <button type="button" @click="hapusTerpilih()"
                                :disabled="selectedPaths.length === 0 || isProcessing"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold rounded-lg bg-rose-600 hover:bg-rose-700 text-white transition shadow-xs disabled:opacity-50 disabled:cursor-not-allowed">
                            <i class="bi bi-trash-fill"></i>
                            <span x-text="selectedPaths.length > 0 ? `Hapus Terpilih (${selectedPaths.length})` : 'Hapus Terpilih'"></span>
                        </button>

                        {{-- Tombol Hapus Semua --}}
                        <button type="button" @click="hapusSemua()"
                                :disabled="isProcessing"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-rose-300 dark:border-rose-900/50 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-950/50 transition shadow-xs disabled:opacity-50">
                            <i class="bi bi-trash3"></i>
                            <span>Hapus Semua File Yatim</span>
                        </button>
                    @endif
                </div>

                {{-- Right: Search & Media Filter --}}
                <div class="flex items-center gap-2 flex-wrap">
                    {{-- Tipe Media Filter --}}
                    <select x-model="typeFilter"
                            class="h-[34px] text-xs rounded-lg border border-line bg-surface text-default px-2.5 outline-none focus:border-primary focus:ring-1 focus:ring-primary transition cursor-pointer">
                        <option value="all">Semua Jenis Media</option>
                        <option value="image">Gambar Saja</option>
                        <option value="audio">Audio Saja</option>
                    </select>

                    {{-- Search Input --}}
                    <div class="relative w-56">
                        <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                        <input type="text" x-model="searchQuery"
                               placeholder="Cari nama berkas..."
                               class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-line bg-surface text-default focus:border-primary focus:ring-1 focus:ring-primary outline-none transition">
                    </div>
                </div>
            </div>
        </div>

        {{-- Table Content --}}
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-slate-50/80 dark:bg-slate-850/80 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="w-12 px-4 py-3 text-center">
                            <input type="checkbox"
                                   @change="toggleSelectAll($event)"
                                   :checked="isAllSelected()"
                                   :indeterminate="isIndeterminate()"
                                   class="h-4 w-4 rounded border-line text-primary focus:ring-primary cursor-pointer">
                        </th>
                        <th class="w-14 px-2 py-3 text-center">No.</th>
                        <th class="w-20 px-3 py-3 text-center">Pratinjau</th>
                        <th class="px-4 py-3 text-left">Nama Berkas &amp; Jalur Penyimpanan</th>
                        <th class="w-28 px-4 py-3 text-left">Ukuran</th>
                        <th class="w-40 px-4 py-3 text-left">Waktu Modifikasi</th>
                        <th class="w-24 px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="(f, idx) in filteredFiles" :key="f.path">
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                            {{-- Checkbox --}}
                            <td class="px-4 py-2.5 text-center">
                                <input type="checkbox" :value="f.path" x-model="selectedPaths"
                                       class="h-4 w-4 rounded border-line text-primary focus:ring-primary cursor-pointer">
                            </td>

                            {{-- Nomor --}}
                            <td class="px-2 py-2.5 text-center text-slate-400 font-mono" x-text="idx + 1"></td>

                            {{-- Pratinjau Thumbnail --}}
                            <td class="px-3 py-2.5 text-center">
                                <template x-if="isAudio(f.path)">
                                    <button type="button" @click="previewMedia(f)"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:text-primary transition shadow-xs"
                                            title="Putar Audio">
                                        <i class="bi bi-volume-up-fill text-base"></i>
                                    </button>
                                </template>
                                <template x-if="!isAudio(f.path)">
                                    <button type="button" @click="previewMedia(f)"
                                            class="inline-block p-1 rounded-lg border border-line bg-surface hover:border-primary transition shadow-xs overflow-hidden"
                                            title="Klik untuk melihat gambar besar">
                                        <img :src="f.url" class="h-8 w-12 object-cover rounded" alt="Thumb" loading="lazy">
                                    </button>
                                </template>
                            </td>

                            {{-- Path File --}}
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-default font-semibold text-xs truncate max-w-md block" :title="f.path" x-text="f.path"></span>
                                    <button type="button" @click="copyPath(f.path)"
                                            class="text-slate-400 hover:text-primary transition shrink-0" title="Salin Path">
                                        <i class="bi bi-clipboard text-xs"></i>
                                    </button>
                                </div>
                            </td>

                            {{-- Ukuran --}}
                            <td class="px-4 py-2.5 font-mono text-default text-xs" x-text="formatBytes(f.size)"></td>

                            {{-- Waktu Modifikasi --}}
                            <td class="px-4 py-2.5 text-slate-400 text-xs" x-text="f.last_modified"></td>

                            {{-- Aksi Satuan --}}
                            <td class="px-4 py-2.5 text-center">
                                <button type="button" @click="hapusSatu(f.path)"
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-surface text-slate-400 hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/20 transition shadow-xs"
                                        title="Hapus Berkas Ini">
                                    <i class="bi bi-trash text-xs"></i>
                                </button>
                            </td>
                        </tr>
                    </template>

                    {{-- Empty State jika filtered list kosong --}}
                    <tr x-show="filteredFiles.length === 0" x-cloak>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <div class="flex flex-col items-center justify-center">
                                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 dark:text-emerald-400 text-2xl mb-2">
                                    <i class="bi bi-shield-check"></i>
                                </span>
                                <div class="text-sm font-bold text-default mb-0.5" x-text="searchQuery ? 'Tidak Ada Berkas yang Cocok' : 'Direktori Bersih!'"></div>
                                <p class="text-xs text-slate-400 max-w-sm mb-0"
                                   x-text="searchQuery ? 'Coba ubah kata kunci pencarian Anda.' : 'Semua berkas media pada direktori soal saat ini terikat aktif dalam butir soal.'"></p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Footer Info --}}
        <div class="px-4 py-3 border-t border-line bg-slate-50/60 dark:bg-slate-850/60 flex items-center justify-between text-xs text-slate-400">
            <div>
                Menampilkan <strong class="text-default" x-text="filteredFiles.length"></strong> dari <strong class="text-default" x-text="files.length"></strong> berkas
            </div>
            <div x-show="selectedPaths.length > 0" x-cloak class="text-primary font-semibold">
                <span x-text="selectedPaths.length"></span> berkas dipilih
            </div>
        </div>
    </div>

    {{-- ── Modal Preview Media (Gambar / Audio) ─────────────────────────────────── --}}
    <div x-show="previewModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm"
         @keydown.escape.window="closePreview()">

        <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl transition-all"
             @click.outside="closePreview()">

            <div class="flex items-center justify-between border-b border-line px-5 py-3.5 bg-slate-50/80 dark:bg-slate-850/80">
                <div class="flex items-center gap-2">
                    <i class="bi" :class="previewIsAudio ? 'bi-music-note-beamed text-primary' : 'bi-image text-primary'"></i>
                    <h5 class="text-xs font-bold text-default truncate max-w-md" x-text="previewPath"></h5>
                </div>
                <button type="button" @click="closePreview()"
                        class="h-7 w-7 inline-flex items-center justify-center rounded-lg text-slate-400 hover:text-default hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <div class="p-6 flex flex-col items-center justify-center min-h-[200px]">
                {{-- Preview Gambar --}}
                <template x-if="!previewIsAudio && previewUrl">
                    <img :src="previewUrl" class="max-h-[70vh] max-w-full rounded-xl object-contain border border-line shadow-xs" alt="Preview Gambar">
                </template>

                {{-- Preview Audio Player --}}
                <template x-if="previewIsAudio && previewUrl">
                    <div class="w-full max-w-md p-4 rounded-xl border border-line bg-slate-50 dark:bg-slate-850 text-center">
                        <i class="bi bi-soundwave text-4xl text-primary mb-2 block"></i>
                        <audio controls class="w-full mt-2" :src="previewUrl">
                            Browser Anda tidak mendukung audio player.
                        </audio>
                    </div>
                </template>

                <div class="mt-4 flex items-center justify-between w-full text-xs text-slate-400 pt-3 border-t border-line">
                    <span x-text="'Ukuran: ' + formatBytes(previewSize)"></span>
                    <a :href="previewUrl" target="_blank" class="text-primary hover:underline font-semibold flex items-center gap-1">
                        Buka di Tab Baru <i class="bi bi-box-arrow-up-right text-[0.65rem]"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function cleanupManager(config) {
    return {
        files: config.files,
        deleteUrl: config.deleteUrl,
        csrfToken: config.csrfToken,

        selectedPaths: [],
        searchQuery: '',
        typeFilter: 'all', // 'all' | 'image' | 'audio'
        isProcessing: false,

        // Modal Preview State
        previewModalOpen: false,
        previewUrl: '',
        previewPath: '',
        previewSize: 0,
        previewIsAudio: false,

        isAudio(path) {
            return /\.(mp3|wav|ogg|m4a|aac|weba|webm|flac)$/i.test(path);
        },

        formatBytes(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        get filteredFiles() {
            return this.files.filter(f => {
                const matchSearch = this.searchQuery === '' || f.path.toLowerCase().includes(this.searchQuery.toLowerCase());
                const isAud = this.isAudio(f.path);
                const matchType = this.typeFilter === 'all'
                    || (this.typeFilter === 'audio' && isAud)
                    || (this.typeFilter === 'image' && !isAud);

                return matchSearch && matchType;
            });
        },

        isAllSelected() {
            const current = this.filteredFiles;
            return current.length > 0 && current.every(f => this.selectedPaths.includes(f.path));
        },

        isIndeterminate() {
            const current = this.filteredFiles;
            const count = current.filter(f => this.selectedPaths.includes(f.path)).length;
            return count > 0 && count < current.length;
        },

        toggleSelectAll(event) {
            const checked = event.target.checked;
            const currentPaths = this.filteredFiles.map(f => f.path);
            if (checked) {
                this.selectedPaths = Array.from(new Set([...this.selectedPaths, ...currentPaths]));
            } else {
                this.selectedPaths = this.selectedPaths.filter(p => !currentPaths.includes(p));
            }
        },

        copyPath(path) {
            navigator.clipboard.writeText(path).then(() => {
                cbtToast('info', 'Path berkas berhasil disalin ke clipboard.');
            });
        },

        previewMedia(file) {
            this.previewPath = file.path;
            this.previewUrl = file.url;
            this.previewSize = file.size;
            this.previewIsAudio = this.isAudio(file.path);
            this.previewModalOpen = true;
        },

        closePreview() {
            this.previewModalOpen = false;
            this.previewUrl = '';
        },

        hapusSatu(path) {
            this.eksekusiHapus([path], '1 Berkas Media');
        },

        hapusTerpilih() {
            if (this.selectedPaths.length === 0) return;
            this.eksekusiHapus(this.selectedPaths, `${this.selectedPaths.length} Berkas Media Terpilih`);
        },

        hapusSemua() {
            const allPaths = this.files.map(f => f.path);
            if (allPaths.length === 0) return;
            this.eksekusiHapus(allPaths, `Semua (${allPaths.length}) Berkas Media Yatim`);
        },

        eksekusiHapus(paths, label) {
            Swal.fire({
                title: `Hapus ${label}?`,
                html: `Anda akan menghapus berkas media secara permanen dari server.<br><small class="text-slate-400">Berkas yang sedang aktif dipakai soal di database tidak akan ikut terhapus.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="bi bi-trash-fill me-1"></i> Ya, Hapus Sekarang',
                cancelButtonText: 'Batal'
            }).then(result => {
                if (!result.isConfirmed) return;

                this.isProcessing = true;
                Swal.fire({
                    title: 'Membersihkan File...',
                    text: 'Mohon tunggu, server sedang memindai dan menghapus berkas.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                fetch(this.deleteUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ paths: paths })
                })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    this.isProcessing = false;

                    if (!ok || !data.success) {
                        const pesan = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal menghapus file.');
                        Swal.fire('Gagal', pesan, 'error');
                        return;
                    }

                    const sebagian = (data.ditolak || []).length > 0;
                    Swal.fire({
                        icon: sebagian ? 'warning' : 'success',
                        title: sebagian ? 'Sebagian Dihapus' : 'Pembersihan Selesai',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => location.reload());
                })
                .catch(() => {
                    this.isProcessing = false;
                    Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error');
                });
            });
        }
    };
}
</script>
@endpush
