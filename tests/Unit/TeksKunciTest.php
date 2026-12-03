<?php

use App\Support\TeksKunci;

/**
 * Kunci esai warisan CI4 tersimpan sebagai dokumen HTML utuh, sedangkan layar
 * koreksi mencetaknya sebagai teks biasa — tanpa perapian, penutup
 * `</body></html>` dan tag paragraf tampil ter-escape di rambu-rambu kunci.
 */
test('dokumen html kunci esai dirapikan menjadi paragraf polos', function () {
    $kunci = '<div><p>Jawaban memuat lima langkah: kenali &amp; pikirkan.</p><p>Periksa hasilnya.</p></div></body></html>';

    expect(TeksKunci::rapikan($kunci))
        ->toBe("Jawaban memuat lima langkah: kenali & pikirkan.\nPeriksa hasilnya.");
});

test('teks kunci polos tidak diubah, termasuk tanda matematika', function () {
    foreach (['Glikolisis dan siklus Krebs', 'x < 5 dan y > 2', 'a & b', 'Roh Kudus'] as $teks) {
        expect(TeksKunci::rapikan($teks))->toBe($teks)
            ->and(TeksKunci::perluRapikan($teks))->toBeFalse();
    }

    expect(TeksKunci::rapikan(null))->toBeNull()
        ->and(TeksKunci::rapikan(42))->toBe(42);
});

test('daftar kunci dibersihkan butir demi butir dan butir kosong dibuang', function () {
    $kunci = ['<p>mitokondria</p>', '   ', '<p>respirasi</p></body></html>'];

    expect(TeksKunci::rapikan($kunci))->toBe(['mitokondria', 'respirasi'])
        ->and(TeksKunci::perluRapikan($kunci))->toBeTrue()
        ->and(TeksKunci::perluRapikan(['mitokondria']))->toBeFalse();
});

test('blok script dan style tidak ikut menjadi teks kunci', function () {
    $kunci = '<style>p{color:red}</style><p>Isi kunci</p><script>alert(1)</script>';

    expect(TeksKunci::rapikan($kunci))->toBe('Isi kunci');
});

test('markup yang ter-escape juga dibersihkan dari kunci', function () {
    $kunci = '&lt;div&gt;&lt;p&gt;Isi kunci esai.&lt;/p&gt;&lt;/div&gt;&lt;/body&gt;&lt;/html&gt;';

    expect(TeksKunci::perluRapikan($kunci))->toBeTrue()
        ->and(TeksKunci::rapikan($kunci))->toBe('Isi kunci esai.');
});
