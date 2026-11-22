@extends('layouts.cbt_admin')

@section('title', 'Import Bank Soal')
@section('page-title', 'Import Bank Soal')
@section('page-icon', 'bi-cloud-arrow-up')

{{-- Preset gaya tombol: meniadakan kelas .btn-* dan CSS inline per halaman. --}}
@php
    $btnDasar  = 'inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold no-underline shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 focus-visible:ring-slate-400';
    $btnSukses = $btnDasar.' border border-emerald-500 bg-surface text-emerald-700 hover:bg-emerald-600 hover:text-white dark:bg-slate-800 dark:border-emerald-600 dark:text-emerald-400 dark:hover:bg-emerald-600 dark:hover:text-white focus-visible:ring-emerald-500';
    $btnUtama  = $btnDasar.' bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-60';
@endphp

@section('content')
<!-- Petunjuk Format Soal -->
<div class="mb-4 flex items-start gap-3 rounded-xl border border-sky-200/80 border-l-4 border-l-sky-600 bg-sky-50/70 px-4 py-3.5 shadow-xs dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-200">
    <i class="bi bi-info-circle-fill mt-0.5 text-2xl text-sky-600 dark:text-sky-400 shrink-0"></i>
    <div>
        <h6 class="mb-1 font-bold text-sky-800 dark:text-sky-300">Catatan Penting Format Import!</h6>
        <div class="text-xs leading-relaxed text-slate-700 dark:text-slate-300">
            Gunakan template Word di bawah. Struktur kolom tabel yang dibaca sistem:
            <ul class="mt-1 mb-0 list-disc pl-5 text-[0.8rem] space-y-0.5">
                <li><b>PG (jenis 1)</b> &amp; <b>PG Kompleks (2)</b>: <code>NO | SOAL | JENIS | OPSI | JAWABAN | KUNCI</code> — satu butir memakai 5 baris (A–E), sel NO/SOAL boleh digabung (merge), kunci ditandai <b>v</b> pada baris hurufnya.</li>
                <li><b>Menjodohkan (3)</b>: <code>NO | SOAL | JENIS | KODE BARIS | NAMA BARIS | KODE KOLOM | NAMA KOLOM | KODE BARIS | KODE KOLOM</code>.</li>
                <li><b>Isian (4)</b> &amp; <b>Esai (5)</b>: <code>NO | SOAL | JENIS | JAWABAN</code> — satu baris per butir.</li>
            </ul>
            Hanya berkas <b>.docx</b> yang didukung. Gambar pada naskah soal otomatis disimpan ke server saat unggah.
        </div>
    </div>
</div>

<x-admin::card class="border-primary mb-4" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold flex-wrap justify-between bg-surface dark:bg-slate-850">
        <div class="flex items-center gap-2.5">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 font-bold text-blue-700 dark:bg-blue-950/40 dark:text-blue-400">
                <i class="bi bi-file-earmark-word text-lg"></i>
            </div>
            <div>
                <h5 class="mb-0 text-[1.05rem] font-bold text-slate-800 dark:text-slate-100">
                    Upload Soal: <span class="text-primary-600 dark:text-primary-400">{{ $bank->name }}</span>
                </h5>
                <span class="text-xs text-slate-500 dark:text-slate-400">Kode: <b class="text-slate-700 dark:text-slate-200">{{ $bank->code }}</b> · Tingkat: Kelas {{ $bank->level ?? '-' }} · Total Soal Saat Ini: {{ $bank->total_questions }} Butir</span>
            </div>
        </div>
        <div>
            <a href="{{ route('cbt.admin.bank_soal') }}" class="{{ $btnNetral }}">
                <i class="bi bi-arrow-left mr-1"></i> Kembali ke Daftar Bank
            </a>
        </div>
    </div>

    <div class="p-4">
        <!-- Baris Kontrol Import: Download Template, Pilih File, dan Upload DB -->
        <div class="mb-4 grid grid-cols-12 items-center gap-4">
            <div class="col-span-12 md:col-span-4">
                <a href="{{ asset('assets/format/format_soal_akm.docx') }}" download="Template_Soal_{{ $bank->code }}.docx" class="{{ $btnSukses }} w-full">
                    <i class="bi bi-download text-base"></i>
                    <span class="text-sm font-bold">Download Template Word</span>
                </a>
            </div>
            <div class="col-span-12 md:col-span-5">
                <form id="formPreviewWord">
                    <label for="upload-word" class="flex w-full cursor-pointer items-center gap-2 rounded-xl border border-line bg-surface px-3 py-2 text-sm text-slate-600 shadow-xs transition hover:border-primary-400 hover:bg-slate-50 focus-within:ring-2 focus-within:ring-primary-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-750">
                        <i class="bi bi-file-earmark-word text-primary-600 dark:text-primary-400 text-lg"></i>
                        <input type="file" name="upload_file" id="upload-word" accept=".docx"
                               class="block w-full cursor-pointer text-xs text-slate-600 dark:text-slate-300 file:mr-2 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary-600 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-primary-700 focus:outline-none">
                    </label>
                </form>
            </div>
            <div class="col-span-12 md:col-span-3">
                <button type="button" class="{{ $btnUtama }} w-full" id="btnUploadDb" disabled>
                    <i class="bi bi-cloud-arrow-up-fill text-base"></i>
                    <span class="text-sm font-bold" id="btnUploadDbLabel">Upload Ke Database</span>
                </button>
            </div>
        </div>

        <div class="mb-3 flex items-center gap-2">
            <input type="checkbox" id="replaceExisting" value="1"
                   class="h-4 w-4 cursor-pointer rounded border-line accent-primary-600 focus:ring-2 focus:ring-primary-500 dark:border-slate-600">
            <label class="cursor-pointer text-sm font-medium text-slate-700 dark:text-slate-300" for="replaceExisting">
                Gantikan (replace) seluruh butir soal yang sudah ada di bank ini
            </label>
        </div>

        <!-- Wadah Preview File Word yang Diparse Mammoth JS -->
        <div id="file-preview" class="relative mt-1 min-h-[380px] max-h-[650px] overflow-y-auto rounded-xl border border-dashed border-line bg-slate-50/60 p-4 dark:border-slate-700 dark:bg-slate-850/60 [&>table]:my-3 [&>table]:w-full [&>table]:border-collapse [&>table]:bg-surface dark:[&>table]:bg-slate-800 [&>table]:text-[0.82rem] [&_th]:border [&_th]:border-line dark:[&_th]:border-slate-700 [&_th]:bg-slate-100 dark:[&_th]:bg-slate-750 [&_th]:px-2.5 [&_th]:py-1.5 [&_td]:border [&_td]:border-line dark:[&_td]:border-slate-700 [&_td]:px-2.5 [&_td]:py-1.5 [&_td]:align-top [&_img]:my-1.5 [&_img]:inline-block [&_img]:h-auto [&_img]:max-h-[250px] [&_img]:max-w-full [&_img]:rounded-md">
            <div class="flex flex-col items-center justify-center py-12 text-slate-400 dark:text-slate-500" id="preview-placeholder">
                <i class="bi bi-file-earmark-text text-5xl mb-2 opacity-30"></i>
                <p class="mb-0 font-medium text-sm text-slate-600 dark:text-slate-300">Belum ada file yang dipilih untuk dipreview.</p>
                <small class="text-xs text-slate-400 dark:text-slate-500">Pilih file .docx pada formulir di atas untuk melihat pratinjau soal.</small>
            </div>
        </div>
    </div>
</x-admin::card>
@endsection

@push('scripts')
{{-- SweetAlert2 sudah dimuat layout admin; jszip + mammoth dari aset lokal karena
     jaringan sekolah tidak selalu punya akses CDN. --}}
<script src="{{ asset('assets/plugins/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('assets/app/js/mammoth.browser.min.js') }}"></script>

<script>
    const BANK_ID = {{ (int) $bank->id }};
    const IMPORT_URL = @json(route('cbt.question_banks.questions.import_store', $bank->id));
    const BACK_URL = @json(route('cbt.admin.bank_soal'));

    const LABEL_JENIS = {
        1: 'Pilihan Ganda',
        2: 'PG Kompleks',
        3: 'Menjodohkan',
        4: 'Isian Singkat',
        5: 'Esai / Uraian'
    };
    const MAKS_BYTES = 25 * 1024 * 1024;

    // Hasil pembacaan pratinjau; satu-satunya sumber data yang dikirim ke server,
    // sehingga angka pada kartu analisa benar-benar sama dengan yang diimpor.
    const buatHasilBaca = () => ({ soal: {}, ringkas: {}, peringatan: [], barisDilewati: 0, kosong: 0 });

    let hasilBaca = buatHasilBaca();

    const elPreview = () => document.getElementById('file-preview');
    const elBtn = () => document.getElementById('btnUploadDb');

    document.getElementById('upload-word').addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) {
            resetPreview();
            return;
        }

        // mammoth hanya membaca OOXML (.docx); .doc lama akan gagal tanpa pesan yang jelas.
        if (/\.doc$/i.test(file.name)) {
            resetPreview();
            this.value = '';
            Swal.fire('Format Belum Didukung',
                'File .doc (Word 97-2003) tidak bisa dibaca. Simpan ulang sebagai .docx lalu unggah lagi.', 'warning');
            return;
        }

        if (file.size > MAKS_BYTES) {
            resetPreview();
            this.value = '';
            Swal.fire('File Terlalu Besar',
                'Ukuran maksimum ' + Math.round(MAKS_BYTES / 1024 / 1024) + ' MB. Kurangi gambar pada dokumen.', 'warning');
            return;
        }

        parseWordDocxFile(file);
    });

    elBtn().addEventListener('click', kirimKeDatabase);

    function resetPreview() {
        hasilBaca = buatHasilBaca();
        elPreview().innerHTML = '';
        elPreview().appendChild(buatPlaceholder());
        aturStatusSiap(false);
    }

    function buatPlaceholder() {
        const box = document.createElement('div');
        box.className = 'flex flex-col items-center justify-center py-5 text-slate-400';
        box.id = 'preview-placeholder';
        box.innerHTML = '<i class="bi bi-file-earmark-text text-5xl mb-2 opacity-30"></i>'
            + '<p class="mb-0 font-medium text-sm">Belum ada file yang dipilih untuk dipreview.</p>'
            + '<small class="text-xs text-slate-400">Pilih file .docx pada formulir di atas untuk melihat pratinjau soal.</small>';
        return box;
    }

    function aturStatusSiap(adaButir) {
        elBtn().disabled = !adaButir;
        document.getElementById('btnUploadDbLabel').textContent = adaButir
            ? 'Upload ' + hitungTotal() + ' Butir ke Database'
            : 'Upload Ke Database';
    }

    function hitungTotal() {
        return Object.values(hasilBaca.ringkas).reduce((a, b) => a + b.jumlah, 0);
    }

    async function parseWordDocxFile(file) {
        Swal.fire({
            title: 'Membaca File Word',
            text: 'Sedang mengekstrak konten dan gambar...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const html = await convertDocxKeHtml(await file.arrayBuffer());
            const container = elPreview();
            container.innerHTML = html;

            hasilBaca = bacaSemuaTabel(container);
            container.insertAdjacentHTML('afterbegin', kartuAnalisa(hasilBaca));
            aturStatusSiap(hitungTotal() > 0);

            if (hitungTotal() === 0) {
                Swal.fire('Tidak Ada Butir Terbaca',
                    'Dokumen sudah tampil di pratinjau, tetapi tidak ada baris soal yang cocok dengan format template. '
                    + 'Periksa kolom NO, SOAL, dan JENIS pada tabel.', 'warning');
            } else {
                Swal.close();
            }
        } catch (err) {
            console.error(err);
            resetPreview();
            Swal.fire('Format Tidak Didukung',
                'Gagal memproses file Word. Pastikan dokumen .docx valid dan tidak terkunci password.', 'error');
        }
    }

    async function convertDocxKeHtml(arrayBuffer) {
        const zip = await JSZip.loadAsync(arrayBuffer);

        // Dokumen yang pernah disalin dari file lain menumpang <w:altChunk>; mammoth berhenti
        // di sana dan menghasilkan pratinjau kosong. Bersihkan chunk + relisnya lebih dulu.
        if (zip.file('word/document.xml')) {
            let xml = await zip.file('word/document.xml').async('string');
            xml = xml
                .replace(/<w:altChunk[^>]*\/>/g, '')
                .replace(/<w:altChunk[\s\S]*?<\/w:altChunk>/g, '');
            zip.file('word/document.xml', xml);
        }

        if (zip.file('word/_rels/document.xml.rels')) {
            let rels = await zip.file('word/_rels/document.xml.rels').async('string');
            rels = rels.replace(/<Relationship[^>]+Type="[^"]*aFChunk[^"]*"[^>]*\/>/g, '');
            zip.file('word/_rels/document.xml.rels', rels);
        }

        const options = {
            styleMap: ['u => u', 'strike => del'],
            convertImage: mammoth.images.imgElement(image =>
                image.read('base64').then(buffer => ({
                    src: 'data:' + image.contentType + ';base64,' + buffer
                }))
            )
        };

        const result = await mammoth.convertToHtml(
            { arrayBuffer: await zip.generateAsync({ type: 'arraybuffer' }) }, options);

        return result.value || '';
    }

    /* ------------------------------------------------------------------
     * Pembaca tabel: persis bentuk kolom template format_soal_akm.docx.
     * Baris lanjutan dari sel yang di-merge datang sebagai <tr> dengan sel
     * kosong, jadi blok satu butir dirakit lintas baris, bukan per baris.
     * ------------------------------------------------------------------ */
    function bacaSemuaTabel(container) {
        const hasil = buatHasilBaca();

        const tabel = Array.from(container.querySelectorAll('table'))
            .filter(t => !t.closest('td')); // tabel bersarang di dalam sel bukan blok soal

        tabel.forEach(tbl => bacaSatuTabel(tbl, hasil));

        Object.keys(LABEL_JENIS).forEach(j => {
            if (!hasil.ringkas[j]) {
                hasil.ringkas[j] = { jumlah: 0, tanpaKunci: 0 };
            }
        });

        return hasil;
    }

    function barisLangsung(tbl) {
        return Array.from(tbl.querySelectorAll('tr')).filter(tr => tr.closest('table') === tbl);
    }

    function selBaris(tr) {
        return Array.from(tr.children).filter(el => el.tagName === 'TD' || el.tagName === 'TH');
    }

    function teks(td) {
        return td ? td.innerText.replace(/\u00a0/g, ' ').trim() : '';
    }

    function isiHtml(td) {
        return td ? td.innerHTML.trim() : '';
    }

    function punyaGambar(td) {
        return td ? td.querySelector('img') !== null : false;
    }

    function nomorDari(td) {
        const cocok = teks(td).match(/^(\d{1,4})/);
        return cocok ? parseInt(cocok[1], 10) : null;
    }

    function jenisDari(td) {
        const nilai = parseInt(teks(td), 10);
        return Object.prototype.hasOwnProperty.call(LABEL_JENIS, String(nilai)) ? nilai : null;
    }

    function bacaSatuTabel(tbl, hasil) {
        const baris = barisLangsung(tbl);
        if (!baris.length) return;

        const semuaSel = baris.map(selBaris);
        const jenis = deteksiJenis(semuaSel);

        if (jenis === null) {
            hasil.barisDilewati += baris.length;
            hasil.peringatan.push('Ada tabel yang dilewati: kolom JENIS tidak memuat angka 1-5 '
                + 'dan jumlah kolomnya tidak dikenali.');
            return;
        }

        let barisSoal = semuaSel;
        const judul = barisSoal[0].map(td => teks(td).toLowerCase());

        if (judul.some(t => t === 'no' || t.startsWith('no '))) {
            barisSoal = barisSoal.slice(1);
        }

        if (jenis === 1 || jenis === 2) {
            bacaBlokPilihan(barisSoal, jenis, hasil);
        } else if (jenis === 3) {
            bacaBlokMenjodohkan(barisSoal, hasil);
        } else {
            bacaBarisIsian(barisSoal, jenis, hasil);
        }
    }

    function deteksiJenis(semuaSel) {
        // Kolom indeks 2 = JENIS pada semua bentuk tabel template.
        for (let i = 0; i < Math.min(semuaSel.length, 8); i++) {
            const j = jenisDari(semuaSel[i][2]);
            if (j !== null) return j;
        }

        // Dokumen tanpa angka JENIS: tebak dari lebar kolom template
        // (9 = menjodohkan, 6 = PG/PGK, 4 = isian/esai).
        const lebar = Math.max(...semuaSel.map(sel => sel.length));

        return lebar >= 9 ? 3 : lebar === 6 ? 1 : lebar === 4 ? 4 : null;
    }

    function simpanButir(hasil, jenis, nomor, butir) {
        hasil.soal[jenis] = hasil.soal[jenis] || {};
        hasil.ringkas[jenis] = hasil.ringkas[jenis] || { jumlah: 0, tanpaKunci: 0 };

        if (Object.prototype.hasOwnProperty.call(hasil.soal[jenis], String(nomor))) {
            hasil.peringatan.push('Nomor ' + nomor + ' ganda pada ' + LABEL_JENIS[jenis] + ' — butir kedua dilewati.');
            return false;
        }

        hasil.soal[jenis][nomor] = butir;
        hasil.ringkas[jenis].jumlah++;
        if (!kunciTerisi(butir.kunci)) hasil.ringkas[jenis].tanpaKunci++;

        return true;
    }

    function kunciTerisi(kunci) {
        if (Array.isArray(kunci)) return kunci.length > 0;
        if (kunci && typeof kunci === 'object') return Object.keys(kunci).length > 0;
        return String(kunci || '').trim() !== '';
    }

    // Sel NO/SOAL/JENIS pada template digabung secara vertikal dan mammoth membuang
    // (menjodohkan), baris sisanya hanya menyisakan kolom ekornya. Karena itu ekor
    // dibaca dari kanan dan baris bernomor sama dirakit menjadi satu butir.
    function bacaBlokPilihan(semuaSel, jenis, hasil) {
        let aktif = null;

        const tutup = () => {
            if (!aktif) return;

            if (aktif.butir.soal === '' && !aktif.bergambar) {
                hasil.kosong++;
            } else if (jenis === 1 && aktif.butir.kunci.length > 1) {
                hasil.peringatan.push('No. ' + aktif.nomor + ' (Pilihan Ganda) punya '
                    + aktif.butir.kunci.length + ' kunci; hanya "' + aktif.butir.kunci[0] + '" yang dipakai.');
                aktif.butir.kunci = [aktif.butir.kunci[0]];
                simpanButir(hasil, jenis, aktif.nomor, aktif.butir);
            } else {
                simpanButir(hasil, jenis, aktif.nomor, aktif.butir);
            }

            aktif = null;
        };

        semuaSel.forEach(sel => {
            if (sel.length < 3) {
                hasil.barisDilewati++;
                return;
            }

            const ekor = sel.slice(-3);
            const kepala = sel.slice(0, Math.max(0, sel.length - 3));
            const nomor = kepala.length ? nomorDari(kepala[0]) : null;

            if (nomor !== null && (!aktif || aktif.nomor !== nomor)) {
                tutup();
                aktif = { nomor, butir: { soal: '', opsi: {}, kunci: [] }, bergambar: false };
            }

            if (!aktif) {
                hasil.barisDilewati++;
                return;
            }

            if (kepala.length && aktif.butir.soal === '') {
                aktif.butir.soal = isiHtml(kepala[1]);
                aktif.bergambar = punyaGambar(kepala[1]);
            }

            const huruf = teks(ekor[0]).charAt(0).toUpperCase();

            if (/^[A-Z]$/.test(huruf)) {
                aktif.butir.opsi[huruf] = isiHtml(ekor[1]);

                if (/^v$/i.test(teks(ekor[2]))) aktif.butir.kunci.push(huruf);

                if (jenis === 1 && huruf > 'E') {
                    hasil.peringatan.push('No. ' + aktif.nomor
                        + ' (Pilihan Ganda) memakai opsi "' + huruf + '"; hanya A-E yang tersimpan di bank soal.');
                }
            }
        });

        tutup();
    }

    function bacaBlokMenjodohkan(semuaSel, hasil) {
        let aktif = null;

        const tutup = () => {
            if (!aktif) return;

            if (aktif.butir.soal === '' && !aktif.bergambar) {
                hasil.kosong++;
            } else if (Object.keys(aktif.butir.baris).length === 0 || Object.keys(aktif.butir.kolom).length === 0) {
                hasil.peringatan.push('No. ' + aktif.nomor + ' (Menjodohkan) tanpa daftar baris/kolom; dilewati.');
            } else {
                simpanButir(hasil, 3, aktif.nomor, aktif.butir);
            }

            aktif = null;
        };

        semuaSel.forEach(sel => {
            if (sel.length < 6) {
                hasil.barisDilewati++;
                return;
            }

            const ekor = sel.slice(-6);
            const kepala = sel.slice(0, Math.max(0, sel.length - 6));
            const nomor = kepala.length ? nomorDari(kepala[0]) : null;

            if (nomor !== null && (!aktif || aktif.nomor !== nomor)) {
                tutup();
                aktif = { nomor, butir: { soal: '', baris: {}, kolom: {}, kunci: {} }, bergambar: false };
            }

            if (!aktif) {
                hasil.barisDilewati++;
                return;
            }

            if (kepala.length && aktif.butir.soal === '') {
                aktif.butir.soal = isiHtml(kepala[1]);
                aktif.bergambar = punyaGambar(kepala[1]);
            }

            const kodeBaris = teks(ekor[0]);
            const kodeKolom = teks(ekor[2]);

            if (/^kode$/i.test(kodeBaris) || /^kode$/i.test(kodeKolom)) {
                return; // baris sub-judul KODE | NAMA BARIS | KODE | NAMA KOLOM | ...
            }

            if (kodeBaris !== '' && isiHtml(ekor[1]) !== '') aktif.butir.baris[kodeBaris] = isiHtml(ekor[1]);
            if (kodeKolom !== '' && isiHtml(ekor[3]) !== '') aktif.butir.kolom[kodeKolom] = isiHtml(ekor[3]);

            if (teks(ekor[4]) !== '' && teks(ekor[5]) !== '') {
                aktif.butir.kunci[teks(ekor[4])] = teks(ekor[5]);
            }
        });

        tutup();
    }

    function bacaBarisIsian(semuaSel, jenis, hasil) {
        semuaSel.forEach(sel => {
            if (sel.length < 4) {
                hasil.barisDilewati++;
                return;
            }

            const nomor = nomorDari(sel[0]);

            if (nomor === null) {
                hasil.barisDilewati++;
                return;
            }

            const isi = isiHtml(sel[1]);

            // Baris bernomor tanpa isi = tempat kosong pada template, bukan baris rusak.
            if (isi === '' && !punyaGambar(sel[1])) {
                hasil.kosong++;
                return;
            }

            // Kunci isian/esai dibandingkan sebagai teks polos oleh ScoringService.
            simpanButir(hasil, jenis, nomor, { soal: isi, kunci: teks(sel[3]) });
        });
    }

    function kartuAnalisa(hasil) {
        const total = hitungTotalFrom(hasil);
        const baris = Object.keys(LABEL_JENIS).map(j => {
            const r = hasil.ringkas[j] || { jumlah: 0, tanpaKunci: 0 };
            return '<tr><td>' + LABEL_JENIS[j] + '</td><td class="text-center">' + r.jumlah
                + '</td><td class="text-center">' + r.tanpaKunci + '</td></tr>';
        }).join('');

        const peringatan = hasil.peringatan.slice(0, 8)
            .map(p => '<li class="text-amber-800"><i class="bi bi-exclamation-triangle-fill mr-1"></i>' + escapeHtml(p) + '</li>')
            .join('');
        const sisa = hasil.peringatan.length > 8
            ? '<li class="text-slate-500">… ' + (hasil.peringatan.length - 8) + ' peringatan lainnya tidak ditampilkan.</li>'
            : '';

        return `
        <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3 shadow-sm" role="status">
            <h6 class="mb-2 font-bold"><i class="bi bi-clipboard2-data mr-2 text-primary-600"></i>Hasil Analisa Preview</h6>
            <div class="grid grid-cols-12 items-start gap-3">
                <div class="col-span-12 md:col-span-5">
                    <div class="mb-1 flex justify-between font-bold"><span>Total butir terbaca</span><span>${total}</span></div>
                    <div class="mb-1 flex justify-between text-slate-500"><span>Baris dilewati</span><span>${hasil.barisDilewati}</span></div>
                    ${hasil.kosong
                        ? '<div class="mb-1 flex justify-between text-amber-700"><span>Baris bernomor tanpa isi (dibiarkan)</span><span>' + hasil.kosong + '</span></div>'
                        : ''}
                    <table class="mb-0 w-full border-collapse bg-white text-[0.78rem] [&_th]:border [&_th]:border-slate-300 [&_th]:px-1.5 [&_th]:py-1 [&_td]:border [&_td]:border-slate-300 [&_td]:px-1.5 [&_td]:py-1">
                        <thead class="bg-slate-100"><tr><th>Jenis</th><th class="text-center">Butir</th><th class="text-center">Tanpa Kunci</th></tr></thead>
                        <tbody>${baris}</tbody>
                    </table>
                </div>
                <div class="col-span-12 md:col-span-7">
                    ${hasil.peringatan.length
                        ? '<ul class="mb-2 list-none space-y-0.5 text-[0.82rem]">' + peringatan + sisa + '</ul>'
                        : '<p class="mb-1 text-emerald-600"><i class="bi bi-check-circle-fill mr-1"></i>Tidak ada masalah format yang ditemukan.</p>'}
                    <p class="mb-0 text-[0.78rem] text-slate-500">
                        Butir tanpa kunci tetap diimpor dan bisa dilengkapi lewat editor. Nomor soal mengikuti kolom NO pada dokumen,
                        per jenis soal.
                    </p>
                </div>
            </div>
        </div>`;
    }

    function hitungTotalFrom(hasil) {
        return Object.values(hasil.ringkas).reduce((a, b) => a + b.jumlah, 0);
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    /* ------------------------------------------------------------------ */

    function kirimKeDatabase() {
        const total = hitungTotalFrom(hasilBaca);

        if (!total) {
            Swal.fire('Perhatian',
                'Silakan pilih file Word dan tunggu sampai pratinjau terbaca sebelum menyimpan.', 'warning');
            return;
        }

        const isReplace = document.getElementById('replaceExisting').checked;
        const rincian = Object.keys(LABEL_JENIS)
            .filter(j => hasilBaca.ringkas[j] && hasilBaca.ringkas[j].jumlah)
            .map(j => LABEL_JENIS[j] + ': ' + hasilBaca.ringkas[j].jumlah)
            .join(' · ');

        Swal.fire({
            title: 'Simpan Soal ke Database?',
            html: '<div class="text-left">'
                + '<p class="mb-1">' + total + ' butir akan ' + (isReplace ? 'menggantikan seluruh soal di bank ini.' : 'ditambahkan ke paket ini.') + '</p>'
                + '<small class="text-slate-500">' + escapeHtml(rincian) + '</small>'
                + '</div>',
            icon: isReplace ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Simpan',
            cancelButtonText: 'Batal'
        }).then(async (res) => {
            if (!res.isConfirmed) return;

            const btn = elBtn();
            btn.disabled = true;
            const label = document.getElementById('btnUploadDbLabel');
            const labelLama = label.textContent;
            label.innerHTML = '<span class="mr-1 inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white align-[-0.125em]"></span> Mengunggah...';

            Swal.fire({
                title: 'Mengimpor Soal',
                text: 'Jangan tutup halaman ini sampai selesai.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });

            try {
                const respons = await fetch(IMPORT_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        id_bank: BANK_ID,
                        replace: isReplace,
                        soal: hasilBaca.soal
                    })
                });

                const data = await respons.json().catch(() => ({}));

                if (respons.ok && data.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Diimpor',
                        text: data.message || 'Butir soal berhasil disimpan ke database.',
                        confirmButtonText: 'Kembali ke Daftar Bank'
                    });
                    window.location.href = BACK_URL;
                    return;
                }

                Swal.fire('Gagal Import', pesanGagal(respons, data), 'error');
            } catch (err) {
                console.error(err);
                Swal.fire('Kesalahan Jaringan',
                    'Terjadi kesalahan saat mengunggah data. Periksa koneksi lalu coba lagi.', 'error');
            }

            label.textContent = labelLama;
            btn.disabled = false;
        });
    }

    function pesanGagal(respons, data) {
        if (data && data.message) return data.message;

        if (respons.status === 422 && data && data.errors) {
            const pertama = Object.values(data.errors)[0];
            return Array.isArray(pertama) ? pertama[0] : String(pertama);
        }

        return 'Server menolak data impor (HTTP ' + respons.status + ').';
    }
</script>
@endpush
