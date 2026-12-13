<?php

/**
 * Penjaga ronde 9 — kelas cacat: URL halaman yang dibangun pager kehilangan
 * parameter yang menentukan populasi daftar.
 *
 * Konsekuensinya bukan kosmetik. Di /cbt/admin/nilai, `schedule_id` menentukan
 * baris mana yang dipaginasi sekaligus (lewat fallback) jadwal mana yang dibaca;
 * kalau tautan halaman 2 tidak membawanya, admin berpindah ke jadwal lain tanpa
 * pesan apa pun.
 */

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ExamAttempt;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Semua href di blok pager rumah. Bloknya dikenali dari penanda `data-halaman`
 * milik view paginator, bukan dari <nav> pertama: layout admin juga punya <nav>.
 *
 * @return array<int, string>
 */
function pager_href(string $html): array
{
    $href = [];

    // Sejak ronde 10 pager rumah tidak lagi dibungkus <nav role="navigation"> dan
    // kini memakai utilitas Tailwind (tanpa kelas .cbt-pager); bloknya adalah <ul>
    // yang memuat data-halaman sampai </ul>.
    $pos = 0;
    while (($awal = strpos($html, '<ul', $pos)) !== false) {
        $akhir = strpos($html, '</ul>', $awal);
        if ($akhir === false) {
            break;
        }
        $blok = substr($html, $awal, $akhir - $awal);
        $pos = $awal + 1;
        if (! str_contains($blok, 'data-halaman=')) {
            continue;
        }

        preg_match_all('/href="([^"]*page=[^"]*)"/', $blok, $m);
        foreach ($m[1] as $h) {
            $href[] = html_entity_decode($h, ENT_QUOTES);
        }
    }

    return $href;
}

/** Nilai satu parameter query di dalam sebuah href. */
function href_param(string $href, string $nama): ?string
{
    parse_str((string) parse_url($href, PHP_URL_QUERY), $q);

    return isset($q[$nama]) ? (string) $q[$nama] : null;
}

/** Jadwal yang ditandai terpilih di dropdown toolbar. */
function href_jadwal_terpilih(string $html): ?int
{
    return preg_match('/<option value="(\d+)"\s+selected>/', $html, $m) ? (int) $m[1] : null;
}

function pager_admin(): User
{
    return User::create([
        'name' => 'Admin Pager',
        'username' => 'adminpager',
        'email' => 'adminpager@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => 'admin',
        'is_active' => true,
    ]);
}

function pager_siswa(Classroom $kelas, string $nis): Student
{
    return Student::create([
        'user_id' => User::create([
            'name' => 'Siswa '.$nis,
            'username' => 'pgr'.$nis,
            'email' => 'pgr'.$nis.'@siswa.sekolah.sch.id',
            'password' => bcrypt('secret'),
            'role' => 'siswa',
            'is_active' => true,
        ])->id,
        'classroom_id' => $kelas->id,
        'nis' => $nis,
        'nisn' => substr(md5($nis), 0, 10),
        'participant_number' => 'PESERTA-'.$nis,
        'name' => 'Siswa '.$nis,
    ]);
}

/**
 * Kunci created_at sebuah baris. Ordering `latest()`/`::latest()` di controller
 * hanya bisa dijadikan dasar harapan kalau waktunya dibedakan; baris yang dibuat
 * dalam detik yang sama urutannya bergantung kebetulan penyimpanan.
 */
function pager_waktu(Model $baris, string $pada): void
{
    $baris::withoutTimestamps(function () use ($baris, $pada) {
        $baris->created_at = $pada;
        $baris->save();
    });
}

/** Jadwal dengan created_at yang sudah dikunci lewat pager_waktu(). */
function pager_jadwal(int $bankId, string $judul, string $dibuatPada): ExamSchedule
{
    $jadwal = ExamSchedule::create([
        'question_bank_id' => $bankId,
        'title' => $judul,
        'start_time' => now()->subDays(8),
        'end_time' => now()->subDays(7),
        'duration_minutes' => 90,
        'status' => 'completed',
    ]);

    pager_waktu($jadwal, $dibuatPada);

    return $jadwal;
}

/**
 * Pemecah isi berkas controller jadi blok per metode, berbasis token.
 *
 * @return array<int, array{nama:string, isi:string}>
 */
function pager_metode(string $isi): array
{
    $token = token_get_all($isi);
    $n = count($token);
    $teks = static fn (array $potong): string => implode('', array_map(
        static fn ($t) => is_array($t) ? $t[1] : $t,
        $potong
    ));
    $metode = [];

    for ($i = 0; $i < $n; $i++) {
        if (! is_array($token[$i]) || $token[$i][0] !== T_FUNCTION) {
            continue;
        }

        $j = $i + 1;
        while ($j < $n && is_array($token[$j]) && in_array($token[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            $j++;
        }
        // Nama metode tidak selalu T_STRING: `function list()` di tokenisasi sebagai
        // T_LIST (begitu juga print/match/unset yang dipakai sebagai nama metode),
        // jadi yang dikenali sebagai metode adalah token bernama yang diikuti '('.
        // Closure (`function (`) tidak punya nama dan sengaja dilewati.
        if ($j >= $n || ! is_array($token[$j]) || $token[$j][0] === T_VARIABLE) {
            continue;
        }
        $nama = $token[$j][1];

        $k = $j + 1;
        while ($k < $n && is_array($token[$k]) && $token[$k][0] === T_WHITESPACE) {
            $k++;
        }
        if ($k >= $n || $token[$k] !== '(') {
            continue;
        }

        $kedalaman = 0;
        $awal = null;
        // Kurung kurawal buka bisa datang dalam dua rupa: token literal '{' dan
        // token T_CURLY_OPEN/T_DOLLAR_OPEN_CURLY_BRACES dari interpolasi string
        // ("%{$search}%"). Yang kedua ditutup oleh '}' literal, jadi keduanya
        // harus ikut dihitung — kalau tidak, badan metode terpotong di string
        // interpolasi pertama dan `paginate()` sesudahnya tidak pernah terlihat.
        $buka = static fn ($t): bool => $t === '{'
            || (is_array($t) && in_array($t[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true));
        for ($k = $j + 1; $k < $n; $k++) {
            if ($buka($token[$k])) {
                if ($awal === null) {
                    $awal = $k;
                }
                $kedalaman++;
            } elseif ($token[$k] === '}') {
                $kedalaman--;
                if ($awal !== null && $kedalaman === 0) {
                    $metode[] = ['nama' => $nama, 'isi' => $teks(array_slice($token, $awal, $k - $awal + 1))];
                    break;
                }
            } elseif ($token[$k] === ';' && $awal === null) {
                // Titik-koma hanya menghentikan pemindai selama badan metode belum
                // dibuka — itu deklarasi abstract/interface. Di dalam badan,
                // titik-koma pertama adalah statement biasa.
                break;
            }
        }
    }

    return $metode;
}

/**
 * Jumlah pemanggilan `->paginate(...)` di dalam satu badan metode yang rantainya
 * tidak ditutup withQueryString().
 *
 * Aturnya per pemanggilan, bukan per metode: di KartusoalController, PraktikController,
 * dan QualityDashboardController satu metode punya dua cabang paginate — yang satu
 * membawa withQueryString(), yang lain tidak. Aturan "cukup satu di dalam metode"
 * akan menyatakan keduanya aman.
 */
function pager_chain_tanpa_query(string $badan): int
{
    // Badan metode adalah potongan tanpa pembuka `<?php`; tanpa penanda itu,
    // token_get_all membacanya sebagai T_INLINE_HTML utuh dan tidak ada satu pun
    // panggilan yang terlihat.
    $token = token_get_all('<?php '.$badan);
    $n = count($token);
    $teks = static fn (array $potong): string => implode('', array_map(
        static fn ($t) => is_array($t) ? $t[1] : $t,
        $potong
    ));
    $penting = static function (int $i, int $arah) use ($token, $n): ?int {
        for ($k = $i; $k >= 0 && $k < $n; $k += $arah) {
            if (is_array($token[$k]) && in_array($token[$k][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            return $k;
        }

        return null;
    };

    $kurang = 0;
    for ($i = 0; $i < $n; $i++) {
        if (! is_array($token[$i]) || $token[$i][0] !== T_STRING || $token[$i][1] !== 'paginate') {
            continue;
        }
        $prev = $penting($i - 1, -1);
        $next = $penting($i + 1, 1);
        if ($prev === null || ! is_array($token[$prev]) || $token[$prev][0] !== T_OBJECT_OPERATOR
            || $next === null || $token[$next] !== '(') {
            continue;
        }

        // Rantai dari tanda kurung buka paginate() sampai akhir statement — titik-koma
        // di kedalaman nol, atau kurung kurawal penutup badan untuk `fn () => ...`:
        // withQueryString() harus muncul di dalam rentang itu supaya tautan halaman
        // berikutnya masih memakai populasi yang sama.
        $dalam = 0;
        $akhir = null;
        for ($k = $next; $k < $n; $k++) {
            if ($token[$k] === '(') {
                $dalam++;
            } elseif ($token[$k] === ')') {
                $dalam--;
            } elseif ($dalam === 0 && ($token[$k] === ';' || $token[$k] === '}')) {
                $akhir = $k;
                break;
            }
        }

        $rentang = $teks(array_slice($token, $next, ($akhir ?? $n - 1) - $next + 1));
        if (! str_contains($rentang, 'withQueryString')) {
            $kurang++;
        }
    }

    return $kurang;
}

/**
 * Semua `Kelas::metode` di app/Http/Controllers yang punya minimal satu
 * `->paginate(...)` tanpa withQueryString() pada rantainya.
 *
 * @return array<int, string>
 */
function pager_paginate_tanpa_query(): array
{
    $akar = realpath(__DIR__.'/../../app/Http/Controllers');
    $ditemukan = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar)) as $f) {
        if ($f->isDir() || ! str_ends_with($f->getFilename(), '.php')) {
            continue;
        }
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($akar) + 1));
        $rel = substr($rel, 0, -4);

        foreach (pager_metode((string) file_get_contents($f->getPathname())) as $m) {
            if (pager_chain_tanpa_query($m['isi']) > 0) {
                $ditemukan[] = $rel.'::'.$m['nama'];
            }
        }
    }

    sort($ditemukan);

    return $ditemukan;
}

/**
 * Inventaris berkas Blade yang memanggil ->links(). Sejak ronde 10 panggilan itu
 * tidak lagi berarti "pager bawaan framework": view rumah terdaftar sebagai view
 * bawaan paginator, jadi seluruh berkas di daftar ini ikut berpindah rupa oleh satu
 * baris registrasi. Daftarnya tetap dikunci dua arah — sebuah kemunculan links() baru
 * harus diukur lebih dulu, bukan lewat begitu saja.
 *
 * @return array<int, string>
 */
function pager_inventaris_links(): array
{
    return [
        'cbt/admin/bank_soal.blade.php',
        'cbt/admin/exam/nomor_peserta.blade.php',
        'cbt/admin/jadwal.blade.php',
        'cbt/admin/logs/index.blade.php',
        'cbt/admin/master/guru.blade.php',
        'cbt/admin/master/jurusan.blade.php',
        'cbt/admin/master/kelas.blade.php',
        'cbt/admin/master/mapel.blade.php',
        'cbt/admin/master/siswa.blade.php',
        'cbt/admin/nilai.blade.php',
        'cbt/admin/users/admin.blade.php',
        'cbt/admin/users/guru.blade.php',
        'cbt/admin/users/panitia.blade.php',
        'cbt/admin/users/siswa.blade.php',
        'cbt/document/index.blade.php',
        'cbt/praktik/index.blade.php',
        'cbt/praktik/penilaian.blade.php',
        'cbt/quality/capaian_pembelajaran.blade.php',
        'cbt/siswa/absensi.blade.php',
        'cbt/siswa/nilai.blade.php',
        'guru/modul_ajar/index.blade.php',
        'guru/sebaran/index.blade.php',
    ];
}

// ─── Layar 1: rekap nilai ────────────────────────────────────────────────────

test('tautan halaman pada rekap nilai membawa jadwal yang sedang dipilih', function () {
    $this->actingAs(pager_admin());
    $bank = QuestionBank::create(['code' => 'BNK-PGR', 'name' => 'Bank Pager', 'is_active' => true]);

    $dipilih = pager_jadwal($bank->id, 'Jadwal Dipilih', now()->subDays(9)->toDateTimeString());
    $kelas = Classroom::create(['level' => '12', 'major' => 'IPA', 'name' => 'XII Pager']);
    for ($i = 1; $i <= 21; $i++) {
        $siswa = pager_siswa($kelas, 'DIP'.str_pad((string) $i, 3, '0', STR_PAD_LEFT));
        $attempt = ExamAttempt::create([
            'exam_schedule_id' => $dipilih->id,
            'student_id' => $siswa->id,
            'started_at' => now()->subMinutes(60),
            'allocated_duration_minutes' => 90,
            'status' => 'completed',
        ]);
        ExamResult::create([
            'exam_attempt_id' => $attempt->id,
            'exam_schedule_id' => $dipilih->id,
            'student_id' => $siswa->id,
            'total_questions' => 4,
            'total_answered' => 4,
            'total_correct' => 3,
            'raw_score' => 75,
            'final_score' => 75,
            'is_passed' => true,
        ]);
    }

    $isi = (string) $this->get(route('cbt.admin.nilai', ['schedule_id' => $dipilih->id, 'page' => 1]))
        ->assertOk()->getContent();

    $href = pager_href($isi);
    expect($href)->not->toBeEmpty('Tidak ada satu pun tautan halaman di rekap nilai — penjaga ini jadi omong kosong.');

    foreach ($href as $h) {
        expect(href_param($h, 'schedule_id'))->toBe((string) $dipilih->id,
            'Tautan '.$h.' hanya membawa page: klik halaman berikutnya memindahkan admin ke jadwal lain.');
    }
});

test('halaman dua rekap nilai tetap berisi siswa jadwal yang dipilih, bukan jadwal terbaru', function () {
    $this->actingAs(pager_admin());
    $bank = QuestionBank::create(['code' => 'BNK-PGR', 'name' => 'Bank Pager', 'is_active' => true]);
    $kelas = Classroom::create(['level' => '12', 'major' => 'IPA', 'name' => 'XII Pager 2']);

    $siswa = [];
    $dipilih = pager_jadwal($bank->id, 'Jadwal Dipilih', now()->subDays(20)->toDateTimeString());
    for ($i = 1; $i <= 21; $i++) {
        $s = pager_siswa($kelas, 'DIP'.str_pad((string) $i, 3, '0', STR_PAD_LEFT));
        $attempt = ExamAttempt::create([
            'exam_schedule_id' => $dipilih->id,
            'student_id' => $s->id,
            'started_at' => now()->subMinutes(60),
            'allocated_duration_minutes' => 90,
            'status' => 'completed',
        ]);
        ExamResult::create([
            'exam_attempt_id' => $attempt->id,
            'exam_schedule_id' => $dipilih->id,
            'student_id' => $s->id,
            'total_questions' => 4,
            'total_answered' => 4,
            'total_correct' => 3,
            'raw_score' => 75,
            'final_score' => 75,
            'is_passed' => true,
        ]);
        $siswa[$i] = $s->nis;
    }

    // Jadwal paling baru: ke sinilah `$schedules->first()` jatuh kalau schedule_id hilang.
    $terbaru = pager_jadwal($bank->id, 'Jadwal Terbaru', now()->toDateTimeString());
    for ($i = 1; $i <= 3; $i++) {
        $s = pager_siswa($kelas, 'FAL'.str_pad((string) $i, 3, '0', STR_PAD_LEFT));
        $attempt = ExamAttempt::create([
            'exam_schedule_id' => $terbaru->id,
            'student_id' => $s->id,
            'started_at' => now()->subMinutes(60),
            'allocated_duration_minutes' => 90,
            'status' => 'completed',
        ]);
        ExamResult::create([
            'exam_attempt_id' => $attempt->id,
            'exam_schedule_id' => $terbaru->id,
            'student_id' => $s->id,
            'total_questions' => 4,
            'total_answered' => 4,
            'total_correct' => 3,
            'raw_score' => 75,
            'final_score' => 75,
            'is_passed' => true,
        ]);
    }

    $isi = (string) $this->get(route('cbt.admin.nilai', ['schedule_id' => $dipilih->id, 'page' => 2]))
        ->assertOk()->getContent();

    expect(href_jadwal_terpilih($isi))->toBe($dipilih->id,
        'Dropdown halaman dua menunjuk jadwal lain — schedule_id tidak dibaca ulang dari URL.');

    // Baris ke-21 adalah satu-satunya isi halaman dua jadwal yang dipilih (paginate 20).
    expect(str_contains($isi, $siswa[21]))->toBeTrue(
        'Halaman dua tidak memuat baris ke-21 jadwal yang diminta.')
        ->and(str_contains($isi, 'FAL001'))->toBeFalse(
            'Halaman dua memuat siswa dari jadwal lain.')
        ->and(str_contains($isi, 'Belum ada hasil nilai untuk jadwal ini'))->toBeFalse(
            'Halaman dua kosong: page=2 ternyata diambil dari jadwal yang hanya punya 3 baris.');
});

// ─── Layar 2: daftar hasil praktik ──────────────────────────────────────────

function pager_praktik(User $pembuat): Praktik
{
    $mapel = Subject::create(['code' => 'MAP-PGR', 'name' => 'Praktik Pager']);
    $kelas = Classroom::create(['level' => '12', 'major' => 'IPA', 'name' => 'XII IPA 9']);
    $tahun = AcademicYear::create(['year' => '2025/2026', 'name' => '2025/2026', 'is_active' => true]);
    $semester = AcademicSemester::create(['academic_year_id' => $tahun->id, 'semester' => 'Ganjil', 'is_active' => true]);

    $praktik = Praktik::create([
        'mapel_id' => $mapel->id,
        'kelas_id' => $kelas->id,
        'academic_year_id' => $tahun->id,
        'academic_semester_id' => $semester->id,
        'created_by' => $pembuat->id,
        'judul' => 'Praktik Pager',
        'jenis_praktik' => 'hands_on',
        'format_pengumpulan' => 'file',
        'tanggal_mulai' => now()->subDays(3),
        'tanggal_selesai' => now()->subDay(),
        'durasi_menit' => 90,
        'bobot' => 100,
        'kkm' => 75,
        'status' => 'selesai',
    ]);

    // 16 sudah dinilai (2 halaman @15) + 4 belum. Waktunya diurutkan supaya
    // `hasilQuery()->latest()`Deterministik: PGR020 paling baru, PGR001 paling lama,
    // jadi penghuni tunggal halaman dua berfilter adalah PGR001.
    for ($i = 1; $i <= 20; $i++) {
        $nis = 'PGR'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
        $hasil = PraktikHasil::create([
            'praktik_id' => $praktik->id,
            'siswa_id' => pager_siswa($kelas, $nis)->id,
            'kelas_id' => $kelas->id,
            'status_pengerjaan' => PraktikHasil::STATUS_SELESAI,
            'status_penilaian' => $i <= 16 ? PraktikHasil::PENILAIAN_SUDAH : PraktikHasil::PENILAIAN_BELUM,
            'nilai_akhir' => 80,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pager-Guard',
            'jawaban_teks' => 'JAWABAN-'.$nis,
        ]);
        pager_waktu($hasil, now()->subMinutes(21 - $i)->toDateTimeString());
    }

    return $praktik;
}

test('tautan halaman pada daftar hasil praktik membawa filter status yang aktif', function () {
    $admin = pager_admin();
    $this->actingAs($admin);
    $praktik = pager_praktik($admin);

    $isi = (string) $this->get(route('cbt.praktik.hasil.index', [
        'id' => $praktik->id,
        'view' => 'html',
        'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
        'page' => 1,
    ]))->assertOk()->getContent();

    $href = pager_href($isi);
    expect($href)->not->toBeEmpty('Pager daftar hasil praktik tidak ketemu — penjaga ini jadi omong kosong.');

    foreach ($href as $h) {
        expect(href_param($h, 'status_penilaian'))->toBe(PraktikHasil::PENILAIAN_SUDAH,
            'Tautan '.$h.' membuang status_penilaian: halaman berikutnya adalah daftar yang sudah bukan daftar yang sama.');
    }
});

test('halaman dua daftar hasil praktik hanya memuat baris yang lulus filter status', function () {
    $admin = pager_admin();
    $this->actingAs($admin);
    $praktik = pager_praktik($admin);

    $isi = (string) $this->get(route('cbt.praktik.hasil.index', [
        'id' => $praktik->id,
        'view' => 'html',
        'status_penilaian' => PraktikHasil::PENILAIAN_SUDAH,
        'page' => 2,
    ]))->assertOk()->getContent();

    // 16 baris berfilter pada 15 per halaman => halaman dua berisi tepat satu baris.
    // Baris mana yang jatuh ke sana ditentukan oleh created_at yang dikunci di
    // pager_praktik(), jadi yang dijaga adalah keanggotaannya: tanpa predikat
    // filter, halaman dua akan berisi lima baris (PGR005…PGR001).
    $terlihat = [];
    $lulus = [];
    for ($i = 1; $i <= 20; $i++) {
        $nis = 'PGR'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
        if (str_contains($isi, $nis)) {
            $terlihat[] = $nis;
        }
        if ($i <= 16) {
            $lulus[] = $nis;
        }
    }

    expect($terlihat)->toBe(['PGR001'],
        'Halaman dua berfilter memuat '.implode(' | ', $terlihat)
        .' — seharusnya tepat satu baris, hasil PGR001 yang sudah dinilai.')
        ->and($lulus)->toHaveCount(16);
});

// ─── Kelas cacatnya, bukan hanya dua layar ──────────────────────────────────

test('setiap berkas yang memanggil ->links() sudah terukur', function () {
    $aktual = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(realpath(__DIR__.'/../../resources/views'))) as $f) {
        if ($f->isDir() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        if (str_contains((string) file_get_contents($f->getPathname()), '->links()')) {
            $aktual[] = str_replace('\\', '/', substr($f->getPathname(), strlen(realpath(__DIR__.'/../../resources/views')) + 1));
        }
    }
    sort($aktual);

    $terukur = pager_inventaris_links();
    sort($terukur);

    expect($aktual)->toBe($terukur,
        'Pemanggilan links() bergeser dari daftar terukur — baru: '.implode(' | ', array_diff($aktual, $terukur))
        .'| sudah dihapus dari view tapi masih terdaftar: '.implode(' | ', array_diff($terukur, $aktual)));
});

test('tidak ada jalur paginate yang menghasilkan tautan halaman tanpa query string', function () {
    expect(pager_paginate_tanpa_query())->toBe([],
        'Setiap `->paginate(...)` harus ditutup withQueryString(): tautan halamannya '
        .'keluar dari controller ini, dan parameter yang membentuk populasi daftar '
        .'(search, filter, jadwal terpilih) tidak ikut terbawa kalau tidak.');
});
