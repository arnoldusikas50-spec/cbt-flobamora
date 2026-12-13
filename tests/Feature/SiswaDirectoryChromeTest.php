<?php

use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Penjaga layar Direktori Data Siswa (/cbt/admin/master/siswa).
 *
 * Seperti guru, layar ini punya dua salinan baris: satu digambar Blade, satu dirakit
 * renderTable() di browser setiap pencarian/filter jalan lewat innerHTML. Yang kedua
 * adalah tempat data dari Dapodik/impor Excel masuk tanpa lewat {{ }} Blade, jadi ia
 * harus di-escape sendiri. Penjaga ini tidak menjalankan browser; ia mengunci kosakata
 * kelas kedua salinan, escaping, kolom yang benar-benar dikirim server, URL dari route(),
 * dan bahwa aksi baris masih terhubung ke satu listener.
 */
const SISWA_BLADE = 'resources/views/cbt/admin/master/siswa.blade.php';

beforeEach(function () {
    $this->siswaIsi = (string) file_get_contents(base_path(SISWA_BLADE));
    $this->siswaAdmin = User::create([
        'name' => 'Admin Direktori Siswa',
        'username' => 'adm_siswa',
        'email' => 'adm_siswa@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);

    $this->siswaKelas = Classroom::create(['level' => '11', 'major' => 'RPL', 'name' => 'XI-RPL-2']);
});

/** Isi blok <script> halaman — bagian yang dijalankan browser, bukan yang dikirim Blade. */
function siswa_skrip(string $isi): string
{
    $mulai = strpos($isi, "@push('scripts')");

    return $mulai === false ? '' : substr($isi, $mulai);
}

/**
 * Nilai atribut class yang sudah dinormalisasi: bagian dinamis ({{ }} Blade dan ${ } JS)
 * dibuang, spasi dirapatkan, kelas ikon dibuang. Sisa perbandingan jujur antara baris
 * server dan baris AJAX — bukan pencocokan string persis yang pecah tiap ganti ikon.
 */
function siswa_kelas(string $isi): array
{
    preg_match_all('/(?<![:\w-])class="([^"]*)"/', $isi, $pasang);

    $hasil = [];
    foreach ($pasang[1] as $attr) {
        $bersih = preg_replace(['/{{.*?}}/s', '/\$\{.*?\}/s'], ' ', $attr);
        $tokens = array_values(array_filter(
            explode(' ', trim((string) $bersih)),
            fn (string $t): bool => $t !== '' && $t !== 'ri' && $t !== 'bi' && ! str_starts_with($t, 'ri-') && ! str_starts_with($t, 'bi-')
        ));
        $bersih = implode(' ', $tokens);
        if ($bersih !== '') {
            $hasil[$bersih] = true;
        }
    }

    return array_keys($hasil);
}

/** Isi <tbody> versi server: baris yang dilihat admin sebelum menyentuh pencarian. */
function siswa_baris_server(string $isi): string
{
    // Lewati atribut wadah <tbody> sendiri (divide-y dibungkus JS, bukan baris).
    $mulai = strpos($isi, '<tbody id="table-body"');
    if ($mulai !== false) {
        $mulai = strpos($isi, '>', $mulai);
        $mulai = $mulai === false ? false : $mulai + 1;
    }
    $akhir = $mulai === false ? false : strpos($isi, '</tbody>', $mulai);

    return $mulai === false || $akhir === false ? '' : substr($isi, $mulai, $akhir - $mulai);
}

/** Potong skrip dari awal nama fungsi sampai kata kunci berikutnya — wilayah satu fungsi. */
function siswa_blok_fungsi(string $skrip, string $mulai, string $berhenti): string
{
    $awal = strpos($skrip, $mulai);
    if ($awal === false) {
        return '';
    }
    $akhir = strpos($skrip, $berhenti, $awal);

    return substr($skrip, $awal, $akhir === false ? null : $akhir - $awal);
}

test('baris AJAX memakai kosakata kelas yang sama dengan baris Blade', function () {
    $server = siswa_kelas(siswa_baris_server($this->siswaIsi));
    $ajax = siswa_kelas(siswa_skrip($this->siswaIsi));

    expect($server)->not->toBeEmpty('Penjaga ini omong kosong kalau tidak ada baris Blade yang diperiksa.');

    $hilang = array_values(array_diff($server, $ajax));
    expect($hilang)->toBe([], 'renderTable() di JS kehilangan kelas yang dipakai baris Blade: '.implode(' | ', $hilang));

    // Baris kosong juga dua salinan: @empty memakai komponen rumah
    // <x-admin::empty-state>, dan barisPesan() di JS merakit utilitas yang sama.
    $komponenKosong = (string) file_get_contents(
        resource_path('views/components/admin/empty-state.blade.php')
    );
    $intiKosong = 'flex flex-col items-center justify-center';

    expect($this->siswaIsi)->toContain('<x-admin::empty-state')
        ->and($komponenKosong)->toContain($intiKosong)
        ->and(siswa_blok_fungsi(siswa_skrip($this->siswaIsi), 'barisPesan(ikon', 'function '))
        ->toContain($intiKosong);
});

test('setiap nilai data siswa masuk ke innerHTML sebagai teks yang di-escape', function () {
    $skrip = siswa_skrip($this->siswaIsi);

    preg_match_all('/\$\{[^{}]*\}/', $skrip, $pasang);

    $bocor = [];
    foreach ($pasang[0] as $satu) {
        if (preg_match('/\bs\.\w/', $satu) !== 1) {
            continue;
        }

        // Perbandingan atas kolom (`s.jenis_kelamin === 'L' ? 'men-line' : ...`) hanya bisa
        // menghasilkan salah satu literal yang ditulis developer, bukan isi database.
        $sisa = preg_replace('/\bs\.\w+\s*(?:===?|!==)\s*(?:\'[^\']*\'|"[^"]*")/', ' ', $satu);

        // esc() dan isian() meng-escape sendiri; urlTautan() hanya merakit ID yang sudah encodeURIComponent.
        $sisa = preg_replace('/\b(?:esc|urlTautan|isian)\([^()]*\)/', ' ', (string) $sisa);

        if (preg_match('/\bs\.\w/', (string) $sisa) === 1) {
            $bocor[] = $satu;
        }
    }

    expect($bocor)->toBe([], 'Nilai dari database disisipkan mentah ke template string: '.implode(' | ', $bocor));

    // esc() harus benar-benar ada dan dipakai, bukan hanya dideklarasikan.
    expect(str_contains($skrip, 'function esc('))->toBeTrue('Helper esc() hilang dari skrip halaman.')
        ->and(substr_count($skrip, 'esc('))->toBeGreaterThan(10)
        // isian() diizinkan oleh pemeriksaan di atas hanya kalau satu-satunya jalan keluar
        // nilainya memang lewat esc(); kalau tidak, izin itu jadi lubang escaping.
        ->and(str_contains($skrip, '${esc(nilai'))->toBeTrue(
            'isian() tidak lagi meng-escape nilainya — izin helper di penjaga ini jadi bolong.'
        );

    // Jalan pintas lama: addslashes() di dalam onclick, dan onerror yang menempel di <img>.
    expect($this->siswaIsi)->not->toContain('addslashes(')
        ->and($this->siswaIsi)->not->toMatch('/\sonclick="/')
        ->and($this->siswaIsi)->not->toMatch('/\sonerror="/');
});

test('kolom yang dibaca skrip benar-benar dikirim endpoint list dan show', function () {
    Student::create([
        'classroom_id' => $this->siswaKelas->id,
        'nis' => '2026001',
        'nisn' => '0091000001',
        'name' => 'Rangga Wibowo',
        'gender' => 'L',
        'status' => '1',
        'dapodik_id' => 'PTK-4471',
        'religion' => 'Islam',
        'address' => 'Jl. Cendana 12',
    ]);

    $list = $this->actingAs($this->siswaAdmin)
        ->getJson(route('cbt.admin.master.siswa.list', ['page' => 1, 'limit' => 10]))
        ->assertOk()->json();
    $show = $this->actingAs($this->siswaAdmin)
        ->getJson(route('cbt.admin.master.siswa.show', Student::first()->id))
        ->assertOk()->json();

    expect($list['lists'][0] ?? null)->not->toBeNull('Endpoint list harus mengembalikan satu baris supaya penjaga ini punya makna.');
    expect($show['data'] ?? null)->not->toBeNull('Endpoint show harus mengirim payload `data`.');

    $skrip = siswa_skrip($this->siswaIsi);
    $kolom = function (string $blok): array {
        preg_match_all('/\bs\.([a-z_][a-z0-9_]*)/', $blok, $pasang);

        return array_unique($pasang[1]);
    };

    $dariRender = $kolom(siswa_blok_fungsi($skrip, 'renderTable(data)', 'bulkAction('));
    $dariDetail = $kolom(siswa_blok_fungsi($skrip, 'function tampilDetail', 'function hapusSiswa'));

    expect($dariRender)->not->toBeEmpty('Blok renderTable() tidak ketemu — penjaga kolom jadi palsu.')
        ->and($dariDetail)->not->toBeEmpty('Blok tampilDetail() tidak ketemu — penjaga kolom jadi palsu.');

    $asingRender = array_values(array_diff($dariRender, array_keys($list['lists'][0])));
    $asingDetail = array_values(array_diff($dariDetail, array_keys($show['data'])));

    expect($asingRender)->toBe([], 'renderTable() membaca kolom yang tidak ada di jawaban list: '.implode(' | ', $asingRender))
        ->and($asingDetail)->toBe([], 'tampilDetail() membaca kolom yang tidak ada di jawaban show: '.implode(' | ', $asingDetail));
});

test('url aksi direktori siswa dirakit dari nama rute, bukan tempel string', function () {
    foreach ([
        "route('cbt.admin.master.siswa.list'",
        "route('cbt.admin.master.siswa.bulk_action'",
        "route('cbt.admin.master.siswa.show'",
        "route('cbt.admin.master.siswa.edit'",
        "route('cbt.admin.master.siswa.destroy'",
    ] as $butuh) {
        expect(str_contains($this->siswaIsi, $butuh))->toBeTrue("URL aksi harus berasal dari {$butuh}.");
    }

    // Alias CI4 dan URL yang dirakit dengan konkatensi: keduanya lolos dari pemeriksaan rute.
    expect($this->siswaIsi)->not->toContain('/datasiswa/')
        ->and($this->siswaIsi)->not->toMatch('#[\'"`]/cbt/admin/master/siswa/#');
});

test('tombol sinkron dapodik yang hanya berpura-pura sudah dicabut dari baris aksi', function () {
    // Versi lama: tombol .btn-sync-dapodik membuka SweetAlert "Memproses Sinkronisasi" dengan
    // spinner, lalu setelah 1 detik mengaku "Koneksi lokal Dapodik belum dikonfigurasi".
    // Tidak ada satu pun permintaan ke server di jalur itu, jadi janji di UI bohong.
    $skrip = siswa_skrip($this->siswaIsi);

    expect($this->siswaIsi)->not->toContain('btn-sync-dapodik')
        ->and($skrip)->not->toContain('Sinkronisasi Dapodik Siswa')
        ->and($this->siswaIsi)->not->toContain('Memproses Sinkronisasi')
        ->and($this->siswaIsi)->not->toContain('Koneksi lokal Dapodik belum dikonfigurasi');

    // Ganti: tautan nyata ke pusat sinkronisasi, di slot chrome layout.
    $header = strpos($this->siswaIsi, "@section('page-actions')");
    $akhir = strpos($this->siswaIsi, '@endsection');
    expect($header)->not->toBeFalse("Halaman harus mengisi slot @section('page-actions').")
        ->and($akhir)->toBeInt()
        ->and($akhir)->toBeGreaterThan((int) $header);

    $slot = substr($this->siswaIsi, (int) $header, (int) $akhir - $header);
    expect($slot)->toContain("route('cbt.admin.dapodik.index')");
});

test('tombol baris hasil ajax maupun blade terhubung ke satu listener delegasi', function () {
    $skrip = siswa_skrip($this->siswaIsi);

    // Kedua salinan baris harus memakai hook data-aksi yang sama.
    expect(siswa_baris_server($this->siswaIsi))->toContain('data-aksi="detail"')
        ->and(siswa_baris_server($this->siswaIsi))->toContain('data-aksi="hapus"')
        ->and($skrip)->toContain('data-aksi="detail"')
        ->and($skrip)->toContain('data-aksi="hapus"');

    expect(substr_count($skrip, "document.addEventListener('click'"))->toBe(1,
        'Aksi baris harus lewat satu listener delegasi, bukan fungsi global per tombol.')
        ->and(str_contains($skrip, "closest('[data-aksi]')"))->toBeTrue()
        ->and($skrip)->not->toContain('showDetailSiswaById');

    // Foto siswa rusak: dulu onerror inline, sekarang satu listener capture di level dokumen.
    expect(substr_count($skrip, "document.addEventListener('error'"))->toBe(1)
        ->and(str_contains($skrip, 'avatar-initials'))->toBeTrue();
});

test('filter status kelas dapodik dan kata kunci kembali seperti yang diminta url', function () {
    Student::create([
        'classroom_id' => $this->siswaKelas->id,
        'nis' => '2026002',
        'name' => 'Baskara Putra',
        'gender' => 'L',
        'status' => '1',
        'dapodik_id' => 'PTK-8181',
    ]);

    $terpilih = function (string $html, string $nilai): bool {
        return preg_match('/<option value="'.preg_quote($nilai, '/').'"[^>]*selected/', $html) === 1;
    };

    $respons = $this->actingAs($this->siswaAdmin)->get(route('cbt.admin.master.siswa.index', [
        'filter' => '3',
        'classroom_id' => $this->siswaKelas->id,
        'dapodik' => 'synced',
    ]));
    $respons->assertOk();
    $isi = (string) $respons->getContent();

    expect($terpilih($isi, '3'))->toBeTrue('Filter status tidak dipulihkan dari query string.')
        ->and($terpilih($isi, '0'))->toBeFalse('Filter default ikut terpilih saat pemohon meminta Per Kelas.')
        ->and($terpilih($isi, 'synced'))->toBeTrue('Filter Dapodik tidak dipulihkan dari query string.')
        ->and($terpilih($isi, (string) $this->siswaKelas->id))->toBeTrue('Filter kelas tidak dipulihkan dari query string.')
        // Wadah pemilih kelas hanya boleh muncul untuk filter=3, termasuk saat datang lewat URL.
        ->and(str_contains($isi, '<div id="kelas-filter-container" class="">'))->toBeTrue(
            'Pemilih kelas tetap tersembunyi padahal URL meminta filter Per Kelas.'
        );

    $cari = $this->actingAs($this->siswaAdmin)->get(route('cbt.admin.master.siswa.index', ['search' => 'Baskara']));
    $cari->assertOk();
    $isiCari = (string) $cari->getContent();

    expect($isiCari)->toContain('value="Baskara"')
        ->and(str_contains($isiCari, 'searchQuery: "Baskara"'))->toBeTrue(
            'Kata kunci tidak diteruskan ke state Alpine, jadi pencarian AJAX berikutnya kehilangan filter sendiri.'
        );
});

test('nama siswa dan kata kunci tidak bisa lolos menjadi markup', function () {
    Student::create([
        'classroom_id' => $this->siswaKelas->id,
        'nis' => '2026003',
        'name' => 'Hajar <img src=x onerror=alert(1)>',
        'gender' => 'P',
        'status' => '1',
        'dapodik_id' => '"><script>alert(3)</script>',
    ]);

    // Jalur Blade: nama masuk ke teks, alt, aria-label, dan atribut data untuk JS hapus.
    $isi = (string) $this->actingAs($this->siswaAdmin)
        ->get(route('cbt.admin.master.siswa.index', ['search' => 'Hajar']))
        ->getContent();

    expect($isi)->not->toContain('<IMG SRC=X ONERROR=ALERT(1)>')
        ->and($isi)->toContain('&lt;IMG SRC=X ONERROR=ALERT(1)&gt;');

    // ID Dapodik ikut mengalir ke atribut title — sama berbahayanya dengan nama.
    expect($isi)->not->toContain('<script>alert(3)</script>')
        ->and($isi)->toContain('&quot;&gt;&lt;script&gt;alert(3)&lt;/script&gt;');

    // Kata kunci dikembalikan ke kotak cari DAN ke state Alpine (searchQuery) — dua-duanya harus escaped.
    $kata = (string) $this->actingAs($this->siswaAdmin)
        ->get(route('cbt.admin.master.siswa.index', ['search' => '"><script>alert(2)</script>']))
        ->getContent();

    expect($kata)->not->toContain('<script>alert(2)</script>')
        ->and($kata)->toContain('&quot;&gt;&lt;script&gt;alert(2)&lt;/script&gt;');
});

/**
 * Seed siswa untuk uji paginasi. Nama sengaja mengandung frasa yang sama supaya `search`
 * bisa dipakai bersama `page` tanpa membuat hasilnya kosong.
 */
function siswa_seed(int $kelasId, int $jumlah): void
{
    for ($i = 1; $i <= $jumlah; $i++) {
        Student::create([
            'classroom_id' => $kelasId,
            'nis' => 'P'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            'name' => 'Siswa Paginasi '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'gender' => $i % 2 === 0 ? 'P' : 'L',
            'status' => '1',
        ]);
    }
}

/** Markup pager yang digambar server: dari wadahnya sampai </ul>. */
function siswa_pager_blade(string $isi): string
{
    $awal = strpos($isi, '<div id="pagination-wrapper">');
    if ($awal === false) {
        return '';
    }
    $akhir = strpos($isi, '</ul>', $awal);

    return $akhir === false ? substr($isi, $awal, 1200) : substr($isi, $awal, $akhir - $awal + 5);
}

/** Fungsi pager yang dijalankan browser: tombolHalaman() + renderPaginasi(). */
function siswa_pager_js(string $skrip): string
{
    return siswa_blok_fungsi($skrip, 'function tombolHalaman(', 'function siswaManager()');
}

/**
 * Sumber aturan jendela halaman sejak ronde 10: view bawaan paginator, berkas yang sama
 * dengan yang dipakai layar guru dan 15 layar links() lainnya.
 */
function siswa_pager_view(): string
{
    return (string) file_get_contents(base_path('resources/views/vendor/pagination/cbt.blade.php'));
}

test('endpoint list benar-benar memotong pada halaman yang diminta', function () {
    siswa_seed($this->siswaKelas->id, 12);

    $potongan = [];
    foreach ([1, 2, 3] as $n) {
        $json = $this->actingAs($this->siswaAdmin)
            ->getJson(route('cbt.admin.master.siswa.list', ['page' => $n, 'limit' => 5]))
            ->assertOk()->json();

        expect($json['page'] ?? null)->toBe($n, "Halaman {$n} tidak mengakui halaman yang ia kirim.")
            ->and($json['pages'])->toBe(3)
            ->and($json['perpage'])->toBe(5)
            ->and($json['total'])->toBe(12)
            ->and(count($json['lists']))->toBe($n === 3 ? 2 : 5);

        $potongan[$n] = array_column($json['lists'], 'id_siswa');
    }

    // Jawaban yang mengakui page=2 tidak ada artinya kalau query tetap mengambil baris yang
    // sama: dua halaman berurutan tidak boleh tumpang tindih.
    expect(array_intersect($potongan[1], $potongan[2]))->toBeEmpty('Halaman 1 dan 2 mengembalikan baris yang sama.')
        ->and(array_intersect($potongan[2], $potongan[3]))->toBeEmpty('Halaman 2 dan 3 mengembalikan baris yang sama.');
});

test('nomor baris hasil AJAX melanjutkan hitungan server, bukan mulai lagi dari #01', function () {
    siswa_seed($this->siswaKelas->id, 12);

    $isi = (string) $this->actingAs($this->siswaAdmin)
        ->get(route('cbt.admin.master.siswa.index', ['page' => 2, 'limit' => 5]))
        ->getContent();
    $server = siswa_baris_server($isi);

    expect($server)->not->toBeEmpty('Tidak ada baris server untuk dibandingkan.')
        ->and($server)->toContain('#06')
        ->and($server)->toContain('#10')
        ->and($server)->not->toContain('#01');

    $skrip = siswa_skrip($this->siswaIsi);

    expect($skrip)->toContain('(halamanData - 1) * perHalaman')
        ->and(str_contains($skrip, 'String(idx + 1).padStart'))->toBeFalse(
            'Penomoran baris AJAX kembali mulai dari #01 di setiap halaman, jadi dua salinan baris menunjuk nomor yang sama untuk siswa berbeda.'
        );
});

test('pager hasil Blade dan pager hasil AJAX memakai kosakata dan kontrak yang sama', function () {
    $blade = siswa_pager_view();
    $ajax = siswa_pager_js(siswa_skrip($this->siswaIsi));

    expect($blade)->not->toBeEmpty('View pager rumah tidak terbaca — penjaga ini jadi omong kosong.')
        ->and($ajax)->not->toBeEmpty('renderPaginasi() tidak ketemu — penjaga ini jadi omong kosong.');

    $hilangDariAjax = array_diff(siswa_kelas($blade), siswa_kelas($ajax));
    $asingDiAjax = array_diff(siswa_kelas($ajax), siswa_kelas($blade));

    expect($hilangDariAjax)->toBe([], 'Pager AJAX kehilangan kelas pager Blade: '.implode(' | ', $hilangDariAjax))
        ->and($asingDiAjax)->toBe([], 'Pager AJAX memperkenalkan kelas yang tidak ada di pager Blade: '.implode(' | ', $asingDiAjax));

    // Kontrak yang sama untuk listener, pager layar tidak boleh jadi salinan kedua dari
    // view bawaan, dan kedua salinan harus tetap memberi nama aksesibel pada tombol panah.
    $hanyaBlade = explode("@push('scripts')", $this->siswaIsi)[0];

    expect(substr_count($blade, 'data-halaman'))->toBeGreaterThanOrEqual(3)
        ->and(substr_count($ajax, 'data-halaman'))->toBeGreaterThanOrEqual(1)
        ->and($blade)->toContain('aria-label="Halaman sebelumnya')
        ->and($ajax)->toContain('Halaman sebelumnya')
        ->and(str_contains($this->siswaIsi, '{{ $students->links() }}'))->toBeTrue(
            'Pager siswa tidak didelegasikan ke view bawaan paginator.')
        ->and(str_contains($hanyaBlade, '<ul class="pagination'))->toBeFalse(
            'Bagian Blade layar siswa masih menulis pager sendiri di samping view bawaan: dua sumber aturan.')
        ->and($blade)->not->toMatch('/\sonclick="/');
});

test('kunci paginasi yang dibaca skrip benar-benar ada di payload list', function () {
    siswa_seed($this->siswaKelas->id, 6);

    $payload = $this->actingAs($this->siswaAdmin)
        ->getJson(route('cbt.admin.master.siswa.list', ['page' => 1, 'limit' => 5]))
        ->assertOk()->json();

    $skrip = siswa_skrip($this->siswaIsi);
    preg_match_all('/\bdata\.([a-z_][a-z0-9_]*)/', $skrip, $pasang);
    $dibaca = array_values(array_unique($pasang[1]));

    expect($dibaca)->not->toBeEmpty('Skrip tidak membaca kunci apa pun dari jawaban list.')
        ->and(array_diff($dibaca, array_keys($payload)))->toBe([],
            'Skrip membaca kunci yang tidak dikirim endpoint list: '.implode(' | ', array_diff($dibaca, array_keys($payload))))
        ->and(count(array_intersect(['page', 'pages', 'perpage', 'total'], $dibaca)))->toBe(4,
            'Pager harus membaca page, pages, perpage, dan total — bukan menebak dari state sendiri.');

    // Permintaan AJAX harus mengirim kembali page/limit/search/filter — kontrak
    // URLSearchParams komponen Alpine, bukan Object.assign era lama.
    expect($skrip)->toContain("param.set('page', String(this.page))")
        ->toContain("param.set('limit', String(this.limit))")
        ->toContain("param.set('search', searchVal)")
        ->toContain("param.set('filter', filterObj.filter)")
        ->toContain("param.set('kelas', filterObj.kelas)")
        ->toContain("param.set('dapodik', filterObj.dapodik)");
});

test('klik pager meminta halaman itu lewat AJAX, tanpa membuang filter di state', function () {
    $skrip = siswa_skrip($this->siswaIsi);

    expect(substr_count($skrip, "document.addEventListener('click'"))->toBe(1,
        'Pager harus ikut listener delegasi yang sama, bukan listener kedua.')
        ->and(str_contains($skrip, "closest('[data-halaman]')"))->toBeTrue('Tautan pager tidak lagi ditangani listener delegasi.')
        ->and($skrip)->toContain('e.preventDefault();')
        ->and(str_contains($skrip, 'gantiHalaman(tautan.dataset.halaman)'))->toBeTrue()
        ->and(str_contains($skrip, 'gantiHalaman(halaman.dataset.halaman)'))->toBeTrue()
        ->and(str_contains($skrip, 'siswaKomponen = this'))->toBeTrue()
        ->and(str_contains($skrip, 'gantiHalaman(nomor)'))->toBeTrue();

    // href tetap utuh untuk admin tanpa JS, dan angka halaman masuk sebagai query, bukan path.
    $ajax = siswa_pager_js($skrip);

    expect($ajax)->toContain('href="${tautanHalaman(n)}"')
        ->and($skrip)->toContain("param.set('page', String(this.page))")
        ->and($skrip)->not->toMatch('/\sonclick="/');

    // Clamping: nomor di luar rentang tidak boleh memicu permintaan yang pasti kosong.
    $blok = siswa_blok_fungsi($skrip, 'gantiHalaman(nomor)', 'filterDitampilkan()');

    expect($blok)->toContain('Math.max(1, Number(nomor) || 1)')
        ->and($blok)->toContain('this.halamanTerakhir')
        ->and($blok)->toContain('if (target === this.page) return;');
});

test('mengganti filter atau kata kunci mengembalikan halaman aktif ke satu', function () {
    $skrip = siswa_skrip($this->siswaIsi);

    $muatFilter = siswa_blok_fungsi($skrip, 'muatFilter() {', 'gantiHalaman(nomor)');
    $cari = siswa_blok_fungsi($skrip, 'onSearch(val)', 'muatFilter() {');
    $status = siswa_blok_fungsi($skrip, 'onStatusChange(val)', 'onSearch(val)');

    expect($muatFilter)->not->toBeEmpty()
        ->and($muatFilter)->toContain('this.page = 1;')
        ->and($muatFilter)->toContain('this.loadSiswa();')
        ->and($cari)->toContain('this.muatFilter();')
        ->and($cari)->not->toContain('this.loadSiswa();')
        ->and($status)->toContain('this.muatFilter();')
        ->and($status)->not->toContain('this.loadSiswa();');

    // Pemilih kelas dan pemilih Dapodik adalah jalur yang dulu membuat pager menunjuk
    // "halaman 3" dari daftar yang sudah bukan daftar yang sama.
    expect(substr_count($this->siswaIsi, '@change="muatFilter()"'))->toBe(2)
        ->and($this->siswaIsi)->not->toContain('@change="loadSiswa()"');
});

test('tautan pager pada paint pertama membawa filter yang sedang aktif', function () {
    siswa_seed($this->siswaKelas->id, 12);

    $isi = (string) $this->actingAs($this->siswaAdmin)
        ->get(route('cbt.admin.master.siswa.index', ['page' => 2, 'limit' => 5, 'search' => 'Siswa Paginasi']))
        ->getContent();
    $pager = siswa_pager_blade($isi);

    expect($pager)->toContain('page=3')
        ->and($pager)->toContain('page=1')
        ->and($pager)->toContain('search=Siswa%20Paginasi')
        // URL masuk ke atribut lewat {{ }}: `&` harus ter-escape, tidak boleh telanjang.
        ->and($pager)->toContain('&amp;search=')
        ->and($pager)->toContain('limit=5');

    // Tanpa entri, pager tidak boleh menawarkan halaman yang kosong. Hanya tautan hasil
    // render yang membawa angka di data-halaman; salinan JS menulis "${n}" sehingga tidak
    // ikut terhitung, jadi penjaga ini tidak tertipu oleh skripnya sendiri.
    $tautan = function (string $html): array {
        preg_match_all('/data-halaman="(\d+)"/', $html, $x);

        return $x[1];
    };

    expect($tautan($isi))->toHaveCount(5, 'Halaman 3 hasil filter harus punya prev, 1, 2, 3, next.');

    $kosong = (string) $this->actingAs($this->siswaAdmin)
        ->get(route('cbt.admin.master.siswa.index', ['search' => 'tidak ada siswa seperti ini']))
        ->getContent();

    expect($tautan($kosong))->toBe([], 'Pager tetap dirender padahal hasilnya nol — admin bisa mengklik halaman yang tidak ada.');
});
