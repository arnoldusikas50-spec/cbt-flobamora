<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\QuestionType;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\Question;
use App\Models\QuestionBank;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/**
 * Penjaga bersama bank soal: kepemilikan, kunci jadwal aktif, deadline pengisian,
 * kuota kartu soal, dan kesesuaian Tujuan Pembelajaran. Dipakai oleh semua
 * controller QuestionBank* supaya aturan ini tidak tersebar dan tidak terlupakan.
 *
 * canAccessBank() mendelegasikan ke QuestionBankPolicy (satu rumah aturan).
 */
trait MenjagaBankSoal
{
    protected function isBankLockedBySchedule(QuestionBank $bank): bool
    {
        return $bank->examSchedules()
            ->where('status', 'active')
            ->exists();
    }

    /**
     * Cari bank lewat id klien lalu pasang gerbang kepemilikan — dipakai semua jalur
     * baca/tulis yang berbasis id bank, supaya tidak ada lagi titik yang lupa memeriksa.
     */
    protected function bankBerwenang(int $id, array $with = []): QuestionBank
    {
        $bank = $this->temukanBank($id, $with);

        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );

        return $bank;
    }

    /**
     * Versi yang boleh mengembalikan null, untuk jalur yang memang menangani bank
     * tanpa kartu induk (mis. generator soal AI tanpa bank).
     */
    protected function bankBerwenangJikaAda(?int $id, array $with = []): ?QuestionBank
    {
        if ($id === null || $id <= 0) {
            return null;
        }

        $bank = $this->temukanBank($id, $with, throws: false);

        if ($bank === null) {
            return null;
        }

        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );

        return $bank;
    }

    private function temukanBank(int $id, array $with, bool $throws = true): ?QuestionBank
    {
        $query = QuestionBank::with($with);

        return $throws ? $query->findOrFail($id) : $query->find($id);
    }

    /**
     * Cek hak akses guru/panitia terhadap bank soal — delegasi ke QuestionBankPolicy
     * supaya aturan kepemilikan hanya punya satu rumah (dipakai juga controller lain).
     */
    protected function canAccessBank(QuestionBank $bank): bool
    {
        return app(\App\Policies\QuestionBankPolicy::class)->view(auth()->user(), $bank);
    }

    /**
     * Penolakan tulis setelah deadline pengisian soal lewat — port
     * Cbtbanksoal::validateDeadline CI4. Hanya guru yang dibatasi; admin dan panitia
     * tetap bisa menulis supaya bisa memperbaiki isi paket yang sudah kedaluwarsa.
     *
     * Mengembalikan response JSON 422, atau null bila penulisan diizinkan.
     */
    protected function tolakLewatiDeadline(): ?JsonResponse
    {
        $user = auth()->user();

        if (! $user || $user->hasRole(['admin', 'panitia']) || ! $user->hasRole('guru')) {
            return null;
        }

        $info = AppSetting::instance()->infoDeadlineBankSoal();

        if (! ($info['has_deadline'] && $info['is_expired'])) {
            return null;
        }

        $batas = Carbon::parse($info['deadline_waktu'])->format('d M Y H:i');
        $pesan = "Maaf, deadline pengisian bank soal telah berakhir ({$batas}). Silakan hubungi administrator untuk informasi lebih lanjut.";

        return response()->json([
            'success' => false,
            'status' => false,
            'message' => $pesan,
        ], 422);
    }

    /**
     * Rencana kuota per bucket jenis soal dari kartu soal yang menaut bank ini.
     * Satu-satunya sumber kuota untuk bank tertaut kartu; null bila bank tidak
     * tertaut kartu (bank mandiri tidak punya batas rencana).
     *
     * @return array<string, int>|null
     */
    protected function rencanaKuotaBank(QuestionBank $bank): ?array
    {
        $kartu = $bank->kartu_soal_id ? $bank->kartuSoal : null;

        return $kartu ? $kartu->plannedCountsByType() : null;
    }

    /**
     * Jumlah butir tersimpan per bucket kuota (pg/pgk/jodohkan/isian/esai).
     *
     * @return array<string, int>
     */
    protected function isiKuotaPerBucket(QuestionBank $bank): array
    {
        return Question::where('question_bank_id', $bank->id)
            ->get(['question_type'])
            ->countBy(fn ($q) => Kartusoal::quotaKey(QuestionBank::tipeNilai($q->question_type)))
            ->all();
    }

    /**
     * Kuota butir per jenis soal dari kartu soal (port CI4 getPlannedQuotaByJenis +
     * ensurePlannedQuotaAvailable). Berlaku untuk SEMUA role pada bank yang terikat
     * kartu soal — rencana kartu adalah batas jumlah butir bank, bukan sekadar
     * panduan untuk guru.
     * Mengembalikan pesan penolakan, atau null bila penambahan diizinkan.
     */
    protected function quotaViolation(QuestionBank $bank, QuestionType $type, int $requested = 1, ?int $ignoreQuestionId = null): ?string
    {
        $rencana = $this->rencanaKuotaBank($bank);

        if ($rencana === null) {
            return null;
        }

        $bucket = Kartusoal::quotaKey($type->value);
        $planned = $rencana[$bucket] ?? 0;

        if ($planned <= 0) {
            return 'Jenis soal ini belum memiliki item rencana pada Kartu Soal.';
        }

        $satuBucket = $bucket === 'pgk' ? ['pgk', 'pgkk'] : [$type->value];

        $existing = $bank->questions()
            ->whereIn('question_type', $satuBucket)
            ->when($ignoreQuestionId, fn ($q) => $q->whereKeyNot($ignoreQuestionId))
            ->count();

        if ($existing + $requested > $planned) {
            return "Kuota soal jenis ini sudah penuh sesuai Kartu Soal (rencana: {$planned}, terisi: {$existing}).";
        }

        return null;
    }

    /**
     * Tujuan Pembelajaran hanya boleh dipakai pada bank soal dengan mapel dan periode
     * yang sama serta masih aktif (CI4 mengikat TP ke id_mapel + semester aktif).
     *
     * Tingkat kelas ikut diperiksa seperti pada jalur kartu soal
     * (KartusoalValidasiService::tujuanQuery): TP bertingkat hanya sah untuk bank
     * dengan level yang sama; bank tertaut kartu memakai level kartu bila level
     * bank sendiri kosong.
     */
    protected function tujuanValidForBank(QuestionBank $bank, int $tujuanId): bool
    {
        $tujuan = CapaianPembelajaran::find($tujuanId);

        if (! $tujuan || ! $tujuan->bolehUntuk(
            $bank->subject_id ?: null,
            $bank->academic_year_id ?: null,
            $bank->academic_semester_id ?: null
        )) {
            return false;
        }

        if (! CapaianPembelajaran::whereKey($tujuanId)
            ->dipakaiOleh($bank->teacher_id ? (int) $bank->teacher_id : null)
            ->exists()) {
            return false;
        }

        $level = trim((string) ($bank->level ?? ''));

        if ($level === '' && $bank->kartu_soal_id) {
            $level = trim((string) ($bank->kartuSoal?->level ?? ''));
        }

        if ($level === '') {
            return true;
        }

        return CapaianPembelajaran::cocokUntukKelas($tujuan->tingkat, $tujuan->fase, $level);
    }

    /* ------------------------------------------------------------------
     | Impor soal dari Word (.docx) — port CI4 Cbtbanksoal::uploadSoal
     | Format body: soal[<jenis>][<nomor>][...] (identik CI4)
     ------------------------------------------------------------------ */
}
