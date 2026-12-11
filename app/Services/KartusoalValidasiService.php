<?php

namespace App\Services;

use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Validasi mutu kisi-kisi kartu soal — port CI4 `Cbtkartusoal::apiValidasiMateri`:
 * proporsionalitas materi pokok dan ketercakupan Tujuan Pembelajaran.
 */
class KartusoalValidasiService
{
    /** Satu materi tidak boleh menguasai lebih dari ambang ini (CI4: >40%). */
    public const AMBANG_MATERI_DOMINAN = 40.0;

    /** Standar minimal cakupan TP (CI4: <70% diberi peringatan). */
    public const AMBANG_CAKUPAN_TP = 70.0;

    /** Di bawah jumlah ini kisi-kisi dianggap belum representatif (CI4: total < 5). */
    public const MINIMAL_ITEM = 5;

    /**
     * @return array{
     *     total_soal: int,
     *     per_materi: array<int, array{materi: string, jumlah: int, persen: float}>,
     *     per_jenis: array<int, array{jenis_soal: string, jumlah: int}>,
     *     tp_tercover: int,
     *     tp_total: int,
     *     pct_tp_cover: float,
     *     linked_tujuan_count: int,
     *     warnings: array<int, array{level: string, pesan: string}>,
     *     valid: bool
     * }
     */
    public static function analisis(Kartusoal $kartu): array
    {
        /** @var Collection<int, KartusoalItem> $items */
        $items = KartusoalItem::with(['soal', 'tujuanPembelajaran'])->where('kartu_soal_id', $kartu->id)->get();

        $total = $items->count();
        // Butir bertaut boleh tidak menyimpan TP sendiri; yang dihitung tetap tujuan
        // efektifnya, sama seperti yang dipakai asQuestion() saat generate bank.
        $tujuanEfektif = $items
            ->map(fn (KartusoalItem $item) => (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id))
            ->filter()
            ->values();
        $tpTercover = $tujuanEfektif->unique()->count();
        $linkedTujuan = $tujuanEfektif->count();
        // TP yang sudah tertaut ikut menjadi penyebut, sehingga cakupan tidak pernah
        // melebihi 100% meski butir menunjuk TP di luar daftar dasar (mis. data lama
        // atau admin memasang TP guru lain).
        $tpTotal = self::tpAktif($kartu, $tujuanEfektif->unique()->all());

        $perMateri = $items
            ->filter(fn (KartusoalItem $item) => trim((string) $item->materi) !== '')
            ->groupBy(fn (KartusoalItem $item) => trim((string) $item->materi))
            ->map(fn (Collection $grup) => $grup->count())
            ->sortDesc()
            ->map(fn (int $jumlah, string $materi) => [
                'materi' => $materi,
                'jumlah' => $jumlah,
                'persen' => $total > 0 ? round($jumlah / $total * 100, 1) : 0.0,
            ])
            ->values()
            ->all();

        // CI4 mengelompokkan kolom jenis_soal mentah; di port ini butir bertaut bisa kosong
        // kolomnya, jadi dipakai resolved_question_type agar tidak hilang dari distribusi.
        $perJenis = $items
            ->groupBy(fn (KartusoalItem $item) => $item->resolved_question_type)
            ->map(fn (Collection $grup, string $jenis) => ['jenis_soal' => $jenis, 'jumlah' => $grup->count()])
            ->sortBy('jenis_soal')
            ->values()
            ->all();

        $pctTpCover = $tpTotal > 0 ? round($tpTercover / $tpTotal * 100, 1) : 0.0;

        // Distribusi kognitif: HOTS (C4-C6) sebaiknya >= 30% (standar asesmen).
        $hotsCount = $items->filter(function (KartusoalItem $item) {
            $level = strtoupper(trim((string) ($item->level_kognitif ?: $item->soal?->bloom_level)));
            return in_array($level, ['C4', 'C5', 'C6'], true);
        })->count();
        $hotsPct = $total > 0 ? round($hotsCount / $total * 100, 1) : 0.0;

        // Kesesuaian fase/tingkat Kurikulum Merdeka: TP pada item sebaiknya sesuai tingkat kartu.
        $faseMismatch = 0;
        if ($kartu->level !== null && $kartu->level !== '') {
            foreach ($items as $item) {
                $tp = $item->tujuanPembelajaran;
                if ($tp && $tp->tingkat !== null && (string) $tp->tingkat !== (string) $kartu->level) {
                    $faseMismatch++;
                }
            }
        }

        $warnings = [];

        if ($total === 0) {
            return [
                'total_soal' => 0,
                'per_materi' => [],
                'per_jenis' => [],
                'tp_tercover' => 0,
                'tp_total' => $tpTotal,
                'pct_tp_cover' => 0.0,
                'linked_tujuan_count' => 0,
                'warnings' => [[
                    'level' => 'warning',
                    'pesan' => 'Belum ada item kisi-kisi untuk divalidasi.',
                ]],
                'valid' => false,
            ];
        }

        foreach ($perMateri as $baris) {
            if ($baris['persen'] > self::AMBANG_MATERI_DOMINAN) {
                $warnings[] = [
                    'level' => 'warning',
                    'pesan' => "Materi '{$baris['materi']}' mendominasi {$baris['persen']}% soal "
                        .('>40%). Pertimbangkan meratakan ke materi lain.'),
                ];
            }
        }

        if ($pctTpCover < self::AMBANG_CAKUPAN_TP && $tpTotal > 0) {
            $warnings[] = [
                'level' => 'warning',
                'pesan' => "Hanya {$pctTpCover}% Tujuan Pembelajaran tercakup "
                    ."({$tpTercover} dari {$tpTotal} TP aktif). Standar minimal adalah 70%.",
            ];
        }

        if ($total < self::MINIMAL_ITEM) {
            $warnings[] = [
                'level' => 'info',
                'pesan' => "Jumlah item kisi-kisi ({$total}) masih sedikit. "
                    .'Tambahkan lebih banyak butir untuk ujian yang representatif.',
            ];
        }

        if ($total > 0 && $hotsPct < 30.0) {
            $warnings[] = [
                'level' => 'warning',
                'pesan' => "Distribusi kognitif HOTS (C4-C6) hanya {$hotsPct}% "
                    ."({$hotsCount} dari {$total} butir). Standar minimal asesmen adalah 30%.",
            ];
        }

        if ($faseMismatch > 0) {
            $warnings[] = [
                'level' => 'warning',
                'pesan' => "{$faseMismatch} butir memiliki TP dengan tingkat berbeda dari tingkat kartu ({$kartu->level}). "
                    .'Pastikan TP selaras dengan fase Kurikulum Merdeka.',
            ];
        }

        return [
            'total_soal' => $total,
            'per_materi' => $perMateri,
            'per_jenis' => $perJenis,
            'tp_tercover' => $tpTercover,
            'tp_total' => $tpTotal,
            'pct_tp_cover' => $pctTpCover,
            'linked_tujuan_count' => $linkedTujuan,
            'hots_count' => $hotsCount,
            'hots_pct' => $hotsPct,
            'fase_mismatch' => $faseMismatch,
            'warnings' => $warnings,
            'valid' => $warnings === [],
        ];
    }

    /**
     * Denominator cakupan: TP aktif pada mapel, periode, dan tingkat/fase kartu,
     * sebatas yang boleh dipakai guru pemilik kartu. CI4 hanya menyaring mapel +
     * is_active, sehingga TP guru lain, periode lain, atau kelas lain ikut
     * menghitung dan cakupan selalu terlihat jelek.
     *
     * @param  array<int, int|string>  $tujuanTerpasang  TP yang sudah tertaut ke butir;
     *   selalu ikut dihitung walau di luar daftar dasar, agar pembilang tidak pernah
     *   melebihi penyebut.
     */
    public static function tpAktif(Kartusoal $kartu, array $tujuanTerpasang = []): int
    {
        if (! $kartu->subject_id) {
            return 0;
        }

        $dasar = self::tujuanQuery($kartu)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $semua = array_values(array_unique(array_merge($dasar, array_map('intval', $tujuanTerpasang))));

        return count($semua);
    }

    /**
     * Satu definisi TP yang berlaku untuk sebuah kartu. Dipakai penyebut cakupan,
     * daftar pilihan TP di halaman detail, generate item AI, dan validateCoverage,
     * supaya himpunan yang ditawarkan sama dengan himpunan yang dihitung.
     *
     * Isinya: aktif + disetujui, mapel/periode kartu, milik guru pemilik kartu
     * (master CP sekolah selalu ikut), dan tingkat kartu bila kartu punya tingkat.
     */
    public static function tujuanQuery(Kartusoal $kartu): Builder
    {
        $query = CapaianPembelajaran::query()
            ->cocokUntuk($kartu->subject_id ?: null, $kartu->academic_year_id ?: null, $kartu->academic_semester_id ?: null)
            ->dipakaiOleh($kartu->teacher_id ?: null);

        // Filter tingkat konsisten dengan TujuanScopeService: TP dengan
        // tingkat yang sama dengan kartu, atau TP tanpa tingkat (master CP
        // kelolaan admin yang berlaku umum). Fase tidak disaring terpisah
        // karena master CP tidak punya fase — filter tingkat sudah cukup.
        $levelKartu = trim((string) $kartu->level);
        if ($levelKartu !== '') {
            $query->where(function ($q) use ($levelKartu) {
                $q->whereNull('tingkat')->orWhere('tingkat', '')->orWhere('tingkat', $levelKartu);
            });
        }

        return $query;
    }
}
