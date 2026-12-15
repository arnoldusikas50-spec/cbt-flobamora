<?php

/**
 * Penjaga kompilasi Blade.
 *
 * `@php ... @endphp` disimpan Blade sebagai placeholder yang berakhiran `@`.
 * Bila direktif penutupnya menempel langsung pada `{{ }}`, rangkaian `@{{`
 * dibaca sebagai escape kurung kurawal: placeholder tidak pernah dipulihkan dan
 * ekspresi sesudahnya tampil mentah (`@__raw_block_0__{{ ... }}`) di halaman.
 * Kasus nyata: chip "Cakupan CP 046" pada halaman Tujuan Pembelajaran.
 */
test('direktif @endphp tidak menempel langsung pada kurung kurawal Blade', function () {
    $temuan = [];

    foreach (File::allFiles(resource_path('views')) as $berkas) {
        if (! str_ends_with($berkas->getFilename(), '.blade.php')) {
            continue;
        }

        if (preg_match('/@endphp\{\{/', (string) file_get_contents($berkas->getPathname()))) {
            $temuan[] = str_replace(
                resource_path('views').DIRECTORY_SEPARATOR,
                '',
                $berkas->getPathname()
            );
        }
    }

    expect($temuan)->toBe([], 'blok @php akan tampil mentah: '.implode(', ', $temuan));
});
