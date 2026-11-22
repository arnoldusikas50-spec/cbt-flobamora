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

    // ── Kosakata Tailwind: tombol, kendali, label, dan pesan galat ──────────
    $btnDasar  = 'inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold no-underline shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnAksen  = $btnDasar.' border border-primary-500 bg-surface text-primary-700 hover:bg-primary-600 hover:text-white dark:bg-slate-800 dark:text-primary-400 dark:hover:bg-primary-600 dark:hover:text-white focus-visible:ring-primary-500';

    $kendali   = 'w-full rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-7 text-sm text-default shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
    $masukan   = 'w-full rounded-lg border border-line bg-surface px-2.5 py-1.5 text-sm text-default shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
    $kotak     = 'mx-auto w-28 rounded-lg border border-line bg-surface px-2 py-1 text-center text-xs font-bold tabular-nums text-default shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';

    $labelForm = 'mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200';
    $wajib     = 'font-bold text-rose-600 dark:text-rose-400';
    $bantu     = 'mt-1.5 block text-[0.7rem] leading-snug text-slate-400 dark:text-slate-400';
    // Kelas "text-danger font-semibold mt-0.5" dipertahankan: kontrak QuestionBankUiUxTest.
    $galat     = 'text-danger font-semibold mt-0.5 text-[0.7rem]';
@endphp

@section('title'){{ $pageTitle }}@endsection
@section('page-title'){{ $pageTitle }}@endsection
@section('page-icon', 'bi-pencil-square')
@section('page-subtitle'){{ $isEdit ? 'Ubah pengaturan paket bank soal dan komposisi bobot' : 'Buat paket bank soal baru dengan komposisi kuota butir soal' }}@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.bank_soal') }}">Bank Soal</a></li>
    <li class="breadcrumb-item active">{{ $pageTitle }}</li>
@endsection

@section('page-actions')
    <a href="{{ route('cbt.admin.bank_soal') }}" class="{{ $btnNetral }}">
        <i class="bi bi-arrow-left"></i>Kembali
    </a>
@endsection

@section('content')
<div class="fade-in-up" x-data="{
    currentLevel: '{{ $currentLevel }}',
    opsiCount: {{ old('options_count', $quotas['opsi'] ?? 5) }},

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
    }
}">

@if(!empty($isLocked))
    <div class="mb-4 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill shrink-0 text-lg" aria-hidden="true"></i>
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

    {{-- ── 1. Informasi Dasar ─────────────────────────────────────────────── --}}
    <x-admin::card class="border-primary mb-4" padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
            <h6 class="card-title">
                <i class="bi bi-card-heading"></i> Informasi Dasar Paket Soal
            </h6>
            @if($isEdit && $bank->code)
                <x-admin::badge variant="primary">{{ $bank->code }}</x-admin::badge>
            @endif
        </div>
        <div class="p-4">
            <div class="grid grid-cols-12 gap-3">

                {{-- Kode Bank Soal --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-code">
                        <i class="bi bi-upc-scan text-primary-500"></i> Kode Bank Soal <span class="{{ $wajib }}" aria-hidden="true">*</span>
                    </label>
                    <input type="text" id="field-code" name="code"
                           class="{{ $masukan }} font-mono font-bold uppercase"
                           placeholder="Cth: PAS-BIO-2026"
                           value="{{ old('code', $bank->code) }}" required maxlength="40"
                           @error('code') aria-invalid="true" aria-describedby="err-code" @enderror>
                    @error('code')
                        <div class="{{ $galat }}" id="err-code" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Nama Paket Soal --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-name">
                        <i class="bi bi-tag text-primary-500"></i> Nama Paket Soal <span class="{{ $wajib }}" aria-hidden="true">*</span>
                    </label>
                    <input type="text" id="field-name" name="name" class="{{ $masukan }} font-semibold"
                           placeholder="Cth: Biologi Kelas X Asesmen"
                           value="{{ old('name', $bank->name) }}" required
                           @error('name') aria-invalid="true" aria-describedby="err-name" @enderror>
                    @error('name')
                        <div class="{{ $galat }}" id="err-name" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Mata Pelajaran --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-subject">
                        <i class="bi bi-book text-primary-500"></i> Mata Pelajaran <span class="{{ $wajib }}" aria-hidden="true">*</span>
                    </label>
                    <select id="field-subject" name="subject_id" class="{{ $kendali }}" required
                            @error('subject_id') aria-invalid="true" aria-describedby="err-subject" @enderror>
                        <option value="">— Pilih Mata Pelajaran —</option>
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
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-teacher">
                        <i class="bi bi-person-badge text-primary-500"></i> Guru Pengampu <span class="{{ $wajib }}" aria-hidden="true">*</span>
                    </label>
                    <select id="field-teacher" name="teacher_id" class="{{ $kendali }}" required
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
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="select-level">
                        <i class="bi bi-layers text-primary-500"></i> Tingkat Kelas <span class="{{ $wajib }}" aria-hidden="true">*</span>
                    </label>
                    <select id="select-level" name="level" class="{{ $kendali }}" required
                            x-model="currentLevel" @change="onLevelChange()">
                        @foreach ($levels ?? ['10','11','12'] as $l)
                            <option value="{{ $l }}" {{ (string) $currentLevel === (string) $l ? 'selected' : '' }}>
                                Tingkat / Kelas {{ $l }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Jenis Ujian --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-examtype">
                        <i class="bi bi-clipboard-data text-primary-500"></i> Jenis Ujian
                    </label>
                    <select id="field-examtype" name="exam_type_id" class="{{ $kendali }}">
                        <option value="">— Pilih Jenis Ujian —</option>
                        @foreach ($examTypes ?? [] as $et)
                            <option value="{{ $et->id }}" {{ old('exam_type_id', $bank->exam_type_id) == $et->id ? 'selected' : '' }}>
                                {{ $et->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Sub-tes / Kategori --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-subtes">
                        <i class="bi bi-diagram-2 text-primary-500"></i> Sub-tes / Kategori
                    </label>
                    <select id="field-subtes" name="subtes_code" class="{{ $kendali }}">
                        @foreach ($subtesOptions ?? [] as $code => $label)
                            <option value="{{ $code }}" {{ old('subtes_code', $bank->subtes_code ?? 'GENERAL') == $code ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- KKM --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-kkm">
                        <i class="bi bi-award text-primary-500"></i> KKM <span class="{{ $wajib }}" aria-hidden="true">*</span>
                    </label>
                    <input type="number" id="field-kkm" name="kkm" class="{{ $masukan }} font-bold"
                           value="{{ old('kkm', $bank->kkm ?? 75) }}" min="0" max="100" required
                           @error('kkm') aria-invalid="true" aria-describedby="err-kkm" @enderror>
                    @error('kkm')
                        <div class="{{ $galat }}" id="err-kkm" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Agama --}}
                <div class="col-span-12 md:col-span-6 lg:col-span-4">
                    <label class="{{ $labelForm }}" for="field-agama">
                        <i class="bi bi-shield-check text-primary-500"></i> Agama
                    </label>
                    <select id="field-agama" name="soal_agama" class="{{ $kendali }}">
                        @php $agamaTerpilih = old('soal_agama', $bank->soal_agama); @endphp
                        <option value="" {{ $agamaTerpilih ? '' : 'selected' }}>Umum (Semua Agama)</option>
                        @foreach (['ISLAM' => 'Islam', 'KRISTEN' => 'Kristen', 'KATOLIK' => 'Katolik', 'HINDU' => 'Hindu', 'BUDDHA' => 'Buddha', 'KONGHUCU' => 'Konghucu'] as $kode => $nama)
                            <option value="{{ $kode }}" {{ $agamaTerpilih === $kode ? 'selected' : '' }}>{{ $nama }}</option>
                        @endforeach
                    </select>
                    <span class="{{ $bantu }}">Kosongkan bila soal berlaku untuk seluruh agama.</span>
                </div>

            </div>
        </div>
    </x-admin::card>

    {{-- ── 2. Cakupan Kelas Peserta ───────────────────────────────────────── --}}
    <x-admin::card class="border-info mb-4" padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold flex-wrap gap-3">
            <h6 class="card-title">
                <i class="bi bi-people-fill"></i> Cakupan Kelas Peserta Ujian
                <span class="{{ $wajib }}" aria-hidden="true">*</span>
            </h6>
            <div class="flex items-center gap-2">
                <x-admin::badge variant="info" aria-live="polite">
                    <i class="bi bi-check2-square"></i><span id="classroom-selected-count">0</span> kelas dipilih
                </x-admin::badge>
                <button type="button" class="{{ $btnAksen }}" @click="setAllClassrooms(true)">
                    Pilih Semua
                </button>
                <button type="button" class="{{ $btnNetral }}" @click="setAllClassrooms(false)">
                    Kosongkan
                </button>
            </div>
        </div>
        <div class="p-4">
            <p class="mb-3 mt-0 text-[0.7rem] leading-snug text-slate-400 dark:text-slate-400">
                <i class="bi bi-info-circle me-1"></i>
                Daftar otomatis terfilter mengikuti <b>Tingkat Kelas</b> yang Anda pilih di atas.
                Tombol <b>Pilih Semua</b> hanya menandai kelas yang tampil pada tingkat tersebut.
            </p>
            <div class="grid grid-cols-12 gap-2" id="classroom-checkbox-list">
                @foreach ($classrooms ?? [] as $cls)
                    <label class="classroom-item col-span-6 flex min-h-10 cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:checked]:text-primary-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-750 dark:has-[:checked]:border-primary-500 dark:has-[:checked]:bg-primary-950/40 dark:has-[:checked]:text-primary-300 sm:col-span-4 md:col-span-3 lg:col-span-2" data-level="{{ $cls->level }}">
                        <input type="checkbox" name="classrooms_scope[]" value="{{ $cls->id }}"
                               class="h-4 w-4 shrink-0 rounded border-line accent-primary-600 dark:border-slate-600" {{ in_array((int) $cls->id, $selectedClassrooms, true) ? 'checked' : '' }}>
                        <span class="truncate">{{ $cls->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </x-admin::card>

    {{-- ── 3. Kisi-kisi (Kartu Soal) ──────────────────────────────────────── --}}
    <x-admin::card class="border-warning mb-4" padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold flex-wrap gap-3">
            <h6 class="card-title">
                <i class="bi bi-collection"></i> Kisi-kisi Rencana (Kartu Soal)
            </h6>
            <button type="button" class="{{ $btnAksen }}" @click="ambilDariKartu()">
                <i class="bi bi-download"></i>Ambil Kuota dari Kartu Soal
            </button>
        </div>
        <div class="p-4">
            <label class="{{ $labelForm }}" for="select-kartu-soal">
                <i class="bi bi-link-45deg text-primary-500"></i> Hubungkan dengan Kartu Soal
            </label>
            <select name="kartu_soal_id" id="select-kartu-soal" class="{{ $kendali }}"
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
            <span class="{{ $bantu }}">
                <i class="bi bi-info-circle me-1"></i>
                Tombol <b>Ambil Kuota</b> menyalin jumlah butir rencana kartu soal ke tabel komposisi di bawah.
            </span>
        </div>
    </x-admin::card>

    {{-- ── 4. Komposisi Kuota & Bobot ─────────────────────────────────────── --}}
    <x-admin::card class="border-success mb-4" padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold flex-wrap gap-3">
            <h6 class="card-title">
                <i class="bi bi-sliders2"></i> Komposisi Kuota &amp; Bobot Butir Soal
            </h6>
            <div>
                <template x-if="totalBobot === 100">
                    <x-admin::badge variant="success" class="font-bold">
                        <i class="bi bi-check2-circle me-1"></i>Bobot valid 100%
                    </x-admin::badge>
                </template>
                <template x-if="totalBobot !== 100">
                    <x-admin::badge variant="danger" class="font-bold">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Total bobot <span x-text="totalBobot"></span>% — harus 100%
                    </x-admin::badge>
                </template>
            </div>
        </div>
        <div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-line bg-slate-50/80 text-[0.7rem] uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">
                            <th scope="col" class="px-3 py-2.5 text-left font-bold">Jenis Butir Soal</th>
                            <th scope="col" class="px-3 py-2.5 text-center font-bold">Jumlah Dibuat</th>
                            <th scope="col" class="px-3 py-2.5 text-center font-bold">Butir Ditampilkan</th>
                            <th scope="col" class="px-3 py-2.5 text-center font-bold">Bobot (%)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line dark:divide-slate-800">
                        @foreach ($jenisButir as $j)
                            <tr class="transition-colors hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                <th scope="row" class="px-3 py-2.5 text-left font-normal align-middle">
                                    <span class="flex min-w-[10rem] items-center gap-2.5">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $j['dot'] }} ring-4 {{ $j['ring'] }}" aria-hidden="true"></span>
                                        <span>
                                            <span class="block text-xs font-bold leading-tight text-slate-900 dark:text-slate-100">{{ $j['nomor'] }}. {{ $j['nama'] }}</span>
                                            <span class="block text-[0.68rem] leading-tight text-slate-500 dark:text-slate-400">{{ $j['ket'] }}</span>
                                        </span>
                                    </span>
                                </th>
                                <td class="px-3 py-2.5 text-center">
                                    <input type="number" min="0" inputmode="numeric"
                                           class="{{ $kotak }}"
                                           name="quota_config[jml_{{ $j['key'] }}]"
                                           x-model="jml_{{ $j['key'] }}"
                                           aria-label="Jumlah butir {{ $j['nama'] }} yang dibuat">
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <input type="number" min="0" inputmode="numeric"
                                           class="{{ $kotak }}"
                                           name="quota_config[tampil_{{ $j['key'] }}]"
                                           x-model="tampil_{{ $j['key'] }}"
                                           aria-label="Jumlah butir {{ $j['nama'] }} yang ditampilkan">
                                </td>
                                <td class="px-3 py-2.5 text-center">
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
                        <tr class="border-t-2 border-line bg-slate-50/80 font-bold dark:border-slate-700 dark:bg-slate-800/80">
                            <th scope="row" class="px-3 py-2.5 text-left text-xs text-slate-700 dark:text-slate-200">Total</th>
                            <td class="px-3 py-2.5 text-center">
                                <span class="text-sm font-extrabold tabular-nums text-slate-900 dark:text-slate-100" x-text="totalSoal"></span>
                                <span class="block text-[0.68rem] font-normal text-slate-500 dark:text-slate-400">butir</span>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="text-sm font-extrabold tabular-nums text-slate-900 dark:text-slate-100" x-text="totalTampil"></span>
                                <span class="block text-[0.68rem] font-normal text-slate-500 dark:text-slate-400">butir</span>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="text-sm font-extrabold tabular-nums"
                                      :class="totalBobot === 100 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                      x-text="totalBobot + '%'"></span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="flex flex-wrap items-center gap-3 border-t border-line p-3 dark:border-slate-700">
                <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200" for="field-opsi">
                    <i class="bi bi-list-ol text-primary-500"></i> Opsi Jawaban Pilihan Ganda
                </label>
                <select id="field-opsi" name="options_count" class="{{ $kendali }} max-w-[14rem]" x-model="opsiCount">
                    <option value="5">5 Opsi (A – E)</option>
                    <option value="4">4 Opsi (A – D)</option>
                    <option value="3">3 Opsi (A – C)</option>
                </select>
                <span class="text-[0.7rem] leading-snug text-slate-400 dark:text-slate-400">Hanya berlaku untuk butir Pilihan Ganda.</span>
            </div>
        </div>
    </x-admin::card>

    {{-- ── Bilah Aksi ─────────────────────────────────────────────────────── --}}
    <div class="sticky bottom-3 z-20 max-md:static flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface/90 px-4 py-3 shadow-xl backdrop-blur-md dark:border-slate-800 dark:bg-slate-900/90">
        <span class="text-xs text-slate-500 dark:text-slate-400">
            Kolom bertanda <span class="{{ $wajib }}">*</span> wajib diisi. Pastikan total bobot tepat 100%.
        </span>
        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.admin.bank_soal') }}" class="{{ $btnNetral }}">
                <i class="bi bi-x-lg"></i>Batal
            </a>
            <button type="submit" class="{{ $btnUtama }} px-4"
                    :disabled="{{ !empty($isLocked) ? 'true' : 'false' }}">
                <i class="bi bi-floppy"></i> Simpan Bank Soal
            </button>
        </div>
    </div>
</form>

</div>
@endsection

@push('scripts')
<script>
    // ── Filter Kelas Peserta Berdasarkan Tingkat Level ───────────────────────
    function onLevelChange() {
        const level = document.getElementById('select-level').value;
        document.querySelectorAll('.classroom-item').forEach(el => {
            const clsLevel = el.getAttribute('data-level');
            el.style.display = (!level || clsLevel === level) ? 'flex' : 'none';
        });
        updateClassroomCount();
    }

    // ── Penghitung kelas terpilih + aksi massal (hanya item yang tampil) ─────
    function checkedClassroomInputs() {
        return document.querySelectorAll('input[name="classrooms_scope[]"]:checked');
    }

    function updateClassroomCount() {
        const el = document.getElementById('classroom-selected-count');
        if (el) el.textContent = checkedClassroomInputs().length;
    }

    function setAllClassrooms(checked) {
        document.querySelectorAll('.classroom-item').forEach(el => {
            if (el.style.display === 'none') return;
            const input = el.querySelector('input[type="checkbox"]');
            if (input) input.checked = checked;
        });
        updateClassroomCount();
    }

    document.addEventListener('DOMContentLoaded', () => {
        onLevelChange();
        document.querySelectorAll('input[name="classrooms_scope[]"]').forEach(input => {
            input.addEventListener('change', updateClassroomCount);
        });
    });

    // ── Ambil Kuota dari Kartu Soal ──────────────────────────────────────────
    // Komposisi tiap kartu sudah dihitung server lewat Kartusoal::quotaConfigFromItems().
    const KARTU_QUOTA = @json($kartuKuota ?? []);
    const JENIS_QUOTA = ['pg', 'kompleks', 'jodohkan', 'isian', 'esai'];

    function isetNilai(nama, nilai) {
        const el = document.querySelector(`[name="${nama}"]`);
        if (!el) return;
        el.value = String(nilai);
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function jumlahKuota(kuota, bagian) {
        return JENIS_QUOTA.reduce((total, jenis) => total + (Number(kuota[`${bagian}_${jenis}`]) || 0), 0);
    }

    function isiKuotaDariKartu(kuota) {
        if (kuota.opsi) {
            isetNilai('options_count', kuota.opsi);
        }

        JENIS_QUOTA.forEach((jenis) => {
            ['jml', 'tampil', 'bobot'].forEach((bagian) => {
                isetNilai(`quota_config[${bagian}_${jenis}]`, Number(kuota[`${bagian}_${jenis}`]) || 0);
            });
        });
    }

    function ambilDariKartu() {
        const pilihan = document.getElementById('select-kartu-soal');
        const kartuId = pilihan.value;

        if (!kartuId) {
            cbtToast('warning', 'Silakan pilih Kartu Soal terlebih dahulu.');
            return;
        }

        const judul = pilihan.options[pilihan.selectedIndex].text;
        const kuota = KARTU_QUOTA[kartuId];
        const totalButir = kuota ? jumlahKuota(kuota, 'jml') : 0;

        if (totalButir === 0) {
            cbtToast('warning', `${judul} belum memiliki butir rencana soal, jadi kuota tidak bisa diambil. Lengkapi kartu soal tersebut terlebih dahulu.`);
            return;
        }

        cbtConfirm(
            `Isian jumlah, tampil, dan bobot akan diganti mengikuti rencana "${judul}".`,
            { title: 'Ambil Kuota Kartu Soal?', okText: 'Ya, Sesuaikan', icon: 'question' }
        ).then((disetujui) => {
            if (!disetujui) return;

            isiKuotaDariKartu(kuota);

            const totalBobot = jumlahKuota(kuota, 'bobot');
            cbtToast(
                totalBobot === 100 ? 'success' : 'warning',
                totalBobot === 100
                    ? `${totalButir} butir rencana diambil dari kartu soal, akumulasi bobot ${totalBobot}%.`
                    : `${totalButir} butir rencana diambil dari kartu soal, tetapi akumulasi bobot ${totalBobot}%. Atur bobot tiap jenis agar total 100%.`
            );
        });
    }

    // ── Validasi Form Submit ────────────────────────────────────────────────
    document.getElementById('formBankSoal').addEventListener('submit', function (e) {
        // Minimal satu kelas peserta wajib dipilih; tanpa itu bank tidak terpakai ujian.
        if (checkedClassroomInputs().length === 0) {
            e.preventDefault();
            cbtToast('warning', 'Pilih setidaknya satu kelas peserta ujian.');
            const daftar = document.getElementById('classroom-checkbox-list');
            if (daftar) daftar.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }

        // Simpan tetap berjalan sebagai form POST biasa; tampilkan spinner sampai
        // halaman berganti supaya tombol tidak tampak mati saat server memproses.
        this.querySelectorAll('button[type="submit"]').forEach(btn => {
            btn.disabled = true;
            btn.innerHTML = '<span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-white/40 border-t-white" role="status" aria-hidden="true"></span> Menyimpan…';
        });

        return true;
    });
</script>
@endpush
