import { editorConfig as cfg } from './config';
import { getEditorData, markDirty } from './state';

// ── Upload gambar editor → endpoint yang sama dengan editor butir ───────────
export function uploadEditorImage(blobInfo) {
    const data = new FormData();
    data.append('file', blobInfo.blob(), blobInfo.filename());
    data.append('_token', cfg.csrfToken || '');

    return fetch(cfg.urls?.uploadImage || '', {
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
export function watchExternalImages(ed) {
    const appOrigin = cfg.appOrigin || '';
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
                fetch(cfg.urls?.uploadRemoteImage || '', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken || '',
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

export function escapeHtmlMath(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

// Tombol Math kustom: dialog LaTeX + preview KaTeX, hasilnya disisipkan
// sebagai markup .note-math yang sama dengan plugin summernote-math lama.
export function registerTpMathButton(ed) {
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

// ── Inisialisasi TinyMCE (pengganti Summernote, tanpa jQuery) ───────────────
export function initTinyEditors() {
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
        content_css: ['default', cfg.katexCssUrl || ''],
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

export function initPairFieldEditors() {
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
            content_css: ['default', cfg.katexCssUrl || ''],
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

// ── Helper baca/tulis nilai editor (TinyMCE atau textarea biasa) ────────────
export function tpEditorInstance(el) {
    if (!window.tinymce || !el || !el.id) return null;
    const ed = tinymce.get(el.id);
    return (ed && ed.initialized) ? ed : null;
}

export function richEditorAktif(el) {
    return !!tpEditorInstance(el);
}

export function syncMainEditorHeight(type) {
    const el = document.getElementById('editor_soal');
    const ed = el ? tpEditorInstance(el) : null;
    if (!ed || !ed.getContainer) return;
    const container = ed.getContainer();
    if (container) {
        container.style.height = (Number(type) === 3 ? 170 : 420) + 'px';
    }
}

export function setEditorValue(selector, value) {
    const el = document.querySelector(selector);
    if (!el) return;
    const ed = tpEditorInstance(el);
    if (ed) {
        ed.setContent(value || '', { format: 'html' });
    } else {
        el.value = value || '';
    }
}

export function getEditorValue(selector) {
    const el = document.querySelector(selector);
    if (!el) return '';
    const ed = tpEditorInstance(el);
    return ed ? ed.getContent({ format: 'html' }) : el.value;
}
