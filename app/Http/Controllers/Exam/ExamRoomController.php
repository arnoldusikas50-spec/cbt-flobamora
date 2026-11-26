<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamRoom;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamRoomController extends Controller
{
    /**
     * Daftar ruang ujian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $rooms = ExamRoom::withCount('studentAllocations')
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $rooms,
            ]);
        }

        return view('cbt.admin.exam.ruang', compact('rooms'));
    }

    /**
     * Simpan ruang ujian baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:exam_rooms,code',
            'name' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1',
        ], [
            'code.unique' => 'Kode ruang sudah digunakan.',
            'capacity.min' => 'Kapasitas ruang minimal 1 peserta.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);

        $room = ExamRoom::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ruang ujian berhasil ditambahkan.',
                'data' => $room,
            ], 201);
        }

        return redirect()->route('cbt.admin.exam.ruang.index')->with('success', 'Ruang ujian berhasil disimpan.');
    }

    /**
     * Perbarui ruang ujian.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $room = ExamRoom::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:exam_rooms,code,'.$room->id,
            'name' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1',
        ], [
            'code.unique' => 'Kode ruang sudah digunakan.',
            'capacity.min' => 'Kapasitas ruang minimal 1 peserta.',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['name'] = trim($validated['name']);

        $room->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ruang ujian berhasil diperbarui.',
                'data' => $room,
            ]);
        }

        return redirect()->route('cbt.admin.exam.ruang.index')->with('success', 'Ruang ujian berhasil diperbarui.');
    }

    /**
     * Hapus ruang ujian.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $room = ExamRoom::findOrFail($id);

        if ($room->studentAllocations()->exists()) {
            $msg = 'Ruang ujian tidak dapat dihapus karena masih memuat alokasi peserta ujian.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['room' => $msg]);
        }

        $room->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Ruang ujian berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.exam.ruang.index')->with('success', 'Ruang ujian berhasil dihapus.');
    }
}
