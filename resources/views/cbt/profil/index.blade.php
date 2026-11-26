@extends('layouts.cbt_admin')
@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')
@section('page-icon', 'bi-person-circle')
@section('page-subtitle', 'Biodata, foto, tanda tangan digital, dokumen pribadi, dan keamanan akun')

@section('content')
@php
    $isGuru = $user->role === 'guru';
    $tabAktif = request('tab', $isGuru ? 'identitas' : 'akun');
    $tab = array_values(array_filter([
        $isGuru ? ['key' => 'identitas', 'label' => 'Identitas & Biodata', 'icon' => 'bi-person-vcard'] : null,
        $isGuru ? ['key' => 'berkas', 'label' => 'Foto, TTD & Dokumen', 'icon' => 'bi-folder2-open'] : null,
        ['key' => 'akun', 'label' => 'Keamanan Akun', 'icon' => 'bi-shield-lock'],
        $isGuru ? ['key' => 'ai', 'label' => 'Kunci AI Gemini', 'icon' => 'bi-robot'] : null,
    ]));

    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpSm = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpFile = 'block w-full text-sm text-slate-600 file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200';
    $lbl = 'mb-1 block text-sm font-semibold text-slate-700';
    $help = 'mt-1 text-xs text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-sm font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-3 py-2 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnPrimarySm = 'inline-flex w-full items-center justify-center gap-1 rounded-lg bg-primary-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500';
    $btnGhostSm = 'inline-flex items-center justify-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
    $btnDangerSm = 'inline-flex w-full items-center justify-center gap-1 rounded-lg border border-red-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-600 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400';
    $tabBase = 'inline-flex items-center gap-1.5 border-b-2 px-3 pb-2 pt-1.5 text-[0.78rem] font-semibold transition focus:outline-none focus-visible:ring-2';
    $tabOn = 'border-primary-600 text-primary-700 focus-visible:ring-primary-500';
    $tabOff = 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 focus-visible:ring-slate-400';
    $chk = 'h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500';
@endphp

<div x-data="{ activeTab: '{{ $tabAktif }}' }">
    <x-admin::card class="mb-0" style="border-radius:var(--card-radius) var(--card-radius) 0 0;border-bottom:none;" padding="p-0">
        <div class="p-4 px-3 py-2">
            <div class="flex flex-wrap gap-1 border-b border-slate-200">
                @foreach ($tab as $item)
                    <button type="button" @click="activeTab='{{ $item['key'] }}'"
                            class="{{ $tabBase }}"
                            :class="activeTab==='{{ $item['key'] }}' ? '{{ $tabOn }}' : '{{ $tabOff }}'">
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </x-admin::card>

    @if (! $isGuru)
        <x-admin::card class="mb-4" style="border-top-left-radius:0;border-top-right-radius:0;" padding="p-0">
            <div class="p-4">
                <div class="cbt-alert cbt-alert-info mb-0" role="alert">
                    <i class="bi bi-info-circle"></i>
                    Akun ini bukan peran guru, jadi biodata master, foto, tanda tangan, dan dokumen
                    tidak dikelola dari halaman ini. Gunakan tab <strong>Keamanan Akun</strong> untuk
                    mengganti nama pengguna dan password.
                </div>
            </div>
        </x-admin::card>
    @endif

    {{-- ── TAB 1: IDENTITAS ─────────────────────────────────────────────────── --}}
    @if ($isGuru)
        <x-admin::card class="mb-4" x-show="activeTab==='identitas'"
              style="border-top-left-radius:0;border-top-right-radius:0;" padding="p-0">
            <form method="POST" action="{{ route('cbt.profil.identitas') }}">
            @csrf
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-person-vcard"></i> Identitas &amp; Biodata</h4>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 md:col-span-6">
                        <label for="name" class="{{ $lbl }}">Nama Lengkap <span class="text-red-600">*</span></label>
                        <input id="name" type="text" name="name" required maxlength="150"
                               value="{{ old('name', $guru?->name ?? $user->name) }}" class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email" class="{{ $lbl }}">Email</label>
                        <input id="email" type="email" name="email" maxlength="150"
                               value="{{ old('email', $guru?->email ?? $user->email) }}" class="{{ $inp }}">
                        <div class="{{ $help }}">Ubah email di sini juga mengganti email akun login.</div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="nip" class="{{ $lbl }}">NIP</label>
                        <input id="nip" type="text" value="{{ $guru?->nip ?? '—' }}" class="{{ $inp }} cursor-not-allowed opacity-70" disabled>
                        <div class="{{ $help }}">Diisi admin/dari sinkron Dapodik.</div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="phone" class="{{ $lbl }}">No. HP</label>
                        <input id="phone" type="text" name="phone" maxlength="25"
                               value="{{ old('phone', $guru?->phone) }}" class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="gender" class="{{ $lbl }}">Jenis Kelamin</label>
                        <select id="gender" name="gender" class="{{ $inp }}">
                            <option value="">—</option>
                            <option value="L" @selected(old('gender', $guru?->gender) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender', $guru?->gender) === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="religion" class="{{ $lbl }}">Agama</label>
                        <input id="religion" type="text" name="religion" maxlength="30"
                               value="{{ old('religion', $guru?->religion) }}" class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="birth_place" class="{{ $lbl }}">Tempat Lahir</label>
                        <input id="birth_place" type="text" name="birth_place" maxlength="100"
                               value="{{ old('birth_place', $guru?->birth_place) }}" class="{{ $inp }}">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="birth_date" class="{{ $lbl }}">Tanggal Lahir</label>
                        <input id="birth_date" type="date" name="birth_date" class="{{ $inp }}"
                               value="{{ old('birth_date', $guru?->birth_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-span-12">
                        <label for="address" class="{{ $lbl }}">Alamat</label>
                        <textarea id="address" name="address" rows="3" maxlength="2000" class="{{ $inp }}">{{ old('address', $guru?->address) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="border-t border-line px-4 py-3 flex justify-end gap-2">
                <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-save"></i> Simpan Perubahan</button>
            </div>
            </form>
        </x-admin::card>
    @endif

    {{-- ── TAB 2: BERKAS (foto, ttd, dokumen) ───────────────────────────────── --}}
    @if ($isGuru)
        <x-admin::card class="mb-4" x-show="activeTab==='berkas'" style="border-top-left-radius:0;border-top-right-radius:0;" padding="p-0">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-folder2-open"></i> Foto, Tanda Tangan &amp; Dokumen</h4>
            </div>
            <div class="p-4">
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="min-w-0">
                        <h6 class="mb-3 text-sm font-semibold text-slate-800">Foto Profil</h6>
                        <div class="mb-3 rounded-xl border border-slate-200 p-3 text-center">
                            @if ($foto)
                                <img src="{{ $foto }}" alt="Foto profil" class="rounded-full"
                                     style="width:140px;height:140px;object-fit:cover;">
                            @else
                                <i class="bi bi-person-circle text-slate-400" style="font-size:5rem;"></i>
                                <p class="mb-0 text-xs text-slate-500">Belum ada foto</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('cbt.profil.foto.unggah') }}" enctype="multipart/form-data" class="mb-2">
                            @csrf
                            <input type="file" name="berkas" class="{{ $inpFile }} mb-2"
                                   accept=".{{ implode(',.', $batas['foto']['extensions']) }}" required>
                            <div class="{{ $help }} mb-2">
                                {{ implode(', ', $batas['foto']['extensions']) }} · maks {{ $batas['foto']['max_kb'] }} KB.
                            </div>
                            <button type="submit" class="{{ $btnPrimarySm }}"><i class="bi bi-upload"></i> Unggah Foto</button>
                        </form>
                        @if ($guru?->photo)
                            <form method="POST" action="{{ route('cbt.profil.foto.hapus') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="{{ $btnDangerSm }}"><i class="bi bi-trash"></i> Hapus Foto</button>
                            </form>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <h6 class="mb-3 text-sm font-semibold text-slate-800">Tanda Tangan Digital</h6>
                        <div class="mb-2 rounded-xl border border-slate-200 p-2" style="background:#fbfbfd;">
                            <canvas id="ttdCanvas" width="300" height="130"
                                    style="width:100%;touch-action:none;cursor:crosshair;background:#fff;border-radius:8px;"></canvas>
                        </div>
                        <div class="mb-3 flex gap-2">
                            <button type="button" id="ttdBersih" class="{{ $btnGhostSm }}"><i class="bi bi-eraser"></i> Bersihkan</button>
                        </div>
                        <form method="POST" action="{{ route('cbt.profil.tanda_tangan') }}" id="formTtd">
                            @csrf
                            <input type="hidden" name="data_uri" id="ttdData" value="">
                            <button type="submit" class="{{ $btnPrimarySm }} mb-2"><i class="bi bi-pen"></i> Simpan TTD</button>
                        </form>
                        @if ($guru?->signature)
                            <div class="mb-2 rounded-xl border border-slate-200 p-2 text-center">
                                <img src="{{ $tandaTangan }}" alt="Tanda tangan tersimpan" style="max-height:60px;">
                            </div>
                            <form method="POST" action="{{ route('cbt.profil.tanda_tangan') }}">
                                @csrf
                                <button type="submit" class="{{ $btnDangerSm }}"><i class="bi bi-trash"></i> Hapus TTD</button>
                            </form>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <h6 class="mb-3 text-sm font-semibold text-slate-800">Dokumen Pribadi</h6>
                        <form method="POST" action="{{ route('cbt.profil.dokumen.unggah') }}" enctype="multipart/form-data" class="mb-3">
                            @csrf
                            <select name="kelompok" class="{{ $inpSm }} mb-2">
                                @foreach ($batas['kelompok'] as $kel)
                                    <option value="{{ $kel }}">{{ strtoupper($kel) }}</option>
                                @endforeach
                            </select>
                            <input type="file" name="berkas" class="{{ $inpFile }} mb-2" required>
                            <div class="{{ $help }} mb-2">
                                {{ implode(', ', $batas['dokumen']['extensions']) }} · maks {{ $batas['dokumen']['max_kb'] }} KB ·
                                kuota {{ $batas['dokumen']['maks'] }} berkas.
                            </div>
                            <button type="submit" class="{{ $btnPrimarySm }}"><i class="bi bi-file-earmark-arrow-up"></i> Unggah Dokumen</button>
                        </form>

                        @forelse ($dokumen as $kelompok => $daftar)
                            <div class="mt-2 text-xs font-semibold uppercase text-slate-500">{{ $kelompok }}</div>
                            @foreach ((array) $daftar as $path)
                                <div class="mt-1 flex items-center gap-2 rounded-xl border border-slate-200 p-2">
                                    <i class="bi bi-file-earmark text-slate-400"></i>
                                    <a href="{{ asset($path) }}" target="_blank" rel="noopener"
                                       class="min-w-0 flex-1 truncate text-xs text-slate-700 transition hover:text-primary-600 hover:underline">{{ basename($path) }}</a>
                                    <form method="POST" action="{{ route('cbt.profil.dokumen.hapus') }}" class="m-0">
                                        @csrf
                                        <input type="hidden" name="path" value="{{ $path }}">
                                        <button type="submit" class="inline-flex items-center justify-center text-red-600 transition hover:text-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"><i class="bi bi-x-circle"></i></button>
                                    </form>
                                </div>
                            @endforeach
                        @empty
                            <p class="mb-0 text-xs text-slate-500">Belum ada dokumen tersimpan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-admin::card>
    @endif

    {{-- ── TAB: KEAMANAN AKUN ───────────────────────────────────────────────── --}}
    <x-admin::card class="mb-4" x-show="activeTab==='akun'"
          style="border-top-left-radius:0;border-top-right-radius:0;" padding="p-0">
        <form method="POST" action="{{ route('cbt.profil.akun') }}">
        @csrf
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
            <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-shield-lock"></i> Keamanan Akun</h4>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 md:col-span-4">
                    <label for="username" class="{{ $lbl }}">Nama Pengguna</label>
                    <input id="username" type="text" name="username" maxlength="50" minlength="3"
                           value="{{ old('username', $user->username) }}" class="{{ $inp }}">
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label for="current_password" class="{{ $lbl }}">Password Saat Ini <span class="text-red-600">*</span></label>
                    <input id="current_password" type="password" name="current_password" required
                           autocomplete="current-password" class="{{ $inp }}">
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label for="new_password" class="{{ $lbl }}">Password Baru</label>
                    <input id="new_password" type="password" name="new_password"
                           minlength="{{ $batas['password_min'] }}" autocomplete="new-password" class="{{ $inp }}">
                    <div class="{{ $help }}">Minimal {{ $batas['password_min'] }} karakter. Kosongkan bila tidak ingin mengganti.</div>
                </div>
            </div>
        </div>
        <div class="border-t border-line px-4 py-3 flex justify-end gap-2">
            <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-key"></i> Perbarui Kredensial</button>
        </div>
        </form>
    </x-admin::card>

    {{-- ── TAB: KUNCI AI ────────────────────────────────────────────────────── --}}
    @if ($isGuru)
        <x-admin::card class="mb-4" x-show="activeTab==='ai'"
              style="border-top-left-radius:0;border-top-right-radius:0;" padding="p-0">
            <form method="POST" action="{{ route('cbt.profil.kunci_gemini') }}">
            @csrf
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
                <h4 class="flex items-center gap-2 text-sm font-bold text-slate-800"><i class="bi bi-robot"></i> Kunci API Gemini</h4>
            </div>
            <div class="p-4">
                <div class="cbt-alert cbt-alert-info mb-3" role="alert">
                    <i class="bi bi-shield-check"></i>
                    Kunci disimpan terenkripsi dan tidak pernah ditampilkan kembali.
                    {{ $kunciSamaran ? 'Kunci aktif: '.$kunciSamaran : 'Belum ada kunci pribadi — generasi soal memakai kunci sistem.' }}
                </div>
                <label for="api_key" class="{{ $lbl }}">{{ $kunciSamaran ? 'Ganti Kunci API' : 'Kunci API' }}</label>
                <input id="api_key" type="password" name="api_key" maxlength="400" autocomplete="off"
                       class="{{ $inp }} mb-2" placeholder="AIza...">
                <div class="mb-3 flex items-center gap-2">
                    <input class="{{ $chk }}" type="checkbox" value="1" id="uji" name="uji">
                    <label class="text-xs text-slate-600" for="uji">Uji kunci ke layanan Gemini sebelum disimpan</label>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="submit" class="{{ $btnPrimary }}"><i class="bi bi-save"></i> Simpan Kunci</button>
                </div>
                @if ($kunciSamaran)
                    <p class="mb-0 mt-3 text-xs text-slate-500">
                        Kosongkan kolom lalu kirim untuk menghapus kunci pribadi dan kembali memakai kunci sistem.
                    </p>
                @endif
            </div>
            </form>
        </x-admin::card>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const canvas = document.getElementById('ttdCanvas');
        const simpanan = document.getElementById('ttdData');
        if (!canvas || !simpanan) return;

        const ctx = canvas.getContext('2d');
        let menggambar = false;

        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#111827';

        const titik = (e) => {
            const kotak = canvas.getBoundingClientRect();
            const sumber = e.touches ? e.touches[0] : e;

            return {
                x: (sumber.clientX - kotak.left) * (canvas.width / kotak.width),
                y: (sumber.clientY - kotak.top) * (canvas.height / kotak.height),
            };
        };

        const mulai = (e) => {
            e.preventDefault();
            menggambar = true;
            const p = titik(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
        };

        const gerak = (e) => {
            if (!menggambar) return;
            e.preventDefault();
            const p = titik(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        };

        const selesai = () => {
            if (!menggambar) return;
            menggambar = false;
            simpanan.value = canvas.toDataURL('image/png');
        };

        canvas.addEventListener('mousedown', mulai);
        canvas.addEventListener('mousemove', gerak);
        window.addEventListener('mouseup', selesai);
        canvas.addEventListener('touchstart', mulai, { passive: false });
        canvas.addEventListener('touchmove', gerak, { passive: false });
        canvas.addEventListener('touchend', selesai);

        document.getElementById('ttdBersih')?.addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            simpanan.value = '';
        });

        // Form tanpa data_uri berarti "hapus", jadi kirim kanvas kosong dari form
        // utama tidak boleh diam-diam menghapus tanda tangan yang sudah ada.
        document.getElementById('formTtd')?.addEventListener('submit', (e) => {
            if (simpanan.value === '') {
                e.preventDefault();
                window.cbtAlert('Goreskan tanda tangan pada kanvas terlebih dahulu.', {
                    title: 'Tanda Tangan Kosong',
                    icon: 'warning',
                });
            }
        });
    })();
</script>
@endpush
