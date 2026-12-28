@extends('layouts.cbt_admin')

@php
    $currentNo = max(1, (int) ($activeNumber ?? 1));
    $hasExplicitTab = request()->query('tab') !== null;

    $completedByType = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
    $incompleteByType = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
    $maxNumByType = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    $preloadedQuestions = [];

    foreach ($questions as $q) {
        $legacyType = $q->question_type?->toLegacyId() ?? 1;
        $rawOpts = $q->options;
        if (is_string($rawOpts)) {
            $decodedOpts = json_decode($rawOpts, true);
            $rawOpts = (json_last_error() === JSON_ERROR_NONE && is_array($decodedOpts)) ? $decodedOpts : [];
        }
        $opts = is_array($rawOpts) ? $rawOpts : [];
        if (in_array($legacyType, [1, 2], true)) {
            if (count($opts) === 1 && isset($opts['A']) && is_string($opts['A']) && str_starts_with(trim($opts['A']), '{')) {
                $innerOpts = json_decode(trim($opts['A']), true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($innerOpts)) {
                    $opts = $innerOpts;
                }
            }
            $normalizedOpts = [];
            foreach ($opts as $ok => $ov) {
                $upperOk = strtoupper(trim((string) $ok));
                if ($upperOk !== '' && ! is_array($ov)) {
                    $normalizedOpts[$upperOk] = (string) $ov;
                }
            }
            $opts = $normalizedOpts;
        }
        $isPgkk = $q->adalahBenarSalah();
        $num = (int) $q->number;

        if ($num > $maxNumByType[$legacyType]) {
            $maxNumByType[$legacyType] = $num;
        }
        if (!empty($q->answer_key)) {
            $completedByType[$legacyType][] = $num;
        } else {
            $incompleteByType[$legacyType][] = $num;
        }

        $pasangan = $legacyType === 3
            ? $q->pasanganMenjodohkan()
            : ['left' => [], 'right' => []];
        $normalJodoh = $legacyType === 3 ? $q->menjodohkan() : null;

        $preloadedQuestions["{$legacyType}_{$num}"] = [
            'id'               => (int) $q->id,
            'parent_id'        => (int) ($q->parent_id ?? 0),
            'type'             => $legacyType,
            'subtipe'          => $isPgkk ? 'pgkk' : 'pgk',
            'content'          => (string) ($q->content ?? ''),
            'stimulus'         => (string) ($q->stimulus ?? ''),
            'simulation_url'   => (string) ($q->simulation_url ?? ''),
            'interaction_type' => (string) ($q->interaction_type ?? ''),
            'interaction_data' => $q->interaction_data,
            'options'          => $opts,
            'answer_key'       => $isPgkk
                ? $q->petaKunciBenarSalah()
                : array_values((array) ($q->answer_key ?? [])),
            'matching_left'         => $pasangan['left'],
            'matching_right'        => $pasangan['right'],
            'matching_pool'         => $normalJodoh ? array_values((array) $normalJodoh['kanan']) : [],
            'matching_keys'         => $normalJodoh ? array_values((array) $normalJodoh['kunci']) : [],
            'matching_match_type'   => $normalJodoh['match_type'] ?? 'one_to_one',
            'matching_display_mode' => $normalJodoh['display_mode'] ?? 'line',
            'bloom_level'      => $q->bloom_level ?: 'C2',
            'difficulty'       => (int) ($q->difficulty ?? 2),
            'weight'           => (float) ($q->weight ?? 1.0),
            'tujuan_id'        => (int) ($q->tujuan_pembelajaran_id ?? 0),
            'audio_url'        => $q->audio_file ? asset($q->audio_file) : null,
        ];
    }

    $quotasMap = [
        1 => (int) ($quotas['jml_pg'] ?? 0),
        2 => (int) ($quotas['jml_kompleks'] ?? 0),
        3 => (int) ($quotas['jml_jodohkan'] ?? 0),
        4 => (int) ($quotas['jml_isian'] ?? 0),
        5 => (int) ($quotas['jml_esai'] ?? 0),
    ];

    $numbersByType = [1 => [], 2 => [], 3 => [], 4 => [], 5 => []];
    foreach ([1, 2, 3, 4, 5] as $tIdx) {
        $nums = array_unique(array_merge($completedByType[$tIdx], $incompleteByType[$tIdx]));
        sort($nums);
        $numbersByType[$tIdx] = array_values($nums);
    }

    $gridNumbersByType = [];
    foreach ([1, 2, 3, 4, 5] as $tIdx) {
        $existing = $numbersByType[$tIdx];
        $quota = $quotasMap[$tIdx];
        if (empty($existing)) {
            $count = $quota > 0 ? $quota : 5;
            $gridNumbersByType[$tIdx] = range(1, $count);
        } else {
            $targetCount = $quota > 0 ? $quota : count($existing);
            $grid = $existing;
            if (count($grid) < $targetCount) {
                $minExisting = min($existing);
                $maxExisting = max($existing);
                $rangeSpan = $maxExisting - $minExisting + 1;
                if ($minExisting === 1 && $maxExisting <= $targetCount) {
                    $nextCandidate = 1;
                    while (count($grid) < $targetCount) {
                        if (! in_array($nextCandidate, $grid, true)) {
                            $grid[] = $nextCandidate;
                        }
                        $nextCandidate++;
                    }
                } elseif ($rangeSpan <= $targetCount) {
                    $nextCandidate = $minExisting;
                    while (count($grid) < $targetCount) {
                        if (! in_array($nextCandidate, $grid, true)) {
                            $grid[] = $nextCandidate;
                        }
                        $nextCandidate++;
                    }
                } else {
                    $nextCandidate = $maxExisting + 1;
                    while (count($grid) < $targetCount) {
                        $grid[] = $nextCandidate;
                        $nextCandidate++;
                    }
                }
                sort($grid);
            }
            $gridNumbersByType[$tIdx] = array_values(array_unique($grid));
        }
    }

    $totalGridByType = [];
    foreach ([1, 2, 3, 4, 5] as $tIdx) {
        $totalGridByType[$tIdx] = count($gridNumbersByType[$tIdx]);
    }
    $maxGridAll = max($totalGridByType);

    $stimulusGroups = [];
    foreach ($questions as $sq) {
        if ($sq->parent_id === null && trim(strip_tags((string) $sq->stimulus)) !== '') {
            $stimulusGroups[] = [
                'id' => (int) $sq->id,
                'number' => (int) $sq->number,
                'preview' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $sq->stimulus)), 90),
                'stimulus' => (string) $sq->stimulus,
            ];
        }
    }

    $currentType = $hasExplicitTab
        ? max(1, min(5, (int) ($activeType ?? 1)))
        : max(1, min(5, (int) ($questions->firstWhere('number', $currentNo)?->question_type?->toLegacyId() ?? 1)));

    $currentData = $preloadedQuestions["{$currentType}_{$currentNo}"] ?? null;
    $totalGrid = $totalGridByType[$currentType] ?? 10;

    $currentKeys = $currentData['answer_key'] ?? [];

    $currentBentukPg2 = ($currentType === 2 && ($currentData['subtipe'] ?? 'pgk') === 'pgkk') ? 'pgkk' : 'pgk';

    $rawKeyPg = $currentType === 1 ? strtoupper(trim((string) ($currentKeys[0] ?? ''))) : '';
    $initialKeyPG   = in_array($rawKeyPg, ['A', 'B', 'C', 'D', 'E'], true) ? $rawKeyPg : '';
    $initialKeysPG2 = ($currentType === 2 && $currentBentukPg2 === 'pgk')
        ? array_values(array_filter(array_map(fn ($v) => strtoupper(trim((string) $v)), (array) $currentKeys), fn ($v) => $v !== ''))
        : [];

    $initialBenarSalah = [];
    foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
        $nilai = $currentBentukPg2 === 'pgkk' ? strtoupper((string) ($currentKeys[$huruf] ?? '')) : '';
        $initialBenarSalah[$huruf] = in_array($nilai, ['B', 'S'], true) ? $nilai : '';
    }

    $initialIsian   = $currentType === 4 ? (string) ($currentKeys[0] ?? '') : '';
    $initialRubrik  = $currentType === 5 ? (string) ($currentKeys[0] ?? '') : '';

    $initialMatchingLeft  = $currentData['matching_left'] ?? [];
    $initialMatchingRight = $currentData['matching_right'] ?? [];
    $initialMatchingPool  = $currentData['matching_pool'] ?? [];
    $initialMatchingKeys  = $currentData['matching_keys'] ?? [];
    $initialMatchType     = $currentData['matching_match_type'] ?? 'one_to_one';
    $initialDisplayMode   = $currentData['matching_display_mode'] ?? 'line';

    if ($initialMatchingPool === [] && $initialMatchingRight !== []) {
        $poolTmp = [];
        foreach ($initialMatchingRight as $rStr) {
            foreach (array_map('trim', explode(',', strip_tags((string) $rStr))) as $part) {
                if ($part !== '' && ! in_array($part, $poolTmp, true)) {
                    $poolTmp[] = $part;
                }
            }
        }
        $initialMatchingPool = $poolTmp;
    }

    $initialLeftItems = [];
    foreach (max(1, count($initialMatchingLeft)) > 0 ? range(0, max(1, count($initialMatchingLeft)) - 1) : [0] as $li) {
        $initialLeftItems[] = [
            'id' => $li + 1,
            'text' => (string) ($initialMatchingLeft[$li] ?? ''),
        ];
    }

    $initialPoolItems = [];
    foreach (max(1, count($initialMatchingPool)) > 0 ? range(0, max(1, count($initialMatchingPool)) - 1) : [0] as $pi) {
        $initialPoolItems[] = [
            'id' => $pi + 1,
            'text' => (string) ($initialMatchingPool[$pi] ?? ''),
        ];
    }

    $initialKeysMap = [];
    foreach ($initialLeftItems as $li => $lItem) {
        $kList = $initialMatchingKeys[$li] ?? null;
        if (is_array($kList)) {
            $initialKeysMap[$li] = array_values(array_map('strval', $kList));
        } else {
            $rStr = (string) ($initialMatchingRight[$li] ?? '');
            $initialKeysMap[$li] = array_values(array_filter(array_map('trim', explode(',', strip_tags($rStr)))));
        }
    }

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
        padding: 1px 4px !important;
        min-height: 26px !important;
    }
    .tox .tox-toolbar__group {
        padding: 0 2px !important;
    }
    .tox .tox-tbtn {
        width: 22px !important;
        height: 22px !important;
        border-radius: 5px !important;
        color: var(--ink-strong, #334155) !important;
        margin: 1px !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
    }
    .tox .tox-tbtn--bespoke,
    .tox .tox-tbtn--select {
        width: auto !important;
        padding: 0 4px !important;
        font-size: 11px !important;
    }
    .tox .tox-split-button {
        height: 22px !important;
        margin: 1px !important;
    }
    .tox .tox-split-button .tox-tbtn {
        margin: 0 !important;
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
        transform: scale(0.76);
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
@php
    $initialKartuMeta = ($kartuItemsBySlot ?? [])["{$currentType}_{$currentNo}"] ?? null;
    $initialBloomVal = ($currentData['bloom_level'] ?? '') !== ''
        ? $currentData['bloom_level']
        : (($initialKartuMeta['level_kognitif'] ?? '') !== '' ? $initialKartuMeta['level_kognitif'] : 'C2');
    $initialDiffVal = (int) (($currentData['difficulty'] ?? 0) ?: ($initialKartuMeta['tingkat_kesulitan'] ?? 2));
    $initialTujuanVal = (int) (($currentData['tujuan_id'] ?? 0) ?: ($initialKartuMeta['tujuan_id'] ?? 0));
    $initialPg2FilledMax = 0;
    if (($currentType ?? 1) === 2 && is_array($initialOptions ?? null)) {
        foreach (['A', 'B', 'C', 'D', 'E'] as $pIdx => $pHuruf) {
            if (trim(strip_tags((string) ($initialOptions[$pHuruf] ?? ''))) !== '') {
                $initialPg2FilledMax = $pIdx + 1;
            }
        }
    }
    $initialPg2Count = $initialPg2FilledMax > 0
        ? max(min(3, $opsiCount), min($opsiCount, $initialPg2FilledMax))
        : $opsiCount;
@endphp
<div id="soalEditorRoot" x-data="{
    activeNo: {{ $currentNo }},
    activeType: {{ $currentType }},
    opsiCount: {{ $opsiCount }},
    pg2OptionCount: {{ $initialPg2Count }},
    selectedKeyPG: {{ \Illuminate\Support\Js::from($initialKeyPG) }},
    selectedKeysPG2: {{ \Illuminate\Support\Js::from($initialKeysPG2) }},
    bentukPg2: {{ \Illuminate\Support\Js::from($currentBentukPg2) }},
    selectedBs: {{ \Illuminate\Support\Js::from($initialBenarSalah) }},
    matchingPairs: {{ \Illuminate\Support\Js::from($initialPairs) }},
    pasanganSeq: {{ count($initialPairs) }},
    matchingMatchType: {{ \Illuminate\Support\Js::from($initialMatchType) }},
    matchingDisplayMode: {{ \Illuminate\Support\Js::from($initialDisplayMode) }},
    matchingLeftItems: {{ \Illuminate\Support\Js::from($initialLeftItems) }},
    matchingPoolItems: {{ \Illuminate\Support\Js::from($initialPoolItems) }},
    matchingKeysMap: {{ \Illuminate\Support\Js::from($initialKeysMap) }},
    matchingItemSeq: {{ max(count($initialLeftItems), count($initialPoolItems), 10) }},
    jawabanIsian: {{ \Illuminate\Support\Js::from($initialIsian) }},
    rubrikText: {{ \Illuminate\Support\Js::from($initialRubrik) }},
    optionsMap: {{ \Illuminate\Support\Js::from($initialOptions) }},
    currentAudioUrl: {{ \Illuminate\Support\Js::from($currentData['audio_url'] ?? null) }},
    audioDihapus: false,
    currentBloom: {{ \Illuminate\Support\Js::from($initialBloomVal) }},
    currentDifficulty: {{ $initialDiffVal }},
    currentWeight: {{ (float) ($currentData['weight'] ?? 1.0) }},
    currentTujuan: {{ $initialTujuanVal }},
    completedByType: {{ \Illuminate\Support\Js::from($completedByType) }},
    incompleteByType: {{ \Illuminate\Support\Js::from($incompleteByType) }},
    gridNumbersByType: {{ \Illuminate\Support\Js::from($gridNumbersByType) }},
    totalGridByType: {{ \Illuminate\Support\Js::from($totalGridByType) }},
    isSaving: false,
    isDirty: false,
    isLocked: {{ ($isLocked ?? false) ? 'true' : 'false' }},
    matchingEditContent: false,
    activeEditMatchLeft: null,
    matchingColors: ['#3b82f6','#ef4444','#10b981','#f59e0b','#8b5cf6','#ec4899','#0891b2','#65a30d'],
    matchingBgColors: ['#eff6ff','#fef2f2','#ecfdf5','#fffbeb','#f5f3ff','#fdf2f8','#ecfeff','#f7fee7'],
    matchingLeftTheme(i) {
        return {
            stroke: this.matchingColors[i % this.matchingColors.length],
            bg: this.matchingBgColors[i % this.matchingBgColors.length],
        };
    },
    matchingRightTheme(plain) {
        const lefts = this.matchingPreviewLefts;
        for (let i = 0; i < lefts.length; i++) {
            if (this.isMatchingKeyChecked(lefts[i].idx, plain)) {
                return this.matchingLeftTheme(i);
            }
        }
        return null;
    },
    clickEditMatchLeft(idx) {
        this.activeEditMatchLeft = (this.activeEditMatchLeft === idx) ? null : idx;
    },
    clickEditMatchRight(plain) {
        if (this.activeEditMatchLeft === null) return;
        this.toggleMatchingKey(this.activeEditMatchLeft, plain);
        if (this.matchingMatchType === 'one_to_one') {
            this.activeEditMatchLeft = null;
        }
    },
    stripHtmlText(html) {
        return String(html || '').replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim();
    },
    get matchingPreviewLefts() {
        return this.matchingLeftItems
            .map((item, idx) => ({ id: item.id, idx, text: item.text, plain: this.stripHtmlText(item.text) }))
            .filter(item => item.plain !== '');
    },
    get matchingPreviewPool() {
        const pool = this.matchingPoolItems
            .map((item, idx) => ({ id: item.id, origIdx: idx, text: item.text, plain: this.stripHtmlText(item.text) }))
            .filter(item => item.plain !== '');
        if (pool.length > 1) {
            for (let i = pool.length - 1; i > 0; i--) {
                const j = (i * 3 + 1) % (i + 1);
                [pool[i], pool[j]] = [pool[j], pool[i]];
            }
        }
        return pool;
    },
    setMatchingMatchType(type) {
        if (this.matchingMatchType === type) return;
        this.matchingMatchType = type;
        if (type === 'one_to_one') {
            const next = {};
            Object.keys(this.matchingKeysMap).forEach(k => {
                const arr = Array.isArray(this.matchingKeysMap[k]) ? this.matchingKeysMap[k] : [];
                next[k] = arr.length ? [arr[0]] : [];
            });
            this.matchingKeysMap = next;
        }
        this.isDirty = true;
        if (!this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    setMatchingDisplayMode(mode) {
        if (this.matchingDisplayMode === mode) return;
        this.matchingDisplayMode = mode;
        this.isDirty = true;
        if (!this.matchingEditContent && mode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    tambahMatchingLeft() {
        this.matchingItemSeq++;
        const nextIdx = this.matchingLeftItems.length;
        this.matchingLeftItems.push({ id: this.matchingItemSeq, text: '' });
        this.matchingKeysMap[nextIdx] = [];
        this.isDirty = true;
    },
    hapusMatchingLeft(idx) {
        if (this.matchingLeftItems.length <= 1) return;
        this.matchingLeftItems.splice(idx, 1);
        const nextMap = {};
        this.matchingLeftItems.forEach((_, i) => {
            const oldIdx = i >= idx ? i + 1 : i;
            nextMap[i] = Array.isArray(this.matchingKeysMap[oldIdx]) ? [...this.matchingKeysMap[oldIdx]] : [];
        });
        this.matchingKeysMap = nextMap;
        this.isDirty = true;
    },
    tambahMatchingPool() {
        this.matchingItemSeq++;
        this.matchingPoolItems.push({ id: this.matchingItemSeq, text: '' });
        this.isDirty = true;
    },
    hapusMatchingPool(idx) {
        if (this.matchingPoolItems.length <= 1) return;
        const removedPlain = this.stripHtmlText(this.matchingPoolItems[idx]?.text);
        this.matchingPoolItems.splice(idx, 1);
        if (removedPlain) {
            const nextMap = {};
            Object.keys(this.matchingKeysMap).forEach(k => {
                nextMap[k] = (this.matchingKeysMap[k] || []).filter(v => v !== removedPlain);
            });
            this.matchingKeysMap = nextMap;
        }
        this.isDirty = true;
    },
    isMatchingKeyChecked(leftIdx, rightPlain) {
        if (!rightPlain) return false;
        const arr = this.matchingKeysMap[leftIdx];
        return Array.isArray(arr) && arr.includes(rightPlain);
    },
    toggleMatchingKey(leftIdx, rightPlain) {
        if (!rightPlain) return;
        const curr = Array.isArray(this.matchingKeysMap[leftIdx]) ? [...this.matchingKeysMap[leftIdx]] : [];
        if (this.matchingMatchType === 'one_to_one') {
            this.matchingKeysMap = Object.assign({}, this.matchingKeysMap, { [leftIdx]: [rightPlain] });
        } else {
            const pos = curr.indexOf(rightPlain);
            if (pos > -1) curr.splice(pos, 1);
            else curr.push(rightPlain);
            this.matchingKeysMap = Object.assign({}, this.matchingKeysMap, { [leftIdx]: curr });
        }
        this.isDirty = true;
        if (!this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    setMatchingDropdownKey(leftIdx, rightPlain) {
        this.matchingKeysMap = Object.assign({}, this.matchingKeysMap, { [leftIdx]: rightPlain ? [rightPlain] : [] });
        this.isDirty = true;
        if (!this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    initMatchingFromQuestion(q) {
        const leftArr = Array.isArray(q.matching_left) ? q.matching_left : [];
        let poolArr = Array.isArray(q.matching_pool) ? q.matching_pool : [];
        const rightArr = Array.isArray(q.matching_right) ? q.matching_right : [];
        const keysArr = Array.isArray(q.matching_keys) ? q.matching_keys : [];

        if (poolArr.length === 0 && rightArr.length > 0) {
            const tmp = [];
            rightArr.forEach(r => {
                this.stripHtmlText(r).split(',').map(s => s.trim()).filter(Boolean).forEach(part => {
                    if (!tmp.includes(part)) tmp.push(part);
                });
            });
            poolArr = tmp;
        }

        const lCount = Math.max(1, leftArr.length);
        const lItems = [];
        for (let i = 0; i < lCount; i++) {
            this.matchingItemSeq++;
            lItems.push({ id: this.matchingItemSeq, text: String(leftArr[i] || '') });
        }
        const pCount = Math.max(1, poolArr.length);
        const pItems = [];
        for (let i = 0; i < pCount; i++) {
            this.matchingItemSeq++;
            pItems.push({ id: this.matchingItemSeq, text: String(poolArr[i] || '') });
        }
        const kMap = {};
        for (let i = 0; i < lCount; i++) {
            if (Array.isArray(keysArr[i])) {
                kMap[i] = keysArr[i].map(String);
            } else {
                const rStr = this.stripHtmlText(rightArr[i] || '');
                kMap[i] = rStr ? rStr.split(',').map(s => s.trim()).filter(Boolean) : [];
            }
        }
        this.matchingLeftItems = lItems;
        this.matchingPoolItems = pItems;
        this.matchingKeysMap = kMap;
        this.matchingMatchType = q.matching_match_type || 'one_to_one';
        this.matchingDisplayMode = q.matching_display_mode || 'line';
    },
    resetMatchingState() {
        this.matchingItemSeq++;
        const lId = this.matchingItemSeq;
        this.matchingItemSeq++;
        const pId = this.matchingItemSeq;
        this.matchingLeftItems = [{ id: lId, text: '' }];
        this.matchingPoolItems = [{ id: pId, text: '' }];
        this.matchingKeysMap = { 0: [] };
        this.matchingMatchType = 'one_to_one';
        this.matchingDisplayMode = 'line';
    },
    buildMatchingMatrixPayload() {
        const left = [];
        const keys = [];
        const pool = [];
        this.matchingPoolItems.forEach(p => {
            const t = this.stripHtmlText(p.text);
            if (t !== '' && !pool.includes(t)) pool.push(t);
        });
        this.matchingLeftItems.forEach((l, idx) => {
            const t = this.stripHtmlText(l.text);
            if (t === '') return;
            left.push(t);
            const rowKeys = (Array.isArray(this.matchingKeysMap[idx]) ? this.matchingKeysMap[idx] : [])
                .map(v => this.stripHtmlText(v))
                .filter(v => v !== '' && pool.includes(v));
            keys.push(this.matchingMatchType === 'one_to_one' ? rowKeys.slice(0, 1) : rowKeys);
        });
        return { left, pool, keys };
    },
    isAiLoading: false,
    aiModalOpen: false,
    aiStep: 1,
    aiPreview: [],
    aiSelected: [],
    aiGeneratedTipe: {{ $currentType }},
    aiSubtipePg2: 'pgk',
    aiTopik: '',
    aiIndikator: '',
    aiTujuanId: 0,
    aiTujuanText: '',
    aiKartuItemId: 0,
    aiKartuLinked: false,
    kartuItemsBySlot: @js($kartuItemsBySlot ?? []),
    kartuJudul: @js($kartuJudul ?? ''),
    aiLevelAkm: 'otomatis',
    aiKonteksAkm: 'otomatis',
    aiBloom: 'C2',
    aiStimulus: 'kasus_kontekstual',
    aiFokus: 'Literasi Membaca',
    aiModeSoal: 'akm',
    aiSertakanVisual: false,
    aiRefImageFile: null,
    aiRefImagePreview: '',
    aiJumlah: '1',
    aiModel: 'auto',
    aiInteractionType: '',
    aiHotspotImageUrl: '',
    aiLinkStimulusGroup: true,
    aiFallbackWarning: '',
    isAiSaving: false,
    currentQuestionId: {{ (int) ($currentData['id'] ?? 0) }},
    currentParentId: {{ (int) ($currentData['parent_id'] ?? 0) }},
    currentStimulus: @js($currentData['stimulus'] ?? ''),
    stimulusGroups: @js($stimulusGroups),
    simulationUrl: @js($currentData['simulation_url'] ?? ''),
    interactionType: @js($currentData['interaction_type'] ?? ''),
    hsImageUrl: '',
    hsRegions: [],
    hsCorrectRegion: '',
    hsUploading: false,
    nlMin: 0,
    nlMax: 100,
    nlStep: 1,
    nlCorrectValue: 50,
    nlTolerance: 0,

    init() {
        this.loadInteractionData(this.interactionType, @js($currentData['interaction_data'] ?? null));
    },

    loadInteractionData(type, raw) {
        let parsed = raw;
        if (typeof raw === 'string' && raw.trim() !== '') {
            try { parsed = JSON.parse(raw); } catch (e) { parsed = null; }
        }
        if (!parsed || typeof parsed !== 'object') parsed = {};

        if (type === 'hotspot') {
            this.hsImageUrl = String(parsed.image_url || '');
            const rawRegions = Array.isArray(parsed.regions) ? parsed.regions : [];
            this.hsRegions = rawRegions.map((r, idx) => {
                const shape = r.shape === 'circle' ? 'circle' : 'rect';
                const c = Array.isArray(r.coords) ? r.coords : [10, 10, 100, 80];
                if (shape === 'circle') {
                    return {
                        id: String(r.id || ('r' + (idx + 1))),
                        shape: 'circle',
                        x: Math.round(Number(c[0] ?? 50)),
                        y: Math.round(Number(c[1] ?? 50)),
                        w: 80,
                        h: 60,
                        rad: Math.max(10, Math.round(Number(c[2] ?? 35)))
                    };
                }
                const x1 = Number(c[0] ?? 10);
                const y1 = Number(c[1] ?? 10);
                const x2 = Number(c[2] ?? (x1 + 80));
                const y2 = Number(c[3] ?? (y1 + 60));
                return {
                    id: String(r.id || ('r' + (idx + 1))),
                    shape: 'rect',
                    x: Math.round(x1),
                    y: Math.round(y1),
                    w: Math.max(15, Math.round(x2 - x1)),
                    h: Math.max(15, Math.round(y2 - y1)),
                    rad: 35
                };
            });
            this.hsCorrectRegion = String(parsed.correct_region || (this.hsRegions[0]?.id || ''));
        } else {
            this.hsImageUrl = '';
            this.hsRegions = [];
            this.hsCorrectRegion = '';
        }

        if (type === 'numberline') {
            this.nlMin = Number(parsed.min ?? 0);
            this.nlMax = Number(parsed.max ?? 100);
            this.nlStep = Number(parsed.step ?? 1) || 1;
            this.nlCorrectValue = Number(parsed.correct_value ?? 50);
            this.nlTolerance = Number(parsed.tolerance ?? 0);
        } else {
            this.nlMin = 0;
            this.nlMax = 100;
            this.nlStep = 1;
            this.nlCorrectValue = 50;
            this.nlTolerance = 0;
        }
    },

    buildInteractionJson() {
        if (!this.interactionType) return '';
        if (this.interactionType === 'numberline') {
            return JSON.stringify({
                min: Number(this.nlMin ?? 0),
                max: Number(this.nlMax ?? 100),
                step: Math.max(0.01, Number(this.nlStep || 1)),
                correct_value: Number(this.nlCorrectValue ?? 0),
                tolerance: Math.max(0, Number(this.nlTolerance ?? 0))
            });
        }
        if (this.interactionType === 'hotspot') {
            const regions = (this.hsRegions || []).map(r => {
                const id = String(r.id || 'r1').trim() || 'r1';
                if (r.shape === 'circle') {
                    return {
                        id,
                        shape: 'circle',
                        coords: [
                            Math.max(0, Number(r.x || 0)),
                            Math.max(0, Number(r.y || 0)),
                            Math.max(10, Number(r.rad || 35))
                        ]
                    };
                }
                const x = Math.max(0, Number(r.x || 0));
                const y = Math.max(0, Number(r.y || 0));
                const w = Math.max(10, Number(r.w || 60));
                const h = Math.max(10, Number(r.h || 50));
                return {
                    id,
                    shape: 'rect',
                    coords: [x, y, x + w, y + h]
                };
            });
            return JSON.stringify({
                image_url: String(this.hsImageUrl || '').trim(),
                regions: regions,
                correct_region: String(this.hsCorrectRegion || (regions[0]?.id || '')).trim()
            });
        }
        return '';
    },

    addHotspotRegion(x = 20, y = 20, shape = 'rect') {
        let num = (this.hsRegions || []).length + 1;
        const used = new Set((this.hsRegions || []).map(r => r.id));
        while (used.has('r' + num)) num++;
        const id = 'r' + num;
        this.hsRegions.push({ id, shape, x: Math.round(x), y: Math.round(y), w: 80, h: 60, rad: 35 });
        if (!this.hsCorrectRegion) this.hsCorrectRegion = id;
        this.isDirty = true;
    },

    onHotspotPreviewClick(event) {
        const rect = event.target.getBoundingClientRect();
        const clickX = Math.max(0, event.clientX - rect.left - 40);
        const clickY = Math.max(0, event.clientY - rect.top - 30);
        this.addHotspotRegion(clickX, clickY);
    },

    removeHotspotRegion(idx) {
        const removed = this.hsRegions[idx];
        this.hsRegions.splice(idx, 1);
        if (removed && this.hsCorrectRegion === removed.id) {
            this.hsCorrectRegion = this.hsRegions[0]?.id || '';
        }
        this.isDirty = true;
    },

    async uploadHotspotImage(event, targetField = 'hsImageUrl') {
        const file = event.target?.files?.[0];
        if (!file) return;
        this.hsUploading = true;
        try {
            const fd = new FormData();
            fd.append('file', file);
            fd.append('_token', '{{ csrf_token() }}');
            const resp = await fetch(`{{ route('cbt.question_banks.upload_image') }}`, {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: fd
            });
            const res = await resp.json();
            if (res.success && res.url) {
                this[targetField] = res.url;
                if (targetField === 'hsImageUrl') this.isDirty = true;
                cbtToast('success', 'Gambar hotspot berhasil diunggah.');
            } else {
                cbtToast('error', res.message || 'Gagal mengunggah gambar.');
            }
        } catch (e) {
            cbtToast('error', 'Gagal mengunggah gambar hotspot.');
        } finally {
            this.hsUploading = false;
            if (event.target) event.target.value = '';
        }
    },

    get selectedParentStimulusHtml() {
        const pid = Number(this.currentParentId || 0);
        if (!pid) return '';
        const found = (this.stimulusGroups || []).find(g => Number(g.id) === pid);
        return found ? (found.stimulus || '') : '';
    },

    get currentGridNumbers() {
        return this.gridNumbersByType[this.activeType] || [];
    },
    get completedList() {
        return this.completedByType[this.activeType] || [];
    },
    get incompleteList() {
        return this.incompleteByType[this.activeType] || [];
    },
    get totalGrid() {
        return this.currentGridNumbers.length || this.totalGridByType[this.activeType] || 0;
    },
    get activeDisplayNo() {
        const idx = this.currentGridNumbers.indexOf(this.activeNo);
        return idx >= 0 ? idx + 1 : this.activeNo;
    },
    get prevNumber() {
        const list = this.currentGridNumbers;
        const idx = list.indexOf(this.activeNo);
        return idx > 0 ? list[idx - 1] : null;
    },
    get nextNumber() {
        const list = this.currentGridNumbers;
        const idx = list.indexOf(this.activeNo);
        if (idx >= 0 && idx < list.length - 1) return list[idx + 1];
        return null;
    },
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
        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('no', String(no));
            url.searchParams.set('tab', String(this.activeType));
            window.history.replaceState({}, '', url.toString());
        }
        loadQuestionData(no);
    },
    selectType(type) {
        const nextType = Number(type);
        if (this.activeType === nextType) return;
        this.activeType = nextType;
        if (typeof syncMainEditorHeight === 'function') {
            syncMainEditorHeight(nextType);
        }
        const nums = this.currentGridNumbers;
        // Saat berpindah jenis soal, mulai kembali dari nomor pertama tab tersebut.
        if (nums.length > 0) {
            this.activeNo = nums[0];
        } else {
            this.activeNo = 1;
        }
        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('no', String(this.activeNo));
            url.searchParams.set('tab', String(nextType));
            window.history.replaceState({}, '', url.toString());
        }
        if (!this.isDirty) {
            loadQuestionData(this.activeNo);
        }
        if (nextType === 3 && !this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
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
            const q = CBT_QUESTIONS[questionCacheKey(this.activeType, this.activeNo)];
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
    // Saat berpindah bentuk, kunci dibawa selama field tujuan masih kosong: huruf
    // multikunci berarti pernyataan benar, sisanya salah, dan sebaliknya, supaya
    // jawaban tidak tampak hilang. Isian yang sudah ada tidak pernah ditimpa.
    setBentukPg2(bentuk) {
        if (this.bentukPg2 === bentuk) return;
        this.bentukPg2 = bentuk;
        this.hurufOpsiAktif().forEach(k => {
            if (bentuk === 'pgkk') {
                // Multikunci hanya menandai jawaban benar; pernyataan terisi lain
                // otomatis Salah. Baris kosong dan isian yang sudah ada tidak disentuh.
                if (this.selectedBs[k] === '' && this.isPernyataanTerisi(k)) {
                    this.selectedBs[k] = this.selectedKeysPG2.includes(k) ? 'B' : 'S';
                }
            } else if (this.selectedBs[k] === 'B' && !this.selectedKeysPG2.includes(k)) {
                this.selectedKeysPG2.push(k);
            }
        });
        this.isDirty = true;
    },
    pg2MinOptions() {
        return Math.min(3, this.opsiCount);
    },
    tambahOpsiPg2() {
        if (this.pg2OptionCount < this.opsiCount) {
            this.pg2OptionCount++;
            this.isDirty = true;
        }
    },
    hapusOpsiPg2(idx) {
        if (this.pg2OptionCount <= this.pg2MinOptions()) {
            cbtToast('warning', 'Soal PG Kompleks minimal memiliki ' + this.pg2MinOptions() + ' opsi.');
            return;
        }
        const huruf = ['A', 'B', 'C', 'D', 'E'];
        const count = this.pg2OptionCount;
        // Ambil nilai teks terbaru dari TinyMCE (jika aktif) atau optionsMap
        const vals = [];
        for (let i = 0; i < count; i++) {
            const L = huruf[i];
            const ed = (window.tinymce && tinymce.get('opsi2_' + L.toLowerCase())) || null;
            vals.push(ed ? ed.getContent({ format: 'html' }) : (this.optionsMap[L] || ''));
        }
        // Geser opsi setelahnya ke atas agar huruf tetap berurutan A, B, C, ...
        const newKeys = [];
        const newBs = this.kosongBenarSalah();
        let writeIdx = 0;
        for (let i = 0; i < count; i++) {
            if (i === idx) continue;
            const oldL = huruf[i];
            const newL = huruf[writeIdx];
            this.optionsMap[newL] = vals[i];
            if (typeof setEditorValue === 'function') {
                setEditorValue('#opsi2_' + newL.toLowerCase(), vals[i]);
            }
            if (this.selectedKeysPG2.includes(oldL)) {
                newKeys.push(newL);
            }
            if (this.selectedBs[oldL]) {
                newBs[newL] = this.selectedBs[oldL];
            }
            writeIdx++;
        }
        const lastL = huruf[count - 1];
        this.optionsMap[lastL] = '';
        if (typeof setEditorValue === 'function') {
            setEditorValue('#opsi2_' + lastL.toLowerCase(), '');
        }
        this.selectedKeysPG2 = newKeys;
        this.selectedBs = newBs;
        this.pg2OptionCount = count - 1;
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
    shortTypeCode(t, bentuk) {
        if (Number(t) === 2 && bentuk === 'pgkk') return 'PGK-BS';
        return { 1: 'PG', 2: 'PGK', 3: 'JODOH', 4: 'ISIAN', 5: 'ESAI' }[Number(t)] || 'PG';
    },
    aiResetModal() {
        this.aiStep = 1;
        this.aiPreview = [];
        this.aiSelected = [];
        this.aiFallbackWarning = '';
        // Bentuk PG Kompleks yang dipilih guru di editor ikut terbawa ke modal,
        // supaya butir AI yang lahir punya bentuk yang sama dengan yang sedang dikerjakan.
        this.aiSubtipePg2 = this.activeType === 2 ? this.bentukPg2 : 'pgk';
        this.aiBloom = this.currentBloom || 'C2';
        if (typeof window.cbtAiInitDefaults === 'function') {
            window.cbtAiInitDefaults(this);
        }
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
        <div class="flex flex-col gap-2.5 border-b border-line bg-surface-muted px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary-600 text-sm font-extrabold text-white shadow-sm"
                      x-text="activeDisplayNo"></span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-sm font-bold text-ink-strong">Butir Soal Nomor <span x-text="activeDisplayNo"></span></span>
                    <x-admin::badge variant="primary" class="text-[0.68rem]" x-text="'Tipe: ' + labelTipe(activeType, bentukPg2)"></x-admin::badge>
                    <span class="soal-dirty-badge" x-show="isDirty" x-cloak>
                        <i class="ri ri-error-warning-fill"></i> Belum disimpan
                    </span>
                </div>
            </div>

            {{-- Metadata Quick Controls --}}
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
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
                    <input type="number" step="0.1" name="bobot" class="{{ $inpSm }} w-[58px] text-center font-bold"
                           x-model="currentWeight">
                </div>

                {{-- Tujuan Pembelajaran --}}
                <div class="flex items-center gap-1">
                    <span class="text-[0.7rem] font-semibold text-ink-muted">TP:</span>
                    <select name="tujuan_pembelajaran_id" class="{{ $inpSm }} w-auto max-w-[260px]" x-model="currentTujuan">
                        <option value="">-- Tanpa TP --</option>
                        @foreach($tujuanList ?? [] as $tp)
                            <option value="{{ $tp->id }}"
                                    data-kode="{{ $tp->kode }}"
                                    data-deskripsi="{{ $tp->deskripsi }}"
                                    data-full="{{ $tp->kode }} — {{ $tp->deskripsi }}">{{ $tp->kode }} — {{ \Illuminate\Support\Str::limit($tp->deskripsi, 45) }}</option>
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
                <template x-for="(num, idx) in currentGridNumbers" :key="activeType + '_' + num">
                    <button type="button" class="num-palette-btn"
                            :class="{
                                'is-active': activeNo === num,
                                'is-complete': isCompleted(num) && activeNo !== num,
                                'is-incomplete': isIncomplete(num) && !isCompleted(num) && activeNo !== num
                            }"
                            :aria-current="activeNo === num ? 'true' : 'false'"
                            :title="'No. ' + (idx + 1) + (num !== idx + 1 ? ' (No. bank: ' + num + ')' : '') + (isCompleted(num) ? ' (selesai)' : (isIncomplete(num) ? ' (belum ada kunci)' : ' (belum diisi)'))"
                            @click="selectNumber(num)"
                            :aria-label="'Buka butir soal nomor ' + (idx + 1)"
                            x-text="idx + 1">
                    </button>
                </template>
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

            {{-- ── Tata Letak Dinamis: 1 kolom susun ke bawah khusus Menjodohkan (tab 3), 2 kolom untuk lainnya ── --}}
            <div :class="activeType === 3 ? 'space-y-5' : 'grid grid-cols-1 items-start gap-4 lg:grid-cols-12'">

                {{-- Kolom Kiri / Atas: Teks Stimulus & Pertanyaan --}}
                <div :class="activeType === 3 ? 'w-full' : 'lg:col-span-7'">
                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                        <label for="editor_soal" class="{{ $lbl }} mb-0">
                            <i class="ri ri-article-line mr-1 text-primary-600 dark:text-primary-400"></i> Teks Stimulus &amp; Pertanyaan Soal <span class="text-red-600">*</span>
                        </label>
                        <span class="text-[0.68rem] text-ink-muted">Dukungan format HTML, gambar, rumus KaTeX / Math.</span>
                    </div>
                    <details class="mb-2 rounded-lg border border-line bg-surface-muted p-2" :open="Boolean(currentParentId || currentStimulus)">
                        <summary class="cursor-pointer text-xs font-bold text-ink-muted hover:text-ink-strong">
                            Stimulus bersama (item set / AKM) — opsional
                            <span x-show="Number(currentParentId) > 0" class="ml-1.5 inline-flex items-center rounded bg-blue-100 px-1.5 py-0.5 text-[0.65rem] font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">Terhubung ke Grup</span>
                        </summary>
                        <div class="mt-2 space-y-2">
                            <div>
                                <label for="editor_parent_id" class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Gunakan Stimulus Group dari Butir Lain</label>
                                <select id="editor_parent_id" name="parent_id" x-model.number="currentParentId" @change="isDirty = true" class="{{ $inp }} text-xs">
                                    <option value="0">— Tulis Stimulus Sendiri / Tidak Pakai Grup —</option>
                                    <template x-for="g in stimulusGroups" :key="g.id">
                                        <option :value="g.id" :disabled="g.id === currentQuestionId" x-text="'Stimulus Soal No. ' + g.number + ' — ' + g.preview"></option>
                                    </template>
                                </select>
                            </div>
                            <template x-if="Number(currentParentId) > 0">
                                <div class="rounded-lg border border-blue-200 bg-blue-50/60 p-2.5 text-xs text-ink-strong dark:border-blue-800 dark:bg-blue-950/30">
                                    <div class="mb-1 text-[0.68rem] font-semibold text-blue-700 dark:text-blue-300">Pratinjau Stimulus Induk (hanya baca — ubah di soal induknya):</div>
                                    <div class="prose prose-sm max-w-none" x-html="selectedParentStimulusHtml"></div>
                                </div>
                            </template>
                            <div x-show="!Number(currentParentId)">
                                <label for="editor_stimulus" class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Teks / Tabel / Grafik Stimulus (jika diisi, butir ini bisa dijadikan induk Stimulus Group)</label>
                                <textarea id="editor_stimulus" name="stimulus" rows="4" class="{{ $inp }} text-xs" placeholder="Teks/tabel/grafik stimulus yang dibagikan ke beberapa butir...">{{ $currentData['stimulus'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </details>
                    <details class="mb-2 rounded-lg border border-line bg-surface-muted p-2" :open="Boolean(simulationUrl)">
                        <summary class="cursor-pointer text-xs font-bold text-ink-muted hover:text-ink-strong">Simulasi interaktif (STEM) — opsional</summary>
                        <input id="editor_simulation_url" name="simulation_url" type="url" x-model="simulationUrl" @input="isDirty = true" class="{{ $inp }} mt-2 text-xs" placeholder="https://phet.colorado.edu/..." value="{{ $currentData['simulation_url'] ?? '' }}">
                        <p class="mt-1 text-[0.65rem] text-ink-muted">URL simulasi (PhET, virtual lab) yang akan disematkan pada butir.</p>
                    </details>
                    <details class="mb-2 rounded-lg border border-line bg-surface-muted p-2" :open="Boolean(interactionType)">
                        <summary class="cursor-pointer text-xs font-bold text-ink-muted hover:text-ink-strong">
                            Butir interaktif AKM (hotspot / number line) — opsional
                            <span x-show="Boolean(interactionType)" class="ml-1.5 inline-flex items-center rounded bg-emerald-100 px-1.5 py-0.5 text-[0.65rem] font-semibold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300" x-text="interactionType === 'hotspot' ? 'Hotspot Gambar' : 'Garis Bilangan'"></span>
                        </summary>

                        <input type="hidden" id="editor_interaction_data" name="interaction_data" :value="buildInteractionJson()">

                        <div class="mt-2 space-y-3">
                            <div>
                                <label for="editor_interaction_type" class="block text-[0.68rem] font-bold text-ink-muted">Tipe Interaktif</label>
                                <select id="editor_interaction_type" name="interaction_type" x-model="interactionType" @change="isDirty = true" class="{{ $inp }} mt-1 text-xs">
                                    <option value="">(Tidak interaktif)</option>
                                    <option value="hotspot">Hotspot (Klik Area pada Gambar)</option>
                                    <option value="numberline">Number Line (Garis Bilangan)</option>
                                </select>
                            </div>

                            {{-- Form Builder: Number Line --}}
                            <template x-if="interactionType === 'numberline'">
                                <div class="space-y-3 rounded-lg border border-line bg-surface p-3">
                                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                                        <div>
                                            <label class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Nilai Minimum (Min)</label>
                                            <input type="number" step="any" x-model.number="nlMin" @input="isDirty = true" class="{{ $inpSm }} w-full text-xs">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Nilai Maksimum (Max)</label>
                                            <input type="number" step="any" x-model.number="nlMax" @input="isDirty = true" class="{{ $inpSm }} w-full text-xs">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Kelipatan (Step)</label>
                                            <input type="number" step="any" min="0.01" x-model.number="nlStep" @input="isDirty = true" class="{{ $inpSm }} w-full text-xs">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-400">Nilai Kunci Benar</label>
                                            <input type="number" step="any" x-model.number="nlCorrectValue" @input="isDirty = true" class="{{ $inpSm }} w-full border-emerald-400 text-xs font-bold">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Toleransi (&plusmn;)</label>
                                            <input type="number" step="any" min="0" x-model.number="nlTolerance" @input="isDirty = true" class="{{ $inpSm }} w-full text-xs" placeholder="0">
                                        </div>
                                    </div>
                                    <div class="rounded-lg border border-line bg-surface-muted p-2.5">
                                        <div class="mb-1 flex items-center justify-between text-[0.68rem] font-semibold text-ink-muted">
                                            <span>Pratinjau Garis Bilangan</span>
                                            <span>Kunci: <strong class="text-emerald-600" x-text="nlCorrectValue"></strong> (&plusmn;<span x-text="nlTolerance || 0"></span>)</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[0.7rem] font-bold text-ink-muted" x-text="nlMin"></span>
                                            <input type="range" :min="nlMin" :max="nlMax" :step="nlStep || 1" :value="nlCorrectValue" disabled class="flex-1 accent-blue-600">
                                            <span class="text-[0.7rem] font-bold text-ink-muted" x-text="nlMax"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Form Builder: Hotspot --}}
                            <template x-if="interactionType === 'hotspot'">
                                <div class="space-y-3 rounded-lg border border-line bg-surface p-3">
                                    <div>
                                        <label class="mb-1 block text-[0.68rem] font-bold text-ink-muted">Gambar Hotspot</label>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <input type="url" x-model="hsImageUrl" @input="isDirty = true" class="{{ $inpSm }} min-w-0 flex-1 text-xs" placeholder="Tempel URL gambar atau unggah gambar di kanan...">
                                            <label class="{{ $btnGhost }} cursor-pointer whitespace-nowrap px-2.5 py-1.5 text-[0.72rem]">
                                                <i class="ri ri-upload-2-line mr-1"></i>
                                                <span x-text="hsUploading ? 'Mengunggah...' : 'Unggah Gambar'"></span>
                                                <input type="file" accept="image/*" class="hidden" @change="uploadHotspotImage($event)" :disabled="hsUploading">
                                            </label>
                                        </div>
                                    </div>

                                    <template x-if="hsImageUrl">
                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <span class="text-[0.68rem] font-semibold text-ink-muted">
                                                    <i class="ri ri-cursor-line mr-1 text-primary-600"></i> Klik pada gambar untuk menambah area klik baru:
                                                </span>
                                                <button type="button" class="{{ $btnGhost }} px-2 py-0.5 text-[0.68rem]" @click="addHotspotRegion(20, 20)">+ Tambah Area</button>
                                            </div>
                                            <div class="relative inline-block max-w-full overflow-auto rounded-lg border border-line bg-slate-100 dark:bg-slate-900">
                                                <img :src="hsImageUrl" alt="Pratinjau Hotspot" class="block max-w-none cursor-crosshair select-none" @click="onHotspotPreviewClick($event)">
                                                <template x-for="(r, rIdx) in hsRegions" :key="r.id + '-' + rIdx">
                                                    <div class="absolute flex items-center justify-center border-2 text-[0.65rem] font-bold shadow-xs transition-colors"
                                                         :class="[hsCorrectRegion === r.id ? 'border-emerald-500 bg-emerald-500/25 text-emerald-900' : 'border-blue-500 border-dashed bg-blue-500/15 text-blue-900', r.shape === 'circle' ? 'rounded-full' : 'rounded']"
                                                         :style="r.shape === 'circle' ? `left:${r.x - (r.rad || 35)}px;top:${r.y - (r.rad || 35)}px;width:${(r.rad || 35)*2}px;height:${(r.rad || 35)*2}px;` : `left:${r.x}px;top:${r.y}px;width:${r.w}px;height:${r.h}px;`"
                                                         @click.stop="hsCorrectRegion = r.id; isDirty = true"
                                                         title="Klik area ini untuk menjadikannya kunci benar">
                                                        <span class="rounded bg-white/85 px-1 py-0.5 text-[0.6rem] text-slate-800" x-text="r.id + (hsCorrectRegion === r.id ? ' (Kunci)' : '')"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between">
                                            <span class="text-[0.68rem] font-bold text-ink-muted">Daftar Area Klik (Hotspot)</span>
                                            <button type="button" x-show="!hsImageUrl" class="{{ $btnGhost }} px-2 py-0.5 text-[0.68rem]" @click="addHotspotRegion(20, 20)">+ Tambah Area</button>
                                        </div>
                                        <template x-if="hsRegions.length === 0">
                                            <p class="text-[0.68rem] italic text-ink-muted">Belum ada area klik. Unggah/masukkan gambar lalu klik pada gambar, atau klik "+ Tambah Area".</p>
                                        </template>
                                        <template x-for="(r, rIdx) in hsRegions" :key="rIdx">
                                            <div class="grid grid-cols-12 items-center gap-1.5 rounded-lg border border-line bg-surface-muted p-1.5 text-[0.7rem]">
                                                <label class="col-span-3 flex cursor-pointer items-center gap-1 font-semibold text-ink-strong" title="Pilih sebagai jawaban benar">
                                                    <input type="radio" class="{{ $chk }}" name="hs_correct_radio" :value="r.id" x-model="hsCorrectRegion" @change="isDirty = true">
                                                    <input type="text" x-model="r.id" @input="isDirty = true" class="{{ $inpSm }} w-full px-1.5 py-0.5 text-[0.7rem] font-bold" placeholder="r1">
                                                </label>
                                                <div class="col-span-2">
                                                    <select x-model="r.shape" @change="isDirty = true" class="{{ $inpSm }} w-full px-1 py-0.5 text-[0.68rem]" title="Bentuk area">
                                                        <option value="rect">Kotak</option>
                                                        <option value="circle">Lingkaran</option>
                                                    </select>
                                                </div>
                                                <div class="col-span-2">
                                                    <input type="number" x-model.number="r.x" @input="isDirty = true" class="{{ $inpSm }} w-full px-1 py-0.5 text-[0.7rem]" :title="r.shape === 'circle' ? 'Pusat X (px)' : 'Posisi X (px)'" placeholder="X">
                                                </div>
                                                <div class="col-span-2">
                                                    <input type="number" x-model.number="r.y" @input="isDirty = true" class="{{ $inpSm }} w-full px-1 py-0.5 text-[0.7rem]" :title="r.shape === 'circle' ? 'Pusat Y (px)' : 'Posisi Y (px)'" placeholder="Y">
                                                </div>
                                                <template x-if="r.shape !== 'circle'">
                                                    <div class="col-span-2 flex gap-1">
                                                        <input type="number" min="10" x-model.number="r.w" @input="isDirty = true" class="{{ $inpSm }} w-full px-1 py-0.5 text-[0.7rem]" title="Lebar (px)" placeholder="L">
                                                        <input type="number" min="10" x-model.number="r.h" @input="isDirty = true" class="{{ $inpSm }} w-full px-1 py-0.5 text-[0.7rem]" title="Tinggi (px)" placeholder="T">
                                                    </div>
                                                </template>
                                                <template x-if="r.shape === 'circle'">
                                                    <div class="col-span-2">
                                                        <input type="number" min="10" x-model.number="r.rad" @input="isDirty = true" class="{{ $inpSm }} w-full px-1 py-0.5 text-[0.7rem]" title="Radius lingkaran (px)" placeholder="Radius">
                                                    </div>
                                                </template>
                                                <div class="text-right">
                                                    <button type="button" class="text-red-500 hover:text-red-700" @click="removeHotspotRegion(rIdx)" title="Hapus area">
                                                        <i class="ri ri-delete-bin-line"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </details>
                    <textarea id="editor_soal" name="soal" rows="7" class="{{ $inp }} text-xs" placeholder="Ketik teks pertanyaan atau stimulus soal di sini...">{{ $currentData['content'] ?? '' }}</textarea>
                </div>

                {{-- Kolom Kanan / Bawah: Opsi / Kunci Jawaban (DYNAMIC ANSWERS SECTION) --}}
                <div :class="activeType === 3 ? 'w-full border-t border-line pt-5' : 'lg:col-span-5'">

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
                                     x-show="{{ $idx }} < pg2OptionCount"
                                     :aria-hidden="{{ $idx }} < pg2OptionCount ? 'false' : 'true'"
                                     :class="{ 'is-selected-key': (bentukPg2 === 'pgk' && selectedKeysPG2.includes('{{ $huruf }}'))
                                         || (bentukPg2 === 'pgkk' && ['B','S'].includes(selectedBs['{{ $huruf }}'])) }">
                                    <div class="flex items-start gap-3">
                                        <div class="mt-1" x-show="bentukPg2 === 'pgk'">
                                            <input type="checkbox" name="jawaban_benar_pg2[]" value="{{ $huruf }}"
                                                   class="{{ $chk }} h-5 w-5" id="kunci_pg2_{{ strtolower($huruf) }}"
                                                   :checked="selectedKeysPG2.includes('{{ $huruf }}')"
                                                   :disabled="{{ $idx }} >= pg2OptionCount || bentukPg2 !== 'pgk'"
                                                   @change="toggleKeyPG2('{{ $huruf }}')">
                                        </div>
                                        <div class="pt-0.5" x-show="bentukPg2 === 'pgkk'" x-cloak>
                                            <select name="jawaban_pgkk[{{ $huruf }}]" id="bs_pgkk_{{ strtolower($huruf) }}"
                                                    class="{{ $inpSm }} w-[92px] font-bold"
                                                    aria-label="Status Benar atau Salah pernyataan {{ $huruf }}"
                                                    x-model="selectedBs['{{ $huruf }}']"
                                                    :disabled="{{ $idx }} >= pg2OptionCount">
                                                <option value="">—</option>
                                                <option value="B">Benar</option>
                                                <option value="S">Salah</option>
                                            </select>
                                        </div>
                                        <div class="flex-1">
                                            <div class="mb-1 flex items-center justify-between gap-2">
                                                <label class="block text-xs font-bold text-ink-strong" for="kunci_pg2_{{ strtolower($huruf) }}">
                                                    <span x-text="bentukPg2 === 'pgkk' ? 'Pernyataan' : 'Pernyataan / Opsi'">Pernyataan / Opsi</span> {{ $huruf }}
                                                </label>
                                                <button type="button" class="{{ $btnDangerSm }}"
                                                        :disabled="pg2OptionCount <= pg2MinOptions()"
                                                        :title="pg2OptionCount <= pg2MinOptions() ? 'Minimal ' + pg2MinOptions() + ' opsi' : 'Hapus opsi {{ $huruf }}'"
                                                        @click="hapusOpsiPg2({{ $idx }})">
                                                    <i class="ri ri-delete-bin-line"></i>
                                                </button>
                                            </div>
                                            <textarea name="options[{{ $huruf }}]" id="opsi2_{{ strtolower($huruf) }}" rows="2" class="{{ $inp }} text-xs"
                                                      x-model="optionsMap['{{ $huruf }}']"
                                                      :disabled="{{ $idx }} >= pg2OptionCount"
                                                      placeholder="Teks opsi / pernyataan {{ $huruf }}...">{{ $currentData['options'][$huruf] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
                            <button type="button" class="{{ $btnGhost }}"
                                    x-show="pg2OptionCount < opsiCount"
                                    @click="tambahOpsiPg2()">
                                <i class="ri ri-add-line text-primary-600"></i> Tambah Opsi (<span x-text="pg2OptionCount"></span>/<span x-text="opsiCount"></span>)
                            </button>
                            <span class="text-[0.68rem] text-ink-muted">
                                Minimal <strong x-text="pg2MinOptions()"></strong> opsi, maksimal <strong x-text="opsiCount"></strong> opsi.
                            </span>
                        </div>

                        <div class="mt-2 text-[0.68rem] text-ink-muted" x-show="bentukPg2 === 'pgkk'" x-cloak>
                            <i class="ri ri-information-line mr-1"></i>
                            Semua pernyataan yang terisi wajib diberi status; siswa menilai setiap baris Benar atau Salah,
                            dan nilai dihitung per baris yang cocok.
                        </div>
                    </div>

                    {{-- 3. Menjodohkan --}}
                    <div x-show="activeType === 3" x-cloak class="rounded-xl border border-line bg-surface shadow-sm">
                        {{-- Card Header --}}
                        <div class="flex items-center gap-2 border-b border-line px-4 py-2.5">
                            <i class="ri ri-arrow-left-right-line text-sm text-ink-muted"></i>
                            <span class="text-xs font-bold text-ink-strong">Pasangan Menjodohkan</span>
                        </div>

                        <div class="p-4">
                            {{-- Toolbar Atas: Mode Tampilan (Line/Table), Dropdown Relasi, Tombol Edit Konten / Selesai --}}
                            <div class="mb-4 flex flex-wrap items-center justify-between gap-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    {{-- Toggle Line / Table (2 tombol ikon) --}}
                                    <div class="inline-flex rounded-lg border border-line bg-surface p-0.5 shadow-xs">
                                        <button type="button"
                                                @click="setMatchingDisplayMode('line')"
                                                title="Tampilan Tarik Garis (Line)"
                                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md text-sm transition"
                                                :class="matchingDisplayMode === 'line'
                                                    ? 'bg-blue-600 text-white shadow-xs'
                                                    : 'text-ink-muted hover:bg-surface-muted hover:text-ink-strong'">
                                            <i class="ri ri-list-check-2"></i>
                                        </button>
                                        <button type="button"
                                                @click="setMatchingDisplayMode('table')"
                                                title="Tampilan Matriks Tabel"
                                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-md text-sm transition"
                                                :class="matchingDisplayMode === 'table'
                                                    ? 'bg-blue-600 text-white shadow-xs'
                                                    : 'text-ink-muted hover:bg-surface-muted hover:text-ink-strong'">
                                            <i class="ri ri-table-2"></i>
                                        </button>
                                    </div>

                                    {{-- Dropdown Tipe Relasi --}}
                                    <select class="h-9 min-w-[210px] cursor-pointer rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                                            :value="matchingMatchType"
                                            @change="setMatchingMatchType($event.target.value)">
                                        <option value="one_to_one">1 baris → 1 jawaban</option>
                                        <option value="one_to_many">1 baris → banyak jawaban</option>
                                    </select>
                                </div>

                                {{-- Tombol Kuning "Edit Konten" / Hijau "Selesai" --}}
                                <button type="button"
                                        @click="matchingEditContent = !matchingEditContent; activeEditMatchLeft = null; if (!matchingEditContent && matchingDisplayMode === 'line') $nextTick(() => drawMatchingLines())"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-bold shadow-xs transition"
                                        :class="matchingEditContent
                                            ? 'bg-emerald-500 text-white hover:bg-emerald-600'
                                            : 'bg-amber-400 text-slate-900 hover:bg-amber-500'">
                                    <i class="ri" :class="matchingEditContent ? 'ri-check-line' : 'ri-pencil-line'"></i>
                                    <span x-text="matchingEditContent ? 'Selesai' : 'Edit Konten'"></span>
                                </button>
                            </div>

                            {{-- ── MODE 1: INTERAKTIF KUNCI & PREVIEW (Default) ── --}}
                            <div x-show="!matchingEditContent">
                                {{-- 1A. Tampilan Tarik Garis (Line SVG) --}}
                                <div x-show="matchingDisplayMode === 'line'" class="relative rounded-xl border border-line/60 bg-surface p-4" id="matching-preview-wrap">
                                    <svg id="matching-preview-svg"
                                         class="pointer-events-none absolute inset-0 z-10 h-full w-full overflow-visible"
                                         aria-hidden="true"></svg>

                                    <div class="grid grid-cols-2 gap-12 sm:gap-20" id="matching-preview-grid">
                                        {{-- Kolom Kiri: PERNYATAAN --}}
                                        <div id="matching-left-col">
                                            <div class="mb-3 flex justify-center">
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-3.5 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-white shadow-xs">
                                                    <i class="ri ri-newspaper-line"></i> Pernyataan
                                                </span>
                                            </div>
                                            <div class="space-y-3">
                                                <template x-for="(item, i) in matchingPreviewLefts" :key="item.id + '_pl'">
                                                    <div @click="clickEditMatchLeft(item.idx)"
                                                         class="matching-left-item relative flex cursor-pointer select-none items-center justify-between gap-2 rounded-xl border px-3.5 py-3 text-xs transition-all"
                                                         :class="activeEditMatchLeft === item.idx ? 'ring-2 ring-blue-500/40' : ''"
                                                         :style="'border-color:' + (activeEditMatchLeft === item.idx ? '#2563eb' : matchingLeftTheme(i).stroke) + '; background-color:' + matchingLeftTheme(i).bg"
                                                         :data-left-idx="item.idx"
                                                         :data-color="matchingLeftTheme(i).stroke">
                                                        <span class="flex-1 leading-relaxed text-slate-800 [&>p]:m-0" x-html="item.text"></span>
                                                        <span class="matching-dot-l h-2.5 w-2.5 shrink-0 rounded-full"
                                                              :style="'background:' + matchingLeftTheme(i).stroke"></span>
                                                    </div>
                                                </template>
                                                <template x-if="matchingPreviewLefts.length === 0">
                                                    <div class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400">
                                                        Belum ada pernyataan. Klik <strong>Edit Konten</strong> untuk menambahkan.
                                                    </div>
                                                </template>
                                            </div>
                                        </div>

                                        {{-- Kolom Kanan: PASANGAN --}}
                                        <div id="matching-right-col">
                                            <div class="mb-3 flex justify-center">
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 px-3.5 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-white shadow-xs">
                                                    <i class="ri ri-checkbox-circle-line"></i> Pasangan
                                                </span>
                                            </div>
                                            <div class="space-y-3">
                                                <template x-for="(p, pi) in matchingPreviewPool" :key="p.id + '_pr'">
                                                    <div @click="clickEditMatchRight(p.plain)"
                                                         class="matching-right-item relative flex cursor-pointer select-none items-center gap-2 rounded-xl border px-3.5 py-3 text-xs transition-all"
                                                         :class="activeEditMatchLeft !== null ? 'hover:ring-2 hover:ring-blue-400/40' : ''"
                                                         :style="matchingRightTheme(p.plain)
                                                             ? 'border-color:' + matchingRightTheme(p.plain).stroke + '; background-color:' + matchingRightTheme(p.plain).bg
                                                             : 'border-color:#cbd5e1; background-color:#ffffff'"
                                                         :data-plain="p.plain">
                                                        <span class="matching-dot-r h-2.5 w-2.5 shrink-0 rounded-full"
                                                              :style="'background:' + (matchingRightTheme(p.plain) ? matchingRightTheme(p.plain).stroke : '#cbd5e1')"></span>
                                                        <span class="flex-1 leading-relaxed text-slate-800 [&>p]:m-0" x-html="p.text"></span>
                                                    </div>
                                                </template>
                                                <template x-if="matchingPreviewPool.length === 0">
                                                    <div class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400">
                                                        Belum ada pasangan. Klik <strong>Edit Konten</strong> untuk menambahkan.
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 text-center text-[0.68rem] text-ink-muted" x-show="matchingPreviewLefts.length > 0 && matchingPreviewPool.length > 0">
                                        <span x-show="activeEditMatchLeft === null">Klik kotak <strong>Pernyataan</strong> di kiri lalu klik <strong>Pasangan</strong> di kanan untuk mengatur kunci garis.</span>
                                        <span x-show="activeEditMatchLeft !== null" class="font-semibold text-blue-600">Pernyataan dipilih — klik kotak Pasangan di kanan untuk menghubungkan / memutus garis.</span>
                                    </div>
                                </div>

                                {{-- 1B. Tampilan Matriks Tabel (Interaktif Radio / Checkbox) --}}
                                <div x-show="matchingDisplayMode === 'table'" class="overflow-x-auto rounded-xl border border-line bg-surface shadow-xs">
                                    <table class="w-full border-collapse text-xs">
                                        <thead>
                                            <tr class="border-b border-line bg-slate-50/90 dark:bg-slate-800/70">
                                                <th class="px-4 py-2.5 text-left text-[0.7rem] font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Pernyataan</th>
                                                <template x-for="(p, pi) in matchingPreviewPool" :key="'mth_' + p.id">
                                                    <th class="min-w-[130px] px-3 py-2.5 text-center text-[0.72rem] font-bold text-slate-700 dark:text-slate-200">
                                                        <span class="[&>p]:m-0 [&>p]:inline" x-html="p.text"></span>
                                                    </th>
                                                </template>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="(item, i) in matchingPreviewLefts" :key="'mtr_' + item.id">
                                                <tr class="border-b border-line/60 transition hover:bg-slate-50/50 dark:hover:bg-slate-800/40">
                                                    <td class="px-4 py-2.5 font-medium text-ink-strong">
                                                        <span class="[&>p]:m-0" x-html="item.text"></span>
                                                    </td>
                                                    <template x-for="(p, pi) in matchingPreviewPool" :key="'mtd_' + item.id + '_' + p.id">
                                                        <td class="px-3 py-2.5 text-center">
                                                            <label class="inline-flex cursor-pointer items-center justify-center p-1">
                                                                <input :type="matchingMatchType === 'one_to_one' ? 'radio' : 'checkbox'"
                                                                       :name="'edit_tbl_' + item.id"
                                                                       :checked="isMatchingKeyChecked(item.idx, p.plain)"
                                                                       @change="toggleMatchingKey(item.idx, p.plain)"
                                                                       class="h-4 w-4 cursor-pointer accent-blue-600">
                                                            </label>
                                                        </td>
                                                    </template>
                                                </tr>
                                            </template>
                                            <template x-if="matchingPreviewLefts.length === 0 || matchingPreviewPool.length === 0">
                                                <tr>
                                                    <td :colspan="matchingPreviewPool.length + 1" class="px-4 py-6 text-center text-xs text-slate-400">
                                                        Klik tombol <strong>Edit Konten</strong> untuk mengisi pernyataan dan pasangan.
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {{-- ── MODE 2: EDIT KONTEN (TinyMCE Baris & Kolom) ── --}}
                            <div x-show="matchingEditContent" x-cloak id="matching-pairs-container">
                                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                    {{-- Kolom Kiri: Pernyataan --}}
                                    <div>
                                        <div class="mb-3 flex justify-center">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-3.5 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-white shadow-xs">
                                                <i class="ri ri-newspaper-line"></i> Pernyataan
                                            </span>
                                        </div>
                                        <div class="space-y-3">
                                            <template x-for="(lItem, li) in matchingLeftItems" :key="lItem.id">
                                                <div class="relative rounded-lg border border-line bg-surface shadow-xs">
                                                    <div class="min-w-0">
                                                        <textarea rows="2" class="{{ $inpSm }} tp-pair-field w-full"
                                                                  x-model="lItem.text"
                                                                  @input="markDirty()"
                                                                  placeholder="Tulis pernyataan..."></textarea>
                                                    </div>
                                                    <button type="button"
                                                            :disabled="matchingLeftItems.length <= 1"
                                                            @click="hapusMatchingLeft(li)"
                                                            title="Hapus baris"
                                                            class="absolute right-1.5 top-1.5 z-10 flex h-6 w-6 cursor-pointer items-center justify-center rounded border border-line bg-surface text-xs text-ink-muted hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-40">
                                                        ×
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                        <button type="button"
                                                @click="tambahMatchingLeft()"
                                                class="mt-3 inline-flex cursor-pointer items-center gap-1 rounded-lg border border-dashed border-line-strong bg-surface px-3.5 py-1.5 text-xs font-semibold text-ink-muted transition hover:border-primary-400 hover:text-primary-600">
                                            + Tambah Baris
                                        </button>
                                    </div>

                                    {{-- Kolom Kanan: Pasangan --}}
                                    <div>
                                        <div class="mb-3 flex justify-center">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 px-3.5 py-1 text-[0.68rem] font-bold uppercase tracking-wider text-white shadow-xs">
                                                <i class="ri ri-checkbox-circle-line"></i> Pasangan
                                            </span>
                                        </div>
                                        <div class="space-y-3">
                                            <template x-for="(pItem, pi) in matchingPoolItems" :key="pItem.id">
                                                <div class="relative rounded-lg border border-line bg-surface shadow-xs">
                                                    <div class="min-w-0">
                                                        <textarea rows="2" class="{{ $inpSm }} tp-pair-field w-full"
                                                                  x-model="pItem.text"
                                                                  @input="markDirty()"
                                                                  placeholder="Tulis pasangan jawaban..."></textarea>
                                                    </div>
                                                    <button type="button"
                                                            :disabled="matchingPoolItems.length <= 1"
                                                            @click="hapusMatchingPool(pi)"
                                                            title="Hapus kolom"
                                                            class="absolute right-1.5 top-1.5 z-10 flex h-6 w-6 cursor-pointer items-center justify-center rounded border border-line bg-surface text-xs text-ink-muted hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-40">
                                                        ×
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                        <button type="button"
                                                @click="tambahMatchingPool()"
                                                class="mt-3 inline-flex cursor-pointer items-center gap-1 rounded-lg border border-dashed border-line-strong bg-surface px-3.5 py-1.5 text-xs font-semibold text-ink-muted transition hover:border-emerald-400 hover:text-emerald-600">
                                            + Tambah Kolom
                                        </button>
                                    </div>
                                </div>
                            </div>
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

                </div>{{-- /Bagian Bawah --}}
            </div>{{-- /Tata Letak 1 Kolom --}}

        </div>
    </x-admin::card>

    {{-- Action Bar Editor — menempel di bawah agar selalu terjangkau --}}
    <div class="soal-action-bar">
        <div class="soal-action-group">
            <button type="button" class="{{ $btnGhost }}"
                    :disabled="prevNumber === null"
                    @click="if (prevNumber !== null) selectNumber(prevNumber)">
                <i class="ri ri-arrow-left-line"></i> Sebelumnya<span x-show="prevNumber !== null"> (No. <span x-text="prevNumber"></span>)</span>
            </button>
            <button type="button" class="{{ $btnGhost }}"
                    :disabled="nextNumber === null"
                    @click="if (nextNumber !== null) selectNumber(nextNumber)">
                Berikutnya<span x-show="nextNumber !== null"> (No. <span x-text="nextNumber"></span>)</span> <i class="ri ri-arrow-right-line"></i>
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
                    :disabled="isSaving || isLocked || nextNumber === null"
                    @click="saveCurrentSoal(true)">
                <i class="ri ri-arrow-right-circle-line"></i> Simpan &amp; Lanjut<span x-show="nextNumber !== null"> No. <span x-text="nextNumber"></span></span>
            </button>
        </div>
    </div>
</form>

{{-- ── 4. Modal Soal Generator AI — Wizard 3 Langkah ────────────────────────── --}}
<div id="modalAiSoal" role="dialog" aria-modal="true" aria-labelledby="modalAiSoalTitle" tabindex="-1"
     x-show="aiModalOpen" x-cloak class="{{ $modalOverlay }}"
     @click.self="aiModalOpen = false" @keydown.escape.window="aiModalOpen = false">
    <div class="w-full max-w-5xl overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl flex max-h-[92vh] flex-col transition-all duration-200">
        {{-- Header gradien biru-indigo --}}
        <div class="flex shrink-0 items-center justify-between bg-gradient-to-r from-indigo-600 via-blue-600 to-blue-500 px-5 py-3 text-white">
            <div class="flex items-center gap-2.5">
                <i class="ri ri-robot-2-fill text-xl text-white/95"></i>
                <h6 class="m-0 text-sm font-bold tracking-tight text-white" id="modalAiSoalTitle">Soal Generator AI</h6>
            </div>
            <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/15 hover:text-white"
                    @click="aiModalOpen = false" aria-label="Tutup">
                <i class="ri ri-close-line text-lg"></i>
            </button>
        </div>

        {{-- 3-Step Progress Stepper --}}
        <div class="shrink-0 border-b border-line bg-surface px-5 py-2">
            <div class="mx-auto flex max-w-md items-center justify-center gap-2 text-xs">
                <div class="flex items-center gap-1.5">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold transition"
                          :class="aiStep >= 1 ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'bg-slate-200 text-slate-500'">1</span>
                    <span class="font-semibold" :class="aiStep === 1 ? 'text-blue-600' : 'text-ink-muted'">Konfigurasi</span>
                </div>
                <div class="h-px w-10 bg-line-strong"></div>
                <div class="flex items-center gap-1.5">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold transition"
                          :class="aiStep >= 2 ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400'">2</span>
                    <span class="font-semibold" :class="aiStep === 2 ? 'text-blue-600' : 'text-ink-muted'">Preview</span>
                </div>
                <div class="h-px w-10 bg-line-strong"></div>
                <div class="flex items-center gap-1.5">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-bold transition"
                          :class="isAiSaving || aiStep === 3 ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'bg-slate-200 text-slate-500 dark:bg-slate-700 dark:text-slate-400'">3</span>
                    <span class="font-semibold" :class="isAiSaving || aiStep === 3 ? 'text-blue-600' : 'text-ink-muted'">Simpan</span>
                </div>
            </div>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto">
            {{-- ── Langkah 1: Konfigurasi Permintaan ─────────────────────────── --}}
            <div class="space-y-3 p-4 text-xs" x-show="aiStep === 1" x-cloak>
                {{-- Banner Data dari Kisi-kisi --}}
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-800/60 dark:bg-emerald-950/20">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <i class="ri ri-links-line text-sm text-emerald-600 dark:text-emerald-400"></i>
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Data dari Kisi-kisi</span>
                                <span class="text-[0.69rem] text-emerald-700/80 dark:text-emerald-400/80"
                                      x-text="aiKartuLinked ? ('Terisi otomatis dari Kartu Soal' + (kartuJudul ? ' — ' + kartuJudul : '') + ' (TP & indikator soal)') : 'Tidak ada item kartu soal pada slot ini; menggunakan metadata editor'"></span>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[0.65rem] font-bold"
                              :class="aiKartuLinked ? 'bg-emerald-600/15 text-emerald-800 dark:text-emerald-200 border border-emerald-500/30' : 'bg-slate-200/80 text-slate-600 dark:bg-slate-700/60 dark:text-slate-300'">
                            <i class="ri" :class="aiKartuLinked ? 'ri-checkbox-circle-fill' : 'ri-information-line'"></i>
                            <span x-text="aiKartuLinked ? 'Kartu Soal Tertaut' : 'Metadata Editor'"></span>
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-[110px_88px_1fr_150px]">
                        <div class="rounded-lg border border-amber-200 bg-amber-50/90 px-2.5 py-1.5 dark:border-amber-800/50 dark:bg-amber-950/30">
                            <div class="text-[0.65rem] font-semibold text-amber-700 dark:text-amber-300"># No. Target</div>
                            <div class="mt-0.5 text-sm font-extrabold leading-none text-amber-800 dark:text-amber-200" x-text="activeDisplayNo"></div>
                        </div>
                        <div class="rounded-lg border border-blue-200 bg-blue-50/90 px-2.5 py-1.5 dark:border-blue-800/50 dark:bg-blue-950/30">
                            <div class="text-[0.65rem] font-semibold text-blue-700 dark:text-blue-300"><i class="ri ri-stack-line mr-0.5"></i>Jenis</div>
                            <div class="mt-0.5 text-sm font-extrabold leading-none text-blue-700 dark:text-blue-300" x-text="shortTypeCode(activeType, aiSubtipePg2)"></div>
                        </div>
                        <div class="col-span-2 sm:col-span-1 rounded-lg border border-line bg-surface px-2.5 py-1.5">
                            <label class="block text-[0.65rem] font-semibold text-ink-muted" for="ai_topic">
                                <i class="ri ri-price-tag-3-line mr-0.5"></i>Topik / Materi <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="ai_topic" x-model="aiTopik"
                                   class="mt-0.5 w-full border-0 bg-transparent p-0 text-xs font-bold text-ink-strong focus:outline-none focus:ring-0"
                                   placeholder="Isi topik materi...">
                        </div>
                        <div class="col-span-2 sm:col-span-1 rounded-lg border border-line bg-surface px-2.5 py-1.5">
                            <div class="text-[0.65rem] font-semibold text-ink-muted"><i class="ri ri-list-check-2 mr-0.5"></i>Tipe Soal</div>
                            <div class="mt-0.5 truncate text-xs font-bold text-ink-strong" x-text="labelTipe(activeType, aiSubtipePg2)"></div>
                        </div>
                    </div>

                    <div class="mt-2 grid grid-cols-1 gap-2 lg:grid-cols-2">
                        <div class="rounded-lg border border-line bg-surface px-2.5 py-1.5" x-show="aiTujuanText">
                            <div class="block text-[0.65rem] font-semibold text-ink-muted">
                                <i class="ri ri-flag-line mr-0.5"></i>Tujuan Pembelajaran (TP)
                            </div>
                            <div class="mt-0.5 text-[0.73rem] font-semibold leading-snug text-ink-strong" x-text="aiTujuanText"></div>
                        </div>

                        <div class="rounded-lg border border-line bg-surface px-2.5 py-1.5" :class="!aiTujuanText && 'lg:col-span-2'">
                            <label class="block text-[0.65rem] font-semibold text-ink-muted" for="ai_indikator">
                                <i class="ri ri-focus-3-line mr-0.5"></i>Indikator Soal
                            </label>
                            <textarea id="ai_indikator" x-model="aiIndikator" rows="2"
                                      class="mt-0.5 w-full resize-none border-0 bg-transparent p-0 text-[0.73rem] font-semibold leading-snug text-ink-strong focus:outline-none focus:ring-0"
                                      placeholder="Contoh: Disajikan stimulus kontekstual, peserta didik dapat menganalisis penerapan konsep..."></textarea>
                        </div>
                    </div>
                </div>

                {{-- Grid Konfigurasi AKM & Stimulus (3 kolom lega agar label tidak terpotong) --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_level_akm">
                            <i class="ri ri-bar-chart-line mr-1 text-blue-600"></i>Level AKM <span class="text-red-500">*</span>
                        </label>
                        <select id="ai_level_akm" class="{{ $inp }} py-1.5 text-xs" x-model="aiLevelAkm">
                            <option value="otomatis">Otomatis (sesuai C1–C6)</option>
                            <option value="L1">L1 — Pemahaman (C1–C2)</option>
                            <option value="L2">L2 — Penerapan (C3)</option>
                            <option value="L3">L3 — Penalaran (C4–C6)</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_konteks_akm">
                            <i class="ri ri-global-line mr-1 text-blue-600"></i>Konteks AKM <span class="text-red-500">*</span>
                        </label>
                        <select id="ai_konteks_akm" class="{{ $inp }} py-1.5 text-xs" x-model="aiKonteksAkm">
                            <option value="otomatis">Otomatis (campuran)</option>
                            <option value="personal">Personal</option>
                            <option value="sosial_budaya">Sosial Budaya</option>
                            <option value="saintifik">Saintifik</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_difficulty">
                            <i class="ri ri-speed-up-line mr-1 text-blue-600"></i>Tingkat Kesulitan <span class="text-red-500">*</span>
                        </label>
                        <select id="ai_difficulty" class="{{ $inp }} py-1.5 text-xs" x-model="aiBloom">
                            <option value="C1">C1 — Mengingat</option>
                            <option value="C2">C2 — Memahami</option>
                            <option value="C3">C3 — Menerapkan</option>
                            <option value="C4">C4 — Menganalisis</option>
                            <option value="C5">C5 — Mengevaluasi</option>
                            <option value="C6">C6 — Mencipta</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_stimulus">
                            <i class="ri ri-file-text-line mr-1 text-blue-600"></i>Jenis Stimulus <span class="text-red-500">*</span>
                        </label>
                        <select id="ai_stimulus" class="{{ $inp }} py-1.5 text-xs" x-model="aiStimulus">
                            <option value="kasus_kontekstual">Kasus Kontekstual / Cerita</option>
                            <option value="data_tabel">Tabel Data &amp; Statistik</option>
                            <option value="grafik_diagram_svg">Grafik / Diagram Vektor (SVG)</option>
                            <option value="teks_narasi">Teks Informasi &amp; Narasi Ilmiah</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_fokus">
                            <i class="ri ri-compass-3-line mr-1 text-blue-600"></i>Fokus Kompetensi <span class="text-red-500">*</span>
                        </label>
                        <select id="ai_fokus" class="{{ $inp }} py-1.5 text-xs" x-model="aiFokus">
                            <option value="Literasi Membaca">Literasi Membaca</option>
                            <option value="Numerasi">Numerasi</option>
                            <option value="Penalaran Ilmiah & HOTS">Penalaran Ilmiah / HOTS</option>
                            <option value="Pemahaman Konsep Mapel">Sesuai Mata Pelajaran</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_mode_soal">
                            <i class="ri ri-equalizer-line mr-1 text-blue-600"></i>Mode Soal <span class="text-red-500">*</span>
                        </label>
                        <select id="ai_mode_soal" class="{{ $inp }} py-1.5 text-xs" x-model="aiModeSoal">
                            <option value="akm">AKM / Asesmen Nasional</option>
                            <option value="reguler">Reguler / Standar Sekolah</option>
                            <option value="hots">HOTS / Penalaran Tinggi</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_jumlah">
                            <i class="ri ri-hashtag mr-1 text-blue-600"></i>Jumlah Soal
                        </label>
                        <select id="ai_jumlah" class="{{ $inp }} py-1.5 text-xs" x-model="aiJumlah">
                            <option value="1">1 butir</option>
                            <option value="2">2 butir</option>
                            <option value="3">3 butir</option>
                            <option value="4">4 butir</option>
                            <option value="5">5 butir</option>
                        </select>
                    </div>

                    <div x-show="activeType === 2" x-cloak>
                        <label class="{{ $lbl }} mb-1 block" for="ai_subtipe_pg2">
                            <i class="ri ri-checkbox-multiple-line mr-1 text-blue-600"></i>Bentuk PG Kompleks
                        </label>
                        <select id="ai_subtipe_pg2" class="{{ $inp }} py-1.5 text-xs" x-model="aiSubtipePg2">
                            <option value="pgk">Multikunci</option>
                            <option value="pgkk">Benar / Salah</option>
                        </select>
                    </div>

                    <div>
                        <label class="{{ $lbl }} mb-1 block" for="ai_interaction_type">
                            <i class="ri ri-cursor-line mr-1 text-emerald-600"></i>Butir Interaktif AKM
                        </label>
                        <select id="ai_interaction_type" class="{{ $inp }} py-1.5 text-xs" x-model="aiInteractionType">
                            <option value="">Standar (Non-Interaktif)</option>
                            <option value="numberline">Number Line (Garis Bilangan)</option>
                            <option value="hotspot">Hotspot (Klik Area Gambar)</option>
                        </select>
                    </div>
                </div>

                {{-- Panel Visual & Gambar Referensi (2 kolom ringkas) --}}
                <div class="grid grid-cols-1 gap-2.5 md:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-blue-200/80 bg-blue-50/50 px-3 py-2.5 transition hover:border-blue-300 dark:border-blue-800/50 dark:bg-blue-950/20">
                        <input type="checkbox" class="{{ $chk }} mt-0.5 shrink-0" x-model="aiSertakanVisual">
                        <span>
                            <span class="block text-xs font-bold text-ink-strong">
                                <i class="ri ri-image-add-line mr-1 text-blue-600"></i>Sertakan Visual Otomatis
                            </span>
                            <span class="mt-0.5 block text-[0.69rem] leading-snug text-ink-muted">
                                AI otomatis menambahkan diagram/grafik (SVG), tabel HTML, ilustrasi, atau foto bila relevan dengan soal.
                            </span>
                        </span>
                    </label>

                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 px-3 py-2.5 dark:border-emerald-800/50 dark:bg-emerald-950/20">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-ink-strong">
                                <i class="ri ri-upload-cloud-2-line mr-1 text-emerald-600"></i>Gambar Referensi (Vision AI)
                            </span>
                            <span class="text-[0.64rem] text-ink-muted">JPG/PNG/WebP · maks. 2 MB</span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-2.5">
                            <label class="{{ $btnGhost }} shrink-0 cursor-pointer px-2.5 py-1 text-[0.7rem]" for="ai_ref_image">
                                <i class="ri ri-image-line text-emerald-600"></i>
                                <span x-text="aiRefImageFile ? 'Ganti Gambar' : 'Pilih Gambar'"></span>
                            </label>
                            <input type="file" id="ai_ref_image" accept="image/jpeg,image/png,image/webp" class="hidden"
                                   @change="
                                       const f = $event.target.files[0];
                                       if (!f) { aiRefImageFile = null; aiRefImagePreview = ''; return; }
                                       if (f.size > 2097152) { cbtToast('warning', 'Ukuran gambar maksimal 2 MB.'); $event.target.value = ''; return; }
                                       aiRefImageFile = f;
                                       const r = new FileReader();
                                       r.onload = (e) => { aiRefImagePreview = e.target.result; };
                                       r.readAsDataURL(f);
                                   ">
                            <template x-if="!aiRefImagePreview">
                                <span class="truncate text-[0.69rem] text-ink-muted">Opsional — AI membaca gambar &amp; membuat soal darinya.</span>
                            </template>
                            <template x-if="aiRefImagePreview">
                                <div class="flex min-w-0 flex-1 items-center gap-2 rounded-lg border border-line bg-surface px-2 py-1">
                                    <img :src="aiRefImagePreview" alt="Pratinjau gambar referensi" class="h-8 w-11 shrink-0 rounded object-cover">
                                    <span class="truncate text-[0.69rem] font-semibold text-ink-strong" x-text="aiRefImageFile ? aiRefImageFile.name : 'Gambar dipilih'"></span>
                                    <button type="button" class="{{ $btnDangerSm }} ml-auto shrink-0" title="Hapus gambar referensi"
                                            @click="aiRefImageFile = null; aiRefImagePreview = ''; const inp = document.getElementById('ai_ref_image'); if (inp) inp.value = '';">
                                        <i class="ri ri-close-line"></i>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div x-show="aiInteractionType === 'hotspot'" x-cloak>
                    <label class="{{ $lbl }} mb-1 block" for="ai_hotspot_img">
                        <i class="ri ri-image-line mr-1 text-emerald-600"></i>Gambar Hotspot (Opsional — bisa diisi/diubah setelah generate)
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input id="ai_hotspot_img" type="url" class="{{ $inp }} min-w-0 flex-1 py-1.5 text-xs" x-model="aiHotspotImageUrl" placeholder="Tempel URL gambar hotspot atau unggah gambar di kanan...">
                        <label class="{{ $btnGhost }} cursor-pointer whitespace-nowrap px-3 py-1.5 text-xs">
                            <i class="ri ri-upload-2-line mr-1"></i>
                            <span x-text="hsUploading ? 'Mengunggah...' : 'Unggah Gambar'"></span>
                            <input type="file" accept="image/*" class="hidden" @change="uploadHotspotImage($event, 'aiHotspotImageUrl')" :disabled="hsUploading">
                        </label>
                    </div>
                </div>

                {{-- Model AI Pill Selector --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-2.5">
                    <div class="flex items-center gap-1.5 text-xs font-semibold text-ink-muted">
                        <i class="ri ri-cpu-line text-blue-600"></i> Model AI
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="aiModel = 'auto'"
                                :class="aiModel === 'auto' ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-surface text-ink-strong border-line hover:bg-surface-muted'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition">
                            <i class="ri ri-flashlight-fill"></i> Auto <span class="font-normal opacity-85">(Tercepat)</span>
                        </button>
                        <button type="button" @click="aiModel = 'flash_lite'"
                                :class="aiModel === 'flash_lite' ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-surface text-ink-strong border-line hover:bg-surface-muted'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition">
                            <i class="ri ri-sparkling-line"></i> Flash Lite <span class="font-normal opacity-85">(Terbaru)</span>
                        </button>
                        <button type="button" @click="aiModel = 'flash'"
                                :class="aiModel === 'flash' ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-surface text-ink-strong border-line hover:bg-surface-muted'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition">
                            <i class="ri ri-settings-3-line"></i> Flash <span class="font-normal opacity-85">(Cepat)</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- ── Langkah 2: Pratinjau, Edit Inline & Pilih Sebelum Simpan ─── --}}
            <div class="space-y-3 p-5 text-xs" x-show="aiStep === 2" x-cloak>
                <div x-show="aiFallbackWarning" x-cloak
                     class="flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-300">
                    <i class="ri ri-alert-line mt-0.5 shrink-0 text-sm"></i>
                    <div>
                        <div class="font-bold">Mode Template Aktif (AI Tidak Merespons)</div>
                        <div class="mt-0.5 text-[0.7rem]" x-text="aiFallbackWarning"></div>
                    </div>
                </div>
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
                    <div class="flex flex-wrap items-center gap-3">
                        <label x-show="aiPreview.length > 1" class="flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-primary-700 dark:text-primary-300" title="Butir pertama menjadi induk Stimulus Group dan butir berikutnya otomatis merujuk ke stimulusnya">
                            <input type="checkbox" class="{{ $chk }}" x-model="aiLinkStimulusGroup">
                            <span>Gabungkan sebagai 1 Stimulus Group</span>
                        </label>
                        <span class="text-[0.72rem] text-ink-muted">
                            <i class="ri ri-edit-box-line mr-1"></i> Teks dapat diedit langsung sebelum disimpan.
                        </span>
                    </div>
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

                        {{-- Teks stimulus (HTML/SVG/Tabel/Gambar, terpisah dari pertanyaan) --}}
                        <label class="text-[0.7rem] font-bold text-ink-muted">Teks Stimulus (Wacana / Gambar / Ilustrasi / Diagram / Grafik / Tabel — Opsional)</label>
                        <template x-if="item.stimulus && /<(svg|img|table)\b/i.test(item.stimulus)">
                            <div class="mt-1 mb-2 flex justify-center overflow-x-auto rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 [&>svg]:max-w-full [&>svg]:h-auto [&>figure]:m-0"
                                 x-html="item.stimulus"></div>
                        </template>
                        <div class="mt-1 mb-3">
                            <textarea :id="'ai-stimulus-editor-' + idx" data-ai-stimulus-editor
                                      class="{{ $inp }} text-xs" rows="3" x-model="item.stimulus"></textarea>
                        </div>

                        {{-- Teks pertanyaan inti (HTML) --}}
                        <label class="text-[0.7rem] font-bold text-ink-muted">Teks Pertanyaan Soal</label>
                        <div class="mt-1 mb-3">
                            <textarea :id="'ai-soal-editor-' + idx" data-ai-soal-editor
                                      class="{{ $inp }} text-xs" rows="4" x-model="item.soal"></textarea>
                        </div>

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

                        {{-- Konfigurasi Interaktif AKM (jika dihasilkan) --}}
                        <template x-if="item.interaction_type === 'numberline' && item.interaction_data">
                            <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-3 dark:border-emerald-800 dark:bg-emerald-950/20">
                                <div class="mb-2 text-[0.7rem] font-bold text-emerald-700 dark:text-emerald-300">
                                    <i class="ri ri-git-commit-line mr-1"></i> Parameter Garis Bilangan (Number Line)
                                </div>
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                                    <div>
                                        <label class="block text-[0.65rem] font-bold text-ink-muted">Min</label>
                                        <input type="number" step="any" class="{{ $inpSm }} w-full" x-model.number="item.interaction_data.min">
                                    </div>
                                    <div>
                                        <label class="block text-[0.65rem] font-bold text-ink-muted">Max</label>
                                        <input type="number" step="any" class="{{ $inpSm }} w-full" x-model.number="item.interaction_data.max">
                                    </div>
                                    <div>
                                        <label class="block text-[0.65rem] font-bold text-ink-muted">Step</label>
                                        <input type="number" step="any" min="0.01" class="{{ $inpSm }} w-full" x-model.number="item.interaction_data.step">
                                    </div>
                                    <div>
                                        <label class="block text-[0.65rem] font-bold text-emerald-700">Kunci Benar</label>
                                        <input type="number" step="any" class="{{ $inpSm }} w-full border-emerald-400 font-bold" x-model.number="item.interaction_data.correct_value">
                                    </div>
                                    <div>
                                        <label class="block text-[0.65rem] font-bold text-ink-muted">Toleransi (&plusmn;)</label>
                                        <input type="number" step="any" min="0" class="{{ $inpSm }} w-full" x-model.number="item.interaction_data.tolerance">
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="item.interaction_type === 'hotspot' && item.interaction_data">
                            <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/50 p-3 dark:border-emerald-800 dark:bg-emerald-950/20">
                                <div class="mb-2 text-[0.7rem] font-bold text-emerald-700 dark:text-emerald-300">
                                    <i class="ri ri-cursor-line mr-1"></i> Parameter Hotspot Gambar (dapat disesuaikan di Form Builder setelah disimpan)
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    <div class="sm:col-span-2">
                                        <label class="block text-[0.65rem] font-bold text-ink-muted">URL Gambar Hotspot</label>
                                        <input type="url" class="{{ $inpSm }} w-full" x-model="item.interaction_data.image_url">
                                    </div>
                                    <div>
                                        <label class="block text-[0.65rem] font-bold text-emerald-700">Kunci Area Benar</label>
                                        <select class="{{ $inpSm }} w-full" x-model="item.interaction_data.correct_region">
                                            <template x-for="r in (item.interaction_data.regions || [])" :key="r.id">
                                                <option :value="r.id" x-text="r.id"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>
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
            <button type="button" class="inline-flex items-center justify-center rounded-lg bg-slate-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-700" @click="aiModalOpen = false">Tutup</button>
            <template x-if="aiStep === 1">
                <button type="button" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
                        :disabled="isAiLoading" @click="generateAiQuestion()">
                    <i class="ri" :class="isAiLoading ? 'ri-refresh-line animate-spin' : 'ri-magic-line'"></i>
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

        // Editor Soal Utama (420px untuk 2 kolom, 170px lebih ringkas khusus Menjodohkan)
        const initialSoalHeight = Number(getEditorData()?.activeType) === 3 ? 170 : 420;
        tinymce.init(Object.assign({}, shared, {
            selector: '#editor_soal',
            height: initialSoalHeight,
            placeholder: 'Tulis stimulus atau teks pertanyaan di sini...',
            toolbar: 'undo redo | bold italic underline strikethrough removeformat | fontsizeselect forecolor backcolor | bullist numlist | alignleft aligncenter alignright | blockquote | link image tpMath | table | code'
        }));

        // Editor Stimulus Bersama (Item Set / AKM)
        const stimulusEl = document.getElementById('editor_stimulus');
        if (stimulusEl) {
            tinymce.init(Object.assign({}, shared, {
                target: stimulusEl,
                height: 220,
                placeholder: 'Tulis teks/tabel/grafik stimulus yang dibagikan ke beberapa butir...',
                toolbar: 'undo redo | bold italic underline strikethrough removeformat | fontsizeselect forecolor backcolor | bullist numlist | alignleft aligncenter alignright | blockquote | link image tpMath | table | code'
            }));
        }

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

    function syncMainEditorHeight(type) {
        const el = document.getElementById('editor_soal');
        const ed = el ? tpEditorInstance(el) : null;
        if (!ed || !ed.getContainer) return;
        const container = ed.getContainer();
        if (container) {
            container.style.height = (Number(type) === 3 ? 170 : 420) + 'px';
        }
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
    function questionCacheKey(type, no) {
        return String(type || 1) + '_' + String(no);
    }

    function cacheQuestion(q) {
        if (!q || q.number === null || q.number === undefined) return;
        const data = getEditorData();
        const t = q.type || (data ? data.activeType : 1);
        const key = questionCacheKey(t, q.number);
        CBT_QUESTIONS[key] = Object.assign({}, CBT_QUESTIONS[key] || {}, q);
    }

    function normalizeOptionMap(raw) {
        let src = raw;
        if (typeof src === 'string') {
            try { src = JSON.parse(src); } catch (e) { src = {}; }
        }
        if (!src || typeof src !== 'object' || Array.isArray(src)) return {};
        const keys = Object.keys(src);
        if (keys.length === 1 && keys[0].toUpperCase() === 'A' && typeof src[keys[0]] === 'string' && src[keys[0]].trim().startsWith('{')) {
            try {
                const inner = JSON.parse(src[keys[0]].trim());
                if (inner && typeof inner === 'object' && !Array.isArray(inner)) src = inner;
            } catch (e) {}
        }
        const out = {};
        Object.entries(src).forEach(([k, v]) => {
            const up = String(k).trim().toUpperCase();
            if (up) out[up] = v == null ? '' : String(v);
        });
        return out;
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
        const normalizedOpts = normalizeOptionMap(q.options);

        data.activeType = type;
        syncMainEditorHeight(type);
        data.bentukPg2 = bentukPg2;
        data.selectedBs = bentukPg2 === 'pgkk'
            ? Object.assign(data.kosongBenarSalah(), Array.isArray(q.answer_key) ? {} : normalizeOptionMap(q.answer_key))
            : data.kosongBenarSalah();
        data.selectedKeyPG   = (type === 1) ? String(kunciList[0] || '').trim().toUpperCase() : '';
        data.selectedKeysPG2 = (type === 2 && bentukPg2 === 'pgk')
            ? kunciList.map(v => String(v).trim().toUpperCase()).filter(Boolean)
            : [];
        data.matchingPairs   = (type === 3) ? data.kePasangan(q) : [data.buatPasangan('', '')];
        if (type === 3) {
            data.initMatchingFromQuestion(q);
        } else {
            data.resetMatchingState();
        }
        data.jawabanIsian    = (type === 4) ? String(kunciList[0] || '') : '';
        data.rubrikText      = (type === 5) ? String(kunciList[0] || '') : '';
        data.optionsMap      = normalizedOpts;
        if (type === 2) {
            let maxFilled = 0;
            ['A', 'B', 'C', 'D', 'E'].forEach((L, idx) => {
                const txt = String(normalizedOpts[L] || '').replace(/<[^>]*>/g, '').trim();
                if (txt !== '') maxFilled = idx + 1;
            });
            data.pg2OptionCount = maxFilled > 0
                ? Math.max(data.pg2MinOptions(), Math.min(data.opsiCount, maxFilled))
                : data.opsiCount;
        } else {
            data.pg2OptionCount = data.opsiCount;
        }
        data.currentAudioUrl = q.audio_url || null;
        data.audioDihapus    = false;
        const kartuMetaLoad = (data.kartuItemsBySlot && data.kartuItemsBySlot[questionCacheKey(type, data.activeNo)]) || null;
        data.currentBloom    = q.bloom_level || (kartuMetaLoad && kartuMetaLoad.level_kognitif) || 'C2';
        data.currentDifficulty = Number(q.difficulty || (kartuMetaLoad && kartuMetaLoad.tingkat_kesulitan) || 2);
        data.currentWeight   = Number(q.weight || 1);
        data.currentTujuan   = Number(q.tujuan_id || (kartuMetaLoad && kartuMetaLoad.tujuan_id) || 0);
        data.currentQuestionId = Number(q.id || 0);
        data.currentParentId   = Number(q.parent_id || 0);
        data.currentStimulus   = q.stimulus || '';
        data.simulationUrl     = q.simulation_url || '';
        data.interactionType   = q.interaction_type || '';
        data.loadInteractionData(data.interactionType, q.interaction_data || null);

        // Samakan editor PG Kompleks & rubrik esai dengan data butir
        ['a','b','c','d','e'].forEach(k => {
            setEditorValue('#opsi2_' + k, normalizedOpts[k.toUpperCase()] || '');
        });
        setEditorValue('#rubrik', data.rubrikText);

        if (syncContent) {
            setEditorValue('#editor_stimulus', q.stimulus || '');
            setEditorValue('#editor_soal', q.content || '');
            ['a','b','c','d','e'].forEach(k => {
                setEditorValue('#opsi_' + k, normalizedOpts[k.toUpperCase()] || '');
            });
        }
    }

    // ── Kosongkan seluruh field editor untuk butir soal baru ────────────────
    function clearEditorState() {
        const data = getEditorData();

        setEditorValue('#editor_stimulus', '');
        setEditorValue('#editor_soal', '');
        ['a','b','c','d','e'].forEach(k => setEditorValue('#opsi_' + k, ''));

        if (data) {
            data.selectedKeyPG   = '';
            data.selectedKeysPG2 = [];
            data.bentukPg2       = 'pgk';
            data.selectedBs      = data.kosongBenarSalah();
            data.matchingPairs   = [data.buatPasangan('', '')];
            data.resetMatchingState();
            data.jawabanIsian    = '';
            data.rubrikText      = '';
            data.optionsMap      = {};
            data.pg2OptionCount  = data.opsiCount;
            ['a','b','c','d','e'].forEach(k => setEditorValue('#opsi2_' + k, ''));
            setEditorValue('#rubrik', '');
            const kartuMetaEmpty = (data.kartuItemsBySlot && data.kartuItemsBySlot[questionCacheKey(data.activeType, data.activeNo)]) || null;
            data.currentAudioUrl = null;
            data.audioDihapus    = false;
            data.currentBloom    = (kartuMetaEmpty && kartuMetaEmpty.level_kognitif) ? kartuMetaEmpty.level_kognitif : 'C2';
            data.currentDifficulty = (kartuMetaEmpty && kartuMetaEmpty.tingkat_kesulitan) ? Number(kartuMetaEmpty.tingkat_kesulitan) : 2;
            data.currentTujuan   = (kartuMetaEmpty && kartuMetaEmpty.tujuan_id) ? Number(kartuMetaEmpty.tujuan_id) : 0;
            data.currentQuestionId = 0;
            data.currentParentId   = 0;
            data.currentStimulus   = '';
            data.simulationUrl     = '';
            data.interactionType   = '';
            data.loadInteractionData('', null);
            // Metadata ikut dinormalisasi: tanpa ini butir kosong mewarisi Bloom,
            // kesulitan, dan bobot dari butir yang barusan dibuka.
            data.currentBloom    = 'C2';
            data.currentDifficulty = 2;
            data.currentWeight   = 1;
        }
    }

    // ── Tampilkan Butir Soal Nomor Tertentu di Editor (instan, tanpa request) ─
    function loadQuestionData(no) {
        const data = getEditorData();
        const activeType = data ? Number(data.activeType || 1) : 1;
        const q = CBT_QUESTIONS[questionCacheKey(activeType, no)] || null;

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

        if (data) {
            data.isDirty = false;
            if (!data.matchingEditContent && Number(data.activeType) === 3 && data.matchingDisplayMode === 'line') {
                window.setTimeout(drawMatchingLines, 60);
            }
        }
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

        if (data.interactionType === 'hotspot') {
            if (!String(data.hsImageUrl || '').trim()) {
                return 'URL atau gambar Hotspot wajib diisi pada bagian Butir Interaktif AKM.';
            }
            if (!Array.isArray(data.hsRegions) || data.hsRegions.length === 0) {
                return 'Tambahkan minimal satu area klik pada gambar Hotspot.';
            }
            if (!String(data.hsCorrectRegion || '').trim()) {
                return 'Pilih salah satu area Hotspot sebagai kunci jawaban benar.';
            }
            return null;
        }

        if (data.interactionType === 'numberline') {
            if (Number(data.nlMax) <= Number(data.nlMin)) {
                return 'Nilai Maksimum pada Garis Bilangan harus lebih besar dari Nilai Minimum.';
            }
            if (data.nlCorrectValue === '' || data.nlCorrectValue === null || Number.isNaN(Number(data.nlCorrectValue))) {
                return 'Nilai Kunci Benar pada Garis Bilangan wajib diisi.';
            }
            return null;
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
            const payload = data.buildMatchingMatrixPayload();
            if (payload.left.length === 0 || payload.pool.length === 0) {
                return 'Isi setidaknya satu pernyataan (kiri) dan satu pilihan jawaban (kanan).';
            }
            const tanpaKunci = payload.keys.findIndex(k => !Array.isArray(k) || k.length === 0);
            if (tanpaKunci !== -1) {
                return 'Pernyataan ke-' + (tanpaKunci + 1) + ' belum memiliki kunci jawaban.';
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

        if (data && Number(data.activeType) === 3) {
            formData.set('matching_match_type', data.matchingMatchType);
            formData.set('matching_display_mode', data.matchingDisplayMode);
            formData.set('matching_matrix', JSON.stringify(data.buildMatchingMatrixPayload()));
        }

        // Sync editor content to FormData
        formData.set('stimulus', Number(data?.currentParentId || 0) > 0 ? '' : getEditorValue('#editor_stimulus'));
        formData.set('soal', teksSoal);
        const batasOpsi = data ? (Number(data.opsiCount) || 5) : 5;
        ['a','b','c','d','e'].forEach((k, i) => {
            // Baris di luar jumlah opsi bank tetap ada di dalam form meski tak terlihat;
            // mengirimnya menghidupkan opsi yang tidak pernah ditawarkan ke siswa.
            if (i < batasOpsi) {
                formData.set('opsi_' + k, getEditorValue('#opsi_' + k));
                if (data && Number(data.activeType) === 2) {
                    formData.set('options[' + k.toUpperCase() + ']', getEditorValue('#opsi2_' + k));
                }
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
                data.currentQuestionId = Number(res.question.id || data.currentQuestionId || 0);
                const qParentId = Number(res.question.parent_id || 0);
                const qStimulus = String(res.question.stimulus || '');
                const plainStimulus = qStimulus.replace(/<[^>]*>/g, '').trim();
                const groups = Array.isArray(data.stimulusGroups) ? [...data.stimulusGroups] : [];
                const gIdx = groups.findIndex(g => Number(g.id) === data.currentQuestionId);
                if (data.currentQuestionId > 0 && qParentId === 0 && plainStimulus !== '') {
                    const entry = {
                        id: data.currentQuestionId,
                        number: Number(res.question.number || data.activeNo),
                        preview: plainStimulus.length > 90 ? plainStimulus.slice(0, 87) + '...' : plainStimulus,
                        stimulus: qStimulus
                    };
                    if (gIdx >= 0) groups[gIdx] = entry; else groups.push(entry);
                } else if (gIdx >= 0) {
                    groups.splice(gIdx, 1);
                }
                data.stimulusGroups = groups;

                // URL audio pada respons adalah satu-satunya jejak berkas yang barusan
                // diunggah. Tanpa disalin ke state, preview tetap menunjuk berkas lama
                // dan flag "hapus audio" masih aktif sehingga simpan berikutnya
                // menghapus berkas baru itu.
                data.currentAudioUrl = res.question.audio_url || null;
                data.audioDihapus = false;
                const inputAudio = document.getElementById('input_audio_file');
                if (inputAudio) inputAudio.value = '';
            }

            if (data && res.completed_by_type) {
                data.completedByType = res.completed_by_type;
                data.incompleteByType = res.incomplete_by_type || { 1: [], 2: [], 3: [], 4: [], 5: [] };
                const savedType = Number(res.question?.type || data.activeType);
                const savedNo = Number(res.question?.number || data.activeNo);
                const list = Array.isArray(data.gridNumbersByType[savedType])
                    ? data.gridNumbersByType[savedType].slice()
                    : [];
                if (!list.includes(savedNo)) {
                    list.push(savedNo);
                    list.sort((a, b) => a - b);
                    data.gridNumbersByType[savedType] = list;
                    data.totalGridByType[savedType] = list.length;
                }
            }
            if (data) data.isDirty = false;

            if (advanceToNext) {
                const nextNo = data.nextNumber;
                if (nextNo !== null) {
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

    // ── Isi otomatis Topik/TP/Indikator lengkap dari Kartu Soal terkait (fallback ke metadata editor) ──
    window.cbtAiInitDefaults = function (editor) {
        const tpSelect = document.querySelector('select[name="tujuan_pembelajaran_id"]');
        const opt = tpSelect && tpSelect.selectedIndex > 0 ? tpSelect.options[tpSelect.selectedIndex] : null;
        const tpFullEditor = opt ? ((opt.dataset.full || opt.textContent || '').trim()) : '';
        const tpDescEditor = opt ? ((opt.dataset.deskripsi || tpFullEditor || '').trim()) : '';
        const tpIdEditor = Number(editor.currentTujuan || 0);
        const slotKey = `${editor.activeType}_${editor.activeNo}`;
        const kartuMeta = (editor.kartuItemsBySlot && editor.kartuItemsBySlot[slotKey]) ? editor.kartuItemsBySlot[slotKey] : null;
        const mapelNama = @json($bank->subject?->name ?? '');

        if (kartuMeta) {
            editor.aiKartuLinked = true;
            editor.aiKartuItemId = Number(kartuMeta.item_id || 0);
            editor.aiTujuanId = Number(kartuMeta.tujuan_id || tpIdEditor || 0);
            editor.aiTujuanText = (kartuMeta.tp_full || tpFullEditor || '').trim();
            editor.aiIndikator = (kartuMeta.indikator_soal || '').trim();
            editor.aiTopik = (kartuMeta.materi || kartuMeta.tp_deskripsi || tpDescEditor || mapelNama || '').trim();
            if (kartuMeta.level_kognitif) {
                editor.aiBloom = kartuMeta.level_kognitif;
            }
            return;
        }

        editor.aiKartuLinked = false;
        editor.aiKartuItemId = 0;
        editor.aiTujuanId = tpIdEditor;
        editor.aiTujuanText = tpFullEditor;

        if (tpFullEditor) {
            editor.aiIndikator = '';
            editor.aiTopik = tpDescEditor || tpFullEditor;
        } else if (!editor.aiTopik) {
            editor.aiTopik = mapelNama;
        }
    };

    // ── Inisialisasi TinyMCE pada pratinjau butir soal AI (Langkah 2) ──
    window.destroyAiPreviewEditors = function () {
        if (!window.tinymce) return;
        document.querySelectorAll('textarea[data-ai-stimulus-editor], textarea[data-ai-soal-editor]').forEach(el => {
            const ed = el.id ? tinymce.get(el.id) : null;
            if (ed) ed.remove();
        });
    };

    window.initAiPreviewEditors = function () {
        if (!window.tinymce) return;
        window.destroyAiPreviewEditors();

        document.querySelectorAll('textarea[data-ai-stimulus-editor], textarea[data-ai-soal-editor]').forEach(el => {
            const isStimulus = el.hasAttribute('data-ai-stimulus-editor');
            tinymce.init({
                license_key: 'gpl',
                target: el,
                height: isStimulus ? 160 : 190,
                menubar: false,
                branding: false,
                promotion: false,
                statusbar: false,
                plugins: 'lists link image table code',
                toolbar: 'undo redo | bold italic underline | bullist numlist | link image table | removeformat | code',
                extended_valid_elements: 'svg[*],g[*],path[*],rect[*],circle[*],ellipse[*],line[*],polyline[*],polygon[*],text[*],tspan[*],defs[*],marker[*],linearGradient[*],stop[*]',
                custom_elements: '~svg',
                content_style: "body { font-family: system-ui, -apple-system, sans-serif; font-size: 13px; line-height: 1.5; color: #0f172a; } .stimulus { background:#f8fafc; padding:12px; border-radius:6px; margin-bottom:12px; } svg { max-width: 100%; height: auto; }",
                setup: function (ed) {
                    const sync = function () {
                        const html = ed.getContent({ format: 'html' });
                        if (el.value !== html) {
                            el.value = html;
                            el.dispatchEvent(new Event('input'));
                        }
                    };
                    ed.on('change keyup input SetContent', sync);
                }
            });
        });
    };

    // ── Generate Soal AI — Langkah 1: minta butir, lalu tampilkan pratinjau ──
    function generateAiQuestion() {
        const data = getEditorData();
        const topic = ((data ? data.aiTopik : '') || document.getElementById('ai_topic')?.value || '').trim();
        const indikator = ((data ? data.aiIndikator : '') || document.getElementById('ai_indikator')?.value || '').trim();
        const tujuanText = ((data ? data.aiTujuanText : '') || '').trim();

        if (!topic && !indikator && !tujuanText) {
            cbtToast('warning', 'Ketikkan topik materi, TP, atau indikator soal terlebih dahulu.');
            return;
        }

        const bloomVal = (data ? data.aiBloom : 'C2') || 'C2';
        const diffFromBloom = { C1: 1, C2: 1, C3: 2, C4: 2, C5: 3, C6: 3 };
        const stimulus = (data ? data.aiStimulus : null) || document.getElementById('ai_stimulus')?.value || 'kasus_kontekstual';
        const jumlah = Math.max(1, Math.min(5, parseInt((data ? data.aiJumlah : '1') || '1', 10) || 1));
        const activeTab = data ? data.activeType : 1;

        if (data) data.isAiLoading = true;

        const formData = new FormData();
        formData.append('bank_id', String({{ $bank->id }}));
        formData.append('nomor_soal', String(data ? data.activeNo : 1));
        if (data && data.currentQuestionId) formData.append('question_id', String(data.currentQuestionId));
        if (data && data.aiKartuItemId) formData.append('kartu_item_id', String(data.aiKartuItemId));
        if (data && (data.aiTujuanId || data.currentTujuan)) {
            formData.append('tujuan_pembelajaran_id', String(data.aiTujuanId || data.currentTujuan));
        }
        formData.append('tujuan_pembelajaran', tujuanText);
        formData.append('topic', topic || indikator || tujuanText);
        formData.append('indikator', indikator);
        formData.append('tipe_soal', String(activeTab));
        formData.append('subtipe_pg2', (activeTab === 2 && data) ? data.aiSubtipePg2 : 'pgk');
        formData.append('tipe_stimulus', stimulus);
        formData.append('tingkat_kesulitan', String(diffFromBloom[bloomVal] || 2));
        formData.append('bloom_level', bloomVal);
        formData.append('level_akm', data ? data.aiLevelAkm : 'otomatis');
        formData.append('konteks_akm', data ? data.aiKonteksAkm : 'otomatis');
        formData.append('fokus_kompetensi', data ? data.aiFokus : 'Literasi Membaca');
        formData.append('mode_soal', data ? data.aiModeSoal : 'akm');
        formData.append('sertakan_visual', (data && data.aiSertakanVisual) ? '1' : '0');
        formData.append('ai_model', data ? data.aiModel : 'auto');
        formData.append('interaction_type', data ? data.aiInteractionType : '');
        formData.append('hotspot_image_url', data ? data.aiHotspotImageUrl : '');
        formData.append('jumlah_soal', String(jumlah));
        if (data && data.aiRefImageFile) {
            formData.append('reference_image', data.aiRefImageFile);
        }

        fetch(`{{ route('cbt.question_banks.generate_ai') }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(r => r.json())
        .then(res => {
            if (data) data.isAiLoading = false;

            if (res.success && Array.isArray(res.preview) && res.preview.length > 0) {
                data.aiPreview = res.preview;
                data.aiGeneratedTipe = Number(res.tipe_soal || activeTab);
                data.aiSubtipePg2 = res.subtipe_pg2 || 'pgk';
                if (res.kartu_item_id) data.aiKartuItemId = Number(res.kartu_item_id);
                if (res.tujuan_pembelajaran_id) data.aiTujuanId = Number(res.tujuan_pembelajaran_id);
                if (res.indikator_soal && !data.aiIndikator) data.aiIndikator = res.indikator_soal;
                data.aiSelected = res.preview.map((_, i) => i);
                data.aiFallbackWarning = res.fallback ? (res.fallback_reason || 'Menggunakan generator template.') : '';
                data.aiStep = 2;
                window.setTimeout(() => {
                    if (typeof window.initAiPreviewEditors === 'function') {
                        window.initAiPreviewEditors();
                    }
                }, 60);
                if (res.fallback) {
                    cbtToast('warning', res.fallback_reason || 'AI tidak aktif; menggunakan template soal.');
                } else {
                    cbtToast('success', res.preview.length + ' butir soal berhasil disusun oleh Gemini AI.');
                }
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

        if (window.tinymce) {
            data.aiPreview.forEach((item, idx) => {
                const edStim = tinymce.get('ai-stimulus-editor-' + idx);
                if (edStim) {
                    item.stimulus = edStim.getContent({ format: 'html' });
                }
                const ed = tinymce.get('ai-soal-editor-' + idx);
                if (ed) {
                    item.soal = ed.getContent({ format: 'html' });
                }
            });
        }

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
                replace_active: 1,
                link_stimulus_group: (data.aiLinkStimulusGroup && picked.length > 1) ? 1 : 0,
                bloom_level: data.aiBloom || data.currentBloom || 'C2',
                tujuan_pembelajaran_id: data.aiTujuanId || data.currentTujuan || null,
                kartu_item_id: data.aiKartuItemId || null,
                indikator_soal: data.aiIndikator || null,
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
                // Muat ulang ke tab & nomor yang baru disimpan agar palette & cache sinkron.
                const targetUrl = new URL(window.location.href);
                targetUrl.searchParams.set('tab', String(data.aiGeneratedTipe || data.activeType));
                targetUrl.searchParams.set('no', String(res.saved_number || data.activeNo));
                window.setTimeout(() => { window.location.href = targetUrl.toString(); }, 800);
            } else {
                cbtToast('error', res.message || 'Gagal menyimpan butir soal AI.');
            }
        })
        .catch(() => {
            data.isAiSaving = false;
            cbtToast('error', 'Terjadi kesalahan jaringan saat menyimpan butir soal AI.');
        });
    }

    // ── Gambar garis kurva Bezier preview Menjodohkan (mendukung 1-to-1 & 1-to-many) ──
    function drawMatchingLines() {
        const svg = document.getElementById('matching-preview-svg');
        const wrap = document.getElementById('matching-preview-wrap');
        if (!svg || !wrap) return;
        svg.innerHTML = '';

        const data = getEditorData();
        if (!data || data.matchingDisplayMode !== 'line') return;

        const wrapRect = wrap.getBoundingClientRect();
        if (wrapRect.width === 0 || wrapRect.height === 0) return;

        document.querySelectorAll('#matching-left-col .matching-left-item').forEach(function(leftEl) {
            const leftIdx = Number(leftEl.getAttribute('data-left-idx'));
            const keys = Array.isArray(data.matchingKeysMap[leftIdx]) ? data.matchingKeysMap[leftIdx] : [];
            const lDot = leftEl.querySelector('.matching-dot-l');
            if (!lDot || keys.length === 0) return;

            const lRect = lDot.getBoundingClientRect();
            const x1 = lRect.left + lRect.width / 2 - wrapRect.left;
            const y1 = lRect.top + lRect.height / 2 - wrapRect.top;
            const strokeColor = leftEl.getAttribute('data-color') || '#7c3aed';

            keys.forEach(function(plainText) {
                const rightEl = Array.from(document.querySelectorAll('#matching-right-col .matching-right-item'))
                    .find(el => el.getAttribute('data-plain') === plainText);
                if (!rightEl) return;

                const rDot = rightEl.querySelector('.matching-dot-r');
                if (!rDot) return;

                const rRect = rDot.getBoundingClientRect();
                const x2 = rRect.left + rRect.width / 2 - wrapRect.left;
                const y2 = rRect.top + rRect.height / 2 - wrapRect.top;
                const cx = (x1 + x2) / 2;

                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', `M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}`);
                path.setAttribute('stroke', strokeColor);
                path.setAttribute('stroke-width', '2.5');
                path.setAttribute('fill', 'none');
                path.setAttribute('stroke-linecap', 'round');
                svg.appendChild(path);
            });
        });
    }

    window.addEventListener('resize', function() {
        const data = getEditorData();
        if (data && !data.matchingEditContent && Number(data.activeType) === 3 && data.matchingDisplayMode === 'line') {
            drawMatchingLines();
        }
    });

    function initSoalEditor() {
        initTinyEditors();
        // Aktifkan pelacakan perubahan setelah inisialisasi editor selesai.
        window.setTimeout(function() {
            dirtyTrackingEnabled = true;
            const data = getEditorData();
            if (data) {
                data.isDirty = false;
                if (!data.matchingEditContent && Number(data.activeType) === 3 && data.matchingDisplayMode === 'line') {
                    drawMatchingLines();
                }
            }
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
