<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fase 6 (expand) langkah 2 — backfill entitas `indikator_soal` dari teks
 * `cbt_kartu_soal_item.indikator_soal`.
 *
 * Hanya item yang `tujuan_pembelajaran_id`-nya resolve ke tabel
 * `tujuan_pembelajaran` (peran TP) yang di-backfill — 370 item ber-rujukan
 * master CP tetap teks-saja (keputusan E1). Satu entitas per pasangan unik
 * (tp_id, rumusan); `asal='backfill'`, `disetujui=false`.
 *
 * Idempoten: pasangan yang sudah punya entitas dilewati; tautan item yang
 * sudah terisi tidak ditimpa.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Kumpulkan pasangan unik (tp_id, rumusan) beserta level_kognitif
        //    pertama yang tidak kosong.
        $pasangan = [];

        DB::table('cbt_kartu_soal_item as i')
            ->join('tujuan_pembelajaran as tp', 'tp.id', '=', 'i.tujuan_pembelajaran_id')
            ->whereNotNull('i.indikator_soal')
            ->where('i.indikator_soal', '<>', '')
            ->orderBy('i.id')
            ->select(['i.tujuan_pembelajaran_id', 'i.indikator_soal', 'i.level_kognitif'])
            ->chunk(500, function ($rows) use (&$pasangan): void {
                foreach ($rows as $r) {
                    $rumusan = trim((string) $r->indikator_soal);

                    if ($rumusan === '') {
                        continue;
                    }

                    $kunci = $r->tujuan_pembelajaran_id.'|'.$rumusan;

                    if (! isset($pasangan[$kunci])) {
                        $pasangan[$kunci] = [
                            'tp' => (int) $r->tujuan_pembelajaran_id,
                            'rumusan' => mb_substr($rumusan, 0, 500),
                            'level' => $r->level_kognitif,
                        ];
                    } elseif ($pasangan[$kunci]['level'] === null && $r->level_kognitif !== null) {
                        $pasangan[$kunci]['level'] = $r->level_kognitif;
                    }
                }
            });

        // 2. Insert entitas yang belum ada (insertOrIgnore menghormati unique
        //    index sehingga aman diulang).
        $kini = now();
        $insert = [];

        foreach ($pasangan as $p) {
            $insert[] = [
                'tujuan_pembelajaran_id' => $p['tp'],
                'rumusan' => $p['rumusan'],
                'level_kognitif' => $p['level'],
                'asal' => 'backfill',
                'disetujui' => false,
                'created_at' => $kini,
                'updated_at' => $kini,
            ];
        }

        foreach (array_chunk($insert, 500) as $batch) {
            DB::table('indikator_soal')->insertOrIgnore($batch);
        }

        // 3. Peta (tp_id, rumusan) → id entitas.
        $peta = DB::table('indikator_soal')
            ->get(['id', 'tujuan_pembelajaran_id', 'rumusan'])
            ->mapWithKeys(fn ($r) => [$r->tujuan_pembelajaran_id.'|'.$r->rumusan => $r->id])
            ->all();

        // 4. Tautkan item. DITARIK SEMUA DULU: chunk() offset + WHERE yang
        //    menyusut saat update akan me-skip baris (bug terbukti: hanya
        //    ~separuh item tertaut). 2rb baris muat mudah di memori.
        $kandidat = DB::table('cbt_kartu_soal_item as i')
            ->join('tujuan_pembelajaran as tp', 'tp.id', '=', 'i.tujuan_pembelajaran_id')
            ->whereNotNull('i.indikator_soal')
            ->where('i.indikator_soal', '<>', '')
            ->orderBy('i.id')
            ->select(['i.id', 'i.tujuan_pembelajaran_id', 'i.indikator_soal', 'i.indikator_soal_id'])
            ->get();

        foreach ($kandidat as $r) {
            $trim = trim((string) $r->indikator_soal);
            $id = $peta[$r->tujuan_pembelajaran_id.'|'.$trim]
                ?? $peta[$r->tujuan_pembelajaran_id.'|'.mb_substr($trim, 0, 500)]
                ?? null;

            if ($id !== null && (int) $r->indikator_soal_id !== $id) {
                DB::table('cbt_kartu_soal_item')->where('id', $r->id)->update(['indikator_soal_id' => $id]);
            }
        }
    }

    public function down(): void
    {
        // Lepas tautan lalu hapus hanya entitas hasil backfill — baris yang
        // dibuat jalur tulis (asal guru/ai) sengaja dipertahankan.
        DB::table('cbt_kartu_soal_item')->update(['indikator_soal_id' => null]);
        DB::table('indikator_soal')->where('asal', 'backfill')->delete();
    }
};
