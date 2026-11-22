<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder template rubrik penilaian STEM (4C: Critical Thinking, Creativity,
 * Collaboration, Communication) untuk ujian praktik.
 */
class StemRubrikTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('cbt_praktik_template_rubrik')->where('nama_template', 'Rubrik STEM (4C)')->exists()) {
            return;
        }

        $templateId = DB::table('cbt_praktik_template_rubrik')->insertGetId([
            'nama_template' => 'Rubrik STEM (4C)',
            'deskripsi' => 'Rubrik penilaian praktik STEM berbasis 4C: Berpikir Kritis, Kreativitas, Kolaborasi, Komunikasi.',
            'jenis_praktik' => 'semua',
            'is_public' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $kriteria = [
            [
                'kode' => 'KRITIS',
                'nama' => 'Berpikir Kritis',
                'bobot' => 25.00,
                'levels' => [
                    [1, 'Kurang', 'Belum mampu menganalisis masalah; solusi tidak berbasis data.', 0, 25],
                    [2, 'Cukup', 'Menganalisis sebagian masalah; solusi sederhana.', 26, 50],
                    [3, 'Baik', 'Menganalisis masalah dengan data; solusi cukup terstruktur.', 51, 75],
                    [4, 'Sangat Baik', 'Menganalisis mendalam; solusi inovatif berbasis data & bukti.', 76, 100],
                ],
            ],
            [
                'kode' => 'KREATIF',
                'nama' => 'Kreativitas',
                'bobot' => 25.00,
                'levels' => [
                    [1, 'Kurang', 'Ide minim; desain mengikuti contoh tanpa modifikasi.', 0, 25],
                    [2, 'Cukup', 'Ide cukup; modifikasi kecil pada desain.', 26, 50],
                    [3, 'Baik', 'Ide orisinal; desain fungsional dan estetis.', 51, 75],
                    [4, 'Sangat Baik', 'Ide sangat orisinal; desain inovatif dan efisien.', 76, 100],
                ],
            ],
            [
                'kode' => 'KOLAB',
                'nama' => 'Kolaborasi',
                'bobot' => 25.00,
                'levels' => [
                    [1, 'Kurang', 'Bekerja sendiri; kontribusi minim.', 0, 25],
                    [2, 'Cukup', 'Bekerja dalam kelompok dengan pembagian tugas tidak jelas.', 26, 50],
                    [3, 'Baik', 'Bekerja sama dengan pembagian tugas jelas.', 51, 75],
                    [4, 'Sangat Baik', 'Kolaborasi efektif, saling mendukung, hasil sinergis.', 76, 100],
                ],
            ],
            [
                'kode' => 'KOMUNIKASI',
                'nama' => 'Komunikasi',
                'bobot' => 25.00,
                'levels' => [
                    [1, 'Kurang', 'Penyampaian tidak jelas; dokumentasi minim.', 0, 25],
                    [2, 'Cukup', 'Penyampaian cukup jelas; dokumentasi dasar.', 26, 50],
                    [3, 'Baik', 'Penyampaian jelas; dokumentasi baik.', 51, 75],
                    [4, 'Sangat Baik', 'Penyampaian sangat jelas, persuasif, dokumentasi lengkap.', 76, 100],
                ],
            ],
        ];

        foreach ($kriteria as $urutan => $k) {
            $itemId = DB::table('cbt_praktik_template_rubrik_item')->insertGetId([
                'template_id' => $templateId,
                'kode_kriteria' => $k['kode'],
                'nama_kriteria' => $k['nama'],
                'deskripsi' => 'Dimensi penilaian STEM: ' . $k['nama'],
                'bobot_persen' => $k['bobot'],
                'tipe_penilaian' => 'rubrik',
                'urutan' => $urutan + 1,
                'level_detail' => json_encode($k['levels']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
