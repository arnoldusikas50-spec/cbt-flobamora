<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'start_time',
        'end_time',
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
