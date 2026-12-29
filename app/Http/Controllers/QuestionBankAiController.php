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
use App\Services\BankSoal\AiPromptService;
use App\Services\BankSoal\AiQuestionFallback;
use App\Services\BankSoal\AiQuestionNormalizer;
use App\Services\DuplicateDetectorService;
use App\Services\QuestionAssetService;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * AI bank soal: buat soal dari AI, simpan hasil AI, buat soal mirip, buat dari item
 * kartu soal, perbaiki pengecoh, validasi soal, dan parafrase. Prompt, normalisasi
 * keluaran AI, dan generator template cadangan ada di App\Services\BankSoal.
 * Nama rute dan URL tidak berubah.
 */
class QuestionBankAiController extends Controller
{
    use MenjagaBankSoal;

    /** Model Gemini yang dipakai panggilan terakhir; ikut dicatat di ai_generation_logs. */
    private string $lastAiModel = '';

    protected AiKeyResolver $aiKeys;

    protected QuestionAssetService $assets;

    protected AiPromptService $prompt;

    protected AiQuestionNormalizer $normalizer;

    protected AiQuestionFallback $fallback;

    public function __construct(
        AiKeyResolver $aiKeys,
        QuestionAssetService $assets,
        AiPromptService $prompt,
        AiQuestionNormalizer $normalizer,
        AiQuestionFallback $fallback
    ) {
        $this->aiKeys = $aiKeys;
        $this->assets = $assets;
        $this->prompt = $prompt;
        $this->normalizer = $normalizer;
        $this->fallback = $fallback;
    }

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
        $kesulitan = $this->normalizer->normalizeAiDifficulty($request->input('tingkat_kesulitan', 2));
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

        $prompt = $this->prompt->buildAiQuestionPrompt(
            $mapelNama,
            $topik,
            $tipe,
            $jumlah,
            $kesulitan,
            $this->prompt->aiStimulusLabel($stimulus),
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
                $preview = $this->normalizer->normalizeAiItems($items, $tipe, $jumlah, $subtipePg2, $interactionType, $hotspotImageUrl);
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
            $preview = $this->fallback->fallbackAiItems($mapelNama, $topik, $tipe, $jumlah, $kesulitan, $subtipePg2, $interactionType, $hotspotImageUrl, $stimulus);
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
     * AI Generator khusus Survei Karakter (8 Dimensi Profil Lulusan 2026)
     * & Survei Lingkungan Belajar (Sulingjar).
     * Tidak menghasilkan kunci jawaban benar/salah, bobot nilai, maupun Bloom.
     */
    public function generateSurveiAi(Request $request): JsonResponse
    {
        $request->validate([
            'bank_id' => ['required', 'integer'],
            'dimensi_survei' => ['nullable', 'string', 'max:80'],
            'tipe_survei' => ['nullable', 'string', 'in:likert,frekuensi,kondisi,ya_tidak,campuran'],
            'jumlah' => ['nullable', 'integer', 'min:1', 'max:10'],
            'sertakan_negatif' => ['nullable', 'boolean'],
            'konteks' => ['nullable', 'string', 'max:400'],
        ]);

        $bank = $this->bankBerwenang((int) $request->input('bank_id'));
        if (! $bank->isSurvey()) {
            return response()->json([
                'success' => false,
                'message' => 'Generator ini khusus untuk bank soal Survei Karakter atau Sulingjar.',
            ], 422);
        }

        $kategori = (string) $bank->kategori_bank;
        $dimensiMap = \App\Support\SurveiDimensi::dimensiUntuk($kategori);
        $dimensiPilih = trim((string) $request->input('dimensi_survei', 'semua'));
        $tipePilih = (string) $request->input('tipe_survei', $kategori === 'survei_karakter' ? 'frekuensi' : 'likert');
        $jumlah = max(1, min(10, (int) $request->input('jumlah', 5)));
        $sertakanNegatif = $request->boolean('sertakan_negatif', false);
        $konteks = trim((string) $request->input('konteks', ''));

        $labelKategori = \App\Support\SurveiDimensi::labelKategori($kategori);
        $dimensiInstruksi = ($dimensiPilih !== '' && $dimensiPilih !== 'semua' && isset($dimensiMap[$dimensiPilih]))
            ? "Fokus dimensi: {$dimensiPilih} ({$dimensiMap[$dimensiPilih]})."
            : 'Sebar merata ke dimensi berikut: '.implode(', ', array_map(fn ($k, $v) => "{$k} ({$v})", array_keys($dimensiMap), $dimensiMap)).'.';

        $tipeInstruksi = $tipePilih === 'campuran'
            ? 'Gunakan variasi tipe_survei antara "likert", "frekuensi", "kondisi", dan "ya_tidak".'
            : "Gunakan tipe_survei \"{$tipePilih}\" untuk semua butir.";

        $negatifInstruksi = $sertakanNegatif
            ? 'Sertakan sekitar 1-2 pernyataan berarah "negatif" (untuk reverse coding) yang alami dan tidak membingungkan.'
            : 'Semua pernyataan berarah "positif".';

        $konteksInstruksi = $konteks !== '' ? "Konteks tambahan sekolah/peserta didik: {$konteks}." : '';

        $prompt = <<<PROMPT
Anda adalah pakar penyusunan instrumen Asesmen Nasional (AN 2026) Kemendikdasmen untuk {$labelKategori}.
Buat {$jumlah} butir pernyataan survei reflektif dalam Bahasa Indonesia yang santun, netral, dan mudah dipahami peserta didik SMA/SMK.

ATURAN PENTING:
1. {$labelKategori} BUKAN tes pengetahuan. JANGAN membuat soal pilihan ganda benar/salah dan JANGAN menyertakan kunci jawaban.
2. {$dimensiInstruksi}
3. {$tipeInstruksi}
4. {$negatifInstruksi}
5. {$konteksInstruksi}
6. Skala opsi baku:
   - "likert": [{"label":"Sangat Tidak Setuju","indeks":1},{"label":"Tidak Setuju","indeks":2},{"label":"Setuju","indeks":3},{"label":"Sangat Setuju","indeks":4}]
   - "frekuensi": [{"label":"Tidak Pernah","indeks":1},{"label":"Jarang","indeks":2},{"label":"Sering","indeks":3},{"label":"Selalu","indeks":4}]
   - "ya_tidak": [{"label":"Tidak","indeks":1},{"label":"Ya","indeks":4}]
   - "kondisi": 4 pilihan kondisi/pengalaman nyata yang relevan dengan pernyataan, dengan indeks 1..4 (1=kurang mendukung, 4=sangat mendukung).

Kembalikan HANYA JSON array valid dengan struktur per elemen:
{
  "tipe_survei": "likert|frekuensi|kondisi|ya_tidak",
  "dimensi_survei": "kode_dimensi_valid",
  "arah_pernyataan": "positif|negatif",
  "content": "Teks pernyataan reflektif",
  "opsi_survei": [{"label": "...", "indeks": 1}]
}
PROMPT;

        $apiKey = $this->aiKeys->forUser($request->user());
        $items = [];
        $isFallback = false;
        $fallbackReason = '';
        $modelUsed = 'template-fallback';

        if ($apiKey !== '') {
            try {
                $gemini = app(\App\Services\GeminiClient::class);
                $decoded = $gemini->kirimJson(
                    $apiKey,
                    $prompt,
                    2048,
                    'Anda adalah spesialis asesmen non-kognitif pendidikan Indonesia. Selalu balas hanya dengan JSON valid.'
                );
                $modelUsed = $gemini->lastModel ?: 'gemini';
                $rawList = isset($decoded['items']) && is_array($decoded['items']) ? $decoded['items'] : $decoded;
                if (is_array($rawList) && array_is_list($rawList)) {
                    $items = $this->normalisasiButirSurveiAi($rawList, $dimensiMap, $tipePilih);
                }
            } catch (\Throwable $e) {
                $fallbackReason = 'Gagal memanggil Gemini AI: '.$e->getMessage();
                Log::warning('Survei AI generation failed: '.$e->getMessage());
            }
        } else {
            $fallbackReason = 'Kunci API Gemini belum dikonfigurasi. Menampilkan draf template bawaan yang siap diedit.';
        }

        if ($items === []) {
            $isFallback = true;
            $items = $this->templateFallbackSurvei($kategori, $dimensiMap, $dimensiPilih, $tipePilih, $jumlah, $sertakanNegatif);
        }

        try {
            AiGenerationLog::create([
                'user_id' => $request->user()?->id,
                'question_bank_id' => $bank->id,
                'feature' => 'survei_'.$kategori,
                'model' => $modelUsed,
                'item_count' => count($items),
                'status' => $isFallback ? 'fallback' : 'success',
                'error_message' => $isFallback ? $fallbackReason : null,
            ]);
        } catch (\Throwable) {
            // Pencatatan log tidak boleh menggagalkan respons ke editor.
        }

        return response()->json([
            'success' => true,
            'is_fallback' => $isFallback,
            'message' => $isFallback
                ? ($fallbackReason ?: 'Menggunakan draf template bawaan.')
                : 'Berhasil menghasilkan '.count($items).' draf pernyataan survei.',
            'model' => $modelUsed,
            'items' => $items,
        ]);
    }

    /**
     * Simpan satu atau banyak butir survei hasil AI Generator ke bank soal.
     */
    public function saveSurveiAi(Request $request): JsonResponse
    {
        $request->validate([
            'bank_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.tipe_survei' => ['nullable', 'string', 'in:likert,frekuensi,kondisi,ya_tidak'],
            'items.*.dimensi_survei' => ['nullable', 'string', 'max:80'],
            'items.*.arah_pernyataan' => ['nullable', 'string', 'in:positif,negatif'],
            'items.*.content' => ['required', 'string', 'max:2000'],
            'items.*.opsi_survei' => ['nullable', 'array'],
        ]);

        $bank = $this->bankBerwenang((int) $request->input('bank_id'));
        if (! $bank->isSurvey()) {
            return response()->json([
                'success' => false,
                'message' => 'Bank soal ini bukan bank survei.',
            ], 422);
        }

        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank survei sedang aktif dipakai jadwal ujian dan tidak dapat diubah.',
            ], 422);
        }

        $numbering = app(\App\Services\QuestionNumberingService::class);
        $preset = \App\Support\SurveiDimensi::presetOpsi();
        $saved = [];

        DB::transaction(function () use ($request, $bank, $numbering, $preset, &$saved) {
            foreach ($request->input('items', []) as $item) {
                $tipeStr = (string) ($item['tipe_survei'] ?? 'likert');
                $typeEnum = match ($tipeStr) {
                    'frekuensi' => QuestionType::FREKUENSI,
                    'kondisi' => QuestionType::KONDISI,
                    'ya_tidak' => QuestionType::YA_TIDAK,
                    default => QuestionType::LIKERT,
                };

                $options = [];
                $rawOpsi = $item['opsi_survei'] ?? [];
                if (is_array($rawOpsi) && $rawOpsi !== []) {
                    $huruf = 'A';
                    $idx = 1;
                    foreach ($rawOpsi as $op) {
                        $label = is_array($op) ? trim((string) ($op['label'] ?? '')) : trim((string) $op);
                        if ($label === '') {
                            continue;
                        }
                        $indeks = is_array($op) && isset($op['indeks']) && is_numeric($op['indeks'])
                            ? (int) $op['indeks']
                            : $idx;
                        $options[$huruf] = ['label' => $label, 'indeks' => $indeks];
                        $huruf = chr(ord($huruf) + 1);
                        $idx++;
                    }
                }
                if ($options === [] && isset($preset[$typeEnum->value])) {
                    $options = $preset[$typeEnum->value];
                }

                $no = $numbering->allocateAvailableNumber($bank->id);
                $q = Question::create([
                    'question_bank_id' => $bank->id,
                    'number' => $no,
                    'question_type' => $typeEnum,
                    'content' => trim((string) $item['content']),
                    'options' => $options,
                    'answer_key' => null,
                    'weight' => 0,
                    'bloom_level' => null,
                    'dimensi_survei' => trim((string) ($item['dimensi_survei'] ?? '')) ?: null,
                    'arah_pernyataan' => ($item['arah_pernyataan'] ?? 'positif') === 'negatif' ? 'negatif' : 'positif',
                    'tampilkan' => true,
                ]);

                $saved[] = [
                    'id' => (int) $q->id,
                    'number' => (int) $q->number,
                    'tipe_survei' => $q->question_type?->value,
                    'dimensi_survei' => (string) ($q->dimensi_survei ?? ''),
                    'arah_pernyataan' => (string) ($q->arah_pernyataan ?? 'positif'),
                    'content' => (string) $q->content,
                    'opsi_survei' => $q->opsiSurveiNormal(),
                ];
            }
        });

        $bank->segarkanStatus();

        return response()->json([
            'success' => true,
            'message' => count($saved).' pernyataan survei berhasil ditambahkan ke bank soal.',
            'data' => $saved,
            'total_questions' => (int) $bank->total_questions,
        ]);
    }

    /**
     * @param  array<int, mixed>  $rawList
     * @param  array<string, string>  $dimensiMap
     * @return list<array<string, mixed>>
     */
    private function normalisasiButirSurveiAi(array $rawList, array $dimensiMap, string $defaultTipe): array
    {
        $preset = \App\Support\SurveiDimensi::presetOpsi();
        $validDimensi = array_keys($dimensiMap);
        $validTipes = ['likert', 'frekuensi', 'kondisi', 'ya_tidak'];
        $hasil = [];

        foreach ($rawList as $row) {
            if (! is_array($row)) {
                continue;
            }
            $content = trim((string) ($row['content'] ?? $row['pernyataan'] ?? ''));
            if ($content === '') {
                continue;
            }
            $tipe = strtolower(trim((string) ($row['tipe_survei'] ?? '')));
            if (! in_array($tipe, $validTipes, true)) {
                $tipe = $defaultTipe === 'campuran' ? 'likert' : $defaultTipe;
            }
            $dim = trim((string) ($row['dimensi_survei'] ?? ''));
            if (! in_array($dim, $validDimensi, true)) {
                $dim = $validDimensi[0] ?? 'umum';
            }
            $arah = strtolower(trim((string) ($row['arah_pernyataan'] ?? 'positif'))) === 'negatif' ? 'negatif' : 'positif';

            $opsi = [];
            if ($tipe === 'kondisi' && isset($row['opsi_survei']) && is_array($row['opsi_survei'])) {
                $huruf = 'A';
                $idx = 1;
                foreach ($row['opsi_survei'] as $o) {
                    $label = is_array($o) ? trim((string) ($o['label'] ?? '')) : trim((string) $o);
                    if ($label === '') {
                        continue;
                    }
                    $opsi[] = [
                        'kode' => $huruf,
                        'label' => $label,
                        'indeks' => is_array($o) && isset($o['indeks']) && is_numeric($o['indeks']) ? (int) $o['indeks'] : $idx,
                    ];
                    $huruf = chr(ord($huruf) + 1);
                    $idx++;
                }
            }
            if ($opsi === []) {
                $p = $preset[$tipe] ?? $preset['likert'];
                foreach ($p as $k => $v) {
                    $opsi[] = ['kode' => $k, 'label' => $v['label'], 'indeks' => $v['indeks']];
                }
            }

            $hasil[] = [
                'tipe_survei' => $tipe,
                'dimensi_survei' => $dim,
                'arah_pernyataan' => $arah,
                'content' => $content,
                'opsi_survei' => $opsi,
            ];
        }

        return $hasil;
    }

    /**
     * Draf template fallback bila Gemini belum dikonfigurasi atau sedang offline.
     *
     * @param  array<string, string>  $dimensiMap
     * @return list<array<string, mixed>>
     */
    private function templateFallbackSurvei(
        string $kategori,
        array $dimensiMap,
        string $dimensiPilih,
        string $tipePilih,
        int $jumlah,
        bool $sertakanNegatif
    ): array {
        $preset = \App\Support\SurveiDimensi::presetOpsi();
        $dimKeys = ($dimensiPilih !== '' && $dimensiPilih !== 'semua' && isset($dimensiMap[$dimensiPilih]))
            ? [$dimensiPilih]
            : array_keys($dimensiMap);

        $bankKarakter = [
            'keimanan_ketakwaan' => ['Saya berdoa sebelum dan sesudah mengikuti kegiatan belajar di sekolah.', 'Saya tetap berkata jujur meskipun berada dalam situasi sulit.'],
            'kewargaan' => ['Saya menghargai teman yang memiliki latar belakang berbeda.', 'Saya ikut menjaga kebersihan dan ketertiban lingkungan sekolah.'],
            'penalaran_kritis' => ['Saya memeriksa kebenaran informasi dari beberapa sumber sebelum membagikannya.', 'Saya berani mengajukan pertanyaan ketika ada hal yang belum saya pahami.'],
            'kreativitas' => ['Saya mencoba mencari alternatif solusi baru ketika menghadapi tugas yang sulit.', 'Saya senang mengembangkan ide sendiri saat mengerjakan proyek sekolah.'],
            'kolaborasi' => ['Saya aktif membantu teman yang mengalami kesulitan memahami pelajaran.', 'Saya mendengarkan pendapat anggota kelompok saat berdiskusi.'],
            'kemandirian' => ['Saya menyelesaikan tugas sekolah tepat waktu tanpa harus selalu diingatkan.', 'Saya mengatur jadwal belajar mandiri secara rutin di rumah.'],
            'kesehatan' => ['Saya menjaga pola tidur dan kebugaran agar tetap fokus belajar.', 'Saya mengelola stres dengan cara yang positif saat menghadapi ujian.'],
            'komunikasi' => ['Saya menyampaikan pendapat dengan bahasa yang sopan dan mudah dipahami.', 'Saya menghargai giliran bicara teman saat berdiskusi di kelas.'],
        ];

        $bankSulingjar = [
            'kualitas_pembelajaran' => ['Guru menjelaskan materi pelajaran dengan cara yang mudah saya pahami.', 'Guru menggunakan contoh nyata yang dekat dengan kehidupan sehari-hari.'],
            'refleksi_pembelajaran' => ['Guru memberikan umpan balik yang jelas agar saya dapat memperbaiki pekerjaan.', 'Guru mengajak siswa merefleksikan hal yang sudah dan belum dipahami.'],
            'kepemimpinan_instruksional' => ['Sekolah memiliki program belajar yang terarah dan mudah diikuti siswa.', 'Kepala sekolah mendukung kegiatan belajar yang nyaman dan kondusif.'],
            'dukungan_guru' => ['Guru bersedia membantu saya ketika mengalami kesulitan belajar.', 'Guru memotivasi saya untuk terus berusaha mencapai hasil terbaik.'],
            'iklim_keamanan' => ['Saya merasa aman dan terlindungi selama berada di lingkungan sekolah.', 'Saya mengetahui alur pelaporan jika terjadi perundungan di sekolah.'],
            'kesetaraan_gender' => ['Semua siswa laki-laki dan perempuan mendapatkan kesempatan belajar yang sama.', 'Guru mendorong seluruh siswa untuk berpartisipasi tanpa memandang gender.'],
            'kebinekaan_inklusivitas' => ['Saya dapat berteman dengan siapa saja tanpa membedakan latar belakang sosial.', 'Sekolah menghargai keberagaman budaya dan kemampuan setiap siswa.'],
            'lingkungan_fasilitas' => ['Ruang kelas bersih, terang, dan nyaman digunakan untuk belajar.', 'Perpustakaan atau sumber belajar sekolah mudah diakses siswa.'],
            'dukungan_orang_tua' => ['Orang tua memantau perkembangan belajar saya di sekolah secara rutin.', 'Orang tua mendorong saya untuk belajar dengan penuh tanggung jawab.'],
        ];

        $negatifPool = $kategori === 'survei_karakter'
            ? 'Saya cenderung menunda pekerjaan rumah sampai mendekati batas waktu pengumpulan.'
            : 'Saya merasa kurang nyaman bertanya di kelas karena khawatir ditertawakan.';

        $sumber = $kategori === 'survei_karakter' ? $bankKarakter : $bankSulingjar;
        $hasil = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $dim = $dimKeys[$i % count($dimKeys)] ?? 'umum';
            $tipe = $tipePilih === 'campuran'
                ? ['likert', 'frekuensi', 'ya_tidak'][$i % 3]
                : $tipePilih;
            if ($tipe === 'kondisi') {
                $tipe = 'likert';
            }

            $isNeg = $sertakanNegatif && $i === $jumlah - 1;
            $teksPool = $sumber[$dim] ?? ['Pernyataan reflektif terkait '.$dim.'.'];
            $teks = $isNeg ? $negatifPool : $teksPool[$i % count($teksPool)];

            $opsi = [];
            $p = $preset[$tipe] ?? $preset['likert'];
            foreach ($p as $k => $v) {
                $opsi[] = ['kode' => $k, 'label' => $v['label'], 'indeks' => $v['indeks']];
            }

            $hasil[] = [
                'tipe_survei' => $tipe,
                'dimensi_survei' => $dim,
                'arah_pernyataan' => $isNeg ? 'negatif' : 'positif',
                'content' => $teks,
                'opsi_survei' => $opsi,
            ];
        }

        return $hasil;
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

                $itemStimulus = $this->normalizer->sanitizeAiHtml(trim((string) ($item['stimulus'] ?? '')));

                $question->question_type = $qType;
                $question->content = $this->normalizer->sanitizeAiHtml((string) ($item['soal'] ?? '<p>Butir soal AI</p>'));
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
                $peta = $this->normalizer->mapAiItemForStorage($tipe, $item, $bentukPg2);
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
                $this->catatAuditButir($question, $question->wasRecentlyCreated ? 'CREATE' : 'UPDATE', 'Simpan hasil AI: butir #' . $question->number . ' bank ' . $bank->code);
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
            $terisi = $this->normalizer->opsiTerisi($options);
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
            $terisi = $this->normalizer->opsiTerisi($options);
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
                    $items = $this->normalizer->parseAiJson($text);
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
            $this->catatAuditButir($question, 'CREATE', 'Generate dari kartu soal: butir #' . $question->number . ' bank ' . $bank->code);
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
        $this->catatAuditButir($question, 'CREATE', 'Generate dari kartu soal: butir #' . $question->number . ' bank ' . $bank->code);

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
        $prompt = $this->prompt->buildKartuItemPrompt(
            $mapelNama,
            $materi,
            $metaKartu,
            $item->level_kognitif ?: 'C4'
        );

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
        $key = $generated === null ? 'A' : $this->normalizer->kunciPgSah($options, $generated['jawaban'] ?? '');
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
        $this->catatAuditButir($question, 'CREATE', 'Generate AI dari kisi-kisi: butir #' . $question->number . ' bank ' . $bank->code);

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

        $prompt = $this->prompt->buildDistractorPrompt($question);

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

        $prompt = $this->prompt->buildValidationPrompt($question);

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

        $prompt = $this->prompt->buildParaphrasePrompt($source);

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
        $this->catatAuditButir($question, 'CREATE', 'Parafrase butir: butir #' . $question->number . ' bank ' . $bank->code);
        $bank->segarkanStatus();

        return response()->json([
            'success' => true,
            'message' => 'Butir paraphrase berhasil dibuat.',
            'question_id' => $question->id,
            'ai_used' => $generated !== null,
        ]);
    }
}
