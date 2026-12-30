<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Support\SurveiDimensi;

/**
 * Menghitung profil kecenderungan Survei Karakter & Survei Lingkungan Belajar (Sulingjar)
 * tanpa istilah benar/salah, lulus/tidak lulus, ataupun KKM.
 * Mendukung reverse coding otomatis untuk pernyataan berarah `negatif` serta filter per kelas.
 */
class SurveiProfilService
{
    /**
     * Hitung ringkasan profil satu bank survei pada satu jadwal ujian.
     *
     * @return array<string, mixed>
     */
    public function ringkasanJadwalBank(ExamSchedule $schedule, QuestionBank $bank, ?int $classroomId = null): array
    {
        $questions = Question::query()
            ->where('question_bank_id', $bank->id)
            ->orderBy('number')
            ->get();

        $questionIds = $questions->pluck('id')->all();

        $attemptScope = ExamAttempt::query()
            ->where('exam_schedule_id', $schedule->id)
            ->when($classroomId, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', $classroomId)));

        $totalPeserta = (clone $attemptScope)->count();

        $answers = $questionIds === []
            ? collect()
            : ExamAnswer::query()
                ->whereIn('question_id', $questionIds)
                ->whereHas('examAttempt', function ($q) use ($schedule, $classroomId) {
                    $q->where('exam_schedule_id', $schedule->id);
                    if ($classroomId) {
                        $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', $classroomId));
                    }
                })
                ->get(['exam_attempt_id', 'question_id', 'answer']);

        $totalResponden = $answers->pluck('exam_attempt_id')->unique()->count();
        $partisipasiPersen = $totalPeserta > 0 ? round(($totalResponden / $totalPeserta) * 100, 1) : ($totalResponden > 0 ? 100.0 : 0.0);
        $answersByQuestion = $answers->groupBy('question_id');

        $dimensiAgg = [];
        $butirSummary = [];
        $indikatorYaTidak = [];
        $globalSum = 0.0;
        $globalCount = 0;

        foreach ($questions as $q) {
            $tipeValue = $q->question_type instanceof QuestionType ? $q->question_type->value : (string) $q->question_type;
            $isYaTidak = $tipeValue === QuestionType::YA_TIDAK->value;

            $opsiList = $q->opsiSurveiNormal();
            $opsiMap = [];
            $indeksList = [];
            foreach ($opsiList as $o) {
                $opsiMap[$o['kode']] = $o;
                if ($o['indeks'] !== null) {
                    $indeksList[] = $o['indeks'];
                }
            }
            $minIdx = $indeksList !== [] ? min($indeksList) : 1;
            $maxIdx = $indeksList !== [] ? max($indeksList) : 4;

            $qAnswers = $answersByQuestion->get($q->id, collect());
            $counts = [];
            foreach ($opsiList as $o) {
                $counts[$o['kode']] = 0;
            }

            $sumIndeks = 0.0;
            $countIndeks = 0;

            foreach ($qAnswers as $ans) {
                $raw = $ans->answer;
                $kode = is_array($raw) ? (string) ($raw[0] ?? '') : (string) ($raw ?? '');
                $kode = strtoupper(trim($kode));
                if ($kode === '') {
                    continue;
                }

                if (array_key_exists($kode, $counts)) {
                    $counts[$kode]++;
                }

                // Butir Ya/Tidak dilaporkan sebagai persentase kejadian tersendiri,
                // sehingga tidak ikut dijumlahkan ke rata-rata indeks skala 1-4.
                if ($isYaTidak) {
                    continue;
                }

                $indeks = $opsiMap[$kode]['indeks'] ?? null;
                if ($indeks !== null) {
                    // Reverse coding untuk pernyataan negatif agar profil tetap konsisten positif.
                    if ($q->arah_pernyataan === 'negatif') {
                        $indeks = ($minIdx + $maxIdx) - $indeks;
                    }
                    $sumIndeks += $indeks;
                    $countIndeks++;
                    $globalSum += $indeks;
                    $globalCount++;
                }
            }

            $totalJawabButir = array_sum($counts);
            $dimKode = (string) ($q->dimensi_survei ?: 'umum');
            $dimLabel = SurveiDimensi::labelDimensi($dimKode, $bank->kategori_bank);

            $opsiStat = [];
            $jumlahYa = 0;
            foreach ($opsiList as $o) {
                $jml = $counts[$o['kode']] ?? 0;
                if ($isYaTidak && mb_strtolower(trim($o['label'])) === 'ya') {
                    $jumlahYa += $jml;
                }
                $opsiStat[] = [
                    'kode' => $o['kode'],
                    'label' => $o['label'],
                    'jumlah' => $jml,
                    'persen' => $totalJawabButir > 0 ? round(($jml / $totalJawabButir) * 100, 1) : 0.0,
                ];
            }

            if ($isYaTidak) {
                $persenYa = $totalJawabButir > 0 ? round(($jumlahYa / $totalJawabButir) * 100, 1) : 0.0;
                $persenTidak = $totalJawabButir > 0 ? round(100 - $persenYa, 1) : 0.0;

                $indikator = [
                    'id' => (int) $q->id,
                    'number' => (int) $q->number,
                    'dimensi' => $dimKode,
                    'dimensi_label' => $dimLabel,
                    'arah' => (string) ($q->arah_pernyataan ?: 'positif'),
                    'content' => (string) $q->content,
                    'tipe' => $tipeValue,
                    'is_ya_tidak' => true,
                    'total_jawaban' => $totalJawabButir,
                    'rata_rata' => null,
                    'jumlah_ya' => $jumlahYa,
                    'persen_ya' => $persenYa,
                    'persen_tidak' => $persenTidak,
                    'opsi' => $opsiStat,
                ];

                $indikatorYaTidak[] = $indikator;
                $butirSummary[] = $indikator;

                continue;
            }

            $rataButir = $countIndeks > 0 ? round($sumIndeks / $countIndeks, 2) : 0.0;

            if (! isset($dimensiAgg[$dimKode])) {
                $dimensiAgg[$dimKode] = [
                    'kode' => $dimKode,
                    'nama' => $dimLabel,
                    'jumlah_butir' => 0,
                    'sum_indeks' => 0.0,
                    'count_indeks' => 0,
                    'distribusi' => [],
                ];
            }
            $dimensiAgg[$dimKode]['jumlah_butir']++;
            $dimensiAgg[$dimKode]['sum_indeks'] += $sumIndeks;
            $dimensiAgg[$dimKode]['count_indeks'] += $countIndeks;

            foreach ($opsiStat as $os) {
                $dimensiAgg[$dimKode]['distribusi'][$os['label']] = ($dimensiAgg[$dimKode]['distribusi'][$os['label']] ?? 0) + $os['jumlah'];
            }

            $butirSummary[] = [
                'id' => (int) $q->id,
                'number' => (int) $q->number,
                'dimensi' => $dimKode,
                'dimensi_label' => $dimLabel,
                'arah' => (string) ($q->arah_pernyataan ?: 'positif'),
                'content' => (string) $q->content,
                'tipe' => $tipeValue,
                'is_ya_tidak' => false,
                'total_jawaban' => $totalJawabButir,
                'rata_rata' => $rataButir,
                'persen_ya' => null,
                'opsi' => $opsiStat,
            ];
        }

        $dimensiList = [];
        foreach ($dimensiAgg as $d) {
            $rata = $d['count_indeks'] > 0 ? round($d['sum_indeks'] / $d['count_indeks'], 2) : 0.0;
            $dimensiList[] = [
                'kode' => $d['kode'],
                'nama' => $d['nama'],
                'jumlah_butir' => $d['jumlah_butir'],
                'jumlah_jawaban' => $d['count_indeks'],
                'rata_rata' => $rata,
                'kategori' => SurveiDimensi::kategoriProfil($rata),
                'distribusi' => $d['distribusi'],
            ];
        }

        $rataKeseluruhan = $globalCount > 0 ? round($globalSum / $globalCount, 2) : 0.0;

        return [
            'bank' => [
                'id' => (int) $bank->id,
                'code' => (string) $bank->code,
                'name' => (string) $bank->name,
                'kategori' => (string) $bank->kategori_bank,
                'label' => SurveiDimensi::labelKategori($bank->kategori_bank),
            ],
            'total_peserta' => $totalPeserta,
            'total_responden' => $totalResponden,
            'partisipasi_persen' => $partisipasiPersen,
            'rata_keseluruhan' => $rataKeseluruhan,
            'kategori_keseluruhan' => SurveiDimensi::kategoriProfil($rataKeseluruhan),
            'dimensi' => $dimensiList,
            'indikator_ya_tidak' => $indikatorYaTidak,
            'butir' => $butirSummary,
        ];
    }
}
