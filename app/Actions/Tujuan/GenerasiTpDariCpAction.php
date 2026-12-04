<?php

namespace App\Actions\Tujuan;

use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use App\Support\TujuanLinter;
use InvalidArgumentException;

/**
 * Turunkan Tujuan Pembelajaran dari teks Capaian Pembelajaran resmi (CP 046 /
 * Kepka BSKAP No. 046/H/KR/2025). Prinsipnya: AI tidak boleh mengarang CP —
 * teks CP dikirim sebagai konteks, AI hanya menyusun TP di atasnya.
 *
 * Prompt dipisah system (kaidah penulisan TP) dan user (konteks + skema JSON),
 * setiap pemanggilan dicatat ke ai_generation_logs untuk audit.
 */
class GenerasiTpDariCpAction
{
    /** Rujukan hukum dasar perancangan TP. */
    public const RUJUKAN_CP = 'Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025';

    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys
    ) {}

    /**
     * @param array<string, mixed> $konteks
     * @return array{items: array<int, array<string, mixed>>, cakupan_cp: string, catatan: string}
     */
    public function execute(User $user, array $konteks): array
    {
        $apiKey = trim($this->keys->forUser($user));

        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda.');
        }

        [$systemPrompt, $userPrompt] = $this->bangunPrompt($konteks, $this->systemInstruction());

        $maxToken = min(8192, 1536 + ((int) ($konteks['jumlah'] ?? 5) * 350));

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $userPrompt, $maxToken, $systemPrompt);
        } catch (\Throwable $e) {
            $this->catatFitur($user, 'generate_tp', $systemPrompt, $userPrompt, null, 'error');
            throw $e;
        }

        $this->catatFitur($user, 'generate_tp', $systemPrompt, $userPrompt, $hasil);

        return $this->normalisasiHasil($hasil, $konteks);
    }

    /**
     * Susun ulang SATU TP sesuai instruksi guru (mis. "lebih sederhana",
     * "pakai konteks lokal", "naikkan ke C4") dengan kaidah & CP yang sama.
     *
     * @param array<string, mixed> $konteks
     * @return array<string, mixed> item ternormalisasi + peringatan linter
     */
    public function regenerate(User $user, array $konteks): array
    {
        $apiKey = trim($this->keys->forUser($user));

        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda.');
        }

        $systemPrompt = $this->systemInstruction();
        $tujuan = trim((string) ($konteks['tujuan'] ?? ''));
        $instruksi = trim((string) ($konteks['instruksi'] ?? ''));

        $userPrompt = <<<USER
            <konteks>
            Mata Pelajaran: {$konteks['mapel']}
            Fase: {$konteks['fase']}
            Elemen CP: {$konteks['elemen_cp']}
            Kode CP: {$konteks['kode_cp']}
            </konteks>

            <capaian_pembelajaran>
            {$konteks['sumber_cp']}
            </capaian_pembelajaran>

            <tp_asal>
            {$tujuan}
            </tp_asal>

            <instruksi_guru>
            {$instruksi}
            </instruksi_guru>

            Perbaiki TP di <tp_asal> sesuai <instruksi_guru>, tetap patuhi kaidah penulisan TP dan CP yang sama. Keluarkan JSON dengan satu objek TP:
            {"items": [{"kode": "{$konteks['prefix_kode']}", "elemen_cp": "...", "tujuan": "...", "level_kognitif": "C4", "materi_pokok": "...", "kriteria_ketercapaian": "...", "bagian_cp_terkait": "kutipan bagian CP yang dituju"}]}
            USER;

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $userPrompt, 1536, $systemPrompt);
        } catch (\Throwable $e) {
            $this->catatFitur($user, 'regenerate_tp', $systemPrompt, $userPrompt, null, 'error');
            throw $e;
        }

        $this->catatFitur($user, 'regenerate_tp', $systemPrompt, $userPrompt, $hasil);

        $items = $this->normalisasiHasil($hasil, $konteks);

        return $items['items'][0] ?? [];
    }

    private function systemInstruction(): string
    {
        $rujukan = self::RUJUKAN_CP;

        return <<<SYS
            Kamu adalah pakar kurikulum dan asesmen pendidikan Indonesia yang menguasai Kurikulum Merdeka dan Capaian Pembelajaran (CP) sesuai {$rujukan}.

            TUGAS
            Menyusun Tujuan Pembelajaran (TP) dari CP yang DIBERIKAN pengguna. Gunakan HANYA teks CP pada bagian <capaian_pembelajaran>. Jangan menambah kompetensi atau materi yang tidak tersirat dalam CP tersebut. Jika CP tidak cukup jelas untuk diturunkan, katakan di field "catatan".

            KAIDAH PENULISAN TP
            1. Satu TP = satu kompetensi (kata kerja operasional) + satu lingkup materi. Jangan menggabungkan dua kompetensi dengan kata "dan".
            2. Kompetensi memakai kata kerja operasional yang terukur dan dapat diamati (mis. menjelaskan, menganalisis, membuat, mendemonstrasikan, membandingkan, mengevaluasi). Hindari "memahami", "mengetahui", "mengerti".
            3. Lingkup materi ditulis konkret dan sesuai konteks.
            4. TP berjenjang dari yang paling mudah ke yang paling kompleks, mencakup ranah kognitif C1-C6 secara proporsional.
            5. Seluruh isi CP pada setiap elemen harus tercakup oleh minimal satu TP.
            6. Tingkat kesulitan dan kosakata sesuai fase yang diminta.
            7. Bahasa Indonesia baku, ringkas, satu kalimat per TP.
            8. Untuk setiap TP, sertakan dimensi Profil Lulusan hanya jika benar-benar relevan.

            KELUARAN
            Balas HANYA dengan JSON valid sesuai skema yang diberikan, tanpa teks pembuka, tanpa markdown.
            SYS;
    }

    /**
     * @param array<string, mixed> $k
     * @return array{0: string, 1: string} [systemPrompt, userPrompt]
     */
    public function bangunPrompt(array $k, ?string $systemPrompt = null): array
    {
        $sertakanKktp = (bool) ($k['sertakan_kktp'] ?? true);
        $kktpAturan = $sertakanKktp
            ? ' sertakan kriteria_ketercapaian (KKTP singkat 2-3 poin terukur)'
            : ' kosongkan kriteria_ketercapaian sebagai string kosong';

        $systemPrompt ??= $this->systemInstruction();

        $kelasList = trim((string) ($k['kelas_list'] ?? ''));
        $jumlah = (int) ($k['jumlah'] ?? 5);
        $semester = (int) ($k['semester'] ?? 0);
        $catatan = trim((string) ($k['catatan'] ?? ''));

        $userPrompt = <<<USER
            <konteks>
            Mata Pelajaran: {$k['mapel']}
            Fase: {$k['fase']}
            Tingkat Kelas: {$k['tingkat']}
            Kelas yang tercakup: {$kelasList}
            Kode CP: {$k['kode_cp']}
            Elemen CP: {$k['elemen_cp']}
            Jumlah TP yang diinginkan: {$jumlah}
            Semester: {$semester}
            Catatan guru: {$catatan}
            </konteks>

            <capaian_pembelajaran>
            {$k['sumber_cp']}
            </capaian_pembelajaran>

            <skema_json>
            {
              "items": [
                {
                  "kode": "kode singkat berurutan, mis. {$k['prefix_kode']}.1",
                  "elemen_cp": "nama elemen CP resmi",
                  "tujuan": "rumusan TP satu kalimat diawali KKO",
                  "level_kognitif": "C1|C2|C3|C4|C5|C6",
                  "materi_pokok": "topik esensial singkat",
                  "kriteria_ketercapaian": "KKTP singkat atau string kosong",
                  "bagian_cp_terkait": "kutipan singkat bagian CP yang dituju TP ini"
                }
              ],
              "cakupan_cp": "ringkasan bagian CP yang tercakup TP, dan bagian yang belum tercakup jika ada",
              "catatan": "catatan untuk guru, mis. CP kurang jelas atau perlu verifikasi"
            }
            </skema_json>

            Susun {$jumlah} TP sekarang.{$kktpAturan}.
            USER;

        return [$systemPrompt, $userPrompt];
    }

    /**
     * @param array<string, mixed> $hasil
     * @param array<string, mixed> $konteks
     * @return array{items: array<int, array<string, mixed>>, cakupan_cp: string, catatan: string}
     */
    private function normalisasiHasil(array $hasil, array $konteks): array
    {
        $sertakanKktp = (bool) ($konteks['sertakan_kktp'] ?? true);
        $elemenCp = trim((string) ($konteks['elemen_cp'] ?? ''));
        $prefixKode = (string) ($konteks['prefix_kode'] ?? 'TP');

        $rawItems = $hasil['items'] ?? ($hasil['data'] ?? (isset($hasil['tujuan']) ? [$hasil] : $hasil));
        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        $items = [];
        foreach (array_values(array_filter($rawItems, 'is_array')) as $idx => $item) {
            $tujuanTeks = trim((string) ($item['tujuan'] ?? ($item['deskripsi'] ?? '')));
            if ($tujuanTeks === '') {
                continue;
            }

            $level = CapaianPembelajaran::normalisasiLevelKognitif((string) ($item['level_kognitif'] ?? ''))
                ?? CapaianPembelajaran::deteksiLevelKognitif($tujuanTeks);

            $items[] = [
                'kode' => mb_substr(trim((string) ($item['kode'] ?? ($prefixKode.'.'.($idx + 1)))), 0, 20),
                'elemen_cp' => trim((string) ($item['elemen_cp'] ?? $elemenCp)),
                'tujuan' => $tujuanTeks,
                'level_kognitif' => $level,
                'materi_pokok' => trim((string) ($item['materi_pokok'] ?? '')),
                'kriteria_ketercapaian' => $sertakanKktp ? trim((string) ($item['kriteria_ketercapaian'] ?? '')) : '',
                'bagian_cp_terkait' => trim((string) ($item['bagian_cp_terkait'] ?? '')),
                'peringatan' => TujuanLinter::periksa($tujuanTeks, $level),
            ];
        }

        return [
            'items' => $items,
            'cakupan_cp' => trim((string) ($hasil['cakupan_cp'] ?? '')),
            'catatan' => trim((string) ($hasil['catatan'] ?? '')),
        ];
    }

    private function catatFitur(?User $user, string $fitur, string $system, string $userPrompt, ?array $response, string $status = 'success'): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user?->id,
                'fitur' => $fitur,
                'system_instruction' => $system,
                'prompt' => $userPrompt,
                'response' => $response !== null ? json_encode($response, JSON_UNESCAPED_UNICODE) : null,
                'model' => $this->gemini->lastModel !== '' ? $this->gemini->lastModel : null,
                'prompt_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => $usage['candidatesTokenCount'] ?? ($usage['totalTokenCount'] ?? null),
                'total_tokens' => $usage['totalTokenCount'] ?? null,
                'status' => $status,
            ]);
        } catch (\Throwable) {
            // Kegagalan audit tidak boleh menggagalkan generate.
        }
    }
}
