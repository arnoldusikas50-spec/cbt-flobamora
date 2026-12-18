<?php

namespace App\Models;

use App\Casts\EncryptedNullable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\File;

class AppSetting extends Model
{
    use HasFactory;

    /** Kolom yang menyimpan berkas unggahan (sama dengan whitelist uploadAsset). */
    public const BERKAS = ['logo_right', 'logo_left', 'school_header', 'stamp', 'signature'];

    protected $fillable = [
        'app_name',
        'school_code',
        'school_name',
        'npsn',
        'nss',
        'jenjang',
        'headmaster_name',
        'headmaster_nip',
        'proctor_name',
        'proctor_nip',
        'address',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'phone',
        'email',
        'website',
        'logo_right',
        'logo_left',
        'school_header',
        'stamp',
        'signature',
        'telegram_bot_token',
        'telegram_chat_id',
        'gemini_api_key',
        'gemini_model',
        'maintenance_aktif',
        'maintenance_pesan',
        'maintenance_sampai',
        'ba_aktif',
        'ba_waktu',
        'academic_year_id',
        'academic_semester_id',
    ];

    protected $hidden = [
        'gemini_api_key',
    ];

    protected $casts = [
        // Bukan `encrypted`: kunci lama yang tidak bisa didekripsi APP_KEY
        // lingkungan ini harus terbaca null, bukan meledakkan halaman setting.
        'gemini_api_key' => EncryptedNullable::class,
        'maintenance_aktif' => 'boolean',
        'maintenance_sampai' => 'datetime',
        'ba_aktif' => 'integer',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    /**
     * Get or create the singleton app settings instance.
     */
    public static function instance(): self
    {
        return static::firstOrCreate([], [
            'app_name' => 'Sumatif Akhir Semester (SAS)',
            'school_name' => 'SMA NEGERI 2 AMFOANG TIMUR',
            'npsn' => '69772544',
            'school_code' => '69772544',
            'jenjang' => 'SMA',
            'headmaster_name' => 'Eni Adriana Nepa Rassi, S.Pd',
            'headmaster_nip' => '197904082008012028',
            'proctor_name' => 'Randy Ikas, S.Pd.,Gr',
            'proctor_nip' => '198810052015041001',
            'address' => 'Jln. Vetor Kameo Desa Nunuanah',
            'village' => 'Nunuanah',
            'district' => 'Amfoang Timur',
            'city' => 'Kupang',
            'province' => 'Nusa Tenggara Timur',
            'email' => 'sman2.amfoangtimur@gmail.com',
            'website' => 'https://x.id',
        ]);
    }

    /**
     * Deadline global pengisian bank soal — port CbtDeadlineGuruModel::getGlobalDeadline.
     *
     * Null bila panitia belum menetapkan waktu, termasuk sisa nilai '0000-00-00 00:00:00'
     * yang ditinggalkan MySQL lama. Sengaja tidak di-cast datetime: nilai nol itu akan
     * membuat setiap pembacaan baris settings gagal, bukan hanya deadline-nya.
     */
    public function deadlineBankSoal(): ?Carbon
    {
        $waktu = trim((string) ($this->ba_waktu ?? ''));

        if ($waktu === '' || str_starts_with($waktu, '0000-00-00')) {
            return null;
        }

        return Carbon::parse($waktu);
    }

    /**
     * Data kartu countdown + pesan penolakan tulis, port getDeadlineInfoForDisplay CI4.
     *
     * Ambang peringatan (24 jam / 3 hari / 7 hari) sama dengan CI4.
     *
     * @return array{has_deadline:bool,is_expired:bool,deadline_waktu:?string,warning_level:string,sisa_detik:int}
     */
    public function infoDeadlineBankSoal(): array
    {
        $deadline = $this->deadlineBankSoal();

        if (! $deadline) {
            return [
                'has_deadline' => false,
                'is_expired' => false,
                'deadline_waktu' => null,
                'warning_level' => 'none',
                'sisa_detik' => 0,
            ];
        }

        $sisa = (int) now()->diffInSeconds($deadline, false);

        return [
            'has_deadline' => true,
            'is_expired' => $sisa < 0,
            'deadline_waktu' => $deadline->toDateTimeString(),
            'warning_level' => match (true) {
                $sisa < 0, $sisa < 86400 => 'danger',
                $sisa < 259200 => 'warning',
                $sisa < 604800 => 'info',
                default => 'none',
            },
            'sisa_detik' => max(0, $sisa),
        ];
    }

    /**
     * URL berkas kop/logo/stempel, tetapi hanya bila filenya benar-benar ada di public/.
     * Berkas yang sudah dihapus jangan dirender sebagai gambar rusak pada dokumen cetak.
     *
     * @param  string  $kolom  salah satu self::BERKAS
     */
    public function urlBerkas(string $kolom): ?string
    {
        if (! in_array($kolom, self::BERKAS, true)) {
            return null;
        }

        $path = trim((string) ($this->{$kolom} ?? ''));

        if ($path === '' || ! File::exists(public_path($path))) {
            return null;
        }

        return asset($path);
    }

    /**
     * Baris alamat satu kalimat untuk kop surat.
     */
    public function alamatLengkap(): string
    {
        return $this->baris(['address', 'village', 'district', 'city', 'postal_code', 'phone']);
    }

    public function namaSekolah(): string
    {
        return trim((string) ($this->school_name ?: $this->app_name)) ?: config('app.name', 'Sistem CBT');
    }

    /**
     * @param  array<int, string>  $kolom
     */
    protected function baris(array $kolom): string
    {
        return collect($kolom)
            ->map(fn (string $k) => trim((string) ($this->{$k} ?? '')))
            ->filter()
            ->implode(', ');
    }
}
