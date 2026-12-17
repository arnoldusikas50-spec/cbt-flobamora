<?php

namespace App\Models;

use App\Casts\EncryptedNullable;
use App\Support\StaffRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Penanda pada `current_session_id` bahwa sesi web akun ini sudah dicabut.
     *
     * `null` tidak bisa dipakai untuk tujuan itu: EnsureSingleStudentSession hanya
     * bertindak saat kolom terisi, jadi menulis null justru MELEPAS penjaga dan sesi
     * lama tetap jalan — tombol "reset login" selama ini tidak mengusir siapa pun.
     */
    public const SESI_DICABUT = 'sesi-dicabut';

    /**
     * Kolom biodata yang boleh diisi mandiri dari halaman profil.
     *
     * @var list<string>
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

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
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
        'password',
        'role',
        'is_active',
        'current_session_id',
        'api_token',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
        'gemini_api_key',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'birth_date' => 'date',
            'documents' => 'array',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'gemini_api_key' => EncryptedNullable::class,
        ];
    }

    /**
     * Relasi ke data Siswa (jika role siswa).
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Relasi ke data Guru (jika role guru/panitia/pengawas).
     */
    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    /**
     * Cek apakah user adalah administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Cek apakah user adalah guru.
     */
    public function isTeacher(): bool
    {
        return $this->role === 'guru';
    }

    /**
     * Cek apakah user adalah pengawas ruang.
     */
    public function isProctor(): bool
    {
        return in_array($this->role, StaffRole::PROCTOR_ROLES, true);
    }

    /**
     * Cek apakah user adalah siswa.
     */
    public function isStudent(): bool
    {
        return $this->role === 'siswa';
    }

    /**
     * Cek apakah user memiliki peran yang diizinkan.
     *
     * @param  string|array<string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $roleList = is_array($roles) ? $roles : explode(',', $roles);
        $roleList = array_map('trim', $roleList);

        return in_array($this->role, $roleList, true);
    }

    /**
     * Generate token API unik (FR-API-01).
     */
    public function generateApiToken(): string
    {
        $token = Str::random(60);
        $this->update([
            'api_token' => hash('sha256', $token),
        ]);

        return $token;
    }

    /**
     * Atribut untuk pembaruan massal (`User::whereIn(...)->update(...)`) yang
     * menghentikan sesi web dan akses Exam Browser sekaligus.
     *
     * @return array{current_session_id: string, api_token: null}
     */
    public static function atributAksesDicabut(): array
    {
        return [
            'current_session_id' => self::SESI_DICABUT,
            'api_token' => null,
        ];
    }

    /**
     * Hentikan sesi web akun ini dan cabut token Exam Browser-nya.
     *
     * Token di-null-kan, bukan di-rotate, karena kolom hanya menampung hash-nya — tidak
     * ada jalur sah untuk membaca token lama. Tanpa pencabutan ini, klien yang sudah
     * dipegang orang lain tetap bisa submit jawaban setelah akun di-reset.
     */
    public function cabutSesiDanToken(): void
    {
        $this->update(self::atributAksesDicabut());
    }

    /**
     * Cabut token Exam Browser saja — untuk ganti sandi mandiri, saat sesi web
     * pemiliknya justru sedang dipakai untuk melakukan perubahan itu.
     */
    public function cabutTokenApi(): void
    {
        $this->update(['api_token' => null]);
    }

    public function sesiDicabut(): bool
    {
        return (string) $this->current_session_id === self::SESI_DICABUT;
    }

    /**
     * Sesi browser ini sudah digantikan login siswa lain (perangkat/jendela
     * lain) — penjaga satu-sesi (FR-ID-04). Penanda SESI_DICABUT sengaja
     * dikecualikan: itu jalur pencabutan admin dengan kode/pesan berbeda,
     * dan dicek lebih dulu oleh EnsureActiveAccount.
     */
    public function sesiTergantikan(string $sessionId): bool
    {
        return $this->isStudent()
            && filled($this->current_session_id)
            && ! $this->sesiDicabut()
            && $this->current_session_id !== $sessionId;
    }
}
