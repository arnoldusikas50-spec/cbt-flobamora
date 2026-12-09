<?php

namespace App\Services\Kurikulum;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Kurikulum\TujuanPembelajaran;
use Illuminate\Support\Collection;

/**
 * Laporan ketercapaian Tujuan Pembelajaran (TP) per murid dan rekap per TP
 * dari hasil pengerjaan CBT (Bagian II §8).
 */
class KetercapaianTpService
{
    /**
     * @return array{rekap_tp: list<array<string, mixed>>, per_murid: list<array<string, mixed>>}
     */
    public function laporanUntukJadwal(ExamSchedule $schedule, int $ambangTuntas = 75): array
    {
        $attempts = ExamAttempt::query()
            ->with(['student:id,name,nis,classroom_id', 'student.classroom:id,name'])
            ->where('exam_schedule_id', $schedule->id)
            ->whereNotNull('finished_at')
            ->get();

        if ($attempts->isEmpty()) {
            return ['rekap_tp' => [], 'per_murid' => []];
        }

        $answers = ExamAnswer::query()
            ->with(['question:id,tujuan_pembelajaran_id,weight'])
            ->whereIn('exam_attempt_id', $attempts->pluck('id'))
            ->whereHas('question', fn ($q) => $q->whereNotNull('tujuan_pembelajaran_id'))
            ->get();

        $tpIds = $answers->pluck('question.tujuan_pembelajaran_id')->filter()->unique()->values()->all();
        $tpMap = TujuanPembelajaran::query()->tp()->whereIn('id', $tpIds)->get(['id', 'kode', 'deskripsi'])->keyBy('id');

        $byAttempt = $answers->groupBy('exam_attempt_id');
        $agregatTp = [];
        $perMurid = [];

        foreach ($attempts as $attempt) {
            $jawaban = $byAttempt->get($attempt->id, collect());
            $capaianMurid = [];

            foreach ($jawaban->groupBy(fn (ExamAnswer $a) => (int) $a->question?->tujuan_pembelajaran_id) as $tpId => $grup) {
                $maks = (float) $grup->sum(fn (ExamAnswer $a) => (float) ($a->question?->weight ?: 1));
                $skor = (float) $grup->sum(fn (ExamAnswer $a) => (float) ($a->score ?? ($a->is_correct ? ($a->question?->weight ?: 1) : 0)));
                $persen = $maks > 0 ? round(($skor / $maks) * 100, 1) : 0.0;
                $tuntas = $persen >= $ambangTuntas;

                $capaianMurid[] = [
                    'tp_id' => $tpId,
                    'kode_tp' => $tpMap->get($tpId)?->kode ?? '-',
                    'persentase' => $persen,
                    'tuntas' => $tuntas,
                ];

                $agregatTp[$tpId]['total_murid'] = ($agregatTp[$tpId]['total_murid'] ?? 0) + 1;
                $agregatTp[$tpId]['tuntas'] = ($agregatTp[$tpId]['tuntas'] ?? 0) + ($tuntas ? 1 : 0);
                $agregatTp[$tpId]['akumulasi_persen'] = ($agregatTp[$tpId]['akumulasi_persen'] ?? 0.0) + $persen;
            }

            $perMurid[] = [
                'student_id' => $attempt->student_id,
                'nama' => $attempt->student?->name ?? '-',
                'nis' => $attempt->student?->nis ?? '-',
                'kelas' => $attempt->student?->classroom?->name ?? '-',
                'nilai_akhir' => round((float) ($attempt->final_score ?? $attempt->score ?? 0), 2),
                'capaian_tp' => $capaianMurid,
            ];
        }

        $rekapTp = [];
        foreach ($agregatTp as $tpId => $stat) {
            $total = max(1, (int) $stat['total_murid']);
            $rekapTp[] = [
                'tp_id' => $tpId,
                'kode_tp' => $tpMap->get($tpId)?->kode ?? '-',
                'deskripsi' => $tpMap->get($tpId)?->deskripsi ?? '-',
                'jumlah_murid' => $stat['total_murid'],
                'jumlah_tuntas' => $stat['tuntas'],
                'persen_ketuntasan' => round(($stat['tuntas'] / $total) * 100, 1),
                'rata_capaian' => round($stat['akumulasi_persen'] / $total, 1),
            ];
        }

        return [
            'rekap_tp' => $rekapTp,
            'per_murid' => $perMurid,
        ];
    }
}
