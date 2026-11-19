<?php

namespace App\Actions\Praktik;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\Student;
use App\Services\PraktikKetersediaanService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Mulai atau lanjutkan pengerjaan ujian praktik (port CbtPraktikHasilModel::mulaiUjian).
 *
 * CI4 memeriksa ketersediaan di luar transaksi lalu menyisipkan hasil tanpa kunci, jadi
 * dua klik "Mulai" bisa melahirkan dua baris hasil untuk satu siswa. Di sini pembacaan
 * ulang dan penyisipan berada dalam satu transaksi.
 */
class MulaiPraktikAction
{
    public function __construct(private readonly PraktikKetersediaanService $ketersediaan) {}

    public function execute(
        Praktik $praktik,
        Student $student,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): PraktikHasil {
        $gerbang = $this->ketersediaan->periksa($praktik, $student);

        if (! $gerbang['available'] || (! $gerbang['can_start'] && ! $gerbang['can_continue'])) {
            throw new InvalidArgumentException($gerbang['message']);
        }

        return DB::transaction(function () use ($praktik, $student, $ipAddress, $userAgent) {
            $hasil = PraktikHasil::query()
                ->where('praktik_id', $praktik->id)
                ->where('siswa_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($hasil) {
                if ($hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
                    throw new InvalidArgumentException('Anda sudah menyelesaikan ujian ini.');
                }

                // waktu_mulai sengaja tidak digeser: durasi tetap dihitung sejak mulai pertama.
                $hasil->catatAktivitas('mulai_ujian', ['mode' => 'lanjut'], $ipAddress, $userAgent);

                return $hasil;
            }

            $hasil = PraktikHasil::create([
                'praktik_id' => $praktik->id,
                'siswa_id' => $student->id,
                'kelas_id' => $student->classroom_id,
                'waktu_mulai' => Carbon::now(),
                'status_pengerjaan' => PraktikHasil::STATUS_SEDANG_MENGERJAKAN,
                'status_penilaian' => PraktikHasil::PENILAIAN_BELUM,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent ? Str::limit($userAgent, 255, '') : null,
            ]);

            $hasil->catatAktivitas('mulai_ujian', ['mode' => 'baru'], $ipAddress, $userAgent);

            return $hasil;
        });
    }
}
