<?php

namespace Database\Seeders;

use App\Models\Kurikulum\DimensiProfil;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\Referensi;
use Illuminate\Database\Seeder;

/**
 * Mengisi data master terverifikasi untuk Modul Ajar / RPM:
 * - 4 model pembelajaran baku (PBL, PjBL, DL, IL) beserta sintaks & label pengalaman belajar
 * - 3 template awal (pm-ubd, rpm-ringkas, ma-klasik)
 * - Dimensi Profil Lulusan (8 dimensi) & Profil Pelajar Pancasila (P5, 6 dimensi)
 * - Referensi regulasi dasar terverifikasi
 */
class ModulAjarMasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedModelPembelajaran();
        $this->seedModulTemplate();
        $this->seedDimensiProfil();
        $this->seedReferensiDasar();
    }

    private function seedModelPembelajaran(): void
    {
        $models = [
            [
                'kode' => 'pbl',
                'nama' => 'Problem-Based Learning (PBL)',
                'sumber_sintaks' => 'Arends (2012), 5 langkah',
                'cocok_untuk' => 'Menyelesaikan masalah kontekstual, analisis kasus, pengambilan keputusan berbasis data.',
                'diverifikasi' => true,
                'sintaks' => [
                    ['urutan' => 1, 'nama' => 'Orientasi siswa pada masalah', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 2, 'nama' => 'Mengorganisasi siswa untuk belajar', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 3, 'nama' => 'Membimbing penyelidikan individual maupun kelompok', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 30],
                    ['urutan' => 4, 'nama' => 'Mengembangkan dan menyajikan hasil karya', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 25],
                    ['urutan' => 5, 'nama' => 'Menganalisis dan mengevaluasi proses pemecahan masalah', 'pengalaman' => ['merefleksi'], 'bobot_waktu' => 15],
                ],
            ],
            [
                'kode' => 'pjbl',
                'nama' => 'Project-Based Learning (PjBL)',
                'sumber_sintaks' => 'The George Lucas Educational Foundation / Kemendikbud, 6 langkah',
                'cocok_untuk' => 'Menghasilkan produk atau proyek nyata, investigasi lapangan, kerja kolaboratif jangka panjang.',
                'diverifikasi' => true,
                'sintaks' => [
                    ['urutan' => 1, 'nama' => 'Pertanyaan mendasar (Start with the Essential Question)', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 2, 'nama' => 'Mendesain perencanaan proyek (Design a Plan for the Project)', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 3, 'nama' => 'Menyusun jadwal (Create a Schedule)', 'pengalaman' => ['memahami'], 'bobot_waktu' => 10],
                    ['urutan' => 4, 'nama' => 'Memonitor keaktifan dan perkembangan proyek', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 25],
                    ['urutan' => 5, 'nama' => 'Menguji hasil (Assess the Outcome)', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 20],
                    ['urutan' => 6, 'nama' => 'Evaluasi pengalaman belajar (Evaluate the Experience)', 'pengalaman' => ['merefleksi'], 'bobot_waktu' => 15],
                ],
            ],
            [
                'kode' => 'dl',
                'nama' => 'Discovery Learning (DL)',
                'sumber_sintaks' => 'Syah (2004) / Kemendikbud, 6 tahap',
                'cocok_untuk' => 'Menemukan konsep, prinsip, atau pola dari data, pengamatan, dan eksperimen terarah.',
                'diverifikasi' => true,
                'sintaks' => [
                    ['urutan' => 1, 'nama' => 'Pemberian rangsangan (Stimulation)', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 2, 'nama' => 'Pernyataan/identifikasi masalah (Problem Statement)', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 3, 'nama' => 'Pengumpulan data (Data Collection)', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 25],
                    ['urutan' => 4, 'nama' => 'Pengolahan data (Data Processing)', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 20],
                    ['urutan' => 5, 'nama' => 'Pembuktian (Verification)', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 15],
                    ['urutan' => 6, 'nama' => 'Menarik simpulan/generalisasi (Generalization)', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 10, 'tambah_refleksi' => true],
                ],
            ],
            [
                'kode' => 'il',
                'nama' => 'Inquiry Learning (IL)',
                'sumber_sintaks' => 'Sintaks inkuiri terbimbing, 6 langkah',
                'cocok_untuk' => 'Merumuskan dan menguji hipotesis secara ilmiah melalui penyelidikan sistematis.',
                'diverifikasi' => true,
                'sintaks' => [
                    ['urutan' => 1, 'nama' => 'Orientasi', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 2, 'nama' => 'Merumuskan masalah', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 3, 'nama' => 'Merumuskan hipotesis', 'pengalaman' => ['memahami'], 'bobot_waktu' => 15],
                    ['urutan' => 4, 'nama' => 'Mengumpulkan data', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 25],
                    ['urutan' => 5, 'nama' => 'Menguji hipotesis', 'pengalaman' => ['mengaplikasi'], 'bobot_waktu' => 15],
                    ['urutan' => 6, 'nama' => 'Merumuskan kesimpulan', 'pengalaman' => ['mengaplikasi', 'merefleksi'], 'bobot_waktu' => 15, 'tambah_refleksi' => true],
                ],
            ],
        ];

        foreach ($models as $m) {
            ModelPembelajaran::updateOrCreate(['kode' => $m['kode']], $m);
        }
    }

    private function seedModulTemplate(): void
    {
        $templates = [
            [
                'kode' => 'pm-ubd',
                'nama' => 'Modul Ajar Pembelajaran Mendalam (UbD)',
                'deskripsi' => 'Rangkaian topik/proyek yang utuh dengan struktur lengkap: Identitas, Identifikasi, Desain, Pengalaman Belajar (aktivitas guru & murid), Asesmen, Refleksi, Glosarium, Pustaka, dan Lampiran 1–5.',
                'kerangka_profil' => 'profil_lulusan',
                'exporter' => 'generic',
                'aktif' => true,
                'struktur' => [
                    'bagian' => [
                        ['kunci' => 'identitas', 'judul' => 'A. IDENTITAS MODUL AJAR', 'sumber' => 'sistem', 'layout' => 'tabel_identitas'],
                        ['kunci' => 'identifikasi', 'judul' => 'B. IDENTIFIKASI', 'sumber' => 'ai', 'prompt' => 'identifikasi', 'layout' => 'identifikasi'],
                        ['kunci' => 'desain', 'judul' => 'C. DESAIN PEMBELAJARAN', 'sumber' => 'sistem+ai', 'prompt' => 'desain', 'layout' => 'tabel_dua_kolom'],
                        ['kunci' => 'pengalaman', 'judul' => 'D. PENGALAMAN BELAJAR', 'sumber' => 'ai', 'prompt' => 'pengalaman', 'layout' => 'tabel_aktivitas_guru_murid'],
                        ['kunci' => 'asesmen', 'judul' => 'E. ASESMEN PEMBELAJARAN', 'sumber' => 'sistem', 'layout' => 'asesmen'],
                        ['kunci' => 'refleksi', 'judul' => 'F. REFLEKSI GURU DAN PESERTA DIDIK', 'sumber' => 'ai', 'prompt' => 'refleksi', 'layout' => 'daftar'],
                        ['kunci' => 'glosarium', 'judul' => 'G. GLOSARIUM', 'sumber' => 'ai', 'prompt' => 'glosarium', 'layout' => 'daftar'],
                        ['kunci' => 'daftar_pustaka', 'judul' => 'H. DAFTAR PUSTAKA', 'sumber' => 'sistem', 'layout' => 'daftar'],
                        ['kunci' => 'lamp_diagnostik', 'judul' => 'Lampiran 1.a Asesmen Awal Lisan', 'sumber' => 'ai', 'layout' => 'lampiran'],
                        ['kunci' => 'lamp_rubrik', 'judul' => 'Lampiran 1.b Rubrik & Lembar Penilaian', 'sumber' => 'ai+sistem', 'layout' => 'rubrik'],
                        ['kunci' => 'lamp_soal', 'judul' => 'Lampiran 1.c Soal Sumatif & Kisi-kisi', 'sumber' => 'bank_soal', 'layout' => 'soal'],
                        ['kunci' => 'lamp_materi', 'judul' => 'Lampiran 2 Materi Ajar', 'sumber' => 'ai', 'layout' => 'lampiran'],
                        ['kunci' => 'lamp_lkpd', 'judul' => 'Lampiran 3 Lembar Kerja Peserta Didik (LKPD)', 'sumber' => 'ai', 'layout' => 'lampiran'],
                        ['kunci' => 'lamp_remedial', 'judul' => 'Lampiran 4 Remedial dan Pengayaan', 'sumber' => 'bank_soal+cbt', 'layout' => 'remedial'],
                        ['kunci' => 'lamp_media', 'judul' => 'Lampiran 5 Media Pembelajaran', 'sumber' => 'ai', 'layout' => 'lampiran'],
                    ],
                ],
            ],
            [
                'kode' => 'rpm-ringkas',
                'nama' => 'RPM Ringkas (Rencana Pembelajaran Mendalam)',
                'deskripsi' => 'Perencanaan ringkas 2–4 halaman per pertemuan/topik pendek dengan pengalaman belajar berlabel Memahami, Mengaplikasi, Merefleksi dalam satu kolom kegiatan.',
                'kerangka_profil' => 'profil_lulusan',
                'exporter' => 'generic',
                'aktif' => true,
                'struktur' => [
                    'bagian' => [
                        ['kunci' => 'identitas', 'judul' => 'A. IDENTITAS', 'sumber' => 'sistem', 'layout' => 'tabel_identitas'],
                        ['kunci' => 'identifikasi', 'judul' => 'B. IDENTIFIKASI RINGKAS', 'sumber' => 'ai', 'prompt' => 'identifikasi', 'layout' => 'identifikasi'],
                        ['kunci' => 'desain', 'judul' => 'C. DESAIN PEMBELAJARAN', 'sumber' => 'sistem+ai', 'prompt' => 'desain', 'layout' => 'tabel_dua_kolom'],
                        ['kunci' => 'pengalaman', 'judul' => 'D. PENGALAMAN BELAJAR', 'sumber' => 'ai', 'prompt' => 'pengalaman', 'layout' => 'tabel_ringkas_pengalaman'],
                        ['kunci' => 'asesmen', 'judul' => 'E. ASESMEN (AWAL, PROSES, AKHIR)', 'sumber' => 'sistem', 'layout' => 'asesmen'],
                        ['kunci' => 'refleksi', 'judul' => 'F. REFLEKSI', 'sumber' => 'ai', 'prompt' => 'refleksi', 'layout' => 'daftar'],
                        ['kunci' => 'daftar_pustaka', 'judul' => 'G. DAFTAR PUSTAKA', 'sumber' => 'sistem', 'layout' => 'daftar'],
                    ],
                ],
            ],
            [
                'kode' => 'ma-klasik',
                'nama' => 'Modul Ajar Kurikulum Merdeka (Komponen Klasik)',
                'deskripsi' => 'Format modul ajar Kurikulum Merdeka 2022 (Informasi Umum, Profil Pelajar Pancasila/P5, Komponen Inti, dan Lampiran).',
                'kerangka_profil' => 'p5',
                'exporter' => 'generic',
                'aktif' => true,
                'struktur' => [
                    'bagian' => [
                        ['kunci' => 'identitas', 'judul' => 'I. INFORMASI UMUM', 'sumber' => 'sistem', 'layout' => 'tabel_identitas'],
                        ['kunci' => 'identifikasi', 'judul' => 'KOMPETENSI AWAL & PROFIL PELAJAR PANCASILA', 'sumber' => 'ai', 'prompt' => 'identifikasi', 'layout' => 'identifikasi'],
                        ['kunci' => 'desain', 'judul' => 'II. KOMPONEN INTI (TUJUAN & PEMAHAMAN BERMAKNA)', 'sumber' => 'sistem+ai', 'prompt' => 'desain', 'layout' => 'tabel_dua_kolom'],
                        ['kunci' => 'pengalaman', 'judul' => 'KEGIATAN PEMBELAJARAN', 'sumber' => 'ai', 'prompt' => 'pengalaman', 'layout' => 'tabel_aktivitas_guru_murid'],
                        ['kunci' => 'asesmen', 'judul' => 'ASESMEN', 'sumber' => 'sistem', 'layout' => 'asesmen'],
                        ['kunci' => 'lamp_remedial', 'judul' => 'PENGAYAAN DAN REMEDIAL', 'sumber' => 'bank_soal+cbt', 'layout' => 'remedial'],
                        ['kunci' => 'refleksi', 'judul' => 'REFLEKSI PESERTA DIDIK DAN GURU', 'sumber' => 'ai', 'prompt' => 'refleksi', 'layout' => 'daftar'],
                        ['kunci' => 'lamp_lkpd', 'judul' => 'III. LAMPIRAN — LKPD', 'sumber' => 'ai', 'layout' => 'lampiran'],
                        ['kunci' => 'lamp_materi', 'judul' => 'BAHAN BACAAN GURU DAN PESERTA DIDIK', 'sumber' => 'ai', 'layout' => 'lampiran'],
                        ['kunci' => 'glosarium', 'judul' => 'GLOSARIUM', 'sumber' => 'ai', 'prompt' => 'glosarium', 'layout' => 'daftar'],
                        ['kunci' => 'daftar_pustaka', 'judul' => 'DAFTAR PUSTAKA', 'sumber' => 'sistem', 'layout' => 'daftar'],
                    ],
                ],
            ],
        ];

        foreach ($templates as $t) {
            ModulTemplate::updateOrCreate(['kode' => $t['kode']], $t);
        }
    }

    private function seedDimensiProfil(): void
    {
        $profilLulusan = [
            ['nama' => 'Keimanan dan Ketakwaan kepada Tuhan YME', 'deskripsi' => 'Menghayati dan mengamalkan nilai spiritual, akhlak mulia, dan toleransi dalam kehidupan sehari-hari.'],
            ['nama' => 'Kewargaan', 'deskripsi' => 'Memiliki kesadaran berbangsa, bernegara, peduli sosial, dan menghargai keberagaman budaya serta lingkungan.'],
            ['nama' => 'Penalaran Kritis', 'deskripsi' => 'Mampu menganalisis informasi, mengevaluasi argumen, dan mengambil keputusan berbasis bukti.'],
            ['nama' => 'Kreativitas', 'deskripsi' => 'Mampu menghasilkan gagasan, karya, atau solusi baru yang orisinal dan bermakna.'],
            ['nama' => 'Kolaborasi', 'deskripsi' => 'Mampu bekerja sama secara efektif, berbagi peran, dan membangun sinergi dalam kelompok.'],
            ['nama' => 'Kemandirian', 'deskripsi' => 'Bertanggung jawab atas proses dan hasil belajarnya sendiri dengan regulasi diri yang baik.'],
            ['nama' => 'Kesehatan', 'deskripsi' => 'Menjaga kebugaran fisik, kesehatan mental, serta keseimbangan hidup dalam aktivitas belajar.'],
            ['nama' => 'Komunikasi', 'deskripsi' => 'Mampu menyampaikan gagasan secara lisan, tulisan, maupun multimodal secara jelas, santun, dan efektif.'],
        ];

        foreach ($profilLulusan as $d) {
            DimensiProfil::updateOrCreate(
                ['kerangka' => 'profil_lulusan', 'nama' => $d['nama']],
                ['deskripsi' => $d['deskripsi']]
            );
        }

        $p5 = [
            ['nama' => 'Beriman, Bertakwa kepada Tuhan YME, dan Berakhlak Mulia', 'deskripsi' => 'Akhlak beragama, pribadi, kepada manusia, kepada alam, dan bernegara.'],
            ['nama' => 'Berkebinekaan Global', 'deskripsi' => 'Mengenal dan menghargai budaya, komunikasi antarbudaya, dan berkeadilan sosial.'],
            ['nama' => 'Bergotong Royong', 'deskripsi' => 'Kolaborasi, kepedulian, dan berbagi.'],
            ['nama' => 'Mandiri', 'deskripsi' => 'Pemahaman diri dan situasi yang dihadapi serta regulasi diri.'],
            ['nama' => 'Bernalar Kritis', 'deskripsi' => 'Memperoleh dan memproses informasi, menganalisis dan mengevaluasi penalaran.'],
            ['nama' => 'Kreatif', 'deskripsi' => 'Menghasilkan gagasan dan karya serta tindakan yang orisinal.'],
        ];

        foreach ($p5 as $d) {
            DimensiProfil::updateOrCreate(
                ['kerangka' => 'p5', 'nama' => $d['nama']],
                ['deskripsi' => $d['deskripsi']]
            );
        }
    }

    private function seedReferensiDasar(): void
    {
        $refs = [
            [
                'subject_id' => null,
                'jenis' => 'regulasi',
                'sitasi' => 'Kementerian Pendidikan Dasar dan Menengah. (2025). Keputusan Kepala BSKAP tentang Capaian Pembelajaran pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah.',
                'diverifikasi' => true,
            ],
            [
                'subject_id' => null,
                'jenis' => 'panduan',
                'sitasi' => 'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi. (2024). Panduan Pembelajaran dan Asesmen Pendidikan Anak Usia Dini, Pendidikan Dasar, dan Pendidikan Menengah.',
                'diverifikasi' => true,
            ],
        ];

        foreach ($refs as $r) {
            Referensi::updateOrCreate(
                ['subject_id' => $r['subject_id'], 'jenis' => $r['jenis'], 'sitasi' => $r['sitasi']],
                ['diverifikasi' => $r['diverifikasi']]
            );
        }
    }
}
