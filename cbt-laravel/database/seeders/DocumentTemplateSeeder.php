<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Illuminate\Support\Facades\Storage;

class DocumentTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templatePath = resource_path('document-templates');
        if (! is_dir($templatePath)) {
            mkdir($templatePath, 0755, true);
        }

        $this->createBeritaAcaraTemplate($templatePath);
        $this->createDaftarHadirTemplate($templatePath);
        $this->createHasilUjianTemplate($templatePath);
        $this->createSuratKeteranganTemplate($templatePath);
    }

    /**
     * Template Berita Acara Ujian.
     */
    protected function createBeritaAcaraTemplate(string $path): void
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        $section->addText('BERITA ACARA PELAKSANAAN UJIAN', [
            'bold' => true,
            'size' => 16,
            'name' => 'Arial',
            'align' => 'center',
        ]);
        $section->addTextBreak(1);
        $section->addText('Nama Sekolah: {{nama_sekolah}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Nama Ujian: {{nama_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Mata Pelajaran: {{mata_pelajaran}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Kelas: {{kelas}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Tanggal Ujian: {{tanggal_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Waktu: {{waktu_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Ruang: {{ruang_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addTextBreak(2);

        $section->addText('Para yang bertanda tangan di bawah ini menyatakan bahwa ujian telah dilaksanakan dengan lancar dan sesuai dengan ketentuan yang berlaku.', ['size' => 11, 'name' => 'Arial']);
        $section->addTextBreak(2);

        $section->addText('Ketua Panitia: ____________________', ['size' => 11, 'name' => 'Arial']);
        $section->addText('Nama: {{nama_ketua}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('NIP: {{nip_ketua}}', ['size' => 11, 'name' => 'Arial']);
        $section->addTextBreak(1);
        $section->addText('Panitia Ujian: ____________________', ['size' => 11, 'name' => 'Arial']);
        $section->addText('Nama: {{nama_panitia}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('NIP: {{nip_panitia}}', ['size' => 11, 'name' => 'Arial']);

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $objWriter->save($path.'/berita-acara.docx');
    }

    /**
     * Template Daftar Hadir Peserta.
     */
    protected function createDaftarHadirTemplate(string $path): void
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        $section->addText('DAFTAR HADIR PESERTA UJIAN', [
            'bold' => true,
            'size' => 16,
            'name' => 'Arial',
            'align' => 'center',
        ]);
        $section->addTextBreak(1);
        $section->addText('Nama Sekolah: {{nama_sekolah}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Nama Ujian: {{nama_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Mata Pelajaran: {{mata_pelajaran}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Kelas: {{kelas}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Tanggal: {{tanggal_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addTextBreak(2);

        // Table header
        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '000000']);
        $headerRow = $table->addRow();
        $headers = ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Tanda Tangan'];
        foreach ($headers as $header) {
            $headerRow->addCell()->addText($header, ['bold' => true, 'size' => 10, 'name' => 'Arial']);
        }

        // Placeholder rows for peserta (will be filled dynamically)
        for ($i = 0; $i < 20; $i++) {
            $row = $table->addRow();
            $row->addCell()->addText('{{no_'.$i.'}}', ['size' => 10, 'name' => 'Arial']);
            $row->addCell()->addText('{{nisn_'.$i.'}}', ['size' => 10, 'name' => 'Arial']);
            $row->addCell()->addText('{{nama_siswa_'.$i.'}}', ['size' => 10, 'name' => 'Arial']);
            $row->addCell()->addText('{{kelas_'.$i.'}}', ['size' => 10, 'name' => 'Arial']);
            $row->addCell()->addText('{{ttd_'.$i.'}}', ['size' => 10, 'name' => 'Arial']);
        }

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $objWriter->save($path.'/daftar-hadir.docx');
    }

    /**
     * Template Hasil Ujian.
     */
    protected function createHasilUjianTemplate(string $path): void
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        $section->addText('LAPORAN HASIL UJIAN', [
            'bold' => true,
            'size' => 16,
            'name' => 'Arial',
            'align' => 'center',
        ]);
        $section->addTextBreak(1);
        $section->addText('Nama Sekolah: {{nama_sekolah}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Nama Ujian: {{nama_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Nama Siswa: {{nama_siswa}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('NISN: {{nisn}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Kelas: {{kelas}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Mata Pelajaran: {{mata_pelajaran}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Nilai: {{nilai}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Tanggal Ujian: {{tanggal_ujian}}', ['size' => 12, 'name' => 'Arial']);
        $section->addTextBreak(2);

        $section->addText('Ini merupakan laporan resmi hasil ujian peserta didik tersebut.', ['size' => 11, 'name' => 'Arial']);
        $section->addTextBreak(2);

        $section->addText('Kepala Sekolah: ____________________', ['size' => 11, 'name' => 'Arial']);
        $section->addText('Nama: {{nama_kepala_sekolah}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('NIP: {{nip_kepala_sekolah}}', ['size' => 11, 'name' => 'Arial']);

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $objWriter->save($path.'/hasil-ujian.docx');
    }

    /**
     * Template Surat Keterangan Hasil Ujian.
     */
    protected function createSuratKeteranganTemplate(string $path): void
    {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        $section->addText('SURAT KETERANGAN HASIL UJIAN', [
            'bold' => true,
            'size' => 16,
            'name' => 'Arial',
            'align' => 'center',
        ]);
        $section->addTextBreak(1);
        $section->addText('Nomor: {{nomor_surat}}', ['size' => 12, 'name' => 'Arial']);
        $section->addText('Tanggal: {{tanggal_surat}}', ['size' => 12, 'name' => 'Arial']);
        $section->addTextBreak(1);
        $section->addText('Yang bertanda tangan di bawah ini, Kepala Sekolah {{nama_sekolah}}, menyatakan dengan sebenarnya bahwa:', ['size' => 11, 'name' => 'Arial']);
        $section->addTextBreak(1);
        $section->addText('Nama: {{nama_siswa}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('NISN: {{nisn}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('Kelas: {{kelas}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('telah mengikuti ujian {{nama_ujian}} pada {{tanggal_ujian}} dengan mata pelajaran {{mata_pelajaran}} dan memperoleh nilai {{nilai}}.', ['size' => 11, 'name' => 'Arial']);
        $section->addTextBreak(2);
        $section->addText('Surat keterangan ini dibuat untuk digunakan sebagaimana mestinya.', ['size' => 11, 'name' => 'Arial']);
        $section->addTextBreak(2);
        $section->addText('Kepala Sekolah', ['size' => 11, 'name' => 'Arial']);
        $section->addText('{{nama_kepala_sekolah}}', ['size' => 11, 'name' => 'Arial']);
        $section->addText('NIP. {{nip_kepala_sekolah}}', ['size' => 11, 'name' => 'Arial']);

        $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
        $objWriter->save($path.'/surat-keterangan.docx');
    }
}
