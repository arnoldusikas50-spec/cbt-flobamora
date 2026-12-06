<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Guru\Concerns\AtpAlurHelpers;
use App\Models\AtpVersi;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Tujuan Pembelajaran per guru — port CI4 Controllers/Guru/Tujuan.php.
 *
 * Versi awal port ini memperlakukan `capaian_pembelajaran` sebagai daftar global: setiap
 * guru melihat (dan lewat `destroy` dapat menghapus) TP guru lain, hanya ada store/destroy,
 * dan field Kurikulum Merdeka (kode CP, elemen, tiga ranah, level kognitif, KKTP, status
 * aktif) tidak pernah dibaca. Kini satu guru bekerja di lingkup barisnya sendiri dan
 * seluruh aksi CI4 punya padanannya.
 */
class TujuanAtpController extends TujuanControllerBase
{
    use AtpAlurHelpers;

    public function terapkanVersiAtp(Request $request, int $versiId): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return response()->json(['success' => false, 'message' => 'Harus login.'], 403);
        }

        try {
            $guru = $this->guruTulis($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $versi = AtpVersi::query()->where('teacher_id', $guru->id)->find($versiId);
        if ($versi === null) {
            return response()->json(['success' => false, 'message' => 'Versi ATP tidak ditemukan.'], 404);
        }

        $mapelId = (int) $versi->subject_id;
        if ($mapelId <= 0) {
            return response()->json(['success' => false, 'message' => 'Versi ATP tidak memiliki mata pelajaran.'], 422);
        }

        if (! $this->penugasan->bebas($user)) {
            try {
                $this->pastikanMapelDiampu($request, $guru, $mapelId);
            } catch (InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        }

        $tahunId = $this->tahunAjaranAktifId();
        $kandidat = CapaianPembelajaran::query()
            ->where('teacher_id', $guru->id)
            ->where('mapel_id', $mapelId)
            ->where('status', 'approved')
            ->where('is_active', true)
            ->when($tahunId > 0, fn ($q) => $this->batasiTahunAjaran($q, $tahunId))
            ->get();
        $perKode = $kandidat->groupBy(fn ($tp) => (string) $tp->kode);

        $susunan = $this->susunRencanaAlur($kandidat, $perKode, (array) $versi->alur);
        $rencana = $susunan['rencana'];

        if ($rencana === []) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada TP pada versi ini yang masih tersedia (aktif & disetujui).',
                'data' => ['dilewati' => $susunan['dilewati'], 'semester_dilewati' => $susunan['semester_dilewati']],
            ], 422);
        }

        if (collect($rencana)->map(fn (array $baris) => (int) $baris[0]->id)->duplicates()->isNotEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Versi ATP memuat TP yang sama lebih dari sekali sehingga tidak dapat diterapkan.',
            ], 422);
        }

        // Scope versi diturunkan dari TP yang terselesaikan — versi lama yang
        // campur kelas akan ditolak dengan pesan yang jelas, bukan diam-diam
        // menciptakan kembali ATP lintas kelas.
        try {
            $scope = $this->scopeDariRencana($rencana);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
        $tingkatAtp = $scope['tingkat'];
        $faseAtp = $scope['fase'] ?? CapaianPembelajaran::faseDariTingkat($tingkatAtp);

        $updated = 0;
        $dibersihkan = 0;

        DB::transaction(function () use ($guru, $mapelId, $rencana, $tingkatAtp, $faseAtp, $tahunId, &$updated, &$dibersihkan) {
            $dibersihkan = $this->batasiScopeAtp(
                TujuanPembelajaran::query()
                    ->tp()
                    ->where('teacher_id', $guru->id)
                    ->where('mapel_id', $mapelId)
                    ->where(fn ($q) => $q->whereNotNull('urutan')->orWhereNotNull('jp')->orWhereNotNull('atp_semester_id')),
                $tingkatAtp,
                $faseAtp,
                $tahunId
            )->update(['urutan' => null, 'jp' => null, 'atp_semester_id' => null]);

            foreach ($rencana as [$tp, $data]) {
                $tp->update($data);
                $updated++;
            }
        });

        $totalJp = collect($rencana)->sum(fn (array $baris) => (int) $baris[1]['jp']);
        $alurBaru = $this->susunAlurTersimpan($rencana);

        // Versi sumber dipromosikan menjadi applied (bukan membuat versi baru)
        // agar identitas versi — termasuk draft yang diterapkan lewat riwayat —
        // tetap utuh; versi applied lain pada scope yang sama diarsipkan.
        try {
            DB::transaction(function () use ($versi, $guru, $mapelId, $tingkatAtp, $faseAtp, $totalJp, $alurBaru, $user) {
                $this->arsipkanVersiAktif($guru->id, $mapelId, $tingkatAtp, $faseAtp, (int) $versi->id);

                $versi->update([
                    'status' => 'applied',
                    'tingkat' => $tingkatAtp,
                    'fase' => $faseAtp,
                    'total_jp' => $totalJp,
                    'alur' => $alurBaru,
                    'user_id' => (int) $user->id,
                ]);
            });
        } catch (\Throwable $e) {
            Log::warning('Gagal mempromosikan versi ATP: '.$e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $updated.' TP dipulihkan dari versi #'.$versiId.'.',
            'data' => [
                'updated' => $updated,
                'dibersihkan' => $dibersihkan,
                'dilewati' => $susunan['dilewati'],
                'semester_dilewati' => $susunan['semester_dilewati'],
            ],
        ]);
    }

    public function atpRiwayat(Request $request): JsonResponse
    {
        $mapelId = (int) $request->input('mapel_id', 0);

        return $this->jalankan(function () use ($request, $mapelId) {
            $guru = $this->guruTulis($request);

            $rows = AtpVersi::query()
                ->with('user:id,name')
                ->where('teacher_id', $guru->id)
                ->when($mapelId > 0, fn ($q) => $q->where('subject_id', $mapelId))
                ->latest('id')
                ->limit(10)
                ->get(['id', 'subject_id', 'nama', 'status', 'fase', 'tingkat', 'total_jp', 'user_id', 'created_at']);

            return ['data' => $rows];
        });
    }
}
