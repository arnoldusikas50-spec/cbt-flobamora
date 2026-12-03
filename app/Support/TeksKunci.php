<?php

namespace App\Support;

/**
 * Pembersih teks kunci jawaban dari dokumen HTML warisan CI4.
 *
 * Impor data lama menyimpan `answer_key` esai sebagai dokumen HTML utuh
 * (termasuk penutup `</body></html>`), sedangkan layar koreksi mencetak kunci
 * sebagai teks biasa — tag dan penutup dokumen itu tampil ter-escape. Teks kunci
 * dirapikan menjadi paragraf polos: tag pembungkus menjadi pemisah baris, tag
 * lain dibuang, entitas HTML didekode, dan sisa penutup dokumen hilang.
 *
 * Teks yang tidak mengandung markup tidak disentuh sama sekali, sehingga kunci
 * yang memang memuat tanda matematika (mis. "x < 5") tetap apa adanya.
 */
final class TeksKunci
{
    /** Markup yang menandakan teks ini berasal dari editor/dokumen HTML. */
    private const MARKUP = '/<(?:p|div|br|ul|ol|li|span|strong|em|b|i|u|body|html|table|tr|td)\b|&lt;(?:p|div|br|body|html)\b/i';

    /**
     * Teks kunci siap tampil: string menjadi paragraf polos, daftar dibersihkan
     * butir demi butir (butir kosong dibuang), nilai lain dikembalikan apa adanya.
     */
    public static function rapikan(mixed $nilai): mixed
    {
        if (is_array($nilai)) {
            $bersih = [];

            foreach ($nilai as $satu) {
                $hasil = is_string($satu) ? self::teks($satu) : $satu;

                if (is_string($hasil) && trim($hasil) === '') {
                    continue;
                }

                $bersih[] = $hasil;
            }

            return $bersih;
        }

        return is_string($nilai) ? self::teks($nilai) : $nilai;
    }

    /** Apakah kunci ini perlu dirapikan (mengandung markup HTML). */
    public static function perluRapikan(mixed $nilai): bool
    {
        foreach ((array) $nilai as $satu) {
            if (is_string($satu) && preg_match(self::MARKUP, $satu) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Satu teks kunci: entitas didekode lebih dulu (markup yang sudah ter-escape
     * juga harus hilang), blok non-teks dibuang, paragraf jadi pemisah baris,
     * lalu baris kosong berlebih dirapatkan.
     */
    private static function teks(string $teks): string
    {
        if (preg_match(self::MARKUP, $teks) !== 1) {
            return $teks;
        }

        $teks = html_entity_decode($teks, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Isi blok yang bukan teks kunci tidak boleh ikut tampil.
        $teks = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $teks) ?? $teks;

        // Paragraf dan baris baru tetap menjadi batas baris, bukan digabung.
        $teks = preg_replace('/<br\s*\/?>/i', "\n", $teks) ?? $teks;
        $teks = preg_replace('/<\/(?:p|div|li|tr|h[1-6])>/i', "\n", $teks) ?? $teks;

        $teks = strip_tags($teks);
        $teks = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $teks);

        $baris = array_map(
            static fn (string $satu): string => trim(preg_replace('/\s+/u', ' ', $satu) ?? $satu),
            explode("\n", $teks)
        );

        return implode("\n", array_filter($baris, static fn (string $satu): bool => $satu !== ''));
    }
}
