<?php

namespace App\Actions\Exam;

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Pelanggaran bertingkat (port CI4 Cbt::hitungPelanggaran yang menyimpan JSON
 * {ringan,sedang,berat} pada cbt_siswa.pelanggaran).
 *
 * Beda dengan CI4 dan sengaja: tingkat diturunkan server dari jenis peristiwa,
 * bukan dikirim klien, sehingga manipulasi JS tidak bisa mengubah 'tab_switch'
 * menjadi pelanggaran ringan.
 */
class CatatPelanggaranAction
{
    /**
     * @param  Carbon|null  $terjadiPada  Waktu peristiwa menurut perangkat klien (sudah
     *                                    dibatasi oleh pemanggilnya). Null = sekarang, untuk
     *                                    jalur web yang mengirim pelanggaran seketika.
     * @return array{log: ExamActivityLog, dihitung: bool, tingkat: ?string, diblokir: bool}
     */
    public function execute(
        ExamAttempt $attempt,
        string $eventType,
        array $payload = [],
        ?string $ipAddress = null,
        ?Carbon $terjadiPada = null
    ): array {
        $terjadiPada = $terjadiPada ?? Carbon::now();
        $tingkat = ExamAttempt::tierForEvent($eventType);

        if ($tingkat === null) {
            throw new InvalidArgumentException("Jenis pelanggaran tidak dikenal: {$eventType}.");
        }

        // Pelanggaran hanya dinilai selama sesi berjalan. Attempt blocked/completed/
        // not_started tetap dicatat untuk audit tetapi tidak mengubah counter —
        // kalau tidak, attempt selesai bisa "ternoda" pelanggaran pasca-ujian dan
        // attempt terkunci bisa menaikkan hitungan tanpa batas.
        if ($attempt->status !== 'in_progress') {
            return [
                'log' => $this->catat($attempt, $eventType, $payload + ['status_saat_ini' => $attempt->status], $ipAddress, $terjadiPada),
                'dihitung' => false,
                'tingkat' => null,
                'diblokir' => false,
            ];
        }

        // Saklar CI4 cbt_jadwal.pelanggaran: monitoring mati = peristiwa dicatat, tidak dinilai.
        if ($attempt->examSchedule?->monitor_pelanggaran === false) {
            return [
                'log' => $this->catat($attempt, $eventType, $payload + ['monitoring_dimatikan' => true], $ipAddress, $terjadiPada),
                'dihitung' => false,
                'tingkat' => null,
                'diblokir' => false,
            ];
        }

        if ($this->baruSajaDicatat($attempt, $terjadiPada)) {
            return [
                'log' => $this->catat($attempt, $eventType, $payload + ['deduplikat' => true], $ipAddress, $terjadiPada),
                'dihitung' => false,
                'tingkat' => $tingkat,
                'diblokir' => false,
            ];
        }

        $diblokir = DB::transaction(function () use ($attempt, $tingkat) {
            $attempt->increment(ExamAttempt::TIER_COLUMNS[$tingkat]);
            $attempt->increment('violations_count');

            $attempt->refresh();

            if (! $attempt->examSchedule?->auto_block_violations) {
                return false;
            }

            $ambang = (int) config('cbt.security.max_violations', 5);

            if ($attempt->violations_count < $ambang) {
                return false;
            }

            $attempt->update([
                'status' => 'blocked',
                'proctor_note' => "Terkunci otomatis: {$attempt->violations_count} pelanggaran "
                    ."({$attempt->violations_ringan} ringan, {$attempt->violations_sedang} sedang, {$attempt->violations_berat} berat).",
            ]);

            return true;
        });

        return [
            'log' => $this->catat($attempt, $eventType, $payload, $ipAddress, $terjadiPada),
            'dihitung' => true,
            'tingkat' => $tingkat,
            'diblokir' => $diblokir,
        ];
    }

    private function catat(ExamAttempt $attempt, string $eventType, array $payload, ?string $ipAddress, Carbon $terjadiPada): ExamActivityLog
    {
        return ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'student_id' => $attempt->student_id,
            'event_type' => $eventType,
            'payload' => $payload,
            'ip_address' => $ipAddress,
            'occurred_at' => $terjadiPada,
        ]);
    }

    /**
     * window blur dan visibilitychange menyala beruntun untuk satu perpindahan jendela;
     * tanpa batas ini satu kali alt-tab dihitung dua pelanggaran. Hanya peristiwa sesama
     * pelanggaran yang dihitung — log aktivitas lain (membuka soal, ragu-ragu) tidak ikut memblokir.
     *
     * Jendela dihitung mundur dari waktu peristiwa, bukan dari jam server: klien Exam Browser
     * menumpuk peristiwa saat offline dan mengirimnya sekaligus, jadi semua baris tiba di detik
     * yang sama padahal peristiwa aslinya berjauhan.
     */
    private function baruSajaDicatat(ExamAttempt $attempt, Carbon $terjadiPada): bool
    {
        $detik = (int) config('cbt.security.violation_dedupe_seconds', 3);

        if ($detik <= 0) {
            return false;
        }

        return ExamActivityLog::query()
            ->where('exam_attempt_id', $attempt->id)
            ->whereIn('event_type', array_keys(ExamAttempt::VIOLATION_EVENTS))
            ->where('occurred_at', '>=', $terjadiPada->copy()->subSeconds($detik))
            ->exists();
    }
}
