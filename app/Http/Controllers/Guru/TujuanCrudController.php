<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\BatchSimpanTujuanAction;
use App\Models\CapaianPembelajaran;
use App\Support\TujuanLinter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Tujuan Pembelajaran per guru — port CI4 Controllers/Guru/Tujuan.php.
 *
 * Versi awal port ini memperlakukan `capaian_pembelajaran` sebagai daftar global: setiap
 * guru melihat (dan lewat `destroy` dapat menghapus) TP guru lain, hanya ada store/destroy,
 * dan field Kurikulum Merdeka (kode CP, elemen, tiga ranah, level kognitif, KKTP, status
 * aktif) tidak pernah dibaca. Kini satu guru bekerja di lingkup barisnya sendiri dan
 * seluruh aksi CI4 punya padanannya.
 */
class TujuanCrudController extends TujuanControllerBase
{
    public function store(Request $request): JsonResponse
    {
        if ($request->filled('id_tujuan')) {
            return $this->update($request, (int) $request->input('id_tujuan'));
        }

        $input = $this->validasiTujuan($request);

        // TP buatan guru selalu berstatus draft: persetujuan adalah wewenang
        // admin/panitia (approve), jadi guru tidak dapat menetapkan 'approved'
        // baik lewat form maupun permintaan tersusun.
        if (! $this->penugasan->bebas($request->user())) {
            $input['status'] = 'draft';
        }

        // Validasi KKO vs level kognitif (warning, tidak memblokir).
        // Field rumusan TP di model adalah `deskripsi` (bukan `tujuan`); sebelumnya
        // pengecekan membaca $input['tujuan'] yang tidak pernah ada setelah validate(),
        // sehingga level_warning tidak pernah terisi.
        $levelWarning = $this->peringatanLevel($input);

        return $this->jalankan(function () use ($request, $input, $levelWarning) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);

            $tp = $this->simpan->execute($guru, $input)->load('subject');

            return [
                'message' => 'Berhasil disimpan',
                'data' => $tp,
                'level_warning' => $levelWarning,
                'peringatan' => array_merge($this->peringatanLinter($input), $this->peringatanCp($input, $tp)),
            ];
        });
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $input = $this->validasiTujuan($request);

        // Guru tidak boleh menetapkan/mempertahankan status approved lewat update;
        // permintaan eksplisit 'approved' diturunkan ke draft.
        if (! $this->penugasan->bebas($request->user()) && ($input['status'] ?? null) === 'approved') {
            $input['status'] = 'draft';
        }

        $levelWarning = $this->peringatanLevel($input);

        return $this->jalankan(function () use ($request, $input, $id, $levelWarning) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);

            $tp = $this->simpan->execute($guru, $input, $id)->load('subject');

            return [
                'message' => 'Berhasil diperbarui',
                'data' => $tp,
                'level_warning' => $levelWarning,
                'peringatan' => array_merge($this->peringatanLinter($input), $this->peringatanCp($input, $tp)),
            ];
        });
    }

    public function destroy(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);
        if ($id <= 0 && $request->has('ids')) {
            return $this->bulkDestroy($request);
        }

        return $this->jalankan(function () use ($request, $id) {
            $hasil = $this->hapus->execute($this->guruTulis($request), [$id]);

            return ['message' => $hasil['message'], 'deleted' => $hasil['deleted']];
        });
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $this->validasiIds($request);

        return $this->jalankan(fn () => $this->hapus->execute($this->guruTulis($request), $ids));
    }

    public function toggleStatus(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);
        $statusVal = $request->input('status');
        $aktif = in_array($statusVal, ['aktif', true, 1, '1'], true);

        return $this->jalankan(fn () => $this->status->execute($this->guruTulis($request), [$id], $aktif));
    }

    public function bulkToggleStatus(Request $request): JsonResponse
    {
        $ids = $this->validasiIds($request);
        $statusVal = $request->input('status');
        $aktif = in_array($statusVal, ['aktif', true, 1, '1'], true);

        return $this->jalankan(fn () => $this->status->execute($this->guruTulis($request), $ids, $aktif));
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        // Persetujuan adalah tindakan reviewer, bukan penulis TP: guru tidak boleh
        // menyetujui TP-nya sendiri. Admin/panitia memilih guru lewat id_guru.
        if (! $request->user()?->hasRole(['admin', 'panitia'])) {
            return response()->json([
                'success' => false,
                'status' => false,
                'message' => 'Hanya admin atau panitia yang dapat menyetujui TP.',
            ], 403);
        }

        return $this->jalankan(function () use ($request, $id) {
            $guru = $this->guruTulis($request);
            $tp = CapaianPembelajaran::query()
                ->where('id', $id)
                ->where('teacher_id', $guru->id)
                ->firstOrFail();
            $tp->update([
                'status' => 'approved',
                'disetujui_oleh' => $request->user()?->id,
                'disetujui_at' => now(),
            ]);

            return ['message' => 'TP disetujui.', 'id' => $tp->id];
        });
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        if (! $request->user()?->hasRole(['admin', 'panitia'])) {
            return response()->json([
                'success' => false,
                'status' => false,
                'message' => 'Hanya admin atau panitia yang dapat menolak TP.',
            ], 403);
        }

        return $this->jalankan(function () use ($request, $id) {
            $guru = $this->guruTulis($request);
            $tp = CapaianPembelajaran::query()
                ->where('id', $id)
                ->where('teacher_id', $guru->id)
                ->firstOrFail();
            $tp->update([
                'status' => 'rejected',
                'disetujui_oleh' => null,
                'disetujui_at' => null,
            ]);

            return ['message' => 'TP ditolak.', 'id' => $tp->id];
        });
    }

    public function duplicate(Request $request, ?int $id = null): JsonResponse
    {
        $id = $id ?? (int) ($request->input('id') ?? 0);

        return $this->jalankan(function () use ($request, $id) {
            $baru = $this->duplikasi->execute($this->guruTulis($request), $id);

            return ['message' => 'Berhasil menduplikasi TP', 'id' => $baru->id];
        });
    }

    public function salinSemester(Request $request): JsonResponse
    {
        if (! $request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }
        if (! $request->has('semester_asal') && $request->has('id_smt_source')) {
            $request->merge(['semester_asal' => $request->input('id_smt_source')]);
        }

        $input = $request->validate([
            'mapel_id' => ['required', 'integer'],
            'semester_asal' => ['required', 'integer'],
        ]);

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);
            $this->pastikanMapelDiampu($request, $guru, (int) $input['mapel_id']);

            return $this->salin->execute(
                $guru,
                (int) $input['mapel_id'],
                (int) $input['semester_asal']
            );
        });
    }

    public function batchStore(Request $request): JsonResponse
    {
        // Semua kolom yang dibaca BatchSimpanTujuanAction/AksiTujuan::kolom harus lolos
        // validate(); Laravel membuang kunci yang tidak dideklarasikan di sini, yang
        // dulu membuat academic_semester_id/tingkat/fase baris batch hilang diam-diam
        // dan batch mendarat di periode aktif.
        $input = $request->validate([
            'data' => ['required', 'array'],
            'data.*.mapel_id' => ['required', 'integer'],
            'data.*.cp_id' => ['nullable', 'integer', 'exists:capaian_pembelajaran,id'],
            'data.*.deskripsi' => ['required', 'string'],
            'data.*.tujuan' => ['nullable', 'string'],
            'data.*.academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'data.*.tingkat' => ['nullable', 'integer', 'between:1,99'],
            'data.*.fase' => ['nullable', 'string', 'max:5'],
            'data.*.kode' => ['nullable', 'string', 'max:20'],
            'data.*.kode_cp' => ['nullable', 'string', 'max:30'],
            'data.*.elemen_cp' => ['nullable', 'string', 'max:100'],
            'data.*.level_kognitif' => ['nullable', 'string', 'max:20'],
            'data.*.materi_pokok' => ['nullable', 'string', 'max:255'],
            'data.*.kriteria_ketercapaian' => ['nullable', 'string'],
            'data.*.tp_sikap' => ['nullable', 'string'],
            'data.*.tp_keterampilan' => ['nullable', 'string'],
            'data.*.is_active' => ['nullable', 'boolean'],
            'data.*.status' => ['nullable', 'string', Rule::in(['draft', 'approved', 'rejected'])],
            'skip_duplicates' => ['nullable', 'boolean'],
            'replace' => ['nullable', 'boolean'],
        ]);

        // Guru tidak dapat menetapkan status approved lewat batch — semua baris
        // buatannya dipaksa draft sampai disetujui admin/panitia.
        if (! $this->penugasan->bebas($request->user())) {
            $input['data'] = array_map(function (array $baris): array {
                $baris['status'] = 'draft';

                return $baris;
            }, $input['data']);
        }

        return $this->jalankan(function () use ($request, $input) {
            $guru = $this->guruTulis($request);

            // Satu batch = satu semester: BatchSimpanTujuanAction memakai semester baris
            // pertama untuk seluruh baris, jadi campuran semester akan mendarat di tempat
            // yang salah. Samakan yang kosong dengan semester yang dipilih.
            $semesterIds = collect($input['data'])->pluck('academic_semester_id')->filter()->unique()->values();

            if ($semesterIds->count() > 1) {
                throw new InvalidArgumentException('Satu batch hanya boleh berisi satu semester. Kirim per semester.');
            }

            if ($semesterIds->count() === 1) {
                $semesterId = (int) $semesterIds->first();
                $input['data'] = array_map(function (array $baris) use ($semesterId): array {
                    $baris['academic_semester_id'] = $semesterId;

                    return $baris;
                }, $input['data']);
            }

            foreach ($input['data'] as $baris) {
                $this->pastikanMapelDiampu($request, $guru, (int) ($baris['mapel_id'] ?? 0));
            }

            $hasil = $this->batch->execute(
                $guru,
                $input['data'],
                filter_var($input['skip_duplicates'] ?? true, FILTER_VALIDATE_BOOLEAN),
                filter_var($input['replace'] ?? false, FILTER_VALIDATE_BOOLEAN)
            );

            $hasil['peringatan'] = collect($input['data'])
                ->flatMap(fn (array $baris) => TujuanLinter::periksa(
                    (string) ($baris['deskripsi'] ?? ''),
                    $baris['level_kognitif'] ?? null
                ))
                ->unique()
                ->values()
                ->all();

            return $hasil;
        });
    }
}
