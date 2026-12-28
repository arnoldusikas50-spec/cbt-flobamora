@php
    if (!function_exists('esc')) {
        function esc($v) {
            return e($v);
        }
    }
    $setting = $setting ?? \App\Models\AppSetting::instance();
    // Koleksi eloquent tidak pernah "empty()" — selalu pakai Collection supaya cabang
    // "paket kosong" benar-benar bisa tercapai.
    $items = collect($items ?? ($kartu->items ?? collect()));
    $bank = $bank ?? null;
    $paket_letter = $paket_letter ?? ($bank['letter'] ?? 'A');
    $paket_label = $paket_label ?? ($bank['label'] ?? ('Paket '.$paket_letter));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Paket <?= esc($paket_letter) ?> — <?= esc($kartu->judul ?? 'Kartu Soal') ?></title>
    <style>
        @page { margin: 1.5cm; }

        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.45;
            color: #000;
        }

        h1, h2, h3, h4 { margin: 0 0 8px 0; text-align: center; }

        table { width: 100%; border-collapse: collapse; font-size: 10pt; }

        .header-table td { vertical-align: top; padding: 2px 0; }

        .bordered-table { margin-bottom: 18px; page-break-inside: auto; }
        .bordered-table th, .bordered-table td { border: 1px solid #000; padding: 5px 7px; vertical-align: top; }
        .bordered-table th { text-align: center; font-weight: bold; background-color: #e8e8e8; }

        .page-break { page-break-before: always; }

        /* Kartu soal container per butir */
        .soal-container {
            border: 2px solid #000;
            margin-bottom: 18px;
            page-break-inside: avoid;
        }
        .soal-header {
            border-bottom: 2px solid #000;
            padding: 7px 8px;
            background-color: #f2f2f2;
        }
        .soal-body { width: 100%; border-collapse: collapse; }
        .soal-body td { vertical-align: top; }
        .soal-left {
            width: 38%;
            border-right: 2px solid #000;
            padding: 0;
        }
        .soal-right { width: 62%; padding: 10px; }

        .box-field { border-bottom: 1px solid #000; padding: 5px 7px; }
        .box-field:last-child { border-bottom: none; }
        .box-title { font-weight: bold; font-size: 9pt; margin-bottom: 2px; color: #333; }
        .box-content { font-size: 10pt; }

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
        .ranah-sikap       { background: #e3f2fd; border-color: #90caf9; }
        .ranah-keterampilan{ background: #fff3e0; border-color: #ffcc80; }

        .level-badge { display: inline-block; border: 1px solid #999; border-radius: 3px; padding: 1px 6px; font-size: 9pt; font-weight: bold; }
        .level-c1, .level-c2 { background: #dbeafe; border-color: #93c5fd; }
        .level-c3, .level-c4 { background: #fef3c7; border-color: #fcd34d; }
        .level-c5, .level-c6 { background: #fce7f3; border-color: #f9a8d4; }

        .kunci-box { margin-top: 10px; padding: 4px 8px; background: #f0f9ff; border-left: 3px solid #0ea5e9; font-size: 10pt; }

        .sign-area { width: 100%; margin-top: 40px; }
        .sign-table { width: 100%; border: none; }
        .sign-table td { width: 33%; border: none; padding: 5px; vertical-align: top; text-align: center; }
        .sign-pad { height: 70px; }

        .paket-badge {
            display: inline-block;
            background: #1d4ed8;
            color: #fff;
            font-weight: bold;
            font-size: 12pt;
            padding: 3px 16px;
            border-radius: 4px;
            letter-spacing: 1px;
        }

        .text-center { text-align: center; }
        .text-bold { font-weight: bold; }
        .soal-content img, img { max-width: 100%; height: auto; display: block; margin: 6px auto; }
        .soal-content table { border-collapse: collapse; font-size: 9pt; }
        .soal-content table td, .soal-content table th { border: 1px solid #000; padding: 3px 6px; }
        .soal-content svg { max-width: 100%; height: auto; display: block; margin: 4px auto; }
    </style>
</head>
<body>

@include('documents._kop', ['app' => $setting, 'mode' => 'resmi'])

<?php
$schoolName = esc($setting->namaSekolah());
$kepsek     = esc($setting->headmaster_name ?: '—');
$nipKepsek  = esc($setting->headmaster_nip ?: '—');
$kepsekStr  = 'NIP. ' . $nipKepsek;

$guruName = esc($kartu->teacher?->name ?? ($kartu->creator?->name ?? 'Administrator'));
$guruNip  = esc($kartu->teacher?->nip ?? '-');

$mapelName     = esc($kartu->subject?->name ?? '-');
$jenisUjianTxt = esc($kartu->examType?->name ?? '-');
$kelasTxt      = esc($kartu->level ?? '-');
$semesterTxt   = esc($kartu->academicSemester?->semester ?? '-');
$tahunTxt      = esc($kartu->academicYear?->name ?: ($kartu->academicYear?->year ?? '-'));
$bankKode      = esc($bank['code'] ?? ($kartu->questionBanks->first()?->code ?? '-'));
$bankLabel     = esc($paket_label);

$estimasiTotal = collect($items)->sum(fn ($i) => (int) ($i->estimated_minutes ?? 0));
$alokasiWaktuTxt = $estimasiTotal > 0 ? $estimasiTotal . ' Menit' : '- Menit';

$jenisInfoLabels = [
    'pg' => 'Pilihan Ganda',
    'pgk' => 'Pilihan Ganda Kompleks',
    'pgkk' => 'Benar / Salah (Kompleks)',
    'jodohkan' => 'Menjodohkan',
    'isian' => 'Isian Singkat',
    'esai' => 'Uraian / Essay',
];

$levelKognitifLabel = [
    'C1' => 'Mengingat',
    'C2' => 'Memahami',
    'C3' => 'Menerapkan',
    'C4' => 'Menganalisis',
    'C5' => 'Mengevaluasi',
    'C6' => 'Mencipta',
];

$totalSoal = count($items);
?>

<!-- ============================================================ -->
<!-- HALAMAN COVER / RINGKASAN PAKET                              -->
<!-- ============================================================ -->
<h3>KARTU SOAL UJIAN</h3>
<h4 style="font-size: 12pt; font-weight: normal; margin-bottom: 4px;"><?= esc($kartu->judul ?? '') ?></h4>
<div style="text-align:center; margin-bottom: 18px;">
    <span class="paket-badge">PAKET <?= esc($paket_letter) ?></span>
    <?php if (!empty($paket_label)): ?>
        <div style="font-size:9pt; color:#555; margin-top:4px;"><?= $bankLabel ?></div>
    <?php endif; ?>
</div>

<table class="header-table" style="margin-bottom:20px;">
    <tr>
        <td width="20%">Satuan Pendidikan</td><td width="1%">:</td><td width="35%"><b><?= $schoolName ?></b></td>
        <td width="15%">Kurikulum</td><td width="1%">:</td><td width="28%">Kurikulum Merdeka</td>
    </tr>
    <tr>
        <td>Mata Pelajaran</td><td>:</td><td><?= $mapelName ?></td>
        <td>Jenis Ujian</td><td>:</td><td><?= $jenisUjianTxt ?></td>
    </tr>
    <tr>
        <td>Kelas / Semester</td><td>:</td><td><?= $kelasTxt ?> / <?= $semesterTxt ?></td>
        <td>Paket Soal</td><td>:</td><td><b>Paket <?= esc($paket_letter) ?></b></td>
    </tr>
    <tr>
        <td>Tahun Pelajaran</td><td>:</td><td><?= $tahunTxt ?></td>
        <td>Jumlah Soal</td><td>:</td><td><?= $totalSoal ?> Soal</td>
    </tr>
    <tr>
        <td>Penyusun</td><td>:</td><td><?= $guruName ?></td>
        <td>Alokasi Waktu</td><td>:</td><td><?= $alokasiWaktuTxt ?></td>
    </tr>
    <tr>
        <td>Kode Bank</td><td>:</td><td style="font-size:9pt; color:#444;"><?= $bankKode ?></td>
        <td>Nama Paket</td><td>:</td><td style="font-size:9pt; color:#444;"><?= $bankLabel ?></td>
    </tr>
</table>

<!-- Ringkasan Distribusi Soal per Jenis -->
<?php
$jenisCounts = [];
foreach ($items as $it) {
    $jns = $it->resolved_question_type;
    $jenisCounts[$jns] = ($jenisCounts[$jns] ?? 0) + 1;
}
if (!empty($jenisCounts)): ?>
<table class="bordered-table" style="margin-bottom:20px;">
    <thead>
        <tr>
            <th colspan="2" style="text-align:center; background:#d1d5db;">Distribusi Butir Soal — Paket <?= esc($paket_letter) ?></th>
        </tr>
        <tr>
            <th width="70%">Jenis / Bentuk Soal</th>
            <th width="30%">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($jenisCounts as $jns => $cnt): ?>
        <tr>
            <td><?= esc($jenisInfoLabels[$jns] ?? 'Lainnya') ?></td>
            <td class="text-center"><?= $cnt ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td><strong>Total</strong></td>
            <td class="text-center"><strong><?= $totalSoal ?></strong></td>
        </tr>
    </tbody>
</table>
<?php endif; ?>

<!-- Tanda tangan cover — ruang TTD menampilkan berkas asli bila tersedia -->
<div class="sign-area">
    <?php
    $ttdKepsekPaket = $setting->urlBerkas('signature');
    $ttdGuruPaket = app(\App\Services\ProfilBerkasService::class)
        ->url($kartu->teacher?->signature ?? $kartu->creator?->signature);
    ?>
    <table class="sign-table">
        <tr>
            <td>
                Mengetahui,<br>Kepala Sekolah
                <div class="sign-pad" style="display:flex; align-items:flex-end; justify-content:center;">
                    <?php if ($ttdKepsekPaket): ?>
                        <img src="<?= $ttdKepsekPaket ?>" alt="Tanda tangan" style="max-height:60px; max-width:150px;">
                    <?php endif; ?>
                </div>
                <strong><?= $kepsek ?></strong><br>
                <?= $kepsekStr ?>
            </td>
            <td>
                Koordinator Kurikulum<br>&nbsp;
                <div class="sign-pad"></div>
                <strong>____________________</strong><br>NIP. -
            </td>
            <td>
                <br>Guru Mata Pelajaran
                <div class="sign-pad" style="display:flex; align-items:flex-end; justify-content:center;">
                    <?php if ($ttdGuruPaket): ?>
                        <img src="<?= $ttdGuruPaket ?>" alt="Tanda tangan" style="max-height:60px; max-width:150px;">
                    <?php endif; ?>
                </div>
                <strong><?= $guruName ?></strong><br>
                NIP. <?= $guruNip ?>
            </td>
        </tr>
    </table>
</div>

<!-- ============================================================ -->
<!-- KARTU SOAL PER BUTIR                                         -->
<!-- ============================================================ -->
<?php if ($items->isNotEmpty()): ?>
<div class="page-break"></div>

<h3 style="margin-bottom:4px;">KARTU SOAL — PAKET <?= esc($paket_letter) ?></h3>
<h4 style="font-size:11pt; font-weight:normal; margin-bottom:18px;">
    <?= $mapelName ?> — <?= $kelasTxt ?> — <?= $tahunTxt ?> / <?= $semesterTxt ?>
</h4>

<?php foreach ($items as $idx => $it):
    $noSoal    = (int) ($it->nomor ?? ($idx + 1));
    $jnsLabel  = $jenisInfoLabels[$it->resolved_question_type] ?? 'Lainnya';
    $soal      = $it->asQuestion();
    $lvl       = strtoupper((string) ($it->level_kognitif ?: ($soal?->bloom_level ?? '')));
    $lvl       = $lvl !== '' ? $lvl : '-';
    $lvlLower  = $lvl === '-' ? '' : 'level-' . strtolower($lvl);
    $lvlLabel  = $levelKognitifLabel[$lvl] ?? $lvl;
    $tp         = $it->tujuanPembelajaran;
    $cpKode     = trim((string) ($tp?->kode_cp ?? ''));
    $tujuanKode = $tp?->kode ?? '';
    $tujuanTeks = $tp?->deskripsi ?? '-';
    $materi    = $it->materi ?: ($tp?->materi_pokok ?: '-');
    $indikator = $it->indikator_soal ?: ($soal?->competency_target ?? '-');
    $estimasi  = (int) ($it->estimated_minutes ?? 0);
    $ranahSikap = trim((string) ($tp?->tp_sikap ?? '')) !== '';
    $ranahKeterampilan = trim((string) ($tp?->tp_keterampilan ?? '')) !== '';
?>
<div class="soal-container">
    <!-- Header -->
    <div class="soal-header">
        <table style="width:100%; font-size:10pt;" cellpadding="0" cellspacing="0">
            <tr>
                <td width="14%"><strong>Mata Pelajaran</strong></td><td width="1%">:</td>
                <td width="31%"><?= $mapelName ?></td>
                <td width="12%"><strong>Jenis Soal</strong></td><td width="1%">:</td>
                <td width="41%"><?= $jnsLabel ?></td>
            </tr>
            <tr>
                <td><strong>Kelas / Smt</strong></td><td>:</td>
                <td><?= $kelasTxt ?> / <?= $semesterTxt ?></td>
                <td><strong>Penyusun</strong></td><td>:</td>
                <td><?= $guruName ?></td>
            </tr>
            <tr>
                <td><strong>Tahun Pelajaran</strong></td><td>:</td>
                <td><?= $tahunTxt ?></td>
                <td><strong>Paket / No. Soal</strong></td><td>:</td>
                <td><strong>Paket <?= esc($paket_letter) ?> / No. <?= $noSoal ?></strong></td>
            </tr>
        </table>
    </div>

    <table class="soal-body">
        <tr>
            <!-- Kolom kiri: metadata kisi-kisi -->
            <td class="soal-left">
                <?php if ($cpKode || $tujuanKode): ?>
                <div class="box-field">
                    <div class="box-title">Referensi CP &amp; TP:</div>
                    <div class="box-content" style="font-size:9pt;">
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

                <div class="box-field">
                    <div class="box-title"><span class="ranah-badge ranah-pengetahuan">Pengetahuan</span> Tujuan Pembelajaran:</div>
                    <div class="box-content" style="font-size:9pt;"><?= esc($tujuanTeks) ?></div>
                </div>

                @if ($tp?->tp_sikap)
                <div class="box-field">
                    <div class="box-title"><span class="ranah-badge ranah-sikap">Sikap</span> Tujuan Pembelajaran:</div>
                    <div class="box-content" style="font-size:9pt;"><?= esc($tp->tp_sikap) ?></div>
                </div>
                @endif

                @if ($tp?->tp_keterampilan)
                <div class="box-field">
                    <div class="box-title"><span class="ranah-badge ranah-keterampilan">Keterampilan</span> Tujuan Pembelajaran:</div>
                    <div class="box-content" style="font-size:9pt;"><?= esc($tp->tp_keterampilan) ?></div>
                </div>
                @endif

                <div class="box-field">
                    <div class="box-title">Materi / Bahan Kajian:</div>
                    <div class="box-content"><?= esc($materi) ?></div>
                </div>

                <div class="box-field">
                    <div class="box-title">Indikator Soal:</div>
                    <div class="box-content" style="font-size:9pt;"><?= esc($indikator) ?></div>
                </div>

                <div class="box-field" style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <span class="box-title">Level: </span>
                        <span class="level-badge <?= $lvlLower ?>"><?= $lvl ?></span>
                        <?php if ($lvlLabel !== $lvl): ?>
                        <span style="font-size:8pt; color:#666;"> — <?= $lvlLabel ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($estimasi > 0): ?>
                    <div style="font-size:8pt; color:#666;">&#9200; <?= $estimasi ?> mnt</div>
                    <?php endif; ?>
                </div>
            </td>

            <!-- Kolom kanan: butir soal dari bank -->
            <td class="soal-right">
                <div style="margin-bottom:10px;">
                    <strong style="font-size:11pt; text-decoration:underline;">Butir Soal No. <?= $noSoal ?></strong>
                    <span style="font-size:9pt; color:#666; margin-left:10px;">[<?= $jnsLabel ?>]</span>
                </div>

                <div class="soal-content" style="min-height:140px; border-top:1px dashed #ccc; padding-top:8px;">
                    @include('cbt.kartusoal._print_butir', ['soal' => $soal, 'pembahasan' => $it->pembahasan])
                </div>

                <?php if (!empty($it->catatan)): ?>
                <div style="margin-top:8px; font-size:8pt; color:#888;">
                    <em>Catatan: <?= esc($it->catatan) ?></em>
                </div>
                <?php endif; ?>
            </td>
        </tr>
    </table>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="page-break"></div>
<div style="padding:24px; text-align:center; color:#666; border:1px dashed #999;">
    <p style="font-size:12pt; margin:0 0 6px;"><strong>Paket <?= esc($paket_letter) ?> belum berisi butir soal.</strong></p>
    <p style="font-size:10pt; margin:0;">Bank <em><?= $bankKode ?></em> belum punya soal. Ajukan kartu ini lalu gunakan
        <em>Buat Bank Soal</em> untuk menyusun paket terlebih dahulu.</p>
</div>
<?php endif; ?>

</body>
</html>
