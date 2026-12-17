<?php

namespace App\Http\Controllers\Guru\Concerns;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AtpVersi;
use App\Models\CapaianPembelajaran;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Helper penyusunan ATP/ALUR untuk controller Tujuan AI & ATP.
 *
 * Diekstrak dari TujuanControllerBase agar base hanya memuat infrastruktur
 * HTTP (guru terpilih, validasi, filter, jalankan). Method di sini murni
 * transformasi data — tidak ada yang membaca Request.
 */
trait AtpAlurHelpers
{
    protected function susunRencanaAlur(Collection $kandidat, Collection $perKode, array $alur): array
    {
        $rencana = [];
        $dilewati = [];
        $semesterDilewati = [];
        $semesterPerTahun = [];

        foreach ($alur as $semester) {
            if (! is_array($semester)) {
                continue;
            }

            // Label dinormalisasi: "Semester Ganjil"/"GANJIL " -> "ganjil".
            $labelMentah = trim((string) ($semester['semester'] ?? ''));
            $label = $this->normLabelSemester($labelMentah);
            $labelSemester = in_array($label, ['ganjil', 'genap'], true) ? $label : null;
            $semesterIdEksplisit = (int) ($semester['semester_id'] ?? 0) ?: null;
            $urutan = 0;

            foreach ((array) ($semester['items'] ?? []) as $it) {
                if (! is_array($it)) {
                    continue;
                }

                $tp = null;
                $tpId = (int) ($it['tp_id'] ?? 0);
                if ($tpId > 0) {
                    $tp = $kandidat->firstWhere('id', $tpId);
                }
                if ($tp === null) {
                    $kode = trim((string) ($it['kode'] ?? ''));
                    $cocok = $kode !== '' ? ($perKode->get($kode) ?? collect()) : collect();
                    // Kode boleh sama antar semester — hanya terapkan bila tepat satu.
                    $tp = $cocok->count() === 1 ? $cocok->first() : null;
                }
                if ($tp === null) {
                    $dilewati[] = $it['kode'] ?? ('#'.$tpId);

                    continue;
                }

                // Urutan dinomori ulang per semester: urutan dari klien tidak
                // dipercaya karena bisa duplikat/acak, ATP menuntut runtunan.
                $urutan++;
                $data = [
                    'urutan' => $urutan,
                    'jp' => max(1, (int) $it['jp']),
                ];

                // Alokasi semester disimpan di atp_semester_id; academic_semester_id
                // (semester asal TP) tidak lagi ditimpa oleh ATP.
                $targetId = null;
                if ($semesterIdEksplisit !== null) {
                    if ((int) AcademicSemester::query()->whereKey($semesterIdEksplisit)->value('academic_year_id') === (int) $tp->academic_year_id) {
                        $targetId = $semesterIdEksplisit;
                    } else {
                        // Semester dari tahun ajaran lain tidak boleh dipasangkan ke TP ini.
                        $semesterDilewati[] = $tp->kode ?: ('#'.$tp->id);
                    }
                } elseif ($labelSemester !== null) {
                    $tahunTp = (int) $tp->academic_year_id;
                    if (! isset($semesterPerTahun[$tahunTp])) {
                        $semesterPerTahun[$tahunTp] = AcademicSemester::query()
                            ->where('academic_year_id', $tahunTp)
                            ->get(['id', 'semester'])
                            ->mapWithKeys(fn ($s) => [$this->normLabelSemester((string) $s->semester) => (int) $s->id])
                            ->all();
                    }
                    $targetId = $semesterPerTahun[$tahunTp][$labelSemester] ?? null;
                    if ($targetId === null) {
                        $semesterDilewati[] = $tp->kode ?: ('#'.$tp->id);
                    }
                } elseif ($labelMentah !== '') {
                    // Label semester tidak dikenal — dilaporkan, bukan didiamkan.
                    $semesterDilewati[] = $tp->kode ?: ('#'.$tp->id);
                }

                $data['atp_semester_id'] = $targetId;

                $rencana[] = [$tp, $data, [
                    'label' => $labelSemester,
                    'semester_id' => $targetId,
                    'alasan' => trim((string) ($it['alasan'] ?? '')),
                    'tujuan' => (string) $tp->deskripsi,
                ]];
            }
        }

        return ['rencana' => $rencana, 'dilewati' => $dilewati, 'semester_dilewati' => $semesterDilewati];
    }

    protected function normLabelSemester(string $label): string
    {
        $label = strtolower(trim($label));
        $label = trim((string) preg_replace('/^semester\s+/u', '', $label));

        return $label;
    }

    protected function scopeDariRencana(array $rencana): array
    {
        $daftar = collect($rencana)->map(fn (array $baris) => trim((string) ($baris[0]->tingkat ?? '')));
        $terisi = $daftar->filter()->unique()->values();

        if ($terisi->count() > 1) {
            throw new InvalidArgumentException('ATP harus disusun untuk satu kelas. TP pada alur berasal dari kelas '.$terisi->implode(', ').'.');
        }

        $tingkat = $terisi->first() ?: null;

        if ($tingkat !== null && $daftar->contains(fn (string $t): bool => $t === '')) {
            throw new InvalidArgumentException('ATP tidak boleh mencampur TP berkelas dengan TP umum (tanpa tingkat).');
        }

        $fase = collect($rencana)
            ->map(fn (array $baris) => strtoupper(trim((string) ($baris[0]->fase ?? ''))))
            ->filter()
            ->unique()
            ->values();

        if ($fase->count() > 1) {
            throw new InvalidArgumentException('ATP harus berada dalam satu fase. TP pada alur berasal dari fase '.$fase->implode(', ').'.');
        }

        return ['tingkat' => $tingkat, 'fase' => $fase->first()];
    }

    protected function batasiScopeAtp(Builder $query, ?string $tingkat, ?string $fase, int $tahunId): Builder
    {
        if ($tahunId > 0) {
            $query = $this->batasiTahunAjaran($query, $tahunId);
        }

        if ($tingkat !== null && $tingkat !== '') {
            $query->where('tingkat', (string) $tingkat);
        } else {
            $query->where(fn ($q) => $q->whereNull('tingkat')->orWhere('tingkat', ''));
            if ($fase !== null && $fase !== '') {
                $query->where(fn ($q) => $q->where('fase', $fase)->orWhereNull('fase'));
            }
        }

        return $query;
    }

    protected function batasiTahunAjaran(Builder $query, int $tahunId): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('academic_year_id')->orWhere('academic_year_id', 0)->orWhere('academic_year_id', $tahunId));
    }

    protected function tahunAjaranAktifId(): int
    {
        return (int) AcademicYear::query()->where('is_active', true)->value('id');
    }

    protected function scopeTingkatDariList(array $list): array
    {
        $terisi = collect($list)
            ->map(fn ($t) => trim((string) ($t['tingkat'] ?? '')))
            ->filter()
            ->unique()
            ->values();

        if ($terisi->count() > 1) {
            return [false, false];
        }

        $umum = collect($list)->contains(fn ($t) => trim((string) ($t['tingkat'] ?? '')) === '');

        return [$terisi->first() ?: null, $terisi->isNotEmpty() && $umum];
    }

    protected function susunAlurTersimpan(array $rencana): array
    {
        $cacheNama = [];
        $grup = [];

        foreach ($rencana as [$tp, $data, $meta]) {
            $key = $meta['semester_id'] !== null
                ? 'id:'.$meta['semester_id']
                : ($meta['label'] !== null ? 'label:'.$meta['label'] : 'tanpa');

            if (! isset($grup[$key])) {
                $grup[$key] = [
                    'semester' => $this->labelSemesterAlur($meta, $cacheNama),
                    'semester_id' => $meta['semester_id'],
                    'items' => [],
                ];
            }

            $grup[$key]['items'][] = [
                'tp_id' => (int) $tp->id,
                'kode' => $tp->kode,
                'jp' => (int) $data['jp'],
                'urutan' => (int) $data['urutan'],
                'alasan' => $meta['alasan'],
                'tujuan' => $meta['tujuan'],
            ];
        }

        return array_values($grup);
    }

    protected function labelSemesterAlur(array $meta, array &$cacheNama): string
    {
        if ($meta['label'] !== null) {
            return ucfirst((string) $meta['label']);
        }

        if ($meta['semester_id'] !== null) {
            $id = (int) $meta['semester_id'];
            if (! array_key_exists($id, $cacheNama)) {
                $cacheNama[$id] = AcademicSemester::query()->whereKey($id)->value('semester');
            }
            $nama = $this->normLabelSemester((string) $cacheNama[$id]);
            if ($nama !== '') {
                return ucfirst($nama);
            }
        }

        return 'Tanpa Semester';
    }

    protected function arsipkanVersiAktif(int $teacherId, int $mapelId, ?string $tingkat, ?string $fase, ?int $kecualiId = null): void
    {
        AtpVersi::query()
            ->where('teacher_id', $teacherId)
            ->where('subject_id', $mapelId)
            ->where('status', 'applied')
            ->when($kecualiId !== null, fn ($q) => $q->whereKeyNot($kecualiId))
            ->where(function ($q) use ($tingkat) {
                if ($tingkat !== null && $tingkat !== '') {
                    $q->where('tingkat', (string) $tingkat);
                } else {
                    $q->where(fn ($q2) => $q2->whereNull('tingkat')->orWhere('tingkat', ''));
                }
            })
            ->where(function ($q) use ($fase) {
                if ($fase !== null && $fase !== '') {
                    $q->where('fase', $fase);
                } else {
                    $q->where(fn ($q2) => $q2->whereNull('fase')->orWhere('fase', ''));
                }
            })
            ->update(['status' => 'arsip']);
    }

    protected function simpanVersiAtp(int $teacherId, int $mapelId, ?string $fase, ?string $tingkat, int $totalJp, array $alur, ?int $userId, ?string $nama = null, string $status = 'applied'): ?AtpVersi
    {
        try {
            return DB::transaction(function () use ($teacherId, $mapelId, $fase, $tingkat, $totalJp, $alur, $userId, $nama, $status) {
                if ($status === 'applied') {
                    $this->arsipkanVersiAktif($teacherId, $mapelId, $tingkat, $fase);
                }

                $mapelNama = Subject::query()->whereKey($mapelId)->value('name') ?: 'Mapel';
                $labelKelas = $tingkat !== null && $tingkat !== '' ? ' Kelas '.$tingkat : '';
                $labelStatus = $status === 'draft' ? ' (Draft)' : '';

                return AtpVersi::create([
                    'teacher_id' => $teacherId,
                    'subject_id' => $mapelId,
                    'nama' => trim((string) $nama) ?: 'ATP '.$mapelNama.$labelKelas.$labelStatus.' '.now()->format('d/m/Y H:i'),
                    'status' => $status,
                    'fase' => $fase,
                    'tingkat' => $tingkat !== null && $tingkat !== '' ? (string) $tingkat : null,
                    'total_jp' => $totalJp,
                    'alur' => $alur,
                    'user_id' => $userId,
                ]);
            });
        } catch (\Throwable $e) {
            Log::warning('Gagal menyimpan versi ATP: '.$e->getMessage());

            return null;
        }
    }

    protected function konteksCpMaster(?Subject $mapel, string $fase, string $tingkat = ''): string
    {
        if (! $mapel) {
            return '';
        }

        $rows = CapaianPembelajaran::master()
            ->where('mapel_id', $mapel->id)
            ->where('is_active', true)
            ->when($fase !== '', fn ($q) => $q->untukFase($fase))
            ->when($tingkat !== '', fn ($q) => $q->untukKelas($tingkat))
            // Urutan deterministik agar limit tidak membuang CP secara acak.
            ->orderBy('kode')
            ->orderBy('id')
            // Batas longgar: elemen CP resmi bisa lebih dari segelintir — prompt
            // yang terpotong diam-diam membuat AI kehilangan rujukan CP.
            ->limit(40)
            ->get(['kode', 'elemen_cp', 'deskripsi']);

        if ($rows->isEmpty()) {
            return '';
        }

        return $rows->map(function ($row) {
            $prefix = trim(($row->kode ? "[{$row->kode}] " : '').($row->elemen_cp ? "Elemen {$row->elemen_cp}: " : ''));

            return '- '.$prefix.trim((string) $row->deskripsi);
        })->implode("\n");
    }
}
