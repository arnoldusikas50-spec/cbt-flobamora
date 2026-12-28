/**
 * Konfigurasi server untuk editor butir soal (bank soal).
 *
 * Nilai (URL route, CSRF, butir preload, dsb.) ditulis Blade ke elemen
 * <script id="cbt-editor-config" type="application/json"> agar modul JS tidak
 * perlu berisi sintaks Blade dan tetap membaca data yang sama dengan server.
 */
function bacaConfig() {
    const el = document.getElementById('cbt-editor-config');
    if (!el) return {};
    try {
        return JSON.parse(el.textContent || '{}');
    } catch (e) {
        return {};
    }
}

export const editorConfig = bacaConfig();
