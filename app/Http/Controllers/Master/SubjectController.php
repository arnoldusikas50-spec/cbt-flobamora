<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    /**
     * Tampilkan daftar mata pelajaran.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = Subject::withCount('questionBanks')->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('short_name', 'like', "%{$search}%");
            });
        }

        $subjects = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $subjects,
            ]);
        }

        return view('cbt.admin.master.mapel', compact('subjects', 'search'));
    }

    /**
     * Simpan mata pelajaran baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:subjects,code',
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
        ]);

        $subject = Subject::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Mata pelajaran berhasil ditambahkan.',
                'data' => $subject,
            ], 201);
        }

        return redirect()->route('cbt.admin.master.mapel.index')->with('success', 'Mata pelajaran berhasil disimpan.');
    }

    /**
     * Download template impor Excel (.xlsx) mata pelajaran.
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            ['Kode Mapel', 'Nama Mata Pelajaran', 'Singkatan'],
            [
                ['MAT', 'Matematika', 'MTK'],
                ['BIN', 'Bahasa Indonesia', 'BIND'],
            ],
            'format_import_mapel.xlsx',
            'Template Import Mapel'
        );
    }

    /**
     * Impor massal mata pelajaran dari .xlsx/.xls/.csv.
     * Kode mapel unik — baris duplikat diperbarui, baris kosong dilewati.
     */
    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'file_mapel' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = app(\App\Services\TabularFileParser::class)->rows($request->file('file_mapel'));
        } catch (\Throwable $e) {
            $pesan = 'Berkas tidak dapat dibaca: '.$e->getMessage();
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => $pesan], 422);
            }

            return back()->with('error', $pesan);
        }

        array_shift($rows); // header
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

            Subject::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'short_name' => trim((string) ($cols[2] ?? '')) ?: null,
                ]
            );
            $imported++;
        }

        $pesan = "Berhasil mengimpor {$imported} mata pelajaran".($skipped > 0 ? ", {$skipped} baris dilewati" : '').'.';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => $imported > 0,
                'success' => $imported > 0,
                'total' => $imported,
                'message' => $pesan,
            ], $imported > 0 ? 200 : 422);
        }

        return redirect()->route('cbt.admin.master.mapel.index')
            ->with($imported > 0 ? 'success' : 'error', $pesan);
    }

    /**
     * Detail mata pelajaran.
     */
    public function show(int $id): JsonResponse
    {
        $subject = Subject::withCount('questionBanks')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $subject,
        ]);
    }

    /**
     * Update data mata pelajaran.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $subject = Subject::findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:subjects,code,'.$subject->id,
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
        ]);

        $subject->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Mata pelajaran berhasil diperbarui.',
                'data' => $subject,
            ]);
        }

        return redirect()->route('cbt.admin.master.mapel.index')->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    /**
     * Hapus mata pelajaran.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $subject = Subject::findOrFail($id);

        // Soft delete tidak memicu FK, jadi baris ledger tetap hidup sambil menunjuk mapel
        // yang sudah dibuang: relasi subject() di buku nilai mengembalikan null.
        $jumlahNilai = $subject->nilaiGuru()->count();
        $msg = null;

        if ($subject->questionBanks()->exists()) {
            $msg = 'Mata pelajaran tidak dapat dihapus karena telah memiliki bank soal aktif.';
        } elseif ($jumlahNilai > 0) {
            $msg = "Mata pelajaran tidak dapat dihapus karena masih dipakai {$jumlahNilai} baris buku nilai guru.";
        }

        if ($msg !== null) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->withErrors(['subject' => $msg]);
        }

        $subject->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Mata pelajaran berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.master.mapel.index')->with('success', 'Mata pelajaran berhasil dihapus.');
    }
}
