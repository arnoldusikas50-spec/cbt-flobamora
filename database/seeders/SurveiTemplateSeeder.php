<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Support\SurveiDimensi;
use Illuminate\Database\Seeder;

class SurveiTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $preset = SurveiDimensi::presetOpsi();

        // 1. Bank Contoh: Survei Karakter (8 Dimensi Profil Lulusan 2026)
        $bankKarakter = QuestionBank::updateOrCreate(
            ['code' => 'SURVEI-KARAKTER-2026'],
            [
                'name' => 'Survei Karakter (Template 2026)',
                'kategori_bank' => SurveiDimensi::KATEGORI_KARAKTER,
                'subtes_code' => 'SURVEI_KARAKTER',
                'level' => null,
                'classrooms_scope' => null,
                'soal_agama' => null,
                'kkm' => 0,
                'weight_pg' => 0,
                'is_active' => true,
                'status_soal' => 1,
            ]
        );

        $butirKarakter = [
            // Keimanan dan Ketakwaan
            ['dimensi' => 'keimanan_ketakwaan', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya melaksanakan ibadah sesuai keyakinan saya dengan kesadaran sendiri.'],
            ['dimensi' => 'keimanan_ketakwaan', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mengakui kesalahan yang saya lakukan meskipun tidak ada orang yang mengetahuinya.'],
            ['dimensi' => 'keimanan_ketakwaan', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya tidak menyontek ketika mengerjakan ujian.'],
            ['dimensi' => 'keimanan_ketakwaan', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mengembalikan barang yang bukan milik saya.'],
            // Kewargaan
            ['dimensi' => 'kewargaan', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Saya menghargai teman yang memiliki latar belakang agama, suku, atau budaya berbeda.'],
            ['dimensi' => 'kewargaan', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mematuhi aturan dan tata tertib yang berlaku di sekolah.'],
            // Penalaran Kritis
            ['dimensi' => 'penalaran_kritis', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mencari informasi dari beberapa sumber sebelum mempercayai suatu berita.'],
            ['dimensi' => 'penalaran_kritis', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mempertimbangkan alasan dan bukti sebelum mengambil keputusan.'],
            ['dimensi' => 'penalaran_kritis', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Saya berani menyampaikan pendapat berdasarkan fakta saat berdiskusi.'],
            // Kreativitas
            ['dimensi' => 'kreativitas', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mencoba cara baru ketika mengalami kesulitan menyelesaikan tugas.'],
            ['dimensi' => 'kreativitas', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Saya senang menghasilkan karya atau solusi yang berbeda dari biasanya.'],
            // Kolaborasi
            ['dimensi' => 'kolaborasi', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya bersedia membantu teman yang mengalami kesulitan belajar.'],
            ['dimensi' => 'kolaborasi', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya aktif berpartisipasi dalam kegiatan kerja kelompok.'],
            // Kemandirian
            ['dimensi' => 'kemandirian', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mengerjakan tugas sekolah tanpa harus selalu diingatkan.'],
            ['dimensi' => 'kemandirian', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya berusaha menyelesaikan masalah sendiri sebelum meminta bantuan orang lain.'],
            ['dimensi' => 'kemandirian', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya membuat jadwal untuk mengatur waktu belajar saya.'],
            // Kesehatan
            ['dimensi' => 'kesehatan', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya menjaga pola istirahat dan kebersihan diri agar siap belajar di sekolah.'],
            // Komunikasi
            ['dimensi' => 'komunikasi', 'tipe' => QuestionType::FREKUENSI, 'arah' => 'positif', 'teks' => 'Saya mendengarkan dan menghargai pendapat teman ketika berdiskusi.'],
        ];

        $this->seedButir($bankKarakter, $butirKarakter, $preset);

        // 2. Bank Contoh: Survei Lingkungan Belajar (Sulingjar 2026)
        $bankSulingjar = QuestionBank::updateOrCreate(
            ['code' => 'SULINGJAR-2026'],
            [
                'name' => 'Survei Lingkungan Belajar (Template 2026)',
                'kategori_bank' => SurveiDimensi::KATEGORI_SULINGJAR,
                'subtes_code' => 'SULINGJAR',
                'level' => null,
                'classrooms_scope' => null,
                'soal_agama' => null,
                'kkm' => 0,
                'weight_pg' => 0,
                'is_active' => true,
                'status_soal' => 1,
            ]
        );

        $butirSulingjar = [
            // Kualitas Pembelajaran
            ['dimensi' => 'kualitas_pembelajaran', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru menjelaskan materi pelajaran dengan cara yang mudah saya pahami.'],
            ['dimensi' => 'kualitas_pembelajaran', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru memberikan kesempatan kepada siswa untuk bertanya.'],
            ['dimensi' => 'kualitas_pembelajaran', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru menggunakan metode pembelajaran yang bervariasi.'],
            // Refleksi Pembelajaran
            ['dimensi' => 'refleksi_pembelajaran', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru memberikan umpan balik terhadap hasil pekerjaan siswa.'],
            // Dukungan Guru
            ['dimensi' => 'dukungan_guru', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru membantu saya ketika mengalami kesulitan belajar.'],
            ['dimensi' => 'dukungan_guru', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru memberikan motivasi agar saya mencapai hasil belajar yang lebih baik.'],
            ['dimensi' => 'dukungan_guru', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Guru memperlakukan semua siswa secara adil.'],
            [
                'dimensi' => 'dukungan_guru',
                'tipe' => QuestionType::KONDISI,
                'arah' => 'positif',
                'teks' => 'Ketika saya mengalami kesulitan memahami pelajaran, guru biasanya:',
                'opsi' => [
                    'A' => ['label' => 'Tidak memberikan bantuan', 'indeks' => 1],
                    'B' => ['label' => 'Meminta teman membantu', 'indeks' => 2],
                    'C' => ['label' => 'Memberikan contoh tambahan', 'indeks' => 3],
                    'D' => ['label' => 'Menjelaskan kembali materi dengan sabar', 'indeks' => 4],
                ],
            ],
            // Iklim Keamanan Sekolah
            ['dimensi' => 'iklim_keamanan', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Saya merasa aman selama berada di lingkungan sekolah.'],
            ['dimensi' => 'iklim_keamanan', 'tipe' => QuestionType::LIKERT, 'arah' => 'negatif', 'teks' => 'Saya merasa takut mengalami perundungan dari teman di sekolah.'],
            ['dimensi' => 'iklim_keamanan', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Sekolah memiliki aturan yang jelas untuk mencegah kekerasan dan perundungan.'],
            ['dimensi' => 'iklim_keamanan', 'tipe' => QuestionType::YA_TIDAK, 'arah' => 'positif', 'teks' => 'Apakah Anda mengetahui kepada siapa harus melapor jika mengalami perundungan?'],
            // Inklusivitas & Kebinekaan
            ['dimensi' => 'kebinekaan_inklusivitas', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Saya berteman tanpa membeda-bedakan kondisi sosial dan ekonomi.'],
            ['dimensi' => 'kebinekaan_inklusivitas', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Semua siswa memperoleh kesempatan yang sama untuk mengikuti kegiatan pembelajaran.'],
            // Lingkungan & Fasilitas Belajar
            ['dimensi' => 'lingkungan_fasilitas', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Ruang kelas memiliki kondisi yang nyaman untuk belajar.'],
            ['dimensi' => 'lingkungan_fasilitas', 'tipe' => QuestionType::YA_TIDAK, 'arah' => 'positif', 'teks' => 'Apakah sekolah memiliki tempat khusus untuk membaca (perpustakaan/pojok baca)?'],
            // Dukungan Orang Tua
            ['dimensi' => 'dukungan_orang_tua', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Orang tua saya memberikan perhatian terhadap perkembangan belajar saya.'],
            ['dimensi' => 'dukungan_orang_tua', 'tipe' => QuestionType::LIKERT, 'arah' => 'positif', 'teks' => 'Orang tua berkomunikasi dengan pihak sekolah mengenai perkembangan pendidikan saya.'],
        ];

        $this->seedButir($bankSulingjar, $butirSulingjar, $preset);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, array<string, array{label: string, indeks: int}>>  $preset
     */
    private function seedButir(QuestionBank $bank, array $items, array $preset): void
    {
        foreach ($items as $index => $item) {
            $tipe = $item['tipe'];
            $opsi = $item['opsi'] ?? ($preset[$tipe->value] ?? $preset['likert']);

            Question::updateOrCreate(
                [
                    'question_bank_id' => $bank->id,
                    'number' => $index + 1,
                ],
                [
                    'question_type' => $tipe,
                    'content' => $item['teks'],
                    'options' => $opsi,
                    'answer_key' => null,
                    'weight' => 0,
                    'bloom_level' => null,
                    'dimensi_survei' => $item['dimensi'],
                    'arah_pernyataan' => $item['arah'],
                    'tampilkan' => true,
                ]
            );
        }

        $bank->segarkanStatus();
    }
}
