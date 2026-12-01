<?php

namespace App\Http\Controllers\Guru;

use App\Actions\Nilai\ImporNilaiCbtAction;
use App\Actions\Nilai\SimpanNilaiAkhirAction;
use App\Actions\Nilai\SimpanNilaiProsesAction;
use App\Actions\Nilai\SimpanNilaiSumatifAction;
use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Document\OfficeExportService;
use App\Services\DocumentPdfService;
use App\Services\NilaiGuruService;
use App\Services\PenugasanGuruService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Buku nilai guru — port CI4 Controllers/Guru/Nilai.php.
 *
 * Versi awal port ini hanya merender kerangka: tiga endpoint simpan membalas
 * `success: true` tanpa menulis apa pun, dan tabel siswa diisi angka 80/85 tetap.
 * Seluruh angka kini datang dari (dan ditulis ke) ledger `nilai_guru`, dan tulisan
 * dibatasi pada mapel × kelas yang benar-benar diampu guru.
 */
class NilaiController extends Controller
{
    public function __construct(
        private PenugasanGuruService $penugasan,
        private NilaiGuruService $nilai,
        private SimpanNilaiProsesAction $simpanProses,
        private SimpanNilaiSumatifAction $simpanSumatif,
        private SimpanNilaiAkhirAction $simpanAkhir,
        private ImporNilaiCbtAction $imporCbt
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null, 403, 'Harus login untuk membuka buku nilai.');

        $bebas = $this->penugasan->bebas($user);
        $guru = $bebas ? $this->guruTerpilih($request, $user) : $this->guruTarget($request)[1];

        if ($guru === null) {
            // Admin/panitia yang akunnya belum tertaut data guru dan belum memilih dari
            // dropdown: tampilkan halaman kosong dengan pemilih guru, bukan 403.
            $mapelKelas = collect();
            $periode = ['tahun' => 0, 'semester' => 0];
        } else {
            [$mapelKelas, $periode] = $this->daftarPenugasan($guru);
        }

        return view('guru.nilai.index', [
            'mapelKelas' => $mapelKelas,
            'judul' => 'Pengelolaan Nilai',
            'subjudul' => 'Penilaian Kurikulum Merdeka',
            'gurus' => $bebas ? Teacher::query()->orderBy('name')->get() : collect(),
            'idGuruSelected' => (int) ($guru?->id ?? 0),
            'isAdmin' => $user->role === 'admin',
            'isPanitia' => $user->role === 'panitia',
            'guru' => $guru,
            'periode' => $periode,
        ]);
    }

    /**
     * Daftar penugasan guru beserta progres pengisian ledger.
     *
     * @return array{0: Collection<int, object>, 1: array{tahun: int, semester: int}}
     */
    private function daftarPenugasan(Teacher $guru): array
    {
        $periode = $this->nilai->periode();

        $subjek = Subject::query()->get()->keyBy('id');
        $idsKelas = $this->penugasan->pasangan($guru)->pluck('classroom_id')->unique();
        $kelas = Classroom::query()->whereIn('id', $idsKelas)->orderBy('name')->get()->keyBy('id');
        $jumlahSiswa = Classroom::query()
            ->whereIn('id', $idsKelas)
            ->withCount('students')
            ->get()
            ->keyBy('id')
            ->map(fn (Classroom $c) => (int) $c->students_count);

        $tpPerMapel = CapaianPembelajaran::query()
            ->dipakaiOleh($guru->id)
            ->get(['id', 'mapel_id'])
            ->groupBy('mapel_id')
            ->map->count();

        $mapelKelas = collect();

        foreach ($this->penugasan->pasangan($guru) as $pasangan) {
            $subjectId = (int) $pasangan['subject_id'];
            $classroomId = (int) $pasangan['classroom_id'];
            $total = (int) ($jumlahSiswa[$classroomId] ?? 0);

            $pct = function (string $jenis) use ($subjectId, $classroomId, $periode, $total): array {
                $terisi = min($this->nilai->terisi($jenis, $subjectId, $classroomId, $periode['tahun'], $periode['semester']), $total);

                return ['terisi' => $terisi, 'persen' => $total > 0 ? (int) round($terisi / $total * 100) : 0];
            };

            $harian = $pct('proses');
            $rapor = $pct('akhir');

            $mapelKelas->push((object) [
                'id_mapel' => $subjectId,
                'id_kelas' => $classroomId,
                'nama_mapel' => (string) ($subjek[$subjectId]?->name ?? '—'),
                'kode_mapel' => (string) ($subjek[$subjectId]?->code ?? '-'),
                'nama_kelas' => (string) ($kelas[$classroomId]?->name ?? '—'),
                'level' => (string) ($kelas[$classroomId]?->level ?? ''),
                'progress' => [
                    'persen' => $harian['persen'],
                    'sudah_proses' => $harian['terisi'],
                    'total_siswa' => $total,
                    'total_tp' => (int) ($tpPerMapel[$subjectId] ?? 0),
                    'persen_akhir' => $rapor['persen'],
                    'sudah_akhir' => $rapor['terisi'],
                ],
            ]);
        }

        return [$mapelKelas, $periode];
    }

    public function inputProses(Request $request): View
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();

        return view('guru.nilai.input_proses', $konteks + [
            'judul' => 'Input Nilai Formatif (Harian)',
            'listTp' => $this->tpUntuk($konteks['subject_id'], $guru->id),
            'terisi' => $this->nilai->proses($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']),
            'periode' => $periode,
        ]);
    }

    public function inputSts(Request $request): View
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $jadwal = $this->kandidatJadwal($guru, $konteks);

        return view('guru.nilai.input_sts', $konteks + [
            'judul' => 'Input Nilai Sumatif Tengah Semester (STS)',
            'terisi' => $this->nilai->sumatif('sts', $konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']),
            'cbt' => $this->imporCbt->pratinjau($jadwal, $konteks['classroom_id']),
            'jadwal' => $jadwal,
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
        ]);
    }

    public function inputAkhir(Request $request): View
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();

        return view('guru.nilai.input_akhir', $konteks + [
            'judul' => 'Rekap Nilai & Rapor Akhir Semester',
            'rekap' => $this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']),
            'bobot' => $this->bobotTerpilih($konteks, $periode),
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
        ]);
    }

    public function rekap(Request $request): View|Response
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();

        $view = view('guru.nilai.rekap', $konteks + [
            'judul' => 'Rekap Nilai '.$konteks['namaMapel'].' — '.$konteks['namaKelas'],
            'rekap' => $this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']),
            'kkm' => $this->kkm($konteks['subject_id']),
            'periode' => $periode,
            'setting' => AppSetting::instance(),
            'tahunAjaran' => AcademicYear::query()->whereKey($periode['tahun'])->value('name'),
            'semesterNama' => AcademicSemester::query()->whereKey($periode['semester'])->value('semester'),
        ]);

        if ($request->query('format') === 'pdf') {
            return app(DocumentPdfService::class)
                ->download($view, 'rekap-nilai-'.$konteks['namaMapel'].'-'.$konteks['namaKelas'].'.pdf', 'landscape');
        }

        return $view;
    }

    public function rekapCsv(Request $request): StreamedResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);
        $periode = $this->nilai->periode();
        $kkm = $this->kkm($konteks['subject_id']);

        $baris = [['NIS', 'Nama Siswa', 'Formatif (TP)', 'STS', 'SAS', 'Praktik', 'Nilai Akhir', 'Predikat', 'Status']];

        foreach ($this->nilai->rekap($konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester']) as $r) {
            $na = $r['nilai_akhir'];

            $baris[] = [
                $r['siswa']->nis ?: '-',
                $r['siswa']->name,
                $r['komponen']['proses'] ?? '',
                $r['komponen']['sts'] ?? '',
                $r['komponen']['sas'] ?? '',
                $r['komponen']['praktik'] ?? '',
                $na ?? '',
                $r['predikat']['huruf'] ?? '',
                $na === null ? 'BELUM LENGKAP' : ($na >= $kkm ? 'TUNTAS' : 'BELUM TUNTAS'),
            ];
        }

        $nama = strtolower(str_replace(' ', '_', (string) $konteks['namaMapel'].'_'.$konteks['namaKelas']));

        // Unduhan selalu Excel (.xlsx) via PhpSpreadsheet.
        $head = array_shift($baris);
        $rows = $baris;

        return app(OfficeExportService::class)
            ->xlsx($head, $rows, 'rekap_'.$nama.'.xlsx', 'Rekap Nilai');
    }

    public function jadwalCbt(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->konteks($request, $user, $guru);

        return response()->json([
            'success' => true,
            'jadwal' => $this->kandidatJadwal($guru, $konteks),
        ]);
    }

    public function imporCbt(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);

        $input = $request->validate([
            'mapel' => ['required', 'integer'],
            'kelas' => ['required', 'integer'],
            'jenis' => ['required', 'in:sts,sas'],
            'jadwal' => ['required', 'integer'],
            'timpa' => ['nullable', 'boolean'],
        ]);

        return $this->jalankan(function () use ($guru, $input, $user) {
            $hasil = $this->imporCbt->execute(
                $guru,
                $input['jenis'],
                (int) $input['jadwal'],
                (int) $input['mapel'],
                (int) $input['kelas'],
                (bool) ($input['timpa'] ?? false)
            );

            $pesan = $hasil['diambil'].' nilai CBT tersimpan';

            if ($hasil['dilewati'] > 0) {
                $pesan .= ', '.$hasil['dilewati'].' nilai isian guru dilewati';
            }

            if ($hasil['tanpa_hasil'] > 0) {
                $pesan .= ', '.$hasil['tanpa_hasil'].' siswa belum punya hasil ujian';
            }

            return ['success' => true, 'pesan' => $pesan.'.', 'hasil' => $hasil, 'bebas' => $this->penugasan->bebas($user)];
        });
    }

    public function saveProses(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $user, $request, $konteks) {
            $tersimpan = $this->simpanProses->execute($guru, $konteks + ['nilai' => (array) $request->input('nilai', [])]);

            return $this->sukses('Buku nilai formatif', $tersimpan, $user);
        });
    }

    public function saveSts(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $user, $request, $konteks) {
            $tersimpan = $this->simpanSumatif->execute($guru, 'sts', $konteks + [
                'nilai' => (array) ($request->input('nilai_sts') ?? $request->input('nilai', [])),
            ]);

            return $this->sukses('Nilai STS', $tersimpan, $user);
        });
    }

    public function saveAkhir(Request $request): JsonResponse
    {
        [$user, $guru] = $this->guruTarget($request);
        $konteks = $this->validasi($request);

        return $this->jalankan(function () use ($guru, $user, $request, $konteks) {
            $tersimpan = $this->simpanAkhir->execute($guru, $konteks + [
                'bobot' => (array) $request->input('bobot', []),
                'nilai_sas' => (array) ($request->input('nilai_sas') ?? $request->input('nilai', [])),
            ]);

            return $this->sukses('Nilai akhir rapor', $tersimpan, $user);
        });
    }

    /**
     * Guru yang dinilai. Admin/panitia boleh memindahkan view lewat id_guru (seperti CI4),
     * guru selalu barisnya sendiri — id_guru dari POST diabaikan supaya tidak bisa menumpang.
     *
     * @return array{0: User, 1: Teacher}
     */
    private function guruTarget(Request $request): array
    {
        $user = $request->user();
        abort_unless($user !== null, 403, 'Harus login untuk membuka buku nilai.');

        if ($this->penugasan->bebas($user)) {
            $guru = $this->guruTerpilih($request, $user);

            abort_if($request->filled('id_guru') && $guru === null, 404, 'Guru yang dipilih tidak ditemukan.');
            abort_unless($guru !== null, 403, 'Akun Anda belum tertaut data guru — pilih guru lewat daftar.');

            return [$user, $guru];
        }

        abort_unless($user->role === 'guru', 403, 'Hanya guru yang dapat membuka buku nilai.');

        return [$user, Teacher::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name, 'email' => $user->email]
        )];
    }

    /**
     * Guru yang sedang dibuka: pilihan admin/panitia lewat id_guru, atau baris guru milik
     * akun itu sendiri bila parameter tidak dikirim.
     */
    private function guruTerpilih(Request $request, User $user): ?Teacher
    {
        $idGuru = $request->input('id_guru')
            ?: Teacher::query()->where('user_id', $user->id)->value('id');

        return $idGuru === null ? null : Teacher::query()->find((int) $idGuru);
    }

    /**
     * @return array<string, mixed>
     */
    private function konteks(Request $request, User $user, Teacher $guru): array
    {
        $subjectId = (int) $request->input('mapel');
        $classroomId = (int) $request->input('kelas');

        $mapel = $subjectId > 0 ? Subject::query()->find($subjectId) : null;
        $kelas = $classroomId > 0 ? Classroom::query()->find($classroomId) : null;

        abort_unless($mapel !== null && $kelas !== null, 404, 'Pilih mata pelajaran dan kelas terlebih dahulu.');

        if (! $this->penugasan->bebas($user) && ! $this->penugasan->boleh($guru, $subjectId, $classroomId)) {
            abort(403, 'Anda tidak memegang mapel ini pada kelas tersebut.');
        }

        return [
            'mapel' => $mapel,
            'kelas' => $kelas,
            'guru' => $guru,
            'subject_id' => $subjectId,
            'classroom_id' => $classroomId,
            'namaMapel' => (string) $mapel->name,
            'namaKelas' => (string) $kelas->name,
            'mapelId' => $subjectId,
            'kelasId' => $classroomId,
            'idGuruSelected' => (int) $guru->id,
            'siswa' => $this->nilai->siswa($classroomId),
            'bebas' => $this->penugasan->bebas($user),
        ];
    }

    /**
     * @return array{subject_id: int, classroom_id: int}
     */
    private function validasi(Request $request): array
    {
        $input = $request->validate([
            'mapel' => ['required', 'integer'],
            'kelas' => ['required', 'integer'],
        ]);

        return ['subject_id' => (int) $input['mapel'], 'classroom_id' => (int) $input['kelas']];
    }

    /**
     * @return array<string, int>
     */
    private function bobotTerpilih(array $konteks, array $periode): array
    {
        $tersimpan = $this->nilai->sumatif('akhir', $konteks['subject_id'], $konteks['classroom_id'], $periode['tahun'], $periode['semester'])->first();

        return $tersimpan === null
            ? NilaiGuruService::BOBOT_DEFAULT
            : $this->nilai->bobot((int) $tersimpan->student_id, collect([$tersimpan->student_id => $tersimpan]));
    }

    /**
     * Kolom nilai formatif: TP milik guru ini pada mapel tersebut, ditambah master CP
     * sekolah (baris tanpa teacher_id). Tanpa batasan guru, daftar kolom berisi TP guru lain.
     *
     * @return Collection<int, CapaianPembelajaran>
     */
    private function tpUntuk(int $subjectId, int $teacherId): Collection
    {
        return CapaianPembelajaran::query()
            ->dipakaiOleh($teacherId)
            ->where(fn ($q) => $q->where('mapel_id', $subjectId)->orWhereNull('mapel_id'))
            ->orderBy('kode')
            ->get();
    }

    private function kkm(int $subjectId): int
    {
        $bank = QuestionBank::query()->where('subject_id', $subjectId)->where('kkm', '>', 0)->max('kkm');

        return (int) ($bank ?: config('cbt.nilai.kkm', 75));
    }

    /**
     * @param  array{subject_id: int, classroom_id: int}  $konteks
     * @return array<int, array<string, mixed>>
     */
    private function kandidatJadwal(Teacher $guru, array $konteks): array
    {
        try {
            return $this->imporCbt->kandidat($guru, $konteks['subject_id'], $konteks['classroom_id'])->all();
        } catch (InvalidArgumentException) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function sukses(string $label, int $tersimpan, User $user): array
    {
        return [
            'success' => true,
            'pesan' => $tersimpan > 0
                ? $label.' tersimpan ('.$tersimpan.' baris).'
                : $label.' tidak ada yang berubah.',
            'tersimpan' => $tersimpan,
            'bebas' => $this->penugasan->bebas($user),
        ];
    }

    /**
     * Satu kanal error untuk semua aksi AJAX: pesan manusiawi dengan kode 422.
     * Tulisan berjalan dalam transaksi supaya penolakan di tengah matriks tidak
     * meninggalkan separuh nilai yang sudah tersimpan.
     *
     * @param  callable():array<string, mixed>  $aksi
     */
    private function jalankan(callable $aksi): JsonResponse
    {
        try {
            return response()->json(DB::transaction($aksi));
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $baris
     */
    private function csv(array $baris): string
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($baris as $sel) {
            fputcsv($handle, $sel);
        }

        rewind($handle);
        $isi = (string) stream_get_contents($handle);
        fclose($handle);

        return $isi;
    }
}
