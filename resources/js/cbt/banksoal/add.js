import { bacaConfigElemen } from "./config";

const config = bacaConfigElemen('cbt-add-bank-config');

// ── Filter Kelas Peserta Berdasarkan Tingkat Level ───────────────────────
function onLevelChange() {
    const level = document.getElementById('select-level').value;
    document.querySelectorAll('.classroom-item').forEach(el => {
        const clsLevel = el.getAttribute('data-level');
        el.style.display = (!level || clsLevel === level) ? 'flex' : 'none';
    });
    updateClassroomCount();
}

// ── Penghitung kelas terpilih + aksi massal (hanya item yang tampil) ─────
function checkedClassroomInputs() {
    return document.querySelectorAll('input[name="classrooms_scope[]"]:checked');
}

function updateClassroomCount() {
    const el = document.getElementById('classroom-selected-count');
    if (el) el.textContent = checkedClassroomInputs().length;
}

function setAllClassrooms(checked) {
    document.querySelectorAll('.classroom-item').forEach(el => {
        if (el.style.display === 'none') return;
        const input = el.querySelector('input[type="checkbox"]');
        if (input) input.checked = checked;
    });
    updateClassroomCount();
}

document.addEventListener('DOMContentLoaded', () => {
    onLevelChange();
    document.querySelectorAll('input[name="classrooms_scope[]"]').forEach(input => {
        input.addEventListener('change', updateClassroomCount);
    });

    const subjectEl = document.getElementById('field-subject');
    const teacherEl = document.getElementById('field-teacher');
    if (subjectEl) subjectEl.addEventListener('change', () => filterKartuSoal(false));
    if (teacherEl) teacherEl.addEventListener('change', () => filterKartuSoal(false));
    filterKartuSoal(true);
});

// ── Filter Kartu Soal Berdasarkan Mapel & Guru Pengampu ──────────────────
const KARTU_LIST = config.KARTU_LIST || [];

function filterKartuSoal(isInitial = false) {
    const select = document.getElementById('select-kartu-soal');
    const subjectEl = document.getElementById('field-subject');
    const teacherEl = document.getElementById('field-teacher');
    const hintEl = document.getElementById('kartu-filter-hint');
    if (!select) return;

    const subjectId = subjectEl && subjectEl.value ? Number(subjectEl.value) : null;
    const teacherId = teacherEl && teacherEl.value ? Number(teacherEl.value) : null;
    const prevValue = isInitial ? (select.dataset.selected || select.value) : select.value;

    let filtered = [];
    if (subjectId && teacherId) {
        filtered = KARTU_LIST.filter(k =>
            Number(k.subject_id) === subjectId && Number(k.teacher_id) === teacherId
        );
    }

    // Bersihkan dan bangun ulang opsi agar konsisten di semua browser (termasuk Safari).
    select.innerHTML = '';
    const placeholder = document.createElement('option');
    placeholder.value = '';
    if (!subjectId || !teacherId) {
        placeholder.textContent = '— Pilih Mata Pelajaran & Guru Pengampu terlebih dahulu —';
    } else if (filtered.length === 0) {
        placeholder.textContent = '— Belum ada kartu soal untuk mapel & guru ini —';
    } else {
        placeholder.textContent = '— Tidak dihubungkan (Opsional) —';
    }
    select.appendChild(placeholder);

    let foundPrev = false;
    filtered.forEach(k => {
        const opt = document.createElement('option');
        opt.value = String(k.id);
        opt.textContent = `${k.judul} (${k.status})`;
        if (prevValue && String(k.id) === String(prevValue)) {
            opt.selected = true;
            foundPrev = true;
        }
        select.appendChild(opt);
    });

    // Saat load awal mode edit, bila kartu lama masih tertaut tapi tidak cocok filter,
    // tetap tampilkan agar pengguna melihat tautan yang sedang aktif.
    if (isInitial && prevValue && !foundPrev) {
        const existing = KARTU_LIST.find(k => String(k.id) === String(prevValue));
        if (existing) {
            const opt = document.createElement('option');
            opt.value = String(existing.id);
            opt.textContent = `${existing.judul} (${existing.status} — terhubung)`;
            opt.selected = true;
            select.appendChild(opt);
        }
    }

    select.disabled = (!subjectId || !teacherId) && !(isInitial && prevValue);

    if (hintEl) {
        if (!subjectId || !teacherId) {
            hintEl.className = 'mt-1 block text-[0.68rem] leading-snug text-ink-muted';
            hintEl.innerHTML = 'Pilih <strong>Mata Pelajaran</strong> dan <strong>Guru Pengampu</strong> terlebih dahulu untuk menampilkan kartu soal terkait.';
        } else if (filtered.length === 0) {
            hintEl.className = 'mt-1 block text-[0.68rem] leading-snug text-amber-600 dark:text-amber-400';
            hintEl.textContent = 'Belum ada kartu soal milik guru pengampu pada mata pelajaran ini.';
        } else {
            hintEl.className = 'mt-1 block text-[0.68rem] leading-snug text-emerald-700 dark:text-emerald-400';
            hintEl.textContent = `Ditemukan ${filtered.length} kartu soal yang sesuai dengan mapel & guru terpilih.`;
        }
    }
}

// ── Ambil Kuota dari Kartu Soal ──────────────────────────────────────────
// Komposisi tiap kartu sudah dihitung server lewat Kartusoal::quotaConfigFromItems().
const KARTU_QUOTA = config.KARTU_QUOTA || {};
const JENIS_QUOTA = ['pg', 'kompleks', 'jodohkan', 'isian', 'esai'];

function isetNilai(nama, nilai) {
    const el = document.querySelector(`[name="${nama}"]`);
    if (!el) return;
    el.value = String(nilai);
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
}

function jumlahKuota(kuota, bagian) {
    return JENIS_QUOTA.reduce((total, jenis) => total + (Number(kuota[`${bagian}_${jenis}`]) || 0), 0);
}

function isiKuotaDariKartu(kuota) {
    if (kuota.opsi) {
        isetNilai('options_count', kuota.opsi);
    }

    JENIS_QUOTA.forEach((jenis) => {
        ['jml', 'tampil', 'bobot'].forEach((bagian) => {
            isetNilai(`quota_config[${bagian}_${jenis}]`, Number(kuota[`${bagian}_${jenis}`]) || 0);
        });
    });
}

function ambilDariKartu() {
    const pilihan = document.getElementById('select-kartu-soal');
    const kartuId = pilihan.value;

    if (!kartuId) {
        cbtToast('warning', 'Silakan pilih Kartu Soal terlebih dahulu.');
        return;
    }

    const judul = pilihan.options[pilihan.selectedIndex].text;
    const kuota = KARTU_QUOTA[kartuId];
    const totalButir = kuota ? jumlahKuota(kuota, 'jml') : 0;

    if (totalButir === 0) {
        cbtToast('warning', `${judul} belum memiliki butir rencana soal, jadi kuota tidak bisa diambil. Lengkapi kartu soal tersebut terlebih dahulu.`);
        return;
    }

    cbtConfirm(
        `Isian jumlah, tampil, dan bobot akan diganti mengikuti rencana "${judul}".`,
        { title: 'Ambil Kuota Kartu Soal?', okText: 'Ya, Sesuaikan', icon: 'question' }
    ).then((disetujui) => {
        if (!disetujui) return;

        isiKuotaDariKartu(kuota);

        const totalBobot = jumlahKuota(kuota, 'bobot');
        cbtToast(
            totalBobot === 100 ? 'success' : 'warning',
            totalBobot === 100
                ? `${totalButir} butir rencana diambil dari kartu soal, akumulasi bobot ${totalBobot}%.`
                : `${totalButir} butir rencana diambil dari kartu soal, tetapi akumulasi bobot ${totalBobot}%. Atur bobot tiap jenis agar total 100%.`
        );
    });
}

// ── Validasi Form Submit ────────────────────────────────────────────────
document.getElementById('formBankSoal').addEventListener('submit', function (e) {
    // Minimal satu kelas peserta wajib dipilih; tanpa itu bank tidak terpakai ujian.
    if (checkedClassroomInputs().length === 0) {
        e.preventDefault();
        cbtToast('warning', 'Pilih setidaknya satu kelas peserta ujian.');
        const daftar = document.getElementById('classroom-checkbox-list');
        if (daftar) daftar.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }

    // Simpan tetap berjalan sebagai form POST biasa; tampilkan spinner sampai
    // halaman berganti supaya tombol tidak tampak mati saat server memproses.
    this.querySelectorAll('button[type="submit"]').forEach(btn => {
        btn.disabled = true;
        btn.innerHTML = '<span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-white/40 border-t-white" role="status" aria-hidden="true"></span> Menyimpan…';
    });

    return true;
});

// Handler di markup Blade & x-data memanggil fungsi ini lewat nama global.
Object.assign(window, {
    onLevelChange,
    checkedClassroomInputs,
    updateClassroomCount,
    setAllClassrooms,
    filterKartuSoal,
    isetNilai,
    jumlahKuota,
    isiKuotaDariKartu,
    ambilDariKartu,
});
