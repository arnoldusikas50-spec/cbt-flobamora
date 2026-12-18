<?php

namespace App\Services\Kurikulum;

use App\Models\Kurikulum\DimensiProfil;
use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulAjarPertemuan;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * Menyusun system instruction dan user prompt JSON terstruktur untuk seluruh
 * tahap pembuatan Modul Ajar / RPM (Bagian III §6).
 */
class ModulAjarPromptBuilder
{
    public const SYSTEM_KURIKULUM = 'Anda perancang pembelajaran Kurikulum Merdeka Indonesia (Pembelajaran Mendalam). '
        .'Gunakan Bahasa Indonesia baku. Keluaran HANYA JSON valid sesuai skema tanpa teks pembuka atau penutup. '
        .'Jangan mengarang nama lokasi, lembaga, angka statistik, atau daftar pustaka di luar data yang diberikan.';

    /**
     * @return array{0: string, 1: string} [system, user]
     */
    public function unitMateri(ModulAjar $modul): array
    {
        $modul->loadMissing(['subject', 'modulTp.tujuanPembelajaran']);

        $daftarTp = $modul->modulTp->map(fn ($item) => [
            'tp_id' => $item->tujuan_pembelajaran_id,
            'kode' => $item->tujuanPembelajaran?->kode,
            'rumusan' => $item->tujuanPembelajaran?->deskripsi,
            'materi' => $item->tujuanPembelajaran?->materi_esensial ?: $item->tujuanPembelajaran?->materi_pokok,
            'jp_atp' => $item->jp_atp ?? $item->tujuanPembelajaran?->jp,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        $tpSebelumnya = $this->tpPrasyarat($modul);
        $standar = $this->standar($modul);
        $konteks = $this->konteksTeks($modul);

        $user = <<<PROMPT
Uraikan materi TP berikut menjadi unit materi yang dapat diajarkan berurutan.
Mapel: {$modul->subject?->name} | Fase/Tingkat: {$modul->fase}/{$modul->tingkat} | Topik: {$modul->judul} | Menit per JP: {$modul->menit_per_jp}
TP (dengan JP acuan ATP): {$daftarTp}
TP prasyarat yang sudah dipelajari: {$tpSebelumnya}
{$standar}
Konteks dari guru: {$konteks}
Keluaran JSON:
{"unit":[{"tp_id":0,"uraian":"","jenis":"konsep|keterampilan|praktik|proyek","kompleksitas":1,"estimasi_jp":1.0,"alasan":""}],"perlu_penugasan_mandiri":false,"estimasi_menit_mandiri":0}
Aturan: kompleksitas 1..5. Pertimbangkan pengetahuan awal murid, tingkat abstraksi, perlunya praktik/proyek, dan keterampilan proses. Nilai jujur menurut beban materi; penyesuaian akhir dilakukan sistem.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @param  Collection<int, ModelPembelajaran>  $models
     * @return array{0: string, 1: string}
     */
    public function rekomendasiModel(ModulAjar $modul, Collection $models): array
    {
        $modul->loadMissing(['modulTp.tujuanPembelajaran', 'unitMateri']);

        $tpText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode('; ');
        $unitText = $modul->unitMateri->map(fn ($u) => "[{$u->jenis}] {$u->uraian}")->implode('; ');
        $modelList = $models->map(fn (ModelPembelajaran $m) => [
            'kode' => $m->kode,
            'nama' => $m->nama,
            'cocok_untuk' => $m->cocok_untuk,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);
        $standar = $this->standar($modul);

        $user = <<<PROMPT
Dari TP dan unit materi berikut, pilih satu model pembelajaran utama dari daftar (kode) dan jelaskan alasannya dalam 2-3 kalimat, plus satu model alternatif.
TP: {$tpText}
Unit materi: {$unitText}
Daftar model dan cocok_untuk: {$modelList}
{$standar}
Keluaran JSON: {"utama":{"kode":"","alasan":""},"alternatif":{"kode":"","alasan":""}}
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function identifikasi(ModulAjar $modul): array
    {
        $modul->loadMissing(['subject', 'template', 'modulTp.tujuanPembelajaran.cp']);
        $sekolah = School::first();

        $daftarTp = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' | ');
        $cpText = $modul->modulTp
            ->map(fn ($m) => trim(strip_tags((string) $m->tujuanPembelajaran?->cp?->deskripsi)))
            ->filter()
            ->unique()
            ->implode(' | ');
        $tpSebelumnya = $this->tpPrasyarat($modul);
        $kerangka = $modul->template?->kerangka_profil ?: 'profil_lulusan';
        $dimensi = DimensiProfil::where('kerangka', $kerangka)->pluck('nama')->implode(', ');
        $standar = $this->standar($modul);
        $konteks = $this->konteksTeks($modul);
        $perangkatTp = $this->konteksPerangkatTp($modul);

        $user = <<<PROMPT
Susun identifikasi untuk modul ajar.
Mapel: {$modul->subject?->name} | Fase/Tingkat: {$modul->fase}/{$modul->tingkat} | Topik: {$modul->judul}
TP yang dicakup: {$daftarTp}
Capaian Pembelajaran (CP) acuan: {$cpText}
KKTP: {$modul->kktp}%
TP prasyarat dari ATP (sudah dipelajari): {$tpSebelumnya}
Dimensi Profil pilihan guru pada TP: {$perangkatTp['dimensi']}
{$standar}
Konteks dari guru: {$konteks}
Potensi lokal sekolah: {$sekolah?->potensi_lokal}
Dimensi tersedia: {$dimensi}
Keluaran JSON:
{"karakteristik":{"pengetahuan_awal":"","karakteristik_murid":"","tingkat_kesulitan":"","struktur_materi":""},"dimensi":[{"dimensi":"","indikator_pemilihan":"","alasan":""}]}
Aturan: pengetahuan awal harus merujuk TP prasyarat nyata di atas; prioritaskan dimensi yang sudah dipilih guru pada TP (jika ada) lalu lengkapi hingga 3-5 dimensi HANYA dari daftar dimensi tersedia dan tulis namanya persis; dimensi di luar daftar ditolak sistem; jangan mengarang data statistik murid.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function desain(ModulAjar $modul): array
    {
        $modul->loadMissing(['modelPembelajaran', 'pertemuan', 'modulTp.tujuanPembelajaran']);
        $sekolah = School::first();

        $sintaks = json_encode($modul->modelPembelajaran?->sintaks ?? [], JSON_UNESCAPED_UNICODE);
        $rencanaPertemuan = $modul->pertemuan->map(fn ($p) => [
            'nomor' => $p->nomor,
            'jp' => $p->jp,
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);
        $cpText = $modul->modulTp
            ->map(fn ($m) => trim(strip_tags((string) $m->tujuanPembelajaran?->cp?->deskripsi)))
            ->filter()
            ->unique()
            ->implode(' | ');
        $tpText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' | ');
        $standar = $this->standar($modul);
        $konteks = $this->konteksTeks($modul);
        $perangkatTp = $this->konteksPerangkatTp($modul);

        $user = <<<PROMPT
Susun bagian desain pembelajaran.
CP acuan: {$cpText}
TP yang dicakup: {$tpText}
Model: {$modul->modelPembelajaran?->nama} dengan sintaks {$sintaks}.
Rencana pertemuan dari sistem: {$rencanaPertemuan} (JP tiap pertemuan sudah dikunci; jangan mengubahnya).
Rancangan Kemitraan & Pengalaman Belajar PM dari TP: {$perangkatTp['pengalaman']}
{$standar}
Konteks dari guru: {$konteks}
Potensi lokal sekolah: {$sekolah?->potensi_lokal}
Lingkungan belajar sekolah: {$sekolah?->lingkungan_belajar}
Sarana digital sekolah: {$this->encodeJson($sekolah?->sarana_digital)}
Keluaran JSON:
{"topik_per_pertemuan":[{"nomor":1,"judul":"","catatan_antar_pertemuan":""}],"lintas_disiplin":[{"mapel":"","keterkaitan":""}],"alasan_pemilihan_model":"","kemitraan":[{"mitra":"","peran":""}],"lingkungan":{"fisik":"","virtual":"","budaya":""},"pemanfaatan_digital":[""],"integrasi_potensi_lokal":{"fenomena_contoh":[""],"potensi_sosial":"","potensi_kelembagaan":"","konteks_nasional":""}}
Aturan: seluruh contoh lokal harus bersumber dari data potensi lokal sekolah; jangan menambah lokasi, lembaga, atau angka yang tidak ada di data.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @param  array<int, array{urutan: int, jenis: string, tahap: ?string, pengalaman: ?string, tambah_refleksi: bool, menit: int}>  $slot
     * @return array{0: string, 1: string}
     */
    public function pengalaman(ModulAjar $modul, ModulAjarPertemuan $pertemuan, array $slot): array
    {
        $modul->loadMissing(['modelPembelajaran', 'modulTp.tujuanPembelajaran', 'template']);
        $sekolah = School::first();

        $totalMenit = $pertemuan->jp * (int) ($modul->menit_per_jp ?: 45);
        $tpText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' | ');
        $materiText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->materi_esensial ?: $m->tujuanPembelajaran?->materi_pokok)->filter()->implode('; ');
        $rencanaSlot = json_encode($slot, JSON_UNESCAPED_UNICODE);
        $standar = $this->standar($modul);
        $konteks = $this->konteksTeks($modul);
        $perangkatTp = $this->konteksPerangkatTp($modul);

        $user = <<<PROMPT
Tulis kegiatan pembelajaran Pertemuan {$pertemuan->nomor}: {$pertemuan->judul} ({$pertemuan->jp} JP = {$totalMenit} menit).
Prinsip wajib per pertemuan: Mindful, Meaningful, Joyful.
Model: {$modul->modelPembelajaran?->nama}.
Slot kegiatan dan alokasi menit yang WAJIB dipakai persis sesuai urutan: {$rencanaSlot}
TP: {$tpText}
Materi esensial: {$materiText}
Rancangan Pengalaman Belajar PM (Memahami/Mengaplikasikan/Merefleksikan) dari TP: {$perangkatTp['pengalaman']}
{$standar}
Konteks dari guru: {$konteks}
Potensi lokal: {$sekolah?->potensi_lokal}
Keluaran JSON:
{"kegiatan":[{"urutan":1,"jenis":"awal|inti|selingan|penutup","tahap":"","menit":0,"isi":{}}]}
Aturan skema "isi":
- jenis "awal": {"butir":["..."],"pertanyaan_pemantik":"...","prinsip":["mindful"]}
- jenis "inti": {"aktivitas_guru":["..."],"aktivitas_murid":["..."],"pertanyaan_pemandu":"...","produk":"...","strategi_diferensiasi":"...","aktivitas_refleksi":"...(wajib jika tambah_refleksi=true)","prinsip":["mindful","meaningful","joyful"]}
- jenis "selingan": {"nama":"...","deskripsi":"...","prinsip":["joyful"]}
- jenis "penutup": {"butir":["..."],"prinsip":["mindful"]}
Sertakan strategi diferensiasi untuk kelompok mahir dan yang perlu pendampingan pada tiap tahap inti. Jangan mengubah urutan, jenis, tahap, atau menit.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function asesmenNonSoal(ModulAjar $modul): array
    {
        $modul->loadMissing(['modulTp.tujuanPembelajaran', 'pertemuan.kegiatan']);
        $tpText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' | ');
        $produkText = $modul->pertemuan
            ->flatMap(fn ($p) => $p->kegiatan->where('jenis', 'inti')->map(fn ($k) => $k->isi['produk'] ?? null))
            ->filter()
            ->implode('; ');
        $standar = $this->standar($modul);
        $konteks = $this->konteksTeks($modul);
        $perangkatTp = $this->konteksPerangkatTp($modul);

        $user = <<<PROMPT
Dari TP dan produk kegiatan berikut, susun: (a) 3-5 pertanyaan diagnostik lisan beserta kunci/arah jawaban; (b) rubrik skala 1-4 untuk sikap, pengetahuan, dan keterampilan/produk dengan deskriptor teramati yang berbeda jelas tiap level.
TP: {$tpText}
KKTP Rubrik 4 Level acuan TP (Belum Layak/Layak/Cakap/Mahir): {$perangkatTp['kktp']}
Produk kegiatan: {$produkText}
{$standar}
Konteks dari guru: {$konteks}
Keluaran JSON:
{"diagnostik":[{"pertanyaan":"","kunci":""}],"rubrik":{"sikap":[{"aspek":"","skor1":"","skor2":"","skor3":"","skor4":""}],"pengetahuan":[{"aspek":"","skor1":"","skor2":"","skor3":"","skor4":""}],"keterampilan":[{"aspek":"","skor1":"","skor2":"","skor3":"","skor4":""}]}}
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * Lampiran dipecah menjadi empat panggilan kecil supaya tiap jawaban tidak
     * kena batas token keluaran (MAX_TOKENS).
     *
     * @return array{0: string, 1: string}
     */
    public function materiAjar(ModulAjar $modul): array
    {
        $k = $this->konteksLampiran($modul);

        $user = <<<PROMPT
Susun HANYA materi ajar (bahan bacaan murid) untuk modul ajar berikut. Jangan menulis LKPD, media, refleksi, atau glosarium.
Mapel: {$modul->subject?->name} | Fase/Tingkat: {$modul->fase}/{$modul->tingkat} | Topik: {$modul->judul}
TP: {$k['tp']}
Materi esensial: {$k['materi']}
{$k['standar']}
Konteks dari guru: {$k['konteks']}
Potensi lokal: {$k['potensi']}
Keluaran JSON:
{"bagian":[{"judul":"","paragraf":[""],"tabel":[{"kolom":[""],"baris":[[""]]}]}]}
Aturan: 2-4 bagian; tiap paragraf 2-4 kalimat; tabel opsional; pakai contoh dari potensi lokal di atas; jangan mengarang angka atau sumber.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function lkpd(ModulAjar $modul): array
    {
        $k = $this->konteksLampiran($modul);

        $user = <<<PROMPT
Susun HANYA LKPD untuk setiap pertemuan modul ajar berikut. Jangan menulis materi ajar, media, refleksi, atau glosarium.
Mapel: {$modul->subject?->name} | Fase/Tingkat: {$modul->fase}/{$modul->tingkat} | Topik: {$modul->judul}
TP: {$k['tp']}
Materi esensial: {$k['materi']}
{$k['standar']}
Konteks dari guru: {$k['konteks']}
Tahap inti & produk per pertemuan: {$k['tahap']}
Keluaran JSON:
{"lkpd":[{"pertemuan":1,"judul":"","tujuan":"","petunjuk":[""],"tugas_tahap":[{"tahap":"","instruksi":"","produk":""}]}]}
Aturan: satu LKPD per pertemuan; tahap pada tugas_tahap harus merujuk tahap nyata di atas; petunjuk berupa langkah kerja yang bisa dikerjakan murid.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function media(ModulAjar $modul): array
    {
        $k = $this->konteksLampiran($modul);

        $user = <<<PROMPT
Susun HANYA daftar media pembelajaran untuk modul ajar berikut. Jangan menulis materi ajar, LKPD, refleksi, atau glosarium.
Mapel: {$modul->subject?->name} | Topik: {$modul->judul} | Model: {$modul->modelPembelajaran?->nama}
TP: {$k['tp']}
{$k['standar']}
Konteks dari guru: {$k['konteks']}
Potensi lokal: {$k['potensi']}
Tahap inti & produk per pertemuan: {$k['tahap']}
Keluaran JSON:
{"media":[{"jenis":"digital|nondigital","nama":"","fungsi":"","tahap_kegiatan":""}]}
Aturan: 3-6 media; tahap_kegiatan harus merujuk tahap nyata di atas; pilih media yang tersedia di sekolah (lihat sarana digital) dan potensi lokal.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function refleksiGlosarium(ModulAjar $modul): array
    {
        $k = $this->konteksLampiran($modul);

        $user = <<<PROMPT
Susun HANYA refleksi dan glosarium untuk modul ajar berikut. Jangan menulis materi ajar, LKPD, atau media.
Mapel: {$modul->subject?->name} | Topik: {$modul->judul} | Model: {$modul->modelPembelajaran?->nama}
TP: {$k['tp']}
Materi esensial: {$k['materi']}
{$k['standar']}
Konteks dari guru: {$k['konteks']}
Keluaran JSON:
{"refleksi":{"guru":[""],"murid":[""]},"glosarium":[{"istilah":"","definisi":""}]}
Aturan: tepat 5 pertanyaan guru dan 5 pertanyaan murid; glosarium hanya istilah yang muncul pada TP atau materi esensial di atas, definisi satu kalimat.
PROMPT;

        return [self::SYSTEM_KURIKULUM, $user];
    }

    /**
     * Data bersama untuk empat panggilan lampiran.
     *
     * @return array{tp: string, materi: string, tahap: string, potensi: string, standar: string, konteks: string}
     */
    private function konteksLampiran(ModulAjar $modul): array
    {
        foreach (['subject', 'modulTp', 'pertemuan', 'modelPembelajaran'] as $relasi) {
            if (! $modul->relationLoaded($relasi)) {
                $modul->load($relasi);
            }
        }

        $sekolah = School::first();

        $tpText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->deskripsi)->filter()->implode(' | ');
        $materiText = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->materi_esensial ?: $m->tujuanPembelajaran?->materi_pokok)->filter()->implode('; ');
        $tahapInti = $modul->pertemuan->map(fn ($p) => [
            'pertemuan' => $p->nomor,
            'judul' => $p->judul,
            'tahap_inti' => $p->kegiatan->where('jenis', 'inti')->map(fn ($k) => [
                'tahap' => $k->tahap,
                'produk' => $k->isi['produk'] ?? '',
            ])->values(),
        ])->values()->toJson(JSON_UNESCAPED_UNICODE);

        return [
            'tp' => $tpText,
            'materi' => $materiText,
            'tahap' => $tahapInti,
            'potensi' => (string) ($sekolah?->potensi_lokal ?: 'Tidak ada data potensi lokal.'),
            'standar' => $this->standar($modul),
            'konteks' => $this->konteksTeks($modul),
        ];
    }

    /**
     * Blok "standar dokumen" dari template yang dipilih guru. Disisipkan ke setiap
     * prompt tahap agar AI mengisi bagian yang diminta standar itu, bukan format lain.
     */
    public function standar(ModulAjar $modul): string
    {
        if (! $modul->relationLoaded('template')) {
            $modul->load('template');
        }
        $template = $modul->template;

        $nama = (string) ($template?->nama ?: 'Modul Ajar');
        $kerangka = (string) ($template?->kerangka_profil ?: 'profil_lulusan');
        $daftar = collect((array) ($template?->struktur['bagian'] ?? []))
            ->filter(fn ($b) => is_array($b) && filled($b['kunci'] ?? null))
            ->map(fn ($b) => "- {$b['kunci']}: \"".($b['judul'] ?? $b['kunci'])."\" (sumber: ".($b['sumber'] ?? '-').', layout: '.($b['layout'] ?? '-').')')
            ->implode("\n");

        return "Standar dokumen WAJIB diikuti:\n"
            ."Template: {$nama}\n"
            ."Kerangka profil: {$kerangka}\n"
            .($daftar !== '' ? "Struktur bagian yang dipakai:\n{$daftar}\n" : '')
            .'Isi hanya bagian yang diminta pada tugas ini. Jangan menambah bagian di luar struktur template.';
    }

    /**
     * Urai `konteks_tambahan` (teks "Label: nilai | Label: nilai") menjadi peta kunci-nilai.
     *
     * @return array<string, string>
     */
    public function konteks(ModulAjar $modul): array
    {
        $teks = trim((string) ($modul->konteks_tambahan ?? ''));
        if ($teks === '') {
            return [];
        }

        $hasil = [];
        foreach (preg_split('/\s*\|\s*/u', $teks) ?: [] as $potongan) {
            $potongan = trim($potongan);
            if ($potongan === '') {
                continue;
            }

            if (str_contains($potongan, ':')) {
                [$kunci, $nilai] = explode(':', $potongan, 2);
                $kunci = mb_strtolower(trim($kunci));
                $nilai = trim($nilai);
                if ($kunci !== '' && $nilai !== '') {
                    $hasil[$kunci] = $nilai;
                }
            } else {
                $hasil['catatan'] = isset($hasil['catatan']) ? $hasil['catatan'].'; '.$potongan : $potongan;
            }
        }

        return $hasil;
    }

    /**
     * Konteks guru sebagai satu baris ringkas untuk prompt.
     */
    public function konteksTeks(ModulAjar $modul): string
    {
        $konteks = $this->konteks($modul);
        if ($konteks === []) {
            return 'Tidak ada konteks tambahan dari guru.';
        }

        return collect($konteks)
            ->map(fn ($nilai, $kunci) => $kunci.': '.$nilai)
            ->implode(' | ');
    }

    private function tpPrasyarat(ModulAjar $modul): string
    {
        $urutanMin = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran?->urutan)->filter()->min();
        if (! $urutanMin) {
            return 'Belum ada data TP prasyarat.';
        }

        // Modul lama sering menyimpan semester/tahun 0; ambil dari TP utamanya
        // agar prasyarat tidak kosong hanya karena kolom modul belum diisi.
        $tpUtama = $modul->modulTp->first()?->tujuanPembelajaran;
        $semesterId = (int) $modul->academic_semester_id
            ?: (int) ($tpUtama?->atp_semester_id ?: $tpUtama?->academic_semester_id);
        $tahunId = (int) $modul->academic_year_id ?: (int) ($tpUtama?->academic_year_id);

        $prasyarat = TujuanPembelajaran::query()
            ->tp()
            ->aktif()
            ->milikGuru($modul->teacher_id)
            ->where('mapel_id', $modul->subject_id)
            ->when($semesterId > 0, fn ($q) => $q->semesterEfektif($semesterId))
            ->when($tahunId > 0, fn ($q) => $q->where(fn ($sub) => $sub
                ->whereNull('academic_year_id')
                ->orWhere('academic_year_id', 0)
                ->orWhere('academic_year_id', $tahunId)))
            ->where('urutan', '<', $urutanMin)
            ->orderBy('urutan')
            ->limit(10)
            ->get(['kode', 'deskripsi']);

        if ($prasyarat->isEmpty()) {
            return 'Belum ada TP sebelumnya pada ATP.';
        }

        return $prasyarat->map(fn ($tp) => "{$tp->kode}: {$tp->deskripsi}")->implode(' | ');
    }

    private function encodeJson(mixed $val): string
    {
        return $val ? json_encode($val, JSON_UNESCAPED_UNICODE) : '[]';
    }

    /**
     * Ringkas dimensi profil, rubrik KKTP 4 level, dan pengalaman belajar PM
     * yang sudah disusun pada TP terkait agar Modul Ajar AI konsisten hulu-hilir.
     *
     * @return array{dimensi: string, kktp: string, pengalaman: string}
     */
    private function konteksPerangkatTp(ModulAjar $modul): array
    {
        $tps = $modul->modulTp->map(fn ($m) => $m->tujuanPembelajaran)->filter();

        $dimensi = $tps->flatMap(fn (TujuanPembelajaran $tp) => $tp->dimensiProfilList())
            ->unique()
            ->values()
            ->implode(', ');

        $kktp = $tps->map(function (TujuanPembelajaran $tp): string {
            $r = $tp->kktpRubrikTerstruktur();
            $isi = TujuanPembelajaran::formatKktpRubrikTeks($r);
            if ($isi === '') {
                $isi = trim((string) ($tp->kriteria_ketercapaian ?? ''));
            }

            return $isi !== '' ? "[{$tp->kode}] {$isi}" : '';
        })->filter()->implode(' | ');

        $pengalaman = $tps->map(function (TujuanPembelajaran $tp): string {
            $p = $tp->pengalamanBelajarTerstruktur();
            $bagian = array_filter([
                $p['memahami'] !== '' ? 'Memahami: '.$p['memahami'] : null,
                $p['mengaplikasikan'] !== '' ? 'Mengaplikasikan: '.$p['mengaplikasikan'] : null,
                $p['merefleksikan'] !== '' ? 'Merefleksikan: '.$p['merefleksikan'] : null,
                $p['kemitraan'] !== '' ? 'Kemitraan: '.$p['kemitraan'] : null,
            ]);

            return $bagian !== [] ? "[{$tp->kode} - {$p['topik']}] ".implode('; ', $bagian) : '';
        })->filter()->unique()->implode(' | ');

        return [
            'dimensi' => $dimensi !== '' ? $dimensi : '-',
            'kktp' => $kktp !== '' ? $kktp : '-',
            'pengalaman' => $pengalaman !== '' ? $pengalaman : '-',
        ];
    }
}
