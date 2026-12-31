<?php

namespace App\Services;

use App\Models\AiGenerationLog;
use App\Models\AppSetting;
use App\Models\ExamRoom;
use App\Models\Kepanitiaan;
use App\Models\User;
use InvalidArgumentException;

/**
 * Generator AI untuk bagian-bagian naskah SK Kepanitiaan:
 * menimbang, mengingat, memperhatikan, menetapkan, diktum, dan uraian tugas.
 *
 * Konteks (nama kegiatan, sekolah, tahun pelajaran, daftar anggota & jabatan)
 * diambil dari SK tersimpan dan boleh ditimpa nilai form yang belum disimpan.
 */
class KepanitiaanAiService
{
    public const BAGIAN = [
        'menimbang',
        'mengingat',
        'memperhatikan',
        'menetapkan',
        'diktum',
        'uraian_tugas',
        'susunan',
        'pembagian_anggota',
        'keterangan_pengawas',
        'pembagian_pengawas',
    ];

    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys
    ) {}

    /**
     * @param  array<string, mixed>  $konteks
     * @return array<string, mixed>
     */
    public function generate(User $user, Kepanitiaan $sk, string $bagian, array $konteks = []): array
    {
        if (! in_array($bagian, self::BAGIAN, true)) {
            throw new InvalidArgumentException('Bagian SK yang diminta tidak dikenal.');
        }

        $apiKey = trim($this->keys->forUser($user));
        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda.');
        }

        $ctx = $this->konteks($sk, $konteks);
        $system = $this->systemInstruction();
        [$prompt, $maxTokens] = $this->prompt($bagian, $ctx);

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $prompt, $maxTokens, $system);
        } catch (\Throwable $e) {
            $this->catat($user, $bagian, $system, $prompt, null, 'error');
            throw $e;
        }

        $this->catat($user, $bagian, $system, $prompt, $hasil);

        return $this->normalisasi($bagian, $hasil, $ctx);
    }

    /**
     * @param  array<string, mixed>  $konteks
     * @return array<string, mixed>
     */
    private function konteks(Kepanitiaan $sk, array $konteks): array
    {
        $setting = AppSetting::instance();

        $judul = trim((string) ($konteks['judul_sk'] ?? '')) ?: (string) $sk->judul_sk;
        $singkatan = strtoupper(trim((string) ($konteks['singkatan'] ?? ''))) ?: (string) ($sk->singkatan_kegiatan ?: 'SAS-BK');
        $anggaran = trim((string) ($konteks['sumber_anggaran'] ?? '')) ?: (string) ($sk->sumber_anggaran ?: 'Bantuan Operasional Satuan Pendidikan (BOSP)');

        return [
            'judul' => $judul,
            'singkatan' => $singkatan,
            'tahun' => trim((string) ($konteks['tahun_pelajaran'] ?? '')) ?: (string) ($sk->academicYear?->year ?? date('Y').'/'.(date('Y') + 1)),
            'semester' => (string) ($sk->academicSemester?->semester ?? ''),
            'sekolah' => (string) ($setting->school_name ?: 'Sekolah'),
            'tempat' => (string) ($sk->tempat_ditetapkan ?: ($setting->village ?: ($setting->city ?: 'Nunuanah'))),
            'anggaran' => $anggaran,
            'anggota' => $sk->anggota->pluck('nama')->filter()->values()->all(),
            'anggota_detail' => $sk->anggota->map(fn ($a) => [
                'id' => (int) $a->id,
                'nama' => (string) $a->nama,
                'jabatan' => (string) ($a->jabatan_kedinasan ?? ''),
                'status' => (string) ($a->status_kepegawaian ?? ''),
            ])->all(),
            'jabatan' => $sk->susunan->pluck('tugas_kepanitiaan')->filter()->values()->all(),
            'pengawas_detail' => $sk->pengawas->map(fn ($p) => [
                'id' => (int) $p->id,
                'nama' => (string) $p->nama,
                'keterangan' => (string) ($p->keterangan ?? ''),
            ])->all(),
            'ruang' => ExamRoom::query()->orderBy('name')->get(['code', 'name'])
                ->map(fn ($r) => ['nama' => (string) $r->name, 'kode' => (string) ($r->code ?? '')])->all(),
            'nama_pengawas' => trim((string) ($konteks['nama_pengawas'] ?? '')),
            'susunan_detail' => $sk->susunan->map(fn ($s) => [
                'id' => (int) $s->id,
                'kode' => (string) ($s->kode ?? ''),
                'kelompok' => (string) $s->kelompok,
                'tugas' => (string) $s->tugas_kepanitiaan,
                'anggota_ids' => array_values(array_map('intval', (array) ($s->anggota_ids ?? []))),
            ])->all(),
            'tugas_kepanitiaan' => trim((string) ($konteks['tugas_kepanitiaan'] ?? '')),
            'kelompok' => trim((string) ($konteks['kelompok'] ?? '')) ?: 'inti',
            'kode' => trim((string) ($konteks['kode'] ?? '')),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $baris
     */
    private function formatDaftar(array $baris, string $idKey, string $labelKey, string $infoKey): string
    {
        if ($baris === []) {
            return '(kosong)';
        }

        return implode("\n", array_map(function (array $b) use ($idKey, $labelKey, $infoKey): string {
            $info = trim((string) ($b[$infoKey] ?? ''));

            return '- id={$b[$idKey]}: '.$b[$labelKey].($info !== '' ? " ({$info})" : '');
        }, $baris));
    }

    private function systemInstruction(): string
    {
        return <<<SYS
            Kamu adalah ahli administrasi sekolah dan tata naskah dinas Indonesia yang berpengalaman menyusun Surat Keputusan Kepala Sekolah tentang pembentukan panitia kegiatan ujian/asesmen.

            KAIDAH UMUM
            - Gunakan bahasa Indonesia baku, ringkas, dan resmi sesuai pedoman tata naskah dinas.
            - Ikuti konteks yang diberikan (nama kegiatan, singkatan, sekolah, tahun pelajaran, sumber anggaran). Jangan mengarang nomor SK, nama orang, atau dasar hukum yang tidak ada.
            - Untuk dasar hukum (mengingat), gunakan hanya peraturan resmi yang benar-benar berlaku di Indonesia.
            - Balas HANYA dengan JSON valid sesuai skema, tanpa teks pembuka dan tanpa markdown.
            SYS;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return array{0: string, 1: int} [prompt, maxOutputTokens]
     */
    private function prompt(string $bagian, array $ctx): array
    {
        $konteks = <<<K
            Judul kegiatan: {$ctx['judul']}
            Singkatan kegiatan: {$ctx['singkatan']}
            Nama sekolah: {$ctx['sekolah']}
            Tahun pelajaran: {$ctx['tahun']}
            Semester: {$ctx['semester']}
            Tempat ditetapkan: {$ctx['tempat']}
            Sumber anggaran: {$ctx['anggaran']}
            K
        ;

        return match ($bagian) {
            'menimbang' => [
                $konteks."\n\nSusun butir-butir \"Menimbang\" (3-4 butir, urut huruf a, b, c) untuk naskah SK pembentukan panitia kegiatan {$ctx['judul']} di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']}. Butir terakhir harus menjadi pertimbangan penetapan SK.\nKeluarkan JSON: {\"items\": [\"butir 1\", \"butir 2\"]}",
                1024,
            ],
            'mengingat' => [
                $konteks."\n\nSusun daftar \"Mengingat\" (dasar hukum) untuk naskah SK pembentukan panitia kegiatan {$ctx['judul']} di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']}. Cantumkan 8-12 dasar hukum resmi yang relevan (undang-undang, peraturan pemerintah, permendikdasmen, keputusan BSKAP, kalender pendidikan). Tulis lengkap dengan nomor, tahun, dan judul peraturan, urut dari yang paling tinggi.\nKeluarkan JSON: {\"items\": [\"dasar hukum 1\", \"dasar hukum 2\"]}",
                2048,
            ],
            'memperhatikan' => [
                $konteks."\n\nTulis satu kalimat \"Memperhatikan\" untuk SK pembentukan panitia kegiatan {$ctx['judul']} di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']} (contoh pola: hasil rapat dewan guru tentang pembentukan panitia ...).\nKeluarkan JSON: {\"teks\": \"...\"}",
                512,
            ],
            'menetapkan' => [
                $konteks."\n\nTulis satu kalimat \"Menetapkan\" untuk SK pembentukan panitia kegiatan {$ctx['judul']} di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']} (contoh pola: Surat Keputusan Kepala ... tentang Pembentukan Panitia Pelaksana Kegiatan ... Tahun Pelajaran ...).\nKeluarkan JSON: {\"teks\": \"...\"}",
                512,
            ],
            'diktum' => [
                $konteks."\n\nSusun diktum keputusan (Pertama sampai Kelima) untuk SK pembentukan panitia kegiatan {$ctx['judul']}. Diktum Pertama tentang pembagian tugas panitia sesuai lampiran, Kedua tentang kewajiban laporan, Ketiga tentang pembebanan biaya pada anggaran {$ctx['anggaran']}, Keempat tentang hal yang belum diatur, Kelima tentang mulai berlakunya keputusan.\nKeluarkan JSON: {\"diktum\": [{\"label\": \"Pertama\", \"teks\": \"...\"}, ...]}",
                1536,
            ],
            'uraian_tugas' => [
                $konteks
                ."\nDaftar anggota panitia: ".($ctx['anggota'] !== [] ? implode(', ', $ctx['anggota']) : '(belum diisi)')
                ."\nJabatan panitia yang sudah ada: ".($ctx['jabatan'] !== [] ? implode(', ', $ctx['jabatan']) : '(belum diisi)')
                ."\n\nSusun uraian tugas untuk jabatan \"{$ctx['tugas_kepanitiaan']}\" (kelompok: {$ctx['kelompok']}, kode: {$ctx['kode']}) pada kepanitiaan kegiatan {$ctx['singkatan']} di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']}. Tulis 3-6 butir tugas yang konkret dan operasional, tanpa menyebut nama orang.\nKeluarkan JSON: {\"items\": [\"uraian tugas 1\", \"uraian tugas 2\"]}",
                1024,
            ],
            'keterangan_pengawas' => [
                $konteks
                ."\nNama pengawas yang sedang diisi: ".($ctx['nama_pengawas'] !== '' ? $ctx['nama_pengawas'] : '(belum diisi)')
                ."\nKeterangan pengawas yang sudah dipakai di SK ini: ".($ctx['pengawas_detail'] !== [] ? implode('; ', array_unique(array_column($ctx['pengawas_detail'], 'keterangan'))) : '(kosong)')
                ."\n\nBuat satu usulan isian kolom \"Keterangan\" untuk pengawas ruang ujian pada SK kegiatan {$ctx['judul']} ({$ctx['singkatan']}) di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']}.\n"
                ."Keterangan berupa penugasan singkat dan jelas, mis. \"Pengawas Ruang 1\", \"Pengawas Cadangan\", atau \"Pengawas Ruang Ujian\". Maksimal 10 kata, tanpa nama orang. Jika usulan ruang sudah dipakai pengawas lain, pilih ruang berikutnya yang belum dipakai.\n"
                ."Keluarkan JSON: {\"teks\": \"...\"}",
                512,
            ],
            'pembagian_pengawas' => [
                $konteks
                ."\n\n<daftar_pengawas>\n".$this->formatDaftar($ctx['pengawas_detail'], 'id', 'nama', 'keterangan')
                ."\n</daftar_pengawas>\n\n<daftar_ruang>\n".($ctx['ruang'] !== []
                    ? implode("\n", array_map(fn ($r) => '- '.$r['nama'].($r['kode'] !== '' ? " (kode: {$r['kode']})" : ''), $ctx['ruang']))
                    : '(kosong)')
                ."\n</daftar_ruang>\n\nUsulkan pembagian ruang pengawas untuk <daftar_pengawas> pada SK kegiatan {$ctx['judul']} ({$ctx['singkatan']}) di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']}.\n"
                ."Aturan:\n- Gunakan HANYA id pengawas dari <daftar_pengawas>.\n"
                ."- Bila <daftar_ruang> berisi data, pakai nama ruang tersebut untuk mengisi keterangan, mis. \"Pengawas Ruang 1\".\n"
                ."- Bila daftar ruang kosong, buat penugasan berurutan yang wajar (Pengawas Ruang 1, Pengawas Ruang 2, ..., lalu Pengawas Cadangan bila pengawas lebih banyak dari ruang).\n"
                ."- Sebisa mungkin setiap pengawas mendapat 1 keterangan; keterangan maksimal 120 karakter.\n"
                ."- Jika daftar pengawas kosong, kembalikan items kosong.\n"
                ."Keluarkan JSON: {\"items\": [{\"pengawas_id\": 3, \"keterangan\": \"Pengawas Ruang 1\"}]}",
                2048,
            ],
            'pembagian_anggota' => [
                $konteks
                ."\n\n<daftar_anggota>\n".$this->formatDaftar($ctx['anggota_detail'], 'id', 'nama', 'jabatan')
                ."\n</daftar_anggota>\n\n<daftar_jabatan>\n".$this->formatDaftar($ctx['susunan_detail'], 'id', 'tugas', 'kode')
                ."\n</daftar_jabatan>\n\nUsulkan pembagian anggota panitia ke setiap jabatan pada <daftar_jabatan> berdasarkan <daftar_anggota>.\n"
                ."Aturan:\n- Gunakan HANYA id anggota dari <daftar_anggota> dan HANYA id jabatan dari <daftar_jabatan>.\n"
                ."- Setiap jabatan mendapat 1-3 anggota, utamakan kesesuaian jabatan kedinasan anggota dengan tugas jabatan.\n"
                ."- Sebisa mungkin setiap anggota mendapat minimal satu tugas; anggota boleh mengisi lebih dari satu jabatan.\n"
                ."- Jika anggota belum ada, kembalikan items kosong.\n"
                ."Keluarkan JSON: {\"items\": [{\"susunan_id\": 12, \"tugas_kepanitiaan\": \"nama jabatan persis seperti daftar\", \"anggota_ids\": [3, 5], \"alasan\": \"alasan singkat\"}]}",
                3072,
            ],
            'susunan' => [
                $konteks
                ."\nJumlah anggota panitia terdaftar: ".count($ctx['anggota'])
                ."\n\nSusun struktur lengkap kepanitiaan (Lampiran II SK) untuk kegiatan {$ctx['judul']} ({$ctx['singkatan']}) di {$ctx['sekolah']} Tahun Pelajaran {$ctx['tahun']}.\n"
                ."- Kelompok 'inti': jabatan pokok berurutan kode angka 1, 2, 3, ... (minimal: Penanggung Jawab, Ketua Panitia, Sekretaris, Bendahara, Proktor, Teknisi).\n"
                ."- Kelompok 'koordinator': koordinator bidang berurutan kode huruf A, B, C, ... (mis. koordinator penginputan soal, pengawas, kesiapan ruang, kesiapan peserta, keamanan/kebersihan/dokumentasi, konsumsi).\n"
                ."- Setiap jabatan berisi 2-6 butir uraian tugas yang konkret dan operasional, tanpa menyebut nama orang.\n"
                ."Keluarkan JSON: {\"items\": [{\"kelompok\": \"inti\", \"kode\": \"1\", \"tugas_kepanitiaan\": \"Ketua Panitia\", \"uraian_tugas\": [\"...\", \"...\"]}]}",
                4096,
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $hasil
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    private function normalisasi(string $bagian, array $hasil, array $ctx = []): array
    {
        if ($bagian === 'memperhatikan' || $bagian === 'menetapkan') {
            $teks = trim((string) ($hasil['teks'] ?? ($hasil['text'] ?? '')));
            if ($teks === '') {
                $daftar = $this->daftarTeks($hasil);
                $teks = $daftar[0] ?? '';
            }

            return ['teks' => $teks];
        }

        if ($bagian === 'keterangan_pengawas') {
            $teks = trim((string) ($hasil['teks'] ?? ($hasil['text'] ?? '')));
            if ($teks === '') {
                $daftar = $this->daftarTeks($hasil);
                $teks = $daftar[0] ?? '';
            }

            return ['teks' => mb_substr($teks, 0, 120)];
        }

        if ($bagian === 'pembagian_pengawas') {
            $raw = $hasil['items'] ?? ($hasil['pembagian'] ?? ($hasil['data'] ?? []));
            $idValid = [];
            $idByNama = [];
            foreach ((array) ($ctx['pengawas_detail'] ?? []) as $p) {
                $pid = (int) ($p['id'] ?? 0);
                if ($pid > 0) {
                    $idValid[$pid] = true;
                    $idByNama[mb_strtolower(trim((string) ($p['nama'] ?? '')))] = $pid;
                }
            }
            $items = [];

            foreach (is_array($raw) ? $raw : [] as $baris) {
                if (! is_array($baris)) {
                    continue;
                }
                $pid = (int) ($baris['pengawas_id'] ?? 0);
                if (! isset($idValid[$pid])) {
                    $nama = mb_strtolower(trim((string) ($baris['nama'] ?? '')));
                    $pid = $nama !== '' ? (int) ($idByNama[$nama] ?? 0) : 0;
                }
                if (! isset($idValid[$pid])) {
                    continue;
                }
                $keterangan = mb_substr(trim((string) ($baris['keterangan'] ?? '')), 0, 120);
                if ($keterangan === '') {
                    continue;
                }
                $items[] = [
                    'pengawas_id' => $pid,
                    'keterangan' => $keterangan,
                ];
            }

            return ['items' => $items];
        }

        if ($bagian === 'pembagian_anggota') {
            $raw = $hasil['items'] ?? ($hasil['pembagian'] ?? ($hasil['data'] ?? []));
            $items = [];

            // AI sering mengarang susunan_id berurutan (1, 2, ...) yang tidak sama
            // dengan id baris di database, jadi cocokkan lewat nama jabatan bila id tidak ada.
            $idValid = [];
            $idByNama = [];
            foreach ((array) ($ctx['susunan_detail'] ?? []) as $s) {
                $sid = (int) ($s['id'] ?? 0);
                if ($sid > 0) {
                    $idValid[$sid] = true;
                    $idByNama[mb_strtolower(trim((string) ($s['tugas'] ?? '')))] = $sid;
                }
            }
            $anggotaValid = [];
            foreach ((array) ($ctx['anggota_detail'] ?? []) as $a) {
                $aid = (int) ($a['id'] ?? 0);
                if ($aid > 0) {
                    $anggotaValid[$aid] = true;
                }
            }

            foreach (is_array($raw) ? $raw : [] as $baris) {
                if (! is_array($baris)) {
                    continue;
                }
                $susunanId = (int) ($baris['susunan_id'] ?? 0);
                if (! isset($idValid[$susunanId])) {
                    $nama = mb_strtolower(trim((string) ($baris['tugas_kepanitiaan'] ?? ($baris['jabatan'] ?? ''))));
                    $susunanId = $nama !== '' ? (int) ($idByNama[$nama] ?? 0) : 0;
                }
                if (! isset($idValid[$susunanId])) {
                    continue;
                }
                $ids = array_values(array_unique(array_filter(
                    array_map('intval', (array) ($baris['anggota_ids'] ?? [])),
                    fn ($v) => $v > 0 && isset($anggotaValid[$v])
                )));
                if ($ids === []) {
                    continue;
                }
                $items[] = [
                    'susunan_id' => $susunanId,
                    'anggota_ids' => $ids,
                    'alasan' => trim((string) ($baris['alasan'] ?? '')),
                ];
            }

            return ['items' => $items];
        }

        if ($bagian === 'susunan') {
            $raw = $hasil['items'] ?? ($hasil['susunan'] ?? $hasil['data'] ?? []);
            $items = [];

            foreach (is_array($raw) ? $raw : [] as $i => $baris) {
                if (! is_array($baris)) {
                    continue;
                }
                $tugas = trim((string) ($baris['tugas_kepanitiaan'] ?? ($baris['jabatan'] ?? '')));
                if ($tugas === '') {
                    continue;
                }
                $kelompok = strtolower(trim((string) ($baris['kelompok'] ?? '')));
                if (! in_array($kelompok, ['inti', 'koordinator'], true)) {
                    $kelompok = $i < 6 ? 'inti' : 'koordinator';
                }
                $uraianRaw = $baris['uraian_tugas'] ?? ($baris['uraian'] ?? ($baris['tugas'] ?? []));
                if (is_string($uraianRaw)) {
                    $uraianRaw = preg_split('/\r\n|\r|\n/', $uraianRaw) ?: [];
                }
                $uraian = [];
                foreach (is_array($uraianRaw) ? $uraianRaw : [] as $u) {
                    $u = trim((string) (is_array($u) ? ($u['teks'] ?? '') : $u));
                    $u = preg_replace('/^\s*(?:[a-zA-Z]|\d+)\s*[\.\)]\s+/u', '', $u) ?? $u;
                    if (trim($u) !== '') {
                        $uraian[] = trim($u);
                    }
                }
                $items[] = [
                    'kelompok' => $kelompok,
                    'kode' => mb_substr(trim((string) ($baris['kode'] ?? '')), 0, 10),
                    'tugas_kepanitiaan' => mb_substr($tugas, 0, 180),
                    'uraian_tugas' => $uraian,
                ];
            }

            return ['items' => $items];
        }

        if ($bagian === 'diktum') {
            $raw = $hasil['diktum'] ?? ($hasil['items'] ?? $hasil);
            $urutan = ['Pertama', 'Kedua', 'Ketiga', 'Keempat', 'Kelima', 'Keenam', 'Ketujuh'];
            $diktum = [];

            foreach (is_array($raw) ? $raw : [] as $i => $baris) {
                $label = '';
                $teks = '';
                if (is_array($baris)) {
                    $label = trim((string) ($baris['label'] ?? ''));
                    $teks = trim((string) ($baris['teks'] ?? ($baris['text'] ?? '')));
                } elseif (is_string($baris)) {
                    $teks = trim($baris);
                }
                if ($teks === '') {
                    continue;
                }
                if ($label === '') {
                    $label = $urutan[$i] ?? ('Diktum '.($i + 1));
                }
                $diktum[] = ['label' => $label, 'teks' => $teks];
            }

            return ['diktum' => $diktum];
        }

        return ['items' => $this->daftarTeks($hasil)];
    }

    /**
     * @param  array<string, mixed>  $hasil
     * @return list<string>
     */
    private function daftarTeks(array $hasil): array
    {
        $raw = $hasil['items'] ?? ($hasil['data'] ?? ($hasil['list'] ?? array_values($hasil)));

        $hasilBersih = [];
        foreach (is_array($raw) ? $raw : [] as $item) {
            $teks = is_array($item)
                ? trim((string) ($item['teks'] ?? ($item['text'] ?? ($item['tugas'] ?? ''))))
                : trim((string) $item);
            if ($teks === '') {
                continue;
            }
            // Buang penomoran di depan: "a. ", "1) ", "- ", dst.
            $teks = preg_replace('/^\s*(?:[a-zA-Z]|\d+)\s*[\.\)]\s+/u', '', $teks) ?? $teks;
            $hasilBersih[] = trim($teks);
        }

        return $hasilBersih;
    }

    private function catat(?User $user, string $bagian, string $system, string $prompt, ?array $response, string $status = 'success'): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user?->id,
                'fitur' => 'kepanitiaan_'.$bagian,
                'system_instruction' => $system,
                'prompt' => $prompt,
                'response' => $response !== null ? json_encode($response, JSON_UNESCAPED_UNICODE) : null,
                'model' => $this->gemini->lastModel !== '' ? $this->gemini->lastModel : null,
                'prompt_tokens' => $usage['promptTokenCount'] ?? null,
                'output_tokens' => $usage['candidatesTokenCount'] ?? ($usage['totalTokenCount'] ?? null),
                'total_tokens' => $usage['totalTokenCount'] ?? null,
                'status' => $status,
            ]);
        } catch (\Throwable) {
            // Kegagalan audit tidak boleh menggagalkan generate.
        }
    }
}
