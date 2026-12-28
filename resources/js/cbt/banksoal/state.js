import { editorConfig as cfg } from './config';
import { setEditorValue, getEditorValue, syncMainEditorHeight } from './tinymce-editor';

// ── Akses state Alpine pada root editor (bukan <body>) ──────────────────────
export function getEditorData() {
    const el = document.getElementById('soalEditorRoot');
    if (!el || !window.Alpine || typeof Alpine.$data !== 'function') return null;
    try { return Alpine.$data(el); } catch (e) { return null; }
}

// Pencatatan perubahan hanya aktif setelah editor selesai diinisialisasi.
let dirtyTrackingEnabled = false;
// Menulis nilai secara programatis ke editor (mis. saat memuat butir lain)
// juga memicu onChange, padahal itu bukan perubahan guru.
let lacakPerubahanDitahan = false;

export function aktifkanPelacakanPerubahan() {
    dirtyTrackingEnabled = true;
}

export function markDirty() {
    if (!dirtyTrackingEnabled || lacakPerubahanDitahan) return;
    const data = getEditorData();
    if (data) data.isDirty = true;
}

export function tanpaLacak(jalankan) {
    lacakPerubahanDitahan = true;
    try {
        jalankan();
    } finally {
        // onChange dari editor tidak selalu jatuh pada handler yang sama,
        // jadi penahan dilepaskan setelah jeda singkat, bukan segera.
        window.setTimeout(function () { lacakPerubahanDitahan = false; }, 80);
    }
}

// ── Data semua butir soal (preload sekali, dipakai saat pindah nomor) ───────
const CBT_QUESTIONS = cfg.preloadedQuestions || {};

// ── Perbarui cache satu butir soal tanpa menghapus field yang tak dikirim ───
// Respons simpan hanya membawa sebagian field; merge agar tipe soal,
// pasangan menjodohkan, dan audio tidak hilang saat nomor itu dibuka lagi.
export function questionCacheKey(type, no) {
    return String(type || 1) + '_' + String(no);
}

export function cacheQuestion(q) {
    if (!q || q.number === null || q.number === undefined) return;
    const data = getEditorData();

    const t = q.type || (data ? data.activeType : 1);
    const key = questionCacheKey(t, q.number);
    CBT_QUESTIONS[key] = Object.assign({}, CBT_QUESTIONS[key] || {}, q);
}

export function normalizeOptionMap(raw) {
    let src = raw;
    if (typeof src === 'string') {
        try { src = JSON.parse(src); } catch (e) { src = {}; }
    }
    if (!src || typeof src !== 'object' || Array.isArray(src)) return {};
    const keys = Object.keys(src);
    if (keys.length === 1 && keys[0].toUpperCase() === 'A' && typeof src[keys[0]] === 'string' && src[keys[0]].trim().startsWith('{')) {
        try {
            const inner = JSON.parse(src[keys[0]].trim());
            if (inner && typeof inner === 'object' && !Array.isArray(inner)) src = inner;
        } catch (e) {}
    }
    const out = {};
    Object.entries(src).forEach(([k, v]) => {
        const up = String(k).trim().toUpperCase();
        if (up) out[up] = v == null ? '' : String(v);
    });
    return out;
}

// ── Terapkan data butir soal ke seluruh field sesuai tipenya ────────────────
export function applyQuestionToState(q, syncContent) {
    const data = getEditorData();
    if (!data) return;

    const type = Number(q.type || 1);
    // Kunci pgkk berupa peta huruf → B/S, bukan daftar; jangan dibungkus jadi
    // satu elemen atau dinormalkan ke huruf seperti kunci multikunci.
    const bentukPg2 = (type === 2 && String(q.subtipe || 'pgk') === 'pgkk') ? 'pgkk' : 'pgk';
    const kunciList = Array.isArray(q.answer_key)
        ? q.answer_key
        : (bentukPg2 === 'pgkk' || !q.answer_key ? [] : [q.answer_key]);
    const normalizedOpts = normalizeOptionMap(q.options);

    data.activeType = type;
    syncMainEditorHeight(type);
    data.bentukPg2 = bentukPg2;
    data.selectedBs = bentukPg2 === 'pgkk'
        ? Object.assign(data.kosongBenarSalah(), Array.isArray(q.answer_key) ? {} : normalizeOptionMap(q.answer_key))
        : data.kosongBenarSalah();
    data.selectedKeyPG   = (type === 1) ? String(kunciList[0] || '').trim().toUpperCase() : '';
    data.selectedKeysPG2 = (type === 2 && bentukPg2 === 'pgk')
        ? kunciList.map(v => String(v).trim().toUpperCase()).filter(Boolean)
        : [];
    data.matchingPairs   = (type === 3) ? data.kePasangan(q) : [data.buatPasangan('', '')];
    if (type === 3) {
        data.initMatchingFromQuestion(q);
    } else {
        data.resetMatchingState();
    }
    data.jawabanIsian    = (type === 4) ? String(kunciList[0] || '') : '';
    data.rubrikText      = (type === 5) ? String(kunciList[0] || '') : '';
    data.optionsMap      = normalizedOpts;
    if (type === 2) {
        let maxFilled = 0;
        ['A', 'B', 'C', 'D', 'E'].forEach((L, idx) => {
            const txt = String(normalizedOpts[L] || '').replace(/<[^>]*>/g, '').trim();
            if (txt !== '') maxFilled = idx + 1;
        });
        data.pg2OptionCount = maxFilled > 0
            ? Math.max(data.pg2MinOptions(), Math.min(data.opsiCount, maxFilled))
            : data.opsiCount;
    } else {
        data.pg2OptionCount = data.opsiCount;
    }
    data.currentAudioUrl = q.audio_url || null;
    data.audioDihapus    = false;
    const kartuMetaLoad = (data.kartuItemsBySlot && data.kartuItemsBySlot[questionCacheKey(type, data.activeNo)]) || null;
    data.currentBloom    = q.bloom_level || (kartuMetaLoad && kartuMetaLoad.level_kognitif) || 'C2';
    data.currentDifficulty = Number(q.difficulty || (kartuMetaLoad && kartuMetaLoad.tingkat_kesulitan) || 2);
    data.currentWeight   = Number(q.weight || 1);
    data.currentTujuan   = Number(q.tujuan_id || (kartuMetaLoad && kartuMetaLoad.tujuan_id) || 0);
    data.currentQuestionId = Number(q.id || 0);
    data.currentParentId   = Number(q.parent_id || 0);
    data.currentStimulus   = q.stimulus || '';
    data.simulationUrl     = q.simulation_url || '';
    data.interactionType   = q.interaction_type || '';
    data.loadInteractionData(data.interactionType, q.interaction_data || null);

    // Samakan editor PG Kompleks & rubrik esai dengan data butir
    ['a','b','c','d','e'].forEach(k => {
        setEditorValue('#opsi2_' + k, normalizedOpts[k.toUpperCase()] || '');
    });
    setEditorValue('#rubrik', data.rubrikText);

    if (syncContent) {
        setEditorValue('#editor_stimulus', q.stimulus || '');
        setEditorValue('#editor_soal', q.content || '');
        ['a','b','c','d','e'].forEach(k => {
            setEditorValue('#opsi_' + k, normalizedOpts[k.toUpperCase()] || '');
        });
    }
}

// ── Kosongkan seluruh field editor untuk butir soal baru ────────────────────
export function clearEditorState() {
    const data = getEditorData();

    setEditorValue('#editor_stimulus', '');
    setEditorValue('#editor_soal', '');
    ['a','b','c','d','e'].forEach(k => setEditorValue('#opsi_' + k, ''));

    if (data) {
        data.selectedKeyPG   = '';
        data.selectedKeysPG2 = [];
        data.bentukPg2       = 'pgk';
        data.selectedBs      = data.kosongBenarSalah();
        data.matchingPairs   = [data.buatPasangan('', '')];
        data.resetMatchingState();
        data.jawabanIsian    = '';
        data.rubrikText      = '';
        data.optionsMap      = {};
        data.pg2OptionCount  = data.opsiCount;
        ['a','b','c','d','e'].forEach(k => setEditorValue('#opsi2_' + k, ''));
        setEditorValue('#rubrik', '');
        const kartuMetaEmpty = (data.kartuItemsBySlot && data.kartuItemsBySlot[questionCacheKey(data.activeType, data.activeNo)]) || null;
        data.currentAudioUrl = null;
        data.audioDihapus    = false;
        data.currentBloom    = (kartuMetaEmpty && kartuMetaEmpty.level_kognitif) ? kartuMetaEmpty.level_kognitif : 'C2';
        data.currentDifficulty = (kartuMetaEmpty && kartuMetaEmpty.tingkat_kesulitan) ? Number(kartuMetaEmpty.tingkat_kesulitan) : 2;
        data.currentTujuan   = (kartuMetaEmpty && kartuMetaEmpty.tujuan_id) ? Number(kartuMetaEmpty.tujuan_id) : 0;
        data.currentQuestionId = 0;
        data.currentParentId   = 0;
        data.currentStimulus   = '';
        data.simulationUrl     = '';
        data.interactionType   = '';
        data.loadInteractionData('', null);
        // Metadata ikut dinormalisasi: tanpa ini butir kosong mewarisi Bloom,
        // kesulitan, dan bobot dari butir yang barusan dibuka.
        data.currentBloom    = 'C2';
        data.currentDifficulty = 2;
        data.currentWeight   = 1;
    }
}

// ── Tampilkan Butir Soal Nomor Tertentu di Editor (instan, tanpa request) ───
export function loadQuestionData(no) {
    const data = getEditorData();
    const activeType = data ? Number(data.activeType || 1) : 1;
    const q = CBT_QUESTIONS[questionCacheKey(activeType, no)] || null;

    tanpaLacak(function () {
        if (q) {
            applyQuestionToState(q, true);
        } else {
            clearEditorState();
        }
    });

    // Reset input file agar berkas lama tidak terbawa ke nomor berikutnya.
    const audioInput = document.getElementById('input_audio_file');
    if (audioInput) audioInput.value = '';

    if (data) {
        data.isDirty = false;
        if (!data.matchingEditContent && Number(data.activeType) === 3 && data.matchingDisplayMode === 'line') {
            window.setTimeout(drawMatchingLines, 60);
        }
    }
}

// ── Pemeriksaan lokal sebelum request simpan ────────────────────────────────
// Aturan ini menyalin pemeriksaan server supaya guru mendapat pesan di layar,
// bukan butir yang sudah pasti ditolak dikirim bolak-balik.
export function validasiSebelumSimpan(teksSoal) {
    const data = getEditorData();
    if (!data) return null;

    if ((teksSoal || '').replace(/<[^>]*>/g, '').trim() === '') {
        return 'Teks soal wajib diisi sebelum menyimpan.';
    }

    if (data.interactionType === 'hotspot') {
        if (!String(data.hsImageUrl || '').trim()) {
            return 'URL atau gambar Hotspot wajib diisi pada bagian Butir Interaktif AKM.';
        }
        if (!Array.isArray(data.hsRegions) || data.hsRegions.length === 0) {
            return 'Tambahkan minimal satu area klik pada gambar Hotspot.';
        }
        if (!String(data.hsCorrectRegion || '').trim()) {
            return 'Pilih salah satu area Hotspot sebagai kunci jawaban benar.';
        }
        return null;
    }

    if (data.interactionType === 'numberline') {
        if (Number(data.nlMax) <= Number(data.nlMin)) {
            return 'Nilai Maksimum pada Garis Bilangan harus lebih besar dari Nilai Minimum.';
        }
        if (data.nlCorrectValue === '' || data.nlCorrectValue === null || Number.isNaN(Number(data.nlCorrectValue))) {
            return 'Nilai Kunci Benar pada Garis Bilangan wajib diisi.';
        }
        return null;
    }

    const tipe = Number(data.activeType);
    const batas = Number(data.opsiCount) || 5;

    if (tipe === 1) {
        if (!data.selectedKeyPG) {
            return 'Klik lingkaran huruf untuk menentukan kunci jawaban pilihan ganda.';
        }
        const huruf = 'ABCDE'.indexOf(String(data.selectedKeyPG).toUpperCase());
        if (huruf < 0 || huruf >= batas) {
            return 'Kunci jawaban harus berada dalam rentang A-' + 'ABCDE'[batas - 1] + '; bank soal ini punya ' + batas + ' opsi.';
        }
    } else if (tipe === 2) {
        if (data.bentukPg2 === 'pgkk') {
            // Aturan yang sama dengan server: setiap pernyataan terisi harus punya
            // status, dan dua baris adalah minimum butir Benar/Salah yang bermakna.
            if (data.jumlahPernyataanTerisi() < 2) {
                return 'Soal Benar/Salah minimal memiliki 2 pernyataan yang terisi.';
            }
            const kurang = data.pernyataanTanpaStatus();
            if (kurang.length) {
                return 'Tandai Benar atau Salah pada pernyataan ' + kurang.join(', ') + '.';
            }
        } else if (!data.selectedKeysPG2.length) {
            return 'Centang setidaknya satu kunci jawaban untuk PG Kompleks.';
        }
    } else if (tipe === 3) {
        const payload = data.buildMatchingMatrixPayload();
        if (payload.left.length === 0 || payload.pool.length === 0) {
            return 'Isi setidaknya satu pernyataan (kiri) dan satu pilihan jawaban (kanan).';
        }
        const tanpaKunci = payload.keys.findIndex(k => !Array.isArray(k) || k.length === 0);
        if (tanpaKunci !== -1) {
            return 'Pernyataan ke-' + (tanpaKunci + 1) + ' belum memiliki kunci jawaban.';
        }
    } else if (tipe === 4) {
        if (!(data.jawabanIsian || '').trim()) {
            return 'Kunci jawaban isian singkat wajib diisi.';
        }
    }

    return null;
}

// ── Simpan Butir Soal via AJAX ──────────────────────────────────────────────
export function saveCurrentSoal(advanceToNext = false) {
    const data = getEditorData();

    if (data && data.isLocked) {
        cbtToast('warning', 'Bank soal sedang dipakai ujian aktif, penyimpanan dinonaktifkan.');
        return;
    }

    const form = document.getElementById('formEditorSoal');
    const teksSoal = getEditorValue('#editor_soal');

    const pesanInvalid = validasiSebelumSimpan(teksSoal);
    if (pesanInvalid) {
        cbtToast('warning', pesanInvalid);
        return;
    }

    // Pastikan semua editor menulis konten terbarunya ke textarea asal
    // sebelum form dibaca (opsi PG Kompleks, pasangan, rubrik ikut terbawa).
    if (window.tinymce) {
        try { tinymce.triggerSave(); } catch (e) {}
    }
    const formData = new FormData(form);

    if (data && Number(data.activeType) === 3) {
        formData.set('matching_match_type', data.matchingMatchType);
        formData.set('matching_display_mode', data.matchingDisplayMode);
        formData.set('matching_matrix', JSON.stringify(data.buildMatchingMatrixPayload()));
    }

    // Sync editor content to FormData
    formData.set('stimulus', Number(data?.currentParentId || 0) > 0 ? '' : getEditorValue('#editor_stimulus'));
    formData.set('soal', teksSoal);
    const batasOpsi = data ? (Number(data.opsiCount) || 5) : 5;
    ['a','b','c','d','e'].forEach((k, i) => {
        // Baris di luar jumlah opsi bank tetap ada di dalam form meski tak terlihat;
        // mengirimnya menghidupkan opsi yang tidak pernah ditawarkan ke siswa.
        if (i < batasOpsi) {
            formData.set('opsi_' + k, getEditorValue('#opsi_' + k));
            if (data && Number(data.activeType) === 2) {
                formData.set('options[' + k.toUpperCase() + ']', getEditorValue('#opsi2_' + k));
            }
        }
    });

    if (data) data.isSaving = true;

    const simpanEndpoint = cfg.urls?.saveSoal || '';
    const kirimSimpan = (body) => fetch(simpanEndpoint, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': cfg.csrfToken || '',
            'Accept': 'application/json'
        },
        body: body
    }).then(r => r.json().then(res => ({ ok: r.ok, res })));

    // Semua efek penyimpanan (cache nomor, daftar lengkap, maju ke butir
    // berikutnya) lewat satu jalur supaya percobaan ulang setelah peringatan
    // duplikasi tidak punya salinan logika yang bisa berbeda.
    const pakaiHasilSimpan = (res) => {
        cbtToast('success', res.message);
        cacheQuestion(res.question);

        if (data && res.question) {
            data.currentQuestionId = Number(res.question.id || data.currentQuestionId || 0);
            const qParentId = Number(res.question.parent_id || 0);
            const qStimulus = String(res.question.stimulus || '');
            const plainStimulus = qStimulus.replace(/<[^>]*>/g, '').trim();
            const groups = Array.isArray(data.stimulusGroups) ? [...data.stimulusGroups] : [];
            const gIdx = groups.findIndex(g => Number(g.id) === data.currentQuestionId);
            if (data.currentQuestionId > 0 && qParentId === 0 && plainStimulus !== '') {
                const entry = {
                    id: data.currentQuestionId,
                    number: Number(res.question.number || data.activeNo),
                    preview: plainStimulus.length > 90 ? plainStimulus.slice(0, 87) + '...' : plainStimulus,
                    stimulus: qStimulus
                };
                if (gIdx >= 0) groups[gIdx] = entry; else groups.push(entry);
            } else if (gIdx >= 0) {
                groups.splice(gIdx, 1);
            }
            data.stimulusGroups = groups;

            // URL audio pada respons adalah satu-satunya jejak berkas yang barusan
            // diunggah. Tanpa disalin ke state, preview tetap menunjuk berkas lama
            // dan flag "hapus audio" masih aktif sehingga simpan berikutnya
            // menghapus berkas baru itu.
            data.currentAudioUrl = res.question.audio_url || null;
            data.audioDihapus = false;
            const inputAudio = document.getElementById('input_audio_file');
            if (inputAudio) inputAudio.value = '';
        }

        if (data && res.completed_by_type) {
            data.completedByType = res.completed_by_type;
            data.incompleteByType = res.incomplete_by_type || { 1: [], 2: [], 3: [], 4: [], 5: [] };
            const savedType = Number(res.question?.type || data.activeType);
            const savedNo = Number(res.question?.number || data.activeNo);
            const list = Array.isArray(data.gridNumbersByType[savedType])
                ? data.gridNumbersByType[savedType].slice()
                : [];
            if (!list.includes(savedNo)) {
                list.push(savedNo);
                list.sort((a, b) => a - b);
                data.gridNumbersByType[savedType] = list;
                data.totalGridByType[savedType] = list.length;
            }
        }
        if (data) data.isDirty = false;

        if (advanceToNext) {
            const nextNo = data.nextNumber;
            if (nextNo !== null) {
                data.selectNumber(nextNo);
            } else {
                cbtToast('info', 'Anda telah mencapai butir soal terakhir.');
            }
        }
    };

    const tampilkanKegagalan = (res) => {
        const pesan = res.message
            || (res.errors ? Object.values(res.errors).flat().join(' ') : '');
        cbtToast('error', pesan || 'Periksa kembali kelengkapan soal.');
    };

    kirimSimpan(formData)
    .then(({ ok, res }) => {
        if (data) data.isSaving = false;

        if (res.status === 'warning') {
            cbtConfirm(res.message, {
                title: 'Peringatan Duplikasi',
                icon: 'warning',
                okText: 'Tetap Simpan'
            }).then(jadi => {
                if (!jadi) return;

                formData.set('confirm_duplikat', '1');
                if (data) data.isSaving = true;

                kirimSimpan(formData)
                    .then(({ ok: okUlang, res: resUlang }) => {
                        if (data) data.isSaving = false;

                        // Dulu percobaan ulang selalu toast sukses tanpa memeriksa
                        // jawaban server, jadi kegagalan tersimpan terlihat berhasil.
                        if (!okUlang || resUlang.status !== true) {
                            tampilkanKegagalan(resUlang);
                            return;
                        }

                        pakaiHasilSimpan(resUlang);
                    })
                    .catch(() => {
                        if (data) data.isSaving = false;
                        cbtToast('error', 'Gagal berkomunikasi dengan server.');
                    });
            });
            return;
        }

        if (!ok || res.status !== true) {
            tampilkanKegagalan(res);
            return;
        }

        pakaiHasilSimpan(res);
    })
    .catch(() => {
        if (data) data.isSaving = false;
        cbtToast('error', 'Gagal berkomunikasi dengan server.');
    });
}

// ── Kosongkan Isian Editor (bukan menghapus butir dari bank soal) ───────────
export function kosongkanForm() {
    const data = getEditorData();
    const no = data ? data.activeNo : 1;

    cbtConfirm(`Kosongkan isian editor untuk soal nomor ${no}?`, {
        title: 'Kosongkan Isian',
        okText: 'Ya, Kosongkan'
    }).then(ok => {
        if (!ok) return;
        clearEditorState();
        markDirty();
        cbtToast('info', `Isian editor untuk soal nomor ${no} telah dikosongkan.`);
    });
}

// ── Gambar garis kurva Bezier preview Menjodohkan (1-to-1 & 1-to-many) ──────
export function drawMatchingLines() {
    const svg = document.getElementById('matching-preview-svg');
    const wrap = document.getElementById('matching-preview-wrap');
    if (!svg || !wrap) return;
    svg.innerHTML = '';

    const data = getEditorData();
    if (!data || data.matchingDisplayMode !== 'line') return;

    const wrapRect = wrap.getBoundingClientRect();
    if (wrapRect.width === 0 || wrapRect.height === 0) return;

    document.querySelectorAll('#matching-left-col .matching-left-item').forEach(function(leftEl) {
        const leftIdx = Number(leftEl.getAttribute('data-left-idx'));
        const keys = Array.isArray(data.matchingKeysMap[leftIdx]) ? data.matchingKeysMap[leftIdx] : [];
        const lDot = leftEl.querySelector('.matching-dot-l');
        if (!lDot || keys.length === 0) return;

        const lRect = lDot.getBoundingClientRect();
        const x1 = lRect.left + lRect.width / 2 - wrapRect.left;
        const y1 = lRect.top + lRect.height / 2 - wrapRect.top;
        const strokeColor = leftEl.getAttribute('data-color') || '#7c3aed';

        keys.forEach(function(plainText) {
            const rightEl = Array.from(document.querySelectorAll('#matching-right-col .matching-right-item'))
                .find(el => el.getAttribute('data-plain') === plainText);
            if (!rightEl) return;

            const rDot = rightEl.querySelector('.matching-dot-r');
            if (!rDot) return;

            const rRect = rDot.getBoundingClientRect();
            const x2 = rRect.left + rRect.width / 2 - wrapRect.left;
            const y2 = rRect.top + rRect.height / 2 - wrapRect.top;
            const cx = (x1 + x2) / 2;

            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', `M ${x1} ${y1} C ${cx} ${y1}, ${cx} ${y2}, ${x2} ${y2}`);
            path.setAttribute('stroke', strokeColor);
            path.setAttribute('stroke-width', '2.5');
            path.setAttribute('fill', 'none');
            path.setAttribute('stroke-linecap', 'round');
            svg.appendChild(path);
        });
    });
}
