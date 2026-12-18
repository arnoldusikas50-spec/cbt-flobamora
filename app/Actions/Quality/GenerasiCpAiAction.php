<?php

namespace App\Actions\Quality;

use App\Models\AiGenerationLog;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\CpElemenSync;
use App\Services\GeminiClient;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generate Master Capaian Pembelajaran (CP) per mata pelajaran dan kelas/fase
 * memakai Gemini AI sesuai regulasi resmi yang berlaku:
 * - Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (mapel umum/kejuruan/pilihan)
 * - Kepka BKPDM Kemendikdasmen No. 020 Tahun 2026 (khusus mapel agama)
 *
 * Setiap eksekusi menimpa data Master CP lama pada cakupan mapel + kelas/fase
 * yang dipilih. Baris CP lama yang masih dipakai TP/soal/nilai diperbarui
 * in-place agar referensinya tetap utuh.
 */
class GenerasiCpAiAction
{
    public const REGULASI_BSKAP_046 = 'Keputusan Kepala BSKAP Nomor 046/H/KR/2025';

    public const REGULASI_BKPDM_020 = 'Keputusan Kepala BKPDM Nomor 020 Tahun 2026';

    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
        private CpElemenSync $elemenSync,
    ) {}

    /**
     * Deteksi apakah mata pelajaran termasuk rumpun Pendidikan Agama & Budi Pekerti
     * (atau mapel keagamaan) sehingga wajib mengikuti Kepka BKPDM No. 020 Tahun 2026.
     */
    public static function isMapelAgama(?Subject $subject): bool
    {
        if ($subject === null) {
            return false;
        }

        $gabungan = trim(implode(' ', array_filter([
            (string) $subject->name,
            (string) $subject->short_name,
            (string) $subject->code,
        ])));

        if ($gabungan === '') {
            return false;
        }

        return preg_match(
            '/\b(?:agama|budi\s+pekerti|kepercayaan\s+terhadap\s+tuhan|pendidikan\s+kepercayaan|pai|paibp|pabp|pabk|pak|pakat|pah|pab|pakh|al[-\s]?qur\'?an|quran\s+hadis|akidah|aqidah|fikih|fiqih|sejarah\s+kebudayaan\s+islam|ski)\b/iu',
            $gabungan
        ) === 1;
    }

    /**
     * Tentukan regulasi resmi yang berlaku untuk mata pelajaran terpilih.
     *
     * @return array{is_agama: bool, regulasi: string, keterangan: string}
     */
    public static function regulasiUntuk(?Subject $subject, ?bool $overrideAgama = null): array
    {
        $isAgama = $overrideAgama ?? self::isMapelAgama($subject);

        if ($isAgama) {
            return [
                'is_agama' => true,
                'regulasi' => self::REGULASI_BKPDM_020,
                'keterangan' => 'Perubahan atas Kepka BSKAP Nomor 046/H/KR/2025 khusus mata pelajaran Pendidikan Agama dan Budi Pekerti.',
            ];
        }

        return [
            'is_agama' => false,
            'regulasi' => self::REGULASI_BSKAP_046,
            'keterangan' => 'Capaian Pembelajaran pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah.',
        ];
    }

    /**
     * Hasilkan pratinjau CP dengan AI tanpa menyentuh database.
     *
     * @return array{
     *     items: array<int, array{elemen_cp: ?string, deskripsi: string, sumber_regulasi: string}>,
     *     regulasi: string,
     *     is_agama: bool,
     *     fase: string,
     *     tingkat: ?string,
     *     catatan: string,
     *     lama_total: int,
     *     lama_dipakai: int
     * }
     */
    public function preview(
        User $user,
        Subject $subject,
        string $fase,
        ?string $kelasValid = null,
        string $catatan = '',
        ?bool $overrideAgama = null
    ): array {
        $apiKey = trim($this->keys->forUser($user));
        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda atau Pengaturan Sistem.');
        }

        $fase = strtoupper(trim($fase));
        if (! in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            throw new InvalidArgumentException('Fase CP harus bernilai A sampai F.');
        }

        $infoRegulasi = self::regulasiUntuk($subject, $overrideAgama);
        [$systemPrompt, $userPrompt] = $this->bangunPrompt($subject, $fase, $kelasValid, $catatan, $infoRegulasi);

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $userPrompt, 8192, $systemPrompt);
        } catch (\Throwable $e) {
            $this->catatLog($user, $systemPrompt, $userPrompt, null, 'error', 0);
            throw $e;
        }

        $ternormalisasi = $this->normalisasiHasil($hasil, $infoRegulasi['regulasi']);

        if ($ternormalisasi['items'] === []) {
            $this->catatLog($user, $systemPrompt, $userPrompt, $hasil, 'error', 0);
            throw new InvalidArgumentException('AI tidak mengembalikan rumusan Capaian Pembelajaran yang valid. Silakan coba lagi.');
        }

        $this->catatLog($user, $systemPrompt, $userPrompt, $hasil, 'success', count($ternormalisasi['items']));

        $lamaList = $this->queryCakupanLama($subject->id, $fase, $kelasValid)->get();
        $lamaDipakai = $lamaList->filter(fn (CapaianPembelajaran $cp) => $cp->isUsed())->count();

        return [
            'items' => $ternormalisasi['items'],
            'regulasi' => $infoRegulasi['regulasi'],
            'is_agama' => $infoRegulasi['is_agama'],
            'fase' => $fase,
            'tingkat' => $kelasValid,
            'catatan' => $ternormalisasi['catatan'],
            'lama_total' => $lamaList->count(),
            'lama_dipakai' => $lamaDipakai,
        ];
    }

    /**
     * Simpan daftar item CP (dari preview yang sudah ditinjau/disunting) dan timpa data lama.
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{
     *     items: array<int, CapaianPembelajaran>,
     *     regulasi: string,
     *     is_agama: bool,
     *     fase: string,
     *     tingkat: ?string,
     *     baru: int,
     *     ditimpa_in_place: int,
     *     dihapus: int,
     *     dipertahankan: int,
     *     total: int
     * }
     */
    public function simpanDariPreview(
        Subject $subject,
        string $fase,
        ?string $kelasValid,
        array $rawItems,
        ?bool $overrideAgama = null
    ): array {
        $fase = strtoupper(trim($fase));
        if (! in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            throw new InvalidArgumentException('Fase CP harus bernilai A sampai F.');
        }

        $infoRegulasi = self::regulasiUntuk($subject, $overrideAgama);
        $ternormalisasi = $this->normalisasiHasil(['items' => $rawItems], $infoRegulasi['regulasi']);

        if ($ternormalisasi['items'] === []) {
            throw new InvalidArgumentException('Pilih atau isi minimal satu rumusan Capaian Pembelajaran yang valid untuk disimpan.');
        }

        $hasilSimpan = $this->timpaMasterCp(
            $subject->id,
            $fase,
            $kelasValid,
            $ternormalisasi['items']
        );

        return [
            'items' => $hasilSimpan['disimpan'],
            'regulasi' => $infoRegulasi['regulasi'],
            'is_agama' => $infoRegulasi['is_agama'],
            'fase' => $fase,
            'tingkat' => $kelasValid,
            'baru' => $hasilSimpan['baru'],
            'ditimpa_in_place' => $hasilSimpan['ditimpa_in_place'],
            'dihapus' => $hasilSimpan['dihapus'],
            'dipertahankan' => $hasilSimpan['dipertahankan'],
            'total' => count($hasilSimpan['disimpan']),
        ];
    }

    /**
     * @return array{
     *     items: array<int, CapaianPembelajaran>,
     *     regulasi: string,
     *     is_agama: bool,
     *     fase: string,
     *     tingkat: ?string,
     *     baru: int,
     *     ditimpa_in_place: int,
     *     dihapus: int,
     *     dipertahankan: int,
     *     total: int,
     *     catatan: string
     * }
     */
    public function execute(
        User $user,
        Subject $subject,
        string $fase,
        ?string $kelasValid = null,
        string $catatan = '',
        ?bool $overrideAgama = null
    ): array {
        $pratinjau = $this->preview($user, $subject, $fase, $kelasValid, $catatan, $overrideAgama);
        $tersimpan = $this->simpanDariPreview($subject, $fase, $kelasValid, $pratinjau['items'], $overrideAgama);

        return $tersimpan + ['catatan' => $pratinjau['catatan']];
    }

    /**
     * @param  array{is_agama: bool, regulasi: string, keterangan: string}  $infoRegulasi
     * @return array{0: string, 1: string}
     */
    private function bangunPrompt(
        Subject $subject,
        string $fase,
        ?string $kelasValid,
        string $catatan,
        array $infoRegulasi
    ): array {
        $regulasi = $infoRegulasi['regulasi'];
        $jenjang = '';
        try {
            $jenjang = trim((string) AppSetting::instance()->jenjang);
        } catch (\Throwable) {
            $jenjang = '';
        }

        $labelFase = CapaianPembelajaran::labelFase($fase);
        $cakupanKelas = $kelasValid !== null
            ? "Kelas {$kelasValid} (bagian dari {$labelFase})"
            : "Seluruh kelas pada {$labelFase}";

        $instruksiRegulasi = $infoRegulasi['is_agama']
            ? "Mata pelajaran ini termasuk RUMPUN PENDIDIKAN AGAMA. Wajib mengacu pada {$regulasi} (tentang Perubahan atas Keputusan Kepala BSKAP Nomor 046/H/KR/2025 untuk mata pelajaran Pendidikan Agama dan Budi Pekerti). Susun seluruh elemen resmi sesuai agama terkait (misal untuk PAI: Al-Qur'an dan Hadis, Akidah, Akhlak, Fikih, Sejarah Peradaban Islam; untuk Agama Kristen/Katolik/Hindu/Buddha/Khonghucu sesuai elemen resminya pada BKPDM 020/2026) yang menguatkan aspek sikap spiritual, akhlak mulia, pengetahuan keagamaan, dan keterampilan pengamalan ajaran agama."
            : "Wajib mengacu pada {$regulasi} (tentang Capaian Pembelajaran pada Pendidikan Anak Usia Dini, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah). Susun seluruh elemen resmi mata pelajaran sesuai naskah Kepka BSKAP 046/H/KR/2025.";

        $instruksiKelas = $kelasValid !== null
            ? "Karena permintaan ini ditujukan PER KELAS (Kelas {$kelasValid}), turunkan ruang lingkup materi dan kedalaman kompetensi tiap elemen secara proporsional untuk Kelas {$kelasValid} sambil tetap setia pada kompetensi inti {$labelFase} dalam {$regulasi}."
            : "Karena permintaan ini ditujukan PER FASE ({$labelFase}), susun rumusan CP fase yang utuh untuk setiap elemen resmi dalam {$regulasi}.";

        $systemPrompt = <<<SYS
            Kamu adalah pakar kurikulum nasional Indonesia (Kemendikdasmen) yang menguasai dokumen resmi Capaian Pembelajaran Kurikulum Merdeka.

            REGULASI YANG BERLAKU
            {$instruksiRegulasi}

            ATURAN PENYUSUNAN CAPAIAN PEMBELAJARAN (CP)
            1. Pecah CP mata pelajaran menjadi beberapa butir berdasarkan ELEMEN CP resmi yang berlaku pada mata pelajaran dan fase tersebut. Jangan mencampur dua elemen berbeda dalam satu baris item.
            2. Setiap item wajib memiliki:
               - "elemen_cp": nama elemen resmi singkat dan baku (maksimal 100 karakter).
               - "deskripsi": rumusan lengkap Capaian Pembelajaran untuk elemen tersebut dalam bahasa Indonesia baku Kurikulum Merdeka (diawali "Pada akhir Fase {$fase}, peserta didik mampu ..." atau "Peserta didik mampu ...").
               - "sumber_regulasi": wajib tertulis "{$regulasi}".
            3. {$instruksiKelas}
            4. Pastikan seluruh elemen wajib mata pelajaran pada fase tersebut tercakup secara lengkap dan akurat, tanpa mengarang elemen fiktif di luar regulasi.

            KELUARAN
            Balas HANYA dengan JSON valid sesuai skema yang diberikan, tanpa teks pembuka atau penutup, tanpa pagar markdown.
            SYS;

        $jenjangInfo = $jenjang !== '' ? $jenjang : 'Umum / Nasional';
        $catatanBersih = trim($catatan) !== '' ? trim($catatan) : '-';

        $userPrompt = <<<USER
            <konteks>
            Mata Pelajaran: {$subject->name}
            Kode Mapel: {$subject->code}
            Jenjang Sekolah: {$jenjangInfo}
            Fase: {$labelFase}
            Cakupan Generate: {$cakupanKelas}
            Peraturan Berlaku: {$regulasi}
            Catatan Tambahan: {$catatanBersih}
            </konteks>

            <skema_json>
            {
              "regulasi": "{$regulasi}",
              "items": [
                {
                  "elemen_cp": "Nama Elemen CP Resmi",
                  "deskripsi": "Rumusan lengkap Capaian Pembelajaran elemen ini sesuai regulasi.",
                  "sumber_regulasi": "{$regulasi}"
                }
              ],
              "catatan": "Ringkasan singkat cakupan elemen CP yang dihasilkan"
            }
            </skema_json>

            Hasilkan Capaian Pembelajaran resmi per elemen untuk mata pelajaran dan cakupan di atas sekarang.
            USER;

        return [$systemPrompt, $userPrompt];
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>  $hasil
     * @return array{items: array<int, array{elemen_cp: ?string, deskripsi: string, sumber_regulasi: string}>, catatan: string}
     */
    private function normalisasiHasil(array $hasil, string $regulasiWajib): array
    {
        $rawItems = $hasil['items'] ?? $hasil['data'] ?? $hasil['capaian'] ?? (array_is_list($hasil) ? $hasil : []);
        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        $items = [];
        $unikIsi = [];

        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                continue;
            }

            $deskripsi = trim((string) ($row['deskripsi'] ?? $row['uraian'] ?? $row['capaian_pembelajaran'] ?? $row['isi'] ?? ''));
            if ($deskripsi === '') {
                continue;
            }

            $kunciIsi = CapaianPembelajaran::normalisasiIsiCp($deskripsi);
            if ($kunciIsi === '' || isset($unikIsi[$kunciIsi])) {
                continue;
            }
            $unikIsi[$kunciIsi] = true;

            $elemenRaw = trim((string) ($row['elemen_cp'] ?? $row['elemen'] ?? ''));
            $elemen = $elemenRaw !== '' ? mb_substr($elemenRaw, 0, 100) : null;

            $sumberRaw = trim((string) ($row['sumber_regulasi'] ?? ''));
            $sumber = $this->normalisasiSumberRegulasi($sumberRaw, $regulasiWajib);

            $items[] = [
                'elemen_cp' => $elemen,
                'deskripsi' => $deskripsi,
                'sumber_regulasi' => $sumber,
            ];
        }

        return [
            'items' => $items,
            'catatan' => trim((string) ($hasil['catatan'] ?? '')),
        ];
    }

    private function normalisasiSumberRegulasi(string $sumberRaw, string $regulasiWajib): string
    {
        if ($sumberRaw === '') {
            return $regulasiWajib;
        }

        $cocok = $regulasiWajib === self::REGULASI_BKPDM_020
            ? (str_contains($sumberRaw, '020') && str_contains($sumberRaw, '2026'))
            : str_contains($sumberRaw, '046/H/KR/2025');

        return $cocok ? mb_substr($sumberRaw, 0, 500) : $regulasiWajib;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<CapaianPembelajaran>
     */
    private function queryCakupanLama(int $mapelId, string $fase, ?string $kelasValid)
    {
        $query = CapaianPembelajaran::query()
            ->master()
            ->where('mapel_id', $mapelId)
            ->untukFase($fase);

        if ($kelasValid !== null) {
            $query->where('tingkat', $kelasValid);
        }

        return $query;
    }

    /**
     * Timpa data Master CP lama pada cakupan (mapel_id, fase, kelas/tingkat) tertentu.
     *
     * @param  array<int, array{elemen_cp: ?string, deskripsi: string, sumber_regulasi: string}>  $items
     * @return array{disimpan: array<int, CapaianPembelajaran>, baru: int, ditimpa_in_place: int, dihapus: int, dipertahankan: int}
     */
    private function timpaMasterCp(int $mapelId, string $fase, ?string $kelasValid, array $items): array
    {
        return DB::transaction(function () use ($mapelId, $fase, $kelasValid, $items): array {
            $lamaList = $this->queryCakupanLama($mapelId, $fase, $kelasValid)->orderBy('id')->get();

            $lamaDipakai = [];
            $dihapus = 0;

            foreach ($lamaList as $cpLama) {
                if ($cpLama->isUsed()) {
                    $lamaDipakai[] = $cpLama;
                } else {
                    $cpLama->delete();
                    $dihapus++;
                }
            }

            // Pasangkan baris lama yang masih terpakai dengan item baru agar referensi
            // TP, kartu soal, bank soal, atau ledger nilai tetap valid sambil isinya ditimpa.
            $terpasang = [];
            $dipakaiTerpakai = [];

            foreach ($items as $idx => $item) {
                $normBaru = CpElemenSync::normalisasi($item['elemen_cp']);
                if ($normBaru === '') {
                    continue;
                }

                foreach ($lamaDipakai as $j => $cpLama) {
                    if (isset($dipakaiTerpakai[$j])) {
                        continue;
                    }
                    if (CpElemenSync::normalisasi($cpLama->elemen_cp) === $normBaru) {
                        $terpasang[$idx] = $cpLama;
                        $dipakaiTerpakai[$j] = true;
                        break;
                    }
                }
            }

            foreach ($items as $idx => $item) {
                if (isset($terpasang[$idx])) {
                    continue;
                }

                foreach ($lamaDipakai as $j => $cpLama) {
                    if (! isset($dipakaiTerpakai[$j])) {
                        $terpasang[$idx] = $cpLama;
                        $dipakaiTerpakai[$j] = true;
                        break;
                    }
                }
            }

            $disimpan = [];
            $baru = 0;
            $ditimpaInPlace = 0;

            foreach ($items as $idx => $item) {
                if (isset($terpasang[$idx])) {
                    /** @var CapaianPembelajaran $cpTarget */
                    $cpTarget = $terpasang[$idx];
                    $cpTarget->update([
                        'deskripsi' => $item['deskripsi'],
                        'tingkat' => $kelasValid,
                        'fase' => $fase,
                        'elemen_cp' => $item['elemen_cp'],
                        'sumber_regulasi' => $item['sumber_regulasi'],
                    ]);
                    $cpSegar = $cpTarget->fresh();
                    $this->elemenSync->sinkronkanMaster($cpSegar);
                    $disimpan[] = $cpSegar;
                    $ditimpaInPlace++;

                    continue;
                }

                $duplikat = CapaianPembelajaran::duplikatMaster([
                    'mapel_id' => $mapelId,
                    'fase' => $fase,
                    'tingkat' => $kelasValid,
                    'deskripsi' => $item['deskripsi'],
                ]);

                if ($duplikat !== null) {
                    $duplikat->update([
                        'elemen_cp' => $item['elemen_cp'],
                        'sumber_regulasi' => $item['sumber_regulasi'],
                    ]);
                    $cpSegar = $duplikat->fresh();
                    $this->elemenSync->sinkronkanMaster($cpSegar);
                    $disimpan[] = $cpSegar;
                    $ditimpaInPlace++;

                    continue;
                }

                $cp = CapaianPembelajaran::create([
                    'kode' => CapaianPembelajaran::kodeCpBerikutnya($mapelId, $fase),
                    'deskripsi' => $item['deskripsi'],
                    'tingkat' => $kelasValid,
                    'fase' => $fase,
                    'elemen_cp' => $item['elemen_cp'],
                    'sumber_regulasi' => $item['sumber_regulasi'],
                    'mapel_id' => $mapelId,
                ]);
                $cpSegar = $cp->fresh();
                $this->elemenSync->sinkronkanMaster($cpSegar);
                $disimpan[] = $cpSegar;
                $baru++;
            }

            $dipertahankan = count($lamaDipakai) - count($dipakaiTerpakai);

            return [
                'disimpan' => $disimpan,
                'baru' => $baru,
                'ditimpa_in_place' => $ditimpaInPlace,
                'dihapus' => $dihapus,
                'dipertahankan' => max(0, $dipertahankan),
            ];
        });
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>|null  $response
     */
    private function catatLog(?User $user, string $system, string $userPrompt, ?array $response, string $status, int $itemCount): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user?->id,
                'fitur' => 'generate_cp',
                'system_instruction' => $system,
                'prompt' => $userPrompt,
                'response' => $response !== null ? json_encode($response, JSON_UNESCAPED_UNICODE) : null,
                'model' => $this->gemini->lastModel !== '' ? $this->gemini->lastModel : null,
                'prompt_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => $usage['candidatesTokenCount'] ?? ($usage['totalTokenCount'] ?? null),
                'total_tokens' => $usage['totalTokenCount'] ?? null,
                'status' => $status,
                'item_count' => $itemCount,
            ]);
        } catch (\Throwable) {
            // Kegagalan audit tidak boleh menggagalkan proses generate CP.
        }
    }
}
