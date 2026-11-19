<?php

namespace App\Http\Requests\QuestionBank;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi alur persetujuan kartu soal.
 */
class KartusoalActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['sometimes', 'string', 'max:500'],
        ];
    }
}
