/**
 * Kontrol zoom & pesan pratinjau cetak bank soal (toolbar cetak).
 */

(function () {
    var scale = 1;
    function applyZoom(val) {
        scale = Math.max(0.5, Math.min(1.6, Math.round(val * 10) / 10));
        var stage = document.getElementById('cbtPreviewStage');
        if (stage) {
            stage.style.zoom = scale;
        }
        var lbl = document.getElementById('cbtZoomLabel');
        if (lbl) lbl.textContent = Math.round(scale * 100) + '%';
    }
    window.cbtPreviewZoom = function (delta) { applyZoom(scale + delta); };
    window.cbtPreviewZoomReset = function () { applyZoom(1); };
    window.cbtPreviewSetZoom = function (val) { applyZoom(val); };

    // Dengarkan kontrol zoom dari modal induk saat mode embed aktif.
    window.addEventListener('message', function (ev) {
        if (!ev.data || ev.data.type !== 'cbt-preview-zoom') return;
        if (ev.data.action === 'reset') applyZoom(1);
        else if (ev.data.action === 'delta') applyZoom(scale + Number(ev.data.value || 0));
        else if (ev.data.action === 'fit') {
            var sheet = document.querySelector('.sheet');
            if (sheet) {
                var avail = window.innerWidth - 48;
                var sheetW = sheet.offsetWidth || 794;
                applyZoom(Math.min(1, avail / sheetW));
            }
        }
    });
})();
