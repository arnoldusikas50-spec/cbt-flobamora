@extends('layouts.cbt_admin')

@php
    $currentNo = max(1, (int) ($activeNumber ?? 1));
    $hasExplicitTab = request()->query('tab') !== null;
    $totalGrid = max(10, (int) ($targetTotal ?? 0), (int) ($questions->max('number') ?? 0) + 1);

    // Build completed and incomplete number arrays
    $completedNumbers = [];
    $incompleteNumbers = [];
    foreach ($questions as $q) {
        if (!empty($q->answer_key)) {
            $completedNumbers[] = $q->number;
        } else {
            $incompleteNumbers[] = $q->number;
        }
    }

    // Preload semua butir soal sekali agar perpindahan nomor di palette tidak
    // perlu request AJAX. Setiap butir membawa SELURUH field per tipe (opsi,
    // kunci, pasangan menjodohkan, isian, rubrik, audio) sehingga berpindah
    // nomor tidak lagi mencampur atau menghilangkan data.
    $preloadedQuestions = [];
    foreach ($questions as $q) {
        $opts = is_array($q->options) ? $q->options : [];
        $legacyType = $q->question_type?->toLegacyId() ?? 1;
        $isPgkk = $q->adalahBenarSalah();

        // Pasangan menjodohkan dibaca lewat model supaya butir hasil impor (yang hanya
        // punya matriks jawaban) tidak terbuka sebagai pasangan kosong di editor.
        $pasangan = $legacyType === 3
            ? $q->pasanganMenjodohkan()
            : ['left' => [], 'right' => []];

        $preloadedQuestions[(string) $q->number] = [
            'type'           => $legacyType,
            // PG Kompleks punya dua bentuk; nomor jenis lama tidak bisa membedakan
            // pgk dari pgkk, jadi editor butuh subtipe untuk membuka kunci yang benar.
            'subtipe'        => $isPgkk ? 'pgkk' : 'pgk',
            'content'        => (string) ($q->content ?? ''),
            'options'        => $opts,
            // Kunci pgkk adalah peta huruf → B/S; daftar posisional hasil impor lama
            // dinormalkan lewat model supaya pernyataan tetap terpasang ke kuncinya.
            'answer_key'     => $isPgkk
                ? $q->petaKunciBenarSalah()
                : array_values((array) ($q->answer_key ?? [])),
            'matching_left'  => $pasangan['left'],
            'matching_right' => $pasangan['right'],
            'bloom_level'    => $q->bloom_level ?: 'C2',
            'difficulty'     => (int) ($q->difficulty ?? 2),
            'weight'         => (float) ($q->weight ?? 1.0),
            'tujuan_id'      => (int) ($q->tujuan_pembelajaran_id ?? 0),
            'audio_url'      => $q->audio_file ? asset($q->audio_file) : null,
        ];
    }

    $currentData = $preloadedQuestions[(string) $currentNo] ?? null;

    // Tipe soal mengikuti butir yang sedang dibuka; parameter ?tab= tetap dihormati.
    $currentType = $hasExplicitTab
        ? max(1, min(5, (int) ($activeType ?? 1)))
        : max(1, min(5, (int) ($currentData['type'] ?? 1)));

    $currentKeys = $currentData['answer_key'] ?? [];

    // Bentuk PG Kompleks butir yang sedang dibuka: multikunci (pgk) atau Benar/Salah
    // per pernyataan (pgkk). Selain bentuk ini, kunci pgkk berupa peta huruf dan
    // tidak boleh diperlakukan sebagai daftar kunci.
    $currentBentukPg2 = ($currentType === 2 && ($currentData['subtipe'] ?? 'pgk') === 'pgkk') ? 'pgkk' : 'pgk';

    $initialKeyPG   = $currentType === 1 ? (string) ($currentKeys[0] ?? '') : '';
    $initialKeysPG2 = ($currentType === 2 && $currentBentukPg2 === 'pgk') ? $currentKeys : [];

    $initialBenarSalah = [];
    foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
        $nilai = $currentBentukPg2 === 'pgkk' ? strtoupper((string) ($currentKeys[$huruf] ?? '')) : '';
        $initialBenarSalah[$huruf] = in_array($nilai, ['B', 'S'], true) ? $nilai : '';
    }

    $initialIsian   = $currentType === 4 ? (string) ($currentKeys[0] ?? '') : '';
    $initialRubrik  = $currentType === 5 ? (string) ($currentKeys[0] ?? '') : '';

    $initialMatchingLeft  = $currentData['matching_left'] ?? [];
    $initialMatchingRight = $currentData['matching_right'] ?? [];

    // Baris menjodohkan dirender dinamis dari state, dan editor mengirim
    // matching_pairs[left][] serta [right][] yang dipasangkan server secara posisional,
    // jadi kedua kolom dibuat sejajar lebih dulu. Jumlah baris tidak dipatok dari butir
    // yang pertama dibuka — nomor lain bisa punya lebih banyak pasangan, dan baris yang
    // tidak ter-render ikut hilang saat butir itu disimpan ulang.
    $jumlahPasangan = max(1, count($initialMatchingLeft), count($initialMatchingRight));
    $initialPairs = [];
    for ($p = 0; $p < $jumlahPasangan; $p++) {
        $initialPairs[] = [
            'id'    => $p + 1,
            'kiri'  => (string) ($initialMatchingLeft[$p] ?? ''),
            'kanan' => (string) ($initialMatchingRight[$p] ?? ''),
        ];
    }

    $initialOptions = is_array($currentData['options'] ?? null) ? $currentData['options'] : [];

    // Jumlah opsi yang ditampilkan UI harus sama dengan yang dibaca server, termasuk
    // batas atas 5 huruf (A–E) dan batas bawah 1 supaya baris opsi tidak hilang semua
    // saat bank lama menyimpan options_count kosong atau nol.
    $opsiCount = max(1, min(5, (int) ($bank->options_count ?? 5)));
@endphp

@section('title')Editor Soal - {{ $bank->code }}@endsection
@section('page-title', 'Editor Butir Soal')
@section('page-icon', 'bi-pencil-square')
@section('page-subtitle')Penyusunan dan pengeditan interaktif butir soal paket {{ $bank->code }}@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/plugins/summernote/summernote-lite.min.css') }}">
<style>
    /* Summernote Lite Toolbar Polish */
    .note-editor.note-frame {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        overflow: hidden;
    }
    .note-toolbar {
        background-color: #f8fafc !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 4px 6px !important;
    }
    .note-btn {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        padding: 3px 7px !important;
        font-size: 12px !important;
        border-radius: 4px !important;
    }
    .note-editable {
        font-size: 14px;
        line-height: 1.6;
        min-height: 140px;
    }
    .note-editable img {
        max-width: 100% !important;
        height: auto !important;
        max-height: 380px;
        border-radius: 4px;
    }

    /* Palette Nomor — band ramping di dalam kartu editor */
    .soal-palette-band {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: .6rem .9rem;
    }
    .soal-palette-scroll {
        display: flex;
        flex-wrap: wrap;
        gap: .375rem;
        max-height: 152px;
        overflow-y: auto;
        padding: 2px;
    }
    .num-palette-btn {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.78rem;
        border-radius: 8px;
        transition: all 0.15s ease;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #64748b;
        cursor: pointer;
        flex-shrink: 0;
    }
    .num-palette-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0, 0, 0, .08); }
    .num-palette-btn:focus-visible {
        outline: 2px solid #1d4ed8;
        outline-offset: 2px;
    }
    .num-palette-btn.is-active {
        background-color: #2563eb !important;
        color: #ffffff !important;
        border-color: #1d4ed8 !important;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .25);
    }
    .num-palette-btn.is-complete {
        background-color: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    .num-palette-btn.is-incomplete {
        background-color: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }
    .soal-progress {
        height: 6px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }
    .soal-progress > span {
        display: block;
        height: 100%;
        background: linear-gradient(90deg, #10b981, #22c55e);
        transition: width .25s ease;
    }

    /* Penanda perubahan belum disimpan */
    .soal-dirty-badge {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        font-size: .68rem;
        font-weight: 700;
        color: #b45309;
        background: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 999px;
        padding: .1rem .5rem;
    }

    /* Baris aksi editor — menempel di bawah viewport agar selalu terjangkau */
    .soal-action-bar {
        position: sticky;
        bottom: 0;
        z-index: 20;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        margin-top: .75rem;
        padding: .75rem 1rem;
        background: #ffffff;
        border: 1px solid var(--card-border, #e2e8f0);
        border-radius: 12px;
        box-shadow: 0 -6px 18px -10px rgba(15, 23, 42, .35);
    }
    .soal-action-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem;
    }

    /* Option Card Styling */
    .option-card-row {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        transition: border-color 0.15s ease;
    }
    .option-card-row:hover { border-color: #cbd5e1; }
    .option-card-row.is-selected-key {
        border-color: #10b981;
        background-color: #f0fdf4;
    }

    .key-circle-btn {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.85rem;
        border: 2px solid #cbd5e1;
        background-color: #ffffff;
        color: #64748b;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .key-circle-btn.active {
        background-color: #10b981;
        border-color: #059669;
        color: white;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
    }

    @media (prefers-reduced-motion: reduce) {
        .num-palette-btn,
        .soal-progress > span { transition: none; }
        .num-palette-btn:hover { transform: none; }
    }
</style>
@endsection

@section('content')
<div id="soalEditorRoot" x-data="{
    activeNo: {{ $currentNo }},
    activeType: {{ $currentType }},
    opsiCount: {{ $opsiCount }},
    selectedKeyPG: {{ \Illuminate\Support\Js::from($initialKeyPG) }},
    selectedKeysPG2: {{ \Illuminate\Support\Js::from($initialKeysPG2) }},
    bentukPg2: {{ \Illuminate\Support\Js::from($currentBentukPg2) }},
    selectedBs: {{ \Illuminate\Support\Js::from($initialBenarSalah) }},
    matchingPairs: {{ \Illuminate\Support\Js::from($initialPairs) }},
    pasanganSeq: {{ count($initialPairs) }},
    jawabanIsian: {{ \Illuminate\Support\Js::from($initialIsian) }},
    rubrikText: {{ \Illuminate\Support\Js::from($initialRubrik) }},
    optionsMap: {{ \Illuminate\Support\Js::from($initialOptions) }},
    currentAudioUrl: {{ \Illuminate\Support\Js::from($currentData['audio_url'] ?? null) }},
    audioDihapus: false,
    currentBloom: {{ \Illuminate\Support\Js::from($currentData['bloom_level'] ?? 'C2') }},
    currentDifficulty: {{ (int) ($currentData['difficulty'] ?? 2) }},
    currentWeight: {{ (float) ($currentData['weight'] ?? 1.0) }},
    currentTujuan: {{ (int) ($currentData['tujuan_id'] ?? 0) }},
    completedList: {{ \Illuminate\Support\Js::from(array_values($completedNumbers)) }},
    incompleteList: {{ \Illuminate\Support\Js::from(array_values($incompleteNumbers)) }},
    totalGrid: {{ $totalGrid }},
    isSaving: false,
    isDirty: false,
    isLocked: {{ ($isLocked ?? false) ? 'true' : 'false' }},
    isAiLoading: false,
    aiModalOpen: false,
    aiStep: 1,
    aiPreview: [],
    aiSelected: [],
    aiGeneratedTipe: {{ $currentType }},
    aiSubtipePg2: 'pgk',
    isAiSaving: false,

    get progressPercent() {
        const done = this.completedList.length;
        return Math.min(100, Math.round((done / (this.totalGrid || 1)) * 100));
    },
    isCompleted(no) {
        return this.completedList.includes(no);
    },
    isIncomplete(no) {
        return this.incompleteList.includes(no);
    },
    async selectNumber(no) {
        if (this.activeNo === no) return;
        if (this.isDirty) {
            const ok = await cbtConfirm(
                'Perubahan pada butir No. ' + this.activeNo + ' belum disimpan dan akan hilang. Lanjut ke nomor ' + no + '?',
                { title: 'Perubahan Belum Disimpan', icon: 'warning', okText: 'Lanjut Tanpa Simpan' }
            );
            if (!ok) return;
        }
        this.activeNo = no;
        loadQuestionData(no);
    },
    selectType(type) {
        if (this.activeType === type) return;
        const q = CBT_QUESTIONS[String(this.activeNo)];
        const tipeTersimpan = q ? Number(q.type) : 0;
        this.activeType = Number(type);
        // Membuka lagi tipe yang tersimpan bukan sebuah perubahan, jadi tidak boleh
        // memicu peringatan belum disimpan. Datanya dipulihkan selama tidak ada
        // draf yang belum disimpan pada nomor ini.
        if (tipeTersimpan === this.activeType && !this.isDirty) {
            tanpaLacak(() => applyQuestionToState(q, true));
        } else if (tipeTersimpan !== this.activeType) {
            this.isDirty = true;
        }
    },
    // Baris menjodohkan dibuat/dihapus di sisi klien, tetapi tetap dikirim sebagai
    // dua array sejajar (matching_pairs[left] & [right]) yang dibaca server
    // secara posisional — karena itu satu pasangan selalu mencakup kedua sisi.
    buatPasangan(kiri, kanan) {
        this.pasanganSeq++;
        return { id: this.pasanganSeq, kiri: String(kiri || ''), kanan: String(kanan || '') };
    },
    kePasangan(q) {
        const kiri = Array.isArray(q.matching_left) ? q.matching_left : [];
        const kanan = Array.isArray(q.matching_right) ? q.matching_right : [];
        const jumlah = Math.max(kiri.length, kanan.length, 1);
        const hasil = [];
        for (let i = 0; i < jumlah; i++) hasil.push(this.buatPasangan(kiri[i] || '', kanan[i] || ''));
        return hasil;
    },
    tambahPasangan() {
        this.matchingPairs.push(this.buatPasangan('', ''));
        this.isDirty = true;
    },
    hapusPasangan(idx) {
        if (this.matchingPairs.length <= 1) return;
        this.matchingPairs.splice(idx, 1);
        this.isDirty = true;
    },
    pasanganSeparuh() {
        return this.matchingPairs.filter(p => {
            const adaKiri = (p.kiri || '').trim() !== '';
            const adaKanan = (p.kanan || '').trim() !== '';
            return adaKiri !== adaKanan;
        }).length;
    },
    toggleHapusAudio() {
        if (this.audioDihapus) {
            const q = CBT_QUESTIONS[String(this.activeNo)];
            this.audioDihapus = false;
            this.currentAudioUrl = q ? (q.audio_url || null) : null;
        } else {
            this.audioDihapus = true;
            this.currentAudioUrl = null;
        }
        this.isDirty = true;
    },
    setKeyPG(k) {
        this.selectedKeyPG = k;
        this.isDirty = true;
    },
    toggleKeyPG2(k) {
        const idx = this.selectedKeysPG2.indexOf(k);
        if (idx > -1) {
            this.selectedKeysPG2.splice(idx, 1);
        } else {
            this.selectedKeysPG2.push(k);
        }
        this.isDirty = true;
    },
    // PG Kompleks punya dua bentuk kunci: multikunci huruf (pgk) dan status Benar/Salah
    // per pernyataan (pgkk). Bentuk yang aktif menentukan field mana yang terkirim.
    setBentukPg2(bentuk) {
        if (this.bentukPg2 === bentuk) return;
        this.bentukPg2 = bentuk;
        this.isDirty = true;
    },
    kosongBenarSalah() {
        return { A: '', B: '', C: '', D: '', E: '' };
    },
    hurufOpsiAktif() {
        return ['A', 'B', 'C', 'D', 'E'].slice(0, Number(this.opsiCount) || 5);
    },
    isPernyataanTerisi(k) {
        return String(this.optionsMap[k] || '').replace(/<[^>]*>/g, '').trim() !== '';
    },
    pernyataanTanpaStatus() {
        return this.hurufOpsiAktif().filter(k => this.isPernyataanTerisi(k) && !['B', 'S'].includes(this.selectedBs[k]));
    },
    jumlahPernyataanTerisi() {
        return this.hurufOpsiAktif().filter(k => this.isPernyataanTerisi(k)).length;
    },
    ringkasanBenarSalah() {
        const ditandai = this.hurufOpsiAktif().filter(k => ['B', 'S'].includes(this.selectedBs[k]));
        return ditandai.length ? ditandai.map(k => k + ' = ' + this.selectedBs[k]).join(', ') : '—';
    },
    // Label tipe yang menyebutkan bentuk PG Kompleks, supaya guru tahu butir yang
    // sedang dibuka dinilai Benar/Salah dan bukan multikunci.
    labelTipe(t, bentuk) {
        const dasar = { 1: 'Pilihan Ganda', 2: 'PG Kompleks', 3: 'Menjodohkan', 4: 'Isian Singkat', 5: 'Esai' }[Number(t)] || 'Soal';
        return (Number(t) === 2 && bentuk === 'pgkk') ? 'PG Kompleks Benar/Salah' : dasar;
    },
    aiResetModal() {
        this.aiStep = 1;
        this.aiPreview = [];
        this.aiSelected = [];
        // Bentuk PG Kompleks yang dipilih guru di editor ikut terbawa ke modal,
        // supaya butir AI yang lahir punya bentuk yang sama dengan yang sedang dikerjakan.
        this.aiSubtipePg2 = this.activeType === 2 ? this.bentukPg2 : 'pgk';
        this.isAiSaving = false;
        this.aiModalOpen = true;
    },
    aiToggleSelect(idx) {
        const pos = this.aiSelected.indexOf(idx);
        if (pos > -1) {
            this.aiSelected.splice(pos, 1);
        } else {
            this.aiSelected.push(idx);
        }
    },
    aiToggleAll() {
        if (this.aiSelected.length === this.aiPreview.length) {
            this.aiSelected = [];
        } else {
            this.aiSelected = this.aiPreview.map((_, i) => i);
        }
    },
    togglePreviewKey(item, k) {
        if (!Array.isArray(item.jawaban)) item.jawaban = [];
        const pos = item.jawaban.indexOf(k);
        if (pos > -1) {
            item.jawaban.splice(pos, 1);
        } else {
            item.jawaban.push(k);
        }
    }
}">

{{-- ── 0. Peringatan bank terkunci oleh jadwal ujian ──────────────────────── --}}
<template x-if="isLocked">
    <div class="alert alert-warning d-flex align-items-start gap-2 text-xs mb-3" role="alert">
        <i class="bi bi-lock-fill text-base mt-0.5"></i>
        <div>
            <strong>Bank soal sedang dipakai pada ujian yang aktif.</strong><br>
            Penyimpanan butir soal dinonaktifkan sementara untuk menjaga integritas naskah ujian.
            Nonaktifkan jadwal ujian terkait terlebih dahulu bila Anda perlu mengubah soal.
        </div>
    </div>
</template>

{{-- ── 1. Top Header Info Bar ─────────────────────────────────────────────── --}}
<div class="cbt-card mb-3">
    <div class="cbt-card-body py-2.5 px-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="font-bold text-slate-800 text-base mb-0 flex items-center gap-2">
                    <i class="bi bi-folder2-open text-primary-600"></i>
                    {{ $bank->code }} &mdash; {{ $bank->subject?->name ?? 'Mata Pelajaran' }}
                    @if($bank->subtes_code && $bank->subtes_code !== 'GENERAL')
                        <span class="cbt-badge cbt-badge-primary text-xs">
                            <i class="bi bi-diagram-2 me-1"></i> {{ $bank->subtes_code }}
                        </span>
                    @endif
                    <span class="cbt-badge {{ ($isLocked ?? false) ? 'cbt-badge-warning' : 'cbt-badge-success' }} text-xs">
                        <i class="bi {{ ($isLocked ?? false) ? 'bi-lock-fill' : 'bi-unlock-fill' }} me-1"></i>
                        {{ ($isLocked ?? false) ? 'Terkunci' : 'Dapat Diedit' }}
                    </span>
                </h4>
                <div class="text-[0.72rem] text-slate-500 mt-0.5">
                    Guru: <strong>{{ $bank->teacher?->name ?? 'Admin / Umum' }}</strong> |
                    Tingkat: <strong>Kelas {{ $bank->level ?? '-' }}</strong> |
                    KKM: <strong>{{ $bank->kkm ?? 75 }}</strong>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('cbt.question_banks.detail', $bank->id) }}" class="btn btn-sm btn-outline-secondary inline-flex items-center gap-1 text-xs">
                    <i class="bi bi-arrow-left"></i> Kembali ke Detail
                </a>
                <button type="button" @click="aiResetModal()" class="btn btn-sm btn-outline-primary inline-flex items-center gap-1 text-xs font-semibold"
                        :disabled="isLocked">
                    <i class="bi bi-robot"></i> Buat Soal AI
                </button>
            </div>
        </div>
    </div>
</div>

{{-- ── 2. Tab Selector 5 Tipe Soal ─────────────────────────────────────────── --}}
<div class="cbt-card mb-3 border-slate-200">
    <div class="cbt-card-body p-2">
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Pilih tipe butir soal">
            <button type="button" role="tab" class="btn btn-sm text-xs font-bold py-1.5 px-3"
                    :aria-selected="activeType === 1 ? 'true' : 'false'"
                    :class="activeType === 1 ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="selectType(1)">
                <i class="bi bi-ui-checks me-1"></i> 1. Pilihan Ganda (PG)
            </button>
            <button type="button" role="tab" class="btn btn-sm text-xs font-bold py-1.5 px-3"
                    :aria-selected="activeType === 2 ? 'true' : 'false'"
                    :class="activeType === 2 ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="selectType(2)">
                <i class="bi bi-check2-square me-1"></i> 2. PG Kompleks
                <span class="ms-1 opacity-75"
                      x-text="activeType === 2 && bentukPg2 === 'pgkk' ? '(B/S)' : '(Multi)'"></span>
            </button>
            <button type="button" role="tab" class="btn btn-sm text-xs font-bold py-1.5 px-3"
                    :aria-selected="activeType === 3 ? 'true' : 'false'"
                    :class="activeType === 3 ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="selectType(3)">
                <i class="bi bi-shuffle me-1"></i> 3. Menjodohkan
            </button>
            <button type="button" role="tab" class="btn btn-sm text-xs font-bold py-1.5 px-3"
                    :aria-selected="activeType === 4 ? 'true' : 'false'"
                    :class="activeType === 4 ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="selectType(4)">
                <i class="bi bi-input-cursor-text me-1"></i> 4. Isian Singkat
            </button>
            <button type="button" role="tab" class="btn btn-sm text-xs font-bold py-1.5 px-3"
                    :aria-selected="activeType === 5 ? 'true' : 'false'"
                    :class="activeType === 5 ? 'btn-primary' : 'btn-outline-secondary'"
                    @click="selectType(5)">
                <i class="bi bi-fonts me-1"></i> 5. Esai / Uraian
            </button>
        </div>
    </div>
</div>

{{-- ── 3. Workspace Editor Butir Soal ─────────────────────────────────────── --}}
<form id="formEditorSoal" @submit.prevent="saveCurrentSoal(false)" @input="isDirty = true" @change="isDirty = true">
    <input type="hidden" name="bank_id" value="{{ $bank->id }}">
    <input type="hidden" name="nomor_soal" :value="activeNo">
    <input type="hidden" name="jenis" :value="activeType">
    {{-- Bentuk PG Kompleks. Nomor jenis lama sama untuk pgk dan pgkk, jadi server hanya
         memakai field ini saat jenis=2; kunci Benar/Salah tidak pernah dinilai dengan
         aturan multikunci. --}}
    <input type="hidden" name="subtipe_pg2" :value="activeType === 2 ? bentukPg2 : 'pgk'">
    {{-- Tanpa flag ini, audio lama tidak pernah bisa dilepas dari butir: server
         mempertahankan berkas yang tersimpan selama tidak ada unggahan baru. --}}
    <input type="hidden" name="hapus_audio" :value="audioDihapus ? '1' : '0'">

    <div class="cbt-card border-primary">
        {{-- Editor Header --}}
        <div class="cbt-card-header bg-slate-50 border-b py-2.5 px-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-primary-600 text-white font-extrabold flex items-center justify-center text-sm shadow-sm"
                      x-text="activeNo"></span>
                <div>
                    <span class="font-bold text-slate-800 text-sm">Butir Soal Nomor <span x-text="activeNo"></span></span>
                    <span class="cbt-badge cbt-badge-primary text-[0.68rem] ms-2" x-text="'Tipe: ' + labelTipe(activeType, bentukPg2)"></span>
                    <span class="soal-dirty-badge ms-2" x-show="isDirty" x-cloak>
                        <i class="bi bi-exclamation-circle-fill"></i> Belum disimpan
                    </span>
                </div>
            </div>

            {{-- Metadata Quick Controls --}}
            <div class="flex items-center gap-2 flex-wrap text-xs">
                {{-- Tingkat Kesulitan --}}
                <div class="flex items-center gap-1">
                    <span class="text-slate-500 font-semibold text-[0.7rem]">Kesulitan:</span>
                    <select name="kesulitan" class="form-select form-select-sm text-xs py-1" style="width: auto;" x-model="currentDifficulty">
                        <option value="1">Mudah</option>
                        <option value="2">Sedang</option>
                        <option value="3">Sukar / Sulit</option>
                    </select>
                </div>

                {{-- Taksonomi Bloom --}}
                <div class="flex items-center gap-1">
                    <span class="text-slate-500 font-semibold text-[0.7rem]">Bloom:</span>
                    <select name="bloom" class="form-select form-select-sm text-xs py-1" style="width: auto;" x-model="currentBloom">
                        @foreach($bloomLevels as $bCode => $bLabel)
                            <option value="{{ $bCode }}">{{ $bCode }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Bobot Nilai --}}
                <div class="flex items-center gap-1">
                    <span class="text-slate-500 font-semibold text-[0.7rem]">Bobot:</span>
                    <input type="number" step="0.1" name="bobot" class="form-control form-control-sm text-xs py-1 text-center font-bold"
                           style="width: 55px;" x-model="currentWeight">
                </div>

                {{-- Tujuan Pembelajaran --}}
                <div class="flex items-center gap-1">
                    <span class="text-slate-500 font-semibold text-[0.7rem]">TP:</span>
                    <select name="tujuan_pembelajaran_id" class="form-select form-select-sm text-xs py-1" style="width: auto; max-width: 220px;" x-model="currentTujuan">
                        <option value="">-- Tanpa TP --</option>
                        @foreach($tujuanList ?? [] as $tp)
                            <option value="{{ $tp->id }}">{{ $tp->kode }} — {{ \Illuminate\Support\Str::limit($tp->deskripsi, 40) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Palette Nomor Butir Soal — strip mendatar di atas editor --}}
        <div class="soal-palette-band">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <span class="font-bold text-xs text-slate-700 uppercase">
                    <i class="bi bi-grid-3x3-gap-fill me-1 text-primary"></i> Nomor Soal
                </span>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[0.68rem] text-slate-500">
                    <span class="inline-flex items-center gap-1"><i class="bi bi-square-fill text-slate-300"></i> Belum diisi</span>
                    <span class="inline-flex items-center gap-1"><i class="bi bi-square-fill text-amber-500"></i> Belum ada kunci</span>
                    <span class="inline-flex items-center gap-1"><i class="bi bi-square-fill text-emerald-500"></i> Selesai</span>
                    <span class="inline-flex items-center gap-1"><i class="bi bi-square-fill text-primary-600"></i> Aktif</span>
                    <span class="font-bold text-slate-600">
                        <span x-text="completedList.length"></span>/<span x-text="totalGrid"></span> Selesai
                    </span>
                </div>
            </div>

            {{-- Progress bar pembuatan soal --}}
            <div class="soal-progress mb-2" role="progressbar"
                 :aria-valuenow="progressPercent" aria-valuemin="0" aria-valuemax="100"
                 :aria-label="'Progres pengisian butir soal ' + progressPercent + ' persen'">
                <span :style="'width: ' + progressPercent + '%'"></span>
            </div>

            {{-- Grid Nomor — mendatar, membungkus otomatis; scroll vertikal bila soalnya banyak --}}
            <div class="soal-palette-scroll">
                @for($i = 1; $i <= $totalGrid; $i++)
                    <button type="button" class="num-palette-btn"
                            :class="{
                                'is-active': activeNo === {{ $i }},
                                'is-complete': isCompleted({{ $i }}) && activeNo !== {{ $i }},
                                'is-incomplete': isIncomplete({{ $i }}) && !isCompleted({{ $i }}) && activeNo !== {{ $i }}
                            }"
                            :aria-current="activeNo === {{ $i }} ? 'true' : 'false'"
                            :title="'Buka butir soal nomor {{ $i }}' + (isCompleted({{ $i }}) ? ' (selesai)' : (isIncomplete({{ $i }}) ? ' (belum ada kunci)' : ' (belum diisi)'))"
                            @click="selectNumber({{ $i }})"
                            aria-label="Buka butir soal nomor {{ $i }}">
                        {{ $i }}
                    </button>
                @endfor
            </div>
        </div>

        {{-- Editor Body --}}
        <div class="cbt-card-body p-4 text-xs space-y-4">

            {{-- Stimulus Audio Upload (Listening) --}}
            <div class="p-2.5 bg-slate-50 rounded-lg border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="bi bi-volume-up-fill text-primary text-lg"></i>
                    <div>
                        <span class="font-bold text-slate-700 text-xs block">Audio Stimulus (Listening / Bahasa)</span>
                        <span class="text-[0.68rem] text-slate-500">Opsional: unggah file audio (.mp3, .wav) untuk butir soal listening.</span>
                        <span class="text-[0.68rem] text-rose-600 font-semibold block" x-show="audioDihapus" x-cloak>
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Audio lama akan dihapus saat butir ini disimpan.
                            <button type="button" class="underline" @click="toggleHapusAudio()">Batalkan</button>
                        </span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <div class="flex items-center gap-1">
                        <input type="file" name="audio_file" id="input_audio_file" accept="audio/*" class="form-control form-control-sm text-xs" style="max-width: 200px;">
                        <button type="button" class="btn btn-sm btn-outline-danger text-[0.68rem] py-0.5 px-2 shrink-0"
                                x-show="currentAudioUrl" x-cloak @click="toggleHapusAudio()"
                                title="Hapus audio yang tertaut pada butir ini (baru berlaku setelah Simpan)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <audio x-show="currentAudioUrl" :src="currentAudioUrl" controls preload="none"
                           style="height: 30px; max-width: 250px;" class="mt-1"></audio>
                </div>
            </div>

            {{-- ── Tata Letak 2 Kolom (CI4 Parity): kiri soal, kanan opsi jawaban ── --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

                {{-- Kolom Kiri: Teks Stimulus & Pertanyaan --}}
                <div class="lg:col-span-7">
                    <div class="flex justify-between items-center mb-1.5 gap-2 flex-wrap">
                        <label for="editor_soal" class="form-label font-bold text-slate-800 text-xs mb-0">
                            <i class="bi bi-card-text me-1 text-primary"></i> Teks Stimulus &amp; Pertanyaan Soal <span class="text-danger">*</span>
                        </label>
                        <span class="text-[0.68rem] text-slate-400">Dukungan format HTML, gambar, rumus KaTeX / Math.</span>
                    </div>
                    <textarea id="editor_soal" name="soal" rows="7" class="form-control text-xs" placeholder="Ketik teks pertanyaan atau stimulus soal di sini...">{{ $currentData['content'] ?? '' }}</textarea>
                </div>

                {{-- Kolom Kanan: Opsi / Kunci Jawaban (DYNAMIC ANSWERS SECTION) --}}
                <div class="lg:col-span-5">

                    {{-- 1. Pilihan Ganda (PG) --}}
                    <div x-show="activeType === 1">
                        <label class="form-label font-bold text-slate-800 text-xs mb-2 flex items-center justify-between flex-wrap gap-1">
                            <span><i class="bi bi-ui-checks me-1 text-primary"></i> Pilihan Opsi Jawaban (Klik lingkaran untuk memilih kunci benar)</span>
                            <span class="text-emerald-700 font-bold" x-show="selectedKeyPG">
                                Kunci Benar Terpilih: Opsi <strong x-text="selectedKeyPG"></strong>
                            </span>
                        </label>
                        <input type="hidden" name="jawaban" :value="selectedKeyPG">

                        <div class="space-y-3">
                            @foreach(['A','B','C','D','E'] as $idx => $huruf)
                                {{-- Baris di luar jumlah opsi bank ini dinonaktifkan, bukan
                                     sekadar disembunyikan: field yang tetap terkirim bisa
                                     menuliskan opsi/kunci yang tidak pernah dilihat siswa. --}}
                                <div class="option-card-row p-3"
                                     x-show="{{ $idx }} < opsiCount"
                                     :aria-hidden="{{ $idx }} < opsiCount ? 'false' : 'true'"
                                     :class="{ 'is-selected-key': selectedKeyPG === '{{ $huruf }}' }">
                                    <div class="flex items-start gap-3">
                                        <button type="button" class="key-circle-btn shrink-0 mt-1"
                                                :class="{ 'active': selectedKeyPG === '{{ $huruf }}' }"
                                                :aria-pressed="selectedKeyPG === '{{ $huruf }}' ? 'true' : 'false'"
                                                :disabled="{{ $idx }} >= opsiCount"
                                                @click="setKeyPG('{{ $huruf }}')"
                                                title="Jadikan Kunci Jawaban Benar">
                                            {{ $huruf }}
                                        </button>
                                        <div class="flex-1">
                                            <div class="flex justify-between items-center mb-1">
                                                <span class="font-bold text-slate-700 text-xs">Pilihan {{ $huruf }}</span>
                                                <span class="text-[0.68rem] text-emerald-600 font-bold" x-show="selectedKeyPG === '{{ $huruf }}'">
                                                    <i class="bi bi-check-circle-fill me-1"></i> KUNCI BENAR
                                                </span>
                                            </div>
                                            <textarea name="opsi_{{ strtolower($huruf) }}" id="opsi_{{ strtolower($huruf) }}" rows="2"
                                                      class="form-control text-xs"
                                                      :disabled="{{ $idx }} >= opsiCount"
                                                      placeholder="Teks opsi {{ $huruf }}...">{{ $currentData['options'][$huruf] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- 2. PG Kompleks (Multi Jawaban | Benar-Salah per Pernyataan) --}}
                    <div x-show="activeType === 2" x-cloak>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <label class="form-label font-bold text-slate-800 text-xs mb-0">
                                <i class="bi bi-check2-square me-1 text-primary"></i>
                                <span x-text="bentukPg2 === 'pgkk'
                                    ? 'Pernyataan Benar / Salah (tentukan status setiap baris)'
                                    : 'Pilihan Opsi Multi-Jawaban (Centang semua kunci jawaban yang benar)'"></span>
                            </label>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Bentuk soal PG Kompleks">
                                <button type="button" class="btn btn-sm text-[0.68rem] py-1 px-2.5"
                                        :class="bentukPg2 === 'pgk' ? 'btn-primary' : 'btn-outline-primary'"
                                        :aria-pressed="bentukPg2 === 'pgk' ? 'true' : 'false'"
                                        @click="setBentukPg2('pgk')">
                                    <i class="bi bi-list-check me-1"></i>Multikunci
                                </button>
                                <button type="button" class="btn btn-sm text-[0.68rem] py-1 px-2.5"
                                        :class="bentukPg2 === 'pgkk' ? 'btn-primary' : 'btn-outline-primary'"
                                        :aria-pressed="bentukPg2 === 'pgkk' ? 'true' : 'false'"
                                        @click="setBentukPg2('pgkk')">
                                    <i class="bi bi-ui-checks me-1"></i>Benar / Salah
                                </button>
                            </div>
                        </div>

                        <p class="text-[0.7rem] text-slate-500 mb-2" x-show="bentukPg2 === 'pgk'">
                            Kunci terpilih: <strong x-text="selectedKeysPG2.length ? selectedKeysPG2.join(', ') : '—'"></strong>
                        </p>
                        <p class="text-[0.7rem] text-slate-500 mb-2" x-show="bentukPg2 === 'pgkk'" x-cloak>
                            Status terpilih: <strong x-text="ringkasanBenarSalah()"></strong>
                            <span class="text-rose-600 font-semibold ms-1" x-show="pernyataanTanpaStatus().length" x-cloak>
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                Belum ditandai: <span x-text="pernyataanTanpaStatus().join(', ')"></span>
                            </span>
                        </p>

                        <div class="space-y-3">
                            @foreach(['A','B','C','D','E'] as $idx => $huruf)
                                <div class="option-card-row p-3"
                                     x-show="{{ $idx }} < opsiCount"
                                     :aria-hidden="{{ $idx }} < opsiCount ? 'false' : 'true'"
                                     :class="{ 'is-selected-key': (bentukPg2 === 'pgk' && selectedKeysPG2.includes('{{ $huruf }}'))
                                         || (bentukPg2 === 'pgkk' && ['B','S'].includes(selectedBs['{{ $huruf }}'])) }">
                                    <div class="flex items-start gap-3">
                                        <div class="form-check mt-1" x-show="bentukPg2 === 'pgk'">
                                            <input type="checkbox" name="jawaban_benar_pg2[]" value="{{ $huruf }}"
                                                   class="form-check-input" id="kunci_pg2_{{ strtolower($huruf) }}"
                                                   :checked="selectedKeysPG2.includes('{{ $huruf }}')"
                                                   :disabled="{{ $idx }} >= opsiCount || bentukPg2 !== 'pgk'"
                                                   @change="toggleKeyPG2('{{ $huruf }}')"
                                                   style="width: 20px; height: 20px;">
                                        </div>
                                        <div class="pt-0.5" x-show="bentukPg2 === 'pgkk'" x-cloak>
                                            <select name="jawaban_pgkk[{{ $huruf }}]" id="bs_pgkk_{{ strtolower($huruf) }}"
                                                    class="form-select form-select-sm text-xs fw-bold"
                                                    style="width: 92px;"
                                                    aria-label="Status Benar atau Salah pernyataan {{ $huruf }}"
                                                    x-model="selectedBs['{{ $huruf }}']"
                                                    :disabled="{{ $idx }} >= opsiCount">
                                                <option value="">—</option>
                                                <option value="B">Benar</option>
                                                <option value="S">Salah</option>
                                            </select>
                                        </div>
                                        <div class="flex-1">
                                            <label class="font-bold text-slate-700 text-xs block mb-1" for="kunci_pg2_{{ strtolower($huruf) }}">
                                                <span x-text="bentukPg2 === 'pgkk' ? 'Pernyataan' : 'Pernyataan / Opsi'">Pernyataan / Opsi</span> {{ $huruf }}
                                            </label>
                                            <textarea name="options[{{ $huruf }}]" rows="2" class="form-control text-xs"
                                                      x-model="optionsMap['{{ $huruf }}']"
                                                      :disabled="{{ $idx }} >= opsiCount"
                                                      placeholder="Teks opsi / pernyataan {{ $huruf }}...">{{ $currentData['options'][$huruf] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="text-[0.68rem] text-slate-500 mt-2" x-show="bentukPg2 === 'pgkk'" x-cloak>
                            <i class="bi bi-info-circle me-1"></i>
                            Semua pernyataan yang terisi wajib diberi status; siswa menilai setiap baris Benar atau Salah,
                            dan nilai dihitung per baris yang cocok.
                        </div>
                    </div>

                    {{-- 3. Menjodohkan --}}
                    <div x-show="activeType === 3" x-cloak>
                        <label class="form-label font-bold text-slate-800 text-xs mb-2">
                            <i class="bi bi-shuffle me-1 text-primary"></i> Pasangan Kolom Kiri (Premis) dan Kolom Kanan (Jawaban)
                        </label>
                        <div class="space-y-2" id="matching-pairs-container">
                            <template x-for="(pasangan, m) in matchingPairs" :key="pasangan.id">
                                <div class="p-2.5 bg-slate-50 rounded-lg border">
                                    <div class="flex items-center justify-between mb-1.5">
                                        <span class="font-semibold text-slate-500 text-[0.7rem]">
                                            Pasangan <strong class="text-slate-700" x-text="m + 1"></strong>
                                        </span>
                                        <button type="button" class="btn btn-sm btn-outline-danger text-[0.68rem] py-0 px-1.5"
                                                :disabled="matchingPairs.length <= 1"
                                                @click="hapusPasangan(m)" title="Hapus baris pasangan ini">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3">
                                        <div>
                                            <span class="font-semibold text-slate-600 text-[0.7rem] block mb-1">Premis (Kiri):</span>
                                            <input type="text" name="matching_pairs[left][]" class="form-control form-control-sm text-xs"
                                                   x-model="pasangan.kiri" placeholder="Contoh: Ibukota Indonesia">
                                        </div>
                                        <div>
                                            <span class="font-semibold text-slate-600 text-[0.7rem] block mb-1">Jawaban Pasangan (Kanan):</span>
                                            <input type="text" name="matching_pairs[right][]" class="form-control form-control-sm text-xs"
                                                   x-model="pasangan.kanan" placeholder="Contoh: Nusantara">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary text-[0.7rem] mt-2 inline-flex items-center gap-1"
                                @click="tambahPasangan()">
                            <i class="bi bi-plus-lg"></i> Tambah Pasangan
                        </button>
                        <div class="text-[0.7rem] text-rose-600 font-semibold mt-1" x-show="pasanganSeparuh() > 0" x-cloak>
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <span x-text="pasanganSeparuh()"></span> baris baru berisi satu sisi. Baris begitu tidak akan disimpan sebagai pasangan.
                        </div>
                        <div class="text-[0.7rem] text-slate-500 mt-1">
                            <i class="bi bi-info-circle me-1"></i> Baris yang dikosongkan tidak akan disimpan sebagai pasangan.
                        </div>
                    </div>

                    {{-- 4. Isian Singkat --}}
                    <div x-show="activeType === 4" x-cloak>
                        <label class="form-label font-bold text-slate-800 text-xs mb-1" for="jawaban_isian">
                            <i class="bi bi-input-cursor-text me-1 text-primary"></i> Kunci Jawaban Benar (Isian Singkat) <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="jawaban_isian" id="jawaban_isian" class="form-control text-xs font-semibold"
                               placeholder="Ketik teks kunci jawaban persis di sini..."
                               x-model="jawabanIsian"
                               value="{{ $initialIsian }}">
                        <div class="text-[0.7rem] text-slate-500 mt-1">
                            <i class="bi bi-info-circle me-1"></i> Penilaian otomatis tidak sensitif huruf besar/kecil (case-insensitive).
                        </div>
                    </div>

                    {{-- 5. Esai / Uraian --}}
                    <div x-show="activeType === 5" x-cloak>
                        <label class="form-label font-bold text-slate-800 text-xs mb-1" for="rubrik">
                            <i class="bi bi-fonts me-1 text-primary"></i> Pedoman Penskoran / Rubrik Kunci Jawaban Esai
                        </label>
                        <textarea name="rubrik" id="rubrik" rows="6" class="form-control text-xs"
                                  x-model="rubrikText"
                                  placeholder="Ketik pedoman penilaian / poin-poin jawaban yang diharapkan di sini...">{{ $initialRubrik }}</textarea>
                    </div>

                </div>{{-- /Kolom Kanan --}}
            </div>{{-- /Grid 2 Kolom --}}

        </div>
    </div>

    {{-- Action Bar Editor — menempel di bawah agar selalu terjangkau --}}
    <div class="soal-action-bar">
        <div class="soal-action-group">
            <button type="button" class="btn btn-sm btn-outline-secondary inline-flex items-center gap-1 text-xs"
                    :disabled="activeNo <= 1"
                    @click="selectNumber(activeNo - 1)">
                <i class="bi bi-arrow-left"></i> Sebelumnya (No. <span x-text="activeNo - 1"></span>)
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary inline-flex items-center gap-1 text-xs"
                    :disabled="activeNo >= totalGrid"
                    @click="selectNumber(activeNo + 1)">
                Berikutnya (No. <span x-text="activeNo + 1"></span>) <i class="bi bi-arrow-right"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger inline-flex items-center gap-1 text-xs"
                    title="Mengosongkan isian editor pada nomor ini (perubahan baru tersimpan setelah Anda klik Simpan)"
                    @click="kosongkanForm()">
                <i class="bi bi-eraser"></i> Kosongkan Isian
            </button>
        </div>

        <div class="soal-action-group">
            <span class="text-[0.68rem] text-slate-500 inline-flex items-center gap-1" x-show="isDirty" x-cloak>
                <i class="bi bi-exclamation-circle-fill text-amber-500"></i> Ada perubahan belum disimpan
            </span>
            <button type="submit" class="btn btn-sm btn-primary inline-flex items-center gap-1 font-semibold text-xs px-3 shadow-sm"
                    :disabled="isSaving || isLocked">
                <i class="bi" :class="isSaving ? 'bi-arrow-repeat' : 'bi-save'"></i>
                <span x-text="isSaving ? 'Menyimpan...' : 'Simpan Soal'"></span>
            </button>
            <button type="button" class="btn btn-sm btn-success text-white inline-flex items-center gap-1 font-bold text-xs px-3 shadow-sm"
                    :disabled="isSaving || isLocked"
                    @click="saveCurrentSoal(true)">
                <i class="bi bi-arrow-right-circle"></i> Simpan &amp; Lanjut No. <span x-text="activeNo + 1"></span>
            </button>
        </div>
    </div>
</form>

{{-- ── 4. Modal Generate Soal AI — Wizard 2 Langkah (CI4 Parity) ───────────── --}}
<div class="modal-backdrop" x-show="aiModalOpen" x-cloak x-transition.opacity @click="aiModalOpen = false"></div>
<div class="modal" id="modalAiSoal" role="dialog" aria-modal="true" aria-labelledby="modalAiSoalTitle"
     x-show="aiModalOpen" x-cloak x-transition.opacity :class="aiModalOpen ? 'show' : ''"
     @click.self="aiModalOpen = false">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-3 px-4">
                <h6 class="modal-title font-bold text-sm text-white flex items-center gap-2" id="modalAiSoalTitle">
                    <i class="bi bi-robot text-lg"></i> Asisten Pembuat Soal AI
                    <span class="cbt-badge cbt-badge-secondary text-[0.68rem]" x-text="'Langkah ' + aiStep + ' / 2'"></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" @click="aiModalOpen = false" aria-label="Tutup"></button>
            </div>

            {{-- ── Langkah 1: Konfigurasi Permintaan ─────────────────────────── --}}
            <div class="modal-body p-4 text-xs space-y-3" x-show="aiStep === 1" x-cloak>
                <div>
                    <label class="form-label font-bold text-slate-700" for="ai_topic">Topik Materi / Indikator Soal <span class="text-danger">*</span></label>
                    <input type="text" id="ai_topic" class="form-control text-xs" placeholder="Contoh: Hukum Newton tentang Gerak dan Gravitasi">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="form-label font-bold text-slate-700" for="ai_stimulus">Tipe Stimulus</label>
                        <select id="ai_stimulus" class="form-select text-xs">
                            <option value="kasus_kontekstual">Kasus Kontekstual Dunia Nyata</option>
                            <option value="data_tabel">Tabel Data &amp; Statistik</option>
                            <option value="teks_narasi">Teks Informasi &amp; Narasi Ilmiah</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label font-bold text-slate-700" for="ai_difficulty">Tingkat Kesulitan</label>
                        <select id="ai_difficulty" class="form-select text-xs">
                            <option value="sedang">Sedang (Standar Nasional)</option>
                            <option value="mudah">Mudah (Dasar)</option>
                            <option value="sulit">Sukar / HOTS</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label font-bold text-slate-700" for="ai_jumlah">Jumlah Soal</label>
                        <select id="ai_jumlah" class="form-select text-xs">
                            <option value="1">1 butir</option>
                            <option value="2">2 butir</option>
                            <option value="3">3 butir</option>
                            <option value="4">4 butir</option>
                            <option value="5">5 butir</option>
                        </select>
                    </div>
                </div>
                <div class="row g-3" x-show="activeType === 2" x-cloak>
                    <div class="col-12">
                        <label class="form-label font-bold text-slate-700" for="ai_subtipe_pg2">Bentuk PG Kompleks</label>
                        <select id="ai_subtipe_pg2" class="form-select form-select-sm text-xs" x-model="aiSubtipePg2">
                            <option value="pgk">Multikunci — beberapa pernyataan ditandai sebagai kunci</option>
                            <option value="pgkk">Benar / Salah — setiap pernyataan dinilai B atau S</option>
                        </select>
                    </div>
                </div>
                <div class="p-3 bg-blue-50 text-blue-900 rounded-lg border border-blue-200">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    AI akan menyusun butir stimulus, pertanyaan, dan jawaban lengkap sesuai tipe soal yang sedang aktif
                    (<strong x-text="labelTipe(activeType, aiSubtipePg2)"></strong>),
                    lalu menampilkan pratinjau untuk Anda tinjau sebelum disimpan.
                </div>
            </div>

            {{-- ── Langkah 2: Pratinjau, Edit Inline & Pilih Sebelum Simpan ─── --}}
            <div class="modal-body p-4 text-xs" x-show="aiStep === 2" x-cloak>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3 p-2.5 bg-slate-50 rounded-lg border">
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary text-xs py-0.5 px-2" @click="aiToggleAll()">
                            <i class="bi bi-check2-square me-1"></i>
                            <span x-text="aiSelected.length === aiPreview.length ? 'Batal Pilih Semua' : 'Pilih Semua'"></span>
                        </button>
                        <span class="cbt-badge cbt-badge-primary text-[0.68rem]">
                            <span x-text="aiSelected.length"></span> / <span x-text="aiPreview.length"></span> butir dipilih
                        </span>
                    </div>
                    <span class="text-[0.7rem] text-slate-500">
                        <i class="bi bi-pencil-square me-1"></i> Teks dapat diedit langsung sebelum disimpan.
                    </span>
                </div>

                <template x-for="(item, idx) in aiPreview" :key="idx">
                    <div class="border rounded-lg p-3 mb-2.5 transition-colors"
                         :class="aiSelected.includes(idx) ? 'border-primary-500 bg-blue-50/40' : 'border-slate-200 bg-white'">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" class="form-check-input" :checked="aiSelected.includes(idx)" @change="aiToggleSelect(idx)">
                                <span class="font-bold text-slate-700">Butir <span x-text="idx + 1"></span></span>
                            </label>
                            <span class="cbt-badge cbt-badge-indigo text-[0.68rem]"
                                  x-text="labelTipe(aiGeneratedTipe, aiSubtipePg2)"></span>
                        </div>

                        {{-- Teks soal (HTML) --}}
                        <label class="text-[0.7rem] font-bold text-slate-500">Teks Soal / Stimulus</label>
                        <textarea class="form-control text-xs mt-1 mb-2" rows="4" x-model="item.soal"></textarea>

                        {{-- Tipe 1: Pilihan Ganda --}}
                        <template x-if="aiGeneratedTipe === 1">
                            <div class="space-y-1">
                                <template x-for="k in ['a','b','c','d','e']" :key="k">
                                    <div class="flex items-start gap-2">
                                        <input type="radio" class="form-check-input mt-1" :name="'ai_pg_' + idx"
                                               :value="k" x-model="item.jawaban" :title="'Tandai opsi ' + k.toUpperCase() + ' sebagai kunci'">
                                        <input type="text" class="form-control form-control-sm text-xs"
                                               x-model="item['opsi_' + k]" :placeholder="'Teks opsi ' + k.toUpperCase()">
                                    </div>
                                </template>
                                <div class="text-[0.7rem] text-slate-500 pt-1">
                                    Kunci terpilih: <strong class="text-primary-700" x-text="(item.jawaban || '-').toUpperCase()"></strong>
                                </div>
                            </div>
                        </template>

                        {{-- Tipe 2a: PG Kompleks multikunci --}}
                        <template x-if="aiGeneratedTipe === 2 && aiSubtipePg2 === 'pgk'">
                            <div class="space-y-1">
                                <template x-for="k in ['a','b','c','d','e']" :key="k">
                                    <div class="flex items-start gap-2">
                                        <input type="checkbox" class="form-check-input mt-1"
                                               :checked="(item.jawaban || []).includes(k)" @change="togglePreviewKey(item, k)"
                                               :title="'Tandai pernyataan ' + k.toUpperCase() + ' sebagai kunci'">
                                        <input type="text" class="form-control form-control-sm text-xs"
                                               x-model="item.opsi[k]" :placeholder="'Pernyataan ' + k.toUpperCase()">
                                    </div>
                                </template>
                                <div class="text-[0.7rem] text-slate-500 pt-1">
                                    Kunci terpilih:
                                    <strong class="text-primary-700" x-text="(item.jawaban || []).map(v => v.toUpperCase()).join(', ') || '-'"></strong>
                                </div>
                            </div>
                        </template>

                        {{-- Tipe 2b: PG Kompleks Benar/Salah per pernyataan --}}
                        <template x-if="aiGeneratedTipe === 2 && aiSubtipePg2 === 'pgkk'">
                            <div class="space-y-1">
                                <template x-for="k in ['a','b','c','d','e']" :key="k">
                                    <div class="flex items-center gap-2">
                                        <select class="form-select form-select-sm text-xs fw-bold" style="width: 92px;"
                                                :aria-label="'Status pernyataan ' + k.toUpperCase()"
                                                x-model="item.jawaban[k]">
                                            <option value="B">Benar</option>
                                            <option value="S">Salah</option>
                                        </select>
                                        <input type="text" class="form-control form-control-sm text-xs"
                                               x-model="item.opsi[k]" :placeholder="'Pernyataan ' + k.toUpperCase()">
                                    </div>
                                </template>
                                <div class="text-[0.7rem] text-slate-500 pt-1">
                                    Status:
                                    <strong class="text-primary-700"
                                            x-text="['a','b','c','d','e'].filter(k => item.opsi[k]).map(k => k.toUpperCase() + ' = ' + (item.jawaban[k] || '—')).join(', ') || '-'"></strong>
                                </div>
                            </div>
                        </template>

                        {{-- Tipe 3: Menjodohkan --}}
                        <template x-if="aiGeneratedTipe === 3">
                            <div class="space-y-1">
                                <template x-for="(pair, pi) in (item.pairs || [])" :key="pi">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[0.7rem] text-slate-400 w-4" x-text="pi + 1"></span>
                                        <input type="text" class="form-control form-control-sm text-xs" x-model="pair.kiri" placeholder="Sisi kiri (soal)">
                                        <i class="bi bi-arrow-right text-slate-400"></i>
                                        <input type="text" class="form-control form-control-sm text-xs" x-model="pair.kanan" placeholder="Sisi kanan (pasangan)">
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Tipe 4: Isian Singkat --}}
                        <template x-if="aiGeneratedTipe === 4">
                            <div>
                                <label class="text-[0.7rem] font-bold text-slate-500">Kunci Jawaban (satu kata)</label>
                                <input type="text" class="form-control form-control-sm text-xs mt-1" x-model="item.jawaban">
                            </div>
                        </template>

                        {{-- Tipe 5: Esai / Uraian --}}
                        <template x-if="aiGeneratedTipe === 5">
                            <div>
                                <label class="text-[0.7rem] font-bold text-slate-500">Uraian / Rubrik Jawaban</label>
                                <textarea class="form-control text-xs mt-1" rows="3" x-model="item.jawaban"></textarea>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="modal-footer py-2 px-4 bg-slate-50">
                <span class="me-auto text-[0.7rem] text-slate-400" x-show="isAiSaving">
                    <i class="bi bi-arrow-repeat me-1"></i> Menyimpan butir soal...
                </span>
                <button type="button" class="btn btn-sm btn-outline-secondary text-xs" @click="aiModalOpen = false">Batal</button>
                <template x-if="aiStep === 1">
                    <button type="button" class="btn btn-sm btn-primary inline-flex items-center gap-1 text-xs font-bold"
                            :disabled="isAiLoading" @click="generateAiQuestion()">
                        <i class="bi" :class="isAiLoading ? 'bi-arrow-repeat' : 'bi-stars'"></i>
                        <span x-text="isAiLoading ? 'Menyusun soal...' : 'Generate Soal'"></span>
                    </button>
                </template>
                <template x-if="aiStep === 2">
                    <div class="inline-flex items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary text-xs font-semibold" @click="aiStep = 1" :disabled="isAiSaving">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </button>
                        <button type="button" class="btn btn-sm btn-success text-white inline-flex items-center gap-1 text-xs font-bold"
                                :disabled="isAiSaving || aiSelected.length === 0" @click="aiSaveSelected()">
                            <i class="bi" :class="isAiSaving ? 'bi-arrow-repeat' : 'bi-save'"></i>
                            <span x-text="isAiSaving ? 'Menyimpan...' : ('Simpan ' + aiSelected.length + ' Butir Terpilih')"></span>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/summernote/summernote-lite.min.js') }}"></script>
<script src="{{ asset('assets/plugins/summernote/plugin/math/summernote-math.js') }}"></script>
<script>
    // ── Akses state Alpine pada root editor (bukan <body>) ──────────────────
    function getEditorData() {
        const el = document.getElementById('soalEditorRoot');
        if (!el || !window.Alpine || typeof Alpine.$data !== 'function') return null;
        try { return Alpine.$data(el); } catch (e) { return null; }
    }

    // Pencatatan perubahan hanya aktif setelah editor selesai diinisialisasi.
    let dirtyTrackingEnabled = false;
    // Menulis nilai secara programatis ke Summernote (mis. saat memuat butir lain)
    // juga memicu onChange, padahal itu bukan perubahan guru.
    let lacakPerubahanDitahan = false;
    function markDirty() {
        if (!dirtyTrackingEnabled || lacakPerubahanDitahan) return;
        const data = getEditorData();
        if (data) data.isDirty = true;
    }

    function tanpaLacak(jalankan) {
        lacakPerubahanDitahan = true;
        try {
            jalankan();
        } finally {
            // onChange dari Summernote tidak selalu jatuh pada handler yang sama,
            // jadi penahan dilepaskan setelah jeda singkat, bukan segera.
            window.setTimeout(function () { lacakPerubahanDitahan = false; }, 80);
        }
    }

    // ── Inisialisasi Summernote Lite dengan Fitur Upload Gambar & Rumus Math ──
    function uploadSummernoteImage(file, $editor) {
        const data = new FormData();
        data.append('file', file);
        data.append('_token', '{{ csrf_token() }}');

        $.ajax({
            url: '{{ route("cbt.question_banks.upload_image") }}',
            cache: false,
            contentType: false,
            processData: false,
            data: data,
            type: 'POST',
            success: function(res) {
                if (res.url || res.location) {
                    $editor.summernote('insertImage', res.url || res.location);
                } else {
                    cbtToast('error', 'Gagal mengunggah gambar.');
                }
            },
            error: function() {
                cbtToast('error', 'Error saat menghubungi server untuk upload gambar.');
            }
        });
    }

    function initSummernoteEditors() {
        const toolbarConfig = [
            ['font', ['bold', 'italic', 'underline', 'clear']],
            ['fontsize', ['fontsize']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['picture', 'math', 'link']],
            ['view', ['codeview']]
        ];

        // Editor Soal Utama (kolom kiri, dibuat tinggi agar seimbang dengan daftar opsi di kanan)
        $('#editor_soal').summernote({
            placeholder: 'Tulis stimulus atau teks pertanyaan di sini...',
            tabsize: 2,
            height: 420,
            toolbar: toolbarConfig,
            callbacks: {
                onChange: function() { markDirty(); },
                onImageUpload: function(files) {
                    uploadSummernoteImage(files[0], $('#editor_soal'));
                }
            }
        });

        // Editor Opsi Jawaban PG A s/d E
        ['a','b','c','d','e'].forEach(k => {
            const $el = $('#opsi_' + k);
            if ($el.length) {
                $el.summernote({
                    placeholder: 'Tulis teks opsi ' + k.toUpperCase() + ' di sini...',
                    tabsize: 2,
                    height: 70,
                    toolbar: [
                        ['font', ['bold', 'italic', 'underline', 'clear']],
                        ['insert', ['picture', 'math']]
                    ],
                    callbacks: {
                        onChange: function() { markDirty(); },
                        onImageUpload: function(files) {
                            uploadSummernoteImage(files[0], $el);
                        }
                    }
                });
            }
        });
    }

    // ── Helper baca/tulis nilai editor (Summernote atau textarea biasa) ─────
    function setEditorValue(selector, value) {
        const $el = $(selector);
        if (!$el.length) return;
        if ($el.next('.note-editor').length) {
            $el.summernote('code', value || '');
        } else {
            $el.val(value || '');
        }
    }

    function getEditorValue(selector) {
        const $el = $(selector);
        if (!$el.length) return '';
        return $el.next('.note-editor').length ? $el.summernote('code') : $el.val();
    }

    // ── Data semua butir soal (preload sekali, dipakai saat pindah nomor) ────
    const CBT_QUESTIONS = @json($preloadedQuestions);

    // ── Perbarui cache satu butir soal tanpa menghapus field yang tak dikirim ─
    // Respons simpan hanya membawa sebagian field; merge agar tipe soal,
    // pasangan menjodohkan, dan audio tidak hilang saat nomor itu dibuka lagi.
    function cacheQuestion(q) {
        if (!q || q.number === null || q.number === undefined) return;
        const key = String(q.number);
        CBT_QUESTIONS[key] = Object.assign({}, CBT_QUESTIONS[key] || {}, q);
    }

    // ── Terapkan data butir soal ke seluruh field sesuai tipenya ─────────────
    function applyQuestionToState(q, syncContent) {
        const data = getEditorData();
        if (!data) return;

        const type = Number(q.type || 1);
        // Kunci pgkk berupa peta huruf → B/S, bukan daftar; jangan dibungkus jadi
        // satu elemen atau dinormalkan ke huruf seperti kunci multikunci.
        const bentukPg2 = (type === 2 && String(q.subtipe || 'pgk') === 'pgkk') ? 'pgkk' : 'pgk';
        const kunciList = Array.isArray(q.answer_key)
            ? q.answer_key
            : (bentukPg2 === 'pgkk' || !q.answer_key ? [] : [q.answer_key]);

        data.activeType = type;
        data.bentukPg2 = bentukPg2;
        data.selectedBs = bentukPg2 === 'pgkk'
            ? Object.assign(data.kosongBenarSalah(), Array.isArray(q.answer_key) ? {} : (q.answer_key || {}))
            : data.kosongBenarSalah();
        data.selectedKeyPG   = (type === 1) ? String(kunciList[0] || '') : '';
        data.selectedKeysPG2 = (type === 2 && bentukPg2 === 'pgk') ? kunciList.map(String) : [];
        data.matchingPairs   = (type === 3) ? data.kePasangan(q) : [data.buatPasangan('', '')];
        data.jawabanIsian    = (type === 4) ? String(keys[0] || '') : '';
        data.rubrikText      = (type === 5) ? String(keys[0] || '') : '';
        data.optionsMap      = q.options || {};
        data.currentAudioUrl = q.audio_url || null;
        data.audioDihapus    = false;
        data.currentBloom    = q.bloom_level || 'C2';
        data.currentDifficulty = Number(q.difficulty || 2);
        data.currentWeight   = Number(q.weight || 1);
        data.currentTujuan   = Number(q.tujuan_id || 0);

        if (syncContent) {
            setEditorValue('#editor_soal', q.content || '');
            ['a','b','c','d','e'].forEach(k => {
                setEditorValue('#opsi_' + k, (q.options && q.options[k.toUpperCase()]) || '');
            });
        }
    }

    // ── Kosongkan seluruh field editor untuk butir soal baru ────────────────
    function clearEditorState() {
        const data = getEditorData();

        setEditorValue('#editor_soal', '');
        ['a','b','c','d','e'].forEach(k => setEditorValue('#opsi_' + k, ''));

        if (data) {
            data.selectedKeyPG   = '';
            data.selectedKeysPG2 = [];
            data.bentukPg2       = 'pgk';
            data.selectedBs      = data.kosongBenarSalah();
            data.matchingPairs   = [data.buatPasangan('', '')];
            data.jawabanIsian    = '';
            data.rubrikText      = '';
            data.optionsMap      = {};
            data.currentAudioUrl = null;
            data.audioDihapus    = false;
            data.currentTujuan   = 0;
            // Metadata ikut dinormalisasi: tanpa ini butir kosong mewarisi Bloom,
            // kesulitan, dan bobot dari butir yang barusan dibuka.
            data.currentBloom    = 'C2';
            data.currentDifficulty = 2;
            data.currentWeight   = 1;
        }
    }

    // ── Tampilkan Butir Soal Nomor Tertentu di Editor (instan, tanpa request) ─
    function loadQuestionData(no) {
        const q = CBT_QUESTIONS[String(no)] || null;

        tanpaLacak(function () {
            if (q) {
                applyQuestionToState(q, true);
            } else {
                clearEditorState();
            }
        });

        // Reset input file agar berkas lama tidak terbawa ke nomor berikutnya.
        const audioInput = document.getElementById('input_audio_file');
        if (audioInput) audioInput.value = '';

        const data = getEditorData();
        if (data) data.isDirty = false;
    }

    // ── Pemeriksaan lokal sebelum request simpan ─────────────────────────────
    // Aturan ini menyalin pemeriksaan server supaya guru mendapat pesan di layar,
    // bukan butir yang sudah pasti ditolak dikirim bolak-balik.
    function validasiSebelumSimpan(teksSoal) {
        const data = getEditorData();
        if (!data) return null;

        if ((teksSoal || '').replace(/<[^>]*>/g, '').trim() === '') {
            return 'Teks soal wajib diisi sebelum menyimpan.';
        }

        const tipe = Number(data.activeType);
        const batas = Number(data.opsiCount) || 5;

        if (tipe === 1) {
            if (!data.selectedKeyPG) {
                return 'Klik lingkaran huruf untuk menentukan kunci jawaban pilihan ganda.';
            }
            const huruf = 'ABCDE'.indexOf(String(data.selectedKeyPG).toUpperCase());
            if (huruf < 0 || huruf >= batas) {
                return 'Kunci jawaban harus berada dalam rentang A-' + 'ABCDE'[batas - 1] + '; bank soal ini punya ' + batas + ' opsi.';
            }
        } else if (tipe === 2) {
            if (data.bentukPg2 === 'pgkk') {
                // Aturan yang sama dengan server: setiap pernyataan terisi harus punya
                // status, dan dua baris adalah minimum butir Benar/Salah yang bermakna.
                if (data.jumlahPernyataanTerisi() < 2) {
                    return 'Soal Benar/Salah minimal memiliki 2 pernyataan yang terisi.';
                }
                const kurang = data.pernyataanTanpaStatus();
                if (kurang.length) {
                    return 'Tandai Benar atau Salah pada pernyataan ' + kurang.join(', ') + '.';
                }
            } else if (!data.selectedKeysPG2.length) {
                return 'Centang setidaknya satu kunci jawaban untuk PG Kompleks.';
            }
        } else if (tipe === 3) {
            const lengkap = data.matchingPairs.filter(p => (p.kiri || '').trim() !== '' && (p.kanan || '').trim() !== '');
            if (lengkap.length === 0) {
                return 'Isi setidaknya satu pasangan lengkap (premisi dan jawabannya).';
            }
            if (data.pasanganSeparuh() > 0) {
                return 'Ada baris menjodohkan yang hanya terisi satu sisi. Lengkapi atau hapus baris tersebut.';
            }
        } else if (tipe === 4) {
            if (!(data.jawabanIsian || '').trim()) {
                return 'Kunci jawaban isian singkat wajib diisi.';
            }
        }

        return null;
    }

    // ── Simpan Butir Soal via AJAX ──────────────────────────────────────────
    function saveCurrentSoal(advanceToNext = false) {
        const data = getEditorData();

        if (data && data.isLocked) {
            cbtToast('warning', 'Bank soal sedang dipakai ujian aktif, penyimpanan dinonaktifkan.');
            return;
        }

        const form = document.getElementById('formEditorSoal');
        const teksSoal = getEditorValue('#editor_soal');

        const pesanInvalid = validasiSebelumSimpan(teksSoal);
        if (pesanInvalid) {
            cbtToast('warning', pesanInvalid);
            return;
        }

        const formData = new FormData(form);

        // Sync Summernote content to FormData
        formData.set('soal', teksSoal);
        const batasOpsi = data ? (Number(data.opsiCount) || 5) : 5;
        ['a','b','c','d','e'].forEach((k, i) => {
            // Baris di luar jumlah opsi bank tetap ada di dalam form meski tak terlihat;
            // mengirimnya menghidupkan opsi yang tidak pernah ditawarkan ke siswa.
            if (i < batasOpsi) {
                formData.set('opsi_' + k, getEditorValue('#opsi_' + k));
            }
        });

        if (data) data.isSaving = true;

        const simpanEndpoint = '{{ route('cbt.question_banks.save_soal_ajax') }}';
        const kirimSimpan = (body) => fetch(simpanEndpoint, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: body
        }).then(r => r.json().then(res => ({ ok: r.ok, res })));

        // Semua efek penyimpanan (cache nomor, daftar lengkap, maju ke butir
        // berikutnya) lewat satu jalur supaya percobaan ulang setelah peringatan
        // duplikasi tidak punya salinan logika yang bisa berbeda.
        const pakaiHasilSimpan = (res) => {
            cbtToast('success', res.message);
            cacheQuestion(res.question);

            if (data && res.question) {
                // URL audio pada respons adalah satu-satunya jejak berkas yang barusan
                // diunggah. Tanpa disalin ke state, preview tetap menunjuk berkas lama
                // dan flag "hapus audio" masih aktif sehingga simpan berikutnya
                // menghapus berkas baru itu.
                data.currentAudioUrl = res.question.audio_url || null;
                data.audioDihapus = false;
                const inputAudio = document.getElementById('input_audio_file');
                if (inputAudio) inputAudio.value = '';
            }

            if (data && res.completed_numbers) {
                data.completedList = res.completed_numbers;
                data.incompleteList = res.incomplete_numbers;
            }
            if (data) data.isDirty = false;

            if (advanceToNext) {
                const nextNo = data.activeNo + 1;
                if (nextNo <= {{ $totalGrid }}) {
                    data.selectNumber(nextNo);
                } else {
                    cbtToast('info', 'Anda telah mencapai butir soal terakhir.');
                }
            }
        };

        const tampilkanKegagalan = (res) => {
            const pesan = res.message
                || (res.errors ? Object.values(res.errors).flat().join(' ') : '');
            cbtToast('error', pesan || 'Periksa kembali kelengkapan soal.');
        };

        kirimSimpan(formData)
        .then(({ ok, res }) => {
            if (data) data.isSaving = false;

            if (res.status === 'warning') {
                cbtConfirm(res.message, {
                    title: 'Peringatan Duplikasi',
                    icon: 'warning',
                    okText: 'Tetap Simpan'
                }).then(jadi => {
                    if (!jadi) return;

                    formData.set('confirm_duplikat', '1');
                    if (data) data.isSaving = true;

                    kirimSimpan(formData)
                        .then(({ ok: okUlang, res: resUlang }) => {
                            if (data) data.isSaving = false;

                            // Dulu percobaan ulang selalu toast sukses tanpa memeriksa
                            // jawaban server, jadi kegagalan tersimpan terlihat berhasil.
                            if (!okUlang || resUlang.status !== true) {
                                tampilkanKegagalan(resUlang);
                                return;
                            }

                            pakaiHasilSimpan(resUlang);
                        })
                        .catch(() => {
                            if (data) data.isSaving = false;
                            cbtToast('error', 'Gagal berkomunikasi dengan server.');
                        });
                });
                return;
            }

            if (!ok || res.status !== true) {
                tampilkanKegagalan(res);
                return;
            }

            pakaiHasilSimpan(res);
        })
        .catch(() => {
            if (data) data.isSaving = false;
            cbtToast('error', 'Gagal berkomunikasi dengan server.');
        });
    }

    // ── Kosongkan Isian Editor (bukan menghapus butir dari bank soal) ───────
    function kosongkanForm() {
        const data = getEditorData();
        const no = data ? data.activeNo : 1;

        cbtConfirm(`Kosongkan isian editor untuk soal nomor ${no}?`, {
            title: 'Kosongkan Isian',
            okText: 'Ya, Kosongkan'
        }).then(ok => {
            if (!ok) return;
            clearEditorState();
            markDirty();
            cbtToast('info', `Isian editor untuk soal nomor ${no} telah dikosongkan.`);
        });
    }

    // ── Generate Soal AI — Langkah 1: minta butir, lalu tampilkan pratinjau ──
    function generateAiQuestion() {
        const data = getEditorData();
        const topic = (document.getElementById('ai_topic').value || '').trim();

        if (!topic) {
            cbtToast('warning', 'Ketikkan topik materi atau indikator soal terlebih dahulu.');
            return;
        }

        const stimulus = document.getElementById('ai_stimulus')?.value || 'kasus_kontekstual';
        const diffVal = document.getElementById('ai_difficulty')?.value || 'sedang';
        const diffMap = { mudah: 1, sedang: 2, sulit: 3 };
        const jumlah = Math.max(1, Math.min(5, parseInt(document.getElementById('ai_jumlah')?.value || '1', 10) || 1));
        const activeTab = data ? data.activeType : 1;

        if (data) data.isAiLoading = true;

        fetch(`{{ route('cbt.question_banks.generate_ai') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                bank_id: {{ $bank->id }},
                topic: topic,
                tipe_soal: activeTab,
                subtipe_pg2: (activeTab === 2 && data) ? data.aiSubtipePg2 : 'pgk',
                tipe_stimulus: stimulus,
                tingkat_kesulitan: diffMap[diffVal] || 2,
                jumlah_soal: jumlah
            })
        })
        .then(r => r.json())
        .then(res => {
            if (data) data.isAiLoading = false;

            if (res.success && Array.isArray(res.preview) && res.preview.length > 0) {
                data.aiPreview = res.preview;
                data.aiGeneratedTipe = Number(res.tipe_soal || activeTab);
                data.aiSubtipePg2 = res.subtipe_pg2 || 'pgk';
                data.aiSelected = res.preview.map((_, i) => i);
                data.aiStep = 2;
                cbtToast('success', res.preview.length + ' butir soal berhasil disusun. Tinjau lalu simpan butir terpilih.');
            } else {
                cbtToast('error', res.message || 'Gagal menghasilkan butir soal AI.');
            }
        })
        .catch(() => {
            if (data) data.isAiLoading = false;
            cbtToast('error', 'Terjadi kesalahan jaringan saat memanggil asisten AI.');
        });
    }

    // ── Simpan butir soal AI terpilih ke bank soal, lalu muat ulang editor ──
    async function aiSaveSelected() {
        const data = getEditorData();
        if (!data) return;

        const picked = data.aiSelected.map(i => data.aiPreview[i]).filter(Boolean);
        if (picked.length === 0) {
            cbtToast('warning', 'Pilih minimal satu butir soal untuk disimpan.');
            return;
        }

        // Menyimpan butir AI menutup dengan muat ulang halaman; draf yang belum
        // disimpan di nomor aktif ikut hilang, jadi guru harus memutuskan sendiri.
        if (data.isDirty) {
            const lanjut = await cbtConfirm(
                'Butir No. ' + data.activeNo + ' masih punya perubahan belum disimpan. Menyimpan butir AI memuat ulang halaman dan membuang draf itu. Lanjutkan?',
                { title: 'Draf Belum Disimpan', icon: 'warning', okText: 'Ya, Buang Draf' }
            );
            if (!lanjut) return;
            data.isDirty = false;
        }

        data.isAiSaving = true;

        fetch(`{{ route('cbt.question_banks.save_ai_generated') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                bank_id: {{ $bank->id }},
                tipe_soal: data.aiGeneratedTipe,
                subtipe_pg2: data.aiSubtipePg2,
                nomor_soal: data.activeNo,
                replace_active: 0,
                generated: JSON.stringify(picked)
            })
        })
        .then(r => r.json())
        .then(res => {
            data.isAiSaving = false;

            if (res.success) {
                cbtToast('success', res.message || 'Butir soal AI berhasil disimpan.');
                data.aiModalOpen = false;
                data.isDirty = false;
                // Muat ulang agar palette nomor & cache butir soal sinkron.
                window.setTimeout(() => window.location.reload(), 800);
            } else {
                cbtToast('error', res.message || 'Gagal menyimpan butir soal AI.');
            }
        })
        .catch(() => {
            data.isAiSaving = false;
            cbtToast('error', 'Terjadi kesalahan jaringan saat menyimpan butir soal AI.');
        });
    }

    $(document).ready(function() {
        initSummernoteEditors();
        // Aktifkan pelacakan perubahan setelah inisialisasi editor selesai.
        window.setTimeout(function() {
            dirtyTrackingEnabled = true;
            const data = getEditorData();
            if (data) data.isDirty = false;
        }, 300);
    });

    // ── Peringatkan bila meninggalkan halaman dengan perubahan belum disimpan ─
    window.addEventListener('beforeunload', function(e) {
        const data = getEditorData();
        if (data && data.isDirty && !data.isSaving) {
            e.preventDefault();
            e.returnValue = '';
            return '';
        }
    });
</script>
@endpush
