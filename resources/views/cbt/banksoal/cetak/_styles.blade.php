<style>
    * { box-sizing: border-box; }
    html, body {
        margin: 0;
        padding: 0;
        min-height: 100%;
    }
    body {
        background-color: #2b3036;
        background-image: radial-gradient(rgba(255,255,255,.06) 1px, transparent 1px);
        background-size: 20px 20px;
        color: #111827;
        font-family: "Times New Roman", Times, Georgia, serif;
        line-height: 1.45;
        -webkit-font-smoothing: antialiased;
    }
    /* Custom scrollbar agar serasi dengan canvas gelap */
    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-track { background: #202427; }
    ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 999px; border: 2px solid #202427; }
    ::-webkit-scrollbar-thumb:hover { background: #6b7280; }

    .preview-toolbar {
        position: sticky; top: 0; z-index: 100;
        display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;
        background: #1c2024; color: #f8fafc; padding: 9px 16px;
        font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        font-size: 12.5px;
        border-bottom: 1px solid rgba(255,255,255,.08);
        box-shadow: 0 2px 10px rgba(0,0,0,.38);
    }
    .toolbar-left, .toolbar-right, .toolbar-center { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .toolbar-center {
        background: rgba(255,255,255,.06);
        padding: 3px;
        border-radius: 8px;
        border: 1px solid rgba(255,255,255,.08);
    }
    .doc-pill {
        padding: 4px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 600;
        color: #cbd5e1; text-decoration: none; transition: all .15s ease; white-space: nowrap;
    }
    .doc-pill:hover { color: #fff; background: rgba(255,255,255,.08); }
    .doc-pill.is-active { background: #2563eb; color: #fff; box-shadow: 0 1px 3px rgba(37,99,235,.4); }
    .toolbar-title { display: flex; align-items: center; gap: 7px; font-weight: 700; min-width: 0; margin-left: 4px; }
    .toolbar-title .title-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 300px; }
    .pdf-badge {
        display: inline-block; background: #dc2626; color: #fff; font-size: 9px;
        font-weight: 800; padding: 2px 5px; border-radius: 4px; letter-spacing: .04em; flex-shrink: 0;
    }
    .tb-meta {
        font-size: 11px; color: #94a3b8; font-weight: 600; white-space: nowrap;
        padding: 0 4px;
    }
    .zoom-group {
        display: inline-flex; align-items: center;
        background: rgba(255,255,255,.07);
        border: 1px solid rgba(255,255,255,.12);
        border-radius: 7px; overflow: hidden;
    }
    .zoom-btn {
        background: transparent; border: 0; color: #e2e8f0; cursor: pointer;
        padding: 4px 8px; font-size: 12px; font-weight: 700; transition: background .12s;
    }
    .zoom-btn:hover { background: rgba(255,255,255,.14); color: #fff; }
    .zoom-fit { border-left: 1px solid rgba(255,255,255,.1); font-size: 11px; }
    .zoom-label {
        font-size: 11px; font-weight: 700; color: #f8fafc; min-width: 40px; text-align: center;
        font-variant-numeric: tabular-nums;
    }
    .tb-btn {
        display: inline-flex; align-items: center; gap: 5px;
        border: 1px solid rgba(255,255,255,.16); border-radius: 7px;
        padding: 5px 11px; font-size: 12px; font-weight: 600;
        text-decoration: none; cursor: pointer; color: #fff; background: #374151;
        transition: filter .12s, transform .12s; white-space: nowrap;
    }
    .tb-btn:hover { filter: brightness(1.12); }
    .tb-btn:active { transform: scale(.97); }
    .tb-danger { background: #7f1d1d; border-color: #991b1b; }
    .tb-success { background: #15803d; border-color: #16a34a; }
    .tb-info { background: #0369a1; border-color: #0284c7; }

    .preview-stage {
        padding: 24px 20px 44px;
        display: flex;
        flex-direction: column;
        align-items: center;
        min-height: calc(100vh - 54px);
    }
    .sheet {
        background: #ffffff;
        box-shadow: 0 12px 32px rgba(0,0,0,.42), 0 0 0 1px rgba(255,255,255,.06);
        border-radius: 3px;
        position: relative;
    }
    .kop-table { width: 100%; border-collapse: collapse; }
    .kop-logo { width: 78px; text-align: center; vertical-align: middle; }
    .kop-logo img { max-height: 64px; max-width: 72px; object-fit: contain; }
    .kop-text { text-align: center; vertical-align: middle; padding: 0 8px; }
    .kop-school { font-size: 14.5pt; font-weight: 700; letter-spacing: .02em; }
    .kop-sub-bold { font-size: 10.5pt; font-weight: 700; margin-top: 2px; }
    .kop-addr { font-size: 8.8pt; color: #374151; margin-top: 1px; }
    .kop-divider { border-top: 2.5px solid #111; border-bottom: 1px solid #111; height: 2px; margin: 8px 0 12px; }

    @media print {
        html, body { background: #fff !important; background-image: none !important; }
        .no-print { display: none !important; }
        .preview-stage { padding: 0 !important; min-height: 0 !important; zoom: 1 !important; display: block !important; }
        .sheet {
            width: auto !important;
            min-height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
    }
</style>
