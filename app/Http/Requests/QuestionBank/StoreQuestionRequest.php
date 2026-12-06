<?php

namespace App\Http\Requests\QuestionBank;

use App\Enums\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_bank_id' => ['required', 'integer', 'exists:question_banks,id'],
            'question_type' => ['required', new Enum(QuestionType::class)],
            'number' => ['nullable', 'integer', 'min:1'],
            'content' => ['required', 'string'],
            'options' => ['nullable', 'array'],
            'answer_key' => ['required'], // can be string, array, or map
            'weight' => ['nullable', 'numeric', 'min:0'],
            'bloom_level' => ['nullable', 'string', 'in:C1,C2,C3,C4,C5,C6,c1,c2,c3,c4,c5,c6'],
            'competency_target' => ['nullable', 'string', 'max:255'],
            'tujuan_pembelajaran_id' => ['nullable', 'integer', 'exists:v_cakupan_pembelajaran,id'],
        ];
    }
}
