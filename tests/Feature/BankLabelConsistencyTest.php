<?php

/**
 * Penjaga label bank soal.
 *
 * Bank hasil impor sering dinamai sama persis dengan kodenya. Merakit label di
 * view (`{{ $bank->code }} - {{ $bank->name }}`) mengembalikan bug lama: kode
 * tampil dua kali. Semua layar harus lewat QuestionBank::labelTampil().
 */
test('view tidak merakit label bank secara manual', function () {
    // Dua bentuk yang pernah ada: `$bank`/`$b` langsung, dan lewat relasi
    // `questionBank`. Variabel lain ($r milik ruang, $ss milik sesi) sengaja
    // tidak ikut diperiksa karena bukan bank soal.
    $pola = [
        '/\{\{\s*\$(b|bank)->code\s*\}\}[^<\n]*\{\{\s*\$\1->name\s*\}\}/',
        '/\{\{\s*\$[^}]*questionBank\?->code[^}]*\}\}[^<\n]*\{\{\s*\$[^}]*questionBank\?->name/',
    ];

    $temuan = [];

    foreach (File::allFiles(resource_path('views')) as $berkas) {
        if (! str_ends_with($berkas->getFilename(), '.blade.php')) {
            continue;
        }

        $isi = (string) file_get_contents($berkas->getPathname());

        foreach ($pola as $satu) {
            if (preg_match($satu, $isi)) {
                $temuan[] = str_replace(
                    resource_path('views').DIRECTORY_SEPARATOR,
                    '',
                    $berkas->getPathname()
                );
                break;
            }
        }
    }

    expect($temuan)->toBe([], 'label bank masih dirakit manual: '.implode(', ', $temuan));
});
