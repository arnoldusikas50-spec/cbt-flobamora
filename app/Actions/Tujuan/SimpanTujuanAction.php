<?php

namespace App\Actions\Tujuan;

use App\Models\CapaianPembelajaran;
use App\Models\KartusoalItem;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;

/**
 * Simpan atau perbarui satu Tujuan Pembelajaran — padanan CI4 `Tujuan::create()`, yang
 * dipakai untuk dua hal sekaligus (kolom `id_tujuan` menentukan insert atau update).
 */
class SimpanTujuanAction extends AksiTujuan
{
    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(Teacher $guru, array $input, ?int $tujuanId = null): CapaianPembelajaran
    {
        $semesterId = (int) ($input['academic_semester_id'] ?? 0) ?: $this->tujuan->periode()['semester'];
        $kolom = $this->kolom($guru, $input, $semesterId);

        // Auto-detect level kognitif sudah dilakukan di AksiTujuan::kolom() (baris
        // level_kognitif = $level ?? deteksiLevelKognitif($deskripsi)), jadi tidak
        // perlu cek ulang di sini. Sebelumnya blok di bawah ini membaca
        // $kolom['tujuan'] yang tidak pernah ada (key seharusnya 'deskripsi').

        if ($kolom['kode'] === '') {
            $kolom['kode'] = $this->tujuan->kodeBerikut($guru, (int) $kolom['mapel_id'], $semesterId, (int) ($input['tingkat'] ?? 0));
        }

        return DB::transaction(function () use ($guru, $kolom, $semesterId, $tujuanId) {
            if ($tujuanId === null) {
                $this->pastikanKodeBaru($guru->id, $semesterId, (int) $kolom['mapel_id'], $kolom['kode']);

                $tp = CapaianPembelajaran::create($kolom + ['is_active' => true]);
            } else {
                $tp = $this->milikGuru($guru, $tujuanId);
                $this->pastikanKodeBaru($guru->id, $semesterId, (int) $kolom['mapel_id'], $kolom['kode'], $tp->id);
                unset($kolom['teacher_id']);
                $tp->update($kolom);
                $tp->refresh();
            }

            $this->isianKisiKisi($tp);

            return $tp;
        });
    }

    /**
     * CI4 menyalin perubahan TP ke seluruh butir kartu soal (tujuan/level/materi/cp) setiap
     * kali TP diedit — guru yang sudah menata kisi-kisi per butir kehilangan angkanya.
     * Di sini hanya kolom yang masih kosong yang diisi.
     */
    private function isianKisiKisi(CapaianPembelajaran $tp): void
    {
        if ($tp->materi_pokok !== null) {
            KartusoalItem::query()
                ->where('tujuan_pembelajaran_id', $tp->id)
                ->where(fn ($q) => $q->whereNull('materi')->orWhere('materi', ''))
                ->update(['materi' => $tp->materi_pokok]);
        }

        if ($tp->level_kognitif !== null) {
            KartusoalItem::query()
                ->where('tujuan_pembelajaran_id', $tp->id)
                ->where(fn ($q) => $q->whereNull('level_kognitif')->orWhere('level_kognitif', ''))
                ->update(['level_kognitif' => $tp->level_kognitif]);
        }
    }
}
