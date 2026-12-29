<script>
// Header grup per kelas/fase hanya tampil bila ada baris TP-nya yang terlihat
// pada halaman aktif — grup tanpa baris tersembunyi otomatis.
function syncTpGroupRows() {
    const tbody = tpEl('tpTableBody');
    if (!tbody) return;
    tbody.querySelectorAll('.tp-group-row').forEach(function(g) {
        let el = g.nextElementSibling;
        let visible = false;
        while (el && !el.classList.contains('tp-group-row')) {
            if (el.classList.contains('tp-row') && el.style.display !== 'none') {
                visible = true;
                break;
            }
            el = el.nextElementSibling;
        }
        g.style.display = visible ? '' : 'none';
    });
}

function buildPaginationNav(totalPages, page) {
    const nav = tpEl('tp-pagination-nav');
    if (!nav) return;
    nav.innerHTML = '';

    if (totalPages <= 1) return;

    const btn = function (label, target, state) {
        state = state || {};
        const cls = 'tp-page-btn' + (state.active ? ' is-active' : '') + (state.disabled ? ' is-disabled' : '');
        const title = state.title ? ' title="' + state.title + '"' : '';
        return '<li><a class="' + cls + '" href="javascript:void(0)"' + title + ' onclick="goToTpPage(' + target + ')">' + label + '</a></li>';
    };
    const gap = '<li><span class="tp-page-btn is-disabled">&hellip;</span></li>';

    let html = '';
    const prevDisabled = page <= 1;
    html += btn('<i class="ri ri-arrow-left-double-line"></i>', 1, { disabled: prevDisabled, title: 'Halaman Pertama' });
    html += btn('<i class="ri ri-arrow-left-s-line"></i>', page - 1, { disabled: prevDisabled, title: 'Halaman Sebelumnya' });

    let startPage = Math.max(1, page - 2);
    let endPage = Math.min(totalPages, page + 2);

    if (startPage > 1) {
        html += btn('1', 1);
        if (startPage > 2) html += gap;
    }

    for (let p = startPage; p <= endPage; p++) {
        html += btn(p, p, { active: p === page });
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += gap;
        html += btn(totalPages, totalPages);
    }

    const nextDisabled = page >= totalPages;
    html += btn('<i class="ri ri-arrow-right-s-line"></i>', page + 1, { disabled: nextDisabled, title: 'Halaman Selanjutnya' });
    html += btn('<i class="ri ri-arrow-right-double-line"></i>', totalPages, { disabled: nextDisabled, title: 'Halaman Terakhir' });

    nav.innerHTML = html;
}

function goToTpPage(page) {
    currentTpPage = page;
    renderTpTable();

    const tableEl = document.getElementById('tpTable');
    if (tableEl) {
        const rect = tableEl.getBoundingClientRect();
        if (rect.top < 0) {
            tableEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

function changeTpPageSize(size) {
    tpPageSize = parseInt(size);
    localStorage.setItem('tp_page_size', size);
    currentTpPage = 1;
    renderTpTable();
}

function updateBulkState() {
    const checkedItems = Array.from(document.querySelectorAll('.check-item:checked'));
    const count = checkedItems.length;
    const visibleChecks = Array.from(document.querySelectorAll('.tp-row'))
        .filter(tpVisible)
        .map(tr => tr.querySelector('.check-item'))
        .filter(Boolean);
    const totalVisible = visibleChecks.length;

    const countEl = tpEl('count-checked');
    if (countEl) countEl.textContent = count;

    const bulkActions = tpEl('bulk-actions');
    if (bulkActions) {
        bulkActions.classList.toggle('hidden', count === 0);
        bulkActions.classList.toggle('flex', count > 0);
    }

    document.querySelectorAll('.tp-row').forEach(tr => tr.classList.remove('row-selected'));
    checkedItems.forEach(function(cb) {
        const tr = cb.closest('tr');
        if (tr) tr.classList.add('row-selected');
    });

    const checkedVisibleCount = visibleChecks.filter(cb => cb.checked).length;
    const checkAll = tpEl('check-all');
    if (checkAll) {
        checkAll.checked = totalVisible > 0 && checkedVisibleCount === totalVisible;
        checkAll.indeterminate = checkedVisibleCount > 0 && checkedVisibleCount < totalVisible;
    }
}

function hintKkoTp() {
    const txt = (tpVal('tujuan') || '').trim();
    const countEl = tpEl('tujuan-count');
    if (countEl) countEl.textContent = txt.length;
    const kko = ['menyebutkan','mengidentifikasi','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menghitung','menerapkan','menggunakan','melaksanakan','menganalisis','membedakan','menghubungkan','menilai','menyimpulkan','membuktikan','mengevaluasi','merancang','merumuskan','menciptakan','menyusun','membuat','mendeskripsikan','menguraikan','memecahkan'];
    const lower = txt.toLowerCase();
    const found = kko.find(k => lower.startsWith(k) || lower.includes(' ' + k + ' '));
    const hint = tpEl('tujuan-hint');
    if (!hint) return;
    if (!txt) {
        hint.textContent = 'Tips: KKO + materi jelas + dapat diamati/diukur.';
    } else if (!found) {
        hint.innerHTML = '<span class="text-amber-600">Belum terdeteksi kata kerja operasional di awal kalimat. Contoh: <em>Menganalisis ..., Menjelaskan ..., Menerapkan ...</em></span>';
    } else if (txt.length < 20) {
        hint.innerHTML = '<span class="text-amber-600">Tambahkan konten/materi yang jelas agar terukur. Contoh: <em>"... struktur teks eksplanasi melalui diskusi kelompok"</em></span>';
    } else {
        hint.innerHTML = '<span class="text-emerald-600">Bagus — TP diawali KKO (' + found + ') dan cukup spesifik.</span>';
    }
}

async function autoGenerateNextKode() {
    const mapel = tpVal('id_mapel');
    const tingkat = tpVal('tingkat');

    const faseEl = tpEl('fase');
    const faseTingkat = getFaseFromTingkat(tingkat);
    if (faseEl && faseTingkat) faseEl.value = faseTingkat;

    if (!mapel) {
        Swal.fire('Pemberitahuan', 'Pilih Mata Pelajaran terlebih dahulu.', 'info');
        return;
    }

    const res = await tpGet(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED });
    if (res && (res.status || res.success) && res.kode) {
        const kodeEl = tpEl('kode');
        if (kodeEl) kodeEl.value = res.kode;
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Kode disarankan: ' + res.kode, timer: 1500, showConfirmButton: false });
    }
}

function duplicateTp(id) {
    Swal.fire({
        title: 'Duplikat TP Ini?',
        text: 'Salinan TP baru akan dibuat secara otomatis.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Duplikat!',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#4f46e5'
    }).then(async (res) => {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Menduplikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            try {
                const r = await tpApi(ROUTES.duplicate.replace('__ID__', id), {
                    data: { id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
                });
                const resp = r.json || {};
                if (resp.status || resp.success) {
                    tpToast('success', 'Berhasil', resp.message || 'TP berhasil diduplikasi');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal menduplikasi TP', 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Gagal menduplikasi TP.', 'error');
            }
        }
    });
}

function modalAdd() {
    const form = tpEl('formTp');
    if (form) form.reset();
    document.querySelectorAll('#formTp .tp-dimensi-checkbox').forEach(function(cb) { cb.checked = false; });
    const idTujuanEl = tpEl('id_tujuan');
    if (idTujuanEl) idTujuanEl.value = '';
    const tingkatEl = tpEl('tingkat');
    if (tingkatEl) {
        tingkatEl.value = '10';
        tingkatEl.dispatchEvent(new Event('change'));
    }
    const smtEl = tpEl('id_smt');
    if (smtEl) smtEl.value = '{{ $periode['semester'] ?? '' }}';
    const faseEl = tpEl('fase');
    if (faseEl) faseEl.value = getFaseFromTingkat('10');
    const titleEl = tpEl('modalTitle');
    if (titleEl) titleEl.textContent = 'Tambah Tujuan Pembelajaran';
    const usedWarnEl = tpEl('tp-used-warning');
    if (usedWarnEl) usedWarnEl.classList.add('hidden');
    hintKkoTp();
    muatRiwayatVersi('');
    showModalById('modalTp');
}

function editTp(data) {
    const form = tpEl('formTp');
    if (form) form.reset();
    const setVal = function(id, v) {
        const el = tpEl(id);
        if (el) el.value = v;
    };
    setVal('id_tujuan', data.id || data.id_tujuan || '');
    setVal('id_mapel', data.mapel_id || data.id_mapel || '');
    setVal('tingkat', data.tingkat || '');
    setVal('id_smt', data.academic_semester_id || data.id_smt || '');
    setVal('fase', data.fase || getFaseFromTingkat(data.tingkat || '10'));
    setVal('kode', data.kode || '');
    setVal('kode_cp', data.kode_cp || '');
    setVal('elemen_cp', data.elemen_cp || '');
    setVal('level_kognitif', data.level_kognitif || '');
    setVal('materi_pokok', data.materi_pokok || '');
    setVal('tujuan', data.deskripsi || data.tujuan || '');
    setVal('tp_sikap', data.tp_sikap || '');
    setVal('tp_keterampilan', data.tp_keterampilan || '');
    setVal('kriteria_ketercapaian', data.kriteria_ketercapaian || '');

    const usedWarnEl = tpEl('tp-used-warning');
    if (usedWarnEl) {
        const isUsed = Number(data.kartu_soal_items_count || 0) > 0
            || Number(data.questions_count || 0) > 0
            || Number(data.sebaran_links_count || 0) > 0;
        usedWarnEl.classList.toggle('hidden', !isUsed);
    }

    const dimList = Array.isArray(data.dimensi_profil) ? data.dimensi_profil : [];
    document.querySelectorAll('#formTp .tp-dimensi-checkbox').forEach(function(cb) {
        cb.checked = dimList.indexOf(cb.value) !== -1;
    });

    const rubrik = (data.kktp_rubrik && typeof data.kktp_rubrik === 'object') ? data.kktp_rubrik : {};
    setVal('kktp_belum_layak', rubrik.belum_layak || rubrik.belum || '');
    setVal('kktp_layak', rubrik.layak || '');
    setVal('kktp_cakap', rubrik.cakap || '');
    setVal('kktp_mahir', rubrik.mahir || '');
    setVal('kktp_teknik_asesmen', rubrik.teknik_asesmen || rubrik.teknik || '');

    const pm = (data.pengalaman_belajar && typeof data.pengalaman_belajar === 'object') ? data.pengalaman_belajar : {};
    setVal('pm_topik', pm.topik || '');
    setVal('pm_memahami', pm.memahami || '');
    setVal('pm_mengaplikasikan', pm.mengaplikasikan || '');
    setVal('pm_merefleksikan', pm.merefleksikan || '');
    setVal('pm_kemitraan', pm.kemitraan || '');

    const titleEl = tpEl('modalTitle');
    if (titleEl) titleEl.textContent = 'Edit Tujuan Pembelajaran';
    hintKkoTp();
    muatRiwayatVersi(data.id || data.id_tujuan || '');
    showModalById('modalTp');
}

function hapus(id) {
    Swal.fire({
        title: 'Hapus Tujuan Pembelajaran?',
        text: 'Data yang dihapus tidak dapat dikembalikan!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(async (res) => {
        if (res.isConfirmed) {
            try {
                const r = await tpApi(ROUTES.destroy.replace('__ID__', id), {
                    data: { _method: 'DELETE', id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
                });
                const resp = r.json || {};
                if (resp.status || resp.success) {
                    tpToast('success', 'Terhapus', resp.message || 'TP berhasil dihapus');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                }
            } catch (err) {
                Swal.fire('Gagal', 'Gagal menghapus TP', 'error');
            }
        }
    });
}

function bulkDelete() {
    let selected = [];
    let usedItems = 0;
    document.querySelectorAll('.check-item:checked').forEach(function(cb) {
        if (cb.dataset.used) {
            usedItems++;
        } else {
            selected.push(cb.value);
        }
    });

    if (selected.length === 0) {
        if (usedItems > 0) {
            Swal.fire('Informasi', 'Semua TP yang dipilih sedang digunakan dan tidak dapat dihapus.', 'info');
        } else {
            Swal.fire('Peringatan', 'Silakan pilih data yang akan dihapus.', 'warning');
        }
        return;
    }

    let warningText = `Anda akan menghapus ${selected.length} data Tujuan Pembelajaran.`;
    if (usedItems > 0) {
        warningText += ` (${usedItems} data lainnya diabaikan karena sedang digunakan)`;
    }
    warningText += " Tindakan ini tidak dapat dikembalikan!";

    Swal.fire({
        title: 'Hapus Terpilih?',
        text: warningText,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus Semua!',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(async (res) => {
        if (res.isConfirmed) {
            try {
                const r = await tpApi(ROUTES.bulkDestroy, {
                    data: { ids: selected, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
                });
                const resp = r.json || {};
                if (resp.status || resp.success) {
                    tpToast('success', 'Terhapus', resp.message || 'Data berhasil dihapus');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal menghapus', 'error');
                }
            } catch (err) {
                Swal.fire('Gagal', 'Terjadi kesalahan sistem saat menghapus data.', 'error');
            }
        }
    });
}

function toggleStatusSwitch(el, id) {
    const btn = el;
    const tr = btn.closest('tr');
    const currentlyOn = btn.getAttribute('aria-checked') === 'true';
    const newStatus = currentlyOn ? 'nonaktif' : 'aktif';
    const willBeOn = !currentlyOn;

    btn.setAttribute('aria-checked', willBeOn ? 'true' : 'false');
    const lbl = btn.querySelector('.lbl');
    if (lbl) lbl.textContent = willBeOn ? 'Aktif' : 'Nonaktif';
    btn.setAttribute('title', willBeOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
    btn.classList.add('is-busy');
    if (tr) tr.setAttribute('data-status', newStatus);

    function rollback() {
        btn.setAttribute('aria-checked', currentlyOn ? 'true' : 'false');
        if (lbl) lbl.textContent = currentlyOn ? 'Aktif' : 'Nonaktif';
        btn.setAttribute('title', currentlyOn ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan');
        if (tr) tr.setAttribute('data-status', currentlyOn ? 'aktif' : 'nonaktif');
    }

    tpApi(ROUTES.toggle.replace('__ID__', id), {
        data: { status: newStatus, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
    }).then(function(r) {
        const resp = r.json || {};
        btn.classList.remove('is-busy');
        if (resp.status || resp.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil',
                text: resp.message || 'Status TP diperbarui',
                timer: 1200,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        } else {
            rollback();
            Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
        }
    }).catch(function() {
        btn.classList.remove('is-busy');
        rollback();
        Swal.fire('Error', 'Gagal mengubah status', 'error');
    });
}

function clearTpSelection() {
    document.querySelectorAll('.check-item').forEach(function(cb) { cb.checked = false; });
    updateBulkState();
}

function syncMoreLabel(textEl) {
    if (!textEl) return;
    const moreBtn = textEl.parentElement.querySelector('.tp-more');
    if (!moreBtn) return;
    const expanded = textEl.closest('tr').classList.contains('expanded');
    const clamped = textEl.scrollHeight > textEl.clientHeight + 2;
    if (expanded) {
        moreBtn.classList.remove('hidden');
        moreBtn.textContent = 'Ciutkan';
    } else if (clamped) {
        moreBtn.classList.remove('hidden');
        moreBtn.textContent = 'Selengkapnya';
    } else {
        moreBtn.classList.add('hidden');
    }
}

function fillContohTp() {
    const contoh = 'Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok';
    const cur = (tpVal('tujuan') || '').trim();
    if (cur) {
        Swal.fire({
            title: 'Ganti dengan contoh?',
            text: 'Isi rumusan saat ini akan diganti dengan contoh.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, ganti',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                const ta = tpEl('tujuan');
                if (ta) ta.value = contoh;
                hintKkoTp();
                if (ta) ta.focus();
            }
        });
    } else {
        const ta = tpEl('tujuan');
        if (ta) ta.value = contoh;
        hintKkoTp();
    }
}

function pickKko(word) {
    const ta = tpEl('tujuan');
    if (!ta) return;
    const cur = (ta.value || '').trim();
    const known = ['menyebutkan','mengidentifikasi','mendaftar','mengenali','memilih','menjelaskan','membandingkan','mengklasifikasikan','merangkum','menguraikan','mendeskripsikan','menafsirkan','menghitung','menerapkan','menggunakan','melaksanakan','melakukan','memecahkan','mengoperasikan','menganalisis','membedakan','mengorganisasikan','menghubungkan','mengkategorikan','menilai','mengkritisi','menyimpulkan','membuktikan','mempertahankan','mengevaluasi','mengkritik','merancang','menghasilkan','merumuskan','menciptakan','membangun','mengembangkan','menyusun','membuat'];
    if (!cur) {
        ta.value = word + ' ';
    } else {
        const parts = cur.split(/\s+/);
        if (known.includes(parts[0].toLowerCase())) {
            parts[0] = word;
            ta.value = parts.join(' ');
        } else {
            ta.value = word + ' ' + cur.charAt(0).toLowerCase() + cur.slice(1);
        }
    }
    hintKkoTp();
    ta.focus();
}

function copyTpText(btn) {
    const textEl = btn.closest('tr').querySelector('.tp-text');
    const txt = (textEl ? textEl.innerText : '').trim();
    if (!txt) return;
    function done() {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'ri ri-check-line text-emerald-600';
            setTimeout(function() { icon.className = 'ri ri-clipboard-line'; }, 1200);
        }
        Swal.fire({ icon: 'success', title: 'Disalin', text: 'Rumusan TP disalin ke clipboard.', timer: 1000, showConfirmButton: false, toast: true, position: 'top-end' });
    }
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(done, function() { fallbackCopyTp(txt); done(); });
    } else {
        fallbackCopyTp(txt);
        done();
    }
}

function fallbackCopyTp(txt) {
    const tmp = document.createElement('textarea');
    tmp.value = txt;
    tmp.style.position = 'fixed';
    tmp.style.opacity = '0';
    document.body.appendChild(tmp);
    tmp.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(tmp);
}

function bulkToggleStatus(status) {
    const statusText = status === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
    const statusLabel = status === 'aktif' ? 'Aktifkan' : 'Nonaktifkan';

    let selected = [];
    let usedItems = 0;
    document.querySelectorAll('.check-item:checked').forEach(function(cb) {
        if (status === 'nonaktif' && cb.dataset.used) {
            usedItems++;
        } else {
            selected.push(cb.value);
        }
    });

    if (selected.length === 0) {
        if (usedItems > 0) {
            Swal.fire('Informasi', 'Semua TP yang dipilih sedang digunakan dan tidak dapat dinonaktifkan.', 'info');
        } else {
            Swal.fire('Peringatan', 'Silakan pilih data yang akan diubah statusnya.', 'warning');
        }
        return;
    }

    let warningText = `Anda akan ${statusText} ${selected.length} data Tujuan Pembelajaran.`;
    if (status === 'nonaktif' && usedItems > 0) {
        warningText += ` (${usedItems} data lainnya diabaikan karena sedang digunakan)`;
    }

    Swal.fire({
        title: `${statusLabel} Terpilih?`,
        text: warningText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: status === 'aktif' ? '#22c55e' : '#64748b',
        cancelButtonColor: '#64748b',
        confirmButtonText: `Ya, ${statusLabel}!`,
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({
                title: 'Memproses...',
                text: `Sedang ${statusText} ${selected.length} TP`,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            tpApi(ROUTES.bulkToggle, {
                data: { ids: selected, status: status, id_guru: ID_GURU_SELECTED, _token: CSRF_TOKEN }
            }).then(function(r) {
                const resp = r.json || {};
                Swal.close();
                if (resp.status || resp.success) {
                    tpToast('success', 'Berhasil!', resp.message || 'Status berhasil diperbarui');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal', resp.message || 'Gagal mengubah status', 'error');
                }
            }).catch(function() {
                Swal.fire('Gagal', 'Terjadi kesalahan sistem saat mengubah status.', 'error');
            });
        }
    });
}

function openImportModal() {
    const form = tpEl('formImport');
    if (form) form.reset();
    showModalById('modalImport');
}

function openCopyModal() {
    const form = tpEl('formCopy');
    if (form) form.reset();
    showModalById('modalCopy');
}

let aiTpItems = [];
let aiTpMasterList = [];
let aiTpMeta = { cakupan_cp: '', catatan: '', cp_ref: '', terpotong: false, pecah_elemen: 0 };

function faseDariTingkatJs(t) {
    return FASE_KELAS_MAP[String(parseInt(t, 10))] || '';
}

function syncFaseDariTingkat() {
    const fase = faseDariTingkatJs(tpVal('aiTpTingkat'));
    if (fase) {
        const faseEl = tpEl('aiTpFase');
        if (faseEl) faseEl.value = fase;
    }
    syncTingkatDariFase();
}

// Sembunyikan kelas yang tidak sesuai fase terpilih; kosongkan kelas lama
// bila fasenya sudah berubah.
function syncTingkatDariFase() {
    const fase = tpVal('aiTpFase');
    const tingkatEl = tpEl('aiTpTingkat');
    if (!tingkatEl) return;
    Array.from(tingkatEl.options).forEach(function(opt) {
        if (!opt.value) return;
        const cocok = !fase || faseDariTingkatJs(opt.value) === fase;
        opt.hidden = !cocok;
        opt.disabled = !cocok;
    });
    if (tingkatEl.value && fase && faseDariTingkatJs(tingkatEl.value) !== fase) {
        tingkatEl.value = '';
    }
}
</script>
