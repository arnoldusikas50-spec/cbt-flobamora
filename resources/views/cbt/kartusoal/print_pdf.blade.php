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
    <title>Kisi-Kisi & Kartu Soal - <?= esc($kartu->judul ?? 'Untitled') ?></title>
    <style>
        /* Default Page Setup */
        @page {
            margin: 1.5cm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
        }

        /* Typography */
        h1, h2, h3, h4 {
            margin: 0 0 10px 0;
            text-align: center;
        }
        
        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }

        /* Tables layout */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
        }

        .header-table {
            margin-bottom: 20px;
        }

        .header-table td {
            vertical-align: top;
            padding: 2px 0;
        }

        /* Bordered tables - like Kisi-Kisi / Kartu Soal grids */
        .bordered-table {
            margin-bottom: 20px;
            page-break-inside: auto;
        }

        .bordered-table th, .bordered-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
        }

        .bordered-table th {
            text-align: center;
            font-weight: bold;
            background-color: #e8e8e8;
        }

        .page-break {
            page-break-before: always;
        }
        
        .kartu-container {
            border: 2px solid #000;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }

        .kartu-header {
            border-bottom: 2px solid #000;
            padding: 8px;
            background-color: #f2f2f2;
        }

        .kartu-body {
            width: 100%;
            border-collapse: collapse;
        }
        .kartu-body td {
            vertical-align: top;
        }

        .kartu-left {
            width: 38%;
            border-right: 2px solid #000;
            padding: 0;
        }

        .kartu-right {
            width: 62%;
            padding: 10px;
        }

        .kartu-left .box-field {
            border-bottom: 1px solid #000;
            padding: 6px 8px;
        }
        .kartu-left .box-field:last-child {
            border-bottom: none;
        }

        .box-title {
            font-weight: bold;
            font-size: 9pt;
            margin-bottom: 3px;
            color: #333;
        }
        .box-content {
            font-size: 10pt;
        }

        /* Ranah badge */
        .ranah-badge {
            display: inline-block;
            border: 1px solid #ccc;
            border-radius: 3px;
            padding: 1px 5px;
            font-size: 8pt;
            font-weight: bold;
            margin-right: 3px;
        }
        .ranah-pengetahuan { background: #e8f5e9; border-color: #a5d6a7; }
        .ranah-sikap { background: #e3f2fd; border-color: #90caf9; }
        .ranah-keterampilan { background: #fff3e0; border-color: #ffcc80; }

        /* Level kognitif badge */
        .level-badge {
            display: inline-block;
            border: 1px solid #999;
            border-radius: 3px;
            padding: 1px 6px;
            font-size: 9pt;
            font-weight: bold;
        }
        .level-c1, .level-c2 { background: #dbeafe; border-color: #93c5fd; }
        .level-c3, .level-c4 { background: #fef3c7; border-color: #fcd34d; }
        .level-c5, .level-c6 { background: #fce7f3; border-color: #f9a8d4; }

        .sign-area {
            width: 100%;
            margin-top: 40px;
        }
        .sign-table {
            width: 100%;
            border: none;
        }
        .sign-table td {
            width: 33%;
            border: none;
            padding: 5px;
            vertical-align: top;
            text-align: center;
        }
        
        .sign-pad {
            height: 70px;
        }

        /* CP Info box */
        .cp-info-box {
            background: #f8f9fc;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 4px 8px;
            margin-bottom: 5px;
            font-size: 9pt;
        }
        .cp-info-box .cp-label {
            font-weight: bold;
            color: #555;
        }

        .soal-content img, .kartu-container img, img {
            max-width: 100%;
            height: auto;
            display: block;
            margin: 6px auto;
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
    'pg' => 'Pilihan Ganda',
    'pgk' => 'Pilihan Ganda Kompleks',
    'pgkk' => 'Benar / Salah (Kompleks)',
    'jodohkan' => 'Menjodohkan',
    'isian' => 'Isian Singkat',
    'esai' => 'Uraian / Essay',
];

// Aggregate Bentuk Soal counts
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

$totalSoal   = count($items);
$alokasiWaktu = collect($items)->sum(fn($i) => (int)($i->estimated_minutes ?? 0));
$alokasiWaktuTxt = $alokasiWaktu > 0 ? $alokasiWaktu . ' Menit' : '- Menit';

// Level kognitif helper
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
<!-- KISI KISI SECTION                                            -->
<!-- ============================================================ -->
<div class="kisi-kisi-section">
    <h3>KISI-KISI PENULISAN SOAL UJIAN</h3>
    <h4 style="font-size: 12pt; font-weight: normal; margin-bottom: 5px;"><?= esc($kartu->judul ?? '') ?></h4>
    
    <table class="header-table" style="margin-top:20px;">
        <tr>
            <td width="20%">Satuan Pendidikan</td>
            <td width="1%">:</td>
            <td width="35%"><b><?= $schoolName ?></b></td>
            
            <td width="15%">Kurikulum</td>
            <td width="1%">:</td>
            <td width="28%">Kurikulum Merdeka</td>
        </tr>
        <tr>
            <td>Mata Pelajaran</td>
            <td>:</td>
            <td><?= $mapelName ?></td>
            
            <td>Jenis Ujian</td>
            <td>:</td>
            <td><?= $jenisUjianTxt ?></td>
        </tr>
        <tr>
            <td>Kelas / Semester</td>
            <td>:</td>
            <td><?= $kelasTxt ?> / <?= $semesterTxt ?></td>
            
            <td>Alokasi Waktu</td>
            <td>:</td>
            <td><?= $alokasiWaktuTxt ?></td>
        </tr>
        <tr>
            <td>Tahun Pelajaran</td>
            <td>:</td>
            <td><?= $tahunTxt ?></td>
            
            <td>Jumlah Soal</td>
            <td>:</td>
            <td><?= $totalSoal ?> Soal</td>
        </tr>
        <tr>
            <td>Penyusun</td>
            <td>:</td>
            <td><?= $guruName ?></td>
            
            <td>Bentuk Soal</td>
            <td>:</td>
            <td><?= $bentukSoalText ?></td>
        </tr>
    </table>

    <!-- Tabel Kisi-Kisi dengan kolom CP & TP -->
    <table class="bordered-table">
        <thead>
            <tr>
                <th width="4%">No.</th>
                <th width="12%">Kode CP / TP</th>
                <th width="22%">Capaian &amp; Tujuan Pembelajaran</th>
                <th width="16%">Materi Pokok / Kajian</th>
                <th width="22%">Indikator Soal</th>
                <th width="9%">Level<br>Kognitif</th>
                <th width="9%">Bentuk<br>Soal</th>
                <th width="6%">No<br>Soal</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($items->isEmpty()): ?>
            <tr><td colspan="8" class="text-center">Belum ada item soal</td></tr>
            <?php else: ?>
                <?php foreach ($items as $idx => $it): 
                    $noItem = (int) ($it->nomor ?? ($idx + 1));
                    $jnsL = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
                    $lvl = strtoupper((string) ($it->level_kognitif ?: ($it->soal?->bloom_level ?? '')));
                    $lvl = $lvl !== '' ? $lvl : '-';
                    $tp = $it->tujuanPembelajaran;
                    $cpKode = trim((string) ($tp?->kode_cp ?? ''));
                    $tujuanKode = $tp?->kode ?? '';
                    $tujuanTeks = $tp?->deskripsi ?? '-';
                    $materi = $it->materi ?: ($tp?->materi_pokok ?: '-');
                    $indikator = $it->indikator_soal ?: ($it->soal?->competency_target ?? '-');
                ?>
                <tr>
                    <td class="text-center"><?= $noItem ?></td>
                    <td>
                        <?php if ($cpKode): ?>
                            <strong>CP:</strong> <?= esc($cpKode) ?><br>
                        <?php endif; ?>
                        <?php if ($tujuanKode): ?>
                            <strong>TP:</strong> <?= esc($tujuanKode) ?>
                        <?php elseif (!$cpKode): ?>
                            <em style="color:#999;">-</em>
                        <?php endif; ?>
                    </td>
                    <td><?= esc($tujuanTeks) ?></td>
                    <td><?= esc($materi) ?></td>
                    <td><?= esc($indikator) ?></td>
                    <td class="text-center text-bold"><?= $lvl ?></td>
                    <td class="text-center"><?= $jnsL ?></td>
                    <td class="text-center"><?= $noItem ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Signature for Kisi-Kisi -->
    <div class="sign-area">
        <table class="sign-table">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala Sekolah
                    <div class="sign-pad"></div>
                    <strong><?= $kepsek ?></strong><br>
                    <?= $kepsekStr ?>
                </td>
                <td>
                    <!-- Koordinator Kurikulum (center) -->
                    Koordinator Kurikulum<br>
                    &nbsp;
                    <div class="sign-pad"></div>
                    <strong>____________________</strong><br>
                    NIP. -
                </td>
                <td>
                    <br>
                    Guru Mata Pelajaran
                    <div class="sign-pad"></div>
                    <strong><?= $guruName ?></strong><br>
                    NIP. <?= $guruNip ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<!-- PAGE BREAK FOR KARTU SOAL DETAILS -->
<?php if ($items->isNotEmpty()): ?>
<div class="page-break"></div>

<!-- ============================================================ -->
<!-- KARTU SOAL SECTION                                           -->
<!-- ============================================================ -->
<div class="kartu-soal-section">
    <h3 style="margin-bottom:5px;">KARTU SOAL UJIAN</h3>
    <h4 style="font-size: 11pt; font-weight: normal; margin-bottom: 20px;">
        <?= $mapelName ?> — <?= $kelasTxt ?> — <?= $tahunTxt ?> / <?= $semesterTxt ?>
    </h4>

    <?php foreach ($items as $idx => $it): 
        $noItem = (int) ($it->nomor ?? ($idx + 1));
        $jnsL = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
        $soal = $it->asQuestion();
        $lvl = strtoupper((string) ($it->level_kognitif ?: ($soal?->bloom_level ?? '')));
        $lvl = $lvl !== '' ? $lvl : '-';
        $lvlLower = $lvl === '-' ? '' : 'level-' . strtolower($lvl);
        $lvlLabel = $levelKognitifLabel[$lvl] ?? $lvl;
        $tp = $it->tujuanPembelajaran;
        $cpKode = trim((string) ($tp?->kode_cp ?? ''));
        $tujuanKode = $tp?->kode ?? '';
        $tujuanTeks = $tp?->deskripsi ?? '-';
        $materi = $it->materi ?: ($tp?->materi_pokok ?: '-');
        $indikator = $it->indikator_soal ?: ($soal?->competency_target ?? '-');
        $estimasi = (int) ($it->estimated_minutes ?? 0);
    ?>

    <div class="kartu-container">
        <!-- Kartu Header -->
        <div class="kartu-header">
            <table style="width:100%; font-size: 10pt;" cellpadding="0" cellspacing="0">
                <tr>
                    <td width="14%"><strong>Mata Pelajaran</strong></td>
                    <td width="1%">:</td>
                    <td width="31%"><?= $mapelName ?></td>
                    
                    <td width="12%"><strong>Jenis Soal</strong></td>
                    <td width="1%">:</td>
                    <td width="41%"><?= $jnsL ?></td>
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
                    <td><strong><?= $noItem ?></strong></td>
                </tr>
            </table>
        </div>

        <table class="kartu-body">
            <tr>
                <!-- Left Info column -->
                <td class="kartu-left">

                    <!-- Kode CP & TP -->
                    <?php if ($cpKode || $tujuanKode): ?>
                    <div class="box-field">
                        <div class="box-title">Referensi CP &amp; TP:</div>
                        <div class="box-content" style="font-size: 9pt;">
                            <?php if ($cpKode): ?>
                                <strong>CP:</strong> <?= esc($cpKode) ?><br>
                            <?php endif; ?>
                            <?php if ($tujuanKode): ?>
                                <strong>Kode TP:</strong> <?= esc($tujuanKode) ?>
                            <?php endif; ?>
                            <?php if (!empty($tp?->tingkat)): ?>
                                <br><strong>Tingkat:</strong> <?= esc($tp->tingkat) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Tujuan Pembelajaran -->
                    <div class="box-field">
                        <div class="box-title">
                            <span class="ranah-badge ranah-pengetahuan">Pengetahuan</span>
                            Tujuan Pembelajaran:
                        </div>
                        <div class="box-content" style="font-size: 9pt;"><?= esc($tujuanTeks) ?></div>
                    </div>

                    @if ($tp?->tp_sikap)
                    <div class="box-field">
                        <div class="box-title">
                            <span class="ranah-badge ranah-sikap">Sikap</span>
                            Tujuan Pembelajaran:
                        </div>
                        <div class="box-content" style="font-size: 9pt;"><?= esc($tp->tp_sikap) ?></div>
                    </div>
                    @endif

                    @if ($tp?->tp_keterampilan)
                    <div class="box-field">
                        <div class="box-title">
                            <span class="ranah-badge ranah-keterampilan">Keterampilan</span>
                            Tujuan Pembelajaran:
                        </div>
                        <div class="box-content" style="font-size: 9pt;"><?= esc($tp->tp_keterampilan) ?></div>
                    </div>
                    @endif

                    <!-- Materi -->
                    <div class="box-field">
                        <div class="box-title">Materi / Bahan Kajian:</div>
                        <div class="box-content"><?= esc($materi) ?></div>
                    </div>

                    <!-- Indikator Soal -->
                    <div class="box-field">
                        <div class="box-title">Indikator Soal:</div>
                        <div class="box-content" style="font-size: 9pt;"><?= esc($indikator) ?></div>
                    </div>

                    <!-- Level Kognitif + Estimasi -->
                    <div class="box-field" style="display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <span class="box-title">Level: </span>
                            <span class="level-badge <?= $lvlLower ?>"><?= $lvl ?></span>
                            <?php if ($lvlLabel !== $lvl): ?>
                            <span style="font-size: 8pt; color: #666;"> — <?= $lvlLabel ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($estimasi > 0): ?>
                        <div style="font-size: 8pt; color: #666;">
                            &#9200; <?= $estimasi ?> mnt
                        </div>
                        <?php endif; ?>
                    </div>
                </td>

                <!-- Right Question Box -->
                <td class="kartu-right">
                    <div style="margin-bottom: 10px;">
                        <strong style="font-size: 11pt; text-decoration: underline;">Butir Soal No. <?= $noItem ?></strong>
                        <span style="font-size: 9pt; color: #666; margin-left: 10px;">[<?= $jnsL ?>]</span>
                    </div>
                    <div class="soal-content" style="min-height: 140px; border-top: 1px dashed #ccc; padding-top: 8px;">
                        @include('cbt.kartusoal._print_butir', ['soal' => $soal, 'pembahasan' => $it->pembahasan])
                    </div>

                    <?php if (!empty($it->catatan)): ?>
                    <div style="margin-top: 8px; font-size: 8pt; color: #888;">
                        <em>Catatan: <?= esc($it->catatan) ?></em>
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
