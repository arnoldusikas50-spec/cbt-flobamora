<?php

namespace App\Http\Controllers;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\ExamOfficialReport;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\DailyExamReportService;
use App\Services\DocumentPdfService;
use App\Services\ExamReportService;
use App\Services\ProctorScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Arsip laporan pelaksanaan ujian + laporan harian — port CI4 app/Controllers/Laporan.php.
 *
 * Berbeda dengan CI4, angka kehadiran, identitas peserta, dan nama ruang/mapel selalu
 * diturunkan dari data master di server, dan hak verifikasi (approve/reject) ditegakkan
 * di sini, bukan di tampilan.
 */
class ExamReportController extends Controller
{
    public function __construct(
        private readonly ExamReportService $files,
        private readonly DailyExamReportService $daily,
        private readonly DocumentPdfService $pdf,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $reports = ExamOfficialReport::query()
            ->with(['schedule.questionBank.subject', 'examRoom', 'examSession', 'uploader', 'approver'])
            ->visibleTo($user)
            ->when($request->filled('document_type'), fn ($q) => $q->where('document_type', $request->input('document_type')))
            ->when($request->has('status') && $request->input('status') !== '', fn ($q) => $q->where('status', (int) $request->input('status')))
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('exam_date', $request->input('tanggal')))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->input('q').'%'))
            ->latest('created_at')
            ->limit(500)
            ->get();

        $periode = $this->periodeLabel();

        return view('cbt.admin.laporan.index', [
            'reports' => $reports,
            'types' => ExamOfficialReport::TYPES,
            'reasons' => ExamReportService::REASONS,
            'canApprove' => ExamOfficialReport::canApprove($user),
            'periode' => $periode,
            'pakta' => $this->paktaMilik($user, $periode),
            // Deep-link dari Laporan Harian: ?ba=1&tanggal=&schedule_id=&room_id=&session_id=
            // membuka langsung modal Berita Acara dengan sesi terisi.
            'prefillBa' => $request->boolean('ba') ? [
                'tanggal' => $request->query('tanggal'),
                'schedule_id' => (int) $request->query('schedule_id'),
                'room_id' => (int) $request->query('room_id'),
                'session_id' => (int) $request->query('session_id'),
            ] : null,
        ]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $report = $this->visibleReport($request, $id);

        return response()->json([
            'success' => true,
            'data' => $this->present($report),
        ]);
    }

    /**
     * Daftar jadwal yang berlangsung pada satu tanggal (kaskade form Berita Acara).
     */
    public function jadwalPadaTanggal(Request $request): JsonResponse
    {
        $validated = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);

        $scope = ProctorScope::resolve($request->user());

        $schedules = ExamSchedule::query()
            ->with(['questionBank.subject', 'examType'])
            ->whereDate('start_time', $validated['tanggal'])
            ->whereIn('status', ['active', 'completed'])
            ->orderBy('jam_ke')
            ->orderBy('title')
            ->get()
            ->filter(fn (ExamSchedule $s) => $scope->allowsSchedule($s->id))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $schedules->map(fn (ExamSchedule $s) => [
                'schedule_id' => $s->id,
                'title' => $s->title,
                'subject' => $s->questionBank?->subject?->name,
                'exam_type' => $s->examType?->name,
                'start_time' => $s->start_time?->format('H:i'),
                'end_time' => $s->end_time?->format('H:i'),
            ])->values(),
        ]);
    }

    /**
     * Pasangan ruang + sesi yang benar-benar terpakai pada sebuah jadwal.
     */
    public function ruangSesiPadaJadwal(Request $request, int $scheduleId): JsonResponse
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);

        $user = $request->user();
        $scope = ProctorScope::resolve($user);
        $allowed = $scope->pairsForSchedule($schedule->id);

        $pairs = collect($this->daily->roomSessionPairs($schedule))
            ->when(! $scope->unrestricted, fn ($c) => $c->filter(
                fn (array $p) => collect($allowed)->contains(
                    fn (array $a) => $a['room'] === $p['room'] && $a['session'] === $p['session']
                )
            ))
            ->map(function (array $pair) use ($schedule, $request, $user) {
                $existing = ExamOfficialReport::query()
                    ->where('document_type', ExamOfficialReport::TYPE_BERITA_ACARA)
                    ->where('exam_schedule_id', $schedule->id)
                    ->where('exam_room_id', $pair['room'])
                    ->where('exam_session_id', $pair['session'])
                    ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('exam_date', $request->input('tanggal')))
                    ->first();

                return [
                    'room_id' => $pair['room'],
                    'room_name' => $pair['room_name'],
                    'session_id' => $pair['session'],
                    'session_name' => $pair['session_name'],
                    'existing_report_id' => $existing?->id,
                    'can_edit' => $existing === null || $existing->isEditableBy($user),
                ];
            });

        return response()->json(['success' => true, 'data' => $pairs->values()]);
    }

    /**
     * Daftar peserta pada ruang + sesi (basis kolom absen Berita Acara).
     */
    public function rosterSesi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'room_id' => ['required', 'integer', 'exists:exam_rooms,id'],
            'session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
        ]);

        $this->authorizeProctorPair(
            $request->user(),
            (int) $validated['schedule_id'],
            (int) $validated['room_id'],
            (int) $validated['session_id']
        );

        $students = $this->daily->roster(
            ExamSchedule::find($validated['schedule_id']),
            (int) $validated['room_id'],
            (int) $validated['session_id']
        );

        return response()->json([
            'success' => true,
            'jml_seharusnya' => $students->count(),
            'data' => $students->map(fn (Student $s) => [
                'student_id' => $s->id,
                'participant_number' => $s->participant_number,
                'name' => $s->name,
                'nis' => $s->nis,
                'class_name' => $s->classroom?->name,
            ])->values(),
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'document_type' => ['required', Rule::in(ExamOfficialReport::TYPES)],
            'file_laporan' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'file_laporan.required' => 'Berkas laporan wajib diunggah.',
            'file_laporan.mimes' => 'Berkas laporan harus berformat PDF.',
            'file_laporan.max' => 'Ukuran berkas laporan maksimal 5 MB.',
        ], ['file_laporan' => 'berkas laporan']);

        if (in_array($validated['document_type'], [ExamOfficialReport::TYPE_BERITA_ACARA, ExamOfficialReport::TYPE_PAKTA_INTEGRITAS], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Berita Acara dan Pakta Integritas diisi lewat formulir masing-masing, bukan unggahan berkas.',
            ], 422);
        }

        try {
            $path = $this->files->store($validated['file_laporan'], 'laporan');
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        try {
            ExamOfficialReport::create([
                'user_id' => $user->id,
                'document_type' => $validated['document_type'],
                'title' => $validated['judul'],
                'description' => $validated['keterangan'],
                'attachment_path' => $path,
                'status' => ExamOfficialReport::STATUS_CHECKING,
                'reported_at' => now(),
            ]);
        } catch (Throwable $e) {
            $this->files->delete($path);
            Log::error('laporan.upload: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyimpan laporan.'], 500);
        }

        return response()->json(['success' => true, 'message' => 'Laporan berhasil diunggah.']);
    }

    public function storeBeritaAcara(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate($this->beritaAcaraRules());

        $this->authorizeProctorPair(
            $user,
            (int) $validated['schedule_id'],
            (int) $validated['room_id'],
            (int) $validated['session_id']
        );

        $context = $this->beritaAcaraContext($validated);
        $payload = $this->beritaAcaraPayload($context, $validated);

        $duplicate = $this->files->findDuplicateBeritaAcara($this->duplicateKeys($context));

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => $duplicate->isEditableBy($user)
                    ? 'Berita Acara untuk jadwal, ruang, sesi, dan tanggal tersebut sudah ada. Gunakan tombol ubah bila perlu dikoreksi.'
                    : 'Berita Acara untuk sesi ini sudah diisi oleh '.($duplicate->uploader?->name ?? 'pengguna lain').' dan tidak dapat Anda ubah. Hubungi panitia untuk melakukan koreksi.',
            ], 422);
        }

        try {
            $paths = $this->simpanFoto($validated);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        try {
            $report = ExamOfficialReport::create($this->atributBeritaAcara(
                $user, $context, $payload, $paths, $validated
            ));
        } catch (Throwable $e) {
            array_map(fn (?string $p) => $this->files->delete($p), $paths);
            Log::error('laporan.berita_acara: '.$e->getMessage());

            // Unique index dedup_key: request paralel yang lolos cek duplikat
            // tetap mendapat penolakan yang bisa dipahami, bukan error 500.
            if ($e instanceof QueryException && str_contains($e->getMessage(), 'dedup_key')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Berita Acara untuk jadwal, ruang, sesi, dan tanggal tersebut baru saja dibuat oleh pengguna lain.',
                ], 422);
            }

            return response()->json(['success' => false, 'message' => 'Gagal menyimpan berita acara.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berita Acara berhasil disimpan.',
            'data' => $this->present($report),
        ]);
    }

    public function updateBeritaAcara(Request $request, int $id): JsonResponse
    {
        $report = ExamOfficialReport::findOrFail($id);
        $this->authorizeEdit($request->user(), $report);

        $validated = $request->validate($this->beritaAcaraRules());

        // Satuan dokumen (jadwal+ruang+sesi+tanggal) immutable: "koreksi" tidak boleh
        // menyelinapkan pemindahan dokumen ke satuan lain — buat Berita Acara baru.
        if ((int) $validated['schedule_id'] !== (int) $report->exam_schedule_id
            || (int) $validated['room_id'] !== (int) $report->exam_room_id
            || (int) $validated['session_id'] !== (int) $report->exam_session_id
            || $validated['exam_date'] !== $report->exam_date?->toDateString()) {
            abort(422, 'Jadwal, ruang, sesi, dan tanggal Berita Acara tidak dapat diubah. Buat Berita Acara baru untuk satuan yang berbeda.');
        }

        $this->authorizeProctorPair(
            $request->user(),
            (int) $report->exam_schedule_id,
            (int) $report->exam_room_id,
            (int) $report->exam_session_id
        );

        $context = $this->beritaAcaraContext($validated);
        $payload = $this->beritaAcaraPayload($context, $validated);

        $duplicate = $this->files->findDuplicateBeritaAcara(
            $this->duplicateKeys($context),
            $report->id
        );

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => $duplicate->isEditableBy($request->user())
                    ? "Berita Acara tersebut sudah tercatat pada laporan #{$duplicate->id}."
                    : "Sesi ini sudah memiliki Berita Acara pada laporan #{$duplicate->id} yang tidak dapat Anda ubah.",
            ], 422);
        }

        try {
            $baru = $this->simpanFoto($validated);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $lama = [$report->photo_1, $report->photo_2, $report->photo_3];
        $paths = $this->gantikanFoto($lama, $baru);

        try {
            $report->update($this->atributBeritaAcara(
                $request->user(), $context, $payload, $paths, $validated
            ));
        } catch (Throwable $e) {
            array_map(fn (?string $p) => $this->files->delete($p), $baru);
            Log::error('laporan.berita_acara_update: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal memperbarui berita acara.'], 500);
        }

        foreach ($lama as $i => $lamaFoto) {
            if ($baru[$i] !== null && $lamaFoto !== null) {
                $this->files->delete($lamaFoto);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Berita Acara diperbarui. Status dikembalikan ke penelaahan.',
            'data' => $this->present($report->fresh()),
        ]);
    }

    public function storePakta(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate($this->paktaRules());

        $periode = $this->periodeLabel();

        if ($existing = $this->paktaMilik($user, $periode)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah membuat Pakta Integritas pada periode ini. Setiap pengguna hanya memiliki satu Pakta per periode.',
                'existing_id' => $existing->id,
            ], 422);
        }

        $content = $this->paktaContent($validated, $user, $periode);

        try {
            $report = ExamOfficialReport::create([
                'user_id' => $user->id,
                'document_type' => ExamOfficialReport::TYPE_PAKTA_INTEGRITAS,
                'title' => 'Pakta Integritas - '.$content['nama'].' - '.now()->format('d/m/Y'),
                'description' => 'Pakta Integritas Pelaksanaan Ujian',
                'content' => $content,
                'status' => ExamOfficialReport::STATUS_CHECKING,
                'exam_date' => $content['tanggal_pelaksanaan'],
                'reported_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('laporan.pakta: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyimpan Pakta Integritas.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pakta Integritas berhasil disimpan.',
            'data' => $this->present($report),
        ]);
    }

    public function updatePakta(Request $request, int $id): JsonResponse
    {
        $report = ExamOfficialReport::findOrFail($id);
        $this->authorizeEdit($request->user(), $report);

        $user = $request->user();
        $validated = $request->validate($this->paktaRules());
        $periode = $report->content['periode'] ?? $this->periodeLabel();

        $report->update([
            'content' => $this->paktaContent($validated, $user, $periode),
            'title' => 'Pakta Integritas - '.$validated['nama'].' - '.now()->format('d/m/Y'),
            'exam_date' => $validated['tanggal_pelaksanaan'],
            'status' => ExamOfficialReport::STATUS_CHECKING,
            'approved_by' => null,
            'approved_at' => null,
            'correction_reason' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pakta Integritas diperbarui.',
            'data' => $this->present($report->fresh()),
        ]);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $this->authorizeVerifier($request->user());
        $report = ExamOfficialReport::findOrFail($id);

        if ($report->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Laporan ini sudah disetujui.'], 422);
        }

        // Laporan berstatus "perlu perbaikan" harus diperbaiki dan disubmit ulang
        // (kembali ke penelaahan) sebelum dapat disetujui.
        if ($report->status !== ExamOfficialReport::STATUS_CHECKING) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya laporan berstatus penelaahan yang dapat disetujui. Laporan yang dikembalikan harus diperbaiki terlebih dahulu.',
            ], 422);
        }

        // Verifikasi harus independen: admin boleh menyetujui laporannya sendiri,
        // panitia tidak — laporannya harus diperiksa orang lain.
        if (! $request->user()->hasRole('admin') && $report->user_id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan tidak dapat disetujui oleh pengunggahnya sendiri. Mintalah panitia atau admin lain untuk memverifikasi.',
            ], 422);
        }

        $report->update([
            'status' => ExamOfficialReport::STATUS_APPROVED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'correction_reason' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan disetujui.',
            'data' => $this->present($report->fresh()),
        ]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $this->authorizeVerifier($request->user());

        $validated = $request->validate([
            'alasan' => ['required', 'string', 'max:1000'],
        ], [], ['alasan' => 'alasan perbaikan']);

        $report = ExamOfficialReport::findOrFail($id);

        if ($report->isApproved()) {
            return response()->json(['success' => false, 'message' => 'Laporan yang sudah disetujui tidak dapat dikembalikan.'], 422);
        }

        $report->update([
            'status' => ExamOfficialReport::STATUS_CORRECTION,
            'approved_by' => null,
            'approved_at' => null,
            'correction_reason' => $validated['alasan'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Laporan dikembalikan untuk diperbaiki.',
            'data' => $this->present($report->fresh()),
        ]);
    }

    public function delete(Request $request, int $id): JsonResponse
    {
        $report = ExamOfficialReport::findOrFail($id);

        if (! $report->isDeletableBy($request->user())) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak menghapus laporan ini.',
            ], 403);
        }

        $this->files->deleteAllFiles($report);
        $report->delete();

        return response()->json(['success' => true, 'message' => 'Laporan dan berkasnya dihapus dari arsip.']);
    }

    public function cetak(Request $request, int $id): View|Response
    {
        $report = $this->visibleReport($request, $id);

        abort_unless($report->content !== null, 404, 'Laporan ini tidak memiliki isian formulir untuk dicetak.');

        $data = [
            'report' => $report,
            'attachmentUrl' => $this->files->url($report->attachment_path),
            'photoUrls' => array_map(fn (?string $p) => $this->files->url($p), $report->photos()),
            'app' => AppSetting::instance(),
        ];

        if ($request->query('format') === 'pdf') {
            $pdfView = $report->document_type === ExamOfficialReport::TYPE_PAKTA_INTEGRITAS
                ? 'documents.pakta_arsip'
                : 'documents.berita_acara_arsip';

            return $this->pdf->download(view($pdfView, $data), 'laporan-'.$report->id.'.pdf');
        }

        return view('documents.arsip_preview', $data);
    }

    public function harian(Request $request): View
    {
        $this->authorizeVerifier($request->user());

        $tanggalTersedia = ExamSchedule::query()
            ->whereIn('status', ['active', 'completed'])
            ->whereNotNull('start_time')
            ->selectRaw('DATE(start_time) as tgl')
            ->distinct()
            ->orderByDesc('tgl')
            ->limit(10)
            ->pluck('tgl')
            ->values()
            ->all();

        $today = now()->toDateString();
        $requested = $request->query('tanggal');
        // Regex saja tidak cukup: 2026-02-30 lolos pola tapi bukan tanggal
        // nyata — cekdate menolaknya supaya tidak rollover senyap ke Maret.
        $valid = is_string($requested)
            && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $requested, $m) === 1
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
        $tanggal = $valid
            ? $requested
            : (in_array($today, $tanggalTersedia, true) ? $today : ($tanggalTersedia[0] ?? $today));

        return view('cbt.admin.laporan.harian', [
            'tanggal' => $tanggal,
            'tanggalTersedia' => $tanggalTersedia,
            'alasan' => ExamReportService::REASONS,
        ]);
    }

    public function harianData(Request $request): JsonResponse
    {
        $this->authorizeVerifier($request->user());

        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ], [
            'tanggal.required' => 'Tanggal laporan wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ], ['tanggal' => 'tanggal laporan']);

        try {
            return response()->json([
                'success' => true,
                'data' => $this->harianArray($validated['tanggal']),
            ]);
        } catch (Throwable $e) {
            Log::error('laporan.harian: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Gagal menyusun laporan harian.'], 500);
        }
    }

    public function cetakHarian(Request $request): View|Response
    {
        abort_unless(
            ExamOfficialReport::canApprove($request->user()),
            403,
            'Cetak laporan harian hanya untuk admin dan panitia.'
        );

        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        $view = view('documents.laporan_harian', [
            'laporan' => $this->harianArray($validated['tanggal']),
            'app' => AppSetting::instance(),
        ]);

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'laporan-harian-'.$validated['tanggal'].'.pdf', 'landscape');
        }

        return $view;
    }

    /**
     * @return array<string, mixed>
     */
    private function harianArray(string $tanggal): array
    {
        $laporan = $this->daily->build($tanggal);

        // Token jadwal tidak boleh ikut ke layar maupun hasil cetak.
        $laporan['jadwal'] = collect($laporan['jadwal'])->map(fn (ExamSchedule $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'subject' => $s->questionBank?->subject?->name,
            'start_time' => $s->start_time?->format('H:i'),
            'end_time' => $s->end_time?->format('H:i'),
        ])->values()->all();

        return $laporan;
    }

    // ── helper ────────────────────────────────────────────────────────────────

    private function visibleReport(Request $request, int $id): ExamOfficialReport
    {
        $report = ExamOfficialReport::with([
            'schedule.questionBank.subject', 'examRoom', 'examSession', 'uploader', 'approver',
        ])->findOrFail($id);

        abort_unless($report->isVisibleTo($request->user()), 403, 'Laporan ini bukan milik Anda.');

        return $report;
    }

    private function authorizeVerifier(User $user): void
    {
        abort_unless(
            ExamOfficialReport::canApprove($user),
            403,
            'Hanya admin atau panitia yang dapat menyetujui atau mengembalikan laporan.'
        );
    }

    private function authorizeEdit(User $user, ExamOfficialReport $report): void
    {
        abort_unless($report->isEditableBy($user), 403, 'Laporan sudah disetujui atau bukan milik Anda.');
    }

    /**
     * Berita Acara hanya boleh diisi oleh pengawas yang ditugaskan pada pasangan
     * jadwal+ruang+sesi tersebut (atau admin/panitia yang tidak dibatasi scope).
     * Sama seperti monitor ujian — tanpa penugasan, daftar pasangan kosong dan
     * akses ditolak, bukan dibuka ke seluruh ruangan.
     */
    private function authorizeProctorPair(User $user, int $scheduleId, int $roomId, int $sessionId): void
    {
        abort_unless(
            ProctorScope::resolve($user)->allowsAttempt($scheduleId, $roomId, $sessionId),
            403,
            'Anda tidak ditugaskan sebagai pengawas untuk ruang dan sesi ini.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ExamOfficialReport $report): array
    {
        return [
            'id' => $report->id,
            'document_type' => $report->document_type,
            'title' => $report->title,
            'description' => $report->description,
            'status' => $report->status,
            'status_label' => match ($report->status) {
                ExamOfficialReport::STATUS_APPROVED => 'Disetujui',
                ExamOfficialReport::STATUS_CORRECTION => 'Perlu Perbaikan',
                default => 'Penelaahan',
            },
            'exam_date' => $report->exam_date?->toDateString(),
            'schedule_id' => $report->exam_schedule_id,
            'room_id' => $report->exam_room_id,
            'session_id' => $report->exam_session_id,
            'proctor_name' => $report->proctor_name,
            'expected_count' => $report->expected_count,
            'present_count' => $report->present_count,
            'absent_count' => $report->absent_count,
            'schedule_title' => $report->schedule?->title,
            'room_name' => $report->examRoom?->name,
            'session_name' => $report->examSession?->name,
            'uploader_name' => $report->uploader?->name,
            'approver_name' => $report->approver?->name,
            'approved_at' => $report->approved_at?->format('d/m/Y H:i'),
            'correction_reason' => $report->correction_reason,
            'attachment_url' => $this->files->url($report->attachment_path),
            'photo_urls' => array_map(fn (?string $p) => $this->files->url($p), $report->photos()),
            'content' => $report->content,
            'created_at' => $report->created_at?->format('d/m/Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function beritaAcaraRules(): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:exam_schedules,id'],
            'room_id' => ['required', 'integer', 'exists:exam_rooms,id'],
            'session_id' => ['required', 'integer', 'exists:exam_sessions,id'],
            'exam_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'proctor_name' => ['nullable', 'string', 'max:150'],
            'supervisor_nip' => ['nullable', 'string', 'max:50'],
            'absences' => ['nullable', 'array'],
            'absences.*.student_id' => ['required', 'integer', 'distinct'],
            'absences.*.reason' => ['required', Rule::in(ExamReportService::REASONS)],
            'absences.*.note' => ['nullable', 'string', 'max:255'],
            'supervisors' => ['nullable', 'array'],
            'supervisors.*.name' => ['required', 'string', 'max:150'],
            'supervisors.*.nip' => ['nullable', 'string', 'max:50'],
            'obstacles' => ['nullable', 'string', 'max:2000'],
            'solutions' => ['nullable', 'string', 'max:2000'],
            'foto_1' => ['nullable', 'image', 'max:5120'],
            'foto_2' => ['nullable', 'image', 'max:5120'],
            'foto_3' => ['nullable', 'image', 'max:5120'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function beritaAcaraContext(array $validated): array
    {
        $schedule = ExamSchedule::with('questionBank.subject')->findOrFail($validated['schedule_id']);

        abort_unless(
            in_array($schedule->status, ['active', 'completed'], true),
            422,
            'Berita Acara hanya dapat diisi untuk jadwal yang aktif atau telah selesai.'
        );

        // Tanggal Berita Acara adalah tanggal pelaksanaan jadwal, bukan tanggal
        // bebas pilihan — tanggal lain membuat laporan harian melewatkan satuan
        // ini dan dokumen tercatat sebagai "yatim" di tanggal yang salah.
        $tanggalJadwal = $schedule->start_time?->toDateString();

        abort_if(
            $tanggalJadwal !== null && $validated['exam_date'] !== $tanggalJadwal,
            422,
            'Tanggal Berita Acara harus sama dengan tanggal pelaksanaan jadwal ('.$tanggalJadwal.').'
        );

        return [
            'schedule' => $schedule,
            'room' => ExamRoom::findOrFail($validated['room_id']),
            'session' => ExamSession::findOrFail($validated['session_id']),
            'exam_date' => $validated['exam_date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function beritaAcaraPayload(array $context, array $validated): array
    {
        $peserta = $this->daily->roster(
            $context['schedule'],
            $context['room']->id,
            $context['session']->id
        )->keyBy('id');

        // Absen hanya sah untuk siswa pada roster sesi ini — roster sudah menerapkan
        // cakupan kelas jadwal, jadi cek di sini tidak bisa lolos lalu hilang diam-diam.
        $asing = collect($validated['absences'] ?? [])
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->reject(fn (int $id) => $peserta->has($id))
            ->values();

        if ($asing->isNotEmpty()) {
            abort(422, implode(' ', $asing
                ->map(fn (int $id) => "Siswa #{$id} tidak terdaftar pada ruang dan sesi tersebut.")
                ->all()));
        }

        $absences = collect($validated['absences'] ?? [])
            ->map(function (array $row) use ($peserta) {
                $student = $peserta->get((int) ($row['student_id'] ?? 0));

                if (! $student) {
                    return null;
                }

                return [
                    'student_id' => $student->id,
                    'participant_number' => $student->participant_number,
                    'name' => $student->name,
                    'class_name' => $student->classroom?->name,
                    'reason' => $row['reason'] ?? 'Tanpa Berita',
                    'note' => $row['note'] ?? null,
                ];
            })
            ->filter()
            ->unique('student_id')
            ->sortBy('participant_number')
            ->values()
            ->all();

        $payload = $this->files->buildBeritaAcaraPayload([
            'schedule' => $context['schedule'],
            'room' => $context['room'],
            'session' => $context['session'],
            'exam_date' => $context['exam_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'expected_count' => $peserta->count(),
            'absences' => $absences,
            'supervisors' => $validated['supervisors'] ?? [],
            'obstacles' => $validated['obstacles'] ?? null,
            'solutions' => $validated['solutions'] ?? null,
        ]);

        $payload['proctor_name'] = $validated['proctor_name'] ?? $this->namaPengawas(
            $context['schedule'],
            $context['room'],
            $context['session']
        );

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function duplicateKeys(array $context): array
    {
        return [
            'exam_schedule_id' => $context['schedule']->id,
            'exam_room_id' => $context['room']->id,
            'exam_session_id' => $context['session']->id,
            'exam_date' => $context['exam_date'],
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $payload
     * @param  array<int, string|null>  $paths
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function atributBeritaAcara(User $user, array $context, array $payload, array $paths, array $validated): array
    {
        return [
            'exam_schedule_id' => $context['schedule']->id,
            'exam_room_id' => $context['room']->id,
            'exam_session_id' => $context['session']->id,
            'user_id' => $user->id,
            'document_type' => ExamOfficialReport::TYPE_BERITA_ACARA,
            'title' => 'Berita Acara - '.($payload['subject'] ?? $context['schedule']->title),
            'description' => trim(collect([$payload['room'], $payload['session'], $payload['obstacles']])
                ->filter()
                ->implode(' / ')),
            'proctor_name' => $payload['proctor_name'],
            'supervisor_nip' => $validated['supervisor_nip'] ?? null,
            'expected_count' => $payload['expected'],
            'present_count' => $payload['present'],
            'absent_count' => $payload['absent'],
            'notes' => $payload['obstacles'],
            'photo_1' => $paths[0] ?? null,
            'photo_2' => $paths[1] ?? null,
            'photo_3' => $paths[2] ?? null,
            'content' => $payload,
            'status' => ExamOfficialReport::STATUS_CHECKING,
            // Kunci dedup untuk unique index: hanya Berita Acara yang mengisinya,
            // sehingga jenis dokumen lain tetap boleh berulang pada sesi sama.
            'dedup_key' => implode('-', [
                $context['schedule']->id,
                $context['room']->id,
                $context['session']->id,
                $context['exam_date'],
            ]),
            // Setiap perubahan kembali ke penelaahan: jejak persetujuan dan
            // alasan koreksi lama tidak boleh ikut terbawa (paritas updatePakta).
            'approved_by' => null,
            'approved_at' => null,
            'correction_reason' => null,
            'exam_date' => $context['exam_date'],
            'reported_at' => now(),
        ];
    }

    /**
     * Unggah maksimal tiga dokumentasi foto; validasi sama persis antara pembuatan dan perubahan.
     *
     * @param  array<string, mixed>  $validated
     * @return array<int, string|null>
     */
    private function simpanFoto(array $validated): array
    {
        $paths = [];

        try {
            foreach (['foto_1' => 'ba1', 'foto_2' => 'ba2', 'foto_3' => 'ba3'] as $field => $prefix) {
                $file = $validated[$field] ?? null;
                $paths[] = $file instanceof UploadedFile
                    ? $this->files->store($file, $prefix)
                    : null;
            }
        } catch (\Throwable $e) {
            // Berkas yang sudah terlanjur tersimpan tidak boleh jadi yatim.
            array_map(fn (?string $p) => $this->files->delete($p), $paths);
            throw $e;
        }

        return $paths;
    }

    /**
     * Foto baru menggantikan berkas pada slot yang sama; slot tanpa unggahan baru dipertahankan.
     *
     * @param  array<int, string|null>  $lama
     * @param  array<int, string|null>  $baru
     * @return array<int, string|null>
     */
    private function gantikanFoto(array $lama, array $baru): array
    {
        $slot = [];

        foreach ([0, 1, 2] as $i) {
            $slot[$i] = $baru[$i] ?? $lama[$i] ?? null;
        }

        return $slot;
    }

    private function namaPengawas(ExamSchedule $schedule, ExamRoom $room, ExamSession $session): string
    {
        $alokasi = ExamProctorAllocation::query()
            ->with('teacher')
            ->where('exam_schedule_id', $schedule->id)
            ->where('exam_room_id', $room->id)
            ->where('exam_session_id', $session->id)
            ->get();

        return $alokasi->pluck('teacher.name')->filter()->implode(', ') ?: 'Pengawas Ruang';
    }

    /**
     * @return array<string, mixed>
     */
    private function paktaRules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'nip' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'instansi' => ['nullable', 'string', 'max:150'],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:100'],
            'tempat' => ['nullable', 'string', 'max:150'],
            'tanggal_pelaksanaan' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function paktaContent(array $validated, User $user, string $periode): array
    {
        return [
            'nama' => $validated['nama'],
            'nip' => $validated['nip'] ?? Teacher::where('user_id', $user->id)->value('nip'),
            'jabatan' => $validated['jabatan'] ?? $user->role,
            'instansi' => $validated['instansi'] ?? (AppSetting::instance()->school_name ?: config('app.name')),
            'no_hp' => $validated['no_hp'] ?? null,
            'email' => $validated['email'] ?? $user->email,
            'provinsi' => $validated['provinsi'] ?? null,
            'kota' => $validated['kota'] ?? null,
            'tempat' => $validated['tempat'] ?? null,
            'tanggal_pelaksanaan' => $validated['tanggal_pelaksanaan'],
            'tanggal_ttd' => format_tanggal_id(now()),
            'periode' => $periode,
        ];
    }

    private function periodeLabel(): string
    {
        $tahun = AcademicYear::where('is_active', true)->first();
        $semester = AcademicSemester::where('is_active', true)->first();

        $label = $tahun?->name ?? ($tahun ? "Tahun {$tahun->year}" : 'periode aktif');

        return $semester ? $label.' / '.$semester->semester : $label;
    }

    private function paktaMilik(User $user, ?string $periode = null): ?ExamOfficialReport
    {
        $milik = ExamOfficialReport::query()
            ->where('user_id', $user->id)
            ->where('document_type', ExamOfficialReport::TYPE_PAKTA_INTEGRITAS)
            ->latest('created_at')
            ->get();

        if ($periode === null) {
            return $milik->first();
        }

        return $milik->first(fn (ExamOfficialReport $r) => ($r->content['periode'] ?? null) === $periode);
    }
}
