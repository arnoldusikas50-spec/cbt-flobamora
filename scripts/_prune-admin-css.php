<?php

/*
 * SEKALI PAKAI — bukan bagian dari build rutin.
 *
 * Membuang aturan mati dari SUMBER stylesheet inti, BUKAN dari hasil buildnya:
 *   public/assets/app/css/backend-base.css
 *   public/assets/app/css/backend-custom.css
 *   public/assets/app/css/ynex-theme.manual.css
 *
 * backend.css & ynex-theme.css adalah ARTEFAK. scripts/build-backend-css.mjs
 * merakitnya dari tiga berkas di atas (plus stub `.token{}` untuk kelas yang
 * hanya menjadi hook skrip), jadi memangkas artefaknya sia-sia: `npm run
 * build:css` berikutnya menimpanya utuh. Yang dipangkas di sini sumbernya, lalu
 * `npm run build:css` meregenerasi artefak yang sudah ramping.
 *
 * Aturan yang dibuang memakai logika yang sama dengan
 * tests/Feature/AdminCssVocabularyTest.php:
 *   1. selektor tanpa pemakai (Blade / resources/js / app / routes / JS yang
 *      benar-benar ditautkan / aset vendor / prefix yang dirakit runtime);
 *   2. selektor yang seluruh propertinya kalah oleh salinan berikutnya dengan
 *      selektor + konteks @media yang sama (duplikat mati);
 *   3. blok @media/@supports yang menjadi kosong setelah (1) dan (2).
 *
 * Laporan ditulis ke scripts/_prune-report.txt.
 * Jalankan: php scripts/_prune-admin-css.php [--dry-run]
 */

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$DRY = in_array('--dry-run', $argv, true);
$CSSDIR = base_path('public/assets/app/css');

/* ── Baca, bersihkan, potong ──────────────────────────────────────────────── */
function p_baca(string $p): string
{
    return (string) file_get_contents($p);
}

function p_bersih(string $s): string
{
    return preg_replace('#/\*.*?\*/#s', ' ', $s) ?? '';
}

function p_bersih_baris(string $s): string
{
    return preg_replace_callback('#/\*.*?\*/#s', fn (array $m): string => str_repeat("\n", substr_count($m[0], "\n")), $s) ?? '';
}

function p_normal(string $s): string
{
    $s = p_bersih($s);

    return trim(preg_replace('/\s+/', ' ', $s) ?? '');
}

/** Pecah kepala aturan pada koma yang tidak berada di dalam kurung. */
function p_pecah(string $head): array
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

function p_token(string $selektor): array
{
    preg_match_all('/\.(-?[a-zA-Z_][\w-]*)/', $selektor, $m);

    return array_values(array_unique($m[1] ?? []));
}

function p_ada(string $korpus, string $token): bool
{
    return preg_match('/(?<![\w-])'.preg_quote($token, '/').'(?![\w-])/', $korpus) === 1;
}

/** Indentasi selektor pertama di kepala mentah (untuk kepala gabungan yang disunting). */
function p_indent(string $mentah): string
{
    if (preg_match('/\n([ \t]*)\S/', $mentah, $m)) {
        return $m[1];
    }
    if (preg_match('/^([ \t]*)/', $mentah, $m)) {
        return $m[1];
    }

    return '';
}

/** `prop => ['penting' => bool]` — cukup untuk memutus duplikat yang kalah total. */
function p_deklarasi(string $isi): array
{
    $out = [];
    foreach (explode(';', p_bersih($isi)) as $d) {
        $d = trim($d);
        if ($d === '' || ! str_contains($d, ':')) {
            continue;
        }
        [$p, $v] = explode(':', $d, 2);
        $out[p_normal($p)] = ['penting' => str_contains($v, '!important')];
    }

    return $out;
}

/* ── Korpus pemakai (cermin tests/Feature/AdminCssVocabularyTest.php) ─────── */
function p_blade_kasar(): string
{
    static $isi = null;
    if ($isi !== null) {
        return $isi;
    }
    $isi = '';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('resources/views'), FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
            $isi .= "\n".p_bersih_baris((string) file_get_contents($f->getPathname()));
        }
    }

    return $isi;
}

function p_korpus(): array
{
    static $k = null;
    if ($k !== null) {
        return $k;
    }

    $hidup = p_blade_kasar();
    foreach (['resources/js', 'app', 'routes'] as $rel) {
        $d = base_path($rel);
        if (! is_dir($d)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && preg_match('/\.(php|js)$/', $f->getFilename()) && $f->getSize() < 3_000_000) {
                $hidup .= ' '.p_bersih((string) file_get_contents($f->getPathname()));
            }
        }
    }

    preg_match_all('#assets/app/js/[A-Za-z0-9._/-]+\.js#', p_blade_kasar(), $m);
    $tautan = array_unique($m[0]);
    foreach ($tautan as $rel) {
        $p = base_path('public/'.$rel);
        if (is_file($p)) {
            $hidup .= ' '.p_bersih((string) file_get_contents($p));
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
                $parkir .= ' '.p_bersih((string) file_get_contents($p));
            }
        }
    }

    $vendor = '';
    $layout = p_bersih((string) file_get_contents(base_path('resources/views/layouts/cbt_admin.blade.php')));
    preg_match_all("#asset\(\s*'(assets/plugins/[^']+)'#", $layout, $mv);
    foreach (array_unique($mv[1]) as $rel) {
        $p = base_path('public/'.$rel);
        if (is_file($p) && filesize($p) < 4_000_000) {
            $vendor .= ' '.p_bersih((string) file_get_contents($p));
        }
    }

    $stems = [];
    preg_match_all('/[\'"`]([a-z][a-z0-9]*(?:-[a-z0-9]+)*)-[\'"`]\s*\+/', $hidup, $s1);
    preg_match_all('/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)-\\$\{/', $hidup, $s2);
    foreach (array_merge($s1[1], $s2[1]) as $s) {
        $stems[$s] = true;
    }

    $k = ['hidup' => $hidup, 'parkir' => $parkir, 'vendor' => $vendor, 'stems' => array_keys($stems)];

    return $k;
}

/* ── Kategori satu selektor (seperti uji arah dua) ────────────────────────── */
function p_kategori(string $selektor, array $k): string
{
    static $papan = ['hidup' => 0, 'parkir' => 1, 'dinamis' => 2, 'vendor' => 3, 'mati' => 4];

    $tokens = p_token($selektor);
    if ($tokens === []) {
        return 'hidup';
    }
    $terburuk = 'hidup';
    foreach ($tokens as $t) {
        if (p_ada($k['hidup'], $t)) {
            continue;
        }
        $s = 'mati';
        foreach ($k['stems'] as $stem) {
            if (str_starts_with($t, $stem.'-')) {
                $s = 'dinamis';
                break;
            }
        }
        if ($s === 'mati' && p_ada($k['parkir'], $t)) {
            $s = 'parkir';
        }
        if ($s === 'mati' && p_ada($k['vendor'], $t)) {
            $s = 'vendor';
        }
        if ($papan[$s] > $papan[$terburuk]) {
            $terburuk = $s;
        }
    }

    return $terburuk;
}

/* ── Telusur CSS jadi pohon node ──────────────────────────────────────────── */
function p_pindai(string $css, int $mulai, int $akhir): array
{
    $nodes = [];
    $i = $mulai;
    $kepalaDari = $mulai;

    while ($i < $akhir) {
        if ($css[$i] === '/' && ($css[$i + 1] ?? '') === '*') {
            $t = strpos($css, '*/', $i + 2);
            $i = $t === false ? $akhir : $t + 2;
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
        while ($j < $akhir && $dalam > 0) {
            if ($css[$j] === '/' && ($css[$j + 1] ?? '') === '*') {
                $t = strpos($css, '*/', $j + 2);
                $j = $t === false ? $akhir : $t + 2;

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
        $tutup = min($j, $akhir - 1);
        $kepala = p_normal(substr($css, $kepalaDari, $i - $kepalaDari));

        if (preg_match('/^@(media|supports|layer|container|scope|utility)\b/', $kepala)) {
            $nd = new stdClass;
            $nd->jenis = 'blok';
            $nd->dari = $kepalaDari;
            $nd->buka = $i;
            $nd->tutup = $tutup;
            $nd->kepala = $kepala;
            $nd->anak = p_pindai($css, $isiDari, $tutup);
            $nodes[] = $nd;
        } elseif ($kepala !== '' && ! str_starts_with($kepala, '@')) {
            $nd = new stdClass;
            $nd->jenis = 'aturan';
            $nd->dari = $kepalaDari;
            $nd->buka = $i;
            $nd->tutup = $tutup;
            $nd->mentah = substr($css, $kepalaDari, $i - $kepalaDari);
            $nd->selektor = [];
            foreach (p_pecah($kepala) as $s) {
                $sel = new stdClass;
                $sel->teks = $s;
                $sel->mati = false;
                $nd->selektor[] = $sel;
            }
            $nd->isi = substr($css, $isiDari, max(0, $tutup - $isiDari));
            $nodes[] = $nd;
        }
        $kepalaDari = min($tutup + 1, $akhir);
        $i = min($tutup + 1, $akhir);
    }

    return $nodes;
}

function p_ratakan(array $nodes, string $induk, array &$entri): void
{
    foreach ($nodes as $nd) {
        if ($nd->jenis === 'aturan') {
            foreach ($nd->selektor as $sel) {
                $entri[] = ['sel' => $sel, 'isi' => $nd->isi, 'induk' => $induk];
            }
        } else {
            p_ratakan($nd->anak, $nd->kepala, $entri);
        }
    }
}

/** Tandai selektor yatim (`mati`) + duplikat mati. */
function p_tandai(array $nodes, string $berkas, array &$yatim, array &$duplikat): void
{
    $k = p_korpus();
    $entri = [];
    p_ratakan($nodes, '-', $entri);

    foreach ($entri as $e) {
        if (p_kategori($e['sel']->teks, $k) === 'mati') {
            $e['sel']->mati = true;
            $yatim[] = $berkas.'  '.$e['sel']->teks;
        }
    }

    $grup = [];
    foreach ($entri as $i => $e) {
        $grup[$e['sel']->teks.'|'.$e['induk']][] = $i;
    }
    foreach ($grup as $kunci => $anggota) {
        if (count($anggota) < 2) {
            continue;
        }
        $dek = [];
        foreach ($anggota as $i) {
            $dek[$i] = p_deklarasi($entri[$i]['isi']);
        }
        foreach ($anggota as $i) {
            if (count($dek[$i]) === 0) {
                continue;
            }
            $kalah = 0;
            foreach ($dek[$i] as $p => $d) {
                foreach ($anggota as $j) {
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
            if ($kalah === count($dek[$i])) {
                $entri[$i]['sel']->mati = true;
                $duplikat[] = $berkas.'  '.$kunci;
            }
        }
    }
}

/** Bangun ulang CSS; blok yang jadi kosong ikut dibuang. */
function p_rakit(array $nodes, string $css, int $split, array &$outA, array &$outB): void
{
    foreach ($nodes as $nd) {
        if ($nd->jenis === 'aturan') {
            $sisa = [];
            foreach ($nd->selektor as $sel) {
                if (! $sel->mati) {
                    $sisa[] = $sel->teks;
                }
            }
            if ($sisa === []) {
                continue;
            }
            if (count($sisa) === count($nd->selektor)) {
                $teks = substr($css, $nd->dari, $nd->tutup + 1 - $nd->dari);
            } else {
                $indent = p_indent($nd->mentah);
                $teks = "\n".$indent.implode(",\n".$indent, $sisa)
                    .substr($css, $nd->buka, $nd->tutup + 1 - $nd->buka);
            }
        } else {
            $anakA = [];
            $anakB = [];
            p_rakit($nd->anak, $css, $split, $anakA, $anakB);
            $gab = implode('', $anakA).implode('', $anakB);
            if (trim(p_bersih($gab)) === '') {
                continue;
            }
            $teks = substr($css, $nd->dari, $nd->buka + 1 - $nd->dari).$gab.'}';
        }

        if ($nd->dari < $split) {
            $outA[] = $teks;
        } else {
            $outB[] = $teks;
        }
    }
}

/* ── Jalan ────────────────────────────────────────────────────────────────── */
$yatim = [];
$duplikat = [];

$base = p_baca($CSSDIR.'/backend-base.css');
$custom = p_baca($CSSDIR.'/backend-custom.css');
$gab = $base."\n".$custom;
$split = strlen($base) + 1;
$nodes = p_pindai($gab, 0, strlen($gab));
p_tandai($nodes, 'backend', $yatim, $duplikat);
$baseOut = [];
$customOut = [];
p_rakit($nodes, $gab, $split, $baseOut, $customOut);
$baseBaru = implode('', $baseOut);
$customBaru = implode('', $customOut);

$ynex = p_baca($CSSDIR.'/ynex-theme.manual.css');
$nodesY = p_pindai($ynex, 0, strlen($ynex));
p_tandai($nodesY, 'ynex', $yatim, $duplikat);
$ynexOut = [];
$kosong = [];
p_rakit($nodesY, $ynex, PHP_INT_MAX, $ynexOut, $kosong);
$ynexBaru = implode('', $ynexOut);

$laporan = 'yatim='.count($yatim).' duplikat='.count($duplikat)."\n"
    .'backend-base   '.strlen($base).' -> '.strlen($baseBaru)." byte\n"
    .'backend-custom '.strlen($custom).' -> '.strlen($customBaru)." byte\n"
    .'ynex-theme     '.strlen($ynex).' -> '.strlen($ynexBaru)." byte\n";
file_put_contents(__DIR__.'/_prune-report.txt',
    $laporan."\n== YATIM ==\n".implode("\n", $yatim)
    ."\n\n== DUPLIKAT MATI ==\n".implode("\n", $duplikat)."\n");
echo $laporan;

if ($DRY) {
    echo "\n(dry-run: tidak ada berkas yang ditulis)\n";
    exit(0);
}

file_put_contents($CSSDIR.'/backend-base.css', $baseBaru);
file_put_contents($CSSDIR.'/backend-custom.css', $customBaru);
file_put_contents($CSSDIR.'/ynex-theme.manual.css', $ynexBaru);
echo "\nditulis: backend-base.css, backend-custom.css, ynex-theme.manual.css\n"
    ."lanjutkan dengan: npm run build:css\n";
