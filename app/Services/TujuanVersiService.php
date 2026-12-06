<?php

namespace App\Services;

use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaranVersi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Snapshot & pemulihan versi konten TP (fase 5).
 *
 * Versi dicatat pada dua pemicu: `approve` (konten yang disetujui) dan
 * perubahan materi pada TP approved (konten pra-update, `arsip=true`) —
 * "pengarsipan otomatis saat materi berubah" pada RENCANA_FASE5 §2.3.
 *
 * Dedup: snapshot dengan hash identik terhadap versi terakhir tidak membuat
 * baris baru (approve → edit → approve tanpa ubah materi tetap satu versi).
 */
class TujuanVersiService
{
    /**
     * Atribut yang ikut snapshot: seluruh kolom TP kecuali id, timestamps,
     * dan `versi` (meta — bukan konten; mengubahnya tiap snapshot membuat
     * hash tidak pernah sama).
     *
     * @return array<string, mixed>
     */
    public function atributSnapshot(TujuanPembelajaran $tp): array
    {
        return collect($tp->getAttributes())
            ->except(['id', 'created_at', 'updated_at', 'versi'])
            ->all();
    }

    /**
     * Catat snapshot baru untuk $tp. Mengembalikan null bila konten identik
     * dengan versi terakhir (dedup hash).
     */
    public function snapshot(TujuanPembelajaran $tp, string $alasan, ?User $user = null, bool $arsip = false): ?TujuanPembelajaranVersi
    {
        $snapshot = $this->atributSnapshot($tp);
        $hash = TujuanPembelajaranVersi::hashSnapshot($snapshot);

        $terakhir = TujuanPembelajaranVersi::query()
            ->where('tujuan_pembelajaran_id', $tp->id)
            ->orderByDesc('versi')
            ->first();

        // Dedup hanya untuk snapshot biasa: baris `arsip` adalah penanda event
        // "konten approved digantikan" — walau hash-nya sama dengan snapshot
        // approve, kejadian arsipnya tetap harus tercatat.
        if (! $arsip && $terakhir !== null && $terakhir->hash === $hash) {
            return null;
        }

        $versiBaru = ((int) TujuanPembelajaranVersi::query()
            ->where('tujuan_pembelajaran_id', $tp->id)
            ->max('versi')) + 1;

        return TujuanPembelajaranVersi::query()->create([
            'tujuan_pembelajaran_id' => $tp->id,
            'versi' => $versiBaru,
            'snapshot' => $snapshot,
            'hash' => $hash,
            'user_id' => $user?->id,
            'alasan' => $alasan,
            'arsip' => $arsip,
        ]);
    }

    /**
     * Pulihkan TP ke isi snapshot versi $versi.
     *
     * State pra-restore ikut di-snapshot (`alasan='pra_pulihkan'`) agar restore
     * sendiri bisa di-undo. Hasil restore selalu `draft` — persetujuan lama
     * tidak berlaku untuk konten yang dipulihkan (aturan yang sama dengan
     * perubahan materi biasa).
     *
     * @return array{versi: TujuanPembelajaranVersi, tp: TujuanPembelajaran}
     */
    public function pulihkan(TujuanPembelajaran $tp, int $versi, User $aktor): array
    {
        $baris = TujuanPembelajaranVersi::query()
            ->where('tujuan_pembelajaran_id', $tp->id)
            ->where('versi', $versi)
            ->first();

        if ($baris === null) {
            throw new InvalidArgumentException('Versi tidak ditemukan untuk TP ini.');
        }

        return DB::transaction(function () use ($tp, $versi, $baris, $aktor): array {
            // Snapshot state saat ini dulu — restore tidak boleh lossy.
            $this->snapshot($tp->fresh(), 'pra_pulihkan', $aktor);

            $atribut = $baris->snapshot ?? [];
            unset($atribut['id'], $atribut['versi']);

            // versi TP = jumlah snapshot tersimpan (konsisten dengan backfill);
            // snapshot tidak memuat kolom `versi` jadi diisi di sini.
            $atribut['versi'] = TujuanPembelajaranVersi::query()
                ->where('tujuan_pembelajaran_id', $tp->id)
                ->count();

            // forceFill: snapshot memuat kolom di luar KOLOM_TP fillable
            // (prasyarat_tp_id, materi_esensial, sumber_regulasi, arsip, versi).
            $tp->forceFill($atribut);
            $tp->status = 'draft';
            $tp->disetujui_oleh = null;
            $tp->disetujui_at = null;
            $tp->save();

            return ['versi' => $baris, 'tp' => $tp->fresh()];
        });
    }

    /**
     * Daftar riwayat versi satu TP, terbaru dulu.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, TujuanPembelajaranVersi>
     */
    public function riwayat(int $tujuanPembelajaranId)
    {
        return TujuanPembelajaranVersi::query()
            ->where('tujuan_pembelajaran_id', $tujuanPembelajaranId)
            ->with('user:id,name')
            ->orderByDesc('versi')
            ->get();
    }
}
