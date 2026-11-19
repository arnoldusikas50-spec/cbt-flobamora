<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Halaman "Alokasi Waktu" — port dari CI4 Cbtalokasi.
 *
 * CI4 memetakan jadwal ujian ke slot jam (jam_ke) di dalam setiap sesi, lalu
 * menampilkan perkiraan waktu pelaksanaan per mapel. Di Laravel, jadwal sudah
 * punya jendela waktu sendiri (start_time/end_time/duration_minutes), jadi
 * jam_ke di sini hanya menentukan slot urutan ke-N di dalam jendela sesi.
 */
class AlokasiWaktuController extends Controller
{
    /**
     * Tampilkan tabel alokasi: baris = jadwal ujian, kolom = sesi ujian.
     */
    public function index(Request $request): View
    {
        $sessions = ExamSession::orderBy('start_time')->orderBy('code')->get();

        $tanggal = $request->query('tanggal');

        $schedules = ExamSchedule::with(['questionBank.subject', 'examType'])
            ->when($tanggal, fn ($q) => $q->whereDate('start_time', $tanggal))
            ->orderBy('start_time')
            ->orderBy('jam_ke')
            ->get();

        // Daftar tanggal distinct untuk filter.
        $tanggalList = ExamSchedule::query()
            ->selectRaw('DISTINCT DATE(start_time) as tgl')
            ->orderBy('tgl')
            ->pluck('tgl')
            ->filter()
            ->values();

        // Nama kelas dari scope bank soal, di-resolve sekali agar hemat query.
        $classroomIds = $schedules->flatMap(function ($s) {
            $scope = $s->questionBank?->classrooms_scope;

            return is_array($scope) ? $scope : [];
        })->unique()->filter();

        $classroomNames = Classroom::whereIn('id', $classroomIds)->pluck('name', 'id');

        $rows = $schedules->map(function ($s) use ($classroomNames) {
            $scope = $s->questionBank?->classrooms_scope;
            $kelas = is_array($scope)
                ? collect($scope)->map(fn ($id) => $classroomNames[$id] ?? null)->filter()->values()
                : collect();

            return [
                'schedule'  => $s,
                'mapel'     => $s->questionBank?->subject?->name ?? $s->questionBank?->name ?? '—',
                'kode_mapel'=> $s->questionBank?->subject?->code ?? '',
                'bank'      => $s->questionBank?->name ?? '—',
                'jenis'     => $s->examType?->name ?? '—',
                'kelas'     => $kelas->implode(', ') ?: '—',
                'jam_ke'    => max(1, (int) $s->jam_ke),
                'tanggal'   => $s->start_time?->format('Y-m-d'),
            ];
        });

        // Kelompokkan per tanggal agar mirip tampilan CI4 (Hari & Tanggal).
        $groups = $rows->groupBy('tanggal')->sortKeys();

        return view('cbt.admin.exam.alokasi_waktu', [
            'sessions'     => $sessions,
            'groups'       => $groups,
            'tanggalList'  => $tanggalList,
            'tanggal'      => $tanggal,
            'maxJamKe'     => max(1, (int) $rows->max('jam_ke')),
        ]);
    }

    /**
     * Simpan jam_ke untuk sejumlah jadwal (form biasa, bukan JSON seperti CI4).
     */
    public function save(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jam_ke'   => 'required|array',
            'jam_ke.*' => 'integer|min:1|max:24',
        ], [
            'jam_ke.required' => 'Tidak ada alokasi yang disimpan.',
        ]);

        // Kunci array adalah id jadwal — pastikan benar-benar milik jadwal ujian
        // supaya input tak dikenal tidak pernah menyentuh tabel.
        $valid = ExamSchedule::whereIn('id', array_keys($validated['jam_ke']))
            ->pluck('id')
            ->all();

        DB::transaction(function () use ($validated, $valid) {
            foreach ($valid as $id) {
                ExamSchedule::where('id', $id)->update([
                    'jam_ke' => (int) $validated['jam_ke'][$id],
                ]);
            }
        });

        $count = count($valid);

        return redirect()
            ->back()
            ->with('success', $count > 0
                ? "Alokasi waktu berhasil disimpan untuk {$count} jadwal."
                : 'Tidak ada alokasi yang disimpan.');
    }

    /**
     * Hitung pembagian slot waktu dalam satu sesi (pindai JS di CI4:
     * hitungAlokasi). Dipakai oleh view untuk menampilkan kolom perkiraan.
     *
     * @return array<int, array{start:string,end:string}> index 1-based
     */
    public static function splitSession(ExamSession $session, int $maxJamKe): array
    {
        $maxJamKe = max(1, $maxJamKe);

        $start = Carbon::parse($session->start_time);
        $end   = Carbon::parse($session->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            return [];
        }

        $totalMinutes   = $start->diffInMinutes($end);
        $perSlot        = $totalMinutes / $maxJamKe;
        $slots          = [];

        for ($i = 1; $i <= $maxJamKe; $i++) {
            $slotStart = $start->copy()->addMinutes((int) round(($i - 1) * $perSlot));
            $slotEnd   = $start->copy()->addMinutes((int) round($i * $perSlot));

            $slots[$i] = [
                'start' => $slotStart->format('H:i'),
                'end'   => $slotEnd->format('H:i'),
            ];
        }

        return $slots;
    }
}
