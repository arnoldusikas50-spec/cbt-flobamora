<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\QuestionType;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\QuestionBank;
use App\Policies\QuestionBankPolicy;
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
        return app(QuestionBankPolicy::class)->terkunci($bank);
    }

    /**
     * Cari bank lewat id klien lalu pasang gerbang kepemilikan — dipakai semua jalur
     * baca/tulis yang berbasis id bank, supaya tidak ada lagi titik yang lupa memeriksa.
     */
    protected function bankBerwenang(int $id, array $with = []): QuestionBank
    {
        $bank = $this->temukanBank($id, $with);

        $this->pastikanBolehAkses($bank);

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

        $this->pastikanBolehAkses($bank);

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
        return app(QuestionBankPolicy::class)->view(auth()->user(), $bank);
    }

    /**
     * Gerbang 403 yang dipakai bersama oleh bankBerwenang dan bankBerwenangJikaAda.
     */
    private function pastikanBolehAkses(QuestionBank $bank): void
    {
        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );
    }

    /**
     * Catat jejak audit perubahan butir soal. Kegagalan audit tidak boleh
     * menggagalkan proses simpan.
     */
    protected function catatAuditButir(Question $question, string $aksi = 'CREATE', ?string $detail = null): void
    {
        try {
            QuestionAudit::create([
                'question_id' => $question->id,
                'user_id' => auth()->id(),
                'aksi' => $aksi,
                'detail' => $detail ?? ('Butir #' . $question->number . ' bank ' . ($question->questionBank?->code ?? '-')),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Audit gagal tidak boleh menggagalkan simpan.
        }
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

    /**
     * Cari satu item kisi-kisi kartu soal tertaut yang cocok dengan slot (tipe, nomor)
     * di editor atau generator AI. Hanya membaca dari kartu soal yang tertaut ke bank.
     */
    protected function resolveKartuItemUntukSlot(
        QuestionBank $bank,
        int $legacyType,
        int $nomor,
        ?int $kartuItemId = null,
        ?int $questionId = null
    ): ?KartusoalItem {
        if (! $bank->kartu_soal_id) {
            return null;
        }

        $kartu = $bank->relationLoaded('kartuSoal')
            ? $bank->kartuSoal
            : $bank->kartuSoal()->with(['items.tujuanPembelajaran', 'items.soal'])->first();

        if (! $kartu) {
            return null;
        }

        $items = $kartu->relationLoaded('items')
            ? $kartu->items
            : $kartu->items()->with(['tujuanPembelajaran', 'soal'])->get();

        if ($kartuItemId !== null && $kartuItemId > 0) {
            $cocokId = $items->first(fn (KartusoalItem $item) => (int) $item->id === $kartuItemId);
            if ($cocokId) {
                return $cocokId;
            }
        }

        if ($questionId !== null && $questionId > 0) {
            $cocokSoal = $items->first(fn (KartusoalItem $item) => (int) ($item->soal_id ?? 0) === $questionId);
            if ($cocokSoal) {
                return $cocokSoal;
            }
        }

        $targetType = QuestionType::fromLegacy($legacyType)?->value ?? 'pg';
        $targetBucket = Kartusoal::quotaKey($targetType);

        $sejenis = $items
            ->filter(fn (KartusoalItem $item): bool => Kartusoal::quotaKey($item->resolved_question_type) === $targetBucket)
            ->sortBy('nomor')
            ->values();

        // Prioritas 1: cocok tepat pada nomor kartu soal.
        $cocokNomor = $sejenis->first(fn (KartusoalItem $item): bool => (int) $item->nomor === $nomor);
        if ($cocokNomor) {
            return $cocokNomor;
        }

        // Prioritas 2: bila editor membuka grid lokal 1..N untuk PGK/Jodohkan/Isian/Uraian
        // sedangkan kartu soal memakai penomoran global (mis. 21..40), ambil item ke-$nomor
        // pada jenis soal tersebut.
        if ($nomor >= 1 && $sejenis->has($nomor - 1)) {
            return $sejenis->get($nomor - 1);
        }

        return null;
    }

    /**
     * Ekstrak metadata TP, indikator soal, materi, dan level kognitif dari item
     * kartu soal untuk pratinjau editor dan prompt AI. TP yang tidak sah untuk bank
     * dikosongkan agar tidak ikut terkirim atau tersimpan.
     *
     * @return array<string, mixed>
     */
    protected function ekstrakMetaKartuItem(KartusoalItem $item, QuestionBank $bank): array
    {
        $tujuanId = (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id);
        $tp = null;

        if ($tujuanId > 0 && $this->tujuanValidForBank($bank, $tujuanId)) {
            $tp = ($item->relationLoaded('tujuanPembelajaran')
                && $item->tujuanPembelajaran
                && (int) $item->tujuanPembelajaran->id === $tujuanId)
                ? $item->tujuanPembelajaran
                : CapaianPembelajaran::find($tujuanId);
        }

        $tpKode = $tp ? trim((string) ($tp->kode ?? '')) : '';
        $tpDeskripsi = $tp ? trim((string) ($tp->deskripsi ?? '')) : '';
        $tpFull = trim(($tpKode !== '' ? $tpKode.' — ' : '').$tpDeskripsi);

        return [
            'item_id' => (int) $item->id,
            'soal_id' => $item->soal_id ? (int) $item->soal_id : null,
            'nomor' => (int) $item->nomor,
            'question_type' => (string) $item->resolved_question_type,
            'materi' => trim((string) ($item->materi ?? '')),
            'indikator_soal' => trim((string) ($item->indikator_soal ?? '')),
            'level_kognitif' => strtoupper(trim((string) ($item->level_kognitif ?? ''))),
            'tingkat_kesulitan' => $item->tingkat_kesulitan ? (int) $item->tingkat_kesulitan : null,
            'tujuan_id' => $tp ? (int) $tp->id : 0,
            'tp_kode' => $tpKode,
            'tp_deskripsi' => $tpDeskripsi,
            'tp_full' => $tpFull,
        ];
    }

    /**
     * Tautkan item kartu soal ke butir soal bank dengan aman terhadap constraint
     * unik (kartu_soal_id, bank_id, soal_id) untuk semua jenis soal.
     */
    protected function tautkanKartuItemKeSoal(
        KartusoalItem $item,
        QuestionBank $bank,
        Question $question,
        bool $izinkanPindahBank = false
    ): bool {
        if ($item->soal_id && (int) $item->soal_id !== (int) $question->id && ! $izinkanPindahBank) {
            return false;
        }

        $sudahTertautLain = KartusoalItem::where('kartu_soal_id', $item->kartu_soal_id)
            ->where('bank_id', $bank->id)
            ->where('soal_id', $question->id)
            ->whereKeyNot($item->id)
            ->exists();

        if ($sudahTertautLain) {
            return false;
        }

        $item->update([
            'bank_id' => $bank->id,
            'soal_id' => $question->id,
        ]);

        return true;
    }

}
