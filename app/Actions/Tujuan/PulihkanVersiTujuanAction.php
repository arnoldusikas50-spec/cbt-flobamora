<?php

namespace App\Actions\Tujuan;

use App\Models\Teacher;
use App\Models\User;
use App\Services\TujuanVersiService;
use App\Services\TujuanGuruService;
use InvalidArgumentException;

/**
 * Pulihkan TP ke isi salah satu snapshot versinya (fase 5).
 *
 * Hasil restore selalu `draft` — persetujuan lama tidak berlaku untuk konten
 * yang dipulihkan; guru/admin harus meminta persetujuan ulang.
 */
class PulihkanVersiTujuanAction extends AksiTujuan
{
    public function __construct(TujuanGuruService $tujuan, private TujuanVersiService $versi)
    {
        parent::__construct($tujuan);
    }

    /**
     * @return array{versi: \App\Models\Kurikulum\TujuanPembelajaranVersi, tp: \App\Models\Kurikulum\TujuanPembelajaran}
     */
    public function execute(Teacher $guru, int $tujuanId, int $versi, User $aktor): array
    {
        $tp = $this->milikGuru($guru, $tujuanId);

        return $this->versi->pulihkan($tp, $versi, $aktor);
    }
}
