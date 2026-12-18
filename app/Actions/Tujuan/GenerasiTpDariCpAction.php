<?php

namespace App\Actions\Tujuan;

use App\Exceptions\GeminiMaxTokensException;
use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use App\Support\TujuanLinter;
use InvalidArgumentException;

/**
 * Turunkan Tujuan Pembelajaran dari teks Capaian Pembelajaran resmi (CP 046 /
 * Kepka BSKAP No. 046/H/KR/2025). Prinsipnya: AI tidak boleh mengarang CP —
 * teks CP dikirim sebagai konteks, AI hanya menyusun TP di atasnya.
 *
 * Prompt dipisah system (kaidah penulisan TP) dan user (konteks + skema JSON),
 * setiap pemanggilan dicatat ke ai_generation_logs untuk audit.
 */
class GenerasiTpDariCpAction
{
    /** Rujukan hukum dasar perancangan TP. */
    public const RUJUKAN_CP = 'Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025';

    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys
    ) {}

    /**
     * @param  array<string, mixed>  $konteks
     * @return array{items: array<int, array<string, mixed>>, cakupan_cp: string, catatan: string, terpotong: bool, pecah_elemen: int}
     */
    public function execute(User $user, array $konteks): array
    {
        $apiKey = trim($this->keys->forUser($user));

        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda.');
        }

        [$systemPrompt, $userPrompt] = $this->bangunPrompt($konteks, $this->systemInstruction());

        // Jumlah TP tidak dibatasi: tanpa angka permintaan dari guru, AI memakai jatah
        // keluaran penuh supaya seluruh CP tetap tercakup walau TP yang disusun > 10.
        $jumlah = (int) ($konteks['jumlah'] ?? 0);
        $maxToken = $jumlah > 0 ? min(8192, 1536 + $jumlah * 350) : 8192;

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $userPrompt, $maxToken, $systemPrompt);
        } catch (GeminiMaxTokensException) {
            // Seluruh CP sekaligus tidak muat dalam jatah token keluaran. Alih-alih
            // mengulang permintaan yang sama (terpotong di titik yang sama), CP
            // dipecah per elemen lalu setiap bagian diminta terpisah.
            $this->catatFitur($user, 'generate_tp', $systemPrompt, $userPrompt, null, 'error');

            return $this->pecahPerElemen($user, $apiKey, $konteks, $systemPrompt);
        } catch (\Throwable $e) {
            $this->catatFitur($user, 'generate_tp', $systemPrompt, $userPrompt, null, 'error');
            throw $e;
        }

        $this->catatFitur($user, 'generate_tp', $systemPrompt, $userPrompt, $hasil);

        return $this->normalisasiHasil($hasil, $konteks) + ['terpotong' => false, 'pecah_elemen' => 0];
    }

    /**
     * Susun ulang SATU TP sesuai instruksi guru (mis. "lebih sederhana",
     * "pakai konteks lokal", "naikkan ke C4") dengan kaidah & CP yang sama.
     *
     * @param  array<string, mixed>  $konteks
     * @return array<string, mixed> item ternormalisasi + peringatan linter
     */
    public function regenerate(User $user, array $konteks): array
    {
        $apiKey = trim($this->keys->forUser($user));

        if ($apiKey === '') {
            throw new InvalidArgumentException('API Key Gemini belum diatur di Profil Anda.');
        }

        $systemPrompt = $this->systemInstruction();
        $tujuan = trim((string) ($konteks['tujuan'] ?? ''));
        $instruksi = trim((string) ($konteks['instruksi'] ?? ''));

        $userPrompt = <<<USER
            <konteks>
            Mata Pelajaran: {$konteks['mapel']}
            Fase: {$konteks['fase']}
            Tingkat Kelas: {$konteks['tingkat']}
            Elemen CP: {$konteks['elemen_cp']}
            Kode CP: {$konteks['kode_cp']}
            </konteks>

            <capaian_pembelajaran>
            {$konteks['sumber_cp']}
            </capaian_pembelajaran>

            <tp_asal>
            {$tujuan}
            </tp_asal>

            <instruksi_guru>
            {$instruksi}
            </instruksi_guru>

            Perbaiki TP di <tp_asal> sesuai <instruksi_guru>, tetap patuhi kaidah penulisan TP dan CP yang sama. Keluarkan JSON dengan satu objek TP:
            {"items": [{"kode": "{$konteks['prefix_kode']}", "elemen_cp": "...", "tujuan": "...", "tp_sikap": "...", "tp_keterampilan": "...", "level_kognitif": "C4", "materi_pokok": "...", "kriteria_ketercapaian": "...", "bagian_cp_terkait": "kutipan bagian CP yang dituju"}]}
            USER;

        try {
            $hasil = $this->gemini->kirimJson($apiKey, $userPrompt, 1536, $systemPrompt);
        } catch (\Throwable $e) {
            $this->catatFitur($user, 'regenerate_tp', $systemPrompt, $userPrompt, null, 'error');
            throw $e;
        }

        $this->catatFitur($user, 'regenerate_tp', $systemPrompt, $userPrompt, $hasil);

        $items = $this->normalisasiHasil($hasil, $konteks);

        return $items['items'][0] ?? [];
    }

    private function systemInstruction(): string
    {
        $rujukan = self::RUJUKAN_CP;

        return <<<SYS
            Kamu adalah pakar kurikulum dan asesmen pendidikan Indonesia yang menguasai Kurikulum Merdeka dan Capaian Pembelajaran (CP) sesuai {$rujukan} (Capaian Pembelajaran pada Kurikulum Merdeka untuk Pendidikan Anak Usia Dini, Jenjang Dasar, dan Menengah).

            TUGAS
            Menyusun Tujuan Pembelajaran (TP) dari CP yang DIBERIKAN pengguna. Gunakan HANYA teks CP pada bagian <capaian_pembelajaran>. Jangan menambah kompetensi atau materi yang tidak tersirat dalam CP tersebut. Jika CP tidak cukup jelas untuk diturunkan, katakan di field "catatan".

            KAIDAH PENULISAN TP BERDASARKAN CP 046
            1. Satu TP = satu kompetensi (kata kerja operasional) + satu lingkup materi. Jangan menggabungkan dua kompetensi dengan kata "dan".
            2. Kompetensi memakai kata kerja operasional yang terukur dan dapat diamati (mis. menjelaskan, menganalisis, membuat, mendemonstrasikan, membandingkan, mengevaluasi). Hindari "memahami", "mengetahui", "mengerti".
            3. Lingkup materi ditulis konkret dan sesuai konteks.
            4. Jangan mengurutkan TP — pengurutan dan alokasi JP adalah tahap ATP terpisah.
            5. Seluruh isi CP pada setiap elemen harus tercakup oleh minimal satu TP. Jumlah TP tidak dibatasi — susun sebanyak yang dibutuhkan.
            6. Tingkat kesulitan dan kosakata sesuai fase yang diminta.
            7. Bahasa Indonesia baku, ringkas, satu kalimat per TP.
            8. Untuk setiap TP, isi tiga ranah: "tujuan" (ranah pengetahuan/afektif ditulis sebagai TP itu sendiri), "tp_sikap" (ranah sikap/sosial dari CP), dan "tp_keterampilan" (ranah psikomotor/keterampilan dari CP). Kosongkan ranah yang tidak relevan dengan CP.

            SEBARAN RANAH KOGNITIF (TAKSONOMI BLOOM REVISI)
            - Distribusi level kognitif C1-C6 harus proporsional dan sesuai karakter CP.
            - TP untuk CP ranah konseptual cenderung C2-C3 (memahami, menerapkan).
            - TP untuk CP ranah prosedural cenderung C3-C4 (menerapkan, menganalisis).
            - TP untuk CP ranah strategis/metakognitif cenderung C4-C6 (menganalisis, mengevaluasi, mencipta).
            - Minimal 30% TP berlevel C4 atau lebih tinggi (HOTS) untuk mengakomodasi tuntutan berpikir kritis Kurikulum Merdeka.
            - Hindari seluruh TP berlevel C1-C2 kecuali CP secara eksplisit menuntut hafalan/pengetahuan dasar.

            KETERTELUSURAN CP (TRACEABILITY)
            - Setiap TP wajib mengisi "elemen_cp" dengan nama elemen resmi dari CP sumber (bukan dibuat-buat).
            - Setiap TP wajib mengisi "bagian_cp_terkait" dengan kutipan singkat bagian CP yang dituju TP tersebut — ini adalah bukti bahwa TP benar-benar diturunkan dari CP, bukan karangan.
            - Jika sebuah TP tidak dapat ditelusuri ke bagian CP tertentu, jangan sertakan — itu berarti TP menyimpang dari CP 046.

            KELUARAN
            Balas HANYA dengan JSON valid sesuai skema yang diberikan, tanpa teks pembuka, tanpa markdown.
            SYS;
    }

    /**
     * @param  array<string, mixed>  $k
     * @return array{0: string, 1: string} [systemPrompt, userPrompt]
     */
    public function bangunPrompt(array $k, ?string $systemPrompt = null): array
    {
        $sertakanKktp = (bool) ($k['sertakan_kktp'] ?? true);
        $kktpAturan = $sertakanKktp
            ? ' sertakan kriteria_ketercapaian (KKTP singkat 2-3 poin terukur)'
            : ' kosongkan kriteria_ketercapaian sebagai string kosong';

        $systemPrompt ??= $this->systemInstruction();

        $kelasList = trim((string) ($k['kelas_list'] ?? ''));
        $jumlah = (int) ($k['jumlah'] ?? 0);
        $semester = trim((string) ($k['semester_label'] ?? '')) ?: (string) (int) ($k['semester'] ?? 0);
        $catatan = trim((string) ($k['catatan'] ?? ''));

        // Guru boleh meminta jumlah tertentu, tetapi tanpa angka AI yang menentukan —
        // tidak ada batas atas jumlah TP, guru memilih TP mana yang disimpan.
        $barisJumlah = $jumlah > 0
            ? "Jumlah TP yang diinginkan: {$jumlah}"
            : 'Jumlah TP: tentukan sendiri — susun sebanyak yang dibutuhkan agar seluruh CP tercakup, tanpa batas jumlah';
        $perintahJumlah = $jumlah > 0
            ? "Susun {$jumlah} TP sekarang."
            : 'Susun TP sekarang sebanyak yang dibutuhkan untuk mencakup seluruh CP — jangan membatasi jumlahnya.';

        $dimensiDaftar = implode('; ', TujuanPembelajaran::DIMENSI_PROFIL_LULUSAN);

        $userPrompt = <<<USER
            <konteks>
            Mata Pelajaran: {$k['mapel']}
            Fase: {$k['fase']}
            Tingkat Kelas: {$k['tingkat']}
            Kelas yang tercakup: {$kelasList}
            Kode CP: {$k['kode_cp']}
            Elemen CP: {$k['elemen_cp']}
            {$barisJumlah}
            Semester: {$semester}
            Catatan guru: {$catatan}
            Dimensi Profil Lulusan (pilih 1-2 per TP dari daftar ini saja): {$dimensiDaftar}
            </konteks>

            <capaian_pembelajaran>
            {$k['sumber_cp']}
            </capaian_pembelajaran>

            <skema_json>
            {
              "items": [
                {
                  "kode": "kode singkat berurutan, mis. {$k['prefix_kode']}.1",
                  "elemen_cp": "nama elemen CP resmi",
                  "tujuan": "rumusan TP satu kalimat diawali KKO",
                  "tp_sikap": "ranah sikap dari CP atau string kosong",
                  "tp_keterampilan": "ranah keterampilan dari CP atau string kosong",
                  "level_kognitif": "C1|C2|C3|C4|C5|C6",
                  "materi_pokok": "topik/lingkup materi esensial singkat",
                  "dimensi_profil": ["1-2 dimensi dari daftar Dimensi Profil Lulusan"],
                  "kriteria_ketercapaian": "KKTP singkat atau string kosong",
                  "bagian_cp_terkait": "kutipan singkat bagian CP yang dituju TP ini"
                }
              ],
              "cakupan_cp": "ringkasan bagian CP yang tercakup TP, dan bagian yang belum tercakup jika ada",
              "catatan": "catatan untuk guru, mis. CP kurang jelas atau perlu verifikasi"
            }
            </skema_json>

            {$perintahJumlah}{$kktpAturan}.
            USER;

        return [$systemPrompt, $userPrompt];
    }

    /**
     * @param  array<string, mixed>  $hasil
     * @param  array<string, mixed>  $konteks
     * @return array{items: array<int, array<string, mixed>>, cakupan_cp: string, catatan: string}
     */
    private function normalisasiHasil(array $hasil, array $konteks): array
    {
        $sertakanKktp = (bool) ($konteks['sertakan_kktp'] ?? true);
        $elemenCp = trim((string) ($konteks['elemen_cp'] ?? ''));
        $prefixKode = (string) ($konteks['prefix_kode'] ?? 'TP');

        $rawItems = $hasil['items'] ?? ($hasil['data'] ?? (isset($hasil['tujuan']) ? [$hasil] : $hasil));
        if (! is_array($rawItems)) {
            $rawItems = [];
        }

        $items = [];
        foreach (array_values(array_filter($rawItems, 'is_array')) as $idx => $item) {
            $tujuanTeks = trim((string) ($item['tujuan'] ?? ($item['deskripsi'] ?? '')));
            if ($tujuanTeks === '') {
                continue;
            }

            $level = CapaianPembelajaran::normalisasiLevelKognitif((string) ($item['level_kognitif'] ?? ''))
                ?? CapaianPembelajaran::deteksiLevelKognitif($tujuanTeks);

            $bagianCp = trim((string) ($item['bagian_cp_terkait'] ?? ''));
            $elemenItem = trim((string) ($item['elemen_cp'] ?? $elemenCp));

            // Validasi ketertelusuran CP 046: setiap TP wajib dapat ditelusuri
            // ke bagian CP sumber. Tanpa ini, TP berisiko karangan AI yang
            // tidak terkait CP resmi — bertentangan dengan prinsip CP 046.
            $peringatan = TujuanLinter::periksa($tujuanTeks, $level);
            if ($bagianCp === '') {
                $peringatan[] = 'Tidak ada kutipan bagian CP yang dituju — TP ini tidak dapat ditelusuri ke CP 046. Lengkapi field "bagian_cp_terkait" atau regenerate TP ini.';
            }
            if ($elemenItem === '') {
                $peringatan[] = 'Elemen CP kosong — setiap TP harus dikaitkan dengan elemen CP resmi.';
            }

            $items[] = [
                'kode' => mb_substr(trim((string) ($item['kode'] ?? ($prefixKode.'.'.($idx + 1)))), 0, 20),
                'elemen_cp' => $elemenItem,
                'tujuan' => $tujuanTeks,
                'tp_sikap' => trim((string) ($item['tp_sikap'] ?? '')),
                'tp_keterampilan' => trim((string) ($item['tp_keterampilan'] ?? '')),
                'level_kognitif' => $level,
                'materi_pokok' => trim((string) ($item['materi_pokok'] ?? '')),
                'dimensi_profil' => TujuanPembelajaran::normalisasiDimensiList($item['dimensi_profil'] ?? ($item['dimensi'] ?? [])),
                'kriteria_ketercapaian' => $sertakanKktp ? trim((string) ($item['kriteria_ketercapaian'] ?? '')) : '',
                'bagian_cp_terkait' => $bagianCp,
                'peringatan' => array_values(array_unique($peringatan)),
            ];
        }

        // Validasi sebaran HOTS: minimal 30% TP berlevel C4+ sesuai standar
        // Kurikulum Merdeka. Tambahkan catatan jika tidak terpenuhi.
        $catatanAi = trim((string) ($hasil['catatan'] ?? ''));
        if ($items !== []) {
            $hotsCount = count(array_filter($items, fn (array $tp) => in_array($tp['level_kognitif'] ?? '', ['C4', 'C5', 'C6'], true)));
            $hotsPct = round($hotsCount / count($items) * 100, 1);
            if ($hotsPct < 30.0) {
                $catatanAi = ($catatanAi !== '' ? $catatanAi.' ' : '')
                    ."Sebaran HOTS (C4-C6) hanya {$hotsPct}% dari ".count($items)." TP. Standar Kurikulum Merdeka menyarankan minimal 30%. Pertimbangkan menaikkan level kognitif beberapa TP.";
            }
        }

        return [
            'items' => $items,
            'cakupan_cp' => trim((string) ($hasil['cakupan_cp'] ?? '')),
            'catatan' => $catatanAi,
        ];
    }

    /**
     * Jatah token keluaran habis (finishReason: MAX_TOKENS) saat menyusun TP seluruh
     * CP. CP dipecah per elemen (atau per paragraf) lalu setiap bagian diminta
     * terpisah; TP dari semua bagian digabung, kodenya dirapikan agar tetap unik.
     *
     * @param  array<string, mixed>  $konteks
     * @return array{items: array<int, array<string, mixed>>, cakupan_cp: string, catatan: string, terpotong: bool, pecah_elemen: int}
     */
    private function pecahPerElemen(User $user, string $apiKey, array $konteks, string $systemPrompt): array
    {
        $bagian = $this->bagiPerElemen((string) ($konteks['sumber_cp'] ?? ''));

        if (count($bagian) < 2) {
            throw new InvalidArgumentException(
                'AI kehabisan jatah token keluaran (finishReason: MAX_TOKENS) sehingga JSON terpotong dan TP belum bisa dibaca utuh. '
                .'Teks CP ini belum bisa dipecah otomatis; pilih satu Elemen CP (isi kolom Elemen CP) atau perpendek teks CP, lalu generate ulang.'
            );
        }

        // Batas panggilan per klik supaya tidak menjadi puluhan permintaan.
        $batas = 5;
        $diproses = array_slice($bagian, 0, $batas);
        $sisa = count($bagian) - count($diproses);

        $items = [];
        $cakupan = [];
        $gagal = [];
        $prefix = (string) ($konteks['prefix_kode'] ?? 'TP');
        $jumlahDiminta = (int) ($konteks['jumlah'] ?? 0);

        foreach ($diproses as $satu) {
            $perBagian = $konteks;
            $perBagian['sumber_cp'] = $satu['teks'];
            $perBagian['elemen_cp'] = $satu['label'];
            // Permintaan jumlah berlaku untuk seluruh CP; per elemen AI menyusun
            // seperlunya agar setiap bagian tetap tercakup.
            $perBagian['jumlah'] = 0;

            [$sys, $prompt] = $this->bangunPrompt($perBagian, $systemPrompt);

            try {
                $hasil = $this->gemini->kirimJson($apiKey, $prompt, 8192, $sys);
            } catch (\Throwable $err) {
                $this->catatFitur($user, 'generate_tp', $sys, $prompt, null, 'error');
                $gagal[] = $satu['label'];

                continue;
            }

            $this->catatFitur($user, 'generate_tp', $sys, $prompt, $hasil);

            $normal = $this->normalisasiHasil($hasil, $perBagian);
            $items = array_merge($items, $normal['items']);

            if ($normal['cakupan_cp'] !== '') {
                $cakupan[] = $normal['cakupan_cp'];
            }
        }

        if ($items === []) {
            throw new InvalidArgumentException(
                'AI kehabisan jatah token keluaran (finishReason: MAX_TOKENS) dan penyusunan per elemen CP juga gagal'
                .($gagal !== [] ? ' ('.implode(', ', array_slice($gagal, 0, 3)).')' : '')
                .'. Coba pilih satu Elemen CP atau perpendek teks CP, lalu generate ulang.'
            );
        }

        $catatan = 'AI kehabisan jatah token (finishReason: MAX_TOKENS), jadi TP disusun per elemen CP: '
            .count($items).' TP dari '.count($diproses).' elemen. Tinjau cakupan CP di bawah sebelum menyimpan.';

        if ($jumlahDiminta > 0) {
            $catatan .= ' Permintaan '.$jumlahDiminta.' TP diabaikan karena pemecahan per elemen memakai jumlah otomatis.';
        }

        if ($gagal !== []) {
            $catatan .= ' Elemen yang gagal disusun: '.implode(', ', array_slice($gagal, 0, 5)).'.';
        }

        if ($sisa > 0) {
            $belum = array_slice($bagian, $batas);
            $namaBelum = implode(', ', array_map(fn (array $b): string => $b['label'], array_slice($belum, 0, 3)));

            $catatan .= ' '.$sisa.' elemen belum diproses (batas '.$batas.' bagian per klik): '.$namaBelum
                .($sisa > 3 ? ', ...' : '').'. Generate ulang dengan teks CP yang sama akan memproses bagian yang sama lagi, '
                .'jadi pilih elemen tersebut pada Master CP (atau tempel hanya teks CP elemen itu) lalu generate ulang.';
        }

        return [
            'items' => $this->rapikanKode($items, $prefix),
            'cakupan_cp' => mb_substr(implode(' | ', $cakupan), 0, 1000),
            'catatan' => $catatan,
            'terpotong' => true,
            'pecah_elemen' => count($diproses),
        ];
    }

    /**
     * Pecah teks CP menjadi bagian kecil: baris master CP ("- [kode] Elemen X: ...")
     * menjadi satu bagian per elemen, sedangkan teks CP manual tanpa penanda elemen
     * dipecah per paragraf.
     *
     * @return array<int, array{label: string, teks: string}>
     */
    private function bagiPerElemen(string $teks): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return [];
        }

        $bagian = [];
        $sedang = null;

        foreach (preg_split('/\r\n|\r|\n/', $teks) ?: [] as $baris) {
            $baris = rtrim($baris);
            $bersih = ltrim($baris);

            if (str_starts_with($bersih, '- ')) {
                if ($sedang !== null) {
                    $bagian[] = $sedang;
                }

                $judul = trim((string) preg_replace('/^-\s*/', '', $bersih));
                $sedang = ['label' => mb_substr($judul, 0, 80), 'teks' => $baris];

                continue;
            }

            if ($sedang === null) {
                $sedang = ['label' => 'CP', 'teks' => ''];
            }

            $sedang['teks'] .= ($sedang['teks'] === '' ? '' : "\n").$baris;
        }

        if ($sedang !== null) {
            $bagian[] = $sedang;
        }

        $bagian = array_values(array_filter($bagian, fn (array $b): bool => mb_strlen(trim($b['teks'])) >= 40));

        if (count($bagian) >= 2) {
            return $bagian;
        }

        // Tanpa penanda elemen: pecah per paragraf agar tiap panggilan tetap kecil.
        $paragraf = array_values(array_filter(
            array_map('trim', preg_split('/\n\s*\n/', $teks) ?: []),
            fn (string $p): bool => mb_strlen($p) >= 40
        ));

        if (count($paragraf) < 2) {
            return $bagian;
        }

        return array_map(
            fn (string $p, int $i): array => ['label' => 'Bagian '.($i + 1), 'teks' => $p],
            $paragraf,
            array_keys($paragraf)
        );
    }

    /**
     * Kode TP dari beberapa panggilan bisa sama (setiap bagian mulai dari nomor 1);
     * kode yang kosong atau ganda dinomori ulang agar unik dalam satu simpanan.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    private function rapikanKode(array $items, string $prefix): array
    {
        $prefix = trim($prefix) !== '' ? trim($prefix) : 'TP';
        $dipakai = [];
        $hasil = [];

        foreach (array_values($items) as $urut => $item) {
            $kode = mb_substr(trim((string) ($item['kode'] ?? '')), 0, 20);

            if ($kode === '' || isset($dipakai[mb_strtoupper($kode)])) {
                $nomor = $urut + 1;
                $kode = mb_substr($prefix.'.'.$nomor, 0, 20);

                while (isset($dipakai[mb_strtoupper($kode)])) {
                    $nomor++;
                    $kode = mb_substr($prefix.'.'.$nomor, 0, 20);
                }
            }

            $dipakai[mb_strtoupper($kode)] = true;
            $item['kode'] = $kode;
            $hasil[] = $item;
        }

        return $hasil;
    }

    private function catatFitur(?User $user, string $fitur, string $system, string $userPrompt, ?array $response, string $status = 'success'): void
    {
        try {
            $usage = $this->gemini->lastUsage;

            AiGenerationLog::create([
                'user_id' => $user?->id,
                'fitur' => $fitur,
                'system_instruction' => $system,
                'prompt' => $userPrompt,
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
