<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Tujuan\BatchSimpanTujuanAction;
use App\Actions\Tujuan\DuplikasiTujuanAction;
use App\Actions\Tujuan\GenerasiAlutDariTpAction;
use App\Actions\Tujuan\GenerasiKktpAction;
use App\Actions\Tujuan\GenerasiTpDariCpAction;
use App\Actions\Tujuan\HapusTujuanAction;
use App\Actions\Tujuan\ImporTujuanCsvAction;
use App\Actions\Tujuan\SalinTujuanAction;
use App\Actions\Tujuan\SimpanTujuanAction;
use App\Actions\Tujuan\StatusTujuanAction;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use App\Services\CakupanCpService;
use App\Services\PenugasanGuruService;
use App\Services\TujuanGuruService;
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
 *
 * Berisi infrastruktur HTTP bersama: guru terpilih, validasi, filter, dan helper
 * respons. Helper penyusunan ATP/ALUR ada di Concerns\AtpAlurHelpers.
 */
class TujuanControllerBase extends Controller
{
    protected const TINGKAT = ['7', '8', '9', '10', '11', '12', '13'];

    protected const TINGKAT_SMA = ['10', '11', '12'];

    protected const TINGKAT_SMP = ['7', '8', '9'];

    public function __construct(
        protected TujuanGuruService $tujuan,
        protected PenugasanGuruService $penugasan,
        protected CakupanCpService $cakupan,
        protected SimpanTujuanAction $simpan,
        protected HapusTujuanAction $hapus,
        protected StatusTujuanAction $status,
        protected DuplikasiTujuanAction $duplikasi,
        protected SalinTujuanAction $salin,
        protected BatchSimpanTujuanAction $batch,
        protected ImporTujuanCsvAction $impor,
        protected GenerasiKktpAction $kktp,
        protected GenerasiTpDariCpAction $generateTp,
        protected GenerasiAlutDariTpAction $generateAlut
    ) {}

    protected function tingkatList(): array
    {
        $jenjang = strtoupper(trim((string) AppSetting::instance()->jenjang));

        if (in_array($jenjang, ['SMA', 'SMK', 'MA'], true)) {
            return self::TINGKAT_SMA;
        }

        if ($jenjang === 'SMP') {
            return self::TINGKAT_SMP;
        }

        return self::TINGKAT;
    }

    protected function guruTerpilih(Request $request): array
    {
        $user = $request->user();
        abort_if($user === null, 403, 'Harus login untuk membuka Tujuan Pembelajaran.');

        $bebas = $this->penugasan->bebas($user);
        $idGuru = (int) ($request->input('id_guru') ?? 0);

        if (! $bebas) {
            // Guru selalu memakai barisnya sendiri; id_guru dari klien diabaikan.
            $guru = Teacher::query()->where('user_id', $user->id)->first();

            return [$guru, false, $idGuru > 0];
        }

        if ($idGuru > 0) {
            $guru = Teacher::query()->find($idGuru);
            abort_if($guru === null, 404, 'Guru yang dipilih tidak ditemukan.');

            return [$guru, true, false];
        }

        // Admin/panitia tanpa id_guru eksplisit → guru=null agar view menampilkan
        // prompt "pilih guru". Sebelumnya jatuh ke record Teacher sendiri yang
        // bisa membingungkan admin (mengira melihat semua, padahal lihat TP sendiri).
        return [null, true, false];
    }

    protected function guruTulis(Request $request): Teacher
    {
        [$guru] = $this->guruTerpilih($request);

        if ($guru === null) {
            throw new InvalidArgumentException('Silakan pilih Guru terlebih dahulu');
        }

        return $guru;
    }

    protected function pastikanMapelDiampu(Request $request, ?Teacher $guru, int $mapelId): void
    {
        $user = $request->user();

        if ($user !== null && $this->penugasan->bebas($user)) {
            return;
        }

        if ($guru === null || ! in_array($mapelId, $guru->mapelDiampuIds(), true)) {
            throw new InvalidArgumentException('Anda hanya dapat memilih mata pelajaran yang diampukan.');
        }
    }

    protected function filter(Request $request): array
    {
        return [
            // 'all' atau kosong = semua semester (opsi default "— Semua Semester —"
            // di view); nilai lain = id academic_semesters.
            'semester' => $request->input('semester'),
            'mapel' => $request->input('mapel_id') ?: $request->input('mapel'),
            'tingkat' => $request->input('tingkat'),
            'status' => $request->input('status'),
            'search' => $request->input('search'),
        ];
    }

    protected function validasiTujuan(Request $request): array
    {
        if (! $request->has('mapel_id') && $request->has('id_mapel')) {
            $request->merge(['mapel_id' => $request->input('id_mapel')]);
        }
        if (! $request->has('deskripsi') && $request->has('tujuan')) {
            $request->merge(['deskripsi' => $request->input('tujuan')]);
        }
        if (! $request->has('academic_semester_id') && $request->has('id_smt')) {
            $request->merge(['academic_semester_id' => $request->input('id_smt')]);
        }

        return $request->validate([
            'kode' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['required', 'string'],
            'tingkat' => ['nullable', 'integer', 'between:1,99'],
            'fase' => ['nullable', 'string', Rule::in(['A', 'B', 'C', 'D', 'E', 'F'])],
            'mapel_id' => ['required', 'integer', 'exists:subjects,id'],
            'cp_id' => ['nullable', 'integer', 'exists:capaian_pembelajaran,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'kode_cp' => ['nullable', 'string', 'max:30'],
            'elemen_cp' => ['nullable', 'string', 'max:100'],
            'tp_sikap' => ['nullable', 'string', 'max:2000'],
            'tp_keterampilan' => ['nullable', 'string', 'max:2000'],
            'level_kognitif' => ['nullable', 'string', Rule::in(CapaianPembelajaran::LEVEL_KOGNITIF)],
            'materi_pokok' => ['nullable', 'string', 'max:255'],
            'kriteria_ketercapaian' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(['draft', 'approved'])],
            'id_guru' => ['nullable', 'integer'],
        ]);
    }

    protected function validasiIds(Request $request): array
    {
        if ($request->has('ids')) {
            $input = $request->validate([
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ]);

            return $input['ids'];
        }

        if ($request->has('id')) {
            $input = $request->validate([
                'id' => ['required', 'integer'],
            ]);

            return [(int) $input['id']];
        }

        $input = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        return $input['ids'];
    }

    protected function peringatanLevel(array $input): ?string
    {
        if (empty($input['deskripsi']) || empty($input['level_kognitif'])) {
            return null;
        }

        $detected = CapaianPembelajaran::deteksiLevelKognitif((string) $input['deskripsi']);

        if ($detected !== null && $detected !== strtoupper(trim((string) $input['level_kognitif']))) {
            return "Level kognitif yang dipilih ({$input['level_kognitif']}) tidak sesuai dengan KKO (terdeteksi {$detected}).";
        }

        return null;
    }

    protected function peringatanLinter(array $input): array
    {
        return TujuanLinter::periksa((string) ($input['deskripsi'] ?? ''), $input['level_kognitif'] ?? null);
    }

    protected function peringatanCp(array $input, TujuanPembelajaran $tp): array
    {
        $adaRujukan = trim((string) ($input['kode_cp'] ?? '')) !== ''
            || trim((string) ($input['elemen_cp'] ?? '')) !== ''
            || (int) ($input['cp_id'] ?? 0) > 0;

        if (! $adaRujukan || $tp->cp_id !== null) {
            return [];
        }

        return ['Kode/elemen CP tidak ditemukan pada master CP mapel ini; TP tidak akan terhitung dalam ketercakupan CP. Periksa ejaan atau pilih CP dari daftar.'];
    }

    protected function jalankan(callable $aksi): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'status' => true] + $aksi());
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
