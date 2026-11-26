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
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $tabBase = 'inline-flex items-center gap-1 border-b-2 px-3 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-1';
    $tabOn = 'border-primary text-primary focus-visible:ring-primary';
    $tabOff = 'border-transparent text-ink-muted hover:border-line hover:text-ink-strong focus-visible:ring-primary';
@endphp

<div class="grid grid-cols-1 gap-5 lg:grid-cols-12 mb-6 items-start">
    <!-- Sidebar Profile -->
    <div class="lg:col-span-4 space-y-4">
        <x-admin::card class="text-center" padding="p-5">
            <!-- Avatar + Upload Foto -->
            <div x-data="fotoGuru({{ $guru->id }}, '{{ $guru->photo ? asset($guru->photo) : asset('assets/img/guru.png') }}', {{ $guru->photo ? 'true' : 'false' }})" class="mb-4">
                <div class="relative mx-auto mb-3 h-28 w-28">
                    <img id="foto-guru"
                         :src="fotoUrl"
                         src="{{ $guru->photo ? asset($guru->photo) : asset('assets/img/guru.png') }}"
                         class="h-28 w-28 rounded-full border-4 border-line object-cover shadow-sm bg-surface-muted"
                         alt="Foto {{ $guru->name }}"
                         onerror="this.src='/assets/img/guru.png'">

                    <button type="button"
                            @click="$refs.inputFoto.click()"
                            :disabled="mengunggah"
                            title="Ganti Foto Profil"
                            class="absolute bottom-0 right-0 inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border-2 border-surface bg-primary-600 text-white shadow-sm transition hover:bg-primary-700 disabled:opacity-60">
                        <i class="bi" :class="mengunggah ? 'bi-hourglass-split animate-spin' : 'bi-camera-fill'" aria-hidden="true"></i>
                        <span class="sr-only">Ganti Foto</span>
                    </button>
                </div>

                <input type="file"
                       x-ref="inputFoto"
                       accept="image/jpeg,image/png,image/webp"
                       class="hidden"
                       @change="unggah($event)">

                <h5 class="mb-0.5 text-base font-bold text-ink-strong" id="display-nama">{{ $guru->name }}</h5>
                <p class="mb-2.5 text-xs text-ink-muted font-mono">
                    <i class="bi bi-hash"></i>NIP: {{ $guru->nip ?: '-' }}
                </p>

                <div class="mb-3 flex flex-wrap justify-center gap-1.5">
                    <x-admin::badge variant="primary">
                        {{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? ($guru->level ?: 'Guru Mata Pelajaran') }}
                    </x-admin::badge>
                    @if ($guru->classroom)
                        <x-admin::badge variant="info">
                            Wali {{ $guru->classroom->name }}
                        </x-admin::badge>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <x-admin::button type="button" variant="secondary" size="xs" icon="bi bi-upload"
                                     @click="$refs.inputFoto.click()" x-bind:disabled="mengunggah">
                        <span x-text="mengunggah ? 'Mengunggah...' : 'Ganti Foto'"></span>
                    </x-admin::button>
                    <template x-if="punyaFoto">
                        <x-admin::button type="button" variant="danger" size="xs" icon="bi bi-trash"
                                         @click="hapus()" x-bind:disabled="mengunggah">
                            Hapus Foto
                        </x-admin::button>
                    </template>
                </div>
                <p class="mt-1.5 text-[11px] text-ink-muted">JPG, PNG, atau WEBP maks. 2 MB</p>
            </div>

            <!-- Signature Box -->
            <div class="border-t border-line pt-4 text-start" x-data="ttdGuru({{ $guru->id }}, @js($guru->signature ? asset($guru->signature) : ''))" x-init="init()">
                <div class="mb-2 flex items-center justify-between">
                    <label class="{{ $lbl }} mb-0">Tanda Tangan Digital</label>
                    <template x-if="savedUrl">
                        <button type="button" @click="hapusTtd()" :disabled="menyimpan"
                                class="inline-flex cursor-pointer items-center gap-1 text-[11px] font-semibold text-rose-600 hover:text-rose-700">
                            <i class="bi bi-trash"></i> Hapus TTD
                        </button>
                    </template>
                </div>
                <div class="mb-2.5 rounded-xl border border-line bg-surface-muted p-2 text-center">
                    <canvas id="sig-canvas" x-ref="canvas" height="120"
                            class="w-full touch-none rounded-lg border border-dashed border-slate-300 bg-white cursor-crosshair"></canvas>
                    <template x-if="savedUrl">
                        <div class="mt-2 border-t border-line/60 pt-2 text-center" id="saved-sig-preview">
                            <span class="mb-1 block text-[11px] text-ink-muted">Tanda tangan tersimpan:</span>
                            <img :src="savedUrl" alt="TTD" class="mx-auto max-h-12 object-contain">
                        </div>
                    </template>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <x-admin::button type="button" variant="secondary" size="sm" id="btn-clear-sig" icon="bi bi-eraser" @click="bersihkan()">
                        Bersihkan
                    </x-admin::button>
                    <x-admin::button type="button" variant="primary" size="sm" id="btn-save-sig" icon="bi bi-check2-circle" @click="simpan()" x-bind:disabled="menyimpan">
                        Simpan TTD
                    </x-admin::button>
                </div>
            </div>
        </x-admin::card>
    </div>

    <!-- Main Edit Form -->
    <div class="lg:col-span-8">
        <x-admin::card padding="p-0" x-data="{ tab: 'profil', showPass: false }">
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
                                <div class="relative">
                                    <input :type="showPass ? 'text' : 'password'" class="{{ $inpMono }} pr-9" name="password" placeholder="Kosongkan jika tidak diganti">
                                    <button type="button" @click="showPass = !showPass"
                                            class="absolute inset-y-0 right-0 flex items-center px-2.5 text-ink-muted hover:text-ink-strong"
                                            aria-label="Tampilkan atau sembunyikan password">
                                        <i class="bi" :class="showPass ? 'bi-eye-slash' : 'bi-eye'"></i>
                                    </button>
                                </div>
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
                    <x-admin::button variant="secondary" icon="bi bi-arrow-left" href="{{ route('cbt.admin.master.guru.index') }}">
                        Kembali ke Daftar Guru
                    </x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="bi bi-save">
                        Simpan Perubahan Profil
                    </x-admin::button>
                </div>
            </form>
        </x-admin::card>
    </div>
</div>

@endsection

@push('scripts')
<script>
    const URL_TTD = @json(route('cbt.admin.master.guru.save_signature'));
    const URL_DEL_TTD = @json(route('cbt.admin.master.guru.delete_signature'));
    const URL_UPLOAD_FOTO = @json(route('cbt.admin.master.guru.upload_foto', $guru->id));
    const URL_DEL_FOTO = @json(route('cbt.admin.master.guru.delete_foto', $guru->id));
    const FOTO_DEFAULT = @json(asset('assets/img/guru.png'));
    const TOKEN_CSRF = @json(csrf_token());

    function fotoGuru(idGuru, initialUrl, hasPhoto) {
        return {
            fotoUrl: initialUrl,
            punyaFoto: hasPhoto,
            mengunggah: false,

            async unggah(event) {
                const file = event.target?.files?.[0];
                if (!file) return;

                const body = new FormData();
                body.set('_token', TOKEN_CSRF);
                body.set('foto', file);

                this.mengunggah = true;
                try {
                    const res = await fetch(URL_UPLOAD_FOTO, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        body,
                    });
                    const jawab = await res.json();
                    if (res.ok && jawab.status) {
                        this.fotoUrl = `${jawab.src}?t=${Date.now()}`;
                        this.punyaFoto = true;
                        cbtToast('success', jawab.message || 'Foto guru berhasil diperbarui.');
                    } else {
                        const errMsg = jawab.errors?.foto?.[0] || jawab.message || 'Gagal mengunggah foto.';
                        cbtToast('error', errMsg);
                    }
                } catch (e) {
                    cbtToast('error', 'Terjadi kesalahan sistem saat mengunggah foto.');
                } finally {
                    this.mengunggah = false;
                    event.target.value = '';
                }
            },

            async hapus() {
                const ok = await cbtConfirm('Foto profil guru akan dihapus dan kembali ke avatar default.', {
                    title: 'Hapus Foto Guru?',
                    icon: 'warning',
                    okText: 'Ya, Hapus',
                });
                if (!ok) return;

                const body = new FormData();
                body.set('_token', TOKEN_CSRF);

                this.mengunggah = true;
                try {
                    const res = await fetch(URL_DEL_FOTO, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        body,
                    });
                    const jawab = await res.json();
                    if (res.ok && jawab.status) {
                        this.fotoUrl = FOTO_DEFAULT;
                        this.punyaFoto = false;
                        cbtToast('success', jawab.message || 'Foto guru berhasil dihapus.');
                    } else {
                        cbtToast('error', jawab.message || 'Gagal menghapus foto.');
                    }
                } catch (e) {
                    cbtToast('error', 'Terjadi kesalahan sistem saat menghapus foto.');
                } finally {
                    this.mengunggah = false;
                }
            },
        };
    }

    function ttdGuru(idGuru, initialSigUrl) {
        return {
            ctx: null,
            isDrawing: false,
            lastX: 0,
            lastY: 0,
            menyimpan: false,
            savedUrl: initialSigUrl || '',

            init() {
                const canvas = this.$refs.canvas;
                if (!canvas) return;
                const ctx = canvas.getContext('2d');
                this.ctx = ctx;

                const aturUkuran = () => {
                    const rect = canvas.getBoundingClientRect();
                    canvas.width = rect.width || 280;
                    canvas.height = 120;
                    ctx.lineWidth = 2;
                    ctx.lineCap = 'round';
                    ctx.strokeStyle = '#0f172a';
                };
                aturUkuran();
                window.addEventListener('resize', aturUkuran);

                const getPos = (e) => {
                    const rect = canvas.getBoundingClientRect();
                    const pt = e.touches ? e.touches[0] : e;
                    return [pt.clientX - rect.left, pt.clientY - rect.top];
                };

                canvas.addEventListener('mousedown', (e) => {
                    this.isDrawing = true;
                    [this.lastX, this.lastY] = getPos(e);
                });
                canvas.addEventListener('mousemove', (e) => {
                    if (!this.isDrawing) return;
                    const [x, y] = getPos(e);
                    ctx.beginPath();
                    ctx.moveTo(this.lastX, this.lastY);
                    ctx.lineTo(x, y);
                    ctx.stroke();
                    [this.lastX, this.lastY] = [x, y];
                });
                canvas.addEventListener('mouseup', () => (this.isDrawing = false));
                canvas.addEventListener('mouseout', () => (this.isDrawing = false));

                canvas.addEventListener('touchstart', (e) => {
                    e.preventDefault();
                    this.isDrawing = true;
                    [this.lastX, this.lastY] = getPos(e);
                }, { passive: false });
                canvas.addEventListener('touchmove', (e) => {
                    if (!this.isDrawing) return;
                    e.preventDefault();
                    const [x, y] = getPos(e);
                    ctx.beginPath();
                    ctx.moveTo(this.lastX, this.lastY);
                    ctx.lineTo(x, y);
                    ctx.stroke();
                    [this.lastX, this.lastY] = [x, y];
                }, { passive: false });
                canvas.addEventListener('touchend', () => (this.isDrawing = false));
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
                        this.savedUrl = `${jawab.src}?t=${Date.now()}`;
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

            async hapusTtd() {
                const ok = await cbtConfirm('Tanda tangan digital guru akan dihapus.', {
                    title: 'Hapus Tanda Tangan?',
                    icon: 'warning',
                    okText: 'Ya, Hapus',
                });
                if (!ok) return;

                const body = new FormData();
                body.set('_token', TOKEN_CSRF);
                body.set('id_guru', idGuru);

                this.menyimpan = true;
                try {
                    const res = await fetch(URL_DEL_TTD, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        body,
                    });
                    const jawab = await res.json();
                    if (jawab.status) {
                        this.savedUrl = '';
                        cbtToast('success', jawab.message || 'Tanda tangan berhasil dihapus.');
                    } else {
                        cbtToast('error', jawab.message || 'Gagal menghapus tanda tangan.');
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
