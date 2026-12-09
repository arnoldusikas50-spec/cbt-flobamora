<?php

namespace App\Services\Kurikulum;

use App\Models\Kurikulum\DimensiProfil;
use App\Models\Kurikulum\ModulAjar;

/**
 * Memeriksa kelengkapan isi modul terhadap struktur template yang dipilih guru.
 *
 * Bagian template bertanda "sistem" dicek oleh aturan lain (mis. daftar pustaka),
 * dan bagian dari bank soal/CBT dilewati karena bergantung pada ketersediaan soal,
 * bukan pada hasil AI. Bagian bertanda "ai" wajib terisi sebelum finalisasi.
 */
class ModulAjarLinter
{
    /**
     * @return list<string>
     */
    public function periksa(ModulAjar $modul): array
    {
        foreach (['template', 'pertemuan', 'lampiran'] as $relasi) {
            if (! $modul->relationLoaded($relasi)) {
                $modul->load($relasi);
            }
        }

        foreach ($modul->pertemuan as $pertemuan) {
            if (! $pertemuan->relationLoaded('kegiatan')) {
                $pertemuan->load('kegiatan');
            }
        }

        $template = $modul->template;
        $bagianTemplate = (array) ($template?->struktur['bagian'] ?? []);
        if ($bagianTemplate === []) {
            return [];
        }

        $nama = (string) ($template?->nama ?: $template?->kode ?: 'template');
        $masalah = [];

        foreach ($bagianTemplate as $def) {
            if (! is_array($def)) {
                continue;
            }

            $kunci = (string) ($def['kunci'] ?? '');
            $sumber = (string) ($def['sumber'] ?? '');

            // Bagian "sistem" sudah dicek validasi konsistensi; bagian bank soal/CBT
            // bergantung pada isi bank soal, jadi tidak memblokir finalisasi.
            if ($kunci === '' || $sumber === 'sistem' || str_contains($sumber, 'bank_soal') || str_contains($sumber, 'cbt')) {
                continue;
            }

            if (! $this->terisi($modul, $kunci)) {
                $judul = (string) ($def['judul'] ?? $kunci);
                $masalah[] = "Template {$nama}: bagian '{$judul}' belum terisi.";
            }
        }

        array_push($masalah, ...$this->periksaDimensi($modul, $template?->kerangka_profil));

        return $masalah;
    }

    private function terisi(ModulAjar $modul, string $kunci): bool
    {
        $bagian = (array) ($modul->bagian ?? []);

        return match ($kunci) {
            'identitas' => filled($modul->judul) && filled($modul->subject_id),
            'identifikasi' => filled($bagian['identifikasi']['karakteristik']['pengetahuan_awal'] ?? null)
                && filled($bagian['identifikasi']['dimensi'] ?? null),
            'desain' => filled($bagian['desain']['alasan_pemilihan_model'] ?? null)
                && filled($bagian['desain']['topik_per_pertemuan'] ?? null),
            'pengalaman' => $modul->pertemuan->isNotEmpty()
                && $modul->pertemuan->every(fn ($p) => $p->kegiatan->isNotEmpty()),
            'asesmen' => $modul->lampiran->whereIn('jenis', ['diagnostik', 'rubrik'])->count() >= 2,
            'refleksi' => count((array) ($bagian['refleksi']['guru'] ?? [])) >= 5
                && count((array) ($bagian['refleksi']['murid'] ?? [])) >= 5,
            'glosarium' => filled($bagian['glosarium'] ?? null),
            'lamp_diagnostik' => $modul->lampiran->where('jenis', 'diagnostik')->isNotEmpty(),
            'lamp_rubrik' => $modul->lampiran->where('jenis', 'rubrik')->isNotEmpty(),
            'lamp_materi' => $modul->lampiran->where('jenis', 'materi')->isNotEmpty(),
            'lamp_lkpd' => $modul->lampiran->where('jenis', 'lkpd')->isNotEmpty(),
            'lamp_media' => $modul->lampiran->where('jenis', 'media')->isNotEmpty(),
            default => true,
        };
    }

    /**
     * Pastikan dimensi profil yang dipilih AI berasal dari kerangka profil template.
     *
     * @return list<string>
     */
    private function periksaDimensi(ModulAjar $modul, ?string $kerangka): array
    {
        $dimensi = (array) ($modul->bagian['identifikasi']['dimensi'] ?? []);
        if ($dimensi === []) {
            return [];
        }

        $kerangka = $kerangka ?: 'profil_lulusan';
        $sah = DimensiProfil::where('kerangka', $kerangka)
            ->pluck('nama')
            ->map(fn ($n) => mb_strtolower(trim((string) $n)))
            ->all();

        if ($sah === []) {
            return [];
        }

        $masalah = [];
        foreach ($dimensi as $d) {
            $mentah = is_array($d) ? trim((string) ($d['dimensi'] ?? '')) : '';
            $nama = mb_strtolower($mentah);
            if ($nama === '') {
                continue;
            }

            $cocok = collect($sah)->contains(
                fn ($s) => $s === $nama || str_contains($s, $nama) || str_contains($nama, $s)
            );

            if (! $cocok) {
                $masalah[] = "Dimensi profil '{$mentah}' tidak ada pada kerangka '{$kerangka}'.";
            }
        }

        return $masalah;
    }
}
