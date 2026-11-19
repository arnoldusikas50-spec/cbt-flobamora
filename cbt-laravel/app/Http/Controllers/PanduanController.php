<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Contracts\View\View;

/**
 * Panduan teknis pengawas (port CI4 Controllers\Panduan::pengawas).
 *
 * Halaman ini ada di CI4 tetapi tidak punya padanan di port, sementara sidebar panitia
 * sudah menunjuk menu "Administrasi Ujian" ke prosedur yang dijelaskan di dalamnya.
 * Isi panduan diikat ke rute yang benar-benar ada di aplikasi ini — di CI4 tombol
 * bantuannya masih `href="#"`.
 */
class PanduanController extends Controller
{
    public function pengawas(): View
    {
        return view('cbt.panduan.pengawas', [
            'setting' => AppSetting::instance(),
        ]);
    }
}
