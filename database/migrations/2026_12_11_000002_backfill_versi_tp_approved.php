<?php

use App\Models\Kurikulum\TujuanPembelajaranVersi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 5 langkah 2 — backfill versi 1 untuk TP yang sudah `approved`.
 *
 * TP draft/rejected sengaja tidak di-backfill: mereka belum punya "versi
 * approved" yang bermakna; versi pertama tercipta saat approve pertama.
 * Idempoten: TP yang sudah punya baris versi dilewati.
 */
return new class extends Migration
{
    public function up(): void
    {
        $kolom = collect(Schema::getColumnListing('tujuan_pembelajaran'))
            ->reject(fn (string $k) => in_array($k, ['id', 'created_at', 'updated_at'], true))
            ->values()
            ->all();

        DB::table('tujuan_pembelajaran')
            ->where('status', 'approved')
            ->orderBy('id')
            ->chunk(200, function ($rows) use ($kolom): void {
                $insert = [];

                foreach ($rows as $r) {
                    $snapshot = [];

                    foreach ($kolom as $k) {
                        $snapshot[$k] = $r->{$k} ?? null;
                    }

                    $insert[] = [
                        'tujuan_pembelajaran_id' => $r->id,
                        'versi' => 1,
                        'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'hash' => TujuanPembelajaranVersi::hashSnapshot($snapshot),
                        'user_id' => null,
                        'alasan' => 'migrasi',
                        'arsip' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Guard idempoten di tingkat baris: TP yang sudah punya versi 1
                // (mis. approve terjadi bersamaan deploy) tidak diduplikasi.
                $sudah = DB::table('tujuan_pembelajaran_versi')
                    ->whereIn('tujuan_pembelajaran_id', collect($rows)->pluck('id'))
                    ->where('versi', 1)
                    ->pluck('tujuan_pembelajaran_id')
                    ->all();

                $insert = array_values(array_filter(
                    $insert,
                    fn (array $b) => ! in_array($b['tujuan_pembelajaran_id'], $sudah, true)
                ));

                if ($insert !== []) {
                    DB::table('tujuan_pembelajaran_versi')->insert($insert);
                }

                // versi TP = jumlah snapshot yang tersimpan (umumnya 1).
                foreach ($rows as $r) {
                    $jumlah = DB::table('tujuan_pembelajaran_versi')
                        ->where('tujuan_pembelajaran_id', $r->id)
                        ->count();

                    if ($jumlah > 0) {
                        DB::table('tujuan_pembelajaran')->where('id', $r->id)->update(['versi' => $jumlah]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Baris 'migrasi' dibersihkan; versi buatan approve/manual dibiarkan.
        DB::table('tujuan_pembelajaran_versi')->where('alasan', 'migrasi')->delete();
    }
};
