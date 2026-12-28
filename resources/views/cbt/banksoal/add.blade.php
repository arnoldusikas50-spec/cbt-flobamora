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
                            Mata Pelajaran <span class="{{ $wajib }}" aria-hidden="true">*</span>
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
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-teacher">
                            Guru Pengampu <span class="{{ $wajib }}" aria-hidden="true">*</span>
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
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="select-level">
                            Tingkat Kelas <span class="{{ $wajib }}" aria-hidden="true">*</span>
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

                    {{-- KKM --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
                        <label class="{{ $labelForm }}" for="field-kkm">
                            KKM <span class="{{ $wajib }}" aria-hidden="true">*</span>
                        </label>
                        <input type="number" id="field-kkm" name="kkm" class="{{ $masukan }} font-bold font-mono"
                               value="{{ old('kkm', $bank->kkm ?? 75) }}" min="0" max="100" required
                               @error('kkm') aria-invalid="true" aria-describedby="err-kkm" @enderror>
                        @error('kkm')
                            <div class="{{ $galat }}" id="err-kkm" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Agama --}}
                    <div class="col-span-12 md:col-span-6 lg:col-span-3">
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

            {{-- Seksi 2: Cakupan Kelas Peserta --}}
            <section class="p-4 sm:p-5">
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
            <section class="p-4 sm:p-5">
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

    {{-- ── 4. Komposisi Kuota & Bobot ─────────────────────────────────────── --}}
    <x-admin::card title="Komposisi Kuota & Bobot Butir Soal" icon="ri ri-equalizer-line" class="mb-5 overflow-hidden" padding="p-0">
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

        const subjectEl = document.getElementById('field-subject');
        const teacherEl = document.getElementById('field-teacher');
        if (subjectEl) subjectEl.addEventListener('change', () => filterKartuSoal(false));
        if (teacherEl) teacherEl.addEventListener('change', () => filterKartuSoal(false));
        filterKartuSoal(true);
    });

    // ── Filter Kartu Soal Berdasarkan Mapel & Guru Pengampu ──────────────────
    const KARTU_LIST = @json($kartuMeta ?? []);

    function filterKartuSoal(isInitial = false) {
        const select = document.getElementById('select-kartu-soal');
        const subjectEl = document.getElementById('field-subject');
        const teacherEl = document.getElementById('field-teacher');
        const hintEl = document.getElementById('kartu-filter-hint');
        if (!select) return;

        const subjectId = subjectEl && subjectEl.value ? Number(subjectEl.value) : null;
        const teacherId = teacherEl && teacherEl.value ? Number(teacherEl.value) : null;
        const prevValue = isInitial ? (select.dataset.selected || select.value) : select.value;

        let filtered = [];
        if (subjectId && teacherId) {
            filtered = KARTU_LIST.filter(k =>
                Number(k.subject_id) === subjectId && Number(k.teacher_id) === teacherId
            );
        }

        // Bersihkan dan bangun ulang opsi agar konsisten di semua browser (termasuk Safari).
        select.innerHTML = '';
        const placeholder = document.createElement('option');
        placeholder.value = '';
        if (!subjectId || !teacherId) {
            placeholder.textContent = '— Pilih Mata Pelajaran & Guru Pengampu terlebih dahulu —';
        } else if (filtered.length === 0) {
            placeholder.textContent = '— Belum ada kartu soal untuk mapel & guru ini —';
        } else {
            placeholder.textContent = '— Tidak dihubungkan (Opsional) —';
        }
        select.appendChild(placeholder);

        let foundPrev = false;
        filtered.forEach(k => {
            const opt = document.createElement('option');
            opt.value = String(k.id);
            opt.textContent = `${k.judul} (${k.status})`;
            if (prevValue && String(k.id) === String(prevValue)) {
                opt.selected = true;
                foundPrev = true;
            }
            select.appendChild(opt);
        });

        // Saat load awal mode edit, bila kartu lama masih tertaut tapi tidak cocok filter,
        // tetap tampilkan agar pengguna melihat tautan yang sedang aktif.
        if (isInitial && prevValue && !foundPrev) {
            const existing = KARTU_LIST.find(k => String(k.id) === String(prevValue));
            if (existing) {
                const opt = document.createElement('option');
                opt.value = String(existing.id);
                opt.textContent = `${existing.judul} (${existing.status} — terhubung)`;
                opt.selected = true;
                select.appendChild(opt);
            }
        }

        select.disabled = (!subjectId || !teacherId) && !(isInitial && prevValue);

        if (hintEl) {
            if (!subjectId || !teacherId) {
                hintEl.className = 'mt-1 block text-[0.68rem] leading-snug text-ink-muted';
                hintEl.innerHTML = 'Pilih <strong>Mata Pelajaran</strong> dan <strong>Guru Pengampu</strong> terlebih dahulu untuk menampilkan kartu soal terkait.';
            } else if (filtered.length === 0) {
                hintEl.className = 'mt-1 block text-[0.68rem] leading-snug text-amber-600 dark:text-amber-400';
                hintEl.textContent = 'Belum ada kartu soal milik guru pengampu pada mata pelajaran ini.';
            } else {
                hintEl.className = 'mt-1 block text-[0.68rem] leading-snug text-emerald-700 dark:text-emerald-400';
                hintEl.textContent = `Ditemukan ${filtered.length} kartu soal yang sesuai dengan mapel & guru terpilih.`;
            }
        }
    }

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
