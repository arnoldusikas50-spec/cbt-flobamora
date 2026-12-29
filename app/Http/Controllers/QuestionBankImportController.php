<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Http\Controllers\Concerns\MenjagaBankSoal;
use App\Http\Requests\QuestionBank\ImportQuestionsRequest;
use App\Models\Kartusoal;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Services\QuestionAssetService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Impor soal dari Word (.docx): halaman impor, proses impor, ekstrak gambar, dan
 * pembangunan opsi/kunci menjodohkan dari data impor. Dipisah dari
 * QuestionBankController; nama rute dan URL tidak berubah.
 */
class QuestionBankImportController extends Controller
{
    use MenjagaBankSoal;

    protected QuestionAssetService $assets;

    public function __construct(QuestionAssetService $assets)
    {
        $this->assets = $assets;
    }
    /**
     * Halaman impor soal (view Blade, siap dipakai dengan mammoth.js di klien).
     */
    public function importView(int $bankId): View|RedirectResponse
    {
        $bank = QuestionBank::findOrFail($bankId);

        if (! $this->canAccessBank($bank)) {
            return redirect()->route('cbt.admin.bank_soal')
                ->with('error', 'Akses ditolak untuk bank soal ini.');
        }

        return view('cbt.banksoal.import', [
            'bank' => $bank,
            'judul' => 'Import Bank Soal',
            'subjudul' => 'Import Soal dari Word (.docx)',
        ]);
    }

    /**
     * Proses impor soal yang sudah diparses di sisi klien (mammoth.js).
     *
     * Jenis soal (port 1:1 CI4):
     *   1 = pilihan ganda (pg), 2 = kompleks (pgk),
     *   3 = menjodohkan (jodohkan), 4 = isian singkat (isian),
     *   5 = uraian/esai (esai).
     */
    public function importQuestions(ImportQuestionsRequest $request, int $bankId): JsonResponse
    {
        $bank = QuestionBank::findOrFail($bankId);

        if (! $this->canAccessBank($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak untuk bank soal ini.',
            ], 403);
        }

        if ($tolak = $this->tolakLewatiDeadline()) {
            return $tolak;
        }

        // Impor menulis banyak butir sekaligus — bank yang sedang dipakai jadwal
        // ujian aktif terkunci seperti jalur tulis lainnya.
        if ($this->isBankLockedBySchedule($bank)) {
            return response()->json([
                'success' => false,
                'message' => 'Bank Soal sedang digunakan dalam jadwal ujian aktif dan tidak dapat diubah.',
            ], 422);
        }

        $replace = (bool) $request->boolean('replace', false);
        $rawSoal = $request->input('soal', []);

        $counts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        $inserted = 0;

        try {
            DB::transaction(function () use ($bank, $replace, $rawSoal, &$counts, &$inserted) {
            if ($replace) {
                $bank->questions()->delete();
                $bank->update(['total_questions' => 0]);
            }

            // Kuota kartu soal ditegakkan juga untuk impor: rencana dihitung sekali
            // (setelah replace mengosongkan bank), lalu diisi bertahap per bucket.
            $rencana = $this->rencanaKuotaBank($bank);
            $isiPerBucket = $rencana === null ? [] : $this->isiKuotaPerBucket($bank);

            // Nomor aktif unik per bank lintas semua jenis. Nomor yang sudah dipakai
            // butir lama sebelum impor dilewati agar butir lama tidak tertimpa; nomor
            // yang baru terpakai butir impor sebelumnya (mis. dokumen memakai NO yang
            // sama untuk jenis berbeda) digeser ke nomor bebas berikutnya.
            $nomorTerisiAwal = $bank->questions()->pluck('number')
                ->map(fn ($n) => (int) $n)
                ->flip()
                ->all();

            foreach ($rawSoal as $jenis => $nomors) {
                $jenisInt = (int) $jenis;

                if (! in_array($jenisInt, [1, 2, 3, 4, 5], true)) {
                    continue;
                }

                if (! is_array($nomors)) {
                    continue;
                }

                foreach ($nomors as $nomor => $v) {
                    if (! is_array($v)) {
                        continue;
                    }

                    $content = $this->extractImages(
                        isset($v['soal']) ? $v['soal'] : '',
                        $bank->id
                    );

                    if ($content === '' || $content === null) {
                        continue;
                    }

                    // Gambar pada sel opsi/baris/kolom ikut diekstrak; sebelumnya hanya kolom
                    // soal yang diproses sehingga data: URI base64 menumpuk utuh di JSON opsi.
                    $v['opsi'] = $this->ekstrakGambarSekelompok($v['opsi'] ?? [], $bank->id, true);
                    $v['baris'] = $this->ekstrakGambarSekelompok($v['baris'] ?? [], $bank->id);
                    $v['kolom'] = $this->ekstrakGambarSekelompok($v['kolom'] ?? [], $bank->id);

                    $questionType = match ($jenisInt) {
                        1 => QuestionType::SINGLE_CHOICE,
                        2 => QuestionType::MULTIPLE_CHOICE,
                        3 => QuestionType::MATCHING,
                        4 => QuestionType::SHORT_ANSWER,
                        5 => QuestionType::ESSAY,
                        default => null,
                    };

                    $nomorDiminta = (int) $nomor;

                    if (isset($nomorTerisiAwal[$nomorDiminta])) {
                        continue;
                    }

                    $data = [
                        'question_bank_id' => $bank->id,
                        'question_type' => $questionType,
                        'number' => (int) $nomor,
                        'content' => $content,
                        'options' => null,
                        'answer_key' => null,
                        'weight' => 1.0,
                    ];

                    // TP per butir hanya boleh ikut bila masih sah untuk mapel/
                    // periode/pemilik bank tujuan — sama seperti jalur simpan butir.
                    $tujuanRaw = $v['tujuan_pembelajaran_id'] ?? $v['tujuan_id'] ?? null;

                    if ($tujuanRaw !== null && $tujuanRaw !== '') {
                        $tujuanId = (int) $tujuanRaw;

                        if (! $this->tujuanValidForBank($bank, $tujuanId)) {
                            throw new \DomainException("Tujuan Pembelajaran pada butir nomor {$nomor} tidak sesuai dengan mapel, periode, atau pemilik bank soal.");
                        }

                        $data['tujuan_pembelajaran_id'] = $tujuanId;
                    }

                    switch ($jenisInt) {
                        case 1: // pilihan ganda — kunci disimpan STRING agar skor PG akurat
                            $data['options'] = [
                                'A' => $v['opsi']['A'] ?? '',
                                'B' => $v['opsi']['B'] ?? '',
                                'C' => $v['opsi']['C'] ?? '',
                                'D' => $v['opsi']['D'] ?? '',
                                'E' => $v['opsi']['E'] ?? '',
                            ];
                            $data['answer_key'] = isset($v['kunci'][0])
                                ? (string) $v['kunci'][0]
                                : '';
                            $counts[1]++;
                            break;

                        case 2: // pilihan ganda kompleks
                            $data['options'] = $v['opsi'];
                            $keys = [];
                            foreach ((array) ($v['kunci'] ?? []) as $k) {
                                $keys[] = strtolower((string) $k);
                            }
                            $data['answer_key'] = $keys;
                            $counts[2]++;
                            break;

                        case 3: // menjodohkan
                            // answer_key tetap matriks warisan CI4 (dipakai ScoringService),
                            // tapi options diisi pasangan kiri-kanan supaya butir ini tampil
                            // dan dapat disunting lagi di editor maupun tabel bank soal.
                            $data['options'] = $this->bangunOpsiMenjodohkan($v);
                            $data['answer_key'] = $this->buildMatchingKey($v);
                            $counts[3]++;
                            break;

                        case 4: // isian singkat
                            $data['answer_key'] = array_map(
                                'trim',
                                (array) ($v['kunci'] ?? [])
                            );
                            $counts[4]++;
                            break;

                        default: // 5 = esai
                            $data['answer_key'] = (string) ($v['kunci'] ?? '');
                            $counts[5]++;
                            break;
                    }

                    if ($rencana !== null) {
                        $bucket = Kartusoal::quotaKey($questionType->value);
                        $planned = $rencana[$bucket] ?? 0;
                        $isi = $isiPerBucket[$bucket] ?? 0;

                        if ($planned <= 0) {
                            throw new \DomainException('Jenis soal tidak memiliki item rencana pada Kartu Soal tertaut.');
                        }

                        if ($isi + 1 > $planned) {
                            throw new \DomainException("Kuota soal jenis ini sudah penuh sesuai Kartu Soal (rencana: {$planned}, terisi: {$isi}).");
                        }

                        $isiPerBucket[$bucket] = $isi + 1;
                    }

                    $data['number'] = app(\App\Services\QuestionNumberingService::class)
                        ->allocateAvailableNumber($bank->id, $nomorDiminta);
                    $question = Question::create($data);
                    $this->catatAuditButir($question, 'CREATE', 'Impor Word: butir #' . $question->number . ' bank ' . $bank->code);
                    $inserted++;
                }
            }

            // Counter & status dihitung ulang dari isi aktual setelah impor.
            $bank->segarkanStatus();
            });
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Impor dibatalkan: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => "{$inserted} butir soal berhasil diimpor.",
            'data' => [
                'total' => $inserted,
                'counts' => $counts,
                'bank_id' => $bank->id,
            ],
        ]);
    }

    /**
     * Ekstrak gambar data: URL dari HTML dan simpan ke storage publik,
     * lalu ganti src dengan URL storage. Port dari CI4 decode_data().
     */
    protected function extractImages(string $html, int $bankId): string
    {
        $search = ['<!DOCTYPE html>', '<html>', '<body>', '<?xml encoding="UTF-8">',
            '<!--?xml encoding="UTF-8"-->', '<meta charset="UTF-8">', "\r", "\n",
            // saveHTML() menutup tag yang dibuka oleh pembungkus di atas; tanpa ini,
            // setiap imporan meninggalkan '</body></html>' di akhir konten & opsi.
            '</body>', '</html>', '</head>', '<head>'];
        $replace = ['', '', '', '', '', '', '', '', '', '', '', ''];

        if ($html === '' || ! preg_match('/^<\s*\w+.*?>/', ltrim($html))) {
            return str_replace($search, $replace, $html);
        }

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        @$dom->loadHTML('<!DOCTYPE html><html><body><meta charset="UTF-8">'.$html,
            LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED);

        $images = $dom->getElementsByTagName('img');

        foreach ($images as $image) {
            if (! $image instanceof \DOMElement) {
                continue;
            }

            $src = $image->getAttribute('src');

            if (substr((string) $src, 0, 5) === 'data:') {
                $splited = explode(',', substr((string) $src, 5), 2);

                if (count($splited) === 2) {
                    $isi = (string) base64_decode($splited[1], true);

                    // Ekstensi tidak lagi diambil dari MIME yang dideklarasikan dokumen:
                    // .docx bisa mengklaim image/svg+xml dan isinya skrip. Data URI yang
                    // bukan gambar raster ditinggal apa adanya — lewat <img> ia tidak
                    // bisa menjalankan skrip, sedangkan berkas di storage/ bisa.
                    try {
                        $path = $this->assets->simpanGambarBytes($isi, 'img_'.$bankId);
                        $image->setAttribute('src', Storage::disk('public')->url($path));
                    } catch (InvalidArgumentException) {
                        // Biarkan data URI apa adanya.
                    }
                }
            } else {
                $image->setAttribute('src', str_replace(url('/'), '', $src ?? ''));
            }
        }

        $res = $dom->saveHTML();

        return str_replace($search, $replace, $res ?? '');
    }

    /**
     * Terapkan extractImages pada sekumpulan teks HTML hasil impor (opsi A-E,
     * baris/kolom menjodohkan). Kunci dipertahankan; opsi dinormalisasi huruf besar
     * supaya sesuai bentuk yang dibaca editor.
     */
    protected function ekstrakGambarSekelompok(mixed $grup, int $bankId, bool $hurufBesar = false): array
    {
        $hasil = [];

        foreach ((array) $grup as $k => $teks) {
            $key = $hurufBesar ? strtoupper((string) $k) : (string) $k;

            $hasil[$key] = match (true) {
                is_string($teks) => $this->extractImages($teks, $bankId),
                is_scalar($teks) => trim((string) $teks),
                default => '',
            };
        }

        return $hasil;
    }

    /**
     * Pasangkan tiap baris menjodohkan dengan nama kolom yang dituliskan pada kolom
     * KUNCI ("B,D,F"). Bentuknya disengaja sama dengan yang ditulis editor soal:
     * ['left' => [...], 'right' => [...]] — tanpa itu, butir hasil impor tampil tanpa
     * opsi sama sekali di tabel bank soal dan kosong saat dibuka di editor.
     */
    protected function bangunOpsiMenjodohkan(array $v): array
    {
        $kiri = [];
        $kanan = [];
        $kolom = (array) ($v['kolom'] ?? []);

        foreach ((array) ($v['baris'] ?? []) as $kodeBaris => $teksBaris) {
            $kodeList = preg_split(
                '/[,\s]+/',
                trim((string) ($v['kunci'][$kodeBaris] ?? '')),
                -1,
                PREG_SPLIT_NO_EMPTY
            ) ?: [];

            $pasangan = [];
            foreach ($kodeList as $kode) {
                // Dokumen sering menulis 'A,f'; cocokkan persis dulu, baru huruf besarnya.
                $isi = $kolom[$kode] ?? $kolom[strtoupper($kode)] ?? null;

                if (is_string($isi) && $isi !== '') {
                    $pasangan[] = trim(strip_tags($isi));
                }
            }

            $kiri[] = trim(strip_tags((string) $teksBaris));
            $kanan[] = $pasangan === [] ? '' : implode(', ', $pasangan);
        }

        return ['left' => $kiri, 'right' => $kanan];
    }

    /**
     * Bangun kunci jawaban jenis menjodohkan (matriks baris × kolom).
     * Port 1:1 dari logika CI4 jenis 3.
     */
    protected function buildMatchingKey(array $v): array
    {
        $baris = [];
        $kolom = [];
        $header = ['#'];
        $arrKol = [];

        if (isset($v['kolom']) && is_array($v['kolom'])) {
            foreach ($v['kolom'] as $kdKol => $kol) {
                $kolom[$kdKol] = $kol;
                $header[] = $kol;

                if (isset($v['kunci'])) {
                    foreach ((array) $v['kunci'] as $kdBar => $kdKolVal) {
                        if ($kdKolVal !== '') {
                            // Template mencampur besar-kecil huruf ("A,f"). Matriks harus
                            // sepakat dengan pasangan yang dibangun untuk editor, jadi
                            // kedua sisi dibandingkan dalam huruf besar.
                            $arrKol[$kdBar] = array_map(
                                fn ($kode) => strtoupper(trim((string) $kode)),
                                explode(',', $kdKolVal)
                            );
                        }
                    }
                }
            }
        }

        $baris[] = $header;
        $jwbnBaris = [];

        if (isset($v['baris']) && is_array($v['baris'])) {
            foreach ($v['baris'] as $kdBar => $bar) {
                $jwbn = [];

                if ($kdBar !== '') {
                    $jwbn[] = $bar;
                }

                foreach ($kolom as $kk => $val) {
                    if ($kdBar !== '' && $val !== '' && isset($arrKol[$kdBar])) {
                        $match = in_array(strtoupper((string) $kk), $arrKol[$kdBar], true);
                        $jwbn[] = $match ? '1' : '0';
                    }
                }

                if (count($jwbn) > 0) {
                    $baris[] = $jwbn;
                }

                if ($kdBar !== '') {
                    array_shift($jwbn);
                    $jwbnBaris[$kdBar] = $jwbn;
                }
            }
        }

        $types = [];

        foreach ($jwbnBaris as $brs => $jml) {
            $jmlType = array_count_values((array) $jml);

            if (isset($jmlType[1]) && $jmlType[1] > 1) {
                $types[] = 'checkbox';
            }
        }

        $type = count($types) > 0 ? 'checkbox' : 'radio';
        $jmlBaris = count($baris);
        $jmlKolom = count($baris[0] ?? []);
        $model = $jmlBaris === $jmlKolom ? '1' : '2';

        return [
            'model' => $model,
            'type' => $type,
            'jawaban' => $baris,
        ];
    }
}
