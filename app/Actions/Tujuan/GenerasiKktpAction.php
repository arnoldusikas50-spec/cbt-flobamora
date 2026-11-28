<?php

namespace App\Actions\Tujuan;

use App\Models\Teacher;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use InvalidArgumentException;

/**
 * Rumuskan KKTP (Kriteria Ketercapaian Tujuan Pembelajaran) untuk satu rumusan TP —
 * padanan CI4 `generateKktpAi()`. Hasilnya tidak disimpan; halaman yang mengisi kolomnya
 * lalu mengirimnya bersama Simpan.
 */
class GenerasiKktpAction
{
    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys
    ) {}

    public function execute(Teacher $guru, ?User $user, string $tujuan, string $level = '', string $materi = ''): string
    {
        $tujuan = trim($tujuan);

        if ($tujuan === '') {
            throw new InvalidArgumentException('Kalimat Tujuan Pembelajaran wajib diisi');
        }

        $apiKey = $this->keys->forUser($user);

        if (trim($apiKey) === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda');
        }

        $prompt = <<<PROMPT
            Anda adalah Pakar Evaluasi Kurikulum Merdeka Indonesia.
            Buatkan Kriteria Ketercapaian Tujuan Pembelajaran (KKTP) yang ringkas, terukur, dan operasional (menggantikan KKM) untuk Tujuan Pembelajaran berikut:

            - TP: "{$tujuan}"
            - Level Kognitif: {$level}
            - Materi: {$materi}

            Output WAJIB berupa JSON object MURNI dengan 1 field utama "kktp":
            {"kktp": "Peserta didik dianggap mencapai TP ini jika:\\n1. ...\\n2. ...\\n3. ..."}
            PROMPT;

        $hasil = $this->gemini->kirimJson($apiKey, $prompt, 1024);

        $kktp = $hasil['kktp'] ?? ($hasil[0] ?? $hasil);

        $teks = trim($this->ratakanTeks($kktp));

        if ($teks === '') {
            throw new InvalidArgumentException('Gagal memproses KKTP dari AI.');
        }

        return $teks;
    }

    private function ratakanTeks(mixed $nilai): string
    {
        if (is_string($nilai) || is_numeric($nilai)) {
            return (string) $nilai;
        }

        if (! is_array($nilai)) {
            return '';
        }

        $baris = [];
        foreach ($nilai as $item) {
            $teks = trim($this->ratakanTeks($item));
            if ($teks !== '') {
                $baris[] = $teks;
            }
        }

        return implode("\n", $baris);
    }
}
