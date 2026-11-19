<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function semesters(): HasMany
    {
        return $this->hasMany(AcademicSemester::class);
    }

    public function nilaiGuru(): HasMany
    {
        return $this->hasMany(NilaiGuru::class, 'academic_year_id');
    }

    public function capaianPembelajaran(): HasMany
    {
        return $this->hasMany(CapaianPembelajaran::class, 'academic_year_id');
    }
}
