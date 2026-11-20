<?php

/*
 * SEKALI PAKAI — bukan bagian dari build rutin.
 *
 * Merapikan blok kompatibilitas warisan dan menuliskannya ke bagian bawah
 * resources/css/admin.css (setelah penanda /* @legacy:start *​/).
 *
 * Yang dibuang:
 *   1. selektor yang terbukti tidak punya pemakai (logika identik dengan
 *      tests/Feature/AdminCssVocabularyTest.php);
 *   2. aturan yang seluruh propertinya kalah oleh salinan berikutnya dengan
 *      selektor + konteks @media yang sama (duplikat mati);
 *   3. blok @media/@supports yang menjadi kosong setelah (1) dan (2).
 *
 * Jalankan: php scripts/_prune-admin-css.php [--dry-run]
 */

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$DRY = in_array('--dry-run', $argv, true);
$MARKER = '/* @legacy:start */';

/* ── Pembaca berkas & kosakata ────────────────────────────────────────────── */
function voc_css(string $berkas): string
{
    return (string) file_get_contents(base_path('public/assets/app/css/'.$berkas));
}

function voc_bersih(string $isi): string
{
    return preg_replace('#/\*.*?\*/#s', ' ', $isi) ?? '';
}

function voc_bersih_baris_utuh(string $isi): string
{
    return preg_replace_callback('#/\*.*?\*/#s', fn (array $m): string => str_repeat("\n", substr_count($m[0], "\n")), $isi) ?? '';
}

function voc_normal(string $s): string
{
    $s = preg_replace('#/\*.*?\*/#s', ' ', $s) ?? '';

    return trim(preg_replace('/\s+/', ' ', $s) ?? '');
}

function voc_pecah(string $head): array
{
    $bagian = [];
    $buf = '';
    $kurung = 0;
    for ($i = 0, $n = strlen($head); $i < $n; $i++) {
        $c = $head[$i];
        if ($c === '(') {
            $kurung++;
        } elseif ($c === ')') {
            $kurung--;
        }
        if ($c === ',' && $kurung === 0) {
            $bagian[] = trim($buf);
            $buf = '';

            continue;
        }
        $buf .= $c;
    }
    $bagian[] = trim($buf);

    return array_values(array_filter($bagian, fn (string $s): bool => $s !== ''));
}

function voc_token_kelas(string $selektor): array
{
    preg_match_all('/\.(-?[a-zA-Z_][\w-]*)/', $selektor, $m);

    return array_values(array_unique($m[1] ?? []));
}

function voc_bundel_layout(): string
{
    $manifest = json_decode((string) @file_get_contents(base_path('public/build/manifest.json')), true) ?: [];
    $isi = '';
    foreach (['resources/views/layouts/cbt_admin.blade.php', 'resources/views/layouts/cbt_student.blade.php'] as $rel) {
        $layout = voc_bersih((string) file_get_contents(base_path($rel)));
        preg_match_all("/asset\(\s*'([^']+\.css)[^']*'\s*\)/", $layout, $m);
        foreach (array_unique($m[1]) as $uri) {
            $path = base_path('public/'.$uri);
            if (is_file($path)) {
                $isi .= "\n".voc_bersih((string) file_get_contents($path));
            }
        }
        preg_match_all("/@vite\(\[(.*?)\]\)/s", $layout, $mv);
        foreach ($mv[1] as $daftar) {
            preg_match_all("/'([^']+)'/", $daftar, $satu);
            foreach ($satu[1] as $entri) {
                $file = $manifest[$entri]['file'] ?? null;
                $path = $file ? base_path('public/build/'.$file) : null;
                if ($path && is_file($path)) {
                    $isi .= "\n".voc_bersih((string) file_get_contents($path));
                }
            }
        }
    }

    return $isi;
}

function voc_blade_kasar(): string
{
    $isi = '';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
            $isi .= "\n".voc_bersih_baris_utuh((string) file_get_contents($f->getPathname()));
        }
    }

    return $isi;
}

function voc_korpus_pemakai(): array
{
    $hidup = voc_blade_kasar();
    foreach (['resources/js', 'app', 'routes'] as $rel) {
        $d = base_path($rel);
        if (! is_dir($d)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && preg_match('/\.(php|js)$/', $f->getFilename()) && $f->getSize() < 3_000_000) {
                $hidup .= ' '.voc_bersih((string) file_get_contents($f->getPathname()));
            }
        }
    }
    preg_match_all('#assets/app/js/[A-Za-z0-9._/-]+\.js#', voc_blade_kasar(), $m);
    $tautan = array_unique($m[0]);
    foreach ($tautan as $rel) {
        $p = base_path('public/'.$rel);
        if (is_file($p)) {
            $hidup .= ' '.voc_bersih((string) file_get_contents($p));
        }
    }
    $parkir = '';
    $dirJs = base_path('public/assets/app/js');
    if (is_dir($dirJs)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dirJs, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (! $f->isFile() || ! str_ends_with($f->getFilename(), '.js')) {
                continue;
            }
            $p = str_replace('\\', '/', $f->getPathname());
            $rel = substr($p, strlen(str_replace('\\', '/', base_path('public/'))));
            if (! in_array($rel, $tautan, true)) {
                $parkir .= ' '.voc_bersih((string) file_get_contents($p));
            }
        }
    }
    $vendor = '';
    $layout = voc_bersih((string) file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php')));
    preg_match_all("#asset\(\s*'(assets/plugins/[^']+)'#", $layout, $mv);
    foreach (array_unique($mv[1]) as $rel) {
        $p = base_path('public/'.$rel);
        if (is_file($p) && filesize($p) < 4_000_000) {
            $vendor .= ' '.voc_bersih((string) file_get_contents($p));
        }
    }
    $stems = [];
    preg_match_all('/[\'"`]([a-z][a-z0-9]*(?:-[a-z0-9]+)*)-[\'"`]\s*\+/', $hidup, $s1);
    preg_match_all('/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)-\\$\{/', $hidup, $s2);
    foreach (array_merge($s1[1], $s2[1]) as $s) {
        $stems[$s] = true;
    }

    return ['hidup' => $hidup, 'parkir' => $parkir, 'vendor' => $vendor, 'stems' => array_keys($stems)];
}

function voc_ada(string $korpus, string $token): bool
{
    return preg_match('/(?<![\w-])'.preg_quote($token, '/').'(?![\w-])/', $korpus) === 1;
}

/* ── Telusur aturan dengan rentang byte ───────────────────────────────────── */
/**
 * Kembalikan daftar node JSON-able:
 *  - ['jenis'=>'blok','kepala'=>..,'dari'=>..,'isiDari'=>..,'sampai'=>..,'induk'=>..,'anak'=>[...]]
 *  - ['jenis'=>'aturan','selektor'=>[..],'dari'=>..,'sampai'=>..,'induk'=>..,'isi'=>..]
 * Rentang 'dari'..'sampai' mencakup kepala + blok, TANPA spasi menjelang kepala.
 */
function pindai(string $css, int $base = 0): array
{
    $nodes = [];
    $i = 0;
    $n = strlen($css);
    $kepalaDari = 0;

    while ($i < $n) {
        if ($css[$i] === '/' && ($css[$i + 1] ?? '') === '*') {
            $t = strpos($css, '*/', $i + 2);
            $i = $t === false ? $n : $t + 2;
            $kepalaDari = $i;

            continue;
        }
        if ($css[$i] !== '{') {
            $i++;

            continue;
        }
        $isiDari = $i + 1;
        $dalam = 1;
        $j = $isiDari;
        while ($j < $n && $dalam > 0) {
            if ($css[$j] === '/' && ($css[$j + 1] ?? '') === '*') {
                $t = strpos($css, '*/', $j + 2);
                $j = $t === false ? $n : $t + 2;

                continue;
            }
            if ($css[$j] === '{') {
                $dalam++;
            } elseif ($css[$j] === '}') {
                $dalam--;
                if ($dalam === 0) {
                    break;
                }
            }
            $j++;
        }
        $sampai = min($j + 1, $n);
        $kepala = voc_normal(substr($css, $kepalaDari, $i - $kepalaDari));

        if ($kepala !== '' && ! str_starts_with($kepala, '@')) {
            $nodes[] = [
                'jenis' => 'aturan', 'dari' => $base + $kepalaDari, 'sampai' => $base + $sampai,
                'selektor' => voc_pecah($kepala), 'isi' => substr($css, $isiDari, max(0, $j - $isiDari)),
            ];
        } elseif (preg_match('/^@(media|supports|layer|container|scope|utility)\b/', $kepala)) {
            $nodes[] = [
                'jenis' => 'blok', 'dari' => $base + $kepalaDari, 'sampai' => $base + $sampai,
                'kepala' => $kepala, 'kepalaAkhir' => $base + $i,
                'anak' => pindai(substr($css, $isiDari, $j - $isiDari), $base + $isiDari),
            ];
        }
        $kepalaDari = $sampai;
        $i = $sampai;
    }

    return $nodes;
}

/* ── Aturan pembuangan ────────────────────────────────────────────────────── */
$k = voc_korpus_pemakai();
$papan = ['hidup' => 0, 'parkir' => 1, 'dinamis' => 2, 'vendor' => 3, 'mati' => 4];

function selektor_yatim(string $selektor, array $k, array $papan): bool
{
    $tokens = voc_token_kelas($selektor);
    if ($tokens === []) {
        return false;
    }
    $terburuk = 'hidup';
    foreach ($tokens as $t) {
        if (voc_ada($k['hidup'], $t)) {
            continue;
        }
        $s = 'mati';
        foreach ($k['stems'] as $stem) {
            if (str_starts_with($t, $stem.'-')) {
                $s = 'dinamis';
                break;
            }
        }
        if ($s === 'mati' && voc_ada($k['parkir'], $t)) {
            $s = 'parkir';
        }
        if ($s === 'mati' && voc_ada($k['vendor'], $t)) {
            $s = 'vendor';
        }
        if ($papan[$s] > $papan[$terburuk]) {
            $terburuk = $s;
        }
    }

    return ! in_array($terburuk, ['hidup', 'dinamis', 'vendor'], true);
}

function deklarasi(string $isi): array
{
    $out = [];
    foreach (explode(';', voc_bersih($isi)) as $d) {
        $d = trim($d);
        if ($d === '' || ! str_contains($d, ':')) {
            continue;
        }
        [$p, $v] = explode(':', $d, 2);
        $out[voc_normal($p)] = ['nilai' => trim($v), 'penting' => str_contains($v, '!important')];
    }

    return $out;
}

/** Tandai aturan yang kalah total oleh salinan berikutnya (selektor+induk sama). */
function tandai_bayangan(array &$nodes, ?string $induk, array &$temuan): void
{
    // kumpulkan aturan per (induk|selektor) dalam urutan dokumen
    $urut = [];
    $kumpul = function (array &$ns) use (&$kumpul, &$urut, $induk): void {
        foreach ($ns as &$nd) {
            if ($nd['jenis'] === 'aturan') {
                foreach ($nd['selektor'] as $s) {
                    $urut[$induk.'|'.$s][] = &$nd;
                }
            } else {
                $kumpul($nd['anak']);
            }
        }
    };
    $kumpul($nodes);

    foreach ($urut as $kunci => $anggota) {
        if (count($anggota) < 2) {
            continue;
        }
        $dek = [];
        foreach ($anggota as $i => $nd) {
            $dek[$i] = deklarasi($nd['isi']);
        }
        foreach ($anggota as $i => $nd) {
            if ($nd['jenis'] === 'aturan' && count($nd['selektor']) > 1) {
                continue; // kepala gabungan: sisakan saja, pemisahan ditangani lain
            }
            $kalah = 0;
            foreach ($dek[$i] as $p => $d) {
                foreach ($anggota as $j => $lain) {
                    if ($j === $i || ! isset($dek[$j][$p])) {
                        continue;
                    }
                    $o = $dek[$j][$p];
                    if ($o['penting'] > $d['penting'] || ($o['penting'] === $d['penting'] && $j > $i)) {
                        $kalah++;
                        break;
                    }
                }
            }
            if (count($dek[$i]) > 0 && $kalah === count($dek[$i])) {
                $nd['bayangan'] = true;
                $temuan[] = $kunci.' (duplikat mati)';
            }
        }
    }
}

/** Bangun ulang CSS dari node, buang yatim + bayangan + blok kosong. */
function rakit(array $nodes, string $css, ?string $induk, array $k, array $papan, array &$temuan): string
{
    $out = '';
    foreach ($nodes as $nd) {
        if ($nd['jenis'] === 'aturan') {
            if (! empty($nd['bayangan'])) {
                continue;
            }
            if (count($nd['selektor']) === 1 && selektor_yatim($nd['selektor'][0], $k, $papan)) {
                $temuan['yatim'][] = $nd['selektor'][0];
                continue;
            }
            $out .= substr($css, $nd['dari'], $nd['sampai'] - $nd['dari']);
        } else {
            $anak = rakit($nd['anak'], $css, $nd['kepala'], $k, $papan, $temuan);
            if (trim(voc_bersih($anak)) === '') {
                $temuan['blok'][] = $nd['kepala'];
                continue;
            }
            // kepala + '{' + isi + '}'  (posisi '{' = kepalaAkhir)
            $out .= substr($css, $nd['dari'], $nd['kepalaAkhir'] + 1 - $nd['dari'])
                .$anak.'}';
        }
    }

    return $out;
}

/* ── Rakit blok warisan ───────────────────────────────────────────────────── */
$temuan = ['yatim' => [], 'blok' => [], 'bayangan' => []];
$potong = function (string $css) use (&$temuan, $k, $papan): string {
    $nodes = pindai($css);
    tandai_bayangan($nodes, null, $temuan['bayangan']);

    return rakit($nodes, $css, null, $k, $papan, $temuan);
};

$ynexOut = $potong(voc_css('ynex-theme.manual.css'));
$baseOut = $potong(voc_css('backend-base.css'));
$customOut = $potong(voc_css('backend-custom.css'));

$laporan = "yatim=".count($temuan['yatim'])." duplikat=".count($temuan['bayangan'])." blok-kosong=".count($temuan['blok'])."\n";
file_put_contents(__DIR__.'/_prune-report.txt',
    $laporan."\n== YATIM ==\n".implode("\n", $temuan['yatim'])
    ."\n\n== DUPLIKAT MATI ==\n".implode("\n", $temuan['bayangan'])
    ."\n\n== BLOK KOSONG ==\n".implode("\n", $temuan['blok'])."\n");
echo $laporan;
foreach (array_slice($temuan['yatim'], 0, 20) as $d) {
    echo "  - $d\n";
}
echo '  ... (lengkap: scripts/_prune-report.txt)'.PHP_EOL;

if ($DRY) {
    exit(0);
}

$blok = "\n".$MARKER."\n"
    ."/* =============================================================================\n"
    ."   KOMPATIBILITAS WARISAN — di-port dari backend-base/backend-custom/ynex-theme\n"
    ."   Aturan di sini SENGAJA tidak dibungkus @layer supaya tetap menang atas\n"
    ."   utilitas Tailwind persis seperti urutan <link> lama (backend.css dimuat\n"
    ."   setelah admin.css). Kelas .cbt-*/.btn/.col-* yang belum dimigrasikan tetap\n"
    ."   dilayani agar halaman lama tidak rusak.\n"
    ."   ============================================================================= */\n\n"
    ."/* ── Token tema (dari ynex-theme.manual.css) ───────────────────────────────── */\n"
    .$ynexOut."\n"
    ."/* ── Reset & komponen shell (dari backend-base.css) ───────────────────────── */\n"
    .$baseOut."\n"
    ."/* ── Komponen CBT + hook skrip (dari backend-custom.css) ──────────────────── */\n"
    .$customOut."\n";

$adminPath = base_path('resources/css/admin.css');
$admin = (string) file_get_contents($adminPath);
$pos = strpos($admin, $MARKER);
if ($pos === false) {
    fwrite(STDERR, "Penanda $MARKER tidak ditemukan di resources/css/admin.css\n");
    exit(1);
}
$baru = substr($admin, 0, $pos).$blok;
file_put_contents($adminPath, $baru);
echo 'ditulis: resources/css/admin.css ('.strlen($baru)." byte; blok warisan ".strlen($blok)." byte)\n";
