<?php

namespace App\Http\Controllers;

use App\Actions\QuestionBank\BersihkanBerkasSoalAction;
use App\Enums\QuestionType;
use App\Http\Controllers\Concerns\MenjagaBankSoal;
use App\Http\Requests\QuestionBank\StoreQuestionRequest;
use App\Models\Kartusoal;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Services\KunciBenarSalah;
use App\Services\KunciMenjodohkan;
use App\Services\QuestionAssetService;
use App\Services\QuestionNumberingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Butir soal per butir: simpan dari editor AJAX, tambah/hapus butir, unggah
 * gambar/audio, dan pembersihan berkas. Dipisah dari
 * QuestionBankController (bank) agar file tidak lagi melebihi 3.800 baris.
 * Nama rute dan URL tidak berubah.
 */
class QuestionBankQuestionController extends Controller
{
    use MenjagaBankSoal;

    protected QuestionAssetService $assets;

    public function __construct(QuestionAssetService $assets)
    {
        $this->assets = $assets;
    }

    /**
     * Save Question from Interactive Authoring Suite via AJAX.
     */
    public function saveSoalAjax(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $bank = $this->bankBerwenang($bankId);

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'status' => false,
                'message' => 'Bank soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $number = (int) $request->input('nomor_soal', 1);
        $jenis = (int) $request->input('jenis', 1);
        $typeEnum = match ($jenis) {
            1 => QuestionType::SINGLE_CHOICE,
            2 => QuestionType::MULTIPLE_CHOICE,
            3 => QuestionType::MATCHING,
            4 => QuestionType::SHORT_ANSWER,
            5 => QuestionType::ESSAY,
            default => QuestionType::SINGLE_CHOICE,
        };

        // PG Kompleks punya dua bentuk: multikunci huruf (pgk) dan Benar/Salah per
        // pernyataan (pgkk, subtipe_pg2 sama seperti CI4). Yang membedakan aturan
        // kunci adalah enum-nya, jadi bentuk ini ditetapkan sebelum kunci dibangun.
        $bentukPg2 = $jenis === 2
            ? (strtolower(trim((string) $request->input('subtipe_pg2', 'pgk'))) === 'pgkk' ? 'pgkk' : 'pgk')
            : 'pgk';
        if ($bentukPg2 === 'pgkk') {
            $typeEnum = QuestionType::TRUE_FALSE_MATRIX;
        }

        $content = $request->input('soal', '');
        if (empty(trim(strip_tags($content)))) {
            return response()->json([
                'status' => false,
                'message' => 'Teks soal wajib diisi.',
            ], 422);
        }

        // Build options & answer keys
        $options = [];
        $rawJawaban = $request->input('jawaban');

        // Huruf yang benar-benar tersedia pada bank ini. Editor hanya menyembunyikan
        // baris di luar jumlah opsi (field-nya tetap terkirim), jadi batasnya ditegakkan
        // di server: opsi dan kunci di luar cakupan tidak boleh sampai ke DB karena
        // siswa tidak pernah ditawari opsi itu saat ujian.
        $hurufOpsi = ['A', 'B', 'C', 'D', 'E'];
        $opsiCount = max(1, min(count($hurufOpsi), (int) ($bank->options_count ?? count($hurufOpsi))));
        $hurufTersedia = array_slice($hurufOpsi, 0, $opsiCount);
        $batasOpsi = 'A-'.end($hurufTersedia);

        if ($jenis === 1) { // PG
            foreach ($hurufTersedia as $k) {
                $options[$k] = $request->input('opsi_'.strtolower($k), '');
            }
            if (empty($rawJawaban)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kunci jawaban pilihan ganda wajib dipilih.',
                ], 422);
            }
            if (! in_array(strtoupper(trim((string) $rawJawaban)), $hurufTersedia, true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kunci jawaban pilihan ganda harus berada dalam rentang '.$batasOpsi.' sesuai jumlah opsi bank ini.',
                ], 422);
            }
        } elseif ($jenis === 2) { // PG Kompleks
            $pilihan = $request->input('options', []);
            foreach ($hurufTersedia as $k) {
                $nilaiOpsi = is_array($pilihan) ? (string) ($pilihan[$k] ?? '') : '';
                $punyaMedia = preg_match('/<(img|svg|audio|video)\b/i', $nilaiOpsi) === 1;
                if (trim(strip_tags($nilaiOpsi)) !== '' || $punyaMedia) {
                    $options[$k] = $nilaiOpsi;
                }
            }

            if ($bentukPg2 === 'pgkk') {
                $kunciBs = $this->kunciBenarSalahDariInput($request, $options);

                if ($kunciBs['kurang'] !== []) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Tandai Benar atau Salah pada setiap pernyataan: '.implode(', ', $kunciBs['kurang']).'.',
                    ], 422);
                }

                if (count($kunciBs['kunci']) < 2) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Soal Benar/Salah minimal memiliki 2 pernyataan yang terisi.',
                    ], 422);
                }

                $rawJawaban = $kunciBs['kunci'];
            } else {
                $opsiTerisiPg2 = array_filter(
                    $options,
                    static fn (string $teks): bool => trim(strip_tags($teks)) !== ''
                );
                if (count($opsiTerisiPg2) < 3) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Soal PG Kompleks minimal memiliki 3 opsi yang terisi.',
                    ], 422);
                }

                $kunciRaw = $request->input('jawaban_benar_pg2', $request->input('jawaban', []));
                $kunciTerpilih = array_values(array_filter(
                    array_map(fn ($v) => strtoupper(trim((string) $v)), (array) (is_array($kunciRaw) ? $kunciRaw : [$kunciRaw])),
                    fn (string $v): bool => $v !== ''
                ));
                $rawJawaban = array_values(array_intersect($kunciTerpilih, $hurufTersedia));
                if (empty($rawJawaban)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Pilih setidaknya satu kunci jawaban benar pada opsi '.$batasOpsi.'.',
                    ], 422);
                }
            }
        } elseif ($jenis === 3) { // Menjodohkan
            $matchType = in_array($request->input('matching_match_type'), ['one_to_one', 'one_to_many'], true)
                ? (string) $request->input('matching_match_type')
                : 'one_to_one';
            $displayMode = in_array($request->input('matching_display_mode'), ['line', 'table'], true)
                ? (string) $request->input('matching_display_mode')
                : 'line';

            $matrixJson = $request->input('matching_matrix');
            $matrix = is_string($matrixJson) && $matrixJson !== '' ? json_decode($matrixJson, true) : null;

            if (is_array($matrix) && isset($matrix['left'], $matrix['pool'], $matrix['keys'])) {
                $left = array_values(array_filter(
                    array_map(static fn ($v) => trim((string) $v), (array) $matrix['left']),
                    static fn ($v) => $v !== ''
                ));
                $pool = array_values(array_filter(
                    array_map(static fn ($v) => trim((string) $v), (array) $matrix['pool']),
                    static fn ($v) => $v !== ''
                ));

                if ($left === [] || $pool === []) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Isi setidaknya satu pernyataan (kiri) dan satu pilihan jawaban (kanan).',
                    ], 422);
                }

                $poolBersih = array_values(array_unique(array_map(static fn ($v) => trim(strip_tags($v)), $pool)));
                $keysPerBaris = [];
                $rightRingkasan = [];

                foreach ($left as $idx => $teksKiri) {
                    $rawBarisKeys = (array) ($matrix['keys'][$idx] ?? []);
                    $validKeys = [];
                    foreach ($rawBarisKeys as $k) {
                        $kBersih = trim(strip_tags((string) $k));
                        if ($kBersih !== '' && in_array($kBersih, $poolBersih, true) && ! in_array($kBersih, $validKeys, true)) {
                            $validKeys[] = $kBersih;
                        }
                    }

                    if ($validKeys === []) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Setiap pernyataan menjodohkan harus memiliki minimal satu kunci jawaban yang dipilih.',
                        ], 422);
                    }

                    if ($matchType === 'one_to_one' && count($validKeys) > 1) {
                        $validKeys = [$validKeys[0]];
                    }

                    $keysPerBaris[] = $validKeys;
                    $rightRingkasan[] = implode(', ', $validKeys);
                }

                $options = [
                    'left' => $left,
                    'right' => $rightRingkasan,
                    'pool' => $pool,
                    'keys' => $keysPerBaris,
                    'match_type' => $matchType,
                    'display_mode' => $displayMode,
                ];
                $rawJawaban = KunciMenjodohkan::matriks($left, $rightRingkasan, $matchType, $displayMode, $pool, $keysPerBaris);
            } else {
                $options = $request->input('matching_pairs', []);
                $pasangan = $this->pasanganMenjodohkanDariInput($options);

                if ($pasangan['left'] === []) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Isi setidaknya satu pasangan menjodohkan.',
                    ], 422);
                }

                $options = array_merge($pasangan, [
                    'match_type' => $matchType,
                    'display_mode' => $displayMode,
                ]);
                // answer_key ditulis sebagai matriks, bukan salinan options: penilai hanya
                // mengerti matriks, jadi bentuk pasangan membuat semua jawaban siswa bernilai 0.
                $rawJawaban = KunciMenjodohkan::matriks($pasangan['left'], $pasangan['right'], $matchType, $displayMode);
            }
        }

        $interactionType = strtolower(trim((string) ($request->input('interaction_type') ?? '')));
        $interactionDataDecoded = $this->decodeJsonField($request->input('interaction_data'));
        $isInteractiveAkm = in_array($interactionType, ['hotspot', 'numberline'], true) && is_array($interactionDataDecoded);

        if ($jenis === 4) { // Isian Singkat
            $rawJawaban = $request->input('jawaban_isian', $rawJawaban);
            if (! $isInteractiveAkm && empty(trim((string) $rawJawaban))) {
                return response()->json([
                    'status' => false,
                    'message' => 'Kunci jawaban isian singkat wajib diisi.',
                ], 422);
            }
        } elseif ($jenis === 5) { // Esai
            $rawJawaban = $request->input('rubrik', '');
        }

        if ($isInteractiveAkm && (empty($rawJawaban) || (is_string($rawJawaban) && trim($rawJawaban) === ''))) {
            $rawJawaban = [(string) ($interactionDataDecoded['correct_region'] ?? $interactionDataDecoded['correct_value'] ?? 'interactive')];
        }

        $difficulty = (int) $request->input('kesulitan', 2);
        $bloom = $request->input('bloom', 'C2');
        $weight = (float) $request->input('bobot', 1.0);

        $numbering = app(QuestionNumberingService::class);

        // Update or Create Question (match by bank_id, number, AND question_type group so legacy per-type banks still edit cleanly)
        $targetTypes = $numbering->bucketTypes($typeEnum);
        $question = Question::where('question_bank_id', $bankId)
            ->where('number', $number)
            ->whereIn('question_type', $targetTypes)
            ->first();

        // Duplicate Check warning (konten ternormalisasi agar variasi spasi/HTML tetap terdeteksi)
        $confirmDuplikat = $request->input('confirm_duplikat') === '1';
        if (! $confirmDuplikat) {
            $existingDuplicate = $numbering->findDuplicateByContent($bankId, $content, null, $question?->id);
            if ($existingDuplicate) {
                return response()->json([
                    'status' => 'warning',
                    'message' => 'Soal ini terdeteksi mirip/sama dengan butir No. '.$existingDuplicate->number.'. Kirim ulang untuk tetap menyimpan.',
                ]);
            }
        }

        // Handle Audio Upload
        $audioPath = null;
        if ($request->hasFile('audio_file')) {
            try {
                $audioPath = '/storage/'.$this->assets->simpanAudio($request->file('audio_file'));
            } catch (InvalidArgumentException $e) {
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }
        // Berkas lama tetap dipertahankan bila tidak ada unggahan baru, kecuali
        // operator memang menekan "Hapus audio" pada editor.
        $hapusAudio = ! $audioPath && (string) $request->input('hapus_audio') === '1';

        // Kuota Kartu Soal hanya menahan PENAMBAHAN butir. Menyunting butir yang
        // sudah ada di bucket yang sama tidak mengubah jumlah terisi, jadi bank
        // yang sudah terlanjur over-plan tetap bisa diperbaiki — bukan dibekukan.
        $bucketBaru = Kartusoal::quotaKey($typeEnum->value);
        $bucketLama = $question
            ? Kartusoal::quotaKey((string) ($question->question_type?->value ?? $question->question_type))
            : null;
        $menambahKuota = $question === null || $bucketLama !== $bucketBaru;

        if ($menambahKuota && ($violation = $this->quotaViolation($bank, $typeEnum, 1, $question?->id))) {
            return response()->json([
                'status' => false,
                'message' => $violation,
            ], 422);
        }

        $tujuanId = (int) $request->input('tujuan_pembelajaran_id');

        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'status' => false,
                'message' => 'Tujuan Pembelajaran tidak sesuai dengan mapel atau periode bank soal.',
            ], 422);
        }

        $tujuanField = $request->has('tujuan_pembelajaran_id')
            ? ['tujuan_pembelajaran_id' => $tujuanId ?: null]
            : [];

        $parentId = (int) $request->input('parent_id');
        if ($parentId > 0) {
            $parentQuestion = Question::where('question_bank_id', $bankId)->where('id', $parentId)->first();
            if (! $parentQuestion) {
                return response()->json([
                    'status' => false,
                    'message' => 'Stimulus Group induk tidak ditemukan di bank soal ini.',
                ], 422);
            }
            if ($question && $parentQuestion->id === $question->id) {
                return response()->json([
                    'status' => false,
                    'message' => 'Butir soal tidak dapat merujuk dirinya sendiri sebagai Stimulus Group.',
                ], 422);
            }
            if ($parentQuestion->parent_id !== null) {
                return response()->json([
                    'status' => false,
                    'message' => 'Stimulus Group induk tidak boleh berupa butir anak dari grup lain.',
                ], 422);
            }
            if ($question && $question->children()->exists()) {
                return response()->json([
                    'status' => false,
                    'message' => 'Butir soal ini sedang menjadi induk Stimulus Group untuk butir lain.',
                ], 422);
            }
        }

        $stimulusValue = $parentId > 0 ? null : $request->input('stimulus');

        if ($question) {
            $updateData = [
                'question_type' => $typeEnum,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'content' => $content,
                'stimulus' => $stimulusValue,
                'simulation_url' => $request->input('simulation_url'),
                'interaction_type' => $request->input('interaction_type') ?: null,
                'interaction_data' => $this->decodeJsonField($request->input('interaction_data')),
                'options' => $options,
                'answer_key' => is_array($rawJawaban) ? $rawJawaban : [$rawJawaban],
                'weight' => $weight,
                'difficulty' => $difficulty,
                'bloom_level' => $bloom,
                ...$tujuanField,
            ];
            if ($audioPath) {
                $updateData['audio_file'] = $audioPath;
            } elseif ($hapusAudio) {
                $updateData['audio_file'] = null;
            }
            $question->update($updateData);
        } else {
            // Alokasikan nomor global bebas agar butir baru tidak menabrak nomor jenis lain.
            $number = $numbering->allocateAvailableNumber($bankId, $number);
            $createData = [
                'question_bank_id' => $bankId,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'number' => $number,
                'question_type' => $typeEnum,
                'content' => $content,
                'stimulus' => $stimulusValue,
                'simulation_url' => $request->input('simulation_url'),
                'interaction_type' => $request->input('interaction_type') ?: null,
                'interaction_data' => $this->decodeJsonField($request->input('interaction_data')),
                'audio_file' => $audioPath,
                'options' => $options,
                'answer_key' => is_array($rawJawaban) ? $rawJawaban : [$rawJawaban],
                'weight' => $weight,
                'difficulty' => $difficulty,
                'bloom_level' => $bloom,
                ...$tujuanField,
            ];
            $question = Question::create($createData);
        }

        // Audit trail perubahan butir soal.
        $this->catatAuditButir(
            $question,
            $question->wasRecentlyCreated ? 'CREATE' : 'UPDATE',
            'Butir #' . $question->number . ' bank ' . $bank->code
        );

        // Sync bank status: counter & status selesai dihitung ulang dari isi
        // aktual + rencana tampil, bukan dinaikkan manual.
        $bank->segarkanStatus();
        $totalCreated = $bank->total_questions;

        // Fetch numbers of completed and incomplete questions
        $allQuestions = $bank->questions()->get(['id', 'number', 'question_type', 'options', 'answer_key']);
        $completedNumbers = [];
        $incompleteNumbers = [];
        $completedByType = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
        $incompleteByType = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];

        foreach ($allQuestions as $q) {
            $legacyId = $q->question_type?->toLegacyId() ?? 1;
            $hasKey = ! empty($q->answer_key);
            if ($hasKey) {
                $completedNumbers[] = $q->number;
                $completedByType[$legacyId][] = (int) $q->number;
            } else {
                $incompleteNumbers[] = $q->number;
                $incompleteByType[$legacyId][] = (int) $q->number;
            }
        }

        // Bentuk payload ini harus identik dengan $preloadedQuestions pada view
        // editor soal, karena editor menyimpannya sebagai cache butir soal untuk
        // perpindahan nomor. Bila ada field yang hilang (mis. type / pasangan
        // menjodohkan), editor akan menampilkan tipe yang salah saat nomor
        // tersebut dibuka kembali.
        $savedOptions = is_array($question->options) ? $question->options : [];
        $isMatching = $typeEnum === QuestionType::MATCHING;
        $isPgkk = $typeEnum === QuestionType::TRUE_FALSE_MATRIX;

        // Sama seperti $preloadedQuestions di view: pasangan dibaca lewat model supaya
        // butir bermatriks-jawaban tidak tersimpan sebagai pasangan kosong di cache editor.
        $pasangan = $isMatching ? $question->pasanganMenjodohkan() : ['left' => [], 'right' => []];
        $normalJodoh = $isMatching ? $question->menjodohkan() : null;

        return response()->json([
            'status' => true,
            'message' => 'Butir soal No. '.$number.' berhasil disimpan.',
            'question_id' => $question->id,
            'question' => [
                'id' => $question->id,
                'parent_id' => (int) ($question->parent_id ?? 0),
                'type' => $typeEnum->toLegacyId(),
                'subtipe' => $isPgkk ? 'pgkk' : 'pgk',
                'number' => $question->number,
                'content' => (string) $question->content,
                'stimulus' => (string) ($question->stimulus ?? ''),
                'simulation_url' => (string) ($question->simulation_url ?? ''),
                'interaction_type' => (string) ($question->interaction_type ?? ''),
                'interaction_data' => $question->interaction_data,
                'options' => $savedOptions,
                // Kunci pgkk adalah peta huruf → B/S. array_values() akan membuang
                // hurufnya, dan editor tidak bisa lagi tahu pernyataan mana yang Benar.
                'answer_key' => $isPgkk
                    ? (array) ($question->answer_key ?? [])
                    : array_values((array) ($question->answer_key ?? [])),
                'matching_left' => array_values((array) $pasangan['left']),
                'matching_right' => array_values((array) $pasangan['right']),
                'matching_pool' => $normalJodoh ? array_values((array) $normalJodoh['kanan']) : [],
                'matching_keys' => $normalJodoh ? array_values((array) $normalJodoh['kunci']) : [],
                'matching_match_type' => $normalJodoh['match_type'] ?? 'one_to_one',
                'matching_display_mode' => $normalJodoh['display_mode'] ?? 'line',
                'audio_url' => $question->audio_file ? asset($question->audio_file) : null,
                'bloom_level' => $question->bloom_level,
                'difficulty' => $question->difficulty,
                'weight' => $question->weight,
                'tujuan_id' => (int) ($question->tujuan_pembelajaran_id ?? 0),
            ],
            'completed_numbers' => $completedNumbers,
            'incomplete_numbers' => $incompleteNumbers,
            'completed_by_type' => $completedByType,
            'incomplete_by_type' => $incompleteByType,
            'total_created' => $totalCreated,
            'status_soal' => $bank->fresh()->status_soal,
        ]);
    }

    /**
     * Store or update Question inside bank.
     */
    public function storeQuestion(StoreQuestionRequest $request): JsonResponse
    {
        $bank = $this->bankBerwenang((int) $request->input('question_bank_id'));

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $validated = $request->validated();
        $numbering = app(QuestionNumberingService::class);
        $requestedNumber = ! empty($validated['number']) ? (int) $validated['number'] : null;
        $validated['number'] = $numbering->allocateAvailableNumber($bank, $requestedNumber);

        $type = $validated['question_type'] instanceof QuestionType
            ? $validated['question_type']
            : QuestionType::from($validated['question_type']);

        if ($violation = $this->quotaViolation($bank, $type)) {
            return response()->json([
                'success' => false,
                'message' => $violation,
            ], 422);
        }

        $tujuanId = (int) ($validated['tujuan_pembelajaran_id'] ?? 0);

        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran tidak sesuai dengan mapel atau periode bank soal.',
            ], 422);
        }

        $question = Question::create($validated);
        $this->catatAuditButir($question, 'CREATE', 'Tambah butir API: butir #' . $question->number . ' bank ' . $bank->code);
        $bank->segarkanStatus();

        return response()->json([
            'success' => true,
            'message' => 'Butir Soal berhasil disimpan.',
            'data' => $question,
        ], 201);
    }

    /**
     * Delete Question inside bank.
     */
    public function deleteQuestion(int $id): JsonResponse
    {
        $question = Question::findOrFail($id);
        $bank = $question->questionBank;

        // Butir tidak boleh dihapus dari bank guru lain: id soal saja tidak memberi tahu
        // pemiliknya, jadi gerbangnya diambil dari bank induknya.
        abort_if($bank === null, 404, 'Butir soal tidak lagi terhubung ke bank soal.');
        abort_unless(
            $this->canAccessBank($bank),
            403,
            'Anda tidak berhak mengakses bank soal ini.'
        );

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        // Induk Stimulus Group yang masih punya anak tidak boleh dihapus diam-diam:
        // anak-anaknya akan menggantung menunjuk butir yang sudah terhapus.
        if ($question->children()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Butir ini masih menjadi induk Stimulus Group untuk butir lain. Lepaskan atau hapus butir anggotanya terlebih dahulu.',
            ], 422);
        }

        $question->delete();
        $bank->segarkanStatus();

        return response()->json([
            'success' => true,
            'message' => 'Butir Soal berhasil dihapus.',
        ]);
    }

    /**
     * Upload Image or Audio via AJAX (used by Summernote & file inputs).
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $berkas = $request->file('file') ?? $request->file('image');

        if (! $berkas instanceof UploadedFile) {
            return response()->json(['success' => false, 'message' => 'Tidak ada file diunggah.'], 400);
        }

        try {
            $path = $this->assets->simpanGambar($berkas);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $url = asset('storage/'.$path);

        return response()->json([
            'success' => true,
            'url' => $url,
            'location' => $url,
        ]);
    }

    /**
     * Unduh gambar dari URL eksternal (mis. hasil copy-paste web) lalu simpan
     * lokal lewat jalur yang sama — tervalidasi & terkompresi otomatis.
     */
    public function uploadRemoteImage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        $url = $validated['url'];
        $galatUrl = $this->galatUrlGambarPublik($url);
        if ($galatUrl !== null) {
            return response()->json(['success' => false, 'message' => $galatUrl], 422);
        }

        try {
            // Redirect ditangani manual supaya setiap tujuan redirect ikut lolos
            // pemeriksaan host publik — allow_redirects bisa dipakai untuk SSRF.
            $res = null;
            $urlSaatIni = $url;

            for ($hop = 0; $hop <= 3; $hop++) {
                $res = Http::timeout(15)
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders(['Accept' => 'image/*,*/*;q=0.8'])
                    ->get($urlSaatIni);

                if (! $res->redirect()) {
                    break;
                }

                $tujuan = $this->gabungUrlRedirect($urlSaatIni, (string) $res->header('Location'));
                if ($tujuan === null) {
                    return response()->json(['success' => false, 'message' => 'Gagal mengunduh gambar dari URL.'], 422);
                }

                $galatTujuan = $this->galatUrlGambarPublik($tujuan);
                if ($galatTujuan !== null) {
                    return response()->json(['success' => false, 'message' => $galatTujuan], 422);
                }

                $urlSaatIni = $tujuan;
            }

            if (! $res || ! $res->successful() || strlen($res->body()) > 10 * 1024 * 1024) {
                return response()->json(['success' => false, 'message' => 'Gagal mengunduh gambar dari URL.'], 422);
            }

            $path = $this->assets->simpanGambarBytes($res->body());
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengunduh gambar.'], 422);
        }

        $urlLokal = asset('storage/'.$path);

        return response()->json([
            'success' => true,
            'url' => $urlLokal,
            'location' => $urlLokal,
        ]);
    }

    /**
     * Cleanup Unused Images View (CI4 parity: cleanup_images).
     */
    public function cleanupView(): View
    {
        $pindaian = $this->assets->pindaian();

        $orphanedFiles = $pindaian['berkas'];
        $totalOrphanSize = $pindaian['total_ukuran'];
        $jumlahTerpakai = $pindaian['jumlah_terpakai'];

        return view('cbt.banksoal.cleanup', compact('orphanedFiles', 'totalOrphanSize', 'jumlahTerpakai'));
    }

    /**
     * Execute Cleanup of Unused Images.
     *
     * Yang boleh dihapus hanya berkas yatim hasil pindaian ulang di server (perilaku CI4
     * yang memakai basename() atas daftar hitungannya sendiri), bukan path kiriman klien.
     */
    public function cleanupDo(Request $request, BersihkanBerkasSoalAction $bersihkan): JsonResponse
    {
        $validated = $request->validate([
            'paths' => ['required', 'array', 'max:'.QuestionAssetService::MAKS_HAPUS],
            'paths.*' => ['required', 'string', 'max:1024'],
        ], [
            'paths.required' => 'Tidak ada berkas yang dipilih.',
            'paths.max' => 'Terlalu banyak berkas dalam satu permintaan (maks '.QuestionAssetService::MAKS_HAPUS.').',
        ]);

        $hasil = $bersihkan->execute($validated['paths']);

        Log::info('Cleanup berkas soal oleh user #'.($request->user()->id ?? 0)
            .": {$hasil['terhapus']} terhapus, ".count($hasil['ditolak']).' ditolak');

        $pesan = count($hasil['ditolak']) > 0
            ? "{$hasil['terhapus']} berkas terhapus, ".count($hasil['ditolak']).' berkas ditolak karena masih terpakai atau tidak dikenal.'
            : "Berhasil menghapus {$hasil['terhapus']} file media tidak terpakai.";

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'terhapus' => $hasil['terhapus'],
            'ditolak' => $hasil['ditolak'],
        ]);
    }

    /**
     * Ambil pasangan kiri-kanan dari bentuk apa pun yang dikirim layar editor:
     * `['left' => [...], 'right' => [...]]`, `['kiri' => .., 'kanan' => ..]`, atau
     * daftar pasangan. Baris yang salah satu sisinya kosong dibuang karena tidak bisa
     * dinilai.
     *
     * @return array{left: array<int, string>, right: array<int, string>}
     */
    protected function pasanganMenjodohkanDariInput(mixed $input): array
    {
        $arr = is_array($input) ? $input : [];
        $kiriList = $arr['left'] ?? $arr['kiri'] ?? null;
        $kananList = $arr['right'] ?? $arr['kanan'] ?? null;

        $pasangan = [];

        if (is_array($kiriList) || is_array($kananList)) {
            $kiriList = array_values((array) $kiriList);
            $kananList = array_values((array) $kananList);

            for ($i = 0; $i < max(count($kiriList), count($kananList)); $i++) {
                $pasangan[] = [$kiriList[$i] ?? '', $kananList[$i] ?? ''];
            }
        } else {
            foreach ($arr as $satu) {
                if (is_array($satu)) {
                    $pasangan[] = [
                        $satu['left'] ?? $satu['kiri'] ?? ($satu[0] ?? ''),
                        $satu['right'] ?? $satu['kanan'] ?? ($satu[1] ?? ''),
                    ];
                }
            }
        }

        $hasil = ['left' => [], 'right' => []];

        foreach ($pasangan as [$kiri, $kanan]) {
            $kiri = trim(strip_tags((string) $kiri));
            $kanan = trim(strip_tags((string) $kanan));

            if ($kiri === '' || $kanan === '') {
                continue;
            }

            $hasil['left'][] = $kiri;
            $hasil['right'][] = $kanan;
        }

        return $hasil;
    }

    /**
     * Kunci Benar/Salah per pernyataan untuk butir pgkk. Editor mengirim
     * `jawaban_pgkk[HURUF]`; CI4 lama mengirim `jawaban_pgkk` sebagai JSON
     * `{"A":"B",...}`, jadi keduanya diterima. Status hanya diminta untuk pernyataan
     * yang benar-benar terisi — baris kosong tidak pernah ditawarkan ke siswa.
     *
     * @param  array<string, string>  $options
     * @return array{kunci: array<string, string>, kurang: array<int, string>}
     */
    protected function kunciBenarSalahDariInput(Request $request, array $options): array
    {
        $input = $request->input('jawaban_pgkk', []);

        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : [];
        }

        $input = (array) $input;
        $kunci = [];
        $kurang = [];

        foreach ($options as $huruf => $teks) {
            $huruf = strtoupper((string) $huruf);

            if (trim(strip_tags((string) $teks)) === '') {
                continue;
            }

            $nilai = $input[$huruf] ?? $input[strtolower($huruf)] ?? null;
            $normal = KunciBenarSalah::normalisasi($nilai);

            if ($normal === null) {
                $kurang[] = $huruf;

                continue;
            }

            $kunci[$huruf] = $normal;
        }

        return ['kunci' => $kunci, 'kurang' => $kurang];
    }

    /**
     * Tolak URL yang mengarah ke jaringan internal/privat (SSRF). Mengembalikan
     * pesan kesalahan, atau null bila URL aman diunduh.
     */
    private function galatUrlGambarPublik(string $url): ?string
    {
        $skema = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($skema, ['http', 'https'], true)) {
            return 'URL tidak valid.';
        }

        $host = strtolower(trim((string) parse_url($url, PHP_URL_HOST), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return 'URL tidak valid.';
        }

        $port = parse_url($url, PHP_URL_PORT);
        if ($port !== null && ! in_array((int) $port, [80, 443], true)) {
            return 'Port pada URL tidak diizinkan.';
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $alamat = [$host];
        } else {
            $alamat = gethostbynamel($host) ?: [];
            foreach ((array) @dns_get_record($host, DNS_AAAA) as $rekaman) {
                if (is_array($rekaman) && ! empty($rekaman['ipv6'])) {
                    $alamat[] = (string) $rekaman['ipv6'];
                }
            }
        }

        if ($alamat === []) {
            return 'Host pada URL tidak dapat ditemukan.';
        }

        foreach ($alamat as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return 'URL mengarah ke alamat internal dan tidak diizinkan.';
            }
        }

        return null;
    }

    /**
     * Gabungkan header Location (absolut, protocol-relative, atau path) dengan URL asal.
     */
    private function gabungUrlRedirect(string $urlDasar, string $location): ?string
    {
        $location = trim($location);
        if ($location === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $bagian = parse_url($urlDasar);
        if (! is_array($bagian) || empty($bagian['scheme']) || empty($bagian['host'])) {
            return null;
        }

        $asal = $bagian['scheme'].'://'.$bagian['host'].(isset($bagian['port']) ? ':'.$bagian['port'] : '');

        if (str_starts_with($location, '//')) {
            return $bagian['scheme'].':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $asal.$location;
        }

        $path = $bagian['path'] ?? '/';
        $dir = rtrim(str_replace('\\', '/', dirname($path)), '/');

        return $asal.$dir.'/'.$location;
    }

    /**
     * Simpan butir survei reflektif (Skala Likert, Frekuensi, Pilihan Kondisi, Ya/Tidak).
     * Butir survei tidak memiliki kunci jawaban benar/salah, bobot nilai, maupun level Bloom.
     */
    public function saveSurveiSoalAjax(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $bank = $this->bankBerwenang($bankId);

        if (! $bank->isSurvey()) {
            return response()->json([
                'status' => false,
                'message' => 'Bank soal ini bukan bank survei karakter / Sulingjar.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'status' => false,
                'message' => 'Bank survei sedang aktif dipakai jadwal ujian.',
            ], 422);
        }

        $number = max(1, (int) $request->input('nomor_soal', 1));
        $tipeRaw = strtolower(trim((string) $request->input('tipe_survei', 'likert')));
        $typeEnum = match ($tipeRaw) {
            'frekuensi', '7' => QuestionType::FREKUENSI,
            'kondisi', '8' => QuestionType::KONDISI,
            'ya_tidak', '9' => QuestionType::YA_TIDAK,
            default => QuestionType::LIKERT,
        };

        $pernyataan = trim((string) $request->input('soal', ''));
        if ($pernyataan === '' || trim(strip_tags($pernyataan)) === '') {
            return response()->json([
                'status' => false,
                'message' => 'Pernyataan / pertanyaan survei wajib diisi.',
            ], 422);
        }

        $dimensi = trim((string) $request->input('dimensi_survei', ''));
        $arah = strtolower(trim((string) $request->input('arah_pernyataan', 'positif')));
        if (! in_array($arah, ['positif', 'negatif'], true)) {
            $arah = 'positif';
        }

        // Bangun opsi terstruktur [{kode => {label, indeks}}] tanpa kunci jawaban.
        $preset = \App\Support\SurveiDimensi::presetOpsi();
        $rawOpsi = $request->input('opsi_survei');
        $options = [];

        if (is_array($rawOpsi) && $rawOpsi !== []) {
            $huruf = 'A';
            $idx = 1;
            foreach ($rawOpsi as $item) {
                $label = is_array($item) ? trim((string) ($item['label'] ?? '')) : trim((string) $item);
                if ($label === '') {
                    continue;
                }
                $indeks = is_array($item) && isset($item['indeks']) && is_numeric($item['indeks'])
                    ? (int) $item['indeks']
                    : ($typeEnum === QuestionType::KONDISI ? null : $idx);
                $options[$huruf] = [
                    'label' => $label,
                    'indeks' => $indeks,
                ];
                $huruf = chr(ord($huruf) + 1);
                $idx++;
            }
        }

        if ($options === [] && isset($preset[$typeEnum->value])) {
            $options = $preset[$typeEnum->value];
        }

        if (count($options) < 2) {
            return response()->json([
                'status' => false,
                'message' => 'Minimal harus ada 2 pilihan jawaban untuk butir survei.',
            ], 422);
        }

        $questionId = (int) $request->input('question_id', 0);
        $question = $questionId > 0
            ? Question::where('question_bank_id', $bankId)->where('id', $questionId)->first()
            : Question::where('question_bank_id', $bankId)->where('number', $number)->first();

        $payload = [
            'question_type' => $typeEnum,
            'content' => $pernyataan,
            'options' => $options,
            'answer_key' => null,
            'weight' => 0,
            'bloom_level' => null,
            'dimensi_survei' => $dimensi !== '' ? $dimensi : null,
            'arah_pernyataan' => $arah,
            'tampilkan' => true,
        ];

        if ($question) {
            if ((int) $question->number !== $number) {
                $bentrok = Question::where('question_bank_id', $bankId)
                    ->where('number', $number)
                    ->where('id', '!=', $question->id)
                    ->exists();
                if ($bentrok) {
                    return response()->json([
                        'status' => false,
                        'message' => "Nomor urut {$number} sudah digunakan oleh pernyataan lain di bank ini.",
                    ], 422);
                }
                $payload['number'] = $number;
            }
            $question->update($payload);
        } else {
            $numbering = app(QuestionNumberingService::class);
            $allocatedNumber = $numbering->allocateAvailableNumber($bankId, $number);
            $question = Question::create(array_merge($payload, [
                'question_bank_id' => $bankId,
                'number' => $allocatedNumber,
            ]));
        }

        $bank->segarkanStatus();

        return response()->json([
            'status' => true,
            'message' => 'Butir survei No. '.$question->number.' berhasil disimpan.',
            'data' => [
                'id' => (int) $question->id,
                'number' => (int) $question->number,
                'question_type' => $question->question_type?->value,
                'dimensi_survei' => $question->dimensi_survei,
                'arah_pernyataan' => $question->arah_pernyataan,
                'total_questions' => (int) $bank->total_questions,
            ],
        ]);
    }

    protected function decodeJsonField(mixed $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : null;
    }
}
