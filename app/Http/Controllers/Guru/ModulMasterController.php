<?php

namespace App\Http\Controllers\Guru;

use App\Exports\AnalisisCpDocx;
use App\Http\Controllers\Controller;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\Referensi;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pengelolaan data master pendukung Modul Ajar (referensi pustaka, konteks lokal sekolah)
 * serta rekap status pengesahan tanda tangan basah lintas guru.
 */
class ModulMasterController extends Controller
{
    public function index(Request $request)
    {
        $sekolah = School::first();
        $referensi = Referensi::with('subject:id,name')
            ->orderByDesc('diverifikasi')
            ->orderByDesc('id')
            ->get();
        $subjects = Subject::orderBy('name')->get(['id', 'name', 'kktp']);

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json([
                'sekolah' => $sekolah,
                'referensi' => $referensi,
                'subjects' => $subjects,
            ]);
        }

        return view('guru.modul_ajar.master', compact('sekolah', 'referensi', 'subjects'));
    }

    public function updateSekolah(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole(['admin', 'panitia']), 403);

        $data = $request->validate([
            'jenjang' => 'required|in:SD,SMP,SMA,SMK',
            'kota_tanda_tangan' => 'nullable|string|max:100',
            'potensi_lokal' => 'nullable|string|max:5000',
            'lingkungan_belajar' => 'nullable|string|max:5000',
            'menit_per_jp' => 'required|integer|min:25|max:60',
            'maks_jp_per_pertemuan' => 'required|integer|min:1|max:8',
        ]);

        $sekolah = School::firstOrFail();
        $sekolah->update($data);

        return response()->json(['ok' => true, 'sekolah' => $sekolah]);
    }

    public function storeReferensi(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => 'nullable|exists:subjects,id',
            'jenis' => 'required|in:regulasi,buku,panduan,data',
            'sitasi' => 'required|string|max:2000',
        ]);

        $diverifikasi = $request->user()->hasRole(['admin', 'panitia']);
        $ref = Referensi::create($data + ['diverifikasi' => $diverifikasi]);

        return response()->json(['ok' => true, 'referensi' => $ref->load('subject:id,name')], 201);
    }

    public function verifyReferensi(Request $request, Referensi $referensi): JsonResponse
    {
        abort_unless($request->user()->hasRole(['admin', 'panitia']), 403);
        $referensi->update(['diverifikasi' => ! $referensi->diverifikasi]);

        return response()->json(['ok' => true, 'diverifikasi' => $referensi->diverifikasi]);
    }

    public function rekapPengesahan(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole(['admin', 'panitia']), 403);

        $rows = ModulAjar::query()
            ->with(['teacher:id,name', 'subject:id,name'])
            ->select(['id', 'teacher_id', 'subject_id', 'judul', 'kode_dokumen', 'versi', 'status', 'finalized_at', 'updated_at'])
            ->orderByDesc('updated_at')
            ->get();

        $ringkasan = [
            'total' => $rows->count(),
            'draft' => $rows->where('status', 'draft')->count(),
            'review' => $rows->where('status', 'review')->count(),
            'final' => $rows->where('status', 'final')->count(),
            'menunggu_ttd' => $rows->where('status', 'dicetak')->count(),
            'disahkan' => $rows->where('status', 'disahkan')->count(),
        ];

        return response()->json([
            'ringkasan' => $ringkasan,
            'daftar' => $rows,
        ]);
    }

    public function exportAnalisisCpDocx(Request $request, AnalisisCpDocx $exporter)
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'academic_semester_id' => 'nullable|integer',
        ]);

        $user = $request->user();
        if ($user->hasRole(['admin', 'panitia'])) {
            $teacher = ! empty($data['teacher_id'])
                ? Teacher::findOrFail((int) $data['teacher_id'])
                : Teacher::where('user_id', $user->id)->first();
        } else {
            $teacher = Teacher::where('user_id', $user->id)->firstOrFail();
        }

        $subject = Subject::findOrFail((int) $data['subject_id']);
        $path = $exporter->build($teacher, $subject, (int) ($data['academic_semester_id'] ?? 0));

        return response()->download($path, basename($path))->deleteFileAfterSend(true);
    }
}
