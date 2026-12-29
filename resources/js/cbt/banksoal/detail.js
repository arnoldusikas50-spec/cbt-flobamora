import { bacaConfigElemen } from "./config";

const config = bacaConfigElemen('cbt-detail-config');
const idBank = config.bankId;
const BANK_TERKUNCI = !!config.isLocked;

// URL aksi selalu dari route(); pemanggilan tidak boleh merakit path dengan string.
const BANK_EP = config.endpoints;
const KUOTA_TAMPIL = config.kuotaTampil;
const CSRF_TOKEN = config.csrfToken;
const bankUrl = (key, id) => BANK_EP[key].replace("__ID__", id);
window.BASE_URL = config.baseUrl;

function syncWithKartu() {
    Swal.fire({
        title: 'Sinkronkan dengan Kartu Soal?',
        text: 'Sistem akan memeriksa dan menyelaraskan butir soal dari kisi-kisi kartu soal ke bank soal ini.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Sinkronkan',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Menyinkronkan...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            fetch(BANK_EP.syncKartu, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ bank_id: idBank })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status || data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1500, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Gagal sinkronisasi.', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        }
    });
}

function hapusSoal(id) {
    Swal.fire({
        title: 'Hapus Butir Soal Ini?',
        text: 'Butir soal yang dihapus tidak dapat dipulihkan kembali.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus Sekarang',
        cancelButtonText: 'Batal'
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({ title: 'Menghapus...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            fetch(bankUrl('deleteQuestion', id), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: data.message, timer: 1200, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Gagal menghapus butir soal.', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        }
    });
}

// ── Pilihan butir yang dikirim ke ujian (kolom `tampilkan`) ───────────────
// Target per jenis dikirim dari server supaya angka di bilah bawah dan badge tab
// tidak pernah hasil hitung ulang di browser.

const kotakTampil = (jenis) =>
    Array.from(document.querySelectorAll('input.tampil-soal[data-jenis="' + jenis + '"]'));

function perbaruiStatusTampil(jenis, terpilih) {
    const penanda = document.getElementById('tampil-count-' + jenis);
    const status = document.getElementById('tampil-status-' + jenis);
    const induk = document.getElementById('tampil-all-' + jenis);
    const semua = kotakTampil(jenis).length;
    const kuota = (KUOTA_TAMPIL[jenis] || {}).target || 0;

    if (penanda) penanda.textContent = terpilih;

    if (induk) {
        induk.checked = semua > 0 && terpilih === semua;
        induk.indeterminate = terpilih > 0 && terpilih < semua;
    }

    if (! status) return;

    if (kuota <= 0) {
        status.className = 'text-slate-500';
        status.textContent = 'dikirim ke ujian';

        return;
    }

    status.className = terpilih === kuota ? 'text-emerald-700 font-bold' : 'text-amber-700 font-bold';
    status.textContent = terpilih === kuota
        ? 'dikirim ke ujian — kuota ' + kuota + ' terpenuhi'
        : 'dikirim ke ujian — kuota ' + kuota + ', ' + (terpilih < kuota ? 'kurang ' + (kuota - terpilih) : 'lebih ' + (terpilih - kuota));
}

function tandaiSemuaTampil(jenis, cek) {
    kotakTampil(jenis).forEach((kotak) => {
        if (! kotak.disabled) kotak.checked = cek;
    });
    perbaruiStatusTampil(jenis, kotakTampil(jenis).filter((k) => k.checked).length);
}

function hitungTampilTerpilih(jenis) {
    perbaruiStatusTampil(jenis, kotakTampil(jenis).filter((k) => k.checked).length);
}

// Penghitung dan penanda "sebagian tercentang" dibaca dari keadaan awal kotak,
// bukan dihitung ulang dari kuota: kuota bisa belum terpenuhi saat halaman dibuka.
document.addEventListener('DOMContentLoaded', function () {
    Object.keys(KUOTA_TAMPIL).forEach((jenis) => {
        const kotak = kotakTampil(jenis);
        if (kotak.length === 0) return;

        perbaruiStatusTampil(jenis, kotak.filter((k) => k.checked).length);
    });
});

function simpanTampil(jenis, tombol) {
    const terpilih = kotakTampil(jenis)
        .filter((k) => k.checked)
        .map((k) => parseInt(k.value, 10));

    tombol.disabled = true;

    fetch(BANK_EP.saveTampilkan, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ bank_id: idBank, jenis: jenis, soal: terpilih })
    })
    .then(r => r.json().then(data => ({ ok: r.ok, data })))
    .then(({ ok, data }) => {
        if (!ok || !data.success) {
            tombol.disabled = false;
            Swal.fire('Gagal', data.message || 'Gagal menyimpan pilihan butir.', 'error');
            return;
        }

        perbaruiStatusTampil(jenis, terpilih.length);

        // Status "SELESAI" bank dan badge tab dihitung ulang oleh server, jadi
        // halaman dimuat ulang supaya semuanya berasal dari satu sumber kebenaran.
        Swal.fire({ icon: 'success', title: 'Tersimpan', text: data.message, timer: 900, showConfirmButton: false })
            .then(() => location.reload());
    })
    .catch(() => {
        tombol.disabled = false;
        Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error');
    });
}

// Navigasi keyboard pada deret tab (pola ARIA tablist): panah kiri/kanan berpindah,
// Home/End ke ujung. Klik pada tombol tetangga membuat Alpine pindah panel, jadi
// tidak perlu menyentuh state tab dari sini.
document.addEventListener('DOMContentLoaded', function () {
    const daftarTab = document.getElementById('tabSoal');
    if (! daftarTab) return;

    daftarTab.addEventListener('keydown', function (e) {
        const tombol = Array.from(daftarTab.querySelectorAll('[role=tab]'));
        const aktif = tombol.indexOf(document.activeElement);
        if (aktif === -1) return;

        let tujuan = null;
        if (e.key === 'ArrowRight') {
            tujuan = (aktif + 1) % tombol.length;
        } else if (e.key === 'ArrowLeft') {
            tujuan = (aktif - 1 + tombol.length) % tombol.length;
        } else if (e.key === 'Home') {
            tujuan = 0;
        } else if (e.key === 'End') {
            tujuan = tombol.length - 1;
        }
        if (tujuan === null) return;

        e.preventDefault();
        tombol[tujuan].focus();
        tombol[tujuan].click();
    });
});

// HTML5 Drag and Drop Row Reordering (CI4 Parity)
//
// Klien hanya mengirim urutan id; nomor disusun ulang oleh server dari slot yang
// sudah dipakai baris tersebut. Dulu klien mengirim idx + 1 per tab, padahal nomor
// berlaku satu bank — nomor butir dari tipe lain bisa tertimpa.
document.addEventListener('DOMContentLoaded', function () {
    if (BANK_TERKUNCI) {
        document.querySelectorAll('.draggable-row').forEach(tr => tr.removeAttribute('draggable'));
        document.querySelectorAll('.draggable-row').forEach(tr => tr.classList.remove('cursor-move'));
        return;
    }

    let draggedRow = null;

    document.querySelectorAll('.draggable-tbody').forEach(tbody => {
        tbody.addEventListener('dragstart', function (e) {
            const tr = e.target.closest('tr.draggable-row');
            if (!tr) return;
            draggedRow = tr;
            e.dataTransfer.effectAllowed = 'move';
            tr.classList.add('opacity-40', 'bg-blue-50');
        });

        tbody.addEventListener('dragover', function (e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            const targetRow = e.target.closest('tr.draggable-row');
            if (targetRow && targetRow !== draggedRow && targetRow.parentNode === draggedRow.parentNode) {
                const rect = targetRow.getBoundingClientRect();
                const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                tbody.insertBefore(draggedRow, next && targetRow.nextSibling || targetRow);
            }
        });

        tbody.addEventListener('dragend', function (e) {
            if (draggedRow) {
                draggedRow.classList.remove('opacity-40', 'bg-blue-50');
                draggedRow = null;
            }
        });

        tbody.addEventListener('drop', function (e) {
            e.preventDefault();
            const rows = Array.from(tbody.querySelectorAll('tr.draggable-row'));
            const questionIds = rows.map(row => parseInt(row.getAttribute('data-id'), 10)).filter(Boolean);

            // Nomor di layar belum tentu sama dengan hasil kerja ulang slot di server,
            // jadi setelah simpan berhasil tabel di-render ulang dari respons.
            tbody.classList.add('opacity-50');

            fetch(BANK_EP.reorderQuestions, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ bank_id: idBank, question_ids: questionIds })
            })
            .then(r => r.json().then(data => ({ ok: r.ok, data })))
            .then(({ ok, data }) => {
                tbody.classList.remove('opacity-50');

                if (!ok || !data.success) {
                    Swal.fire("Gagal", data.message || 'Gagal memperbarui urutan, tampilan dikembalikan.', "error");
                    location.reload();
                    return;
                }

                const nomorByBaris = new Map((data.questions || []).map(q => [String(q.id), q.number]));
                rows.forEach(row => {
                    const badge = row.querySelector('[data-nomor-badge]');
                    const nomor = nomorByBaris.get(row.getAttribute('data-id'));
                    if (badge && nomor !== undefined) {
                        badge.innerHTML = `<i class="ri ri-more-2-fill text-slate-400"></i>${nomor}`;
                        row.setAttribute('data-number', nomor);
                    }
                });

                Swal.fire({ icon: "success", title: "Berhasil", text: data.message || 'Urutan butir soal berhasil diperbarui.', timer: 1500, showConfirmButton: false });
            })
            .catch(() => {
                tbody.classList.remove('opacity-50');
                Swal.fire("Gagal", 'Gagal berkomunikasi dengan server, tampilan dikembalikan.', "error");
                location.reload();
            });
        });
    });
});
// Gambar kurva SVG untuk setiap soal menjodohkan mode Garis (Line) pada tab Menjodohkan.
window.drawDetailMatchingLines = function () {
    document.querySelectorAll('.detail-matching-line-box').forEach(function (box) {
        if (box.offsetParent === null) return;
        const svg = box.querySelector('.detail-m-svg');
        if (!svg) return;
        svg.innerHTML = '';

        const boxRect = box.getBoundingClientRect();
        if (!boxRect.width || !boxRect.height) return;

        box.querySelectorAll('.detail-m-dot-l').forEach(function (dotL) {
            const keysStr = dotL.getAttribute('data-keys') || '';
            if (!keysStr) return;
            const color = dotL.getAttribute('data-color') || '#2563eb';
            const rL = dotL.getBoundingClientRect();
            const x1 = (rL.left + rL.width / 2) - boxRect.left;
            const y1 = (rL.top + rL.height / 2) - boxRect.top;

            keysStr.split(',').forEach(function (kode) {
                const k = kode.trim();
                if (!k) return;
                const dotR = box.querySelector('.detail-m-dot-r[data-opt-kode="' + k + '"]');
                if (!dotR) return;
                const rR = dotR.getBoundingClientRect();
                const x2 = (rR.left + rR.width / 2) - boxRect.left;
                const y2 = (rR.top + rR.height / 2) - boxRect.top;
                const dx = Math.abs(x2 - x1) * 0.45;

                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', 'M ' + x1 + ' ' + y1 + ' C ' + (x1 + dx) + ' ' + y1 + ', ' + (x2 - dx) + ' ' + y2 + ', ' + x2 + ' ' + y2);
                path.setAttribute('fill', 'none');
                path.setAttribute('stroke', color);
                path.setAttribute('stroke-width', '2.5');
                path.setAttribute('stroke-linecap', 'round');
                svg.appendChild(path);
            });
        });
    });
};

document.addEventListener('DOMContentLoaded', function () {
    window.setTimeout(window.drawDetailMatchingLines, 60);
    let resizeTimer = null;
    window.addEventListener('resize', function () {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(window.drawDetailMatchingLines, 80);
    });
});

// Handler di markup Blade memanggil fungsi ini lewat nama global.
Object.assign(window, {
    syncWithKartu,
    hapusSoal,
    perbaruiStatusTampil,
    tandaiSemuaTampil,
    hitungTampilTerpilih,
    simpanTampil,
});
