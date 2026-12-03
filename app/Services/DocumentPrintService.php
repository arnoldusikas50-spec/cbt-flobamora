<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use Illuminate\Contracts\View\View;

/**
 * Penyaji dokumen resmi pelaksanaan ujian (FR-OP-03).
 *
 * Kop dan identitas penanda tangan selalu bersumber dari Pengaturan Aplikasi dan
 * penugasan pengawas, tidak pernah dari query string. CI4 menyimpan kop pada tiga
 * tabel (cbt_kop_absensi/cbt_kop_berita/cbt_kop_kartu) yang halaman penyimpanannya
 * hanya stub kosong, sehingga yang tercetak adalah nama sekolah yang diketik siapa pun
 * yang membuka URL cetak.
 */
class DocumentPrintService
{
    /**
     * Render Kartu Peserta Ujian (FR-OP-03).
     *
     * Baris datang dari DocumentRosterService: peserta + alokasi ruang/sesi/meja yang
     * dipakai kartu, supaya kartu yang dicetak sesuai dengan kursi ujian anak tersebut.
     *
     * @param  array<int, array{student: Student, room: ?ExamRoom, session: ?ExamSession, seat_number: string|null}>  $peserta
     */
    public function renderKartuPeserta(array $peserta): View
    {
        return view('documents.kartu_peserta', [
            'peserta' => $peserta,
            'app' => AppSetting::instance(),
        ]);
    }

    /**
     * Render Daftar Hadir Peserta Ujian (FR-OP-03).
     */
    public function renderDaftarHadir(
        ExamSchedule $schedule,
        ?ExamRoom $room = null,
        ?ExamSession $session = null,
        ?Classroom $classroom = null
    ): View {
        $attempts = $schedule->attempts()
            ->with('student')
            ->when($room, fn ($q) => $q->where('exam_room_id', $room->id))
            ->when($session, fn ($q) => $q->where('exam_session_id', $session->id))
            ->when($classroom, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('classroom_id', $classroom->id)))
            ->orderBy('id')
            ->get();

        return view('documents.daftar_hadir', [
            'schedule' => $schedule,
            'room' => $room,
            'session' => $session,
            'classroom' => $classroom,
            'attempts' => $attempts,
            'app' => AppSetting::instance(),
            'pengawas' => $this->pengawas($schedule, $room, $session),
            'tempatTanggal' => $this->tempatTanggal($schedule),
        ]);
    }

    /**
     * Render Berita Acara Pelaksanaan Ujian (FR-OP-03).
     */
    public function renderBeritaAcara(
        ExamSchedule $schedule,
        ?ExamRoom $room = null,
        ?ExamSession $session = null,
        ?string $proctorName = null,
        ?string $supervisorNip = null,
        ?string $notes = null
    ): View {
        $attempts = $schedule->attempts()
            ->when($room, fn ($q) => $q->where('exam_room_id', $room->id))
            ->when($session, fn ($q) => $q->where('exam_session_id', $session->id))
            ->get();

        $presentCount = $attempts->whereIn('status', ['in_progress', 'completed'])->count();
        $absentCount = max(0, $attempts->count() - $presentCount);
        $pengawas = $this->pengawas($schedule, $room, $session);
        $app = AppSetting::instance();

        return view('documents.berita_acara', [
            'schedule' => $schedule,
            'room' => $room,
            'session' => $session,
            'proctorName' => $proctorName ?: $pengawas['nama'],
            'supervisorNip' => $supervisorNip ?: ($proctorName ? null : $pengawas['nip']),
            'presentCount' => $presentCount,
            'absentCount' => $absentCount,
            'notes' => $notes ?: 'Ujian berjalan tertib, aman, dan lancar.',
            'app' => $app,
            'kepala' => ['nama' => $app->headmaster_name, 'nip' => $app->headmaster_nip],
            'tempatTanggal' => $this->tempatTanggal($schedule),
        ]);
    }

    /**
     * Resolve peserta yang teralokasi pada jadwal (prioritas alokasi, fallback attempt).
     *
     * @return array<int, array{student: ?Student, room: ?ExamRoom, session: ?ExamSession, seat_number: ?string}>
     */
    protected function resolvePeserta(ExamSchedule $schedule, ?ExamRoom $room = null, ?ExamSession $session = null): array
    {
        // Prioritas: pakai alokasi ruang/sesi bila ada; fallback: attempt sesi ujian.
        $hasAlokasi = StudentExamAllocation::query()
            ->when($room, fn ($q) => $q->where('exam_room_id', $room->id))
            ->when($session, fn ($q) => $q->where('exam_session_id', $session->id))
            ->exists();

        if (! $hasAlokasi) {
            return $schedule->attempts()
                ->with('student')
                ->when($room, fn ($q) => $q->where('exam_room_id', $room->id))
                ->when($session, fn ($q) => $q->where('exam_session_id', $session->id))
                ->orderBy('id')
                ->get()
                ->map(fn ($attempt) => [
                    'student' => $attempt->student,
                    'room' => $attempt->examRoom,
                    'session' => $attempt->examSession,
                    'seat_number' => null,
                ])
                ->all();
        }

        $allocations = StudentExamAllocation::query()
            ->with(['student', 'examRoom', 'examSession'])
            ->when($room, fn ($q) => $q->where('exam_room_id', $room->id))
            ->when($session, fn ($q) => $q->where('exam_session_id', $session->id))
            ->orderBy('student_id')
            ->get();

        return $allocations
            ->map(fn (StudentExamAllocation $allocation) => [
                'student' => $allocation->student,
                'room' => $allocation->examRoom,
                'session' => $allocation->examSession,
                'seat_number' => $allocation->seat_number,
            ])
            ->all();
    }

    /**
     * Render Kartu Meja (nomor meja per peserta) — port dari Cbtcetak::kartuMeja.
     */
    public function renderKartuMeja(ExamSchedule $schedule, ?ExamRoom $room = null, ?ExamSession $session = null): View
    {
        return view('documents.kartu_meja', [
            'schedule' => $schedule,
            'room' => $room,
            'peserta' => $this->resolvePeserta($schedule, $room, $session),
            'app' => AppSetting::instance(),
        ]);
    }

    /**
     * Render Pakta Integritas Peserta Ujian — port dari Cbtcetak::paktaIntegritas.
     */
    public function renderPaktaIntegritas(
        ExamSchedule $schedule,
        ?ExamRoom $room = null,
        ?ExamSession $session = null,
        ?string $tanggalTandaTangan = null,
        ?string $koordinatorName = null
    ): View {
        $app = AppSetting::instance();

        return view('documents.pakta_integritas', [
            'schedule' => $schedule,
            'room' => $room,
            'peserta' => $this->resolvePeserta($schedule, $room, $session),
            'tanggal' => format_tanggal_id($schedule->start_time ?? now()),
            'tempatTanggal' => $tanggalTandaTangan ?: $this->tempatTanggal($schedule),
            'koordinator' => $this->koordinator($koordinatorName, $app),
            'app' => $app,
        ]);
    }

    /**
     * Render Kartu Pengawas Ruang — port dari Cbtcetak::kartuPengawas.
     */
    public function renderKartuPengawas(ExamSchedule $schedule): View
    {
        $pengawas = ExamProctorAllocation::query()
            ->with(['teacher', 'examRoom', 'examSession'])
            ->where('exam_schedule_id', $schedule->id)
            ->orderBy('id')
            ->get();

        return view('documents.kartu_pengawas', [
            'schedule' => $schedule,
            'pengawas' => $pengawas,
            'app' => AppSetting::instance(),
        ]);
    }

    /**
     * Render Daftar Peserta Ujian per ruang/sesi — port dari Cbtcetak::pesertaUjian.
     */
    public function renderPesertaUjian(
        ExamSchedule $schedule,
        ?ExamRoom $room = null,
        ?ExamSession $session = null,
        ?string $koordinatorName = null
    ): View {
        $app = AppSetting::instance();

        return view('documents.peserta_ujian', [
            'schedule' => $schedule,
            'room' => $room,
            'session' => $session,
            'peserta' => $this->resolvePeserta($schedule, $room, $session),
            'koordinator' => $this->koordinator($koordinatorName, $app),
            'app' => $app,
            'tempatTanggal' => $this->tempatTanggal($schedule),
        ]);
    }

    /**
     * Nama + NIP pengawas ruang untuk blok tanda tangan.
     *
     * Diambil dari penugasan pengawas pada ruang/sesi yang sama dengan isi dokumen supaya
     * nama tidak perlu diketik lewat URL; jatuh ke proktor pada Pengaturan Aplikasi bila
     * jadwal belum punya penugasan.
     *
     * @return array{nama: ?string, nip: ?string}
     */
    protected function pengawas(ExamSchedule $schedule, ?ExamRoom $room = null, ?ExamSession $session = null): array
    {
        $alokasi = ExamProctorAllocation::query()
            ->with('teacher')
            ->where('exam_schedule_id', $schedule->id)
            ->when($room, fn ($q) => $q->where('exam_room_id', $room->id))
            ->when($session, fn ($q) => $q->where('exam_session_id', $session->id))
            ->orderBy('id')
            ->get();

        if ($alokasi->isNotEmpty()) {
            return [
                'nama' => $alokasi->pluck('teacher.name')->filter()->implode(', ') ?: null,
                'nip' => $alokasi->pluck('teacher.nip')->filter()->first() ?: null,
            ];
        }

        $app = AppSetting::instance();

        return ['nama' => $app->proctor_name ?: null, 'nip' => $app->proctor_nip ?: null];
    }

    /**
     * Penanda tangan panitia. NIP hanya dipakai bila namanya tidak ditimpa, supaya
     * nama kiriman klien tidak berpasangan dengan NIP orang lain.
     *
     * @return array{nama: ?string, nip: ?string}
     */
    protected function koordinator(?string $nama, AppSetting $app): array
    {
        if (! empty($nama)) {
            return ['nama' => $nama, 'nip' => null];
        }

        return [
            'nama' => $app->proctor_name ?: $app->headmaster_name ?: null,
            'nip' => $app->proctor_name ? ($app->proctor_nip ?: null) : ($app->headmaster_nip ?: null),
        ];
    }

    /**
     * "Kota, 31 Oktober 2026" — tanggal pelaksanaan, bukan tanggal browser.
     */
    protected function tempatTanggal(ExamSchedule $schedule): string
    {
        $app = AppSetting::instance();
        $kota = collect([$app->city, $app->district])->filter()->first();
        $tanggal = format_tanggal_id($schedule->start_time ?? now());

        return ($kota ? $kota.', ' : '').$tanggal;
    }
}
