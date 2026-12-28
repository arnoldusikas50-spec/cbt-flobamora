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
    getEditorValue,
    syncMainEditorHeight,
    initTinyEditors,
} from './tinymce-editor';
import {
    cbtAiInitDefaults,
    destroyAiPreviewEditors,
    initAiPreviewEditors,
    generateAiQuestion,
    aiSaveSelected,
} from './ai';

// Handler di markup Blade & x-data memanggil fungsi ini lewat nama global.
// Modul ES tidak membuat global dengan sendirinya, jadi daftarkan eksplisit.
Object.assign(window, {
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
    getEditorValue,
    syncMainEditorHeight,
    initTinyEditors,
    cbtAiInitDefaults,
    destroyAiPreviewEditors,
    initAiPreviewEditors,
    generateAiQuestion,
    aiSaveSelected,
});

window.cbtAiInitDefaults = cbtAiInitDefaults;
window.destroyAiPreviewEditors = destroyAiPreviewEditors;
window.initAiPreviewEditors = initAiPreviewEditors;

// Wadah publik modul agar jembatan inline di Blade bisa memanggil fungsi ini.
window.CbtEditor = Object.assign({}, window.CbtEditor || {}, {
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
    getEditorValue,
    syncMainEditorHeight,
    initTinyEditors,
    cbtAiInitDefaults,
    destroyAiPreviewEditors,
    initAiPreviewEditors,
    generateAiQuestion,
    aiSaveSelected,
});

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
