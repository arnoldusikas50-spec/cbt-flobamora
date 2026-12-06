<?php

namespace App\Exports;

use App\Models\AppSetting;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Ekspor DOCX Analisis CP, Materi Esensial, Rumusan TP, dan Alur Tujuan Pembelajaran (ATP)
 * mengikuti format Bagian I §5.5.
 */
class AnalisisCpDocx
{
    public function build(?Teacher $teacher, Subject $subject, int $academicSemesterId = 0): string
    {
        $tpList = TujuanPembelajaran::query()
            ->tp()
            ->when($teacher !== null, fn ($q) => $q->milikGuru($teacher->id))
            ->with(['elemen:id,nama,urutan', 'cp:id,kode_cp,sumber_regulasi'])
            ->where('mapel_id', $subject->id)
            ->when($academicSemesterId > 0, fn ($q) => $q->where('academic_semester_id', $academicSemesterId))
            ->where('arsip', false)
            ->orderBy('urutan')
            ->get();

        $sekolah = School::first();
        $namaSekolah = $sekolah?->name ?: (AppSetting::instance()->namaSekolah() ?: '-');
        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord();
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(10);

        $section = $word->addSection(['orientation' => 'landscape']);
        $section->addText(
            'ANALISIS CP, MATERI ESENSIAL, DAN TUJUAN PEMBELAJARAN',
            ['bold' => true, 'size' => 13],
            ['alignment' => Jc::CENTER]
        );
        $section->addTextBreak(1);
        $section->addText('Satuan Pendidikan : '.$namaSekolah);
        $section->addText('Mata Pelajaran    : '.$subject->name);
        $section->addText('Guru              : '.($teacher?->name ?? 'Tim Guru Mata Pelajaran'));
        $section->addTextBreak(1);

        // Tabel 1: Analisis CP -> Materi Esensial -> TP
        $t1 = $section->addTable(['borderSize' => 6, 'cellMargin' => 60]);
        $t1->addRow();
        foreach (['Elemen CP', 'Kompetensi / Level', 'Materi Esensial', 'Rumusan TP'] as $h) {
            $t1->addCell(3200)->addText($h, ['bold' => true]);
        }

        foreach ($tpList->sortBy(fn ($tp) => $tp->elemen?->urutan ?? 0) as $tp) {
            $t1->addRow();
            $t1->addCell(2500)->addText((string) ($tp->elemen?->nama ?: ($tp->elemen_cp ?: '-')));
            $t1->addCell(2000)->addText((string) ($tp->level_kognitif ?: '-'));
            $t1->addCell(3500)->addText((string) ($tp->materi_esensial ?: ($tp->materi_pokok ?: '-')));
            $t1->addCell(4800)->addText("[{$tp->kode}] {$tp->deskripsi}");
        }

        // Tabel 2: ATP
        $section->addPageBreak();
        $section->addText('ALUR TUJUAN PEMBELAJARAN (ATP)', ['bold' => true, 'size' => 13], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $t2 = $section->addTable(['borderSize' => 6, 'cellMargin' => 60]);
        $t2->addRow();
        foreach (['No', 'Kode & Tujuan Pembelajaran', 'Elemen', 'Fase/Tingkat', 'Alokasi JP'] as $h) {
            $t2->addCell(2500)->addText($h, ['bold' => true]);
        }

        foreach ($tpList->sortBy('urutan')->values() as $idx => $tp) {
            $t2->addRow();
            $t2->addCell(800)->addText((string) ($idx + 1));
            $t2->addCell(5500)->addText("[{$tp->kode}] {$tp->deskripsi}");
            $t2->addCell(2500)->addText((string) ($tp->elemen?->nama ?: ($tp->elemen_cp ?: '-')));
            $t2->addCell(2000)->addText(trim(($tp->fase ?: '-').' / '.($tp->tingkat ?: '-')));
            $t2->addCell(1500)->addText(($tp->jp ?: '-').' JP');
        }

        $teacherSuffix = $teacher?->id ?? 'semua';
        $path = storage_path("app/exports/analisis-cp-tp-atp-{$teacherSuffix}-{$subject->id}.docx");
        @mkdir(dirname($path), 0775, true);
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return $path;
    }
}
