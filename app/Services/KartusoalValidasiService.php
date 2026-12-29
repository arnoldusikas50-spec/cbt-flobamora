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
     *     tp_tidak_sah: int,
     *     pct_tp_cover: float,
     *     linked_item_count: int,
     *     hots_count: int,
     *     hots_pct: float,
     *     fase_mismatch: int,
     *     warnings: array<int, array{level: string, pesan: string}>,
     *     valid: bool
     * }
     */
    public static function analisis(Kartusoal $kartu): array
    {
        /** @var Collection<int, KartusoalItem> $items */
        $items = KartusoalItem::with(['soal.tujuanPembelajaran', 'tujuanPembelajaran'])->where('kartu_soal_id', $kartu->id)->get();

        $total = $items->count();
        // Butir bertaut boleh tidak menyimpan TP sendiri; yang dihitung tetap tujuan
        // efektifnya, sama seperti yang dipakai asQuestion() saat generate bank.
        $tujuanEfektif = $items
            ->map(fn (KartusoalItem $item) => (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id))
            ->filter()
            ->values();
        // Jumlah butir yang punya TP efektif, bukan jumlah TP unik: lima butir pada satu
        // TP menghasilkan 5 di sini dan 1 di `tp_tercover`.
        $linkedItems = $tujuanEfektif->count();

        // Satu jalur hitung cakupan: satu kode TP = satu baris, pembilang dan penyebut
        // dari himpunan yang sama dengan validateCoverage().
        $cakupan = self::cakupan($kartu, $tujuanEfektif->all());
        $tpTercover = $cakupan['tercover'];
        $tpTotal = $cakupan['total'];
        $tpTidakSah = $cakupan['tidak_sah']->count();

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

        $pctTpCover = $cakupan['pct'];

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
                // TP efektif: TP butir, fallback TP soal bank yang ditaut — sama
                // dengan hitungan cakupan dan HOTS di atas.
                $tp = $item->tujuanPembelajaran ?: $item->soal?->tujuanPembelajaran;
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
                'tp_tidak_sah' => 0,
                'pct_tp_cover' => 0.0,
                'linked_item_count' => 0,
                'hots_count' => 0,
                'hots_pct' => 0.0,
                'fase_mismatch' => 0,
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

        if ($tpTidakSah > 0) {
            $warnings[] = [
                'level' => 'warning',
                'pesan' => "{$tpTidakSah} Tujuan Pembelajaran pada butir tidak sah untuk kartu ini "
                    .'(nonaktif, belum disetujui, milik guru lain, atau di luar periode/tingkat) '
                    .'dan tidak dihitung dalam cakupan. Perbarui atau lepaskan TP butir tersebut.',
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
            'tp_tidak_sah' => $tpTidakSah,
            'pct_tp_cover' => $pctTpCover,
            'linked_item_count' => $linkedItems,
            'hots_count' => $hotsCount,
            'hots_pct' => $hotsPct,
            'fase_mismatch' => $faseMismatch,
            'warnings' => $warnings,
            'valid' => $warnings === [],
        ];
    }

    /**
     * Himpunan TP kartu setelah deduplikasi per kode. Satu kode hanya dihitung dan
     * ditawarkan sekali. Bila beberapa baris memakai kode yang sama (mis. master CP
     * dan TP guru), yang dipilih: TP milik guru pemilik kartu, lalu id terkecil.
     *
     * @param  array<int, int|string>  $tertaut  dipertahankan untuk kompatibilitas pemanggil; TP di luar himpunan dasar tidak lagi disertakan
     * @return Collection<int, CapaianPembelajaran>
     */
    public static function tujuanUntukKartu(Kartusoal $kartu, array $tertaut = []): Collection
    {
        $dasar = self::tujuanQuery($kartu)->get();

        // TP tertaut di luar himpunan dasar (nonaktif/belum approved/milik guru lain/
        // periode atau tingkat lain) TIDAK ikut penyebut maupun pembilang. TP itu
        // dilaporkan terpisah lewat cakupan()['tidak_sah'] dan warning analisis.
        $guruId = (int) $kartu->teacher_id;

        return $dasar
            ->groupBy(fn (CapaianPembelajaran $tp) => self::kunciTp($tp))
            ->map(fn (Collection $grup) => $grup->sortBy(fn (CapaianPembelajaran $tp) => [
                // 0 = milik guru pemilik kartu, 1 = baris lain (master CP).
                ($guruId > 0 && (int) $tp->teacher_id === $guruId) ? 0 : 1,
                (int) $tp->id,
            ])->first())
            ->sortBy('kode')
            ->values();
    }

    /**
     * Cakupan TP kartu setelah deduplikasi kode. Dipakai `analisis()` dan
     * `validateCoverage()` supaya angka di layar dan di endpoint tidak bisa berbeda.
     * Satu kode TP dihitung sekali; hanya TP yang sah untuk kartu (himpunan dasar
     * tujuanUntukKartu) yang menjadi penyebut dan pembilang. TP efektif butir di
     * luar himpunan itu dilaporkan terpisah di `tidak_sah`.
     *
     * @param  array<int, int|string>  $tertaut  TP efektif butir (kolom butir atau TP soal bank)
     * @return array{total: int, tercover: int, pct: float, covered: Collection<int, CapaianPembelajaran>, missing: Collection<int, CapaianPembelajaran>, tidak_sah: Collection<int, CapaianPembelajaran>}
     */
    public static function cakupan(Kartusoal $kartu, array $tertaut = []): array
    {
        // Tanpa mapel tidak ada yang bisa dinyatakan tercakup; kartu seperti ini memang
        // tidak divalidasi cakupan TP.
        if (! $kartu->subject_id) {
            return [
                'total' => 0,
                'tercover' => 0,
                'pct' => 0.0,
                'covered' => collect(),
                'missing' => collect(),
                'tidak_sah' => collect(),
            ];
        }

        $semua = self::tujuanUntukKartu($kartu);
        $tertaut = array_map('intval', $tertaut);

        // Pembilang dihitung dari kode baris yang ditaut butir, bukan dari kode baris
        // yang dipilih: butir bisa menaut baris master sedangkan penyebut memakai baris
        // guru berkode sama, dan baris master itu tidak ikut terpilih.
        $barisTertaut = $tertaut === []
            ? collect()
            : CapaianPembelajaran::query()->whereIn('id', $tertaut)->get();

        $kodeTercover = $barisTertaut
            ->map(fn (CapaianPembelajaran $tp) => self::kunciTp($tp))
            ->unique();

        $kunciSah = $semua->map(fn (CapaianPembelajaran $tp) => self::kunciTp($tp))->all();
        $tidakSah = $barisTertaut
            ->reject(fn (CapaianPembelajaran $tp) => in_array(self::kunciTp($tp), $kunciSah, true))
            ->unique(fn (CapaianPembelajaran $tp) => self::kunciTp($tp))
            ->values();

        $tercakup = fn (CapaianPembelajaran $tp) => $kodeTercover->contains(self::kunciTp($tp));
        $covered = $semua->filter($tercakup);
        $total = $semua->count();

        return [
            'total' => $total,
            'tercover' => $covered->count(),
            'pct' => $total > 0 ? round($covered->count() / $total * 100, 1) : 0.0,
            'covered' => $covered->values(),
            'missing' => $semua->reject($tercakup)->values(),
            'tidak_sah' => $tidakSah,
        ];
    }

    /**
     * Peta penyusunan per TP: setiap TP yang berlaku untuk kartu beserta jumlah
     * butir yang tertaut ke kode yang sama. Inilah bahan "susun sesuai kurikulum"
     * — TP tanpa butir adalah sel yang harus diisi berikutnya.
     *
     * Kunci baris sama dengan cakupan(): deduplikasi per kode TP, jadi butir yang
     * menaut master CP ikut terhitung pada baris TP guru berkode sama.
     *
     * @return \Illuminate\Support\Collection<int, array{tp: CapaianPembelajaran, kunci: string, jumlah: int}>
     */
    public static function perincianTp(Kartusoal $kartu): \Illuminate\Support\Collection
    {
        if (! $kartu->subject_id) {
            return collect();
        }

        $items = $kartu->relationLoaded('items')
            ? $kartu->items
            : KartusoalItem::with('soal')->where('kartu_soal_id', $kartu->id)->get();
        $items->loadMissing('soal');

        $tertaut = $items
            ->map(fn (KartusoalItem $item) => (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id))
            ->filter()
            ->values()
            ->all();

        // peta id baris TP → kunci dedup, supaya butir yang menaut baris master
        // tetap terhitung pada TP berkode sama yang terpilih di penyebut.
        $kunciPerId = $tertaut === []
            ? collect()
            : CapaianPembelajaran::query()->whereIn('id', $tertaut)->get(['id', 'kode'])
                ->mapWithKeys(fn (CapaianPembelajaran $tp) => [(int) $tp->id => self::kunciTp($tp)]);

        $hitung = [];
        foreach ($items as $item) {
            $tpId = (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id);
            $kunci = $kunciPerId->get($tpId);

            if ($kunci !== null && $kunci !== '') {
                $hitung[$kunci] = ($hitung[$kunci] ?? 0) + 1;
            }
        }

        return self::tujuanUntukKartu($kartu)
            ->map(fn (CapaianPembelajaran $tp) => [
                'tp' => $tp,
                'kunci' => self::kunciTp($tp),
                'jumlah' => $hitung[self::kunciTp($tp)] ?? 0,
            ])
            ->values();
    }

    /** Kunci deduplikasi TP: kode ternormalisasi, atau id bila kode kosong. */
    public static function kunciTp(?CapaianPembelajaran $tp): string
    {
        if (! $tp) {
            return '';
        }

        $kode = strtoupper((string) preg_replace('/\s+/', '', trim((string) $tp->kode)));

        return $kode !== '' ? 'kode:'.$kode : 'id:'.$tp->id;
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
