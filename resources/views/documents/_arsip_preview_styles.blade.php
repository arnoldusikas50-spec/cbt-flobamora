@php
    $orientation = $orientation ?? 'portrait';
    $paperWidth = $orientation === 'landscape' ? '297mm' : '210mm';
    $paperMinHeight = $orientation === 'landscape' ? '210mm' : '297mm';
    $pageMargin = $orientation === 'landscape' ? '12mm 14mm' : '15mm 18mm';
@endphp
<style>
    @page { size: A4 {{ $orientation }}; margin: {{ $pageMargin }}; }
    body {
        font-family: 'Times New Roman', Times, serif;
        font-size: 11.5pt;
        line-height: 1.5;
        color: #0f172a;
        margin: 0;
        padding: 0;
    }
    .preview-toolbar {
        position: sticky;
        top: 0;
        z-index: 20;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 10px 20px;
        font-family: system-ui, -apple-system, sans-serif;
    }
    .preview-toolbar-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .preview-toolbar-actions {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .doc-toolbar {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        background: #ffffff;
        color: #334155;
        text-decoration: none;
    }
    .doc-toolbar-primary {
        background: #059669;
        border-color: #059669;
        color: #ffffff;
    }
    @media screen {
        body { background: #f1f5f9; }
        .paper-wrap {
            padding: 20px 16px 40px;
            display: flex;
            justify-content: center;
            overflow-x: auto;
        }
        .paper-sheet {
            width: {{ $paperWidth }};
            min-height: {{ $paperMinHeight }};
            box-sizing: border-box;
            background: #ffffff;
            padding: {{ $pageMargin }};
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
        }
    }
    @media print {
        .no-print { display: none !important; }
        body { background: #ffffff !important; }
        .paper-wrap, .paper-sheet {
            width: 100% !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
        }
    }
    .kop-image-wrap { width: 100%; margin-bottom: 10px; }
    .kop-image-wrap img { display: block; width: 100%; height: auto; max-height: 180px; object-fit: contain; }
    .kop-table { width: 100%; border-collapse: collapse; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; }
    .kop-table td { padding: 0 4px 8px; vertical-align: middle; border: none !important; }
    .kop-logo { width: 68px; height: 68px; object-fit: contain; }
    .kop-school { font-size: 14pt; font-weight: 800; text-transform: uppercase; margin: 0; line-height: 1.2; }
    .kop-addr { font-size: 9pt; color: #334155; margin: 2px 0 0; }
    .doc-title { text-align: center; margin: 10px 0 16px; }
    .doc-title h2 { margin: 0; font-size: 14pt; text-transform: uppercase; letter-spacing: .5px; text-decoration: underline; }
    .doc-title h3 { margin: 4px 0 0; font-size: 11.5pt; font-weight: normal; }
</style>
