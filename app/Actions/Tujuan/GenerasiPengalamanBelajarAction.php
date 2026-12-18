<?php

namespace App\Actions\Tujuan;

use App\Models\AiGenerationLog;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Susun saran pengalaman belajar Pembelajaran Mendalam (prinsip berkesadaran,
 * bermakna, menggembirakan; tahapan Memahami, Mengaplikasikan, Merefleksikan,
 * serta Kemitraan & Lingkungan Belajar) per topik/lingkup materi secara batch (maks 6).
 */
class GenerasiPengalamanBelajarAction
{
    public const UKURAN_BATCH = 6;

    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
    ) {}

    /**
     * @param  Collection<int, TujuanPembelajaran>  $tpList
     * @return array<int, array{
     *     topik: string,
     *     kode_tp: string,
     *     tp_ids: array<int, int>,
     *     memahami: string,
     *     mengaplikasikan: string,
     *     merefleksikan: string,
     *     kemitraan: string
     * }>
     */
    public function execute(User $user, Collection $tpList, string $mapelNama, string $fase): array
    {
        if ($tpList->isEmpty()) {
            throw new InvalidArgumentException('Pilih atau buat minimal satu Tujuan Pembelajaran terlebih dahulu.');
        }

        $apiKey = trim($this->keys->forUser($user));
        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda atau Pengaturan Sistem.');
        }

        // Kelompokkan TP berdasarkan lingkup materi (materi_pokok / elemen_cp / kode).
        $kelompok = $tpList->groupBy(function (TujuanPembelajaran $tp): string {
            $topik = trim((string) ($tp->materi_pokok ?: ($tp->materi_esensial ?: $tp->elemen_cp)));

            return $topik !== '' ? $topik : ('Topik '.$tp->kode);
        });

        $daftarTopik = $kelompok->map(function (Collection $tps, string $topik): array {
            $kodes = $tps->pluck('kode')->filter()->values();
            $kodeLabel = $kodes->count() > 1
                ? $kodes->first().'–'.$kodes->last()
                : (string) ($kodes->first() ?? '');

            return [
                'topik' => $topik,
                'kode_tp' => $kodeLabel,
                'tp_ids' => $tps->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'tp' => $tps->pluck('deskripsi')->filter()->values()->all(),
            ];
        })->values();

        $systemPrompt = <<<'SYS'
            Anda pakar desain Pembelajaran Mendalam (Deep Learning) Kurikulum Nasional Indonesia.
            Tugas: merancang pengalaman belajar per topik/lingkup materi dengan prinsip Berkesadaran (mindful), Bermakna (meaningful), dan Menggembirakan (joyful).

            KOMPONEN PER TOPIK
            - memahami: aktivitas membangun pengetahuan awal, eksplorasi konsep, dan pemahaman bermakna.
            - mengaplikasikan: aktivitas praktik kontekstual, pemecahan masalah nyata, atau proyek kolaboratif.
            - merefleksikan: aktivitas metakognisi, umpan balik diri, dan penarikan kesimpulan/rencana tindak lanjut.
            - kemitraan: kemitraan belajar (antar-murid, guru lintas mapel, orang tua/komunitas) dan lingkungan belajar fisik/virtual yang realistis.

            ATURAN KELUARAN
            - Gunakan persis nama topik dari masukan.
            - Ringkas, konkret, operasional (2–4 kalimat tiap komponen).
            - Balas HANYA JSON valid sesuai skema, tanpa teks pembuka atau pagar markdown.
            SYS;

        $hasil = [];
        $byTopikLower = $daftarTopik->keyBy(fn (array $t) => mb_strtolower($t['topik']));

        foreach ($daftarTopik->chunk(self::UKURAN_BATCH) as $batch) {
            $payloadTopik = $batch->map(fn (array $t) => [
                'topik' => $t['topik'],
                'tp' => $t['tp'],
            ])->values()->toJson(JSON_UNESCAPED_UNICODE);

            $userPrompt = <<<USER
                Susun pengalaman belajar Pembelajaran Mendalam untuk Mapel {$mapelNama} (Fase {$fase}).
                Daftar Topik dan TP terkait:
                {$payloadTopik}

                Balas HANYA JSON:
                {"pb":[{"topik":"","memahami":"","mengaplikasikan":"","merefleksikan":"","kemitraan":""}]}
                USER;

            try {
                $json = $this->gemini->kirimJson($apiKey, $userPrompt, 4096, $systemPrompt);
            } catch (\Throwable $e) {
                $this->catatLog($user, $systemPrompt, $userPrompt, null, 'error', 0);
                throw $e;
            }

            $rows = is_array($json['pb'] ?? null)
                ? $json['pb']
                : (is_array($json['items'] ?? null) ? $json['items'] : (array_is_list($json) ? $json : []));

            $this->catatLog($user, $systemPrompt, $userPrompt, $json, 'success', count($rows));

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $nama = trim((string) ($row['topik'] ?? ''));
                $sumber = $byTopikLower->get(mb_strtolower($nama));
                if (! $sumber) {
                    continue;
                }

                $hasil[] = [
                    'topik' => $sumber['topik'],
                    'kode_tp' => $sumber['kode_tp'],
                    'tp_ids' => $sumber['tp_ids'],
                    'memahami' => trim((string) ($row['memahami'] ?? '')),
                    'mengaplikasikan' => trim((string) ($row['mengaplikasikan'] ?? '')),
                    'merefleksikan' => trim((string) ($row['merefleksikan'] ?? '')),
                    'kemitraan' => trim((string) ($row['kemitraan'] ?? '')),
                ];
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>|null  $response
     */
    private function catatLog(?User $user, string $system, string $prompt, ?array $response, string $status, int $count): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user?->id,
                'fitur' => 'generate_pengalaman_belajar',
                'system_instruction' => $system,
                'prompt' => $prompt,
                'response' => $response !== null ? json_encode($response, JSON_UNESCAPED_UNICODE) : null,
                'model' => $this->gemini->lastModel !== '' ? $this->gemini->lastModel : null,
                'prompt_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => $usage['candidatesTokenCount'] ?? ($usage['totalTokenCount'] ?? null),
                'total_tokens' => $usage['totalTokenCount'] ?? null,
                'status' => $status,
                'item_count' => $count,
            ]);
        } catch (\Throwable) {
            // Kegagalan audit tidak menggagalkan generate.
        }
    }
}
