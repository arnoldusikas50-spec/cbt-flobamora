<?php

namespace App\Models;

use App\Casts\EncryptedNullable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Teacher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'nip',
        'name',
        'email',
        'phone',
        'gender',
        'religion',
        'birth_place',
        'birth_date',
        'address',
        'photo',
        'signature',
        'documents',
        'gemini_api_key',
        'sync_uuid',
        'code',
        'nuptk',
        'nik',
        'district',
        'city',
        'province',
        'postal_code',
        'level',
        'classroom_id',
        'assignments',
        'dapodik_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * `gemini_api_key` wajib disembunyikan: atribut tersembunyi tidak ikut
     * cast `encrypted`, jadi serialisasi model (mis. `@json($tp)` yang membawa
     * relasi `teacher`) tidak memicu dekripsi — kunci lama yang tidak bisa
     * didekripsi membuat halaman error "The MAC is invalid", dan kunci yang
     * berhasil didekripsi tidak boleh bocor ke HTML/JS.
     */
    protected $hidden = [
        'gemini_api_key',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'documents' => 'array',
        'assignments' => 'array',
        'is_active' => 'boolean',

        // CI4 menyimpan kunci Gemini apa adanya di kolom TEXT; di sini dienkripsi
        // sehingga salinan basis data tidak membocorkan kredisi eksternal.
        'gemini_api_key' => EncryptedNullable::class,
    ];

    /**
     * Nama guru disimpan kapital agar konsisten dengan data Dapodik dan
     * pencarian/laporan tidak bergantung pada kapitalisasi input.
     */
    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = $value === null
            ? null
            : mb_strtoupper(trim((string) $value));
    }

    /**
     * Kolom yang boleh diisi guru dari halaman profilnya sendiri. Nip dan sync_uuid
     * sengaja tidak ada — keduanya sumber data master/admin.
     */
    public const FIELD_MANDIRI = [
        'name',
        'email',
        'phone',
        'gender',
        'religion',
        'birth_place',
        'birth_date',
        'address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function nilaiGuru(): HasMany
    {
        return $this->hasMany(NilaiGuru::class, 'teacher_id');
    }

    /**
     * Aksesor kompatibilitas CI4
     */
    public function getMapelsAttribute(): array
    {
        $assignments = $this->assignments ?? [];

        return $assignments['mapel_kelas'] ?? ($assignments['mapels'] ?? []);
    }

    /**
     * Penugasan mapel dengan label kelas untuk layar baca.
     *
     * Penugasan manual/CI4 menyimpan nama kelas, sedangkan sync Dapodik
     * menyimpan nama + `kelas_id`. Keduanya diterima di sini; array `kelas`
     * asli tidak diubah agar form edit tetap memakai nama kelas.
     *
     * @param  array<int, string>|null  $namaKelas  peta id kelas => nama
     * @return list<array<string, mixed>>
     */
    public function mapelsLengkap(?array $namaKelas = null): array
    {
        $mapels = $this->mapels;

        if ($mapels === []) {
            return [];
        }

        if ($namaKelas === null) {
            $ids = [];

            foreach ($mapels as $mapel) {
                foreach ((array) ($mapel['kelas'] ?? []) as $kelas) {
                    if (is_numeric($kelas)) {
                        $ids[(int) $kelas] = true;
                    }
                }

                foreach ((array) ($mapel['kelas_id'] ?? []) as $kelas) {
                    if (is_numeric($kelas)) {
                        $ids[(int) $kelas] = true;
                    }
                }
            }

            $namaKelas = $ids === []
                ? []
                : Classroom::whereIn('id', array_keys($ids))->pluck('name', 'id')->all();
        }

        $hasil = [];

        foreach ($mapels as $mapel) {
            $label = [];
            $ids = [];
            $kelas = (array) ($mapel['kelas'] ?? []);
            $kelasId = (array) ($mapel['kelas_id'] ?? []);

            foreach ($kelas as $index => $nilai) {
                if (is_numeric($nilai) && (int) $nilai > 0) {
                    $id = (int) $nilai;
                    $label[] = $namaKelas[$id] ?? '#'.$id;
                    $ids[] = $id;

                    continue;
                }

                $label[] = (string) $nilai;
                $id = $kelasId[$index] ?? null;

                if (is_numeric($id)) {
                    $ids[] = (int) $id;
                }
            }

            $mapel['nama_kelas'] = $label;
            $mapel['kelas_id'] = array_values(array_unique(array_map('intval', $ids)));
            $hasil[] = $mapel;
        }

        return $hasil;
    }

    /**
     * Id mapel yang diampukan guru, dari `assignments.mapel_kelas`
     * (diisi form penugasan admin dan sync Dapodik — kunci `id_mapel`).
     *
     * @return array<int, int>
     */
    public function mapelDiampuIds(): array
    {
        return collect($this->mapels)
            ->map(fn ($m) => (int) ($m['id_mapel'] ?? $m['mapel_id'] ?? 0))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function getEkstrasAttribute(): array
    {
        $assignments = $this->assignments ?? [];

        return $assignments['ekstra_kelas'] ?? ($assignments['ekstras'] ?? []);
    }
}
