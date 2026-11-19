<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Major;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MajorController extends Controller
{
    /**
     * Tampilkan daftar jurusan / program keahlian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Major::withCount('classrooms')->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('short_name', 'like', "%{$search}%");
            });
        }

        $majors = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $majors,
            ]);
        }

        return view('cbt.admin.master.jurusan', compact('majors', 'search'));
    }

    /**
     * Simpan data jurusan baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:majors,code',
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $major = Major::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jurusan berhasil ditambahkan.',
                'data' => $major,
            ], 201);
        }

        return redirect()->route('cbt.admin.master.jurusan.index')->with('success', 'Jurusan berhasil ditambahkan.');
    }

    /**
     * Detail jurusan.
     */
    public function show(int $id): JsonResponse
    {
        $major = Major::with('classrooms')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $major,
        ]);
    }

    /**
     * Update data jurusan.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $major = Major::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:majors,code,'.$major->id,
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $major->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jurusan berhasil diperbarui.',
                'data' => $major,
            ]);
        }

        return redirect()->route('cbt.admin.master.jurusan.index')->with('success', 'Jurusan berhasil diperbarui.');
    }

    /**
     * Hapus jurusan.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $major = Major::findOrFail($id);

        if ($major->classrooms()->exists()) {
            $msg = 'Jurusan tidak dapat dihapus karena masih digunakan oleh kelas/rombel aktif.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['major' => $msg]);
        }

        $major->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Jurusan berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.master.jurusan.index')->with('success', 'Jurusan berhasil dihapus.');
    }
}
