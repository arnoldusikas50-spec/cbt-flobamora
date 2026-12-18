<?php

namespace App\Services;

use App\Models\CapaianPembelajaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sinkronisasi elemen CP (string) ke tabel `cp_elemen` (entitas), dan backfill
 * `elemen_id` pada TP hanya bila tautannya dapat dibuktikan (`cp_id` + nama
 * elemen cocok).
 *
 * Semua penulisan backfill memakai query builder, bukan model Eloquent, agar
 * tidak menulis baris audit palsu.
 */
class CpElemenSync
{
    /**
     * Normalisasi nama elemen untuk perbandingan (PHP, bukan collation DB).
     */
    public static function normalisasi(?string $nama): string
    {
        return mb_strtolower(trim((string) $nama));
    }

    /**
     * Sinkronkan satu master CP. Hanya baris master (`teacher_id IS NULL`) yang
     * boleh disinkronkan.
     */
    public function sinkronkanMaster(CapaianPembelajaran $cp): void
    {
        if ($cp->teacher_id !== null) {
            return;
        }

        $nama = trim((string) ($cp->elemen_cp ?? ''));

        if ($nama === '') {
            return;
        }

        $norm = self::normalisasi($nama);

        $elemen = DB::table('cp_elemen')
            ->where('capaian_pembelajaran_id', $cp->id)
            ->get(['id', 'nama']);

        foreach ($elemen as $row) {
            if (self::normalisasi($row->nama) === $norm) {
                return; // sudah ada
            }
        }

        // Rename in-place bila CP ini hanya punya satu baris elemen: id dan
        // tautan TP yang mengarah ke baris itu dipertahankan.
        if ($elemen->count() === 1) {
            DB::table('cp_elemen')
                ->where('id', $elemen->first()->id)
                ->update([
                    'nama' => $nama,
                    'updated_at' => now(),
                ]);

            return;
        }

        DB::table('cp_elemen')->insert([
            'capaian_pembelajaran_id' => $cp->id,
            'nama' => $nama,
            'urutan' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Cari atau sinkronkan elemen_id pada tabel `cp_elemen` untuk pasangan master CP + nama elemen.
     */
    public function resolusiElemenId(?int $cpId, ?string $namaElemen): ?int
    {
        $nama = trim((string) ($namaElemen ?? ''));
        if ($cpId === null || $cpId <= 0 || $nama === '') {
            return null;
        }

        $norm = self::normalisasi($nama);
        $elemen = DB::table('cp_elemen')
            ->where('capaian_pembelajaran_id', $cpId)
            ->get(['id', 'nama']);

        foreach ($elemen as $row) {
            if (self::normalisasi($row->nama) === $norm) {
                return (int) $row->id;
            }
        }

        return (int) DB::table('cp_elemen')->insertGetId([
            'capaian_pembelajaran_id' => $cpId,
            'nama' => mb_substr($nama, 0, 100),
            'urutan' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Backfill idempoten untuk seluruh database.
     */
    public function backfillSemua(): void
    {
        // 1. cp_elemen dari master CP.
        DB::table('capaian_pembelajaran')
            ->whereNull('teacher_id')
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $cp = new CapaianPembelajaran;
                    $cp->forceFill((array) $row);
                    $cp->exists = true;
                    $this->sinkronkanMaster($cp);
                }
            });

        // 2. elemen_id pada TP, hanya lewat cp_id yang menunjuk master.
        // Sejak fase 4 baris TP hidup di `tujuan_pembelajaran`; selama masa
        // transisi (migration 12_09 berjalan sebelum tabel itu ada) baris TP
        // masih terbaca dari `capaian_pembelajaran`.
        $masterIds = DB::table('capaian_pembelajaran')
            ->whereNull('teacher_id')
            ->pluck('id')
            ->all();
        $masterSet = array_flip($masterIds);

        $tpBaru = Schema::hasTable('tujuan_pembelajaran');
        $queryTp = DB::table($tpBaru ? 'tujuan_pembelajaran' : 'capaian_pembelajaran')
            ->when(! $tpBaru, fn ($q) => $q->whereNotNull('teacher_id'))
            ->orderBy('id');

        $queryTp->chunkById(200, function ($rows) use ($masterSet, $tpBaru): void {
            foreach ($rows as $tp) {
                $cpId = $tp->cp_id;
                $elemenNama = trim((string) ($tp->elemen_cp ?? ''));

                if ($cpId === null || $elemenNama === '' || ! isset($masterSet[$cpId])) {
                    continue;
                }

                $norm = self::normalisasi($elemenNama);

                $kandidat = DB::table('cp_elemen')
                    ->where('capaian_pembelajaran_id', $cpId)
                    ->get(['id', 'nama']);

                $cocok = $kandidat->filter(
                    fn ($row) => self::normalisasi($row->nama) === $norm
                );

                if ($cocok->count() !== 1) {
                    continue;
                }

                DB::table($tpBaru ? 'tujuan_pembelajaran' : 'capaian_pembelajaran')
                    ->where('id', $tp->id)
                    ->update(['elemen_id' => $cocok->first()->id]);
            }
        });
    }
}
