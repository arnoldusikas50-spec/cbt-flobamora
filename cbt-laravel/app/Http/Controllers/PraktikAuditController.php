<?php

namespace App\Http\Controllers;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Services\PraktikAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pembaca audit trail nilai praktik (CI4 Cbtpraktik::getAuditTrail /
 * getAuditTrailPraktik / getAnomalousChanges).
 *
 * CI4 membuka ketiga metode itu hanya dengan isLoggedIn() — guru mana pun yang sedang
 * login bisa membaca riwayat nilai praktik guru lain cukup dengan menebak id. Di sini
 * tiap jalur baca lewat gerbang pengelolaan yang sama dengan layar penilaian.
 */
class PraktikAuditController extends Controller
{
    public function __construct(protected PraktikAuditService $audit) {}

    /**
     * Padanan getAuditTrailPraktik + getStatistikPerAssessor: seluruh perubahan nilai pada
     * satu ujian praktik. Layar `?view=html` menampilkan anomali sekaligus, endpoint JSON
     * mengirim ketiga bagian itu dalam satu balasan.
     */
    public function index(Request $request, int $id): JsonResponse|View
    {
        $praktik = $this->praktikBerwenang($request, $id);

        $terfilter = $request->validate([
            'tipe_aksi' => ['sometimes', 'nullable', 'in:'.implode(',', PraktikAuditService::TIPE_AKSI)],
            'limit' => ['sometimes', 'integer', 'between:1,'.PraktikAuditService::MAX_LIMIT],
        ]);

        $tipeAksi = $terfilter['tipe_aksi'] ?? null;
        $limit = (int) ($terfilter['limit'] ?? 100);

        $data = [
            'audit' => $this->audit->trailPerPraktik($id, $tipeAksi, $limit),
            'statistik_assessor' => $this->audit->statistikPerAssessor($id),
            'anomali' => $this->audit->anomali($id),
            'ambang_anomali' => PraktikAuditService::AMBANG_ANOMALI,
        ];

        if ($request->input('view') === 'html' || $request->header('X-Requested-View') === 'html') {
            return view('cbt.praktik.audit', ['praktik' => $praktik] + $data + [
                'tipeAksi' => $tipeAksi,
                'limit' => $limit,
            ]);
        }

        return response()->json(['success' => true] + $data);
    }

    /** Padanan getAnomalousChanges: perubahan nilai dengan selisih di atas ambang. */
    public function anomali(Request $request, int $id): JsonResponse
    {
        $this->praktikBerwenang($request, $id);

        $anomalies = $this->audit->anomali($id);

        return response()->json([
            'success' => true,
            'ambang_anomali' => PraktikAuditService::AMBANG_ANOMALI,
            'anomali' => $anomalies,
            'count' => count($anomalies),
        ]);
    }

    /**
     * Padanan getAuditTrail + getRiwayatPerSiswa untuk satu lembar hasil. CI4 mengirim
     * baris mentah dan salinan yang sudah dibentuk; keduanya baris yang sama, jadi di sini
     * hanya riwayat siap pakai yang dikirim.
     */
    public function hasilAudit(Request $request, int $hasilId): JsonResponse
    {
        $hasil = PraktikHasil::with('praktik')->findOrFail($hasilId);

        abort_unless(
            $hasil->praktik?->bolehDikelola($request->user()) ?? false,
            403,
            'Anda tidak diizinkan mengelola ujian praktik ini.'
        );

        $riwayat = $this->audit->riwayatPerHasil($hasilId);

        return response()->json([
            'success' => true,
            'data' => [
                'hasil_id' => (int) $hasil->id,
                'nama_siswa' => $hasil->siswa?->name,
                'nilai_akhir' => $hasil->nilai_akhir === null ? null : (float) $hasil->nilai_akhir,
                'riwayat' => $riwayat,
                'anomali' => collect($riwayat)
                    ->filter(fn (array $r) => $r['selisih'] !== null && abs($r['selisih']) > PraktikAuditService::AMBANG_ANOMALI)
                    ->count(),
            ],
        ]);
    }

    private function praktikBerwenang(Request $request, int $praktikId): Praktik
    {
        $praktik = Praktik::with(['mapel', 'kelas'])->findOrFail($praktikId);

        abort_unless(
            $praktik->bolehDikelola($request->user()),
            403,
            'Anda tidak diizinkan mengelola ujian praktik ini.'
        );

        return $praktik;
    }
}
