<?php

namespace App\Services;

use App\Models\AcademicSemester;
use App\Models\CapaianPembelajaran;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;

/**
 * Atur bersama modul Tujuan Pembelajaran — padanan helper privat CI4
 * `Controllers/Guru/Tujuan.php` (faseFromTingkat, getNextKode, cek duplikat).
 */
class TujuanGuruService
{
    /** AmbangSimilaritas teks CI4: di atas nilai ini dua rumusan dianggap TP yang sama. */
    public const AMBANG_DUPLIKAT = 85.0;

    /**
     * @return array{tahun: int, semester: int}
     */
    public function periode(): array
    {
        return AcademicSemester::periodeAktif();
    }

    /**
     * Daftar TP milik satu guru dengan filter halaman. Admin/panitia memakai jalur yang sama
     * setelah `teacher_id` ditentukan — tidak ada cabang "lihat semua".
     *
     * @param  array{semester?:mixed, mapel?:mixed, tingkat?:mixed, status?:mixed, search?:mixed}  $filter
     */
    public function daftar(Teacher $guru, array $filter = []): Builder
    {
        $semester = $filter['semester'] ?? null;

        return TujuanPembelajaran::query()
            ->milikGuru($guru->id)
            ->with(['subject', 'teacher', 'academicSemester', 'atpSemester'])
            // Alias mempertahankan nama atribut lama (`kartu_soal_items_count`,
            // `questions_count`) yang dibaca resources/views/guru/tujuan/index.blade.php.
            ->withCount([
                'kartuItems as kartu_soal_items_count',
                'soal as questions_count',
                'sebaranLinks as sebaran_links_count',
            ])
            // Filter semester memakai semester efektif: alokasi ATP bila ada
            // (0 dianggap kosong), fallback semester asal — supaya halaman TP
            // dan Sebaran tidak berbeda.
            ->when($semester !== null && $semester !== '' && $semester !== 'all',
                fn (Builder $q) => $q->semesterEfektif((int) $semester))
            ->when(! empty($filter['mapel']), fn (Builder $q) => $q->where('mapel_id', (int) $filter['mapel']))
            ->when(! empty($filter['tingkat']) && $filter['tingkat'] !== '0',
                fn (Builder $q) => $q->where('tingkat', (string) $filter['tingkat']))
            ->when(($filter['status'] ?? '') === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filter['status'] ?? '') === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->when(($filter['status'] ?? '') === 'draft', fn (Builder $q) => $q->where('status', 'draft'))
            ->when(($filter['status'] ?? '') === 'approved', fn (Builder $q) => $q->where('status', 'approved'))
            ->when(($filter['status'] ?? '') === 'rejected', fn (Builder $q) => $q->where('status', 'rejected'))
            ->when(in_array($filter['approval_status'] ?? '', ['draft', 'approved', 'rejected'], true),
                fn (Builder $q) => $q->where('status', $filter['approval_status']))
            ->when(($filter['is_active'] ?? '') === '1', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filter['is_active'] ?? '') === '0', fn (Builder $q) => $q->where('is_active', false))
            ->when(! empty($filter['search']), function (Builder $q) use ($filter) {
                $carian = '%'.$filter['search'].'%';
                $q->where(fn (Builder $sub) => $sub->where('kode', 'like', $carian)
                    ->orWhere('deskripsi', 'like', $carian)
                    ->orWhere('materi_pokok', 'like', $carian));
            })
            ->orderBy('kode');
    }

    /**
     * Kode berikutnya: "10.3" bila "10.1" dan "10.2" sudah ada. Lingkupnya guru × mapel ×
     * semester, sama seperti CI4 getNextKode().
     */
    public function kodeBerikut(Teacher $guru, int $subjectId, int $semesterId, int $tingkat = 0): string
    {
        $prefix = $tingkat > 0 ? (string) $tingkat : 'TP';

        $maks = TujuanPembelajaran::query()
            ->milikGuru($guru->id)
            ->where('mapel_id', $subjectId)
            ->semesterEfektif($semesterId)
            ->pluck('kode')
            // Nomor dihitung per awalan kelas: "10.1" tidak boleh membuat kode
            // kelas 11 menjadi "11.2".
            ->filter(fn (?string $kode): bool => str_starts_with(mb_strtoupper(trim((string) $kode)), $prefix.'.'))
            ->reduce(function (int $max, ?string $kode): int {
                if (preg_match('/(\d+)$/', trim((string) $kode), $m) === 1) {
                    return max($max, (int) $m[1]);
                }

                return $max;
            }, 0);

        return $prefix.'.'.($maks + 1);
    }

    /**
     * Duplikat = sama persis (case-insensitive) atau mirip di atas 85% — aturan CI4
     * markDuplicates()/save_batch dipertahankan supaya perilaku impor tidak berubah.
     *
     * @param  array<int, string>  $sudah  teks (lowercase) yang sudah tersimpan
     */
    public function mirip(string $teks, array $sudah): bool
    {
        $kandidat = mb_strtolower(trim($teks));

        if ($kandidat === '') {
            return false;
        }

        foreach ($sudah as $lama) {
            $lama = trim((string) $lama);

            if ($lama === '') {
                continue;
            }

            if ($lama === $kandidat) {
                return true;
            }

            similar_text($kandidat, $lama, $persen);

            if ($persen > self::AMBANG_DUPLIKAT) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function teksTujuan(Teacher $guru, ?int $semesterId, ?int $subjectId, ?int $tingkat): array
    {
        return TujuanPembelajaran::query()
            ->milikGuru($guru->id)
            ->when($semesterId, fn (Builder $q) => $q->semesterEfektif((int) $semesterId))
            ->when($subjectId, fn (Builder $q) => $q->where('mapel_id', $subjectId))
            ->when($tingkat, fn (Builder $q) => $q->where('tingkat', (string) $tingkat))
            // Urutan masuk prompt AI — kunci id agar deterministik (dulu PK scan).
            ->orderBy('id')
            ->pluck('deskripsi')
            ->map(fn (?string $t) => mb_strtolower(trim((string) $t)))
            ->all();
    }

    /**
     * Kode CP master (baris tanpa teacher_id) untuk satu mapel — pengganti
     * `getValidCpKodeList()`/`getCpByMapel()` CI4 yang membaca e_capaian_pembelajaran.
     * Tetap memakai CapaianPembelajaran: ini pembacaan master, bukan TP.
     *
     * @return Builder<CapaianPembelajaran>
     */
    public function opsiCp(?int $subjectId, ?string $fase, ?string $tingkat = null): Builder
    {
        return CapaianPembelajaran::query()
            ->master()
            ->where('is_active', true)
            ->when($subjectId, fn (Builder $q) => $q->where('mapel_id', $subjectId))
            ->when($fase, fn (Builder $q) => $q->untukFase($fase))
            ->when($tingkat, fn (Builder $q) => $q->untukKelas($tingkat))
            ->orderBy('kode');
    }
}
