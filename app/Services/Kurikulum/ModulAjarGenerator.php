<?php

namespace App\Services\Kurikulum;

use App\Models\AiGenerationLog;
use App\Models\Kurikulum\DimensiProfil;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarKegiatan;
use App\Models\Kurikulum\ModulAjarPertemuan;
use App\Models\Kurikulum\Referensi;
use App\Models\School;
use App\Models\User;
use App\Services\AiKeyResolver;
use App\Services\GeminiClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Orkestrator pembuatan konten Modul Ajar dengan GeminiClient,
 * pencatatan AiGenerationLog, dan validasi ketat di server.
 */
class ModulAjarGenerator
{
    public function __construct(
        private GeminiClient $gemini,
        private AiKeyResolver $keys,
        private ModulAjarPromptBuilder $prompt,
        private AlokasiWaktuService $alokasi,
        private SintaksPlanner $sintaks,
        private ModulAjarLinter $linter,
        private DimensiProfilMatcher $dimensiMatcher,
    ) {}

    /**
     * Tahap 6.0: AI memecah TP menjadi unit materi lalu server menghitung JP & mengemas pertemuan.
     *
     * @return array{total_acuan: int, total_ai: float, selisih_ai: float, peringatan: list<string>}
     */
    public function generateUnitMateri(ModulAjar $modul, User $user): array
    {
        [$system, $userPrompt] = $this->prompt->unitMateri($modul);

        $out = $this->panggilDanValidasi($user, 'modul_unit_materi', $system, $userPrompt, 3072, [
            'unit' => 'required|array|min:1',
            'unit.*.tp_id' => 'nullable|integer',
            'unit.*.uraian' => 'required|string',
            'unit.*.jenis' => 'required|string',
            'unit.*.kompleksitas' => 'required|numeric|min:1|max:5',
            'unit.*.estimasi_jp' => 'required|numeric|min:0.5',
        ]);

        $tpValid = $modul->modulTp()->pluck('tujuan_pembelajaran_id')->all();
        $fallbackTpId = $tpValid[0] ?? null;

        DB::transaction(function () use ($modul, $out, $tpValid, $fallbackTpId) {
            $modul->unitMateri()->where('dikunci_guru', false)->delete();

            foreach ($out['unit'] as $idx => $u) {
                $tpId = in_array((int) ($u['tp_id'] ?? 0), $tpValid, true) ? (int) $u['tp_id'] : $fallbackTpId;
                if (! $tpId) {
                    continue;
                }

                $jenis = strtolower(trim((string) ($u['jenis'] ?? 'konsep')));
                if (! in_array($jenis, ['konsep', 'keterampilan', 'praktik', 'proyek'], true)) {
                    $jenis = 'konsep';
                }

                $modul->unitMateri()->create([
                    'tujuan_pembelajaran_id' => $tpId,
                    'urutan' => $idx + 1,
                    'uraian' => $u['uraian'],
                    'jenis' => $jenis,
                    'kompleksitas' => max(1, min(5, (int) round((float) $u['kompleksitas']))),
                    'estimasi_jp_ai' => (float) $u['estimasi_jp'],
                    'dikunci_guru' => false,
                ]);
            }
        });

        $ringkasan = $this->alokasi->hitungJpUnit($modul);
        $maksJp = (int) (School::first()?->maks_jp_per_pertemuan ?? 5);
        $this->alokasi->kemasKePertemuan($modul, $maksJp);

        return $ringkasan;
    }

    /**
     * Tahap 6.0b: Rekomendasi model pembelajaran utama & alternatif.
     *
     * @return array{utama: array{kode: string, alasan: string}, alternatif: array{kode: string, alasan: string}}
     */
    public function rekomendasiModel(ModulAjar $modul, User $user): array
    {
        $models = ModelPembelajaran::where('diverifikasi', true)->get();
        [$system, $userPrompt] = $this->prompt->rekomendasiModel($modul, $models);

        return $this->panggilDanValidasi($user, 'modul_rekomendasi_model', $system, $userPrompt, 1024, [
            'utama.kode' => 'required|string',
            'utama.alasan' => 'required|string',
            'alternatif.kode' => 'required|string',
            'alternatif.alasan' => 'required|string',
        ]);
    }

    /**
     * Tahap 6.1: Bagian B (Identifikasi).
     */
    public function generateIdentifikasi(ModulAjar $modul, User $user): void
    {
        [$system, $userPrompt] = $this->prompt->identifikasi($modul);

        $out = $this->panggilDanValidasi($user, 'modul_identifikasi', $system, $userPrompt, 2048, [
            'karakteristik' => 'nullable|array',
            'dimensi' => 'nullable|array',
        ]);

        $kar = is_array($out['karakteristik'] ?? null) ? $out['karakteristik'] : [];
        $normalized = [
            'karakteristik' => [
                'pengetahuan_awal' => (string) ($kar['pengetahuan_awal'] ?? 'Murid memiliki pengetahuan awal terkait '.$modul->judul.'.'),
                'karakteristik_murid' => (string) ($kar['karakteristik_murid'] ?? 'Murid memiliki gaya belajar beragam dan perlu pendampingan kontekstual.'),
                'tingkat_kesulitan' => (string) ($kar['tingkat_kesulitan'] ?? 'Sedang.'),
                'struktur_materi' => (string) ($kar['struktur_materi'] ?? 'Disusun bertahap dari konsep dasar menuju penerapan.'),
            ],
            'dimensi' => $this->saringDimensi($modul, is_array($out['dimensi'] ?? null) ? $out['dimensi'] : []),
        ];

        $bagian = (array) ($modul->bagian ?? []);
        $bagian['identifikasi'] = $normalized;
        $modul->update(['bagian' => $bagian]);
    }

    /**
     * Tahap 6.2: Bagian C (Desain Pembelajaran).
     */
    public function generateDesain(ModulAjar $modul, User $user): void
    {
        $modul->load(['modelPembelajaran', 'pertemuan', 'modulTp.tujuanPembelajaran']);
        $sekolah = School::first();
        [$system, $userPrompt] = $this->prompt->desain($modul);

        $out = $this->panggilDanValidasi($user, 'modul_desain', $system, $userPrompt, 4096, [
            'topik_per_pertemuan' => 'nullable|array',
            'alasan_pemilihan_model' => 'nullable|string',
        ]);

        $lingRaw = $out['lingkungan'] ?? ($out['lingkungan_pembelajaran'] ?? []);
        if (is_string($lingRaw)) {
            $ling = ['fisik' => $lingRaw, 'virtual' => 'Platform belajar sekolah', 'budaya' => 'Kolaboratif dan reflektif'];
        } else {
            $lingArr = is_array($lingRaw) ? $lingRaw : [];
            $ling = [
                'fisik' => (string) ($lingArr['fisik'] ?? ($sekolah?->lingkungan_belajar ?: 'Ruang kelas dan lingkungan sekitar sekolah.')),
                'virtual' => (string) ($lingArr['virtual'] ?? 'Media digital dan perangkat pembelajaran.'),
                'budaya' => (string) ($lingArr['budaya'] ?? 'Budaya belajar kolaboratif, kritis, dan saling menghargai.'),
            ];
        }

        $out['lingkungan'] = $ling;
        $out['alasan_pemilihan_model'] = (string) ($out['alasan_pemilihan_model'] ?? 'Model '.$modul->modelPembelajaran?->nama.' dipilih karena sesuai dengan capaian kompetensi pada modul ini.');
        $out['topik_per_pertemuan'] = is_array($out['topik_per_pertemuan'] ?? null) ? $out['topik_per_pertemuan'] : [];

        DB::transaction(function () use ($modul, $out) {
            foreach ($out['topik_per_pertemuan'] as $topik) {
                if (! is_array($topik)) {
                    continue;
                }
                $modul->pertemuan()
                    ->where('nomor', (int) ($topik['nomor'] ?? 0))
                    ->update([
                        'judul' => (string) ($topik['judul'] ?? 'Pertemuan'),
                        'catatan_antar_pertemuan' => $topik['catatan_antar_pertemuan'] ?? null,
                    ]);
            }

            $bagian = (array) ($modul->bagian ?? []);
            $bagian['desain'] = $out;
            $modul->update(['bagian' => $bagian]);
        });
    }

    /**
     * Tahap 6.3: Bagian D (Pengalaman Belajar per pertemuan), menit & tahap dikunci server.
     */
    public function generatePengalamanSemuaPertemuan(ModulAjar $modul, User $user): void
    {
        $modul->load(['pertemuan', 'modelPembelajaran']);
        if ($modul->pertemuan->isEmpty()) {
            $maksJp = (int) (School::first()?->maks_jp_per_pertemuan ?? 5);
            $this->alokasi->kemasKePertemuan($modul, $maksJp);
            $modul->load('pertemuan');
        }

        $pembagianTahap = $this->sintaks->bagiTahapKePertemuan($modul->pertemuan, $modul->modelPembelajaran);

        foreach ($modul->pertemuan as $pertemuan) {
            $tahapPertemuan = $pembagianTahap[$pertemuan->id] ?? [];
            $slot = $this->sintaks->susunAnggaranMenit($pertemuan->jp, (int) ($modul->menit_per_jp ?: 45), $tahapPertemuan);
            $this->generatePengalamanPertemuan($modul, $pertemuan, $slot, $user);
        }
    }

    /**
     * @param  array<int, array{urutan: int, jenis: string, tahap: ?string, pengalaman: ?string, tambah_refleksi: bool, menit: int}>  $slot
     */
    public function generatePengalamanPertemuan(ModulAjar $modul, ModulAjarPertemuan $pertemuan, array $slot, User $user): void
    {
        [$system, $userPrompt] = $this->prompt->pengalaman($modul, $pertemuan, $slot);

        $out = $this->panggilDanValidasi($user, 'modul_pengalaman', $system, $userPrompt, 8192, [
            'kegiatan' => 'required|array|min:1',
            'kegiatan.*.isi' => 'required|array',
        ]);

        $aiItems = collect($out['kegiatan']);

        DB::transaction(function () use ($pertemuan, $slot, $aiItems) {
            $pertemuan->kegiatan()->delete();

            foreach ($slot as $idx => $s) {
                $cocok = $aiItems->firstWhere('urutan', $s['urutan']) ?? $aiItems->get($idx, []);
                $isi = is_array($cocok['isi'] ?? null) ? $cocok['isi'] : [];

                $pertemuan->kegiatan()->create([
                    'urutan' => $s['urutan'],
                    'jenis' => $s['jenis'],
                    'tahap' => $s['tahap'],
                    'pengalaman' => $s['pengalaman'],
                    'menit' => $s['menit'],
                    'isi' => $isi,
                    'disetujui' => false,
                    'usang' => false,
                ]);
            }
        });
    }

    /**
     * Tahap 6.4: Asesmen non-soal (diagnostik + rubrik skala 1-4).
     */
    public function generateAsesmenNonSoal(ModulAjar $modul, User $user): void
    {
        $modul->load(['modulTp.tujuanPembelajaran', 'pertemuan.kegiatan']);
        [$system, $userPrompt] = $this->prompt->asesmenNonSoal($modul);

        $out = $this->panggilDanValidasi($user, 'modul_asesmen', $system, $userPrompt, 4096, [
            'diagnostik' => 'nullable|array',
            'rubrik' => 'nullable|array',
        ]);

        $diagnostik = is_array($out['diagnostik'] ?? null) && $out['diagnostik'] !== []
            ? $out['diagnostik']
            : [['pertanyaan' => 'Apa yang kalian ketahui tentang '.$modul->judul.'?', 'kunci' => 'Jawaban terbuka sesuai pengalaman murid.']];

        $rubrikRaw = is_array($out['rubrik'] ?? null) ? $out['rubrik'] : [];
        $rubrik = [
            'sikap' => $rubrikRaw['sikap'] ?? [['aspek' => 'Kerja Sama', 'skor1' => 'Pasif', 'skor2' => 'Perlu arahan', 'skor3' => 'Aktif', 'skor4' => 'Sangat aktif & membantu']],
            'pengetahuan' => $rubrikRaw['pengetahuan'] ?? [['aspek' => 'Pemahaman Konsep', 'skor1' => 'Belum paham', 'skor2' => 'Paham sebagian', 'skor3' => 'Paham baik', 'skor4' => 'Sangat mendalam']],
            'keterampilan' => $rubrikRaw['keterampilan'] ?? [['aspek' => 'Penyajian Hasil', 'skor1' => 'Belum selesai', 'skor2' => 'Kurang runtut', 'skor3' => 'Runtut & jelas', 'skor4' => 'Sangat sistematis']],
        ];

        DB::transaction(function () use ($modul, $diagnostik, $rubrik) {
            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'diagnostik'],
                ['judul' => 'Lampiran 1.a Asesmen Awal Lisan', 'isi' => $diagnostik]
            );
            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'rubrik'],
                ['judul' => 'Lampiran 1.b Rubrik Penilaian Skala 1–4', 'isi' => $rubrik]
            );
        });
    }

    /**
     * Tahap 6.5: Materi ajar, LKPD, media, refleksi, glosarium.
     *
     * Dipecah menjadi empat panggilan terpisah supaya tiap jawaban tidak kena
     * batas token keluaran (MAX_TOKENS). Setiap bagian disimpan sendiri.
     *
     * Satu bagian yang gagal tidak menghentikan bagian lain. Bagian yang gagal
     * dikumpulkan lalu dilaporkan di akhir.
     *
     * @return array{berhasil: list<string>, gagal: array<string, string>}
     */
    public function generateLampiranPelengkap(ModulAjar $modul, User $user): array
    {
        $modul->load(['subject', 'modulTp.tujuanPembelajaran', 'pertemuan.kegiatan', 'modelPembelajaran']);

        $tugas = [
            'Materi Ajar' => fn () => $this->generateMateriAjar($modul, $user),
            'LKPD' => fn () => $this->generateLkpd($modul, $user),
            'Media Pembelajaran' => fn () => $this->generateMedia($modul, $user),
            'Refleksi & Glosarium' => fn () => $this->generateRefleksiGlosarium($modul, $user),
        ];

        $berhasil = [];
        $gagal = [];

        foreach ($tugas as $nama => $jalankan) {
            try {
                $jalankan();
                $berhasil[] = $nama;
            } catch (\Throwable $e) {
                report($e);
                $gagal[$nama] = $this->pesanGagalLampiran($e);
            }
        }

        return ['berhasil' => $berhasil, 'gagal' => $gagal];
    }

    /**
     * Pesan kegagalan yang bisa dibaca guru, bukan pesan teknis penyedia AI.
     */
    private function pesanGagalLampiran(\Throwable $e): string
    {
        if ($e instanceof ValidationException) {
            return 'Jawaban AI tidak sesuai format yang diminta. Coba lagi.';
        }

        $pesan = trim($e->getMessage());

        if ($pesan === '') {
            return 'Bagian ini gagal dibuat. Coba lagi.';
        }

        return str($pesan)->limit(160)->toString();
    }

    private function generateMateriAjar(ModulAjar $modul, User $user): void
    {
        [$system, $userPrompt] = $this->prompt->materiAjar($modul);

        $out = $this->panggilDanValidasi($user, 'modul_lampiran_materi', $system, $userPrompt, 4096, [
            'bagian' => 'required|array|min:1',
        ]);

        $materiAjar = ['bagian' => is_array($out['bagian']) && $out['bagian'] !== []
            ? $out['bagian']
            : [['judul' => $modul->judul, 'paragraf' => [$modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' ')]]]];

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'materi'],
            ['judul' => 'Lampiran 2 Materi Ajar', 'isi' => $materiAjar]
        );
    }

    private function generateLkpd(ModulAjar $modul, User $user): void
    {
        [$system, $userPrompt] = $this->prompt->lkpd($modul);

        $out = $this->panggilDanValidasi($user, 'modul_lampiran_lkpd', $system, $userPrompt, 4096, [
            'lkpd' => 'required|array|min:1',
        ]);

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'lkpd'],
            ['judul' => 'Lampiran 3 Lembar Kerja Peserta Didik (LKPD)', 'isi' => $out['lkpd']]
        );
    }

    private function generateMedia(ModulAjar $modul, User $user): void
    {
        [$system, $userPrompt] = $this->prompt->media($modul);

        $out = $this->panggilDanValidasi($user, 'modul_lampiran_media', $system, $userPrompt, 2048, [
            'media' => 'required|array|min:1',
        ]);

        $modul->lampiran()->updateOrCreate(
            ['jenis' => 'media'],
            ['judul' => 'Lampiran 5 Media Pembelajaran', 'isi' => $out['media']]
        );
    }

    private function generateRefleksiGlosarium(ModulAjar $modul, User $user): void
    {
        [$system, $userPrompt] = $this->prompt->refleksiGlosarium($modul);

        $out = $this->panggilDanValidasi($user, 'modul_lampiran_refleksi', $system, $userPrompt, 2048, [
            'refleksi.guru' => 'required|array|min:5',
            'refleksi.murid' => 'required|array|min:5',
            'glosarium' => 'nullable|array',
        ]);

        $bagian = (array) ($modul->bagian ?? []);
        $bagian['refleksi'] = [
            'guru' => array_values((array) $out['refleksi']['guru']),
            'murid' => array_values((array) $out['refleksi']['murid']),
        ];
        // Jangan hapus glosarium lama bila AI tidak mengirim glosarium baru.
        $glosarium = (array) ($out['glosarium'] ?? []);
        if ($glosarium !== []) {
            $bagian['glosarium'] = $glosarium;
        }

        $modul->update(['bagian' => $bagian]);
    }

    /**
     * Generate ulang konten AI untuk SATU langkah kegiatan tertentu (awal/inti/selingan/penutup).
     *
     * @return array<string, mixed>
     */
    public function generateSatuKegiatan(ModulAjarKegiatan $kegiatan, User $user): array
    {
        $pertemuan = $kegiatan->pertemuan()->with('modulAjar.modulTp.tujuanPembelajaran', 'modulAjar.modelPembelajaran')->firstOrFail();
        $modul = $pertemuan->modulAjar;
        $sekolah = School::first();

        $tpText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' | ');
        $skema = match ($kegiatan->jenis) {
            'inti' => '{"aktivitas_guru":["..."],"aktivitas_murid":["..."],"pertanyaan_pemandu":"...","produk":"...","strategi_diferensiasi":"...","prinsip":["meaningful"]}',
            'selingan' => '{"nama":"...","deskripsi":"...","prinsip":["joyful"]}',
            default => '{"butir":["..."],"pertanyaan_pemantik":"...","prinsip":["mindful"]}',
        };

        $system = ModulAjarPromptBuilder::SYSTEM_KURIKULUM;
        $standar = $this->prompt->standar($modul);
        $konteks = $this->prompt->konteksTeks($modul);
        $prompt = <<<PROMPT
Susun isi kegiatan pembelajaran untuk 1 tahap berikut:
Mapel: {$modul->subject?->name} | Topik: {$modul->judul} | Model: {$modul->modelPembelajaran?->nama}
Pertemuan {$pertemuan->nomor}: {$pertemuan->judul} | Jenis: {$kegiatan->jenis} | Tahap: {$kegiatan->tahap} | Alokasi: {$kegiatan->menit} menit
TP: {$tpText}
{$standar}
Konteks dari guru: {$konteks}
Potensi lokal: {$sekolah?->potensi_lokal}
Keluaran JSON WAJIB persis skema: {$skema}
PROMPT;

        $json = $this->panggilDanValidasi($user, 'modul_kegiatan_tunggal', $system, $prompt, 2048, []);
        $isi = is_array($json['isi'] ?? null) ? $json['isi'] : $json;

        $kegiatan->update([
            'isi' => $isi,
            'usang' => false,
        ]);

        return $isi;
    }

    /**
     * Fallback / Generator RPM Instan tanpa AI (mengadopsi pola generateTemplate CI4):
     * membangun Identifikasi, Desain, Pengalaman Belajar (sesuai sintaks & menit server),
     * Rubrik 4 level, Materi, LKPD, Media, Refleksi, dan Glosarium secara otomatis.
     */
    public function generateDariTemplate(ModulAjar $modul): void
    {
        $modul->load(['subject', 'template', 'modelPembelajaran', 'modulTp.tujuanPembelajaran', 'pertemuan']);
        $sekolah = School::first();

        DB::transaction(function () use ($modul, $sekolah) {
            if ($modul->unitMateri()->count() === 0) {
                foreach ($modul->modulTp as $idx => $item) {
                    $tp = $item->tujuanPembelajaran;
                    $modul->unitMateri()->create([
                        'tujuan_pembelajaran_id' => $item->tujuan_pembelajaran_id,
                        'urutan' => $idx + 1,
                        'uraian' => $tp?->materi_esensial ?: ($tp?->materi_pokok ?: ($tp?->deskripsi ?? $modul->judul)),
                        'jenis' => 'konsep',
                        'kompleksitas' => 3,
                        'estimasi_jp_ai' => (float) ($item->jp_atp ?: 2),
                        'dikunci_guru' => false,
                    ]);
                }
                $this->alokasi->hitungJpUnit($modul);
                $maksJp = (int) ($sekolah?->maks_jp_per_pertemuan ?? 5);
                $this->alokasi->kemasKePertemuan($modul, $maksJp);
                $modul->load('pertemuan');
            }

            $tpRingkas = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode('; ');
            $bagian = (array) ($modul->bagian ?? []);

            $bagian['identifikasi'] = [
                'karakteristik' => [
                    'pengetahuan_awal' => 'Murid telah mempelajari konsep dasar pada tujuan pembelajaran sebelumnya sebagai prasyarat topik '.$modul->judul.'.',
                    'karakteristik_murid' => 'Murid memiliki gaya belajar beragam (visual, auditori, kinestetik) dan memerlukan aktivitas kontekstual yang bermakna.',
                    'tingkat_kesulitan' => 'Sedang; materi dibangun bertahap dari pemahaman konsep dasar menuju penerapan kontekstual.',
                    'struktur_materi' => 'Disusun mengikuti tahapan model '.($modul->modelPembelajaran?->nama ?? 'pembelajaran aktif').'.',
                ],
                // Ikuti kerangka profil template; jangan paksakan dimensi Profil Lulusan
                // pada template yang memakai kerangka lain (mis. P5).
                'dimensi' => DimensiProfil::where('kerangka', $modul->template?->kerangka_profil ?: 'profil_lulusan')
                    ->take(3)
                    ->get(['nama', 'deskripsi'])
                    ->map(fn ($d) => [
                        'dimensi' => $d->nama,
                        'indikator_pemilihan' => 'Tampak pada aktivitas pembelajaran '.$modul->judul.'.',
                        'alasan' => $d->deskripsi,
                    ])
                    ->values()
                    ->all(),
            ];

            $bagian['desain'] = [
                'topik_per_pertemuan' => $modul->pertemuan->map(fn ($p) => [
                    'nomor' => $p->nomor,
                    'judul' => $p->judul,
                    'catatan_antar_pertemuan' => '',
                ])->values()->all(),
                'lintas_disiplin' => [
                    ['mapel' => 'Bahasa Indonesia', 'keterkaitan' => 'Menyusun laporan, argumen, dan presentasi hasil belajar secara sistematis.'],
                    ['mapel' => 'Informatika', 'keterkaitan' => 'Pemanfaatan perangkat digital untuk pencarian sumber dan dokumentasi.'],
                ],
                'alasan_pemilihan_model' => 'Model '.($modul->modelPembelajaran?->nama ?? '').' dipilih karena selaras dengan capaian kompetensi pada TP: '.$tpRingkas,
                'kemitraan' => [
                    ['mitra' => 'Orang tua / warga sekolah', 'peran' => 'Mendukung pengamatan kontekstual di lingkungan sekitar murid.'],
                ],
                'lingkungan' => [
                    'fisik' => $sekolah?->lingkungan_belajar ?: 'Ruang kelas yang kondusif dan lingkungan sekitar sekolah.',
                    'virtual' => 'Platform pembelajaran sekolah / media digital pendukung.',
                    'budaya' => 'Budaya belajar kolaboratif, saling menghargai, dan berpikir reflektif.',
                ],
                'pemanfaatan_digital' => ['Presentasi digital / tayangan pemantik', 'Dokumentasi dan pengisian LKPD'],
                'integrasi_potensi_lokal' => [
                    'fenomena_contoh' => [$sekolah?->potensi_lokal ?: 'Konteks kehidupan sehari-hari di sekitar sekolah'],
                    'potensi_sosial' => 'Gotong royong dan diskusi terbuka di kelas.',
                    'potensi_kelembagaan' => 'Lingkungan sekolah dan masyarakat sekitar.',
                    'konteks_nasional' => 'Mengaitkan temuan lokal dengan isu nasional yang relevan.',
                ],
            ];

            $bagian['refleksi'] = [
                'guru' => [
                    'Apakah seluruh tujuan pembelajaran tercapai sesuai rencana?',
                    'Bagian sintaks mana yang paling efektif melibatkan murid?',
                    'Kendala apa yang muncul selama kegiatan berlangsung?',
                    'Bagaimana efektivitas diferensiasi untuk kelompok mahir dan pendampingan?',
                    'Perbaikan apa yang diperlukan pada pertemuan berikutnya?',
                ],
                'murid' => [
                    'Hal baru apa yang paling bermakna kalian pelajari hari ini?',
                    'Bagian kegiatan mana yang paling menyenangkan?',
                    'Kesulitan apa yang kalian hadapi dan bagaimana mengatasinya?',
                    'Bagaimana kontribusi kalian dalam kerja kelompok?',
                    'Apa yang ingin kalian pelajari lebih lanjut?',
                ],
            ];

            $bagian['glosarium'] = $modul->modulTp->map(fn ($m) => [
                'istilah' => $m->tujuanPembelajaran?->materi_pokok ?: ($m->tujuanPembelajaran?->kode ?? 'Konsep Kunci'),
                'definisi' => $m->tujuanPembelajaran?->deskripsi ?? '-',
            ])->values()->all();

            $modul->update(['bagian' => $bagian]);

            $pembagianTahap = $this->sintaks->bagiTahapKePertemuan($modul->pertemuan, $modul->modelPembelajaran);
            $lkpdData = [];
            foreach ($modul->pertemuan as $p) {
                $tahapPertemuan = $pembagianTahap[$p->id] ?? [];
                $slot = $this->sintaks->susunAnggaranMenit($p->jp, (int) ($modul->menit_per_jp ?: 45), $tahapPertemuan);
                $p->kegiatan()->delete();

                $tugasTahap = [];
                foreach ($slot as $s) {
                    $isi = match ($s['jenis']) {
                        'awal' => [
                            'butir' => ['Salam pembuka dan doa bersama.', 'Apersepsi dan penyampaian tujuan pembelajaran.'],
                            'pertanyaan_pemantik' => 'Apa pengalaman kalian yang berkaitan dengan topik '.$modul->judul.'?',
                            'prinsip' => ['mindful'],
                        ],
                        'selingan' => [
                            'nama' => 'Ice Breaking Singkat',
                            'deskripsi' => 'Permainan fokus 5 menit untuk menyegarkan suasana belajar.',
                            'prinsip' => ['joyful'],
                        ],
                        'penutup' => [
                            'butir' => ['Menyimpulkan pembelajaran bersama.', 'Refleksi berkesadaran dan doa penutup.'],
                            'prinsip' => ['mindful'],
                        ],
                        default => [
                            'aktivitas_guru' => ['Memfasilitasi murid pada tahap '.$s['tahap'].'.', 'Memberikan umpan balik terarah.'],
                            'aktivitas_murid' => ['Melaksanakan aktivitas '.$s['tahap'].' secara kolaboratif.', 'Mencatat hasil pada LKPD.'],
                            'pertanyaan_pemandu' => 'Bagaimana temuan kalian pada tahap '.$s['tahap'].' menjawab tujuan pembelajaran?',
                            'produk' => 'Catatan/hasil kerja tahap '.$s['tahap'],
                            'strategi_diferensiasi' => 'Kelompok mahir memperdalam analisis; kelompok lain mendapat bimbingan terstruktur.',
                            'aktivitas_refleksi' => $s['tambah_refleksi'] ? 'Murid menuliskan pemahaman inti dan penerapannya.' : null,
                            'prinsip' => ['meaningful'],
                        ],
                    };

                    if ($s['jenis'] === 'inti') {
                        $tugasTahap[] = [
                            'tahap' => $s['tahap'],
                            'instruksi' => 'Diskusikan dan selesaikan aktivitas pada tahap '.$s['tahap'].'.',
                            'produk' => $isi['produk'],
                        ];
                    }

                    $p->kegiatan()->create([
                        'urutan' => $s['urutan'],
                        'jenis' => $s['jenis'],
                        'tahap' => $s['tahap'],
                        'pengalaman' => $s['pengalaman'],
                        'menit' => $s['menit'],
                        'isi' => $isi,
                        'disetujui' => false,
                        'usang' => false,
                    ]);
                }

                $lkpdData[] = [
                    'pertemuan' => $p->nomor,
                    'judul' => $p->judul,
                    'tujuan' => $tpRingkas,
                    'petunjuk' => ['Bacalah materi ajar secara saksama.', 'Kerjakan setiap tahap secara kolaboratif dalam kelompok.'],
                    'tugas_tahap' => $tugasTahap,
                ];
            }

            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'diagnostik'],
                [
                    'judul' => 'Lampiran 1.a Asesmen Awal Lisan',
                    'isi' => [
                        ['pertanyaan' => 'Apa yang sudah kalian ketahui tentang '.$modul->judul.'?', 'kunci' => 'Jawaban terbuka sesuai pengalaman awal murid.'],
                        ['pertanyaan' => 'Mengapa topik '.$modul->judul.' penting dipelajari?', 'kunci' => 'Murid mengaitkan topik dengan kehidupan sehari-hari.'],
                    ],
                ]
            );

            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'rubrik'],
                [
                    'judul' => 'Lampiran 1.b Rubrik Penilaian Skala 1–4',
                    'isi' => [
                        'sikap' => [['aspek' => 'Kerja Sama', 'skor1' => 'Tidak berkontribusi', 'skor2' => 'Berkontribusi bila diminta', 'skor3' => 'Aktif berkontribusi', 'skor4' => 'Aktif dan membantu teman']],
                        'pengetahuan' => [['aspek' => 'Penguasaan Konsep', 'skor1' => 'Belum memahami', 'skor2' => 'Memahami sebagian kecil', 'skor3' => 'Memahami sebagian besar', 'skor4' => 'Memahami menyeluruh dan tepat']],
                        'keterampilan' => [['aspek' => 'Presentasi & Produk', 'skor1' => 'Belum selesai', 'skor2' => 'Selesai dengan bimbingan', 'skor3' => 'Selesai rapi dan jelas', 'skor4' => 'Sangat sistematis dan komunikatif']],
                    ],
                ]
            );

            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'materi'],
                [
                    'judul' => 'Lampiran 2 Materi Ajar',
                    'isi' => [
                        'bagian' => $modul->modulTp->map(fn ($m) => [
                            'judul' => $m->tujuanPembelajaran?->materi_pokok ?: ($m->tujuanPembelajaran?->kode ?? 'Materi Inti'),
                            'paragraf' => [$m->tujuanPembelajaran?->materi_esensial ?: ($m->tujuanPembelajaran?->deskripsi ?? $modul->judul)],
                        ])->values()->all(),
                    ],
                ]
            );

            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'lkpd'],
                ['judul' => 'Lampiran 3 Lembar Kerja Peserta Didik (LKPD)', 'isi' => $lkpdData]
            );

            $modul->lampiran()->updateOrCreate(
                ['jenis' => 'media'],
                [
                    'judul' => 'Lampiran 5 Media Pembelajaran',
                    'isi' => [
                        ['jenis' => 'digital', 'nama' => 'Slide / Tayangan Pemantik', 'fungsi' => 'Menampilkan konteks masalah di awal pembelajaran', 'tahap_kegiatan' => 'Kegiatan Awal'],
                        ['jenis' => 'nondigital', 'nama' => 'LKPD Cetak & Papan Tulis', 'fungsi' => 'Panduan aktivitas kelompok dan pencatatan hasil', 'tahap_kegiatan' => 'Kegiatan Inti'],
                    ],
                ]
            );

            $modul->update(['status' => 'review']);
        });
    }

    /**
     * Pemeriksaan konsistensi silang sebelum finalisasi (Bagian III §8).
     *
     * @return list<string>
     */
    public function validasiKonsistensi(ModulAjar $modul): array
    {
        $modul->load(['modulTp.tujuanPembelajaran', 'pertemuan.kegiatan', 'lampiran', 'modelPembelajaran']);
        $masalah = [];

        if ($modul->modulTp->isEmpty()) {
            $masalah[] = 'Belum ada Tujuan Pembelajaran (TP) yang dipilih.';
        }

        // TP yang terlampir bisa berubah status setelah modul dibuat: admin
        // mungkin menonaktifkan atau menulis ulang TP, sehingga modul final
        // merujuk TP yang sudah tidak sah. Tanpa cek ini, finalisasi modul
        // mengunci referensi ke TP yang sudah tidak berlaku.
        foreach ($modul->modulTp as $modulTp) {
            $tp = $modulTp->tujuanPembelajaran;
            if (! $tp) {
                $masalah[] = 'TP #' . $modulTp->tujuan_pembelajaran_id . ' tidak ditemukan (mungkin telah dihapus). Lepaskan TP ini dari modul atau pulihkan.';
            } elseif (! $tp->is_active || ($tp->status ?? 'approved') !== 'approved') {
                $masalah[] = 'TP ' . ($tp->kode ?? '#' . $tp->id) . ' tidak lagi aktif/approved (status: '
                    . ($tp->status ?? '-') . ', aktif: ' . ($tp->is_active ? 'ya' : 'tidak')
                    . '). Ganti dengan TP yang valid sebelum finalisasi.';
            }
        }

        if ($modul->pertemuan->isEmpty()) {
            $masalah[] = 'Rencana pertemuan belum disusun.';
        }

        foreach ($modul->pertemuan as $p) {
            array_push($masalah, ...$this->sintaks->validasiPertemuan($p, (int) ($modul->menit_per_jp ?: 45)));
            if ($p->kegiatan->where('usang', true)->isNotEmpty()) {
                $masalah[] = "Pertemuan {$p->nomor} masih memiliki kegiatan berstatus usang setelah perubahan model.";
            }
        }

        $referensiTerverifikasi = Referensi::query()
            ->where('diverifikasi', true)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $modul->subject_id))
            ->exists();

        if (! $referensiTerverifikasi) {
            $masalah[] = 'Daftar pustaka terverifikasi masih kosong untuk mata pelajaran ini.';
        }

        $rubrik = $modul->lampiran->firstWhere('jenis', 'rubrik');
        if (! $rubrik) {
            $masalah[] = 'Lampiran rubrik penilaian skala 1–4 belum tersedia.';
        }

        // Kelengkapan isi menurut struktur template yang dipilih guru.
        array_push($masalah, ...$this->linter->periksa($modul));

        return $masalah;
    }

    /**
     * @param  array<string, string>  $rules
     * @return array<string, mixed>
     */
    private function panggilDanValidasi(
        User $user,
        string $fitur,
        string $system,
        string $userPrompt,
        int $maxTokens,
        array $rules
    ): array {
        $apiKey = $this->keys->forUser($user);
        if ($apiKey === '') {
            throw new RuntimeException('API key Gemini belum dikonfigurasi.');
        }

        $attempt = 0;
        $promptKirim = $userPrompt;

        while (true) {
            $attempt++;
            try {
                $json = $this->gemini->kirimJson($apiKey, $promptKirim, $maxTokens, $system);
                Validator::make($json, $rules)->validate();

                AiGenerationLog::create([
                    'user_id' => $user->id,
                    'fitur' => $fitur,
                    'prompt' => $userPrompt,
                    'system_instruction' => $system,
                    'response' => json_encode($json, JSON_UNESCAPED_UNICODE),
                    'model' => $this->gemini->lastModel,
                    'prompt_tokens' => $this->gemini->lastUsage['promptTokenCount'] ?? null,
                    'output_tokens' => $this->gemini->lastUsage['candidatesTokenCount'] ?? null,
                    'total_tokens' => $this->gemini->lastUsage['totalTokenCount'] ?? null,
                    'status' => 'ok',
                ]);

                return $json;
            } catch (ValidationException $e) {
                AiGenerationLog::create([
                    'user_id' => $user->id,
                    'fitur' => $fitur,
                    'prompt' => $userPrompt,
                    'system_instruction' => $system,
                    'response' => $e->getMessage(),
                    'model' => $this->gemini->lastModel ?: 'unknown',
                    'status' => 'error',
                ]);

                if ($attempt >= 2) {
                    throw $e;
                }

                // Ulangi dengan menyebut kesalahan skema, bukan mengirim prompt yang sama.
                $promptKirim = $userPrompt."\n\n".$this->pesanPerbaikan($e->errors());
            } catch (\Throwable $e) {
                AiGenerationLog::create([
                    'user_id' => $user->id,
                    'fitur' => $fitur,
                    'prompt' => $userPrompt,
                    'system_instruction' => $system,
                    'response' => $e->getMessage(),
                    'model' => $this->gemini->lastModel ?: 'unknown',
                    'status' => 'error',
                ]);

                if ($attempt >= 2) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Buang dimensi profil yang tidak ada pada kerangka profil template.
     *
     * @param  array<int, mixed>  $dimensi
     * @return array<int, mixed>
     */
    private function saringDimensi(ModulAjar $modul, array $dimensi): array
    {
        $kerangka = $modul->template?->kerangka_profil ?: 'profil_lulusan';
        $sah = DimensiProfil::where('kerangka', $kerangka)
            ->get(['nama', 'deskripsi'])
            ->map(fn ($d) => ['nama' => (string) $d->nama, 'deskripsi' => (string) $d->deskripsi])
            ->all();

        return $this->dimensiMatcher->saring($dimensi, $sah, (string) $modul->judul);
    }

    /**
     * Prompt perbaikan berisi setiap pelanggaran skema yang dilaporkan validator.
     *
     * @param  array<string, array<int, string>>  $errors
     */
    private function pesanPerbaikan(array $errors): string
    {
        $daftar = collect($errors)
            ->flatMap(fn ($pesan, $field) => collect((array) $pesan)->map(fn ($p) => "- {$field}: {$p}"))
            ->implode("\n");

        return "JAWABAN SEBELUMNYA TIDAK SESUAI SKEMA. Perbaiki kesalahan berikut, lalu kirim ulang HANYA objek JSON valid tanpa teks lain:\n{$daftar}";
    }
}
