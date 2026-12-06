<?php

namespace App\Http\Controllers\Guru;

use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Persetujuan & status TP — dipisah dari TujuanCrudController karena ini
 * wewenang reviewer (admin/panitia untuk approve/reject), bukan penulis TP.
 */
class TujuanApprovalController extends TujuanControllerBase
{
    public function approve(Request $request, int $id): JsonResponse
    {
        // Persetujuan adalah tindakan reviewer, bukan penulis TP: guru tidak boleh
        // menyetujui TP-nya sendiri. Admin/panitia memilih guru lewat id_guru.
        if (! $this->kebijakan->menyetujui($request->user())) {
            return response()->json([
                'success' => false,
                'status' => false,
                'message' => 'Hanya admin atau panitia yang dapat menyetujui TP.',
            ], 403);
        }

        return $this->jalankan(function () use ($request, $id) {
            $guru = $this->guruTulis($request);
            $tp = CapaianPembelajaran::query()
                ->where('id', $id)
                ->where('teacher_id', $guru->id)
                ->firstOrFail();
            $tp->update([
                'status' => 'approved',
                'disetujui_oleh' => $request->user()?->id,
                'disetujui_at' => now(),
            ]);

            // Snapshot konten yang disetujui sebagai versi baru (fase 5).
            // Model view menulis ke tabel fisik; snapshot butuh model TP.
            $tpModel = TujuanPembelajaran::query()->tp()->find($tp->id);
            if ($tpModel !== null) {
                $this->versi->snapshot($tpModel->fresh(), 'approve', $request->user());
            }

            return ['message' => 'TP disetujui.', 'id' => $tp->id];
        });
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        if (! $this->kebijakan->menyetujui($request->user())) {
            return response()->json([
                'success' => false,
                'status' => false,
                'message' => 'Hanya admin atau panitia yang dapat menolak TP.',
            ], 403);
        }

        return $this->jalankan(function () use ($request, $id) {
            $guru = $this->guruTulis($request);
            $tp = CapaianPembelajaran::query()
                ->where('id', $id)
                ->where('teacher_id', $guru->id)
                ->firstOrFail();
            $tp->update([
                'status' => 'rejected',
                'disetujui_oleh' => null,
                'disetujui_at' => null,
            ]);

            return ['message' => 'TP ditolak.', 'id' => $tp->id];
        });
    }

    public function toggleStatus(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);
        $statusVal = $request->input('status');
        $aktif = in_array($statusVal, ['aktif', true, 1, '1'], true);

        return $this->jalankan(fn () => $this->status->execute($this->guruTulis($request), [$id], $aktif));
    }

    public function bulkToggleStatus(Request $request): JsonResponse
    {
        $ids = $this->validasiIds($request);
        $statusVal = $request->input('status');
        $aktif = in_array($statusVal, ['aktif', true, 1, '1'], true);

        return $this->jalankan(fn () => $this->status->execute($this->guruTulis($request), $ids, $aktif));
    }
}
