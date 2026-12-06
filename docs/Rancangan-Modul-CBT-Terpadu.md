# Rancangan Modul Terpadu CBT: Analisis CP-TP-ATP → Kartu Soal → Bank Soal

**Daftar Isi**

- **Bagian I.** Modul Analisis CP → TP → Materi Esensial → ATP (generator per mapel, fase/kelas, dan guru dengan AI)
- **Bagian II.** Perluasan: Indikator Soal, Kartu Soal, Bank Soal, Kisi-kisi, dan Integrasi CBT
- **Bagian III.** Integrasi Modul Ajar / RPM (format mengikuti contoh Modul Ajar Ekonomi Fase E), terhubung ke ATP, Bank Soal, dan CBT

> Bagian I adalah fondasi. Bagian II memakai tabel `tujuan_pembelajaran` hasil finalisasi Bagian I sebagai induk semua soal. Bagian III membangun modul ajar dari TP/ATP dan merakit asesmennya dari bank soal.

---

# BAGIAN I

## Modul Laravel: Generator Analisis CP → TP → Materi Esensial → ATP

Per **mata pelajaran**, per **fase/kelas**, per **guru**, dengan **AI generate** dan alur review guru.

---

## 1. Ringkasan Konsep (dari materi yang Anda berikan)

| Konsep | Isi | Peran di modul |
|---|---|---|
| **CP** | Target kompetensi akhir satu fase (A–F), per elemen mapel | Data master (input resmi, bukan hasil AI) |
| **Materi Esensial** | Konsep kunci yang fundamental, berkelanjutan, relevan | Hasil saringan AI → diedit guru |
| **TP** | Kompetensi + lingkup materi, operasional dan terukur | Hasil rumusan AI → diedit guru |
| **ATP** | TP yang diurutkan logis + alokasi JP | Hasil urutan AI → diedit guru |

Alur 4 langkah praktis dijadikan **pipeline 4 tahap**:

```
CP per elemen ──► [1] Bedah CP (kompetensi + konten)
              ──► [2] Saring Materi Esensial
              ──► [3] Rumuskan TP
              ──► [4] Susun ATP (urutan + JP + semester)
              ──► Review guru ──► Finalisasi ──► Ekspor DOCX/PDF
```

Output tabel mengikuti format: **Elemen CP | Kompetensi | Materi Esensial | Rumusan TP** (+ kolom ATP: urutan, JP, semester).

> **Penting:** teks CP resmi disimpan sebagai data master (impor dari dokumen resmi Kemendikdasmen/BSKAP sesuai SK yang berlaku di sekolah Anda). Jangan meminta AI "mengarang" CP; AI hanya menganalisis CP yang sudah ada. Ini mencegah halusinasi dan menjaga kesesuaian regulasi.

---

## 2. Arsitektur

```
app/
 ├─ Models/Kurikulum/...            (Eloquent)
 ├─ Services/Kurikulum/
 │    ├─ AiClient.php               (interface) + AnthropicClient.php
 │    ├─ PromptBuilder.php
 │    └─ AnalisisGenerator.php      (orkestrasi 4 tahap)
 ├─ Jobs/GenerateAnalisisJob.php    (queue, per elemen)
 ├─ Http/Controllers/AnalisisCpController.php
 ├─ Exports/AnalisisCpDocx.php      (phpoffice/phpword)
 ├─ Policies/AnalisisCpPolicy.php   (guru hanya akses miliknya)
 database/migrations/...
 resources/views/analisis/...       (Blade + Livewire/Alpine untuk edit tabel)
```

Paket: `phpoffice/phpword`, `barryvdh/laravel-dompdf` (opsional PDF), `spatie/laravel-permission` (role admin/kurikulum/guru). Queue: database atau Redis.

---

## 3. Skema Database

```php
// fase
Schema::create('fase', function (Blueprint $t) {
    $t->id();
    $t->string('kode', 2);          // A..F
    $t->string('nama');
    $t->timestamps();
});

// kelas (kelas -> fase)
Schema::create('kelas', function (Blueprint $t) {
    $t->id();
    $t->foreignId('fase_id')->constrained('fase');
    $t->unsignedTinyInteger('tingkat'); // 1..12
    $t->string('nama');                  // "Kelas 5A" atau "Kelas 5"
    $t->timestamps();
});

Schema::create('mata_pelajaran', function (Blueprint $t) {
    $t->id();
    $t->string('kode')->unique();
    $t->string('nama');
    $t->timestamps();
});

// CP resmi per mapel per fase
Schema::create('capaian_pembelajaran', function (Blueprint $t) {
    $t->id();
    $t->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran');
    $t->foreignId('fase_id')->constrained('fase');
    $t->text('rasional')->nullable();
    $t->text('tujuan')->nullable();
    $t->text('karakteristik')->nullable();
    $t->text('capaian_fase')->nullable();
    $t->string('sumber_regulasi')->nullable(); // nomor SK/keputusan + tahun
    $t->timestamps();
    $t->unique(['mata_pelajaran_id', 'fase_id']);
});

Schema::create('cp_elemen', function (Blueprint $t) {
    $t->id();
    $t->foreignId('capaian_pembelajaran_id')->constrained('capaian_pembelajaran')->cascadeOnDelete();
    $t->string('nama');            // "Bilangan"
    $t->longText('teks_cp');       // narasi CP elemen
    $t->unsignedSmallInteger('urutan')->default(0);
    $t->timestamps();
});

// Penugasan guru: siapa mengajar apa, di mana, tahun ajaran apa
Schema::create('penugasan_guru', function (Blueprint $t) {
    $t->id();
    $t->foreignId('user_id')->constrained('users');          // guru
    $t->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran');
    $t->foreignId('fase_id')->constrained('fase');
    $t->foreignId('kelas_id')->nullable()->constrained('kelas');
    $t->string('tahun_ajaran', 9);                           // 2026/2027
    $t->unsignedSmallInteger('jp_per_minggu')->nullable();
    $t->unsignedSmallInteger('minggu_efektif')->nullable();
    $t->timestamps();
    $t->unique(['user_id','mata_pelajaran_id','kelas_id','tahun_ajaran']);
});

// Dokumen analisis (header)
Schema::create('analisis_cp', function (Blueprint $t) {
    $t->id();
    $t->foreignId('penugasan_guru_id')->constrained('penugasan_guru')->cascadeOnDelete();
    $t->string('status')->default('draft'); // draft|generating|review|final|failed
    $t->unsignedSmallInteger('total_jp')->nullable();
    $t->text('konteks_sekolah')->nullable(); // input guru: karakter murid, sarpras, kearifan lokal
    $t->json('opsi')->nullable();            // gaya TP (ABCD/KKO), jumlah TP per elemen, dll.
    $t->timestamp('finalized_at')->nullable();
    $t->timestamps();
});

// Baris analisis (1 baris = 1 TP)
Schema::create('analisis_cp_baris', function (Blueprint $t) {
    $t->id();
    $t->foreignId('analisis_cp_id')->constrained('analisis_cp')->cascadeOnDelete();
    $t->foreignId('cp_elemen_id')->constrained('cp_elemen');
    $t->text('kompetensi');
    $t->text('materi_esensial');
    $t->text('rumusan_tp');
    $t->unsignedSmallInteger('urutan_atp')->default(0);
    $t->unsignedSmallInteger('alokasi_jp')->nullable();
    $t->unsignedTinyInteger('semester')->nullable();   // 1|2
    $t->string('asal')->default('ai');                 // ai|guru
    $t->boolean('disetujui')->default(false);
    $t->text('catatan_ai')->nullable();                // alasan pengurutan, prasyarat
    $t->timestamps();
});

// Log AI: audit, biaya, debugging
Schema::create('ai_generations', function (Blueprint $t) {
    $t->id();
    $t->foreignId('analisis_cp_id')->constrained()->cascadeOnDelete();
    $t->foreignId('cp_elemen_id')->nullable()->constrained('cp_elemen');
    $t->string('tahap');                 // bedah|esensial|tp|atp
    $t->string('model');
    $t->json('request');
    $t->json('response')->nullable();
    $t->unsignedInteger('input_tokens')->nullable();
    $t->unsignedInteger('output_tokens')->nullable();
    $t->string('status')->default('ok');
    $t->text('error')->nullable();
    $t->timestamps();
});
```

---

## 4. Strategi AI

**Prinsip**
1. **Satu panggilan per elemen CP** (hindari timeout dan jawaban dangkal), lalu satu panggilan akhir untuk **ATP lintas elemen** (urutan + JP).
2. **Output JSON terstruktur** + validasi skema di Laravel; retry jika tidak valid.
3. **CP dikutip dari DB**, AI dilarang menambah kompetensi di luar teks CP.
4. **Guru tetap pengambil keputusan**: semua hasil berstatus *draft* sampai disetujui.

### Prompt Tahap 1–3 (per elemen)

```
SISTEM:
Anda ahli pengembang kurikulum Indonesia (Kurikulum Merdeka). Tugas Anda menganalisis
Capaian Pembelajaran (CP) dan merumuskan Tujuan Pembelajaran (TP). Patuhi aturan:
- Hanya gunakan kompetensi dan konten yang tersurat/tersirat jelas pada teks CP.
- Kompetensi = kata kerja operasional (proses berpikir). Konten = lingkup materi.
- Materi esensial = konsep kunci yang fundamental, berkelanjutan, relevan dengan
  kehidupan murid, dan menjadi prasyarat materi berikutnya. Bukan daftar fakta.
- Rumusan TP harus jelas dan terukur, memuat Kompetensi + Lingkup Materi, sesuai
  tingkat perkembangan murid pada fase terkait.
- Bahasa Indonesia baku. Keluaran HANYA JSON valid sesuai skema.

PENGGUNA:
Mata pelajaran: {{mapel}}
Fase/Kelas: {{fase}} / {{kelas}}
Elemen: {{elemen}}
Teks CP elemen:
"""{{teks_cp}}"""
Konteks sekolah (opsional): {{konteks}}
Jumlah TP yang diinginkan: {{min_tp}}–{{max_tp}}

Skema JSON:
{
 "elemen": "string",
 "baris": [
  {
   "kompetensi": "string",
   "materi_esensial": "string",
   "rumusan_tp": "string (diawali 'Murid dapat ...')",
   "prasyarat": "string|null",
   "tingkat_kesulitan": "mudah|sedang|sulit"
  }
 ]
}
```

### Prompt Tahap 4 (ATP, lintas elemen)

```
Diberikan daftar TP berikut (JSON) untuk {{mapel}} {{fase}} kelas {{kelas}}.
Total JP tersedia: {{total_jp}} ({{jp_per_minggu}} JP x {{minggu_efektif}} minggu).
Urutkan secara logis: konkret → abstrak, mudah → sulit, prasyarat → lanjutan.
Bagi ke semester 1 dan 2. Alokasikan JP per TP sehingga total = {{total_jp}}.
Beri catatan singkat alasan urutan. Keluaran JSON:
{ "atp": [ {"id": int, "urutan": int, "semester": 1|2, "jp": int, "catatan": "string"} ] }
```

---

## 5. Kode Inti

### 5.1 Interface & klien AI (Anthropic Messages API)

```php
// app/Services/Kurikulum/AiClient.php
namespace App\Services\Kurikulum;

interface AiClient
{
    /** @return array{json: array, input_tokens: int, output_tokens: int, raw: array} */
    public function generateJson(string $system, string $user, array $schema = []): array;
}
```

```php
// app/Services/Kurikulum/AnthropicClient.php
namespace App\Services\Kurikulum;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnthropicClient implements AiClient
{
    public function generateJson(string $system, string $user, array $schema = []): array
    {
        $res = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])
            ->timeout(120)
            ->retry(2, 1500)
            ->post('https://api.anthropic.com/v1/messages', [
                'model'      => config('services.anthropic.model'), // atur di .env
                'max_tokens' => 4000,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ])->throw()->json();

        $text = collect($res['content'] ?? [])->where('type', 'text')->pluck('text')->implode('');
        $json = json_decode($this->stripFence($text), true);

        if (!is_array($json)) {
            throw new RuntimeException('Respons AI bukan JSON valid');
        }

        return [
            'json'          => $json,
            'input_tokens'  => $res['usage']['input_tokens']  ?? 0,
            'output_tokens' => $res['usage']['output_tokens'] ?? 0,
            'raw'           => $res,
        ];
    }

    private function stripFence(string $t): string
    {
        return trim(preg_replace('/^```(?:json)?|```$/m', '', trim($t)));
    }
}
```

`config/services.php`:
```php
'anthropic' => [
    'key'   => env('ANTHROPIC_API_KEY'),
    'model' => env('ANTHROPIC_MODEL'), // isi sesuai model yang tersedia di akun Anda
],
```
Binding di `AppServiceProvider`: `$this->app->bind(AiClient::class, AnthropicClient::class);` (mudah diganti provider lain).

### 5.2 Orkestrator

```php
// app/Services/Kurikulum/AnalisisGenerator.php
namespace App\Services\Kurikulum;

use App\Models\Kurikulum\{AnalisisCp, CpElemen, AiGeneration};
use Illuminate\Support\Facades\{DB, Validator};

class AnalisisGenerator
{
    public function __construct(private AiClient $ai, private PromptBuilder $prompt) {}

    /** Tahap 1-3 untuk satu elemen */
    public function generateElemen(AnalisisCp $analisis, CpElemen $elemen): void
    {
        [$system, $user] = $this->prompt->elemen($analisis, $elemen);

        $out = $this->callWithValidation($analisis, $elemen, 'tp', $system, $user, [
            'baris'                    => 'required|array|min:1',
            'baris.*.kompetensi'       => 'required|string',
            'baris.*.materi_esensial'  => 'required|string',
            'baris.*.rumusan_tp'       => 'required|string',
        ]);

        DB::transaction(function () use ($analisis, $elemen, $out) {
            // hapus hanya baris AI yang belum disetujui guru
            $analisis->baris()->where('cp_elemen_id', $elemen->id)
                ->where('asal', 'ai')->where('disetujui', false)->delete();

            foreach ($out['baris'] as $b) {
                $analisis->baris()->create([
                    'cp_elemen_id'    => $elemen->id,
                    'kompetensi'      => $b['kompetensi'],
                    'materi_esensial' => $b['materi_esensial'],
                    'rumusan_tp'      => $b['rumusan_tp'],
                    'catatan_ai'      => $b['prasyarat'] ?? null,
                    'asal'            => 'ai',
                ]);
            }
        });
    }

    /** Tahap 4: urutan + JP + semester */
    public function generateAtp(AnalisisCp $analisis): void
    {
        [$system, $user] = $this->prompt->atp($analisis);

        $out = $this->callWithValidation($analisis, null, 'atp', $system, $user, [
            'atp'            => 'required|array|min:1',
            'atp.*.id'       => 'required|integer',
            'atp.*.urutan'   => 'required|integer|min:1',
            'atp.*.semester' => 'required|in:1,2',
            'atp.*.jp'       => 'required|integer|min:1',
        ]);

        // validasi total JP; jika meleset, skala ulang secara proporsional
        $items = collect($out['atp']);
        $total = $analisis->total_jp;
        if ($total && $items->sum('jp') !== $total) {
            $items = $this->normalisasiJp($items, $total);
        }

        DB::transaction(function () use ($analisis, $items) {
            foreach ($items as $i) {
                $analisis->baris()->whereKey($i['id'])->update([
                    'urutan_atp' => $i['urutan'],
                    'semester'   => $i['semester'],
                    'alokasi_jp' => $i['jp'],
                    'catatan_ai' => $i['catatan'] ?? null,
                ]);
            }
        });
    }

    private function callWithValidation($analisis, $elemen, string $tahap, string $system, string $user, array $rules): array
    {
        $attempt = 0;
        while (true) {
            $attempt++;
            $log = AiGeneration::create([
                'analisis_cp_id' => $analisis->id,
                'cp_elemen_id'   => $elemen?->id,
                'tahap'          => $tahap,
                'model'          => config('services.anthropic.model'),
                'request'        => compact('system', 'user'),
            ]);

            try {
                $r = $this->ai->generateJson($system, $user);
                Validator::make($r['json'], $rules)->validate();

                $log->update([
                    'response' => $r['json'],
                    'input_tokens' => $r['input_tokens'],
                    'output_tokens' => $r['output_tokens'],
                ]);
                return $r['json'];
            } catch (\Throwable $e) {
                $log->update(['status' => 'error', 'error' => $e->getMessage()]);
                if ($attempt >= 3) throw $e;
            }
        }
    }

    private function normalisasiJp($items, int $total)
    {
        $sum = max(1, $items->sum('jp'));
        $items = $items->map(fn ($i) => $i + ['jp' => max(1, (int) round($i['jp'] * $total / $sum))])->values();
        // sesuaikan selisih pembulatan pada item terakhir
        $diff = $total - $items->sum('jp');
        $last = $items->count() - 1;
        $items[$last]['jp'] = max(1, $items[$last]['jp'] + $diff);
        return $items;
    }
}
```

### 5.3 Job (per elemen, paralel di queue)

```php
// app/Jobs/GenerateAnalisisJob.php
class GenerateAnalisisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $timeout = 600;

    public function __construct(public int $analisisId) {}

    public function handle(AnalisisGenerator $gen): void
    {
        $analisis = AnalisisCp::with('penugasan.fase')->findOrFail($this->analisisId);
        $analisis->update(['status' => 'generating']);

        try {
            $elemen = CpElemen::whereHas('capaianPembelajaran', fn ($q) =>
                $q->where('mata_pelajaran_id', $analisis->penugasan->mata_pelajaran_id)
                  ->where('fase_id', $analisis->penugasan->fase_id))->orderBy('urutan')->get();

            foreach ($elemen as $e) {
                $gen->generateElemen($analisis, $e);
            }
            $gen->generateAtp($analisis);
            $analisis->update(['status' => 'review']);
        } catch (\Throwable $e) {
            $analisis->update(['status' => 'failed']);
            report($e);
        }
    }
}
```

### 5.4 Controller & Route

```php
// routes/web.php
Route::middleware(['auth'])->prefix('analisis-cp')->name('analisis.')->group(function () {
    Route::get('/', [AnalisisCpController::class, 'index'])->name('index');
    Route::post('/', [AnalisisCpController::class, 'store'])->name('store');          // buat dari penugasan
    Route::get('{analisis}', [AnalisisCpController::class, 'show'])->name('show');
    Route::post('{analisis}/generate', [AnalisisCpController::class, 'generate'])->name('generate');
    Route::post('{analisis}/regenerate-elemen/{elemen}', [AnalisisCpController::class, 'regenerateElemen']);
    Route::put('baris/{baris}', [AnalisisCpController::class, 'updateBaris']);        // edit inline
    Route::post('{analisis}/finalisasi', [AnalisisCpController::class, 'finalisasi']);
    Route::get('{analisis}/export/{format}', [AnalisisCpController::class, 'export'])->whereIn('format', ['docx','pdf']);
});
```

```php
// app/Http/Controllers/AnalisisCpController.php (inti)
public function store(Request $r)
{
    $data = $r->validate([
        'penugasan_guru_id' => 'required|exists:penugasan_guru,id',
        'konteks_sekolah'   => 'nullable|string|max:2000',
        'opsi.min_tp'       => 'nullable|integer|min:1|max:10',
        'opsi.max_tp'       => 'nullable|integer|min:1|max:15',
    ]);

    $penugasan = PenugasanGuru::findOrFail($data['penugasan_guru_id']);
    $this->authorize('create', [AnalisisCp::class, $penugasan]); // guru hanya miliknya

    $analisis = AnalisisCp::create($data + [
        'total_jp' => $penugasan->jp_per_minggu * $penugasan->minggu_efektif,
    ]);

    return redirect()->route('analisis.show', $analisis);
}

public function generate(AnalisisCp $analisis)
{
    $this->authorize('update', $analisis);
    abort_if($analisis->status === 'final', 422, 'Dokumen sudah final.');
    GenerateAnalisisJob::dispatch($analisis->id);
    return back()->with('ok', 'Proses AI berjalan di latar belakang.');
}

public function updateBaris(Request $r, AnalisisCpBaris $baris)
{
    $this->authorize('update', $baris->analisis);
    $baris->update($r->validate([
        'kompetensi' => 'required|string', 'materi_esensial' => 'required|string',
        'rumusan_tp' => 'required|string', 'alokasi_jp' => 'nullable|integer|min:1',
        'semester' => 'nullable|in:1,2', 'urutan_atp' => 'nullable|integer',
        'disetujui' => 'boolean',
    ]) + ['asal' => 'guru']);
    return response()->json(['ok' => true]);
}
```

### 5.5 Ekspor DOCX (PhpWord)

```php
// app/Exports/AnalisisCpDocx.php
use PhpOffice\PhpWord\{PhpWord, IOFactory, SimpleType};

class AnalisisCpDocx
{
    public function build(AnalisisCp $a): string
    {
        $a->load('penugasan.user','penugasan.mataPelajaran','penugasan.fase','baris.elemen');
        $w = new PhpWord();
        $s = $w->addSection(['orientation' => 'landscape']);

        $s->addText('ANALISIS CP, MATERI ESENSIAL, DAN TUJUAN PEMBELAJARAN', ['bold'=>true,'size'=>13], ['alignment'=>SimpleType::JC_CENTER]);
        $s->addText("Mata Pelajaran : {$a->penugasan->mataPelajaran->nama}");
        $s->addText("Fase / Kelas   : {$a->penugasan->fase->kode} / {$a->penugasan->kelas?->nama}");
        $s->addText("Guru           : {$a->penugasan->user->name}");
        $s->addText("Tahun Ajaran   : {$a->penugasan->tahun_ajaran}");

        // Tabel 1: Analisis
        $t = $s->addTable(['borderSize'=>6,'cellMargin'=>60]);
        $t->addRow();
        foreach (['Elemen CP','Kompetensi','Materi Esensial','Rumusan TP'] as $h) $t->addCell(3500)->addText($h, ['bold'=>true]);
        foreach ($a->baris->sortBy('elemen.urutan') as $b) {
            $t->addRow();
            $t->addCell(3500)->addText($b->elemen->nama);
            $t->addCell(3500)->addText($b->kompetensi);
            $t->addCell(3500)->addText($b->materi_esensial);
            $t->addCell(3500)->addText($b->rumusan_tp);
        }

        // Tabel 2: ATP
        $s->addPageBreak();
        $s->addText('ALUR TUJUAN PEMBELAJARAN (ATP)', ['bold'=>true,'size'=>13]);
        $t2 = $s->addTable(['borderSize'=>6,'cellMargin'=>60]);
        $t2->addRow();
        foreach (['No','Tujuan Pembelajaran','Elemen','Semester','Alokasi JP'] as $h) $t2->addCell(2500)->addText($h, ['bold'=>true]);
        foreach ($a->baris->sortBy('urutan_atp')->values() as $i => $b) {
            $t2->addRow();
            $t2->addCell(2500)->addText($i+1);
            $t2->addCell(2500)->addText($b->rumusan_tp);
            $t2->addCell(2500)->addText($b->elemen->nama);
            $t2->addCell(2500)->addText($b->semester);
            $t2->addCell(2500)->addText($b->alokasi_jp);
        }

        $path = storage_path("app/exports/analisis-{$a->id}.docx");
        @mkdir(dirname($path), 0775, true);
        IOFactory::createWriter($w, 'Word2007')->save($path);
        return $path;
    }
}
```

---

## 6. Alur UI untuk Guru

1. **Pilih penugasan** (mapel + fase/kelas + tahun ajaran milik guru) → isi konteks sekolah dan JP.
2. Klik **"Generate dengan AI"** → status *generating* (polling/Livewire `wire:poll`).
3. Layar **review**: tabel editable per elemen
   - Edit sel inline, tambah/hapus baris TP, tombol **"Generate ulang elemen ini"**, tombol **"Perbaiki rumusan TP ini"** (AI refine satu baris).
   - Drag-and-drop mengubah urutan ATP; indikator total JP vs target (merah jika tidak sama).
   - Centang **disetujui** per baris.
4. **Finalisasi** (kunci dokumen) → **Unduh DOCX/PDF**.
5. Riwayat versi (opsional): simpan snapshot JSON saat finalisasi.

Peran:
- **Admin/Kurikulum**: kelola mapel, fase, kelas, impor CP, penugasan guru, lihat rekap seluruh guru.
- **Guru**: hanya penugasan dan dokumen miliknya (Policy).
- **Kepala sekolah/Waka**: baca saja + status kelengkapan per guru.

---

## 7. Impor Data CP

- Buat Artisan command `php artisan cp:import file.xlsx` (kolom: mapel, fase, elemen, teks_cp, sumber_regulasi).
- Simpan `sumber_regulasi` agar tiap dokumen bisa menampilkan rujukan SK CP yang dipakai.
- Admin memverifikasi teks CP terhadap dokumen resmi sebelum dipakai guru.

---

## 8. Kontrol Kualitas & Keamanan

- **Anti-halusinasi**: prompt menyertakan teks CP lengkap, validasi JSON, dan guru wajib menyetujui tiap baris.
- **Pemeriksaan otomatis** sebelum finalisasi: setiap elemen CP punya ≥1 TP; setiap TP diawali kompetensi; total JP = target; tidak ada TP duplikat (cek kemiripan sederhana).
- **Rate limit** (`RateLimiter`) per guru untuk generate; simpan token di `ai_generations` untuk kontrol biaya.
- **Privasi**: jangan kirim data pribadi murid ke AI; hanya CP dan konteks umum.
- API key hanya di `.env`; jangan di-commit.
- Uji: Feature test dengan `Http::fake()` untuk `AnthropicClient`, unit test `normalisasiJp`.

---

## 9. Tahap Pengembangan yang Disarankan

| Fase | Isi | Estimasi |
|---|---|---|
| 1 | Migrasi, model, impor CP, penugasan guru, auth/role | 1 minggu |
| 2 | AiClient, PromptBuilder, Generator, Job, log | 1 minggu |
| 3 | UI review/edit, regenerate per elemen, validasi JP | 1–2 minggu |
| 4 | Ekspor DOCX/PDF, finalisasi, rekap admin | 1 minggu |
| 5 | Pengembangan lanjut: modul ajar/RPP, KKTP, asesmen dari ATP | opsional |

Pengembangan lanjutan yang alami dari ATP: **Modul Ajar**, **KKTP**, dan **Program Tahunan/Semester** dapat dihasilkan dengan pola pipeline yang sama.


---

# BAGIAN II

## Perluasan Modul: dari Analisis CP-TP menuju Kartu Soal, Bank Soal, dan CBT


## 1. Rantai Data (satu garis keturunan dari CP sampai butir soal)

```
CP (elemen) → Materi Esensial → TP (final) → Indikator Soal → Kartu Soal → Butir di Bank Soal → Paket Ujian CBT → Jawaban & Analisis Butir
```

Setiap butir soal selalu bisa ditelusuri ke TP, elemen, CP, mapel, dan fase. Ini yang membuat kisi-kisi, laporan ketercapaian TP per murid, dan analisis butir bisa dibuat otomatis.

## 2. Perubahan pada Modul Sebelumnya (penting)

| Masalah | Perubahan |
|---|---|
| `analisis_cp_baris` bisa dibuat ulang oleh AI, ID-nya bisa hilang → soal kehilangan induk | Saat **finalisasi**, baris disalin ke tabel baru **`tujuan_pembelajaran`** yang stabil. Soal hanya merujuk tabel ini. |
| TP berubah di tahun berikutnya | Tambah `versi` dan `tahun_ajaran`; TP lama tidak dihapus, hanya `arsip`. |
| Soal harus tahu kompetensi dan materi | `tujuan_pembelajaran` menyimpan `kompetensi` dan `materi_esensial` terpisah (sudah ada di analisis). |
| TP terlalu lebar untuk satu soal | Tambah tabel **`indikator_soal`** (turunan TP, operasional untuk asesmen). |

```php
Schema::create('tujuan_pembelajaran', function (Blueprint $t) {
    $t->id();
    $t->foreignId('analisis_cp_id')->constrained('analisis_cp');
    $t->foreignId('sumber_baris_id')->nullable()->constrained('analisis_cp_baris')->nullOnDelete();
    $t->foreignId('cp_elemen_id')->constrained('cp_elemen');
    $t->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran');
    $t->foreignId('fase_id')->constrained('fase');
    $t->string('kode', 30)->index();            // mis. MTK-B-BIL-01
    $t->text('kompetensi');
    $t->text('materi_esensial');
    $t->text('rumusan_tp');
    $t->unsignedSmallInteger('urutan_atp')->nullable();
    $t->unsignedTinyInteger('semester')->nullable();
    $t->unsignedSmallInteger('versi')->default(1);
    $t->boolean('arsip')->default(false);
    $t->timestamps();
});
```

Catatan: `kode` dibuat otomatis dari mapel-fase-elemen-urut, unik per tahun ajaran.

## 3. Skema Baru

```php
// Indikator soal: turunan TP, mudah diukur lewat butir
Schema::create('indikator_soal', function (Blueprint $t) {
    $t->id();
    $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran')->cascadeOnDelete();
    $t->text('rumusan');                         // "Disajikan ..., murid dapat ..."
    $t->string('level_kognitif', 4);             // C1..C6 / L1-L3 (sesuai kebijakan sekolah)
    $t->string('bentuk_soal_disarankan')->nullable();
    $t->string('asal')->default('ai');           // ai|guru
    $t->boolean('disetujui')->default(false);
    $t->timestamps();
});

// Kartu soal: 1 butir + metadata lengkap (format kartu soal sekolah)
Schema::create('kartu_soal', function (Blueprint $t) {
    $t->id();
    $t->foreignId('indikator_soal_id')->constrained('indikator_soal');
    $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran');
    $t->foreignId('penulis_id')->constrained('users');
    $t->string('kode')->unique();
    $t->string('bentuk');                        // pg|pg_kompleks|menjodohkan|isian|uraian|benar_salah
    $t->string('level_kognitif', 4);
    $t->string('tingkat_kesulitan');             // mudah|sedang|sulit (prediksi)
    $t->text('stimulus')->nullable();            // teks/gambar/tabel pendukung
    $t->longText('pertanyaan');
    $t->json('opsi')->nullable();                // [{kode:'A', teks:'', benar:true, alasan_pengecoh:''}]
    $t->longText('kunci_jawaban')->nullable();   // untuk isian/uraian
    $t->longText('pedoman_penskoran')->nullable();// rubrik uraian
    $t->unsignedSmallInteger('skor_maks')->default(1);
    $t->unsignedSmallInteger('estimasi_menit')->nullable();
    $t->string('status')->default('draft');      // draft|ditelaah|revisi|disetujui|ditolak
    $t->foreignId('penelaah_id')->nullable()->constrained('users');
    $t->text('catatan_telaah')->nullable();
    $t->json('hasil_telaah_ai')->nullable();     // cek kebahasaan, kunci ganda, bias
    $t->boolean('dibuat_ai')->default(false);
    $t->timestamps();
});

// Bank soal: butir yang siap pakai (kartu disetujui + statistik)
Schema::create('bank_soal', function (Blueprint $t) {
    $t->id();
    $t->foreignId('kartu_soal_id')->unique()->constrained('kartu_soal');
    $t->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran');
    $t->foreignId('fase_id')->constrained('fase');
    $t->unsignedTinyInteger('tingkat')->nullable();
    $t->string('tahun_ajaran', 9);
    $t->boolean('aktif')->default(true);
    $t->unsignedInteger('jumlah_dipakai')->default(0);
    // statistik analisis butir (diisi setelah ujian)
    $t->decimal('p_value', 5, 3)->nullable();    // tingkat kesukaran
    $t->decimal('daya_beda', 5, 3)->nullable();
    $t->json('efektivitas_pengecoh')->nullable();
    $t->timestamps();
});

// Kisi-kisi & paket ujian
Schema::create('paket_ujian', function (Blueprint $t) {
    $t->id();
    $t->foreignId('penugasan_guru_id')->constrained('penugasan_guru');
    $t->string('judul');
    $t->string('jenis');                         // formatif|sumatif|sts|sas|tryout
    $t->unsignedSmallInteger('durasi_menit');
    $t->json('blueprint');                       // komposisi: per TP, level, bentuk, jumlah
    $t->boolean('acak_soal')->default(true);
    $t->boolean('acak_opsi')->default(true);
    $t->string('status')->default('draft');      // draft|siap|berjalan|selesai
    $t->timestamps();
});

Schema::create('paket_ujian_butir', function (Blueprint $t) {
    $t->id();
    $t->foreignId('paket_ujian_id')->constrained()->cascadeOnDelete();
    $t->foreignId('bank_soal_id')->constrained('bank_soal');
    $t->unsignedSmallInteger('urutan');
    $t->unsignedSmallInteger('skor');
    $t->timestamps();
});

// Pengerjaan CBT (ringkas; sesuaikan dengan tabel CBT yang sudah ada)
Schema::create('jawaban_murid', function (Blueprint $t) {
    $t->id();
    $t->foreignId('sesi_ujian_id')->constrained();
    $t->foreignId('paket_ujian_butir_id')->constrained('paket_ujian_butir');
    $t->json('jawaban')->nullable();
    $t->decimal('skor', 6, 2)->nullable();
    $t->boolean('benar')->nullable();
    $t->unsignedInteger('durasi_detik')->nullable();
    $t->timestamps();
});
```

Tabel `ai_generations` dari modul sebelumnya diperluas: kolom `tahap` bertambah nilai `indikator`, `kartu`, `telaah`, `distraktor`.

## 4. Alur Kerja Kartu Soal

```
TP final ──► [AI] Indikator soal (per TP, dengan level kognitif)
         ──► Guru setujui indikator
         ──► [AI] Draft kartu soal (stimulus, pertanyaan, opsi, kunci, rubrik)
         ──► Guru edit
         ──► [AI] Telaah otomatis (kunci ganda? pengecoh homogen? bahasa ambigu? bias?)
         ──► Penelaah (sejawat/waka) setujui
         ──► Masuk Bank Soal
         ──► Dirakit ke Paket Ujian lewat Kisi-kisi (blueprint)
         ──► CBT ──► Analisis butir ──► statistik kembali ke Bank Soal
```

### Aturan penting
- Kartu **tidak bisa** masuk Bank Soal sebelum status `disetujui`.
- Kartu yang sudah dipakai ujian **terkunci**; perubahan membuat versi baru (salin), agar nilai lama tetap sah.
- Nomor kode kartu otomatis, contoh: `MTK-F2-BIL-01-PG-0007`.

## 5. Prompt AI

### 5.1 Indikator soal (input: 1 TP)
```
Anda penyusun asesmen Kurikulum Merdeka. Dari TP berikut, rumuskan {{n}} indikator soal.
TP: {{rumusan_tp}} | Kompetensi: {{kompetensi}} | Materi esensial: {{materi}}
Fase/Kelas: {{fase}}/{{kelas}}
Aturan: tiap indikator memakai format "Disajikan [stimulus], murid dapat [kata kerja
operasional terukur] [materi]". Sebarkan level kognitif {{sebaran}}. Tetap dalam lingkup TP.
Keluaran JSON: {"indikator":[{"rumusan":"","level_kognitif":"C1..C6","bentuk_soal_disarankan":"pg|pg_kompleks|menjodohkan|isian|uraian"}]}
```

### 5.2 Kartu soal (input: 1 indikator)
```
Buat {{jumlah}} butir soal bentuk {{bentuk}} untuk indikator berikut.
Indikator: {{rumusan}} | Level: {{level}} | Fase/Kelas: {{fase}}/{{kelas}}
Konteks lokal/sekolah: {{konteks}}
Aturan: stimulus kontekstual dan bahasa sesuai usia; pokok soal jelas, tanpa petunjuk
jawaban; pengecoh homogen dan masuk akal, tiap pengecoh disertai alasan kesalahan konsep
yang diwakili; hanya SATU kunci benar (kecuali pg_kompleks); uraian wajib punya rubrik
skor bertingkat. Jangan menyalin soal dari sumber berhak cipta.
Keluaran JSON: {"butir":[{"stimulus":"","pertanyaan":"","opsi":[{"kode":"A","teks":"","benar":false,"alasan_pengecoh":""}],"kunci_jawaban":"","pedoman_penskoran":"","skor_maks":1,"estimasi_menit":2,"tingkat_kesulitan":"mudah|sedang|sulit"}]}
```

### 5.3 Telaah otomatis
```
Telaah butir soal berikut terhadap indikator. Periksa: (1) kesesuaian dengan indikator dan level,
(2) kunci benar/ganda, (3) kualitas pengecoh, (4) ambiguitas bahasa, (5) bias SARA/gender,
(6) kejelasan stimulus. Keluaran JSON: {"layak":true|false,"temuan":[{"aspek":"","masalah":"","saran":""}]}
```

Hasil telaah AI **hanya saran**; keputusan akhir tetap di penelaah manusia.

## 6. Service & Job (tambahan)

```php
// app/Services/Kurikulum/SoalGenerator.php
class SoalGenerator
{
    public function __construct(private AiClient $ai, private PromptBuilder $p) {}

    public function indikator(TujuanPembelajaran $tp, int $n = 3): void {/* panggil 5.1 → simpan IndikatorSoal asal=ai */}

    public function kartu(IndikatorSoal $ind, string $bentuk, int $jumlah, User $penulis): void
    {
        // panggil 5.2 → validasi per bentuk:
        //   pg      : tepat 1 opsi benar, 3–5 opsi
        //   uraian  : pedoman_penskoran wajib
        //   isian   : kunci_jawaban wajib
        // simpan KartuSoal status=draft, dibuat_ai=true, kode otomatis
    }

    public function telaah(KartuSoal $k): void {/* 5.3 → simpan hasil_telaah_ai */}
}
```
Job: `GenerateKartuSoalJob` (per indikator) dan `TelaahKartuJob`. Gunakan batch (`Bus::batch`) untuk membuat soal satu TP penuh sekaligus.

Validasi struktural di server (bukan percaya AI): hitung jumlah kunci benar, cek opsi duplikat, panjang opsi tidak mencolok, dan skor rubrik = `skor_maks`.

## 7. Kisi-kisi & Perakitan Paket (Blueprint)

`paket_ujian.blueprint` contoh:
```json
{"komposisi":[
  {"tp_id":12,"level":"C2","bentuk":"pg","jumlah":3},
  {"tp_id":12,"level":"C4","bentuk":"uraian","jumlah":1},
  {"tp_id":13,"level":"C3","bentuk":"pg","jumlah":4}
]}
```
- **Rakit otomatis**: ambil dari `bank_soal` yang `aktif`, sesuai TP/level/bentuk, utamakan `jumlah_dipakai` rendah dan `p_value` mendekati target.
- Jika stok kurang → tampilkan kekurangan per TP, tawarkan **"Generate soal tambahan dengan AI"**.
- Ekspor: **Kisi-kisi** (tabel TP × indikator × level × bentuk × no. soal), **Kartu soal** (satu butir per halaman, DOCX/PDF), naskah ujian cetak, dan kunci/rubrik.

## 8. Integrasi CBT

- Paket berstatus `siap` dikunci (snapshot butir) sebelum sesi dimulai.
- Acak urutan soal/opsi per murid dengan seed per sesi; simpan seed agar bisa direkonstruksi.
- Penilaian otomatis untuk pg, pg_kompleks, menjodohkan, isian pendek; **uraian** masuk antrean koreksi guru (AI boleh memberi saran skor berdasarkan rubrik, final tetap guru).
- Setelah ujian, job `AnalisisButirJob` menghitung `p_value`, `daya_beda`, efektivitas pengecoh, lalu memperbarui `bank_soal`. Butir berkualitas buruk ditandai untuk revisi.
- **Laporan ketercapaian TP per murid** = skor butir dikelompokkan per `tujuan_pembelajaran_id`; dasar rekomendasi remedial/pengayaan.

## 9. Peran & Hak Akses

| Peran | Akses |
|---|---|
| Guru | Buat indikator, kartu, paket untuk penugasannya sendiri |
| Penelaah (sejawat/waka kurikulum) | Telaah dan setujui kartu |
| Admin kurikulum | Kelola master, kode, arsip bank soal |
| Murid | Hanya mengerjakan sesi; tidak pernah menerima kunci/rubrik di payload |

Keamanan CBT: kunci jawaban tidak dikirim ke browser selama ujian; penilaian di server.

## 10. Urutan Pengembangan

1. Tabel `tujuan_pembelajaran` + finalisasi menyalin ke sana (**wajib dulu**, agar semua modul lain stabil).
2. Indikator soal + kartu soal manual (tanpa AI) + alur telaah.
3. AI: indikator, kartu, telaah.
4. Bank soal + kisi-kisi + perakitan paket.
5. Integrasi dengan CBT yang berjalan + analisis butir.
6. Laporan ketercapaian TP dan rekomendasi remedial.

## 11. Pertanyaan yang Menentukan Detail Berikutnya

1. Level kognitif yang dipakai sekolah: C1–C6 (Bloom), atau L1–L3 (level kognitif AKM)?
2. Format kartu soal: apakah sudah ada template baku sekolah/dinas? Jika ada, saya sesuaikan ekspor DOCX-nya.
3. Bentuk soal CBT yang harus didukung pertama (pg, pg kompleks, menjodohkan, isian, uraian)?
4. Tabel CBT yang sudah ada (ujian, sesi, jawaban) memakai struktur apa, supaya saya sambungkan, bukan buat ganda?


---

# BAGIAN III

## Integrasi Modul Ajar / RPM: dari ATP ke Dokumen Pembelajaran Lengkap

Bagian ini dirancang berdasarkan contoh yang Anda lampirkan (*Modul Ajar Ekonomi Fase E, 10.11 Proyek Penelitian Fenomena Ekonomi*, pendekatan UbD, model PjBL, SMA Negeri 2 Amfoang Timur). Struktur, urutan bagian, istilah, dan gaya tabelnya dipertahankan; yang diubah adalah **asal datanya**: sebagian besar isi tidak lagi diketik dari nol, melainkan diambil dari modul-modul pada Bagian I dan II.

> ### Keputusan Desain yang Sudah Dikonfirmasi
>
> 1. **Alokasi waktu mengikuti luasan materi**, bukan angka tetap. Jumlah pertemuan dan JP per pertemuan dihitung dari beban materi TP yang dicakup (bagian 3a).
> 2. **Sintaks mengikuti model pembelajaran yang dipilih.** Tahap kegiatan inti, urutan, dan jumlahnya berubah otomatis mengikuti model; mengganti model membuat kegiatan lama ditandai usang dan dibuat ulang (bagian 3b).
> 3. **Tersedia beberapa template modul/RPM**, tidak hanya satu. Struktur dokumen dikendalikan data (registri template), sehingga menambah template baru tidak mengubah alur kode (bagian 3c).
> 4. **Pengesahan dengan tanda tangan basah.** Sistem menghasilkan dokumen siap cetak; scan dokumen yang sudah ditandatangani diunggah sebagai bukti. Tidak ada tanda tangan digital (bagian 3d).

### 1. Rantai Data Lengkap

```
CP → Materi Esensial → TP (final) → ATP (urutan, JP, semester)
                                      │
                                      ├─► MODUL AJAR/RPM (1..n TP, n pertemuan)
                                      │      ├─ Pengalaman belajar per pertemuan (sintaks model)
                                      │      ├─ Asesmen: diagnostik, formatif, proyek, sumatif
                                      │      └─ Lampiran: materi, LKPD, media, remedial, pengayaan
                                      │
                                      └─► Indikator → Kartu Soal → Bank Soal ──┐
                                                                               │
        Soal sumatif, soal remedial, dan soal pengayaan pada modul ajar ◄──────┘
        Tabel analisis remedial/pengayaan ◄── nilai murid dari CBT (dibanding KKTP)
```

Prinsipnya: **modul ajar tidak mengarang tujuan atau soal sendiri.** TP berasal dari ATP, soal berasal dari bank soal yang sudah ditelaah, dan nilai remedial berasal dari hasil CBT.

### 2. Pemetaan Contoh Anda ke Sumber Data

| Bagian pada contoh | Sumber | Keterangan |
|---|---|---|
| **A. Identitas** (satuan pendidikan, tahun pelajaran, mapel, fase/kelas, topik, alokasi waktu, guru, model) | **Sistem** | Dari profil sekolah dan `penugasan_guru`. Alokasi waktu ditulis otomatis dari rencana alokasi (mis. "4 JP × 45 menit (2 pertemuan: 2 JP + 2 JP)"), lihat 3a. Model dipilih guru atau disarankan AI. |
| **B.1 Karakteristik murid & materi** (pengetahuan awal, karakteristik, tingkat kesulitan, struktur materi) | **AI** + konteks guru | Pengetahuan awal diambil dari TP sebelumnya pada ATP (contoh Anda: "TP 10.1–10.10"). |
| **B.2 Dimensi profil lulusan** | **AI**, dari daftar dimensi master | Tabel: dimensi, indikator pemilihan, alasan. |
| **C. Capaian Pembelajaran** | **Sistem** | Teks CP elemen + `sumber_regulasi` (contoh: "Keputusan Kepala BSKAP Nomor 046/H/KR/2025"). |
| **C. Tujuan Pembelajaran** | **Sistem** | Dari `tujuan_pembelajaran` yang dipilih. |
| **C. Topik per pertemuan** | **AI** | Dibagi sesuai JP dari ATP. |
| **C. Lintas disiplin, kemitraan, lingkungan, pemanfaatan digital, potensi lokal** | **AI** + profil lokal sekolah | Potensi lokal (mis. pasar Oepoli/Naikliu, koperasi) disimpan sekali di profil sekolah, dipakai ulang di semua modul. |
| **C. Praktik pedagogis** | **Sistem + AI** | Sintaks diambil dari tabel `model_pembelajaran` (bukan karangan AI). AI hanya menulis alasan pemilihan. |
| **D. Pengalaman belajar** (kegiatan awal, inti per tahap sintaks, selingan, penutup, waktu) | **AI** dengan struktur ketat | Setiap tahap: aktivitas guru, aktivitas murid, pertanyaan pemandu, produk, strategi diferensiasi, waktu. |
| **E. Asesmen** (diagnostik, formatif, produk, sumatif) | **Sistem + AI** | Rujukan ke lampiran dibuat otomatis. |
| **F. Refleksi guru dan murid** | **AI** | Sesuai model dan topik. |
| **G. Glosarium** | **AI** | Diambil dari istilah kunci pada materi ajar. |
| **H. Daftar pustaka** | **Sistem** (bukan AI) | Lihat bagian 8: AI dilarang mengarang referensi. |
| **Tanda tangan** (kepala sekolah, guru, NIP, tempat/tanggal) | **Sistem** | Blok tanda tangan dicetak dari profil sekolah dan data guru dengan ruang kosong untuk tanda tangan basah. Lihat 3d. |
| **Lampiran 1.a** Asesmen awal lisan + kunci | **AI** | Sama dengan pertanyaan pemantik di kegiatan awal. |
| **Lampiran 1.b** Rubrik sikap/pengetahuan/keterampilan skala 1–4 + lembar penilaian | **AI** (rubrik) + **sistem** (lembar nilai) | Lembar penilaian berisi daftar murid otomatis dari rombel, bukan titik-titik kosong. |
| **Lampiran 1.c** Soal sumatif (PG, PGK, uraian) + kunci + pembahasan + kisi-kisi | **Bank Soal** | Dirakit dari `bank_soal`; kisi-kisi dibuat otomatis (TP × bentuk × level Bloom). |
| **Lampiran 2** Materi ajar | **AI** | Per TP, disusun dari materi esensial. |
| **Lampiran 3** LKPD (per pertemuan) | **AI** | Mengikuti tahap sintaks dan produk tiap tahap. |
| **Lampiran 4** Remedial dan pengayaan (KKTP, tabel analisis, soal) | **Bank Soal + CBT** | Soal remedial = butir mudah (C1–C2); soal pengayaan = HOTS (C4–C6); tabel analisis diisi dari nilai CBT. |
| **Lampiran 5** Media pembelajaran | **AI** | Tabel: jenis, nama, fungsi, tahap kegiatan. |

### 3. Skema Database Tambahan

```php
// Profil sekolah (diisi sekali oleh admin)
Schema::create('sekolah_profil', function (Blueprint $t) {
    $t->id();
    $t->string('nama');                       // SMA NEGERI 2 AMFOANG TIMUR
    $t->string('jenjang', 5);                 // SD|SMP|SMA|SMK (menentukan menit per JP bawaan)
    $t->string('kepala_sekolah');
    $t->string('nip_kepala_sekolah', 30)->nullable();
    $t->string('kota_tanda_tangan');          // Nunuanah
    $t->longText('potensi_lokal')->nullable();      // pasar, koperasi, budaya, lingkungan
    $t->longText('lingkungan_belajar')->nullable(); // fisik, virtual, budaya
    $t->json('sarana_digital')->nullable();
    $t->unsignedTinyInteger('menit_per_jp')->default(45);   // SD 35, SMP 40, SMA 45
    $t->unsignedTinyInteger('maks_jp_per_pertemuan')->default(5);   // blok jadwal di sekolah: 2, 3, 4, sampai 5 JP
    $t->timestamps();
});
// users/guru: tambah kolom nip, gelar, jabatan_fungsional (jika belum ada)
// mata_pelajaran: tambah kolom kktp tinyint default 75 (satu nilai per mapel, diatur admin)
// penugasan_guru: tambah kolom blok_jadwal json, mis. [2,3] (dua sesi mingguan: 2 JP dan 3 JP) atau [4] atau [5]

// Pustaka model pembelajaran: sintaks baku, bukan karangan AI
Schema::create('model_pembelajaran', function (Blueprint $t) {
    $t->id();
    $t->string('kode')->unique();             // pjbl|pbl|discovery|inquiry|kooperatif|...
    $t->string('nama');                       // Project Based Learning (PjBL)
    $t->json('sintaks');                      // lihat bentuk di bagian 3b
    $t->text('cocok_untuk')->nullable();      // panduan pemilihan (dipakai rekomendasi)
    $t->string('sumber_sintaks')->nullable(); // rujukan versi sintaks yang dipakai sekolah
    $t->boolean('diverifikasi')->default(false);
    $t->timestamps();
});

// Registri template modul/RPM (struktur dokumen berbasis data)
Schema::create('modul_template', function (Blueprint $t) {
    $t->id();
    $t->string('kode')->unique();             // pm-ubd | rpm-ringkas | ma-klasik
    $t->string('nama');
    $t->text('deskripsi')->nullable();
    $t->json('struktur');                     // daftar bagian berurutan (bagian 3c)
    $t->string('kerangka_profil')->default('profil_lulusan'); // profil_lulusan|p5
    $t->string('docx_template_path')->nullable();             // file contoh sebagai basis gaya
    $t->string('exporter')->default('generic');
    $t->boolean('aktif')->default(true);
    $t->timestamps();
});

// Referensi terverifikasi untuk daftar pustaka
Schema::create('referensi', function (Blueprint $t) {
    $t->id();
    $t->foreignId('mata_pelajaran_id')->nullable()->constrained('mata_pelajaran');
    $t->string('jenis');                      // regulasi|buku|panduan|data
    $t->text('sitasi');                       // sudah dalam format penulisan
    $t->boolean('diverifikasi')->default(false);
    $t->timestamps();
});

// Dimensi profil (master; satu set per kerangka)
Schema::create('dimensi_profil', function (Blueprint $t) {
    $t->id();
    $t->string('kerangka')->default('profil_lulusan');  // profil_lulusan|p5
    $t->string('nama');                       // Kreativitas, Kemandirian, Kolaborasi, Komunikasi, ...
    $t->text('deskripsi')->nullable();
});

// Modul ajar (header). Tidak ada lagi kolom jumlah_pertemuan / jp_per_pertemuan yang tetap.
Schema::create('modul_ajar', function (Blueprint $t) {
    $t->id();
    $t->foreignId('penugasan_guru_id')->constrained('penugasan_guru');
    $t->foreignId('model_pembelajaran_id')->constrained('model_pembelajaran');
    $t->foreignId('modul_template_id')->constrained('modul_template');
    $t->string('judul');                      // "Proyek Keterampilan Proses - Penelitian Fenomena Ekonomi"
    $t->string('kode_topik', 30)->nullable(); // 10.11
    $t->unsignedTinyInteger('menit_per_jp');  // disalin dari profil saat dibuat
    $t->unsignedTinyInteger('kktp')->default(75);   // disalin dari mata_pelajaran.kktp saat modul dibuat
    $t->decimal('total_jp', 5, 1)->default(0);        // hasil hitung dari rencana alokasi
    $t->foreignId('paket_ujian_id')->nullable()->constrained('paket_ujian'); // sumatif
    $t->text('konteks_tambahan')->nullable();
    $t->json('bagian')->nullable();           // isi bagian bebas (identifikasi, desain, refleksi, glosarium, ...)
    $t->unsignedSmallInteger('versi')->default(1);
    $t->string('kode_dokumen')->nullable()->unique();  // dipakai pada cetakan & pengesahan
    $t->string('status')->default('draft');
    // draft|generating|review|final|dicetak|disahkan|direvisi|failed
    $t->timestamp('finalized_at')->nullable();
    $t->timestamps();
});

// TP yang dicakup. jp_atp = salinan alokasi dari ATP saat modul dibuat.
Schema::create('modul_ajar_tp', function (Blueprint $t) {
    $t->id();
    $t->foreignId('modul_ajar_id')->constrained('modul_ajar')->cascadeOnDelete();
    $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran');
    $t->unsignedSmallInteger('urutan');
    $t->unsignedSmallInteger('jp_atp')->nullable();
    $t->unsignedSmallInteger('jp_usulan')->nullable();   // diisi bila luasan materi menuntut JP berbeda
    $t->text('alasan_penyesuaian')->nullable();
    $t->unique(['modul_ajar_id', 'tujuan_pembelajaran_id']);
});

// Unit materi: dasar penghitungan alokasi waktu (bagian 3a)
Schema::create('modul_ajar_unit_materi', function (Blueprint $t) {
    $t->id();
    $t->foreignId('modul_ajar_id')->constrained()->cascadeOnDelete();
    $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajaran');
    $t->unsignedSmallInteger('urutan');
    $t->text('uraian');
    $t->string('jenis');                      // konsep|keterampilan|praktik|proyek
    $t->unsignedTinyInteger('kompleksitas');  // 1..5
    $t->decimal('estimasi_jp_ai', 4, 1)->nullable();   // usulan AI sebelum dinormalisasi
    $t->unsignedSmallInteger('jp')->nullable();        // hasil akhir (bilangan bulat)
    $t->boolean('dikunci_guru')->default(false);       // tidak diubah saat hitung ulang
    $t->timestamps();
});

// Pertemuan: JP tiap pertemuan boleh berbeda
Schema::create('modul_ajar_pertemuan', function (Blueprint $t) {
    $t->id();
    $t->foreignId('modul_ajar_id')->constrained()->cascadeOnDelete();
    $t->unsignedSmallInteger('nomor');
    $t->string('judul');                      // "Merancang Proyek Penelitian Fenomena Ekonomi"
    $t->unsignedSmallInteger('jp');
    $t->text('catatan_antar_pertemuan')->nullable();   // mis. penelitian lapangan di luar jam pelajaran
    $t->unsignedSmallInteger('estimasi_menit_mandiri')->nullable(); // di luar tatap muka, tidak dihitung JP
    $t->timestamps();
});

Schema::create('modul_ajar_pertemuan_unit', function (Blueprint $t) {
    $t->foreignId('pertemuan_id')->constrained('modul_ajar_pertemuan')->cascadeOnDelete();
    $t->foreignId('unit_materi_id')->constrained('modul_ajar_unit_materi')->cascadeOnDelete();
    $t->primary(['pertemuan_id', 'unit_materi_id']);
});

// Langkah kegiatan (1 baris = 1 baris tabel pada bagian pengalaman belajar)
Schema::create('modul_ajar_kegiatan', function (Blueprint $t) {
    $t->id();
    $t->foreignId('pertemuan_id')->constrained('modul_ajar_pertemuan')->cascadeOnDelete();
    $t->unsignedSmallInteger('urutan');
    $t->string('jenis');                      // awal|inti|selingan|penutup
    $t->string('tahap')->nullable();          // nama tahap sintaks, wajib cocok dengan model terpilih
    $t->string('pengalaman')->nullable();     // memahami|mengaplikasi|merefleksi (template RPM)
    $t->unsignedSmallInteger('menit');        // ditetapkan server, bukan AI
    $t->json('isi');                          // skema pada bagian 5
    $t->boolean('disetujui')->default(false);
    $t->boolean('usang')->default(false);     // true bila model diganti setelah kegiatan dibuat
    $t->timestamps();
});

// Lampiran berbentuk blok (materi, LKPD, rubrik, media, ...)
Schema::create('modul_ajar_lampiran', function (Blueprint $t) {
    $t->id();
    $t->foreignId('modul_ajar_id')->constrained()->cascadeOnDelete();
    $t->string('jenis');                      // diagnostik|rubrik|materi|lkpd|media|remedial|pengayaan
    $t->string('judul');
    $t->longText('isi');                      // JSON terstruktur
    $t->boolean('disetujui')->default(false);
    $t->timestamps();
});

// Pengesahan tanda tangan basah (dipakai juga untuk dokumen ATP bila diperlukan)
Schema::create('pengesahan', function (Blueprint $t) {
    $t->id();
    $t->morphs('dokumen');                    // modul_ajar | analisis_cp
    $t->unsignedSmallInteger('versi');
    $t->string('kode_dokumen');
    $t->string('hash_isi', 64);               // sha256 snapshot isi saat dicetak
    $t->string('status')->default('menunggu_ttd'); // menunggu_ttd|disahkan|dibatalkan
    $t->timestamp('dicetak_at')->nullable();
    $t->foreignId('dicetak_oleh')->nullable()->constrained('users');
    $t->string('file_scan_path')->nullable();      // scan dokumen bertanda tangan (PDF/JPG)
    $t->date('tanggal_pengesahan')->nullable();    // tanggal pada dokumen fisik
    $t->string('nama_pengesah')->nullable();
    $t->string('jabatan_pengesah')->nullable();
    $t->foreignId('diunggah_oleh')->nullable()->constrained('users');
    $t->timestamp('diunggah_at')->nullable();
    $t->text('catatan')->nullable();
    $t->timestamps();
});
```

`ai_generations` diperluas: `tahap` bertambah `unit_materi`, `rekomendasi_model`, `identifikasi`, `desain`, `pengalaman`, `asesmen`, `materi`, `lkpd`, `media`, `refleksi`, dengan kolom `modul_ajar_id` (nullable).

### 3a. Alokasi Waktu Mengikuti Luasan Materi

**Prinsip.** ATP memberi JP per TP sebagai acuan. Modul ajar menentukan bagaimana JP itu dibagi ke pertemuan berdasarkan **beban materi sebenarnya**, bukan angka pertemuan yang ditetapkan di awal. Jika beban materi tidak cocok dengan JP ATP, selisihnya ditampilkan dan guru memilih tindakan; tidak ada perubahan diam-diam.

**Langkah penghitungan** (`AlokasiWaktuService`):

1. **Total acuan** = jumlah `jp_atp` dari semua TP yang dipilih.
2. **Pecah materi jadi unit.** AI (prompt 6.0) menguraikan tiap TP menjadi unit materi dengan jenis (konsep, keterampilan, praktik, proyek), kompleksitas 1–5, dan usulan JP beserta alasannya. Pengetahuan awal (TP prasyarat pada ATP) ikut dipertimbangkan.
3. **Hitung bobot di server**, bukan oleh AI:

   ```php
   // bobot = kompleksitas × faktor jenis
   $faktor = ['konsep' => 1.0, 'keterampilan' => 1.2, 'praktik' => 1.3, 'proyek' => 1.5]; // dapat diatur admin
   $bobot  = $unit->kompleksitas * $faktor[$unit->jenis];
   // JP unit = total_jp * bobot / jumlah_bobot, dibulatkan metode largest remainder, minimal 1 JP
   ```
4. **Bandingkan dengan usulan AI.** Jika jumlah `estimasi_jp_ai` berbeda dari total acuan, sistem menampilkan selisih dan menawarkan tiga pilihan:
   - **Normalisasi ke ATP**: JP dibagi ulang sesuai bobot (bawaan).
   - **Ajukan penyesuaian ATP**: isi `jp_usulan` dan alasan. Ini hanya usulan, ATP final tidak berubah sampai guru memperbaruinya lewat alur Bagian I (menghasilkan versi TP baru).
   - **Pindah ke penugasan mandiri terstruktur**: sebagian beban ditandai kegiatan di luar tatap muka (seperti penelitian lapangan pada contoh Anda), dicatat sebagai `estimasi_menit_mandiri`, tidak menambah JP.
5. **Kemas ke pertemuan mengikuti blok jadwal guru.** Kapasitas tiap pertemuan diambil dari `penugasan_guru.blok_jadwal` secara berputar (mis. `[2,3]` memberi pertemuan 2 JP, 3 JP, 2 JP, 3 JP, dan seterusnya; `[4]` atau `[5]` berarti satu blok panjang per minggu). Unit materi diisikan berurutan sampai kapasitas pertemuan terpenuhi:
   - Satu unit hanya boleh dipecah ke dua pertemuan bila jenisnya proyek atau praktik.
   - Pertemuan terakhir boleh terisi sebagian; sisa JP-nya ditandai untuk asesmen sumatif, remedial, atau pengayaan, bukan dibiarkan kosong.
   - Jika JP unit dan kapasitas blok sangat tidak cocok (mis. unit 1 JP pada blok 5 JP), sistem memberi saran menggabungkan unit atau memindahkan sebagian ke penugasan mandiri.
   - Hasilnya, JP antarpertemuan **memang berbeda** sesuai jadwal nyata (2, 3, 4, atau 5 JP).
6. **Menit per pertemuan** = JP × `menit_per_jp`. Anggaran menit tiap kegiatan ditetapkan server (lihat 3b), lalu diberikan kepada AI sebagai batasan.
7. **Peringatan**: pertemuan di atas `maks_jp_per_pertemuan` (5 JP), unit tanpa JP, total tidak sama dengan acuan, pertemuan tanpa kegiatan inti, atau blok jadwal guru belum diisi.

Identitas modul menuliskan hasilnya: contoh, "4 JP × 45 menit (2 pertemuan: 2 JP + 2 JP)". Setiap perubahan guru pada unit atau pertemuan memicu hitung ulang, kecuali baris yang `dikunci_guru`.

### 3b. Sintaks Mengikuti Model Pembelajaran yang Dipilih

Sintaks tidak ditulis oleh AI; ia dibaca dari `model_pembelajaran.sintaks` pada model yang dipilih guru. **Sintaks model tidak diganti oleh Pembelajaran Mendalam**: ia **dibungkus** oleh tiga pengalaman belajar (memahami, mengaplikasi, merefleksi), dengan prinsip berkesadaran (*mindful*), bermakna (*meaningful*), dan menggembirakan (*joyful*). Karena itu tiap tahap menyimpan label pengalamannya:

```json
[
  {"urutan":1,"nama":"Pertanyaan mendasar (Start with the Essential Question)","pengalaman":["memahami"],"bobot_waktu":15},
  {"urutan":6,"nama":"Evaluasi pengalaman belajar (Evaluate the Experience)","pengalaman":["merefleksi"],"bobot_waktu":15}
]
```

`pengalaman` berupa daftar (satu tahap boleh membawa lebih dari satu label); `bobot_waktu` menentukan pembagian menit antar tahap. Tahap yang menandai `"tambah_refleksi": true` otomatis mendapat sub-kegiatan refleksi (lihat aturan di bawah).

**Pustaka sintaks sekolah** (diisi apa adanya sesuai rujukan sekolah Anda, `diverifikasi = true`):

| Model | Rujukan (`sumber_sintaks`) | Tahap dan pengalaman belajar |
|---|---|---|
| **Problem-Based Learning (PBL)** | Arends (2012), 5 langkah | 1. Orientasi siswa pada masalah (**Memahami**); 2. Mengorganisasi siswa untuk belajar (**Memahami**); 3. Membimbing penyelidikan individual maupun kelompok (**Mengaplikasi**); 4. Mengembangkan dan menyajikan hasil karya (**Mengaplikasi**); 5. Menganalisis dan mengevaluasi proses pemecahan masalah (**Merefleksi**) |
| **Project-Based Learning (PjBL)** | The George Lucas Educational Foundation / Kemendikbud, 6 langkah | 1. Pertanyaan mendasar / *Start with the Essential Question* (**Memahami**); 2. Mendesain perencanaan proyek / *Design a Plan for the Project* (**Memahami**); 3. Menyusun jadwal / *Create a Schedule* (**Memahami**); 4. Memonitor keaktifan dan perkembangan proyek (**Mengaplikasi**); 5. Menguji hasil / *Assess the Outcome* (**Mengaplikasi**); 6. Evaluasi pengalaman belajar / *Evaluate the Experience* (**Merefleksi**) |
| **Discovery Learning (DL)** | Syah (2004) / Kemendikbud, 6 tahap | 1. Pemberian rangsangan / *Stimulation* (**Memahami**); 2. Pernyataan/identifikasi masalah / *Problem Statement* (**Memahami**); 3. Pengumpulan data / *Data Collection* (**Mengaplikasi**); 4. Pengolahan data / *Data Processing* (**Mengaplikasi**); 5. Pembuktian / *Verification* (**Mengaplikasi**); 6. Menarik simpulan/generalisasi / *Generalization* (**Mengaplikasi**, `tambah_refleksi = true`) |
| **Inquiry Learning (IL)**, inkuiri terbimbing | Sintaks inkuiri terbimbing, 6 langkah | 1. Orientasi (**Memahami**); 2. Merumuskan masalah (**Memahami**); 3. Merumuskan hipotesis (**Memahami**); 4. Mengumpulkan data (**Mengaplikasi**); 5. Menguji hipotesis (**Mengaplikasi**); 6. Merumuskan kesimpulan (**Mengaplikasi dan Merefleksi**) |

> Nama tahap pada contoh dokumen Anda (mis. "Penentuan Pertanyaan Mendasar", "Evaluasi Pengalaman") sedikit berbeda dari pustaka sekolah di atas. Sistem memakai nama pada pustaka; admin dapat menyimpan nama lama sebagai alias agar modul lama tetap terbaca.

Admin dapat menambah model lain (kooperatif, pembelajaran langsung, dan seterusnya) dengan rujukan dan sintaks versi sekolah.

**Aturan pembentukan kegiatan** (`SintaksPlanner`):

1. Tahap model dibagi ke pertemuan **berurutan**, sebanding dengan kapasitas JP pertemuan dan `bobot_waktu`. Contoh PjBL 2 pertemuan: pertemuan 1 memuat tahap 1 sampai 3 (memahami), pertemuan 2 memuat tahap 4 sampai 6 (mengaplikasi lalu merefleksi). Pada pertemuan 3 JP sampai 5 JP, tahap dengan bobot besar mendapat porsi menit lebih besar.
2. Tiap pertemuan tersusun: kegiatan awal (± 10 persen waktu, minimal 10 menit, dibulatkan 5 menit), tahap-tahap inti, **selingan**, dan penutup. Jumlah selingan = pembulatan ke atas dari JP / 2 (2 JP → 1; 3 sampai 4 JP → 2; 5 JP → 3), masing-masing 5 menit, ditempatkan di antara tahap inti. **Menit tiap baris dihitung server** dan jumlahnya selalu sama dengan JP × menit per JP.
3. **Pembungkus pengalaman belajar**: setiap baris inti membawa label pengalaman dari tahapnya. Seluruh modul wajib memuat ketiga pengalaman (memahami, mengaplikasi, merefleksi). Penutup **setiap** pertemuan memuat refleksi singkat berkesadaran, sehingga pertemuan yang hanya berisi tahap memahami pun tetap berakhir dengan refleksi.
4. **Tahap `tambah_refleksi`** (mis. Generalisasi pada Discovery Learning, dan langkah 6 pada Inkuiri): server menyisihkan 5 sampai 10 menit pada tahap itu untuk aktivitas refleksi (apa yang dipahami, bagaimana cara menemukannya, apa yang akan dipakai), dan AI wajib mengisinya.
5. **Tag prinsip**: tiap kegiatan diberi tag `mindful`, `meaningful`, `joyful` (boleh lebih dari satu). Validasi memeriksa bahwa gabungan tag per pertemuan memuat ketiganya (mindful: jeda/napas/refleksi diri; meaningful: konteks lokal dan keterkaitan kehidupan; joyful: ice breaking, permainan, apresiasi).
6. Satu tahap tidak dipecah antarpertemuan kecuali ditandai "lanjutan".
7. **Mengganti model**: sintaks baru dihitung ulang, seluruh kegiatan pada pertemuan terkait ditandai `usang`, dan guru diminta membuat ulang (isi lama disimpan di riwayat; bagian yang pernah disunting guru tidak dihapus tanpa konfirmasi).
8. **Rekomendasi model** (bukan keputusan): aturan awal berbasis jenis kompetensi pada TP, lalu AI menjelaskan alasannya.

| Ciri TP/materi | Model yang disarankan |
|---|---|
| Menghasilkan produk atau proyek, kerja jangka panjang | PjBL |
| Menyelesaikan masalah kontekstual, analisis kasus | PBL |
| Menemukan konsep atau pola dari data/pengamatan | Discovery Learning (penemuan) atau Inquiry Learning (ada hipotesis yang diuji) |
| Berbagi peran, saling mengajar, keterampilan sosial | Kooperatif |
| Konsep dasar yang perlu dibangun terstruktur | Pembelajaran langsung / ekspositori terbimbing |

### 3c. Registri Template Modul/RPM

Struktur dokumen disimpan sebagai data. Mesin pembuat modul membaca daftar bagian pada `modul_template.struktur`, menjalankan prompt/layanan yang sesuai untuk tiap bagian, lalu mesin ekspor menyusun DOCX. Menambah template baru cukup menambah satu baris data (dan, bila perlu, satu file DOCX basis gaya).

```json
{"kode":"pm-ubd","bagian":[
  {"kunci":"identitas",     "judul":"A. IDENTITAS MODUL AJAR",  "sumber":"sistem"},
  {"kunci":"identifikasi",  "judul":"B. IDENTIFIKASI",           "sumber":"ai",        "prompt":"identifikasi"},
  {"kunci":"desain",        "judul":"C. DESAIN PEMBELAJARAN",    "sumber":"sistem+ai", "prompt":"desain"},
  {"kunci":"pengalaman",    "judul":"D. PENGALAMAN BELAJAR",     "sumber":"ai",        "prompt":"pengalaman", "layout":"tabel_aktivitas_guru_murid"},
  {"kunci":"asesmen",       "judul":"E. ASESMEN PEMBELAJARAN",   "sumber":"sistem"},
  {"kunci":"refleksi",      "judul":"F. REFLEKSI GURU DAN PESERTA DIDIK", "sumber":"ai", "prompt":"refleksi"},
  {"kunci":"lamp_soal",     "judul":"Lampiran 1.c Soal Sumatif", "sumber":"bank_soal"}
]}
```

**Tiga template awal**

| Kode | Nama | Cocok untuk | Struktur |
|---|---|---|---|
| `pm-ubd` | **Modul Ajar Pembelajaran Mendalam (UbD)** | Rangkaian topik/proyek yang utuh, dokumen lengkap | Persis contoh Anda: A Identitas; B Identifikasi (karakteristik murid/materi, dimensi profil); C Desain (CP, lintas disiplin, TP, topik, praktik pedagogis, kemitraan, lingkungan, digital, potensi lokal); D Pengalaman belajar (aktivitas guru, aktivitas murid, pertanyaan pemandu, produk, diferensiasi); E Asesmen; F Refleksi; G Glosarium; H Pustaka; tanda tangan; Lampiran 1–5 |
| `rpm-ringkas` | **RPM Ringkas (Rencana Pembelajaran Mendalam)** | Perencanaan per pertemuan/topik pendek, dokumen 2–4 halaman | Identitas; Identifikasi (murid, materi, dimensi) ringkas; Desain (CP, TP, praktik pedagogis, kemitraan, lingkungan, digital); **Pengalaman belajar berlabel Memahami, Mengaplikasi, Merefleksi** dalam tabel Tahap/Kegiatan/Waktu satu kolom kegiatan (tanpa pemisahan aktivitas guru/murid); Asesmen awal, proses, akhir (ringkas); Refleksi; tanda tangan. LKPD dan kisi-kisi bersifat opsional |
| `ma-klasik` | **Modul Ajar Kurikulum Merdeka (komponen klasik)** | Sekolah yang masih meminta format modul ajar 2022 | Informasi umum (identitas, kompetensi awal, profil pelajar Pancasila, sarana prasarana, target peserta didik, model pembelajaran); Komponen inti (tujuan, pemahaman bermakna, pertanyaan pemantik, persiapan, kegiatan pendahuluan/inti/penutup, asesmen, pengayaan dan remedial, refleksi); Lampiran (LKPD, bahan bacaan, glosarium, daftar pustaka). Memakai set `dimensi_profil` dengan `kerangka = p5` |

**Dasar kerangka Pembelajaran Mendalam**: empat komponen kerangka (dimensi profil lulusan, prinsip pembelajaran, pengalaman belajar, kerangka pembelajaran), tiga prinsip (berkesadaran, bermakna, menggembirakan), tiga pengalaman belajar (memahami, mengaplikasi, merefleksi), dan empat unsur kerangka (praktik pedagogis, lingkungan pembelajaran, kemitraan pembelajaran, pemanfaatan digital). Delapan dimensi profil lulusan: keimanan dan ketakwaan kepada Tuhan YME, kewargaan, penalaran kritis, kreativitas, kolaborasi, kemandirian, kesehatan, komunikasi.

> **Catatan keterbatasan:** panduan resmi Pembelajaran Mendalam di situs kurikulum Kemendikdasmen yang Anda tautkan tidak dapat dibuka dari sesi ini, jadi urutan bagian resminya belum saya periksa langsung; pembungkusan sintaks ke tiga pengalaman belajar mengikuti penjelasan Anda. `pm-ubd` mengikuti contoh Anda, sedangkan `rpm-ringkas` disusun dari komponen kerangka di atas. Bila dinas, yayasan, atau MGMP punya template RPM resmi, unggah contohnya agar saya samakan susunan bagian dan istilahnya sebelum dipakai massal.

Template berikutnya yang mudah ditambahkan: modul kokurikuler/proyek lintas mapel dan RPM untuk kelas rangkap.

### 3d. Pengesahan dengan Tanda Tangan Basah

Tidak ada tanda tangan atau persetujuan digital pada dokumen. Sistem hanya mengatur siklus **cetak → tanda tangan di kertas → unggah scan sebagai arsip**.

```
draft → review → final ──► dicetak (menunggu_ttd) ──► disahkan (scan terunggah)
                    ▲                                        │
                    └────────── direvisi (versi baru) ◄──────┘
```

1. **Finalisasi** mengunci isi, memberi `kode_dokumen` (mis. `MA/EKO/X/2026/0011-v1`), dan menghitung `hash_isi`.
2. **Cetak**: sistem menghasilkan PDF/DOCX siap cetak dengan blok "Mengetahui, Kepala Sekolah" dan "Guru Mata Pelajaran" (nama, NIP, kota, tanggal, ruang kosong untuk tanda tangan). Kode dokumen dan nomor versi tercetak di footer (opsional QR untuk mencocokkan dengan sistem; bukan pengganti tanda tangan). Versi sebelum final dicetak dengan watermark "DRAFT, belum disahkan".
3. Guru dan kepala sekolah menandatangani **di atas kertas**.
4. **Unggah scan** (PDF/JPG, batas ukuran dan jenis file divalidasi) oleh guru atau petugas tata usaha, dengan mengisi tanggal pengesahan dan nama pengesah. Status menjadi `disahkan`.
5. **Setelah dicetak, isi terkunci.** Perubahan apa pun membuat versi baru (`versi + 1`) yang harus dicetak dan ditandatangani lagi. Versi lama yang sudah disahkan tetap tersimpan sebagai arsip.
6. **Rekap**: kepala sekolah/waka melihat daftar per guru: belum final, belum dicetak, menunggu tanda tangan, sudah disahkan. Pengingat otomatis untuk dokumen yang menunggu tanda tangan terlalu lama.
7. Pengaturan opsional (bawaan: mati): paket ujian sumatif baru bisa dijadwalkan di CBT bila modul berstatus `dicetak` atau `disahkan`.

Mekanisme yang sama bisa dipakai untuk dokumen Analisis CP/ATP (Bagian I) lewat kolom `dokumen` polimorfik.

### 4. Alur Pembuatan oleh Guru

1. **Pilih TP dari ATP** (satu atau beberapa TP berurutan). Sistem menjumlahkan JP acuan dari ATP.
2. **Pilih template** (`pm-ubd`, `rpm-ringkas`, `ma-klasik`, dan seterusnya).
3. **Pilih model pembelajaran.** Sistem memberi rekomendasi berikut alasannya; guru yang memutuskan. Sintaks otomatis mengikuti pilihan.
4. **Rencana alokasi waktu** (3a): AI mengusulkan unit materi, server menghitung JP, guru menyesuaikan. Selisih terhadap ATP ditampilkan dengan pilihan normalisasi, usulan penyesuaian ATP, atau penugasan mandiri.
5. **Generate dengan AI** per bagian sesuai template. Menit tiap kegiatan sudah ditetapkan sistem.
6. **Review per bagian**: edit, buat ulang, setujui.
7. **Rakit asesmen sumatif** dari bank soal. Jika stok kurang, generate soal tambahan lewat alur Bagian II (indikator, kartu, telaah, persetujuan).
8. **Validasi konsistensi**, lalu **finalisasi** (versi terkunci).
9. **Cetak, tanda tangan basah, unggah scan** (3d). Status menjadi `disahkan`.
10. **Setelah CBT sumatif selesai**, tabel remedial dan pengayaan terisi otomatis dari nilai murid.

### 5. Skema JSON Pengalaman Belajar (Bagian D)

Setiap baris `modul_ajar_kegiatan.isi` mengikuti pola persis seperti contoh Anda:

```json
// jenis = awal
{
  "butir": [
    "Salam pembuka dan doa bersama dipimpin oleh salah satu murid.",
    "Ice breaking \"Fenomena di Sekitar Kita\": ...",
    "Guru menyampaikan tujuan proyek pembelajaran."
  ],
  "pertanyaan_pemantik": "Fenomena ekonomi apa yang sedang terjadi di sekitar kalian ...?"
}

// jenis = inti
{
  "aktivitas_guru":  ["...", "..."],
  "aktivitas_murid": ["...", "..."],
  "pertanyaan_pemandu": "...",
  "produk": "...",
  "strategi_diferensiasi": "...",
  "aktivitas_refleksi": "...",          // wajib bila tahap bertanda tambah_refleksi
  "prinsip": ["mindful","meaningful","joyful"]   // tag prinsip yang tampak pada kegiatan ini
}

// jenis = selingan
{ "nama": "Ice Breaking \"Wawancara Kilat\"", "deskripsi": "..." }

// jenis = penutup
{ "butir": ["...", "..."] }
```

Aturan validasi di server (bukan percaya AI):

- `tahap` pada baris inti **harus sama** dengan sintaks `model_pembelajaran` dan berurutan (contoh Anda: 6 tahap PjBL, dari Penentuan Pertanyaan Mendasar sampai Evaluasi Pengalaman).
- **Jumlah menit semua baris satu pertemuan = JP × menit per JP** (contoh: 2 JP × 45 = 90 menit; 10 + 15 + 25 + 5 + 25 + 10 = 90). Jika meleset, sistem menampilkan selisih dan menyesuaikan otomatis atau meminta guru memperbaiki.
- Setiap baris inti wajib punya aktivitas guru, aktivitas murid, pertanyaan pemandu, produk, dan strategi diferensiasi.
- Ada kegiatan awal dan penutup di setiap pertemuan; penutup selalu memuat refleksi singkat.
- Jumlah selingan sesuai JP pertemuan (aturan 3b nomor 2), dan tiap kegiatan membawa `prinsip` (daftar tag `mindful|meaningful|joyful`); gabungan tag per pertemuan harus lengkap tiga-tiganya.
- Setiap baris inti membawa label `pengalaman` sesuai tahap sintaks; seluruh modul memuat memahami, mengaplikasi, dan merefleksi.
- Tahap bertanda `tambah_refleksi` wajib memuat aktivitas refleksi.
- Produk pada tahap inti harus terhubung ke kolom LKPD (lihat prompt LKPD).

### 6. Prompt AI

Semua prompt memakai pola yang sama dengan Bagian I dan II: konteks dari database, keluaran JSON, divalidasi, dicatat di `ai_generations`.

#### 6.0 Unit materi dan usulan alokasi (sebelum penyusunan kegiatan)
```
Uraikan materi TP berikut menjadi unit materi yang dapat diajarkan berurutan.
Mapel: {{mapel}} | Fase/Kelas: {{fase}}/{{kelas}} | Topik: {{judul}} | Menit per JP: {{menit_per_jp}}
TP (dengan JP acuan ATP): {{daftar_tp_jp}}
TP prasyarat yang sudah dipelajari: {{tp_sebelumnya}}
Keluaran JSON:
{"unit":[{"tp_id":0,"uraian":"","jenis":"konsep|keterampilan|praktik|proyek",
          "kompleksitas":1,"estimasi_jp":0.0,"alasan":""}],
 "perlu_penugasan_mandiri":false,"estimasi_menit_mandiri":0}
Pertimbangkan: pengetahuan awal murid, tingkat abstraksi, perlunya praktik/proyek, dan
keterampilan proses. Jangan menyesuaikan angka agar sama dengan JP acuan; nilai jujur menurut
beban materi. Penyesuaian dilakukan sistem.
```

#### 6.0b Rekomendasi model pembelajaran
```
Dari TP dan unit materi berikut, pilih satu model dari daftar (kode) dan jelaskan alasannya
dalam 2–3 kalimat, plus satu model alternatif. Daftar model dan "cocok_untuk": {{model_list}}.
Keluaran JSON: {"utama":{"kode":"","alasan":""},"alternatif":{"kode":"","alasan":""}}
```

#### 6.1 Identifikasi (B.1, B.2)
```
Anda perancang pembelajaran Kurikulum Merdeka. Susun identifikasi untuk modul ajar.
Mapel: {{mapel}} | Fase/Kelas: {{fase}}/{{kelas}} | Topik: {{judul}}
TP yang dicakup: {{daftar_tp}}
TP prasyarat dari ATP (sudah dipelajari): {{tp_sebelumnya}}
Konteks sekolah dan murid: {{konteks}} | Potensi lokal: {{potensi_lokal}}
Dimensi tersedia: {{dimensi}}
Keluaran JSON:
{"karakteristik":{"pengetahuan_awal":"","karakteristik_murid":"","tingkat_kesulitan":"","struktur_materi":""},
 "dimensi":[{"dimensi":"","indikator_pemilihan":"","alasan":""}]}
Aturan: pengetahuan awal harus merujuk TP prasyarat nyata di atas; pilih 3–5 dimensi yang
benar-benar tampak pada aktivitas; jangan mengarang data statistik murid.
```

#### 6.2 Desain pembelajaran (C)
```
Susun bagian desain pembelajaran. Model: {{model}} dengan sintaks {{sintaks}}.
Rencana pertemuan dari sistem: {{rencana_pertemuan}} (JP tiap pertemuan bisa berbeda; jangan mengubahnya). Potensi lokal: {{potensi_lokal}}.
Keluaran JSON: {"topik_per_pertemuan":[{"nomor":1,"judul":"","catatan_antar_pertemuan":""}],
 "lintas_disiplin":[{"mapel":"","keterkaitan":""}],
 "alasan_pemilihan_model":"",
 "kemitraan":[{"mitra":"","peran":""}],
 "lingkungan":{"fisik":"","virtual":"","budaya":""},
 "pemanfaatan_digital":[""],
 "integrasi_potensi_lokal":{"fenomena_contoh":[""],"potensi_sosial":"","potensi_kelembagaan":"","konteks_nasional":""}}
Aturan: seluruh contoh lokal harus bersumber dari data potensi lokal sekolah; jangan menambah
lokasi, lembaga, atau angka yang tidak ada di data.
```

#### 6.3 Pengalaman belajar (D), satu panggilan per pertemuan
```
Tulis kegiatan pembelajaran Pertemuan {{nomor}}: {{judul}} ({{jp}} JP = {{menit_total}} menit).
Prinsip: Mindful, Meaningful, Joyful. Model {{model}}; tahap yang HARUS dipakai berurutan: {{tahap_pertemuan_ini}}.
TP: {{tp}} | Materi esensial: {{materi}} | Konteks lokal: {{potensi_lokal}}
Keluaran JSON: {"kegiatan":[{"jenis":"awal|inti|selingan|penutup","tahap":"","menit":0,"isi":{...}}]}
Skema "isi" mengikuti bagian 5. Alokasi menit tiap kegiatan sudah ditetapkan sistem dan WAJIB dipakai persis: {{rencana_menit}}. Jangan mengubah nama tahap. Jika template memakai pengalaman belajar, beri label tiap tahap: {{label_pengalaman}}.
Sertakan ice breaking relevan dan satu strategi diferensiasi untuk kelompok mahir dan yang
perlu pendampingan pada tiap tahap inti.
```

#### 6.4 Asesmen non-soal (Lampiran 1.a, 1.b)
```
Dari TP dan kegiatan berikut, susun: (a) 3–5 pertanyaan diagnostik lisan beserta kunci/arah
jawaban; (b) rubrik skala 1–4 untuk sikap, pengetahuan, dan keterampilan/produk, dengan
deskriptor yang berbeda jelas tiap level dan teramati. Aspek harus selaras dengan dimensi
profil dan produk tiap tahap. Keluaran JSON: {"diagnostik":[{"pertanyaan":"","kunci":""}],
"rubrik":{"sikap":[{"aspek":"","skor1":"","skor2":"","skor3":"","skor4":""}],"pengetahuan":[...],"keterampilan":[...]}}
```

#### 6.5 Materi ajar, LKPD, media, refleksi, glosarium
```
- Materi ajar: per TP, ringkas, bahasa sesuai fase, memakai materi esensial; sertakan contoh
  lokal. Keluaran: {"bagian":[{"judul":"","paragraf":[""],"tabel":[{"kolom":[""],"baris":[[""]]}]}]}
- LKPD: satu per pertemuan; kolom identitas kelompok, tujuan, petunjuk, lalu satu bagian per
  tahap inti dengan isian yang menghasilkan "produk" tahap tersebut.
- Media: tabel {jenis: digital|nondigital, nama, fungsi, tahap_kegiatan}; tahap harus
  merujuk tahap nyata pada bagian D.
- Refleksi: 5 pertanyaan guru dan 5 pertanyaan murid, spesifik terhadap model dan topik.
- Glosarium: istilah yang benar-benar muncul pada materi ajar dan TP.
```

### 7. Perakitan Asesmen dari Bank Soal (Lampiran 1.c dan 4)

Komposisi pada contoh Anda dijadikan **blueprint** `paket_ujian.blueprint`:

```json
{"komposisi":[
  {"tp_id":1,"bentuk":"pg","level":"C2","jumlah":1},
  {"tp_id":3,"bentuk":"pg","level":"C2","jumlah":3},
  {"tp_id":2,"bentuk":"pg_kompleks","level":"C3","jumlah":1},
  {"tp_id":4,"bentuk":"uraian","level":"C4","jumlah":2}
]}
```
(contoh: total 5 PG, 3 PGK, 2 uraian)

Layanan `ModulAsesmenBuilder`:

1. Membaca TP modul → membuat draf blueprint (jumlah PG/PGK/uraian bisa diatur guru).
2. Mengambil butir `disetujui` dari `bank_soal` yang cocok TP/bentuk/level, utamakan `jumlah_dipakai` rendah.
3. Menghasilkan **kisi-kisi** otomatis seperti tabel contoh (TP, materi, nomor soal, level Bloom, ranah) dari metadata kartu soal.
4. Menghasilkan soal + kunci + **pembahasan** (pembahasan sudah ada di kartu soal).
5. Untuk **remedial**: ambil butir C1–C2 dari TP yang indikator-nya belum dikuasai (mudah → sulit); untuk **pengayaan**: butir uraian C4–C6 (HOTS).
6. Stok kurang → daftar kekurangan + tombol generate soal (alur indikator → kartu → telaah → setujui).

Dengan cara ini, soal yang tercetak di modul ajar **selalu sama dengan soal yang dipakai di CBT**, dan setiap butir terlacak ke TP-nya.

#### Tabel remedial dan pengayaan otomatis (integrasi CBT)

Tabel "Analisis Hasil Penilaian" pada contoh Anda berisi titik-titik. Di sistem ini terisi otomatis:

| Kolom pada contoh | Sumber |
|---|---|
| Nama murid | Rombel kelas pada penugasan |
| Nilai | Skor sesi ujian sumatif (CBT) |
| Indikator belum dikuasai | TP/indikator dengan skor butir di bawah ambang (dikelompokkan per `tujuan_pembelajaran_id`) |
| Bentuk pelaksanaan | Saran sistem (pendampingan, tutor sebaya, tugas terbimbing) |
| Nilai < KKTP | Masuk daftar remedial; nilai ≥ KKTP dan indikator baik → daftar pengayaan |
| Nilai tes remedial | Diisi dari sesi CBT remedial |

### 8. Kontrol Mutu Khusus Modul Ajar

- **Daftar pustaka tidak dibuat AI.** AI hanya memilih dari tabel `referensi` yang sudah diverifikasi admin/guru (termasuk SK CP dari `sumber_regulasi`). Jika kosong, bagian diberi penanda "perlu diisi" dan modul tidak bisa difinalisasi. Ini mencegah rujukan buku, regulasi, atau data BPS yang fiktif.
- **Data lokal** (nama pasar, koperasi, angka) hanya dari `sekolah_profil` dan konteks guru; prompt melarang AI menambahkannya.
- **Konsistensi silang** sebelum finalisasi:
  - semua TP modul muncul pada kegiatan dan asesmen;
  - setiap lampiran yang dirujuk di bagian E ada isinya;
  - menit per pertemuan sesuai JP;
  - tahap kegiatan sesuai sintaks model;
  - rubrik memiliki 4 level terisi;
  - soal sumatif mencakup semua TP.
- **Pemeriksaan kemiripan** antar-modul guru yang sama (mencegah salin-tempel antar topik dengan isi identik).
- **Persetujuan per bagian**, dan **versi**: modul final tidak berubah; revisi membuat versi baru.
- Hasil AI tetap **draf**; guru adalah penulis akhir dan penandatangan dokumen.

### 9. Ekspor DOCX/PDF Berbasis Template

Pendekatan agar hasilnya sama dengan dokumen Anda (gaya heading, tabel dua kolom, warna, margin):

1. **File contoh Anda dijadikan template DOCX basis gaya** (`modul_template.docx_template_path`). Template lain memakai file basisnya masing-masing.
2. **Pengekspor generik membaca `struktur`** dan merender tiap bagian lewat *renderer* kecil per `layout` (tabel identitas, tabel dua kolom label/isi, tabel tahap, daftar, tabel rubrik, soal, lembar nilai berisi daftar murid dari rombel).
3. Isian sederhana memakai `TemplateProcessor` (`cloneRow`, `cloneBlock`); tabel kegiatan yang kompleks (sel berisi bullet dan sub-judul tebal-miring) dibangun lewat PhpWord dengan gaya yang sama.
4. **Blok tanda tangan** mengikuti 3d: nama, NIP, kota, tanggal, dan ruang kosong untuk tanda tangan basah; footer memuat `kode_dokumen` dan versi; watermark "DRAFT" selama belum final.

```php
// app/Exports/ModulExporter.php (kerangka)
class ModulExporter
{
    public function __construct(private RendererRegistry $renderers) {}

    public function build(ModulAjar $m, bool $draft = false): string
    {
        $m->load('template','penugasan.user','penugasan.mataPelajaran','penugasan.fase','penugasan.kelas',
                 'tujuan.tp','pertemuan.kegiatan','lampiran','model');
        $sekolah = SekolahProfil::first();

        $w = new PhpWord();
        $this->terapkanGaya($w, $m->template);                   // dari docx_template_path
        $s = $w->addSection(['marginLeft'=>1134,'marginRight'=>1134]);
        if ($draft) $this->watermark($s, 'DRAFT - belum disahkan');

        foreach ($m->template->struktur['bagian'] as $bagian) {
            $renderer = $this->renderers->for($bagian['layout'] ?? $bagian['kunci']);
            $renderer->render($s, $m, $sekolah, $bagian);       // judul + isi bagian
            if ($bagian['kunci'] === 'daftar_pustaka') $this->tandaTangan($s, $m, $sekolah);
        }

        $this->footer($s, $m);                                   // kode dokumen + versi
        $path = storage_path("app/exports/modul-ajar-{$m->id}-v{$m->versi}.docx");
        @mkdir(dirname($path), 0775, true);
        IOFactory::createWriter($w, 'Word2007')->save($path);
        return $path;
    }
}
```

Lembar penilaian pada lampiran terisi nama murid dari rombel, bukan titik-titik kosong. Tabel remedial/pengayaan terisi dari nilai CBT (bagian 7).

### 10. Controller & Route (ringkas)

```php
Route::middleware('auth')->prefix('modul-ajar')->name('modul.')->group(function () {
    Route::get('/', [ModulAjarController::class, 'index']);
    Route::post('/', [ModulAjarController::class, 'store']);                       // pilih TP + model
    Route::get('{modul}', [ModulAjarController::class, 'show']);
    Route::post('{modul}/generate', [ModulAjarController::class, 'generate']);     // seluruh pipeline
    Route::post('{modul}/regenerate/{bagian}', [ModulAjarController::class, 'regenerate']); // per bagian
    Route::put('kegiatan/{kegiatan}', [ModulAjarController::class, 'updateKegiatan']);
    Route::post('{modul}/rakit-asesmen', [ModulAjarController::class, 'rakitAsesmen']);     // dari bank soal
    Route::get('{modul}/validasi', [ModulAjarController::class, 'validasi']);      // cek konsistensi
    Route::post('{modul}/rencana-alokasi', [ModulAjarController::class, 'rencanaAlokasi']);   // unit materi + JP
    Route::post('{modul}/ganti-model', [ModulAjarController::class, 'gantiModel']);           // tandai kegiatan usang
    Route::post('{modul}/finalisasi', [ModulAjarController::class, 'finalisasi']);
    Route::post('{modul}/cetak', [ModulAjarController::class, 'cetak']);                      // kunci + buat pengesahan
    Route::post('{modul}/pengesahan/scan', [ModulAjarController::class, 'unggahScan']);       // scan tanda tangan basah
    Route::get('{modul}/export/{format}', [ModulAjarController::class, 'export'])->whereIn('format', ['docx','pdf']);
});
```

Job berantai: `GenerateIdentifikasiJob → GenerateDesainJob → GenerateKegiatanJob (per pertemuan, paralel) → GenerateAsesmenJob → GenerateLampiranJob`, dibungkus `Bus::batch` dengan status progres yang bisa dipantau di UI.

### 11. Peran & Hak Akses

| Peran | Akses |
|---|---|
| Guru | Buat, edit, finalisasi, dan cetak modul untuk penugasannya; unggah scan modul sendiri |
| Waka kurikulum / kepala sekolah | Baca, beri catatan, lihat rekap status pengesahan. Pengesahan resmi tetap tanda tangan basah pada kertas |
| Tata usaha | Unggah scan dokumen yang sudah ditandatangani, isi tanggal dan nama pengesah |
| Admin | Kelola profil sekolah, model pembelajaran dan sintaksnya, template, referensi, dimensi profil, faktor bobot jenis materi |

### 12. Urutan Pengembangan

1. Data master: `sekolah_profil`, `model_pembelajaran` (sintaks terverifikasi), `modul_template`, `referensi`, `dimensi_profil`.
2. Tabel modul ajar, **unit materi dan hitung alokasi waktu** (aturan server, tanpa AI dahulu), serta pembagian tahap sintaks ke pertemuan.
3. Editor manual per bagian, **ekspor template `pm-ubd`** dari file contoh, dan **siklus cetak, tanda tangan basah, unggah scan**.
4. AI: unit materi, rekomendasi model, identifikasi, desain, pengalaman belajar (menit dan tahap sudah dikunci server).
5. AI: asesmen non-soal, materi, LKPD, media, refleksi, glosarium.
6. Perakitan asesmen dari bank soal, kisi-kisi, remedial dan pengayaan.
7. Integrasi CBT: tabel remedial/pengayaan otomatis dari nilai murid.
8. Template `rpm-ringkas` dan `ma-klasik`.
9. Validasi konsistensi, versi, rekap pengesahan, dan pengingat.

### 13. Keputusan Terkonfirmasi dan Hal yang Masih Terbuka

**Sudah diputuskan**

| Topik | Keputusan | Dampak pada rancangan |
|---|---|---|
| Alokasi waktu | Disesuaikan dengan luasan materi | Bagian 3a: unit materi, bobot, JP antarpertemuan boleh berbeda; tidak ada jumlah pertemuan tetap |
| Sintaks | Mengikuti model yang dipilih | Bagian 3b: sintaks dari pustaka model, menit dihitung server, ganti model menandai kegiatan usang |
| Template | Dipertimbangkan beberapa template | Bagian 3c: registri template, tiga template awal |
| Pengesahan | Tanda tangan basah | Bagian 3d: cetak, tanda tangan di kertas, unggah scan, kunci versi |
| Ambiguitas "2 x 45 Menit (2 Pertemuan)" pada contoh | Teratasi | Identitas ditulis otomatis dari rencana alokasi, mis. "4 JP × 45 menit (2 pertemuan: 2 JP + 2 JP)" |
| Blok jam | Beragam: 2, 3, 4, sampai 5 JP | `penugasan_guru.blok_jadwal`; pengemasan pertemuan mengikuti blok; batas 5 JP; selingan bertambah sesuai JP (3a, 3b) |
| KKTP | 75 per mapel | Kolom `mata_pelajaran.kktp` bernilai 75, diatur admin; disalin ke modul saat dibuat |
| Sintaks model | PBL (Arends 2012), PjBL (George Lucas Educational Foundation/Kemendikbud), DL (Syah 2004/Kemendikbud), IL (inkuiri terbimbing), lengkap dengan label pengalaman belajar | Menjadi pustaka awal terverifikasi; sintaks dibungkus tiga pengalaman belajar; tahap DL 6 dan IL 6 diberi aktivitas refleksi tambahan |

**Masih terbuka (tidak menghambat awal pengembangan)**

1. Template RPM resmi dari dinas, yayasan, atau MGMP, bila ada: unggah contohnya untuk disamakan dengan `rpm-ringkas`. Halaman panduan resmi Pembelajaran Mendalam yang memuat susunan komponen perencanaan juga dapat diunggah atau disalin ke sini agar urutan bagian dan istilahnya diverifikasi.
2. Format nomor dokumen untuk pengesahan (contoh yang saya pakai: `MA/EKO/X/2026/0011-v1`).
3. Apakah guru mengisi `blok_jadwal` sendiri pada penugasan, atau diimpor dari jadwal pelajaran sekolah (jika aplikasi CBT/akademik sudah punya data jadwal)?
