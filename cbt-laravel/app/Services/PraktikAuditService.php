<?php

namespace App\Services;

use App\Models\PraktikNilaiAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Pembaca audit trail nilai ujian praktik (CI4 CbtPraktikNilaiAuditModel::getAuditTrail,
 * getAuditTrailPraktik, getStatistikPerAssessor, detectAnomalousChanges).
 *
 * Penulisan baris auditnya sudah ada di PraktikHasilController::nilai(); sampai kelas ini
 * dibuat tidak ada satu pun jalur baca, jadi perubahan nilai tidak pernah bisa ditelusuri.
 */
class PraktikAuditService
{
    /** Poin pada rentang nilai 0-100; ambang yang sama dipakai CI4. */
    public const AMBANG_ANOMALI = 20.0;

    public const MAX_LIMIT = 500;

    /** Nilai enum `tipe_aksi` pada tabel audit. */
    public const TIPE_AKSI = ['create', 'update', 'delete', 'verify', 'approve', 'reject'];

    /**
     * Riwayat perubahan satu lembar hasil, terbaru lebih dulu, siap render dan siap JSON.
     *
     * @return array<int, array<string, mixed>>
     */
    public function riwayatPerHasil(int $hasilId): array
    {
        $rows = PraktikNilaiAudit::with(['assessor', 'siswa'])
            ->where('hasil_id', $hasilId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $this->bentukBaris($rows);
    }

    /**
     * Trail sepraktik untuk semua siswa — padanan CI4 getAuditTrailPraktik, lengkap dengan
     * penyaring tipe aksi dan batas baris.
     *
     * @return array<int, array<string, mixed>>
     */
    public function trailPerPraktik(int $praktikId, ?string $tipeAksi = null, int $limit = 100): array
    {
        $rows = PraktikNilaiAudit::with(['assessor', 'siswa'])
            ->where('praktik_id', $praktikId)
            ->when($tipeAksi !== null, fn ($q) => $q->where('tipe_aksi', $tipeAksi))
            ->limit($this->batasLimit($limit))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return $this->bentukBaris($rows);
    }

    /**
     * Rekap perubahan per penilai. Nama diambil dari tabel users lewat query terpisah,
     * bukan lewat kolom hasil JOIN, sehingga daftar SELECT hanya berisi kolom yang
     * dikelompokkan — aman untuk ONLY_FULL_GROUP_BY dan seragam antara MySQL produksi
     * dengan SQLite pengujian.
     *
     * @return array<int, array<string, mixed>>
     */
    public function statistikPerAssessor(int $praktikId): array
    {
        $rows = PraktikNilaiAudit::query()
            ->selectRaw("assessor_id,
                COUNT(*) as total_perubahan,
                COUNT(DISTINCT siswa_id) as total_siswa,
                SUM(CASE WHEN tipe_aksi = 'create' THEN 1 ELSE 0 END) as total_create,
                SUM(CASE WHEN tipe_aksi = 'update' THEN 1 ELSE 0 END) as total_update,
                SUM(CASE WHEN tipe_aksi = 'verify' THEN 1 ELSE 0 END) as total_verify,
                MAX(created_at) as terakhir_aktif")
            ->where('praktik_id', $praktikId)
            ->groupBy('assessor_id')
            ->orderByDesc('total_perubahan')
            ->get();

        $nama = User::whereIn('id', $rows->pluck('assessor_id')->filter()->all())->pluck('name', 'id');

        return $rows->map(fn ($r) => [
            'assessor_id' => $r->assessor_id === null ? null : (int) $r->assessor_id,
            'penilai' => $r->assessor_id === null ? 'Sistem' : ($nama[$r->assessor_id] ?? 'Penilai terhapus'),
            'total_perubahan' => (int) $r->total_perubahan,
            'total_siswa' => (int) $r->total_siswa,
            'total_create' => (int) $r->total_create,
            'total_update' => (int) $r->total_update,
            'total_verify' => (int) $r->total_verify,
            'terakhir_aktif' => $r->terakhir_aktif === null ? null : $this->waktu((string) $r->terakhir_aktif),
        ])->all();
    }

    /**
     * Perubahan nilai yang mencurigakan: selisih mutlak di atas ambang.
     *
     * CI4 membatasi pencariannya pada `tipe_aksi = 'update'`, padahal lompatan terbesar
     * justru terjadi saat penilaian pertama menimpa nilai otomatis. Di sini yang disyaratkan
     * hanya adanya kedua nilai, supaya perubahan besar pada aksi apa pun ikut terlihat.
     *
     * @return array<int, array<string, mixed>>
     */
    public function anomali(int $praktikId, float $threshold = self::AMBANG_ANOMALI): array
    {
        // Ambang disisipkan sebagai angka literal, bukan binding: PDO mengirim binding
        // float sebagai teks dan SQLite membandingkan teks selalu lebih besar dari angka,
        // sehingga filternya tidak pernah cocok. Nilainya konstanta layanan, bukan input
        // klien, dan dinormalisasi lewat number_format supaya tidak ada yang bisa disuntik.
        $ambang = number_format($threshold, 2, '.', '');

        $rows = PraktikNilaiAudit::with(['assessor', 'siswa'])
            ->where('praktik_id', $praktikId)
            ->whereNotNull('nilai_lama')
            ->whereNotNull('nilai_baru')
            ->whereRaw("ABS(nilai_baru - nilai_lama) > {$ambang}")
            ->orderByRaw('ABS(nilai_baru - nilai_lama) DESC')
            ->orderByDesc('created_at')
            ->get();

        return $rows->map(fn (PraktikNilaiAudit $a) => $this->baris($a) + [
            'arah' => (float) $a->nilai_baru >= (float) $a->nilai_lama ? 'naik' : 'turun',
        ])->all();
    }

    /**
     * @param  Collection<int, PraktikNilaiAudit>|array<int, PraktikNilaiAudit>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function bentukBaris(Collection|array $rows): array
    {
        return collect($rows)->map(fn (PraktikNilaiAudit $a) => $this->baris($a))->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function baris(PraktikNilaiAudit $a): array
    {
        $selisih = ($a->nilai_lama === null || $a->nilai_baru === null)
            ? null
            : round((float) $a->nilai_baru - (float) $a->nilai_lama, 2);

        // Nilai awal 0 membuat persentase tak terdefinisi; lebih baik dilaporkan tanpa
        // persen daripada menampilkan angka tak berhingga.
        $lama = (float) ($a->nilai_lama ?? 0);
        $persen = ($a->nilai_lama === null || $a->nilai_baru === null || $lama === 0.0)
            ? null
            : round(((float) $a->nilai_baru - $lama) / $lama * 100, 1);

        return [
            'id' => (int) $a->id,
            'hasil_id' => (int) $a->hasil_id,
            'praktik_id' => (int) $a->praktik_id,
            'siswa_id' => (int) $a->siswa_id,
            'nama_siswa' => $a->siswa?->name ?? '-',
            'nis' => $a->siswa?->nis ?? '-',
            'aksi' => (string) $a->tipe_aksi,
            'field' => (string) ($a->field_yang_diubah ?? '-'),
            'penilai' => $a->assessor?->name ?? 'Sistem',
            'penilai_id' => $a->assessor_id === null ? null : (int) $a->assessor_id,
            'nilai_lama' => $a->nilai_lama === null ? null : (float) $a->nilai_lama,
            'nilai_baru' => $a->nilai_baru === null ? null : (float) $a->nilai_baru,
            'selisih' => $selisih,
            'persen_selisih' => $persen,
            'alasan' => $a->alasan_perubahan,
            'ip_address' => $a->ip_address,
            'waktu' => $a->created_at?->format('d/m/Y H:i'),
        ];
    }

    private function waktu(string $iso): string
    {
        return Carbon::parse($iso)->format('d/m/Y H:i');
    }

    private function batasLimit(int $limit): int
    {
        return max(1, min($limit, self::MAX_LIMIT));
    }
}
