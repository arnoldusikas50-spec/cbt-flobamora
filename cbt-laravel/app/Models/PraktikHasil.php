<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PraktikHasil extends Model
{
    use HasFactory;

    public const STATUS_BELUM_MULAI = 'belum_mulai';

    public const STATUS_SEDANG_MENGERJAKAN = 'sedang_mengerjakan';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_TERLAMBAT = 'terlambat';

    public const PENILAIAN_BELUM = 'belum_dinilai';

    public const PENILAIAN_SUDAH = 'sudah_dinilai';

    /**
     * Kolom yang boleh ditulis siswa. Nilai manual, rubrik, dan feedback guru sengaja tidak
     * ada di daftar ini — jalur siswa tidak boleh menyentuh hasil penilaian (CI4 L:254
     * mengizinkan klien mengisi apa pun).
     */
    public const FIELD_SISWA = ['jawaban_teks', 'kode_jawaban', 'url_simulasi', 'catatan_siswa', 'bahasa_pemrograman'];

    protected $table = 'cbt_praktik_hasil';

    protected $fillable = [
        'praktik_id',
        'siswa_id',
        'kelas_id',
        'file_path',
        'jawaban_teks',
        'url_simulasi',
        'kode_jawaban',
        'bahasa_pemrograman',
        'waktu_mulai',
        'waktu_submit',
        'durasi_pengerjaan_detik',
        'status_pengerjaan',
        'status_penilaian',
        'nilai_otomatis',
        'nilai_manual',
        'nilai_akhir',
        'rincian_nilai_rubrik',
        'feedback_guru',
        'catatan_siswa',
        'status_plagiasi',
        'persentase_plagiasi',
        'status_revisi',
        'sisa_kesempatan_revisi',
        'batas_waktu_revisi',
        'instruksi_revisi',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'file_path' => 'array',
        'waktu_mulai' => 'datetime',
        'waktu_submit' => 'datetime',
        'durasi_pengerjaan_detik' => 'integer',
        'nilai_otomatis' => 'decimal:2',
        'nilai_manual' => 'decimal:2',
        'nilai_akhir' => 'decimal:2',
        'rincian_nilai_rubrik' => 'array',
        'persentase_plagiasi' => 'decimal:2',
        'sisa_kesempatan_revisi' => 'integer',
        'batas_waktu_revisi' => 'datetime',
    ];

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'kelas_id');
    }

    public function multiAssessors(): HasMany
    {
        return $this->hasMany(PraktikMultiAssessor::class, 'hasil_id');
    }

    public function nilaiAudits(): HasMany
    {
        return $this->hasMany(PraktikNilaiAudit::class, 'hasil_id')->latest('created_at');
    }

    public function files(): HasMany
    {
        return $this->hasMany(PraktikFile::class, 'hasil_id');
    }

    public function portofolio(): HasMany
    {
        return $this->hasMany(PraktikPortofolio::class, 'hasil_id')->orderBy('urutan');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PraktikLog::class, 'hasil_id')->latest('created_at');
    }

    /**
     * Jejak aktivitas pengerjaan. Tipe dibatasi daftar whitelist model supaya nilai
     * kiriman klien tidak bisa mengisi tabel audit seenaknya seperti di CI4.
     */
    public function catatAktivitas(string $tipe, array $detail = [], ?string $ip = null, ?string $userAgent = null): PraktikLog
    {
        return PraktikLog::create([
            'praktik_id' => $this->praktik_id,
            'hasil_id' => $this->id,
            'siswa_id' => $this->siswa_id,
            'tipe_aktivitas' => $tipe,
            'detail' => $detail === [] ? null : $detail,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 255, '') : null,
        ]);
    }
}
