<?php

namespace App\Support;

/**
 * Template default naskah SK Panitia Ujian (Menimbang, Mengingat, Diktum,
 * serta Susunan Panitia & Uraian Tugas) mengacu format resmi SK Kepala Sekolah.
 */
final class SkPanitiaTemplate
{
    /**
     * @return list<string>
     */
    public static function menimbangDefault(string $namaKegiatan = 'Asesmen Sumatif Akhir Semester (SAS)', string $namaSekolah = 'Sekolah', string $tahunPelajaran = '2026/2027'): array
    {
        return [
            'bahwa dalam rangka memperlancar proses pengumpulan dan pengolahan informasi untuk mengetahui kebutuhan belajar dan capaian perkembangan atau hasil belajar peserta didik maka perlu dilakukan penilaian/asesmen secara periodik;',
            "bahwa dalam rangka pengumpulan informasi mengenai capaian hasil belajar peserta didik maka perlu dilaksanakan Kegiatan {$namaKegiatan} di {$namaSekolah} Tahun Pelajaran {$tahunPelajaran};",
            "bahwa berdasarkan pertimbangan sebagaimana dimaksud dalam huruf a dan huruf b maka perlu menetapkan Surat Keputusan Kepala {$namaSekolah} tentang Pembentukan Panitia {$namaKegiatan}.",
        ];
    }

    /**
     * @return list<string>
     */
    public static function mengingatDefault(string $tahunPelajaran = '2026/2027'): array
    {
        return [
            'Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional (Lembaran Negara Republik Indonesia Tahun 2003 Nomor 78, Tambahan Lembaran Negara Republik Indonesia Nomor 4301);',
            'Peraturan Pemerintah Nomor 57 Tahun 2021 tentang Standar Nasional Pendidikan sebagaimana telah diubah dengan Peraturan Pemerintah Nomor 4 Tahun 2022;',
            'Peraturan Menteri Pendidikan Dasar dan Menengah Republik Indonesia Nomor 10 Tahun 2025 tentang Standar Kompetensi Lulusan pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar dan Jenjang Pendidikan Menengah;',
            'Peraturan Menteri Pendidikan Dasar dan Menengah Republik Indonesia Nomor 12 Tahun 2025 tentang Standar Isi pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar dan Jenjang Pendidikan Menengah;',
            'Peraturan Menteri Pendidikan Dasar dan Menengah Republik Indonesia Nomor 1 Tahun 2026 tentang Standar Proses pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar dan Jenjang Pendidikan Menengah;',
            'Peraturan Menteri Pendidikan, Kebudayaan, Riset dan Teknologi Republik Indonesia Nomor 21 Tahun 2022 tentang Standar Penilaian pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar dan Jenjang Pendidikan Menengah;',
            'Peraturan Menteri Pendidikan Dasar dan Menengah Republik Indonesia Nomor 13 Tahun 2025 tentang Perubahan atas Permendikbudristek Nomor 12 Tahun 2024 tentang Kurikulum pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar dan Jenjang Pendidikan Menengah;',
            'Keputusan Kepala BSKAP Nomor 046/H/KR/2025 Tahun 2025 tentang Capaian Pembelajaran pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar, dan Pendidikan Menengah;',
            'Peraturan Menteri Pendidikan Dasar dan Menengah Republik Indonesia Nomor 11 Tahun 2025 tentang Pemenuhan Beban Kerja Guru;',
            'Keputusan Kepala BSKAP Nomor 009/H/KR/2022 Tahun 2022 tentang Dimensi, Elemen dan Sub Elemen Profil Pelajar Pancasila pada Kurikulum Merdeka;',
            "Keputusan Kepala Dinas Pendidikan dan Kebudayaan tentang Pedoman Penyusunan Kalender Pendidikan Tahun Pelajaran {$tahunPelajaran};",
            "Keputusan Kepala Sekolah tentang Kalender Pendidikan Tahun Pelajaran {$tahunPelajaran}.",
        ];
    }

    /**
     * @return list<array{label: string, teks: string}>
     */
    public static function diktumDefault(string $namaKegiatan = 'Asesmen Sumatif Akhir Semester (SAS)', string $anggaran = 'Bantuan Operasional Satuan Pendidikan (BOSP)'): array
    {
        return [
            ['label' => 'Pertama', 'teks' => "Pembagian Tugas dalam Pelaksanaan Kegiatan {$namaKegiatan} seperti tersebut dalam lampiran keputusan ini dan menugaskan guru/pegawai untuk melaksanakannya."],
            ['label' => 'Kedua', 'teks' => 'Masing-masing anggota panitia melaporkan pelaksanaan tugasnya secara tertulis dan berkala kepada Kepala Sekolah.'],
            ['label' => 'Ketiga', 'teks' => "Segala biaya yang timbul akibat pelaksanaan keputusan ini dibebankan pada anggaran {$anggaran}."],
            ['label' => 'Keempat', 'teks' => 'Hal-hal yang belum diatur dalam keputusan ini akan diatur lebih lanjut, dan apabila di kemudian hari ternyata terdapat kekeliruan dalam keputusan ini akan diadakan perbaikan sebagaimana mestinya.'],
            ['label' => 'Kelima', 'teks' => 'Keputusan ini mulai berlaku pada tanggal ditetapkan.'],
        ];
    }

    /**
     * Template Susunan Panitia & Uraian Tugas (Inti + Koordinator) sesuai dokumen SK.
     *
     * @return list<array{kelompok: string, kode: string, tugas_kepanitiaan: string, uraian_tugas: list<string>}>
     */
    public static function susunanDefault(string $singkatan = 'SAS-BK', string $tahunPelajaran = '2026/2027'): array
    {
        return [
            [
                'kelompok' => 'inti',
                'kode' => '1',
                'tugas_kepanitiaan' => 'Penanggung Jawab',
                'uraian_tugas' => [
                    "Bertanggung jawab atas terselenggaranya Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                ],
            ],
            [
                'kelompok' => 'inti',
                'kode' => '2',
                'tugas_kepanitiaan' => 'Ketua Panitia',
                'uraian_tugas' => [
                    "Menyelenggarakan Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                    "Membuat laporan Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                ],
            ],
            [
                'kelompok' => 'inti',
                'kode' => '3',
                'tugas_kepanitiaan' => 'Sekretaris',
                'uraian_tugas' => [
                    "Menyiapkan dokumen yang diperlukan dalam penyelenggaraan Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                    "Menyusun laporan Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                ],
            ],
            [
                'kelompok' => 'inti',
                'kode' => '4',
                'tugas_kepanitiaan' => 'Bendahara',
                'uraian_tugas' => [
                    "Menyusun rencana anggaran yang diperlukan untuk Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                    "Membuat laporan pengelolaan keuangan Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran} bersama Ketua Panitia dan Sekretaris.",
                ],
            ],
            [
                'kelompok' => 'inti',
                'kode' => '5',
                'tugas_kepanitiaan' => 'Proktor',
                'uraian_tugas' => [
                    "Mengelola aplikasi {$singkatan} pada laman yang telah ditentukan sebelum pelaksanaan.",
                    "Melakukan instalasi/konfigurasi aplikasi {$singkatan} pada server proktor dan komputer klien.",
                    "Mengelola data peserta dan memastikan seluruh peserta {$singkatan} terdaftar.",
                    'Melakukan sinkronisasi data apabila menggunakan moda semi daring.',
                    "Melakukan pengaturan sesi {$singkatan} bagi semua peserta melalui aplikasi.",
                    'Mencatat hal-hal yang tidak sesuai dengan POS dalam berita acara pelaksanaan.',
                    'Membuat dan menyerahkan berita acara pelaksanaan dan daftar hadir yang sudah ditandatangani Proktor dan Pengawas.',
                ],
            ],
            [
                'kelompok' => 'inti',
                'kode' => '6',
                'tugas_kepanitiaan' => 'Teknisi',
                'uraian_tugas' => [
                    "Menyiapkan sarana prasarana komputer/jaringan yang digunakan untuk Kegiatan {$singkatan}.",
                    "Menyiapkan aplikasi {$singkatan} pada komputer yang akan digunakan peserta.",
                    "Melakukan perbaikan/penggantian alat yang mengalami kerusakan saat pelaksanaan {$singkatan}.",
                ],
            ],
            [
                'kelompok' => 'koordinator',
                'kode' => 'A',
                'tugas_kepanitiaan' => "Koordinator Penginputan Soal {$singkatan}",
                'uraian_tugas' => [
                    "Membuat jadwal penyusunan dan penginputan soal {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                    "Mengawasi dan memastikan lengkapnya soal {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                ],
            ],
            [
                'kelompok' => 'koordinator',
                'kode' => 'B',
                'tugas_kepanitiaan' => "Koordinator Pengawas {$singkatan}",
                'uraian_tugas' => [
                    "Mengatur jadwal pengawasan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                    "Mengatur pengawas dan mengganti pengawas jika terlambat atau berhalangan hadir saat pelaksanaan {$singkatan}.",
                ],
            ],
            [
                'kelompok' => 'koordinator',
                'kode' => 'C',
                'tugas_kepanitiaan' => "Koordinator Kesiapan Ruang {$singkatan}",
                'uraian_tugas' => [
                    "Mempersiapkan sarana dan prasarana ruang yang dibutuhkan untuk pelaksanaan {$singkatan}.",
                    'Memastikan ruang ujian sudah dalam keadaan siap, rapi, dan lengkap untuk digunakan.',
                ],
            ],
            [
                'kelompok' => 'koordinator',
                'kode' => 'D',
                'tugas_kepanitiaan' => "Koordinator Kesiapan Peserta {$singkatan}",
                'uraian_tugas' => [
                    'Merekapitulasi jumlah peserta ujian dari masing-masing ruang ujian.',
                    'Merekapitulasi penggunaan alat (Laptop, Tablet, HP) oleh peserta didik.',
                    'Memeriksa kesiapan peserta didik berupa kelengkapan alat tulis, seragam lengkap, dan kartu ujian.',
                    'Mengkoordinir apel pagi dan kepulangan peserta ujian.',
                ],
            ],
            [
                'kelompok' => 'koordinator',
                'kode' => 'E',
                'tugas_kepanitiaan' => 'Koordinator Keamanan, Kebersihan, dan Dokumentasi',
                'uraian_tugas' => [
                    'Menjamin terlaksananya ketertiban, kesehatan, dan kebersihan selama penyelenggaraan kegiatan.',
                    "Menjaga keamanan dalam proses penyelenggaraan Kegiatan {$singkatan}.",
                    "Mendokumentasikan seluruh rangkaian Kegiatan {$singkatan} Tahun Pelajaran {$tahunPelajaran}.",
                ],
            ],
            [
                'kelompok' => 'koordinator',
                'kode' => 'F',
                'tugas_kepanitiaan' => 'Konsumsi',
                'uraian_tugas' => [
                    "Menyusun anggaran konsumsi yang diperlukan untuk penyelenggaraan Kegiatan {$singkatan}.",
                    "Menyiapkan konsumsi yang dibutuhkan selama pelaksanaan Kegiatan {$singkatan}.",
                ],
            ],
        ];
    }
}
