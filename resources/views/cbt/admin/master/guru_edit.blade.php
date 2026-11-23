@extends('layouts.cbt_admin')
@section('title', 'Edit Profil Guru')
@section('page-title', 'Edit Profil Guru')
@section('page-icon', 'bi-person-gear')
@section('page-subtitle', 'Kelola informasi personal, data biodata, dokumen, dan akses akun')

{{-- Remah lebih pendek dari page-title: roti panjang "Edit Profil Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">Edit Guru</li>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $inpMono = $inp.' font-mono';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-1 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-3 py-1.5 font-bold text-white shadow-xs hover:bg-primary-hover focus-visible:ring-primary';
    $btnPrimarySm = $btnBase.' bg-primary px-2.5 py-1.5 font-bold text-white shadow-xs hover:bg-primary-hover focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-primary';
    $btnGhostSm = $btnBase.' border border-line bg-surface px-2.5 py-1.5 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-primary';
    $tabBase = 'inline-flex items-center gap-1 border-b-2 px-3 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-1';
    $tabOn = 'border-primary text-primary focus-visible:ring-primary';
    $tabOff = 'border-transparent text-slate-500 hover:border-line hover:text-ink-strong focus-visible:ring-primary';
    $badgePill = 'inline-flex items-center rounded-full border px-3 py-1 text-[0.7rem] font-semibold';
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-12 mb-5">
    <!-- Sidebar Profile -->
    <div class="md:col-span-5 xl:col-span-4">
        <x-admin::card class="text-center" padding="p-4">
            <div class="relative mx-auto mb-3" style="width: 140px;">
                @php
                    $foto = $guru->photo ? asset($guru->photo) : asset('assets/img/guru.png');
                @endphp
                <img id="foto-guru" src="{{ $foto }}" class="mx-auto rounded-full border-4 border-line shadow-xs" alt="Avatar" onerror="this.src='/assets/img/guru.png'" style="width: 130px; height: 130px; object-fit: cover;">
            </div>

            <h5 class="mb-1 text-base font-bold text-ink-strong" id="display-nama">{{ $guru->name }}</h5>
            <p class="mb-2 text-xs text-slate-400"><i class="bi bi-hash"></i> NIP: {{ $guru->nip ?: '-' }}</p>

            <div class="mb-3 flex flex-wrap justify-center gap-1">
                <span class="{{ $badgePill }} border-primary/30 bg-primary/10 text-primary">
                    {{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? ($guru->level ?: 'Guru Mata Pelajaran') }}
                </span>
                @if ($guru->classroom)
                    <span class="{{ $badgePill }} border-sky-300 bg-sky-50 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300">
                        Wali {{ $guru->classroom->name }}
                    </span>
                @endif
            </div>

            <!-- Signature Box -->
            <div class="border-t border-line pt-3 text-start" x-data="ttdGuru({{ $guru->id }})" x-init="init()">
                <label class="{{ $lbl }} mb-2">Tanda Tangan Digital</label>
                <div class="mb-2 rounded-xl border border-line bg-slate-50/60 dark:bg-slate-850/60 p-2 text-center">
                    <canvas id="sig-canvas" x-ref="canvas" height="150" style="width: 100%; border: 1px dashed rgba(148,163,184,0.5); border-radius: 8px; background: #fff; cursor: crosshair;"></canvas>
                    @if ($guru->signature)
                        <div class="mt-2 text-center" id="saved-sig-preview">
                            <span class="mb-1 block text-xs text-slate-500">Tanda tangan saat ini:</span>
                            <img src="{{ asset($guru->signature) }}" alt="TTD" style="max-height: 50px;">
                        </div>
                    @endif
                </div>
                <div class="flex justify-between gap-1">
                    <button type="button" class="{{ $btnGhostSm }}" id="btn-clear-sig" @click="bersihkan()">
                        <i class="bi bi-eraser"></i> Bersihkan
                    </button>
                    <button type="button" class="{{ $btnPrimarySm }}" id="btn-save-sig" @click="simpan()" :disabled="menyimpan">
                        <i class="bi bi-check2-circle"></i> Simpan TTD
                    </button>
                </div>
            </div>
        </x-admin::card>
    </div>

    <!-- Main Edit Form -->
    <div class="md:col-span-7 xl:col-span-8">
        <x-admin::card padding="p-0" x-data="{ tab: 'profil' }">
            <div class="border-b border-line px-4">
                <div class="flex flex-wrap items-center gap-1" id="editTabs" role="tablist">
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'profil' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'profil'" id="tab-profil-btn">
                        <i class="bi bi-person-lines-fill"></i> Data Pribadi
                    </button>
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'akun' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'akun'" id="tab-akun-btn">
                        <i class="bi bi-shield-lock-fill"></i> Akun &amp; Login
                    </button>
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'alamat' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'alamat'" id="tab-alamat-btn">
                        <i class="bi bi-geo-alt-fill"></i> Alamat &amp; Domisili
                    </button>
                </div>
            </div>

            <form id="formEditGuru" action="{{ route('cbt.admin.master.guru.update', $guru->id) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="id_guru" value="{{ $guru->id }}">

                <div class="p-4">
                    <!-- Tab 1: Data Pribadi -->
                    <div x-show="tab === 'profil'" id="tab-profil" role="tabpanel">
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Nama Lengkap &amp; Gelar <span class="text-red-600">*</span></label>
                                <input type="text" class="{{ $inp }}" name="nama_guru" value="{{ $guru->name }}" required>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">NIP / NUPTK</label>
                                <input type="text" class="{{ $inpMono }}" name="nip" value="{{ $guru->nip }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">NUPTK</label>
                                <input type="text" class="{{ $inpMono }}" name="nuptk" value="{{ $guru->nuptk }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Kode Guru</label>
                                <input type="text" class="{{ $inp }}" name="kode_guru" value="{{ $guru->code }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Email</label>
                                <input type="email" class="{{ $inp }}" name="email" value="{{ $guru->email ?? ($guru->user?->email ?? '') }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">No. Handphone / WA</label>
                                <input type="text" class="{{ $inpMono }}" name="no_hp" value="{{ $guru->phone }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Jenis Kelamin</label>
                                <select class="{{ $inp }}" name="jenis_kelamin">
                                    <option value="">-- Pilih --</option>
                                    <option value="L" {{ ($guru->gender == 'L' || $guru->gender == 'Laki-laki') ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="P" {{ ($guru->gender == 'P' || $guru->gender == 'Perempuan') ? 'selected' : '' }}>Perempuan</option>
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Agama</label>
                                <select class="{{ $inp }}" name="agama">
                                    <option value="">-- Pilih --</option>
                                    @foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $agm)
                                        <option value="{{ $agm }}" {{ $guru->religion == $agm ? 'selected' : '' }}>{{ $agm }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Jabatan Fungsional</label>
                                <select class="{{ $inp }}" name="level">
                                    @foreach ($levels as $lId => $lName)
                                        <option value="{{ $lId }}" {{ $guru->level == $lId ? 'selected' : '' }}>{{ $lName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Wali Kelas</label>
                                <select class="{{ $inp }}" name="kelas_wali">
                                    <option value="">-- Bukan Wali Kelas --</option>
                                    @foreach ($kelass as $k)
                                        <option value="{{ $k->id }}" {{ $guru->classroom_id == $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 2: Akun & Login -->
                    <div x-show="tab === 'akun'" id="tab-akun" role="tabpanel">
                        <div class="mb-3 flex items-center gap-2 rounded-xl border border-primary/30 bg-primary/5 p-3 text-xs text-primary" role="alert">
                            <i class="bi bi-info-circle-fill"></i> Kelola username dan password akun portal untuk guru ini.
                        </div>
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12">
                                <label class="{{ $lbl }}">Username</label>
                                <input type="text" class="{{ $inpMono }}" name="username" value="{{ $guru->user?->username ?? '' }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Password Baru</label>
                                <input type="password" class="{{ $inpMono }}" name="password" placeholder="Kosongkan jika tidak diganti">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Status Akun</label>
                                <select class="{{ $inp }}" name="is_active">
                                    <option value="1" {{ ($guru->is_active ?? true) ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ !($guru->is_active ?? true) ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 3: Alamat & Domisili -->
                    <div x-show="tab === 'alamat'" id="tab-alamat" role="tabpanel">
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">NIK / No. KTP</label>
                                <input type="text" class="{{ $inpMono }}" name="nik" value="{{ $guru->nik }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Tempat Lahir</label>
                                <input type="text" class="{{ $inp }}" name="tempat_lahir" value="{{ $guru->birth_place }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Tanggal Lahir</label>
                                <input type="date" class="{{ $inp }}" name="tgl_lahir" value="{{ $guru->birth_date ? $guru->birth_date->format('Y-m-d') : '' }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Kode Pos</label>
                                <input type="text" class="{{ $inpMono }}" name="kode_pos" value="{{ $guru->postal_code }}">
                            </div>
                            <div class="col-span-12">
                                <label class="{{ $lbl }}">Alamat Jalan / Tempat Tinggal</label>
                                <textarea class="{{ $inp }}" name="alamat_jalan" rows="2">{{ $guru->address }}</textarea>
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Kecamatan</label>
                                <input type="text" class="{{ $inp }}" name="kecamatan" value="{{ $guru->district }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Kabupaten / Kota</label>
                                <input type="text" class="{{ $inp }}" name="kabupaten" value="{{ $guru->city }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Provinsi</label>
                                <input type="text" class="{{ $inp }}" name="provinsi" value="{{ $guru->province }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line px-4 pb-4 pt-3">
                    <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnGhost }}">
                        <i class="bi bi-arrow-left"></i> Kembali ke Daftar Guru
                    </a>
                    <button type="submit" class="{{ $btnPrimary }}">
                        <i class="bi bi-save"></i> Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </x-admin::card>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Tanda tangan digital: gambar kanvas ditangani native, sedangkan aksi tombol
    // (bersihkan/simpan) lewat komponen Alpine supaya tidak perlu jQuery.
    const URL_TTD = @json(route('cbt.admin.master.guru.save_signature'));
    const TOKEN_CSRF = @json(csrf_token());

    function ttdGuru(idGuru) {
        return {
            ctx: null,
            isDrawing: false,
            lastX: 0,
            lastY: 0,
            menyimpan: false,

            init() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                this.ctx = ctx;

                const aturUkuran = () => {
                    const rect = canvas.getBoundingClientRect();
                    canvas.width = rect.width || 300;
                    canvas.height = 150;
                    ctx.lineWidth = 2;
                    ctx.lineCap = 'round';
                    ctx.strokeStyle = '#000000';
                };
                aturUkuran();
                window.addEventListener('resize', aturUkuran);

                canvas.addEventListener('mousedown', (e) => {
                    this.isDrawing = true;
                    [this.lastX, this.lastY] = [e.offsetX, e.offsetY];
                });
                canvas.addEventListener('mousemove', (e) => {
                    if (!this.isDrawing) return;
                    ctx.beginPath();
                    ctx.moveTo(this.lastX, this.lastY);
                    ctx.lineTo(e.offsetX, e.offsetY);
                    ctx.stroke();
                    [this.lastX, this.lastY] = [e.offsetX, e.offsetY];
                });
                canvas.addEventListener('mouseup', () => (this.isDrawing = false));
                canvas.addEventListener('mouseout', () => (this.isDrawing = false));
            },

            bersihkan() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;
                this.ctx.clearRect(0, 0, canvas.width, canvas.height);
            },

            async simpan() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;

                const body = new FormData();
                body.set('_token', TOKEN_CSRF);
                body.set('id_guru', idGuru);
                body.set('image', canvas.toDataURL('image/png'));

                this.menyimpan = true;
                try {
                    const res = await fetch(URL_TTD, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        body,
                    });
                    const jawab = await res.json();
                    if (jawab.status) {
                        cbtToast('success', jawab.message || 'Tanda tangan digital berhasil disimpan.');
                    } else {
                        cbtToast('error', jawab.message || 'Gagal menyimpan tanda tangan.');
                    }
                } catch (e) {
                    cbtToast('error', 'Terjadi kesalahan sistem.');
                } finally {
                    this.menyimpan = false;
                }
            },
        };
    }
</script>
@endpush
