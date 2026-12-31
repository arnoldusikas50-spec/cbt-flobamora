<?php

namespace App\Http\Controllers;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\ExamType;
use App\Models\Kepanitiaan;
use App\Models\KepanitiaanAnggota;
use App\Models\KepanitiaanPengawas;
use App\Models\KepanitiaanSusunan;
use App\Models\Teacher;
use App\Services\DocumentPdfService;
use App\Services\KepanitiaanAiService;
use App\Services\KepanitiaanPengawasAccountService;
use App\Support\SkPanitiaTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class KepanitiaanController extends Controller
{
    public function index(): View
    {
        $items = Kepanitiaan::with(['academicYear', 'academicSemester', 'examType'])
            ->withCount(['anggota', 'susunan', 'pengawas'])
            ->latest('id')
            ->paginate(15);

        $tpActive = AcademicYear::where('is_active', true)->first();
        $smtActive = AcademicSemester::where('is_active', true)->first();
        $examTypes = ExamType::ordered(false);
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $academicSemesters = AcademicSemester::orderBy('semester')->get();

        return view('cbt.admin.kepanitiaan.index', compact(
            'items',
            'tpActive',
            'smtActive',
            'examTypes',
            'academicYears',
            'academicSemesters'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'judul_sk' => ['required', 'string', 'max:255'],
            'nomor_sk' => ['nullable', 'string', 'max:150'],
            'singkatan_kegiatan' => ['nullable', 'string', 'max:30'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'tanggal_ditetapkan' => ['nullable', 'date'],
        ]);

        $setting = AppSetting::instance();
        $tp = ! empty($validated['academic_year_id'])
            ? AcademicYear::find($validated['academic_year_id'])
            : AcademicYear::where('is_active', true)->first();
        $smt = ! empty($validated['academic_semester_id'])
            ? AcademicSemester::find($validated['academic_semester_id'])
            : AcademicSemester::where('is_active', true)->first();

        $tahunLabel = $tp?->year ?? date('Y').'/'.(date('Y') + 1);
        $namaSekolah = $setting->school_name ?: 'Sekolah';
        $singkatan = strtoupper(trim((string) ($validated['singkatan_kegiatan'] ?? 'SAS-BK')));
        if ($singkatan === '') {
            $singkatan = 'SAS-BK';
        }
        $anggaran = 'Bantuan Operasional Satuan Pendidikan (BOSP)';
        $kegiatanJudul = $validated['judul_sk'];

        $kepanitiaan = DB::transaction(function () use ($request, $validated, $setting, $tp, $smt, $tahunLabel, $namaSekolah, $singkatan, $anggaran, $kegiatanJudul) {
            $sk = Kepanitiaan::create([
                'academic_year_id' => $tp?->id,
                'academic_semester_id' => $smt?->id,
                'exam_type_id' => $validated['exam_type_id'] ?? null,
                'nomor_sk' => $validated['nomor_sk'] ?? null,
                'judul_sk' => $kegiatanJudul,
                'singkatan_kegiatan' => $singkatan,
                'menimbang' => SkPanitiaTemplate::menimbangDefault($kegiatanJudul, $namaSekolah, $tahunLabel),
                'mengingat' => SkPanitiaTemplate::mengingatDefault($tahunLabel),
                'memperhatikan' => "Hasil Rapat Dewan Guru dan Pegawai {$namaSekolah} tentang Pembentukan Panitia {$kegiatanJudul}.",
                'menetapkan' => "Surat Keputusan Kepala {$namaSekolah} tentang Pembentukan Panitia Pelaksana Kegiatan {$kegiatanJudul} Tahun Pelajaran {$tahunLabel}.",
                'diktum' => SkPanitiaTemplate::diktumDefault($kegiatanJudul, $anggaran),
                'sumber_anggaran' => $anggaran,
                'tempat_ditetapkan' => $setting->village ?: ($setting->city ?: 'Nunuanah'),
                'tanggal_ditetapkan' => $validated['tanggal_ditetapkan'] ?? now()->toDateString(),
                'jabatan_penandatangan' => 'Kepala '.$namaSekolah,
                'nama_penandatangan' => $setting->headmaster_name,
                'pangkat_penandatangan' => 'Penata Tk.I',
                'nip_penandatangan' => $setting->headmaster_nip,
                'status' => 'draft',
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ]);

            foreach (SkPanitiaTemplate::susunanDefault($singkatan, $tahunLabel) as $idx => $row) {
                $sk->susunan()->create([
                    'kelompok' => $row['kelompok'],
                    'kode' => $row['kode'],
                    'tugas_kepanitiaan' => $row['tugas_kepanitiaan'],
                    'anggota_ids' => [],
                    'uraian_tugas' => $row['uraian_tugas'],
                    'urutan' => $idx + 1,
                ]);
            }

            return $sk;
        });

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', $kepanitiaan->id)
            ->with('success', 'SK Kepanitiaan berhasil dibuat dengan template standar. Silakan lengkapi anggota, susunan tugas, dan pengawas.');
    }

    public function show(int $id, Request $request): View
    {
        $sk = Kepanitiaan::with([
            'academicYear',
            'academicSemester',
            'examType',
            'anggota',
            'susunan',
            'pengawas.user',
        ])->findOrFail($id);

        $teachers = Teacher::orderBy('name')->get(['id', 'name', 'nip', 'nuptk']);
        $examTypes = ExamType::ordered(false);
        $academicYears = AcademicYear::orderByDesc('year')->get();
        $academicSemesters = AcademicSemester::orderBy('semester')->get();
        $setting = AppSetting::instance();
        $activeTab = (string) $request->query('tab', 'sk');

        return view('cbt.admin.kepanitiaan.show', compact(
            'sk',
            'teachers',
            'examTypes',
            'academicYears',
            'academicSemesters',
            'setting',
            'activeTab'
        ));
    }

    public function updateSk(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'nomor_sk' => ['nullable', 'string', 'max:150'],
            'judul_sk' => ['required', 'string', 'max:255'],
            'singkatan_kegiatan' => ['nullable', 'string', 'max:30'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id'],
            'exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'memperhatikan' => ['nullable', 'string', 'max:2000'],
            'menetapkan' => ['nullable', 'string', 'max:2000'],
            'sumber_anggaran' => ['nullable', 'string', 'max:255'],
            'tempat_ditetapkan' => ['nullable', 'string', 'max:120'],
            'tanggal_ditetapkan' => ['nullable', 'date'],
            'jabatan_penandatangan' => ['nullable', 'string', 'max:150'],
            'nama_penandatangan' => ['nullable', 'string', 'max:150'],
            'pangkat_penandatangan' => ['nullable', 'string', 'max:100'],
            'nip_penandatangan' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:draft,ditetapkan,arsip'],
            'menimbang_text' => ['nullable', 'string'],
            'mengingat_text' => ['nullable', 'string'],
            'diktum_labels' => ['nullable', 'array'],
            'diktum_teks' => ['nullable', 'array'],
        ]);

        $menimbang = $this->splitLines($request->input('menimbang_text'));
        $mengingat = $this->splitLines($request->input('mengingat_text'));

        $diktum = [];
        $labels = (array) $request->input('diktum_labels', []);
        $teksList = (array) $request->input('diktum_teks', []);
        foreach ($labels as $i => $lbl) {
            $lbl = trim((string) $lbl);
            $teks = trim((string) ($teksList[$i] ?? ''));
            if ($lbl !== '' || $teks !== '') {
                $diktum[] = ['label' => $lbl, 'teks' => $teks];
            }
        }

        $sk->update([
            'nomor_sk' => $validated['nomor_sk'] ?? null,
            'judul_sk' => $validated['judul_sk'],
            'singkatan_kegiatan' => strtoupper(trim((string) ($validated['singkatan_kegiatan'] ?? 'SAS-BK'))) ?: 'SAS-BK',
            'academic_year_id' => $validated['academic_year_id'] ?? null,
            'academic_semester_id' => $validated['academic_semester_id'] ?? null,
            'exam_type_id' => $validated['exam_type_id'] ?? null,
            'memperhatikan' => $validated['memperhatikan'] ?? null,
            'menetapkan' => $validated['menetapkan'] ?? null,
            'sumber_anggaran' => $validated['sumber_anggaran'] ?? null,
            'tempat_ditetapkan' => $validated['tempat_ditetapkan'] ?? null,
            'tanggal_ditetapkan' => $validated['tanggal_ditetapkan'] ?? null,
            'jabatan_penandatangan' => $validated['jabatan_penandatangan'] ?? null,
            'nama_penandatangan' => $validated['nama_penandatangan'] ?? null,
            'pangkat_penandatangan' => $validated['pangkat_penandatangan'] ?? null,
            'nip_penandatangan' => $validated['nip_penandatangan'] ?? null,
            'status' => $validated['status'] ?? $sk->status,
            'menimbang' => $menimbang !== [] ? $menimbang : $sk->menimbang,
            'mengingat' => $mengingat !== [] ? $mengingat : $sk->mengingat,
            'diktum' => $diktum !== [] ? $diktum : $sk->diktum,
            'updated_by' => $request->user()?->id,
        ]);

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'sk'])
            ->with('success', 'Naskah SK Kepanitiaan berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);
        $sk->delete();

        return redirect()
            ->route('cbt.admin.kepanitiaan.index')
            ->with('success', 'SK Kepanitiaan berhasil dihapus.');
    }

    // ── Lampiran I: Anggota Panitia ──────────────────────────────────────────

    public function storeAnggota(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'nama' => ['required', 'string', 'max:255'],
            'nip_nuptk' => ['nullable', 'string', 'max:60'],
            'jabatan_kedinasan' => ['nullable', 'string', 'max:120'],
            'status_kepegawaian' => ['required', 'string', 'max:40'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $urutan = $validated['urutan'] ?? ((int) $sk->anggota()->max('urutan') + 1);
        $sk->anggota()->create([
            'teacher_id' => $validated['teacher_id'] ?? null,
            'nama' => trim($validated['nama']),
            'nip_nuptk' => $validated['nip_nuptk'] ?? null,
            'jabatan_kedinasan' => $validated['jabatan_kedinasan'] ?? null,
            'status_kepegawaian' => $validated['status_kepegawaian'],
            'urutan' => $urutan,
        ]);

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'anggota'])
            ->with('success', 'Anggota panitia berhasil ditambahkan.');
    }

    public function importAnggotaFromTeachers(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);
        $teacherIds = array_values(array_filter(array_map('intval', (array) $request->input('teacher_ids', []))));
        if ($teacherIds === []) {
            return redirect()
                ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'anggota'])
                ->with('error', 'Pilih minimal satu guru untuk diimpor.');
        }

        $existingTeacherIds = $sk->anggota()->whereNotNull('teacher_id')->pluck('teacher_id')->map(fn ($v) => (int) $v)->all();
        $nextUrutan = (int) $sk->anggota()->max('urutan') + 1;
        $added = 0;

        foreach (Teacher::whereIn('id', $teacherIds)->orderBy('name')->get() as $t) {
            if (in_array((int) $t->id, $existingTeacherIds, true)) {
                continue;
            }
            $sk->anggota()->create([
                'teacher_id' => $t->id,
                'nama' => $t->name,
                'nip_nuptk' => $t->nip ?: ($t->nuptk ?: '-'),
                'jabatan_kedinasan' => 'Guru',
                'status_kepegawaian' => $t->nip ? 'PNS' : 'Honor',
                'urutan' => $nextUrutan++,
            ]);
            $added++;
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'anggota'])
            ->with('success', "{$added} guru berhasil ditambahkan ke daftar panitia.");
    }

    public function deleteAnggota(int $id, int $anggotaId): RedirectResponse
    {
        $anggota = KepanitiaanAnggota::where('kepanitiaan_id', $id)->findOrFail($anggotaId);
        $anggota->delete();

        // Bersihkan referensi ID anggota yang dihapus dari seluruh susunan tugas.
        foreach (KepanitiaanSusunan::where('kepanitiaan_id', $id)->get() as $sus) {
            $ids = array_values(array_filter(array_map('intval', (array) ($sus->anggota_ids ?? [])), fn ($v) => $v !== $anggotaId));
            $sus->update(['anggota_ids' => $ids]);
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $id, 'tab' => 'anggota'])
            ->with('success', 'Anggota panitia berhasil dihapus.');
    }

    // ── Lampiran II: Susunan Panitia & Uraian Tugas ──────────────────────────

    public function saveSusunan(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'susunan_id' => ['nullable', 'integer'],
            'kelompok' => ['required', 'in:inti,koordinator'],
            'kode' => ['nullable', 'string', 'max:10'],
            'tugas_kepanitiaan' => ['required', 'string', 'max:180'],
            'anggota_ids' => ['nullable', 'array'],
            'anggota_ids.*' => ['integer'],
            'uraian_text' => ['nullable', 'string'],
            'urutan' => ['nullable', 'integer', 'min:1'],
        ]);

        $anggotaIds = array_values(array_unique(array_filter(array_map('intval', (array) ($validated['anggota_ids'] ?? [])))));
        $validAnggota = $sk->anggota()->whereIn('id', $anggotaIds)->pluck('id')->map(fn ($v) => (int) $v)->all();
        $uraian = $this->splitLines($request->input('uraian_text'));

        $payload = [
            'kelompok' => $validated['kelompok'],
            'kode' => $validated['kode'] ?? null,
            'tugas_kepanitiaan' => trim($validated['tugas_kepanitiaan']),
            'anggota_ids' => $validAnggota,
            'uraian_tugas' => $uraian,
            'urutan' => $validated['urutan'] ?? ((int) $sk->susunan()->max('urutan') + 1),
        ];

        $susunanId = (int) ($validated['susunan_id'] ?? 0);
        if ($susunanId > 0) {
            $susunan = KepanitiaanSusunan::where('kepanitiaan_id', $sk->id)->findOrFail($susunanId);
            $susunan->update($payload);
            $msg = 'Susunan panitia & uraian tugas berhasil diperbarui.';
        } else {
            $sk->susunan()->create($payload);
            $msg = 'Jabatan panitia baru berhasil ditambahkan.';
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'susunan'])
            ->with('success', $msg);
    }

    public function applySusunanAi(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'mode' => ['required', 'in:replace,append'],
            'items' => ['required', 'string'],
        ]);

        $items = json_decode($validated['items'], true);
        if (! is_array($items) || $items === []) {
            return redirect()
                ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'susunan'])
                ->with('error', 'Data susunan AI tidak valid. Generate ulang terlebih dahulu.');
        }

        $existingNames = $sk->susunan()->pluck('tugas_kepanitiaan')
            ->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $added = 0;

        DB::transaction(function () use ($sk, $items, $validated, &$existingNames, &$added) {
            if ($validated['mode'] === 'replace') {
                $sk->susunan()->delete();
                $existingNames = [];
            }

            $urutan = (int) $sk->susunan()->max('urutan') + 1;
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $tugas = mb_substr(trim((string) ($item['tugas_kepanitiaan'] ?? '')), 0, 180);
                if ($tugas === '') {
                    continue;
                }
                $kunci = mb_strtolower($tugas);
                if (in_array($kunci, $existingNames, true)) {
                    continue;
                }
                $kelompok = in_array(($item['kelompok'] ?? ''), ['inti', 'koordinator'], true) ? $item['kelompok'] : 'inti';
                $uraian = array_values(array_filter(array_map(
                    fn ($u) => trim((string) $u),
                    is_array($item['uraian_tugas'] ?? null) ? $item['uraian_tugas'] : []
                )));

                $sk->susunan()->create([
                    'kelompok' => $kelompok,
                    'kode' => mb_substr(trim((string) ($item['kode'] ?? '')), 0, 10) ?: null,
                    'tugas_kepanitiaan' => $tugas,
                    'anggota_ids' => [],
                    'uraian_tugas' => $uraian,
                    'urutan' => $urutan++,
                ]);
                $existingNames[] = $kunci;
                $added++;
            }
        });

        $msg = $validated['mode'] === 'replace'
            ? "Susunan panitia diganti dengan hasil AI ({$added} jabatan)."
            : "{$added} jabatan baru dari hasil AI ditambahkan ke susunan panitia.";

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'susunan'])
            ->with('success', $msg);
    }

    public function applyPembagianAnggotaAi(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'items' => ['required', 'string'],
        ]);

        $items = json_decode($validated['items'], true);
        if (! is_array($items) || $items === []) {
            return redirect()
                ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'susunan'])
                ->with('error', 'Saran pembagian anggota tidak valid. Generate ulang terlebih dahulu.');
        }

        $validAnggota = $sk->anggota()->pluck('id')->map(fn ($v) => (int) $v)->all();
        $susunanMap = $sk->susunan()->get()->keyBy('id');
        $updated = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $susunanId = (int) ($item['susunan_id'] ?? 0);
            $susunan = $susunanMap->get($susunanId);
            if ($susunan === null) {
                continue;
            }
            $ids = array_values(array_unique(array_filter(
                array_map('intval', (array) ($item['anggota_ids'] ?? [])),
                fn ($v) => in_array($v, $validAnggota, true)
            )));

            $susunan->update(['anggota_ids' => $ids]);
            $updated++;
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'susunan'])
            ->with('success', $updated > 0
                ? "Saran pembagian anggota diterima: {$updated} jabatan diperbarui."
                : 'Tidak ada saran yang bisa diterapkan (data anggota atau jabatan tidak cocok).');
    }

    public function deleteSusunan(int $id, int $susunanId): RedirectResponse
    {
        $susunan = KepanitiaanSusunan::where('kepanitiaan_id', $id)->findOrFail($susunanId);
        $susunan->delete();

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $id, 'tab' => 'susunan'])
            ->with('success', 'Jabatan panitia berhasil dihapus.');
    }

    // ── Lampiran III: Pengawas Ruang Ujian ───────────────────────────────────

    public function storePengawas(Request $request, int $id, KepanitiaanPengawasAccountService $accountService): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'nama' => ['required', 'string', 'max:255'],
            'nip_nuptk' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:120'],
        ]);

        $pengawas = $sk->pengawas()->create([
            'teacher_id' => $validated['teacher_id'] ?? null,
            'nama' => trim($validated['nama']),
            'nip_nuptk' => $validated['nip_nuptk'] ?? '-',
            'keterangan' => trim((string) ($validated['keterangan'] ?? '')) ?: 'Pengawas Ruang Ujian',
            'urutan' => (int) $sk->pengawas()->max('urutan') + 1,
        ]);

        $akun = $accountService->ensureAccountForPengawas($pengawas);
        $msg = $akun['created']
            ? "Pengawas ruang ujian berhasil ditambahkan. Akun login otomatis dibuat (username: {$akun['user']->username}, password default: {$akun['password']})."
            : "Pengawas ruang ujian berhasil ditambahkan dan terhubung ke akun pengawas ({$akun['user']->username}).";

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'pengawas'])
            ->with('success', $msg);
    }

    public function syncPengawasFromAnggota(int $id, KepanitiaanPengawasAccountService $accountService): RedirectResponse
    {
        $sk = Kepanitiaan::with(['anggota', 'pengawas'])->findOrFail($id);
        $existingNames = $sk->pengawas->pluck('nama')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $nextUrutan = (int) $sk->pengawas()->max('urutan') + 1;
        $added = 0;

        foreach ($sk->anggota as $ang) {
            if (in_array(mb_strtolower(trim($ang->nama)), $existingNames, true)) {
                continue;
            }
            $sk->pengawas()->create([
                'teacher_id' => $ang->teacher_id,
                'nama' => $ang->nama,
                'nip_nuptk' => $ang->nip_nuptk ?: '-',
                'keterangan' => 'Pengawas Ruang Ujian',
                'urutan' => $nextUrutan++,
            ]);
            $added++;
        }

        $sk->load('pengawas');
        $sync = $accountService->syncAllForKepanitiaan($sk);

        $parts = ["{$added} pengawas baru disalin dari daftar anggota panitia"];
        if ($sync['created'] > 0) {
            $parts[] = "{$sync['created']} akun pengawas dibuat otomatis (password default: ".KepanitiaanPengawasAccountService::DEFAULT_PASSWORD.')';
        }
        if ($sync['linked'] > 0) {
            $parts[] = "{$sync['linked']} terhubung ke akun yang sudah ada";
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'pengawas'])
            ->with('success', implode(', ', $parts).'.');
    }

    public function syncAkunPengawas(int $id, KepanitiaanPengawasAccountService $accountService): RedirectResponse
    {
        $sk = Kepanitiaan::with('pengawas')->findOrFail($id);
        $sync = $accountService->syncAllForKepanitiaan($sk);

        if ($sync['created'] === 0 && $sync['linked'] === 0) {
            $msg = 'Seluruh pengawas pada SK ini sudah terhubung dengan akun pengawas.';
        } else {
            $parts = [];
            if ($sync['created'] > 0) {
                $parts[] = "{$sync['created']} akun pengawas baru dibuat (password default: ".KepanitiaanPengawasAccountService::DEFAULT_PASSWORD.')';
            }
            if ($sync['linked'] > 0) {
                $parts[] = "{$sync['linked']} pengawas dihubungkan ke akun yang sudah ada";
            }
            $msg = 'Sinkronisasi selesai: '.implode(', ', $parts).'.';
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'pengawas'])
            ->with('success', $msg);
    }

    public function applyPembagianPengawasAi(Request $request, int $id): RedirectResponse
    {
        $sk = Kepanitiaan::findOrFail($id);

        $validated = $request->validate([
            'items' => ['required', 'string'],
        ]);

        $items = json_decode($validated['items'], true);
        if (! is_array($items) || $items === []) {
            return redirect()
                ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'pengawas'])
                ->with('error', 'Saran pembagian pengawas tidak valid. Generate ulang terlebih dahulu.');
        }

        $pengawasMap = $sk->pengawas()->get()->keyBy('id');
        $updated = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $pengawas = $pengawasMap->get((int) ($item['pengawas_id'] ?? 0));
            $keterangan = trim((string) ($item['keterangan'] ?? ''));
            if ($pengawas === null || $keterangan === '') {
                continue;
            }
            $pengawas->update(['keterangan' => mb_substr($keterangan, 0, 120)]);
            $updated++;
        }

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $sk->id, 'tab' => 'pengawas'])
            ->with('success', $updated > 0
                ? "Saran pembagian pengawas diterima: {$updated} pengawas diperbarui."
                : 'Tidak ada saran yang bisa diterapkan.');
    }

    public function deletePengawas(int $id, int $pengawasId): RedirectResponse
    {
        $pengawas = KepanitiaanPengawas::where('kepanitiaan_id', $id)->findOrFail($pengawasId);
        $pengawas->delete();

        return redirect()
            ->route('cbt.admin.kepanitiaan.show', ['id' => $id, 'tab' => 'pengawas'])
            ->with('success', 'Pengawas berhasil dihapus.');
    }

    // ── Live Preview & Download PDF SK Panitia (Batang Tubuh + Lampiran I–III) ─

    public function generateAi(Request $request, int $id, KepanitiaanAiService $ai): JsonResponse
    {
        $sk = Kepanitiaan::with(['academicYear', 'academicSemester', 'anggota', 'susunan'])->findOrFail($id);

        $validated = $request->validate([
            'bagian' => ['required', 'string', 'in:'.implode(',', KepanitiaanAiService::BAGIAN)],
            'konteks' => ['nullable', 'array'],
            'konteks.judul_sk' => ['nullable', 'string', 'max:255'],
            'konteks.singkatan' => ['nullable', 'string', 'max:30'],
            'konteks.sumber_anggaran' => ['nullable', 'string', 'max:255'],
            'konteks.tahun_pelajaran' => ['nullable', 'string', 'max:30'],
            'konteks.nama_pengawas' => ['nullable', 'string', 'max:255'],
            'konteks.tugas_kepanitiaan' => ['nullable', 'string', 'max:180'],
            'konteks.kelompok' => ['nullable', 'string', 'max:20'],
            'konteks.kode' => ['nullable', 'string', 'max:10'],
        ]);

        try {
            $data = $ai->generate($request->user(), $sk, $validated['bagian'], $validated['konteks'] ?? []);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Kepanitiaan AI generate failed: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi layanan Gemini AI. Silakan coba lagi.',
            ], 422);
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function preview(int $id): View
    {
        $sk = Kepanitiaan::with([
            'academicYear',
            'academicSemester',
            'examType',
            'anggota',
            'susunan',
            'pengawas.user',
        ])->findOrFail($id);

        return view('documents.sk_panitia_pdf', [
            'sk' => $sk,
            'setting' => AppSetting::instance(),
            'anggotaMap' => $sk->anggota->keyBy('id'),
            'susunanInti' => $sk->susunan->where('kelompok', 'inti')->values(),
            'susunanKoordinator' => $sk->susunan->where('kelompok', 'koordinator')->values(),
            'forPdf' => false,
        ]);
    }

    public function downloadPdf(int $id): Response
    {
        $sk = Kepanitiaan::with([
            'academicYear',
            'academicSemester',
            'examType',
            'anggota',
            'susunan',
            'pengawas.user',
        ])->findOrFail($id);

        $setting = AppSetting::instance();
        $anggotaMap = $sk->anggota->keyBy('id');
        $susunanInti = $sk->susunan->where('kelompok', 'inti')->values();
        $susunanKoordinator = $sk->susunan->where('kelompok', 'koordinator')->values();

        $namaFile = 'SK-Panitia-'.Str::slug($sk->judul_sk).'.pdf';

        return app(DocumentPdfService::class)->download(
            view('documents.sk_panitia_pdf', [
                'sk' => $sk,
                'setting' => $setting,
                'anggotaMap' => $anggotaMap,
                'susunanInti' => $susunanInti,
                'susunanKoordinator' => $susunanKoordinator,
            ]),
            $namaFile
        );
    }

    /**
     * Pecah input teks polos per baris, atau pertahankan sebagai satu blok HTML
     * bila berasal dari editor rich-text TinyMCE.
     *
     * @return list<string>
     */
    private function splitLines(?string $raw): array
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }

        if (preg_match('/<(p|ol|ul|li|br|strong|em|u|table|div)\b/i', $raw) === 1) {
            return [$raw];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }
}
