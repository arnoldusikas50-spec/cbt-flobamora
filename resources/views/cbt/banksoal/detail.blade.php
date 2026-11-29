@extends('layouts.cbt_admin')

@php
    $questions = $bank->questions ?? collect();
    $pgSoals = $questions->filter(fn($q) => in_array(strtolower($q->question_type?->value ?? (string)$q->question_type), ['pg', 'single_choice']));
    $pg2Soals = $questions->filter(fn($q) => in_array(strtolower($q->question_type?->value ?? (string)$q->question_type), ['pgk', 'pgkk', 'multiple_choice', 'kompleks']));
    $jodohSoals = $questions->filter(fn($q) => in_array(strtolower($q->question_type?->value ?? (string)$q->question_type), ['jodohkan', 'matching']));
    $isianSoals = $questions->filter(fn($q) => in_array(strtolower($q->question_type?->value ?? (string)$q->question_type), ['isian', 'short_answer', 'singkat']));
    $esaiSoals = $questions->filter(fn($q) => in_array(strtolower($q->question_type?->value ?? (string)$q->question_type), ['esai', 'essay']));

    $targetTotal = $bank->getTotalTargetCount();
    $actualTotal = $questions->count();
    $tampilTotal = $bank->getTotalTargetDisplayed();
    $isSelesai = ($actualTotal >= $targetTotal && $targetTotal > 0) || $bank->status_soal == 1;

    // Ringkasan kuota tampil per kelompok jenis (kolom `tampilkan` per butir).
    $tampilPerBucket = $bank->hitungTampil();
    $kelompokTampil = \App\Models\QuestionBank::kelompokTampil();
    $kuotaTampil = [];
    $isiPerJenis = [1 => $pgSoals->count(), 2 => $pg2Soals->count(), 3 => $jodohSoals->count(), 4 => $isianSoals->count(), 5 => $esaiSoals->count()];

    foreach ($kelompokTampil as $kelompok) {
        $kuotaTampil[$kelompok['jenis']] = [
            'target' => $bank->targetTampil($kelompok['jenis']),
            'tampil' => $tampilPerBucket[$kelompok['bucket']] ?? 0,
            'tersimpan' => $isiPerJenis[$kelompok['jenis']] ?? 0,
        ];
    }

    $totalTampil = array_sum(array_column($kuotaTampil, 'tampil'));

    $classroomNames = [];
    if (!empty($bank->classrooms_scope)) {
        $classroomNames = \App\Models\Classroom::whereIn('id', (array)$bank->classrooms_scope)->pluck('name')->all();
    }
@endphp

@section('title')Detail Bank Soal - {{ $bank->code }}@endsection
@section('page-title', 'Detail Bank Soal')
@section('page-icon', 'ri-folder-open-line')
@section('page-subtitle', 'Kelola butir soal, pratinjau konten, dan status kisi-kisi')

{{--
    Preset gaya tombol & permukaan; seluruh warna memakai token desain sistem
    (primary-*, emerald-*, dsb.) supaya tidak ada CSS inline per halaman.
--}}
@php
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold no-underline shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnLembut = $btnDasar.' border border-primary-500 bg-surface text-primary-700 hover:bg-primary-600 hover:text-white dark:bg-slate-800 dark:text-primary-400 dark:hover:bg-primary-600 dark:hover:text-white focus-visible:ring-primary-500';
    $btnInfo   = $btnDasar.' bg-sky-600 text-white hover:bg-sky-700 focus-visible:ring-sky-500';
    $btnSukses = $btnDasar.' bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $btnKecil  = 'inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold no-underline shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $infoUl    = 'divide-y divide-dashed divide-slate-200 dark:divide-slate-700/60';
    $infoLi    = 'flex items-center justify-between py-1.5 text-[0.8rem]';
@endphp

@section('content')
<div x-data="{ tab: 'pg' }">

{{-- ── 1. Card Info & Overview Bank Soal (CI4 Parity: detail.php) ──────────── --}}
<x-admin::card class="mb-4 border-primary" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-850">
        <h5 class="flex items-center text-sm font-bold text-primary-700 dark:text-primary-400">
            <i class="ri ri-information-line me-2 text-base"></i>
            Informasi Paket: {{ $bank->code }} - {{ $bank->name }}
        </h5>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="window.location.reload()" class="{{ $btnNetral }}" title="Reload Halaman">
                <i class="ri ri-refresh-line"></i> Reload
            </button>
            <button type="button" @click="exportBankSoalToWord({{ $bank->id }})" class="{{ $btnUtama }}" title="Download Naskah Soal Word (.docx)">
                <i class="ri ri-file-word-2-line"></i> Download Word
            </button>
            <a href="{{ route('cbt.question_banks.export_backup', $bank->id) }}" class="{{ $btnInfo }}" title="Backup Bank Soal">
                <i class="ri ri-file-zip-line"></i> Backup Bank Soal
            </a>
            @if($bank->kartuSoal)
                <a href="{{ route('cbt.kartu_soal.show', ['id' => $bank->kartuSoal->id, 'view' => 'html']) }}" class="{{ $btnLembut }}" title="Lihat Kisi-kisi Kartu Soal">
                    <i class="ri ri-file-list-3-line"></i> Lihat Kisi-kisi
                </a>
            @endif
            <a href="{{ route('cbt.question_banks.editor', $bank->id) }}" class="{{ $btnSukses }}" title="Buka Editor Soal">
                <i class="ri ri-add-line"></i> Tambah / Edit Soal
            </a>
            <a href="{{ route('cbt.admin.bank_soal') }}" class="{{ $btnNetral }}">
                <i class="ri ri-arrow-left-line"></i> Kembali
            </a>
        </div>
    </div>

    <div class="p-4 text-xs">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
            
            {{-- Kolom Kiri: Metadata Sekolah & Guru --}}
            <div class="md:col-span-5 rounded-xl border border-line bg-slate-50/80 p-3.5 dark:border-slate-750 dark:bg-slate-850">
                <ul class="{{ $infoUl }}">
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Kode Bank Soal:</span>
                        <span class="font-mono text-sm font-bold text-primary-700 dark:text-primary-400">{{ $bank->code }}</span>
                    </li>
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Mata Pelajaran:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $bank->subject?->name ?? '—' }}</span>
                    </li>
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Guru Pengampu:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $bank->teacher?->name ?? 'Admin / Umum' }}</span>
                    </li>
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Tingkat / Kelas:</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300">
                            @if(!empty($classroomNames))
                                {{ implode(', ', $classroomNames) }}
                            @else
                                Kelas {{ $bank->level ?? '-' }}
                            @endif
                        </span>
                    </li>
                </ul>
            </div>

            {{-- Kolom Tengah: Statistik Kuota Soal --}}
            <div class="md:col-span-4 rounded-xl border border-line bg-slate-50/80 p-3.5 dark:border-slate-750 dark:bg-slate-850">
                <ul class="{{ $infoUl }}">
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Total Target Seharusnya:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $targetTotal }} Butir</span>
                    </li>
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Total Soal Dibuat:</span>
                        <span class="text-sm font-bold text-primary-700 dark:text-primary-400">{{ $actualTotal }} Butir</span>
                    </li>
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">Dikirim ke Ujian:</span>
                        <span class="font-bold text-emerald-700 dark:text-emerald-400">{{ $totalTampil }} Butir</span>
                    </li>
                    @if($tampilTotal > 0 && $totalTampil !== $tampilTotal)
                    <li class="py-1 text-[0.7rem] leading-snug text-amber-700 dark:text-amber-400">
                        <i class="ri ri-information-line me-1"></i>
                        Kuota tampil seluruh jenis adalah <strong>{{ $tampilTotal }}</strong> butir, baru
                        <strong>{{ $totalTampil }}</strong> yang ditandai. Pilih butir pada tiap tab di bawah.
                    </li>
                    @elseif($tampilTotal <= 0 && $actualTotal > 0)
                    <li class="py-1 text-[0.7rem] leading-snug text-slate-500 dark:text-slate-400">
                        <i class="ri ri-information-line me-1"></i>
                        Kuota tampil belum ditetapkan, jadi {{ $totalTampil }} butir bertanda dikirim ke ujian.
                    </li>
                    @endif
                    <li class="{{ $infoLi }}">
                        <span class="font-semibold text-slate-500 dark:text-slate-400">KKM Nilai:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $bank->kkm ?? 75 }}</span>
                    </li>
                </ul>
            </div>

            {{-- Kolom Kanan: Status Box Pembuatan Soal (CI4 Parity) --}}
            <div class="md:col-span-3 flex flex-col justify-center items-center text-center p-3.5 rounded-xl border {{ $isSelesai ? 'bg-emerald-50/80 border-emerald-300 dark:bg-emerald-950/30 dark:border-emerald-800/60' : 'bg-amber-50/80 border-amber-300 dark:bg-amber-950/30 dark:border-amber-800/60' }}">
                <span class="text-[0.72rem] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">Status Pembuatan Soal</span>
                <span class="text-base font-extrabold uppercase {{ $isSelesai ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' }}">
                    <i class="ri {{ $isSelesai ? 'ri-checkbox-circle-fill' : 'ri-timer-flash-line' }} me-1"></i>
                    {{ $isSelesai ? 'SELESAI' : 'BELUM SELESAI' }}
                </span>
                <span class="text-[0.68rem] text-slate-500 dark:text-slate-400 mt-1">
                    {{ $isSelesai ? 'Siap digunakan dalam jadwal ujian' : 'Masih dalam proses pengisian' }}
                </span>
            </div>

            {{-- Alert Bantuan (CI4 Parity) --}}
            <div class="md:col-span-12">
                <div class="flex items-center gap-2.5 rounded-xl border border-rose-200/80 bg-rose-50/80 px-3.5 py-2.5 text-xs text-rose-800 shadow-xs dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                    <i class="ri ri-information-fill shrink-0 text-base text-rose-600 dark:text-rose-400"></i>
                    <div>
                        Jika butir soal sudah lengkap namun siswa tidak dapat melihat soal saat ujian, pastikan Anda telah menekan tombol
                        <a href="{{ route('cbt.question_banks.editor', $bank->id) }}" class="font-bold underline text-primary-700 dark:text-primary-400">Simpan Soal</a>
                        pada setiap nomor butir soal di modul editor.
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-admin::card>

{{-- ── 1.5. Card Status Sinkronisasi Kartu Soal (CI4 Parity: detail.php) ──── --}}
@if($bank->kartu_soal_id || $bank->kartuSoal)
<x-admin::card id="sync-notification-card" class="mb-4 border-indigo-200 bg-indigo-50/40" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold bg-indigo-50/80 border-b border-indigo-100 py-2.5 px-4 flex items-center justify-between">
        <h6 class="font-bold text-indigo-900 text-xs mb-0 flex items-center gap-2">
            <i class="ri ri-refresh-line text-indigo-600"></i>
            Status Sinkronisasi dengan Kisi-kisi Kartu Soal
        </h6>
        <div class="flex items-center gap-2">
            <button type="button" id="btn-sync-kartu" @click="syncWithKartu()" class="{{ $btnKecil }} bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500">
                <i class="ri ri-refresh-line"></i> Sinkronkan Sekarang
            </button>
            <a href="{{ route('cbt.kartu_soal.show', ['id' => $bank->kartuSoal?->id ?? $bank->kartu_soal_id, 'view' => 'html']) }}" target="_blank" class="{{ $btnKecil }} border border-primary-500 bg-white text-primary-700 hover:bg-primary-600 hover:text-white focus-visible:ring-primary-500">
                <i class="ri ri-share-box-line"></i> Buka Kisi-kisi
            </a>
        </div>
    </div>
    <div class="p-4 p-3 text-xs" id="sync-status-content">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-100 px-2 py-0.5 text-indigo-800">
                    <i class="ri ri-checkbox-multiple-line me-1"></i> {{ $bank->kartuSoal?->judul ?? 'Kartu Soal Terhubung' }}
                </span>
                <span class="text-slate-600">
                    Target Kisi-kisi: <strong>{{ $bank->kartuSoal?->items?->count() ?? $targetTotal }}</strong> Butir |
                    Soal Tersedia: <strong>{{ $actualTotal }}</strong> Butir
                </span>
            </div>
            <div id="sync-badge-container">
                @if(($bank->kartuSoal?->items?->count() ?? $targetTotal) === $actualTotal && $actualTotal > 0)
                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill me-1"></i> Tersinkron Penuh</x-admin::badge>
                @else
                    <x-admin::badge variant="warning"><i class="ri ri-error-warning-fill me-1"></i> Perlu Sinkronisasi</x-admin::badge>
                @endif
            </div>
        </div>
    </div>
</x-admin::card>
@endif

{{-- ── 2. Tab Navigasi & Tabel Butir Soal (CI4 Parity) ─────────────────────── --}}
<x-admin::card class="border-slate-200" padding="p-0">
    @if($isLocked)
        <div class="flex items-center gap-2 border-b border-amber-200 bg-amber-50 px-4 py-2 text-xs text-amber-800">
            <i class="ri ri-lock-fill"></i>
            <span>Bank soal ini sedang dipakai jadwal ujian aktif. Urutan butir dan penghapusan butir dikunci oleh server.</span>
        </div>
    @endif
    <div class="flex items-center gap-2 border-b border-line bg-surface p-2.5 dark:border-slate-800 dark:bg-slate-850">
        <div class="flex flex-wrap gap-1.5" id="tabSoal" role="tablist" aria-label="Pilih tipe butir soal">
            @php
                $tabs = [
                    ['key'=>'pg',       'jenis'=>1, 'icon'=>'ri-checkbox-multiple-line',         'label'=>'Pilihan Ganda',   'count'=>$pgSoals->count()],
                    ['key'=>'kompleks', 'jenis'=>2, 'icon'=>'ri-checkbox-line',     'label'=>'PG Kompleks',     'count'=>$pg2Soals->count()],
                    ['key'=>'jodoh',    'jenis'=>3, 'icon'=>'ri-shuffle-line',           'label'=>'Menjodohkan',     'count'=>$jodohSoals->count()],
                    ['key'=>'isian',    'jenis'=>4, 'icon'=>'ri-input-field', 'label'=>'Isian Singkat',  'count'=>$isianSoals->count()],
                    ['key'=>'esai',     'jenis'=>5, 'icon'=>'ri-font-size',            'label'=>'Esai / Uraian',  'count'=>$esaiSoals->count()],
                ];
            @endphp
            @foreach ($tabs as $tab)
            <button type="button" role="tab"
                    id="tab-{{ $tab['key'] }}" aria-controls="panel-{{ $tab['key'] }}"
                    :aria-selected="tab === '{{ $tab['key'] }}' ? 'true' : 'false'"
                    :tabindex="tab === '{{ $tab['key'] }}' ? '0' : '-1'"
                    @click="tab = '{{ $tab['key'] }}'; if ('{{ $tab['key'] }}' === 'jodoh') { $nextTick(() => window.drawDetailMatchingLines && window.drawDetailMatchingLines()); }"
                    :class="tab === '{{ $tab['key'] }}' ? 'border-primary-600 bg-primary-600 text-white shadow-xs font-bold' : 'border-line bg-surface text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold no-underline transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                <i class="ri {{ $tab['icon'] }}"></i> {{ $tab['label'] }}
                <span class="inline-flex items-center rounded-full bg-slate-100 px-1.5 text-[0.65rem] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200">{{ $tab['count'] }}</span>
                @if(($kuotaTampil[$tab['jenis']]['target'] ?? 0) > 0 && $kuotaTampil[$tab['jenis']]['tampil'] !== $kuotaTampil[$tab['jenis']]['target'])
                    <span class="inline-flex items-center gap-0.5 rounded-full px-1.5 py-0.5 text-[0.6rem] font-bold {{ $tab['count'] > 0 ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400' }}"
                          title="Kuota tampil {{ $kuotaTampil[$tab['jenis']]['target'] }} butir, baru {{ $kuotaTampil[$tab['jenis']]['tampil'] }} yang dikirim ke ujian">
                        <i class="ri ri-error-warning-line"></i> {{ $kuotaTampil[$tab['jenis']]['tampil'] }}/{{ $kuotaTampil[$tab['jenis']]['target'] }}
                    </span>
                @endif
            </button>
            @endforeach
        </div>
    </div>

    <div class="p-4 p-0">
        {{-- Tab 1: Pilihan Ganda --}}
        <div x-show="tab === 'pg'" role="tabpanel" id="panel-pg" aria-labelledby="tab-pg" tabindex="0">
            @include('cbt.banksoal._table_soal', ['soals' => $pgSoals, 'typeTitle' => 'Pilihan Ganda', 'bankId' => $bank->id, 'typeTab' => '1', 'kuota' => $kuotaTampil[1], 'terkunci' => $isLocked])
        </div>

        {{-- Tab 2: PG Kompleks --}}
        <div x-show="tab === 'kompleks'" x-cloak role="tabpanel" id="panel-kompleks" aria-labelledby="tab-kompleks" tabindex="0">
            @include('cbt.banksoal._table_soal', ['soals' => $pg2Soals, 'typeTitle' => 'PG Kompleks', 'bankId' => $bank->id, 'typeTab' => '2', 'kuota' => $kuotaTampil[2], 'terkunci' => $isLocked])
        </div>

        {{-- Tab 3: Menjodohkan --}}
        <div x-show="tab === 'jodoh'" x-cloak role="tabpanel" id="panel-jodoh" aria-labelledby="tab-jodoh" tabindex="0">
            @include('cbt.banksoal._table_soal', ['soals' => $jodohSoals, 'typeTitle' => 'Menjodohkan', 'bankId' => $bank->id, 'typeTab' => '3', 'kuota' => $kuotaTampil[3], 'terkunci' => $isLocked])
        </div>

        {{-- Tab 4: Isian Singkat --}}
        <div x-show="tab === 'isian'" x-cloak role="tabpanel" id="panel-isian" aria-labelledby="tab-isian" tabindex="0">
            @include('cbt.banksoal._table_soal', ['soals' => $isianSoals, 'typeTitle' => 'Isian Singkat', 'bankId' => $bank->id, 'typeTab' => '4', 'kuota' => $kuotaTampil[4], 'terkunci' => $isLocked])
        </div>

        {{-- Tab 5: Esai --}}
        <div x-show="tab === 'esai'" x-cloak role="tabpanel" id="panel-esai" aria-labelledby="tab-esai" tabindex="0">
            @include('cbt.banksoal._table_soal', ['soals' => $esaiSoals, 'typeTitle' => 'Esai / Uraian', 'bankId' => $bank->id, 'typeTab' => '5', 'kuota' => $kuotaTampil[5], 'terkunci' => $isLocked])
        </div>
    </div>
</x-admin::card>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
<script src="{{ asset('assets/app/js/docx_7.1.10.js') }}"></script>
<script src="{{ asset('assets/app/js/FileSaver.min.js') }}"></script>
<script src="{{ asset('assets/app/js/html-docx.js') }}"></script>
<script src="{{ asset('assets/app/js/convert-area.js') }}"></script>
<script src="{{ asset('assets/app/js/cbt-word-export.js') }}"></script>

<script>
    window.BASE_URL = "{{ url('/') }}";
    const idBank = {{ $bank->id }};
    const BANK_TERKUNCI = {{ $isLocked ? 'true' : 'false' }};

    // URL aksi selalu dari route(); pemanggilan tidak boleh merakit path dengan string.
    const BANK_EP = @json($endpoints);
    const bankUrl = (key, id) => BANK_EP[key].replace('__ID__', id);

    function syncWithKartu() {
        Swal.fire({
            title: 'Sinkronkan dengan Kartu Soal?',
            text: 'Sistem akan memeriksa dan menyelaraskan butir soal dari kisi-kisi kartu soal ke bank soal ini.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Sinkronkan',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                Swal.fire({ title: 'Menyinkronkan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                fetch(BANK_EP.syncKartu, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ bank_id: idBank })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status || data.success) {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1500, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', data.message || 'Gagal sinkronisasi.', 'error');
                    }
                })
                .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
            }
        });
    }

    function hapusSoal(id) {
        Swal.fire({
            title: 'Hapus Butir Soal Ini?',
            text: 'Butir soal yang dihapus tidak dapat dipulihkan kembali.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus Sekarang',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                Swal.fire({ title: 'Menghapus...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
                fetch(bankUrl('deleteQuestion', id), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({ icon: 'success', title: 'Terhapus', text: data.message, timer: 1200, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        Swal.fire('Gagal', data.message || 'Gagal menghapus butir soal.', 'error');
                    }
                })
                .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
            }
        });
    }

    // ── Pilihan butir yang dikirim ke ujian (kolom `tampilkan`) ───────────────
    // Target per jenis dikirim dari server supaya angka di bilah bawah dan badge tab
    // tidak pernah hasil hitung ulang di browser.
    const KUOTA_TAMPIL = @json($kuotaTampil);

    const kotakTampil = (jenis) =>
        Array.from(document.querySelectorAll('input.tampil-soal[data-jenis="' + jenis + '"]'));

    function perbaruiStatusTampil(jenis, terpilih) {
        const penanda = document.getElementById('tampil-count-' + jenis);
        const status = document.getElementById('tampil-status-' + jenis);
        const induk = document.getElementById('tampil-all-' + jenis);
        const semua = kotakTampil(jenis).length;
        const kuota = (KUOTA_TAMPIL[jenis] || {}).target || 0;

        if (penanda) penanda.textContent = terpilih;

        if (induk) {
            induk.checked = semua > 0 && terpilih === semua;
            induk.indeterminate = terpilih > 0 && terpilih < semua;
        }

        if (! status) return;

        if (kuota <= 0) {
            status.className = 'text-slate-500';
            status.textContent = 'dikirim ke ujian';

            return;
        }

        status.className = terpilih === kuota ? 'text-emerald-700 font-bold' : 'text-amber-700 font-bold';
        status.textContent = terpilih === kuota
            ? 'dikirim ke ujian — kuota ' + kuota + ' terpenuhi'
            : 'dikirim ke ujian — kuota ' + kuota + ', ' + (terpilih < kuota ? 'kurang ' + (kuota - terpilih) : 'lebih ' + (terpilih - kuota));
    }

    function tandaiSemuaTampil(jenis, cek) {
        kotakTampil(jenis).forEach((kotak) => {
            if (! kotak.disabled) kotak.checked = cek;
        });
        perbaruiStatusTampil(jenis, kotakTampil(jenis).filter((k) => k.checked).length);
    }

    function hitungTampilTerpilih(jenis) {
        perbaruiStatusTampil(jenis, kotakTampil(jenis).filter((k) => k.checked).length);
    }

    // Penghitung dan penanda "sebagian tercentang" dibaca dari keadaan awal kotak,
    // bukan dihitung ulang dari kuota: kuota bisa belum terpenuhi saat halaman dibuka.
    document.addEventListener('DOMContentLoaded', function () {
        Object.keys(KUOTA_TAMPIL).forEach((jenis) => {
            const kotak = kotakTampil(jenis);
            if (kotak.length === 0) return;

            perbaruiStatusTampil(jenis, kotak.filter((k) => k.checked).length);
        });
    });

    function simpanTampil(jenis, tombol) {
        const terpilih = kotakTampil(jenis)
            .filter((k) => k.checked)
            .map((k) => parseInt(k.value, 10));

        tombol.disabled = true;

        fetch(BANK_EP.saveTampilkan, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ bank_id: idBank, jenis: jenis, soal: terpilih })
        })
        .then(r => r.json().then(data => ({ ok: r.ok, data })))
        .then(({ ok, data }) => {
            if (!ok || !data.success) {
                tombol.disabled = false;
                Swal.fire('Gagal', data.message || 'Gagal menyimpan pilihan butir.', 'error');
                return;
            }

            perbaruiStatusTampil(jenis, terpilih.length);

            // Status "SELESAI" bank dan badge tab dihitung ulang oleh server, jadi
            // halaman dimuat ulang supaya semuanya berasal dari satu sumber kebenaran.
            Swal.fire({ icon: 'success', title: 'Tersimpan', text: data.message, timer: 900, showConfirmButton: false })
                .then(() => location.reload());
        })
        .catch(() => {
            tombol.disabled = false;
            Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error');
        });
    }

    // Navigasi keyboard pada deret tab (pola ARIA tablist): panah kiri/kanan berpindah,
    // Home/End ke ujung. Klik pada tombol tetangga membuat Alpine pindah panel, jadi
    // tidak perlu menyentuh state tab dari sini.
    document.addEventListener('DOMContentLoaded', function () {
        const daftarTab = document.getElementById('tabSoal');
        if (! daftarTab) return;

        daftarTab.addEventListener('keydown', function (e) {
            const tombol = Array.from(daftarTab.querySelectorAll('[role=tab]'));
            const aktif = tombol.indexOf(document.activeElement);
            if (aktif === -1) return;

            let tujuan = null;
            if (e.key === 'ArrowRight') {
                tujuan = (aktif + 1) % tombol.length;
            } else if (e.key === 'ArrowLeft') {
                tujuan = (aktif - 1 + tombol.length) % tombol.length;
            } else if (e.key === 'Home') {
                tujuan = 0;
            } else if (e.key === 'End') {
                tujuan = tombol.length - 1;
            }
            if (tujuan === null) return;

            e.preventDefault();
            tombol[tujuan].focus();
            tombol[tujuan].click();
        });
    });

    // HTML5 Drag and Drop Row Reordering (CI4 Parity)
    //
    // Klien hanya mengirim urutan id; nomor disusun ulang oleh server dari slot yang
    // sudah dipakai baris tersebut. Dulu klien mengirim idx + 1 per tab, padahal nomor
    // berlaku satu bank — nomor butir dari tipe lain bisa tertimpa.
    document.addEventListener('DOMContentLoaded', function () {
        if (BANK_TERKUNCI) {
            document.querySelectorAll('.draggable-row').forEach(tr => tr.removeAttribute('draggable'));
            document.querySelectorAll('.draggable-row').forEach(tr => tr.classList.remove('cursor-move'));
            return;
        }

        let draggedRow = null;

        document.querySelectorAll('.draggable-tbody').forEach(tbody => {
            tbody.addEventListener('dragstart', function (e) {
                const tr = e.target.closest('tr.draggable-row');
                if (!tr) return;
                draggedRow = tr;
                e.dataTransfer.effectAllowed = 'move';
                tr.classList.add('opacity-40', 'bg-blue-50');
            });

            tbody.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                const targetRow = e.target.closest('tr.draggable-row');
                if (targetRow && targetRow !== draggedRow && targetRow.parentNode === draggedRow.parentNode) {
                    const rect = targetRow.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    tbody.insertBefore(draggedRow, next && targetRow.nextSibling || targetRow);
                }
            });

            tbody.addEventListener('dragend', function (e) {
                if (draggedRow) {
                    draggedRow.classList.remove('opacity-40', 'bg-blue-50');
                    draggedRow = null;
                }
            });

            tbody.addEventListener('drop', function (e) {
                e.preventDefault();
                const rows = Array.from(tbody.querySelectorAll('tr.draggable-row'));
                const questionIds = rows.map(row => parseInt(row.getAttribute('data-id'), 10)).filter(Boolean);

                // Nomor di layar belum tentu sama dengan hasil kerja ulang slot di server,
                // jadi setelah simpan berhasil tabel di-render ulang dari respons.
                tbody.classList.add('opacity-50');

                fetch(BANK_EP.reorderQuestions, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ bank_id: idBank, question_ids: questionIds })
                })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    tbody.classList.remove('opacity-50');

                    if (!ok || !data.success) {
                        Swal.fire("Gagal", data.message || 'Gagal memperbarui urutan, tampilan dikembalikan.', "error");
                        location.reload();
                        return;
                    }

                    const nomorByBaris = new Map((data.questions || []).map(q => [String(q.id), q.number]));
                    rows.forEach(row => {
                        const badge = row.querySelector('[data-nomor-badge]');
                        const nomor = nomorByBaris.get(row.getAttribute('data-id'));
                        if (badge && nomor !== undefined) {
                            badge.innerHTML = `<i class="ri ri-more-2-fill text-slate-400"></i>${nomor}`;
                            row.setAttribute('data-number', nomor);
                        }
                    });

                    Swal.fire({ icon: "success", title: "Berhasil", text: data.message || 'Urutan butir soal berhasil diperbarui.', timer: 1500, showConfirmButton: false });
                })
                .catch(() => {
                    tbody.classList.remove('opacity-50');
                    Swal.fire("Gagal", 'Gagal berkomunikasi dengan server, tampilan dikembalikan.', "error");
                    location.reload();
                });
            });
        });
    });
    // Gambar kurva SVG untuk setiap soal menjodohkan mode Garis (Line) pada tab Menjodohkan.
    window.drawDetailMatchingLines = function () {
        document.querySelectorAll('.detail-matching-line-box').forEach(function (box) {
            if (box.offsetParent === null) return;
            const svg = box.querySelector('.detail-m-svg');
            if (!svg) return;
            svg.innerHTML = '';

            const boxRect = box.getBoundingClientRect();
            if (!boxRect.width || !boxRect.height) return;

            box.querySelectorAll('.detail-m-dot-l').forEach(function (dotL) {
                const keysStr = dotL.getAttribute('data-keys') || '';
                if (!keysStr) return;
                const color = dotL.getAttribute('data-color') || '#2563eb';
                const rL = dotL.getBoundingClientRect();
                const x1 = (rL.left + rL.width / 2) - boxRect.left;
                const y1 = (rL.top + rL.height / 2) - boxRect.top;

                keysStr.split(',').forEach(function (kode) {
                    const k = kode.trim();
                    if (!k) return;
                    const dotR = box.querySelector('.detail-m-dot-r[data-opt-kode="' + k + '"]');
                    if (!dotR) return;
                    const rR = dotR.getBoundingClientRect();
                    const x2 = (rR.left + rR.width / 2) - boxRect.left;
                    const y2 = (rR.top + rR.height / 2) - boxRect.top;
                    const dx = Math.abs(x2 - x1) * 0.45;

                    const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                    path.setAttribute('d', 'M ' + x1 + ' ' + y1 + ' C ' + (x1 + dx) + ' ' + y1 + ', ' + (x2 - dx) + ' ' + y2 + ', ' + x2 + ' ' + y2);
                    path.setAttribute('fill', 'none');
                    path.setAttribute('stroke', color);
                    path.setAttribute('stroke-width', '2.5');
                    path.setAttribute('stroke-linecap', 'round');
                    svg.appendChild(path);
                });
            });
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.setTimeout(window.drawDetailMatchingLines, 60);
        let resizeTimer = null;
        window.addEventListener('resize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(window.drawDetailMatchingLines, 80);
        });
    });
</script>
@endpush
