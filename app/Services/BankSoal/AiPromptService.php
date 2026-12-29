<?php

namespace App\Services\BankSoal;

use App\Models\Question;

/**
 * Penyusun prompt Gemini untuk fitur AI bank soal: prompt generate butir,
 * instruksi format per tipe soal, dan prompt fitur AI pendukung.
 */
class AiPromptService
{
    /**
     * Label stimulus (bahasa manusia) yang disuntikkan ke prompt AI.
     */
    public function aiStimulusLabel(string $key): string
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
    public function buildAiQuestionPrompt(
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
    public function aiTypeFormatInstruction(int $tipe, string $subtipePg2 = 'pgk'): string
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
     * Prompt perbaikan pengecoh (distractor) untuk satu butir soal.
     */
    public function buildDistractorPrompt(Question $question): string
    {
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

        return $prompt;
    }

    /**
     * Prompt validasi kualitas butir (ambiguitas, kesesuaian TP, level kognitif).
     */
    public function buildValidationPrompt(Question $question): string
    {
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

        return $prompt;
    }

    /**
     * Prompt parafrase/variasi butir (anti-kebocoran).
     */
    public function buildParaphrasePrompt(Question $source): string
    {
        $content = strip_tags($source->content);
        $prompt = "PERAN: Anda adalah Ahli Asesmen Pendidikan.\n\n";
        $prompt .= "TUGAS: Buat 1 butir soal PARAFRASE dari soal berikut, dengan stimulus/konteks BERBEDA tetapi mengukur kompetensi yang sama.\n";
        $prompt .= "- Soal asli: " . mb_substr($content, 0, 500) . "\n";
        $prompt .= "- Tipe: " . $source->question_type->value . "\n";
        $prompt .= "- Level Bloom: " . ($source->bloom_level ?? 'C4') . "\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban (huruf). JANGAN sertakan teks pembuka.";

        return $prompt;
    }

    /**
     * Prompt generate satu PG dari materi/indikator item kisi-kisi kartu soal.
     *
     * @param  array<string, mixed>  $metaKartu
     */
    public function buildKartuItemPrompt(string $mapelNama, string $materi, array $metaKartu, string $levelKognitif): string
    {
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
        $prompt .= "- Level kognitif: " . $levelKognitif . "\n\n";
        $prompt .= "ATURAN OUTPUT: Balas HANYA JSON objek valid dengan properti: soal, opsi_a, opsi_b, opsi_c, opsi_d, opsi_e, jawaban (huruf). JANGAN sertakan teks pembuka.";

        return $prompt;
    }
}
