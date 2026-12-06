<?php

namespace App\Actions\Tujuan;

use App\Models\KartusoalItem;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use App\Services\TujuanGuruService;
use App\Services\TujuanVersiService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Simpan atau perbarui satu Tujuan Pembelajaran — padanan CI4 `Tujuan::create()`, yang
 * dipakai untuk dua hal sekaligus (kolom `id_tujuan` menentukan insert atau update).
 */
class SimpanTujuanAction extends AksiTujuan
{
    public function __construct(TujuanGuruService $tujuan, private TujuanVersiService $versi)
    {
        parent::__construct($tujuan);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(Teacher $guru, array $input, ?int $tujuanId = null): TujuanPembelajaran
    {
        $semesterId = (int) ($input['academic_semester_id'] ?? 0) ?: $this->tujuan->periode()['semester'];
        $kolom = $this->kolom($guru, $input, $semesterId);

        if (($kolom['status'] ?? null) === 'draft') {
            $kolom['disetujui_oleh'] = null;
            $kolom['disetujui_at'] = null;
        }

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

                $tp = TujuanPembelajaran::create($kolom + ['is_active' => true]);
            } else {
                $tp = $this->milikGuru($guru, $tujuanId);

                // Mapel/periode adalah konteks rujukan kartu soal, butir soal, dan nilai.
                // TP yang sudah dipakai tidak boleh dipindah peta: rujukannya akan menunjuk
                // TP yang tidak lagi cocok, sementara semua gerbang tulis menolaknya.
                $petaBerubah = (int) $kolom['mapel_id'] !== (int) $tp->mapel_id
                    || (int) $kolom['academic_year_id'] !== (int) $tp->academic_year_id
                    || (int) $kolom['academic_semester_id'] !== (int) $tp->academic_semester_id;

                if ($petaBerubah && $tp->isUsed()) {
                    throw new InvalidArgumentException(
                        'TP ini sudah dipakai kartu soal, butir soal, atau nilai, sehingga mapel/periode tidak dapat diubah. Buat TP baru untuk mapel atau periode yang berbeda.'
                    );
                }

                // TP yang pindah mapel/periode tidak boleh membawa alokasi ATP
                // lama — semester ATP bisa jadi milik tahun ajaran sebelumnya.
                if ($petaBerubah) {
                    $kolom['atp_semester_id'] = null;
                    $kolom['urutan'] = null;
                    $kolom['jp'] = null;
                }

                // Approved bukan status permanen: perubahan isi mengembalikan TP ke
                // draft agar persetujuan lama tidak berlaku untuk rumusan baru.
                $bidangMateri = [
                    'mapel_id', 'academic_year_id', 'academic_semester_id', 'tingkat', 'fase', 'kode',
                    'cp_id', 'kode_cp', 'elemen_cp', 'deskripsi', 'tp_sikap', 'tp_keterampilan',
                    'level_kognitif', 'materi_pokok', 'kriteria_ketercapaian',
                ];
                $berubahMateri = collect($bidangMateri)->contains(function (string $field) use ($kolom, $tp): bool {
                    return array_key_exists($field, $kolom)
                        && (string) ($kolom[$field] ?? '') !== (string) ($tp->{$field} ?? '');
                });

                // TP yang ditolak reviewer yang diedit guru = revisi → kembali draft
                // untuk ditinjau ulang (perubahan apa pun, bukan hanya materi).
                if (($tp->status ?? '') === 'rejected' && ! array_key_exists('status', $kolom)) {
                    $kolom['status'] = 'draft';
                    $kolom['disetujui_oleh'] = null;
                    $kolom['disetujui_at'] = null;
                } elseif ($berubahMateri && ($tp->status ?? 'approved') === 'approved' && ! array_key_exists('status', $kolom)) {
                    $kolom['status'] = 'draft';
                    $kolom['disetujui_oleh'] = null;
                    $kolom['disetujui_at'] = null;
                }

                // TP approved yang materinya berubah: arsipkan konten approved
                // saat ini sebagai versi sebelum ditimpa draft — "pengarsipan
                // otomatis saat materi berubah" (RENCANA_FASE5 §2.3). Snapshot
                // di dalam transaksi yang sama dengan update.
                if ($berubahMateri && ($tp->status ?? '') === 'approved') {
                    $this->versi->snapshot($tp, 'perubahan_materi', auth()->user(), arsip: true);
                }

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
    private function isianKisiKisi(TujuanPembelajaran $tp): void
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
