<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Services\DocumentPdfService;
use App\Services\DocumentPrintService;
use App\Services\DocumentRosterService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DocumentController extends Controller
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
            $this->sesi($request)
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
}
