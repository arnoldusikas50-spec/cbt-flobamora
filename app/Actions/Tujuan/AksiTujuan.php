<?php

namespace App\Actions\Tujuan;

use App\Models\AcademicSemester;
use App\Models\CapaianPembelajaran;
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

    protected function milikGuru(Teacher $guru, int $tujuanId): CapaianPembelajaran
    {
        $tp = CapaianPembelajaran::query()
            ->whereKey($tujuanId)
            ->where('teacher_id', $guru->id)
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
        $fase = CapaianPembelajaran::sanitasiTeks($input['fase'] ?? '') ?? CapaianPembelajaran::faseDariTingkat($tingkat);
        $level = CapaianPembelajaran::normalisasiLevelKognitif($input['level_kognitif'] ?? '');
        $statusInput = (string) ($input['status'] ?? '');

        $kolom = [
            'teacher_id' => $guru->id,
            'mapel_id' => $subjectId,
            'academic_year_id' => $tahunId,
            'academic_semester_id' => $semesterId,
            'tingkat' => $tingkat > 0 ? (string) $tingkat : null,
            'fase' => $fase,
            'kode' => mb_strtoupper(trim((string) ($input['kode'] ?? ''))),
            'kode_cp' => CapaianPembelajaran::sanitasiKodeCp($input['kode_cp'] ?? ''),
            'elemen_cp' => CapaianPembelajaran::sanitasiTeks($input['elemen_cp'] ?? ''),
            'deskripsi' => $deskripsi,
            'tp_sikap' => CapaianPembelajaran::sanitasiTeks($input['tp_sikap'] ?? ''),
            'tp_keterampilan' => CapaianPembelajaran::sanitasiTeks($input['tp_keterampilan'] ?? ''),
            'level_kognitif' => $level ?? CapaianPembelajaran::deteksiLevelKognitif($deskripsi),
            'materi_pokok' => CapaianPembelajaran::sanitasiTeks($input['materi_pokok'] ?? ''),
            'kriteria_ketercapaian' => CapaianPembelajaran::sanitasiTeks($input['kriteria_ketercapaian'] ?? ''),
        ];

        // Status hanya ditulis bila eksplisit dikirim — baris baru jatuh ke
        // default 'approved', sedangkan update tidak boleh me-reset status
        // draft yang sudah ada hanya karena field tidak ikut terkirim.
        if (in_array($statusInput, ['draft', 'approved'], true)) {
            $kolom['status'] = $statusInput;
        }

        return $kolom;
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

        $ada = CapaianPembelajaran::query()
            ->where('teacher_id', $teacherId)
            ->where('academic_semester_id', $semesterId)
            ->where('mapel_id', $subjectId)
            ->where('kode', $kode)
            ->when($kecualikan, fn ($q) => $q->whereKeyNot($kecualikan))
            ->exists();

        if ($ada) {
            throw new InvalidArgumentException("Kode TP {$kode} sudah dipakai pada mapel dan semester ini.");
        }
    }
}
