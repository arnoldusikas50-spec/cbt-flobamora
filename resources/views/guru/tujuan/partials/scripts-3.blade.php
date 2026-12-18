<script>
// -- Helper: tampilkan/sembunyikan elemen tanpa menambah flex ke div biasa --
function aiShow(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.remove('hidden');
}
function aiHide(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.add('hidden');
}
// Khusus footer row yang perlu display:flex
function aiShowFlex(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function aiHideFlex(id) {
    const el = tpEl(id);
    if (!el) return;
    el.classList.remove('flex');
    el.classList.add('hidden');
}

function setAiTpStep(step) {
    const isStep2 = step === 2;

    // Body panels (div biasa, cukup toggle hidden)
    isStep2 ? aiHide('aiTpStep1') : aiShow('aiTpStep1');
    isStep2 ? aiShow('aiTpStep2') : aiHide('aiTpStep2');

    // Footer rows (flex container)
    isStep2 ? aiHideFlex('aiTpFootStep1') : aiShowFlex('aiTpFootStep1');
    isStep2 ? aiShowFlex('aiTpFootStep2') : aiHideFlex('aiTpFootStep2');

    // Modal width
    const panel = tpEl('modalAiTpPanel');
    if (panel) {
        panel.classList.toggle('max-w-xl',  !isStep2);
        panel.classList.toggle('max-w-4xl',  isStep2);
    }
}

function openAiTpModal() {
    // Admin/panitia harus memilih guru sebelum generate TP — penyimpanan
    // hasil generate memerlukan id_guru; tanpa guru, simpan akan gagal di
    // guruTulis() dengan "Silakan pilih Guru terlebih dahulu".
    if (!Number(ID_GURU_SELECTED) || Number(ID_GURU_SELECTED) <= 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Pilih Guru terlebih dahulu',
            text: 'Pilih guru pada bilah pemantauan di kanan atas sebelum generate TP.',
            timer: 3500,
            showConfirmButton: false
        });
        return;
    }

    aiTpItems = [];
    aiTpMeta  = { cakupan_cp: '', catatan: '', cp_ref: '', terpotong: false, pecah_elemen: 0 };

    // Pre-fill dari filter aktif di tabel
    const filterMapel   = tpVal('filter-mapel');
    const filterTingkat = tpVal('filter-tingkat');
    const mapelEl   = tpEl('aiTpMapel');
    const tingkatEl = tpEl('aiTpTingkat');
    if (mapelEl   && filterMapel)   mapelEl.value   = filterMapel;
    if (tingkatEl && filterTingkat) tingkatEl.value = filterTingkat;
    syncFaseDariTingkat();

    // Reset state
    const saveBtn = tpEl('btnAiTpSave');
    if (saveBtn) { saveBtn.disabled = true; saveBtn.innerHTML = '<i class="ri ri-save-line"></i>Simpan TP Terpilih'; }

    setAiTpStep(1);
    loadMasterCpOpsi();
    showModalById('modalAiTp');
}

// Thin wrappers untuk onchange HTML — bisa diperluas tanpa menyentuh HTML
function onAiTpMapelChange() { loadMasterCpOpsi(); }
function onAiTpFaseChange()  { syncTingkatDariFase(); loadMasterCpOpsi(); }

let aiTpMasterSeq = 0;

// Kosongkan pilihan CP lama agar teks CP mapel/fase/kelas sebelumnya tidak
// terbawa ke generate berikutnya.
function resetAiTpCpSelection() {
    const setVal = function(id, v) { const el = tpEl(id); if (el) el.value = v; };
    setVal('aiTpCp', '');
    setVal('aiTpMasterSelect', '');
    aiTpMasterList = [];
    renderAiTpCpPanel();
}

// Muat daftar master CP (dari DB) lalu render panel read-only acuan AI.
// Dipanggil setiap kali mapel, fase, atau kelas berubah.
async function loadMasterCpOpsi() {
    const mapelId = tpVal('aiTpMapel');
    const tingkat = tpVal('aiTpTingkat');
    const fase    = tpVal('aiTpFase') || faseDariTingkatJs(tingkat);
    const wrap    = tpEl('aiTpMasterWrap');
    const sel     = tpEl('aiTpMasterSelect');
    const nomor   = ++aiTpMasterSeq;

    resetAiTpCpSelection();

    // Tanpa mapel: sembunyikan semua dan bersihkan list
    if (!mapelId) {
        if (wrap) wrap.classList.add('hidden');
        aiTpMasterList = [];
        renderAiTpCpPanel();
        renderAiTpCpWarning('', '');
        return;
    }

    const res = await tpGet(ROUTES.cpOpsi, { mapel_id: mapelId, fase: fase, tingkat: tingkat });
    // Abaikan respons lama bila mapel/fase/kelas sudah berubah lagi.
    if (nomor !== aiTpMasterSeq) return;
    aiTpMasterList = (res && res.success && Array.isArray(res.data)) ? res.data : [];

    // Isi dropdown master CP (di dalam <details> opsi lanjutan)
    if (sel) {
        sel.innerHTML = '<option value="">\u2014 Pilih master CP \u2014</option>';
        aiTpMasterList.forEach(function(cp, idx) {
            const label = (cp.kode ? cp.kode + ' \u2014 ' : '')
                + (cp.elemen_cp ? '[' + cp.elemen_cp + '] ' : '')
                + (cp.deskripsi || '').slice(0, 80);
            const opt = document.createElement('option');
            opt.value       = idx;
            opt.textContent = label;
            sel.appendChild(opt);
        });
    }
    if (wrap) wrap.classList.toggle('hidden', aiTpMasterList.length === 0);

    renderAiTpCpPanel();
    renderAiTpCpWarning(mapelId, fase);
}

// Peringatan dini sebelum AI dipanggil: bila mapel + fase sudah dipilih tetapi
// Master CP kosong dan teks CP manual kosong, AI tidak punya sumber CP resmi.
function renderAiTpCpWarning(mapelId, fase) {
    const el = tpEl('aiTpCpWarning');
    if (!el) return;
    const cpManual = (tpVal('aiTpCp') || '').trim();
    if (!mapelId || !fase || cpManual !== '' || aiTpMasterList.length > 0) {
        el.classList.add('hidden');
        el.innerHTML = '';
        return;
    }
    const mapelEl = tpEl('aiTpMapel');
    const mapelNama = mapelEl && mapelEl.selectedOptions[0]
        ? mapelEl.selectedOptions[0].textContent.trim()
        : 'ini';
    el.innerHTML = '<i class="ri ri-error-warning-line mr-1"></i>'
        + 'Belum ada Master CP untuk <span class="font-semibold">' + escapeAiHtml(mapelNama) + '</span> pada Fase ' + escapeAiHtml(fase) + '. '
        + 'AI tidak bisa dipanggil tanpa sumber CP. Isi <span class="font-semibold">Teks CP / Topik Khusus</span> di Opsi lanjutan, '
        + 'atau daftarkan Master CP terlebih dahulu.';
    el.classList.remove('hidden');
}

// Panel read-only teks CP resmi per elemen — guru melihat persis bahan AI.
function renderAiTpCpPanel() {
    const panel = tpEl('aiTpCpPanel');
    const body  = tpEl('aiTpCpPanelBody');
    if (!panel || !body) return;

    if (!aiTpMasterList.length) {
        panel.classList.add('hidden');
        body.innerHTML = '';
        return;
    }

    // Kelompokkan per elemen CP
    const perElemen = {};
    aiTpMasterList.forEach(function(cp) {
        const el = (cp.elemen_cp || '').trim() || 'Umum';
        (perElemen[el] = perElemen[el] || []).push(cp);
    });

    body.innerHTML = Object.keys(perElemen).map(function(el) {
        const baris = perElemen[el].map(function(cp) {
            const kodeSpan = cp.kode
                ? '<span class="mr-1 font-semibold text-emerald-700">[' + escapeAiHtml(cp.kode) + ']</span>'
                : '';
            return '<div class="flex items-start gap-1 py-0.5">'
                + '<span class="mt-0.5 mr-1 h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400 mt-1.5"></span>'
                + kodeSpan
                + '<span>' + escapeAiHtml(cp.deskripsi || '') + '</span>'
                + '</div>';
        }).join('');
        return '<div class="mb-2">'
            + '<div class="mb-0.5 text-[0.68rem] font-bold uppercase tracking-wide text-emerald-700">' + escapeAiHtml(el) + '</div>'
            + baris
            + '</div>';
    }).join('');

    panel.classList.remove('hidden');
}

// Isi form opsi lanjutan dari master CP yang dipilih dropdown,
// lalu buka <details> agar guru langsung melihat hasilnya.
function applyMasterCpOpsi() {
    const sel = tpEl('aiTpMasterSelect');
    const idx = sel ? sel.value : '';
    if (idx === '' || !aiTpMasterList[idx]) return;
    const cp = aiTpMasterList[idx];
    const setIfVal = function(id, v) { const el = tpEl(id); if (el && v) el.value = v; };
    setIfVal('aiTpCp',     cp.deskripsi);
    // Buka panel opsi lanjutan agar guru melihat nilai yang terisi
    const details = tpEl('aiTpAdvanced');
    if (details && !details.open) details.open = true;
}
function runGenerateTpAi() {
    const mapelId = tpVal('aiTpMapel');
    const tingkat = tpVal('aiTpTingkat');
    const fase    = tpVal('aiTpFase') || faseDariTingkatJs(tingkat);
    const cpText  = (tpVal('aiTpCp') || '').trim();

    // Validasi dengan visual feedback pada field wajib
    const markError = function(id, hasError) {
        const el = tpEl(id);
        if (!el) return;
        if (hasError) {
            el.classList.add('ring-2', 'ring-red-400', 'border-red-400');
        } else {
            el.classList.remove('ring-2', 'ring-red-400', 'border-red-400');
        }
    };
    const mapelErr = !mapelId;
    const faseErr  = !fase && !tingkat;
    markError('aiTpMapel', mapelErr);
    markError('aiTpFase',  faseErr);
    if (mapelErr || faseErr) {
        const msg = mapelErr && faseErr
            ? 'Pilih Mata Pelajaran dan Fase CP 046 terlebih dahulu.'
            : (mapelErr ? 'Pilih Mata Pelajaran terlebih dahulu.' : 'Pilih Fase CP 046 (atau Tingkat Kelas) terlebih dahulu.');
        Swal.fire({ icon: 'warning', title: 'Kolom wajib belum diisi', text: msg, timer: 3000, showConfirmButton: false });
        return;
    }

    // Peringatan dini: cegah AI dipanggil bila fase tidak cocok dengan kelas
    // atau tidak ada sumber CP (Master CP maupun teks CP manual).
    const faseKelas = tingkat ? faseDariTingkatJs(tingkat) : '';
    if (fase && tingkat && faseKelas && fase !== faseKelas) {
        Swal.fire({
            icon: 'warning',
            title: 'Fase tidak sesuai kelas',
            text: 'Fase ' + fase + ' tidak sesuai dengan Kelas ' + tingkat + ' (Fase ' + faseKelas + '). Perbaiki pilihan sebelum memanggil AI.',
            confirmButtonText: 'Baik'
        });
        return;
    }
    if (cpText === '' && aiTpMasterList.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Sumber CP belum ada',
            text: 'Belum ada Master CP untuk mapel dan fase ini. Isi Teks CP / Topik Khusus di Opsi lanjutan, atau daftarkan Master CP terlebih dahulu. AI tidak dipanggil.',
            confirmButtonText: 'Baik'
        });
        return;
    }

    const btn  = tpEl('btnAiTpGenerate');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun TP&hellip;';

    const kktpEl = tpEl('aiTpKktp');
    tpApi(ROUTES.generateTp, {
        data: {
            mapel_id:      mapelId,
            tingkat:       tingkat,
            fase:          fase,
            cp:            cpText,
            jumlah:        tpVal('aiTpJumlah'),
            semester_id:   tpVal('aiTpSemester'),
            sertakan_kktp: kktpEl && kktpEl.checked ? 1 : 0,
            catatan:       (tpVal('aiTpCatatan') || '').trim(),
            _token:        CSRF_TOKEN
        }
    }).then(function(r) {
        const res = r.json;
        btn.disabled = false;
        btn.innerHTML = orig;
        if (!res || !res.success || !Array.isArray(res.data) || res.data.length === 0) {
            Swal.fire('Pemberitahuan', (res && res.message) || 'AI tidak menghasilkan TP.', 'info');
            return;
        }
        aiTpItems = res.data.map(function(item) {
            return {
                selected: true,
                kode:                item.kode || '',
                elemen_cp:           item.elemen_cp || '',
                tujuan:              item.tujuan || '',
                tp_sikap:            item.tp_sikap || '',
                tp_keterampilan:     item.tp_keterampilan || '',
                level_kognitif:      item.level_kognitif || '',
                materi_pokok:        item.materi_pokok || '',
                dimensi_profil:      Array.isArray(item.dimensi_profil) ? item.dimensi_profil : [],
                kriteria_ketercapaian: item.kriteria_ketercapaian || '',
                bagian_cp_terkait:   item.bagian_cp_terkait || '',
                peringatan:          Array.isArray(item.peringatan) ? item.peringatan : []
            };
        });
        aiTpMeta = {
            cakupan_cp:   res.cakupan_cp || '',
            catatan:      res.catatan    || '',
            cp_ref:       res.cp_ref     || '',
            terpotong:    !!res.terpotong,
            pecah_elemen: res.pecah_elemen || 0
        };
        renderAiTpMeta();
        renderAiTpPreview();
        setAiTpStep(2);
    }).catch(function() {
        btn.disabled = false;
        btn.innerHTML = orig;
        Swal.fire('Error AI', 'Gagal menghubungi generator AI. Periksa koneksi atau coba lagi.', 'error');
    });
}
function escapeAiHtml(s) {
    return String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function updateAiTpSelectionBadge() {
    const total = aiTpItems.length;
    const selected = aiTpItems.filter(i => i.selected).length;
    const badge = tpEl('aiTpSelectedBadge');
    if (badge) badge.textContent = selected + ' / ' + total + ' TP dipilih';
    const toggleText = tpEl('aiTpToggleAllText');
    if (toggleText) toggleText.textContent = selected === total && total > 0 ? 'Batal Pilih Semua' : 'Pilih Semua';
    const saveBtn = tpEl('btnAiTpSave');
    if (saveBtn) {
        saveBtn.disabled = selected === 0;
        saveBtn.innerHTML = '<i class="ri ri-save-line"></i>Simpan ' + selected + ' TP Terpilih';
    }
}

function toggleAiTpAll() {
    const allSelected = aiTpItems.every(i => i.selected);
    aiTpItems.forEach(function(item, idx) {
        item.selected = !allSelected;
        const cb = document.getElementById('aiTpChk_' + idx);
        if (cb) cb.checked = item.selected;
    });
    updateAiTpSelectionBadge();
}

function renderAiTpMeta() {
    const panel = tpEl('aiTpMetaPanel');
    if (!panel) return;
    const rows = [];
    if (aiTpMeta.terpotong) {
        rows.push('<div class="flex items-start gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-amber-900"><i class="ri ri-error-warning-line mt-px shrink-0"></i><span><span class="font-semibold">Keluaran AI terpotong (MAX_TOKENS):</span> TP disusun per elemen CP \u2014 periksa cakupan di bawah, lalu generate elemen yang belum tercakup.</span></div>');
    }
    if (aiTpMeta.cp_ref) {
        rows.push('<div class="flex items-start gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-emerald-900"><i class="ri ri-shield-check-line mt-px shrink-0 text-emerald-600"></i><span><span class="font-semibold">Dasar Hukum:</span> ' + escapeAiHtml(aiTpMeta.cp_ref) + '</span></div>');
    }
    if (aiTpMeta.cakupan_cp) {
        rows.push('<div class="flex items-start gap-1.5 mt-1.5"><i class="ri ri-file-list-3-line mt-px shrink-0 text-sky-500"></i><span><span class="font-semibold">Cakupan CP:</span> ' + escapeAiHtml(aiTpMeta.cakupan_cp) + '</span></div>');
    }
    if (aiTpMeta.catatan) {
        rows.push('<div class="flex items-start gap-1.5 mt-1.5 text-amber-800"><i class="ri ri-alert-line mt-px shrink-0"></i><span><span class="font-semibold">Catatan AI:</span> ' + escapeAiHtml(aiTpMeta.catatan) + '</span></div>');
    }
    if (!rows.length) { panel.classList.add('hidden'); panel.innerHTML = ''; return; }
    panel.innerHTML = rows.join('');
    panel.classList.remove('hidden');
}
function levelBadgeClass(level) {
    const map = { C1:'bg-slate-100 text-slate-600', C2:'bg-blue-100 text-blue-700', C3:'bg-cyan-100 text-cyan-700', C4:'bg-violet-100 text-violet-700', C5:'bg-amber-100 text-amber-700', C6:'bg-rose-100 text-rose-700' };
    return map[level] || 'bg-slate-100 text-slate-600';
}
function renderAiTpPreview() {
    const list = tpEl('aiTpPreviewList');
    if (!list) return;
    const levels = ['C1','C2','C3','C4','C5','C6'];
    const kktpOn = (function() { const el = tpEl('aiTpKktp'); return el ? el.checked : false; })();
    list.innerHTML = aiTpItems.map(function(item, idx) {
        const levelOpts = levels.map(function(lv) {
            return '<option value="' + lv + '"' + (item.level_kognitif === lv ? ' selected' : '') + '>' + lv + '</option>';
        }).join('');
        const lvBadge = '<span id="lvBadge_' + idx + '" class="inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-bold ' + levelBadgeClass(item.level_kognitif) + '">' + escapeAiHtml(item.level_kognitif || '-') + '</span>';
        const warningBlock = (item.peringatan && item.peringatan.length)
            ? '<div class="mb-2.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[0.68rem] leading-snug text-amber-800">'
              + item.peringatan.map(function(w) { return '<div class="flex items-start gap-1"><i class="ri ri-error-warning-line mt-px shrink-0"></i>' + escapeAiHtml(w) + '</div>'; }).join('')
              + '</div>'
            : '';
        const kktpBlock = (item.kriteria_ketercapaian !== '' || kktpOn)
            ? '<div class="mt-2.5 border-t border-slate-100 pt-2.5">'
              + '<label class="mb-1 block text-[0.68rem] font-semibold text-slate-500">KKTP</label>'
              + '<textarea rows="2" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-700 transition focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-400/40" oninput="aiTpItems[' + idx + '].kriteria_ketercapaian = this.value">' + escapeAiHtml(item.kriteria_ketercapaian) + '</textarea>'
              + '</div>'
            : '';
        const cpRef = item.bagian_cp_terkait
            ? '<div class="mt-1.5 flex items-start gap-1 rounded-md border border-slate-100 bg-slate-50/70 px-2 py-1 text-[0.63rem] text-slate-500"><i class="ri ri-link mt-px shrink-0 text-slate-400"></i><span><span class="font-semibold text-slate-600">CP 046:</span> &ldquo;' + escapeAiHtml(item.bagian_cp_terkait) + '&rdquo;</span></div>'
            : '<div class="mt-1.5 flex items-start gap-1 rounded-md border border-amber-200 bg-amber-50/70 px-2 py-1 text-[0.63rem] text-amber-700"><i class="ri ri-alert-line mt-px shrink-0"></i><span>TP belum ditelusuri ke bagian CP 046 tertentu.</span></div>';
        const elemenBadge = item.elemen_cp
            ? '<span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[0.62rem] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">' + escapeAiHtml(item.elemen_cp) + '</span>'
            : '<span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[0.62rem] font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">tanpa elemen</span>';
        const dimensiBlock = (Array.isArray(item.dimensi_profil) && item.dimensi_profil.length)
            ? '<div class="flex flex-wrap gap-1 pt-1">' + item.dimensi_profil.map(function(d) {
                return '<span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[0.62rem] font-semibold text-indigo-700">' + escapeAiHtml(d) + '</span>';
            }).join('') + '</div>'
            : '';
        return ''
            + '<div class="rounded-xl border border-slate-200 bg-white shadow-sm transition hover:border-slate-300">'
            + '<div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-3.5 py-2.5">'
            + '<label class="flex cursor-pointer items-center gap-2">'
            + '<input type="checkbox" id="aiTpChk_' + idx + '" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500"' + (item.selected ? ' checked' : '') + ' onchange="aiTpItems[' + idx + '].selected = this.checked; updateAiTpSelectionBadge();">'
            + '<span class="text-sm font-bold text-slate-700">TP #' + (idx + 1) + '</span>'
            + elemenBadge
            + '</label>'
            + '<div class="flex flex-wrap items-center gap-1.5">'
            + '<input type="text" aria-label="Kode TP" class="w-20 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-bold text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" value="' + escapeAiHtml(item.kode) + '" placeholder="Kode" oninput="aiTpItems[' + idx + '].kode = this.value">'
            + '<div class="flex items-center gap-1">' + lvBadge
            + '<select aria-label="Level kognitif" class="rounded-lg border border-slate-200 bg-slate-50 py-1 pl-2 pr-6 text-xs font-bold text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" onchange="aiTpItems[' + idx + '].level_kognitif=this.value; const b=tpEl(\'lvBadge_' + idx + '\'); if(b){b.textContent=this.value; b.className=\'inline-flex items-center rounded-full px-2 py-0.5 text-[0.65rem] font-bold \'+levelBadgeClass(this.value);}">' + levelOpts + '</select>'
            + '</div>'
            + '<div class="flex items-center gap-0.5">'
            + '<button type="button" title="Naikkan" ' + (idx===0?'disabled':'') + ' onclick="pindahAiTp(' + idx + ',-1)" class="inline-flex h-6 w-6 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-30"><i class="ri ri-arrow-up-s-line text-xs"></i></button>'
            + '<button type="button" title="Turunkan" ' + (idx===aiTpItems.length-1?'disabled':'') + ' onclick="pindahAiTp(' + idx + ',1)" class="inline-flex h-6 w-6 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-500 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-30"><i class="ri ri-arrow-down-s-line text-xs"></i></button>'
            + '</div>'
            + '<button type="button" id="btnRegen_' + idx + '" onclick="regenerateAiTp(' + idx + ')" title="Susun ulang dengan AI" class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[0.68rem] font-semibold text-sky-700 transition hover:bg-sky-100 disabled:opacity-50"><i class="ri ri-refresh-line"></i>Ulang</button>'
            + '</div></div>'
            + '<div class="space-y-2.5 px-3.5 py-3">'
            + warningBlock
            + '<div>'
            + '<label class="mb-1 block text-[0.68rem] font-semibold text-slate-500">Rumusan Tujuan Pembelajaran</label>'
            + '<textarea rows="2" class="w-full rounded-lg border border-slate-200 bg-slate-50/60 px-2.5 py-1.5 text-xs text-slate-800 transition focus:border-primary-400 focus:bg-white focus:outline-none focus:ring-1 focus:ring-primary-400/40" oninput="aiTpItems[' + idx + '].tujuan = this.value">' + escapeAiHtml(item.tujuan) + '</textarea>'
            + cpRef + '</div>'
            + '<div class="grid grid-cols-1 gap-2 sm:grid-cols-2">'
            + '<div><label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Elemen CP</label><input type="text" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" value="' + escapeAiHtml(item.elemen_cp) + '" oninput="aiTpItems[' + idx + '].elemen_cp = this.value"></div>'
            + '<div><label class="mb-0.5 block text-[0.68rem] font-semibold text-slate-500">Materi Pokok</label><input type="text" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs text-slate-700 transition focus:border-primary-400 focus:outline-none focus:ring-1 focus:ring-primary-400/40" value="' + escapeAiHtml(item.materi_pokok) + '" oninput="aiTpItems[' + idx + '].materi_pokok = this.value"></div>'
            + '</div>'
            + dimensiBlock
            + kktpBlock
            + '</div></div>';
    }).join('');
    updateAiTpSelectionBadge();
    renderAiTpCoverage();
    renderAiTpDistribusi();
}

// ── Ringkasan distribusi HOTS & elemen CP ──────────────────────────────────
// Memeriksa apakah sebaran TP sudah memenuhi standar Kurikulum Merdeka:
// - HOTS (C4-C6) minimal 30% dari total TP
// - Setiap elemen CP yang tercakup ditampilkan agar guru tahu cakupannya
function renderAiTpDistribusi() {
    const panel = tpEl('aiTpDistribusiPanel');
    const hotsBox = tpEl('aiTpHotsRingkasan');
    const elemBox = tpEl('aiTpElemenRingkasan');
    if (!panel || !hotsBox || !elemBox) return;

    if (!aiTpItems.length) {
        panel.classList.add('hidden');
        return;
    }

    // Distribusi HOTS
    const total = aiTpItems.length;
    const hotsCount = aiTpItems.filter(function(it) {
        return ['C4','C5','C6'].indexOf(it.level_kognitif || '') !== -1;
    }).length;
    const hotsPct = Math.round(hotsCount / total * 100);
    const hotsOk = hotsPct >= 30;
    const hotsColor = hotsOk ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : 'text-amber-800 bg-amber-50 border-amber-200';
    const hotsIcon = hotsOk ? 'ri-check-line text-emerald-600' : 'ri-alert-line text-amber-600';

    // Distribusi per level
    const perLevel = {};
    ['C1','C2','C3','C4','C5','C6'].forEach(function(lv) { perLevel[lv] = 0; });
    aiTpItems.forEach(function(it) {
        const lv = it.level_kognitif || '-';
        if (perLevel[lv] !== undefined) perLevel[lv]++;
    });
    const levelBars = ['C1','C2','C3','C4','C5','C6'].map(function(lv) {
        const count = perLevel[lv];
        if (count === 0) return '';
        const pct = Math.round(count / total * 100);
        const cls = levelBadgeClass(lv);
        return '<div class="flex items-center gap-1.5">'
            + '<span class="inline-flex items-center justify-center rounded px-1 text-[0.6rem] font-bold ' + cls + '" style="min-width:1.5rem">' + lv + '</span>'
            + '<div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">'
            + '<div class="h-full rounded-full" style="width:' + pct + '%;background:currentColor;opacity:0.6" ></div></div>'
            + '<span class="text-[0.62rem] text-slate-500">' + count + '</span>'
            + '</div>';
    }).filter(Boolean).join('');

    hotsBox.innerHTML = ''
        + '<div class="flex items-center gap-1.5 rounded-lg border px-2 py-1 ' + hotsColor + '">'
        + '<i class="ri ' + hotsIcon + ' shrink-0"></i>'
        + '<span class="font-semibold">HOTS ' + hotsPct + '%</span>'
        + '<span class="text-[0.62rem] opacity-75">(' + hotsCount + '/' + total + ', min. 30%)</span>'
        + '</div>'
        + (levelBars ? '<div class="mt-1.5 space-y-0.5">' + levelBars + '</div>' : '');

    // Distribusi per elemen CP
    const perElemen = {};
    aiTpItems.forEach(function(it) {
        const el = (it.elemen_cp || '').trim() || '(tanpa elemen)';
        perElemen[el] = (perElemen[el] || 0) + 1;
    });
    const elemenKeys = Object.keys(perElemen).sort();
    const elemenBars = elemenKeys.map(function(el) {
        const count = perElemen[el];
        const pct = Math.round(count / total * 100);
        const isMissing = el === '(tanpa elemen)';
        const warnCls = isMissing ? 'text-amber-700' : 'text-slate-600';
        return '<div class="flex items-center gap-1.5">'
            + '<span class="shrink-0 truncate text-[0.65rem] font-semibold ' + warnCls + '" style="max-width:8rem" title="' + escapeAiHtml(el) + '">' + escapeAiHtml(el) + '</span>'
            + '<div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">'
            + '<div class="h-full rounded-full bg-primary-400" style="width:' + pct + '%"></div></div>'
            + '<span class="text-[0.62rem] text-slate-500">' + count + '</span>'
            + '</div>';
    }).join('');

    elemBox.innerHTML = '<div class="text-[0.65rem] font-semibold text-slate-500 mb-1">Per Elemen CP</div>' + elemenBars;

    panel.classList.remove('hidden');
}
function renderAiTpCoverage() {
    const panel = tpEl('aiTpCoveragePanel');
    const body  = tpEl('aiTpCoverageBody');
    if (!panel || !body) return;
    let barisCp = [];
    const cpManual = (tpVal('aiTpCp') || '').trim();
    if (cpManual !== '') {
        barisCp = cpManual.split(/\n+/).flatMap(function(l) { return l.trim().length > 220 ? l.split(/\.\s+/) : [l]; }).map(function(s) { return s.trim(); }).filter(function(s) { return s.length >= 15; });
    } else {
        barisCp = aiTpMasterList.map(function(cp) { return ((cp.kode ? '[' + cp.kode + '] ' : '') + (cp.deskripsi || '')).trim(); }).filter(function(s) { return s.length >= 15; });
    }
    const norm = function(s) { return (s || '').toLowerCase().replace(/[^a-z0-9]+/g,' ').replace(/\s+/g,' ').trim(); };
    const kutipan = aiTpItems.map(function(it) { return { kode: it.kode || '?', q: norm(it.bagian_cp_terkait) }; }).filter(function(x) { return x.q.length >= 10; });
    if (!barisCp.length || !kutipan.length) { panel.classList.add('hidden'); body.innerHTML = ''; return; }
    body.innerHTML = barisCp.map(function(cpLine) {
        const n = norm(cpLine);
        const cocok = kutipan.filter(function(k) { return n.indexOf(k.q) !== -1 || (k.q.length >= 15 && k.q.indexOf(n) !== -1); });
        const cls  = cocok.length ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70';
        const dot  = cocok.length ? '<span class="mr-1.5 inline-block h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>' : '<span class="mr-1.5 inline-block h-2 w-2 shrink-0 rounded-full bg-amber-400"></span>';
        const title = cocok.length ? 'Dicakup oleh: ' + cocok.map(function(c) { return c.kode; }).join(', ') : 'Belum ada TP yang mencakup bagian ini';
        return '<div class="mb-1 flex items-start rounded-lg border px-2.5 py-1.5 ' + cls + '" title="' + escapeAiHtml(title) + '">' + dot + '<span>' + escapeAiHtml(cpLine) + '</span></div>';
    }).join('');
    panel.classList.remove('hidden');
}
function pindahAiTp(idx, arah) {
    const target = idx + arah;
    if (target < 0 || target >= aiTpItems.length) return;
    const tmp = aiTpItems[idx]; aiTpItems[idx] = aiTpItems[target]; aiTpItems[target] = tmp;
    renderAiTpPreview();
}
function regenerateAiTp(idx) {
    const item = aiTpItems[idx];
    if (!item || !(item.tujuan || '').trim()) return;
    if ((tpVal('aiTpCp') || '').trim() === '' && aiTpMasterList.length === 0) {
        Swal.fire({
            icon: 'warning',
            title: 'Sumber CP belum ada',
            text: 'Belum ada Master CP atau teks CP untuk mapel dan fase ini. AI tidak dipanggil.',
            confirmButtonText: 'Baik'
        });
        return;
    }
    Swal.fire({
        title: 'Susun Ulang TP #' + (idx + 1),
        html: '<p class="text-sm text-slate-600 mb-3">Ketik instruksi singkat — AI akan menyusun ulang rumusan ini.</p><input id="swalRegen" class="swal2-input" placeholder="mis. lebih sederhana, naikkan ke C5, tambah konteks lokal">',
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonText: '<i class="ri ri-refresh-line mr-1"></i>Susun Ulang',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0284c7',
        preConfirm: function() {
            const v = document.getElementById('swalRegen').value.trim();
            if (!v) { Swal.showValidationMessage('Isi instruksi terlebih dahulu.'); return false; }
            return v;
        }
    }).then(function(res) {
        if (!res.isConfirmed) return;
        const instruksi = res.value;
        const regenBtn = tpEl('btnRegen_' + idx);
        const origBtn  = regenBtn ? regenBtn.innerHTML : '';
        if (regenBtn) { regenBtn.disabled = true; regenBtn.innerHTML = '<span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>'; }
        tpApi(ROUTES.regenerateTp, {
            data: { tujuan: item.tujuan, instruksi: instruksi, mapel_id: tpVal('aiTpMapel'), tingkat: tpVal('aiTpTingkat'), fase: tpVal('aiTpFase') || faseDariTingkatJs(tpVal('aiTpTingkat')), cp: (tpVal('aiTpCp') || '').trim(), elemen_cp: (item.elemen_cp || '').trim(), _token: CSRF_TOKEN }
        }).then(function(r) {
            const json = r.json || {};
            if (regenBtn) { regenBtn.disabled = false; regenBtn.innerHTML = origBtn; }
            if (!json.success || !json.data) { Swal.fire('Pemberitahuan', json.message || 'AI tidak menghasilkan TP baru.', 'info'); return; }
            const baru = json.data;
            aiTpItems[idx] = Object.assign({}, item, {
                kode: baru.kode || item.kode,
                elemen_cp: baru.elemen_cp || item.elemen_cp,
                tujuan: baru.tujuan || item.tujuan,
                level_kognitif: baru.level_kognitif || item.level_kognitif,
                materi_pokok: baru.materi_pokok !== undefined ? baru.materi_pokok : item.materi_pokok,
                kriteria_ketercapaian: baru.kriteria_ketercapaian !== undefined ? baru.kriteria_ketercapaian : item.kriteria_ketercapaian,
                bagian_cp_terkait: baru.bagian_cp_terkait !== undefined ? baru.bagian_cp_terkait : item.bagian_cp_terkait,
                peringatan: Array.isArray(baru.peringatan) ? baru.peringatan : []
            });
            renderAiTpPreview();
            tpToast('success', 'TP diperbarui', 'TP #' + (idx + 1) + ' telah disusun ulang oleh AI.');
        }).catch(function() {
            if (regenBtn) { regenBtn.disabled = false; regenBtn.innerHTML = origBtn; }
            Swal.fire('Error AI', 'Gagal menghubungi generator AI. Coba lagi.', 'error');
        });
    });
}
// ── Susun ATP/Sebaran Materi dari TP terpilih ──────────────────────────────────────────────
function hitungKuotaAtp80(terapkanKeInput) {
    const jpMinggu = parseInt(tpVal('alutJpMinggu') || '0', 10);
    const mingguEf = parseInt(tpVal('alutMingguEfektif') || '0', 10);
    const infoEl = tpEl('alutKuotaInfo');
    if (!(jpMinggu > 0 && mingguEf > 0)) {
        if (infoEl) infoEl.textContent = '';
        return 0;
    }
    const jpTersedia = jpMinggu * mingguEf;
    const jp80 = Math.max(2, Math.round(jpTersedia * 0.8));
    const jpAsesmen = Math.max(0, jpTersedia - jp80);
    if (infoEl) {
        infoEl.textContent = 'Total: ' + jpTersedia + ' JP · Maks TP (80%): ' + jp80 + ' JP · Cadangan Asesmen (20%): ' + jpAsesmen + ' JP';
    }
    if (terapkanKeInput) {
        const jpEl = tpEl('alutJp');
        if (jpEl) jpEl.value = String(jp80);
    }
    return jpTersedia;
}

function openAlutModal() {
    const checked = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => parseInt(cb.value, 10));
    const countEl = tpEl('alutCount');
    if (countEl) {
        countEl.textContent = checked.length >= 2
            ? checked.length + ' TP terpilih akan disusun menjadi ATP/Sebaran Materi.'
            : 'Centang minimal 2 TP pada tabel untuk menyusun ATP/Sebaran Materi.';
        countEl.className = 'mt-2 text-[0.72rem] ' + (checked.length >= 2 ? 'text-emerald-700' : 'text-amber-700');
    }

    // Salin opsi mapel dari filter agar konsisten dengan mapel yang diampu.
    const src = tpEl('filter-mapel');
    const dst = tpEl('alutMapel');
    if (src && dst && !dst.options.length) {
        Array.from(src.options).forEach(function(opt) {
            dst.add(new Option(opt.text, opt.value));
        });
    }
    if (dst && dst.options.length) {
        dst.value = (src && src.value) ? src.value : (dst.options[1] ? dst.options[1].value : '');
    }

    hitungKuotaAtp80(false);

    tpEl('alutResult')?.classList.add('hidden');
    tpEl('alutSetup')?.classList.remove('hidden');
    const btn = tpEl('btnAlutGenerate');
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="ri ri-route-line"></i>ATP/Sebaran Materi'; }

    showModalById('modalAlut');
}

function runGenerateAlut() {
    const checked = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => parseInt(cb.value, 10)).filter(n => n > 0);
    if (checked.length < 2) {
        Swal.fire('Peringatan', 'Centang minimal 2 TP pada tabel untuk menyusun ATP/Sebaran Materi.', 'warning');
        return;
    }
    const mapelId = tpVal('alutMapel');
    const jp = parseInt(tpVal('alutJp') || '0', 10);
    const jpTersedia = hitungKuotaAtp80(false);
    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }
    if (!(jp >= 2 && jp <= 300)) {
        Swal.fire('Peringatan', 'Total JP harus antara 2 dan 300.', 'warning');
        return;
    }

    const btn = tpEl('btnAlutGenerate');
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyusun...';
    tpEl('alutLoading')?.classList.remove('hidden');
    tpEl('alutLoading')?.classList.add('flex');

    const payload = {
        tp_ids: checked,
        mapel_id: mapelId,
        jp_total: jp,
        catatan: (tpVal('alutCatatan') || '').trim(),
        id_guru: ID_GURU_SELECTED
    };
    if (jpTersedia > 0) {
        payload.jp_tersedia = jpTersedia;
    }

    tpApi(ROUTES.alut, {
        json: true,
        data: payload
    }).then(function(r) {
        const res = r.json || {};
        btn.disabled = false;
        btn.innerHTML = orig;
        tpEl('alutLoading')?.classList.add('hidden');
        tpEl('alutLoading')?.classList.remove('flex');
        if (!res.success || !res.data) {
            Swal.fire('Gagal', res.message || 'AI tidak menghasilkan ATP/Sebaran Materi.', 'error');
            return;
        }
        renderAlutResult(res.data);
    }).catch(function() {
        btn.disabled = false;
        btn.innerHTML = orig;
        tpEl('alutLoading')?.classList.add('hidden');
        tpEl('alutLoading')?.classList.remove('flex');
        Swal.fire('Error', 'Terjadi kesalahan saat menyusun ATP/Sebaran Materi.', 'error');
    });
}

function resolveBatchStudioScope() {
    const rows = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => cb.closest('tr')).filter(Boolean);
    if (!rows.length) {
        Swal.fire('Peringatan', 'Centang minimal 1 TP pada tabel terlebih dahulu.', 'warning');
        return null;
    }
    const mapelIds = Array.from(new Set(rows.map(tr => tr.dataset.mapel || '').filter(Boolean)));
    if (mapelIds.length !== 1) {
        Swal.fire('Peringatan', 'Pilih TP dari satu mata pelajaran yang sama.', 'warning');
        return null;
    }
    const tingkatIds = Array.from(new Set(rows.map(tr => (tr.dataset.tingkat || '').trim()).filter(Boolean)));
    const tingkat = tingkatIds.length === 1 ? tingkatIds[0] : (tpVal('filter-tingkat') || '');
    const fase = tingkat ? getFaseFromTingkat(tingkat) : '';
    const tpIds = rows.map(tr => parseInt(tr.dataset.id || '0', 10)).filter(n => n > 0);
    return {
        mapel_id: parseInt(mapelIds[0], 10),
        teacher_id: ID_GURU_SELECTED ? parseInt(ID_GURU_SELECTED, 10) : null,
        tingkat: tingkat,
        fase: fase,
        semester_id: tpVal('filter-semester') && tpVal('filter-semester') !== 'all' ? parseInt(tpVal('filter-semester'), 10) : null,
        tp_ids: tpIds,
    };
}

function bulkGenerateKktpRubrik() {
    const scope = resolveBatchStudioScope();
    if (!scope) return;
    Swal.fire({
        title: 'Susun KKTP Rubrik 4 Level (AI)?',
        text: scope.tp_ids.length + ' TP terpilih akan dibuatkan rubrik 4 level (Belum Layak, Layak, Cakap, Mahir) dan disimpan.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Generate AI',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#4f46e5',
    }).then(async function(res) {
        if (!res.isConfirmed) return;
        Swal.fire({ title: 'Menyusun KKTP Rubrik 4-Level...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const r = await tpApi(ROUTES.studioKktp, { json: true, data: scope });
            const d = r.json || {};
            if (r.ok && d.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: d.message || 'KKTP Rubrik 4 Level tersimpan.', timer: 1600, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire('Gagal', d.message || 'Gagal menyusun KKTP Rubrik 4 Level.', 'error');
            }
        } catch (e) {
            Swal.fire('Error', 'Gagal menghubungi layanan AI.', 'error');
        }
    });
}

function bulkGeneratePengalamanPm() {
    const scope = resolveBatchStudioScope();
    if (!scope) return;
    Swal.fire({
        title: 'Susun Pengalaman Belajar PM (AI)?',
        text: scope.tp_ids.length + ' TP terpilih akan disusun pengalaman belajar (Memahami, Mengaplikasikan, Merefleksikan, Kemitraan) dan disimpan.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Generate AI',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#0d9488',
    }).then(async function(res) {
        if (!res.isConfirmed) return;
        Swal.fire({ title: 'Menyusun Pengalaman Belajar PM...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        try {
            const r = await tpApi(ROUTES.studioPengalaman, { json: true, data: scope });
            const d = r.json || {};
            if (r.ok && d.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: d.message || 'Pengalaman Belajar PM tersimpan.', timer: 1600, showConfirmButton: false })
                    .then(() => location.reload());
            } else {
                Swal.fire('Gagal', d.message || 'Gagal menyusun Pengalaman Belajar PM.', 'error');
            }
        } catch (e) {
            Swal.fire('Error', 'Gagal menghubungi layanan AI.', 'error');
        }
    });
}

function exportPaketPerangkat8Sheet() {
    const mapelId = tpVal('filter-mapel') || tpVal('alutMapel') || '';
    if (!mapelId) {
        Swal.fire('Pilih Mapel', 'Pilih filter Mata Pelajaran pada toolbar terlebih dahulu sebelum mengunduh Paket Perangkat 8-Sheet.', 'info');
        return;
    }
    const qs = new URLSearchParams();
    qs.set('mapel_id', mapelId);
    if (ID_GURU_SELECTED) qs.set('teacher_id', ID_GURU_SELECTED);
    const tingkat = tpVal('filter-tingkat') || '';
    if (tingkat) {
        qs.set('tingkat', tingkat);
        const fase = getFaseFromTingkat(tingkat);
        if (fase) qs.set('fase', fase);
    }
    const smt = tpVal('filter-semester') || '';
    if (smt && smt !== 'all') qs.set('semester_id', smt);
    window.open(ROUTES.studioExportExcel + '?' + qs.toString(), '_blank');
}

function openSebaranPrefilled() {
    const qs = new URLSearchParams();
    const mapelId = tpVal('filter-mapel') || '';
    const tingkat = tpVal('filter-tingkat') || '';
    if (mapelId) qs.set('mapel_id', mapelId);
    if (tingkat) {
        qs.set('tingkat', tingkat);
        const fase = getFaseFromTingkat(tingkat);
        if (fase) qs.set('fase', fase);
    }
    qs.set('open', '1');
    window.location.href = ROUTES.sebaranIndex + '?' + qs.toString();
}

let alutHasil = null;

function renderAlutResult(data) {
    const box = tpEl('alutResult');
    if (!box) return;
    alutHasil = data;
    tpEl('alutSetup')?.classList.add('hidden');
    box.classList.remove('hidden');

    const esc = escapeAiHtml;
    let html = '<div class="rounded-xl border border-violet-200 bg-violet-50/60 px-3.5 py-2.5 text-[0.75rem] text-violet-900">'
        + '<span class="font-bold">Total alokasi: ' + esc(String(data.total_jp || 0)) + ' JP</span> — disusun AI dari TP terpilih, periksa kembali sebelum dipakai.'
        + (data.catatan ? '<div class="mt-1 text-violet-700"><i class="ri ri-information-line mr-1"></i>' + esc(data.catatan) + '</div>' : '')
        + '</div>';

    const cakupan = data.cakupan_fase;
    if (cakupan) {
        const belum = Array.isArray(cakupan.belum) ? cakupan.belum : [];
        html += '<div class="rounded-xl border px-3.5 py-2.5 text-[0.75rem] ' + (belum.length ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-emerald-200 bg-emerald-50 text-emerald-900') + '">'
            + '<span class="font-bold">' + (belum.length ? 'ATP belum tuntas Fase ' : 'ATP mencakup seluruh Fase ') + esc(cakupan.fase || '') + '</span>'
            + ' <span>(' + esc(String(cakupan.terpilih || 0)) + '/' + esc(String(cakupan.total || 0)) + ' TP)</span>'
            + (belum.length
                ? '<div class="mt-1">Belum masuk: ' + belum.slice(0, 8).map(function(b) { return esc(b.kode || ('#' + b.id)); }).join(', ') + (belum.length > 8 ? ', ...' : '') + '</div>'
                : '<div class="mt-1">Seluruh TP aktif fase ini sudah tercakup.</div>')
            + '</div>';
    }

    (data.alur || []).forEach(function(sem) {
        html += '<div class="rounded-xl border border-slate-200 bg-white">'
            + '<div class="flex items-center justify-between border-b border-slate-100 px-3.5 py-2">'
            + '  <span class="text-[0.75rem] font-bold text-slate-800">Semester ' + esc(sem.semester || '-') + '</span>'
            + '  <span class="text-[0.7rem] font-semibold text-slate-500">' + esc(String(sem.total_jp || 0)) + ' JP</span>'
            + '</div>'
            + '<table class="w-full text-left text-[0.72rem]">'
            + '<thead><tr class="border-b border-slate-100 text-[0.65rem] uppercase tracking-wide text-slate-400">'
            + '<th class="px-3.5 py-1.5 font-semibold">#</th><th class="px-2 py-1.5 font-semibold">Kode</th>'
            + '<th class="px-2 py-1.5 font-semibold">TP</th><th class="px-2 py-1.5 font-semibold">JP</th>'
            + '<th class="px-3.5 py-1.5 font-semibold">Alasan</th></tr></thead><tbody>';
        (sem.items || []).forEach(function(it) {
            html += '<tr class="border-b border-slate-50 align-top">'
                + '<td class="px-3.5 py-1.5 text-slate-400">' + esc(String(it.urutan)) + '</td>'
                + '<td class="px-2 py-1.5 font-semibold text-slate-700">' + esc(it.kode || '') + '</td>'
                + '<td class="px-2 py-1.5 text-slate-600">' + esc(it.tujuan || '') + '</td>'
                + '<td class="px-2 py-1.5 font-bold text-violet-700">' + esc(String(it.jp)) + '</td>'
                + '<td class="px-3.5 py-1.5 text-slate-500">' + esc(it.alasan || '') + '</td>'
                + '</tr>';
        });
        html += '</tbody></table></div>';
    });

    html += '<div class="flex justify-end gap-2 pt-1">'
        + '<button type="button" class="{{ $btnGhost }}" onclick="alutHasil = null; tpEl(\'alutResult\')?.classList.add(\'hidden\'); tpEl(\'alutSetup\')?.classList.remove(\'hidden\');">Ubah Pengaturan</button>'
        + '<button type="button" id="btnAlutDraft" class="{{ $btnGhost }} border-amber-300 text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-400" onclick="simpanAtpDraft()"><i class="ri ri-draft-line"></i>Simpan Draft</button>'
        + '<button type="button" id="btnAlutApply" class="{{ $btnBase }} bg-emerald-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="applyAlut()">'
        + '<i class="ri ri-save-line"></i>Terapkan ke TP</button>'
        + '</div>';

    box.innerHTML = html;
}

// Terapkan alur AI ke baris TP: isi urutan + JP, dan pindahkan periode ke
// semester Ganjil/Genap yang sesuai. Rumusan TP tidak diubah.
function applyAlut() {
    if (!alutHasil || !(alutHasil.alur || []).length) return;
    const mapelId = tpVal('alutMapel');
    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }

    const cakupan = alutHasil.cakupan_fase || null;
    const belum = cakupan && Array.isArray(cakupan.belum) ? cakupan.belum : [];

    Swal.fire({
        title: 'Terapkan ATP/Sebaran Materi?',
        text: belum.length
            ? 'ATP ini belum mencakup ' + belum.length + ' TP pada Fase ' + (cakupan.fase || '') + '. Urutan, JP, dan periode tetap akan ditimpa. Lanjutkan?'
            : 'Urutan, JP, dan periode semester TP terpilih akan ditimpa sesuai hasil ATP. Rumusan TP tidak berubah.',
        icon: belum.length ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: belum.length ? 'Ya, Terapkan Parsial' : 'Ya, Terapkan',
        cancelButtonText: 'Batal'
    }).then(function(res) {
        if (!res.isConfirmed) return;

        const btn = tpEl('btnAlutApply');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...'; }

        tpApi(ROUTES.alutApply, {
            json: true,
            data: {
                mapel_id: mapelId,
                alur: alutHasil.alur,
                jp_total: alutHasil.total_jp,
                allow_partial: belum.length > 0 ? 1 : 0,
                id_guru: ID_GURU_SELECTED
            }
        }).then(function(r) {
            const json = r.json || {};
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            if (json.success) {
                tpToast('success', 'ATP diterapkan', json.message || 'Urutan dan JP TP diperbarui.');
                setTimeout(() => location.reload(), 1200);
            } else {
                Swal.fire('Gagal', json.message || 'Gagal menerapkan ATP/Sebaran Materi.', 'error');
            }
        }).catch(function() {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            Swal.fire('Error', 'Terjadi kesalahan saat menerapkan ATP/Sebaran Materi.', 'error');
        });
    });
}

// Simpan hasil ALUT sebagai versi draft tanpa mengubah TP — bisa diterapkan
// nanti lewat Riwayat ATP setelah ditinjau.
function simpanAtpDraft() {
    if (!alutHasil || !(alutHasil.alur || []).length) return;
    const mapelId = tpVal('alutMapel');
    if (!mapelId) {
        Swal.fire('Peringatan', 'Pilih mata pelajaran terlebih dahulu.', 'warning');
        return;
    }

    const btn = tpEl('btnAlutDraft');
    const orig = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyimpan...'; }

    tpApi(ROUTES.alutApply, {
        json: true,
        data: {
            mapel_id: mapelId,
            alur: alutHasil.alur,
            jp_total: alutHasil.total_jp,
            mode: 'draft',
            id_guru: ID_GURU_SELECTED
        }
    }).then(function(r) {
        const json = r.json || {};
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        if (json.success) {
            tpToast('success', 'Draft ATP tersimpan', json.message || 'ATP draft tersimpan.');
        } else {
            Swal.fire('Gagal', json.message || 'Gagal menyimpan draft ATP.', 'error');
        }
    }).catch(function() {
        if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        Swal.fire('Error', 'Terjadi kesalahan saat menyimpan draft ATP.', 'error');
    });
}
</script>
