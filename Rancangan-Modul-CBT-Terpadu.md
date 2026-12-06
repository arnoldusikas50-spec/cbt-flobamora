# Rancangan Modul Terpadu CBT: Analisis CP-TP-ATP → Kartu Soal → Bank Soal

**Daftar Isi**

- **Bagian I.** Modul Analisis CP → TP → Materi Esensial → ATP (generator per mapel, fase/kelas, dan guru dengan AI)
- **Bagian II.** Perluasan: Indikator Soal, Kartu Soal, Bank Soal, Kisi-kisi, dan Integrasi CBT

> Bagian I adalah fondasi. Bagian II memakai tabel `tujuan_pembelajaran` hasil finalisasi Bagian I sebagai induk semua soal.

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
