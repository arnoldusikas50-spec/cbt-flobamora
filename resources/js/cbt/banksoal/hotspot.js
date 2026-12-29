import { editorConfig as cfg } from './config';

/**
 * Unggah gambar hotspot ke endpoint unggah gambar bank soal.
 * Mengembalikan respons JSON server: { success, url, message }.
 */
export async function unggahGambarHotspot(file) {
    const fd = new FormData();
    fd.append('file', file);
    fd.append('_token', cfg.csrfToken || '');

    const resp = await fetch(cfg.urls?.uploadImage || '', {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: fd
    });

    return resp.json();
}
