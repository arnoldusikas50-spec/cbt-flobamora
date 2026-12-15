<?php

use App\Models\QuestionBank;

/**
 * Bank hasil impor Dapodik/Excel sering dinamai sama persis dengan kodenya
 * (`SAS-EKO-X-2026`). Label pemilih tidak boleh mengulanginya menjadi
 * `SAS-EKO-X-2026 — SAS-EKO-X-2026`.
 */
function bankContoh(array $atribut): QuestionBank
{
    return (new QuestionBank)->forceFill($atribut);
}

test('label bank tidak mengulang nama yang sama dengan kode', function () {
    $bank = bankContoh(['code' => 'SAS-EKO-X-2026', 'name' => 'SAS-EKO-X-2026']);

    expect($bank->namaBedaDariKode())->toBeFalse()
        ->and($bank->labelTampil())->toBe('SAS-EKO-X-2026');
});

test('label bank menyertakan nama saat benar-benar berbeda', function () {
    $bank = bankContoh(['code' => 'SAS-EKO-X-2026', 'name' => 'Ekonomi Kelas X']);

    expect($bank->namaBedaDariKode())->toBeTrue()
        ->and($bank->labelTampil())->toBe('SAS-EKO-X-2026 — Ekonomi Kelas X')
        ->and($bank->labelTampil(' - '))->toBe('SAS-EKO-X-2026 - Ekonomi Kelas X');
});

test('perbandingan kode dan nama mengabaikan spasi tepi dan besar-kecil huruf', function () {
    $bank = bankContoh(['code' => ' sas-eko-x-2026 ', 'name' => 'SAS-EKO-X-2026']);

    expect($bank->namaBedaDariKode())->toBeFalse()
        ->and($bank->labelTampil())->toBe('sas-eko-x-2026');
});

test('kode kosong jatuh ke nama, nama kosong jatuh ke kode', function () {
    expect(bankContoh(['code' => '', 'name' => 'Ekonomi'])->labelTampil())->toBe('Ekonomi')
        ->and(bankContoh(['code' => 'SAS-01', 'name' => ''])->labelTampil())->toBe('SAS-01');
});
