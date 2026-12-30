<?php

namespace App\Exports;

use App\Models\AppSetting;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\Referensi;
use App\Models\School;
use App\Services\Kurikulum\AlokasiWaktuService;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Mengekspor Modul Ajar / RPM lengkap ke format Word (.docx) menggunakan PhpOffice\PhpWord
 * dengan gaya tabel biru akademik yang selaras dengan Pratinjau A4 dan PDF.
 */
class ModulExporter
{
    private const BORDER_STD = ['borderSize' => 6, 'borderColor' => '93C5FD', 'cellMargin' => 80];

    private const CELL_HEADER = ['bgColor' => '2563EB'];

    private const CELL_NAVY = ['bgColor' => '1E3A8A'];

    private const CELL_LABEL = ['bgColor' => 'EFF6FF'];

    private const CELL_INTI = ['bgColor' => 'ECFDF5'];

    private const CELL_SELINGAN = ['bgColor' => 'FFFBEB'];

    private const CELL_SUB = ['bgColor' => 'F8FAFC'];

    public function __construct(private AlokasiWaktuService $alokasi) {}

    public function build(ModulAjar $modul, bool $draft = false): string
    {
        $modul->load([
            'template',
            'teacher',
            'subject',
            'classroom',
            'modelPembelajaran',
            'modulTp.tujuanPembelajaran.cp',
            'pertemuan.kegiatan',
            'lampiran',
        ]);

        $sekolah = School::first();
        $namaSekolah = $sekolah?->name ?: (AppSetting::instance()->namaSekolah() ?: '-');

        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord();
        $word->setDefaultFontName('Bookman Old Style');
        $word->setDefaultFontSize(10);

        $section = $word->addSection([
            'pageSizeW' => 11906, // A4 width in twips
            'pageSizeH' => 16838, // A4 height in twips
            'marginTop' => 1020,
            'marginBottom' => 1020,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        if ($draft || ! in_array($modul->status, ['final', 'dicetak', 'disahkan'], true)) {
            $section->addHeader()->addText(
                'DRAFT - BELUM DISAHKAN',
                ['bold' => true, 'color' => 'E11D48', 'size' => 8.5],
                ['alignment' => Jc::RIGHT]
            );
        }

        $kodeDok = $modul->kode_dokumen ?: "DRAFT-MA-{$modul->id}";
        $section->addFooter()->addText(
            "{$kodeDok} | Versi {$modul->versi}",
            ['size' => 8.5, 'color' => '64748B'],
            ['alignment' => Jc::RIGHT]
        );

        // Header Dokumen
        $section->addText('MODUL AJAR', ['bold' => true, 'size' => 14, 'color' => '1E3A8A'], ['alignment' => Jc::CENTER]);
        $section->addText(
            strtoupper($modul->subject?->name ?? '-').' - FASE '.($modul->fase ?: 'E'),
            ['bold' => true, 'size' => 11, 'color' => '1E40AF'],
            ['alignment' => Jc::CENTER]
        );
        $section->addText("Topik : {$modul->judul}", ['bold' => true, 'size' => 10.5, 'color' => '0F172A'], ['alignment' => Jc::CENTER]);
        $section->addText(
            'Format dokumen: '.($modul->template?->nama ?: 'Modul Ajar'),
            ['italic' => true, 'size' => 9.5, 'color' => '475569'],
            ['alignment' => Jc::CENTER]
        );
        $section->addTextBreak(1);

        $this->renderIdentitas($section, $modul, $namaSekolah);
        $this->renderIdentifikasi($section, $modul);
        $this->renderDesain($section, $modul, $sekolah);
        $this->renderPengalaman($section, $modul);
        $this->renderAsesmen($section, $modul);
        $this->renderRefleksi($section, $modul);
        $this->renderGlosarium($section, $modul);
        $this->renderDaftarPustaka($section, $modul);
        $this->renderTandaTangan($section, $modul, $sekolah, $namaSekolah);
        $this->renderLampiran($section, $modul);

        $path = storage_path("app/exports/modul-ajar-{$modul->id}-v{$modul->versi}.docx");
        @mkdir(dirname($path), 0775, true);
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return $path;
    }

    private function addHeading($section, string $title): void
    {
        $section->addTextBreak(0);
        $section->addText($title, ['bold' => true, 'size' => 11, 'color' => '1E40AF']);
    }

    /**
     * Judul bagian mengikuti template yang dipilih guru, dengan cadangan judul bawaan.
     */
    private function judulBagian(ModulAjar $modul, string $kunci, string $bawaan): string
    {
        foreach ((array) ($modul->template?->struktur['bagian'] ?? []) as $def) {
            if (is_array($def) && ($def['kunci'] ?? null) === $kunci && filled($def['judul'] ?? null)) {
                return (string) $def['judul'];
            }
        }

        return $bawaan;
    }

    private function renderIdentitas($section, ModulAjar $modul, string $namaSekolah): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'identitas', 'A. IDENTITAS MODUL AJAR'));
        $t = $section->addTable(self::BORDER_STD);

        $rows = [
            ['Satuan Pendidikan', $namaSekolah, 'Tahun Pelajaran', (string) ($modul->academic_year_id ?: '2026/2027')],
            ['Mata Pelajaran', $modul->subject?->name ?? '-', 'Fase / Kelas', 'Fase '.($modul->fase ?: '-').' / '.($modul->classroom?->name ?: ($modul->tingkat ?: '-'))],
            ['Materi / Topik', trim(($modul->kode_topik ? $modul->kode_topik.' ' : '').$modul->judul), 'Alokasi Waktu', $this->alokasi->formatIdentitasAlokasi($modul)],
            ['Guru Pengampu', $modul->teacher?->name ?? '-', 'Model Pembelajaran', $modul->modelPembelajaran?->nama ?? '-'],
        ];

        foreach ($rows as [$l1, $v1, $l2, $v2]) {
            $t->addRow();
            $t->addCell(1900, self::CELL_LABEL)->addText($l1, ['bold' => true, 'color' => '1E3A8A', 'size' => 9.5]);
            $t->addCell(2850)->addText((string) $v1, ['size' => 9.5]);
            $t->addCell(1900, self::CELL_LABEL)->addText($l2, ['bold' => true, 'color' => '1E3A8A', 'size' => 9.5]);
            $t->addCell(2850)->addText((string) $v2, ['size' => 9.5]);
        }
    }

    private function renderIdentifikasi($section, ModulAjar $modul): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'identifikasi', 'B. IDENTIFIKASI'));
        $ident = (array) ($modul->bagian['identifikasi'] ?? []);
        $kar = (array) ($ident['karakteristik'] ?? []);

        $section->addText('1. Karakteristik Murid dan Materi Pelajaran', ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
        $t1 = $section->addTable(self::BORDER_STD);
        $t1->addRow();
        $t1->addCell(2400, self::CELL_HEADER)->addText('Aspek', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t1->addCell(7100, self::CELL_HEADER)->addText('Deskripsi', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);

        foreach ([
            'Pengetahuan Awal' => $kar['pengetahuan_awal'] ?? '-',
            'Karakteristik' => $kar['karakteristik_murid'] ?? '-',
            'Tingkat Kesulitan' => $kar['tingkat_kesulitan'] ?? '-',
            'Struktur Materi' => $kar['struktur_materi'] ?? '-',
        ] as $aspek => $desc) {
            $t1->addRow();
            $t1->addCell(2400, self::CELL_SUB)->addText($aspek, ['bold' => true, 'size' => 9.5]);
            $t1->addCell(7100)->addText((string) $desc, ['size' => 9.5]);
        }

        $section->addText('2. Dimensi Profil Lulusan yang Relevan', ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
        $t2 = $section->addTable(self::BORDER_STD);
        $t2->addRow();
        $t2->addCell(2100, self::CELL_HEADER)->addText('Dimensi', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t2->addCell(3200, self::CELL_HEADER)->addText('Indikator Pemilihan', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t2->addCell(4200, self::CELL_HEADER)->addText('Alasan Pemilihan', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);

        $dimensi = (array) ($ident['dimensi'] ?? []);
        if ($dimensi === []) {
            $t2->addRow();
            $t2->addCell(2100)->addText('-', ['size' => 9.5]);
            $t2->addCell(3200)->addText('-', ['size' => 9.5]);
            $t2->addCell(4200)->addText('-', ['size' => 9.5]);
        } else {
            foreach ($dimensi as $d) {
                $t2->addRow();
                $t2->addCell(2100)->addText((string) ($d['dimensi'] ?? ''), ['bold' => true, 'size' => 9.5]);
                $t2->addCell(3200)->addText((string) ($d['indikator_pemilihan'] ?? ''), ['size' => 9.5]);
                $t2->addCell(4200)->addText((string) ($d['alasan'] ?? ''), ['size' => 9.5]);
            }
        }
    }

    private function renderDesain($section, ModulAjar $modul, ?School $sekolah): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'desain', 'C. DESAIN PEMBELAJARAN'));
        $desain = (array) ($modul->bagian['desain'] ?? []);

        $cpTexts = $modul->modulTp->map(fn ($m) => strip_tags((string) $m->tujuanPembelajaran?->cp?->deskripsi))->filter()->unique()->implode("\n");
        $tpTexts = $modul->modulTp->values()->map(fn ($m, $i) => ($i + 1).'. '.$m->tujuanPembelajaran?->deskripsi)->implode("\n");
        $topikTexts = $modul->pertemuan->map(fn ($p) => "Pertemuan {$p->nomor} ({$p->jp} JP): {$p->judul}")->implode("\n");
        $lintasTexts = collect((array) ($desain['lintas_disiplin'] ?? []))->map(fn ($l) => ($l['mapel'] ?? '').' - '.($l['keterkaitan'] ?? ''))->implode("\n");
        $kemitraanTexts = collect((array) ($desain['kemitraan'] ?? []))->map(fn ($k) => ($k['mitra'] ?? '').' - '.($k['peran'] ?? ''))->implode("\n");

        $sintaksNames = collect((array) ($modul->modelPembelajaran?->sintaks ?? []))->map(fn ($s) => "({$s['urutan']}) {$s['nama']}")->implode(', ');
        $pedagogis = trim("Model {$modul->modelPembelajaran?->nama}: {$sintaksNames}\n".($desain['alasan_pemilihan_model'] ?? ''));

        $ling = (array) ($desain['lingkungan'] ?? []);
        $lingText = $ling !== []
            ? "Fisik: ".($ling['fisik'] ?? '-')."\nVirtual: ".($ling['virtual'] ?? '-')."\nBudaya: ".($ling['budaya'] ?? '-')
            : ($sekolah?->lingkungan_belajar ?? '-');

        $digitalText = implode("\n", array_map(fn ($d) => "• {$d}", (array) ($desain['pemanfaatan_digital'] ?? [])));

        $ipl = (array) ($desain['integrasi_potensi_lokal'] ?? []);
        $lokalText = $ipl !== []
            ? implode('; ', (array) ($ipl['fenomena_contoh'] ?? []))
            : ($sekolah?->potensi_lokal ?? '-');

        $t = $section->addTable(self::BORDER_STD);
        foreach ([
            ['Capaian Pembelajaran', $cpTexts ?: '-'],
            ['Lintas Disiplin Ilmu', $lintasTexts ?: '-'],
            ['Tujuan Pembelajaran', $tpTexts ?: '-'],
            ['Topik Pembelajaran', $topikTexts ?: '-'],
            ['Praktik Pedagogis', $pedagogis ?: '-'],
            ['Kemitraan Pembelajaran', $kemitraanTexts ?: '-'],
            ['Lingkungan Pembelajaran', $lingText],
            ['Pemanfaatan Digital', $digitalText ?: '-'],
            ['Integrasi Potensi Lokal', $lokalText],
        ] as [$label, $val]) {
            $t->addRow();
            $t->addCell(2400, self::CELL_LABEL)->addText($label, ['bold' => true, 'color' => '1E3A8A', 'size' => 9.5]);
            $cell = $t->addCell(7100);
            foreach (explode("\n", (string) $val) as $line) {
                $cell->addText($line, ['size' => 9.5]);
            }
        }
    }

    private function renderPengalaman($section, ModulAjar $modul): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'pengalaman', 'D. PENGALAMAN BELAJAR'));
        $section->addText(
            'Pengalaman belajar dirancang berdasarkan prinsip Mindful, Meaningful, dan Joyful dengan model '.($modul->modelPembelajaran?->nama ?? '-').'.',
            ['italic' => true, 'size' => 9.5, 'color' => '475569']
        );

        foreach ($modul->pertemuan as $p) {
            $menitTotal = $p->jp * ($modul->menit_per_jp ?: 45);
            $banner = $section->addTable(['borderSize' => 0, 'cellMargin' => 80]);
            $banner->addRow();
            $banner->addCell(7000, self::CELL_NAVY)->addText('PERTEMUAN '.$p->nomor.': '.strtoupper($p->judul), ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            $banner->addCell(2500, self::CELL_NAVY)->addText("(Alokasi: {$menitTotal} Menit)", ['italic' => true, 'color' => 'FFFFFF', 'size' => 9], ['alignment' => Jc::RIGHT]);

            $t = $section->addTable(self::BORDER_STD);
            $t->addRow();
            $t->addCell(2000, self::CELL_HEADER)->addText('Tahap', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            $t->addCell(6300, self::CELL_HEADER)->addText('Kegiatan', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            $t->addCell(1200, self::CELL_HEADER)->addText('Waktu', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);

            foreach ($p->kegiatan as $k) {
                $t->addRow();
                $isi = (array) $k->isi;
                $cellBg = match ($k->jenis) {
                    'inti' => self::CELL_INTI,
                    'selingan' => self::CELL_SELINGAN,
                    default => self::CELL_LABEL,
                };
                $textColor = match ($k->jenis) {
                    'inti' => '047857',
                    'selingan' => 'B45309',
                    default => '1E40AF',
                };
                $c1 = $t->addCell(2000, $cellBg);
                $c1->addText($k->jenis === 'inti' ? 'Kegiatan Inti' : ucfirst($k->jenis), ['bold' => true, 'color' => $textColor, 'size' => 9]);
                if ($k->tahap) {
                    $c1->addText($k->tahap, ['size' => 8.5, 'color' => $textColor]);
                }

                $c2 = $t->addCell(6300);
                if ($k->jenis === 'inti') {
                    $c2->addText('Aktivitas Guru:', ['bold' => true, 'size' => 9]);
                    foreach ((array) ($isi['aktivitas_guru'] ?? []) as $ag) {
                        $c2->addText("• {$ag}", ['size' => 9]);
                    }
                    $c2->addText('Aktivitas Murid:', ['bold' => true, 'size' => 9]);
                    foreach ((array) ($isi['aktivitas_murid'] ?? []) as $am) {
                        $c2->addText("• {$am}", ['size' => 9]);
                    }
                    if (! empty($isi['produk'])) {
                        $c2->addText("Produk/Output: {$isi['produk']}", ['size' => 9]);
                    }
                    if (! empty($isi['strategi_diferensiasi'])) {
                        $c2->addText("Diferensiasi: {$isi['strategi_diferensiasi']}", ['size' => 9]);
                    }
                } elseif ($k->jenis === 'selingan') {
                    $c2->addText((string) ($isi['nama'] ?? 'Ice Breaking'), ['bold' => true, 'size' => 9]);
                    $c2->addText((string) ($isi['deskripsi'] ?? ''), ['size' => 9]);
                } else {
                    foreach ((array) ($isi['butir'] ?? []) as $b) {
                        $c2->addText("• {$b}", ['size' => 9]);
                    }
                }

                $t->addCell(1200)->addText("{$k->menit} menit", ['bold' => true, 'size' => 9], ['alignment' => Jc::CENTER]);
            }
        }
    }

    private function renderAsesmen($section, ModulAjar $modul): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'asesmen', 'E. ASESMEN PEMBELAJARAN'));
        $t = $section->addTable(self::BORDER_STD);
        $t->addRow();
        $t->addCell(2400, self::CELL_HEADER)->addText('Jenis Asesmen', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t->addCell(2600, self::CELL_HEADER)->addText('Teknik', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t->addCell(4500, self::CELL_HEADER)->addText('Instrumen', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);

        foreach ([
            ['Asesmen Awal (Diagnostik)', 'Tanya jawab lisan', 'Soal pemantik lisan (Lampiran 1.a).'],
            ['Asesmen Proses (Formatif)', 'Observasi & diskusi', 'Rubrik sikap, pengetahuan, keterampilan skala 1-4 (Lampiran 1.b).'],
            ['Asesmen Produk/Proyek', 'Penilaian laporan/presentasi', 'Rubrik penilaian produk proyek (Lampiran 1.b).'],
            ['Asesmen Akhir (Sumatif)', 'Tes tertulis / CBT', 'Butir soal Bank Soal & kisi-kisi (Lampiran 1.c).'],
        ] as [$j, $tk, $ins]) {
            $t->addRow();
            $t->addCell(2400)->addText($j, ['bold' => true, 'size' => 9.5]);
            $t->addCell(2600)->addText($tk, ['size' => 9.5]);
            $t->addCell(4500)->addText($ins, ['size' => 9.5]);
        }
    }

    private function renderRefleksi($section, ModulAjar $modul): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'refleksi', 'F. REFLEKSI GURU DAN PESERTA DIDIK'));
        $ref = (array) ($modul->bagian['refleksi'] ?? []);
        $t = $section->addTable(self::BORDER_STD);
        $t->addRow();
        $t->addCell(4750, self::CELL_HEADER)->addText('Refleksi Guru', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t->addCell(4750, self::CELL_HEADER)->addText('Refleksi Peserta Didik', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t->addRow();
        $c1 = $t->addCell(4750);
        foreach ((array) ($ref['guru'] ?? ['-']) as $i => $rg) {
            $c1->addText(($i + 1).". {$rg}", ['size' => 9.5]);
        }
        $c2 = $t->addCell(4750);
        foreach ((array) ($ref['murid'] ?? ['-']) as $i => $rm) {
            $c2->addText(($i + 1).". {$rm}", ['size' => 9.5]);
        }
    }

    private function renderGlosarium($section, ModulAjar $modul): void
    {
        $glos = (array) ($modul->bagian['glosarium'] ?? []);
        if ($glos === []) {
            return;
        }
        $this->addHeading($section, $this->judulBagian($modul, 'glosarium', 'G. GLOSARIUM'));
        $t = $section->addTable(self::BORDER_STD);
        $t->addRow();
        $t->addCell(2500, self::CELL_HEADER)->addText('Istilah', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        $t->addCell(7000, self::CELL_HEADER)->addText('Penjelasan', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
        foreach ($glos as $g) {
            $t->addRow();
            $t->addCell(2500)->addText((string) ($g['istilah'] ?? ''), ['bold' => true, 'size' => 9.5]);
            $t->addCell(7000)->addText((string) ($g['definisi'] ?? ''), ['size' => 9.5]);
        }
    }

    private function renderDaftarPustaka($section, ModulAjar $modul): void
    {
        $this->addHeading($section, $this->judulBagian($modul, 'daftar_pustaka', 'H. DAFTAR PUSTAKA'));
        $refs = Referensi::query()
            ->where('diverifikasi', true)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $modul->subject_id))
            ->get();

        if ($refs->isEmpty()) {
            $section->addText('(Perlu diisi dari referensi terverifikasi)', ['italic' => true, 'size' => 9.5]);

            return;
        }

        foreach ($refs as $r) {
            $section->addText("• {$r->sitasi}", ['size' => 9.5]);
        }
    }

    private function renderTandaTangan($section, ModulAjar $modul, ?School $sekolah, string $namaSekolah): void
    {
        $section->addTextBreak(1);
        $appSetting = AppSetting::instance();
        $kota = $sekolah?->kota_tanda_tangan ?: ($appSetting->village ?: 'Nunuanah');
        $kepala = $sekolah?->headmaster_name ?: ($appSetting->headmaster_name ?: '.........................');
        $nipKepala = $sekolah?->headmaster_nip ?: ($appSetting->headmaster_nip ?: '.........................');
        $tanggal = now()->translatedFormat('d F Y');

        $t = $section->addTable(self::BORDER_STD);
        $t->addRow();
        $c1 = $t->addCell(4750);
        $c1->addText('Mengetahui,', ['size' => 9.5]);
        $c1->addText("Kepala {$namaSekolah}", ['size' => 9.5]);
        $c1->addTextBreak(3);
        $c1->addText($kepala, ['bold' => true, 'underline' => 'single', 'size' => 9.5]);
        $c1->addText('NIP. '.$nipKepala, ['size' => 9.5]);

        $c2 = $t->addCell(4750);
        $c2->addText("{$kota}, {$tanggal}", ['size' => 9.5]);
        $c2->addText('Guru Mata Pelajaran '.($modul->subject?->name ?? ''), ['size' => 9.5]);
        $c2->addTextBreak(3);
        $c2->addText($modul->teacher?->name ?? '.........................', ['bold' => true, 'underline' => 'single', 'size' => 9.5]);
        $c2->addText('NIP. '.($modul->teacher?->nip ?? '.........................'), ['size' => 9.5]);
    }

    private function renderLampiran($section, ModulAjar $modul): void
    {
        $diagnostik = (array) ($modul->lampiran->firstWhere('jenis', 'diagnostik')?->isi ?? []);
        $rubrik = (array) ($modul->lampiran->firstWhere('jenis', 'rubrik')?->isi ?? []);
        $soal = (array) ($modul->lampiran->firstWhere('jenis', 'soal_sumatif')?->isi ?? []);
        $materi = (array) ($modul->lampiran->firstWhere('jenis', 'materi')?->isi ?? []);
        $lkpd = (array) ($modul->lampiran->firstWhere('jenis', 'lkpd')?->isi ?? []);
        $remedial = (array) ($modul->lampiran->firstWhere('jenis', 'remedial')?->isi ?? []);
        $media = (array) ($modul->lampiran->firstWhere('jenis', 'media')?->isi ?? []);

        if ($diagnostik !== [] || $rubrik !== [] || $soal !== []) {
            $section->addPageBreak();
            $this->addHeading($section, 'LAMPIRAN 1 - ASESMEN');
            if ($diagnostik !== []) {
                $section->addText('a. Asesmen Awal (Lisan)', ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
                $t = $section->addTable(self::BORDER_STD);
                $t->addRow();
                $t->addCell(4750, self::CELL_HEADER)->addText('Pertanyaan', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
                $t->addCell(4750, self::CELL_HEADER)->addText('Kunci / Arah Jawaban', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
                foreach ($diagnostik as $dg) {
                    $t->addRow();
                    $t->addCell(4750)->addText((string) ($dg['pertanyaan'] ?? ''), ['size' => 9]);
                    $t->addCell(4750)->addText((string) ($dg['kunci'] ?? ''), ['size' => 9]);
                }
            }
            if ($rubrik !== []) {
                $section->addTextBreak(1);
                $section->addText('b. Rubrik Penilaian (Skala 1-4)', ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
                foreach (['sikap' => 'Rubrik Sikap', 'pengetahuan' => 'Rubrik Pengetahuan', 'keterampilan' => 'Rubrik Keterampilan'] as $rk => $rl) {
                    if (empty($rubrik[$rk])) {
                        continue;
                    }
                    $section->addText($rl, ['bold' => true, 'size' => 9]);
                    $t = $section->addTable(self::BORDER_STD);
                    $t->addRow();
                    foreach ([['Aspek', 1900], ['Skor 1', 1900], ['Skor 2', 1900], ['Skor 3', 1900], ['Skor 4', 1900]] as [$h, $w]) {
                        $t->addCell($w, self::CELL_HEADER)->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 8.5]);
                    }
                    foreach ($rubrik[$rk] as $rb) {
                        $t->addRow();
                        $t->addCell(1900)->addText((string) ($rb['aspek'] ?? ''), ['bold' => true, 'size' => 8.5]);
                        $t->addCell(1900)->addText((string) ($rb['skor1'] ?? ''), ['size' => 8.5]);
                        $t->addCell(1900)->addText((string) ($rb['skor2'] ?? ''), ['size' => 8.5]);
                        $t->addCell(1900)->addText((string) ($rb['skor3'] ?? ''), ['size' => 8.5]);
                        $t->addCell(1900)->addText((string) ($rb['skor4'] ?? ''), ['size' => 8.5]);
                    }
                }
            }
            if (! empty($soal['kisi_kisi'])) {
                $section->addTextBreak(1);
                $section->addText('c. Kisi-Kisi Soal Sumatif', ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
                $t = $section->addTable(self::BORDER_STD);
                $t->addRow();
                foreach ([['No', 800], ['Kode TP', 1600], ['Materi', 4300], ['Bentuk', 1500], ['Level', 1300]] as [$h, $w]) {
                    $t->addCell($w, self::CELL_HEADER)->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 8.5]);
                }
                foreach ($soal['kisi_kisi'] as $kk) {
                    $t->addRow();
                    $t->addCell(800)->addText((string) ($kk['nomor'] ?? ''), ['size' => 8.5]);
                    $t->addCell(1600)->addText((string) ($kk['kode_tp'] ?? ''), ['size' => 8.5]);
                    $t->addCell(4300)->addText((string) ($kk['materi'] ?? ''), ['size' => 8.5]);
                    $t->addCell(1500)->addText((string) ($kk['bentuk'] ?? ''), ['size' => 8.5]);
                    $t->addCell(1300)->addText((string) ($kk['level_bloom'] ?? ''), ['size' => 8.5]);
                }
            }
        }

        if (! empty($materi['bagian'])) {
            $section->addPageBreak();
            $this->addHeading($section, 'LAMPIRAN 2 - MATERI AJAR');
            foreach ($materi['bagian'] as $mb) {
                $section->addText((string) ($mb['judul'] ?? ''), ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
                foreach ((array) ($mb['paragraf'] ?? []) as $pText) {
                    $section->addText((string) $pText, ['size' => 9.5]);
                }
            }
        }

        if ($lkpd !== []) {
            $section->addPageBreak();
            $this->addHeading($section, 'LAMPIRAN 3 - LEMBAR KERJA PESERTA DIDIK (LKPD)');
            foreach ($lkpd as $idx => $lk) {
                $section->addText('LKPD Pertemuan '.($lk['pertemuan'] ?? ($idx + 1)).': '.($lk['judul'] ?? ''), ['bold' => true, 'size' => 9.5, 'color' => '1E3A8A']);
                $section->addText('Tujuan: '.($lk['tujuan'] ?? '-'), ['size' => 9]);
                if (! empty($lk['tugas_tahap'])) {
                    $t = $section->addTable(self::BORDER_STD);
                    $t->addRow();
                    $t->addCell(2200, self::CELL_HEADER)->addText('Tahap', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
                    $t->addCell(4800, self::CELL_HEADER)->addText('Instruksi Kerja', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
                    $t->addCell(2500, self::CELL_HEADER)->addText('Produk/Output', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
                    foreach ($lk['tugas_tahap'] as $tt) {
                        $t->addRow();
                        $t->addCell(2200)->addText((string) ($tt['tahap'] ?? ''), ['bold' => true, 'size' => 9]);
                        $t->addCell(4800)->addText((string) ($tt['instruksi'] ?? ''), ['size' => 9]);
                        $t->addCell(2500)->addText((string) ($tt['produk'] ?? ''), ['size' => 9]);
                    }
                }
            }
        }

        if ($remedial !== []) {
            $section->addPageBreak();
            $this->addHeading($section, 'LAMPIRAN 4 - REMEDIAL DAN PENGAYAAN');
            $t = $section->addTable(self::BORDER_STD);
            $t->addRow();
            $t->addCell(3200, self::CELL_LABEL)->addText('KKTP Mata Pelajaran', ['bold' => true, 'color' => '1E3A8A', 'size' => 9]);
            $t->addCell(6300)->addText((string) ($modul->kktp ?: 75), ['size' => 9]);
            $t->addRow();
            $t->addCell(3200, self::CELL_LABEL)->addText('Soal Remedial (C1-C2)', ['bold' => true, 'color' => '1E3A8A', 'size' => 9]);
            $t->addCell(6300)->addText(count((array) ($remedial['remedial_ids'] ?? [])).' butir dari Bank Soal', ['size' => 9]);
            $t->addRow();
            $t->addCell(3200, self::CELL_LABEL)->addText('Soal Pengayaan (C4-C6)', ['bold' => true, 'color' => '1E3A8A', 'size' => 9]);
            $t->addCell(6300)->addText(count((array) ($remedial['pengayaan_ids'] ?? [])).' butir dari Bank Soal', ['size' => 9]);
        }

        if ($media !== []) {
            $section->addTextBreak(1);
            $this->addHeading($section, 'LAMPIRAN 5 - MEDIA PEMBELAJARAN');
            $t = $section->addTable(self::BORDER_STD);
            $t->addRow();
            $t->addCell(1500, self::CELL_HEADER)->addText('Jenis', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            $t->addCell(2500, self::CELL_HEADER)->addText('Nama Media', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            $t->addCell(3500, self::CELL_HEADER)->addText('Fungsi', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            $t->addCell(2000, self::CELL_HEADER)->addText('Tahap', ['bold' => true, 'color' => 'FFFFFF', 'size' => 9.5]);
            foreach ($media as $md) {
                $t->addRow();
                $t->addCell(1500)->addText(ucfirst((string) ($md['jenis'] ?? '')), ['size' => 9]);
                $t->addCell(2500)->addText((string) ($md['nama'] ?? ''), ['bold' => true, 'size' => 9]);
                $t->addCell(3500)->addText((string) ($md['fungsi'] ?? ''), ['size' => 9]);
                $t->addCell(2000)->addText((string) ($md['tahap_kegiatan'] ?? ''), ['size' => 9]);
            }
        }
    }
}
