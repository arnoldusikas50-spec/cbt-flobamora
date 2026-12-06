<?php

namespace App\Http\Controllers\Guru;

use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Riwayat versi & pemulihan TP (fase 5).
 *
 * Siapa pun yang boleh menyentuh TP (`TujuanPolicy::milik` — pemilik atau
 * admin/panitia) boleh melihat riwayat dan memulihkan versi.
 */
class TujuanVersiController extends TujuanControllerBase
{
    /** Daftar snapshot versi satu TP, terbaru dulu. */
    public function index(Request $request, int $id): JsonResponse
    {
        return $this->jalankan(function () use ($request, $id) {
            [, $tp] = $this->tpUntukVersi($request, $id);

            return ['data' => $this->versi->riwayat($tp->id)];
        });
    }

    /** Pulihkan TP ke isi versi $versi — hasilnya draft, bukan approved. */
    public function pulihkan(Request $request, int $id, int $versi): JsonResponse
    {
        return $this->jalankan(function () use ($request, $id, $versi) {
            $user = $request->user();
            abort_if($user === null, 403);

            [$guru, $tp] = $this->tpUntukVersi($request, $id);
            $hasil = $this->pulihkanVersi->execute($guru, $id, $versi, $user);

            return [
                'message' => "TP dipulihkan ke versi {$versi}. Status kembali draft — ajukan persetujuan ulang.",
                'data' => $hasil['tp']->load('subject'),
            ];
        });
    }

    /**
     * Resolusi TP untuk aksi versi: guru terpilih + kepemilikan kebijakan.
     *
     * @return array{0: \App\Models\Teacher, 1: TujuanPembelajaran}
     */
    private function tpUntukVersi(Request $request, int $id): array
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $guru = $this->guruTulis($request);
        $tp = TujuanPembelajaran::query()->tp()->whereKey($id)->first();

        if ($tp === null || ! $this->kebijakan->milik($user, $tp)) {
            throw new InvalidArgumentException('Data tidak ditemukan atau bukan milik Anda.');
        }

        // Admin/panitia yang memilih id_guru tetap harus menunjuk TP milik
        // guru tersebut — milik() lolos untuk bebas, jadi periksa relasi guru.
        if ((int) $tp->teacher_id !== (int) $guru->id) {
            throw new InvalidArgumentException('Data tidak ditemukan atau bukan milik Anda.');
        }

        return [$guru, $tp];
    }
}
