<?php

use App\Support\TujuanLinter;

test('linter membersihkan rumusan TP yang baik tanpa peringatan', function () {
    expect(TujuanLinter::periksa('Menganalisis struktur teks eksplanasi untuk menentukan hubungan kausalitas antar paragraf.'))->toBe([]);
});

test('linter menandai KKO tidak terukur', function () {
    $w = TujuanLinter::periksa('Memahami konsep fotosintesis pada tumbuhan.');
    expect(collect($w)->contains(fn ($x) => str_contains($x, 'memahami')))->toBeTrue();
});

test('linter menandai dua kompetensi yang digabung dan', function () {
    $w = TujuanLinter::periksa('Menganalisis data dan menyusun laporan hasil percobaan.');
    expect(collect($w)->contains(fn ($x) => str_contains($x, 'dua kompetensi')))->toBeTrue();
});

test('linter menandai rumusan terlalu panjang', function () {
    $w = TujuanLinter::periksa(str_repeat('Menganalisis data percobaan secara teliti. ', 8));
    expect(collect($w)->contains(fn ($x) => str_contains($x, 'panjang')))->toBeTrue();
});

test('linter menandai level kognitif rendah untuk KKO analitis', function () {
    $w = TujuanLinter::periksa('Mengevaluasi efektivitas strategi pembelajaran berdiferensiasi.', 'C2');
    expect(collect($w)->contains(fn ($x) => str_contains($x, 'rendah')))->toBeTrue();
});
