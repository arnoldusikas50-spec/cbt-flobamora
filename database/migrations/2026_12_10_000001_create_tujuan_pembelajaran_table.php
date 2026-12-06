<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4 (contract) langkah 1 — expand non-destruktif.
 *
 * Membuat tabel `tujuan_pembelajaran`, menyalin 968 baris TP dengan `id`
 * dipertahankan (3.980 rujukan `tujuan_pembelajaran_id` tetap valid), membuat
 * VIEW union `v_cakupan_pembelajaran`, melepas FK yang mustahil menunjuk dua
 * tabel, dan menormalkan `nilai_guru.tujuan_pembelajaran_id = 0` → NULL.
 *
 * Penghapusan baris TP dari `capaian_pembelajaran` adalah migrasi terpisah
 * (langkah terakhir, setelah verifikasi) — lihat RENCANA_FASE4_MODUL_TP.md.
 */
return new class extends Migration
{
    /** Kolom bersama yang diekspos view union (kolom TP-only tidak ikut). */
    private const KOLOM_VIEW = [
        'id', 'teacher_id', 'cp_id', 'elemen_id',
        'academic_year_id', 'academic_semester_id', 'atp_semester_id',
        'kode', 'kode_cp', 'elemen_cp', 'deskripsi',
        'tp_sikap', 'tp_keterampilan', 'level_kognitif', 'materi_pokok',
        'kriteria_ketercapaian', 'is_active', 'urutan', 'jp', 'status',
        'disetujui_oleh', 'disetujui_at', 'tingkat', 'fase', 'mapel_id',
        'created_at', 'updated_at',
    ];

    public function up(): void
    {
        Schema::create('tujuan_pembelajaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $t->foreignId('cp_id')->nullable()->constrained('capaian_pembelajaran')->nullOnDelete();
            $t->foreignId('elemen_id')->nullable()->constrained('cp_elemen')->nullOnDelete();
            $t->unsignedBigInteger('academic_year_id')->default(0);
            $t->unsignedBigInteger('academic_semester_id')->default(0);
            $t->unsignedBigInteger('atp_semester_id')->nullable();
            $t->string('kode', 20);
            $t->string('kode_cp', 30)->nullable();
            $t->string('elemen_cp', 100)->nullable();
            $t->text('deskripsi');
            $t->text('tp_sikap')->nullable();
            $t->text('tp_keterampilan')->nullable();
            $t->string('level_kognitif', 5)->nullable();
            $t->string('materi_pokok', 255)->nullable();
            $t->text('kriteria_ketercapaian')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('urutan')->nullable();
            $t->unsignedTinyInteger('jp')->nullable();
            $t->string('status', 10)->default('approved');
            $t->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('disetujui_at')->nullable();
            // varchar, bukan tinyint: view union mewarisi afinitas dari cabang
            // master (varchar) dan banyak query membandingkan tingkat sebagai
            // string ('10', '' untuk TP umum). tinyint membuat '10' ≠ 10 di
            // sqlite dan mengaburkan kontrak data lama.
            $t->string('tingkat', 20)->nullable();
            $t->string('fase', 5)->nullable();
            $t->foreignId('mapel_id')->nullable()->constrained('subjects')->nullOnDelete();
            // Kolom spekulatif fase 2 — dibuat sekarang karena tabel baru;
            // belum ada yang menulisnya (versi/approval = fase 5).
            $t->unsignedSmallInteger('versi')->default(1);
            $t->boolean('arsip')->default(false);
            $t->foreignId('prasyarat_tp_id')->nullable()->constrained('tujuan_pembelajaran')->nullOnDelete();
            $t->text('materi_esensial')->nullable();
            $t->text('sumber_regulasi')->nullable();
            $t->timestamps();

            $t->unique(['teacher_id', 'academic_semester_id', 'mapel_id', 'kode'], 'tp_kode_unik');
            $t->index(['teacher_id', 'mapel_id', 'academic_semester_id'], 'tp_scope_index');
            $t->index(['cp_id', 'elemen_id'], 'tp_cp_index');
        });

        $this->salinBarisTp();
        $this->buatViewUnion();
        $this->lepasFkRujukan();
        $this->normalkanNilaiGuru();
        $this->aturAutoIncrement();
        $this->verifikasi();
    }

    /**
     * Salin baris TP dengan id utuh. `tingkat` dinormalisasi ke tinyint
     * ('0' → NULL); `arsip` menjadi bayangan `NOT is_active`.
     */
    private function salinBarisTp(): void
    {
        $normalTingkat = function ($nilai): ?string {
            $t = trim((string) $nilai);

            return preg_match('/^[0-9]+$/', $t) === 1 && (int) $t > 0 ? $t : null;
        };

        DB::table('capaian_pembelajaran')
            ->whereNotNull('teacher_id')
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($normalTingkat): void {
                $insert = $rows->map(fn ($r) => [
                    'id' => $r->id,
                    'teacher_id' => $r->teacher_id,
                    'cp_id' => $r->cp_id,
                    'elemen_id' => $r->elemen_id,
                    'academic_year_id' => $r->academic_year_id,
                    'academic_semester_id' => $r->academic_semester_id,
                    'atp_semester_id' => $r->atp_semester_id,
                    'kode' => $r->kode,
                    'kode_cp' => $r->kode_cp,
                    'elemen_cp' => $r->elemen_cp,
                    'deskripsi' => $r->deskripsi,
                    'tp_sikap' => $r->tp_sikap,
                    'tp_keterampilan' => $r->tp_keterampilan,
                    'level_kognitif' => $r->level_kognitif,
                    'materi_pokok' => $r->materi_pokok,
                    'kriteria_ketercapaian' => $r->kriteria_ketercapaian,
                    'is_active' => $r->is_active,
                    'urutan' => $r->urutan,
                    'jp' => $r->jp,
                    'status' => $r->status,
                    'disetujui_oleh' => $r->disetujui_oleh,
                    'disetujui_at' => $r->disetujui_at,
                    'tingkat' => $normalTingkat($r->tingkat),
                    'fase' => $r->fase,
                    'mapel_id' => $r->mapel_id,
                    'versi' => 1,
                    'arsip' => (int) $r->is_active === 0 ? 1 : 0,
                    'created_at' => $r->created_at,
                    'updated_at' => $r->updated_at,
                ])->all();

                DB::table('tujuan_pembelajaran')->insert($insert);
            });
    }

    /**
     * VIEW union: master CP (teacher_id NULL) + TP. Cabang master lebih dulu
     * supaya afinitas kolom `tingkat` tetap string seperti tabel lama.
     * Sisi master difilter `teacher_id IS NULL` supaya baris TP yang masih
     * tersisa fisik di tabel lama tidak terduplikasi selama masa transisi.
     */
    private function buatViewUnion(): void
    {
        $kolom = implode(', ', self::KOLOM_VIEW);

        DB::statement("
            CREATE VIEW v_cakupan_pembelajaran AS
            SELECT {$kolom}, 'cp' AS peran
              FROM capaian_pembelajaran
             WHERE teacher_id IS NULL
            UNION ALL
            SELECT {$kolom}, 'tp' AS peran
              FROM tujuan_pembelajaran
        ");
    }

    /**
     * FK `tujuan_pembelajaran_id` tidak mungkin menunjuk dua tabel; kolom dan
     * index dipertahankan, integritas dijaga view + uji.
     */
    private function lepasFkRujukan(): void
    {
        foreach (['questions', 'cbt_kartu_soal_item'] as $tabel) {
            Schema::table($tabel, function (Blueprint $t): void {
                $t->dropForeign(['tujuan_pembelajaran_id']);
            });
        }
    }

    /** F2: `nilai_guru.tujuan_pembelajaran_id = 0` → NULL (tidak ada di data saat ini, defensif). */
    private function normalkanNilaiGuru(): void
    {
        DB::table('nilai_guru')->where('tujuan_pembelajaran_id', 0)->update(['tujuan_pembelajaran_id' => null]);
    }

    /**
     * Id harus tetap disjoint di dalam view: baris master baru tidak boleh
     * menabrak id TP yang dipertahankan, dan TP baru mendapat rentang tinggi
     * supaya tidak pernah bertemu id master di masa depan.
     */
    private function aturAutoIncrement(): void
    {
        $maxId = (int) max(
            (int) DB::table('capaian_pembelajaran')->max('id'),
            (int) DB::table('tujuan_pembelajaran')->max('id')
        );
        $basisTp = 1000000000000; // 1e12 — jauh di atas pertumbuhan master wajar

        if (DB::getDriverName() === 'sqlite') {
            // sqlite_sequence belum punya baris untuk tabel yang belum pernah
            // diisi — UPDATE polos akan no-op dan id TP bertabrakan dengan id
            // master di dalam view union. Delete+insert menjamin barisnya ada.
            foreach (['capaian_pembelajaran' => $maxId, 'tujuan_pembelajaran' => $basisTp - 1] as $nama => $seq) {
                DB::table('sqlite_sequence')->where('name', $nama)->delete();
                DB::table('sqlite_sequence')->insert(['name' => $nama, 'seq' => $seq]);
            }

            return;
        }

        DB::statement("ALTER TABLE capaian_pembelajaran AUTO_INCREMENT = " . ($maxId + 1));
        DB::statement("ALTER TABLE tujuan_pembelajaran AUTO_INCREMENT = {$basisTp}");
    }

    private function verifikasi(): void
    {
        $tpLama = (int) DB::table('capaian_pembelajaran')->whereNotNull('teacher_id')->count();
        $tpBaru = (int) DB::table('tujuan_pembelajaran')->count();
        $master = (int) DB::table('capaian_pembelajaran')->whereNull('teacher_id')->count();

        if ($tpLama !== $tpBaru) {
            throw new RuntimeException("Contract TP: salinan tidak lengkap ({$tpLama} ≠ {$tpBaru}).");
        }

        // Setiap id TP lama harus ada di tabel baru.
        $kurang = DB::table('capaian_pembelajaran')
            ->whereNotNull('teacher_id')
            ->whereNotIn('id', DB::table('tujuan_pembelajaran')->select('id'))
            ->count();

        if ($kurang > 0) {
            throw new RuntimeException("Contract TP: {$kurang} id TP tidak tersalin.");
        }

        fwrite(STDERR, "contract TP: tp={$tpBaru} master={$master} view siap\n");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_cakupan_pembelajaran');
        // FK yang dilepas tidak dikembalikan di down() — kontrak ini satu arah;
        // rollback resminya adalah restore backup (RENCANA_FASE4 §4).
        Schema::dropIfExists('tujuan_pembelajaran');
    }
};
