import { editorConfig as cfg } from './config';
import { getEditorData } from './state';

// ── Isi otomatis Topik/TP/Indikator lengkap dari Kartu Soal terkait ─────────
export function cbtAiInitDefaults(editor) {
    const tpSelect = document.querySelector('select[name="tujuan_pembelajaran_id"]');
    const opt = tpSelect && tpSelect.selectedIndex > 0 ? tpSelect.options[tpSelect.selectedIndex] : null;
    const tpFullEditor = opt ? ((opt.dataset.full || opt.textContent || '').trim()) : '';
    const tpDescEditor = opt ? ((opt.dataset.deskripsi || tpFullEditor || '').trim()) : '';
    const tpIdEditor = Number(editor.currentTujuan || 0);
    const slotKey = `${editor.activeType}_${editor.activeNo}`;
    const kartuMeta = (editor.kartuItemsBySlot && editor.kartuItemsBySlot[slotKey]) ? editor.kartuItemsBySlot[slotKey] : null;
    const mapelNama = cfg.mapelNama || '';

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
}

// ── Inisialisasi TinyMCE pada pratinjau butir soal AI (Langkah 2) ───────────
export function destroyAiPreviewEditors() {
    if (!window.tinymce) return;
    document.querySelectorAll('textarea[data-ai-stimulus-editor], textarea[data-ai-soal-editor]').forEach(el => {
        const ed = el.id ? tinymce.get(el.id) : null;
        if (ed) ed.remove();
    });
}

export function initAiPreviewEditors() {
    if (!window.tinymce) return;
    destroyAiPreviewEditors();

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
            extended_valid_elements: (cfg.tiny && cfg.tiny.extended_valid_elements) || '',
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
}

// ── Generate Soal AI — Langkah 1: minta butir, lalu tampilkan pratinjau ─────
export function generateAiQuestion() {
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
    formData.append('bank_id', String(cfg.bankId || 0));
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

    fetch(cfg.urls?.generateAi || '', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': cfg.csrfToken || '',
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

// ── Simpan butir soal AI terpilih ke bank soal, lalu muat ulang editor ──────
export async function aiSaveSelected() {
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

    fetch(cfg.urls?.saveAiGenerated || '', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': cfg.csrfToken || '',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            bank_id: cfg.bankId || 0,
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
