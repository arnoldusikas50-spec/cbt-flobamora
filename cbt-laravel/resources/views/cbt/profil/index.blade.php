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
@endphp

<div x-data="{ activeTab: '{{ $tabAktif }}' }">
    <div class="cbt-card mb-0" style="border-radius:var(--card-radius) var(--card-radius) 0 0;border-bottom:none;">
        <div class="cbt-card-body py-2 px-3">
            <div class="flex flex-wrap border-b" style="gap:.25rem;">
                @foreach ($tab as $item)
                    <button type="button" @click="activeTab='{{ $item['key'] }}'"
                            class="btn btn-sm inline-flex items-center gap-1.5 pb-2 px-3 rounded-none"
                            :class="activeTab==='{{ $item['key'] }}' ? 'font-bold' : 'text-slate-500'"
                            :style="activeTab==='{{ $item['key'] }}' ? 'border-bottom:2px solid var(--cbt-blue-light);color:var(--cbt-blue);' : 'border-bottom:2px solid transparent;'">
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span style="font-size:.78rem;">{{ $item['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    @if (! $isGuru)
        <div class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
            <div class="cbt-card-body">
                <div class="cbt-alert cbt-alert-info mb-0" role="alert">
                    <i class="bi bi-info-circle"></i>
                    Akun ini bukan peran guru, jadi biodata master, foto, tanda tangan, dan dokumen
                    tidak dikelola dari halaman ini. Gunakan tab <strong>Keamanan Akun</strong> untuk
                    mengganti nama pengguna dan password.
                </div>
            </div>
        </div>
    @endif

    {{-- ── TAB 1: IDENTITAS ─────────────────────────────────────────────────── --}}
    @if ($isGuru)
        <form method="POST" action="{{ route('cbt.profil.identitas') }}"
              x-show="activeTab==='identitas'" class="cbt-card mb-4"
              style="border-top-left-radius:0;border-top-right-radius:0;">
            @csrf
            <div class="cbt-card-header">
                <h4 class="card-title"><i class="bi bi-person-vcard"></i> Identitas &amp; Biodata</h4>
            </div>
            <div class="cbt-card-body">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 md:col-span-6">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" required maxlength="150"
                               value="{{ old('name', $guru?->name ?? $user->name) }}" class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" maxlength="150"
                               value="{{ old('email', $guru?->email ?? $user->email) }}" class="form-control">
                        <div class="form-text">Ubah email di sini juga mengganti email akun login.</div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="nip" class="form-label">NIP</label>
                        <input id="nip" type="text" value="{{ $guru?->nip ?? '—' }}" class="form-control" disabled>
                        <div class="form-text">Diisi admin/dari sinkron Dapodik.</div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="phone" class="form-label">No. HP</label>
                        <input id="phone" type="text" name="phone" maxlength="25"
                               value="{{ old('phone', $guru?->phone) }}" class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="gender" class="form-label">Jenis Kelamin</label>
                        <select id="gender" name="gender" class="form-select">
                            <option value="">—</option>
                            <option value="L" @selected(old('gender', $guru?->gender) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('gender', $guru?->gender) === 'P')>Perempuan</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="religion" class="form-label">Agama</label>
                        <input id="religion" type="text" name="religion" maxlength="30"
                               value="{{ old('religion', $guru?->religion) }}" class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="birth_place" class="form-label">Tempat Lahir</label>
                        <input id="birth_place" type="text" name="birth_place" maxlength="100"
                               value="{{ old('birth_place', $guru?->birth_place) }}" class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label for="birth_date" class="form-label">Tanggal Lahir</label>
                        <input id="birth_date" type="date" name="birth_date" class="form-control"
                               value="{{ old('birth_date', $guru?->birth_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-span-12">
                        <label for="address" class="form-label">Alamat</label>
                        <textarea id="address" name="address" rows="3" maxlength="2000" class="form-control">{{ old('address', $guru?->address) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="cbt-card-footer d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
            </div>
        </form>
    @endif

    {{-- ── TAB 2: BERKAS (foto, ttd, dokumen) ───────────────────────────────── --}}
    @if ($isGuru)
        <div x-show="activeTab==='berkas'" class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
            <div class="cbt-card-header">
                <h4 class="card-title"><i class="bi bi-folder2-open"></i> Foto, Tanda Tangan &amp; Dokumen</h4>
            </div>
            <div class="cbt-card-body">
                <div class="row g-4">
                    <div class="col-lg-4">
                        <h6 class="fw-semibold mb-3">Foto Profil</h6>
                        <div class="border rounded-3 p-3 text-center mb-3">
                            @if ($foto)
                                <img src="{{ $foto }}" alt="Foto profil" class="rounded-circle"
                                     style="width:140px;height:140px;object-fit:cover;">
                            @else
                                <i class="bi bi-person-circle text-secondary" style="font-size:5rem;"></i>
                                <p class="small text-muted mb-0">Belum ada foto</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('cbt.profil.foto.unggah') }}" enctype="multipart/form-data" class="mb-2">
                            @csrf
                            <input type="file" name="berkas" class="form-control form-control-sm mb-2"
                                   accept=".{{ implode(',.', $batas['foto']['extensions']) }}" required>
                            <div class="form-text mb-2">
                                {{ implode(', ', $batas['foto']['extensions']) }} · maks {{ $batas['foto']['max_kb'] }} KB.
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-upload"></i> Unggah Foto</button>
                        </form>
                        @if ($guru?->photo)
                            <form method="POST" action="{{ route('cbt.profil.foto.hapus') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i> Hapus Foto</button>
                            </form>
                        @endif
                    </div>

                    <div class="col-lg-4">
                        <h6 class="fw-semibold mb-3">Tanda Tangan Digital</h6>
                        <div class="border rounded-3 p-2 mb-2" style="background:#fbfbfd;">
                            <canvas id="ttdCanvas" width="300" height="130"
                                    style="width:100%;touch-action:none;cursor:crosshair;background:#fff;border-radius:8px;"></canvas>
                        </div>
                        <div class="d-flex gap-2 mb-3">
                            <button type="button" id="ttdBersih" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eraser"></i> Bersihkan</button>
                        </div>
                        <form method="POST" action="{{ route('cbt.profil.tanda_tangan') }}" id="formTtd">
                            @csrf
                            <input type="hidden" name="data_uri" id="ttdData" value="">
                            <button type="submit" class="btn btn-sm btn-primary w-100 mb-2"><i class="bi bi-pen"></i> Simpan TTD</button>
                        </form>
                        @if ($guru?->signature)
                            <div class="border rounded-3 p-2 text-center mb-2">
                                <img src="{{ $tandaTangan }}" alt="Tanda tangan tersimpan" style="max-height:60px;">
                            </div>
                            <form method="POST" action="{{ route('cbt.profil.tanda_tangan') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i> Hapus TTD</button>
                            </form>
                        @endif
                    </div>

                    <div class="col-lg-4">
                        <h6 class="fw-semibold mb-3">Dokumen Pribadi</h6>
                        <form method="POST" action="{{ route('cbt.profil.dokumen.unggah') }}" enctype="multipart/form-data" class="mb-3">
                            @csrf
                            <select name="kelompok" class="form-select form-select-sm mb-2">
                                @foreach ($batas['kelompok'] as $kel)
                                    <option value="{{ $kel }}">{{ strtoupper($kel) }}</option>
                                @endforeach
                            </select>
                            <input type="file" name="berkas" class="form-control form-control-sm mb-2" required>
                            <div class="form-text mb-2">
                                {{ implode(', ', $batas['dokumen']['extensions']) }} · maks {{ $batas['dokumen']['max_kb'] }} KB ·
                                kuota {{ $batas['dokumen']['maks'] }} berkas.
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-file-earmark-arrow-up"></i> Unggah Dokumen</button>
                        </form>

                        @forelse ($dokumen as $kelompok => $daftar)
                            <div class="small fw-semibold text-uppercase text-muted mt-2">{{ $kelompok }}</div>
                            @foreach ((array) $daftar as $path)
                                <div class="d-flex align-items-center gap-2 border rounded-3 p-2 mt-1">
                                    <i class="bi bi-file-earmark text-secondary"></i>
                                    <a href="{{ asset($path) }}" target="_blank" rel="noopener"
                                       class="small text-decoration-none flex-grow-1 text-truncate">{{ basename($path) }}</a>
                                    <form method="POST" action="{{ route('cbt.profil.dokumen.hapus') }}" class="m-0">
                                        @csrf
                                        <input type="hidden" name="path" value="{{ $path }}">
                                        <button type="submit" class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-x-circle"></i></button>
                                    </form>
                                </div>
                            @endforeach
                        @empty
                            <p class="small text-muted mb-0">Belum ada dokumen tersimpan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ── TAB: KEAMANAN AKUN ───────────────────────────────────────────────── --}}
    <form method="POST" action="{{ route('cbt.profil.akun') }}" x-show="activeTab==='akun'"
          class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
        @csrf
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-shield-lock"></i> Keamanan Akun</h4>
        </div>
        <div class="cbt-card-body">
            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 md:col-span-4">
                    <label for="username" class="form-label">Nama Pengguna</label>
                    <input id="username" type="text" name="username" maxlength="50" minlength="3"
                           value="{{ old('username', $user->username) }}" class="form-control">
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label for="current_password" class="form-label">Password Saat Ini <span class="text-danger">*</span></label>
                    <input id="current_password" type="password" name="current_password" required
                           autocomplete="current-password" class="form-control">
                </div>
                <div class="col-span-12 md:col-span-4">
                    <label for="new_password" class="form-label">Password Baru</label>
                    <input id="new_password" type="password" name="new_password"
                           minlength="{{ $batas['password_min'] }}" autocomplete="new-password" class="form-control">
                    <div class="form-text">Minimal {{ $batas['password_min'] }} karakter. Kosongkan bila tidak ingin mengganti.</div>
                </div>
            </div>
        </div>
        <div class="cbt-card-footer d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-key"></i> Perbarui Kredensial</button>
        </div>
    </form>

    {{-- ── TAB: KUNCI AI ────────────────────────────────────────────────────── --}}
    @if ($isGuru)
        <form method="POST" action="{{ route('cbt.profil.kunci_gemini') }}" x-show="activeTab==='ai'"
              class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
            @csrf
            <div class="cbt-card-header">
                <h4 class="card-title"><i class="bi bi-robot"></i> Kunci API Gemini</h4>
            </div>
            <div class="cbt-card-body">
                <div class="cbt-alert cbt-alert-info mb-3" role="alert">
                    <i class="bi bi-shield-check"></i>
                    Kunci disimpan terenkripsi dan tidak pernah ditampilkan kembali.
                    {{ $kunciSamaran ? 'Kunci aktif: '.$kunciSamaran : 'Belum ada kunci pribadi — generasi soal memakai kunci sistem.' }}
                </div>
                <label for="api_key" class="form-label">{{ $kunciSamaran ? 'Ganti Kunci API' : 'Kunci API' }}</label>
                <input id="api_key" type="password" name="api_key" maxlength="400" autocomplete="off"
                       class="form-control mb-2" placeholder="AIza...">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" value="1" id="uji" name="uji">
                    <label class="form-check-label small" for="uji">Uji kunci ke layanan Gemini sebelum disimpan</label>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Kunci</button>
                </div>
                @if ($kunciSamaran)
                    <p class="small text-muted mt-3 mb-0">
                        Kosongkan kolom lalu kirim untuk menghapus kunci pribadi dan kembali memakai kunci sistem.
                    </p>
                @endif
            </div>
        </form>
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
                window.alert('Goreskan tanda tangan pada kanvas terlebih dahulu.');
            }
        });
    })();
</script>
@endpush
