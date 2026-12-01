<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Major;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClassroomController extends Controller
{
    /**
     * Tampilkan daftar rombel / kelas.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Classroom::with('majorRelation')->withCount('students')->latest();

        if ($level = $request->input('level')) {
            $query->where('level', $level);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('major', 'like', "%{$search}%");
            });
        }

        $classrooms = $query->paginate(15)->withQueryString();
        $majors = Major::orderBy('name')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $classrooms,
            ]);
        }

        return view('cbt.admin.master.kelas', compact('classrooms', 'majors', 'search', 'level'));
    }

    /**
     * Simpan data kelas baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'level' => 'required|string|max:10',
            'major_id' => 'nullable|exists:majors,id',
            'name' => 'required|string|max:50|unique:classrooms,name',
        ]);

        $majorName = null;
        if (! empty($validated['major_id'])) {
            $majorName = Major::find($validated['major_id'])?->name;
        }

        $classroom = Classroom::create([
            'level' => $validated['level'],
            'major_id' => $validated['major_id'] ?? null,
            'major' => $majorName,
            'name' => $validated['name'],
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kelas / rombel berhasil ditambahkan.',
                'data' => $classroom,
            ], 201);
        }

        return redirect()->route('cbt.admin.master.kelas.index')->with('success', 'Kelas berhasil disimpan.');
    }

    /**
     * Download template impor Excel (.xlsx) kelas.
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            ['Nama Kelas', 'Level', 'Jurusan'],
            [
                ['X-A', '10', 'TKJ'],
                ['XI-B', '11', 'Multimedia'],
            ],
            'format_import_kelas.xlsx',
            'Template Import Kelas'
        );
    }

    /**
     * Impor massal kelas dari .xlsx/.xls/.csv.
     * Jurusan dicocokkan berdasarkan kode atau nama; nama kelas di-update.
     */
    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'file_kelas' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = app(\App\Services\TabularFileParser::class)->rows($request->file('file_kelas'));
        } catch (\Throwable $e) {
            $pesan = 'Berkas tidak dapat dibaca: '.$e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => $pesan], 422);
            }

            return back()->with('error', $pesan);
        }

        array_shift($rows);
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $cols) {
            $cols = array_values($cols);
            $name = trim((string) ($cols[0] ?? ''));
            $level = trim((string) ($cols[1] ?? ''));
            $jurusan = trim((string) ($cols[2] ?? ''));

            if ($name === '' || $level === '') {
                $skipped++;
                continue;
            }

            $major = null;
            if ($jurusan !== '') {
                $major = Major::where('code', $jurusan)
                    ->orWhere('name', $jurusan)
                    ->orWhere('short_name', $jurusan)
                    ->first();
            }

            Classroom::updateOrCreate(
                ['name' => $name],
                [
                    'level' => $level,
                    'major_id' => $major?->id,
                    'major' => $major?->name,
                ]
            );
            $imported++;
        }

        $pesan = "Berhasil mengimpor {$imported} kelas".($skipped > 0 ? ", {$skipped} baris dilewati" : '').'.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => $imported > 0,
                'success' => $imported > 0,
                'total' => $imported,
                'message' => $pesan,
            ], $imported > 0 ? 200 : 422);
        }

        return redirect()->route('cbt.admin.master.kelas.index')
            ->with($imported > 0 ? 'success' : 'error', $pesan);
    }

    /**
     * Detail kelas.
     */
    public function show(int $id): JsonResponse
    {
        $classroom = Classroom::with(['majorRelation', 'students'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $classroom,
        ]);
    }

    /**
     * Update data kelas.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);

        $validated = $request->validate([
            'level' => 'required|string|max:10',
            'major_id' => 'nullable|exists:majors,id',
            'name' => 'required|string|max:50|unique:classrooms,name,'.$classroom->id,
        ]);

        $majorName = null;
        if (! empty($validated['major_id'])) {
            $majorName = Major::find($validated['major_id'])?->name;
        }

        $classroom->update([
            'level' => $validated['level'],
            'major_id' => $validated['major_id'] ?? null,
            'major' => $majorName,
            'name' => $validated['name'],
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kelas berhasil diperbarui.',
                'data' => $classroom,
            ]);
        }

        return redirect()->route('cbt.admin.master.kelas.index')->with('success', 'Kelas berhasil diperbarui.');
    }

    /**
     * Hapus rombel.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);

        // Siswa sudah lulus/pindah tidak lagi terhitung students(), tetapi baris ledger mereka
        // tetap menunjuk kelas ini; soft delete membuat classroom() di buku nilai jadi null.
        $jumlahNilai = $classroom->nilaiGuru()->count();
        $msg = null;

        if ($classroom->students()->exists()) {
            $msg = 'Kelas tidak dapat dihapus karena masih memuat siswa aktif.';
        } elseif ($jumlahNilai > 0) {
            $msg = "Kelas tidak dapat dihapus karena masih dipakai {$jumlahNilai} baris buku nilai guru.";
        }

        if ($msg !== null) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['classroom' => $msg]);
        }

        $classroom->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Kelas berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.master.kelas.index')->with('success', 'Kelas berhasil dihapus.');
    }

    /**
     * Hapus massal rombel; aturan sama dengan destroy() per baris.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'status' => false,
                'success' => false,
                'message' => 'Tidak ada data kelas yang dipilih.',
            ], 422);
        }

        $deleted = 0;
        $tertahan = 0;
        foreach ($ids as $id) {
            $classroom = Classroom::find($id);
            if (! $classroom) {
                continue;
            }
            if ($classroom->students()->exists() || $classroom->nilaiGuru()->exists()) {
                $tertahan++;

                continue;
            }
            $classroom->delete();
            $deleted++;
        }

        $pesan = "Sebanyak {$deleted} data kelas berhasil dihapus.";
        if ($tertahan > 0) {
            $pesan .= " Sebanyak {$tertahan} kelas dilewati karena masih memiliki siswa aktif atau baris buku nilai guru.";
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => $pesan,
            'total' => $deleted,
            'tertahan' => $tertahan,
        ]);
    }
}
