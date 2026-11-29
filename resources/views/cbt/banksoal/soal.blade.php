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
            'stimulus'       => (string) ($q->stimulus ?? ''),
            'simulation_url' => (string) ($q->simulation_url ?? ''),
            'interaction_type' => (string) ($q->interaction_type ?? ''),
            'interaction_data' => $q->interaction_data,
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

    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink-strong shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpSm = 'rounded-lg border border-line-strong bg-surface px-2 py-1 text-xs text-ink-strong shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'font-bold text-ink-strong text-xs';
    $btnBase = 'inline-flex cursor-pointer items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-3 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-line-strong bg-surface px-3 py-1.5 text-ink-muted hover:bg-surface-muted hover:text-ink-strong focus-visible:ring-slate-400';
    $btnSoft = $btnBase.' border border-primary-500/40 bg-surface px-3 py-1.5 text-primary-600 dark:text-primary-400 hover:bg-primary-500/10 focus-visible:ring-primary-500';
    $btnDanger = $btnBase.' border border-red-300 dark:border-red-500/40 bg-surface px-3 py-1.5 text-red-600 dark:text-red-400 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';
    $btnDangerSm = $btnBase.' border border-red-300 dark:border-red-500/40 bg-surface px-1.5 py-0.5 text-red-600 dark:text-red-400 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';
    $btnSuccess = $btnBase.' bg-emerald-600 px-3 py-1.5 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $tabBase = 'inline-flex cursor-pointer items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-bold transition focus:outline-none focus-visible:ring-2';
    $tabOn = 'bg-primary-600 text-white shadow-sm focus-visible:ring-primary-500';
    $tabOff = 'border border-line-strong bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong focus-visible:ring-slate-400';
    $chk = 'h-4 w-4 rounded border-line-strong text-primary-600 focus:ring-primary-500';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 border-b border-line bg-surface-muted px-4 py-3';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold text-ink-strong';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong';
    $modalBody = 'p-4 text-xs';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-2';
@endphp

@section('title')Editor Soal - {{ $bank->code }}@endsection
@section('page-title', 'Editor Butir Soal')
@section('page-icon', 'ri-edit-box-line')
@section('page-subtitle')Penyusunan dan pengeditan interaktif butir soal paket {{ $bank->code }}@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/plugins/tinymce/skins/ui/oxide/skin.min.css') }}">
<style>
    /* TinyMCE polish agar selaras tema admin */
    .tox-tinymce {
        border: 1px solid var(--line-strong, #cbd5e1) !important;
        border-radius: 10px !important;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
        overflow: hidden;
        background-color: var(--surface, #ffffff) !important;
    }
    .tox .tox-toolbar,
    .tox .tox-toolbar__primary,
    .tox .tox-toolbar-overlord {
        background-color: var(--surface-muted, #f8fafc) !important;
        border-bottom: 1px solid var(--line, #e2e8f0) !important;
        padding: 3px 6px !important;
    }
    .tox .tox-toolbar__group {
        padding: 0 3px !important;
    }
    .tox .tox-tbtn {
        width: 27px !important;
        height: 27px !important;
        border-radius: 6px !important;
        color: var(--ink-strong, #334155) !important;
        margin: 0 1px !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
    }
    .tox .tox-tbtn:hover {
        background-color: var(--surface, #ffffff) !important;
    }
    .tox .tox-tbtn--enabled,
    .tox .tox-tbtn--enabled:hover {
        background-color: #eef2ff !important;
        color: #4f46e5 !important;
    }
    .tox .tox-tbtn svg {
        fill: currentColor;
    }
    .tox .tox-edit-area__iframe {
        background-color: var(--surface, #ffffff) !important;
    }
    .tox .tox-sidebar-wrap,
    .tox .tox-pop {
        border-radius: 10px !important;
    }
    /* Dialog math & popup lain: sudut & bayangan halus */
    .tox .tox-dialog,
    .tox .tox-menu,
    .tox .tox-pop__dialog {
        border-radius: 12px !important;
    }

    /* Palette Nomor — band ramping di dalam kartu editor */
    .soal-palette-band {
        background: var(--surface-muted, #f8fafc);
        border-bottom: 1px solid var(--line, #e2e8f0);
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
        border: 1px solid var(--line-strong, #cbd5e1);
        background-color: var(--surface, #ffffff);
        color: var(--ink-muted, #64748b);
        cursor: pointer;
        flex-shrink: 0;
    }
    .num-palette-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0, 0, 0, .08); }
    .num-palette-btn:focus-visible {
        outline: 2px solid var(--ynex-primary, #0b5fef);
        outline-offset: 2px;
    }
    .num-palette-btn.is-active {
        background-color: var(--ynex-primary, #0b5fef) !important;
        color: #ffffff !important;
        border-color: var(--ynex-primary, #0b5fef) !important;
        box-shadow: 0 0 0 3px rgba(11, 95, 239, .25);
    }
    .num-palette-btn.is-complete {
        background-color: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    html.dark .num-palette-btn.is-complete {
        background-color: rgba(16, 185, 129, 0.15);
        color: #6ee7b7;
        border-color: rgba(16, 185, 129, 0.35);
    }
    .num-palette-btn.is-incomplete {
        background-color: #fffbeb;
        color: #b45309;
        border-color: #fde68a;
    }
    html.dark .num-palette-btn.is-incomplete {
        background-color: rgba(245, 158, 11, 0.15);
        color: #fcd34d;
        border-color: rgba(245, 158, 11, 0.35);
    }
    .soal-progress {
        height: 6px;
        background: var(--line, #e2e8f0);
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
    html.dark .soal-dirty-badge {
        color: #fcd34d;
        background: rgba(245, 158, 11, 0.15);
        border-color: rgba(245, 158, 11, 0.35);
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
        background: var(--surface, #ffffff);
        border: 1px solid var(--line, #e2e8f0);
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
        border: 1px solid var(--line, #e2e8f0);
        background: var(--surface, #ffffff);
        transition: border-color 0.15s ease;
    }
    .option-card-row:hover { border-color: var(--line-strong, #cbd5e1); }
    .option-card-row.is-selected-key {
        border-color: #10b981;
        background-color: #f0fdf4;
    }
    html.dark .option-card-row.is-selected-key {
        border-color: rgba(16, 185, 129, 0.5);
        background-color: rgba(16, 185, 129, 0.08);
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
        border: 2px solid var(--line-strong, #cbd5e1);
        background-color: var(--surface, #ffffff);
        color: var(--ink-muted, #64748b);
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
    <div class="mb-3 flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300" role="alert">
        <i class="ri ri-lock-fill text-base mt-0.5"></i>
        <div>
            <strong>Bank soal sedang dipakai pada ujian yang aktif.</strong><br>
            Penyimpanan butir soal dinonaktifkan sementara untuk menjaga integritas naskah ujian.
            Nonaktifkan jadwal ujian terkait terlebih dahulu bila Anda perlu mengubah soal.
        </div>
    </div>
</template>

{{-- ── 1. Top Header Info Bar ─────────────────────────────────────────────── --}}
<x-admin::card class="mb-3" padding="p-0">
    <div class="px-4 py-2.5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="mb-0 flex items-center gap-2 text-base font-bold text-ink-strong">
                    <i class="ri ri-folder-open-line text-primary-600 dark:text-primary-400"></i>
                    {{ $bank->code }} &mdash; {{ $bank->subject?->name ?? 'Mata Pelajaran' }}
                    @if($bank->subtes_code && $bank->subtes_code !== 'GENERAL')
                        <x-admin::badge variant="primary" class="text-xs">
                            <i class="ri ri-flow-chart mr-1"></i> {{ $bank->subtes_code }}
                        </x-admin::badge>
                    @endif
                    <x-admin::badge :variant="($isLocked ?? false) ? 'warning' : 'success'" class="text-xs">
                        <i class="ri {{ ($isLocked ?? false) ? 'ri-lock-fill' : 'ri-lock-unlock-fill' }} mr-1"></i>
                        {{ ($isLocked ?? false) ? 'Terkunci' : 'Dapat Diedit' }}
                    </x-admin::badge>
                </h4>
                <div class="mt-0.5 text-[0.72rem] text-ink-muted">
                    Guru: <strong class="text-ink-strong">{{ $bank->teacher?->name ?? 'Admin / Umum' }}</strong> |
                    Tingkat: <strong class="text-ink-strong">Kelas {{ $bank->level ?? '-' }}</strong> |
                    KKM: <strong class="text-ink-strong">{{ $bank->kkm ?? 75 }}</strong>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('cbt.question_banks.detail', $bank->id) }}" class="{{ $btnGhost }}">
                    <i class="ri ri-arrow-left-line"></i> Kembali ke Detail
                </a>
                <button type="button" @click="aiResetModal()" class="{{ $btnSoft }}"
                        :disabled="isLocked">
                    <i class="ri ri-robot-line"></i> Buat Soal AI
                </button>
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── 2. Tab Selector 5 Tipe Soal ─────────────────────────────────────────── --}}
<x-admin::card class="mb-3" padding="p-0">
    <div class="p-2">
        <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Pilih tipe butir soal">
            <button type="button" role="tab" class="{{ $tabBase }}"
                    :aria-selected="activeType === 1 ? 'true' : 'false'"
                    :class="activeType === 1 ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    @click="selectType(1)">
                <i class="ri ri-checkbox-multiple-line mr-1"></i> 1. Pilihan Ganda (PG)
            </button>
            <button type="button" role="tab" class="{{ $tabBase }}"
                    :aria-selected="activeType === 2 ? 'true' : 'false'"
                    :class="activeType === 2 ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    @click="selectType(2)">
                <i class="ri ri-checkbox-line mr-1"></i> 2. PG Kompleks
                <span class="ml-1 opacity-75"
                      x-text="activeType === 2 && bentukPg2 === 'pgkk' ? '(B/S)' : '(Multi)'"></span>
            </button>
            <button type="button" role="tab" class="{{ $tabBase }}"
                    :aria-selected="activeType === 3 ? 'true' : 'false'"
                    :class="activeType === 3 ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    @click="selectType(3)">
                <i class="ri ri-shuffle-line mr-1"></i> 3. Menjodohkan
            </button>
            <button type="button" role="tab" class="{{ $tabBase }}"
                    :aria-selected="activeType === 4 ? 'true' : 'false'"
                    :class="activeType === 4 ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    @click="selectType(4)">
                <i class="ri ri-input-field mr-1"></i> 4. Isian Singkat
            </button>
            <button type="button" role="tab" class="{{ $tabBase }}"
                    :aria-selected="activeType === 5 ? 'true' : 'false'"
                    :class="activeType === 5 ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                    @click="selectType(5)">
                <i class="ri ri-font-size mr-1"></i> 5. Esai / Uraian
            </button>
        </div>
    </div>
</x-admin::card>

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

    <x-admin::card class="overflow-hidden" padding="p-0">
        {{-- Editor Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-surface-muted px-4 py-2.5">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-600 text-sm font-extrabold text-white shadow-sm"
                      x-text="activeNo"></span>
                <div>
                    <span class="text-sm font-bold text-ink-strong">Butir Soal Nomor <span x-text="activeNo"></span></span>
                    <x-admin::badge variant="primary" class="ml-2 text-[0.68rem]" x-text="'Tipe: ' + labelTipe(activeType, bentukPg2)"></x-admin::badge>
                    <span class="soal-dirty-badge ml-2" x-show="isDirty" x-cloak>
                        <i class="ri ri-error-warning-fill"></i> Belum disimpan
                    </span>
                </div>
            </div>

            {{-- Metadata Quick Controls --}}
            <div class="flex flex-wrap items-center gap-2 text-xs">
                {{-- Tingkat Kesulitan --}}
                <div class="flex items-center gap-1">
                    <span class="text-[0.7rem] font-semibold text-ink-muted">Kesulitan:</span>
                    <select name="kesulitan" class="{{ $inpSm }} w-auto" x-model="currentDifficulty">
                        <option value="1">Mudah</option>
                        <option value="2">Sedang</option>
                        <option value="3">Sukar / Sulit</option>
                    </select>
                </div>

                {{-- Taksonomi Bloom --}}
                <div class="flex items-center gap-1">
                    <span class="text-[0.7rem] font-semibold text-ink-muted">Bloom:</span>
                    <select name="bloom" class="{{ $inpSm }} w-auto" x-model="currentBloom">
                        @foreach($bloomLevels as $bCode => $bLabel)
                            <option value="{{ $bCode }}">{{ $bCode }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Bobot Nilai --}}
                <div class="flex items-center gap-1">
                    <span class="text-[0.7rem] font-semibold text-ink-muted">Bobot:</span>
                    <input type="number" step="0.1" name="bobot" class="{{ $inpSm }} w-[55px] text-center font-bold"
                           x-model="currentWeight">
                </div>

                {{-- Tujuan Pembelajaran --}}
                <div class="flex items-center gap-1">
                    <span class="text-[0.7rem] font-semibold text-ink-muted">TP:</span>
                    <select name="tujuan_pembelajaran_id" class="{{ $inpSm }} w-auto max-w-[220px]" x-model="currentTujuan">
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
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase text-ink-strong">
                    <i class="ri ri-grid-fill mr-1 text-primary-600 dark:text-primary-400"></i> Nomor Soal
                </span>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[0.68rem] text-ink-muted">
                    <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-fill text-slate-300 dark:text-slate-600"></i> Belum diisi</span>
                    <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-fill text-amber-500"></i> Belum ada kunci</span>
                    <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-fill text-emerald-500"></i> Selesai</span>
                    <span class="inline-flex items-center gap-1"><i class="ri ri-checkbox-blank-fill text-primary-600"></i> Aktif</span>
                    <span class="font-bold text-ink-strong">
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
        <div class="space-y-4 p-4 text-xs">

            {{-- Stimulus Audio Upload (Listening) --}}
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-surface-muted p-2.5">
                <div class="flex items-center gap-2">
                    <i class="ri ri-volume-up-fill text-lg text-primary-600 dark:text-primary-400"></i>
                    <div>
                        <span class="block text-xs font-bold text-ink-strong">Audio Stimulus (Listening / Bahasa)</span>
                        <span class="text-[0.68rem] text-ink-muted">Opsional: unggah file audio (.mp3, .wav) untuk butir soal listening.</span>
                        <span class="block text-[0.68rem] font-semibold text-rose-600 dark:text-rose-400" x-show="audioDihapus" x-cloak>
                            <i class="ri ri-error-warning-fill mr-1"></i> Audio lama akan dihapus saat butir ini disimpan.
                            <button type="button" class="underline" @click="toggleHapusAudio()">Batalkan</button>
                        </span>
                    </div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    <div class="flex items-center gap-1">
                        <input type="file" name="audio_file" id="input_audio_file" accept="audio/*" class="{{ $inpSm }} max-w-[200px]">
                        <button type="button" class="{{ $btnDangerSm }} shrink-0"
                                x-show="currentAudioUrl" x-cloak @click="toggleHapusAudio()"
                                title="Hapus audio yang tertaut pada butir ini (baru berlaku setelah Simpan)">
                            <i class="ri ri-delete-bin-line"></i>
                        </button>
                    </div>
                    <audio x-show="currentAudioUrl" :src="currentAudioUrl" controls preload="none"
                           class="mt-1 h-[30px] max-w-[250px]"></audio>
                </div>
            </div>

            {{-- ── Tata Letak 2 Kolom (CI4 Parity): kiri soal, kanan opsi jawaban ── --}}
            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-12">

                {{-- Kolom Kiri: Teks Stimulus & Pertanyaan --}}
                <div class="lg:col-span-7">
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <label for="editor_soal" class="{{ $lbl }} mb-0">
                            <i class="ri ri-article-line mr-1 text-primary-600 dark:text-primary-400"></i> Teks Stimulus &amp; Pertanyaan Soal <span class="text-red-600">*</span>
                        </label>
                        <span class="text-[0.68rem] text-ink-muted">Dukungan format HTML, gambar, rumus KaTeX / Math.</span>
                    </div>
                    <details class="mb-2 rounded-lg border border-line bg-surface-muted p-2">
                        <summary class="cursor-pointer text-xs font-bold text-ink-muted hover:text-ink-strong">Stimulus bersama (item set / AKM) — opsional</summary>
                        <textarea id="editor_stimulus" name="stimulus" rows="4" class="{{ $inp }} mt-2 text-xs" placeholder="Teks/tabel/grafik stimulus yang dibagikan ke beberapa butir...">{{ $currentData['stimulus'] ?? '' }}</textarea>
                    </details>
                    <details class="mb-2 rounded-lg border border-line bg-surface-muted p-2">
                        <summary class="cursor-pointer text-xs font-bold text-ink-muted hover:text-ink-strong">Simulasi interaktif (STEM) — opsional</summary>
                        <input id="editor_simulation_url" name="simulation_url" type="url" class="{{ $inp }} mt-2 text-xs" placeholder="https://phet.colorado.edu/..." value="{{ $currentData['simulation_url'] ?? '' }}">
                        <p class="mt-1 text-[0.65rem] text-ink-muted">URL simulasi (PhET, virtual lab) yang akan disematkan pada butir.</p>
                    </details>
                    <details class="mb-2 rounded-lg border border-line bg-surface-muted p-2">
                        <summary class="cursor-pointer text-xs font-bold text-ink-muted hover:text-ink-strong">Butir interaktif AKM (hotspot / number line) — opsional</summary>
                        <label class="mt-2 block text-[0.65rem] font-bold text-ink-muted">Tipe interaktif</label>
                        <select id="editor_interaction_type" name="interaction_type" class="{{ $inp }} mt-1 text-xs">
                            <option value="">(tidak interaktif)</option>
                            <option value="hotspot" {{ ($currentData['interaction_type'] ?? '') === 'hotspot' ? 'selected' : '' }}>Hotspot (klik pada gambar)</option>
                            <option value="numberline" {{ ($currentData['interaction_type'] ?? '') === 'numberline' ? 'selected' : '' }}>Number line</option>
                        </select>
                        <label class="mt-2 block text-[0.65rem] font-bold text-ink-muted">Data interaktif (JSON)</label>
                        <textarea id="editor_interaction_data" name="interaction_data" rows="4" class="{{ $inp }} mt-1 text-xs font-mono" placeholder='{"image_url":"...","regions":[{"id":"r1","shape":"rect","coords":[10,10,100,100]}],"correct_region":"r1"}'>{{ is_array($currentData['interaction_data'] ?? null) ? json_encode($currentData['interaction_data']) : ($currentData['interaction_data'] ?? '') }}</textarea>
                        <p class="mt-1 text-[0.65rem] text-ink-muted">Hotspot: image_url, regions, correct_region. Number line: min, max, step, correct_value, tolerance.</p>
                    </details>
                    <textarea id="editor_soal" name="soal" rows="7" class="{{ $inp }} text-xs" placeholder="Ketik teks pertanyaan atau stimulus soal di sini...">{{ $currentData['content'] ?? '' }}</textarea>
                </div>

                {{-- Kolom Kanan: Opsi / Kunci Jawaban (DYNAMIC ANSWERS SECTION) --}}
                <div class="lg:col-span-5">

                    {{-- 1. Pilihan Ganda (PG) --}}
                    <div x-show="activeType === 1">
                        <label class="{{ $lbl }} mb-2 flex flex-wrap items-center justify-between gap-1">
                            <span><i class="ri ri-checkbox-multiple-line mr-1 text-primary-600 dark:text-primary-400"></i> Pilihan Opsi Jawaban (Klik lingkaran untuk memilih kunci benar)</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400" x-show="selectedKeyPG">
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
                                        <button type="button" class="key-circle-btn mt-1 shrink-0"
                                                :class="{ 'active': selectedKeyPG === '{{ $huruf }}' }"
                                                :aria-pressed="selectedKeyPG === '{{ $huruf }}' ? 'true' : 'false'"
                                                :disabled="{{ $idx }} >= opsiCount"
                                                @click="setKeyPG('{{ $huruf }}')"
                                                title="Jadikan Kunci Jawaban Benar">
                                            {{ $huruf }}
                                        </button>
                                        <div class="flex-1">
                                            <div class="mb-1 flex items-center justify-between">
                                                <span class="text-xs font-bold text-ink-strong">Pilihan {{ $huruf }}</span>
                                                <span class="text-[0.68rem] font-bold text-emerald-600 dark:text-emerald-400" x-show="selectedKeyPG === '{{ $huruf }}'">
                                                    <i class="ri ri-checkbox-circle-fill mr-1"></i> KUNCI BENAR
                                                </span>
                                            </div>
                                            <textarea name="opsi_{{ strtolower($huruf) }}" id="opsi_{{ strtolower($huruf) }}" rows="2"
                                                      class="{{ $inp }} text-xs"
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
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <label class="{{ $lbl }} mb-0">
                                <i class="ri ri-checkbox-line mr-1 text-primary-600 dark:text-primary-400"></i>
                                <span x-text="bentukPg2 === 'pgkk'
                                    ? 'Pernyataan Benar / Salah (tentukan status setiap baris)'
                                    : 'Pilihan Opsi Multi-Jawaban (Centang semua kunci jawaban yang benar)'"></span>
                            </label>
                            <div class="inline-flex overflow-hidden rounded-lg border border-line-strong" role="group" aria-label="Bentuk soal PG Kompleks">
                                <button type="button" class="cursor-pointer px-2.5 py-1 text-[0.68rem] font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        :class="bentukPg2 === 'pgk' ? 'bg-primary-600 text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong'"
                                        :aria-pressed="bentukPg2 === 'pgk' ? 'true' : 'false'"
                                        @click="setBentukPg2('pgk')">
                                    <i class="ri ri-list-check mr-1"></i>Multikunci
                                </button>
                                <button type="button" class="cursor-pointer px-2.5 py-1 text-[0.68rem] font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                        :class="bentukPg2 === 'pgkk' ? 'bg-primary-600 text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong'"
                                        :aria-pressed="bentukPg2 === 'pgkk' ? 'true' : 'false'"
                                        @click="setBentukPg2('pgkk')">
                                    <i class="ri ri-checkbox-multiple-line mr-1"></i>Benar / Salah
                                </button>
                            </div>
                        </div>

                        <p class="mb-2 text-[0.7rem] text-ink-muted" x-show="bentukPg2 === 'pgk'">
                            Kunci terpilih: <strong class="text-ink-strong" x-text="selectedKeysPG2.length ? selectedKeysPG2.join(', ') : '—'"></strong>
                        </p>
                        <p class="mb-2 text-[0.7rem] text-ink-muted" x-show="bentukPg2 === 'pgkk'" x-cloak>
                            Status terpilih: <strong class="text-ink-strong" x-text="ringkasanBenarSalah()"></strong>
                            <span class="ml-1 font-semibold text-rose-600 dark:text-rose-400" x-show="pernyataanTanpaStatus().length" x-cloak>
                                <i class="ri ri-error-warning-fill mr-1"></i>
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
                                        <div class="mt-1" x-show="bentukPg2 === 'pgk'">
                                            <input type="checkbox" name="jawaban_benar_pg2[]" value="{{ $huruf }}"
                                                   class="{{ $chk }} h-5 w-5" id="kunci_pg2_{{ strtolower($huruf) }}"
                                                   :checked="selectedKeysPG2.includes('{{ $huruf }}')"
                                                   :disabled="{{ $idx }} >= opsiCount || bentukPg2 !== 'pgk'"
                                                   @change="toggleKeyPG2('{{ $huruf }}')">
                                        </div>
                                        <div class="pt-0.5" x-show="bentukPg2 === 'pgkk'" x-cloak>
                                            <select name="jawaban_pgkk[{{ $huruf }}]" id="bs_pgkk_{{ strtolower($huruf) }}"
                                                    class="{{ $inpSm }} w-[92px] font-bold"
                                                    aria-label="Status Benar atau Salah pernyataan {{ $huruf }}"
                                                    x-model="selectedBs['{{ $huruf }}']"
                                                    :disabled="{{ $idx }} >= opsiCount">
                                                <option value="">—</option>
                                                <option value="B">Benar</option>
                                                <option value="S">Salah</option>
                                            </select>
                                        </div>
                                        <div class="flex-1">
                                            <label class="mb-1 block text-xs font-bold text-ink-strong" for="kunci_pg2_{{ strtolower($huruf) }}">
                                                <span x-text="bentukPg2 === 'pgkk' ? 'Pernyataan' : 'Pernyataan / Opsi'">Pernyataan / Opsi</span> {{ $huruf }}
                                            </label>
                                            <textarea name="options[{{ $huruf }}]" id="opsi2_{{ strtolower($huruf) }}" rows="2" class="{{ $inp }} text-xs"
                                                      x-model="optionsMap['{{ $huruf }}']"
                                                      :disabled="{{ $idx }} >= opsiCount"
                                                      placeholder="Teks opsi / pernyataan {{ $huruf }}...">{{ $currentData['options'][$huruf] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-2 text-[0.68rem] text-ink-muted" x-show="bentukPg2 === 'pgkk'" x-cloak>
                            <i class="ri ri-information-line mr-1"></i>
                            Semua pernyataan yang terisi wajib diberi status; siswa menilai setiap baris Benar atau Salah,
                            dan nilai dihitung per baris yang cocok.
                        </div>
                    </div>

                    {{-- 3. Menjodohkan --}}
                    <div x-show="activeType === 3" x-cloak>
                        <label class="{{ $lbl }} mb-2">
                            <i class="ri ri-shuffle-line mr-1 text-primary-600 dark:text-primary-400"></i> Pasangan Kolom Kiri (Premis) dan Kolom Kanan (Jawaban)
                        </label>
                        <div class="space-y-2" id="matching-pairs-container">
                            <template x-for="(pasangan, m) in matchingPairs" :key="pasangan.id">
                                <div class="rounded-lg border border-line bg-surface-muted p-2.5">
                                    <div class="mb-1.5 flex items-center justify-between">
                                        <span class="text-[0.7rem] font-semibold text-ink-muted">
                                            Pasangan <strong class="text-ink-strong" x-text="m + 1"></strong>
                                        </span>
                                        <button type="button" class="{{ $btnDangerSm }}"
                                                :disabled="matchingPairs.length <= 1"
                                                @click="hapusPasangan(m)" title="Hapus baris pasangan ini">
                                            <i class="ri ri-delete-bin-line"></i> Hapus
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 gap-3 xl:grid-cols-2">
                                        <div>
                                            <span class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Premis (Kiri):</span>
                                            <textarea name="matching_pairs[left][]" rows="2" class="{{ $inpSm }} tp-pair-field w-full"
                                                   x-model="pasangan.kiri" placeholder="Contoh: Ibukota Indonesia"></textarea>
                                        </div>
                                        <div>
                                            <span class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Jawaban Pasangan (Kanan):</span>
                                            <textarea name="matching_pairs[right][]" rows="2" class="{{ $inpSm }} tp-pair-field w-full"
                                                   x-model="pasangan.kanan" placeholder="Contoh: Nusantara"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button type="button" class="{{ $btnSoft }} mt-2"
                                @click="tambahPasangan()">
                            <i class="ri ri-add-line"></i> Tambah Pasangan
                        </button>
                        <div class="mt-1 text-[0.7rem] font-semibold text-rose-600 dark:text-rose-400" x-show="pasanganSeparuh() > 0" x-cloak>
                            <i class="ri ri-error-warning-fill mr-1"></i>
                            <span x-text="pasanganSeparuh()"></span> baris baru berisi satu sisi. Baris begitu tidak akan disimpan sebagai pasangan.
                        </div>
                        <div class="mt-1 text-[0.7rem] text-ink-muted">
                            <i class="ri ri-information-line mr-1"></i> Baris yang dikosongkan tidak akan disimpan sebagai pasangan.
                        </div>
                    </div>

                    {{-- 4. Isian Singkat --}}
                    <div x-show="activeType === 4" x-cloak>
                        <label class="{{ $lbl }} mb-1" for="jawaban_isian">
                            <i class="ri ri-input-field mr-1 text-primary-600 dark:text-primary-400"></i> Kunci Jawaban Benar (Isian Singkat) <span class="text-red-600">*</span>
                        </label>
                        <input type="text" name="jawaban_isian" id="jawaban_isian" class="{{ $inp }} text-xs font-semibold"
                               placeholder="Ketik teks kunci jawaban persis di sini..."
                               x-model="jawabanIsian"
                               value="{{ $initialIsian }}">
                        <div class="mt-1 text-[0.7rem] text-ink-muted">
                            <i class="ri ri-information-line mr-1"></i> Penilaian otomatis tidak sensitif huruf besar/kecil (case-insensitive).
                        </div>
                    </div>

                    {{-- 5. Esai / Uraian --}}
                    <div x-show="activeType === 5" x-cloak>
                        <label class="{{ $lbl }} mb-1" for="rubrik">
                            <i class="ri ri-font-size mr-1 text-primary-600 dark:text-primary-400"></i> Pedoman Penskoran / Rubrik Kunci Jawaban Esai
                        </label>
                        <textarea name="rubrik" id="rubrik" rows="6" class="{{ $inp }} text-xs"
                                  x-model="rubrikText"
                                  placeholder="Ketik pedoman penilaian / poin-poin jawaban yang diharapkan di sini...">{{ $initialRubrik }}</textarea>
                    </div>

                </div>{{-- /Kolom Kanan --}}
            </div>{{-- /Grid 2 Kolom --}}

        </div>
    </x-admin::card>

    {{-- Action Bar Editor — menempel di bawah agar selalu terjangkau --}}
    <div class="soal-action-bar">
        <div class="soal-action-group">
            <button type="button" class="{{ $btnGhost }}"
                    :disabled="activeNo <= 1"
                    @click="selectNumber(activeNo - 1)">
                <i class="ri ri-arrow-left-line"></i> Sebelumnya (No. <span x-text="activeNo - 1"></span>)
            </button>
            <button type="button" class="{{ $btnGhost }}"
                    :disabled="activeNo >= totalGrid"
                    @click="selectNumber(activeNo + 1)">
                Berikutnya (No. <span x-text="activeNo + 1"></span>) <i class="ri ri-arrow-right-line"></i>
            </button>
            <button type="button" class="{{ $btnDanger }}"
                    title="Mengosongkan isian editor pada nomor ini (perubahan baru tersimpan setelah Anda klik Simpan)"
                    @click="kosongkanForm()">
                <i class="ri ri-eraser-line"></i> Kosongkan Isian
            </button>
        </div>

        <div class="soal-action-group">
            <span class="inline-flex items-center gap-1 text-[0.68rem] text-ink-muted" x-show="isDirty" x-cloak>
                <i class="ri ri-error-warning-fill text-amber-500"></i> Ada perubahan belum disimpan
            </span>
            <button type="submit" class="{{ $btnPrimary }}"
                    :disabled="isSaving || isLocked">
                <i class="ri" :class="isSaving ? 'ri-refresh-line' : 'ri-save-line'"></i>
                <span x-text="isSaving ? 'Menyimpan...' : 'Simpan Soal'"></span>
            </button>
            <button type="button" class="{{ $btnSuccess }}"
                    :disabled="isSaving || isLocked"
                    @click="saveCurrentSoal(true)">
                <i class="ri ri-arrow-right-circle-line"></i> Simpan &amp; Lanjut No. <span x-text="activeNo + 1"></span>
            </button>
        </div>
    </div>
</form>

{{-- ── 4. Modal Generate Soal AI — Wizard 2 Langkah (CI4 Parity) ───────────── --}}
<div id="modalAiSoal" role="dialog" aria-modal="true" aria-labelledby="modalAiSoalTitle" tabindex="-1"
     x-show="aiModalOpen" x-cloak class="{{ $modalOverlay }}"
     @click.self="aiModalOpen = false" @keydown.escape.window="aiModalOpen = false">
    <div class="{{ $modalPanel }} flex max-h-[90vh] flex-col transition-all duration-200"
         :class="aiStep === 1 ? 'max-w-2xl' : 'max-w-4xl'">
        <div class="{{ $modalHead }} shrink-0 px-5 py-3.5">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/10 text-primary-600 dark:text-primary-400">
                    <i class="ri ri-star-smile-line text-base"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h6 class="{{ $modalTitle }}" id="modalAiSoalTitle">Asisten Pembuat Soal AI</h6>
                        <x-admin::badge variant="primary" class="text-[0.68rem]" x-text="'Langkah ' + aiStep + ' / 2'"></x-admin::badge>
                    </div>
                    <p class="mt-0.5 text-[0.72rem] text-ink-muted"
                       x-text="aiStep === 1 ? 'Atur topik materi, stimulus, dan tingkat kesulitan soal yang akan dibuat.' : 'Tinjau, sunting, dan pilih butir soal sebelum disimpan ke bank soal.'"></p>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="aiModalOpen = false" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            {{-- ── Langkah 1: Konfigurasi Permintaan ─────────────────────────── --}}
            <div class="space-y-4 p-5 text-xs" x-show="aiStep === 1" x-cloak>
                <div>
                    <label class="{{ $lbl }} mb-1.5 block" for="ai_topic">
                        Topik Materi / Indikator Soal <span class="text-red-600">*</span>
                    </label>
                    <input type="text" id="ai_topic" class="{{ $inp }}"
                           placeholder="Contoh: Hukum Newton tentang Gerak dan Gravitasi">
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                    <div>
                        <label class="{{ $lbl }} mb-1.5 block" for="ai_stimulus">Tipe Stimulus</label>
                        <select id="ai_stimulus" class="{{ $inp }}">
                            <option value="kasus_kontekstual">Kasus Kontekstual Dunia Nyata</option>
                            <option value="data_tabel">Tabel Data &amp; Statistik</option>
                            <option value="teks_narasi">Teks Informasi &amp; Narasi Ilmiah</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }} mb-1.5 block" for="ai_difficulty">Tingkat Kesulitan</label>
                        <select id="ai_difficulty" class="{{ $inp }}">
                            <option value="sedang">Sedang (Standar Nasional)</option>
                            <option value="mudah">Mudah (Dasar)</option>
                            <option value="sulit">Sukar / HOTS</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }} mb-1.5 block" for="ai_jumlah">Jumlah Soal</label>
                        <select id="ai_jumlah" class="{{ $inp }}">
                            <option value="1">1 butir</option>
                            <option value="2">2 butir</option>
                            <option value="3">3 butir</option>
                            <option value="4">4 butir</option>
                            <option value="5">5 butir</option>
                        </select>
                    </div>
                </div>

                <div x-show="activeType === 2" x-cloak>
                    <label class="{{ $lbl }} mb-1.5 block" for="ai_subtipe_pg2">Bentuk PG Kompleks</label>
                    <select id="ai_subtipe_pg2" class="{{ $inp }}" x-model="aiSubtipePg2">
                        <option value="pgk">Multikunci — beberapa pernyataan ditandai sebagai kunci</option>
                        <option value="pgkk">Benar / Salah — setiap pernyataan dinilai B atau S</option>
                    </select>
                </div>

                <div class="flex items-start gap-2.5 rounded-xl border border-primary-500/20 bg-primary-500/5 p-3.5 text-xs leading-relaxed text-ink-strong">
                    <i class="ri ri-information-fill mt-0.5 shrink-0 text-sm text-primary-600 dark:text-primary-400"></i>
                    <div>
                        AI akan menyusun butir stimulus, pertanyaan, dan jawaban lengkap sesuai tipe soal yang sedang aktif
                        (<strong class="text-primary-600 dark:text-primary-400" x-text="labelTipe(activeType, aiSubtipePg2)"></strong>),
                        lalu menampilkan pratinjau untuk Anda tinjau sebelum disimpan.
                    </div>
                </div>
            </div>

            {{-- ── Langkah 2: Pratinjau, Edit Inline & Pilih Sebelum Simpan ─── --}}
            <div class="space-y-3 p-5 text-xs" x-show="aiStep === 2" x-cloak>
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-surface-muted px-3.5 py-2.5">
                    <div class="flex items-center gap-2">
                        <button type="button" class="{{ $btnGhost }}" @click="aiToggleAll()">
                            <i class="ri ri-checkbox-line mr-1"></i>
                            <span x-text="aiSelected.length === aiPreview.length ? 'Batal Pilih Semua' : 'Pilih Semua'"></span>
                        </button>
                        <x-admin::badge variant="primary" class="text-[0.68rem]">
                            <span x-text="aiSelected.length"></span> / <span x-text="aiPreview.length"></span> butir dipilih
                        </x-admin::badge>
                    </div>
                    <span class="text-[0.72rem] text-ink-muted">
                        <i class="ri ri-edit-box-line mr-1"></i> Teks dapat diedit langsung sebelum disimpan.
                    </span>
                </div>

                <template x-for="(item, idx) in aiPreview" :key="idx">
                    <div class="rounded-xl border p-4 transition-colors"
                         :class="aiSelected.includes(idx) ? 'border-primary-500 bg-primary-500/5' : 'border-line bg-surface'">
                        <div class="mb-2.5 flex items-center justify-between gap-2">
                            <label class="flex cursor-pointer items-center gap-2">
                                <input type="checkbox" class="{{ $chk }}" :checked="aiSelected.includes(idx)" @change="aiToggleSelect(idx)">
                                <span class="text-xs font-bold text-ink-strong">Butir <span x-text="idx + 1"></span></span>
                            </label>
                            <x-admin::badge variant="primary" class="text-[0.68rem]" x-text="labelTipe(aiGeneratedTipe, aiSubtipePg2)"></x-admin::badge>
                        </div>

                        {{-- Teks soal (HTML) --}}
                        <label class="text-[0.7rem] font-bold text-ink-muted">Teks Soal / Stimulus</label>
                        <textarea class="{{ $inp }} mt-1 mb-3 text-xs" rows="4" x-model="item.soal"></textarea>

                        {{-- Tipe 1: Pilihan Ganda --}}
                        <template x-if="aiGeneratedTipe === 1">
                            <div class="space-y-1.5">
                                <template x-for="k in ['a','b','c','d','e']" :key="k">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" class="{{ $chk }}" :name="'ai_pg_' + idx"
                                               :value="k" x-model="item.jawaban" :title="'Tandai opsi ' + k.toUpperCase() + ' sebagai kunci'">
                                        <span class="w-4 text-center text-[0.7rem] font-bold text-ink-muted" x-text="k.toUpperCase()"></span>
                                        <input type="text" class="{{ $inpSm }} w-full"
                                               x-model="item['opsi_' + k]" :placeholder="'Teks opsi ' + k.toUpperCase()">
                                    </div>
                                </template>
                                <div class="pt-1 text-[0.7rem] text-ink-muted">
                                    Kunci terpilih: <strong class="text-primary-600 dark:text-primary-400" x-text="(item.jawaban || '-').toUpperCase()"></strong>
                                </div>
                            </div>
                        </template>

                        {{-- Tipe 2a: PG Kompleks multikunci --}}
                        <template x-if="aiGeneratedTipe === 2 && aiSubtipePg2 === 'pgk'">
                            <div class="space-y-1.5">
                                <template x-for="k in ['a','b','c','d','e']" :key="k">
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" class="{{ $chk }}"
                                               :checked="(item.jawaban || []).includes(k)" @change="togglePreviewKey(item, k)"
                                               :title="'Tandai pernyataan ' + k.toUpperCase() + ' sebagai kunci'">
                                        <span class="w-4 text-center text-[0.7rem] font-bold text-ink-muted" x-text="k.toUpperCase()"></span>
                                        <input type="text" class="{{ $inpSm }} w-full"
                                               x-model="item.opsi[k]" :placeholder="'Pernyataan ' + k.toUpperCase()">
                                    </div>
                                </template>
                                <div class="pt-1 text-[0.7rem] text-ink-muted">
                                    Kunci terpilih:
                                    <strong class="text-primary-600 dark:text-primary-400" x-text="(item.jawaban || []).map(v => v.toUpperCase()).join(', ') || '-'"></strong>
                                </div>
                            </div>
                        </template>

                        {{-- Tipe 2b: PG Kompleks Benar/Salah per pernyataan --}}
                        <template x-if="aiGeneratedTipe === 2 && aiSubtipePg2 === 'pgkk'">
                            <div class="space-y-1.5">
                                <template x-for="k in ['a','b','c','d','e']" :key="k">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 text-center text-[0.7rem] font-bold text-ink-muted" x-text="k.toUpperCase()"></span>
                                        <select class="{{ $inpSm }} w-[92px] font-bold"
                                                :aria-label="'Status pernyataan ' + k.toUpperCase()"
                                                x-model="item.jawaban[k]">
                                            <option value="B">Benar</option>
                                            <option value="S">Salah</option>
                                        </select>
                                        <input type="text" class="{{ $inpSm }} w-full"
                                               x-model="item.opsi[k]" :placeholder="'Pernyataan ' + k.toUpperCase()">
                                    </div>
                                </template>
                                <div class="pt-1 text-[0.7rem] text-ink-muted">
                                    Status:
                                    <strong class="text-primary-600 dark:text-primary-400"
                                            x-text="['a','b','c','d','e'].filter(k => item.opsi[k]).map(k => k.toUpperCase() + ' = ' + (item.jawaban[k] || '—')).join(', ') || '-'"></strong>
                                </div>
                            </div>
                        </template>

                        {{-- Tipe 3: Menjodohkan --}}
                        <template x-if="aiGeneratedTipe === 3">
                            <div class="space-y-1.5">
                                <template x-for="(pair, pi) in (item.pairs || [])" :key="pi">
                                    <div class="flex items-center gap-2">
                                        <span class="w-4 text-[0.7rem] text-ink-muted" x-text="pi + 1"></span>
                                        <input type="text" class="{{ $inpSm }} w-full" x-model="pair.kiri" placeholder="Sisi kiri (soal)">
                                        <i class="ri ri-arrow-right-line text-ink-muted"></i>
                                        <input type="text" class="{{ $inpSm }} w-full" x-model="pair.kanan" placeholder="Sisi kanan (pasangan)">
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Tipe 4: Isian Singkat --}}
                        <template x-if="aiGeneratedTipe === 4">
                            <div>
                                <label class="text-[0.7rem] font-bold text-ink-muted">Kunci Jawaban (satu kata)</label>
                                <input type="text" class="{{ $inpSm }} mt-1 w-full" x-model="item.jawaban">
                            </div>
                        </template>

                        {{-- Tipe 5: Esai / Uraian --}}
                        <template x-if="aiGeneratedTipe === 5">
                            <div>
                                <label class="text-[0.7rem] font-bold text-ink-muted">Uraian / Rubrik Jawaban</label>
                                <textarea class="{{ $inp }} mt-1 text-xs" rows="3" x-model="item.jawaban"></textarea>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        <div class="{{ $modalFoot }} shrink-0 px-5 py-3">
            <span class="mr-auto text-[0.7rem] text-ink-muted" x-show="isAiSaving">
                <i class="ri ri-refresh-line mr-1 inline-block animate-spin"></i> Menyimpan butir soal...
            </span>
            <button type="button" class="{{ $btnGhost }}" @click="aiModalOpen = false">Batal</button>
            <template x-if="aiStep === 1">
                <button type="button" class="{{ $btnPrimary }}"
                        :disabled="isAiLoading" @click="generateAiQuestion()">
                    <i class="ri" :class="isAiLoading ? 'ri-refresh-line animate-spin' : 'ri-star-smile-line'"></i>
                    <span x-text="isAiLoading ? 'Menyusun soal...' : 'Generate Soal'"></span>
                </button>
            </template>
            <template x-if="aiStep === 2">
                <div class="inline-flex items-center gap-2">
                    <button type="button" class="{{ $btnSoft }}" @click="aiStep = 1" :disabled="isAiSaving">
                        <i class="ri ri-arrow-left-line mr-1"></i> Kembali
                    </button>
                    <button type="button" class="{{ $btnSuccess }}"
                            :disabled="isAiSaving || aiSelected.length === 0" @click="aiSaveSelected()">
                        <i class="ri" :class="isAiSaving ? 'ri-refresh-line animate-spin' : 'ri-save-line'"></i>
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
<script src="{{ asset('assets/plugins/tinymce/tinymce.min.js') }}"></script>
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

    // ── Upload gambar editor → endpoint yang sama dengan Summernote ────────
    function uploadEditorImage(blobInfo) {
        const data = new FormData();
        data.append('file', blobInfo.blob(), blobInfo.filename());
        data.append('_token', '{{ csrf_token() }}');

        return fetch('{{ route("cbt.question_banks.upload_image") }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: data
        })
        .then(r => r.json())
        .then(res => {
            const url = res.url || res.location;
            if (!url) return Promise.reject(new Error(res.message || 'Gagal mengunggah gambar.'));
            return url;
        })
        .catch(() => {
            cbtToast('error', 'Error saat menghubungi server untuk upload gambar.');
            return Promise.reject(new Error('Upload gambar gagal.'));
        });
    }

    // Gambar http(s) eksternal hasil copy-paste: unduh lewat server lalu ganti
    // src dengan URL lokal (otomatis tervalidasi & terkompresi).
    function watchExternalImages(ed) {
        const appOrigin = '{{ url('/') }}';
        ed.on('paste', function() {
            window.setTimeout(function() {
                let body;
                try { body = ed.getBody(); } catch (e) { return; }
                if (!body) return;
                body.querySelectorAll('img').forEach(function(img) {
                    const src = img.getAttribute('src') || '';
                    if (!/^https?:\/\//i.test(src)) return;
                    if (src.indexOf(appOrigin) === 0) return;
                    if (img.dataset.tpRemoteDone) return;
                    img.dataset.tpRemoteDone = '1';
                    fetch('{{ route("cbt.question_banks.upload_remote_image") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ url: src })
                    })
                    .then(r => r.json())
                    .then(res => {
                        if (res && res.url) {
                            img.setAttribute('src', res.url);
                            ed.nodeChanged();
                        }
                    })
                    .catch(function() {
                        delete img.dataset.tpRemoteDone;
                    });
                });
            }, 300);
        });
    }

    function escapeHtmlMath(s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    // Tombol Math kustom: dialog LaTeX + preview KaTeX, hasilnya disisipkan
    // sebagai markup .note-math yang sama dengan plugin summernote-math lama.
    function registerTpMathButton(ed) {
        ed.ui.registry.addButton('tpMath', {
            icon: 'math-equation',
            tooltip: 'Insert Math',
            onAction: function() {
                let previewEl = null;
                const renderPreview = function(latex) {
                    if (!previewEl) return;
                    const tex = (latex || '').trim();
                    if (!tex) { previewEl.innerHTML = ''; return; }
                    try {
                        previewEl.innerHTML = katex.renderToString(tex, { throwOnError: false });
                    } catch (e) {
                        previewEl.innerHTML = '<span style="color:#dc2626;font-size:12px;">' + escapeHtmlMath(e.message || 'LaTeX error') + '</span>';
                    }
                };
                ed.windowManager.open({
                    title: 'Insert Math',
                    size: 'medium',
                    body: {
                        type: 'panel',
                        items: [
                            { type: 'textarea', name: 'latex', label: 'Ketik markup LaTeX di sini:' },
                            {
                                type: 'htmlpanel',
                                name: 'preview',
                                html: '<div class="tp-math-preview" style="min-height:28px;padding:8px;border:1px dashed #cbd5e1;border-radius:6px;background:#fff;"></div>',
                                onInit: function(el) { previewEl = el.querySelector('.tp-math-preview'); }
                            }
                        ]
                    },
                    buttons: [
                        { type: 'cancel', text: 'Batal' },
                        { type: 'submit', text: 'Insert', primary: true }
                    ],
                    onChange: function(api, details) {
                        if (details.name === 'latex') renderPreview(api.getData().latex);
                    },
                    onSubmit: function(api) {
                        const latex = (api.getData().latex || '').trim();
                        if (!latex) return;
                        let rendered;
                        try {
                            rendered = katex.renderToString(latex, { throwOnError: false });
                        } catch (e) {
                            ed.notificationManager.open({ text: 'LaTeX tidak dapat dirender.', type: 'error' });
                            return;
                        }
                        ed.insertContent(
                            '<span class="note-math">' + rendered +
                            '<span class="note-latex" style="display:none">' + escapeHtmlMath(latex) + '</span></span>'
                        );
                        ed.nodeChanged();
                    }
                });
            }
        });
    }

    // ── Inisialisasi TinyMCE (pengganti Summernote, tanpa jQuery) ──────────
    function initTinyEditors() {
        if (!window.tinymce) return;

        const shared = {
            license_key: 'gpl',
            promotion: false,
            menubar: false,
            branding: false,
            statusbar: false,
            resize: false,
            plugins: 'lists link image table code',
            font_size_formats: '10px 11px 12px 13px 14px 16px 18px 20px 24px 28px 32px 36px 48px',
            // verify_html false menjaga markup KaTeX (.note-math dkk) apa adanya.
            verify_html: false,
            content_css: ['default', '{{ asset('assets/plugins/katex/katex.css') }}'],
            content_style: 'body{font-family:Manrope,Inter,system-ui,-apple-system,sans-serif;font-size:14px;line-height:1.65;color:#1e293b;margin:0;padding:10px 12px} p{margin:.35em 0} img{max-width:100%;height:auto;border-radius:4px} table{border-collapse:collapse;margin:6px 0} td,th{border:1px solid #cbd5e1;padding:5px 9px} .note-math{white-space:nowrap} .note-latex{display:none}',
            images_upload_handler: uploadEditorImage,
            setup: function(ed) {
                registerTpMathButton(ed);
                watchExternalImages(ed);
                ed.on('change input undo redo', function() {
                    // Sinkronkan konten editor kembali ke textarea asal supaya
                    // x-model Alpine dan FormData ikut ter-update. Event 'input'
                    // tidak di-bubble agar tidak memicu @input form (isDirty).
                    const ta = ed.getElement();
                    if (ta && ta.value !== undefined) {
                        const html = ed.getContent({ format: 'html' });
                        if (ta.value !== html) {
                            ta.value = html;
                            ta.dispatchEvent(new Event('input'));
                        }
                    }
                    markDirty();
                });
            }
        };

        // Editor Soal Utama (kolom kiri, dibuat tinggi agar seimbang dengan daftar opsi di kanan)
        tinymce.init(Object.assign({}, shared, {
            selector: '#editor_soal',
            height: 420,
            placeholder: 'Tulis stimulus atau teks pertanyaan di sini...',
            toolbar: 'undo redo | bold italic underline strikethrough removeformat | fontsizeselect forecolor backcolor | bullist numlist | alignleft aligncenter alignright | blockquote | link image tpMath | table | code'
        }));

        // Editor Opsi Jawaban PG A s/d E
        ['a','b','c','d','e'].forEach(k => {
            const el = document.getElementById('opsi_' + k);
            if (!el) return;
            tinymce.init(Object.assign({}, shared, {
                target: el,
                height: 70,
                placeholder: 'Tulis teks opsi ' + k.toUpperCase() + ' di sini...',
                toolbar: 'bold italic underline strikethrough removeformat | image tpMath'
            }));
        });

        // Editor Opsi PG Kompleks (multikunci / benar-salah) — id opsi2_*
        ['a','b','c','d','e'].forEach(k => {
            const el = document.getElementById('opsi2_' + k);
            if (!el) return;
            tinymce.init(Object.assign({}, shared, {
                target: el,
                height: 64,
                placeholder: 'Tulis teks opsi / pernyataan ' + k.toUpperCase() + '...',
                toolbar: 'bold italic underline strikethrough removeformat | image tpMath'
            }));
        });

        // Editor Rubrik / Pedoman Esai
        const rubrikEl = document.getElementById('rubrik');
        if (rubrikEl) {
            tinymce.init(Object.assign({}, shared, {
                target: rubrikEl,
                height: 180,
                placeholder: 'Ketik pedoman penilaian / poin-poin jawaban yang diharapkan di sini...',
                toolbar: 'undo redo | bold italic underline strikethrough removeformat | fontsizeselect forecolor | bullist numlist | link image tpMath'
            }));
        }

        // Editor pasangan Menjodohkan — baris dibuat dinamis oleh Alpine x-for,
        // jadi inisialisasi lewat MutationObserver.
        initPairFieldEditors();
    }

    function initPairFieldEditors() {
        const container = document.getElementById('matching-pairs-container');
        if (!container || !window.tinymce) return;

        const pairConfig = function(el) {
            return Object.assign({}, {
                license_key: 'gpl',
                promotion: false,
                menubar: false,
                branding: false,
                statusbar: false,
                resize: false,
                plugins: 'image',
                verify_html: false,
                content_css: ['default', '{{ asset('assets/plugins/katex/katex.css') }}'],
                content_style: 'body{font-family:Manrope,Inter,system-ui,sans-serif;font-size:13px;line-height:1.6;color:#1e293b;margin:0;padding:6px 8px} img{max-width:100%;height:auto}',
                images_upload_handler: uploadEditorImage,
                setup: function(ed) {
                    registerTpMathButton(ed);
                    watchExternalImages(ed);
                    ed.on('change input undo redo', function() {
                        const ta = ed.getElement();
                        if (ta && ta.value !== undefined) {
                            const html = ed.getContent({ format: 'html' });
                            if (ta.value !== html) {
                                ta.value = html;
                                ta.dispatchEvent(new Event('input'));
                            }
                        }
                        markDirty();
                    });
                }
            });
        };

        const initOne = function(el) {
            if (!el || el._tpEditorInit || !window.tinymce) return;
            el._tpEditorInit = true;
            if (!el.id) el.id = 'tppair_' + (++window._tpPairSeq || (window._tpPairSeq = 1));
            // Tunggu satu tick agar x-model Alpine sempat mengisi nilai awal.
            window.setTimeout(function() {
                if (!el.isConnected) return;
                tinymce.init(Object.assign(pairConfig(el), {
                    target: el,
                    height: 56,
                    toolbar: 'bold italic underline removeformat | image tpMath'
                }));
            }, 0);
        };

        const destroyIn = function(root) {
            const tas = (root.matches && root.matches('textarea.tp-pair-field'))
                ? [root]
                : (root.querySelectorAll ? Array.from(root.querySelectorAll('textarea.tp-pair-field')) : []);
            tas.forEach(function(t) {
                try { if (window.tinymce && t.id) tinymce.remove(t.id); } catch (e) {}
            });
        };

        // Inisialisasi yang sudah ada saat halaman dimuat
        container.querySelectorAll('textarea.tp-pair-field').forEach(initOne);

        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(m) {
                m.addedNodes.forEach(function(n) {
                    if (n.nodeType !== 1) return;
                    if (n.matches && n.matches('textarea.tp-pair-field')) initOne(n);
                    if (n.querySelectorAll) n.querySelectorAll('textarea.tp-pair-field').forEach(initOne);
                });
                m.removedNodes.forEach(function(n) {
                    if (n.nodeType === 1) destroyIn(n);
                });
            });
        });
        observer.observe(container, { childList: true, subtree: true });
    }

    // ── Helper baca/tulis nilai editor (TinyMCE atau textarea biasa) ────────
    function tpEditorInstance(el) {
        if (!window.tinymce || !el || !el.id) return null;
        const ed = tinymce.get(el.id);
        return (ed && ed.initialized) ? ed : null;
    }

    function richEditorAktif(el) {
        return !!tpEditorInstance(el);
    }

    function setEditorValue(selector, value) {
        const el = document.querySelector(selector);
        if (!el) return;
        const ed = tpEditorInstance(el);
        if (ed) {
            ed.setContent(value || '', { format: 'html' });
        } else {
            el.value = value || '';
        }
    }

    function getEditorValue(selector) {
        const el = document.querySelector(selector);
        if (!el) return '';
        const ed = tpEditorInstance(el);
        return ed ? ed.getContent({ format: 'html' }) : el.value;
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
        data.jawabanIsian    = (type === 4) ? String(kunciList[0] || '') : '';
        data.rubrikText      = (type === 5) ? String(kunciList[0] || '') : '';
        data.optionsMap      = q.options || {};
        data.currentAudioUrl = q.audio_url || null;
        data.audioDihapus    = false;
        data.currentBloom    = q.bloom_level || 'C2';
        data.currentDifficulty = Number(q.difficulty || 2);
        data.currentWeight   = Number(q.weight || 1);
        data.currentTujuan   = Number(q.tujuan_id || 0);

        // Samakan editor PG Kompleks & rubrik esai dengan data butir
        ['a','b','c','d','e'].forEach(k => {
            setEditorValue('#opsi2_' + k, ((q.options || {})[k.toUpperCase()]) || '');
        });
        setEditorValue('#rubrik', data.rubrikText);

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
            ['a','b','c','d','e'].forEach(k => setEditorValue('#opsi2_' + k, ''));
            setEditorValue('#rubrik', '');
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

        // Pastikan semua editor menulis konten terbarunya ke textarea asal
        // sebelum form dibaca (opsi PG Kompleks, pasangan, rubrik ikut terbawa).
        if (window.tinymce) {
            try { tinymce.triggerSave(); } catch (e) {}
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

    function initSoalEditor() {
        initTinyEditors();
        // Aktifkan pelacakan perubahan setelah inisialisasi editor selesai.
        window.setTimeout(function() {
            dirtyTrackingEnabled = true;
            const data = getEditorData();
            if (data) data.isDirty = false;
        }, 300);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSoalEditor);
    } else {
        initSoalEditor();
    }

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
