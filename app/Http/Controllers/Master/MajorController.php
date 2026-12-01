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
     * Download template impor Excel (.xlsx) jurusan.
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            ['Kode Jurusan', 'Nama Jurusan', 'Singkatan', 'Deskripsi'],
            [
                ['TKJ', 'Teknik Komputer dan Jaringan', 'TKJ', 'Program keahlian TKJ'],
                ['MM', 'Multimedia', 'MM', 'Program keahlian Multimedia'],
            ],
            'format_import_jurusan.xlsx',
            'Template Import Jurusan'
        );
    }

    /**
     * Impor massal jurusan dari .xlsx/.xls/.csv — updateOrCreate per kode.
     */
    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'file_jurusan' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = app(\App\Services\TabularFileParser::class)->rows($request->file('file_jurusan'));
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
            $code = trim((string) ($cols[0] ?? ''));
            $name = trim((string) ($cols[1] ?? ''));

            if ($code === '' || $name === '') {
                $skipped++;
                continue;
            }

            Major::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'short_name' => trim((string) ($cols[2] ?? '')) ?: null,
                    'description' => trim((string) ($cols[3] ?? '')) ?: null,
                ]
            );
            $imported++;
        }

        $pesan = "Berhasil mengimpor {$imported} jurusan".($skipped > 0 ? ", {$skipped} baris dilewati" : '').'.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => $imported > 0,
                'success' => $imported > 0,
                'total' => $imported,
                'message' => $pesan,
            ], $imported > 0 ? 200 : 422);
        }

        return redirect()->route('cbt.admin.master.jurusan.index')
            ->with($imported > 0 ? 'success' : 'error', $pesan);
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
