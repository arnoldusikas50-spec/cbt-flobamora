<?php

namespace App\Rules;

use App\Models\AcademicSemester;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Memeriksa semester terhadap tahun pada data yang sama, bukan terhadap periode aktif:
 * jalur tulis boleh memilih periode lampau, yang tidak boleh adalah pasangan silang.
 */
class PeriodeSelaras implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function __construct(private string $kolomTahun = 'academic_year_id')
    {
    }

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! AcademicSemester::selarasDenganTahun(data_get($this->data, $this->kolomTahun), $value)) {
            $fail(AcademicSemester::PESAN_TIDAK_SELARAS);
        }
    }
}