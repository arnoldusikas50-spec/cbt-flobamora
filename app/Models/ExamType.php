<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ExamType extends Model
{
    use HasFactory;

    /**
     * Kode jenis ujian standar kalender sekolah 1 tahun penuh yang dikunci sistem.
     *
     * @var array<int, string>
     */
    public const LOCKED_CODES = ['STS', 'SAS', 'USP', 'USBK'];

    /**
     * Keterangan siklus pelaksanaan per tahun ajaran untuk jenis ujian terkunci.
     *
     * @var array<string, string>
     */
    public const STANDARD_FREQUENCIES = [
        'STS' => '2× / tahun (Ganjil & Genap)',
        'SAS' => '2× / tahun (Ganjil & Genap)',
        'USP' => '1× / tahun (Kelas Akhir)',
        'USBK' => '1× / tahun (Kelas Akhir)',
    ];

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function isLocked(): bool
    {
        return in_array(strtoupper((string) $this->code), self::LOCKED_CODES, true);
    }

    public function frekuensiTahunan(): ?string
    {
        return self::STANDARD_FREQUENCIES[strtoupper((string) $this->code)] ?? null;
    }

    public function optionLabel(): string
    {
        return strtoupper((string) $this->code).' — '.$this->name;
    }

    /**
     * Daftar jenis ujian terurut: standar tahunan terkunci (STS, SAS, USP/USBK)
     * selalu tampil di awal, diikuti jenis tambahan berdasarkan nama.
     *
     * @return Collection<int, self>
     */
    public static function ordered(bool $onlyActive = false): Collection
    {
        $orderMap = array_flip(self::LOCKED_CODES);
        $query = self::query();

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->get()
            ->sortBy(function (self $type) use ($orderMap) {
                $code = strtoupper((string) $type->code);

                return [
                    array_key_exists($code, $orderMap) ? 0 : 1,
                    $orderMap[$code] ?? 999,
                    strtolower((string) $type->name),
                ];
            })
            ->values();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }
}
