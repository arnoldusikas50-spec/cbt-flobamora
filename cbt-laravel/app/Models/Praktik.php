<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Praktik extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'cbt_praktik';

    /** Status yang boleh dilihat dan dikerjakan siswa. */
    public const STATUS_BUKA = ['aktif', 'sedang_berlangsung'];

    protected $fillable = [
        'mapel_id',
        'kelas_id',
        'academic_year_id',
        'academic_semester_id',
        'created_by',
        'updated_by',
        'judul',
        'deskripsi',
        'instruksi',
        'jenis_praktik',
        'format_pengumpulan',
        'batasan_file',
        'tanggal_mulai',
        'tanggal_selesai',
        'durasi_menit',
        'bobot',
        'kkm',
        'aktifkan_penilaian_otomatis',
        'aktifkan_anti_cheat',
        'batas_tab_browser',
        'batas_copy_paste',
        'batas_screenshot',
        'wajib_webcam',
        'wajib_fullscreen',
        'status',
        'sync_uuid',
    ];

    protected $casts = [
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'durasi_menit' => 'integer',
        'bobot' => 'integer',
        'kkm' => 'integer',
        'aktifkan_penilaian_otomatis' => 'boolean',
        'aktifkan_anti_cheat' => 'boolean',
        'batas_tab_browser' => 'boolean',
        'batas_copy_paste' => 'boolean',
        'batas_screenshot' => 'boolean',
        'wajib_webcam' => 'boolean',
        'wajib_fullscreen' => 'boolean',
        'sync_uuid' => 'string',
    ];

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'mapel_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'kelas_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function rubriks(): HasMany
    {
        return $this->hasMany(PraktikRubrik::class, 'praktik_id')->orderBy('urutan');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(PraktikHasil::class, 'praktik_id');
    }

    /**
     * Gerbang pengelolaan: admin & panitia boleh semua, guru hanya praktik yang ia buat
     * sendiri (`created_by`). Tabel `cbt_praktik` tidak punya kolom `guru_id`, jadi
     * `created_by` adalah satu-satunya tautan penulis — aturan yang sama dipakai
     * PraktikController untuk ubah/hapus/aktifkan, sehingga daftar nilai, ekspor, dan
     * dokumen cetak tidak bisa memberi baris yang tidak terlihat di layar penilaian.
     */
    public function bolehDikelola(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRole(['admin', 'panitia'])) {
            return true;
        }

        return $user->hasRole('guru') && (int) $this->created_by === (int) $user->id;
    }

    /**
     * Daftar yang boleh dilihat siswa: kelas tujuan cocok, status buka, dan janela
     * waktunya sudah dimulai (yang belum mulai sengaja tidak ditampilkan agar siswa
     * tidak membuka halaman kosong).
     */
    public function scopeUntukSiswa(Builder $query, Student $siswa): Builder
    {
        return $query
            ->where('kelas_id', $siswa->classroom_id)
            ->whereIn('status', self::STATUS_BUKA)
            ->whereNotNull('tanggal_mulai')
            ->where('tanggal_mulai', '<=', now());
    }

    /**
     * Batas akhir pengerjaan: yang paling ketat antara tenggat jadwal dan durasi per sesi.
     * durasi_menit 0 berarti tanpa batas waktu per sesi (dibatasi tanggal_selesai) —
     * CI4 menghitungnya sebagai 0 detik sehingga ujian tanpa durasi langsung dianggap
     * kedaluwarsa; itu perilaku yang tidak dipakai di sini.
     */
    public function batasAkhir(?Carbon $mulai = null): ?Carbon
    {
        $batas = [];

        if ($this->tanggal_selesai) {
            $batas[] = Carbon::parse($this->tanggal_selesai);
        }

        if ($this->durasi_menit > 0 && $mulai) {
            $batas[] = $mulai->copy()->addMinutes($this->durasi_menit);
        }

        return $batas === [] ? null : min($batas);
    }

    /** Sisa detik pengerjaan; null berarti tidak ada batas waktu. */
    public function sisaWaktuDetik(?Carbon $mulai = null): ?int
    {
        $batas = $this->batasAkhir($mulai);

        return $batas === null ? null : max(0, now()->diffInSeconds($batas, false));
    }

    public function jendelaTerbuka(): bool
    {
        if (! in_array($this->status, self::STATUS_BUKA, true)) {
            return false;
        }

        if ($this->tanggal_mulai && $this->tanggal_mulai->gt(now())) {
            return false;
        }

        return ! ($this->tanggal_selesai && $this->tanggal_selesai->lt(now()));
    }
}
