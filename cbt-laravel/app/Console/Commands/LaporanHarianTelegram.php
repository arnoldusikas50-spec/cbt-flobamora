<?php

namespace App\Console\Commands;

use App\Models\AppSetting;
use App\Models\ExamAttempt;
use App\Services\DailyExamReportService;
use App\Services\TelegramService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Port dari CI4 `Cron::daily_report` + `Cron::formatLaporanHarian` (FR-OP-05, G11).
 *
 * Angka kehadiran, sesi, ruang, kendala dan catatan diambil dari
 * `DailyExamReportService::build()` — sumber yang sama dengan halaman dan hasil cetak
 * Laporan Harian — supaya pesan Telegram, layar panitia, dan Berita Acara arsip tidak
 * pernah melaporkan dua angka berbeda untuk hari yang sama. Ditambah statistik
 * pelaksanaan sistem (attempt selesai, rata-rata nilai, pelanggaran) yang hanya ada di
 * data attempt.
 *
 * CI4 menyisipkan teks mentah ke pesan HTML; nama mapel, kendala, dan alasan absen bisa
 * berisi `<` atau `&` sehingga Telegram menolak seluruh pesan. Semua nilai dinamis
 * di-escape, dan urutan bagian dipotong utuh-utuh bila melebihi batas 4096 karakter
 * (memotong di tengah tag akan membuat pesan gagal terkirim).
 *
 * Bila Telegram belum dikonfigurasi, command sukses (lewati) agar cron tidak dianggap gagal.
 */
class LaporanHarianTelegram extends Command
{
    /** Batas panjang pesan Telegram (karakter). */
    protected const BATAS_PESAN = 4096;

    protected $signature = 'cbt:laporan-harian-telegram
                            {--date= : Tanggal laporan Y-m-d (default hari ini, zona WIB)}';

    protected $description = 'Kirim laporan harian aktivitas ujian (kehadiran, sesi, kendala, nilai, pelanggaran) ke Telegram (FR-OP-05)';

    public function handle(TelegramService $telegram, DailyExamReportService $daily): int
    {
        if (! $telegram->isEnabled()) {
            $this->warn('Telegram belum dikonfigurasi (bot token / chat id kosong) — laporan dilewati.');

            return self::SUCCESS;
        }

        $date = $this->option('date') ?: Carbon::now('Asia/Jakarta')->toDateString();

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $this->error("Format tanggal harus YYYY-MM-DD, bukan \"{$date}\".");

            return self::FAILURE;
        }

        $laporan = $daily->build($date);
        $sistem = $this->statistikSistem($date);

        $result = $telegram->send($this->format($laporan, $sistem));

        if (! $result['ok']) {
            $this->error('Gagal mengirim laporan Telegram: '.$result['message']);

            return self::FAILURE;
        }

        $this->info("Laporan harian {$date} terkirim ke Telegram.");

        return self::SUCCESS;
    }

    /**
     * Statistik pelaksanaan dari data attempt pada tanggal yang sama dengan
     * `DailyExamReportService` (hari kalender menurut `app.timezone`, bukan hari WIB),
     * supaya kedua bagian pesan membahas rentang waktu yang identik.
     *
     * @return array{selesai: int, rata: float|null, pelanggaran: int}
     */
    protected function statistikSistem(string $date): array
    {
        $day = Carbon::parse($date);
        $start = $day->copy()->startOfDay()->toDateTimeString();
        $end = $day->copy()->endOfDay()->toDateTimeString();

        $agregat = ExamAttempt::query()
            ->where('status', 'completed')
            ->whereBetween('completed_at', [$start, $end]);

        $rata = (clone $agregat)
            ->join('exam_results', 'exam_results.exam_attempt_id', '=', 'exam_attempts.id')
            ->avg('exam_results.final_score');

        return [
            'selesai' => (clone $agregat)->count(),
            'rata' => $rata === null ? null : (float) $rata,
            'pelanggaran' => (int) ExamAttempt::query()
                ->whereBetween('created_at', [$start, $end])
                ->sum('violations_count'),
        ];
    }

    /**
     * @param  array<string, mixed>  $laporan  keluaran DailyExamReportService::build()
     * @param  array{selesai: int, rata: float|null, pelanggaran: int}  $sistem
     */
    protected function format(array $laporan, array $sistem): string
    {
        $sekolah = AppSetting::instance()->school_name ?: 'Sekolah';
        $total = $laporan['total'];
        $rentang = $laporan['rentang_waktu'];

        $bagian = [];

        $bagian[] = "<b>📊 Laporan Harian CBT</b>\n"
            .'<b>'.$this->bersih($this->ringkas($sekolah, 120)).'</b> — '.$this->bersih($laporan['tanggal_indonesia']);

        $sesi = count($laporan['unit']);

        if ($sesi === 0) {
            $bagian[] = '— Tidak ada sesi ujian terjadwal pada tanggal ini.';
        } else {
            $kehadiran = [
                '🗓 <b>Kehadiran</b>',
                'Sesi ujian: '.$sesi.' (terisi '.$total['sesi_terisi'].', kosong '.$total['sesi_kosong'].')',
                'Hadir: '.$total['total_hadir'].' / '.$total['total_seharusnya']
                    .($total['persentase_hadir'] === null ? '' : ' ('.$this->angka($total['persentase_hadir'], 1).'%)'),
                'Tidak hadir: '.$total['total_tidak_hadir'].' · daftar sistem: '.$total['total_sistem']
                    .' · mulai ujian: '.$total['total_mulai'],
                'Jam pelaksanaan: '.($rentang['jam_mulai'] ? $this->bersih($rentang['jam_mulai']).' – ' : '- ')
                    .($rentang['jam_selesai'] ? $this->bersih($rentang['jam_selesai']) : '-'),
                'Kondisi: '.$this->bersih($this->kondisi($laporan)),
            ];

            if ($rentang['ruang'] !== []) {
                $kehadiran[] = 'Ruang: '.$this->daftar($rentang['ruang'], 6);
            }

            if ($rentang['sesi'] !== []) {
                $kehadiran[] = 'Sesi: '.$this->daftar($rentang['sesi'], 6);
            }

            if ($rentang['jenis_ujian'] !== []) {
                $kehadiran[] = 'Jenis: '.$this->daftar($rentang['jenis_ujian'], 4);
            }

            $bagian[] = implode("\n", $kehadiran);
        }

        $bagian[] = "🖥 <b>Pelaksanaan sistem</b>\n"
            .'Ujian diselesaikan: '.$sistem['selesai'].' attempt'
            ."\n".'Rata-rata nilai: '.($sistem['rata'] === null ? '-' : $this->angka($sistem['rata']))
            ."\n".'Pelanggaran tercatat: '.$sistem['pelanggaran'];

        if ($laporan['per_mapel'] !== []) {
            $baris = array_slice($laporan['per_mapel'], 0, 8);

            $teks = ['📚 <b>Per mapel</b>'];

            foreach ($baris as $m) {
                $teks[] = '• '.$this->bersih($m['subject']).': '.$m['hadir'].'/'.$m['seharusnya'].' hadir'
                    .', '.$m['jml_terisi'].'/'.$m['jml_sesi'].' Berita Acara';
            }

            if (count($laporan['per_mapel']) > count($baris)) {
                $sisa = count($laporan['per_mapel']) - count($baris);
                $teks[] = '• … '.$sisa.' mapel lainnya';
            }

            $bagian[] = implode("\n", $teks);
        }

        $bagian[] = $this->daftarBaris('⚠️ <b>Kendala</b>', array_map(
            fn (array $k) => $this->bersih($k['room_name'].' / '.$k['session_name'])
                .' ('.$this->bersih($k['subject']).'): '.$this->bersih($this->ringkas((string) $k['obstacles']))
                .(filled($k['solutions'] ?? null) ? ' — Solusi: '.$this->bersih($this->ringkas((string) $k['solutions'])) : ''),
            $laporan['kendala']
        ), 4, 'kendala dilaporkan');

        $bagian[] = $this->daftarBaris('🧾 <b>Peserta tidak hadir</b>', array_map(
            fn (array $a) => $this->bersih($a['name'] ?? '-').' ['.$this->bersih($a['class_name'] ?? '-').']'
                .' — '.$this->bersih($a['reason'] ?? '-').' di '.$this->bersih($a['subject'] ?? '-'),
            $laporan['absen_rinci']
        ), 5, 'lainnya');

        if ($laporan['berita_acara_luar_jadwal'] !== []) {
            $bagian[] = 'ℹ️ '.count($laporan['berita_acara_luar_jadwal'])
                .' Berita Acara tidak cocok dengan sesi jadwal hari ini (cek arsip laporan).';
        }

        $bagian[] = '📝 '.$this->bersih($laporan['catatan']);

        return $this->potong(array_filter($bagian, fn (?string $b) => filled($b)));
    }

    /**
     * Satu bagian berisi judul + maksimal $batas butir; bagian yang tidak punya butir
     * dikembalikan sebagai null agar tidak ikut dirender.
     */
    protected function daftarBaris(string $judul, array $butir, int $batas, string $sebutan): ?string
    {
        if ($butir === []) {
            return null;
        }

        $tampil = array_slice($butir, 0, $batas);
        $teks = [$judul];

        foreach ($tampil as $b) {
            $teks[] = '• '.$b;
        }

        if (count($butir) > count($tampil)) {
            $teks[] = '• … '.(count($butir) - count($tampil)).' '.$sebutan;
        }

        return implode("\n", $teks);
    }

    protected function kondisi(array $laporan): string
    {
        if ($laporan['unit'] === []) {
            return 'Tidak ada jadwal';
        }

        $bermasalah = $laporan['total']['sesi_kosong'] > 0
            || $laporan['total']['selisih'] !== 0
            || $laporan['kendala'] !== []
            || $laporan['berita_acara_luar_jadwal'] !== [];

        return $bermasalah ? 'Perlu perhatian' : 'Tertib';
    }

    /**
     * Gabung bagian yang ada; berhenti menambah bagian baru bila melewati batas
     * Telegram. Pemotongan selalu di batas antar-bagian, tidak pernah di tengah tag HTML.
     *
     * @param  array<int, string>  $bagian
     */
    protected function potong(array $bagian): string
    {
        $penggal = "\n\n<i>… bagian berikutnya dipotong (melebihi 4096 karakter).</i>";
        $pesan = '';

        foreach (array_values($bagian) as $i => $b) {
            $calon = $pesan === '' ? $b : $pesan."\n\n".$b;

            // Header tidak pernah dikorbankan; bagian berikutnya hanya ditambah bila
            // sisa ruang masih cukup untuk penanda "dipotong".
            if ($i > 0 && mb_strlen($calon) + mb_strlen($penggal) > self::BATAS_PESAN) {
                return $pesan.$penggal;
            }

            $pesan = $calon;
        }

        return $pesan;
    }

    /** @param  array<int, string>  $nilai */
    protected function daftar(array $nilai, int $batas): string
    {
        $tampil = array_slice($nilai, 0, $batas);
        $gabung = implode(', ', array_map(fn (string $n) => $this->bersih($n), $tampil));

        if (count($nilai) > count($tampil)) {
            $gabung .= ' (+'.(count($nilai) - count($tampil)).')';
        }

        return $gabung;
    }

    /** Angka desimal gaya Indonesia (koma), mis. 92.3 → "92,3". */
    protected function angka(float $nilai, int $desimal = 2): string
    {
        return str_replace('.', ',', number_format($nilai, $desimal));
    }

    /** Teks dinamis ke HTML Telegram: hapus tag liar lalu escape. */
    protected function bersih(?string $teks): string
    {
        return e(trim(strip_tags((string) $teks)));
    }

    /** Isian bebas (kendala/solusi) boleh panjang; pesan grup tidak boleh. */
    protected function ringkas(string $teks, int $maks = 200): string
    {
        return mb_strlen($teks) > $maks ? rtrim(mb_substr($teks, 0, $maks)).' …' : $teks;
    }
}
