<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'capacity',
    ];

    public function studentAllocations(): HasMany
    {
        return $this->hasMany(StudentExamAllocation::class);
    }

    public function proctorAllocations(): HasMany
    {
        return $this->hasMany(ExamProctorAllocation::class);
    }
}
