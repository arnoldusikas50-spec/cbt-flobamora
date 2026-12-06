<?php

namespace App\Services\Kurikulum;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Question;
use App\Models\QuestionBank;
use Illuminate\Support\Collection;

/**
 * Merakit asesmen sumatif, kisi-kisi, remedial, dan pengayaan untuk Modul Ajar
 * langsung dari QuestionBank / Question yang sudah ada serta hasil CBT siswa.
 */
class ModulAsesmenBuilder
{
    /**
     * Rakit soal sumatif & kisi-kisi berdasarkan blueprint komposisi TP × bentuk × level.
     *
     * @param  array<int, array{tp_id: int, question_type?: string, bloom_level?: string, jumlah: int}>  $komposisi
     * @return array{terpilih: Collection<int, Question>, kisi_kisi: list<array<string, mixed>>, kekurangan: list<array<string, mixed>>}
     */
    public function rakitDariBlueprint(ModulAjar $modul, array $komposisi): array
    {
        $modul->loadMissing('modulTp.tujuanPembelajaran');
        $tpMap = $modul->modulTp->keyBy('tujuan_pembelajaran_id');

        $terpilih = collect();
        $kisiKisi = [];
        $kekurangan = [];
        $terpakaiIds = [];
        $nomor = 1;

        foreach ($komposisi as $baris) {
            $tpId = (int) ($baris['tp_id'] ?? 0);
            $jumlah = max(1, (int) ($baris['jumlah'] ?? 1));
            $type = $baris['question_type'] ?? null;
            $level = $baris['bloom_level'] ?? null;

            $query = Question::query()
                ->where('tujuan_pembelajaran_id', $tpId)
                ->where('tampilkan', true)
                ->whereHas('questionBank', fn ($q) => $q->where('subject_id', $modul->subject_id)->where('is_active', true));

            if ($modul->question_bank_id) {
                $query->where('question_bank_id', $modul->question_bank_id);
            }
            if ($type) {
                $query->where('question_type', $type);
            }
            if ($level) {
                $query->where('bloom_level', $level);
            }
            if ($terpakaiIds !== []) {
                $query->whereNotIn('id', $terpakaiIds);
            }

            $butir = $query->orderBy('id')->limit($jumlah)->get();
            foreach ($butir as $q) {
                $terpakaiIds[] = $q->id;
                $terpilih->push($q);

                $tp = $tpMap->get($tpId)?->tujuanPembelajaran;
                $kisiKisi[] = [
                    'nomor' => $nomor++,
                    'question_id' => $q->id,
                    'tp_id' => $tpId,
                    'kode_tp' => $tp?->kode ?? '-',
                    'tujuan_pembelajaran' => $tp?->deskripsi ?? '-',
                    'materi' => $tp?->materi_esensial ?: ($tp?->materi_pokok ?: '-'),
                    'indikator' => $q->competency_target ?: '-',
                    'level_bloom' => $q->bloom_level ?: ($level ?: '-'),
                    'bentuk' => $q->question_type?->value ?? (string) $q->question_type,
                ];
            }

            if ($butir->count() < $jumlah) {
                $kekurangan[] = [
                    'tp_id' => $tpId,
                    'question_type' => $type,
                    'bloom_level' => $level,
                    'diminta' => $jumlah,
                    'tersedia' => $butir->count(),
                    'kurang' => $jumlah - $butir->count(),
                ];
            }
        }

        return [
            'terpilih' => $terpilih,
            'kisi_kisi' => $kisiKisi,
            'kekurangan' => $kekurangan,
        ];
    }

    /**
     * Ambil soal remedial (C1-C2 / mudah) dan pengayaan (C4-C6 / sulit) dari Bank Soal.
     *
     * @return array{remedial: Collection<int, Question>, pengayaan: Collection<int, Question>}
     */
    public function ambilSoalRemedialDanPengayaan(ModulAjar $modul, int $limitPerJenis = 5): array
    {
        $tpIds = $modul->modulTp()->pluck('tujuan_pembelajaran_id')->all();
        if ($tpIds === []) {
            return ['remedial' => collect(), 'pengayaan' => collect()];
        }

        $base = Question::query()
            ->whereIn('tujuan_pembelajaran_id', $tpIds)
            ->where('tampilkan', true)
            ->whereHas('questionBank', fn ($q) => $q->where('subject_id', $modul->subject_id)->where('is_active', true));

        $remedial = (clone $base)
            ->where(fn ($q) => $q->whereIn('bloom_level', ['C1', 'C2'])->orWhere('difficulty', '<=', 2))
            ->limit($limitPerJenis)
            ->get();

        $pengayaan = (clone $base)
            ->where(fn ($q) => $q->whereIn('bloom_level', ['C4', 'C5', 'C6'])->orWhere('difficulty', '>=', 4))
            ->limit($limitPerJenis)
            ->get();

        return [
            'remedial' => $remedial,
            'pengayaan' => $pengayaan,
        ];
    }

    /**
     * Bangun tabel analisis remedial & pengayaan otomatis dari hasil ujian CBT siswa
     * (dikelompokkan per tujuan_pembelajaran_id dan dibandingkan terhadap KKTP modul).
     *
     * @return list<array<string, mixed>>
     */
    public function analisisRemedialDariCbt(ModulAjar $modul, ?QuestionBank $bank = null): array
    {
        $bankId = $bank?->id ?? $modul->question_bank_id;
        if (! $bankId) {
            return [];
        }

        $kktp = (int) ($modul->kktp ?: 75);
        $tpIds = $modul->modulTp()->pluck('tujuan_pembelajaran_id')->all();

        $attempts = ExamAttempt::query()
            ->with(['student:id,name,nis,classroom_id'])
            ->whereHas('examSchedule', fn ($q) => $q->where('question_bank_id', $bankId))
            ->when($modul->classroom_id, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', $modul->classroom_id)))
            ->whereNotNull('finished_at')
            ->get();

        if ($attempts->isEmpty()) {
            return [];
        }

        $answersByAttempt = ExamAnswer::query()
            ->with(['question:id,tujuan_pembelajaran_id,weight'])
            ->whereIn('exam_attempt_id', $attempts->pluck('id'))
            ->whereHas('question', fn ($q) => $tpIds !== [] ? $q->whereIn('tujuan_pembelajaran_id', $tpIds) : $q->whereNotNull('tujuan_pembelajaran_id'))
            ->get()
            ->groupBy('exam_attempt_id');

        $baris = [];
        foreach ($attempts as $attempt) {
            $nilai = (float) ($attempt->final_score ?? $attempt->score ?? 0);
            $jawaban = $answersByAttempt->get($attempt->id, collect());

            $tpBelumDikuasai = $jawaban
                ->groupBy(fn (ExamAnswer $a) => (int) $a->question?->tujuan_pembelajaran_id)
                ->filter(function (Collection $grup) {
                    $maks = (float) $grup->sum(fn (ExamAnswer $a) => (float) ($a->question?->weight ?: 1));
                    $skor = (float) $grup->sum(fn (ExamAnswer $a) => (float) ($a->score ?? ($a->is_correct ? ($a->question?->weight ?: 1) : 0)));

                    return $maks > 0 && (($skor / $maks) * 100) < 70;
                })
                ->keys()
                ->values()
                ->all();

            $kategori = $nilai < $kktp ? 'remedial' : 'pengayaan';

            $baris[] = [
                'student_id' => $attempt->student_id,
                'nama_murid' => $attempt->student?->name ?? '-',
                'nis' => $attempt->student?->nis ?? '-',
                'nilai' => round($nilai, 2),
                'kktp' => $kktp,
                'kategori' => $kategori,
                'tp_belum_dikuasai_ids' => $tpBelumDikuasai,
                'bentuk_pelaksanaan' => $kategori === 'remedial'
                    ? (count($tpBelumDikuasai) > 1 ? 'Pendampingan & pembelajaran ulang terstruktur' : 'Tutor sebaya & tugas terbimbing')
                    : 'Pengayaan analisis kasus HOTS',
            ];
        }

        return $baris;
    }
}
