@extends('layouts.cbt_admin')

@php
    $kategoriLabel = \App\Support\SurveiDimensi::labelKategori($bank->kategori_bank);
    $isSulingjar = $bank->kategori_bank === 'sulingjar';
    $preloadedItems = $questions->map(function ($q) {
        return [
            'id' => (int) $q->id,
            'number' => (int) $q->number,
            'tipe_survei' => $q->question_type?->value ?? 'likert',
            'content' => (string) ($q->content ?? ''),
            'dimensi_survei' => (string) ($q->dimensi_survei ?? ''),
            'arah_pernyataan' => (string) ($q->arah_pernyataan ?? 'positif'),
            'opsi_survei' => $q->opsiSurveiNormal(),
        ];
    })->values();
@endphp

@section('title')Editor {{ $isSulingjar ? 'Sulingjar' : 'Survei Karakter' }} — {{ $bank->code }}@endsection
@section('page-title')Editor {{ $isSulingjar ? 'Survei Lingkungan Belajar (Sulingjar)' : 'Survei Karakter' }}@endsection
@section('page-icon', 'ri-survey-line')
@section('page-subtitle'){{ $bank->labelTampil() }} &bull; {{ $kategoriLabel }} &bull; Pernyataan reflektif tanpa kunci benar/salah@endsection

@push('styles')
<style>
    .survei-scroll::-webkit-scrollbar { width: 6px; height: 6px; }
    .survei-scroll::-webkit-scrollbar-track { background: transparent; }
    .survei-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    .survei-scroll::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    .survei-no-spinner::-webkit-outer-spin-button,
    .survei-no-spinner::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .survei-no-spinner { -moz-appearance: textfield; appearance: textfield; }
    @keyframes surveiSpin { to { transform: rotate(360deg); } }
    .survei-ai-spinner {
        width: 52px; height: 52px;
        border-radius: 9999px;
        border: 4px solid #ede9fe;
        border-top-color: #6d28d9;
        animation: surveiSpin 0.85s linear infinite;
    }
</style>
@endpush

@section('content')
<div class="fade-in-up space-y-4" x-data="surveiEditor()" x-init="init()">

    @if(!empty($isLocked))
        <div class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200" role="alert">
            <i class="ri-lock-2-fill mt-0.5 shrink-0 text-base text-rose-600"></i>
            <div>
                <strong>Bank Survei Terkunci:</strong> Instrumen ini sedang aktif digunakan pada jadwal ujian yang berjalan. Perubahan dan penambahan butir dinonaktifkan sementara untuk menjaga konsistensi data.
            </div>
        </div>
    @endif

    {{-- Top Action Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1 font-bold text-emerald-700 ring-1 ring-emerald-500/25 dark:text-emerald-300">
                <i class="ri-survey-line"></i> {{ $kategoriLabel }}
            </span>
            <span class="text-ink-muted">
                Total: <strong class="font-mono text-ink-strong" x-text="items.length"></strong> pernyataan
            </span>
            <span class="hidden sm:inline text-line-strong">|</span>
            <span class="hidden sm:inline-flex items-center gap-1 text-ink-muted">
                Likert <strong class="font-mono text-indigo-600" x-text="countByType('likert')"></strong>
                &bull; Frekuensi <strong class="font-mono text-emerald-600" x-text="countByType('frekuensi')"></strong>
                &bull; Kondisi <strong class="font-mono text-amber-600" x-text="countByType('kondisi')"></strong>
                &bull; Ya/Tidak <strong class="font-mono text-sky-600" x-text="countByType('ya_tidak')"></strong>
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-admin::button variant="secondary" size="sm" icon="ri ri-eye-line" href="{{ route('cbt.question_banks.detail', $bank->id) }}">
                Detail
            </x-admin::button>
            <button type="button" @click="bukaModalAi()" :disabled="isLocked"
                    style="background-color: #6d28d9;"
                    class="inline-flex h-[34px] items-center gap-1.5 rounded-lg px-3 text-xs font-bold text-white shadow-xs transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                <i class="ri-sparkling-2-fill"></i> AI Generator
            </button>
            <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" @click="buatBaru()" ::disabled="isLocked">
                Pernyataan Baru
            </x-admin::button>
        </div>
    </div>

    <div class="grid grid-cols-12 gap-4">
        {{-- Panel Kiri: Daftar & Filter Butir Survei --}}
        <div class="col-span-12 lg:col-span-4">
            <div class="lg:sticky lg:top-4">
            <x-admin::card title="Daftar Pernyataan" icon="ri ri-list-ordered" padding="p-0">
                <x-slot:actions>
                    <span class="rounded-full bg-surface-muted px-2 py-0.5 font-mono text-[10px] font-bold text-ink-muted"
                          x-text="filteredItems.length + '/' + items.length"></span>
                </x-slot:actions>

                <div class="space-y-2 border-b border-line bg-surface-muted/40 p-3">
                    <div class="relative">
                        <i class="ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                        <input type="search" x-model="searchQuery" placeholder="Cari pernyataan..."
                               class="h-8 w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <select x-model="filterDimensi"
                                class="h-8 rounded-lg border border-line-strong bg-surface px-2 text-[11px] font-medium text-ink-strong">
                            <option value="">Semua Dimensi</option>
                            @foreach ($dimensiOptions as $kodeDim => $labelDim)
                                <option value="{{ $kodeDim }}">{{ $labelDim }}</option>
                            @endforeach
                        </select>
                        <select x-model="filterTipe"
                                class="h-8 rounded-lg border border-line-strong bg-surface px-2 text-[11px] font-medium text-ink-strong">
                            <option value="">Semua Format</option>
                            <option value="likert">Likert</option>
                            <option value="frekuensi">Frekuensi</option>
                            <option value="kondisi">Kondisi</option>
                            <option value="ya_tidak">Ya / Tidak</option>
                        </select>
                    </div>
                </div>

                <div class="survei-scroll max-h-[65vh] divide-y divide-line overflow-y-auto">
                    <template x-if="filteredItems.length === 0">
                        <div class="p-6 text-center text-xs text-ink-muted">
                            <i class="ri-survey-line mb-2 block text-3xl text-ink-muted/40"></i>
                            <span x-show="items.length === 0">Belum ada pernyataan. Tambah manual atau gunakan <strong>AI Generator</strong>.</span>
                            <span x-show="items.length > 0" x-cloak>Tidak ada pernyataan yang cocok dengan filter.</span>
                        </div>
                    </template>

                    <template x-for="item in filteredItems" :key="item.id">
                        <div @click="pilihItem(item)"
                             role="button"
                             tabindex="0"
                             @keydown.enter="pilihItem(item)"
                             class="group relative cursor-pointer border-l-[3px] px-3.5 py-3 text-left transition hover:bg-slate-50/90"
                             :style="form.id === item.id
                                 ? 'border-left-color: #2563eb; background-color: #eff6ff;'
                                 : 'border-left-color: transparent;'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-extrabold"
                                      :style="form.id === item.id ? 'color: #1d4ed8;' : ''"
                                      :class="form.id === item.id ? '' : 'text-ink-strong'"
                                      x-text="'No. ' + item.number"></span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                                      :class="badgeKelas(item.tipe_survei)"
                                      x-text="labelTipe(item.tipe_survei)"></span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-600" x-text="stripHtml(item.content)"></p>
                            <div class="mt-2 flex items-center justify-between gap-2 text-[10px]">
                                <div class="flex min-w-0 flex-1 items-center gap-1.5">
                                    <span class="max-w-[165px] truncate rounded-md border border-slate-200 bg-white px-2 py-0.5 font-medium text-slate-700"
                                          :title="labelDimensi(item.dimensi_survei)"
                                          x-text="labelDimensi(item.dimensi_survei)"></span>
                                    <span class="shrink-0 rounded-md border px-2 py-0.5 font-semibold"
                                          :class="item.arah_pernyataan === 'negatif'
                                              ? 'border-amber-200 bg-amber-50 text-amber-700'
                                              : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                                          x-text="item.arah_pernyataan === 'negatif' ? 'Reverse' : 'Positif'"></span>
                                </div>
                                <button type="button"
                                        x-show="!isLocked"
                                        @click.stop="hapusItem(item)"
                                        class="shrink-0 rounded p-1 text-rose-500 opacity-0 transition hover:bg-rose-50 hover:text-rose-700 group-hover:opacity-100"
                                        title="Hapus pernyataan">
                                    <i class="ri-delete-bin-line text-xs"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </x-admin::card>
            </div>
        </div>

        {{-- Panel Kanan: Form Editor & Pratinjau Siswa --}}
        <div class="col-span-12 space-y-4 lg:col-span-8">
            <x-admin::card icon="ri ri-edit-2-line">
                <x-slot:title>
                    <span x-text="form.id > 0 ? 'Edit Pernyataan No. ' + form.number : 'Tambah Pernyataan Baru'"></span>
                </x-slot:title>
                <x-slot:actions>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="navigasi(-1)" :disabled="!bisaPrev"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-line-strong bg-surface text-ink-strong hover:bg-surface-muted disabled:opacity-40"
                                title="Pernyataan sebelumnya">
                            <i class="ri-arrow-left-s-line"></i>
                        </button>
                        <button type="button" @click="navigasi(1)" :disabled="!bisaNext"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-line-strong bg-surface text-ink-strong hover:bg-surface-muted disabled:opacity-40"
                                title="Pernyataan berikutnya">
                            <i class="ri-arrow-right-s-line"></i>
                        </button>
                        <button type="button" x-show="form.id > 0 && !isLocked" @click="duplikatForm()"
                                class="inline-flex h-7 items-center gap-1 rounded-md border border-line-strong bg-surface px-2 text-[11px] font-semibold text-ink-strong hover:bg-surface-muted"
                                title="Salin sebagai pernyataan baru">
                            <i class="ri-file-copy-line"></i> Salin
                        </button>
                        <button type="button" x-show="form.id > 0 && !isLocked" @click="hapusItem(form)"
                                class="inline-flex h-7 items-center gap-1 rounded-md border border-rose-200 bg-rose-50 px-2 text-[11px] font-semibold text-rose-600 hover:bg-rose-100"
                                title="Hapus pernyataan ini">
                            <i class="ri-delete-bin-line"></i> Hapus
                        </button>
                    </div>
                </x-slot:actions>

                <div x-show="notice.text" x-cloak class="mb-4 flex items-center gap-2 rounded-lg border px-3.5 py-2.5 text-xs font-medium"
                     :class="notice.type === 'error' ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-emerald-300 bg-emerald-50 text-emerald-700'">
                    <i :class="notice.type === 'error' ? 'ri-error-warning-fill' : 'ri-checkbox-circle-fill'"></i>
                    <span x-text="notice.text"></span>
                </div>

                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-4 sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Nomor</label>
                        <input type="number" min="1" x-model.number="form.number" :disabled="isLocked"
                               class="survei-no-spinner h-9 w-full rounded-lg border border-line-strong bg-surface px-2 text-center font-mono text-xs font-extrabold tabular-nums text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-60">
                    </div>

                    <div class="col-span-8 sm:col-span-6">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Dimensi / Aspek</label>
                        <select x-model="form.dimensi_survei" :disabled="isLocked"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong disabled:opacity-60">
                            <option value="">— Pilih Dimensi —</option>
                            @foreach ($dimensiOptions as $kodeDim => $labelDim)
                                <option value="{{ $kodeDim }}">{{ $labelDim }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-span-12 sm:col-span-4">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Arah Pernyataan</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button type="button" @click="form.arah_pernyataan = 'positif'" :disabled="isLocked"
                                    class="h-9 rounded-lg border text-[11px] font-bold transition"
                                    :class="form.arah_pernyataan === 'positif' ? 'border-emerald-500 bg-emerald-50 text-emerald-700' : 'border-line-strong bg-surface text-ink-muted hover:bg-surface-muted'">
                                Positif
                            </button>
                            <button type="button" @click="form.arah_pernyataan = 'negatif'" :disabled="isLocked"
                                    class="h-9 rounded-lg border text-[11px] font-bold transition"
                                    :class="form.arah_pernyataan === 'negatif' ? 'border-amber-500 bg-amber-50 text-amber-700' : 'border-line-strong bg-surface text-ink-muted hover:bg-surface-muted'">
                                Negatif (Rev)
                            </button>
                        </div>
                    </div>

                    <div class="col-span-12">
                        <label class="mb-1.5 block text-xs font-semibold text-ink-strong">Format Skala Jawaban</label>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <template x-for="f in formatOptions" :key="f.kode">
                                <button type="button" @click="pilihFormat(f.kode)" :disabled="isLocked"
                                        class="flex flex-col items-start rounded-xl border-2 px-3 py-2.5 text-left transition"
                                        :style="form.tipe_survei === f.kode
                                            ? 'border-color: #2563eb; background-color: #eff6ff;'
                                            : ''"
                                        :class="form.tipe_survei === f.kode ? 'shadow-xs' : 'border-line bg-surface hover:bg-surface-muted'">
                                    <span class="text-xs font-bold"
                                          :style="form.tipe_survei === f.kode ? 'color: #1d4ed8;' : ''"
                                          :class="form.tipe_survei === f.kode ? '' : 'text-ink-strong'"
                                          x-text="f.nama"></span>
                                    <span class="mt-0.5 text-[10px] text-ink-muted" x-text="f.ket"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="col-span-12">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">
                            Pernyataan / Pertanyaan Reflektif <span class="text-rose-600">*</span>
                        </label>
                        <textarea rows="3" x-model="form.content" :disabled="isLocked"
                                  placeholder="Contoh: Saya bersedia membantu teman yang mengalami kesulitan belajar."
                                  class="w-full rounded-xl border border-line-strong bg-surface p-3 text-sm leading-relaxed text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-60"></textarea>
                    </div>

                    <div class="col-span-12">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <label class="text-xs font-semibold text-ink-strong">Pilihan Jawaban (Urutan Tetap di Layar Siswa)</label>
                            <div class="flex flex-wrap gap-1.5" x-show="!isLocked">
                                <button type="button" @click="terapkanPreset('likert')" class="rounded-md border border-line-strong bg-surface px-2 py-1 text-[10px] font-semibold text-ink-strong hover:bg-surface-muted">STS–SS</button>
                                <button type="button" @click="terapkanPreset('frekuensi')" class="rounded-md border border-line-strong bg-surface px-2 py-1 text-[10px] font-semibold text-ink-strong hover:bg-surface-muted">Frekuensi</button>
                                <button type="button" @click="terapkanPreset('ya_tidak')" class="rounded-md border border-line-strong bg-surface px-2 py-1 text-[10px] font-semibold text-ink-strong hover:bg-surface-muted">Ya/Tidak</button>
                                <button type="button" @click="tambahOpsi()" class="rounded-md border border-primary/40 bg-primary/5 px-2 py-1 text-[10px] font-bold text-primary hover:bg-primary/10">+ Opsi</button>
                            </div>
                        </div>

                        <div class="mb-1.5 flex items-center gap-2 px-0.5 text-[10px] font-bold uppercase tracking-wider text-ink-muted">
                            <span class="w-8 shrink-0 text-center">Kode</span>
                            <span class="flex-1">Teks Pilihan Jawaban</span>
                            <span class="w-14 shrink-0 text-center">Idx</span>
                            <span class="w-8 shrink-0 text-center" x-show="form.opsi_survei.length > 2 && !isLocked">Aksi</span>
                        </div>

                        <div class="space-y-2">
                            <template x-for="(opt, idx) in form.opsi_survei" :key="idx">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 font-mono text-xs font-bold text-slate-700"
                                          x-text="String.fromCharCode(65 + idx)"></span>
                                    <input type="text" x-model="opt.label" :disabled="isLocked" placeholder="Teks pilihan jawaban"
                                           class="h-8 flex-1 rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-60">
                                    <input type="number" min="1" max="5" x-model.number="opt.indeks" :disabled="isLocked" placeholder="1-4"
                                           title="Indeks pemetaan profil (1-4), bukan kunci benar/salah"
                                           class="survei-no-spinner h-8 w-14 shrink-0 rounded-lg border border-line-strong bg-surface px-1.5 text-center font-mono text-xs font-bold tabular-nums text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-60">
                                    <button type="button" @click="hapusOpsi(idx)" x-show="form.opsi_survei.length > 2 && !isLocked"
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-rose-200 text-rose-600 transition hover:bg-rose-50" title="Hapus opsi">
                                        <i class="ri-delete-bin-line text-sm"></i>
                                    </button>
                                </div>
                            </template>
                        </div>
                        <p class="mt-1.5 text-[11px] text-ink-muted">
                            Angka <strong>Idx</strong> dipakai untuk pemetaan kecenderungan dimensi (mis. 1=STS s.d. 4=SS), <strong>bukan</strong> nilai benar/salah.
                        </p>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-4">
                    <span class="text-[11px] text-ink-muted" x-show="form.arah_pernyataan === 'negatif'" x-cloak>
                        <i class="ri-information-line text-amber-600"></i> Indeks dibalik otomatis (<em>reverse coding</em>) saat menghitung profil dimensi.
                    </span>
                    <span class="text-[11px] text-ink-muted" x-show="form.arah_pernyataan !== 'negatif'">
                        Siap disimpan tanpa kunci jawaban.
                    </span>
                    <div class="flex items-center gap-2">
                        <x-admin::button variant="secondary" size="sm" @click="buatBaru()" ::disabled="isLocked">Reset</x-admin::button>
                        <x-admin::button variant="primary" size="sm" icon="ri ri-save-3-line" @click="simpan()" ::disabled="saving || isLocked">
                            <span x-text="saving ? 'Menyimpan...' : 'Simpan Pernyataan'"></span>
                        </x-admin::button>
                    </div>
                </div>
            </x-admin::card>
        </div>
    </div>

    {{-- ══ MODAL AI GENERATOR KHUSUS SURVEI ══ --}}
    <div x-show="aiModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         @keydown.escape.window="if (!aiLoading) aiModalOpen = false">
        <div class="relative flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             @click.away="if (!aiLoading) aiModalOpen = false">

            {{-- Overlay Loader saat AI sedang menghasilkan pernyataan --}}
            <div x-show="aiLoading" x-cloak
                 style="background-color: rgba(255, 255, 255, 0.92); backdrop-filter: blur(4px);"
                 class="absolute inset-0 z-30 flex flex-col items-center justify-center gap-3 p-6 text-center"
                 role="status" aria-live="polite">
                <div class="relative flex items-center justify-center">
                    <div class="survei-ai-spinner"></div>
                    <i class="ri-sparkling-2-fill absolute text-lg" style="color: #6d28d9;"></i>
                </div>
                <div>
                    <p class="text-sm font-extrabold" style="color: #4c1d95;">Menyusun Pernyataan Survei...</p>
                    <p class="mt-1 max-w-xs text-xs text-slate-500">
                        AI sedang merancang <strong x-text="aiForm.jumlah"></strong> butir pernyataan reflektif sesuai dimensi yang dipilih. Mohon tunggu sebentar.
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 font-mono text-[11px] font-bold tabular-nums"
                      style="background-color: #f5f3ff; color: #5b21b6; border: 1px solid #ddd6fe;"
                      x-text="aiElapsed + ' detik berjalan'"></span>
            </div>

            <div class="flex items-center justify-between border-b border-line px-5 py-4"
                 style="background: linear-gradient(90deg, #5b21b6 0%, #4338ca 100%); color: #ffffff;">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15" style="color: #ffffff;">
                        <i class="ri-sparkling-2-fill text-lg"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold leading-tight" style="color: #ffffff;">AI Generator — {{ $isSulingjar ? 'Sulingjar' : 'Survei Karakter' }}</h3>
                        <p class="mt-0.5 text-[11px]" style="color: rgba(255,255,255,0.88);">Menghasilkan pernyataan reflektif AN 2026 tanpa kunci benar/salah</p>
                    </div>
                </div>
                <button type="button" @click="if (!aiLoading) aiModalOpen = false" :disabled="aiLoading"
                        class="rounded-lg p-1.5 transition hover:bg-white/15 disabled:opacity-40" style="color: #ffffff;" aria-label="Tutup modal">
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-5">
                {{-- Konfigurasi AI --}}
                <div class="grid grid-cols-12 items-end gap-3 rounded-xl border border-line bg-surface-muted/40 p-4">
                    <div class="col-span-12 sm:col-span-5">
                        <label class="mb-1.5 block text-[11px] font-semibold text-ink-strong">Dimensi / Aspek</label>
                        <select x-model="aiForm.dimensi_survei"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            <option value="semua">Sebar ke Semua Dimensi</option>
                            @foreach ($dimensiOptions as $kodeDim => $labelDim)
                                <option value="{{ $kodeDim }}">{{ $labelDim }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-span-8 sm:col-span-5">
                        <label class="mb-1.5 block text-[11px] font-semibold text-ink-strong">Format Jawaban</label>
                        <select x-model="aiForm.tipe_survei"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            <option value="campuran">Campuran (Variatif)</option>
                            <option value="likert">Skala Likert (STS–SS)</option>
                            <option value="frekuensi">Skala Frekuensi</option>
                            <option value="kondisi">Pilihan Kondisi</option>
                            <option value="ya_tidak">Ya / Tidak</option>
                        </select>
                    </div>

                    <div class="col-span-4 sm:col-span-2">
                        <label class="mb-1.5 block whitespace-nowrap text-[11px] font-semibold text-ink-strong">Jumlah Butir</label>
                        <input type="number" min="1" max="10" x-model.number="aiForm.jumlah"
                               class="survei-no-spinner h-9 w-full rounded-lg border border-line-strong bg-surface px-2 text-center font-mono tabular-nums text-xs font-bold text-ink-strong">
                    </div>

                    <div class="col-span-12">
                        <label class="mb-1.5 block text-[11px] font-semibold text-ink-strong">Konteks Tambahan (Opsional)</label>
                        <input type="text" x-model="aiForm.konteks"
                               placeholder="Mis. Siswa SMK kelas X pada pembelajaran berbasis proyek"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>

                    <div class="col-span-12 pt-1">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-ink-strong">
                            <input type="checkbox" x-model="aiForm.sertakan_negatif" class="h-4 w-4 rounded border-line-strong accent-primary-600">
                            <span>Sertakan pernyataan negatif (<em>reverse coding</em>)</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-ink-muted" x-text="aiNotice"></span>
                    <button type="button" @click="generateAi()" :disabled="aiLoading"
                            style="background-color: #6d28d9;"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-bold text-white shadow-xs transition hover:opacity-90 disabled:opacity-60">
                        <i :class="aiLoading ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-2-fill'"></i>
                        <span x-text="aiLoading ? 'Menghasilkan...' : 'Generate Draf'"></span>
                    </button>
                </div>

                {{-- Daftar Preview Hasil AI --}}
                <div x-show="aiResults.length > 0" x-cloak class="space-y-2.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-ink-strong">Hasil Draf (<span x-text="aiResults.length"></span> butir)</span>
                        <label class="inline-flex cursor-pointer items-center gap-1.5 text-ink-muted">
                            <input type="checkbox" :checked="aiAllSelected" @change="toggleAllAi($event.target.checked)" class="rounded accent-violet-600">
                            <span>Pilih Semua</span>
                        </label>
                    </div>

                    <template x-for="(res, rIdx) in aiResults" :key="'ai-' + rIdx">
                        <div class="rounded-xl border border-line bg-surface p-3 shadow-xs">
                            <div class="flex items-start gap-2.5">
                                <input type="checkbox" x-model="res.selected" class="mt-1 h-4 w-4 shrink-0 rounded accent-violet-600">
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                                        <span class="rounded-full px-2 py-0.5 font-bold uppercase" :class="badgeKelas(res.tipe_survei)" x-text="labelTipe(res.tipe_survei)"></span>
                                        <span class="rounded bg-surface-muted px-2 py-0.5 font-semibold text-ink-strong" x-text="labelDimensi(res.dimensi_survei)"></span>
                                        <span class="rounded px-2 py-0.5 font-semibold"
                                              :class="res.arah_pernyataan === 'negatif' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700'"
                                              x-text="res.arah_pernyataan === 'negatif' ? 'Negatif (Reverse)' : 'Positif'"></span>
                                    </div>
                                    <textarea rows="2" x-model="res.content"
                                              class="w-full rounded-lg border border-line-strong bg-surface p-2 text-xs text-ink-strong"></textarea>
                                    <div class="flex flex-wrap gap-1">
                                        <template x-for="(op, oIdx) in res.opsi_survei" :key="oIdx">
                                            <span class="rounded bg-surface-muted px-1.5 py-0.5 text-[10px] text-ink-muted" x-text="op.label"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 border-t border-line bg-surface-muted/40 px-5 py-3">
                <span class="text-[11px] text-ink-muted" x-show="aiResults.length > 0">
                    Terpilih: <strong class="text-ink-strong" x-text="aiSelectedCount"></strong> butir
                </span>
                <div class="ml-auto flex items-center gap-2">
                    <x-admin::button variant="secondary" size="sm" @click="aiModalOpen = false">Tutup</x-admin::button>
                    <button type="button" x-show="aiResults.length > 0" @click="simpanHasilAi()" :disabled="aiSaving || aiSelectedCount === 0"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-50">
                        <i :class="aiSaving ? 'ri-loader-4-line animate-spin' : 'ri-save-3-line'"></i>
                        <span x-text="aiSaving ? 'Menyimpan...' : 'Simpan Terpilih ke Bank'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function surveiEditor() {
    const presets = @json($presetOpsi);
    const dimensiMap = @json($dimensiOptions);
    const saveUrl = @json(route('cbt.question_banks.save_survei_soal_ajax'));
    const deleteUrlTemplate = @json(route('cbt.question_banks.questions.destroy', ['id' => '__ID__']));
    const generateAiUrl = @json(route('cbt.question_banks.generate_survei_ai'));
    const saveAiUrl = @json(route('cbt.question_banks.save_survei_ai'));
    const bankId = {{ (int) $bank->id }};
    const isLocked = @json((bool) ($isLocked ?? false));
    const defaultTipe = @json($isSulingjar ? 'likert' : 'frekuensi');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    return {
        items: @json($preloadedItems),
        isLocked,
        searchQuery: '',
        filterDimensi: '',
        filterTipe: '',
        saving: false,
        notice: { type: 'success', text: '' },
        formatOptions: [
            { kode: 'likert', nama: 'Skala Likert', ket: 'STS – SS' },
            { kode: 'frekuensi', nama: 'Frekuensi', ket: 'Tidak Pernah – Selalu' },
            { kode: 'kondisi', nama: 'Pilihan Kondisi', ket: 'Situasi nyata' },
            { kode: 'ya_tidak', nama: 'Ya / Tidak', ket: 'Keberadaan / fasilitas' },
        ],
        form: {
            id: 0,
            number: 1,
            tipe_survei: defaultTipe,
            dimensi_survei: '',
            arah_pernyataan: 'positif',
            content: '',
            opsi_survei: []
        },

        // AI Generator State
        aiModalOpen: false,
        aiLoading: false,
        aiElapsed: 0,
        aiTimerId: null,
        aiSaving: false,
        aiNotice: '',
        aiResults: [],
        aiForm: {
            dimensi_survei: 'semua',
            tipe_survei: defaultTipe,
            jumlah: 5,
            sertakan_negatif: true,
            konteks: ''
        },

        get filteredItems() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.items.filter(it => {
                if (this.filterDimensi && it.dimensi_survei !== this.filterDimensi) return false;
                if (this.filterTipe && it.tipe_survei !== this.filterTipe) return false;
                if (q && !this.stripHtml(it.content).toLowerCase().includes(q)) return false;
                return true;
            });
        },
        get currentIndexInList() {
            return this.filteredItems.findIndex(i => i.id === this.form.id);
        },
        get bisaPrev() {
            return this.currentIndexInList > 0;
        },
        get bisaNext() {
            return this.currentIndexInList >= 0 && this.currentIndexInList < this.filteredItems.length - 1;
        },
        get aiSelectedCount() {
            return this.aiResults.filter(r => r.selected).length;
        },
        get aiAllSelected() {
            return this.aiResults.length > 0 && this.aiResults.every(r => r.selected);
        },

        init() {
            if (this.items.length > 0) {
                this.pilihItem(this.items[0]);
            } else {
                this.buatBaru();
            }
        },
        countByType(tipe) {
            return this.items.filter(i => i.tipe_survei === tipe).length;
        },
        presetArray(tipe) {
            const p = presets[tipe] || presets.likert;
            return Object.keys(p).map(k => ({ kode: k, label: p[k].label, indeks: p[k].indeks }));
        },
        buatBaru() {
            const nextNo = this.items.reduce((m, i) => Math.max(m, i.number || 0), 0) + 1;
            this.form = {
                id: 0,
                number: nextNo,
                tipe_survei: defaultTipe,
                dimensi_survei: Object.keys(dimensiMap)[0] || '',
                arah_pernyataan: 'positif',
                content: '',
                opsi_survei: this.presetArray(defaultTipe)
            };
            this.notice.text = '';
        },
        pilihItem(item) {
            this.form = {
                id: item.id,
                number: item.number,
                tipe_survei: item.tipe_survei || 'likert',
                dimensi_survei: item.dimensi_survei || '',
                arah_pernyataan: item.arah_pernyataan || 'positif',
                content: item.content || '',
                opsi_survei: (item.opsi_survei || []).map(o => ({ ...o }))
            };
            this.notice.text = '';
        },
        duplikatForm() {
            const nextNo = this.items.reduce((m, i) => Math.max(m, i.number || 0), 0) + 1;
            this.form.id = 0;
            this.form.number = nextNo;
            this.notice = { type: 'success', text: 'Salinan dibuat sebagai draf baru No. ' + nextNo + '. Ubah teks lalu klik Simpan.' };
        },
        navigasi(step) {
            const idx = this.currentIndexInList + step;
            if (idx >= 0 && idx < this.filteredItems.length) {
                this.pilihItem(this.filteredItems[idx]);
            }
        },
        pilihFormat(tipe) {
            this.form.tipe_survei = tipe;
            if (presets[tipe]) {
                this.form.opsi_survei = this.presetArray(tipe);
            } else {
                this.form.opsi_survei = [
                    { kode: 'A', label: '', indeks: 1 },
                    { kode: 'B', label: '', indeks: 2 },
                    { kode: 'C', label: '', indeks: 3 },
                    { kode: 'D', label: '', indeks: 4 }
                ];
            }
        },
        terapkanPreset(tipe) {
            this.form.tipe_survei = tipe;
            this.form.opsi_survei = this.presetArray(tipe);
        },
        tambahOpsi() {
            this.form.opsi_survei.push({ kode: '', label: '', indeks: null });
        },
        hapusOpsi(idx) {
            this.form.opsi_survei.splice(idx, 1);
        },
        labelTipe(tipe) {
            return { likert: 'Likert', frekuensi: 'Frekuensi', kondisi: 'Kondisi', ya_tidak: 'Ya/Tidak' }[tipe] || tipe;
        },
        badgeKelas(tipe) {
            return {
                likert: 'bg-indigo-50 text-indigo-700',
                frekuensi: 'bg-emerald-50 text-emerald-700',
                kondisi: 'bg-amber-50 text-amber-700',
                ya_tidak: 'bg-sky-50 text-sky-700'
            }[tipe] || 'bg-slate-100 text-slate-700';
        },
        labelDimensi(kode) {
            return dimensiMap[kode] || 'Umum';
        },
        stripHtml(str) {
            const tmp = document.createElement('div');
            tmp.innerHTML = str || '';
            return tmp.textContent || tmp.innerText || '';
        },
        async simpan() {
            if (this.isLocked) return;
            this.saving = true;
            this.notice.text = '';
            try {
                const res = await fetch(saveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({
                        bank_id: bankId,
                        question_id: this.form.id,
                        nomor_soal: this.form.number,
                        tipe_survei: this.form.tipe_survei,
                        dimensi_survei: this.form.dimensi_survei,
                        arah_pernyataan: this.form.arah_pernyataan,
                        soal: this.form.content,
                        opsi_survei: this.form.opsi_survei
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.status) {
                    this.notice = { type: 'error', text: json.message || 'Gagal menyimpan pernyataan.' };
                    return;
                }
                const saved = {
                    id: json.data.id,
                    number: json.data.number,
                    tipe_survei: json.data.question_type,
                    dimensi_survei: json.data.dimensi_survei || '',
                    arah_pernyataan: json.data.arah_pernyataan || 'positif',
                    content: this.form.content,
                    opsi_survei: this.form.opsi_survei.filter(o => (o.label || '').trim() !== '')
                };
                const idx = this.items.findIndex(i => i.id === saved.id);
                if (idx >= 0) {
                    this.items[idx] = saved;
                } else {
                    this.items.push(saved);
                    this.items.sort((a, b) => a.number - b.number);
                }
                this.form.id = saved.id;
                this.form.number = saved.number;
                this.notice = { type: 'success', text: json.message };
            } catch (e) {
                this.notice = { type: 'error', text: 'Terjadi kesalahan jaringan saat menyimpan.' };
            } finally {
                this.saving = false;
            }
        },
        async hapusItem(item) {
            if (!item || !item.id || this.isLocked) return;
            if (!confirm(`Hapus pernyataan No. ${item.number}?`)) return;
            try {
                const url = deleteUrlTemplate.replace('__ID__', item.id);
                const res = await fetch(url, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    this.notice = { type: 'error', text: json.message || 'Gagal menghapus pernyataan.' };
                    return;
                }
                this.items = this.items.filter(i => i.id !== item.id);
                if (this.form.id === item.id) {
                    if (this.items.length > 0) this.pilihItem(this.items[0]);
                    else this.buatBaru();
                }
                this.notice = { type: 'success', text: `Pernyataan No. ${item.number} berhasil dihapus.` };
            } catch (e) {
                this.notice = { type: 'error', text: 'Terjadi kesalahan jaringan saat menghapus.' };
            }
        },
        bukaModalAi() {
            this.aiNotice = '';
            this.aiModalOpen = true;
        },
        toggleAllAi(checked) {
            this.aiResults.forEach(r => r.selected = checked);
        },
        async generateAi() {
            this.aiLoading = true;
            this.aiElapsed = 0;
            if (this.aiTimerId) clearInterval(this.aiTimerId);
            this.aiTimerId = setInterval(() => { this.aiElapsed++; }, 1000);
            this.aiNotice = 'Sedang menyusun pernyataan reflektif...';
            try {
                const res = await fetch(generateAiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ bank_id: bankId, ...this.aiForm })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    this.aiNotice = json.message || 'Gagal menghasilkan pernyataan.';
                    return;
                }
                this.aiResults = (json.items || []).map(it => ({ ...it, selected: true }));
                this.aiNotice = (json.is_fallback ? 'ℹ️ ' : '✨ ') + (json.message || 'Draf siap ditinjau.');
            } catch (e) {
                this.aiNotice = 'Terjadi kesalahan jaringan saat menghubungi AI Generator.';
            } finally {
                if (this.aiTimerId) {
                    clearInterval(this.aiTimerId);
                    this.aiTimerId = null;
                }
                this.aiLoading = false;
            }
        },
        async simpanHasilAi() {
            const selected = this.aiResults.filter(r => r.selected && (r.content || '').trim() !== '');
            if (selected.length === 0) return;
            this.aiSaving = true;
            try {
                const res = await fetch(saveAiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ bank_id: bankId, items: selected })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    this.aiNotice = json.message || 'Gagal menyimpan hasil AI.';
                    return;
                }
                (json.data || []).forEach(it => this.items.push(it));
                this.items.sort((a, b) => a.number - b.number);
                this.aiResults = [];
                this.aiModalOpen = false;
                if (this.items.length > 0 && this.form.id === 0) {
                    this.pilihItem(this.items[this.items.length - 1]);
                }
                this.notice = { type: 'success', text: json.message };
            } catch (e) {
                this.aiNotice = 'Terjadi kesalahan jaringan saat menyimpan hasil AI.';
            } finally {
                this.aiSaving = false;
            }
        }
    };
}
</script>
@endsection
