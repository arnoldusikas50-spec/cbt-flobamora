<?php

namespace App\Services;

use App\Models\Praktik;
use App\Models\PraktikHasil;
use Illuminate\Support\Collection;

/**
 * Penyusun laporan hasil ujian praktik (ekspor CSV + dokumen cetak A4).
 *
 * Barisnya selalu hasil `PraktikHasilController::hasilQuery()` — query yang sama dengan
 * layar penilaian — supaya berkas yang diunduh tidak bisa berisi peserta yang tidak
 * ditampilkan di layar. Kolom teknis (ip_address, user_agent, jawaban mentah) sengaja
 * tidak ikut ke luar.
 *
 * Padanan CI4 `PraktikReportGenerator::exportCSV()`/`generateLaporanLengkap()`, dengan dua
 * perbedaan yang disengaja:
 * - CI4 membaca `$laporan['info_praktik']['tanggal_mulai']` padahal array-nya hanya
 *   punya kunci `'tanggal'`, jadi barisTanggal di CSV-nya selalu kosong;
 * - bagian "analisis & rekomendasi" CI4 bersumber dari tabel `cbt_praktik_analisis` yang
 *   belum punya migrasi Laravel, jadi tidak direplikasi di sini.
 */
class PraktikReportService
{
    /** Label KKTP resmi Kurikulum Merdeka untuk satu singkatan predikat. */
    public const PREDIKAT_LABEL = [
        'M' => 'Mahir',
        'C' => 'Cakap',
        'L' => 'Layak',
        'BB' => 'Baru Berkembang',
    ];

    /**
     * @return array{
     *     praktik: Praktik,
     *     filters: array<string, string>,
     *     baris: array<int, array<string, string>>,
     *     statistik: array<string, mixed>,
     *     distribusi: array<int, array{predikat: string, label: string, jumlah: int}>,
     *     tanggal_cetak: string,
     * }
     */
    public function build(Praktik $praktik, Collection $hasils, array $filters = []): array
    {
        $baris = $hasils->values()
            ->map(fn (PraktikHasil $h, int $i) => $this->baris($praktik, $h, $i + 1))
            ->all();

        return [
            'praktik' => $praktik,
            // Hanya filter yang benar-benar dipakai yang dicantumkan, supaya dokumen
            // menyatakan apa yang disaring dan tidak apa yang tidak.
            'filters' => collect(['status_pengerjaan', 'status_penilaian'])
                ->filter(fn (string $key) => ! empty($filters[$key]))
                ->mapWithKeys(fn (string $key) => [$key => $this->labelStatus($filters[$key])])
                ->all(),
            'baris' => $baris,
            'statistik' => $this->statistik($praktik, $hasils),
            'distribusi' => $this->distribusi($hasils),
            'tanggal_cetak' => now()->format('d/m/Y H:i'),
        ];
    }

    /**
     * Satu baris laporan, seluruhnya string siap pakai: CSV dan dokumen cetak membaca
     * nilai yang sama, jadi angka pada berkas unduhan tidak bisa menyimpang dari cetakan.
     *
     * @return array<string, string>
     */
    private function baris(Praktik $praktik, PraktikHasil $hasil, int $nomor): array
    {
        $nilai = $hasil->nilai_akhir === null ? null : (float) $hasil->nilai_akhir;
        $predikat = PraktikAutoGradeService::predikat($nilai);

        return [
            'no' => (string) $nomor,
            'nis' => (string) ($hasil->siswa->nis ?? '-'),
            'nisn' => (string) ($hasil->siswa->nisn ?? '-'),
            'nama' => (string) ($hasil->siswa->name ?? '(siswa terhapus)'),
            'kelas' => (string) ($hasil->kelas?->name ?? $hasil->siswa->classroom?->name ?? '-'),
            'status_pengerjaan' => $this->labelStatus($hasil->status_pengerjaan),
            'status_penilaian' => $this->labelStatus($hasil->status_penilaian),
            'nilai' => $nilai === null ? '-' : number_format($nilai, 2),
            'predikat' => $predikat ?? '-',
            'tuntas' => $nilai === null ? '-' : (PraktikAutoGradeService::tuntas($praktik, $nilai) ? 'Tuntas' : 'Belum Tuntas'),
            'durasi' => $this->durasi($hasil->durasi_pengerjaan_detik),
            'waktu_submit' => $hasil->waktu_submit?->format('d/m/Y H:i') ?? '-',
            'feedback' => (string) ($hasil->feedback_guru ?? '-'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function statistik(Praktik $praktik, Collection $hasils): array
    {
        $sudahKumpul = $hasils
            ->filter(fn (PraktikHasil $h) => $h->status_pengerjaan === PraktikHasil::STATUS_SELESAI)
            ->count();

        $sudahNilai = $hasils
            ->filter(fn (PraktikHasil $h) => $h->status_penilaian === PraktikHasil::PENILAIAN_SUDAH)
            ->count();

        $nilai = $hasils
            ->map(fn (PraktikHasil $h) => $h->nilai_akhir === null ? null : (float) $h->nilai_akhir)
            ->filter(fn (?float $n) => $n !== null)
            ->values();

        $tuntas = $nilai->filter(fn (float $n) => PraktikAutoGradeService::tuntas($praktik, $n))->count();

        return [
            'total' => $hasils->count(),
            'sudah_kumpul' => $sudahKumpul,
            'sudah_nilai' => $sudahNilai,
            'tertinggi' => $nilai->isEmpty() ? null : max($nilai->all()),
            'terendah' => $nilai->isEmpty() ? null : min($nilai->all()),
            'rata_rata' => $nilai->isEmpty() ? null : round($nilai->avg(), 2),
            'tuntas' => $tuntas,
            'belum_tuntas' => $nilai->count() - $tuntas,
            'kkm' => (int) ($praktik->kkm ?: 70),
        ];
    }

    /**
     * Sebaran predikat. Ambang dibaca dari PraktikAutoGradeService::predikat(), tidak
     * dituliskan ulang di sini supaya laporan tidak pernah memakai interval lain.
     *
     * @return array<int, array{predikat: string, label: string, jumlah: int}>
     */
    private function distribusi(Collection $hasils): array
    {
        $hitung = $hasils
            ->map(fn (PraktikHasil $h) => PraktikAutoGradeService::predikat(
                $h->nilai_akhir === null ? null : (float) $h->nilai_akhir
            ))
            ->filter()
            ->countBy();

        return collect(self::PREDIKAT_LABEL)
            ->map(fn (string $label, string $kode) => [
                'predikat' => $kode,
                'label' => $label,
                'jumlah' => (int) ($hitung[$kode] ?? 0),
            ])
            ->values()
            ->all();
    }

    /** `durasi_pengerjaan_detik` — kolom `durasi` tidak ada di cbt_praktik_hasil. */
    private function durasi(?int $detik): string
    {
        // 0 adalah nilai default kolom, bukan "nol detik dikerjakan": tidak ada informasi
        // yang bisa dibaca darinya, jadi ditampilkan sebagai placeholder kosong.
        if ($detik === null || $detik <= 0) {
            return '-';
        }

        $jam = intdiv($detik, 3600);
        $menit = intdiv($detik % 3600, 60);
        $sisa = $detik % 60;

        return $jam > 0
            ? sprintf('%dj %02dm', $jam, $menit)
            : sprintf('%dm %02ds', $menit, $sisa);
    }

    private function labelStatus(?string $status): string
    {
        if ($status === null || $status === '') {
            return '-';
        }

        return ucwords(str_replace('_', ' ', $status));
    }

    /**
     * Bangun berkas CSV dari laporan.
     *
     * Sel teks yang diawali =, +, -, @ diubah menjadi formula teks: CSV yang dibuka di
     * Excel akan mengeksekusi nilai mulai '=' sebagai rumus, dan nama siswa/umpan balik
     * guru adalah teks yang diketik orang lain.
     *
     * @param  array<string, mixed>  $laporan
     */
    public function csv(array $laporan): string
    {
        $praktik = $laporan['praktik'];
        $statistik = $laporan['statistik'];

        $baris = [
            ['LAPORAN HASIL UJIAN PRAKTIK'],
            ['Judul', $this->aman($praktik->judul)],
            ['Mata Pelajaran', $this->aman($praktik->mapel?->name ?? '-')],
            ['Kelas', $this->aman($praktik->kelas?->name ?? '-')],
            ['Jenis', $this->aman($this->labelStatus($praktik->jenis_praktik))],
            ['Penyusun', $this->aman($praktik->creator?->name ?? '-')],
            ['Rentang Waktu', $this->rentangWaktu($praktik)],
            ['KKM', (string) $statistik['kkm']],
            ['Penyaring', $this->aman($this->gabungkanFilter($laporan['filters']))],
            ['Dicetak', $laporan['tanggal_cetak']],
            [],
            ['STATISTIK'],
            ['Total Baris', (string) $statistik['total']],
            ['Sudah Mengumpulkan', (string) $statistik['sudah_kumpul']],
            ['Sudah Dinilai', (string) $statistik['sudah_nilai']],
            ['Rata-rata Nilai', $this->angka($statistik['rata_rata'])],
            ['Nilai Tertinggi', $this->angka($statistik['tertinggi'])],
            ['Nilai Terendah', $this->angka($statistik['terendah'])],
            ['Tuntas', (string) $statistik['tuntas']],
            ['Belum Tuntas', (string) $statistik['belum_tuntas']],
            [],
            ['SEBARAN PREDIKAT'],
            ['Predikat', 'Label', 'Jumlah'],
        ];

        foreach ($laporan['distribusi'] as $d) {
            $baris[] = [$d['predikat'], $this->aman($d['label']), (string) $d['jumlah']];
        }

        $baris[] = [];
        $baris[] = ['DATA HASIL'];
        $baris[] = ['No', 'NIS', 'NISN', 'Nama', 'Kelas', 'Status Pengerjaan', 'Status Penilaian',
            'Nilai Akhir', 'Predikat', 'Tuntas', 'Durasi', 'Waktu Submit', 'Umpan Balik Guru'];

        foreach ($laporan['baris'] as $r) {
            $baris[] = [
                $r['no'], $this->aman($r['nis']), $this->aman($r['nisn']), $this->aman($r['nama']),
                $this->aman($r['kelas']), $this->aman($r['status_pengerjaan']), $this->aman($r['status_penilaian']),
                $r['nilai'], $r['predikat'], $r['tuntas'], $r['durasi'], $r['waktu_submit'], $this->aman($r['feedback']),
            ];
        }

        $handle = fopen('php://temp', 'r+');

        foreach ($baris as $sel) {
            fputcsv($handle, $sel);
        }

        rewind($handle);
        $isi = (string) stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF".$isi;
    }

    /** Nama berkas unduhan: judul praktik bisa berisi spasi, slash, atau karakter asing. */
    public function namaBerkas(Praktik $praktik, string $ekstensi = 'csv'): string
    {
        $slug = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $praktik->judul);
        $slug = trim((string) $slug, '._-') ?: 'praktik';

        return 'Hasil_Praktik_'.$slug.'_'.$praktik->id.'_'.now()->format('Ymd_His').'.'.$ekstensi;
    }

    private function aman(?string $nilai): string
    {
        $nilai = (string) $nilai;

        if ($nilai === '' || $nilai === '-') {
            return '-';
        }

        return preg_match('/^[=+\-@\t\r]/', $nilai) ? "'".$nilai : $nilai;
    }

    private function angka(mixed $nilai): string
    {
        return $nilai === null ? '-' : number_format((float) $nilai, 2);
    }

    private function rentangWaktu(Praktik $praktik): string
    {
        $mulai = $praktik->tanggal_mulai?->format('d/m/Y H:i') ?? '-';
        $selesai = $praktik->tanggal_selesai?->format('d/m/Y H:i') ?? '-';

        return $mulai.' s/d '.$selesai;
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function gabungkanFilter(array $filters): string
    {
        if ($filters === []) {
            return 'tanpa filter';
        }

        return collect($filters)
            ->map(fn (string $label, string $key) => str_replace('_', ' ', $key).': '.$label)
            ->implode(', ');
    }
}
