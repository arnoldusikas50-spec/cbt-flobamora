<?php

/**
 * Penjaga kelas cacat "selector mati" — saudara PhantomColumnScanTest.
 *
 * View yang memanggil `document.getElementById('x')` atas id yang tidak pernah ada tidak
 * melempar apa pun: nilainya `null`, handler terpasang ke nowhere, tombol tetap ter-render,
 * dan halaman tetap 200. Suite markup hijau tanpa itu. Pindaian ini membandingkan setiap
 * referensi id literal di sebuah view dengan id yang benar-benar dibuat di tempat yang sama.
 *
 * Aturan kedua menutup sisi pemanggilnya: `onclick="hapusSemuaSampah()"` atas fungsi yang
 * tidak pernah didefinisikan juga mati senyap — tombolnya ada, kliknya tidak berbuat apa-apa.
 *
 * Providers (sah membuat id):
 *  - berkas view itu sendiri (semua cabang @if dihitung — cabang yang tidak ter-render di
 *    fixture justru paling rawan salah taut, jadi sumbernya dibaca sebagai teks),
 *  - layout & partial yang dimuat semua halaman admin,
 *  - berkas JS lokal yang di-asset() oleh view.
 *
 * Known limitation yang diterima: definisi fungsi boleh datang dari pooled JS mana pun, jadi
 * fungsi yang didefinisikan di aset yang ternyata tidak dimuat halaman ini lolos. Yang dijaga
 * adalah typo dan nama yang hilang total — bukan ketepatan muat per halaman.
 */
$folder = [
    'resources/views/cbt/banksoal',
    'resources/views/cbt/kartusoal',
    'resources/views/cbt/admin',
];

/** Semua id yang dibuat sebuah teks sumber: markup, `el.id = 'x'`, `'id': 'x'`, setAttribute. */
function idDibuat(string $isi): array
{
    $hasil = [];

    foreach ([
        '/\bid=[\'"]([A-Za-z][A-Za-z0-9_\-]*)[\'"]/',
        '/\.id\s*=\s*[\'"]([A-Za-z][A-Za-z0-9_\-]*)[\'"]/',
        '/[\'"]id[\'"]\s*:\s*[\'"]([A-Za-z][A-Za-z0-9_\-]*)[\'"]/',
        '/setAttribute\(\s*[\'"]id[\'"]\s*,\s*[\'"]([A-Za-z][A-Za-z0-9_\-]*)[\'"]/',
    ] as $pola) {
        preg_match_all($pola, $isi, $pasang);
        $hasil = array_merge($hasil, $pasang[1]);
    }

    return $hasil;
}

/**
 * Referensi id literal: getElementById('x'), $('#x'), querySelector('#x').
 * Rangkaian (`$('#opsi_' + k)`) sengaja tidak ikut: yang diperiksa hanya string penuh,
 * dan sisi kanan `+` tidak bisa dibuktikan dari sumber.
 */
function idDireferensikan(string $isi): array
{
    $hasil = [];

    foreach ([
        '/getElementById\(\s*[\'"]([A-Za-z][A-Za-z0-9_\-]*)[\'"](?!\s*\+)/',
        '/\$\(\s*[\'"]#([A-Za-z][A-Za-z0-9_\-]*)[\'"](?!\s*\+)/',
        '/querySelector(?:All)?\(\s*[\'"]#([A-Za-z][A-Za-z0-9_\-]*)[\'"](?!\s*\+)/',
    ] as $pola) {
        preg_match_all($pola, $isi, $pasang);
        $hasil = array_merge($hasil, $pasang[1]);
    }

    return array_unique($hasil);
}

it('tidak menunjuk id elemen yang tidak pernah dibuat di layar bank soal dan turunannya', function () use ($folder) {
    $panduan = [];

    foreach ([
        'resources/views/layouts',
        'resources/views/partials',
        'resources/views/components',
        'public/assets/app/js',
        'public/assets/app/js/cbt',
    ] as $sub) {
        foreach (glob(base_path($sub.'/*.*')) ?: [] as $berkas) {
            if (is_dir($berkas)) {
                continue;
            }
            $panduan = array_merge($panduan, idDibuat((string) file_get_contents($berkas)));
        }
    }

    // <x-admin::modal id="X"> menerbitkan id="X" dan id="X-title" secara dinamis
    // (components/admin/modal.blade.php). Pindaian literal tidak bisa melihatnya,
    // jadi tiap pemasangan komponen didaftarkan dari prop id-nya.
    $itView = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS)
    );
    foreach ($itView as $f) {
        if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }
        preg_match_all('/<x-admin::modal\b[^>]*\bid="([A-Za-z0-9_-]+)"/', (string) file_get_contents($f->getPathname()), $mm);
        foreach ($mm[1] as $mid) {
            $panduan[] = $mid;
            $panduan[] = $mid.'-title';
        }
    }

    $punyaPanduan = array_flip($panduan);
    $cacat = [];

    foreach ($folder as $sub) {
        foreach (array_merge(glob(base_path($sub.'/*.blade.php')) ?: [], glob(base_path($sub.'/*/*.blade.php')) ?: []) as $berkas) {
            $isi = (string) file_get_contents($berkas);
            $dibuat = array_flip(idDibuat($isi));

            foreach (idDireferensikan($isi) as $id) {
                if (isset($dibuat[$id]) || isset($punyaPanduan[$id])) {
                    continue;
                }
                $cacat[] = basename($berkas).' #'.$id;
            }
        }
    }

    expect($cacat)->toBe([], 'View menunjuk id yang tidak dibuat di mana pun: '.implode(', ', $cacat));
});

it('masih menangkap id yang berubah nama di dalam view yang sama', function () {
    // Mutasi: pindaian harus gagal kalau markup diganti nama tanpa mengubah script-nya.
    $berkas = base_path('resources/views/cbt/admin/bank_soal.blade.php');
    $isi = (string) file_get_contents($berkas);

    expect($isi)->toMatch('/id=[\'"]days[\'"]/')
        ->and($isi)->toMatch('/getElementById\([\'"]days[\'"]\)/');

    $dibuat = array_flip(idDibuat(str_replace('id="days"', 'id="hari"', $isi)));

    foreach (idDireferensikan($isi) as $id) {
        if ($id === 'days') {
            expect(isset($dibuat[$id]))->toBeFalse('Mutasi id="days" -> id="hari" harus membuat pindaian gagal.');

            return;
        }
    }

    $this->fail('View tidak lagi merujuk #days, pindaian kehilangan pegangan.');
});

/**
 * Nama fungsi yang dibuat sebuah berkas sumber: deklarasi function, `const x = ...`,
 * entri objek `x: function/=>`, dan `window.x =`.
 */
function definisiSkrip(string $isi): array
{
    $hasil = [];

    foreach ([
        '/\bfunction\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/',
        '/\b(?:const|let|var)\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*=/',
        '/([A-Za-z_$][A-Za-z0-9_$]*)\s*:\s*(?:function|\([^)]*\)\s*=>)/',
        '/window\.([A-Za-z_$][A-Za-z0-9_$]*)\s*=/',
    ] as $pola) {
        preg_match_all($pola, $isi, $pasang);
        $hasil = array_merge($hasil, $pasang[1]);
    }

    return $hasil;
}

/**
 * Pemanggilan di dalam atribut `onclick="..."` dan sebangsanya.
 *
 * Echo Blade (`{{ $s->id }}`, `{{ addslashes($k->judul) }}`) diganti konstanta lebih dulu:
 *isinya PHP sisi server, bukan JavaScript, dan `addslashes()` adalah fungsi PHP yang sah.
 * Panggilan berantai (`el.classList.remove(...)`) juga tersaring — yang diperiksa hanya
 * fungsi global bebas.
 *
 * @return list<array{0: string, 1: string}> [nama fungsi, potongan atribut]
 */
function panggilanHandler(string $isi): array
{
    preg_match_all(
        '/\bon(?:click|change|input|submit|keydown|keyup|blur|focus|load)\s*=\s*"([^"]*)"/i',
        $isi,
        $atribut
    );

    $panggilan = [];

    foreach ($atribut[1] as $kode) {
        $kode = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', '1', $kode);
        preg_match_all('/(?<![\w.$])([A-Za-z_$][A-Za-z0-9_$]*)\s*\(/', $kode, $call);

        foreach ($call[1] as $fn) {
            $panggilan[] = [$fn, trim(preg_replace('/\s+/', ' ', substr($kode, 0, 70)))];
        }
    }

    return $panggilan;
}

/**
 * Global bawaan yang memang tidak didefinisikan di repo. Isinya hanya DOM/JS standar dan
 * pustaka yang di-asset() layout (Swal, jQuery, axios) — bukan nama proyek, yang justru
 * harus terbukti didefinisikan.
 */
function globalBawaan(): array
{
    return array_flip([
        'alert', 'confirm', 'prompt', 'event', 'return', 'this', 'submit', 'reset', 'focus', 'blur',
        'checkValidity', 'reportValidity', 'scrollIntoView', 'open', 'close', 'remove', 'add', 'toggle',
        'contains', 'closest', 'querySelector', 'querySelectorAll', 'getElementById', 'addEventListener',
        'removeEventListener', 'dispatchEvent', 'preventDefault', 'stopPropagation', 'click', 'hide', 'show',
        'value', 'toFixed', 'parseInt', 'parseFloat', 'isNaN', 'JSON', 'stringify', 'parse', 'push', 'pop',
        'forEach', 'map', 'filter', 'find', 'join', 'split', 'replace', 'test', 'exec', 'length', 'includes',
        'indexOf', 'then', 'catch', 'finally', 'toLocaleDateString', 'toISOString', 'getTime',
        'Swal', 'fire', 'jQuery', '$', 'axios', 'get', 'post', 'Array', 'Object', 'Date', 'Math', 'Number',
        'String', 'Boolean', 'FormData', 'URLSearchParams', 'localStorage', 'sessionStorage', 'fetch',
        'setTimeout', 'clearTimeout', 'setInterval', 'clearInterval', 'encodeURIComponent', 'decodeURIComponent',
        'Blob', 'URL', 'navigator', 'window', 'document',
    ]);
}

it('tidak memanggil fungsi JavaScript yang tidak pernah didefinisikan dari handler inline', function () use ($folder) {
    $pooled = [];

    foreach ([
        'resources/views/layouts',
        'resources/views/partials',
        'public/assets/app/js',
        'public/assets/js',
        'resources/js',
    ] as $sub) {
        $dir = base_path($sub);

        if (! is_dir($dir)) {
            continue;
        }

        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

        foreach ($it as $f) {
            if ($f->isFile() && preg_match('/\.(js|blade\.php)$/i', $f->getFilename())) {
                $pooled = array_merge($pooled, definisiSkrip((string) file_get_contents($f->getPathname())));
            }
        }
    }

    $definisi = array_flip($pooled);
    $bawaan = globalBawaan();

    // View bisa meletakkan fungsinya di induk yang meng-@include partial: definisi induk
    // ikut sah. Tanpa ini `_table_soal.blade.php` dituduh memanggil `hapusSoal()` yang
    // sebenarnya dibuat `detail.blade.php` (baris 370).
    $includers = [];

    $itView = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($itView as $f) {
        if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }

        preg_match_all('/@include\(\s*[\'"]([A-Za-z0-9_\-\.]+)[\'"]/', (string) file_get_contents($f->getPathname()), $mm);

        foreach (array_unique($mm[1]) as $path) {
            $includers[basename(str_replace('.', '/', $path))][] = $f->getPathname();
        }
    }

    $cacat = [];

    foreach ($folder as $sub) {
        foreach (array_merge(glob(base_path($sub.'/*.blade.php')) ?: [], glob(base_path($sub.'/*/*.blade.php')) ?: []) as $berkas) {
            $isi = (string) file_get_contents($berkas);
            $sendiri = definisiSkrip($isi);
            $nama = basename($berkas, '.blade.php');

            foreach ($includers[$nama] ?? [] as $induk) {
                $sendiri = array_merge($sendiri, definisiSkrip((string) file_get_contents($induk)));
            }

            $own = array_flip($sendiri);

            foreach (panggilanHandler($isi) as [$fn, $potongan]) {
                if (isset($bawaan[$fn]) || isset($definisi[$fn]) || isset($own[$fn])) {
                    continue;
                }

                $cacat[] = basename($berkas).' '.$fn.'() <- '.$potongan;
            }
        }
    }

    expect($cacat)->toBe([], 'Handler inline memanggil fungsi yang tidak ada: '.implode(' | ', $cacat));
});

/**
 * Aturan keempat: API JavaScript Bootstrap tidak bisa dipakai di layar admin, karena
 * `layouts/cbt_admin.blade.php` memuat CSS-nya saja — tidak ada `bootstrap.bundle.js`. Yang
 * dimuat hanya adapter DataTables bs5 (`dataTables.bootstrap5.min.js`), dan adapter itu tidak
 * mendefinisikan global `bootstrap`; ia justru mengharapkan global tersebut.
 *
 * Gejalanya persis kelas ini: `new bootstrap.Modal(el)` melempar ReferenceError dan
 * `$(el).modal('show')` melempar "modal is not a function", jadi tombol terbuka-nya mati tapi
 * tetap ter-render. Penggantinya sudah ada di port: `Alpine.store('modals')` dari layout
 * (`x-show="$store.modals.open === '#id'"` di markup + `@click="$store.modals.hide()"`).
 *
 * @return list<string> berkas:baris berikut potongan yang melanggar
 */
function pemakaianBootstrapJs(): array
{
    $pola = [
        '/\bnew\s+bootstrap\.\w+/',
        '/\bbootstrap\.(Modal|Dropdown|Collapse|Tab|Tooltip|Popover)\b/',
        '/\$\([^;]{0,120}\)\.(modal|dropdown|collapse|tab|tooltip|popover)\s*\(/',
        '/data-bs-[a-z-]+=/i',
    ];

    $cacat = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS)
    );

    foreach ($it as $f) {
        if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.blade.php')) {
            continue;
        }

        $berkas = str_replace(base_path().'/', '', $f->getPathname());

        foreach (preg_split('/\R/', (string) file_get_contents($f->getPathname())) as $i => $baris) {
            foreach ($pola as $p) {
                if (preg_match($p, $baris)) {
                    $cacat[] = $berkas.':'.($i + 1).' '.trim(substr($baris, 0, 70));

                    break;
                }
            }
        }
    }

    return $cacat;
}

it('tidak memakai API JavaScript Bootstrap yang tidak dimuat oleh layout admin', function () {
    $layout = (string) file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php'));

    // Penjaga ini berdiri di atas satu fakta: layout tidak memuat Bootstrap JS. Yang dimuat
    // cuma adapter DataTables (`dataTables.bootstrap5.min.js`), dan adapter itu tidak
    // mendefinisikan global `bootstrap`. Kalau nanti bootstrap.bundle.js memang sengaja
    // dipasang, test ini harus diubah sadar-sadaran, bukan gagal diam-diam — makanya
    // faktanya ikut dinyatakan di sini.
    expect($layout)->not->toMatch('/(bootstrap\.bundle|bootstrap\.min|bootstrap\.js)[\w.\-]*\.js/')
        ->and($layout)->toMatch('/assets\/plugins\/jquery\/jquery\.min\.js/');

    expect(pemakaianBootstrapJs())->toBe([],
        'View memakai API Bootstrap JS yang tidak dimuat layout: '.implode(' | ', pemakaianBootstrapJs()));
});
