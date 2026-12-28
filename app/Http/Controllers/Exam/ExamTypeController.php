<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExamTypeController extends Controller
{
    /**
     * Daftar jenis ujian (STS, SAS, USBK, dll).
     */
    public function index(Request $request): View|JsonResponse
    {
        $types = ExamType::withCount('schedules')
            ->get()
            ->sortBy(function (ExamType $type) {
                $orderMap = array_flip(ExamType::LOCKED_CODES);
                $code = strtoupper((string) $type->code);

                return [
                    array_key_exists($code, $orderMap) ? 0 : 1,
                    $orderMap[$code] ?? 999,
                    strtolower((string) $type->name),
                ];
            })
            ->values();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $types->map(fn (ExamType $t) => array_merge($t->toArray(), [
                    'is_locked' => $t->isLocked(),
                    'frekuensi' => $t->frekuensiTahunan(),
                ])),
            ]);
        }

        return view('cbt.admin.exam.jenis', compact('types'));
    }

    /**
     * Simpan jenis ujian baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:exam_types,code',
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $type = ExamType::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jenis ujian berhasil ditambahkan.',
                'data' => $type,
            ], 201);
        }

        return redirect()->route('cbt.admin.exam.jenis.index')->with('success', 'Jenis ujian berhasil disimpan.');
    }

    /**
     * Perbarui jenis ujian.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $type = ExamType::findOrFail($id);

        if ($type->isLocked()) {
            $msg = 'Jenis ujian standar sistem ('.$type->code.') dikunci dan tidak dapat diubah.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['exam_type' => $msg]);
        }

        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:exam_types,code,'.$type->id,
            'name' => 'required|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $type->update([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jenis ujian berhasil diperbarui.',
                'data' => $type,
            ]);
        }

        return redirect()->route('cbt.admin.exam.jenis.index')->with('success', 'Jenis ujian berhasil diperbarui.');
    }

    /**
     * Hapus jenis ujian.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $type = ExamType::findOrFail($id);

        if ($type->isLocked()) {
            $msg = 'Jenis ujian standar sistem ('.$type->code.') dikunci dan tidak dapat dihapus.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['exam_type' => $msg]);
        }

        if ($type->schedules()->exists()) {
            $msg = 'Jenis ujian tidak dapat dihapus karena telah digunakan pada jadwal ujian aktif.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['exam_type' => $msg]);
        }

        $type->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jenis ujian berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.exam.jenis.index')->with('success', 'Jenis ujian berhasil dihapus.');
    }
}
