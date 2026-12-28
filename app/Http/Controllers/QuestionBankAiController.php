<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Http\Controllers\Concerns\MenjagaBankSoal;
use App\Models\AiGenerationLog;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Services\AiKeyResolver;
use App\Services\DuplicateDetectorService;
use App\Services\KunciBenarSalah;
use App\Services\KunciMenjodohkan;
use App\Services\QuestionAssetService;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI bank soal: buat soal dari AI, simpan hasil AI, buat soal mirip, buat dari item
 * kartu soal, perbaiki pengecoh, validasi soal, dan parafrase — beserta seluruh
 * helper prompt/normalisasi/fallback-nya. Dipisah dari QuestionBankController;
 * nama rute dan URL tidak berubah.
 */
class QuestionBankAiController extends Controller
{
    use MenjagaBankSoal;

    /** Model Gemini yang dipakai panggilan terakhir; ikut dicatat di ai_generation_logs. */
    private string $lastAiModel = '';

    protected AiKeyResolver $aiKeys;

    protected QuestionAssetService $assets;

    public function __construct(AiKeyResolver $aiKeys, QuestionAssetService $assets)
    {
        $this->aiKeys = $aiKeys;
        $this->assets = $assets;
    }
    /**
     * Generate Questions with AI (CI4 Parity: cbtbanksoal/generate_ai)
     */
    /**
     * Generate Questions with AI (CI4 Parity: cbtbanksoal/generate_ai)
     */
    public function generateAi(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $topik = trim((string) ($request->input('topic') ?? $request->input('topik') ?? ''));

        $tipeRaw = $request->input('tipe_soal', 1);
        $tipe = is_numeric($tipeRaw)
            ? (int) $tipeRaw
            : (QuestionType::fromLegacy($tipeRaw)?->toLegacyId() ?? 1);
        $tipe = max(1, min(5, $tipe));

        $subtipePg2 = strtolower(trim((string) ($request->input('subtipe_pg2') ?? 'pgk')));
        if (! in_array($subtipePg2, ['pgk', 'pgkk'], true)) {
            $subtipePg2 = 'pgk';
        }
        // Bentuk hanya bermakna untuk tipe 2; echoing subtipe untuk tipe lain akan
        // membuat editor membuka modal dengan bentuk yang tidak ada artinya.
        if ($tipe !== 2) {
            $subtipePg2 = 'pgk';
        }

        $jumlah = max(1, min(5, (int) ($request->input('jumlah_soal') ?? 1)));
        $kesulitan = $this->normalizeAiDifficulty($request->input('tingkat_kesulitan', 2));
        $stimulus = (string) ($request->input('tipe_stimulus') ?? $request->input('jenis_stimulus') ?? 'kasus_kontekstual');
        $fokus = trim((string) ($request->input('fokus_kompetensi') ?? ''));
        $indikator = trim((string) ($request->input('indikator') ?? ''));
        $tujuanIdInput = (int) ($request->input('tujuan_pembelajaran_id') ?? 0);
        $tujuanTeks = trim((string) ($request->input('tujuan_pembelajaran') ?? ''));
        $nomorSoal = (int) ($request->input('nomor_soal') ?? 0);
        $questionId = (int) ($request->input('question_id') ?? 0);
        $kartuItemId = (int) ($request->input('kartu_item_id') ?? 0);
        $levelAkm = trim((string) ($request->input('level_akm') ?? ''));
        $konteksAkm = trim((string) ($request->input('konteks_akm') ?? ''));
        $bloomLevel = trim((string) ($request->input('bloom_level') ?? ''));
        $modeSoal = trim((string) ($request->input('mode_soal') ?? ''));
        $sertakanVisual = $request->boolean('sertakan_visual');
        $interactionType = strtolower(trim((string) ($request->input('interaction_type') ?? '')));
        if (! in_array($interactionType, ['numberline', 'hotspot'], true)) {
            $interactionType = '';
        }
        $hotspotImageUrl = trim((string) ($request->input('hotspot_image_url') ?? ''));

        $bank = $this->bankBerwenangJikaAda($bankId, ['subject', 'kartuSoal.items.tujuanPembelajaran', 'kartuSoal.items.soal']);

        // Batasi panjang teks bebas yang masuk ke prompt agar tidak membebani model.
        $request->validate([
            'topic' => ['nullable', 'string', 'max:500'],
            'topik' => ['nullable', 'string', 'max:500'],
            'indikator' => ['nullable', 'string', 'max:1000'],
            'fokus_kompetensi' => ['nullable', 'string', 'max:500'],
            'konteks_akm' => ['nullable', 'string', 'max:500'],
            'mode_soal' => ['nullable', 'string', 'max:50'],
            'level_akm' => ['nullable', 'string', 'max:50'],
            'tipe_stimulus' => ['nullable', 'string', 'max:50'],
            'jenis_stimulus' => ['nullable', 'string', 'max:50'],
            'bloom_level' => ['nullable', 'string', 'max:20'],
        ]);

        // Opsional: gambar referensi yang diunggah guru (multimodal Vision).
        // Disimpan setelah gerbang kepemilikan bank agar permintaan yang ditolak
        // tidak meninggalkan berkas yatim di disk.
        $referenceImageUrl = null;
        $referenceImagePart = null;
        if ($request->hasFile('reference_image')) {
            $request->validate([
                'reference_image' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ], [
                'reference_image.image' => 'Berkas referensi harus berupa gambar.',
                'reference_image.mimes' => 'Format gambar referensi yang didukung: JPG, PNG, atau WebP.',
                'reference_image.max' => 'Ukuran gambar referensi maksimal 2 MB.',
            ]);

            $file = $request->file('reference_image');
            $bytes = (string) file_get_contents($file->getRealPath());
            $mime = (string) ($file->getMimeType() ?: 'image/png');
            $savedPath = $this->assets->simpanGambarBytes($bytes, 'ai_ref');
            $referenceImageUrl = asset('storage/'.$savedPath);
            $referenceImagePart = [
                'inlineData' => [
                    'mimeType' => $mime,
                    'data' => base64_encode($bytes),
                ],
            ];
        }
        $mapelNama = $bank?->subject?->name ?? 'Umum';
        $tingkatKelas = trim((string) ($bank?->level ?? ''));
        // Fase diturunkan dari tingkat bank, bukan dikirim klien, supaya soal tidak
        // diminta untuk fase yang tidak sesuai kelasnya.
        $fase = CapaianPembelajaran::faseDariTingkat($tingkatKelas) ?? '';

        // Resolusi item kartu soal terkait slot (bank, tipe, nomor) agar generate AI
        // memakai dasar TP & indikator soal resmi dari kartu soal.
        $kartuItem = ($bank && ($kartuItemId > 0 || $questionId > 0 || $nomorSoal > 0))
            ? $this->resolveKartuItemUntukSlot($bank, $tipe, $nomorSoal, $kartuItemId ?: null, $questionId ?: null)
            : null;
        $kartuMeta = ($bank && $kartuItem) ? $this->ekstrakMetaKartuItem($kartuItem, $bank) : null;

        if ($kartuMeta) {
            if ($topik === '' && $kartuMeta['materi'] !== '') {
                $topik = $kartuMeta['materi'];
            }
            if ($indikator === '' && $kartuMeta['indikator_soal'] !== '') {
                $indikator = $kartuMeta['indikator_soal'];
            }
            if ($tujuanTeks === '' && $kartuMeta['tp_full'] !== '') {
                $tujuanTeks = $kartuMeta['tp_full'];
            }
            if ($bloomLevel === '' && $kartuMeta['level_kognitif'] !== '') {
                $bloomLevel = $kartuMeta['level_kognitif'];
            }
            if (! $request->filled('tingkat_kesulitan') && $kartuMeta['tingkat_kesulitan']) {
                $kesulitan = max(1, min(3, (int) $kartuMeta['tingkat_kesulitan']));
            }
        }

        // Jika klien mengirim tujuan_pembelajaran_id yang sah untuk bank, ambil teks
        // resminya dari database agar prompt selalu akurat.
        $tujuanIdEfektif = 0;
        if ($bank && $tujuanIdInput > 0 && $this->tujuanValidForBank($bank, $tujuanIdInput)) {
            $tujuanIdEfektif = $tujuanIdInput;
            if ($tujuanTeks === '') {
                $tpModel = CapaianPembelajaran::find($tujuanIdInput);
                if ($tpModel) {
                    $tujuanTeks = trim(($tpModel->kode ? $tpModel->kode.' — ' : '').($tpModel->deskripsi ?? ''));
                }
            }
        } elseif ($kartuMeta && $kartuMeta['tujuan_id'] > 0) {
            $tujuanIdEfektif = (int) $kartuMeta['tujuan_id'];
        }

        $prompt = $this->buildAiQuestionPrompt(
            $mapelNama,
            $topik,
            $tipe,
            $jumlah,
            $kesulitan,
            $this->aiStimulusLabel($stimulus),
            $fokus,
            $subtipePg2,
            [
                'tujuan_pembelajaran' => $tujuanTeks,
                'indikator' => $indikator,
                'level_akm' => $levelAkm,
                'konteks_akm' => $konteksAkm,
                'bloom_level' => $bloomLevel,
                'mode_soal' => $modeSoal,
                'tingkat' => $tingkatKelas,
                'fase' => $fase,
                'sertakan_visual' => $sertakanVisual,
                'has_reference_image' => $referenceImagePart !== null,
                'interaction_type' => $interactionType,
                'hotspot_image_url' => $hotspotImageUrl,
            ]
        );

        $preview = [];
        $usedFallback = false;
        $fallbackReason = null;

        $aiModelChoice = trim((string) ($request->input('ai_model') ?? 'auto'));

        // Panggil Gemini bila API key tersedia. Bila gagal/kosong, editor tetap
        // diisi generator template (lihat fallbackAiItems) agar alur tidak putus.
        // Kunci pribadi guru (portal mandiri) dipakai bila ada; tanpa itu jatuh ke kunci sistem.
        $apiKey = $this->aiKeys->forUser($request->user());
        if ($apiKey === '') {
            $usedFallback = true;
            $fallbackReason = 'Kunci API Gemini belum diisi. Tambahkan AI_GEMINI_API_KEY di .env atau simpan kunci pribadi di menu Profil.';
        } else {
            try {
                $items = $this->callGeminiJson($apiKey, $prompt, $aiModelChoice, $referenceImagePart);
                $preview = $this->normalizeAiItems($items, $tipe, $jumlah, $subtipePg2, $interactionType, $hotspotImageUrl);
                if ($referenceImageUrl !== null && ! empty($preview)) {
                    $refFigure = '<figure class="ai-visual-figure" style="margin:8px 0;text-align:center;">'
                        .'<img src="'.e($referenceImageUrl).'" alt="Gambar stimulus referensi" style="max-width:100%;height:auto;border-radius:8px;border:1px solid #e2e8f0;" />'
                        .'</figure>';
                    foreach ($preview as $idx => $pItem) {
                        $stim = (string) ($pItem['stimulus'] ?? '');
                        if (! str_contains($stim, $referenceImageUrl)) {
                            $preview[$idx]['stimulus'] = $refFigure.$stim;
                        }
                        $preview[$idx]['generated_image_url'] = $referenceImageUrl;
                    }
                }
                if ($sertakanVisual && ! empty($preview)) {
                    foreach ($preview as $idx => $pItem) {
                        $imgPrompt = trim((string) ($pItem['image_prompt'] ?? ''));
                        if ($imgPrompt === '') {
                            continue;
                        }
                        $imgUrl = $this->generateAndStoreAiImage($apiKey, $imgPrompt);
                        if ($imgUrl !== null) {
                            $alt = e(trim((string) ($pItem['image_alt'] ?? 'Ilustrasi soal')));
                            $figure = '<figure class="ai-visual-figure" style="margin:8px 0;text-align:center;">'
                                .'<img src="'.e($imgUrl).'" alt="'.$alt.'" style="max-width:100%;height:auto;border-radius:8px;border:1px solid #e2e8f0;" />'
                                .'</figure>';
                            $preview[$idx]['stimulus'] = $figure.($pItem['stimulus'] ?? '');
                            $preview[$idx]['generated_image_url'] = $imgUrl;
                        }
                    }
                }
                if (empty($preview)) {
                    $usedFallback = true;
                    $fallbackReason = 'Respons AI tidak menghasilkan butir soal yang valid.';
                }
            } catch (\Throwable $e) {
                $usedFallback = true;
                $fallbackReason = 'Gagal memanggil Gemini AI: '.$e->getMessage();
                Log::warning('Gemini AI generation failed, falling back to template generator: '.$e->getMessage());
            }
        }

        // Fallback: generator template agar editor tetap terisi saat AI belum siap.
        if (empty($preview)) {
            $usedFallback = true;
            $preview = $this->fallbackAiItems($mapelNama, $topik, $tipe, $jumlah, $kesulitan, $subtipePg2, $interactionType, $hotspotImageUrl, $stimulus);
        }

        // Setiap hasil generate dicatat untuk audit, termasuk saat jatuh ke template.
        $fitur = str_contains((string) $request->route()?->getName(), 'similar') ? 'bank_soal_similar' : 'bank_soal_generate';
        $this->catatAi($request, $fitur, $prompt, $preview, $usedFallback ? 'fallback' : 'ok', count($preview));

        return response()->json([
            'success' => true,
            'tipe_soal' => $tipe,
            'subtipe_pg2' => $subtipePg2,
            'fallback' => $usedFallback,
            'fallback_reason' => $fallbackReason,
            'kartu_item_id' => $kartuMeta['item_id'] ?? null,
            'tujuan_pembelajaran_id' => $tujuanIdEfektif ?: null,
            'indikator_soal' => $indikator !== '' ? $indikator : null,
            'preview' => $preview,
        ]);
    }

    /**
     * Save AI Generated Questions to Question Bank (CI4 Parity: cbtbanksoal/save_ai_generated)
     */
    public function saveAiGenerated(Request $request): JsonResponse
    {
        $bankId = (int) $request->input('bank_id');
        $bank = $this->bankBerwenang($bankId);

        // Bank yang sedang dipakai jadwal ujian aktif terkunci untuk semua jalur
        // tulis butir — simpan AI tidak terkecuali.
        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.',
            ], 422);
        }

        $tipeRaw = $request->input('tipe_soal', 1);
        $tipe = is_numeric($tipeRaw) ? (int) $tipeRaw : (QuestionType::fromLegacy($tipeRaw)?->toLegacyId() ?? 1);

        // PG Kompleks punya dua bentuk; tipe numerik 2 saja tidak cukup karena
        // pgkk dan pgk sama-sama memakai legacy id 2.
        $bentukPg2 = $tipe === 2 && strtolower(trim((string) $request->input('subtipe_pg2', 'pgk'))) === 'pgkk'
            ? 'pgkk'
            : 'pgk';

        $qType = $bentukPg2 === 'pgkk'
            ? QuestionType::TRUE_FALSE_MATRIX
            : (QuestionType::fromLegacy($tipe) ?? QuestionType::SINGLE_CHOICE);

        $generated = $request->input('generated');
        if (is_string($generated)) {
            $generated = json_decode($generated, true) ?? [];
        }

        if (empty($generated)) {
            return response()->json(['success' => false, 'message' => 'Tidak ada butir soal yang dapat disimpan.'], 400);
        }

        // TP yang ditempel ke butir harus sah untuk mapel/periode/pemilik bank.
        // Tanpa cek ini, id TP guru lain bisa tersimpan lewat kiriman manual.
        $tujuanId = (int) ($request->input('tujuan_pembelajaran_id') ?? 0);
        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran tidak sesuai dengan mapel, periode, atau pemilik bank soal.',
            ], 422);
        }

        $bloomDiminta = CapaianPembelajaran::normalisasiLevelKognitif($request->input('bloom_level'));

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $nomorSoalPost = (int) ($request->input('nomor_soal') ?? 0);
        $replaceActive = (int) ($request->input('replace_active') ?? 0);
        $linkStimulusGroup = (int) ($request->input('link_stimulus_group') ?? 0) === 1;
        $kartuItemId = (int) ($request->input('kartu_item_id') ?? 0);
        $indikatorSoalInput = trim((string) ($request->input('indikator_soal') ?? $request->input('competency_target') ?? ''));

        $kartuItem = ($kartuItemId > 0 || $nomorSoalPost > 0)
            ? $this->resolveKartuItemUntukSlot($bank, $tipe, $nomorSoalPost, $kartuItemId ?: null)
            : null;
        $kartuMeta = $kartuItem ? $this->ekstrakMetaKartuItem($kartuItem, $bank) : null;

        if ($tujuanId <= 0 && $kartuMeta && $kartuMeta['tujuan_id'] > 0) {
            $tujuanId = (int) $kartuMeta['tujuan_id'];
        }

        if ($indikatorSoalInput === '' && $kartuMeta && $kartuMeta['indikator_soal'] !== '') {
            $indikatorSoalInput = $kartuMeta['indikator_soal'];
        }

        $newCount = count($generated) - (($replaceActive === 1 && $nomorSoalPost > 0) ? 1 : 0);

        if ($newCount > 0 && $violation = $this->quotaViolation($bank, $qType, $newCount)) {
            return response()->json(['success' => false, 'message' => $violation], 422);
        }

        DB::beginTransaction();
        try {
            $currentMaxNumber = Question::where('question_bank_id', $bankId)->max('number') ?? 0;
            $savedCount = 0;
            $dilewati = 0;
            $alasanDilewati = [];
            $detector = new DuplicateDetectorService;
            $bucketTipe = $tipe === 2 ? ['pgk', 'pgkk'] : [$qType->value];
            $existingActive = ($replaceActive === 1 && $nomorSoalPost > 0)
                ? Question::where('question_bank_id', $bankId)
                    ->where('number', $nomorSoalPost)
                    ->whereIn('question_type', $bucketTipe)
                    ->first()
                : null;
            $excludeId = $existingActive?->id;
            $fingerprintAda = $this->fingerprintBank($bankId, $detector, $excludeId);
            $firstSavedParentId = null;
            $firstSavedNumber = null;

            $numbering = app(\App\Services\QuestionNumberingService::class);

            foreach ($generated as $idx => $item) {
                if (! is_array($item)) {
                    continue;
                }

                if ($idx === 0 && $replaceActive === 1 && $nomorSoalPost > 0) {
                    if ($existingActive) {
                        $question = $existingActive;
                    } else {
                        $preferredNo = $kartuItem?->nomor ? (int) $kartuItem->nomor : $nomorSoalPost;
                        $question = new Question;
                        $question->question_bank_id = $bankId;
                        $question->number = $numbering->allocateAvailableNumber($bankId, $preferredNo);
                    }
                } else {
                    $currentMaxNumber = max($currentMaxNumber, $numbering->nextNumber($bankId) - 1) + 1;
                    $question = new Question;
                    $question->question_bank_id = $bankId;
                    $question->number = $numbering->allocateAvailableNumber($bankId, $currentMaxNumber);
                }

                $itemStimulus = $this->sanitizeAiHtml(trim((string) ($item['stimulus'] ?? '')));

                $question->question_type = $qType;
                $question->content = $this->sanitizeAiHtml((string) ($item['soal'] ?? '<p>Butir soal AI</p>'));
                if ($linkStimulusGroup && $idx > 0 && $firstSavedParentId !== null) {
                    $question->parent_id = $firstSavedParentId;
                    $question->stimulus = null;
                } else {
                    $question->parent_id = null;
                    $question->stimulus = $itemStimulus !== '' ? $itemStimulus : null;
                }
                if (! $question->exists) {
                    $question->weight = 1.0;
                }
                $question->difficulty = max(1, min(3, (int) ($item['kesulitan'] ?? 2)));
                if ($bloomDiminta !== null) {
                    $question->bloom_level = $bloomDiminta;
                }
                if ($tujuanId > 0 && empty($question->tujuan_pembelajaran_id)) {
                    $question->tujuan_pembelajaran_id = $tujuanId;
                }
                $itemIndikator = trim((string) ($item['indikator_soal'] ?? $item['competency_target'] ?? ''));
                if ($itemIndikator !== '') {
                    $question->competency_target = $itemIndikator;
                } elseif ($idx === 0 && $indikatorSoalInput !== '') {
                    $question->competency_target = $indikatorSoalInput;
                }

                // TP per butir pada payload AI diperlakukan sama seperti TP
                // tingkat request: yang tidak sah untuk bank membuat butir itu
                // dilewati, bukan disimpan dengan rujukan yang tidak berlaku.
                $itemTujuanRaw = $item['tujuan_pembelajaran_id'] ?? $item['tujuan_id'] ?? null;

                if ($itemTujuanRaw !== null && $itemTujuanRaw !== '') {
                    $itemTujuanId = (int) $itemTujuanRaw;

                    if (! $this->tujuanValidForBank($bank, $itemTujuanId)) {
                        $dilewati++;
                        $alasanDilewati[] = 'Tujuan Pembelajaran butir tidak sesuai dengan bank soal';
                        continue;
                    }

                    $question->tujuan_pembelajaran_id = $itemTujuanId;
                }

                // Struktur options & answer_key menyesuaikan tipe soal sehingga
                // butir hasil AI dapat dibuka kembali dengan benar di editor.
                $peta = $this->mapAiItemForStorage($tipe, $item, $bentukPg2);
                if ($peta === null) {
                    // Kunci AI tidak menunjuk opsi yang terisi: butir tidak bisa dinilai.
                    $dilewati++;
                    $alasanDilewati[] = 'kunci jawaban tidak cocok dengan opsi';
                    continue;
                }
                [$options, $answerKey] = $peta;

                $alasanKualitas = $this->cekKualitasButirAi($tipe, $bentukPg2, $item, $options, $answerKey, $detector, $fingerprintAda);
                if ($alasanKualitas !== null) {
                    $dilewati++;
                    $alasanDilewati[] = $alasanKualitas;
                    continue;
                }
                $question->options = $options;
                $question->answer_key = $answerKey;

                $itemInteractionType = strtolower(trim((string) ($item['interaction_type'] ?? '')));
                $itemInteractionData = $item['interaction_data'] ?? null;
                if (in_array($itemInteractionType, ['numberline', 'hotspot'], true) && is_array($itemInteractionData)) {
                    $question->interaction_type = $itemInteractionType;
                    $question->interaction_data = $itemInteractionData;
                    if (empty($question->answer_key)) {
                        $fallbackKey = (string) ($itemInteractionData['correct_value'] ?? $itemInteractionData['correct_region'] ?? 'interactive');
                        $question->answer_key = [$fallbackKey];
                    }
                } else {
                    $question->interaction_type = null;
                    $question->interaction_data = null;
                }

                $question->save();
                if ($firstSavedNumber === null) {
                    $firstSavedNumber = (int) $question->number;
                }
                if ($idx === 0 && $kartuItem) {
                    $this->tautkanKartuItemKeSoal($kartuItem, $bank, $question);
                }
                $fingerprintAda[$detector->fingerprint((string) $question->content)] = true;
                if ($idx === 0 && $itemStimulus !== '' && $question->parent_id === null) {
                    $firstSavedParentId = $question->id;
                }
                $savedCount++;
            }

            if ($savedCount === 0 && $dilewati > 0) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => "Tidak ada butir yang bisa disimpan: {$dilewati} butir dilewati (".$this->ringkasAlasan($alasanDilewati).').',
                ], 422);
            }

            DB::commit();

            // Sinkronkan penghitung & status bank soal: dihitung ulang dari isi
            // aktual + rencana tampil, sama seperti jalur simpan manual.
            $bank->segarkanStatus();
            $totalCreated = $bank->total_questions;

            return response()->json([
                'success' => true,
                'message' => "Berhasil menyimpan {$savedCount} butir soal ke dalam bank soal."
                    .($dilewati > 0 ? " {$dilewati} butir dilewati (".$this->ringkasAlasan($alasanDilewati).').' : ''),
                'total_created' => $totalCreated,
                'saved_number' => $firstSavedNumber,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Gagal menyimpan soal AI: '.$e->getMessage()], 500);
        }
    }

    /**
     * Cek kualitas otomatis satu butir hasil AI sebelum disimpan. Mengembalikan
     * alasan butir dilewati, atau null bila butir boleh disimpan. Belum ada
     * panggilan AI baru: cek ini hanya memakai bentuk butir dan fingerprint yang
     * sama dengan DuplicateDetectorService, termasuk butir yang baru disimpan
     * pada permintaan yang sama.
     *
     * @param  array<string, bool>  $fingerprintAda
     */
    private function cekKualitasButirAi(
        int $tipe,
        string $bentukPg2,
        array $item,
        array $options,
        array $answerKey,
        DuplicateDetectorService $detector,
        array $fingerprintAda
    ): ?string {
        $teksSoal = trim(strip_tags((string) ($item['soal'] ?? $item['question'] ?? '<p>Butir soal AI</p>')));
        $teksStimulus = trim(strip_tags((string) ($item['stimulus'] ?? '')));
        if ($teksSoal === '' && $teksStimulus === '') {
            return 'teks soal kosong';
        }

        $jawabanTeks = '';
        if (in_array($tipe, [4, 5], true)) {
            $jawabanTeks = trim(strip_tags((string) ($answerKey[0] ?? '')));
            if ($jawabanTeks === '') {
                return 'jawaban kosong';
            }
        }

        if ($tipe === 1 || ($tipe === 2 && $bentukPg2 === 'pgkk')) {
            $terisi = $this->opsiTerisi($options);
            $minimum = $tipe === 1 ? 3 : 2;
            if (count($terisi) < $minimum) {
                return 'opsi terisi kurang dari '.$minimum;
            }
            $normalisasi = array_map(
                fn (string $teks): string => mb_strtolower(preg_replace('/\s+/', ' ', trim($teks)) ?? $teks),
                $terisi
            );
            if (count(array_unique($normalisasi)) < count($normalisasi)) {
                return 'opsi duplikat';
            }
        } elseif ($tipe === 2) {
            $terisi = $this->opsiTerisi($options);
            if (count($terisi) < 3) {
                return 'opsi terisi kurang dari 3';
            }
            $normalisasi = array_map(
                fn (string $teks): string => mb_strtolower(preg_replace('/\s+/', ' ', trim($teks)) ?? $teks),
                $terisi
            );
            if (count(array_unique($normalisasi)) < count($normalisasi)) {
                return 'opsi duplikat';
            }
        } elseif ($tipe === 3) {
            $left = array_values(array_filter(array_map(
                static fn (mixed $teks): string => trim(strip_tags((string) $teks)),
                (array) ($options['left'] ?? [])
            ), static fn (string $teks): bool => $teks !== ''));
            $right = array_values(array_filter(array_map(
                static fn (mixed $teks): string => trim(strip_tags((string) $teks)),
                (array) ($options['right'] ?? [])
            ), static fn (string $teks): bool => $teks !== ''));
            if (count($left) < 2 || count($right) < 2) {
                return 'pasangan menjodohkan kurang dari 2';
            }
            $normalisasiKiri = array_map(static fn (string $teks): string => mb_strtolower($teks), $left);
            if (count(array_unique($normalisasiKiri)) < count($normalisasiKiri)) {
                return 'pasangan kiri duplikat';
            }
        }

        // Dua butir dengan teks soal sama adalah duplikat, termasuk duplikat di
        // dalam satu batch hasil generate. Stimulus pada soal kelompok memakai
        // teks soal yang sama secara sah, jadi hanya teks soal yang dibandingkan.
        if ($teksSoal !== '' && isset($fingerprintAda[$detector->fingerprint((string) ($item['soal'] ?? $item['question'] ?? ''))])) {
            return 'soal sama dengan butir yang sudah ada';
        }

        return null;
    }

    /**
     * Fingerprint teks soal yang sudah ada di bank, untuk cek duplikat jalur simpan AI.
     *
     * @return array<string, bool>
     */
    private function fingerprintBank(int $bankId, DuplicateDetectorService $detector, mixed $excludeId): array
    {
        $fingerprintAda = [];
        $query = Question::where('question_bank_id', $bankId)->whereNotNull('content');
        if ($excludeId !== null) {
            $query->whereKeyNot($excludeId);
        }
        foreach ($query->pluck('content') as $konten) {
            $teks = trim(strip_tags((string) $konten));
            if ($teks !== '') {
                $fingerprintAda[$detector->fingerprint((string) $konten)] = true;
            }
        }

        return $fingerprintAda;
    }

    /**
     * Ringkas alasan butir dilewati menjadi hitungan per alasan, supaya pesan
     * simpan cukup pendek dibaca guru.
     *
     * @param  array<int, string>  $alasan
     */
    private function ringkasAlasan(array $alasan): string
    {
        if ($alasan === []) {
            return 'tidak ada';
        }

        $hitungan = array_count_values($alasan);
        $ringkasan = [];
        foreach ($hitungan as $teks => $jumlah) {
            $ringkasan[] = $jumlah.'× '.$teks;
        }

        return implode('; ', $ringkasan);
    }

    /**
     * Generate Similar Questions (CI4 Parity: cbtbanksoal/generate_similar_ai)
     */
    public function generateSimilarAi(Request $request): JsonResponse
    {
        $idSoal = (int) $request->input('id_soal');
        $sourceQuestion = Question::findOrFail($idSoal);

        // Butir sumber ikut terbaca di prompt, jadi cek dulu bank induknya; generator
        // serupa tidak boleh dipakai guru untuk mengintip soal bank guru lain.
        $this->bankBerwenang((int) $sourceQuestion->question_bank_id);

        $request->merge([
            'topic' => strip_tags(substr($sourceQuestion->content, 0, 150)),
            'tipe_soal' => $sourceQuestion->question_type->toLegacyId(),
            'subtipe_pg2' => $sourceQuestion->adalahBenarSalah() ? 'pgkk' : 'pgk',
            'tingkat_kesulitan' => $sourceQuestion->difficulty ?? 2,
        ]);

        return $this->generateAi($request);
    }

    /**
     * Normalisasi tingkat kesulitan AI menjadi skala 1..3.
     * Menerima angka, kata (mudah/sedang/sulit), maupun kode Bloom (C1..C6).
     */
    private function normalizeAiDifficulty(mixed $value): int
    {
        if (is_numeric($value)) {
            return max(1, min(3, (int) $value));
        }

        return match (strtolower(trim((string) $value))) {
            'mudah', 'rendah', 'dasar', 'low', 'c1', 'c2' => 1,
            'sulit', 'sukar', 'tinggi', 'hots', 'high', 'c5', 'c6' => 3,
            default => 2,
        };
    }

    /**
     * Label stimulus (bahasa manusia) yang disuntikkan ke prompt AI.
     */
    private function aiStimulusLabel(string $key): string
    {
        return match (strtolower(trim($key))) {
            'data_tabel', 'data_tabel_infografis' => 'Tabel Data & Statistika (wajib menyajikan tabel HTML rapi berjudul dan bersumber)',
            'grafik_diagram_svg' => 'Grafik / Diagram Vektor (wajib inline SVG dengan label nilai pada setiap data)',
            'teks_narasi', 'teks_info_dialog_grafik' => 'Teks Informasi, Narasi Ilmiah, atau Dialog Faktual',
            'teks_fiksi_sastra' => 'Teks Fiksi / Sastra',
            default => 'Kasus Kontekstual Dunia Nyata',
        };
    }

    /**
     * Susun prompt Gemini sesuai tipe soal 1..5 (parity CI4 constructPrompt).
     */
    private function buildAiQuestionPrompt(
        string $mapel,
        string $topik,
        int $tipe,
        int $jumlah,
        int $kesulitan,
        string $stimulusLabel,
        string $fokus = '',
        string $subtipePg2 = 'pgk',
        array $opsi = []
    ): string {
        $bloomMap = [
            'C1' => 'C1 (Mengingat — menyebutkan/mengidentifikasi fakta atau definisi)',
            'C2' => 'C2 (Memahami — menjelaskan, menafsirkan, atau menyimpulkan)',
            'C3' => 'C3 (Menerapkan — menggunakan konsep/prosedur pada situasi baru)',
            'C4' => 'C4 (Menganalisis — menguraikan hubungan, sebab-akibat, atau struktur)',
            'C5' => 'C5 (Mengevaluasi — menilai, membandingkan argumen, atau mengambil keputusan)',
            'C6' => 'C6 (Mencipta — merancang solusi, hipotesis, atau gagasan baru)',
        ];
        $bloomCode = strtoupper(trim((string) ($opsi['bloom_level'] ?? '')));
        $bloom = $bloomMap[$bloomCode]
            ?? ([1 => $bloomMap['C2'], 2 => $bloomMap['C4'], 3 => $bloomMap['C5']][$kesulitan] ?? $bloomMap['C4']);

        $level = [1 => 'Rendah / Mudah', 2 => 'Sedang / Standar Nasional', 3 => 'Tinggi / HOTS'][$kesulitan] ?? 'Sedang / Standar Nasional';
        $materi = $topik !== '' ? $topik : ('materi umum mata pelajaran '.$mapel);

        $levelAkmRaw = (string) ($opsi['level_akm'] ?? 'otomatis');
        $levelAkmLabel = match ($levelAkmRaw) {
            'L1' => 'L1 — Pemahaman (menemukan/menginterpretasi informasi tersurat)',
            'L2' => 'L2 — Penerapan (mengaplikasikan konsep pada konteks)',
            'L3' => 'L3 — Penalaran (menganalisis, mengevaluasi, dan menyimpulkan secara mendalam)',
            default => "Otomatis mengikuti level Bloom {$bloomCode}",
        };

        $konteksAkmRaw = (string) ($opsi['konteks_akm'] ?? 'otomatis');
        $konteksAkmLabel = match ($konteksAkmRaw) {
            'personal' => 'Personal (kehidupan sehari-hari, hobi, sekolah, keluarga)',
            'sosial_budaya' => 'Sosial Budaya (masyarakat, budaya, lingkungan sosial, kewarganegaraan)',
            'saintifik' => 'Saintifik (fenomena alam, sains, teknologi, data empiris)',
            default => 'Campuran seimbang antara konteks Personal, Sosial Budaya, dan Saintifik',
        };

        $modeSoal = (string) ($opsi['mode_soal'] ?? 'akm');
        $modeLabel = match ($modeSoal) {
            'akm' => 'Asesmen Nasional / AKM (wajib memuat stimulus kontekstual bermakna dengan pertanyaan berbasis penalaran)',
            'hots' => 'HOTS / Penalaran Tingkat Tinggi (menuntut transfer konsep, analisis multi-langkah, atau evaluasi kritis)',
            default => 'Reguler / Standar Sekolah (ringkas, jelas, kontekstual, langsung menguji indikator)',
        };

        $isEnglishSubject = str_contains(mb_strtolower($mapel), 'inggris') || str_contains(mb_strtolower($mapel), 'english');
        $bahasaInstruksi = $isEnglishSubject
            ? 'Karena mata pelajaran adalah Bahasa Inggris, seluruh teks stimulus, pertanyaan, dan opsi jawaban WAJIB ditulis dalam Bahasa Inggris yang alami dan gramatikal (kecuali jika indikator secara eksplisit meminta terjemahan).'
            : 'Gunakan Bahasa Indonesia baku (EYD V), jelas, komunikatif, dan tidak ambigu.';

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan (Assessment Specialist) Kurikulum Merdeka & Asesmen Nasional (AKM), mengikuti Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025.\n\n";
        $prompt .= "TUGAS: Buat {$jumlah} butir soal berkualitas tinggi yang TEPAT MENGUKUR indikator berikut.\n";
        $prompt .= "- Mata Pelajaran: {$mapel}\n";
        if (! empty($opsi['tingkat'])) {
            $prompt .= "- Tingkat / Kelas: Kelas {$opsi['tingkat']}\n";
        }
        if (! empty($opsi['fase'])) {
            $faseLabel = match (strtoupper($opsi['fase'])) {
                'D' => 'Fase D (SMP/MTs)',
                'E' => 'Fase E (SMA/MA/SMK Kelas X)',
                'F' => 'Fase F (SMA/MA/SMK Kelas XI–XII)',
                default => 'Fase '.$opsi['fase'],
            };
            $prompt .= "- Fase: {$faseLabel}\n";
            $prompt .= "- Capaian Pembelajaran: acu CP {$faseLabel} untuk mata pelajaran ini; soal harus di dalam lingkup CP fase tersebut.\n";
        }
        $prompt .= "- Topik / Materi: {$materi}\n";
        if (! empty($opsi['tujuan_pembelajaran'])) {
            $prompt .= "- Tujuan Pembelajaran (TP — acuan kompetensi utama): {$opsi['tujuan_pembelajaran']}\n";
        }
        if (! empty($opsi['indikator'])) {
            $prompt .= "- Indikator Soal (WAJIB diukur secara spesifik oleh butir ini): {$opsi['indikator']}\n";
        }
        $prompt .= "- Taksonomi Bloom / Kesulitan: {$bloom} ({$level})\n";
        $prompt .= "- Level AKM: {$levelAkmLabel}\n";
        $prompt .= "- Konteks AKM: {$konteksAkmLabel}\n";
        $prompt .= "- Mode Soal: {$modeLabel}\n";
        $prompt .= "- Jenis Stimulus: {$stimulusLabel}\n";
        if ($fokus !== '') {
            $prompt .= "- Fokus Kompetensi: {$fokus}\n";
        }

        $prompt .= "\nSTANDAR KUALITAS:\n";
        $prompt .= "1. PISAHKAN 'stimulus' dan 'soal':\n";
        $prompt .= "   - Properti 'stimulus': berisi teks wacana, kasus, tabel, data, atau kutipan kontekstual dalam HTML rapi (tanpa kalimat pertanyaan) sesuai jenis stimulus ({$stimulusLabel}) dan konteks ({$konteksAkmLabel}). Jika soal tidak memerlukan wacana/konteks tambahan, isi dengan string kosong \"\".\n";
        $prompt .= "   - Properti 'soal': berisi HANYA kalimat pertanyaan atau perintah inti dalam HTML (misal <p>...</p>), TANPA mengulang teks stimulus.\n";
        $prompt .= "2. Soal HARUS mengukur ketercapaian Tujuan Pembelajaran (TP) dan Indikator Soal yang diberikan secara tepat, serta menggunakan kata kerja operasional sesuai {$bloom}.\n";
        $prompt .= "3. Pengecoh (distractor) harus logis, homogen, panjang kalimatnya seimbang dengan kunci jawaban, dan mewakili miskonsepsi yang realistis.\n";
        $prompt .= "4. {$bahasaInstruksi}\n\n";

        if (! empty($opsi['has_reference_image'])) {
            $prompt .= "GAMBAR REFERENSI TERLAMPIR (MULTIMODAL):\n";
            $prompt .= "- Guru telah melampirkan sebuah gambar stimulus (foto, diagram, grafik, atau tabel).\n";
            $prompt .= "- Analisis isi gambar tersebut secara cermat dan susun pertanyaan yang SECARA LANGSUNG menguji pemahaman/analisis siswa terhadap gambar tersebut.\n";
            $prompt .= "- Jangan mengarang angka, label, atau objek yang tidak terlihat pada gambar.\n";
            $prompt .= "- Karena gambar referensi akan otomatis disematkan di atas stimulus, isi properti 'stimulus' dengan konteks pengantar singkat (jika perlu) tanpa menyisipkan tag <img> palsu.\n\n";
        }

        if (! empty($opsi['sertakan_visual'])) {
            $prompt .= "PANDUAN VISUAL OTOMATIS (gambar, ilustrasi, diagram, grafik, tabel, atau foto):\n";
            $prompt .= "- Evaluasi apakah setiap butir soal membutuhkan elemen visual agar lebih jelas, kontekstual, dan autentik.\n";
            $prompt .= "- Jika butuh TABEL DATA: sajikan HTML <table> rapi (border, header jelas, judul, dan satuan) di dalam 'stimulus'.\n";
            $prompt .= "- Jika butuh GRAFIK / DIAGRAM / SKEMA / BANGUN GEOMETRI: sajikan satu blok inline <svg viewBox=\"0 0 720 420\" width=\"100%\" style=\"max-width:720px;height:auto;display:block;margin:10px auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;font-family:system-ui,-apple-system,sans-serif;\" xmlns=\"http://www.w3.org/2000/svg\">...</svg> di dalam 'stimulus' dengan tata letak lega, anti-tabrakan teks, panah jelas (<marker>), dan legenda bawah bila label panjang.\n";
            $prompt .= "- Jika butuh FOTO / ILUSTRASI REALISTIS (mis. anatomi, peta, alat laboratorium, fenomena alam, adegan cerita): isi properti opsional \"image_prompt\" (deskripsi visual singkat dan jelas dalam Bahasa Inggris, tanpa teks panjang di dalam gambar) dan \"image_alt\" (deskripsi singkat Bahasa Indonesia).\n";
            $prompt .= "- Jika soal tidak memerlukan visual tambahan, jangan memaksakan visual dan biarkan \"image_prompt\" kosong.\n\n";
        }

        if (str_contains(mb_strtolower($stimulusLabel), 'inline svg') || ! empty($opsi['sertakan_visual'])) {
            $prompt .= "ATURAN KERAPIAN & ANTI-TABRAKAN SVG (WAJIB DIPATUHI):\n";
            $prompt .= "1. Gunakan kanvas lega viewBox=\"0 0 720 420\" (tinggi boleh ditambah hingga 480 bila ada legenda bawah) dengan margin luar minimal 36px.\n";
            $prompt .= "2. JUDUL diagram wajib di tengah atas (x=\"360\" y=\"32\", font-size=\"16\", font-weight=\"700\", text-anchor=\"middle\").\n";
            $prompt .= "3. Setiap garis/panah penghubung pada diagram alir/proses/siklus WAJIB memiliki kepala panah (<defs><marker ... markerWidth=\"7\" markerHeight=\"7\" orient=\"auto-start-reverse\">) agar arah aliran jelas.\n";
            $prompt .= "4. DILARANG menumpuk teks di atas garis, panah, atau border kotak. Jaga jarak vertikal minimal 40px antara kotak dan kurva/label.\n";
            $prompt .= "5. Untuk label panjang (>22 karakter), JANGAN ditaruh berdesakan di antara dua kotak! Gunakan penanda ringkas bernomor (1), (2), (3), (4) dengan badge putih/lingkaran kecil di tengah panah, lalu tuliskan keterangan lengkapnya secara rapi di baris legenda di bagian bawah SVG.\n";
            $prompt .= "6. Gunakan paint-order=\"stroke\" stroke=\"#ffffff\" stroke-width=\"5\" stroke-linejoin=\"round\" pada setiap <text> label garis agar 100% terbaca.\n";
            $prompt .= "7. Elemen yang diizinkan: <svg>, <defs>, <marker>, <rect>, <circle>, <ellipse>, <line>, <polyline>, <polygon>, <path>, <text>, <tspan>, <g>. DILARANG memakai <script>, <foreignObject>, on*, atau tautan eksternal.\n";
            $prompt .= "8. Pastikan pertanyaan pada properti 'soal' benar-benar membutuhkan pembacaan/analisis dari diagram SVG tersebut.\n\n";
        }

        $prompt .= $this->aiTypeFormatInstruction($tipe, $subtipePg2)."\n\n";

        $interactionType = (string) ($opsi['interaction_type'] ?? '');
        if ($interactionType === 'numberline') {
            $prompt .= "MODE INTERAKTIF AKM: NUMBER LINE (GARIS BILANGAN).\n"
                ."Setiap objek JSON WAJIB menyertakan properti 'interaction_data' berisi: "
                ."{\"min\":0,\"max\":100,\"step\":5,\"correct_value\":45,\"tolerance\":0} (sesuaikan rentang angka & kunci dengan pertanyaan).\n"
                ."Pertanyaan harus meminta siswa menentukan/menempatkan nilai tepat pada garis bilangan.\n\n";
        } elseif ($interactionType === 'hotspot') {
            $imgHint = ! empty($opsi['hotspot_image_url']) ? $opsi['hotspot_image_url'] : 'https://placehold.co/600x360?text=Gambar+Hotspot';
            $prompt .= "MODE INTERAKTIF AKM: HOTSPOT (KLIK AREA PADA GAMBAR).\n"
                ."Setiap objek JSON WAJIB menyertakan properti 'interaction_data' berisi: "
                ."{\"image_url\":\"{$imgHint}\",\"regions\":[{\"id\":\"r1\",\"shape\":\"rect\",\"coords\":[30,30,140,110]},{\"id\":\"r2\",\"shape\":\"rect\",\"coords\":[180,30,290,110]},{\"id\":\"r3\",\"shape\":\"rect\",\"coords\":[330,30,440,110]}],\"correct_region\":\"r1\"}.\n"
                ."Pertanyaan harus meminta siswa mengklik area/bagian tertentu pada gambar.\n\n";
        }

        $prompt .= "ATURAN OUTPUT:\n";
        $prompt .= "1. Balas HANYA JSON array valid berisi {$jumlah} objek.\n";
        $prompt .= "2. JANGAN sertakan teks pembuka, penjelasan, atau markdown triple backticks.\n";

        return $prompt;
    }

    /**
     * Instruksi format JSON per tipe soal.
     */
    private function aiTypeFormatInstruction(int $tipe, string $subtipePg2 = 'pgk'): string
    {
        return match (true) {
            $tipe === 2 && $subtipePg2 === 'pgkk' => "TIPE SOAL: PG Kompleks Benar/Salah (setiap pernyataan dinilai terpisah).\n"
                ."Setiap objek berisi 'stimulus' (teks/konteks HTML atau \"\"), 'soal' (pertanyaan inti HTML), dan 4-5 pernyataan pada 'opsi'.\n"
                ."FORMAT JSON: [{\"stimulus\":\"<p>Teks stimulus...</p>\",\"soal\":\"<p>Pertanyaan inti...</p>\",\"opsi\":{\"a\":\"Pernyataan 1\",\"b\":\"Pernyataan 2\",\"c\":\"Pernyataan 3\",\"d\":\"Pernyataan 4\",\"e\":\"Pernyataan 5\"},\"jawaban\":{\"a\":\"B\",\"b\":\"S\",\"c\":\"B\",\"d\":\"S\",\"e\":\"B\"}}]\n"
                ."PENTING: 'jawaban' WAJIB objek yang memetakan SETIAP huruf opsi ke \"B\" (benar) atau \"S\" (salah); tidak boleh ada huruf yang terlewat, dan jangan isi seluruhnya dengan \"B\".",
            $tipe === 2 => "TIPE SOAL: PG Kompleks (pilih beberapa jawaban benar, minimal 2 kunci).\n"
                ."Setiap objek berisi 'stimulus' (teks/konteks HTML atau \"\"), 'soal' (pertanyaan inti HTML), dan 4-5 pernyataan pada 'opsi'.\n"
                ."FORMAT JSON: [{\"stimulus\":\"<p>Teks stimulus...</p>\",\"soal\":\"<p>Pertanyaan inti...</p>\",\"opsi\":{\"a\":\"Pernyataan 1\",\"b\":\"Pernyataan 2\",\"c\":\"Pernyataan 3\",\"d\":\"Pernyataan 4\",\"e\":\"Pernyataan 5\"},\"jawaban\":[\"a\",\"c\"]}]\n"
                ."PENTING: 'jawaban' WAJIB array huruf opsi yang benar (2-4 huruf).",
            $tipe === 3 => "TIPE SOAL: Menjodohkan.\n"
                ."Sajikan 'stimulus' (jika ada), 'soal' (perintah inti), dan 4-5 pasangan yang saling berkaitan.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pasangkan istilah berikut...</p>","pairs":[{"kiri":"Istilah A","kanan":"Pasangan A"}]}]',
            $tipe === 4 => "TIPE SOAL: Isian Singkat.\n"
                ."KETENTUAN: Jawaban WAJIB terdiri dari TEPAT SATU KATA, singkat dan presisi.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pertanyaan inti...</p>","jawaban":"satu kata"}]',
            $tipe === 5 => "TIPE SOAL: Uraian / Esai.\n"
                ."KETENTUAN: 'jawaban' berisi uraian jawaban dalam HTML; JANGAN sertakan rubrik atau pedoman penskoran.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pertanyaan inti...</p>","jawaban":"<p>uraian jawaban</p>"}]',
            default => "TIPE SOAL: Pilihan Ganda (A-E).\n"
                ."ATURAN: Sebarkan kunci jawaban secara merata di antara a/b/c/d/e, jangan selalu 'c'.\n"
                .'FORMAT JSON: [{"stimulus":"<p>Teks stimulus...</p>","soal":"<p>Pertanyaan inti...</p>","opsi_a":"...","opsi_b":"...","opsi_c":"...","opsi_d":"...","opsi_e":"...","jawaban":"b"}]',
        };
    }

    /**
     * Panggil Gemini dan uraikan hasilnya menjadi array butir soal.
     * Retry mengikuti konfigurasi ai.gemini.*; melempar exception bila gagal.
     */
    private function callGeminiJson(string $apiKey, string $prompt, string $aiModelChoice = 'auto', ?array $inlineImagePart = null): array
    {
        $model = $this->lastAiModel = match ($aiModelChoice) {
            'flash_lite' => 'gemini-3.5-flash-lite',
            'flash' => 'gemini-3.5-flash',
            default => $this->modelAi(),
        };
        $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";

        $timeout = (int) config('ai.gemini.timeout', 30);
        $maxRetries = max(1, (int) config('ai.gemini.max_retries', 3));
        $retryDelay = max(1, (int) config('ai.gemini.retry_base_delay', 2));

        $generationConfig = [
            'response_mime_type' => 'application/json',
            'temperature' => 0.8,
        ];

        if (str_starts_with($model, 'gemini-2.5')) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        $parts = [['text' => $prompt]];
        if ($inlineImagePart !== null) {
            $parts[] = $inlineImagePart;
        }

        $payload = [
            'contents' => [
                ['role' => 'user', 'parts' => $parts],
            ],
            'generationConfig' => $generationConfig,
        ];

        $lastError = null;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = Http::timeout($timeout)->post($url, $payload);

                if ($response->successful()) {
                    $parts = $response->json('candidates.0.content.parts');
                    $text = is_array($parts)
                        ? collect($parts)
                            ->reject(fn ($part) => is_array($part) && ($part['thought'] ?? false) === true)
                            ->pluck('text')
                            ->filter(fn ($item) => is_string($item) && $item !== '')
                            ->implode('')
                        : (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $items = $this->parseAiJson($text);
                    if (! empty($items)) {
                        return $items;
                    }
                    throw new \RuntimeException('Respons AI tidak memuat butir soal yang valid.');
                }

                $lastError = 'HTTP '.$response->status().' - '.mb_substr($response->body(), 0, 300);
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }

            if ($attempt < $maxRetries) {
                sleep($retryDelay * $attempt);
            }
        }

        throw new \RuntimeException('Gagal memanggil Gemini AI: '.($lastError ?? 'penyebab tidak diketahui'));
    }

    /** Model Gemini bawaan: pilihan di pengaturan aplikasi, lalu config. */
    private function modelAi(): string
    {
        return \App\Services\GeminiClient::resolveModel();
    }

    /**
     * Catat satu hasil generate AI bank soal untuk audit. Kegagalan mencatat
     * tidak boleh menggagalkan alur guru.
     */
    private function catatAi(Request $request, string $fitur, string $prompt, mixed $hasil, string $status, int $jumlahButir): void
    {
        try {
            AiGenerationLog::create([
                'user_id' => $request->user()?->id,
                'fitur' => $fitur,
                'prompt' => $prompt,
                'response' => $hasil === null ? null : json_encode($hasil, JSON_UNESCAPED_UNICODE),
                'model' => $this->lastAiModel !== '' ? $this->lastAiModel : $this->modelAi(),
                'status' => $status,
                'item_count' => $jumlahButir,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencatat ai_generation_logs: '.$e->getMessage());
        }
    }

    /**
     * Uraikan teks JSON dari AI (toleran terhadap markdown fence & pembungkus objek).
     */
    private function parseAiJson(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', $text) ?? $text;

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            $start = strpos($text, '[');
            $end = strrpos($text, ']');
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($text, $start, $end - $start + 1), true);
            }
        }

        if (! is_array($decoded)) {
            return [];
        }

        if (isset($decoded['items']) && is_array($decoded['items'])) {
            return $decoded['items'];
        }
        if (isset($decoded['preview']) && is_array($decoded['preview'])) {
            return $decoded['preview'];
        }
        if (isset($decoded['soal'])) {
            return [$decoded];
        }

        return array_values(array_filter($decoded, 'is_array'));
    }

    /**
     * Normalisasi keluaran AI ke format baku per tipe (kontrak sama dengan view editor).
     */
    private function normalizeAiItems(
        array $items,
        int $tipe,
        int $jumlah,
        string $subtipePg2 = 'pgk',
        string $interactionType = '',
        string $hotspotImageUrl = ''
    ): array {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $stimulus = $this->sanitizeAiHtml(trim((string) ($item['stimulus'] ?? $item['wacana'] ?? '')));
            $soal = $this->sanitizeAiHtml(trim((string) ($item['soal'] ?? $item['question'] ?? '')));
            if ($soal === '') {
                continue;
            }

            // Fallback jika model membungkus stimulus di awal 'soal' dengan <div class="stimulus">...</div>
            if ($stimulus === '' && preg_match('/^\s*<div[^>]*class=["\'][^"\']*stimulus[^"\']*["\'][^>]*>(.*?)<\/div>\s*(.*)$/is', $soal, $m)) {
                $stimulus = trim($m[1]);
                $remainingSoal = trim($m[2]);
                if ($remainingSoal !== '') {
                    $soal = $remainingSoal;
                }
            }

            $entry = match (true) {
                $tipe === 2 && $subtipePg2 === 'pgkk' => $this->normalizeAiPgkkItem($item, $soal),
                $tipe === 2 => $this->normalizeAiPgkItem($item, $soal),
                $tipe === 3 => $this->normalizeAiMatchingItem($item, $soal),
                $tipe === 4 => ['soal' => $soal, 'jawaban' => $this->firstWord((string) ($item['jawaban'] ?? ''))],
                $tipe === 5 => ['soal' => $soal, 'jawaban' => (string) ($item['jawaban'] ?? '')],
                default => $this->normalizeAiPgItem($item, $soal),
            };
            // Butir yang kuncinya tidak cocok dengan opsi tidak dibawa ke pratinjau.
            if ($entry === null) {
                continue;
            }
            $entry['stimulus'] = $stimulus;

            $imgPrompt = trim((string) ($item['image_prompt'] ?? ''));
            if ($imgPrompt !== '') {
                $entry['image_prompt'] = mb_substr($imgPrompt, 0, 500);
                $entry['image_alt'] = mb_substr(trim(strip_tags((string) ($item['image_alt'] ?? 'Ilustrasi soal'))), 0, 160);
            }

            $effInteractionType = $interactionType !== ''
                ? $interactionType
                : strtolower(trim((string) ($item['interaction_type'] ?? '')));
            if (in_array($effInteractionType, ['numberline', 'hotspot'], true)) {
                $rawInteractionData = is_array($item['interaction_data'] ?? null) ? $item['interaction_data'] : [];
                $entry['interaction_type'] = $effInteractionType;
                $entry['interaction_data'] = $this->normalizeAiInteractionData($effInteractionType, $rawInteractionData, $hotspotImageUrl);
            }

            $normalized[] = $entry;

            if (count($normalized) >= $jumlah) {
                break;
            }
        }

        return $normalized;
    }

    /**
     * Panggil API image generation (Imagen / Gemini) untuk menghasilkan gambar raster
     * lalu simpan ke penyimpanan aset soal melalui QuestionAssetService.
     * Mengembalikan URL publik atau null bila gagal/tidak tersedia.
     */
    private function generateAndStoreAiImage(string $apiKey, string $imagePrompt): ?string
    {
        $model = trim((string) config('ai.gemini.image_model', 'imagen-3.0-generate-002'));
        if ($model === '') {
            return null;
        }

        $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUri}/models/{$model}:predict?key={$apiKey}";

        try {
            $response = Http::timeout(45)->post($url, [
                'instances' => [
                    ['prompt' => $imagePrompt],
                ],
                'parameters' => [
                    'sampleCount' => 1,
                    'aspectRatio' => '4:3',
                ],
            ]);

            if (! $response->successful()) {
                Log::warning('AI image generation gagal HTTP '.$response->status().': '.mb_substr($response->body(), 0, 200));

                return null;
            }

            $b64 = (string) ($response->json('predictions.0.bytesBase64Encoded') ?? '');
            if ($b64 === '') {
                return null;
            }

            $bytes = base64_decode($b64, true);
            if ($bytes === false || $bytes === '') {
                return null;
            }

            $path = $this->assets->simpanGambarBytes($bytes, 'ai');

            return asset('storage/'.$path);
        } catch (\Throwable $e) {
            Log::warning('AI image generation gagal: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Bersihkan HTML/SVG hasil AI dari tag & atribut berbahaya sambil tetap
     * mengizinkan elemen vektor inline SVG aman (<svg>, <rect>, <circle>, <path>, <text>, dsb.).
     */
    private function sanitizeAiHtml(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $clean = preg_replace('/<\s*(script|iframe|object|embed|foreignObject)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html) ?? $html;
        $clean = preg_replace('/<\s*(script|iframe|object|embed|foreignObject)\b[^>]*\/?>/is', '', $clean) ?? $clean;
        // Hapus event handler inline seperti onclick=..., onload=...
        $clean = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        // Hapus skema javascript: atau vbscript: pada href/src/xlink:href
        $clean = preg_replace('/\s+(href|src|xlink:href)\s*=\s*(["\']?)\s*(?:javascript|vbscript):[^"\'>\s]*\2/i', '', $clean) ?? $clean;

        // Rapikan tampilan inline SVG (font konsisten, responsif, dan halo putih pada label agar tidak terpotong garis).
        if (stripos($clean, '<svg') !== false) {
            $clean = $this->polishAiSvg($clean);
        }

        return trim($clean);
    }

    /**
     * Post-processing ringan pada SVG hasil AI agar lebih rapi dan teks tidak terpotong garis.
     */
    private function polishAiSvg(string $html): string
    {
        return preg_replace_callback('/<svg\b([^>]*)>(.*?)<\/svg>/is', function (array $m): string {
            $attrs = $m[1];
            $inner = $m[2];

            // Pastikan font modern & lebar responsif tanpa menimpa style khusus yang sudah ada.
            if (preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/i', $attrs, $sm)) {
                $style = rtrim(trim($sm[2]), ';');
                if (! str_contains(strtolower($style), 'font-family')) {
                    $style .= ';font-family:system-ui,-apple-system,Segoe UI,sans-serif';
                }
                if (! str_contains(strtolower($style), 'max-width')) {
                    $style .= ';max-width:100%';
                }
                if (! str_contains(strtolower($style), 'height:')) {
                    $style .= ';height:auto';
                }
                $attrs = str_replace($sm[0], 'style="'.$style.'"', $attrs);
            } else {
                $attrs .= ' style="max-width:100%;height:auto;display:block;margin:10px auto;font-family:system-ui,-apple-system,Segoe UI,sans-serif;"';
            }

            // Beri halo putih halus pada <text> berwarna gelap yang belum memiliki stroke
            // sehingga label tetap jelas walaupun berdekatan dengan garis atau kurva.
            $inner = preg_replace_callback('/<text\b([^>]*)>/i', function (array $tm): string {
                $tAttrs = $tm[1];
                if (preg_match('/\bstroke\s*=/i', $tAttrs)) {
                    return $tm[0];
                }
                if (preg_match('/\bfill\s*=\s*["\']\s*(#fff(?:fff)?|white|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\))\s*["\']/i', $tAttrs)) {
                    return $tm[0];
                }

                return '<text'.$tAttrs.' paint-order="stroke" stroke="#ffffff" stroke-width="4" stroke-linejoin="round">';
            }, $inner) ?? $inner;

            return '<svg'.$attrs.'>'.$inner.'</svg>';
        }, $html) ?? $html;
    }

    private function normalizeAiInteractionData(string $type, array $raw, string $hotspotImageUrl = ''): array
    {
        if ($type === 'numberline') {
            $min = (float) ($raw['min'] ?? 0);
            $max = (float) ($raw['max'] ?? 100);
            if ($max <= $min) {
                $max = $min + 100;
            }
            $step = max(0.01, (float) ($raw['step'] ?? 1));
            $correct = (float) ($raw['correct_value'] ?? (($min + $max) / 2));
            $tolerance = max(0.0, (float) ($raw['tolerance'] ?? 0));

            return [
                'min' => $min,
                'max' => $max,
                'step' => $step,
                'correct_value' => $correct,
                'tolerance' => $tolerance,
            ];
        }

        $imageUrl = trim((string) ($hotspotImageUrl !== '' ? $hotspotImageUrl : ($raw['image_url'] ?? '')));
        $regions = [];
        foreach ((array) ($raw['regions'] ?? []) as $idx => $r) {
            if (! is_array($r)) {
                continue;
            }
            $coords = is_array($r['coords'] ?? null) ? $r['coords'] : [20 + ($idx * 120), 20, 110 + ($idx * 120), 100];
            $regions[] = [
                'id' => trim((string) ($r['id'] ?? ('r'.($idx + 1)))) ?: ('r'.($idx + 1)),
                'shape' => 'rect',
                'coords' => [
                    (int) ($coords[0] ?? 20),
                    (int) ($coords[1] ?? 20),
                    (int) ($coords[2] ?? 120),
                    (int) ($coords[3] ?? 100),
                ],
            ];
        }
        if (empty($regions)) {
            $regions = [
                ['id' => 'r1', 'shape' => 'rect', 'coords' => [30, 30, 130, 110]],
                ['id' => 'r2', 'shape' => 'rect', 'coords' => [170, 30, 270, 110]],
                ['id' => 'r3', 'shape' => 'rect', 'coords' => [310, 30, 410, 110]],
            ];
        }
        $correctRegion = trim((string) ($raw['correct_region'] ?? ($regions[0]['id'] ?? 'r1')));

        return [
            'image_url' => $imageUrl,
            'regions' => $regions,
            'correct_region' => $correctRegion,
        ];
    }

    /**
     * Opsi huruf A–E yang benar-benar terisi (teksnya tidak kosong).
     *
     * @return array<string, string> huruf besar => teks
     */
    private function opsiTerisi(array $opsi): array
    {
        $terisi = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $L) {
            $teks = trim(strip_tags((string) ($opsi[$L] ?? $opsi[strtolower($L)] ?? '')));
            if ($teks !== '') {
                $terisi[$L] = $teks;
            }
        }

        return $terisi;
    }

    /**
     * Kunci PG tunggal wajib menunjuk opsi yang terisi. Huruf kosong atau di luar
     * A–E menghasilkan null supaya butir tidak tersimpan dengan kunci tanpa opsi.
     */
    private function kunciPgSah(array $opsi, mixed $kunci): ?string
    {
        $huruf = strtoupper(substr((string) preg_replace('/[^a-eA-E]/', '', (string) $kunci), 0, 1));

        return isset($this->opsiTerisi($opsi)[$huruf]) ? $huruf : null;
    }

    /**
     * Kunci PGK: hanya huruf yang opsinya terisi, tanpa duplikat. Null bila
     * tersisa kurang dari dua kunci sah, karena PGK butuh minimal dua jawaban.
     */
    private function kunciPgkSah(array $opsi, mixed $keys): ?array
    {
        $terisi = $this->opsiTerisi($opsi);
        $diminta = is_string($keys) ? (preg_split('/[^a-eA-E]+/', $keys) ?: []) : (array) $keys;

        $sah = [];
        foreach ($diminta as $k) {
            $huruf = strtoupper(trim((string) $k));
            if (isset($terisi[$huruf]) && ! in_array($huruf, $sah, true)) {
                $sah[] = $huruf;
            }
        }

        return count($sah) >= 2 ? $sah : null;
    }

    private function normalizeAiPgItem(array $item, string $soal): ?array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($item['opsi_'.$k] ?? $source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $kunci = $this->kunciPgSah($opsi, $item['jawaban'] ?? '');

        return $kunci === null ? null : [
            'soal' => $soal,
            'opsi_a' => $opsi['a'],
            'opsi_b' => $opsi['b'],
            'opsi_c' => $opsi['c'],
            'opsi_d' => $opsi['d'],
            'opsi_e' => $opsi['e'],
            'jawaban' => strtolower($kunci),
        ];
    }

    /**
     * Butir AI bentuk Benar/Salah: status B/S untuk setiap pernyataan yang terisi.
     * Kunci dikembalikan sebagai peta huruf → B/S supaya pratinjau editor dan
     * mapAiItemForStorage memakai bentuk yang sama dengan simpan manual.
     */
    private function normalizeAiPgkkItem(array $item, string $soal): array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $raw = $item['jawaban'] ?? $item['kunci'] ?? [];
        $raw = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;

        $jawaban = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $nilai = is_array($raw) ? ($raw[$k] ?? $raw[strtoupper($k)] ?? null) : null;
            $normal = KunciBenarSalah::normalisasi($nilai);
            $jawaban[$k] = $normal ?? 'B';
        }

        return ['soal' => $soal, 'opsi' => $opsi, 'jawaban' => $jawaban];
    }

    private function normalizeAiPgkItem(array $item, string $soal): ?array
    {
        $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
        $opsi = [];
        foreach (['a', 'b', 'c', 'd', 'e'] as $k) {
            $opsi[$k] = (string) ($source[$k] ?? $source[strtoupper($k)] ?? '');
        }

        $keys = $this->kunciPgkSah($opsi, $item['jawaban'] ?? $item['kunci'] ?? []);

        return $keys === null ? null : ['soal' => $soal, 'opsi' => $opsi, 'jawaban' => array_map('strtolower', $keys)];
    }

    private function normalizeAiMatchingItem(array $item, string $soal): array
    {
        $pairs = [];
        $raw = $item['pairs'] ?? $item['pasangan'] ?? [];

        if (is_array($raw)) {
            foreach ($raw as $pair) {
                if (! is_array($pair)) {
                    continue;
                }
                $kiri = trim((string) ($pair['kiri'] ?? $pair['left'] ?? ''));
                $kanan = trim((string) ($pair['kanan'] ?? $pair['right'] ?? ''));
                if ($kiri !== '' && $kanan !== '') {
                    $pairs[] = ['kiri' => $kiri, 'kanan' => $kanan];
                }
            }
        }

        if (empty($pairs)) {
            $pairs = [
                ['kiri' => 'Istilah 1', 'kanan' => 'Pasangan 1'],
                ['kiri' => 'Istilah 2', 'kanan' => 'Pasangan 2'],
                ['kiri' => 'Istilah 3', 'kanan' => 'Pasangan 3'],
                ['kiri' => 'Istilah 4', 'kanan' => 'Pasangan 4'],
            ];
        }

        return ['soal' => $soal, 'pairs' => $pairs];
    }

    private function firstWord(string $value): string
    {
        $clean = trim(strip_tags($value));
        if ($clean === '') {
            return '';
        }

        $parts = preg_split('/\s+/', $clean) ?: [];

        return (string) ($parts[0] ?? '');
    }

    /**
     * Generator template cadangan: dipakai saat AI belum siap / gagal, agar
     * editor tetap terisi dengan format yang sesuai tipe soal yang dipilih.
     */
    private function fallbackAiItems(
        string $mapel,
        string $topik,
        int $tipe,
        int $jumlah,
        int $kesulitan,
        string $subtipePg2 = 'pgk',
        string $interactionType = '',
        string $hotspotImageUrl = '',
        string $stimulusType = ''
    ): array {
        $label = [1 => 'Mudah', 2 => 'Sedang', 3 => 'Sukar'][$kesulitan] ?? 'Sedang';
        $materi = $topik !== '' ? $topik : ($mapel !== '' ? $mapel : 'Materi Pembelajaran');
        $items = [];
        $pakaiSvg = strtolower(trim($stimulusType)) === 'grafik_diagram_svg';

        for ($i = 1; $i <= $jumlah; $i++) {
            if ($pakaiSvg) {
                $svgJudul = e(mb_substr($materi, 0, 48));
                $stimulus = "<p><strong>Diagram {$label} &mdash; {$svgJudul} (butir {$i})</strong></p>"
                    .'<svg viewBox="0 0 600 240" width="100%" style="max-width:600px;height:auto;display:block;margin:8px auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;" xmlns="http://www.w3.org/2000/svg">'
                    .'<text x="300" y="28" text-anchor="middle" font-size="14" font-weight="bold" fill="#0f172a">Contoh Diagram Data (Ganti sesuai materi)</text>'
                    .'<line x1="70" y1="190" x2="540" y2="190" stroke="#64748b" stroke-width="2"/>'
                    .'<line x1="70" y1="50" x2="70" y2="190" stroke="#64748b" stroke-width="2"/>'
                    .'<rect x="120" y="130" width="60" height="60" fill="#3b82f6" rx="4"/><text x="150" y="122" text-anchor="middle" font-size="12" fill="#0f172a">30</text><text x="150" y="210" text-anchor="middle" font-size="12" fill="#475569">A</text>'
                    .'<rect x="230" y="90" width="60" height="100" fill="#10b981" rx="4"/><text x="260" y="82" text-anchor="middle" font-size="12" fill="#0f172a">50</text><text x="260" y="210" text-anchor="middle" font-size="12" fill="#475569">B</text>'
                    .'<rect x="340" y="110" width="60" height="80" fill="#f59e0b" rx="4"/><text x="370" y="102" text-anchor="middle" font-size="12" fill="#0f172a">40</text><text x="370" y="210" text-anchor="middle" font-size="12" fill="#475569">C</text>'
                    .'<rect x="450" y="70" width="60" height="120" fill="#6366f1" rx="4"/><text x="480" y="62" text-anchor="middle" font-size="12" fill="#0f172a">60</text><text x="480" y="210" text-anchor="middle" font-size="12" fill="#475569">D</text>'
                    .'</svg>';
            } else {
                $stimulus = "<p><strong>Stimulus {$label} &mdash; ".e($materi)." (butir {$i})</strong></p>"
                    .'<p>Gantikan paragraf ini dengan kasus, teks, atau data kontekstual yang relevan.</p>';
            }
            $soal = "<p>Pertanyaan {$i}: tuliskan pertanyaan {$label} terkait <em>".e($materi).'</em>.</p>';

            $entry = match (true) {
                $tipe === 2 && $subtipePg2 === 'pgkk' => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi' => [
                        'a' => 'Pernyataan benar 1',
                        'b' => 'Pernyataan salah 1',
                        'c' => 'Pernyataan benar 2',
                        'd' => 'Pernyataan salah 2',
                        'e' => 'Pernyataan benar 3',
                    ],
                    'jawaban' => ['a' => 'B', 'b' => 'S', 'c' => 'B', 'd' => 'S', 'e' => 'B'],
                ],
                $tipe === 2 => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi' => [
                        'a' => 'Pernyataan benar 1',
                        'b' => 'Pernyataan salah 1',
                        'c' => 'Pernyataan benar 2',
                        'd' => 'Pernyataan salah 2',
                        'e' => 'Pernyataan benar 3',
                    ],
                    'jawaban' => ['a', 'c', 'e'],
                ],
                $tipe === 3 => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'pairs' => [
                        ['kiri' => 'Istilah 1', 'kanan' => 'Pasangan 1'],
                        ['kiri' => 'Istilah 2', 'kanan' => 'Pasangan 2'],
                        ['kiri' => 'Istilah 3', 'kanan' => 'Pasangan 3'],
                        ['kiri' => 'Istilah 4', 'kanan' => 'Pasangan 4'],
                    ],
                ],
                $tipe === 4 => ['stimulus' => $stimulus, 'soal' => $soal, 'jawaban' => 'jawaban'],
                $tipe === 5 => ['stimulus' => $stimulus, 'soal' => $soal, 'jawaban' => '<p>Tuliskan uraian jawaban lengkap di sini.</p>'],
                default => [
                    'stimulus' => $stimulus,
                    'soal' => $soal,
                    'opsi_a' => 'Pilihan jawaban A',
                    'opsi_b' => 'Pilihan jawaban B',
                    'opsi_c' => 'Pilihan jawaban C',
                    'opsi_d' => 'Pilihan jawaban D',
                    'opsi_e' => 'Pilihan jawaban E',
                    'jawaban' => 'a',
                ],
            };

            if (in_array($interactionType, ['numberline', 'hotspot'], true)) {
                $entry['interaction_type'] = $interactionType;
                $entry['interaction_data'] = $this->normalizeAiInteractionData($interactionType, [], $hotspotImageUrl);
            }

            $items[] = $entry;
        }

        return $items;
    }

    /**
     * Petakan satu butir AI ke struktur options & answer_key yang disimpan model.
     * Null berarti kunci jawaban AI tidak cocok dengan opsi yang ada, jadi butir
     * tidak layak disimpan.
     *
     * @return array{0: array, 1: array}|null
     */
    private function mapAiItemForStorage(int $tipe, array $item, string $subtipePg2 = 'pgk'): ?array
    {
        $letters = ['A', 'B', 'C', 'D', 'E'];

        switch ($tipe) {
            case 2: // PG Kompleks
                $source = is_array($item['opsi'] ?? null) ? $item['opsi'] : [];
                $options = [];
                foreach ($letters as $L) {
                    $options[$L] = (string) ($source[strtolower($L)] ?? $source[$L] ?? '');
                }

                if ($subtipePg2 === 'pgkk') {
                    $rawBs = $item['jawaban'] ?? [];
                    $rawBs = is_string($rawBs) ? (json_decode($rawBs, true) ?: []) : (array) $rawBs;

                    $kunciBs = [];
                    foreach ($letters as $L) {
                        if (trim($options[$L]) === '') {
                            continue;
                        }
                        $nilai = $rawBs[strtolower($L)] ?? $rawBs[$L] ?? null;
                        $kunciBs[$L] = KunciBenarSalah::normalisasi($nilai) ?? 'B';
                    }

                    return count($kunciBs) >= 2 ? [$options, $kunciBs] : null;
                }

                $keys = $this->kunciPgkSah($options, $item['jawaban'] ?? []);

                return $keys === null ? null : [$options, $keys];

            case 3: // Menjodohkan
                $left = [];
                $right = [];
                foreach ((array) ($item['pairs'] ?? []) as $pair) {
                    if (! is_array($pair)) {
                        continue;
                    }
                    $kiri = trim((string) ($pair['kiri'] ?? ''));
                    $kanan = trim((string) ($pair['kanan'] ?? ''));
                    if ($kiri === '' || $kanan === '') {
                        continue;
                    }
                    $left[] = $kiri;
                    $right[] = $kanan;
                }

                $pairs = ['left' => $left, 'right' => $right];

                return [$pairs, KunciMenjodohkan::matriks($left, $right)];

            case 4: // Isian Singkat
            case 5: // Esai / Uraian
                return [[], [(string) ($item['jawaban'] ?? '')]];

            default: // Pilihan Ganda
                $options = [];
                foreach ($letters as $L) {
                    $options[$L] = (string) ($item['opsi_'.strtolower($L)] ?? '');
                }

                $key = $this->kunciPgSah($options, $item['jawaban'] ?? '');

                return $key === null ? null : [$options, [$key]];
        }
    }

    /**
     * Generate satu butir soal dari satu item kisi-kisi kartu soal (AI Tahap 3).
     */
    public function generateFromKartuItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'exists:question_banks,id'],
            'item_id' => ['required', 'integer', 'exists:cbt_kartu_soal_item,id'],
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);
        $item = \App\Models\KartusoalItem::with(['kartuSoal', 'soal'])->findOrFail((int) $validated['item_id']);
        $kartu = $item->kartuSoal;
        $user = $request->user();

        abort_if($kartu === null, 404, 'Butir tidak lagi terhubung ke kartu soal.');

        // Butir kisi-kisi milik guru lain tidak boleh dibaca/disalin lewat id yang ditebak.
        // Guru pengampu kartu (teacher_id) setara pemiliknya — sama seperti
        // KartusoalController::canManageKartu().
        $pemilikKartu = $user?->hasRole('guru')
            && ((int) $kartu->created_by === (int) $user->id
                || ($user->teacher?->id !== null && (int) $kartu->teacher_id === (int) $user->teacher->id));

        if (! $user?->hasRole(['admin', 'panitia']) && ! $pemilikKartu) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan memakai butir kartu soal ini.',
            ], 403);
        }

        // Bank yang sudah tertaut kartu hanya boleh diisi dari kartu itu sendiri:
        // kuota penegakan dihitung dari rencana kartu tertaut, jadi butir dari
        // kartu lain akan lolos dari rencana tersebut.
        if ($bank->kartu_soal_id && (int) $bank->kartu_soal_id !== (int) $kartu->id) {
            return response()->json([
                'success' => false,
                'message' => 'Butir berasal dari Kartu Soal lain yang tidak tertaut ke bank soal ini.',
            ], 422);
        }

        // TP butir ikut disalin ke bank, jadi harus sah untuk mapel/periode/pemilik bank.
        $tujuanId = (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id);
        if ($tujuanId > 0 && ! $this->tujuanValidForBank($bank, $tujuanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Tujuan Pembelajaran butir tidak sesuai dengan mapel atau periode bank soal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json(['success' => false, 'message' => 'Bank soal sedang aktif dipakai ujian.'], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        // Jika item sudah punya butir_soal, buat Question langsung dari blueprint.
        $source = $item->asQuestion();
        if ($source && trim(strip_tags((string) $source->content)) !== '') {
            if ($violation = $this->quotaViolation($bank, $source->question_type)) {
                return response()->json(['success' => false, 'message' => $violation], 422);
            }

            $numbering = app(\App\Services\QuestionNumberingService::class);
            $number = $numbering->allocateAvailableNumber($bank, $item->nomor ? (int) $item->nomor : null);
            $question = Question::create([
                'question_bank_id' => $bank->id,
                'number' => $number,
                'question_type' => $source->question_type,
                'content' => $source->content,
                'options' => $source->options,
                'answer_key' => $source->answer_key,
                'weight' => $source->weight ?? 1.00,
                'difficulty' => (int) ($source->difficulty ?? 2),
                'bloom_level' => $source->bloom_level,
                'competency_target' => $source->competency_target,
                // TP efektif yang sudah divalidasi di awal — bukan kolom item mentah.
                'tujuan_pembelajaran_id' => $tujuanId ?: null,
                'stimulus' => $item->kartuSoal?->judul,
            ]);
            $bank->segarkanStatus();

            if (! $item->soal_id) {
                $this->tautkanKartuItemKeSoal($item, $bank, $question);
            }

            return response()->json([
                'success' => true,
                'message' => 'Butir soal dibuat dari kisi-kisi.',
                'question_id' => $question->id,
            ]);
        }

        // Fallback: AI generate dari materi/indikator item — logika yang sama
        // dipakai generateFromKartu() untuk pengisian massal.
        $hasil = $this->buatPgDariItemKartuAi($request, $bank, $item, $tujuanId ?: null);

        if ($hasil['error'] !== null) {
            return response()->json(['success' => false, 'message' => $hasil['error']], 422);
        }

        $question = $hasil['question'];
        $bank->segarkanStatus();

        if (! $item->soal_id) {
            $this->tautkanKartuItemKeSoal($item, $bank, $question);
        }

        return response()->json([
            'success' => true,
            'message' => 'Butir soal dibuat dari kisi-kisi (AI).',
            'question_id' => $question->id,
            'ai_used' => $hasil['ai_used'],
        ]);
    }

    /**
     * Generate butir soal untuk SELURUH item kartu soal yang menaut bank ini
     * dalam satu panggilan — pengganti memanggil generate-from-kartu-item
     * berulang kali dari klien.
     *
     * Dua jalur per item, sama seperti generateFromKartuItem():
     * - Item ber-blueprint (butir_soal/opsi/kunci terisi) disalin langsung;
     *   slot (nomor, bucket jenis) yang sudah terisi tidak pernah ditimpa.
     * - Item tanpa isi butir digenerate AI (PG) — dibatasi `batas_ai` per
     *   panggilan supaya satu request tidak menjadi puluhan call Gemini.
     *
     * Item yang soalnya sudah ada di bank ini dilewati; sisa item AI di atas
     * batas dilaporkan supaya klien bisa memanggil ulang.
     */
    public function generateFromKartu(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bank_id' => ['required', 'integer', 'exists:question_banks,id'],
            'batas_ai' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $bank = $this->bankBerwenang((int) $validated['bank_id']);
        $kartu = $bank->kartuSoal;

        if (! $kartu) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal ini belum dihubungkan dengan kartu soal.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal sedang aktif dipakai ujian.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        $batasAi = (int) ($validated['batas_ai'] ?? 10);
        $items = $kartu->items()->with('soal')->get();

        $dibuat = 0;
        $dariBlueprint = 0;
        $dariAi = 0;
        $aiSebenarnya = 0;
        $sudahAda = 0;
        $tpDilepas = 0;
        $sisaAi = 0;
        $gagal = [];

        foreach ($items as $item) {
            // Butir yang sudah tertaut ke soal di bank INI tidak diproses ulang.
            if ($item->soal_id && Question::whereKey($item->soal_id)
                ->where('question_bank_id', $bank->id)->exists()) {
                $sudahAda++;

                continue;
            }

            // TP efektif yang sudah divalidasi terhadap bank — sama seperti
            // jalur per item; yang tidak sah dilepas, bukan menggagalkan batch.
            $tujuanId = (int) ($item->tujuan_pembelajaran_id ?: $item->soal?->tujuan_pembelajaran_id);
            $tpSah = $tujuanId <= 0 || $this->tujuanValidForBank($bank, $tujuanId);

            if ($tujuanId > 0 && ! $tpSah) {
                $tpDilepas++;
            }

            $tujuanSimpan = $tpSah ? ($tujuanId ?: null) : null;
            $sumber = $item->asQuestion();
            $punyaIsi = $sumber !== null
                && trim(strip_tags((string) $sumber->content)) !== '';

            if ($punyaIsi) {
                if ($violation = $this->quotaViolation($bank, $sumber->question_type)) {
                    $gagal[] = "item #{$item->nomor}: {$violation}";

                    continue;
                }

                $question = $this->buatBlueprintDariItemKartu($bank, $item, $sumber, $tujuanSimpan);

                if ($question === null) {
                    $sudahAda++;

                    continue;
                }

                $dibuat++;
                $dariBlueprint++;

                continue;
            }

            // Item tanpa blueprint menunggu generate AI — dibatasi per panggilan.
            if ($dariAi >= $batasAi) {
                $sisaAi++;

                continue;
            }

            $hasil = $this->buatPgDariItemKartuAi($request, $bank, $item, $tujuanSimpan);
            $dariAi++;

            if ($hasil['error'] !== null) {
                $gagal[] = "item #{$item->nomor}: {$hasil['error']}";

                continue;
            }

            $question = $hasil['question'];

            if (! $item->soal_id) {
                $this->tautkanKartuItemKeSoal($item, $bank, $question);
            }

            $dibuat++;

            if ($hasil['ai_used']) {
                $aiSebenarnya++;
            }
        }

        if ($dibuat > 0) {
            $bank->segarkanStatus();
        }

        $fallbackTemplate = $dariAi - $aiSebenarnya;
        $pesan = "Generate massal selesai: {$dibuat} butir dibuat ({$dariBlueprint} dari blueprint, {$dariAi} via AI"
            .($fallbackTemplate > 0 ? ", {$fallbackTemplate} fallback template" : '')
            .').';

        if ($sudahAda > 0) {
            $pesan .= " {$sudahAda} item sudah punya butir di bank ini.";
        }

        if ($sisaAi > 0) {
            $pesan .= " {$sisaAi} item tanpa blueprint menunggu giliran AI (batas {$batasAi}/panggilan) — panggil ulang untuk melanjutkan.";
        }

        if ($tpDilepas > 0) {
            $pesan .= " {$tpDilepas} butir kehilangan Tujuan Pembelajaran karena tidak lagi sah untuk bank ini.";
        }

        if ($gagal !== []) {
            $pesan .= ' Gagal: '.implode('; ', array_slice($gagal, 0, 5))
                .(count($gagal) > 5 ? ' (dan '.(count($gagal) - 5).' lainnya)' : '');
        }

        return response()->json([
            'success' => true,
            'message' => $pesan,
            'data' => [
                'dibuat' => $dibuat,
                'dari_blueprint' => $dariBlueprint,
                'dari_ai' => $dariAi,
                'ai_sebenarnya' => $aiSebenarnya,
                'sudah_ada' => $sudahAda,
                'sisa_ai' => $sisaAi,
                'tp_dilepas' => $tpDilepas,
                'gagal' => count($gagal),
            ],
        ]);
    }

    /**
     * Salin blueprint item kartu ke bank untuk generate massal. Slot
     * (nomor, bucket jenis) yang sudah terisi — hidup maupun soft-deleted —
     * tidak pernah ditimpa; null dikembalikan agar pemanggil menghitungnya
     * sebagai sudah ada.
     */
    private function buatBlueprintDariItemKartu(
        QuestionBank $bank,
        KartusoalItem $item,
        Question $source,
        ?int $tujuanId
    ): ?Question {
        $numbering = app(\App\Services\QuestionNumberingService::class);
        $tipeBucket = $numbering->bucketTypes($source->question_type ?? 'pg');
        $nomor = (int) ($item->nomor ?: $numbering->nextNumber($bank));

        $slotTerisi = Question::withTrashed()
            ->where('question_bank_id', $bank->id)
            ->where('number', $nomor)
            ->whereIn('question_type', $tipeBucket)
            ->exists();

        if ($slotTerisi || $numbering->findDuplicateByContent($bank->id, (string) $source->content, $source->question_type)) {
            return null;
        }

        $nomor = $numbering->allocateAvailableNumber($bank->id, $nomor);

        $question = Question::create([
            'question_bank_id' => $bank->id,
            'number' => $nomor,
            'question_type' => $source->question_type,
            'content' => $source->content,
            'options' => $source->options,
            'answer_key' => $source->answer_key,
            'weight' => $source->weight ?? 1.00,
            'difficulty' => (int) ($source->difficulty ?? 2),
            'bloom_level' => $source->bloom_level,
            'competency_target' => $source->competency_target,
            // TP efektif yang sudah divalidasi pemanggil — bukan kolom item mentah.
            'tujuan_pembelajaran_id' => $tujuanId,
            'stimulus' => $item->kartuSoal?->judul,
        ]);

        if (! $item->soal_id) {
            $this->tautkanKartuItemKeSoal($item, $bank, $question);
        }

        return $question;
    }

    /**
     * Fallback generate PG dari materi/indikator satu item kisi-kisi — logika
     * yang dipakai generateFromKartuItem (per item) dan generateFromKartu
     * (massal). Mengembalikan pertanyaan, atau pesan error siap-tampil.
     *
     * @return array{question: ?Question, error: ?string, ai_used: bool}
     */
    private function buatPgDariItemKartuAi(
        Request $request,
        QuestionBank $bank,
        KartusoalItem $item,
        ?int $tujuanId
    ): array {
        // Kuota kartu menahan penambahan PG — dicek sebelum memanggil AI supaya
        // kuota penuh tidak membakar call Gemini yang pasti ditolak.
        if ($violation = $this->quotaViolation($bank, QuestionType::SINGLE_CHOICE)) {
            return ['question' => null, 'error' => $violation, 'ai_used' => false];
        }

        $mapelNama = $bank->subject?->name ?? 'Umum';
        $metaKartu = $this->ekstrakMetaKartuItem($item, $bank);
        $materi = $metaKartu['materi'] !== '' ? $metaKartu['materi'] : ($metaKartu['indikator_soal'] !== '' ? $metaKartu['indikator_soal'] : 'materi umum');
        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan Kurikulum Merdeka.\n\n";
        $prompt .= "TUGAS: Buat 1 butir soal pilihan ganda (A-E) berkualitas.\n";
        $prompt .= "- Mata Pelajaran: {$mapelNama}\n";
        $prompt .= "- Topik / Materi: {$materi}\n";
        if ($metaKartu['tp_full'] !== '') {
            $prompt .= "- Tujuan Pembelajaran (TP — acuan kompetensi utama): {$metaKartu['tp_full']}\n";
        }
        if ($metaKartu['indikator_soal'] !== '') {
            $prompt .= "- Indikator Soal (WAJIB diukur secara spesifik oleh butir ini): {$metaKartu['indikator_soal']}\n";
        }
        $prompt .= "- Level kognitif: " . ($item->level_kognitif ?: 'C4') . "\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban (huruf). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $generated = null;
        if ($apiKey !== '') {
            try {
                $model = \App\Services\GeminiClient::resolveModel();
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.7],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $generated = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini generateFromKartuItem failed: ' . $e->getMessage());
            }
        }

        $content = $generated['soal'] ?? ('<p>Butir soal dari kisi-kisi: ' . e($materi) . '</p>');
        $options = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $L) {
            $options[$L] = (string) ($generated['opsi_' . strtolower($L)] ?? '');
        }

        // Kunci AI dari kisi-kisi harus menunjuk opsi yang terisi, sama seperti jalur generate bank.
        $key = $generated === null ? 'A' : $this->kunciPgSah($options, $generated['jawaban'] ?? '');
        $alasanKualitas = null;
        if ($generated !== null && $key !== null) {
            $detectorKartu = new DuplicateDetectorService;
            $alasanKualitas = $this->cekKualitasButirAi(
                1,
                'pgk',
                ['soal' => $content, 'stimulus' => ''],
                $options,
                [$key],
                $detectorKartu,
                $this->fingerprintBank($bank->id, $detectorKartu, null)
            );
        }

        $this->catatAi($request, 'bank_soal_kartu_item', $prompt, $generated, $key === null || $alasanKualitas !== null ? 'gagal' : 'ok', 1);

        if ($key === null) {
            return ['question' => null, 'error' => 'Kunci jawaban AI tidak cocok dengan opsi yang dihasilkan. Ulangi generate.', 'ai_used' => $generated !== null];
        }

        if ($alasanKualitas !== null) {
            return ['question' => null, 'error' => 'Butir AI dari kisi-kisi tidak lolos cek kualitas: '.$alasanKualitas.'. Ulangi generate.', 'ai_used' => true];
        }

        $number = app(\App\Services\QuestionNumberingService::class)
            ->allocateAvailableNumber($bank, $item->nomor ? (int) $item->nomor : null);
        $question = Question::create([
            'question_bank_id' => $bank->id,
            'number' => $number,
            'question_type' => QuestionType::SINGLE_CHOICE,
            'content' => $content,
            'options' => $options,
            'answer_key' => [$key],
            'weight' => 1.00,
            'difficulty' => (int) ($item->tingkat_kesulitan ?? 2),
            'bloom_level' => $item->level_kognitif,
            'competency_target' => $item->indikator_soal,
            // TP efektif yang sudah divalidasi pemanggil — bukan kolom item mentah,
            // supaya TP yang hanya ada di soal tautan tidak hilang.
            'tujuan_pembelajaran_id' => $tujuanId,
            'stimulus' => $item->materi,
        ]);

        return ['question' => $question, 'error' => null, 'ai_used' => $generated !== null];
    }

    /**
     * opsi_json kiriman client bisa berupa array atau string JSON.
     */
    /**
     * Saran perbaikan distraktor (pengecoh) berdasarkan analisis butir (AI).
     */
    public function improveDistractors(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
        ]);

        $question = Question::findOrFail((int) $validated['question_id']);
        $this->bankBerwenang((int) $question->question_bank_id);

        $options = is_array($question->options) ? $question->options : [];
        $optsText = '';
        foreach ($options as $k => $v) {
            $optsText .= "- {$k}: {$v}\n";
        }
        $key = is_array($question->answer_key) ? implode(', ', $question->answer_key) : (string) $question->answer_key;

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Perbaiki pengecoh (distractor) soal berikut agar lebih efektif (homogen, mewakili miskonsepsi umum, panjang serupa dengan kunci).\n";
        $prompt .= "- Soal: " . strip_tags($question->content) . "\n";
        $prompt .= "- Opsi:\n{$optsText}";
        $prompt .= "- Kunci: {$key}\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: opsi (objek huruf=>teks perbaikan), alasan (string). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $saran = null;
        if ($apiKey !== '') {
            try {
                $model = \App\Services\GeminiClient::resolveModel();
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.7],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $saran = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini improveDistractors failed: ' . $e->getMessage());
            }
        }

        $this->catatAi($request, 'bank_soal_distraktor', $prompt, $saran, $saran === null ? 'gagal' : 'ok', 0);

        if ($saran === null) {
            return response()->json([
                'success' => false,
                'message' => 'AI tidak tersedia atau gagal. Periksa kunci Gemini.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Saran perbaikan distraktor berhasil dibuat.',
            'data' => $saran,
        ]);
    }

    /**
     * Validasi kualitas butir soal (AI): ambiguitas, kesesuaian TP, level kognitif.
     */
    public function validateQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
        ]);

        $question = Question::with('tujuanPembelajaran', 'questionBank.subject')->findOrFail((int) $validated['question_id']);
        $this->bankBerwenang((int) $question->question_bank_id);

        $tp = $question->tujuanPembelajaran?->tujuan ?? '-';
        $mapel = $question->questionBank?->subject?->name ?? 'Umum';
        $options = is_array($question->options) ? $question->options : [];
        $optsText = '';
        foreach ($options as $k => $v) {
            $optsText .= "- {$k}: {$v}\n";
        }

        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Validasi kualitas butir soal berikut.\n";
        $prompt .= "- Mata Pelajaran: {$mapel}\n";
        $prompt .= "- Tujuan Pembelajaran: {$tp}\n";
        $prompt .= "- Level Bloom butir: " . ($question->bloom_level ?? '-') . "\n";
        $prompt .= "- Soal: " . strip_tags($question->content) . "\n";
        $prompt .= "- Opsi:\n{$optsText}";
        $prompt .= "- Kunci: " . (is_array($question->answer_key) ? implode(', ', $question->answer_key) : (string) $question->answer_key) . "\n\n";
        $prompt .= "Cek: (1) ambiguitas/kejelasan, (2) kesesuaian dengan TP, (3) kesesuaian level kognitif, (4) kualitas distraktor.\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: skor (0-100), ambiguitas (string), kesesuaian_tp (string), level_kognitif (string), distraktor (string), rekomendasi (array string). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $hasil = null;
        if ($apiKey !== '') {
            try {
                $model = \App\Services\GeminiClient::resolveModel();
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.5],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $hasil = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini validateQuestion failed: ' . $e->getMessage());
            }
        }

        $this->catatAi($request, 'bank_soal_validasi', $prompt, $hasil, $hasil === null ? 'gagal' : 'ok', 0);

        if ($hasil === null) {
            return response()->json(['success' => false, 'message' => 'AI tidak tersedia atau gagal.'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $hasil,
        ]);
    }

    /**
     * Paraphrase/variant soal (anti-kebocoran): buat butir serupa dengan stimulus berbeda.
     */
    public function paraphraseQuestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'bank_id' => ['nullable', 'integer', 'exists:question_banks,id'],
        ]);

        $source = Question::findOrFail((int) $validated['question_id']);
        $this->bankBerwenang((int) $source->question_bank_id);

        $bankId = (int) ($validated['bank_id'] ?? $source->question_bank_id);
        $bank = $this->bankBerwenang($bankId);

        // Parafrase menulis butir baru ke bank tujuan — semua gerbang tulis bank
        // berlaku: kunci jadwal aktif, deadline, kuota kartu, dan validasi TP.
        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.',
            ], 422);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        if ($violation = $this->quotaViolation($bank, $source->question_type)) {
            return response()->json(['success' => false, 'message' => $violation], 422);
        }

        // TP soal sumber hanya boleh ikut bila masih sah untuk bank tujuan;
        // memindahkan butir antar bank tidak boleh menyelundupkan TP yang tidak berlaku.
        $tujuanId = $source->tujuan_pembelajaran_id;
        if ($tujuanId && ! $this->tujuanValidForBank($bank, (int) $tujuanId)) {
            $tujuanId = null;
        }

        $content = strip_tags($source->content);
        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Buat 1 butir soal PARAFRASE dari soal berikut, dengan stimulus/konteks BERBEDA tetapi mengukur kompetensi yang sama.\n";
        $prompt .= "- Soal asli: " . mb_substr($content, 0, 500) . "\n";
        $prompt .= "- Tipe: " . $source->question_type->value . "\n";
        $prompt .= "- Level Bloom: " . ($source->bloom_level ?? 'C4') . "\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban (huruf). JANGAN sertakan teks pembuka.";

        $apiKey = $this->aiKeys->forUser($request->user());
        $generated = null;
        if ($apiKey !== '') {
            try {
                $model = \App\Services\GeminiClient::resolveModel();
                $baseUri = rtrim((string) config('ai.gemini.base_uri', 'https://generativelanguage.googleapis.com/v1beta'), '/');
                $url = "{$baseUri}/models/{$model}:generateContent?key={$apiKey}";
                $response = \Illuminate\Support\Facades\Http::timeout(30)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['response_mime_type' => 'application/json', 'temperature' => 0.8],
                ]);
                if ($response->successful()) {
                    $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
                    $text = preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text));
                    $decoded = json_decode($text, true);
                    if (is_array($decoded)) {
                        $generated = $decoded;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gemini paraphraseQuestion failed: ' . $e->getMessage());
            }
        }

        $this->catatAi($request, 'bank_soal_parafrase', $prompt, $generated, $generated === null ? 'gagal' : 'ok', 1);

        $content = $generated['soal'] ?? ('<p>Paraphrase: ' . e(mb_substr($source->content, 0, 200)) . '</p>');
        $options = [];
        foreach (['A', 'B', 'C', 'D', 'E'] as $L) {
            $options[$L] = (string) ($generated['opsi_' . strtolower($L)] ?? '');
        }
        $key = strtoupper(substr(trim((string) ($generated['jawaban'] ?? 'A')), 0, 1)) ?: 'A';

        $number = app(\App\Services\QuestionNumberingService::class)->nextNumber($bank);
        $question = Question::create([
            'question_bank_id' => $bank->id,
            'number' => $number,
            'question_type' => $source->question_type,
            'content' => $content,
            'options' => $options,
            'answer_key' => [$key],
            'weight' => $source->weight ?? 1.00,
            'difficulty' => $source->difficulty,
            'bloom_level' => $source->bloom_level,
            'competency_target' => $source->competency_target,
            'tujuan_pembelajaran_id' => $tujuanId,
            'stimulus' => $source->stimulus,
        ]);
        $bank->segarkanStatus();

        return response()->json([
            'success' => true,
            'message' => 'Butir paraphrase berhasil dibuat.',
            'question_id' => $question->id,
            'ai_used' => $generated !== null,
        ]);
    }
}
