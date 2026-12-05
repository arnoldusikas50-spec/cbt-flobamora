<?php

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * Gemini berhenti karena jatah token keluaran habis (finishReason: MAX_TOKENS),
 * sehingga JSON balasannya terpotong dan tidak bisa dibaca utuh.
 *
 * Pemanggil memecah CP per elemen alih-alih mengulang permintaan yang sama,
 * karena hasilnya akan terpotong di titik yang sama.
 */
class GeminiMaxTokensException extends InvalidArgumentException
{
    public function __construct(int $maxToken)
    {
        parent::__construct(
            'AI kehabisan jatah token keluaran (finishReason: MAX_TOKENS, batas '.$maxToken
            .' token) sehingga JSON balasannya terpotong.'
        );
    }
}
