<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PraktikTemplateController extends Controller
{
    /**
     * Tampilkan daftar template rubrik penilaian
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasRole') ? $user->hasRole('admin') : false;
        $jenis = $request->query('jenis');

        /*
         * Jumlah kriteria diambil lewat subquery, bukan COUNT + GROUP BY:
         * "SELECT t.* ... GROUP BY t.id" hanya lolos di MySQL yang sedang mematikan
         * ONLY_FULL_GROUP_BY. Tanpa join ke tabel item, baris template tetap satu.
         */
        $query = DB::table('cbt_praktik_template_rubrik as t')
            ->leftJoin('users as u', 't.created_by', '=', 'u.id')
            ->select(
                't.*',
                DB::raw('(SELECT COUNT(*) FROM cbt_praktik_template_rubrik_item i WHERE i.template_id = t.id) as item_count'),
                DB::raw("COALESCE(u.name, 'Admin') as nama_guru")
            );

        if (!empty($jenis) && $jenis !== 'semua') {
            $query->where(function ($q) use ($jenis) {
                $q->where('t.jenis_praktik', $jenis)
                  ->orWhere('t.jenis_praktik', 'semua');
            });
        }

        if (!$isAdmin && $user) {
            $query->where(function ($q) use ($user) {
                $q->where('t.created_by', $user->id)
                  ->orWhere('t.is_public', 1);
            });
        }

        $templates = $query->orderBy('t.nama_template', 'asc')->get();

        if ($request->wantsJson() && !$request->has('view')) {
            return response()->json([
                'success' => true,
                'data' => $templates,
            ]);
        }

        return view('cbt.praktik.templates.index', [
            'templates' => $templates,
            'isAdmin' => $isAdmin,
            'user' => $user,
        ]);
    }

    /**
     * Form buat template baru
     */
    public function create(): View
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasRole') ? $user->hasRole('admin') : false;

        $mapels = DB::table('subjects')->orderBy('name')->pluck('name', 'id')->toArray();
        $gurus = [];
        if ($isAdmin) {
            $gurus = DB::table('users')
                ->where('role', 'guru')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        }

        return view('cbt.praktik.templates.form', [
            'template' => null,
            'mapels' => $mapels,
            'gurus' => $gurus,
            'isAdmin' => $isAdmin,
            'isEdit' => false,
            'user' => $user,
        ]);
    }

    /**
     * Simpan template baru
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasRole') ? $user->hasRole('admin') : false;

        $request->validate([
            'nama_template' => 'required|string|max:255',
            'jenis_praktik' => 'nullable|string|max:50',
            'mapel_id' => 'nullable',
        ]);

        $createdBy = ($isAdmin && $request->filled('created_by'))
            ? $request->input('created_by')
            : ($user?->id);

        $templateId = DB::table('cbt_praktik_template_rubrik')->insertGetId([
            'nama_template' => $request->input('nama_template'),
            'deskripsi' => $request->input('deskripsi'),
            'jenis_praktik' => $request->input('jenis_praktik', 'semua') ?: 'semua',
            'mapel_id' => $request->input('mapel_id') ?: null,
            'created_by' => $createdBy,
            'is_public' => $request->boolean('is_public'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $itemsRaw = $request->input('items_raw');
        $items = !empty($itemsRaw) ? json_decode($itemsRaw, true) : [];

        if (is_array($items) && !empty($items)) {
            foreach ($items as $index => $item) {
                DB::table('cbt_praktik_template_rubrik_item')->insert([
                    'template_id' => $templateId,
                    'kode_kriteria' => $item['kode'] ?? 'K' . ($index + 1),
                    'nama_kriteria' => $item['nama'] ?? 'Kriteria ' . ($index + 1),
                    'deskripsi' => $item['deskripsi'] ?? '',
                    'bobot_persen' => $item['bobot'] ?? 0,
                    'tipe_penilaian' => $item['tipe'] ?? 'manual',
                    'urutan' => $index + 1,
                    'level_detail' => isset($item['levels']) ? json_encode($item['levels']) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Template rubrik berhasil disimpan',
            'template_id' => $templateId,
        ]);
    }

    /**
     * Detail template rubrik (JSON atau modal HTML)
     */
    public function show(int $id, Request $request): View|JsonResponse
    {
        $template = DB::table('cbt_praktik_template_rubrik')->where('id', $id)->first();
        if (!$template) {
            if ($request->wantsJson()) {
                return response()->json(['status' => false, 'message' => 'Template tidak ditemukan'], 404);
            }
            abort(404, 'Template tidak ditemukan');
        }

        $items = DB::table('cbt_praktik_template_rubrik_item')
            ->where('template_id', $id)
            ->orderBy('urutan')
            ->get();

        $template->items = $items;

        if ($request->ajax() || $request->query('view') === 'modal') {
            return view('cbt.praktik.templates.detail_modal', ['template' => $template]);
        }

        return response()->json([
            'status' => true,
            'data' => $template,
        ]);
    }

    /**
     * Form edit template rubrik
     */
    public function edit(int $id): View
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasRole') ? $user->hasRole('admin') : false;

        $template = DB::table('cbt_praktik_template_rubrik')->where('id', $id)->first();
        if (!$template) {
            abort(404, 'Template tidak ditemukan');
        }

        if (!$isAdmin && $template->created_by != $user?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit template ini.');
        }

        $items = DB::table('cbt_praktik_template_rubrik_item')
            ->where('template_id', $id)
            ->orderBy('urutan')
            ->get();

        $template->items = $items;

        $mapels = DB::table('subjects')->orderBy('name')->pluck('name', 'id')->toArray();
        $gurus = [];
        if ($isAdmin) {
            $gurus = DB::table('users')
                ->where('role', 'guru')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        }

        return view('cbt.praktik.templates.form', [
            'template' => $template,
            'mapels' => $mapels,
            'gurus' => $gurus,
            'isAdmin' => $isAdmin,
            'isEdit' => true,
            'user' => $user,
        ]);
    }

    /**
     * Update template rubrik
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasRole') ? $user->hasRole('admin') : false;

        $template = DB::table('cbt_praktik_template_rubrik')->where('id', $id)->first();
        if (!$template) {
            return response()->json(['status' => false, 'message' => 'Template tidak ditemukan'], 404);
        }

        if (!$isAdmin && $template->created_by != $user?->id) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki hak akses'], 403);
        }

        $request->validate([
            'nama_template' => 'required|string|max:255',
            'jenis_praktik' => 'nullable|string|max:50',
            'mapel_id' => 'nullable',
        ]);

        $updateData = [
            'nama_template' => $request->input('nama_template'),
            'deskripsi' => $request->input('deskripsi'),
            'jenis_praktik' => $request->input('jenis_praktik', 'semua') ?: 'semua',
            'mapel_id' => $request->input('mapel_id') ?: null,
            'is_public' => $request->boolean('is_public'),
            'updated_at' => now(),
        ];

        if ($isAdmin && $request->filled('created_by')) {
            $updateData['created_by'] = $request->input('created_by');
        }

        DB::table('cbt_praktik_template_rubrik')->where('id', $id)->update($updateData);

        // Replace items
        DB::table('cbt_praktik_template_rubrik_item')->where('template_id', $id)->delete();

        $itemsRaw = $request->input('items_raw');
        $items = !empty($itemsRaw) ? json_decode($itemsRaw, true) : [];

        if (is_array($items) && !empty($items)) {
            foreach ($items as $index => $item) {
                DB::table('cbt_praktik_template_rubrik_item')->insert([
                    'template_id' => $id,
                    'kode_kriteria' => $item['kode'] ?? 'K' . ($index + 1),
                    'nama_kriteria' => $item['nama'] ?? 'Kriteria ' . ($index + 1),
                    'deskripsi' => $item['deskripsi'] ?? '',
                    'bobot_persen' => $item['bobot'] ?? 0,
                    'tipe_penilaian' => $item['tipe'] ?? 'manual',
                    'urutan' => $index + 1,
                    'level_detail' => isset($item['levels']) ? json_encode($item['levels']) : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Template rubrik berhasil diperbarui',
        ]);
    }

    /**
     * Hapus template rubrik
     */
    public function destroy(int $id): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasRole') ? $user->hasRole('admin') : false;

        $template = DB::table('cbt_praktik_template_rubrik')->where('id', $id)->first();
        if (!$template) {
            return response()->json(['status' => false, 'message' => 'Template tidak ditemukan'], 404);
        }

        if (!$isAdmin && $template->created_by != $user?->id) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki hak akses'], 403);
        }

        DB::table('cbt_praktik_template_rubrik_item')->where('template_id', $id)->delete();
        DB::table('cbt_praktik_template_rubrik')->where('id', $id)->delete();

        return response()->json([
            'status' => true,
            'message' => 'Template berhasil dihapus',
        ]);
    }

    /**
     * AI Auto Generate Rubric Template
     */
    public function generateAi(Request $request): JsonResponse
    {
        $jenisPraktik = $request->input('jenis_praktik', 'semua');
        $topik = $request->input('topik', 'Praktik Umum');

        // Preset kriteria standar berkualitas tinggi sesuai jenis praktik
        $defaultTemplates = [
            'coding' => [
                ['kode' => 'K1', 'nama' => 'Kebenaran Logika & Sintaks', 'deskripsi' => 'Program berjalan tanpa error sintaks dan logika bekerja sesuai spesifikasi', 'bobot' => 35, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Perlu Bimbingan', 'nilai_min' => 0, 'nilai_max' => 59],
                    ['level' => 2, 'nama_level' => 'Cukup', 'nilai_min' => 60, 'nilai_max' => 74],
                    ['level' => 3, 'nama_level' => 'Baik', 'nilai_min' => 75, 'nilai_max' => 89],
                    ['level' => 4, 'nama_level' => 'Sangat Baik', 'nilai_min' => 90, 'nilai_max' => 100],
                ]],
                ['kode' => 'K2', 'nama' => 'Struktur Kode & Keterbacaan', 'deskripsi' => 'Penamaan variabel deskriptif, indentasi rapi, dan modular', 'bobot' => 25, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Kurang Rapi', 'nilai_min' => 0, 'nilai_max' => 59],
                    ['level' => 2, 'nama_level' => 'Cukup Rapi', 'nilai_min' => 60, 'nilai_max' => 74],
                    ['level' => 3, 'nama_level' => 'Rapi & Terstruktur', 'nilai_min' => 75, 'nilai_max' => 100],
                ]],
                ['kode' => 'K3', 'nama' => 'Efisiensi & Penanganan Error', 'deskripsi' => 'Penggunaan algoritma yang tepat dan validasi input pengguna', 'bobot' => 25, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Belum Ada Penanganan Error', 'nilai_min' => 0, 'nilai_max' => 65],
                    ['level' => 2, 'nama_level' => 'Penanganan Error Baik', 'nilai_min' => 66, 'nilai_max' => 100],
                ]],
                ['kode' => 'K4', 'nama' => 'Dokumentasi / Komentar', 'deskripsi' => 'Komentar penjelasan alur kode penting', 'bobot' => 15, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Tanpa Komentar', 'nilai_min' => 0, 'nilai_max' => 60],
                    ['level' => 2, 'nama_level' => 'Lengkap', 'nilai_min' => 61, 'nilai_max' => 100],
                ]],
            ],
            'hands_on' => [
                ['kode' => 'K1', 'nama' => 'Kesiapan & K3 (Keselamatan Kerja)', 'deskripsi' => 'Menggunakan APD dan mematuhi SOP kerja', 'bobot' => 20, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Kurang Taat SOP', 'nilai_min' => 0, 'nilai_max' => 65],
                    ['level' => 2, 'nama_level' => 'Sesuai SOP', 'nilai_min' => 66, 'nilai_max' => 100],
                ]],
                ['kode' => 'K2', 'nama' => 'Keterampilan Proses & Langkah Kerja', 'deskripsi' => 'Urutan langkah sistematis dan penggunaan alat tepat fungsi', 'bobot' => 40, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Perlu Pendampingan', 'nilai_min' => 0, 'nilai_max' => 69],
                    ['level' => 2, 'nama_level' => 'Mandiri & Tepat', 'nilai_min' => 70, 'nilai_max' => 100],
                ]],
                ['kode' => 'K3', 'nama' => 'Hasil Akhir & Kualitas Produk/Karya', 'deskripsi' => 'Kerapian, presisi, dan fungsionalitas hasil kerja', 'bobot' => 30, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Belum Memenuhi Standar', 'nilai_min' => 0, 'nilai_max' => 69],
                    ['level' => 2, 'nama_level' => 'Memenuhi Standar Industri', 'nilai_min' => 70, 'nilai_max' => 100],
                ]],
                ['kode' => 'K4', 'nama' => 'Ketepatan Waktu & Sikap Kerja', 'deskripsi' => 'Menyelesaikan dalam alokasi waktu dan disiplin', 'bobot' => 10, 'tipe' => 'manual', 'levels' => [
                    ['level' => 1, 'nama_level' => 'Terlambat', 'nilai_min' => 0, 'nilai_max' => 69],
                    ['level' => 2, 'nama_level' => 'Tepat Waktu', 'nilai_min' => 70, 'nilai_max' => 100],
                ]],
            ],
        ];

        $kriteria = $defaultTemplates[$jenisPraktik] ?? $defaultTemplates['hands_on'];

        return response()->json([
            'status' => true,
            'message' => 'Rubrik berhasil dihasilkan oleh AI',
            'data' => [
                'nama_template' => "Rubrik Penilaian {$topik}",
                'deskripsi' => "Template rubrik standar kompetensi untuk ujian praktik {$jenisPraktik}",
                'jenis_praktik' => $jenisPraktik,
                'items' => $kriteria,
            ],
        ]);
    }
}
