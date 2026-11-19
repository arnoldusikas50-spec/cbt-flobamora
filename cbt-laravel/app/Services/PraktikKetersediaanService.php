<?php

namespace App\Services;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Gerbang ketersediaan ujian praktik untuk satu siswa (port CbtPraktikModel::isAvailableForSiswa
 * dan getActivePraktikForSiswa).
 *
 * CI4 menyimpan kelas sebagai VARCHAR berisi JSON atau CSV dan mencocokkannya dengan dua
 * pola LIKE, sehingga id 1 ikut cocok pada data yang memuat "1,". Di port ini kelas adalah
 * foreign key tunggal — null berarti seluruh kelas — jadi keanggotaan dipastikan dengan
 * perbandingan id.
 */
class PraktikKetersediaanService
{
    /** Status praktik yang boleh dilihat siswa. */
    public const STATUS_DITAMPILKAN = ['aktif', 'sedang_berlangsung'];

    /**
     * Daftar praktik yang relevan: yang masih dibuka, plus yang sudah pernah siswa ini
     * kerjakan supaya hasil dan nilai tetap bisa dibuka setelah tenggat kelas lewat.
     *
     * @return Collection<int, Praktik>
     */
    public function daftar(Student $student, ?Carbon $now = null): Collection
    {
        $now ??= Carbon::now();

        return $this->query($student, $now)
            ->with(['mapel', 'hasil' => fn ($q) => $q->where('siswa_id', $student->id)])
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->get()
            ->each(fn (Praktik $p) => $p->setAttribute('status_siswa', $this->statusSiswa($p, $student, $now)));

    }

    /**
     * @return array{available: bool, can_start: bool, can_continue: bool, hasil_id: int|null, message: string}
     */
    public function periksa(Praktik $praktik, Student $student, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        $gugur = function (string $message) {
            return ['available' => false, 'can_start' => false, 'can_continue' => false, 'hasil_id' => null, 'message' => $message];
        };

        if (! in_array($praktik->status, self::STATUS_DITAMPILKAN, true)) {
            return $gugur('Ujian praktik belum aktif atau sudah selesai.');
        }

        if ($praktik->kelas_id && $praktik->kelas_id !== $student->classroom_id) {
            return $gugur('Anda tidak termasuk dalam kelas peserta ujian ini.');
        }

        if ($praktik->tanggal_mulai && $now->lt($praktik->tanggal_mulai)) {
            return $gugur('Ujian praktik belum dimulai.');
        }

        if ($praktik->tanggal_selesai && $now->gt($praktik->tanggal_selesai)) {
            return $gugur('Ujian praktik sudah berakhir.');
        }

        $hasil = $this->hasil($praktik, $student);

        if ($hasil && $hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            return $gugur('Anda sudah menyelesaikan ujian ini.');
        }

        if ($hasil) {
            if ($this->sisaWaktu($praktik, $hasil, $now) === 0) {
                return $gugur('Waktu pengerjaan telah habis.');
            }

            return [
                'available' => true,
                'can_start' => false,
                'can_continue' => true,
                'hasil_id' => $hasil->id,
                'message' => 'Ujian tersedia',
            ];
        }

        return [
            'available' => true,
            'can_start' => true,
            'can_continue' => false,
            'hasil_id' => null,
            'message' => 'Ujian tersedia',
        ];
    }

    /**
     * Sisa waktu dalam detik. Null berarti praktik tidak membatasi durasi atau pengerjaan
     * belum dimulai; 0 berarti habis. Angka selalu dipangkas dari sisi server — timer
     * browser hanya pajangan (G7).
     */
    public function sisaWaktu(Praktik $praktik, ?PraktikHasil $hasil, ?Carbon $now = null): ?int
    {
        if (! $hasil || (int) $praktik->durasi_menit <= 0) {
            return null;
        }

        $terpakai = $hasil->waktu_mulai
            ? max(0, (int) $hasil->waktu_mulai->diffInSeconds($now ?? Carbon::now(), false))
            : 0;

        return max(0, (int) $praktik->durasi_menit * 60 - $terpakai);
    }

    public function hasil(Praktik $praktik, Student $student): ?PraktikHasil
    {
        return PraktikHasil::query()
            ->where('praktik_id', $praktik->id)
            ->where('siswa_id', $student->id)
            ->orderBy('id')
            ->first();
    }

    /**
     * @return Builder<Praktik>
     */
    public function query(Student $student, ?Carbon $now = null): Builder
    {
        $now ??= Carbon::now();

        return Praktik::query()
            ->whereIn('status', self::STATUS_DITAMPILKAN)
            ->where(fn ($q) => $q->whereNull('kelas_id')->orWhere('kelas_id', $student->classroom_id))
            ->where(function ($q) use ($student, $now) {
                $q->where('tanggal_selesai', '>=', $now)
                    ->orWhereHas('hasil', fn ($h) => $h->where('siswa_id', $student->id));
            });
    }

    /**
     * Status yang ditampilkan pada kartu daftar (port blok match(true) praktik.php CI4).
     */
    private function statusSiswa(Praktik $praktik, Student $student, Carbon $now): string
    {
        $hasil = $praktik->hasil->first();

        if ($hasil && $hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            return $hasil->nilai_akhir !== null ? 'sudah_dinilai' : 'selesai';
        }

        if ($hasil) {
            return 'sedang_mengerjakan';
        }

        if ($praktik->tanggal_mulai && $now->lt($praktik->tanggal_mulai)) {
            return 'belum_dimulai';
        }

        return 'belum_mulai';
    }
}
