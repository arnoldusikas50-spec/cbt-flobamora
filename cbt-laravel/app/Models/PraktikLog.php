<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PraktikLog extends Model
{
    protected $table = 'cbt_praktik_log';

    /**
     * Tipe aktivitas yang boleh ditulis siswa. CI4 menerima string bebas dari POST,
     * sehingga satu akun bisa menjejali tabel audit dengan nilai apa pun.
     */
    public const TIPE_SISWA = [
        'keluar_fullscreen',
        'buka_tab_baru',
        'copy_paste',
        'screenshot_detected',
        'navigasi_jawaban',
        'ubah_jawaban',
        'koneksi_putus',
        'koneksi_kembali',
        'webcam_tidak_aktif',
        'waktu_hampir_habis',
    ];

    public const TIPE_SISTEM = [
        'mulai_ujian',
        'simpan_draft',
        'submit_ujian',
        'unggah_berkas',
        'hapus_berkas',
        'pelanggaran_kecurangan',
    ];

    protected $fillable = [
        'praktik_id',
        'hasil_id',
        'siswa_id',
        'tipe_aktivitas',
        'detail',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'detail' => 'array',
    ];

    public static function bolehDicatatSiswa(string $tipe): bool
    {
        return in_array($tipe, self::TIPE_SISWA, true);
    }

    public function praktik(): BelongsTo
    {
        return $this->belongsTo(Praktik::class, 'praktik_id');
    }

    public function hasil(): BelongsTo
    {
        return $this->belongsTo(PraktikHasil::class, 'hasil_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'siswa_id');
    }
}
