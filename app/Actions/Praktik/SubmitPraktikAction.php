<?php

namespace App\Actions\Praktik;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use App\Services\PraktikAutoGradeService;
use App\Services\PraktikKetersediaanService;
use App\Services\PraktikPlagiasiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Kumpulkan jawaban ujian praktik (port CbtPraktikSiswa::submit + autoSubmit).
 *
 * Tiga hal yang ditegakkan server-side dan tidak ada di CI4:
 * - jendela waktu dibaca ulang dari basis data, bukan dari apa yang dikirim klien;
 * - submisi ganda ditolak sebelum ada baris yang berubah (CI4 sudah begitu, dipertahankan);
 * - nilai otomatis hanya mengisi nilai_akhir bila guru belum menilai manual.
 *
 * Penilaian otomatis tidak boleh membatalkan pengumpulan: gagal menilai berarti guru
 * menginput manual, bukan jawaban siswa hilang.
 */
class SubmitPraktikAction
{
    public function __construct(
        private readonly PraktikKetersediaanService $ketersediaan,
        private readonly PraktikPlagiasiService $plagiasi,
        private readonly PraktikAutoGradeService $penilaian
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(
        PraktikHasil $hasil,
        array $input = [],
        bool $otomatis = false,
        ?string $alasan = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): PraktikHasil {
        if ($hasil->status_pengerjaan === PraktikHasil::STATUS_SELESAI) {
            throw new InvalidArgumentException('Jawaban sudah disubmit.');
        }

        $praktik = $hasil->praktik()->firstOrFail();

        if (! $otomatis) {
            $this->pastikanMasihBolehManual($praktik, $hasil);
        }

        $data = array_intersect_key($input, array_flip(PraktikHasil::FIELD_SISWA));

        return DB::transaction(function () use ($praktik, $hasil, $data, $otomatis, $alasan, $ipAddress, $userAgent) {
            $submit = Carbon::now();

            $hasil->fill($data)->fill([
                'waktu_submit' => $submit,
                'durasi_pengerjaan_detik' => $hasil->waktu_mulai
                    ? max(0, $hasil->waktu_mulai->diffInSeconds($submit, false))
                    : 0,
                'status_pengerjaan' => PraktikHasil::STATUS_SELESAI,
            ])->save();

            $this->periksaPlagiasi($hasil);

            if ($praktik->aktifkan_penilaian_otomatis) {
                $this->nilaiOtomatis($praktik, $hasil);
            }

            $detail = ['otomatis' => $otomatis];

            if ($alasan) {
                $detail['alasan'] = $alasan;
            }

            $hasil->catatAktivitas('submit_ujian', $detail, $ipAddress, $userAgent);

            return $hasil->refresh();
        });
    }

    /**
     * Submisi otomatis tetap sah setelah tenggat lewat — itulah cara jawaban siswa tertutup
     * dan dinilai. Yang dibatasi di sini hanya jalur manual.
     */
    private function pastikanMasihBolehManual(Praktik $praktik, PraktikHasil $hasil): void
    {
        $sekarang = Carbon::now();

        if (! in_array($praktik->status, PraktikKetersediaanService::STATUS_DITAMPILKAN, true)) {
            throw new InvalidArgumentException('Ujian praktik belum aktif atau sudah selesai.');
        }

        if ($praktik->tanggal_mulai && $sekarang->lt($praktik->tanggal_mulai)) {
            throw new InvalidArgumentException('Ujian praktik belum dimulai.');
        }

        if ($praktik->tanggal_selesai && $sekarang->gt($praktik->tanggal_selesai)) {
            throw new InvalidArgumentException('Ujian praktik sudah berakhir.');
        }

        if ($this->ketersediaan->sisaWaktu($praktik, $hasil, $sekarang) === 0) {
            throw new InvalidArgumentException('Waktu pengerjaan habis — jawaban disubmit otomatis.');
        }
    }

    private function periksaPlagiasi(PraktikHasil $hasil): void
    {
        $hasilPlagiasi = $this->plagiasi->periksa($hasil);

        if ($hasilPlagiasi['status'] === 'belum_diperiksa') {
            return;
        }

        $hasil->update([
            'status_plagiasi' => $hasilPlagiasi['status'],
            'persentase_plagiasi' => $hasilPlagiasi['persentase'],
        ]);
    }

    private function nilaiOtomatis(Praktik $praktik, PraktikHasil $hasil): void
    {
        try {
            $nilai = $this->penilaian->grade($praktik, $hasil->fresh());
        } catch (\Throwable $e) {
            Log::warning('Penilaian otomatis praktik gagal', [
                'praktik_id' => $praktik->id,
                'hasil_id' => $hasil->id,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        $atribut = [
            'nilai_otomatis' => $nilai['nilai'],
            'rincian_nilai_rubrik' => $nilai['rincian'],
        ];

        if ($hasil->nilai_manual === null || $hasil->nilai_manual === '') {
            $atribut['nilai_akhir'] = $nilai['nilai'];
        }

        $hasil->update($atribut);
    }
}
