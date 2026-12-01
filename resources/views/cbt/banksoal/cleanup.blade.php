@extends('layouts.cbt_admin')

@section('title', 'Pembersihan File Media Bank Soal')
@section('page-title', 'Pembersihan File Media')
@section('page-icon', 'ri-delete-bin-fill')
@section('page-subtitle', 'Pindai dan bersihkan berkas gambar atau audio yatim yang sudah tidak terpakai dalam butir soal')

@section('content')
@php
    $orphanedList  = $orphanedFiles ?? [];
    $jumlahYatim   = count($orphanedList);
    $bytes         = $totalOrphanSize ?? 0;
    $kb            = round($bytes / 1024, 2);
    $mb            = round($bytes / (1024 * 1024), 2);
    $ukuranTampil  = $mb >= 1 ? "{$mb} MB" : "{$kb} KB";
    $jumlahAman    = $jumlahTerpakai ?? 0;
@endphp

<div class="fade-in-up space-y-5" x-data="cleanupManager({
    files: @js($orphanedList),
    deleteUrl: @js(route('cbt.question_banks.cleanup.do')),
    csrfToken: @js(csrf_token())
})">

    {{-- ── 1. Info Banner & Navigasi ───────────────────────────────────────────── --}}
    <x-admin::card padding="p-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-start sm:items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 text-xl">
                    <i class="ri ri-shield-flash-line" aria-hidden="true"></i>
                </div>
                <div>
                    <h5 class="text-sm font-bold text-ink-strong">Pembersihan Media Yatim (Orphaned Assets)</h5>
                    <p class="text-xs text-ink-muted mt-0.5 leading-relaxed">
                        Membuang berkas media yang tidak lagi ditautkan pada butir soal, opsi jawaban, kisi-kisi, atau jawaban siswa.
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <x-admin::button variant="ghost" size="sm" icon="ri-refresh-line" onclick="location.reload()">
                    Pindai Ulang
                </x-admin::button>
                <x-admin::button variant="secondary" size="sm" icon="ri-arrow-left-line" href="{{ route('cbt.admin.bank_soal') }}">
                    Kembali ke Bank Soal
                </x-admin::button>
            </div>
        </div>
    </x-admin::card>

    {{-- ── 2. Ringkasan Statistik (3 Kolom) ────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-admin::stat-card
            label="File Yatim (Tidak Terpakai)"
            :value="$jumlahYatim . ' berkas'"
            subtitle="Ditemukan di direktori penyimpanan media"
            icon="ri-file-close-line"
            tone="#d97706"
            soft="#fef3c7"
        />
        <x-admin::stat-card
            label="Ruang Disk Terbuang"
            :value="$ukuranTampil"
            subtitle="Dapat dihemat setelah pembersihan"
            icon="ri-pie-chart-fill"
            tone="#7c3aed"
            soft="#ede9fe"
        />
        <x-admin::stat-card
            label="Berkas Aktif Digunakan"
            :value="$jumlahAman . ' berkas'"
            subtitle="Terikat pada butir soal, kisi-kisi & jawaban siswa"
            icon="ri-checkbox-circle-fill"
            tone="#15803d"
            soft="#dcfce7"
        />
    </div>

    {{-- ── 3. Kartu Tabel Daftar Berkas ────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        {{-- Header Kartu & Aksi Massal --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-surface px-5 py-3.5">
            <div class="flex items-center gap-2">
                <i class="ri ri-folder-open-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                <h4 class="text-sm font-bold text-ink-strong">Daftar Berkas Media Yatim</h4>
                <x-admin::badge :variant="$jumlahYatim > 0 ? 'warning' : 'success'" size="xs">
                    {{ $jumlahYatim }} berkas
                </x-admin::badge>
            </div>

            @if($jumlahYatim > 0)
                <div class="flex flex-wrap items-center gap-2">
                    <x-admin::button
                        variant="danger"
                        size="sm"
                        icon="ri-delete-bin-fill"
                        @click="hapusTerpilih()"
                        x-bind:disabled="selectedPaths.length === 0 || isProcessing">
                        <span x-text="selectedPaths.length > 0 ? `Hapus Terpilih (${selectedPaths.length})` : 'Hapus Terpilih'"></span>
                    </x-admin::button>

                    <x-admin::button
                        variant="outline"
                        size="sm"
                        icon="ri-delete-bin-line"
                        class="border-rose-300 text-rose-700 hover:bg-rose-50 hover:text-rose-800 dark:border-rose-800/70 dark:text-rose-400 dark:hover:bg-rose-950/40"
                        @click="hapusSemua()"
                        x-bind:disabled="isProcessing"
                        title="Menghapus seluruh berkas yatim di server, termasuk yang tidak sedang tampil">
                        Hapus Semua
                    </x-admin::button>
                </div>
            @endif
        </div>

        {{-- Toolbar Filter & Pencarian --}}
        <div class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-5 py-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-ink-muted mr-1">
                        <i class="ri ri-filter-fill text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Filter
                    </span>
                    <select x-model="typeFilter"
                            aria-label="Filter jenis media"
                            class="h-[34px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink-strong outline-none transition cursor-pointer focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20">
                        <option value="all">Semua Jenis Media</option>
                        <option value="image">Gambar Saja</option>
                        <option value="audio">Audio Saja</option>
                    </select>

                    <button type="button"
                            x-show="searchQuery !== '' || typeFilter !== 'all'"
                            x-cloak
                            @click="resetFilters()"
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-ink-muted hover:bg-surface hover:text-ink-strong transition cursor-pointer">
                        <i class="ri ri-close-circle-line" aria-hidden="true"></i> Reset
                    </button>
                </div>

                <div class="relative w-full sm:w-64">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="text"
                           x-model="searchQuery"
                           placeholder="Cari nama atau path berkas..."
                           aria-label="Cari nama berkas"
                           class="w-full h-[34px] pl-8 pr-8 text-xs rounded-lg border border-line-strong bg-surface text-ink-strong placeholder:text-ink-muted outline-none transition focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20">
                    <button type="button"
                            x-show="searchQuery !== ''"
                            x-cloak
                            @click="searchQuery = ''"
                            aria-label="Bersihkan pencarian"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink-strong transition cursor-pointer">
                        <i class="ri ri-close-line text-[0.7rem]" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Tabel Berkas --}}
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">
                        <th class="w-12 px-4 py-3 text-center">
                            <input type="checkbox"
                                   @change="toggleSelectAll($event)"
                                   :checked="isAllSelected()"
                                   x-effect="$el.indeterminate = isIndeterminate()"
                                   aria-label="Pilih semua berkas yang cocok dengan filter"
                                   class="h-4 w-4 rounded border-line-strong accent-primary-600 focus:ring-primary-500 cursor-pointer">
                        </th>
                        <th class="w-14 px-2 py-3 text-center">No.</th>
                        <th class="w-24 px-3 py-3 text-center">Pratinjau</th>
                        <th class="px-4 py-3 text-left">
                            <button type="button" @click="setSort('name')" class="inline-flex items-center gap-1 font-semibold uppercase tracking-wider text-slate-500 transition hover:text-ink-strong dark:text-slate-400 cursor-pointer">
                                Nama Berkas &amp; Jalur
                                <i class="ri text-[0.7rem]" :class="sortIcon('name')" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th class="w-24 px-3 py-3 text-center">Jenis</th>
                        <th class="w-28 px-4 py-3 text-left">
                            <button type="button" @click="setSort('size')" class="inline-flex items-center gap-1 font-semibold uppercase tracking-wider text-slate-500 transition hover:text-ink-strong dark:text-slate-400 cursor-pointer">
                                Ukuran
                                <i class="ri text-[0.7rem]" :class="sortIcon('size')" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th class="w-40 px-4 py-3 text-left">
                            <button type="button" @click="setSort('modified')" class="inline-flex items-center gap-1 font-semibold uppercase tracking-wider text-slate-500 transition hover:text-ink-strong dark:text-slate-400 cursor-pointer">
                                Waktu Modifikasi
                                <i class="ri text-[0.7rem]" :class="sortIcon('modified')" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th class="w-24 px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="(f, idx) in pagedFiles" :key="f.path">
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            {{-- Checkbox --}}
                            <td class="px-4 py-2.5 text-center">
                                <input type="checkbox"
                                       :value="f.path"
                                       x-model="selectedPaths"
                                       :aria-label="'Pilih ' + fileName(f.path)"
                                       class="h-4 w-4 rounded border-line-strong accent-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>

                            {{-- Nomor --}}
                            <td class="px-2 py-2.5 text-center font-mono text-ink-muted" x-text="(currentPage - 1) * perPage + idx + 1"></td>

                            {{-- Pratinjau Thumbnail --}}
                            <td class="px-3 py-2.5 text-center">
                                <template x-if="isAudio(f.path)">
                                    <button type="button"
                                            @click="previewMedia(f)"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-line-strong bg-surface-muted text-primary-600 dark:text-primary-400 hover:border-primary-500 hover:bg-primary-500/10 transition shadow-xs cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            title="Putar Audio">
                                        <i class="ri ri-volume-up-fill text-base" aria-hidden="true"></i>
                                    </button>
                                </template>
                                <template x-if="!isAudio(f.path)">
                                    <button type="button"
                                            @click="previewMedia(f)"
                                            class="inline-block p-0.5 rounded-lg border border-line-strong bg-surface hover:border-primary-500 transition shadow-xs overflow-hidden cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            title="Klik untuk memperbesar gambar">
                                        <img :src="f.url" class="h-8 w-12 object-cover rounded-md block" alt="Pratinjau gambar" loading="lazy">
                                    </button>
                                </template>
                            </td>

                            {{-- Nama & Path File --}}
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="font-semibold text-ink-strong truncate max-w-xs sm:max-w-md" :title="f.path" x-text="fileName(f.path)"></div>
                                        <div class="font-mono text-[0.7rem] text-ink-muted truncate max-w-xs sm:max-w-md" :title="f.path" x-text="f.path"></div>
                                    </div>
                                    <button type="button"
                                            @click="copyPath(f.path)"
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-ink-muted hover:bg-surface-muted hover:text-primary-600 dark:hover:text-primary-400 transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            :title="copiedPath === f.path ? 'Tersalin!' : 'Salin Path'">
                                        <i class="ri text-xs" :class="copiedPath === f.path ? 'ri-check-line text-emerald-600 dark:text-emerald-400' : 'ri-clipboard-line'" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>

                            {{-- Jenis Media --}}
                            <td class="px-3 py-2.5 text-center">
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.68rem] font-semibold ring-1 ring-inset"
                                      :class="isAudio(f.path)
                                        ? 'bg-info-500/15 text-sky-700 ring-info-500/25 dark:text-info-500'
                                        : 'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400'">
                                    <i class="ri" :class="isAudio(f.path) ? 'ri-music-2-line' : 'ri-image-line'" aria-hidden="true"></i>
                                    <span x-text="isAudio(f.path) ? 'Audio' : 'Gambar'"></span>
                                </span>
                            </td>

                            {{-- Ukuran --}}
                            <td class="px-4 py-2.5 font-mono font-medium text-ink-strong whitespace-nowrap" x-text="formatBytes(f.size)"></td>

                            {{-- Waktu Modifikasi --}}
                            <td class="px-4 py-2.5 text-ink-muted whitespace-nowrap" x-text="f.last_modified"></td>

                            {{-- Aksi Satuan --}}
                            <td class="px-4 py-2.5 text-center">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <button type="button"
                                            @click="previewMedia(f)"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink-muted hover:text-primary-600 hover:border-primary-400 hover:bg-primary-500/10 transition shadow-xs cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            title="Pratinjau Berkas">
                                        <i class="ri ri-eye-line text-xs" aria-hidden="true"></i>
                                    </button>
                                    <button type="button"
                                            @click="hapusSatu(f.path)"
                                            :disabled="isProcessing"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink-muted hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                                            title="Hapus Berkas Ini">
                                        <i class="ri ri-delete-bin-line text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>

                    {{-- Empty State --}}
                    <tr x-show="filteredFiles.length === 0" x-cloak>
                        <td colspan="8" class="py-12 px-4 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <template x-if="files.length === 0">
                                    <div class="flex flex-col items-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-2xl mb-2.5">
                                            <i class="ri ri-shield-check-line" aria-hidden="true"></i>
                                        </span>
                                        <div class="text-sm font-bold text-ink-strong mb-0.5">Direktori Bersih!</div>
                                        <p class="text-xs text-ink-muted max-w-sm mb-0">
                                            Semua berkas media pada direktori soal saat ini terikat aktif dalam butir soal dan kisi-kisi.
                                        </p>
                                    </div>
                                </template>
                                <template x-if="files.length > 0">
                                    <div class="flex flex-col items-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-500/10 text-ink-muted text-2xl mb-2.5">
                                            <i class="ri ri-search-line" aria-hidden="true"></i>
                                        </span>
                                        <div class="text-sm font-bold text-ink-strong mb-0.5">Tidak Ada Berkas yang Cocok</div>
                                        <p class="text-xs text-ink-muted max-w-sm mb-3">
                                            Coba ubah kata kunci pencarian atau filter jenis media Anda.
                                        </p>
                                        <x-admin::button variant="secondary" size="xs" icon="ri-arrow-go-back-line" @click="resetFilters()">
                                            Reset Filter
                                        </x-admin::button>
                                    </div>
                                </template>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Footer Info & Pagination --}}
        <div class="px-5 py-3 border-t border-line bg-slate-50/60 dark:bg-slate-850/60 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
            <div>
                Menampilkan <strong class="text-ink-strong" x-text="rangeStart"></strong>–<strong class="text-ink-strong" x-text="rangeEnd"></strong>
                dari <strong class="text-ink-strong" x-text="filteredFiles.length"></strong> berkas
                <span x-show="filteredFiles.length !== files.length" x-cloak>
                    (tersaring dari <strong class="text-ink-strong" x-text="files.length"></strong> yatim)
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                <div class="flex items-center gap-1.5" x-show="pageCount > 1" x-cloak>
                    <button type="button"
                            @click="goPage(currentPage - 1)"
                            :disabled="currentPage <= 1"
                            aria-label="Halaman sebelumnya"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink-muted transition hover:border-primary-400 hover:text-ink-strong cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="ri ri-arrow-left-s-line" aria-hidden="true"></i>
                    </button>
                    <span class="px-1 font-semibold text-ink-strong whitespace-nowrap" x-text="`${currentPage} / ${pageCount}`"></span>
                    <button type="button"
                            @click="goPage(currentPage + 1)"
                            :disabled="currentPage >= pageCount"
                            aria-label="Halaman berikutnya"
                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line-strong bg-surface text-ink-muted transition hover:border-primary-400 hover:text-ink-strong cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="ri ri-arrow-right-s-line" aria-hidden="true"></i>
                    </button>
                </div>
                <label class="flex items-center gap-1.5 whitespace-nowrap" x-show="filteredFiles.length > 10">
                    <span>Per halaman</span>
                    <select x-model.number="perPage"
                            aria-label="Jumlah berkas per halaman"
                            class="h-7 rounded-lg border border-line-strong bg-surface px-1.5 text-xs font-medium text-ink-strong outline-none transition cursor-pointer focus:border-primary-500">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </label>
                <div x-show="selectedPaths.length > 0" x-cloak class="flex items-center gap-3">
                    <span class="text-primary-600 dark:text-primary-400 font-semibold">
                        <span x-text="selectedPaths.length"></span> berkas dipilih
                    </span>
                    <button type="button" @click="selectedPaths = []" class="text-ink-muted hover:text-ink-strong underline cursor-pointer">
                        Batalkan pilihan
                    </button>
                </div>
            </div>
        </div>
    </x-admin::card>

    {{-- ── 4. Modal Pratinjau Media (Menggunakan komponen standar x-admin::modal) ── --}}
    <x-admin::modal id="previewMediaModal" title="Pratinjau Berkas Media" header-icon="ri-eye-fill" size="modal-lg" open="previewModalOpen" dismiss="closePreview()">
        <x-slot:body>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-surface-muted px-3.5 py-2 text-xs">
                <div class="flex items-center gap-2 min-w-0">
                    <i class="ri text-primary-600 dark:text-primary-400 shrink-0" :class="previewIsAudio ? 'ri-music-2-line' : 'ri-image-line'" aria-hidden="true"></i>
                    <span class="font-mono font-semibold text-ink-strong truncate" :title="previewPath" x-text="previewPath"></span>
                </div>
                <span class="font-mono text-ink-muted shrink-0" x-text="formatBytes(previewSize)"></span>
            </div>

            <div class="flex flex-col items-center justify-center min-h-[220px] rounded-xl border border-dashed border-line bg-slate-50/60 dark:bg-slate-850/40 p-4">
                <template x-if="!previewIsAudio && previewUrl">
                    <img :src="previewUrl" class="max-h-[65vh] max-w-full rounded-xl object-contain border border-line shadow-xs" alt="Pratinjau Gambar">
                </template>

                <template x-if="previewIsAudio && previewUrl">
                    <div class="w-full max-w-md p-5 rounded-xl border border-line bg-surface text-center shadow-xs">
                        <i class="ri ri-voiceprint-line text-4xl text-primary-600 dark:text-primary-400 mb-3 block" aria-hidden="true"></i>
                        <audio controls class="w-full" :src="previewUrl">
                            Browser Anda tidak mendukung audio player.
                        </audio>
                    </div>
                </template>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="closePreview()">Tutup</x-admin::button>
            <a :href="previewUrl" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1 no-underline">
                <i class="ri ri-share-box-line" aria-hidden="true"></i> Buka di Tab Baru
            </a>
        </x-slot:footer>
    </x-admin::modal>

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
        typeFilter: 'all',
        sortKey: 'name',
        sortDir: 1,
        perPage: 25,
        currentPage: 1,
        isProcessing: false,
        copiedPath: null,

        previewModalOpen: false,
        previewUrl: '',
        previewPath: '',
        previewSize: 0,
        previewIsAudio: false,

        init() {
            this.$watch('searchQuery', () => { this.currentPage = 1; });
            this.$watch('typeFilter', () => { this.currentPage = 1; });
            this.$watch('perPage', () => { this.currentPage = 1; });
            this.$effect(() => {
                if (this.currentPage > this.pageCount) this.currentPage = this.pageCount;
            });
        },

        isAudio(path) {
            // Folder audio menentukan jenisnya: berkas berekstensi apa pun yang tersesat
            // di cbt/audio tetap harus diputar, bukan dirender sebagai gambar rusak.
            const p = String(path || '');
            return /(^|\/)cbt\/audio\//i.test(p) || /\.(mp3|wav|ogg|m4a|aac|weba|webm|flac)$/i.test(p);
        },

        fileName(path) {
            return String(path || '').split('/').pop() || path;
        },

        formatBytes(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        get filteredFiles() {
            const q = this.searchQuery.trim().toLowerCase();
            const list = this.files.filter(f => {
                const matchSearch = q === '' || f.path.toLowerCase().includes(q);
                const isAud = this.isAudio(f.path);
                const matchType = this.typeFilter === 'all'
                    || (this.typeFilter === 'audio' && isAud)
                    || (this.typeFilter === 'image' && !isAud);

                return matchSearch && matchType;
            });

            const key = this.sortKey;
            const arah = this.sortDir;
            const nilai = f => key === 'size' ? f.size
                : key === 'modified' ? f.last_modified
                : this.fileName(f.path).toLowerCase();

            return list.sort((a, b) => {
                const va = nilai(a);
                const vb = nilai(b);
                if (va < vb) return -1 * arah;
                if (va > vb) return 1 * arah;
                return 0;
            });
        },

        get pageCount() {
            return Math.max(1, Math.ceil(this.filteredFiles.length / this.perPage));
        },

        get pagedFiles() {
            const mulai = (this.currentPage - 1) * this.perPage;
            return this.filteredFiles.slice(mulai, mulai + this.perPage);
        },

        get rangeStart() {
            return this.filteredFiles.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        },

        get rangeEnd() {
            return Math.min(this.currentPage * this.perPage, this.filteredFiles.length);
        },

        setSort(key) {
            if (this.sortKey === key) {
                this.sortDir *= -1;
            } else {
                this.sortKey = key;
                this.sortDir = key === 'modified' ? -1 : 1;
            }
        },

        sortIcon(key) {
            if (this.sortKey !== key) return 'ri-arrow-up-down-line text-ink-muted/60';
            return this.sortDir === 1
                ? 'ri-arrow-up-line text-primary-600 dark:text-primary-400'
                : 'ri-arrow-down-line text-primary-600 dark:text-primary-400';
        },

        goPage(n) {
            this.currentPage = Math.min(Math.max(1, n), this.pageCount);
        },

        resetFilters() {
            this.searchQuery = '';
            this.typeFilter = 'all';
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
            const markCopied = () => {
                this.copiedPath = path;
                setTimeout(() => {
                    if (this.copiedPath === path) this.copiedPath = null;
                }, 1500);
                if (typeof window.cbtToast === 'function') {
                    window.cbtToast('info', 'Path berkas berhasil disalin ke clipboard.');
                }
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(path).then(markCopied).catch(() => this.fallbackCopy(path, markCopied));
            } else {
                this.fallbackCopy(path, markCopied);
            }
        },

        fallbackCopy(text, onDone) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                onDone();
            } finally {
                document.body.removeChild(ta);
            }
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
            this.previewPath = '';
            this.previewIsAudio = false;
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

        // Server membatasi satu permintaan hapus (MAKS_HAPUS); daftar yatim bisa
        // melebihi itu, jadi kirim bertahap dan gabungkan hasilnya.
        async kirimHapus(paths) {
            const MAKS = 500;
            let terhapus = 0;
            let ditolak = [];
            let gagal = null;

            for (let i = 0; i < paths.length; i += MAKS) {
                try {
                    const r = await fetch(this.deleteUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ paths: paths.slice(i, i + MAKS) })
                    });
                    const data = await r.json().catch(() => ({}));

                    if (!r.ok || !data.success) {
                        gagal = data.message
                            || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                            || 'Permintaan ditolak server.';
                        break;
                    }

                    terhapus += data.terhapus || 0;
                    ditolak = ditolak.concat(data.ditolak || []);
                } catch (e) {
                    gagal = 'Gagal berkomunikasi dengan server.';
                    break;
                }
            }

            return { terhapus, ditolak, gagal };
        },

        eksekusiHapus(paths, label) {
            Swal.fire({
                title: `Hapus ${label}?`,
                html: `Anda akan menghapus berkas media secara permanen dari server.<br><small class="text-slate-500">Berkas yang sedang aktif dipakai soal di database tidak akan ikut terhapus.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="ri ri-delete-bin-fill me-1"></i> Ya, Hapus Sekarang',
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

                this.kirimHapus(paths).then(({ terhapus, ditolak, gagal }) => {
                    this.isProcessing = false;

                    if (gagal && terhapus === 0 && ditolak.length === 0) {
                        Swal.fire('Gagal', gagal, 'error');
                        return;
                    }

                    const sebagian = ditolak.length > 0 || gagal !== null;
                    let text = gagal
                        ? `${terhapus} berkas sempat terhapus sebelum permintaan gagal.`
                        : ditolak.length > 0
                            ? `${terhapus} berkas terhapus, ${ditolak.length} berkas ditolak karena masih terpakai atau tidak dikenal.`
                            : `Berhasil menghapus ${terhapus} file media tidak terpakai.`;
                    if (gagal) text += ` ${gagal}`;

                    Swal.fire({
                        icon: sebagian ? 'warning' : 'success',
                        title: sebagian ? 'Sebagian Dihapus' : 'Pembersihan Selesai',
                        text: text,
                        timer: sebagian ? 0 : 2000,
                        showConfirmButton: sebagian
                    }).then(() => location.reload());
                });
            });
        }
    };
}
</script>
@endpush
