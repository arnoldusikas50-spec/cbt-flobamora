@extends('layouts.cbt_student')

@section('title')
    {{ $praktik->judul }}
@endsection

@php
    $awasi = ['fullscreen' => (bool) $praktik->wajib_fullscreen, 'tab' => (bool) $praktik->batas_tab_browser, 'salin' => (bool) $praktik->batas_copy_paste, 'tangkap' => (bool) $praktik->batas_screenshot];
    $terimaBerkas = $batas['extensions'] === [] ? '' : 'accept=".'.implode(',.', $batas['extensions']).'"';
    $jenisDiterima = $batas['extensions'] === [] ? '' : '· jenis yang diterima: '.implode(', ', $batas['extensions']);
@endphp

@section('header-right')
    <div id="timer"
         class="hidden items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-900 text-white font-mono text-sm font-bold">
        <i class="ri ri-timer-line"></i><span id="timerIsi">-</span>
    </div>
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-5">
    <div id="peringatanWaktu" class="hidden px-4 py-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-800 text-sm font-bold">
        <i class="ri ri-error-warning-fill mr-1"></i> Waktu tinggal 5 menit. Segera kumpulkan jawaban Anda.
    </div>

    <div id="peringatanLayar" class="hidden px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold">
        Ujian ini wajib layar penuh. <button type="button" id="btnLayarPenuh" class="underline font-bold">Aktifkan layar penuh</button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <p class="text-xs font-bold uppercase tracking-wider text-indigo-600">{{ $praktik->mapel?->name ?? 'Ujian Praktik' }}</p>
        <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $praktik->judul }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">
            {{ $praktik->durasi_menit > 0 ? 'Durasi '.$praktik->durasi_menit.' menit' : 'Tanpa batas waktu' }}
            · dimulai {{ $hasil->waktu_mulai?->translatedFormat('H:i') }}
            · <span id="statusDraft" class="font-semibold text-emerald-600">tersimpan</span>
        </p>

        @if($praktik->instruksi)
            <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="text-sm text-slate-700 prose prose-sm max-w-none">{!! $praktik->instruksi !!}</div>
            </div>
        @endif
    </div>

    <form id="formJawaban" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4" onsubmit="return false">
        @if($praktik->jenis_praktik === 'coding')
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1" for="bahasa_pemrograman">Bahasa pemrograman</label>
                <select id="bahasa_pemrograman" name="bahasa_pemrograman" class="w-full sm:w-56 rounded-xl border-slate-300 text-sm">
                    <option value="">— pilih —</option>
                    @foreach(config('cbt.praktik.bahasa_pemrograman') as $bahasa)
                        <option value="{{ $bahasa }}" @selected($hasil->bahasa_pemrograman === $bahasa)>{{ $bahasa }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1" for="kode_jawaban">Kode jawaban</label>
                <textarea id="kode_jawaban" name="kode_jawaban" rows="16" spellcheck="false"
                          class="w-full rounded-xl border-slate-300 font-mono text-xs leading-relaxed">{{ old('kode_jawaban', $hasil->kode_jawaban) }}</textarea>
            </div>
        @elseif($praktik->jenis_praktik === 'simulasi')
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1" for="url_simulasi">Tautan hasil simulasi</label>
                <input type="url" id="url_simulasi" name="url_simulasi" maxlength="500" placeholder="https://"
                       value="{{ old('url_simulasi', $hasil->url_simulasi) }}"
                       class="w-full rounded-xl border-slate-300 text-sm">
                <p class="mt-1 text-[11px] text-slate-500">Hanya tautan http/https yang diterima.</p>
            </div>
        @endif

        @if(! in_array($praktik->jenis_praktik, ['coding', 'simulasi'], true))
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1" for="jawaban_teks">Jawaban / laporan praktik</label>
                <textarea id="jawaban_teks" name="jawaban_teks" rows="10"
                          class="w-full rounded-xl border-slate-300 text-sm leading-relaxed">{{ old('jawaban_teks', $hasil->jawaban_teks) }}</textarea>
            </div>
        @endif

        @if(in_array($praktik->jenis_praktik, ['upload_file', 'mixed'], true))
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1" for="berkas">Berkas pengumpulan</label>
                <input type="file" id="berkas"
                       {!! $terimaBerkas !!}
                       class="block w-full text-sm text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-xs file:font-bold">
                <p class="mt-1 text-[11px] text-slate-500">
                    Maksimal {{ round($batas['max_size'] / 1048576, 1) }} MB {{ $jenisDiterima }}
                </p>

                <ul id="daftarBerkas" class="mt-3 space-y-2">
                    @foreach($berkas as $file)
                        <li class="flex items-center justify-between gap-3 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm"
                            data-berkas="{{ $file->id }}">
                            <span class="min-w-0 truncate">
                                <i class="ri ri-attachment-line text-slate-400 mr-1"></i>{{ $file->nama_file_asli }}
                                <span class="text-xs text-slate-500">({{ number_format($file->ukuran_file / 1048576, 2) }} MB)</span>
                            </span>
                            <button type="button" class="hapusBerkas text-xs font-bold text-red-600 hover:underline" data-id="{{ $file->id }}">Hapus</button>
                        </li>
                    @endforeach
                </ul>
                <p id="kosongBerkas" class="mt-2 text-xs text-slate-400 @if($berkas->isNotEmpty()) hidden @endif">Belum ada berkas yang diunggah.</p>
            </div>
        @endif

        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1" for="catatan_siswa">Catatan untuk guru (opsional)</label>
            <textarea id="catatan_siswa" name="catatan_siswa" rows="3" maxlength="5000"
                      class="w-full rounded-xl border-slate-300 text-sm">{{ old('catatan_siswa', $hasil->catatan_siswa) }}</textarea>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button type="button" id="btnDraft"
                    class="px-4 py-2.5 rounded-xl text-sm font-bold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 transition">
                <i class="ri ri-save-line mr-1"></i>Simpan Draf
            </button>
            <button type="button" id="btnSubmit"
                    class="px-5 py-2.5 rounded-xl text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition">
                <i class="ri ri-send-plane-line mr-1"></i>Kumpulkan Jawaban
            </button>
            <a href="{{ route('cbt.praktik_siswa.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700">Daftar ujian</a>
        </div>
    </form>

    @if($rubriks->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-2">Bobot penilaian</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($rubriks as $rubrik)
                    <span class="px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-600">
                        {{ $rubrik->nama_kriteria }} · {{ (float) $rubrik->bobot_persen }}%
                    </span>
                @endforeach
            </div>
        </div>
    @endif
</div>

<script type="application/json" id="konfigurasi">
{
    "praktikId": @json($praktik->id),
    "hasilId": @json($hasil->id),
    "sisaWaktu": @json($sisaWaktu),
    "durasiDetik": @json((int) $praktik->durasi_menit * 60),
    "awasi": @json($awasi),
    "url": {
        "draft": @json(route('cbt.praktik_siswa.draft')),
        "submit": @json(route('cbt.praktik_siswa.submit', $praktik->id)),
        "autoSubmit": @json(route('cbt.praktik_siswa.auto_submit', $praktik->id)),
        "waktu": @json(route('cbt.praktik_siswa.waktu', $praktik->id)),
        "aktivitas": @json(route('cbt.praktik_siswa.aktivitas')),
        "berkas": @json(route('cbt.praktik_siswa.berkas.store')),
        "hapusBerkas": @json(url('cbt/praktik-siswa/berkas')),
        "daftar": @json(route('cbt.praktik_siswa.index')),
        "hasil": @json(route('cbt.praktik_siswa.hasil', $praktik->id))
    }
}
</script>
@endsection

@push('scripts')
<script>
(function () {
    const konfigurasi = JSON.parse(document.getElementById('konfigurasi').textContent);
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const status = document.getElementById('statusDraft');
    const timer = document.getElementById('timer');
    const timerIsi = document.getElementById('timerIsi');
    const peringatanWaktu = document.getElementById('peringatanWaktu');
    const peringatanLayar = document.getElementById('peringatanLayar');
    const kolom = ['jawaban_teks', 'kode_jawaban', 'url_simulasi', 'catatan_siswa', 'bahasa_pemrograman'];
    const sisaAwal = konfigurasi.sisaWaktu === null ? null : Number(konfigurasi.sisaWaktu);
    let sisa = sisaAwal;
    let sedangProses = false;
    let perluDisimpan = false;

    function beritahu(pesan, ikon = 'warning') {
        if (typeof window.cbtAlert === 'function') {
            return window.cbtAlert(pesan, { icon: ikon, okText: 'Mengerti' });
        }
        if (typeof Swal !== 'undefined') {
            return Swal.fire({ text: pesan, icon: ikon, confirmButtonColor: '#0b5fef', confirmButtonText: 'Mengerti' });
        }
    }

    async function tanya(pesan, teksYa = 'Ya, lanjutkan') {
        if (typeof window.cbtConfirm === 'function') {
            return await window.cbtConfirm(pesan, { icon: 'question', okText: teksYa });
        }
        if (typeof Swal === 'undefined') return false;

        const hasil = await Swal.fire({
            text: pesan,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0b5fef',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: teksYa,
            cancelButtonText: 'Batal',
            reverseButtons: true,
        });

        return hasil.isConfirmed;
    }

    function kirim(url, payload, adalahJson = true) {
        return fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
                ...(adalahJson ? { 'Content-Type': 'application/json' } : {}),
            },
            body: adalahJson ? JSON.stringify(payload) : payload,
        }).then(async (respons) => ({ ok: respons.ok, status: respons.status, data: await respons.json() }));
    }

    function tandai(text) {
        if (status) status.textContent = text;
    }

    function nilaiForm() {
        const isi = {};

        kolom.forEach((nama) => {
            const elemen = document.getElementsByName(nama)[0];

            if (elemen) isi[nama] = elemen.value;
        });

        return isi;
    }

    async function simpanDraf(paksa = false) {
        if (sedangProses || (! perluDisimpan && ! paksa)) return;

        sedangProses = true;
        tandai('menyimpan…');

        const { ok, data } = await kirim(konfigurasi.url.draft, {
            praktik_id: konfigurasi.praktikId,
            hasil_id: konfigurasi.hasilId,
            ...nilaiForm(),
        });

        sedangProses = false;

        if (ok && data.success) {
            perluDisimpan = false;
            tandai('tersimpan ' + new Date().toLocaleTimeString('id-ID'));

            return;
        }

        tandai('belum tersimpan');
        data.message && console.warn(data.message);
    }

    async function catatAktivitas(tipe, detail = {}) {
        try {
            await kirim(konfigurasi.url.aktivitas, {
                praktik_id: konfigurasi.praktikId,
                tipe_aktivitas: tipe,
                detail,
            });
        } catch (error) {
            console.warn('aktivitas gagal dicatat', error);
        }
    }

    function format(detik) {
        const t = Math.max(0, Math.floor(detik));

        return [Math.floor(t / 60), t % 60].map((n) => String(n).padStart(2, '0')).join(':');
    }

    async function tutupKarenaWaktu() {
        hentikanSemua();
        const { data } = await kirim(konfigurasi.url.autoSubmit, {});
        window.location.assign(data.redirect || konfigurasi.url.daftar);
    }

    function mulaiTimer() {
        if (sisa === null) return;

        timer?.classList.remove('hidden');
        timer?.classList.add('flex');
        timerIsi.textContent = format(sisa);

        let id = null;

        id = setInterval(() => {
            sisa -= 1;
            timerIsi.textContent = format(sisa);

            if (sisa <= 300) peringatanWaktu?.classList.remove('hidden');

            if (sisa <= 0) {
                clearInterval(id);
                tutupKarenaWaktu();
            }
        }, 1000);

        return id;
    }

    async function sinkronWaktu() {
        try {
            const respons = await fetch(konfigurasi.url.waktu, { headers: { Accept: 'application/json' } });
            const data = await respons.json();

            if (! respons.ok || ! data.success) {
                if (data.ended) await tutupKarenaWaktu();

                return;
            }

            if (data.sisa_waktu !== null && data.sisa_waktu !== undefined) {
                sisa = Number(data.sisa_waktu);
                timerIsi.textContent = format(sisa);
            }

            if (data.warning) peringatanWaktu?.classList.remove('hidden');
        } catch (error) {
            console.warn('sinkronisasi waktu terputus', error);
        }
    }

    function awasiLayar() {
        if (! konfigurasi.awasi.fullscreen) return;

        const cek = () => {
            const penuh = Boolean(document.fullscreenElement);
            peringatanLayar?.classList.toggle('hidden', penuh);

            return penuh;
        };

        document.getElementById('btnLayarPenuh')?.addEventListener('click', () => {
            document.documentElement.requestFullscreen?.().catch(() => cek());
            setTimeout(cek, 300);
        });

        document.addEventListener('fullscreenchange', () => {
            if (! cek()) catatAktivitas('keluar_fullscreen', { waktu: new Date().toISOString() });
        });

        cek();
    }

    function awasiSalin() {
        if (! konfigurasi.awasi.salin) return;

        ['copy', 'cut', 'paste'].forEach((aksi) => {
            document.addEventListener(aksi, (peristiwa) => {
                peristiwa.preventDefault();
                catatAktivitas('copy_paste', { aksi });
            });
        });
    }

    function awasiTab() {
        if (! konfigurasi.awasi.tab) return;

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) catatAktivitas('buka_tab_baru', { waktu: new Date().toISOString() });
        });
    }

    function unggahBerkas(input) {
        input.addEventListener('change', async () => {
            if (! input.files.length) return;

            const muat = new FormData();
            muat.append('praktik_id', konfigurasi.praktikId);
            muat.append('hasil_id', konfigurasi.hasilId);
            muat.append('berkas', input.files[0]);

            tandai('mengunggah berkas…');

            const { ok, data } = await kirim(konfigurasi.url.berkas, muat, false);

            if (! ok || ! data.success) {
                tandai('berkas gagal diunggah');
                beritahu(data.message || 'Berkas gagal diunggah.');
                input.value = '';

                return;
            }

            const daftar = document.getElementById('daftarBerkas');
            const baris = document.createElement('li');
            baris.className = 'flex items-center justify-between gap-3 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-sm';
            baris.dataset.berkas = data.data.id;
            baris.innerHTML = '<span class="min-w-0 truncate"></span>'
                + '<button type="button" class="hapusBerkas text-xs font-bold text-red-600 hover:underline" data-id="' + data.data.id + '">Hapus</button>';
            baris.firstElementChild.textContent = data.data.nama_file + ' (' + (data.data.ukuran / 1048576).toFixed(2) + ' MB)';
            daftar.append(baris);
            document.getElementById('kosongBerkas')?.classList.add('hidden');

            input.value = '';
            tandai('tersimpan');
        });
    }

    document.getElementById('daftarBerkas')?.addEventListener('click', async (peristiwa) => {
        const tombol = peristiwa.target.closest('.hapusBerkas');

        if (! tombol || ! (await tanya('Hapus berkas ini?', 'Ya, hapus'))) return;

        const respons = await fetch(konfigurasi.url.hapusBerkas + '/' + tombol.dataset.id, {
            method: 'DELETE',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        });
        const data = await respons.json();

        if (! respons.ok || ! data.success) {
            beritahu(data.message || 'Berkas tidak dapat dihapus.');

            return;
        }

        tombol.closest('[data-berkas]')?.remove();
    });

    document.querySelectorAll('#formJawaban [name]').forEach((elemen) => {
        elemen.addEventListener('input', () => {
            perluDisimpan = true;
            tandai('perubahan belum disimpan');
        });
    });

    document.getElementById('btnDraft')?.addEventListener('click', () => simpanDraf(true));

    document.getElementById('btnSubmit')?.addEventListener('click', async () => {
        if (sedangProses) return;

        if (! (await tanya('Jawaban yang sudah dikumpulkan tidak bisa diubah lagi. Lanjutkan?', 'Ya, kumpulkan'))) return;

        const tombol = document.getElementById('btnSubmit');
        tombol.disabled = true;

        const { ok, data } = await kirim(konfigurasi.url.submit, {
            praktik_id: konfigurasi.praktikId,
            hasil_id: konfigurasi.hasilId,
            ...nilaiForm(),
        });

        tombol.disabled = false;

        if (! ok || ! data.success) {
            beritahu(data.message || 'Jawaban tidak dapat dikumpulkan.');

            return;
        }

        hentikanSemua();
        window.location.assign(data.redirect || konfigurasi.url.daftar);
    });

    function hentikanSemua() {
        berjal.forEach((id) => clearInterval(id));
        berjal.length = 0;
    }

    const berjal = [
        mulaiTimer(),
        setInterval(sinkronWaktu, 30000),
        setInterval(simpanDraf, 30000),
    ].filter(Boolean);

    const inputBerkas = document.getElementById('berkas');
    if (inputBerkas) unggahBerkas(inputBerkas);

    awasiLayar();
    awasiSalin();
    awasiTab();
}());
</script>
@endpush
