<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;

use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\User;
use App\Services\DocumentPdfService;
use App\Services\DocumentPrintService;
use App\Services\DocumentRosterService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Pencetakan dokumen ujian (FR-OP-03): kartu peserta, daftar hadir, berita acara,
 * kartu meja/pengawas, pakta integritas, dan jadwal pengawas. Controller impor/
 * ekspor dokumen ada di DocumentController pada namespace yang sama.
 */
class DocumentPrintController extends Controller
{
    protected DocumentPrintService $printService;

    protected DocumentRosterService $roster;

    protected DocumentPdfService $pdf;

    public function __construct(
        DocumentPrintService $printService,
        DocumentRosterService $roster,
        DocumentPdfService $pdf
    ) {
        $this->printService = $printService;
        $this->roster = $roster;
        $this->pdf = $pdf;
    }

    /**
     * Print Kartu Peserta (FR-OP-03).
     *
     * Set peserta datang dari penyaring (kelas dan/atau ruang+sesi) atau id eksplisit,
     * keduanya bisa ditulis ulang di URL. Tanpa keduanya tidak ada peserta yang dicetak
     * — `Student::limit(50)` versi lama menyisipkan 50 siswa acak ke dokumen resmi.
     */
    public function printKartuPeserta(Request $request): View|Response
    {
        $filter = $this->penyaring($request);
        $view = $this->printService->renderKartuPeserta(
            $this->roster->punyaPenyaring($filter) ? $this->roster->peserta($filter) : []
        );

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'kartu-peserta.pdf');
        }

        return $view;
    }

    /**
     * Kelas untuk pemilih kartu peserta (kaskade Cbtcetak::getKelas).
     */
    public function referensiKelas(Request $request): JsonResponse
    {
        $schedule = $request->filled('scheduleId') ? ExamSchedule::find($request->input('scheduleId')) : null;

        return response()->json([
            'success' => true,
            'data' => $this->roster->kelas($schedule)->map(fn (Classroom $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'level' => $c->level,
                'students_count' => (int) $c->students_count,
            ])->values(),
        ]);
    }

    /**
     * Peserta untuk pemilih kartu peserta (kaskade Cbtcetak::getSiswaKelas/getSiswaRuang).
     */
    public function referensiSiswa(Request $request): JsonResponse
    {
        $filter = $this->penyaring($request);

        if (! $this->roster->punyaPenyaring($filter)) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih kelas atau ruang & sesi terlebih dahulu.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => array_map(fn (array $p) => [
                'id' => $p['student']->id,
                'participant_number' => $p['student']->participant_number,
                'nis' => $p['student']->nis,
                'nisn' => $p['student']->nisn,
                'name' => $p['student']->name,
                'class_name' => $p['student']->classroom?->name,
                'room_name' => $p['room']?->name,
                'session_name' => $p['session']?->name,
                'seat_number' => $p['seat_number'],
            ], $this->roster->peserta($filter)),
        ]);
    }

    /**
     * @return array{ids: array<int, mixed>, kelas_id: int|null, room_id: int|null, session_id: int|null}
     */
    protected function penyaring(Request $request): array
    {
        $ids = $request->input('student_ids', []);

        return [
            'ids' => is_array($ids) ? $ids : [$ids],
            'kelas_id' => $request->input('kelas_id'),
            'room_id' => $request->input('room_id'),
            'session_id' => $request->input('session_id'),
        ];
    }

    /**
     * Print Daftar Hadir Peserta (FR-OP-03).
     */
    public function printDaftarHadir(Request $request, int $scheduleId): View|Response
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $view = $this->printService->renderDaftarHadir(
            $schedule,
            $this->ruang($request),
            $this->sesi($request),
            $this->kelas($request)
        );

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'daftar-hadir-'.$scheduleId.'.pdf');
        }

        return $view;
    }

    /**
     * Print Berita Acara Ujian (FR-OP-03).
     */
    public function printBeritaAcara(Request $request, int $scheduleId): View|Response
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $view = $this->printService->renderBeritaAcara(
            $schedule,
            $this->ruang($request),
            $this->sesi($request),
            $request->input('proctor_name'),
            $request->input('supervisor_nip'),
            $request->input('notes')
        );

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'berita-acara-'.$scheduleId.'.pdf');
        }

        return $view;
    }

    /**
     * Print Kartu Meja per peserta (port Cbtcetak::kartuMeja, FR-OP-03).
     */
    public function printKartuMeja(Request $request, int $scheduleId): View|Response
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $view = $this->printService->renderKartuMeja($schedule, $this->ruang($request), $this->sesi($request));

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'kartu-meja-'.$scheduleId.'.pdf');
        }

        return $view;
    }

    /**
     * Print Pakta Integritas Peserta (port Cbtcetak::paktaIntegritas, FR-OP-03).
     */
    public function printPaktaIntegritas(Request $request, int $scheduleId): View|Response
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $view = $this->printService->renderPaktaIntegritas(
            $schedule,
            $this->ruang($request),
            $this->sesi($request),
            $request->input('tanggal'),
            $request->input('koordinator_name')
        );

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'pakta-integritas-'.$scheduleId.'.pdf');
        }

        return $view;
    }

    /**
     * Print Kartu Pengawas Ruang (port Cbtcetak::kartuPengawas, FR-OP-03).
     */
    public function printKartuPengawas(Request $request, int $scheduleId): View|Response
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $view = $this->printService->renderKartuPengawas($schedule);

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'kartu-pengawas-'.$scheduleId.'.pdf');
        }

        return $view;
    }

    /**
     * Print Daftar Peserta Ujian per ruang/sesi (port Cbtcetak::pesertaUjian, FR-OP-03).
     */
    public function printPesertaUjian(Request $request, int $scheduleId): View|Response
    {
        $schedule = ExamSchedule::findOrFail($scheduleId);
        $view = $this->printService->renderPesertaUjian(
            $schedule,
            $this->ruang($request),
            $this->sesi($request),
            $request->input('koordinator_name')
        );

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'daftar-peserta-ujian-'.$scheduleId.'.pdf');
        }

        return $view;
    }

    /**
     * Print Kartu Meja per filter peserta (tanpa jadwal) — padanan cetak
     * interaktif kartumeja yang hanya memilih kelas/ruang.
     */
    public function printKartuMejaPeserta(Request $request): View|Response
    {
        $filter = $this->penyaring($request);
        $view = view('documents.kartu_meja', [
            'peserta' => $this->roster->punyaPenyaring($filter) ? $this->roster->peserta($filter) : [],
            'app' => AppSetting::instance(),
        ]);

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'kartu-meja.pdf');
        }

        return $view;
    }

    /**
     * Print Pakta Integritas pribadi (bukan per jadwal) — padanan cetak
     * interaktif paktaintegritas yang diisi data user yang login.
     */
    public function printPaktaDiri(Request $request): View|Response
    {
        $view = view('documents.pakta_diri', [
            'user' => $request->user(),
            'app' => AppSetting::instance(),
        ]);

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'pakta-integritas.pdf');
        }

        return $view;
    }

    /**
     * Print Kartu Pengawas untuk daftar pengawas terpilih (user ids) —
     * padanan cetak interaktif kartupengawas.
     */
    public function printKartuPengawasPilih(Request $request): View|Response
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? $ids : [$ids];

        $pengawas = User::query()
            ->whereIn('role', ['guru', 'pengawas', 'panitia', 'admin'])
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get();

        $view = view('documents.kartu_pengawas_pilih', [
            'pengawas' => $pengawas,
            'app' => AppSetting::instance(),
        ]);

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'kartu-pengawas.pdf');
        }

        return $view;
    }

    /**
     * Print Jadwal Tugas Pengawas — padanan cetak interaktif pengawas.
     * Baris dialokasikan server-side dari ExamProctorAllocation (sama dengan
     * endpoint AJAX jadwal_pengawas), bukan dari query yang dipercaya klien.
     */
    public function printJadwalPengawas(Request $request): View|Response
    {
        $rows = ExamProctorAllocation::with([
                'schedule.questionBank.subject',
                'examRoom',
                'examSession',
                'teacher',
            ])
            ->whereHas('schedule', fn ($q) => $q->whereIn('status', ['active', 'completed']))
            ->when($request->filled('schedule_id'), fn ($q) => $q->where('exam_schedule_id', $request->input('schedule_id')))
            ->when($request->filled('room_id'), fn ($q) => $q->where('exam_room_id', $request->input('room_id')))
            ->orderBy('exam_schedule_id')
            ->get()
            ->filter(fn ($a) => $a->schedule && $a->examRoom && $a->examSession)
            ->map(fn ($a) => [
                'schedule_id' => $a->exam_schedule_id,
                'schedule_title' => $a->schedule->title,
                'subject' => $a->schedule->questionBank?->subject?->name ?? $a->schedule->title,
                'date' => format_tanggal_id($a->schedule->start_time, 'l, d/m/Y'),
                'start_time' => $a->schedule->start_time?->format('H:i'),
                'end_time' => $a->schedule->end_time?->format('H:i'),
                'room_name' => $a->examRoom->name,
                'session_name' => $a->examSession->name,
                'nama' => $a->teacher?->name ?? 'Pengawas Ruang',
                'nip' => $a->teacher?->nip,
            ])
            ->values();

        $view = view('documents.jadwal_pengawas', [
            'rows' => $rows,
            'app' => AppSetting::instance(),
        ]);

        if ($request->query('format') === 'pdf') {
            return $this->pdf->download($view, 'jadwal-pengawas.pdf', 'landscape');
        }

        return $view;
    }

    /**
     * Penyaring ruang/sesi: hanya id yang benar-benar ada; id asing menghasilkan null
     * sehingga dokumen mencetak seluruh ruang, bukan gagal senyap.
     */
    protected function ruang(Request $request): ?ExamRoom
    {
        return $request->filled('room_id') ? ExamRoom::find($request->input('room_id')) : null;
    }

    protected function sesi(Request $request): ?ExamSession
    {
        return $request->filled('session_id') ? ExamSession::find($request->input('session_id')) : null;
    }

    protected function kelas(Request $request): ?Classroom
    {
        $kelasId = $request->input('kelas_id') ?: $request->input('kelas');

        return !empty($kelasId) ? Classroom::find($kelasId) : null;
    }
}
