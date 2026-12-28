@php
    if (!function_exists('esc')) {
        function esc($v) {
            return e($v);
        }
    }
    $setting = $setting ?? \App\Models\AppSetting::instance();
    // Koleksi eloquent tidak pernah "empty()" — selalu pakai Collection supaya cabang
    // "belum ada item" benar-benar bisa tercapai pada kartu tanpa butir.
    $items = collect($items ?? ($kartu->items ?? collect()));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kisi-Kisi &amp; Kartu Soal - <?= esc($kartu->judul ?? 'Untitled') ?></title>
    <style>
        @page {
            margin: 1.2cm 1.3cm 1.4cm 1.3cm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9pt;
            line-height: 1.42;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .text-center { text-align: center; }
        .text-left   { text-align: left; }
        .text-right  { text-align: right; }
        .text-bold   { font-weight: bold; }
        .text-muted  { color: #64748b; }

        /* Judul Dokumen */
        .doc-title-wrap {
            text-align: center;
            margin: 12px 0 14px 0;
        }
        .doc-title {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #0f172a;
            text-transform: uppercase;
        }
        .doc-subtitle {
            margin: 3px 0 0 0;
            font-size: 9.5pt;
            font-weight: normal;
            color: #475569;
        }
        .doc-accent {
            width: 64px;
            height: 2.5px;
            background-color: #1e40af;
            margin: 6px auto 0 auto;
        }

        /* Kotak Identitas Dokumen */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-box {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            margin-bottom: 14px;
        }
        .meta-box td {
            padding: 3.5px 8px;
            vertical-align: top;
            font-size: 8.4pt;
            border-bottom: 1px solid #e2e8f0;
        }
        .meta-box tr:last-child td {
            border-bottom: none;
        }
        .meta-label {
            color: #475569;
            font-weight: bold;
            white-space: nowrap;
        }
        .meta-sep {
            width: 8px;
            color: #64748b;
            text-align: center;
        }
        .meta-val {
            color: #0f172a;
        }

        /* Tabel Kisi-Kisi */
        .bordered-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            page-break-inside: auto;
            font-size: 8.2pt;
        }
        .bordered-table thead {
            display: table-header-group;
        }
        .bordered-table tr {
            page-break-inside: avoid;
        }
        .bordered-table th {
            border: 1px solid #1e3a8a;
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 6px 5px;
            text-align: center;
            font-weight: bold;
            font-size: 7.8pt;
            vertical-align: middle;
        }
        .bordered-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
            color: #1e293b;
        }
        .bordered-table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .code-chip {
            display: inline-block;
            font-size: 7.2pt;
            font-weight: bold;
            color: #1e3a8a;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 3px;
            padding: 1px 4px;
            margin-bottom: 2px;
        }

        .page-break {
            page-break-before: always;
        }

        /* Kartu Soal */
        .kartu-container {
            border: 1.5px solid #334155;
            margin-bottom: 16px;
            page-break-inside: avoid;
            background-color: #ffffff;
        }

        .kartu-header {
            border-bottom: 1.5px solid #334155;
            background-color: #f1f5f9;
            padding: 6px 10px;
        }
        .kartu-header table td {
            padding: 1.5px 4px 1.5px 0;
            vertical-align: middle;
            font-size: 8.3pt;
            color: #1e293b;
        }
        .kartu-no-badge {
            display: inline-block;
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.5pt;
            padding: 2px 8px;
            border-radius: 3px;
        }

        .kartu-body {
            width: 100%;
            border-collapse: collapse;
        }
        .kartu-body > tbody > tr > td {
            vertical-align: top;
        }

        .kartu-left {
            width: 37%;
            border-right: 1px solid #94a3b8;
            background-color: #fafbfc;
            padding: 0;
        }
        .kartu-right {
            width: 63%;
            padding: 10px 12px;
            background-color: #ffffff;
        }

        .box-field {
            border-bottom: 1px solid #e2e8f0;
            padding: 6px 8px;
        }
        .box-field:last-child {
            border-bottom: none;
        }

        .box-title {
            font-weight: bold;
            font-size: 7.4pt;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 3px;
            color: #475569;
        }
        .box-content {
            font-size: 8.2pt;
            color: #1e293b;
            line-height: 1.38;
        }

        /* Badge Ranah */
        .ranah-badge {
            display: inline-block;
            border: 1px solid #cbd5e1;
            border-radius: 2px;
            padding: 0.5px 4px;
            font-size: 6.7pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-right: 3px;
        }
        .ranah-pengetahuan { background-color: #dcfce7; border-color: #86efac; color: #166534; }
        .ranah-sikap       { background-color: #dbeafe; border-color: #93c5fd; color: #1e40af; }
        .ranah-keterampilan{ background-color: #ffedd5; border-color: #fdba74; color: #9a3412; }

        /* Badge Level Kognitif */
        .level-badge {
            display: inline-block;
            border: 1px solid #94a3b8;
            border-radius: 3px;
            padding: 1px 6px;
            font-size: 7.6pt;
            font-weight: bold;
            color: #0f172a;
            background-color: #f1f5f9;
        }
        .level-c1, .level-c2 { background-color: #dbeafe; border-color: #93c5fd; color: #1e40af; }
        .level-c3, .level-c4 { background-color: #fef3c7; border-color: #fcd34d; color: #92400e; }
        .level-c5, .level-c6 { background-color: #fce7f3; border-color: #f9a8d4; color: #9d174d; }

        .butir-head {
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .butir-head-title {
            font-size: 9.2pt;
            font-weight: bold;
            color: #0f172a;
        }
        .butir-head-type {
            font-size: 7.8pt;
            color: #475569;
            font-weight: normal;
            margin-left: 6px;
        }

        .soal-content {
            min-height: 110px;
            font-size: 8.8pt;
            line-height: 1.45;
            color: #0f172a;
        }
        .soal-content img, .kartu-container img, img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 5px auto;
        }

        .catatan-box {
            margin-top: 8px;
            padding: 4px 7px;
            border-left: 2px solid #94a3b8;
            background-color: #f8fafc;
            font-size: 7.6pt;
            color: #475569;
            font-style: italic;
        }

        /* Tanda Tangan */
        .sign-area {
            width: 100%;
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .sign-table {
            width: 100%;
            border: none;
        }
        .sign-table td {
            width: 33.33%;
            border: none;
            padding: 4px 8px;
            vertical-align: top;
            text-align: center;
            font-size: 8.5pt;
            color: #1e293b;
        }
        .sign-pad {
            height: 60px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            color: #0f172a;
        }
        .sign-nip {
            font-size: 7.8pt;
            color: #475569;
        }
    </style>
</head>
<body>

@include('documents._kop', ['app' => $setting, 'mode' => 'resmi'])

<?php
$schoolName = esc($setting->namaSekolah());
$kepsek     = esc($setting->headmaster_name ?: '—');
$nipKepsek  = esc($setting->headmaster_nip ?: '—');
$kepsekStr  = "NIP. " . $nipKepsek;

$guruName = esc($kartu->teacher?->name ?? ($kartu->creator?->name ?? 'Administrator'));
$guruNip  = esc($kartu->teacher?->nip ?? '-');

$mapelName     = esc($kartu->subject?->name ?? '-');
$jenisUjianTxt = esc($kartu->examType?->name ?? '-');
$kelasTxt      = esc($kartu->level ?? '-');
$semesterTxt   = esc($kartu->academicSemester?->semester ?? '-');
$tahunTxt      = esc($kartu->academicYear?->name ?: ($kartu->academicYear?->year ?? '-'));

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

$totalSoal       = count($items);
$alokasiWaktu    = collect($items)->sum(fn($i) => (int)($i->estimated_minutes ?? 0));
$alokasiWaktuTxt = $alokasiWaktu > 0 ? $alokasiWaktu . ' Menit' : '- Menit';

$levelKognitifLabel = [
    'C1' => 'Mengingat',
    'C2' => 'Memahami',
    'C3' => 'Menerapkan',
    'C4' => 'Menganalisis',
    'C5' => 'Mengevaluasi',
    'C6' => 'Mencipta',
];
?>

<!-- ============================================================ -->
<!-- KISI-KISI SECTION                                            -->
<!-- ============================================================ -->
<div class="kisi-kisi-section">
    <div class="doc-title-wrap">
        <h3 class="doc-title">KISI-KISI PENULISAN SOAL UJIAN</h3>
        <h4 class="doc-subtitle"><?= esc($kartu->judul ?? '') ?></h4>
        <div class="doc-accent"></div>
    </div>

    <table class="meta-box">
        <tr>
            <td class="meta-label" width="18%">Satuan Pendidikan</td>
            <td class="meta-sep">:</td>
            <td class="meta-val" width="35%"><strong><?= $schoolName ?></strong></td>
            <td class="meta-label" width="15%">Kurikulum</td>
            <td class="meta-sep">:</td>
            <td class="meta-val" width="30%">Kurikulum Merdeka</td>
        </tr>
        <tr>
            <td class="meta-label">Mata Pelajaran</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $mapelName ?></td>
            <td class="meta-label">Jenis Ujian</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $jenisUjianTxt ?></td>
        </tr>
        <tr>
            <td class="meta-label">Kelas / Semester</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $kelasTxt ?> / <?= $semesterTxt ?></td>
            <td class="meta-label">Alokasi Waktu</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $alokasiWaktuTxt ?></td>
        </tr>
        <tr>
            <td class="meta-label">Tahun Pelajaran</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $tahunTxt ?></td>
            <td class="meta-label">Jumlah Soal</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong><?= $totalSoal ?> Soal</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Penyusun</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $guruName ?></td>
            <td class="meta-label">Bentuk Soal</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><?= $bentukSoalText ?></td>
        </tr>
    </table>

    <table class="bordered-table">
        <thead>
            <tr>
                <th width="4%">No.</th>
                <th width="13%">Kode CP / TP</th>
                <th width="22%">Capaian &amp; Tujuan Pembelajaran</th>
                <th width="15%">Materi Pokok</th>
                <th width="22%">Indikator Soal</th>
                <th width="8%">Level<br>Kognitif</th>
                <th width="10%">Bentuk<br>Soal</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($items->isEmpty()): ?>
            <tr>
                <td colspan="7" class="text-center text-muted" style="padding: 16px;">Belum ada item soal</td>
            </tr>
            <?php else: ?>
                <?php foreach ($items as $idx => $it):
                    $noItem     = (int) ($it->nomor ?? ($idx + 1));
                    $jnsL       = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
                    $lvl        = strtoupper((string) ($it->level_kognitif ?: ($it->soal?->bloom_level ?? '')));
                    $lvl        = $lvl !== '' ? $lvl : '-';
                    $lvlLower   = $lvl === '-' ? '' : 'level-' . strtolower($lvl);
                    $tp         = $it->tujuanPembelajaran;
                    $cpKode     = trim((string) ($tp?->kode_cp ?? ''));
                    $tujuanKode = $tp?->kode ?? '';
                    $tujuanTeks = $tp?->deskripsi ?? '-';
                    $materi     = $it->materi ?: ($tp?->materi_pokok ?: '-');
                    $indikator  = $it->indikator_soal ?: ($it->soal?->competency_target ?? '-');
                ?>
                <tr>
                    <td class="text-center text-bold"><?= $noItem ?></td>
                    <td>
                        <?php if ($cpKode): ?>
                            <span class="code-chip">CP: <?= esc($cpKode) ?></span><br>
                        <?php endif; ?>
                        <?php if ($tujuanKode): ?>
                            <span class="code-chip">TP: <?= esc($tujuanKode) ?></span>
                        <?php elseif (!$cpKode): ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td><?= esc($tujuanTeks) ?></td>
                    <td><?= esc($materi) ?></td>
                    <td><?= esc($indikator) ?></td>
                    <td class="text-center">
                        <?php if ($lvl !== '-'): ?>
                            <span class="level-badge <?= $lvlLower ?>"><?= $lvl ?></span>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= $jnsL ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="sign-area">
        <table class="sign-table">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala Sekolah
                    <div class="sign-pad" style="display:flex;align-items:flex-end;justify-content:center;">
                        @if ($setting->urlBerkas('signature'))
                            <img src="{{ $setting->urlBerkas('signature') }}" alt="Tanda tangan" style="max-height:56px;max-width:140px;">
                        @endif
                    </div>
                    <span class="sign-name"><?= $kepsek ?></span><br>
                    <span class="sign-nip"><?= $kepsekStr ?></span>
                </td>
                <td>
                    &nbsp;<br>
                    Koordinator Kurikulum
                    <div class="sign-pad"></div>
                    <span class="sign-name">____________________</span><br>
                    <span class="sign-nip">NIP. -</span>
                </td>
                <td>
                    &nbsp;<br>
                    Guru Mata Pelajaran
                    <div class="sign-pad" style="display:flex;align-items:flex-end;justify-content:center;">
                        @php
                            $ttdGuruPdf = app(\App\Services\ProfilBerkasService::class)
                                ->url($kartu->teacher?->signature ?? $kartu->creator?->signature);
                        @endphp
                        @if ($ttdGuruPdf)
                            <img src="{{ $ttdGuruPdf }}" alt="Tanda tangan" style="max-height:56px;max-width:140px;">
                        @endif
                    </div>
                    <span class="sign-name"><?= $guruName ?></span><br>
                    <span class="sign-nip">NIP. <?= $guruNip ?></span>
                </td>
            </tr>
        </table>
    </div>
</div>

<!-- ============================================================ -->
<!-- KARTU SOAL SECTION                                           -->
<!-- ============================================================ -->
<?php if ($items->isNotEmpty()): ?>
<div class="page-break"></div>

<div class="kartu-soal-section">
    <div class="doc-title-wrap">
        <h3 class="doc-title">KARTU SOAL UJIAN</h3>
        <h4 class="doc-subtitle"><?= $mapelName ?> &mdash; Kelas <?= $kelasTxt ?> &mdash; <?= $tahunTxt ?> / Semester <?= $semesterTxt ?></h4>
        <div class="doc-accent"></div>
    </div>

    <?php foreach ($items as $idx => $it):
        $noItem     = (int) ($it->nomor ?? ($idx + 1));
        $jnsL       = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
        $soal       = $it->asQuestion();
        $lvl        = strtoupper((string) ($it->level_kognitif ?: ($soal?->bloom_level ?? '')));
        $lvl        = $lvl !== '' ? $lvl : '-';
        $lvlLower   = $lvl === '-' ? '' : 'level-' . strtolower($lvl);
        $lvlLabel   = $levelKognitifLabel[$lvl] ?? $lvl;
        $tp         = $it->tujuanPembelajaran;
        $cpKode     = trim((string) ($tp?->kode_cp ?? ''));
        $tujuanKode = $tp?->kode ?? '';
        $tujuanTeks = $tp?->deskripsi ?? '-';
        $materi     = $it->materi ?: ($tp?->materi_pokok ?: '-');
        $indikator  = $it->indikator_soal ?: ($soal?->competency_target ?? '-');
        $estimasi   = (int) ($it->estimated_minutes ?? 0);
    ?>

    <div class="kartu-container">
        <div class="kartu-header">
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td width="15%"><strong>Mata Pelajaran</strong></td>
                    <td width="2%">:</td>
                    <td width="30%"><?= $mapelName ?></td>
                    <td width="13%"><strong>Jenis Soal</strong></td>
                    <td width="2%">:</td>
                    <td width="26%"><?= $jnsL ?></td>
                    <td width="12%" class="text-right" rowspan="2">
                        <span class="kartu-no-badge">No. <?= $noItem ?></span>
                    </td>
                </tr>
                <tr>
                    <td><strong>Kelas / Smt</strong></td>
                    <td>:</td>
                    <td><?= $kelasTxt ?> / <?= $semesterTxt ?></td>
                    <td><strong>Penyusun</strong></td>
                    <td>:</td>
                    <td><?= $guruName ?></td>
                </tr>
                <tr>
                    <td><strong>Tahun Pelajaran</strong></td>
                    <td>:</td>
                    <td><?= $tahunTxt ?></td>
                    <td><strong>No. Soal</strong></td>
                    <td>:</td>
                    <td colspan="2"><strong><?= $noItem ?></strong></td>
                </tr>
            </table>
        </div>

        <table class="kartu-body">
            <tr>
                <td class="kartu-left">
                    <?php if ($cpKode || $tujuanKode): ?>
                    <div class="box-field">
                        <div class="box-title">Referensi CP &amp; TP</div>
                        <div class="box-content">
                            <?php if ($cpKode): ?>
                                <span class="code-chip">CP: <?= esc($cpKode) ?></span><br>
                            <?php endif; ?>
                            <?php if ($tujuanKode): ?>
                                <span class="code-chip">Kode TP: <?= esc($tujuanKode) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($tp?->tingkat)): ?>
                                <div class="text-muted" style="font-size: 7.5pt; margin-top: 2px;">Tingkat: <?= esc($tp->tingkat) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="box-field">
                        <div class="box-title">
                            <span class="ranah-badge ranah-pengetahuan">Pengetahuan</span>
                            Tujuan Pembelajaran
                        </div>
                        <div class="box-content"><?= esc($tujuanTeks) ?></div>
                    </div>

                    @if ($tp?->tp_sikap)
                    <div class="box-field">
                        <div class="box-title">
                            <span class="ranah-badge ranah-sikap">Sikap</span>
                            Tujuan Pembelajaran
                        </div>
                        <div class="box-content"><?= esc($tp->tp_sikap) ?></div>
                    </div>
                    @endif

                    @if ($tp?->tp_keterampilan)
                    <div class="box-field">
                        <div class="box-title">
                            <span class="ranah-badge ranah-keterampilan">Keterampilan</span>
                            Tujuan Pembelajaran
                        </div>
                        <div class="box-content"><?= esc($tp->tp_keterampilan) ?></div>
                    </div>
                    @endif

                    <div class="box-field">
                        <div class="box-title">Materi / Bahan Kajian</div>
                        <div class="box-content"><?= esc($materi) ?></div>
                    </div>

                    <div class="box-field">
                        <div class="box-title">Indikator Soal</div>
                        <div class="box-content"><?= esc($indikator) ?></div>
                    </div>

                    <div class="box-field">
                        <table cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="vertical-align: middle;">
                                    <span class="box-title" style="margin-right: 4px;">Level:</span>
                                    <span class="level-badge <?= $lvlLower ?>"><?= $lvl ?></span>
                                    <?php if ($lvlLabel !== $lvl): ?>
                                        <span class="text-muted" style="font-size: 7.3pt;"> &mdash; <?= $lvlLabel ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($estimasi > 0): ?>
                                <td class="text-right text-muted" style="font-size: 7.4pt; vertical-align: middle; white-space: nowrap;">
                                    Estimasi: <strong><?= $estimasi ?> mnt</strong>
                                </td>
                                <?php endif; ?>
                            </tr>
                        </table>
                    </div>
                </td>

                <td class="kartu-right">
                    <div class="butir-head">
                        <span class="butir-head-title">Butir Soal No. <?= $noItem ?></span>
                        <span class="butir-head-type">[<?= $jnsL ?>]</span>
                    </div>
                    <div class="soal-content">
                        @include('cbt.kartusoal._print_butir', ['soal' => $soal, 'pembahasan' => $it->pembahasan])
                    </div>

                    <?php if (!empty($it->catatan)): ?>
                    <div class="catatan-box">
                        Catatan: <?= esc($it->catatan) ?>
                    </div>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

</body>
</html>
