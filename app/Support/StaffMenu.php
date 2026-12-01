<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Definisi menu sidebar per peran staf — satu sumber kebenaran untuk view dan test.
 *
 * Dulu array ini hidup di dalam `resources/views/partials/sidebar.blade.php` dan
 * cabangnya dibaca dari `session('role')` warisan CI4 yang tidak pernah ditulis port,
 * sehingga setiap staf mendapat menu Administrator — termasuk tautan yang langsung
 * 403 untuk guru. Sekarang cabangnya ditentukan oleh `users.role` yang sebenarnya,
 * dan `tests/Feature/StaffMenuAccessTest.php` menuntut setiap tautan yang dirender
 * untuk peran R benar-benar bisa dibuka oleh R.
 *
 * Ikon memakai RemixIcon (`ri-*`) — set ikon yang dipakai demo Ynex, ikut di-vendor
 * lokal di `public/assets/plugins/remixicon`. Ikon injeksi dinamis lewat atribut
 * `class="nav-icon {{ $item['icon'] }}"`, jadi pemindai kelas gaya di test tidak
 * membacanya; yang tetap dijaga hanyalah nama glyph-nya benar-benar ada di CSS font.
 */
final class StaffMenu
{
    /**
     * Render menu untuk satu pengguna; badge kartu soal dihitung sekali per panggilan.
     *
     * @return list<array{header: string, items: list<array<string, mixed>}>}
     */
    public static function for(User $user): array
    {
        return self::sections($user, self::kartuBadge($user));
    }

    /**
     * @param  array{text: string, class: string, title: string}|null  $badge
     * @return list<array{header: string, items: list<array<string, mixed>>}>
     */
    public static function sections(User $user, ?array $badge = null): array
    {
        return match (StaffRole::of($user)) {
            'guru' => self::teacher($badge),
            'panitia' => self::committee(),
            'pengawas' => self::supervisor(),
            default => self::administrator($badge),
        };
    }

    /**
     * Badge jumlah kartu soal: guru melihat butir yang harus diperbaikinya sendiri,
     * peran lain melihat kartu yang menunggu review.
     *
     * Kolomnya `status` (enum draft/submitted/approved/revision/rejected), bukan
     * `workflow_status` — nama CI4 itu tidak pernah ada di skema port, sehingga query
     * lama melempar exception yang ditelan try/catch dan badge tidak pernah tampil.
     *
     * @return array{text: string, class: string, title: string}|null
     */
    public static function kartuBadge(User $user): ?array
    {
        if (! Schema::hasTable('cbt_kartu_soal')) {
            return null;
        }

        $guru = StaffRole::isTeacher($user);

        $query = DB::table('cbt_kartu_soal')->whereNull('deleted_at');

        if ($guru) {
            $query->where('status', 'revision')->where('created_by', (int) $user->id);
            $class = 'bg-warning text-dark';
            $title = 'Kartu soal yang perlu diperbaiki';
        } else {
            $query->where('status', 'submitted');
            $class = 'bg-info text-dark';
            $title = 'Kartu soal menunggu review';
        }

        $jumlah = (int) $query->count();

        return $jumlah > 0
            ? ['text' => (string) $jumlah, 'class' => $class, 'title' => $title]
            : null;
    }

    /**
     * @return list<array{header: string, items: list<array<string, mixed>>}>
     */
    private static function administrator(?array $badge): array
    {
        return [
            [
                'header' => 'RINGKASAN',
                'items' => [
                    ['label' => 'Dashboard', 'link' => self::url('cbt.admin.dashboard'), 'icon' => 'ri-home-heart-fill'],
                ],
            ],
            [
                'header' => 'DATA & UJIAN',
                'items' => [
                    [
                        'label' => 'Data Umum', 'icon' => 'ri-server-fill',
                        'children' => [
                            ['label' => 'Tahun Pelajaran', 'link' => self::url('cbt.admin.master.tahun.index'), 'icon' => 'ri-calendar-check-fill'],
                            ['label' => 'Mata Pelajaran', 'link' => self::url('cbt.admin.master.mapel.index'), 'icon' => 'ri-book-2-fill'],
                            ['label' => 'Jurusan', 'link' => self::url('cbt.admin.master.jurusan.index'), 'icon' => 'ri-node-tree'],
                            ['label' => 'Kelas / Rombel', 'link' => self::url('cbt.admin.master.kelas.index'), 'icon' => 'ri-building-4-fill'],
                            ['label' => 'Siswa', 'link' => self::url('cbt.admin.master.siswa.index'), 'icon' => 'ri-group-fill'],
                            ['label' => 'Guru', 'link' => self::url('cbt.admin.master.guru.index'), 'icon' => 'ri-contacts-fill'],
                        ],
                    ],
                    [
                        'label' => 'Data Ujian', 'icon' => 'ri-graduation-cap-fill',
                        'children' => [
                            ['label' => 'Jenis Ujian', 'link' => self::url('cbt.admin.exam.jenis.index'), 'icon' => 'ri-organization-chart'],
                            ['label' => 'Sesi', 'link' => self::url('cbt.admin.exam.sesi.index'), 'icon' => 'ri-time-fill'],
                            ['label' => 'Ruang', 'link' => self::url('cbt.admin.exam.ruang.index'), 'icon' => 'ri-door-open-fill'],
                            ['label' => 'Nomor Peserta', 'link' => self::url('cbt.admin.exam.nomor_peserta.index'), 'icon' => 'ri-profile-fill'],
                            ['label' => 'Ruang/Sesi', 'link' => self::url('cbt.admin.exam.sesi_siswa.index'), 'icon' => 'ri-user-settings-fill'],
                            ['label' => 'Pembagian Pengawas', 'link' => self::url('cbt.admin.exam.pengawas_ruang.index'), 'icon' => 'ri-id-card-fill'],
                            ['label' => 'Tujuan Pembelajaran', 'link' => self::url('cbt.guru.tujuan.index'), 'icon' => 'ri-focus-2-fill'],
                            ['label' => 'Kartu Soal', 'link' => self::url('cbt.kartu_soal.index'), 'icon' => 'ri-stack-fill', 'badge' => $badge],
                            ['label' => 'Bank Soal', 'link' => self::url('cbt.admin.bank_soal'), 'icon' => 'ri-folder-open-fill'],
                            ['label' => 'Pengelolaan Nilai', 'link' => self::url('cbt.guru.nilai.index'), 'icon' => 'ri-clipboard-line'],
                        ],
                    ],
                ],
            ],
            [
                'header' => 'PELAKSANAAN',
                'items' => [
                    [
                        'label' => 'Manajemen Ujian', 'icon' => 'ri-graduation-cap-line',
                        'children' => [
                            ['label' => 'Jadwal Ujian', 'link' => self::url('cbt.admin.jadwal'), 'icon' => 'ri-calendar-fill'],
                            ['label' => 'Ujian Praktik', 'link' => self::url('cbt.praktik.index'), 'icon' => 'ri-macbook-fill'],
                            ['label' => 'Template Rubrik', 'link' => self::url('cbt.praktik.templates.index'), 'icon' => 'ri-list-check-2'],
                            ['label' => 'Alokasi Waktu', 'link' => self::url('cbt.admin.exam.alokasi.index'), 'icon' => 'ri-time-fill'],
                            ['label' => 'Cetak Adm', 'link' => self::url('cbt.admin.cetak'), 'icon' => 'ri-printer-fill'],
                            ['label' => 'Aktivasi Peserta', 'link' => self::url('cbt.activation.siswa_ruang'), 'icon' => 'ri-admin-fill'],
                            ['label' => 'Status Siswa', 'link' => self::url('cbt.status.index'), 'icon' => 'ri-user-follow-fill'],
                            ['label' => 'Hasil Ujian', 'link' => self::url('cbt.admin.nilai'), 'icon' => 'ri-file-text-fill'],
                            // 'Rekap Nilai' (CI4 cbtrekap) tidak ditautkan langsung ke admin:
                            // layarnya butuh satu guru terpilih lewat buku nilai, dan tanpa
                            // parameter itu controller menjawab 403. Admin membuka rekap lewat
                            // 'Pengelolaan Nilai' lalu memilih guru.
                            ['label' => 'Analisis TP', 'link' => self::url('cbt.quality.summary'), 'icon' => 'ri-line-chart-fill'],
                            ['label' => 'Arsip Laporan', 'link' => self::url('cbt.laporan.index'), 'icon' => 'ri-file-pdf-2-fill'],
                            ['label' => 'Laporan Harian', 'link' => self::url('cbt.laporan.harian'), 'icon' => 'ri-calendar-event-fill'],
                        ],
                    ],
                    ['label' => 'Pengumuman', 'link' => self::url('cbt.pengumuman.index'), 'icon' => 'ri-megaphone-fill'],
                ],
            ],
            [
                'header' => 'SISTEM',
                'items' => [
                    ['label' => 'Profil Sekolah', 'link' => self::url('cbt.admin.setting.index'), 'icon' => 'ri-bank-fill'],
                    [
                        'label' => 'Data User', 'icon' => 'ri-admin-fill',
                        'children' => [
                            ['label' => 'Administrator', 'link' => self::url('cbt.admin.users.admin.index'), 'icon' => 'ri-settings-3-fill'],
                            ['label' => 'Guru', 'link' => self::url('cbt.admin.users.guru.index'), 'icon' => 'ri-contacts-fill'],
                            ['label' => 'Panitia', 'link' => self::url('cbt.admin.users.panitia.index'), 'icon' => 'ri-shield-keyhole-fill'],
                            ['label' => 'Siswa', 'link' => self::url('cbt.admin.users.siswa.index'), 'icon' => 'ri-group-fill'],
                        ],
                    ],
                    [
                        'label' => 'Database', 'icon' => 'ri-database-2-fill',
                        'children' => [
                            ['label' => 'Backup', 'link' => self::url('cbt.admin.backup.index'), 'icon' => 'ri-database-fill'],
                            ['label' => 'Data Manager', 'link' => self::url('cbt.admin.cleanup.index'), 'icon' => 'ri-hard-drive-2-fill'],
                            ['label' => 'Cleanup Images', 'link' => self::url('cbt.question_banks.cleanup'), 'icon' => 'ri-delete-bin-6-fill'],
                        ],
                    ],
                    ['label' => 'Integrasi Dapodik', 'link' => self::url('cbt.admin.dapodik.index'), 'icon' => 'ri-download-cloud-fill'],
                    ['label' => 'Log Aktivitas', 'link' => self::url('cbt.admin.logs.index'), 'icon' => 'ri-history-fill'],
                    ['label' => 'Profil Saya', 'link' => self::url('cbt.profil.index'), 'icon' => 'ri-account-circle-fill'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{header: string, items: list<array<string, mixed>>}>
     */
    private static function teacher(?array $badge): array
    {
        $badgeTugas = $badge === null ? null : [
            'text' => $badge['text'],
            'class' => $badge['class'],
            'title' => 'Tugas menunggu: kartu soal perlu revisi',
        ];

        return [
            [
                'header' => 'TUGAS SAYA',
                'items' => [
                    ['label' => 'Dashboard', 'link' => self::url('cbt.admin.dashboard'), 'icon' => 'ri-computer-fill', 'badge' => $badgeTugas],
                    ['label' => 'Kartu Soal', 'link' => self::url('cbt.kartu_soal.index'), 'icon' => 'ri-stack-fill', 'badge' => $badge],
                    // 'Rekap Nilai' CI4 (cbtrekap) tidak ditautkan langsung: satu-satunya layar
                    // rekap di port ini adalah cbt.guru.nilai.rekap dan ia 404 tanpa mapel+kelas,
                    // jadi pintunya tetap di dalam Pengelolaan Nilai.
                    ['label' => 'Pengelolaan Nilai', 'link' => self::url('cbt.guru.nilai.index'), 'icon' => 'ri-calculator-fill'],
                ],
            ],
            [
                'header' => 'BANK & PERANGKAT SOAL',
                'items' => [
                    ['label' => 'Bank Soal', 'link' => self::url('cbt.admin.bank_soal'), 'icon' => 'ri-folder-open-fill'],
                    ['label' => 'Ujian Praktik', 'link' => self::url('cbt.praktik.index'), 'icon' => 'ri-macbook-fill'],
                    ['label' => 'Template Rubrik', 'link' => self::url('cbt.praktik.templates.index'), 'icon' => 'ri-list-check-2'],
                    ['label' => 'Tujuan Pembelajaran', 'link' => self::url('cbt.guru.tujuan.index'), 'icon' => 'ri-focus-2-fill'],
                ],
            ],
            [
                'header' => 'PENGAWASAN & JADWAL',
                'items' => [
                    ['label' => 'Jadwal Ujian', 'link' => self::url('cbt.admin.jadwal'), 'icon' => 'ri-calendar-fill'],
                    ['label' => 'Status Siswa', 'link' => self::url('cbt.status.index'), 'icon' => 'ri-user-settings-fill'],
                    ['label' => 'Hasil Ujian', 'link' => self::url('cbt.admin.nilai'), 'icon' => 'ri-file-text-fill'],
                    ['label' => 'Panduan Pengawasan', 'link' => self::url('cbt.panduan.pengawas'), 'icon' => 'ri-book-open-fill'],
                    ['label' => 'Log Aktivitas', 'link' => self::url('cbt.admin.logs.index'), 'icon' => 'ri-history-fill'],
                    ['label' => 'Pengumuman', 'link' => self::url('cbt.pengumuman.index'), 'icon' => 'ri-megaphone-fill'],
                    ['label' => 'Profil Saya', 'link' => self::url('cbt.profil.index'), 'icon' => 'ri-account-circle-fill'],
                ],
            ],
        ];
    }

    /**
     * Panitia pelaksana — termasuk pengelolaan akun peserta dan panitia.
     *
     * @return list<array{header: string, items: list<array<string, mixed>>}>
     */
    private static function committee(): array
    {
        return [
            [
                'header' => 'HARI INI',
                'items' => [
                    ['label' => 'Dashboard', 'link' => self::url('cbt.admin.dashboard'), 'icon' => 'ri-computer-fill'],
                    ['label' => 'Monitoring Ujian', 'link' => self::url('cbt.status.index'), 'icon' => 'ri-user-settings-fill'],
                    ['label' => 'Jadwal Ujian', 'link' => self::url('cbt.admin.jadwal'), 'icon' => 'ri-calendar-fill'],
                ],
            ],
            [
                'header' => 'PELAKSANAAN',
                'items' => [
                    ['label' => 'Pembagian Pengawas', 'link' => self::url('cbt.admin.exam.pengawas_ruang.index'), 'icon' => 'ri-id-card-fill'],
                    ['label' => 'Ruang/Sesi', 'link' => self::url('cbt.admin.exam.sesi_siswa.index'), 'icon' => 'ri-user-settings-fill'],
                    ['label' => 'Administrasi Ujian', 'link' => self::url('cbt.admin.cetak'), 'icon' => 'ri-file-text-fill'],
                    ['label' => 'Data Siswa (Reset Login)', 'link' => self::url('cbt.admin.users.siswa.index'), 'icon' => 'ri-group-fill'],
                    ['label' => 'Data Panitia', 'link' => self::url('cbt.admin.users.panitia.index'), 'icon' => 'ri-shield-keyhole-fill'],
                ],
            ],
            [
                'header' => 'PELAPORAN',
                'items' => [
                    ['label' => 'Nilai Ujian', 'link' => self::url('cbt.admin.nilai'), 'icon' => 'ri-bar-chart-fill'],
                    ['label' => 'Analisis TP', 'link' => self::url('cbt.quality.summary'), 'icon' => 'ri-line-chart-fill'],
                    ['label' => 'Arsip Laporan', 'link' => self::url('cbt.laporan.index'), 'icon' => 'ri-file-pdf-2-fill'],
                    ['label' => 'Laporan Harian', 'link' => self::url('cbt.laporan.harian'), 'icon' => 'ri-calendar-event-fill'],
                    ['label' => 'Panduan Pengawasan', 'link' => self::url('cbt.panduan.pengawas'), 'icon' => 'ri-book-open-fill'],
                    ['label' => 'Profil Saya', 'link' => self::url('cbt.profil.index'), 'icon' => 'ri-account-circle-fill'],
                ],
            ],
        ];
    }

    /**
     * Pengawas ruang: melaksanakan & mengawasi, tidak menyentuh data induk maupun akun.
     *
     * CI4 memberi peran 4 (panitia DAN pengawas berbagi kode yang sama) akses ke modul
     * user; port ini memisah keduanya secara eksplisit, jadi menu pengawas hanya berisi
     * layar yang benar-benar boleh dibukanya.
     *
     * @return list<array{header: string, items: list<array<string, mixed>>}>
     */
    private static function supervisor(): array
    {
        return [
            [
                'header' => 'PENGAWASAN SAYA',
                'items' => [
                    ['label' => 'Dashboard', 'link' => self::url('cbt.admin.dashboard'), 'icon' => 'ri-computer-fill'],
                    ['label' => 'Monitoring Ujian', 'link' => self::url('cbt.status.index'), 'icon' => 'ri-user-settings-fill'],
                    ['label' => 'Jadwal Ujian', 'link' => self::url('cbt.admin.jadwal'), 'icon' => 'ri-calendar-fill'],
                    ['label' => 'Administrasi Ujian', 'link' => self::url('cbt.admin.cetak'), 'icon' => 'ri-file-text-fill'],
                ],
            ],
            [
                'header' => 'PENDUKUNG',
                'items' => [
                    ['label' => 'Panduan Pengawasan', 'link' => self::url('cbt.panduan.pengawas'), 'icon' => 'ri-book-open-fill'],
                    ['label' => 'Pengumuman', 'link' => self::url('cbt.pengumuman.index'), 'icon' => 'ri-megaphone-fill'],
                    ['label' => 'Profil Saya', 'link' => self::url('cbt.profil.index'), 'icon' => 'ri-account-circle-fill'],
                    ['label' => 'Nilai Ujian', 'link' => self::url('cbt.admin.nilai'), 'icon' => 'ri-bar-chart-fill'],
                    ['label' => 'Arsip Laporan', 'link' => self::url('cbt.laporan.index'), 'icon' => 'ri-file-pdf-2-fill'],
                    // 'Laporan Harian' dihapus: rekap harian pelaksanaan hanya untuk
                    // admin/panitia (penjaga ada di service), jadi tautannya akan 403.
                ],
            ],
        ];
    }

    /**
     * Semua tautan menu, rata (termasuk anak submenu).
     *
     * @param  list<array<string, mixed>>  $sections
     * @return list<string>
     */
    public static function tautan(array $sections): array
    {
        $tautan = [];

        foreach ($sections as $section) {
            foreach ($section['items'] as $item) {
                $children = $item['children'] ?? [];

                if ($children === []) {
                    $tautan[] = (string) ($item['link'] ?? '#');

                    continue;
                }

                foreach ($children as $child) {
                    $tautan[] = (string) ($child['link'] ?? '#');
                }
            }
        }

        return $tautan;
    }

    /**
     * Satu tautan menu yang mewakili halaman saat ini, atau null bila tidak ada.
     *
     * Layar detail/edit bersarang di bawah tautan menunya — `/cbt/kartu-soal/12/detail`
     * di bawah `/cbt/kartu-soal` — sehingga perbandingan persis membuat sidebar kehilangan
     * seluruh konteks di layar itu (tidak ada item aktif, grup induk tertutup). Kecocokan
     * dihitung per segmen, dan tautan terpanjang menang: `/cbt/praktik/templates` harus
     * menandai 'Template Rubrik', bukan 'Ujian Praktik' (`/cbt/praktik`) yang kebetulan
     * jadi awalan katanya.
     *
     * @param  list<array<string, mixed>>  $sections
     */
    public static function tautanAktif(array $sections, string $halamanSaatIni): ?string
    {
        $current = trim($halamanSaatIni, '/');

        if ($current === '') {
            return null;
        }

        $terbaik = null;
        $panjangTerbaik = -1;

        foreach (self::tautan($sections) as $link) {
            $target = trim((string) (parse_url($link, PHP_URL_PATH) ?? ''), '/');

            if ($target === '' || $target === '#') {
                continue;
            }

            if ($target !== $current && ! str_starts_with($current, $target.'/')) {
                continue;
            }

            if (strlen($target) > $panjangTerbaik) {
                $panjangTerbaik = strlen($target);
                $terbaik = $link;
            }
        }

        return $terbaik;
    }

    /**
     * URL route; tautan yang nomornya tidak terdaftar menghasilkan '#' dan langsung
     * ditangkap StaffMenuAccessTest, bukan diam-diam merender menu mati.
     */
    private static function url(string $name): string
    {
        return Route::has($name) ? route($name) : '#';
    }
}
