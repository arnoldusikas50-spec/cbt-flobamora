<script>
// ── ATP Manual: guru mengatur urutan, JP, dan semester sendiri ──────────────
function openAtpManual() {
    const rows = Array.from(document.querySelectorAll('.check-item:checked'))
        .map(cb => cb.closest('tr'))
        .filter(Boolean);

    if (!rows.length) {
        Swal.fire('Peringatan', 'Centang minimal satu TP pada tabel terlebih dahulu.', 'warning');
        return;
    }

    const mapelIds = new Set(rows.map(tr => tr.dataset.mapel || '').filter(Boolean));
    if (mapelIds.size > 1) {
        Swal.fire('Peringatan', 'ATP manual disusun per mata pelajaran. Pilih TP dari satu mapel.', 'warning');
        return;
    }

    const tingkatIds = new Set(rows.map(tr => (tr.dataset.tingkat || '').trim()).filter(Boolean));
    if (tingkatIds.size > 1) {
        Swal.fire('Peringatan', 'ATP disusun per kelas. Pilih TP dari satu tingkat kelas saja.', 'warning');
        return;
    }
    const adaUmum = rows.some(tr => !(tr.dataset.tingkat || '').trim());
    if (adaUmum && tingkatIds.size > 0) {
        Swal.fire('Peringatan', 'ATP tidak boleh mencampur TP berkelas dengan TP umum (tanpa tingkat).', 'warning');
        return;
    }

    const body = tpEl('atpManualBody');
    if (!body) return;
    const atpInp = 'w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs';

    body.innerHTML = rows.map(function(tr, idx) {
        const kode = tr.dataset.tpKode || '-';
        const tujuan = tr.dataset.tpTujuan || '';
        const jp = parseInt(tr.dataset.tpJp || '0', 10);
        const urut = parseInt(tr.dataset.tpUrutan || '0', 10);
        const smt = (tr.dataset.tpSemester || '').toLowerCase() === 'genap' ? 'Genap' : 'Ganjil';

        return '<tr data-tp-id="' + escapeAiHtml(tr.dataset.id) + '" data-tp-kode="' + escapeAiHtml(kode) + '" class="border-b border-slate-50 align-top">'
            + '<td class="px-2 py-1.5 font-semibold text-slate-700">' + escapeAiHtml(kode) + '</td>'
            + '<td class="px-2 py-1.5 text-slate-600">' + escapeAiHtml(tujuan) + '</td>'
            + '<td class="px-2 py-1.5"><select class="atp-semester ' + atpInp + '">'
            + '<option' + (smt === 'Ganjil' ? ' selected' : '') + '>Ganjil</option>'
            + '<option' + (smt === 'Genap' ? ' selected' : '') + '>Genap</option></select></td>'
            + '<td class="px-2 py-1.5"><input type="number" min="1" class="atp-urutan ' + atpInp + '" value="' + (urut > 0 ? urut : idx + 1) + '"></td>'
            + '<td class="px-2 py-1.5"><input type="number" min="1" max="60" class="atp-jp ' + atpInp + '" value="' + (jp > 0 ? jp : 2) + '"></td>'
            + '</tr>';
    }).join('');

    showModalById('modalAtpManual');
}

function kirimAtpManual(allowPartial, draft) {
    draft = draft === true;
    const rows = Array.from(document.querySelectorAll('#atpManualBody tr[data-tp-id]'));
    if (!rows.length) return;

    const mapelIds = new Set(Array.from(document.querySelectorAll('.check-item:checked'))
        .map(cb => cb.closest('tr')?.dataset.mapel || '')
        .filter(Boolean));
    const mapelId = mapelIds.size === 1 ? Array.from(mapelIds)[0] : (tpVal('filter-mapel') || '');

    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }

    const perSemester = { Ganjil: [], Genap: [] };
    let total = 0;
    let invalid = false;

    rows.forEach(function(tr) {
        const jp = parseInt(tr.querySelector('.atp-jp').value, 10);
        const urutan = parseInt(tr.querySelector('.atp-urutan').value, 10);
        const semester = tr.querySelector('.atp-semester').value;

        if (!(jp >= 1 && jp <= 60) || !(urutan >= 1)) {
            invalid = true;
            return;
        }

        perSemester[semester].push({
            tp_id: parseInt(tr.dataset.tpId, 10),
            kode: tr.dataset.tpKode || '',
            jp: jp,
            urutan: urutan,
        });
        total += jp;
    });

    if (invalid) {
        Swal.fire('Peringatan', 'Isi urutan minimal 1 dan JP antara 1-60 untuk setiap TP.', 'warning');
        return;
    }

    const alur = Object.keys(perSemester)
        .filter(k => perSemester[k].length)
        .map(k => ({ semester: k, items: perSemester[k] }));

    if (!alur.length) return;

    const btn = draft ? tpEl('btnAtpManualDraft') : tpEl('btnAtpManualApply');
    const orig = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...';
    }

    tpApi(ROUTES.alutApply, {
        json: true,
        data: {
            mapel_id: mapelId,
            alur: alur,
            jp_total: total,
            allow_partial: allowPartial ? 1 : 0,
            mode: draft ? 'draft' : 'apply',
            id_guru: ID_GURU_SELECTED
        }
    }).then(function(r) {
        const json = r.json || {};
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }

        if (json.success) {
            tpToast('success', draft ? 'Draft ATP tersimpan' : 'ATP diterapkan', json.message || (draft ? 'ATP draft tersimpan.' : 'ATP manual tersimpan.'));
            if (!draft) {
                setTimeout(function() { location.reload(); }, 1200);
            }
            return;
        }

        const belum = json.data && Array.isArray(json.data.tp_belum_masuk) ? json.data.tp_belum_masuk : null;

        if (!allowPartial && belum && belum.length) {
            Swal.fire({
                icon: 'warning',
                title: 'ATP belum tuntas fase',
                text: belum.length + ' TP belum masuk: ' + belum.slice(0, 5).join(', ')
                    + (belum.length > 5 ? ', ...' : '') + '. Tetap terapkan sebagai ATP parsial?',
                showCancelButton: true,
                confirmButtonText: 'Ya, Parsial',
                cancelButtonText: 'Batal'
            }).then(function(res) {
                if (res.isConfirmed) kirimAtpManual(true);
            });
            return;
        }

        Swal.fire('Gagal', json.message || 'Gagal menerapkan ATP manual.', 'error');
    }).catch(function() {
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        Swal.fire('Error', 'Terjadi kesalahan saat menerapkan ATP manual.', 'error');
    });
}

function tampilkanRiwayatAtp() {
    const mapelId = tpVal('filter-mapel') || '';

    tpGet(ROUTES.atpRiwayat, { mapel_id: mapelId, id_guru: ID_GURU_SELECTED }).then(function(res) {
        const list = res && Array.isArray(res.data) ? res.data : [];

        if (!list.length) {
            Swal.fire('Riwayat ATP', 'Belum ada versi ATP yang diterapkan.', 'info');
            return;
        }

        const html = '<div style="text-align:left;font-size:0.8rem">' + list.map(function(v) {
            return '<div style="padding:5px 0;border-bottom:1px solid #eee">'
                + '<b>#' + escapeAiHtml(String(v.id)) + '</b> '
                + escapeAiHtml(v.nama || 'ATP')
                + (v.status === 'applied' ? ' <span style="color:#059669;font-weight:700">AKTIF</span>' : '')
                + (v.status === 'draft' ? ' <span style="color:#d97706;font-weight:700">DRAFT</span>' : '')
                + ' <button type="button" onclick="terapkanVersiAtp(' + parseInt(v.id, 10) + ')" style="margin-left:6px;color:#4f46e5;text-decoration:underline">Terapkan</button>'
                + '<div style="color:#64748b">' + (v.tingkat ? 'Kelas ' + escapeAiHtml(v.tingkat) + ' · ' : '') + 'Fase ' + escapeAiHtml(v.fase || '-') + ' · ' + escapeAiHtml(String(v.total_jp || 0)) + ' JP · '
                + escapeAiHtml(String(v.created_at || '').replace('T', ' ').slice(0, 16))
                + (v.user && v.user.name ? ' · ' + escapeAiHtml(v.user.name) : '') + '</div></div>';
        }).join('') + '</div>';

        Swal.fire({ title: 'Riwayat ATP', html: html, width: '620px' });
    }).catch(function() {
        Swal.fire('Error', 'Gagal memuat riwayat ATP.', 'error');
    });
}

function terapkanVersiAtp(id) {
    Swal.fire({
        title: 'Terapkan versi #' + id + '?',
        text: 'Urutan, JP, dan semester TP akan diganti dengan isi versi ini.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Terapkan',
        cancelButtonText: 'Batal'
    }).then(function(res) {
        if (!res.isConfirmed) return;

        tpApi(ROUTES.atpTerapkanVersi.replace('__ID__', id), {
            json: true,
            data: { id_guru: ID_GURU_SELECTED }
        }).then(function(r) {
            const json = r.json || {};
            if (json.success) {
                tpToast('success', 'ATP dipulihkan', json.message || 'Versi ATP diterapkan ulang.');
                setTimeout(function() { location.reload(); }, 1200);
            } else {
                Swal.fire('Gagal', json.message || 'Gagal menerapkan versi ATP.', 'error');
            }
        }).catch(function() {
            Swal.fire('Error', 'Terjadi kesalahan saat menerapkan versi ATP.', 'error');
        });
    });
}

function approveTp(id) {
    tpApi(ROUTES.approve + id + '/approve', { data: { id_guru: ID_GURU_SELECTED } })
        .then(function(r) {
            const res = r.json || {};
            if (res.status || res.success || res.message) {
                tpToast('success', 'Disetujui', res.message || 'TP berhasil disetujui.');
                setTimeout(() => location.reload(), 800);
            } else {
                tpToast('error', 'Gagal', res.message || 'Gagal menyetujui TP.');
            }
        })
        .catch(function() {
            tpToast('error', 'Error', 'Terjadi kesalahan saat menyetujui TP.');
        });
}

function rejectTp(id) {
    Swal.fire({
        title: 'Tolak TP ini?',
        text: 'TP akan ditandai Ditolak dan tidak bisa dipakai untuk ATP/ekspor sampai guru merevisinya.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Tolak',
        cancelButtonText: 'Batal',
    }).then(function(result) {
        if (!result.isConfirmed) return;
        tpApi(ROUTES.reject + id + '/reject', { data: { id_guru: ID_GURU_SELECTED } })
            .then(function(r) {
                const res = r.json || {};
                if (res.status || res.success || res.message) {
                    tpToast('success', 'Ditolak', res.message || 'TP berhasil ditolak.');
                    setTimeout(() => location.reload(), 800);
                } else {
                    tpToast('error', 'Gagal', res.message || 'Gagal menolak TP.');
                }
            })
            .catch(function() {
                tpToast('error', 'Error', 'Terjadi kesalahan saat menolak TP.');
            });
    });
}

// Cari baris master CP (data halaman /cbt/quality/capaian-pembelajaran) yang
// cocok dengan elemen TP. Bila elemen ganda, pilih hanya jika master CP yang
// dipilih eksplisit menunjuk elemen itu; selain itu jangan tautkan asal.
function masterCpUntukItem(item) {
    const daftar = aiTpMasterList || [];
    if (!daftar.length) return null;
    const elemen = (item.elemen_cp || '').trim().toLowerCase();
    if (elemen) {
        const cocok = daftar.filter(cp => (cp.elemen_cp || '').trim().toLowerCase() === elemen);
        if (cocok.length === 1) return cocok[0];
    }
    const sel = tpEl('aiTpMasterSelect');
    if (sel && sel.value !== '') {
        const cp = daftar[Number(sel.value)];
        if (cp && (!elemen || (cp.elemen_cp || '').trim().toLowerCase() === elemen)) return cp;
    }
    return null;
}

function saveAiTpSelected() {
    const chosen = aiTpItems.filter(function(i) {
        return i.selected && (i.tujuan || '').trim().length >= 10;
    });
    if (chosen.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Belum ada TP dipilih',
            text: 'Centang minimal satu TP dengan rumusan yang valid (min. 10 karakter).',
        });
        return;
    }
    const mapelId    = tpVal('aiTpMapel');
    const tingkat    = tpVal('aiTpTingkat') || null;
    const fase       = tpVal('aiTpFase') || faseDariTingkatJs(tingkat) || null;
    const semesterId = tpVal('aiTpSemester') || null;

    const dataArray = chosen.map(function(item) {
        const master = masterCpUntukItem(item);
        return {
            mapel_id:             mapelId,
            cp_id:                master ? master.id : null,
            tingkat:              tingkat,
            fase:                 fase,
            academic_semester_id: semesterId,
            kode:                 (item.kode || '').trim(),
            kode_cp:              (master && master.kode) ? master.kode : null,
            elemen_cp:            (item.elemen_cp || '').trim() || null,
            deskripsi:            (item.tujuan || '').trim(),
            tp_sikap:             (item.tp_sikap || '').trim() || null,
            tp_keterampilan:      (item.tp_keterampilan || '').trim() || null,
            level_kognitif:       item.level_kognitif || null,
            materi_pokok:         (item.materi_pokok || '').trim() || null,
            dimensi_profil:       Array.isArray(item.dimensi_profil) ? item.dimensi_profil : [],
            kriteria_ketercapaian: (item.kriteria_ketercapaian || '').trim() || null,
            status:               'draft'
        };
    });

    const btn  = tpEl('btnAiTpSave');
    const orig = btn.innerHTML;

    const doSave = function() {
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan ' + chosen.length + ' TP...';
        const skipDupEl = tpEl('aiTpSkipDup');
        tpApi(ROUTES.batch, {
            json: true,
            data: {
                data:            dataArray,
                skip_duplicates: skipDupEl ? skipDupEl.checked : false,
                replace:         false,
                id_guru:         ID_GURU_SELECTED
            }
        }).then(function(r) {
            const res = r.json || {};
            btn.disabled = false;
            btn.innerHTML = orig;
            if (res.status || res.success) {
                tpToast('success', 'Tersimpan', res.message || chosen.length + ' TP berhasil disimpan');
                setTimeout(function() { location.reload(); }, 1200);
            } else {
                Swal.fire('Gagal Menyimpan', res.message || 'Terjadi kesalahan. Coba lagi.', 'error');
            }
        }).catch(function() {
            btn.disabled = false;
            btn.innerHTML = orig;
            Swal.fire('Error', 'Terjadi kesalahan saat menyimpan TP. Periksa koneksi.', 'error');
        });
    };

    // Konfirmasi ringkas sebelum menyimpan
    Swal.fire({
        icon: 'question',
        title: 'Simpan ' + chosen.length + ' TP?',
        text: 'TP akan tersimpan sebagai draft dan bisa diedit sebelum disetujui.',
        showCancelButton: true,
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batalkan',
        confirmButtonColor: '#059669',
    }).then(function(result) {
        if (result.isConfirmed) doSave();
    });
}
function generateKktpAi(btn) {
    const deskripsi = (tpVal('tujuan') || '').trim();
    if (deskripsi.length < 10) {
        Swal.fire('Peringatan', 'Isi rumusan TP terlebih dahulu (minimal 10 karakter) sebelum menyusun KKTP.', 'warning');
        return;
    }

    const b = btn;
    const orig = b.innerHTML;
    b.disabled = true;
    b.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun AI...';

    tpApi(ROUTES.kktp, {
        data: {
            deskripsi: deskripsi,
            level_kognitif: tpVal('level_kognitif'),
            materi_pokok: tpVal('materi_pokok'),
            tujuan_id: tpVal('id_tujuan'),
            id_guru: ID_GURU_SELECTED,
            _token: CSRF_TOKEN
        }
    }).then(function(r) {
        const res = r.json || {};
        b.disabled = false;
        b.innerHTML = orig;
        if ((res.status || res.success) && res.kktp) {
            const kktpEl = tpEl('kriteria_ketercapaian');
            if (kktpEl) kktpEl.value = res.kktp;
            Swal.fire({ icon: 'success', title: 'KKTP Tersusun', text: 'KKTP berhasil disusun dengan AI.', timer: 1500, showConfirmButton: false });
        } else {
            Swal.fire('Pemberitahuan', res.message || 'Tidak ada respons dari AI', 'info');
        }
    }).catch(function() {
        b.disabled = false;
        b.innerHTML = orig;
        Swal.fire('Error AI', 'Gagal menghubungi generator AI.', 'error');
    });
}

function changeGuru(idGuru) {
    const url = new URL(window.location.href);
    if (idGuru) {
        url.searchParams.set('id_guru', idGuru);
    } else {
        url.searchParams.delete('id_guru');
    }
    window.location.href = url.toString();
}

/* ============================================================
   UI/UX Enhancements — Toast, Dirty Forms, Keyboard Shortcuts
   ============================================================ */

let tpDirtyForm = false;

/* ---------- Toast Notification ---------- */
function tpToast(type, title, msg, duration = 3000) {
    // Pakai toast global agar tema, animasi, dan aksesibilitas konsisten
    // dengan halaman lain. Fallback lama dipertahankan untuk halaman yang
    // memuat partial ini tanpa layout utama.
    if (typeof window.cbtToast === 'function') {
        window.cbtToast(type, msg, title);
        return;
    }
    const container = document.getElementById('tp-toast-container');
    if (!container) return;
    const el = document.createElement('div');
    el.className = `tp-toast tp-toast-${type}`;
    const iconMap = { info: 'ℹ️', success: '✅', warning: '⚠️', error: '❌' };
    el.innerHTML = `
        <div class="tp-toast-icon">${iconMap[type] || 'ℹ️'}</div>
        <div>
            <div class="tp-toast-msg">${title}</div>
            <div style="font-size:0.78rem;opacity:0.85;">${msg}</div>
        </div>
        <button class="tp-toast-close" onclick="this.parentElement.remove()" aria-label="Tutup">✕</button>
    `;
    container.appendChild(el);
    setTimeout(() => el.remove(), duration);
}

/* ---------- Dirty Form Tracking ---------- */
function tpMarkDirty() {
    tpDirtyForm = true;
    const badge = document.querySelector('.tp-dirty-badge');
    if (badge) badge.style.display = 'flex';
    const title = document.querySelector('#modalTp .tp-modal-title');
    if (title && !title.textContent.includes('●')) {
        title.textContent = '● ' + title.textContent;
    }
    window.onbeforeunload = (e) => {
        e.preventDefault();
        e.returnValue = 'Ada perubahan yang belum disimpan. Yakin ingin meninggalkan halaman ini?';
    };
}
function tpClearDirty() {
    tpDirtyForm = false;
    const badge = document.querySelector('.tp-dirty-badge');
    if (badge) badge.style.display = 'none';
    const title = document.querySelector('#modalTp .tp-modal-title');
    if (title) title.textContent = title.textContent.replace('● ', '');
    window.onbeforeunload = null;
}
function tpInitDirtyTracking() {
    const modal = document.getElementById('modalTp');
    if (!modal) return;
    modal.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('input', tpMarkDirty);
        input.addEventListener('change', tpMarkDirty);
    });
    const form = document.getElementById('formTp');
    if (form) {
        form.addEventListener('submit', tpClearDirty);
    }
    modal.querySelectorAll('[data-tp-close]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (tpDirtyForm) {
                e.preventDefault();
                Swal.fire({
                    title: 'Ada perubahan yang belum disimpan',
                    text: 'Yakin ingin membatalkan? Perubahan akan hilang.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, buang perubahan',
                    cancelButtonText: 'Tetap edit',
                    confirmButtonColor: '#ef4444',
                }).then(res => {
                    if (res.isConfirmed) {
                        tpClearDirty();
                        hideModalById('modalTp');
                    }
                });
            }
        });
    });
}

/* ---------- Keyboard Shortcuts ---------- */
document.addEventListener('keydown', (e) => {
    const tag = (e.target.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
    if (e.key === '?' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey) {
        e.preventDefault();
        showShortcutHelp();
    }
    if ((e.ctrlKey || e.metaKey) && e.key === 'k' && !typing) {
        e.preventDefault();
        const el = document.getElementById('live-search-tp');
        if (el) el.focus();
    }
});

function showShortcutHelp() {
    const html = `
    <div class="tp-shortcut-list">
        <div class="tp-shortcut-item"><span>Cari TP</span><span class="tp-kbd-hint"><kbd>/</kbd></span></div>
        <div class="tp-shortcut-item"><span>Fokus pencarian</span><span class="tp-kbd-hint"><kbd>⌘K</kbd> / <kbd>CtrlK</kbd></span></div>
        <div class="tp-shortcut-item"><span>Simpan TP (dalam modal)</span><span class="tp-kbd-hint"><kbd>⌘Enter</kbd> / <kbd>CtrlEnter</kbd></span></div>
        <div class="tp-shortcut-item"><span>Bersihkan pencarian</span><span class="tp-kbd-hint"><kbd>Esc</kbd></span></div>
        <div class="tp-shortcut-item"><span>Buka bantuan ini</span><span class="tp-kbd-hint"><kbd>?</kbd></span></div>
    </div>
    `;
    Swal.fire({
        title: 'Pintasan Keyboard',
        html: html,
        icon: 'info',
        confirmButtonText: 'Tutup',
        confirmButtonColor: '#4f46e5',
        width: '520px',
    });
}

/* ---------- Filter Chips ---------- */
function updateFilterChips() {
    const chips = document.getElementById('tp-filter-chips');
    if (!chips) return;
    const mapel    = document.getElementById('filter-mapel');
    const tingkat  = document.getElementById('filter-tingkat');
    const semester = document.getElementById('filter-semester');
    const status   = document.getElementById('filter-status');
    // Guru dipilih via page-actions selector, cek dari URL param
    const urlParams  = new URLSearchParams(window.location.search);
    const hasMapel   = mapel    && mapel.value;
    const hasTingkat = tingkat  && tingkat.value;
    const hasSemester= semester && semester.value;
    const hasStatus  = status   && status.value;
    const hasGuru    = urlParams.get('id_guru') || (typeof ID_GURU_SELECTED !== 'undefined' && ID_GURU_SELECTED > 0);
    const anyActive  = hasMapel || hasTingkat || hasSemester || hasStatus || hasGuru;
    chips.style.display = anyActive ? 'flex' : 'none';
}

function removeTpFilter(type) {
    const url = new URL(window.location.href);
    if (type === 'all') {
        url.searchParams.delete('mapel_id');
        url.searchParams.delete('tingkat');
        url.searchParams.delete('semester');
        url.searchParams.delete('status');
        url.searchParams.delete('id_guru');
    } else if (type === 'mapel') {
        url.searchParams.delete('mapel_id');
    } else if (type === 'tingkat') {
        url.searchParams.delete('tingkat');
    } else if (type === 'semester') {
        url.searchParams.delete('semester');
    } else if (type === 'status') {
        url.searchParams.delete('status');
    } else if (type === 'guru') {
        url.searchParams.delete('id_guru');
    }
    window.location.href = url.toString();
}

/* ---------- Riwayat Versi TP (fase 5) ---------- */
const TP_ALASAN_LABEL = {
    'migrasi': 'Migrasi data',
    'approve': 'Disetujui',
    'perubahan_materi': 'Sebelum ubah materi',
    'pra_pulihkan': 'Sebelum dipulihkan'
};

async function muatRiwayatVersi(tpId) {
    const wrap = tpEl('tpVersiWrap');
    const list = tpEl('tpVersiList');
    if (!wrap || !list) return;
    if (!tpId) {
        wrap.style.display = 'none';
        list.innerHTML = '';
        return;
    }
    wrap.style.display = '';
    list.innerHTML = 'Memuat…';
    const res = await tpGet(ROUTES.versi.replace('__ID__', tpId), { id_guru: ID_GURU_SELECTED });
    const rows = (res && res.data) ? res.data : [];
    if (!rows.length) {
        list.innerHTML = '<span class="text-slate-400">Belum ada versi tercatat.</span>';
        return;
    }
    list.innerHTML = rows.map(function(v) {
        const alasan = TP_ALASAN_LABEL[v.alasan] || v.alasan || '-';
        const oleh = (v.user && v.user.name) ? v.user.name : 'sistem';
        const waktu = v.created_at ? new Date(v.created_at).toLocaleString('id-ID') : '';
        const badge = v.arsip ? ' <span class="rounded bg-slate-200 px-1 text-[0.65rem] text-slate-500">arsip</span>' : '';
        return '<div class="flex items-center justify-between gap-2 border-b border-slate-100 py-1 last:border-0">'
            + '<span>v' + v.versi + ' — ' + alasan + badge + ' <span class="text-slate-400">· ' + waktu + ' · ' + oleh + '</span></span>'
            + '<button type="button" class="shrink-0 rounded border border-amber-300 bg-white px-2 py-0.5 font-semibold text-amber-700 hover:bg-amber-50" '
            + 'onclick="pulihkanVersiTp(\'' + tpId + '\', ' + v.versi + ')">Pulihkan</button>'
            + '</div>';
    }).join('');
}

async function pulihkanVersiTp(tpId, versi) {
    const ok = await Swal.fire({
        title: 'Pulihkan versi ' + versi + '?',
        text: 'Isi TP akan ditimpa snapshot versi tersebut dan status kembali draft.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, pulihkan',
        cancelButtonText: 'Batal'
    });
    if (!ok.isConfirmed) return;
    const res = await tpApi(ROUTES.versiPulihkan.replace('__ID__', tpId).replace('__V__', versi), {
        data: { id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
    });
    if (res.ok && res.json && res.json.success) {
        await Swal.fire({ icon: 'success', title: 'Dipulihkan', text: res.json.message || 'TP dipulihkan.', timer: 1800, showConfirmButton: false });
        window.location.reload();
    } else {
        Swal.fire({ icon: 'error', title: 'Gagal', text: (res.json && res.json.message) || 'Pulihkan versi gagal.' });
    }
}

/* ---------- Init tambahan (chips filter & dirty tracking) ---------- */
updateFilterChips();
tpInitDirtyTracking();
</script>
