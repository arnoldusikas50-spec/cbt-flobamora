import {
    getEditorData,
    markDirty,
    tanpaLacak,
    questionCacheKey,
    loadQuestionData,
    validasiSebelumSimpan,
    saveCurrentSoal,
    kosongkanForm,
    drawMatchingLines,
    aktifkanPelacakanPerubahan,
} from './state';
import {
    setEditorValue,
    syncMainEditorHeight,
    initTinyEditors,
} from './tinymce-editor';
import {
    cbtAiInitDefaults,
    generateAiQuestion,
    aiSaveSelected,
} from './ai';
import { buatKomponenEditorSoal } from './editor-component';

// Handler di markup Blade & x-data memanggil fungsi ini lewat nama global.
// Modul ES tidak membuat global dengan sendirinya, jadi daftarkan eksplisit.
// Jembatan inline di Blade memakai window.CbtEditor.
const api = {
    getEditorData,
    markDirty,
    tanpaLacak,
    questionCacheKey,
    loadQuestionData,
    validasiSebelumSimpan,
    saveCurrentSoal,
    kosongkanForm,
    drawMatchingLines,
    setEditorValue,
    syncMainEditorHeight,
    initTinyEditors,
    cbtAiInitDefaults,
    generateAiQuestion,
    aiSaveSelected,
};

// Komponen Alpine x-data editor; dipanggil dari atribut x-data di Blade.
window.buatKomponenEditorSoal = buatKomponenEditorSoal;
api.buatKomponenEditorSoal = buatKomponenEditorSoal;

Object.assign(window, api);
window.CbtEditor = api;

function initSoalEditor() {
    initTinyEditors();
    // Aktifkan pelacakan perubahan setelah inisialisasi editor selesai.
    window.setTimeout(function() {
        aktifkanPelacakanPerubahan();
        const data = getEditorData();
        if (data) {
            data.isDirty = false;
            if (!data.matchingEditContent && Number(data.activeType) === 3 && data.matchingDisplayMode === 'line') {
                drawMatchingLines();
            }
        }
    }, 300);
}

window.addEventListener('resize', function() {
    const data = getEditorData();
    if (data && !data.matchingEditContent && Number(data.activeType) === 3 && data.matchingDisplayMode === 'line') {
        drawMatchingLines();
    }
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSoalEditor);
} else {
    initSoalEditor();
}

// Peringatkan bila meninggalkan halaman dengan perubahan belum disimpan.
window.addEventListener('beforeunload', function(e) {
    const data = getEditorData();
    if (data && data.isDirty && !data.isSaving) {
        e.preventDefault();
        e.returnValue = '';
        return '';
    }
});
