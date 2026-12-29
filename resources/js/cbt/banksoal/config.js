/**
 * Konfigurasi server untuk editor butir soal (bank soal).
 *
 * Nilai (URL route, CSRF, butir preload, dsb.) ditulis Blade ke elemen
 * <script id="cbt-editor-config" type="application/json"> agar modul JS tidak
 * perlu berisi sintaks Blade dan tetap membaca data yang sama dengan server.
 */
function bacaConfig() {
    return bacaConfigElemen('cbt-editor-config');
}

/** Baca konfigurasi JSON dari elemen <script id="..." type="application/json">. */
export function bacaConfigElemen(id) {
    const el = document.getElementById(id);
    return el ? JSON.parse(el.textContent || '{}') : {};
}

export const editorConfig = bacaConfig();
