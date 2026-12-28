@extends('layouts.cbt_admin')

@php
    $setting = $setting ?? \App\Models\AppSetting::instance();
    $items = collect($items ?? ($kartu->items ?? collect()));

    $schoolName    = $setting->namaSekolah();
    $alamat        = method_exists($setting, 'alamatLengkap') ? $setting->alamatLengkap() : ($setting->address ?? '');
    $kepsek        = $setting->headmaster_name ?: '—';
    $nipKepsek     = $setting->headmaster_nip ?: '—';
    $guruName      = $kartu->teacher?->name ?? ($kartu->creator?->name ?? 'Administrator');
    $guruNip       = $kartu->teacher?->nip ?? '-';
    $mapelName     = $kartu->subject?->name ?? '-';
    $jenisUjianTxt = $kartu->examType?->name ?? '-';
    $jenisKode     = $kartu->examType?->code;
    $kelasTxt      = $kartu->level ?? '-';
    $semesterTxt   = $kartu->academicSemester?->semester ?? '-';
    $tahunTxt      = $kartu->academicYear?->name ?: ($kartu->academicYear?->year ?? '-');

    $jenisInfoLabels = [
        'pg'       => 'Pilihan Ganda',
        'pgk'      => 'Pilihan Ganda Kompleks',
        'pgkk'     => 'Benar / Salah (Kompleks)',
        'jodohkan' => 'Menjodohkan',
        'isian'    => 'Isian Singkat',
        'esai'     => 'Uraian / Essay',
    ];

    $bentukSoalCounts = [];
    foreach ($items as $it) {
        $tipeItem = $it->resolved_question_type;
        $bentukSoalCounts[$tipeItem] = ($bentukSoalCounts[$tipeItem] ?? 0) + 1;
    }

    $bentukSoalArr = [];
    foreach ($bentukSoalCounts as $js => $count) {
        $bentukSoalArr[] = ($jenisInfoLabels[$js] ?? 'Lainnya') . ' (' . $count . ')';
    }
    $bentukSoalText = empty($bentukSoalArr) ? '-' : implode(', ', $bentukSoalArr);

    $totalSoal       = $items->count();
    $alokasiWaktu    = $items->sum(fn ($i) => (int) ($i->estimated_minutes ?? 0));
    $alokasiWaktuTxt = $alokasiWaktu > 0 ? $alokasiWaktu . ' Menit' : '- Menit';

    $levelKognitifLabel = [
        'C1' => 'Mengingat',
        'C2' => 'Memahami',
        'C3' => 'Menerapkan',
        'C4' => 'Menganalisis',
        'C5' => 'Mengevaluasi',
        'C6' => 'Mencipta',
    ];

    // Tanda tangan: kepala sekolah dari Pengaturan Aplikasi, guru dari berkas
    // profilnya (guru → baris teachers, non-guru → baris users).
    $ttdKepsek = $setting->urlBerkas('signature');
    $ttdGuru = app(\App\Services\ProfilBerkasService::class)
        ->url($kartu->teacher?->signature ?? $kartu->creator?->signature);
@endphp

@section('title')Kisi-Kisi & Kartu Soal — {{ $kartu->judul }}@endsection
@section('page-title')Kartu Soal — {{ $mapelName }}@endsection
@section('page-icon', 'ri-file-list-3-line')

@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">{{ $mapelName }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted">Kelas {{ $kelasTxt }}</span>
    @if ($jenisKode)
        <span class="mr-1 inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">{{ $jenisKode }}</span>
    @endif
    <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[0.7rem] font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">{{ $totalSoal }} Soal</span>
@endsection

@section('page-actions')
    <button type="button" onclick="window.print()"
       class="inline-flex items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-bold text-ink-strong shadow-xs transition hover:bg-surface-muted">
        <i class="ri ri-printer-line"></i> Cetak
    </button>
    <a href="{{ route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id, 'format' => 'pdf']) }}"
       class="inline-flex items-center gap-1.5 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-rose-700">
        <i class="ri ri-file-pdf-2-line"></i> Unduh PDF
    </a>
    <a target="_blank"
       href="{{ route('cbt.kartu_soal.print_pdf', ['id' => $kartu->id, 'format' => 'stream']) }}"
       class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-primary-dark">
        <i class="ri ri-eye-line"></i> Pratinjau PDF
    </a>
    <a href="{{ route('cbt.kartu_soal.index') }}"
       class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong shadow-xs transition hover:bg-surface-muted">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('styles')
<style>
    /* Pratinjau dokumen: kolom tengah agar tabel tidak melar di layar lebar,
       dan saat dicetak chrome admin hilang sehingga hasilnya dokumen bersih. */
    @media print {
        @page { size: A4; margin: 12mm; }
        .no-print, .app-sidebar, .app-header, .cbt-page-header, .skip-link,
        .modal, .modal-backdrop, .app-footer { display: none !important; }
        html, body { background: #ffffff !important; }
        .app-main { margin-left: 0 !important; padding-top: 0 !important; }
        .app-content { padding: 0 !important; }
        .kartu-preview { box-shadow: none !important; }
    }
</style>
@endsection

@section('content')
<div class="fade-in-up mx-auto w-full max-w-6xl space-y-5">

    {{-- ── 1. Kartu Pratinjau Kisi-Kisi Penulisan Soal ──────────────────────── --}}
    <x-admin::card padding="p-0" class="kartu-preview overflow-hidden">
        {{-- Header pratinjau dokumen --}}
        <div class="border-b-2 border-slate-900 bg-white px-6 py-5 text-center dark:border-slate-500 dark:bg-surface">
            <h2 class="m-0 text-base font-extrabold uppercase tracking-wide text-ink-strong">{{ $schoolName }}</h2>
            @if ($alamat !== '' || filled($setting->npsn))
                <p class="mt-0.5 text-[11px] text-ink-muted">
                    @if ($alamat !== ''){{ $alamat }}@endif
                    @if ($alamat !== '' && filled($setting->npsn)) &middot; @endif
                    @if (filled($setting->npsn))NPSN {{ $setting->npsn }}@endif
                </p>
            @endif
            <div class="mx-auto mt-2.5 h-px w-full bg-slate-300 dark:bg-slate-600"></div>
            <h3 class="mt-2.5 text-sm font-bold uppercase text-ink-strong">KISI-KISI PENULISAN SOAL UJIAN</h3>
            <p class="mt-0.5 text-xs text-ink-muted">{{ $kartu->judul ?? '' }}</p>
        </div>

        {{-- Metadata 2 kolom --}}
        <div class="grid grid-cols-1 gap-x-8 gap-y-1.5 border-b border-line bg-surface-muted/40 px-6 py-3.5 text-xs md:grid-cols-2">
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Satuan Pendidikan</span>
                <span class="font-semibold text-ink-strong">: {{ $schoolName }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Kurikulum</span>
                <span class="text-ink-strong">: Kurikulum Merdeka</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Mata Pelajaran</span>
                <span class="text-ink-strong">: {{ $mapelName }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Jenis Ujian</span>
                <span class="text-ink-strong">: {{ $jenisUjianTxt }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Kelas / Semester</span>
                <span class="text-ink-strong">: {{ $kelasTxt }} / {{ $semesterTxt }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Alokasi Waktu</span>
                <span class="text-ink-strong">: {{ $alokasiWaktuTxt }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Tahun Pelajaran</span>
                <span class="text-ink-strong">: {{ $tahunTxt }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Jumlah Soal</span>
                <span class="font-semibold text-ink-strong">: {{ $totalSoal }} Soal</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Penyusun</span>
                <span class="text-ink-strong">: {{ $guruName }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-32 shrink-0 font-semibold text-ink-muted">Bentuk Soal</span>
                <span class="text-ink-strong">: {{ $bentukSoalText }}</span>
            </div>
        </div>

        {{-- Tabel Kisi-Kisi --}}
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line">
                        <th class="w-11 border-r border-indigo-500/40 bg-indigo-600 px-2 py-2.5 text-center font-bold text-white">No.</th>
                        <th class="w-32 border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-left font-bold text-white">Kode CP / TP</th>
                        <th class="min-w-[200px] border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-left font-bold text-white">Capaian &amp; Tujuan Pembelajaran</th>
                        <th class="min-w-[140px] border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-left font-bold text-white">Materi Pokok</th>
                        <th class="min-w-[200px] border-r border-indigo-500/40 bg-indigo-600 px-3 py-2.5 text-left font-bold text-white">Indikator Soal</th>
                        <th class="w-20 border-r border-indigo-500/40 bg-indigo-600 px-2 py-2.5 text-center font-bold text-white">Level</th>
                        <th class="w-28 border-r border-indigo-500/40 bg-indigo-600 px-2 py-2.5 text-center font-bold text-white">Bentuk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($items as $idx => $it)
                        @php
                            $noItem     = (int) ($it->nomor ?? ($idx + 1));
                            $jnsL       = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
                            $lvl        = strtoupper((string) ($it->level_kognitif ?: ($it->soal?->bloom_level ?? '')));
                            $lvl        = $lvl !== '' ? $lvl : '-';
                            $tp         = $it->tujuanPembelajaran;
                            $cpKode     = trim((string) ($tp?->kode_cp ?? ''));
                            $tujuanKode = $tp?->kode ?? '';
                            $tujuanTeks = $tp?->deskripsi ?? '-';
                            $materi     = $it->materi ?: ($tp?->materi_pokok ?: '-');
                            $indikator  = $it->indikator_soal ?: ($it->soal?->competency_target ?? '-');
                            $lvlCls     = match ($lvl) {
                                'C1', 'C2' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
                                'C3', 'C4' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
                                'C5', 'C6' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
                                default    => 'border-line bg-surface-muted text-ink-muted',
                            };
                        @endphp
                        <tr class="transition hover:bg-surface-muted/50">
                            <td class="px-2 py-2.5 text-center font-mono font-semibold text-ink-muted">{{ $noItem }}</td>
                            <td class="px-3 py-2.5 align-top">
                                <div class="flex flex-col items-start gap-1">
                                    @if ($cpKode)
                                        <span class="inline-flex rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 font-mono text-[0.65rem] font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">CP: {{ $cpKode }}</span>
                                    @endif
                                    @if ($tujuanKode)
                                        <span class="inline-flex rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 font-mono text-[0.65rem] font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">TP: {{ $tujuanKode }}</span>
                                    @elseif (!$cpKode)
                                        <span class="text-ink-muted">—</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5 align-top text-ink-strong">{{ $tujuanTeks }}</td>
                            <td class="px-3 py-2.5 align-top text-ink-strong">{{ $materi }}</td>
                            <td class="px-3 py-2.5 align-top text-ink-strong">{{ $indikator }}</td>
                            <td class="px-2 py-2.5 text-center align-top">
                                <span class="inline-flex items-center rounded border px-1.5 py-0.5 font-mono text-[0.68rem] font-bold {{ $lvlCls }}">{{ $lvl }}</span>
                            </td>
                            <td class="px-2 py-2.5 text-center align-top text-ink-muted">{{ $jnsL }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-ink-muted">Belum ada item soal</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Blok Tanda Tangan — ruang tanda tangan menampilkan berkas TTD yang
             benar-benar tersimpan (kepsek dari pengaturan, guru dari profilnya). --}}
        <div class="grid grid-cols-1 gap-6 border-t border-line bg-surface-muted/30 px-6 py-5 text-center text-xs sm:grid-cols-3">
            <div>
                <div class="font-semibold text-ink-muted">Mengetahui,</div>
                <div class="font-semibold text-ink-strong">Kepala Sekolah</div>
                <div class="flex h-16 items-end justify-center">
                    @if ($ttdKepsek)
                        <img src="{{ $ttdKepsek }}" alt="Tanda tangan Kepala Sekolah" class="max-h-14 max-w-[160px] object-contain">
                    @endif
                </div>
                <div class="font-bold text-ink-strong">{{ $kepsek }}</div>
                <div class="text-[0.7rem] text-ink-muted">NIP. {{ $nipKepsek }}</div>
            </div>
            <div>
                <div class="font-semibold text-ink-muted">&nbsp;</div>
                <div class="font-semibold text-ink-strong">Koordinator Kurikulum</div>
                <div class="flex h-16 items-end justify-center">
                    <span class="font-bold text-ink-strong">____________________</span>
                </div>
                <div class="text-[0.7rem] text-ink-muted">NIP. -</div>
            </div>
            <div>
                <div class="font-semibold text-ink-muted">&nbsp;</div>
                <div class="font-semibold text-ink-strong">Guru Mata Pelajaran</div>
                <div class="flex h-16 items-end justify-center">
                    @if ($ttdGuru)
                        <img src="{{ $ttdGuru }}" alt="Tanda tangan {{ $guruName }}" class="max-h-14 max-w-[160px] object-contain">
                    @else
                        <span class="font-bold text-ink-strong">____________________</span>
                    @endif
                </div>
                <div class="font-bold text-ink-strong">{{ $guruName }}</div>
                <div class="text-[0.7rem] text-ink-muted">NIP. {{ $guruNip }}</div>
            </div>
        </div>
    </x-admin::card>

    {{-- ── 2. Kartu Soal Detail (hanya tampil bila ada butir) ───────────────── --}}
    @if ($items->isNotEmpty())
        <div class="flex items-center justify-between pt-1">
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wide text-ink-strong">KARTU SOAL UJIAN</h3>
                <p class="text-xs text-ink-muted">{{ $mapelName }} &mdash; Kelas {{ $kelasTxt }} &mdash; {{ $tahunTxt }} / Semester {{ $semesterTxt }}</p>
            </div>
            <span class="rounded-full bg-primary-500/10 px-2.5 py-1 text-[0.7rem] font-bold text-primary-700 dark:text-primary-300">
                {{ $totalSoal }} Butir
            </span>
        </div>

        <div class="space-y-4">
            @foreach ($items as $idx => $it)
                @php
                    $noItem     = (int) ($it->nomor ?? ($idx + 1));
                    $jnsL       = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
                    $soal       = $it->asQuestion();
                    $lvl        = strtoupper((string) ($it->level_kognitif ?: ($soal?->bloom_level ?? '')));
                    $lvl        = $lvl !== '' ? $lvl : '-';
                    $lvlLabel   = $levelKognitifLabel[$lvl] ?? $lvl;
                    $tp         = $it->tujuanPembelajaran;
                    $cpKode     = trim((string) ($tp?->kode_cp ?? ''));
                    $tujuanKode = $tp?->kode ?? '';
                    $tujuanTeks = $tp?->deskripsi ?? '-';
                    $materi     = $it->materi ?: ($tp?->materi_pokok ?: '-');
                    $indikator  = $it->indikator_soal ?: ($soal?->competency_target ?? '-');
                    $estimasi   = (int) ($it->estimated_minutes ?? 0);
                    $lvlCls     = match ($lvl) {
                        'C1', 'C2' => 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300',
                        'C3', 'C4' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
                        'C5', 'C6' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
                        default    => 'border-line bg-surface-muted text-ink-muted',
                    };
                @endphp

                <x-admin::card padding="p-0" class="overflow-hidden">
                    {{-- Header Kartu --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/60 px-4 py-2.5">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                            <span class="inline-flex items-center rounded-md bg-indigo-600 px-2 py-0.5 font-mono text-[0.7rem] font-bold text-white">No. {{ $noItem }}</span>
                            <span class="font-semibold text-ink-strong">{{ $mapelName }}</span>
                            <span class="text-ink-muted">Kelas {{ $kelasTxt }} / Smt {{ $semesterTxt }}</span>
                            <span class="text-ink-muted">{{ $jnsL }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-[0.7rem]">
                            <span class="inline-flex items-center rounded border px-1.5 py-0.5 font-mono font-bold {{ $lvlCls }}">
                                {{ $lvl }}@if($lvlLabel !== $lvl) &middot; {{ $lvlLabel }}@endif
                            </span>
                            @if ($estimasi > 0)
                                <span class="text-ink-muted"><i class="ri ri-time-line mr-0.5"></i>{{ $estimasi }} mnt</span>
                            @endif
                        </div>
                    </div>

                    {{-- Isi 2 Kolom --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12">
                        {{-- Kolom Kiri: Metadata CP/TP/Materi/Indikator --}}
                        <div class="divide-y divide-line border-b border-line bg-surface-muted/25 text-xs lg:col-span-4 lg:border-b-0 lg:border-r">
                            @if ($cpKode || $tujuanKode)
                                <div class="p-3.5">
                                    <div class="mb-1 text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Referensi CP &amp; TP</div>
                                    <div class="space-y-1">
                                        @if ($cpKode)
                                            <div><strong>CP:</strong> <span class="font-mono text-indigo-700 dark:text-indigo-300">{{ $cpKode }}</span></div>
                                        @endif
                                        @if ($tujuanKode)
                                            <div><strong>Kode TP:</strong> <span class="font-mono text-indigo-700 dark:text-indigo-300">{{ $tujuanKode }}</span></div>
                                        @endif
                                        @if (!empty($tp?->tingkat))
                                            <div class="text-ink-muted"><strong>Tingkat:</strong> {{ $tp->tingkat }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="p-3.5">
                                <div class="mb-1 flex items-center gap-1.5">
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[0.62rem] font-bold uppercase text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">Pengetahuan</span>
                                    <span class="text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Tujuan Pembelajaran</span>
                                </div>
                                <div class="text-ink-strong">{{ $tujuanTeks }}</div>
                            </div>

                            @if ($tp?->tp_sikap)
                                <div class="p-3.5">
                                    <div class="mb-1 flex items-center gap-1.5">
                                        <span class="rounded bg-sky-100 px-1.5 py-0.5 text-[0.62rem] font-bold uppercase text-sky-800 dark:bg-sky-950/50 dark:text-sky-300">Sikap</span>
                                        <span class="text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Tujuan Pembelajaran</span>
                                    </div>
                                    <div class="text-ink-strong">{{ $tp->tp_sikap }}</div>
                                </div>
                            @endif

                            @if ($tp?->tp_keterampilan)
                                <div class="p-3.5">
                                    <div class="mb-1 flex items-center gap-1.5">
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[0.62rem] font-bold uppercase text-amber-800 dark:bg-amber-950/50 dark:text-amber-300">Keterampilan</span>
                                        <span class="text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Tujuan Pembelajaran</span>
                                    </div>
                                    <div class="text-ink-strong">{{ $tp->tp_keterampilan }}</div>
                                </div>
                            @endif

                            <div class="p-3.5">
                                <div class="mb-1 text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Materi / Bahan Kajian</div>
                                <div class="text-ink-strong">{{ $materi }}</div>
                            </div>

                            <div class="p-3.5">
                                <div class="mb-1 text-[0.65rem] font-bold uppercase tracking-wider text-ink-muted">Indikator Soal</div>
                                <div class="text-ink-strong">{{ $indikator }}</div>
                            </div>
                        </div>

                        {{-- Kolom Kanan: Butir Soal --}}
                        <div class="p-4 text-xs lg:col-span-8">
                            <div class="mb-2.5 flex items-center gap-2 border-b border-dashed border-line pb-2">
                                <span class="text-sm font-bold text-ink-strong">Butir Soal No. {{ $noItem }}</span>
                                <span class="text-[0.7rem] text-ink-muted">[{{ $jnsL }}]</span>
                            </div>
                            <div class="prose prose-sm max-w-none text-ink-strong dark:prose-invert">
                                @include('cbt.kartusoal._print_butir', ['soal' => $soal, 'pembahasan' => $it->pembahasan])
                            </div>
                            @if (!empty($it->catatan))
                                <div class="mt-3 rounded-lg border-l-2 border-slate-400 bg-surface-muted px-3 py-2 text-[0.72rem] italic text-ink-muted">
                                    Catatan: {{ $it->catatan }}
                                </div>
                            @endif
                        </div>
                    </div>
                </x-admin::card>
            @endforeach
        </div>
    @endif
</div>
@endsection
