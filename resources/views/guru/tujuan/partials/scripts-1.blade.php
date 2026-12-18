<script>
// State Management untuk Pagination dan Search
let currentTpPage = 1;
let tpPageSize = parseInt(localStorage.getItem('tp_page_size')) || 15;
let filteredTpRows = [];
let tpSortKey = '';
let tpSortDir = 1;

const ROUTES = {
    store: '{{ route('cbt.guru.tujuan.store') }}',
    update: '{{ url('/cbt/learning-objectives') }}/__ID__',
    destroy: '{{ url('/cbt/learning-objectives') }}/__ID__',
    bulkDestroy: '{{ route('cbt.guru.tujuan.bulk_destroy') }}',
    toggle: '{{ url('/cbt/learning-objectives') }}/__ID__/toggle',
    bulkToggle: '{{ route('cbt.guru.tujuan.bulk_toggle') }}',
    duplicate: '{{ url('/cbt/learning-objectives') }}/__ID__/duplicate',
    copyFrom: '{{ route('cbt.guru.tujuan.copy_from') }}',
    import: '{{ route('cbt.guru.tujuan.import') }}',
    batch: '{{ route('cbt.guru.tujuan.batch') }}',
    kktp: '{{ route('cbt.guru.tujuan.kktp') }}',
    generateTp: '{{ route('cbt.guru.tujuan.generate_tp') }}',
    regenerateTp: '{{ route('cbt.guru.tujuan.regenerate_tp') }}',
    alut: '{{ route('cbt.guru.tujuan.alut') }}',
    alutApply: '{{ route('cbt.guru.tujuan.alut_apply') }}',
    atpRiwayat: '{{ route('cbt.guru.tujuan.atp_riwayat') }}',
    atpTerapkanVersi: '{{ route('cbt.guru.tujuan.atp_terapkan_versi', ['versi' => '__ID__']) }}',
    approve: '{{ url('cbt/learning-objectives') }}/',
    reject: '{{ url('cbt/learning-objectives') }}/',
    versi: '{{ url('cbt/learning-objectives') }}/__ID__/versi',
    versiPulihkan: '{{ url('cbt/learning-objectives') }}/__ID__/versi/__V__/pulihkan',
    cpOpsi: '{{ route('cbt.guru.tujuan.cp_opsi') }}',
    nextKode: '{{ route('cbt.guru.tujuan.next_kode') }}',
    studioKktp: '{{ route('cbt.guru.kurikulum.studio.generate_kktp') }}',
    studioPengalaman: '{{ route('cbt.guru.kurikulum.studio.generate_pengalaman') }}',
    studioExportExcel: '{{ route('cbt.guru.kurikulum.studio.export_excel') }}',
    sebaranIndex: '{{ route('cbt.guru.sebaran.index') }}',
};
const CSRF_TOKEN = '{{ csrf_token() }}';
// Satu sumber peta kelas => fase dari CapaianPembelajaran::petaFaseKelas().
const FASE_KELAS_MAP = @json($faseKelasMap ?? []);
const ID_GURU_SELECTED = '{{ $idGuruSelected ?: '' }}';

/* ---------- Vanilla JS helpers (pengganti jQuery) ---------- */
function tpEl(id) {
    return document.getElementById(id);
}
function tpVal(id) {
    const el = tpEl(id);
    return el ? el.value : '';
}
function tpVisible(el) {
    return !!el && el.style.display !== 'none';
}

// Pengganti $.ajax — data: object (form-urlencoded), json: true (JSON body),
// atau formData: FormData (multipart, mis. upload file).
async function tpApi(url, options = {}) {
    const { data, formData, json, method = 'POST', headers = {} } = options;
    const h = Object.assign(
        { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
        headers
    );
    let body;
    if (formData) {
        body = formData;
    } else if (json) {
        h['Content-Type'] = 'application/json';
        body = JSON.stringify(data || {});
    } else {
        const params = new URLSearchParams();
        Object.entries(data || {}).forEach(([k, v]) => {
            if (Array.isArray(v)) {
                v.forEach(item => params.append(k + '[]', item));
            } else if (v !== null && v !== undefined) {
                params.append(k, v);
            }
        });
        h['Content-Type'] = 'application/x-www-form-urlencoded; charset=UTF-8';
        body = params.toString();
    }
    const res = await fetch(url, { method, headers: h, body, credentials: 'same-origin' });
    let jsonRes = null;
    try { jsonRes = await res.json(); } catch (e) { /* respons non-JSON */ }
    return { ok: res.ok, status: res.status, json: jsonRes };
}

// Pengganti $.get — GET dengan query string, return JSON (null bila gagal).
async function tpGet(url, params = {}) {
    const qs = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
        if (v !== null && v !== undefined && v !== '') qs.append(k, v);
    });
    const query = qs.toString();
    try {
        const res = await fetch(url + (query ? '?' + query : ''), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        return await res.json();
    } catch (e) {
        return null;
    }
}

function toggleTpSort(key) {
    if (tpSortKey !== key) {
        tpSortKey = key;
        tpSortDir = 1;
    } else if (tpSortDir === 1) {
        tpSortDir = -1;
    } else {
        tpSortKey = '';
        tpSortDir = 1;
    }
    updateSortIndicators();
    renderTpTable();
}

function updateSortIndicators() {
    const map = { nama: 'sort-ind-nama', kode: 'sort-ind-kode' };
    Object.keys(map).forEach(function(k) {
        const el = document.getElementById(map[k]);
        if (el) el.textContent = (tpSortKey === k) ? (tpSortDir === 1 ? ' ▲' : ' ▼') : '';

        const th = document.querySelector('th[data-sort-key="' + k + '"]');
        if (th) {
            th.setAttribute('aria-sort', tpSortKey === k
                ? (tpSortDir === 1 ? 'ascending' : 'descending')
                : 'none');
        }
    });
}

function showModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.Alpine && Alpine.store('modals')) {
        Alpine.store('modals').show('#' + id);
    }
    setTimeout(function() {
        if (id !== 'modalTp') return;
        const mapel = document.getElementById('id_mapel');
        const tujuan = document.getElementById('tujuan');
        const target = (mapel && !mapel.value) ? mapel : tujuan;
        if (target) target.focus();
    }, 60);
}

function hideModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.Alpine && Alpine.store('modals')) {
        Alpine.store('modals').hide();
    }
}

function getFaseFromTingkat(tingkat) {
    const t = parseInt(tingkat);
    if (t === 1 || t === 2) return 'A';
    if (t === 3 || t === 4) return 'B';
    if (t === 5 || t === 6) return 'C';
    if (t === 7 || t === 8 || t === 9) return 'D';
    if (t === 10) return 'E';
    if (t === 11 || t === 12) return 'F';
    return '';
}

function tpInit() {
    const perPage = tpEl('tp-per-page');
    if (perPage) perPage.value = tpPageSize.toString();
    renderTpTable();

    @if (!empty($peringatanGuru))
    tpToast('warning', 'Parameter diabaikan', @json($peringatanGuru), 5000);
    @endif

    const tingkatEl = tpEl('tingkat');
    if (tingkatEl) {
        tingkatEl.addEventListener('change', function() {
            const fase = getFaseFromTingkat(this.value);
            if (fase) {
                const faseEl = tpEl('fase');
                if (faseEl) faseEl.value = fase;
            }
        });
    }

    const mapelEl = tpEl('id_mapel');
    if (mapelEl) {
        mapelEl.addEventListener('change', async function() {
            const kodeEl = tpEl('kode');
            if (!kodeEl || kodeEl.value) return;
            const mapel = this.value;
            const tingkat = tpVal('tingkat');
            if (!mapel) return;
            const res = await tpGet(ROUTES.nextKode, { mapel_id: mapel, tingkat: tingkat, id_guru: ID_GURU_SELECTED });
            if (res && (res.status || res.success) && res.kode && !kodeEl.value) {
                kodeEl.value = res.kode;
            }
        });
    }

    const tujuanEl = tpEl('tujuan');
    if (tujuanEl) {
        tujuanEl.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                const form = tpEl('formTp');
                if (form) form.requestSubmit();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        const tag = (e.target.tagName || '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            const el = tpEl('live-search-tp');
            if (el) el.focus();
        } else if (e.key === 'Escape' && document.activeElement && document.activeElement.id === 'live-search-tp') {
            clearLiveSearch();
            document.activeElement.blur();
        }
    });

    // Submit form Tambah / Edit TP
    const formTp = tpEl('formTp');
    if (formTp) {
        formTp.addEventListener('submit', async function(e) {
            e.preventDefault();
            const tujuanTxt = (tpVal('tujuan') || '').trim();
            if (tujuanTxt.length < 10) {
                Swal.fire('Belum lengkap', 'Tulis rumusan TP minimal 10 karakter: diawali kata kerja operasional + materi yang jelas.', 'warning');
                return;
            }

            const idTujuan = tpVal('id_tujuan');
            let targetUrl = ROUTES.store;

            if (idTujuan) {
                targetUrl = ROUTES.update.replace('__ID__', idTujuan);
            }

            const formData = new FormData(this);
            if (idTujuan) {
                formData.append('_method', 'PUT');
            }

            Swal.fire({ title: 'Menyimpan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const res = await tpApi(targetUrl, { formData: formData });
                const data = res.json || {};
                if (data.status || data.success) {
                    tpClearDirty();
                    const peringatan = Array.isArray(data.peringatan) ? data.peringatan : [];
                    if (peringatan.length) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Tersimpan dengan catatan',
                            html: '<ul style="text-align:left">' + peringatan.map(w => '<li>' + escapeAiHtml(w) + '</li>').join('') + '</ul>',
                            confirmButtonText: 'Tinjau',
                        }).then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message || 'Data berhasil disimpan', timer: 1400, showConfirmButton: false })
                            .then(() => location.reload());
                    }
                } else if (res.ok) {
                    Swal.fire('Gagal', data.message || 'Terjadi kesalahan', 'error');
                } else {
                    let msg = data.message || 'Gagal menyimpan data';
                    if (data.errors) {
                        msg = Object.values(data.errors).flat().join('<br>');
                    }
                    Swal.fire('Error', msg, 'error');
                }
            } catch (err) {
                Swal.fire('Error', 'Gagal menghubungi server', 'error');
            }
        });
    }

    // Check All Checkbox Handler
    const checkAll = tpEl('check-all');
    if (checkAll) {
        checkAll.addEventListener('change', function() {
            const isChecked = this.checked;
            document.querySelectorAll('.tp-row').forEach(function(tr) {
                if (!tpVisible(tr)) return;
                const cb = tr.querySelector('.check-item');
                if (cb) cb.checked = isChecked;
            });
            updateBulkState();
        });
    }

    document.addEventListener('change', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('check-item')) {
            updateBulkState();
        }
    });

    // Handler Form Import CSV
    const formImport = tpEl('formImport');
    if (formImport) {
        formImport.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = tpEl('btn-submit-import');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Mengimpor...';

            const formData = new FormData(this);
            if (ID_GURU_SELECTED) formData.append('id_guru', ID_GURU_SELECTED);

            try {
                const res = await tpApi(ROUTES.import, { formData: formData });
                const data = res.json || {};
                btn.disabled = false;
                btn.innerHTML = origText;
                if (data.status || data.success) {
                    tpToast('success', 'Import Berhasil', data.message || 'Data berhasil diimpor');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Import', data.message || 'Import gagal dilakukan', 'error');
                }
            } catch (err) {
                btn.disabled = false;
                btn.innerHTML = origText;
                Swal.fire('Error', 'Gagal menghubungi server saat import.', 'error');
            }
        });
    }

    // Handler Form Salin TP
    const formCopy = tpEl('formCopy');
    if (formCopy) {
        formCopy.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = tpEl('btn-submit-copy');
            const origText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span>Menyalin...';

            try {
                const res = await tpApi(ROUTES.copyFrom, {
                    data: {
                        mapel_id: tpVal('copy-id-mapel'),
                        semester_asal: tpVal('copy-id-smt-source'),
                        id_guru: ID_GURU_SELECTED,
                        _token: CSRF_TOKEN
                    }
                });
                const data = res.json || {};
                btn.disabled = false;
                btn.innerHTML = origText;
                if (data.status || data.success) {
                    tpToast('success', 'Berhasil Menyalin', data.message || 'TP berhasil disalin');
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Gagal Menyalin', data.message || 'Gagal menyalin TP', 'error');
                }
            } catch (err) {
                btn.disabled = false;
                btn.innerHTML = origText;
                Swal.fire('Error', 'Gagal menghubungi server.', 'error');
            }
        });
    }

}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', tpInit);
} else {
    tpInit();
}

let tpSearchTimer = null;
function onLiveSearchInput() {
    clearTimeout(tpSearchTimer);
    tpSearchTimer = setTimeout(function() {
        const q = (tpVal('live-search-tp') || '').trim();
        const clearBtn = tpEl('btn-clear-search');
        if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
        currentTpPage = 1;
        renderTpTable();
    }, 180);
}

function clearLiveSearch() {
    const searchEl = tpEl('live-search-tp');
    if (searchEl) searchEl.value = '';
    const clearBtn = tpEl('btn-clear-search');
    if (clearBtn) clearBtn.classList.add('hidden');
    currentTpPage = 1;
    renderTpTable();
}

function renderTpTable() {
    const q = (tpVal('live-search-tp') || '').toLowerCase().trim();
    const allRows = Array.from(document.querySelectorAll('.tp-row'));

    if (allRows.length === 0) {
        const pag = tpEl('tp-pagination-container');
        if (pag) pag.style.display = 'none';
        return;
    }

    filteredTpRows = [];
    allRows.forEach(function(row) {
        const searchText = row.getAttribute('data-search') || '';
        if (q === '' || searchText.indexOf(q) !== -1) {
            filteredTpRows.push(row);
        }
    });

    if (tpSortKey) {
        const attr = tpSortKey === 'nama' ? 'nama' : 'kode';
        filteredTpRows.sort(function(a, b) {
            const va = (a.dataset[attr] || '').toString();
            const vb = (b.dataset[attr] || '').toString();
            return va.localeCompare(vb, 'id', { numeric: true, sensitivity: 'base' }) * tpSortDir;
        });
    }

    const totalMatches = filteredTpRows.length;
    const countBadge = tpEl('tp-count-badge');
    if (countBadge) countBadge.textContent = totalMatches;

    const emptySearch = tpEl('tp-empty-search');
    const pagContainer = tpEl('tp-pagination-container');
    const pagNav = tpEl('tp-pagination-nav');

    if (totalMatches === 0) {
        allRows.forEach(function(r) { r.style.display = 'none'; });
        syncTpGroupRows();
        if (emptySearch) emptySearch.style.display = '';
        const pf = tpEl('pagination-from'); if (pf) pf.textContent = '0';
        const pt = tpEl('pagination-to'); if (pt) pt.textContent = '0';
        const ptt = tpEl('pagination-total'); if (ptt) ptt.textContent = '0';
        if (pagNav) pagNav.innerHTML = '';
        if (pagContainer) pagContainer.style.display = 'none';
        updateBulkState();
        return;
    } else {
        if (emptySearch) emptySearch.style.display = 'none';
        if (pagContainer) pagContainer.style.display = '';
    }

    let effectivePageSize = tpPageSize;
    if (effectivePageSize === -1) {
        effectivePageSize = totalMatches;
    }

    // Paginasi per grup: baris dikelompokkan menurut data-tpgroup (kelas/fase)
    // dan halaman diisi utuh per grup — satu kelas tidak pernah terpotong
    // di antara dua halaman.
    const tpGroups = [];
    filteredTpRows.forEach(function(row) {
        const key = row.getAttribute('data-tpgroup') || '';
        const last = tpGroups[tpGroups.length - 1];
        if (last && last.key === key) {
            last.rows.push(row);
        } else {
            tpGroups.push({ key: key, rows: [row] });
        }
    });

    const tpPages = [];
    let curPageRows = [];
    let curPageCount = 0;
    tpGroups.forEach(function(g) {
        if (curPageCount > 0 && curPageCount + g.rows.length > effectivePageSize) {
            tpPages.push(curPageRows);
            curPageRows = [];
            curPageCount = 0;
        }
        curPageRows = curPageRows.concat(g.rows);
        curPageCount += g.rows.length;
    });
    if (curPageRows.length) tpPages.push(curPageRows);

    const totalPages = tpPages.length || 1;
    if (currentTpPage > totalPages) currentTpPage = totalPages;
    if (currentTpPage < 1) currentTpPage = 1;

    let startIndex = 0;
    for (let p = 0; p < currentTpPage - 1; p++) {
        startIndex += tpPages[p] ? tpPages[p].length : 0;
    }
    const pageRows = tpPages[currentTpPage - 1] || [];
    const endIndex = startIndex + pageRows.length;

    allRows.forEach(function(r) { r.style.display = 'none'; });

    pageRows.forEach(function(row, i) {
        row.style.display = '';
        const numEl = row.querySelector('.tp-num');
        if (numEl) numEl.textContent = startIndex + i + 1;
        syncMoreLabel(row.querySelector('.tp-text'));
    });
    syncTpGroupRows();

    const pf = tpEl('pagination-from'); if (pf) pf.textContent = pageRows.length ? startIndex + 1 : 0;
    const pt = tpEl('pagination-to'); if (pt) pt.textContent = endIndex;
    const ptt = tpEl('pagination-total'); if (ptt) ptt.textContent = totalMatches;

    buildPaginationNav(totalPages, currentTpPage);
    updateBulkState();
}

</script>
