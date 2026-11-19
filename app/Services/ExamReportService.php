<?php

namespace App\Services;

use App\Models\ExamOfficialReport;
use App\Models\StudentExamAllocation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Penyimpanan berkas & penurunan data Berita Acara untuk arsip laporan (port CI4 Laporan).
 *
 * CI4 menurunkan nama mapel/ruang/sesi dari DB tetapi membiarkan angka peserta dan
 * daftar absen datang apa adanya dari klien, serta menyimpan berkas hasil unggah
 * tanpa validasi pada jalur update. Di sini keduanya ditegakkan server-side.
 */
class ExamReportService
{
    public const REASONS = ['Sakit', 'Ijin', 'Tanpa Berita', 'Lainnya'];

    public const UPLOAD_DIR = 'uploads/laporan';

    /**
     * Jenis berkas yang tidak boleh tersaji dari folder unggahan, apa pun isinya.
     */
    private const BERBAHAYA = ['php', 'phar', 'phtml', 'pl', 'py', 'js', 'cgi', 'sh', 'htaccess', 'html', 'htm', 'svg', 'xhtml', 'shtml'];

    /**
     * Simpan berkas ke public/uploads/laporan dengan nama acak.
     */
    public function store(UploadedFile $file, string $prefix = 'laporan'): string
    {
        $dir = public_path(self::UPLOAD_DIR);

        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        // Nama dibuat server dan ekstensinya diambil dari ISI berkas. `mimes:pdf` /
        // `image` sudah memeriksa isi di lapisan request, tapi menamai hasil dengan
        // getClientOriginalExtension() membuat PDF/HTML poliglot tersimpan sebagai
        // .laporan-x.html dan skripnya berjalan ketika laporan itu dibuka.
        $ekstensi = strtolower((string) $file->guessExtension());

        if ($ekstensi === '' || in_array($ekstensi, self::BERBAHAYA, true)) {
            throw new \InvalidArgumentException('Jenis berkas laporan tidak dikenal atau tidak boleh disimpan.');
        }

        $name = $prefix.'_'.date('Ymd').'_'.Str::random(24).'.'.$ekstensi;
        $file->move($dir, $name);

        return self::UPLOAD_DIR.'/'.$name;
    }

    /**
     * Hanya berkas di bawah folder arsip yang boleh dihapus aplikasi — mencegah
     * path traversal seperti pada CI4 L:993/1151.
     */
    public function delete(?string $relativePath): void
    {
        if (! $relativePath || ! Str::startsWith($relativePath, self::UPLOAD_DIR.'/')) {
            return;
        }

        $absolute = public_path($relativePath);

        if (File::exists($absolute) && is_file($absolute)) {
            File::delete($absolute);
        }
    }

    public function deleteAllFiles(ExamOfficialReport $report): void
    {
        $this->delete($report->attachment_path);

        foreach ($report->photos() as $photo) {
            $this->delete($photo);
        }
    }

    public function url(?string $relativePath): ?string
    {
        return $relativePath ? asset($relativePath) : null;
    }

    /**
     * Berita Acara dibatasi satu per jadwal+ruang+sesi+tanggal. CI4 mencocokkan ini
     * dengan LIKE substring atas kolom JSON (L:611) yang pecah bila urutan kunci berubah.
     */
    public function findDuplicateBeritaAcara(array $attributes, ?int $ignoreId = null): ?ExamOfficialReport
    {
        return ExamOfficialReport::query()
            ->where('document_type', ExamOfficialReport::TYPE_BERITA_ACARA)
            ->where('exam_schedule_id', $attributes['exam_schedule_id'])
            ->where('exam_room_id', $attributes['exam_room_id'])
            ->where('exam_session_id', $attributes['exam_session_id'])
            ->whereDate('exam_date', $attributes['exam_date'])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->first();
    }

    /**
     * Susun angka + isi Berita Acara dari data master, bukan dari kiriman klien.
     *
     * @param  array<string, mixed>  $input  hasil validasi controller
     * @return array<string, mixed>
     */
    public function buildBeritaAcaraPayload(array $input): array
    {
        $schedule = $input['schedule'];
        $room = $input['room'];
        $session = $input['session'];

        $absences = collect($input['absences'] ?? [])
            ->map(fn (array $row) => [
                'student_id' => $row['student_id'] ?? null,
                'participant_number' => $row['participant_number'] ?? null,
                'name' => $row['name'] ?? null,
                'class_name' => $row['class_name'] ?? null,
                'reason' => in_array($row['reason'] ?? '', self::REASONS, true) ? $row['reason'] : 'Tanpa Berita',
                'note' => ($row['reason'] ?? null) === 'Lainnya' ? ($row['note'] ?? null) : null,
            ])
            ->values();

        $expected = max(0, (int) ($input['expected_count'] ?? 0));
        $absent = $absences->count();

        return [
            'schedule_title' => $schedule->title,
            'subject' => $schedule->questionBank?->subject?->name,
            'exam_type' => $schedule->examType?->name,
            'room' => $room->name,
            'room_code' => $room->code,
            'session' => $session->name,
            'session_code' => $session->code,
            'date' => $input['exam_date'],
            'start_time' => $input['start_time'],
            'end_time' => $input['end_time'],
            'expected' => $expected,
            'present' => max(0, $expected - $absent),
            'absent' => $absent,
            'absences' => $absences->all(),
            'supervisors' => $input['supervisors'] ?? [],
            'obstacles' => $input['obstacles'] ?? null,
            'solutions' => $input['solutions'] ?? null,
        ];
    }

    /**
     * Absen harus benar-benar siswa yang duduk pada ruang+sesi tersebut (CI4 L:574-577).
     *
     * @return array<int, string> daftar pesan kesalahan per baris
     */
    public function validateAbsences(int $scheduleId, int $roomId, int $sessionId, array $absences): array
    {
        $studentIds = collect($absences)
            ->pluck('student_id')
            ->filter()
            ->all();

        if ($studentIds === []) {
            return [];
        }

        $allocated = StudentExamAllocation::query()
            ->whereIn('student_id', $studentIds)
            ->where('exam_room_id', $roomId)
            ->where('exam_session_id', $sessionId)
            ->pluck('student_id')
            ->all();

        $foreign = array_diff($studentIds, $allocated);

        return array_map(
            fn ($id) => "Siswa #{$id} tidak terdaftar pada ruang dan sesi tersebut.",
            array_values($foreign)
        );
    }
}
