<?php

namespace App\Services;

use App\Models\Question;

/**
 * DuplicateDetectorService (FR-QB-05)
 *
 * Mendeteksi duplikasi antar butir soal lintas bank soal
 * menggunakan Bag-of-Words fingerprinting berbasis hash MD5.
 */
class DuplicateDetectorService
{
    /**
     * Hitung fingerprint soal dari teks HTML atau plain.
     */
    public function fingerprint(string $html): string
    {
        $teks = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teks = mb_strtolower($teks, 'UTF-8');
        $teks = preg_replace('/[^a-z0-9\s]/u', ' ', $teks);
        $teks = preg_replace('/\s+/', ' ', trim((string) $teks));

        $kata = explode(' ', (string) $teks);
        $kata = array_filter($kata, fn ($w) => mb_strlen($w) > 2);
        $kata = array_diff(array_unique($kata), $this->stopwords());
        sort($kata);

        return md5(implode(' ', $kata));
    }

    /**
     * Periksa apakah butir soal duplikat dengan soal lain di bank berbeda.
     */
    public function checkDuplicate(string $content, ?int $currentBankId = null, ?int $excludeQuestionId = null): array
    {
        $hash = $this->fingerprint($content);

        if (empty($hash)) {
            return [
                'is_duplicate' => false,
                'fingerprint' => $hash,
                'matches' => [],
            ];
        }

        $query = Question::with('questionBank')
            ->whereNotNull('content');

        if ($currentBankId) {
            $query->where('question_bank_id', '!=', $currentBankId);
        }

        if ($excludeQuestionId) {
            $query->where('id', '!=', $excludeQuestionId);
        }

        $allQuestions = $query->limit(200)->get();

        $matches = [];
        foreach ($allQuestions as $q) {
            if ($this->fingerprint($q->content) === $hash) {
                $matches[] = [
                    'question_id' => $q->id,
                    'number' => $q->number,
                    'bank_code' => $q->questionBank?->code,
                    'bank_name' => $q->questionBank?->name,
                ];
            }
        }

        return [
            'is_duplicate' => count($matches) > 0,
            'fingerprint' => $hash,
            'matches' => $matches,
        ];
    }

    /**
     * Daftar stopword bahasa Indonesia umum.
     */
    private function stopwords(): array
    {
        return [
            'ada', 'adalah', 'adanya', 'adapun', 'agak', 'agar', 'akan', 'akankah', 'akhir', 'akhiri',
            'akhirnya', 'aku', 'akulah', 'amat', 'amatlah', 'anda', 'andalah', 'antar', 'antara',
            'antaranya', 'apa', 'apaan', 'apabila', 'apakah', 'apalagi', 'apatah', 'artinya', 'asal',
            'asalkan', 'atas', 'atau', 'ataukah', 'ataupun', 'awal', 'awalnya', 'bagai', 'bagaikan',
            'bagaimana', 'bagaimanakah', 'bagaimanapun', 'bagi', 'bagian', 'bahkan', 'bahwa', 'bahwasanya',
            'baik', 'bakal', 'bakalan', 'balik', 'banyak', 'bapak', 'baru', 'bawah', 'beberapa', 'begini',
            'begitu', 'belum', 'belakangan', 'benar', 'bila', 'bisa', 'boleh', 'bukan', 'cukup', 'cuma',
            'dan', 'dapat', 'dari', 'daripada', 'dengan', 'depan', 'di', 'dia', 'dialah', 'dimana',
            'diri', 'dirinya', 'disini', 'itu', 'juga', 'kalau', 'kami', 'kamu', 'karena', 'ke', 'kecuali',
            'kita', 'lagi', 'lain', 'maka', 'mana', 'masih', 'mau', 'mereka', 'oleh', 'pada', 'para',
            'pasti', 'saat', 'saja', 'sama', 'sampai', 'sana', 'satu', 'saya', 'sebab', 'sebagai',
            'sebelum', 'sebuah', 'secara', 'sedang', 'sehingga', 'selain', 'selama', 'seluruh', 'seperti',
            'serta', 'siapa', 'sudah', 'tapi', 'telah', 'tentang', 'tentu', 'terhadap', 'tetapi', 'tidak',
            'untuk', 'yaitu', 'yakni', 'yang',
        ];
    }
}
