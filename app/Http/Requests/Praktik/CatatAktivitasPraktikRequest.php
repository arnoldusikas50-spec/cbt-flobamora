<?php

namespace App\Http\Requests\Praktik;

use App\Models\PraktikLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatatAktivitasPraktikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'praktik_id' => ['required', 'integer', 'exists:cbt_praktik,id'],
            'tipe_aktivitas' => ['required', 'string', Rule::in(PraktikLog::TIPE_SISWA)],
            'detail' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipe_aktivitas.in' => 'Jenis aktivitas tidak dikenali.',
        ];
    }
}
