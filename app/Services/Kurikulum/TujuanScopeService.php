<?php

namespace App\Services\Kurikulum;

use App\Models\AcademicYear;
use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Satu sumber aturan scope Tujuan Pembelajaran untuk modul hilir.
 *
 * Sebelumnya TP, ATP, Sebaran Materi, dan Modul Ajar masing-masing menulis
 * filter sendiri. Akibatnya sebaran semester genap bisa menarik TP semester
 * ganjil, TP draft, atau TP kelas lain. Semua konsumen kini memakai resolver
 * ini supaya definisi "TP yang sah untuk periode ini" hanya ada di satu tempat.
 *
 * Scope default: TP milik guru, mapel, semester efektif
 * (`COALESCE(atp_semester_id, academic_semester_id)`), tingkat/fase, tahun
 * ajaran aktif, serta status approved + is_active.
 */
class TujuanScopeService
{
    /**
     * @param  array{tingkat?:mixed, fase?:mixed, semester_id?:mixed, tahun_id?:mixed, hanya_aktif?:bool}  $scope
     * @return Builder<TujuanPembelajaran>
     */
    public function query(int $teacherId, int $subjectId, array $scope = []): Builder
    {
        $query = TujuanPembelajaran::query()
            ->tp()
            ->milikGuru($teacherId)
            ->where('mapel_id', $subjectId);

        if ($scope['hanya_aktif'] ?? true) {
            $query->aktif();
        }

        $semesterId = (int) ($scope['semester_id'] ?? 0);
        if ($semesterId > 0) {
            // Semester efektif: alokasi ATP lebih dulu, lalu semester asal TP.
            $query->semesterEfektif($semesterId);
        }

        $tingkat = trim((string) ($scope['tingkat'] ?? ''));
        $fase = strtoupper(trim((string) ($scope['fase'] ?? '')));

        if ($tingkat !== '') {
            // Sebaran/ATP adalah dokumen per kelas; TP kelas lain tidak boleh ikut.
            // Fase tetap dihormati bila dikirim: tingkat yang sama bisa punya
            // baris fase berbeda karena kesalahan input atau remedial.
            $query->where('tingkat', $tingkat);

            if ($fase !== '') {
                $query->where(fn (Builder $q) => $q->where('fase', $fase)->orWhereNull('fase'));
            }
        } elseif ($fase !== '') {
            // TP umum (tanpa tingkat) tetap boleh bila fasenya cocok atau belum diisi.
            $query->where(fn (Builder $q) => $q->where('fase', $fase)->orWhereNull('fase'));
        }

        $tahunId = (int) ($scope['tahun_id'] ?? 0);
        if ($tahunId > 0) {
            // Baris lama tanpa tahun (0/NULL) tetap berlaku seperti aturan ATP.
            $query->where(fn (Builder $q) => $q->whereNull('academic_year_id')
                ->orWhere('academic_year_id', 0)
                ->orWhere('academic_year_id', $tahunId));
        }

        return $query->orderBy('urutan')->orderBy('kode');
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return Collection<int, int>
     */
    public function ids(int $teacherId, int $subjectId, array $scope = []): Collection
    {
        return $this->query($teacherId, $subjectId, $scope)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $scope
     */
    public function hitung(int $teacherId, int $subjectId, array $scope = []): int
    {
        return $this->query($teacherId, $subjectId, $scope)->count();
    }

    /** Tahun ajaran aktif; 0 bila belum ada yang ditandai aktif. */
    public function tahunAjaranAktifId(): int
    {
        return (int) AcademicYear::query()->where('is_active', true)->value('id');
    }
}
