/**
 * Komponen Alpine pembersihan file media bank soal.
 */

function cleanupManager(config) {
    return {
        files: config.files,
        deleteUrl: config.deleteUrl,
        csrfToken: config.csrfToken,

        selectedPaths: [],
        searchQuery: '',
        typeFilter: 'all',
        sortKey: 'name',
        sortDir: 1,
        perPage: 25,
        currentPage: 1,
        isProcessing: false,
        copiedPath: null,

        previewModalOpen: false,
        previewUrl: '',
        previewPath: '',
        previewSize: 0,
        previewIsAudio: false,

        init() {
            this.$watch('searchQuery', () => { this.currentPage = 1; });
            this.$watch('typeFilter', () => { this.currentPage = 1; });
            this.$watch('perPage', () => { this.currentPage = 1; });
            this.$effect(() => {
                if (this.currentPage > this.pageCount) this.currentPage = this.pageCount;
            });
        },

        isAudio(path) {
            // Folder audio menentukan jenisnya: berkas berekstensi apa pun yang tersesat
            // di cbt/audio tetap harus diputar, bukan dirender sebagai gambar rusak.
            const p = String(path || '');
            return /(^|\/)cbt\/audio\//i.test(p) || /\.(mp3|wav|ogg|m4a|aac|weba|webm|flac)$/i.test(p);
        },

        fileName(path) {
            return String(path || '').split('/').pop() || path;
        },

        formatBytes(bytes) {
            if (!bytes || bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },

        get filteredFiles() {
            const q = this.searchQuery.trim().toLowerCase();
            const list = this.files.filter(f => {
                const matchSearch = q === '' || f.path.toLowerCase().includes(q);
                const isAud = this.isAudio(f.path);
                const matchType = this.typeFilter === 'all'
                    || (this.typeFilter === 'audio' && isAud)
                    || (this.typeFilter === 'image' && !isAud);

                return matchSearch && matchType;
            });

            const key = this.sortKey;
            const arah = this.sortDir;
            const nilai = f => key === 'size' ? f.size
                : key === 'modified' ? f.last_modified
                : this.fileName(f.path).toLowerCase();

            return list.sort((a, b) => {
                const va = nilai(a);
                const vb = nilai(b);
                if (va < vb) return -1 * arah;
                if (va > vb) return 1 * arah;
                return 0;
            });
        },

        get pageCount() {
            return Math.max(1, Math.ceil(this.filteredFiles.length / this.perPage));
        },

        get pagedFiles() {
            const mulai = (this.currentPage - 1) * this.perPage;
            return this.filteredFiles.slice(mulai, mulai + this.perPage);
        },

        get rangeStart() {
            return this.filteredFiles.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        },

        get rangeEnd() {
            return Math.min(this.currentPage * this.perPage, this.filteredFiles.length);
        },

        setSort(key) {
            if (this.sortKey === key) {
                this.sortDir *= -1;
            } else {
                this.sortKey = key;
                this.sortDir = key === 'modified' ? -1 : 1;
            }
        },

        sortIcon(key) {
            if (this.sortKey !== key) return 'ri-arrow-up-down-line text-ink-muted/60';
            return this.sortDir === 1
                ? 'ri-arrow-up-line text-primary-600 dark:text-primary-400'
                : 'ri-arrow-down-line text-primary-600 dark:text-primary-400';
        },

        goPage(n) {
            this.currentPage = Math.min(Math.max(1, n), this.pageCount);
        },

        resetFilters() {
            this.searchQuery = '';
            this.typeFilter = 'all';
        },

        isAllSelected() {
            const current = this.filteredFiles;
            return current.length > 0 && current.every(f => this.selectedPaths.includes(f.path));
        },

        isIndeterminate() {
            const current = this.filteredFiles;
            const count = current.filter(f => this.selectedPaths.includes(f.path)).length;
            return count > 0 && count < current.length;
        },

        toggleSelectAll(event) {
            const checked = event.target.checked;
            const currentPaths = this.filteredFiles.map(f => f.path);
            if (checked) {
                this.selectedPaths = Array.from(new Set([...this.selectedPaths, ...currentPaths]));
            } else {
                this.selectedPaths = this.selectedPaths.filter(p => !currentPaths.includes(p));
            }
        },

        copyPath(path) {
            const markCopied = () => {
                this.copiedPath = path;
                setTimeout(() => {
                    if (this.copiedPath === path) this.copiedPath = null;
                }, 1500);
                if (typeof window.cbtToast === 'function') {
                    window.cbtToast('info', 'Path berkas berhasil disalin ke clipboard.');
                }
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(path).then(markCopied).catch(() => this.fallbackCopy(path, markCopied));
            } else {
                this.fallbackCopy(path, markCopied);
            }
        },

        fallbackCopy(text, onDone) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                onDone();
            } finally {
                document.body.removeChild(ta);
            }
        },

        previewMedia(file) {
            this.previewPath = file.path;
            this.previewUrl = file.url;
            this.previewSize = file.size;
            this.previewIsAudio = this.isAudio(file.path);
            this.previewModalOpen = true;
        },

        closePreview() {
            this.previewModalOpen = false;
            this.previewUrl = '';
            this.previewPath = '';
            this.previewIsAudio = false;
        },

        hapusSatu(path) {
            this.eksekusiHapus([path], '1 Berkas Media');
        },

        hapusTerpilih() {
            if (this.selectedPaths.length === 0) return;
            this.eksekusiHapus(this.selectedPaths, `${this.selectedPaths.length} Berkas Media Terpilih`);
        },

        hapusSemua() {
            const allPaths = this.files.map(f => f.path);
            if (allPaths.length === 0) return;
            this.eksekusiHapus(allPaths, `Semua (${allPaths.length}) Berkas Media Yatim`);
        },

        // Server membatasi satu permintaan hapus (MAKS_HAPUS); daftar yatim bisa
        // melebihi itu, jadi kirim bertahap dan gabungkan hasilnya.
        async kirimHapus(paths) {
            const MAKS = 500;
            let terhapus = 0;
            let ditolak = [];
            let gagal = null;

            for (let i = 0; i < paths.length; i += MAKS) {
                try {
                    const r = await fetch(this.deleteUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ paths: paths.slice(i, i + MAKS) })
                    });
                    const data = await r.json().catch(() => ({}));

                    if (!r.ok || !data.success) {
                        gagal = data.message
                            || (data.errors ? Object.values(data.errors).flat().join(' ') : null)
                            || 'Permintaan ditolak server.';
                        break;
                    }

                    terhapus += data.terhapus || 0;
                    ditolak = ditolak.concat(data.ditolak || []);
                } catch (e) {
                    gagal = 'Gagal berkomunikasi dengan server.';
                    break;
                }
            }

            return { terhapus, ditolak, gagal };
        },

        eksekusiHapus(paths, label) {
            Swal.fire({
                title: `Hapus ${label}?`,
                html: `Anda akan menghapus berkas media secara permanen dari server.<br><small class="text-slate-500">Berkas yang sedang aktif dipakai soal di database tidak akan ikut terhapus.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i class="ri ri-delete-bin-fill me-1"></i> Ya, Hapus Sekarang',
                cancelButtonText: 'Batal'
            }).then(result => {
                if (!result.isConfirmed) return;

                this.isProcessing = true;
                Swal.fire({
                    title: 'Membersihkan File...',
                    text: 'Mohon tunggu, server sedang memindai dan menghapus berkas.',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                this.kirimHapus(paths).then(({ terhapus, ditolak, gagal }) => {
                    this.isProcessing = false;

                    if (gagal && terhapus === 0 && ditolak.length === 0) {
                        Swal.fire('Gagal', gagal, 'error');
                        return;
                    }

                    const sebagian = ditolak.length > 0 || gagal !== null;
                    let text = gagal
                        ? `${terhapus} berkas sempat terhapus sebelum permintaan gagal.`
                        : ditolak.length > 0
                            ? `${terhapus} berkas terhapus, ${ditolak.length} berkas ditolak karena masih terpakai atau tidak dikenal.`
                            : `Berhasil menghapus ${terhapus} file media tidak terpakai.`;
                    if (gagal) text += ` ${gagal}`;

                    Swal.fire({
                        icon: sebagian ? 'warning' : 'success',
                        title: sebagian ? 'Sebagian Dihapus' : 'Pembersihan Selesai',
                        text: text,
                        timer: sebagian ? 0 : 2000,
                        showConfirmButton: sebagian
                    }).then(() => location.reload());
                });
            });
        }
    };
}

window.cleanupManager = cleanupManager;
export { cleanupManager };
