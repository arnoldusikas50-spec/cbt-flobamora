<?php

namespace App\Actions\Tujuan;

use App\Models\AcademicSemester;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\TujuanGuruService;
use InvalidArgumentException;

/**
 * Atur bersama aksi tulis Tujuan Pembelajaran.
 *
 * Kolom yang dibaca ditulis ulang dari payload apa adanya lalu dinormalisasi, persis seperti
 * CI4 create()/save_batch(); bedanya di sini kepemilikan baris diperiksa lebih dulu, sehingga
 * satu guru tidak bisa menimpa atau menghapus TP guru lain lewat id yang ditebak.
 */
abstract class AksiTujuan
{
    public function __construct(protected TujuanGuruService $tujuan) {}

    /**
     * CI4 menyaring mapel dari `e_guru.mapel_kelas` tetapi jatuh ke "semua mapel" begitu guru
     * tidak punya penugasan, sehingga gerbangnya tidak pernah menutup apa pun. Batas nyata di
     * port ini adalah kepemilikan baris TP, bukan daftar mapel.
     */
    protected function pastikanMapel(mixed $raw): int
    {
        $subjectId = (int) $raw;

        if ($subjectId <= 0) {
            throw new InvalidArgumentException('Mapel dan Rumusan TP wajib diisi.');
        }

        if (! Subject::query()->whereKey($subjectId)->exists()) {
            throw new InvalidArgumentException('Mata Pelajaran tidak valid.');
        }

        return $subjectId;
    }

    protected function milikGuru(Teacher $guru, int $tujuanId): TujuanPembelajaran
    {
        $tp = TujuanPembelajaran::query()
            ->milikGuru($guru->id)
            ->whereKey($tujuanId)
            ->first();

        if ($tp === null) {
            throw new InvalidArgumentException('Data tidak ditemukan atau bukan milik Anda.');
        }

        return $tp;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function kolom(Teacher $guru, array $input, int $semesterId): array
    {
        $subjectId = $this->pastikanMapel($input['mapel_id'] ?? 0);
        $deskripsi = trim((string) ($input['deskripsi'] ?? $input['tujuan'] ?? ''));

        if ($deskripsi === '') {
            throw new InvalidArgumentException('Mapel dan Rumusan TP wajib diisi.');
        }

        // CI4 menolak rumusan di bawah 10 karakter: "TP" satu kata bukan tujuan yang terukur.
        if (mb_strlen($deskripsi) < 10) {
            throw new InvalidArgumentException('Rumusan TP terlalu pendek. Tulis KKO + materi yang jelas agar terukur.');
        }

        $periode = $this->tujuan->periode();

        // Semester tanpa baris master membuat pasangan (tahun, semester) yang tidak pernah
        // bisa dipertemukan kembali oleh scope CocokUntuk — kolom periode di tabel TP
        // memang tidak memakai FK, jadi gerbangnya harus di sini.
        if ($semesterId > 0 && ! AcademicSemester::query()->whereKey($semesterId)->exists()) {
            throw new InvalidArgumentException('Semester yang dipilih tidak terdaftar. Muat ulang halaman lalu pilih semester aktif.');
        }

        // Semester dipilih klien, tahun tadinya selalu diambil dari periode aktif: memilih
        // semester tahun lain menulis pasangan yang tidak pernah ada di master.
        $tahunId = AcademicSemester::tahunDariSemester($semesterId) ?? $periode['tahun'];
        $tingkat = (int) ($input['tingkat'] ?? 0);
        $faseInput = strtoupper(trim((string) ($input['fase'] ?? '')));

        // Fase CP 046 hanya A–F; jalur batch/impor tidak melewati Rule::in di
        // validasiTujuan, jadi nilai di luar daftar ditolak di sini.
        if ($faseInput !== '' && ! in_array($faseInput, ['A', 'B', 'C', 'D', 'E', 'F'], true)) {
            throw new InvalidArgumentException('Fase tidak valid. Gunakan kode A sampai F.');
        }

        if ($tingkat > 0 && ! CapaianPembelajaran::tingkatDiizinkan($tingkat)) {
            throw new InvalidArgumentException('Tingkat kelas tidak sesuai jenjang sekolah.');
        }

        // Kelas adalah sumber utama fase CP 046 (10=E, 11-12=F, 7-9=D); input fase
        // yang bertentangan dengan kelas ditolak, bukan diam-diam ditimpa.
        $faseDariKelas = CapaianPembelajaran::faseDariTingkat($tingkat);
        if ($tingkat > 0 && $faseInput !== '' && $faseDariKelas !== null && $faseInput !== $faseDariKelas) {
            throw new InvalidArgumentException("Fase {$faseInput} tidak sesuai dengan kelas {$tingkat} (Fase {$faseDariKelas}).");
        }
        $fase = $faseDariKelas ?? ($faseInput !== '' ? $faseInput : null);
        $level = CapaianPembelajaran::normalisasiLevelKognitif($input['level_kognitif'] ?? '');
        $statusInput = (string) ($input['status'] ?? '');
        $kodeCp = CapaianPembelajaran::sanitasiKodeCp($input['kode_cp'] ?? '');
        $elemenCp = CapaianPembelajaran::sanitasiTeks($input['elemen_cp'] ?? '');

        $cpIdResolved = $this->resolusiCpId($subjectId, $input, $kodeCp, $elemenCp, $fase);
        $elemenIdResolved = (new \App\Services\CpElemenSync())->resolusiElemenId($cpIdResolved, $elemenCp);

        $kolom = [
            'teacher_id' => $guru->id,
            'mapel_id' => $subjectId,
            'cp_id' => $cpIdResolved,
            'elemen_id' => $elemenIdResolved,
            'academic_year_id' => $tahunId,
            'academic_semester_id' => $semesterId,
            'tingkat' => $tingkat > 0 ? (string) $tingkat : null,
            'fase' => $fase,
            'kode' => mb_strtoupper(trim((string) ($input['kode'] ?? ''))),
            'kode_cp' => $kodeCp !== null ? mb_substr($kodeCp, 0, 30) : null,
            'elemen_cp' => $elemenCp !== null ? mb_substr($elemenCp, 0, 100) : null,
            'deskripsi' => $deskripsi,
            'tp_sikap' => CapaianPembelajaran::sanitasiTeks($input['tp_sikap'] ?? ''),
            'tp_keterampilan' => CapaianPembelajaran::sanitasiTeks($input['tp_keterampilan'] ?? ''),
            'level_kognitif' => $level ?? CapaianPembelajaran::deteksiLevelKognitif($deskripsi),
            'materi_pokok' => ($m = CapaianPembelajaran::sanitasiTeks($input['materi_pokok'] ?? '')) !== null ? mb_substr($m, 0, 255) : null,
            'kriteria_ketercapaian' => CapaianPembelajaran::sanitasiTeks($input['kriteria_ketercapaian'] ?? ''),
        ];

        if (array_key_exists('dimensi_profil', $input)) {
            $dimensi = \App\Models\Kurikulum\TujuanPembelajaran::normalisasiDimensiList($input['dimensi_profil']);
            $kolom['dimensi_profil'] = $dimensi !== [] ? $dimensi : null;
        }

        if (array_key_exists('kktp_rubrik', $input)) {
            if (is_array($input['kktp_rubrik'])) {
                $cleaned = array_filter(
                    array_map(fn ($v) => trim((string) $v), $input['kktp_rubrik']),
                    fn ($v) => $v !== ''
                );
                $kolom['kktp_rubrik'] = $cleaned !== [] ? $cleaned : null;
                if ($cleaned !== [] && empty($kolom['kriteria_ketercapaian'])) {
                    $ringkas = \App\Models\Kurikulum\TujuanPembelajaran::formatKktpRubrikTeks($cleaned);
                    $kolom['kriteria_ketercapaian'] = $ringkas !== '' ? $ringkas : null;
                }
            } elseif ($input['kktp_rubrik'] === null) {
                $kolom['kktp_rubrik'] = null;
            }
        }

        if (array_key_exists('pengalaman_belajar', $input)) {
            if (is_array($input['pengalaman_belajar'])) {
                $cleaned = array_filter(
                    array_map(fn ($v) => trim((string) $v), $input['pengalaman_belajar']),
                    fn ($v) => $v !== ''
                );
                $kolom['pengalaman_belajar'] = $cleaned !== [] ? $cleaned : null;
            } elseif ($input['pengalaman_belajar'] === null) {
                $kolom['pengalaman_belajar'] = null;
            }
        }

        // Status hanya ditulis bila eksplisit dikirim — baris baru jatuh ke
        // default 'approved', sedangkan update tidak boleh me-reset status
        // draft yang sudah ada hanya karena field tidak ikut terkirim.
        // 'rejected' hanya bisa ditulis admin lewat jalur batch-nya sendiri;
        // guru tidak pernah mengirimnya lewat form (validasiTujuan membatasi
        // status ke draft/approved).
        if (in_array($statusInput, ['draft', 'approved', 'rejected'], true)) {
            $kolom['status'] = $statusInput;
        }

        return $kolom;
    }

    /**
     * CP induk untuk sebuah TP: `cp_id` eksplisit (harus master pada mapel yang sama),
     * dicari dari `kode_cp`, atau dicocokkan dari `elemen_cp` (+ fase bila ada) jika tunggal.
     * Kode/elemen yang kosong diisi dari master.
     */
    private function resolusiCpId(int $subjectId, array $input, ?string &$kodeCp, ?string &$elemenCp, ?string $fase = null): ?int
    {
        $cpId = (int) ($input['cp_id'] ?? 0);
        $cp = null;

        if ($cpId > 0) {
            $cp = CapaianPembelajaran::query()
                ->master()
                ->whereKey($cpId)
                ->where('mapel_id', $subjectId)
                ->first();

            if ($cp === null) {
                throw new InvalidArgumentException('CP acuan tidak ditemukan pada mata pelajaran ini.');
            }
        } elseif ($kodeCp !== null) {
            $cp = CapaianPembelajaran::query()
                ->master()
                ->where('mapel_id', $subjectId)
                ->where('kode', $kodeCp)
                ->first();
        } elseif ($elemenCp !== null && $elemenCp !== '') {
            $normTarget = \App\Services\CpElemenSync::normalisasi($elemenCp);
            $kandidat = CapaianPembelajaran::query()
                ->master()
                ->where('mapel_id', $subjectId)
                ->when($fase !== null && $fase !== '', fn ($q) => $q->untukFase($fase))
                ->get()
                ->filter(fn (CapaianPembelajaran $c) => \App\Services\CpElemenSync::normalisasi($c->elemen_cp) === $normTarget);

            if ($kandidat->count() === 1) {
                $cp = $kandidat->first();
            }
        }

        if ($cp === null) {
            return null;
        }

        $kodeCp ??= $cp->kode;
        $elemenCp ??= CapaianPembelajaran::sanitasiTeks($cp->elemen_cp);

        return (int) $cp->id;
    }

    /**
     * Kode wajib unik dalam lingkup guru × semester × mapel. CI4 tidak memeriksa sama sekali
     * dan indeks global `kode` pada tabel ini justru membuat dua guru tidak bisa memakai
     * "10.1" — keduanya kini sah, yang tabu hanya duplikat dalam lingkup yang sama.
     */
    protected function pastikanKodeBaru(int $teacherId, int $semesterId, int $subjectId, string $kode, ?int $kecualikan = null): void
    {
        if ($kode === '') {
            return;
        }

        $ada = TujuanPembelajaran::query()
            ->milikGuru($teacherId)
            ->semesterEfektif($semesterId)
            ->where('mapel_id', $subjectId)
            ->where('kode', $kode)
            ->when($kecualikan, fn ($q) => $q->whereKeyNot($kecualikan))
            ->exists();

        if ($ada) {
            throw new InvalidArgumentException("Kode TP {$kode} sudah dipakai pada mapel dan semester ini.");
        }
    }
}
