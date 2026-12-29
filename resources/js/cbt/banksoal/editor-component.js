import { getCachedQuestion, loadQuestionData, drawMatchingLines } from './state';
import { syncMainEditorHeight, setEditorValue } from './tinymce-editor';
import { unggahGambarHotspot } from './hotspot';

/**
 * Komponen Alpine editor butir soal (root #soalEditorRoot).
 *
 * State awal dari server dibaca dari atribut x-data lewat @js($editorState)
 * di soal.blade.php, jadi view tidak lagi memuat objek komponen 700 baris.
 */
export function buatKomponenEditorSoal(config = {}) {
    return {
        // ── State awal dari server (Blade: @js($editorState)) ──
        ...config,

        // ── State lokal (default) ──
        audioDihapus: false,
        isSaving: false,
        isDirty: false,
        matchingEditContent: false,
        activeEditMatchLeft: null,
        matchingColors: ['#3b82f6','#ef4444','#10b981','#f59e0b','#8b5cf6','#ec4899','#0891b2','#65a30d'],
        matchingBgColors: ['#eff6ff','#fef2f2','#ecfdf5','#fffbeb','#f5f3ff','#fdf2f8','#ecfeff','#f7fee7'],

        matchingLeftTheme(i) {
        return {
            stroke: this.matchingColors[i % this.matchingColors.length],
            bg: this.matchingBgColors[i % this.matchingBgColors.length],
        };
    },
    matchingRightTheme(plain) {
        const lefts = this.matchingPreviewLefts;
        for (let i = 0; i < lefts.length; i++) {
            if (this.isMatchingKeyChecked(lefts[i].idx, plain)) {
                return this.matchingLeftTheme(i);
            }
        }
        return null;
    },
    clickEditMatchLeft(idx) {
        this.activeEditMatchLeft = (this.activeEditMatchLeft === idx) ? null : idx;
    },
    clickEditMatchRight(plain) {
        if (this.activeEditMatchLeft === null) return;
        this.toggleMatchingKey(this.activeEditMatchLeft, plain);
        if (this.matchingMatchType === 'one_to_one') {
            this.activeEditMatchLeft = null;
        }
    },
    stripHtmlText(html) {
        return String(html || '').replace(/<[^>]*>/g, '').replace(/\s+/g, ' ').trim();
    },
    get matchingPreviewLefts() {
        return this.matchingLeftItems
            .map((item, idx) => ({ id: item.id, idx, text: item.text, plain: this.stripHtmlText(item.text) }))
            .filter(item => item.plain !== '');
    },
    get matchingPreviewPool() {
        const pool = this.matchingPoolItems
            .map((item, idx) => ({ id: item.id, origIdx: idx, text: item.text, plain: this.stripHtmlText(item.text) }))
            .filter(item => item.plain !== '');
        if (pool.length > 1) {
            for (let i = pool.length - 1; i > 0; i--) {
                const j = (i * 3 + 1) % (i + 1);
                [pool[i], pool[j]] = [pool[j], pool[i]];
            }
        }
        return pool;
    },
    setMatchingMatchType(type) {
        if (this.matchingMatchType === type) return;
        this.matchingMatchType = type;
        if (type === 'one_to_one') {
            const next = {};
            Object.keys(this.matchingKeysMap).forEach(k => {
                const arr = Array.isArray(this.matchingKeysMap[k]) ? this.matchingKeysMap[k] : [];
                next[k] = arr.length ? [arr[0]] : [];
            });
            this.matchingKeysMap = next;
        }
        this.isDirty = true;
        if (!this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    setMatchingDisplayMode(mode) {
        if (this.matchingDisplayMode === mode) return;
        this.matchingDisplayMode = mode;
        this.isDirty = true;
        if (!this.matchingEditContent && mode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    tambahMatchingLeft() {
        this.matchingItemSeq++;
        const nextIdx = this.matchingLeftItems.length;
        this.matchingLeftItems.push({ id: this.matchingItemSeq, text: '' });
        this.matchingKeysMap[nextIdx] = [];
        this.isDirty = true;
    },
    hapusMatchingLeft(idx) {
        if (this.matchingLeftItems.length <= 1) return;
        this.matchingLeftItems.splice(idx, 1);
        const nextMap = {};
        this.matchingLeftItems.forEach((_, i) => {
            const oldIdx = i >= idx ? i + 1 : i;
            nextMap[i] = Array.isArray(this.matchingKeysMap[oldIdx]) ? [...this.matchingKeysMap[oldIdx]] : [];
        });
        this.matchingKeysMap = nextMap;
        this.isDirty = true;
    },
    tambahMatchingPool() {
        this.matchingItemSeq++;
        this.matchingPoolItems.push({ id: this.matchingItemSeq, text: '' });
        this.isDirty = true;
    },
    hapusMatchingPool(idx) {
        if (this.matchingPoolItems.length <= 1) return;
        const removedPlain = this.stripHtmlText(this.matchingPoolItems[idx]?.text);
        this.matchingPoolItems.splice(idx, 1);
        if (removedPlain) {
            const nextMap = {};
            Object.keys(this.matchingKeysMap).forEach(k => {
                nextMap[k] = (this.matchingKeysMap[k] || []).filter(v => v !== removedPlain);
            });
            this.matchingKeysMap = nextMap;
        }
        this.isDirty = true;
    },
    isMatchingKeyChecked(leftIdx, rightPlain) {
        if (!rightPlain) return false;
        const arr = this.matchingKeysMap[leftIdx];
        return Array.isArray(arr) && arr.includes(rightPlain);
    },
    toggleMatchingKey(leftIdx, rightPlain) {
        if (!rightPlain) return;
        const curr = Array.isArray(this.matchingKeysMap[leftIdx]) ? [...this.matchingKeysMap[leftIdx]] : [];
        if (this.matchingMatchType === 'one_to_one') {
            this.matchingKeysMap = Object.assign({}, this.matchingKeysMap, { [leftIdx]: [rightPlain] });
        } else {
            const pos = curr.indexOf(rightPlain);
            if (pos > -1) curr.splice(pos, 1);
            else curr.push(rightPlain);
            this.matchingKeysMap = Object.assign({}, this.matchingKeysMap, { [leftIdx]: curr });
        }
        this.isDirty = true;
        if (!this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    setMatchingDropdownKey(leftIdx, rightPlain) {
        this.matchingKeysMap = Object.assign({}, this.matchingKeysMap, { [leftIdx]: rightPlain ? [rightPlain] : [] });
        this.isDirty = true;
        if (!this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    initMatchingFromQuestion(q) {
        const leftArr = Array.isArray(q.matching_left) ? q.matching_left : [];
        let poolArr = Array.isArray(q.matching_pool) ? q.matching_pool : [];
        const rightArr = Array.isArray(q.matching_right) ? q.matching_right : [];
        const keysArr = Array.isArray(q.matching_keys) ? q.matching_keys : [];

        if (poolArr.length === 0 && rightArr.length > 0) {
            const tmp = [];
            rightArr.forEach(r => {
                this.stripHtmlText(r).split(',').map(s => s.trim()).filter(Boolean).forEach(part => {
                    if (!tmp.includes(part)) tmp.push(part);
                });
            });
            poolArr = tmp;
        }

        const lCount = Math.max(1, leftArr.length);
        const lItems = [];
        for (let i = 0; i < lCount; i++) {
            this.matchingItemSeq++;
            lItems.push({ id: this.matchingItemSeq, text: String(leftArr[i] || '') });
        }
        const pCount = Math.max(1, poolArr.length);
        const pItems = [];
        for (let i = 0; i < pCount; i++) {
            this.matchingItemSeq++;
            pItems.push({ id: this.matchingItemSeq, text: String(poolArr[i] || '') });
        }
        const kMap = {};
        for (let i = 0; i < lCount; i++) {
            if (Array.isArray(keysArr[i])) {
                kMap[i] = keysArr[i].map(String);
            } else {
                const rStr = this.stripHtmlText(rightArr[i] || '');
                kMap[i] = rStr ? rStr.split(',').map(s => s.trim()).filter(Boolean) : [];
            }
        }
        this.matchingLeftItems = lItems;
        this.matchingPoolItems = pItems;
        this.matchingKeysMap = kMap;
        this.matchingMatchType = q.matching_match_type || 'one_to_one';
        this.matchingDisplayMode = q.matching_display_mode || 'line';
    },
    resetMatchingState() {
        this.matchingItemSeq++;
        const lId = this.matchingItemSeq;
        this.matchingItemSeq++;
        const pId = this.matchingItemSeq;
        this.matchingLeftItems = [{ id: lId, text: '' }];
        this.matchingPoolItems = [{ id: pId, text: '' }];
        this.matchingKeysMap = { 0: [] };
        this.matchingMatchType = 'one_to_one';
        this.matchingDisplayMode = 'line';
    },
    buildMatchingMatrixPayload() {
        const left = [];
        const keys = [];
        const pool = [];
        this.matchingPoolItems.forEach(p => {
            const t = this.stripHtmlText(p.text);
            if (t !== '' && !pool.includes(t)) pool.push(t);
        });
        this.matchingLeftItems.forEach((l, idx) => {
            const t = this.stripHtmlText(l.text);
            if (t === '') return;
            left.push(t);
            const rowKeys = (Array.isArray(this.matchingKeysMap[idx]) ? this.matchingKeysMap[idx] : [])
                .map(v => this.stripHtmlText(v))
                .filter(v => v !== '' && pool.includes(v));
            keys.push(this.matchingMatchType === 'one_to_one' ? rowKeys.slice(0, 1) : rowKeys);
        });
        return { left, pool, keys };
    },
    isAiLoading: false,
    aiModalOpen: false,
    aiStep: 1,
    aiPreview: [],
    aiSelected: [],
    aiSubtipePg2: 'pgk',
    aiTopik: '',
    aiIndikator: '',
    aiTujuanId: 0,
    aiTujuanText: '',
    aiKartuItemId: 0,
    aiKartuLinked: false,
    aiLevelAkm: 'otomatis',
    aiKonteksAkm: 'otomatis',
    aiBloom: 'C2',
    aiStimulus: 'kasus_kontekstual',
    aiFokus: 'Literasi Membaca',
    aiModeSoal: 'akm',
    aiSertakanVisual: false,
    aiRefImageFile: null,
    aiRefImagePreview: '',
    aiJumlah: '1',
    aiModel: 'auto',
    aiInteractionType: '',
    aiHotspotImageUrl: '',
    aiLinkStimulusGroup: true,
    aiFallbackWarning: '',
    isAiSaving: false,
    hsImageUrl: '',
    hsRegions: [],
    hsCorrectRegion: '',
    hsUploading: false,
    nlMin: 0,
    nlMax: 100,
    nlStep: 1,
    nlCorrectValue: 50,
    nlTolerance: 0,

    init() {
        this.loadInteractionData(this.interactionType, this.interactionData ?? null);
    },

    loadInteractionData(type, raw) {
        let parsed = raw;
        if (typeof raw === 'string' && raw.trim() !== '') {
            try { parsed = JSON.parse(raw); } catch (e) { parsed = null; }
        }
        if (!parsed || typeof parsed !== 'object') parsed = {};

        if (type === 'hotspot') {
            this.hsImageUrl = String(parsed.image_url || '');
            const rawRegions = Array.isArray(parsed.regions) ? parsed.regions : [];
            this.hsRegions = rawRegions.map((r, idx) => {
                const shape = r.shape === 'circle' ? 'circle' : 'rect';
                const c = Array.isArray(r.coords) ? r.coords : [10, 10, 100, 80];
                if (shape === 'circle') {
                    return {
                        id: String(r.id || ('r' + (idx + 1))),
                        shape: 'circle',
                        x: Math.round(Number(c[0] ?? 50)),
                        y: Math.round(Number(c[1] ?? 50)),
                        w: 80,
                        h: 60,
                        rad: Math.max(10, Math.round(Number(c[2] ?? 35)))
                    };
                }
                const x1 = Number(c[0] ?? 10);
                const y1 = Number(c[1] ?? 10);
                const x2 = Number(c[2] ?? (x1 + 80));
                const y2 = Number(c[3] ?? (y1 + 60));
                return {
                    id: String(r.id || ('r' + (idx + 1))),
                    shape: 'rect',
                    x: Math.round(x1),
                    y: Math.round(y1),
                    w: Math.max(15, Math.round(x2 - x1)),
                    h: Math.max(15, Math.round(y2 - y1)),
                    rad: 35
                };
            });
            this.hsCorrectRegion = String(parsed.correct_region || (this.hsRegions[0]?.id || ''));
        } else {
            this.hsImageUrl = '';
            this.hsRegions = [];
            this.hsCorrectRegion = '';
        }

        if (type === 'numberline') {
            this.nlMin = Number(parsed.min ?? 0);
            this.nlMax = Number(parsed.max ?? 100);
            this.nlStep = Number(parsed.step ?? 1) || 1;
            this.nlCorrectValue = Number(parsed.correct_value ?? 50);
            this.nlTolerance = Number(parsed.tolerance ?? 0);
        } else {
            this.nlMin = 0;
            this.nlMax = 100;
            this.nlStep = 1;
            this.nlCorrectValue = 50;
            this.nlTolerance = 0;
        }
    },

    buildInteractionJson() {
        if (!this.interactionType) return '';
        if (this.interactionType === 'numberline') {
            return JSON.stringify({
                min: Number(this.nlMin ?? 0),
                max: Number(this.nlMax ?? 100),
                step: Math.max(0.01, Number(this.nlStep || 1)),
                correct_value: Number(this.nlCorrectValue ?? 0),
                tolerance: Math.max(0, Number(this.nlTolerance ?? 0))
            });
        }
        if (this.interactionType === 'hotspot') {
            const regions = (this.hsRegions || []).map(r => {
                const id = String(r.id || 'r1').trim() || 'r1';
                if (r.shape === 'circle') {
                    return {
                        id,
                        shape: 'circle',
                        coords: [
                            Math.max(0, Number(r.x || 0)),
                            Math.max(0, Number(r.y || 0)),
                            Math.max(10, Number(r.rad || 35))
                        ]
                    };
                }
                const x = Math.max(0, Number(r.x || 0));
                const y = Math.max(0, Number(r.y || 0));
                const w = Math.max(10, Number(r.w || 60));
                const h = Math.max(10, Number(r.h || 50));
                return {
                    id,
                    shape: 'rect',
                    coords: [x, y, x + w, y + h]
                };
            });
            return JSON.stringify({
                image_url: String(this.hsImageUrl || '').trim(),
                regions: regions,
                correct_region: String(this.hsCorrectRegion || (regions[0]?.id || '')).trim()
            });
        }
        return '';
    },

    addHotspotRegion(x = 20, y = 20, shape = 'rect') {
        let num = (this.hsRegions || []).length + 1;
        const used = new Set((this.hsRegions || []).map(r => r.id));
        while (used.has('r' + num)) num++;
        const id = 'r' + num;
        this.hsRegions.push({ id, shape, x: Math.round(x), y: Math.round(y), w: 80, h: 60, rad: 35 });
        if (!this.hsCorrectRegion) this.hsCorrectRegion = id;
        this.isDirty = true;
    },

    onHotspotPreviewClick(event) {
        const rect = event.target.getBoundingClientRect();
        const clickX = Math.max(0, event.clientX - rect.left - 40);
        const clickY = Math.max(0, event.clientY - rect.top - 30);
        this.addHotspotRegion(clickX, clickY);
    },

    removeHotspotRegion(idx) {
        const removed = this.hsRegions[idx];
        this.hsRegions.splice(idx, 1);
        if (removed && this.hsCorrectRegion === removed.id) {
            this.hsCorrectRegion = this.hsRegions[0]?.id || '';
        }
        this.isDirty = true;
    },

    async uploadHotspotImage(event, targetField = 'hsImageUrl') {
        const file = event.target?.files?.[0];
        if (!file) return;
        this.hsUploading = true;
        try {
            const res = await unggahGambarHotspot(file);
            if (res.success && res.url) {
                this[targetField] = res.url;
                if (targetField === 'hsImageUrl') this.isDirty = true;
                cbtToast('success', 'Gambar hotspot berhasil diunggah.');
            } else {
                cbtToast('error', res.message || 'Gagal mengunggah gambar.');
            }
        } catch (e) {
            cbtToast('error', 'Gagal mengunggah gambar hotspot.');
        } finally {
            this.hsUploading = false;
            if (event.target) event.target.value = '';
        }
    },

    get selectedParentStimulusHtml() {
        const pid = Number(this.currentParentId || 0);
        if (!pid) return '';
        const found = (this.stimulusGroups || []).find(g => Number(g.id) === pid);
        return found ? (found.stimulus || '') : '';
    },

    get currentGridNumbers() {
        return this.gridNumbersByType[this.activeType] || [];
    },
    get completedList() {
        return this.completedByType[this.activeType] || [];
    },
    get incompleteList() {
        return this.incompleteByType[this.activeType] || [];
    },
    get totalGrid() {
        return this.currentGridNumbers.length || this.totalGridByType[this.activeType] || 0;
    },
    get activeDisplayNo() {
        const idx = this.currentGridNumbers.indexOf(this.activeNo);
        return idx >= 0 ? idx + 1 : this.activeNo;
    },
    get prevNumber() {
        const list = this.currentGridNumbers;
        const idx = list.indexOf(this.activeNo);
        return idx > 0 ? list[idx - 1] : null;
    },
    get nextNumber() {
        const list = this.currentGridNumbers;
        const idx = list.indexOf(this.activeNo);
        if (idx >= 0 && idx < list.length - 1) return list[idx + 1];
        return null;
    },
    get progressPercent() {
        const done = this.completedList.length;
        return Math.min(100, Math.round((done / (this.totalGrid || 1)) * 100));
    },
    isCompleted(no) {
        return this.completedList.includes(no);
    },
    isIncomplete(no) {
        return this.incompleteList.includes(no);
    },
    async selectNumber(no) {
        if (this.activeNo === no) return;
        if (this.isDirty) {
            const ok = await cbtConfirm(
                'Perubahan pada butir No. ' + this.activeNo + ' belum disimpan dan akan hilang. Lanjut ke nomor ' + no + '?',
                { title: 'Perubahan Belum Disimpan', icon: 'warning', okText: 'Lanjut Tanpa Simpan' }
            );
            if (!ok) return;
        }
        this.activeNo = no;
        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('no', String(no));
            url.searchParams.set('tab', String(this.activeType));
            window.history.replaceState({}, '', url.toString());
        }
        loadQuestionData(no);
    },
    selectType(type) {
        const nextType = Number(type);
        if (this.activeType === nextType) return;
        this.activeType = nextType;
        if (typeof syncMainEditorHeight === 'function') {
            syncMainEditorHeight(nextType);
        }
        const nums = this.currentGridNumbers;
        // Saat berpindah jenis soal, mulai kembali dari nomor pertama tab tersebut.
        if (nums.length > 0) {
            this.activeNo = nums[0];
        } else {
            this.activeNo = 1;
        }
        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('no', String(this.activeNo));
            url.searchParams.set('tab', String(nextType));
            window.history.replaceState({}, '', url.toString());
        }
        if (!this.isDirty) {
            loadQuestionData(this.activeNo);
        }
        if (nextType === 3 && !this.matchingEditContent && this.matchingDisplayMode === 'line') {
            this.$nextTick(() => drawMatchingLines());
        }
    },
    // Baris menjodohkan dibuat/dihapus di sisi klien, tetapi tetap dikirim sebagai
    // dua array sejajar (matching_pairs[left] & [right]) yang dibaca server
    // secara posisional — karena itu satu pasangan selalu mencakup kedua sisi.
    buatPasangan(kiri, kanan) {
        this.pasanganSeq++;
        return { id: this.pasanganSeq, kiri: String(kiri || ''), kanan: String(kanan || '') };
    },
    kePasangan(q) {
        const kiri = Array.isArray(q.matching_left) ? q.matching_left : [];
        const kanan = Array.isArray(q.matching_right) ? q.matching_right : [];
        const jumlah = Math.max(kiri.length, kanan.length, 1);
        const hasil = [];
        for (let i = 0; i < jumlah; i++) hasil.push(this.buatPasangan(kiri[i] || '', kanan[i] || ''));
        return hasil;
    },
    tambahPasangan() {
        this.matchingPairs.push(this.buatPasangan('', ''));
        this.isDirty = true;
    },
    hapusPasangan(idx) {
        if (this.matchingPairs.length <= 1) return;
        this.matchingPairs.splice(idx, 1);
        this.isDirty = true;
    },
    pasanganSeparuh() {
        return this.matchingPairs.filter(p => {
            const adaKiri = (p.kiri || '').trim() !== '';
            const adaKanan = (p.kanan || '').trim() !== '';
            return adaKiri !== adaKanan;
        }).length;
    },
    toggleHapusAudio() {
        if (this.audioDihapus) {
            const q = getCachedQuestion(this.activeType, this.activeNo);
            this.audioDihapus = false;
            this.currentAudioUrl = q ? (q.audio_url || null) : null;
        } else {
            this.audioDihapus = true;
            this.currentAudioUrl = null;
        }
        this.isDirty = true;
    },
    setKeyPG(k) {
        this.selectedKeyPG = k;
        this.isDirty = true;
    },
    toggleKeyPG2(k) {
        const idx = this.selectedKeysPG2.indexOf(k);
        if (idx > -1) {
            this.selectedKeysPG2.splice(idx, 1);
        } else {
            this.selectedKeysPG2.push(k);
        }
        this.isDirty = true;
    },
    // PG Kompleks punya dua bentuk kunci: multikunci huruf (pgk) dan status Benar/Salah
    // per pernyataan (pgkk). Bentuk yang aktif menentukan field mana yang terkirim.
    // Saat berpindah bentuk, kunci dibawa selama field tujuan masih kosong: huruf
    // multikunci berarti pernyataan benar, sisanya salah, dan sebaliknya, supaya
    // jawaban tidak tampak hilang. Isian yang sudah ada tidak pernah ditimpa.
    setBentukPg2(bentuk) {
        if (this.bentukPg2 === bentuk) return;
        this.bentukPg2 = bentuk;
        this.hurufOpsiAktif().forEach(k => {
            if (bentuk === 'pgkk') {
                // Multikunci hanya menandai jawaban benar; pernyataan terisi lain
                // otomatis Salah. Baris kosong dan isian yang sudah ada tidak disentuh.
                if (this.selectedBs[k] === '' && this.isPernyataanTerisi(k)) {
                    this.selectedBs[k] = this.selectedKeysPG2.includes(k) ? 'B' : 'S';
                }
            } else if (this.selectedBs[k] === 'B' && !this.selectedKeysPG2.includes(k)) {
                this.selectedKeysPG2.push(k);
            }
        });
        this.isDirty = true;
    },
    pg2MinOptions() {
        return Math.min(3, this.opsiCount);
    },
    tambahOpsiPg2() {
        if (this.pg2OptionCount < this.opsiCount) {
            this.pg2OptionCount++;
            this.isDirty = true;
        }
    },
    hapusOpsiPg2(idx) {
        if (this.pg2OptionCount <= this.pg2MinOptions()) {
            cbtToast('warning', 'Soal PG Kompleks minimal memiliki ' + this.pg2MinOptions() + ' opsi.');
            return;
        }
        const huruf = ['A', 'B', 'C', 'D', 'E'];
        const count = this.pg2OptionCount;
        // Ambil nilai teks terbaru dari TinyMCE (jika aktif) atau optionsMap
        const vals = [];
        for (let i = 0; i < count; i++) {
            const L = huruf[i];
            const ed = (window.tinymce && tinymce.get('opsi2_' + L.toLowerCase())) || null;
            vals.push(ed ? ed.getContent({ format: 'html' }) : (this.optionsMap[L] || ''));
        }
        // Geser opsi setelahnya ke atas agar huruf tetap berurutan A, B, C, ...
        const newKeys = [];
        const newBs = this.kosongBenarSalah();
        let writeIdx = 0;
        for (let i = 0; i < count; i++) {
            if (i === idx) continue;
            const oldL = huruf[i];
            const newL = huruf[writeIdx];
            this.optionsMap[newL] = vals[i];
            if (typeof setEditorValue === 'function') {
                setEditorValue('#opsi2_' + newL.toLowerCase(), vals[i]);
            }
            if (this.selectedKeysPG2.includes(oldL)) {
                newKeys.push(newL);
            }
            if (this.selectedBs[oldL]) {
                newBs[newL] = this.selectedBs[oldL];
            }
            writeIdx++;
        }
        const lastL = huruf[count - 1];
        this.optionsMap[lastL] = '';
        if (typeof setEditorValue === 'function') {
            setEditorValue('#opsi2_' + lastL.toLowerCase(), '');
        }
        this.selectedKeysPG2 = newKeys;
        this.selectedBs = newBs;
        this.pg2OptionCount = count - 1;
        this.isDirty = true;
    },
    kosongBenarSalah() {
        return { A: '', B: '', C: '', D: '', E: '' };
    },
    hurufOpsiAktif() {
        return ['A', 'B', 'C', 'D', 'E'].slice(0, Number(this.opsiCount) || 5);
    },
    isPernyataanTerisi(k) {
        return String(this.optionsMap[k] || '').replace(/<[^>]*>/g, '').trim() !== '';
    },
    pernyataanTanpaStatus() {
        return this.hurufOpsiAktif().filter(k => this.isPernyataanTerisi(k) && !['B', 'S'].includes(this.selectedBs[k]));
    },
    jumlahPernyataanTerisi() {
        return this.hurufOpsiAktif().filter(k => this.isPernyataanTerisi(k)).length;
    },
    ringkasanBenarSalah() {
        const ditandai = this.hurufOpsiAktif().filter(k => ['B', 'S'].includes(this.selectedBs[k]));
        return ditandai.length ? ditandai.map(k => k + ' = ' + this.selectedBs[k]).join(', ') : '—';
    },
    // Label tipe yang menyebutkan bentuk PG Kompleks, supaya guru tahu butir yang
    // sedang dibuka dinilai Benar/Salah dan bukan multikunci.
    labelTipe(t, bentuk) {
        const dasar = { 1: 'Pilihan Ganda', 2: 'PG Kompleks', 3: 'Menjodohkan', 4: 'Isian Singkat', 5: 'Esai' }[Number(t)] || 'Soal';
        return (Number(t) === 2 && bentuk === 'pgkk') ? 'PG Kompleks Benar/Salah' : dasar;
    },
    shortTypeCode(t, bentuk) {
        if (Number(t) === 2 && bentuk === 'pgkk') return 'PGK-BS';
        return { 1: 'PG', 2: 'PGK', 3: 'JODOH', 4: 'ISIAN', 5: 'ESAI' }[Number(t)] || 'PG';
    },
    aiResetModal() {
        this.aiStep = 1;
        this.aiPreview = [];
        this.aiSelected = [];
        this.aiFallbackWarning = '';
        // Bentuk PG Kompleks yang dipilih guru di editor ikut terbawa ke modal,
        // supaya butir AI yang lahir punya bentuk yang sama dengan yang sedang dikerjakan.
        this.aiSubtipePg2 = this.activeType === 2 ? this.bentukPg2 : 'pgk';
        this.aiBloom = this.currentBloom || 'C2';
        if (typeof window.cbtAiInitDefaults === 'function') {
            window.cbtAiInitDefaults(this);
        }
        this.isAiSaving = false;
        this.aiModalOpen = true;
    },
    aiToggleSelect(idx) {
        const pos = this.aiSelected.indexOf(idx);
        if (pos > -1) {
            this.aiSelected.splice(pos, 1);
        } else {
            this.aiSelected.push(idx);
        }
    },
    aiToggleAll() {
        if (this.aiSelected.length === this.aiPreview.length) {
            this.aiSelected = [];
        } else {
            this.aiSelected = this.aiPreview.map((_, i) => i);
        }
    },
    togglePreviewKey(item, k) {
        if (!Array.isArray(item.jawaban)) item.jawaban = [];
        const pos = item.jawaban.indexOf(k);
        if (pos > -1) {
            item.jawaban.splice(pos, 1);
        } else {
            item.jawaban.push(k);
        }
    }

    };
}
