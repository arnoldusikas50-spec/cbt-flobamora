<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamSessionController extends Controller
{
    /**
     * Daftar sesi ujian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $sessions = ExamSession::withCount('studentAllocations')
            ->orderBy('start_time')
            ->orderBy('code')
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $sessions,
            ]);
        }

        return view('cbt.admin.exam.sesi', compact('sessions'));
    }

    /**
     * Simpan sesi ujian baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:exam_sessions,code',
            'name' => 'required|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ], [
            'code.unique' => 'Kode sesi sudah digunakan.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
            'end_time.after' => 'Jam selesai harus lebih lambat dari jam mulai.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);

        $session = ExamSession::create($validated);
        $this->selaraskanWaktuJadwal();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi ujian berhasil ditambahkan.',
                'data' => $session,
            ], 201);
        }

        return redirect()->route('cbt.admin.exam.sesi.index')->with('success', 'Sesi ujian berhasil disimpan.');
    }

    /**
     * Perbarui sesi ujian.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $session = ExamSession::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:exam_sessions,code,'.$session->id,
            'name' => 'required|string|max:100',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ], [
            'code.unique' => 'Kode sesi sudah digunakan.',
            'start_time.date_format' => 'Format jam mulai harus JJ:MM.',
            'end_time.date_format' => 'Format jam selesai harus JJ:MM.',
            'end_time.after' => 'Jam selesai harus lebih lambat dari jam mulai.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);

        $session->update($validated);
        $this->selaraskanWaktuJadwal();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi ujian berhasil diperbarui.',
                'data' => $session,
            ]);
        }

        return redirect()->route('cbt.admin.exam.sesi.index')->with('success', 'Sesi ujian berhasil diperbarui.');
    }

    /**
     * Hapus sesi ujian.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $session = ExamSession::findOrFail($id);

        if ($session->studentAllocations()->exists()) {
            $msg = 'Sesi ujian tidak dapat dihapus karena masih memuat alokasi peserta.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['session' => $msg]);
        }

        $session->delete();
        $this->selaraskanWaktuJadwal();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sesi ujian berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.exam.sesi.index')->with('success', 'Sesi ujian berhasil dihapus.');
    }

    /**
     * Jam jadwal selalu mengikuti Pengaturan Sesi: tanggal tetap, bagian jam
     * ditulis ulang ke rentang sesi terawal–terakhir. Dipanggil setiap kali
     * konfigurasi sesi berubah agar jadwal tidak menyimpan jam basi.
     */
    private function selaraskanWaktuJadwal(): void
    {
        $rentang = ExamSession::rentangWaktu();

        ExamSchedule::query()
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->chunkById(100, function ($schedules) use ($rentang) {
                foreach ($schedules as $jadwal) {
                    $mulai   = $jadwal->start_time->toDateString().' '.$rentang['mulai'];
                    $selesai = $jadwal->end_time->toDateString().' '.$rentang['selesai'];

                    if (! Carbon::parse($selesai)->gt(Carbon::parse($mulai))) {
                        continue;
                    }

                    $jadwal->start_time = $mulai;
                    $jadwal->end_time = $selesai;
                    $jadwal->save();
                }
            });
    }
}
