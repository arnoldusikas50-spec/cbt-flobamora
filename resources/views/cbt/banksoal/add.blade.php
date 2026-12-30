@extends('layouts.cbt_admin')

@php
    $isEdit = !empty($bank->id);
    $pageTitle = $isEdit ? 'Edit Bank Soal' : 'Tambah Bank Soal';
    $quotas = $bank->getPlannedQuotas();
    $currentLevel = old('level', $bank->level ?? '10');
    $selectedClassrooms = old('classrooms_scope', $bank->classrooms_scope ?? []);
    if (!is_array($selectedClassrooms)) {
        $selectedClassrooms = [];
    }
    $selectedClassrooms = array_map('intval', $selectedClassrooms);

    // Satu sumber data untuk kolom jenis butir: label, keterangan singkat, dan nada
    // warna titik aksen. Dipakai bersama oleh tabel kuota agar urutan jenis tidak
    // bisa drif antara kiri-kanan.
    $jenisButir = [
        ['key' => 'pg',       'nomor' => 1, 'nama' => 'Pilihan Ganda',  'ket' => 'Pilihan tunggal',     'dot' => 'bg-blue-600',    'ring' => 'ring-blue-600/15'],
        ['key' => 'kompleks', 'nomor' => 2, 'nama' => 'PG Kompleks',    'ket' => 'Jawaban ganda',       'dot' => 'bg-emerald-600', 'ring' => 'ring-emerald-600/15'],
        ['key' => 'jodohkan', 'nomor' => 3, 'nama' => 'Menjodohkan',    'ket' => 'Pasangan / matching', 'dot' => 'bg-violet-600',  'ring' => 'ring-violet-600/15'],
        ['key' => 'isian',    'nomor' => 4, 'nama' => 'Isian Singkat',  'ket' => 'Jawaban pendek',      'dot' => 'bg-amber-600',   'ring' => 'ring-amber-600/15'],
        ['key' => 'esai',     'nomor' => 5, 'nama' => 'Esai / Uraian',  'ket' => 'Diukur dengan rubrik', 'dot' => 'bg-rose-600',   'ring' => 'ring-rose-600/15'],
    ];

    // ── Kosakata Tailwind: kendali, label, dan pesan galat ───────────────────
    $kendali   = 'h-9 w-full rounded-lg border border-line-strong bg-surface py-1.5 pl-3 pr-7 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $masukan   = 'h-9 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $kotak     = 'mx-auto h-9 w-24 sm:w-28 rounded-lg border border-line-strong bg-surface px-2 py-1 text-center text-xs font-bold font-mono tabular-nums text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';

    $labelForm = 'mb-1.5 block text-xs font-semibold text-ink-strong';
    $wajib     = 'font-bold text-rose-600 dark:text-rose-400';
    $bantu     = 'mt-1 block text-[0.68rem] leading-snug text-ink-muted';
    // Kelas "text-danger-500 font-semibold mt-0.5" dipertahankan: kontrak QuestionBankUiUxTest.
    $galat     = 'text-danger-500 font-semibold mt-0.5 text-[0.7rem]';
@endphp

@section('title'){{ $pageTitle }}@endsection
@section('page-title'){{ $pageTitle }}@endsection
@section('page-icon', 'ri-edit-box-line')
@section('page-subtitle'){{ $isEdit ? 'Ubah pengaturan paket bank soal dan komposisi bobot' : 'Buat paket bank soal baru dengan komposisi kuota butir soal' }}@endsection

@section('content')
<div class="fade-in-up" x-data="{
    currentLevel: '{{ $currentLevel }}',
    kategoriBank: '{{ old('kategori_bank', $bank->kategori_bank ?? 'reguler') }}',
    get isSurvey() { return this.kategoriBank === 'survei_karakter' || this.kategoriBank === 'sulingjar'; },
    opsiCount: {{ old('options_count', $quotas['opsi'] ?? 5) }},

    // Kuota survei (non-kognitif)
    jml_likert: {{ old('quota_config.jml_likert', $quotas['jml_likert'] ?? 20) }},
    tampil_likert: {{ old('quota_config.tampil_likert', $quotas['tampil_likert'] ?? 20) }},
    jml_frekuensi: {{ old('quota_config.jml_frekuensi', $quotas['jml_frekuensi'] ?? 20) }},
    tampil_frekuensi: {{ old('quota_config.tampil_frekuensi', $quotas['tampil_frekuensi'] ?? 20) }},
    jml_kondisi: {{ old('quota_config.jml_kondisi', $quotas['jml_kondisi'] ?? 0) }},
    tampil_kondisi: {{ old('quota_config.tampil_kondisi', $quotas['tampil_kondisi'] ?? 0) }},
    jml_ya_tidak: {{ old('quota_config.jml_ya_tidak', $quotas['jml_ya_tidak'] ?? 0) }},
    tampil_ya_tidak: {{ old('quota_config.tampil_ya_tidak', $quotas['tampil_ya_tidak'] ?? 0) }},

    // Komposisi kuota per jenis butir
    jml_pg: {{ old('quota_config.jml_pg', $quotas['jml_pg'] ?? 40) }},
    tampil_pg: {{ old('quota_config.tampil_pg', $quotas['tampil_pg'] ?? 40) }},
    bobot_pg: {{ old('quota_config.bobot_pg', $quotas['bobot_pg'] ?? 100) }},

    jml_kompleks: {{ old('quota_config.jml_kompleks', $quotas['jml_kompleks'] ?? 0) }},
    tampil_kompleks: {{ old('quota_config.tampil_kompleks', $quotas['tampil_kompleks'] ?? 0) }},
    bobot_kompleks: {{ old('quota_config.bobot_kompleks', $quotas['bobot_kompleks'] ?? 0) }},

    jml_jodohkan: {{ old('quota_config.jml_jodohkan', $quotas['jml_jodohkan'] ?? 0) }},
    tampil_jodohkan: {{ old('quota_config.tampil_jodohkan', $quotas['tampil_jodohkan'] ?? 0) }},
    bobot_jodohkan: {{ old('quota_config.bobot_jodohkan', $quotas['bobot_jodohkan'] ?? 0) }},

    jml_isian: {{ old('quota_config.jml_isian', $quotas['jml_isian'] ?? 0) }},
    tampil_isian: {{ old('quota_config.tampil_isian', $quotas['tampil_isian'] ?? 0) }},
    bobot_isian: {{ old('quota_config.bobot_isian', $quotas['bobot_isian'] ?? 0) }},

    jml_esai: {{ old('quota_config.jml_esai', $quotas['jml_esai'] ?? 0) }},
    tampil_esai: {{ old('quota_config.tampil_esai', $quotas['tampil_esai'] ?? 0) }},
    bobot_esai: {{ old('quota_config.bobot_esai', $quotas['bobot_esai'] ?? 0) }},

    get totalBobot() {
        return (Number(this.bobot_pg) || 0) +
               (Number(this.bobot_kompleks) || 0) +
               (Number(this.bobot_jodohkan) || 0) +
               (Number(this.bobot_isian) || 0) +
               (Number(this.bobot_esai) || 0);
    },
    get totalSoal() {
        return (Number(this.jml_pg) || 0) +
               (Number(this.jml_kompleks) || 0) +
               (Number(this.jml_jodohkan) || 0) +
               (Number(this.jml_isian) || 0) +
               (Number(this.jml_esai) || 0);
    },
    get totalTampil() {
        return (Number(this.tampil_pg) || 0) +
               (Number(this.tampil_kompleks) || 0) +
               (Number(this.tampil_jodohkan) || 0) +
               (Number(this.tampil_isian) || 0) +
               (Number(this.tampil_esai) || 0);
    },
    get totalSurveiSoal() {
        return (Number(this.jml_likert) || 0) +
               (Number(this.jml_frekuensi) || 0) +
               (Number(this.jml_kondisi) || 0) +
               (Number(this.jml_ya_tidak) || 0);
    },
    get totalSurveiTampil() {
        return (Number(this.tampil_likert) || 0) +
               (Number(this.tampil_frekuensi) || 0) +
               (Number(this.tampil_kondisi) || 0) +
               (Number(this.tampil_ya_tidak) || 0);
    }
}">

@if(!empty($isLocked))
    <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200" role="alert">
        <i class="ri ri-error-warning-fill shrink-0 text-lg text-rose-600 dark:text-rose-400" aria-hidden="true"></i>
        <div>
            <strong>Perhatian:</strong> Bank Soal ini sedang digunakan dalam jadwal ujian aktif.
            Perubahan data dikunci demi keamanan integritas ujian siswa.
        </div>
    </div>
@endif

<form method="POST" action="{{ $isEdit ? route('cbt.question_banks.update', $bank->id) : route('cbt.question_banks.store') }}" id="formBankSoal">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    {{-- ── Kartu 1: Informasi Dasar, Cakupan Kelas & Kisi-kisi ────────────── --}}
    <x-admin::card title="Pengaturan Paket Bank Soal" icon="ri ri-article-line" class="mb-5 overflow-hidden" padding="p-0">
        @if($isEdit && $bank->code)
            <x-slot:actions>
                <x-admin::badge variant="primary" class="font-mono">{{ $bank->code }}</x-admin::badge>
            </x-slot:actions>
        @endif

        <div class="divide-y divide-line">
            {{-- Seksi 1: Informasi Dasar --}}
            <section class="p-4 sm:p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary-500/10 text-xs font-bold text-primary-600 dark:text-primary-400">1</span>
                    <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Informasi Dasar</h3>
                </div>

                <div class="grid grid-cols-12 gap-4">
                    {{-- Kode Bank Soal (name otomatis disamakan dengan kode di server bila kosong) --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-code">
                            Kode Bank Soal <span class="{{ $wajib }}" aria-hidden="true">*</span>
                        </label>
                        <input type="text" id="field-code" name="code"
                               class="{{ $masukan }} font-mono font-bold uppercase"
                               placeholder="Cth: SAS-BIO-2026"
                               value="{{ old('code', $bank->code) }}" required maxlength="40"
                               @error('code') aria-invalid="true" aria-describedby="err-code" @enderror>
                        @error('code')
                            <div class="{{ $galat }}" id="err-code" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Mata Pelajaran --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-subject">
                            Mata Pelajaran <span class="{{ $wajib }}" x-show="!isSurvey" aria-hidden="true">*</span>
                        </label>
                        <select id="field-subject" name="subject_id" class="{{ $kendali }}" :required="!isSurvey"
                                @error('subject_id') aria-invalid="true" aria-describedby="err-subject" @enderror>
                            <option value="">— {{ __('Pilih Mata Pelajaran (Opsional untuk Survei)') }} —</option>
                            @foreach ($subjects ?? [] as $s)
                                <option value="{{ $s->id }}" {{ old('subject_id', $bank->subject_id) == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('subject_id')
                            <div class="{{ $galat }}" id="err-subject" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Guru Pengampu --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-teacher">
                            Guru Pengampu <span class="{{ $wajib }}" x-show="!isSurvey" aria-hidden="true">*</span>
                        </label>
                        <select id="field-teacher" name="teacher_id" class="{{ $kendali }}" :required="!isSurvey"
                                @error('teacher_id') aria-invalid="true" aria-describedby="err-teacher" @enderror>
                            <option value="">— Pilih Guru Pengampu —</option>
                            @foreach ($teachers ?? [] as $t)
                                <option value="{{ $t->id }}" {{ old('teacher_id', $bank->teacher_id) == $t->id ? 'selected' : '' }}>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('teacher_id')
                            <div class="{{ $galat }}" id="err-teacher" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Tingkat Kelas --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3" x-show="!isSurvey">
                        <label class="{{ $labelForm }}" for="select-level">
                            Tingkat Kelas <span class="{{ $wajib }}" aria-hidden="true">*</span>
                        </label>
                        <select id="select-level" name="level" class="{{ $kendali }}" :required="!isSurvey"
                                x-model="currentLevel" @change="onLevelChange()">
                            <option value="">Semua Tingkat (Lintas Kelas)</option>
                            @foreach ($levels ?? ['10','11','12'] as $l)
                                <option value="{{ $l }}" {{ (string) $currentLevel === (string) $l ? 'selected' : '' }}>
                                    Tingkat / Kelas {{ $l }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Jenis Ujian --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-examtype">Jenis Ujian</label>
                        <select id="field-examtype" name="exam_type_id" class="{{ $kendali }}">
                            <option value="">— Pilih Jenis Ujian —</option>
                            @foreach ($examTypes ?? [] as $et)
                                <option value="{{ $et->id }}" {{ old('exam_type_id', $bank->exam_type_id) == $et->id ? 'selected' : '' }}>
                                    {{ $et->optionLabel() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Sub-tes / Kategori --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-subtes">Sub-tes / Kategori</label>
                        <select id="field-subtes" name="subtes_code" class="{{ $kendali }}">
                            @php $subtesTerpilih = old('subtes_code', $bank->subtes_code ?? 'GENERAL'); @endphp
                            @foreach (\App\Models\QuestionBank::subtesOptionGroups() as $groupLabel => $groupItems)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach ($groupItems as $code => $label)
                                        <option value="{{ $code }}" {{ $subtesTerpilih === $code ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    {{-- Kategori Bank Soal (Reguler / Survei Karakter / Sulingjar) --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-kategori-bank">
                            Jenis / Kategori Bank <span class="{{ $wajib }}" aria-hidden="true">*</span>
                        </label>
                        <select id="field-kategori-bank" name="kategori_bank" class="{{ $kendali }}" x-model="kategoriBank">
                            @foreach (\App\Support\SurveiDimensi::kategoriOptions() as $kodeKat => $labelKat)
                                <option value="{{ $kodeKat }}">{{ $labelKat }}</option>
                            @endforeach
                        </select>
                        <span class="{{ $bantu }}" x-show="isSurvey" x-cloak>Mode survei reflektif: tanpa kunci benar/salah &amp; tanpa KKM.</span>
                    </div>

                    {{-- KKM --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3" x-show="!isSurvey">
                        <label class="{{ $labelForm }}" for="field-kkm">
                            KKM <span class="{{ $wajib }}" aria-hidden="true">*</span>
                        </label>
                        <input type="number" id="field-kkm" name="kkm" class="{{ $masukan }} font-bold font-mono"
                               value="{{ old('kkm', $bank->kkm ?? 75) }}" min="0" max="100" :required="!isSurvey"
                               @error('kkm') aria-invalid="true" aria-describedby="err-kkm" @enderror>
                        @error('kkm')
                            <div class="{{ $galat }}" id="err-kkm" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Agama --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3" x-show="!isSurvey">
                        <label class="{{ $labelForm }}" for="field-agama">Agama</label>
                        <select id="field-agama" name="soal_agama" class="{{ $kendali }}">
                            @php $agamaTerpilih = old('soal_agama', $bank->soal_agama); @endphp
                            <option value="" {{ $agamaTerpilih ? '' : 'selected' }}>Umum (Semua Agama)</option>
                            @foreach (['ISLAM' => 'Islam', 'KRISTEN' => 'Kristen', 'KATOLIK' => 'Katolik', 'HINDU' => 'Hindu', 'BUDDHA' => 'Buddha', 'KONGHUCU' => 'Konghucu'] as $kode => $nama)
                                <option value="{{ $kode }}" {{ $agamaTerpilih === $kode ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                        <span class="{{ $bantu }}">Kosongkan bila berlaku untuk semua agama.</span>
                    </div>
                </div>
            </section>

            {{-- Info Cakupan Universal untuk Mode Survei --}}
            <section class="p-4 sm:p-5" x-show="isSurvey" x-cloak>
                <div class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                    <i class="ri-global-line mt-0.5 shrink-0 text-base text-emerald-600" aria-hidden="true"></i>
                    <div>
                        <strong class="block font-bold">Berlaku untuk Semua Siswa (Lintas Tingkat, Kelas &amp; Agama)</strong>
                        <span class="text-emerald-800/90">Bank Survei Karakter dan Sulingjar tidak dibatasi oleh level/kelas tertentu maupun Kartu Soal kognitif, sehingga dapat langsung ditautkan ke jadwal ujian mana pun.</span>
                    </div>
                </div>
            </section>

            {{-- Seksi 2: Cakupan Kelas Peserta --}}
            <section class="p-4 sm:p-5" x-show="!isSurvey">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary-500/10 text-xs font-bold text-primary-600 dark:text-primary-400">2</span>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Cakupan Kelas Peserta Ujian</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-admin::badge variant="info" aria-live="polite">
                            <i class="ri ri-checkbox-line"></i><span id="classroom-selected-count">0</span> kelas dipilih
                        </x-admin::badge>
                        <x-admin::button variant="outline" size="xs" @click="setAllClassrooms(true)">
                            Pilih Semua
                        </x-admin::button>
                        <x-admin::button variant="secondary" size="xs" @click="setAllClassrooms(false)">
                            Kosongkan
                        </x-admin::button>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-2" id="classroom-checkbox-list">
                    @foreach ($classrooms ?? [] as $cls)
                        <label class="classroom-item col-span-6 flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink transition hover:border-primary-500/40 hover:bg-surface-muted has-[:checked]:border-primary-500 has-[:checked]:bg-primary-500/10 has-[:checked]:text-primary-700 dark:has-[:checked]:text-primary-400 sm:col-span-4 md:col-span-3 lg:col-span-2" data-level="{{ $cls->level }}">
                            <input type="checkbox" name="classrooms_scope[]" value="{{ $cls->id }}"
                                   class="h-4 w-4 shrink-0 rounded border-line-strong accent-primary-600" {{ in_array((int) $cls->id, $selectedClassrooms, true) ? 'checked' : '' }}>
                            <span class="truncate">{{ $cls->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="{{ $bantu }} mt-2">Daftar otomatis mengikuti Tingkat Kelas yang dipilih di atas.</p>
            </section>

            {{-- Seksi 3: Kisi-kisi (Kartu Soal) --}}
            <section class="p-4 sm:p-5" x-show="!isSurvey">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary-500/10 text-xs font-bold text-primary-600 dark:text-primary-400">3</span>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Kisi-kisi Rencana (Kartu Soal)</h3>
                    </div>
                    <x-admin::button variant="outline" size="xs" icon="ri ri-download-line" @click="ambilDariKartu()">
                        Ambil Kuota dari Kartu Soal
                    </x-admin::button>
                </div>

                <label class="sr-only" for="select-kartu-soal">Hubungkan dengan Kartu Soal</label>
                <select name="kartu_soal_id" id="select-kartu-soal" class="{{ $kendali }}"
                        data-selected="{{ old('kartu_soal_id', $bank->kartu_soal_id) }}"
                        @error('kartu_soal_id') aria-invalid="true" aria-describedby="err-kartu" @enderror>
                    <option value="">— Tidak dihubungkan (Opsional) —</option>
                    @foreach ($kartuSoals ?? [] as $ks)
                        <option value="{{ $ks->id }}" {{ old('kartu_soal_id', $bank->kartu_soal_id) == $ks->id ? 'selected' : '' }}>
                            {{ $ks->judul }} ({{ $ks->status }})
                        </option>
                    @endforeach
                </select>
                @error('kartu_soal_id')
                    <div class="{{ $galat }}" id="err-kartu" role="alert">{{ $message }}</div>
                @enderror
                <span class="{{ $bantu }}" id="kartu-filter-hint">
                    Daftar kartu soal otomatis mengikuti <strong>Mata Pelajaran</strong> dan <strong>Guru Pengampu</strong> yang dipilih.
                </span>
                <span class="{{ $bantu }}">Tombol <strong>Ambil Kuota</strong> menyalin jumlah butir rencana kartu soal ke tabel komposisi di bawah.</span>
            </section>
        </div>
    </x-admin::card>

    {{-- ── 4. Komposisi Kuota & Bobot (Reguler) ───────────────────────────── --}}
    <x-admin::card title="Komposisi Kuota & Bobot Butir Soal" icon="ri ri-equalizer-line" class="mb-5 overflow-hidden" padding="p-0" x-show="!isSurvey">
        <x-slot:actions>
            <div>
                <template x-if="totalBobot === 100">
                    <x-admin::badge variant="success" class="font-bold">
                        <i class="ri ri-checkbox-circle-line me-1"></i>Bobot valid 100%
                    </x-admin::badge>
                </template>
                <template x-if="totalBobot !== 100">
                    <x-admin::badge variant="danger" class="font-bold">
                        <i class="ri ri-error-warning-fill me-1"></i>
                        Total bobot <span x-text="totalBobot"></span>% — harus 100%
                    </x-admin::badge>
                </template>
            </div>
        </x-slot:actions>
        <div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                            <th scope="col" class="px-4 py-2.5 text-left font-semibold">Jenis Butir Soal</th>
                            <th scope="col" class="px-4 py-2.5 text-center font-semibold">Jumlah Dibuat</th>
                            <th scope="col" class="px-4 py-2.5 text-center font-semibold">Butir Ditampilkan</th>
                            <th scope="col" class="px-4 py-2.5 text-center font-semibold">Bobot (%)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($jenisButir as $j)
                            <tr class="transition-colors hover:bg-surface-muted">
                                <th scope="row" class="px-4 py-2.5 text-left font-normal align-middle">
                                    <span class="flex min-w-[10rem] items-center gap-2.5">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $j['dot'] }} ring-4 {{ $j['ring'] }}" aria-hidden="true"></span>
                                        <span>
                                            <span class="block text-xs font-bold leading-tight text-ink-strong">{{ $j['nomor'] }}. {{ $j['nama'] }}</span>
                                            <span class="block text-[0.68rem] leading-tight text-ink-muted">{{ $j['ket'] }}</span>
                                        </span>
                                    </span>
                                </th>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number" min="0" inputmode="numeric"
                                           class="{{ $kotak }}"
                                           name="quota_config[jml_{{ $j['key'] }}]"
                                           x-model="jml_{{ $j['key'] }}"
                                           aria-label="Jumlah butir {{ $j['nama'] }} yang dibuat">
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number" min="0" inputmode="numeric"
                                           class="{{ $kotak }}"
                                           name="quota_config[tampil_{{ $j['key'] }}]"
                                           x-model="tampil_{{ $j['key'] }}"
                                           aria-label="Jumlah butir {{ $j['nama'] }} yang ditampilkan">
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <input type="number" min="0" max="100" inputmode="numeric"
                                           class="{{ $kotak }}"
                                           name="quota_config[bobot_{{ $j['key'] }}]"
                                           x-model="bobot_{{ $j['key'] }}"
                                           aria-label="Bobot persen butir {{ $j['nama'] }}">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-line bg-surface-muted font-bold">
                            <th scope="row" class="px-4 py-2.5 text-left text-xs text-ink-strong">Total</th>
                            <td class="px-4 py-2.5 text-center">
                                <span class="text-sm font-extrabold font-mono tabular-nums text-ink-strong" x-text="totalSoal"></span>
                                <span class="block text-[0.68rem] font-normal text-ink-muted">butir</span>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="text-sm font-extrabold font-mono tabular-nums text-ink-strong" x-text="totalTampil"></span>
                                <span class="block text-[0.68rem] font-normal text-ink-muted">butir</span>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="text-sm font-extrabold font-mono tabular-nums"
                                      :class="totalBobot === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                      x-text="totalBobot + '%'"></span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-line px-4 py-3">
                <label class="flex items-center gap-1.5 text-xs font-semibold text-ink-strong" for="field-opsi">
                    <i class="ri ri-list-ordered text-primary-500"></i> Opsi Jawaban Pilihan Ganda
                </label>
                <select id="field-opsi" name="options_count" class="{{ $kendali }} max-w-[14rem]" x-model="opsiCount">
                    <option value="5">5 Opsi (A – E)</option>
                    <option value="4">4 Opsi (A – D)</option>
                    <option value="3">3 Opsi (A – C)</option>
                </select>
                <span class="text-xs leading-snug text-ink-muted">Hanya berlaku untuk butir Pilihan Ganda.</span>
            </div>
        </div>
    </x-admin::card>

    {{-- ── 4b. Komposisi Butir Survei (Karakter / Sulingjar) ──────────────── --}}
    <x-admin::card title="Komposisi Butir Survei (Non-Kognitif)" icon="ri ri-survey-line" class="mb-5 overflow-hidden" padding="p-0" x-show="isSurvey" x-cloak>
        <x-slot:actions>
            <x-admin::badge variant="success" class="font-bold">
                <i class="ri ri-information-line me-1"></i>Tanpa Bobot &amp; Tanpa KKM
            </x-admin::badge>
        </x-slot:actions>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Format Pernyataan Survei</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Jumlah Dibuat</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Butir Ditampilkan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ([
                        ['key' => 'likert',    'nama' => '1. Skala Likert',    'ket' => 'Sangat Tidak Setuju – Sangat Setuju', 'dot' => 'bg-indigo-600'],
                        ['key' => 'frekuensi', 'nama' => '2. Skala Frekuensi', 'ket' => 'Tidak Pernah – Selalu',               'dot' => 'bg-emerald-600'],
                        ['key' => 'kondisi',   'nama' => '3. Pilihan Kondisi', 'ket' => 'Pengalaman / kondisi nyata',          'dot' => 'bg-amber-600'],
                        ['key' => 'ya_tidak',  'nama' => '4. Ya / Tidak',      'ket' => 'Keberadaan fasilitas / pengalaman',   'dot' => 'bg-sky-600'],
                    ] as $sj)
                        <tr class="transition-colors hover:bg-surface-muted">
                            <th scope="row" class="px-4 py-2.5 text-left font-normal">
                                <span class="flex items-center gap-2.5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $sj['dot'] }}" aria-hidden="true"></span>
                                    <span>
                                        <span class="block text-xs font-bold text-ink-strong">{{ $sj['nama'] }}</span>
                                        <span class="block text-[0.68rem] text-ink-muted">{{ $sj['ket'] }}</span>
                                    </span>
                                </span>
                            </th>
                            <td class="px-4 py-2.5 text-center">
                                <input type="number" min="0" inputmode="numeric" class="{{ $kotak }}"
                                       name="quota_config[jml_{{ $sj['key'] }}]"
                                       x-model="jml_{{ $sj['key'] }}" :disabled="!isSurvey">
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <input type="number" min="0" inputmode="numeric" class="{{ $kotak }}"
                                       name="quota_config[tampil_{{ $sj['key'] }}]"
                                       x-model="tampil_{{ $sj['key'] }}" :disabled="!isSurvey">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-line bg-surface-muted">
                        <th scope="row" class="px-4 py-2.5 text-left text-xs font-bold uppercase tracking-wider text-ink-strong">Total Pernyataan Survei</th>
                        <td class="px-4 py-2.5 text-center text-sm font-extrabold font-mono tabular-nums text-ink-strong" x-text="totalSurveiSoal"></td>
                        <td class="px-4 py-2.5 text-center text-sm font-extrabold font-mono tabular-nums text-ink-strong" x-text="totalSurveiTampil"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="border-t border-line px-4 py-3 text-xs text-ink-muted">
            Setelah bank survei dibuat, buka <strong>Kelola Soal</strong> untuk menambah pernyataan menggunakan editor survei reflektif (preset skala otomatis, pilihan dimensi Profil Lulusan / Sulingjar, tanpa kunci benar/salah).
        </div>
    </x-admin::card>

    {{-- ── Bilah Aksi ─────────────────────────────────────────────────────── --}}
    <div class="sticky bottom-3 z-20 max-md:static flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line-strong bg-surface/95 px-4 py-3 shadow-pop backdrop-blur-md">
        <span class="text-xs text-ink-muted">
            Kolom bertanda <span class="{{ $wajib }}">*</span> wajib diisi. Pastikan total bobot tepat 100%.
        </span>
        <div class="flex items-center gap-2">
            <x-admin::button variant="secondary" size="sm" icon="ri ri-close-line" href="{{ route('cbt.admin.bank_soal') }}">
                Batal
            </x-admin::button>
            <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-save-line"
                x-bind:disabled="{{ !empty($isLocked) ? 'true' : 'false' }}">
                Simpan Bank Soal
            </x-admin::button>
        </div>
    </div>
</form>

</div>
@endsection

@push('scripts')
{{-- Konfigurasi server untuk modul JS form tambah bank soal (resources/js/cbt/banksoal/). --}}
<script id="cbt-add-bank-config" type="application/json">
{!! json_encode([
    'KARTU_LIST' => $kartuMeta ?? [],
    'KARTU_QUOTA' => $kartuKuota ?? [],
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@vite(['resources/js/cbt/banksoal/add.js'])
@endpush
