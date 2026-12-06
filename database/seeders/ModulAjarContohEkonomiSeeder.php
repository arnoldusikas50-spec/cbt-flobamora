<?php

namespace Database\Seeders;

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

/**
 * Mengisi contoh lengkap Modul Ajar Ekonomi Fase E (10.11 Proyek Keterampilan Proses - UbD + PjBL)
 * untuk langsung dilihat dan dicetak pada Canvas Preview A4.
 */
class ModulAjarContohEkonomiSeeder extends Seeder
{
    public function run(): void
    {
        (new ModulAjarMasterSeeder())->run();

        $sekolah = School::firstOrCreate(
            ['name' => 'SMA NEGERI 2 AMFOANG TIMUR'],
            [
                'jenjang' => 'SMA',
                'kota_tanda_tangan' => 'Nunuanah',
                'headmaster_name' => 'Eni Adriana Nepa Rassi, S.Pd',
                'headmaster_nip' => '19790408 200801 2 028',
                'potensi_lokal' => 'Fluktuasi harga jagung di pasar Oepoli/Naikliu, peran koperasi bagi petani, perkembangan penggunaan QRIS, dan dampak musim terhadap kegiatan ekonomi warga Amfoang Timur.',
                'lingkungan_belajar' => 'Ruang kelas SMA Negeri 2 Amfoang Timur dan lapangan (pasar, kebun, rumah warga).',
                'menit_per_jp' => 45,
                'maks_jp_per_pertemuan' => 5,
            ]
        );

        $subject = Subject::firstOrCreate(
            ['code' => 'EKO'],
            ['name' => 'Ekonomi', 'short_name' => 'EKO', 'kktp' => 75]
        );

        $teacher = Teacher::first() ?? Teacher::create([
            'name' => 'Arnoldus Toprandy Ikas, S.Pd.,Gr',
            'nip' => '19881005 201504 1 001',
            'is_active' => true,
        ]);

        $model = ModelPembelajaran::where('kode', 'pjbl')->firstOrFail();
        $template = ModulTemplate::where('kode', 'pm-ubd')->firstOrFail();

        $modul = ModulAjar::updateOrCreate(
            ['kode_dokumen' => 'MA/EKO/E/2026/0011-v1'],
            [
                'teacher_id' => $teacher->id,
                'subject_id' => $subject->id,
                'fase' => 'E',
                'tingkat' => 'Kelas X',
                'blok_jadwal' => [2, 2],
                'model_pembelajaran_id' => $model->id,
                'modul_template_id' => $template->id,
                'judul' => 'Proyek Keterampilan Proses: Penelitian Fenomena Ekonomi',
                'kode_topik' => '10.11',
                'menit_per_jp' => 45,
                'kktp' => 75,
                'total_jp' => 4,
                'status' => 'review',
                'bagian' => [
                    'identifikasi' => [
                        'karakteristik' => [
                            'pengetahuan_awal' => 'Murid telah menyelesaikan seluruh materi ekonomi Kelas X (TP 10.1–10.10), mencakup kelangkaan, pasar, uang, bank, hingga OJK.',
                            'karakteristik_murid' => 'Murid terbiasa mengamati kondisi ekonomi keluarga dan lingkungan sekitar, namun belum terbiasa melakukan penelitian yang terstruktur.',
                            'tingkat_kesulitan' => 'Tinggi, karena memerlukan keterampilan proses ilmiah (mengamati hingga mengomunikasikan), dipermudah dengan topik yang dekat dengan pengalaman murid.',
                            'struktur_materi' => 'Disusun mengikuti sintaks PjBL: (1) pertanyaan penelitian; (2) rancangan & jadwal; (3) pengumpulan data observasi/wawancara; (4) simpulan & presentasi.',
                        ],
                        'dimensi' => [
                            ['dimensi' => 'Kreativitas', 'indikator_pemilihan' => 'Merancang topik dan metode penelitian sederhana', 'alasan' => 'Murid merancang sendiri pertanyaan penelitian dan metode pengumpulan data sesuai fenomena ekonomi pilihan.'],
                            ['dimensi' => 'Kemandirian', 'indikator_pemilihan' => 'Melaksanakan penelitian lapangan secara mandiri', 'alasan' => 'Murid melaksanakan observasi/wawancara di luar jam pelajaran sesuai jadwal kelompok.'],
                            ['dimensi' => 'Kolaborasi', 'indikator_pemilihan' => 'Bekerja sama dalam kelompok penelitian', 'alasan' => 'Seluruh tahapan proyek dirancang berkelompok mulai dari perencanaan hingga pelaporan.'],
                            ['dimensi' => 'Komunikasi', 'indikator_pemilihan' => 'Mengomunikasikan hasil penelitian', 'alasan' => 'Murid menyampaikan hasil penelitian secara lisan (presentasi) dan tertulis (laporan).'],
                        ],
                    ],
                    'desain' => [
                        'lintas_disiplin' => [
                            ['mapel' => 'Bahasa Indonesia', 'keterkaitan' => 'Menyusun laporan penelitian dan bahan presentasi yang sistematis.'],
                            ['mapel' => 'Informatika', 'keterkaitan' => 'Dokumentasi digital sederhana (foto, catatan) hasil observasi/wawancara.'],
                        ],
                        'alasan_pemilihan_model' => 'TP ini secara eksplisit merupakan proyek keterampilan proses, sehingga PjBL melatih murid merancang, melaksanakan, dan mengomunikasikan karya penelitian nyata secara kolaboratif.',
                        'kemitraan' => [
                            ['mitra' => 'Orang tua / warga setempat', 'peran' => 'Narasumber wawancara fenomena ekonomi lokal.'],
                            ['mitra' => 'Pedagang pasar / pengurus koperasi', 'peran' => 'Narasumber atau lokasi observasi penelitian kelompok.'],
                        ],
                        'lingkungan' => [
                            'fisik' => 'Ruang kelas SMA Negeri 2 Amfoang Timur dan lapangan (pasar, kebun, rumah warga).',
                            'virtual' => 'Grup WhatsApp kelompok, kamera HP untuk dokumentasi, Google Form/Slide.',
                            'budaya' => 'Kebiasaan warga Amfoang Timur berbagi cerita dijadikan sumber data wawancara autentik.',
                        ],
                        'pemanfaatan_digital' => ['Kamera HP untuk dokumentasi', 'Google Form / Google Slide', 'Grup WhatsApp kelompok'],
                        'integrasi_potensi_lokal' => [
                            'fenomena_contoh' => ['Fluktuasi harga jagung di pasar Oepoli/Naikliu', 'Peran koperasi bagi petani', 'Perkembangan penggunaan QRIS'],
                            'potensi_sosial' => 'Kebiasaan warga bercerita sebagai sumber data wawancara autentik.',
                            'potensi_kelembagaan' => 'Koperasi, pasar, dan agen bank setempat sebagai lokasi/narasumber penelitian.',
                            'konteks_nasional' => 'Membandingkan temuan lokal dengan isu ekonomi serupa pada skala nasional.',
                        ],
                    ],
                    'refleksi' => [
                        'guru' => [
                            'Apakah tujuan pembelajaran proyek pada setiap tahap PjBL telah tercapai secara optimal?',
                            'Apakah model PjBL efektif melatih keterampilan proses murid dalam meneliti fenomena ekonomi?',
                            'Kendala apa saja yang dihadapi murid selama penelitian lapangan?',
                            'Bagaimana keterlibatan dan antusiasme murid selama proyek berlangsung?',
                            'Apa langkah perbaikan untuk proyek penelitian semester berikutnya?',
                        ],
                        'murid' => [
                            'Bagian mana dari proses penelitian yang paling menyenangkan bagi kalian?',
                            'Kesulitan apa yang kalian hadapi saat melakukan observasi/wawancara di lapangan?',
                            'Apakah kalian merasa nyaman dan aktif berkolaborasi dalam kelompok?',
                            'Manfaat apa yang kalian peroleh dari pengalaman meneliti fenomena ekonomi ini?',
                            'Apa harapan kalian untuk proyek penelitian ekonomi berikutnya?',
                        ],
                    ],
                    'glosarium' => [
                        ['istilah' => 'Fenomena Ekonomi', 'definisi' => 'Kejadian terkait aktivitas ekonomi yang dapat diamati dan dianalisis.'],
                        ['istilah' => 'Observasi', 'definisi' => 'Mengumpulkan data dengan mengamati langsung suatu kejadian atau kondisi.'],
                        ['istilah' => 'Wawancara', 'definisi' => 'Mengumpulkan data dengan bertanya langsung kepada narasumber.'],
                        ['istilah' => 'Data Primer', 'definisi' => 'Data yang diperoleh langsung oleh peneliti melalui observasi atau wawancara.'],
                    ],
                ],
            ]
        );

        $tpTexts = [
            ['EKO-10-11A', 'Murid mampu merumuskan pertanyaan penelitian sederhana tentang fenomena ekonomi di lingkungan sekitar.'],
            ['EKO-10-11B', 'Murid mampu merancang rencana dan jadwal penelitian secara kolaboratif dalam kelompok.'],
            ['EKO-10-11C', 'Murid mampu mengumpulkan dan mengorganisasikan data/informasi melalui observasi dan wawancara sederhana.'],
            ['EKO-10-11D', 'Murid mampu menyimpulkan dan mengomunikasikan hasil penelitian fenomena ekonomi dalam bentuk laporan/presentasi.'],
        ];

        $modul->modulTp()->delete();
        foreach ($tpTexts as $idx => [$kode, $desc]) {
            $tp = TujuanPembelajaran::firstOrCreate(
                ['teacher_id' => $teacher->id, 'academic_semester_id' => 0, 'mapel_id' => $subject->id, 'kode' => $kode],
                ['deskripsi' => $desc, 'fase' => 'E', 'tingkat' => '10', 'jp' => 1, 'status' => 'approved', 'is_active' => true, 'urutan' => $idx + 1]
            );
            $modul->modulTp()->create(['tujuan_pembelajaran_id' => $tp->id, 'urutan' => $idx + 1, 'jp_atp' => 1]);
        }

        if ($modul->pertemuan()->count() === 0) {
            $p1 = $modul->pertemuan()->create([
                'nomor' => 1,
                'judul' => 'Merancang Proyek Penelitian Fenomena Ekonomi',
                'jp' => 2,
                'catatan_antar_pertemuan' => 'Di antara Pertemuan 1 dan 2, murid melaksanakan penelitian lapangan secara berkelompok di luar jam pelajaran sesuai jadwal yang disusun.',
            ]);
            $p1->kegiatan()->create([
                'urutan' => 1, 'jenis' => 'awal', 'tahap' => 'Kegiatan Awal', 'pengalaman' => 'memahami', 'menit' => 10,
                'isi' => [
                    'butir' => ['Salam pembuka dan doa bersama.', 'Ice breaking "Fenomena di Sekitar Kita".', 'Guru menyampaikan tujuan proyek pembelajaran.'],
                    'pertanyaan_pemantik' => 'Fenomena ekonomi apa yang sedang terjadi di sekitar kalian yang menarik untuk diteliti lebih dalam?',
                    'prinsip' => ['mindful', 'joyful'],
                ],
            ]);
            $p1->kegiatan()->create([
                'urutan' => 2, 'jenis' => 'inti', 'tahap' => 'Tahap 1: Penentuan Pertanyaan Mendasar', 'pengalaman' => 'memahami', 'menit' => 15,
                'isi' => [
                    'aktivitas_guru' => ['Menyajikan contoh fenomena ekonomi lokal (harga jagung, koperasi, QRIS).', 'Membimbing perumusan pertanyaan penelitian.'],
                    'aktivitas_murid' => ['Mengamati contoh fenomena ekonomi.', 'Merumuskan pertanyaan mendasar pada LKPD.'],
                    'pertanyaan_pemandu' => 'Apa fenomena ekonomi yang ingin kelompok kalian teliti?',
                    'produk' => 'Rumusan pertanyaan penelitian kelompok.',
                    'strategi_diferensiasi' => 'Kelompok mahir merumuskan pertanyaan analitis; kelompok lain dibimbing pertanyaan deskriptif.',
                    'prinsip' => ['meaningful'],
                ],
            ]);
            $p1->kegiatan()->create([
                'urutan' => 3, 'jenis' => 'inti', 'tahap' => 'Tahap 2: Mendesain Perencanaan Proyek', 'pengalaman' => 'memahami', 'menit' => 25,
                'isi' => [
                    'aktivitas_guru' => ['Membagi kelompok 4-5 orang.', 'Membimbing penyusunan instrumen observasi/wawancara.'],
                    'aktivitas_murid' => ['Merancang metode, daftar pertanyaan, dan lokasi/narasumber di LKPD.'],
                    'pertanyaan_pemandu' => 'Metode apa yang paling tepat: observasi, wawancara, atau keduanya?',
                    'produk' => 'Rancangan metode dan instrumen wawancara/observasi.',
                    'strategi_diferensiasi' => 'Kelompok mahir menggabungkan observasi & wawancara; kelompok lain fokus satu metode.',
                    'prinsip' => ['meaningful'],
                ],
            ]);
            $p1->kegiatan()->create([
                'urutan' => 4, 'jenis' => 'selingan', 'tahap' => 'Selingan', 'menit' => 5,
                'isi' => ['nama' => 'Ice Breaking "Wawancara Kilat"', 'deskripsi' => 'Murid berpasangan berlatih wawancara 1 menit tentang kebiasaan jajan.', 'prinsip' => ['joyful']],
            ]);
            $p1->kegiatan()->create([
                'urutan' => 5, 'jenis' => 'inti', 'tahap' => 'Tahap 3: Menyusun Jadwal', 'pengalaman' => 'memahami', 'menit' => 25,
                'isi' => [
                    'aktivitas_guru' => ['Membimbing penyusunan jadwal & mengingatkan etika penelitian.'],
                    'aktivitas_murid' => ['Menyusun jadwal pelaksanaan dan pembagian tugas pada LKPD.'],
                    'pertanyaan_pemandu' => 'Kapan dan di mana kelompok kalian akan melaksanakan observasi/wawancara?',
                    'produk' => 'Jadwal kegiatan & pembagian tugas kelompok.',
                    'strategi_diferensiasi' => 'Kelompok mahir diberi tugas tambahan dokumentasi foto.',
                    'prinsip' => ['meaningful'],
                ],
            ]);
            $p1->kegiatan()->create([
                'urutan' => 6, 'jenis' => 'penutup', 'tahap' => 'Kegiatan Penutup', 'pengalaman' => 'merefleksi', 'menit' => 10,
                'isi' => ['butir' => ['Menyimpulkan rancangan proyek.', 'Refleksi berkesadaran kesiapan lapangan.', 'Doa penutup.'], 'prinsip' => ['mindful']],
            ]);

            $p2 = $modul->pertemuan()->create([
                'nomor' => 2,
                'judul' => 'Presentasi dan Evaluasi Hasil Penelitian',
                'jp' => 2,
            ]);
            $p2->kegiatan()->create([
                'urutan' => 1, 'jenis' => 'awal', 'tahap' => 'Kegiatan Awal', 'pengalaman' => 'memahami', 'menit' => 10,
                'isi' => [
                    'butir' => ['Salam, doa, dan menyanyikan "Indonesia Pusaka".', 'Ice breaking "Satu Kata Fenomena".'],
                    'pertanyaan_pemantik' => 'Apa temuan paling menarik yang kelompok kalian dapatkan minggu ini?',
                    'prinsip' => ['mindful', 'joyful'],
                ],
            ]);
            $p2->kegiatan()->create([
                'urutan' => 2, 'jenis' => 'inti', 'tahap' => 'Tahap 4: Memonitor Kemajuan Proyek', 'pengalaman' => 'mengaplikasi', 'menit' => 15,
                'isi' => [
                    'aktivitas_guru' => ['Mengecek kelengkapan data tiap kelompok dan membimbing pengorganisasian temuan.'],
                    'aktivitas_murid' => ['Mengorganisasikan data observasi/wawancara menjadi bahan presentasi.'],
                    'produk' => 'Poin temuan dan bahan presentasi.',
                    'strategi_diferensiasi' => 'Kelompok dengan data lengkap memperdalam analisis.',
                    'prinsip' => ['meaningful'],
                ],
            ]);
            $p2->kegiatan()->create([
                'urutan' => 3, 'jenis' => 'selingan', 'tahap' => 'Selingan', 'menit' => 5,
                'isi' => ['nama' => 'Ice Breaking "Tepuk Semangat Presentasi"', 'deskripsi' => 'Tepuk tangan berirama sebelum sesi presentasi.', 'prinsip' => ['joyful']],
            ]);
            $p2->kegiatan()->create([
                'urutan' => 4, 'jenis' => 'inti', 'tahap' => 'Tahap 5: Menguji Hasil', 'pengalaman' => 'mengaplikasi', 'menit' => 35,
                'isi' => [
                    'aktivitas_guru' => ['Mengatur giliran presentasi dan memberi umpan balik konstruktif.'],
                    'aktivitas_murid' => ['Mempresentasikan hasil penelitian dan menanggapi pertanyaan kelas.'],
                    'produk' => 'Presentasi kelompok dan catatan masukan.',
                    'strategi_diferensiasi' => 'Kelompok yang butuh dukungan diberi pendampingan sebelum tampil.',
                    'prinsip' => ['meaningful'],
                ],
            ]);
            $p2->kegiatan()->create([
                'urutan' => 5, 'jenis' => 'inti', 'tahap' => 'Tahap 6: Evaluasi Pengalaman', 'pengalaman' => 'merefleksi', 'menit' => 15,
                'isi' => [
                    'aktivitas_guru' => ['Memandu refleksi menyeluruh keterampilan proses.'],
                    'aktivitas_murid' => ['Menuliskan refleksi akhir individu pada LKPD.'],
                    'produk' => 'Refleksi tertulis individu.',
                    'strategi_diferensiasi' => 'Murid mahir merumuskan rencana penelitian lanjutan.',
                    'prinsip' => ['mindful'],
                ],
            ]);
            $p2->kegiatan()->create([
                'urutan' => 6, 'jenis' => 'penutup', 'tahap' => 'Kegiatan Penutup', 'pengalaman' => 'merefleksi', 'menit' => 10,
                'isi' => ['butir' => ['Menyimpulkan keseluruhan proyek.', 'Refleksi berkesadaran akhir dan doa penutup.'], 'prinsip' => ['mindful']],
            ]);
        }

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'diagnostik'],
            [
                'judul' => 'Lampiran 1.a Asesmen Awal (Lisan)',
                'isi' => [
                    ['pertanyaan' => 'Fenomena ekonomi apa yang sedang terjadi di sekitar kalian yang menarik untuk diteliti lebih dalam?', 'kunci' => 'Jawaban terbuka: perubahan harga jagung di pasar, peran koperasi, atau penggunaan QRIS.'],
                    ['pertanyaan' => 'Apa temuan paling menarik yang kelompok kalian dapatkan dari penelitian fenomena ekonomi minggu ini?', 'kunci' => 'Jawaban terbuka berdasarkan hasil observasi/wawancara kelompok.'],
                    ['pertanyaan' => 'Apa saja langkah sebelum, saat, dan sesudah melakukan penelitian sederhana?', 'kunci' => 'Sebelum: merumuskan pertanyaan & jadwal; saat: observasi/wawancara; sesudah: mengorganisasikan, menyimpulkan, mengomunikasikan.'],
                ],
            ]
        );

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'media'],
            [
                'judul' => 'Lampiran 5 Media Pembelajaran',
                'isi' => [
                    ['jenis' => 'digital', 'nama' => 'Kamera HP', 'fungsi' => 'Mendokumentasikan observasi/wawancara', 'tahap_kegiatan' => 'Penelitian Lapangan'],
                    ['jenis' => 'digital', 'nama' => 'Google Form / Slide', 'fungsi' => 'Menyusun laporan dan presentasi', 'tahap_kegiatan' => 'Tahap 4 & 5'],
                    ['jenis' => 'nondigital', 'nama' => 'LKPD Cetak & Kertas Plano', 'fungsi' => 'Panduan proyek dan poster presentasi', 'tahap_kegiatan' => 'Seluruh Tahap'],
                ],
            ]
        );
    }
}
