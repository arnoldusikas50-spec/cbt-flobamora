@extends('layouts.cbt_admin')
@section('title', 'Edit Profil Siswa')
@section('page-title', 'Edit Data Siswa')
@section('page-icon', 'bi-person-gear')
@section('page-subtitle', 'Kelola informasi biodata peserta didik, data orang tua, dan akses akun')

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $inpMono = $inp.' font-mono';
    $inpFile = 'block w-full text-xs text-slate-500 file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-slate-100 dark:file:bg-slate-800 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-ink-strong hover:file:bg-slate-200 dark:hover:file:bg-slate-700';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-1 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-3 py-1.5 font-bold text-white shadow-xs hover:bg-primary-hover focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-primary';
    $btnDanger = $btnBase.' border border-red-300 dark:border-red-900/40 bg-surface px-3 py-1.5 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 focus-visible:ring-red-400';
    $tabBase = 'inline-flex items-center gap-1 border-b-2 px-3 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-1';
    $tabOn = 'border-primary text-primary focus-visible:ring-primary';
    $tabOff = 'border-transparent text-slate-500 hover:border-line hover:text-ink-strong focus-visible:ring-primary';
    $badgePill = 'inline-flex items-center rounded-full border px-3 py-1 text-[0.7rem] font-semibold';

    $statusMap = ['1' => 'Aktif', '2' => 'Lulus', '3' => 'Pindah', '4' => 'Keluar'];
    $statusCol = [
        '1' => 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300',
        '2' => 'border-primary/30 bg-primary/10 text-primary',
        '3' => 'border-amber-300 bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300',
        '4' => 'border-red-300 bg-red-50 dark:bg-red-950/30 text-red-700 dark:text-red-300',
    ];
    $st = $statusMap[$siswa->status] ?? 'Aktif';
    $cl = $statusCol[$siswa->status] ?? $statusCol['1'];
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-12 mb-5">
    {{-- Sidebar Profile Card --}}
    <div class="md:col-span-5 xl:col-span-4">
        <x-admin::card class="text-center" padding="p-4">
            @php
                $foto = $siswa->photo ? asset($siswa->photo) : asset('assets/img/siswa_sm.png');
            @endphp
            <div class="relative mx-auto mb-3" style="width:140px;">
                <img id="avatar-siswa" src="{{ $foto }}"
                     class="mx-auto rounded-full border-4 border-line shadow-xs"
                     alt="Avatar"
                     onerror="this.src='/assets/img/siswa_sm.png'"
                     style="width:130px;height:130px;object-fit:cover;">
            </div>

            <h5 class="mb-1 text-base font-bold text-ink-strong">{{ $siswa->name }}</h5>
            <p class="mb-2 text-xs text-slate-400"><i class="bi bi-hash"></i> NIS: {{ $siswa->nis }} | NISN: {{ $siswa->nisn ?: '-' }}</p>

            <div class="mb-3 flex justify-center gap-1">
                <span class="{{ $badgePill }} border-primary/30 bg-primary/10 text-primary">
                    {{ $siswa->classroom?->name ?? 'Tanpa Rombel' }}
                </span>
                <span class="{{ $badgePill }} {{ $cl }}">
                    {{ $st }}
                </span>
            </div>

            <div class="border-t border-line pt-3 text-start">
                <label class="{{ $lbl }} mb-2">Unggah Foto Siswa</label>
                <form id="formUploadFoto" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="foto" id="inputFotoSiswa" class="{{ $inpFile }} mb-2" accept="image/*">
                    <div class="flex justify-between gap-1">
                        <button type="button" class="{{ $btnDanger }}" id="btnHapusFoto">
                            <i class="bi bi-trash"></i> Hapus Foto
                        </button>
                        <button type="submit" class="{{ $btnPrimary }}">
                            <i class="bi bi-upload"></i> Unggah
                        </button>
                    </div>
                </form>
            </div>
        </x-admin::card>
    </div>

    {{-- Main Edit Tabs --}}
    <div class="md:col-span-7 xl:col-span-8">
        <x-admin::card padding="p-0" x-data="{ tab: 'akademik' }">
            <div class="border-b border-line px-4">
                <div class="flex flex-wrap items-center gap-1" id="editSiswaTabs" role="tablist">
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'akademik' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'akademik'">
                        <i class="bi bi-mortarboard-fill"></i> Akademik &amp; Status
                    </button>
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'biodata' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'biodata'">
                        <i class="bi bi-person-lines-fill"></i> Biodata Diri
                    </button>
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'ortu' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'ortu'">
                        <i class="bi bi-people-fill"></i> Orang Tua &amp; Wali
                    </button>
                    <button type="button" role="tab" class="{{ $tabBase }} -mb-px"
                            :class="tab === 'akun' ? '{{ $tabOn }}' : '{{ $tabOff }}'"
                            @click="tab = 'akun'">
                        <i class="bi bi-shield-lock-fill"></i> Akun Ujian
                    </button>
                </div>
            </div>

            <form id="formEditSiswa" action="{{ route('cbt.admin.master.siswa.update', $siswa->id) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="id_siswa" value="{{ $siswa->id }}">

                <div class="p-4">
                    {{-- Tab 1: Akademik & Status --}}
                    <div x-show="tab === 'akademik'" x-transition.opacity>
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Nama Lengkap Siswa <span class="text-red-600">*</span></label>
                                <input type="text" class="{{ $inp }}" name="nama" value="{{ $siswa->name }}" required>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <label class="{{ $lbl }}">NIS <span class="text-red-600">*</span></label>
                                <input type="text" class="{{ $inpMono }}" name="nis" value="{{ $siswa->nis }}" required>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <label class="{{ $lbl }}">NISN</label>
                                <input type="text" class="{{ $inpMono }}" name="nisn" value="{{ $siswa->nisn }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Nomor Peserta Ujian</label>
                                <input type="text" class="{{ $inpMono }}" name="participant_number" value="{{ $siswa->participant_number }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Kelas / Rombel</label>
                                <select class="{{ $inp }}" name="classroom_id">
                                    <option value="">-- Tanpa Rombel --</option>
                                    @foreach ($classrooms as $c)
                                        <option value="{{ $c->id }}" {{ $siswa->classroom_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Status Akademik</label>
                                <select class="{{ $inp }}" name="status">
                                    <option value="1" {{ $siswa->status == '1' ? 'selected' : '' }}>Aktif</option>
                                    <option value="2" {{ $siswa->status == '2' ? 'selected' : '' }}>Lulus</option>
                                    <option value="3" {{ $siswa->status == '3' ? 'selected' : '' }}>Pindah</option>
                                    <option value="4" {{ $siswa->status == '4' ? 'selected' : '' }}>Keluar</option>
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Diterima di Kelas Awal</label>
                                <input type="text" class="{{ $inp }}" name="kelas_awal" value="{{ $siswa->initial_class }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Tanggal Diterima</label>
                                <input type="date" class="{{ $inp }}" name="tahun_masuk" value="{{ $siswa->entry_year }}">
                            </div>
                            <div class="col-span-12">
                                <label class="{{ $lbl }}">Sekolah Asal</label>
                                <input type="text" class="{{ $inp }}" name="sekolah_asal" value="{{ $siswa->previous_school }}">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Biodata Diri --}}
                    <div x-show="tab === 'biodata'" x-cloak x-transition.opacity>
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">NIK / No. KTP</label>
                                <input type="text" class="{{ $inpMono }}" name="nik" value="{{ $siswa->nik }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Jenis Kelamin</label>
                                <select class="{{ $inp }}" name="jenis_kelamin">
                                    <option value="L" {{ $siswa->gender == 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                    <option value="P" {{ $siswa->gender == 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Tempat Lahir</label>
                                <input type="text" class="{{ $inp }}" name="tempat_lahir" value="{{ $siswa->birth_place }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Tanggal Lahir</label>
                                <input type="date" class="{{ $inp }}" name="tanggal_lahir" value="{{ $siswa->birth_date ? $siswa->birth_date->format('Y-m-d') : '' }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Agama</label>
                                <select class="{{ $inp }}" name="agama">
                                    @foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu', 'Lainnya'] as $agm)
                                        <option value="{{ $agm }}" {{ $siswa->religion == $agm ? 'selected' : '' }}>{{ $agm }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">No. HP / WA Siswa</label>
                                <input type="text" class="{{ $inpMono }}" name="hp" value="{{ $siswa->phone }}">
                            </div>
                            <div class="col-span-12">
                                <label class="{{ $lbl }}">Alamat Jalan</label>
                                <textarea class="{{ $inp }}" name="alamat" rows="2">{{ $siswa->address }}</textarea>
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <label class="{{ $lbl }}">RT</label>
                                <input type="text" class="{{ $inp }}" name="rt" value="{{ $siswa->rt }}">
                            </div>
                            <div class="col-span-12 md:col-span-3">
                                <label class="{{ $lbl }}">RW</label>
                                <input type="text" class="{{ $inp }}" name="rw" value="{{ $siswa->rw }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Kelurahan / Desa</label>
                                <input type="text" class="{{ $inp }}" name="kelurahan" value="{{ $siswa->village }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Kecamatan</label>
                                <input type="text" class="{{ $inp }}" name="kecamatan" value="{{ $siswa->district }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Kabupaten / Kota</label>
                                <input type="text" class="{{ $inp }}" name="kabupaten" value="{{ $siswa->city }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label class="{{ $lbl }}">Kode Pos</label>
                                <input type="text" class="{{ $inpMono }}" name="kode_pos" value="{{ $siswa->postal_code }}">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 3: Data Orang Tua & Wali --}}
                    <div x-show="tab === 'ortu'" x-cloak x-transition.opacity>
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Status Keluarga</label>
                                <input type="text" class="{{ $inp }}" name="status_keluarga" value="{{ $siswa->family_status }}" placeholder="Anak Kandung / Anak Angkat">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Anak Ke-</label>
                                <input type="number" class="{{ $inp }}" name="anak_ke" value="{{ $siswa->child_order }}">
                            </div>

                            <div class="col-span-12"><hr class="my-2 border-t border-line"></div>

                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }} text-primary">Nama Ayah</label>
                                <input type="text" class="{{ $inp }}" name="nama_ayah" value="{{ $siswa->father_name }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }} text-primary">No. HP Ayah</label>
                                <input type="text" class="{{ $inpMono }}" name="nohp_ayah" value="{{ $siswa->father_phone }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Pekerjaan Ayah</label>
                                <input type="text" class="{{ $inp }}" name="pekerjaan_ayah" value="{{ $siswa->father_job }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Alamat Ayah</label>
                                <input type="text" class="{{ $inp }}" name="alamat_ayah" value="{{ $siswa->father_address }}">
                            </div>

                            <div class="col-span-12"><hr class="my-2 border-t border-line"></div>

                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }} text-primary">Nama Ibu</label>
                                <input type="text" class="{{ $inp }}" name="nama_ibu" value="{{ $siswa->mother_name }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }} text-primary">No. HP Ibu</label>
                                <input type="text" class="{{ $inpMono }}" name="nohp_ibu" value="{{ $siswa->mother_phone }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Pekerjaan Ibu</label>
                                <input type="text" class="{{ $inp }}" name="pekerjaan_ibu" value="{{ $siswa->mother_job }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Alamat Ibu</label>
                                <input type="text" class="{{ $inp }}" name="alamat_ibu" value="{{ $siswa->mother_address }}">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 4: Akun & Login --}}
                    <div x-show="tab === 'akun'" x-cloak x-transition.opacity>
                        <div class="mb-3 flex items-center gap-2.5 rounded-xl border border-primary/30 bg-primary/5 p-3 text-xs text-primary">
                            <i class="bi bi-info-circle-fill text-base"></i>
                            <div>Username siswa otomatis terikat dengan NIS. Ubah kata sandi portal jika siswa lupa password.</div>
                        </div>
                        <div class="grid grid-cols-12 gap-3">
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Username</label>
                                <input type="text" class="{{ $inpMono }} cursor-not-allowed opacity-70" value="{{ $siswa->user?->username ?? $siswa->nis }}" readonly disabled>
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label class="{{ $lbl }}">Kata Sandi Baru</label>
                                <input type="password" class="{{ $inpMono }}" name="password" placeholder="Kosongkan jika tidak diubah">
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-line pt-3">
                        <a href="{{ route('cbt.admin.master.siswa.index') }}" class="{{ $btnGhost }}">
                            <i class="bi bi-arrow-left"></i> Kembali ke Daftar Siswa
                        </a>
                        <button type="submit" class="{{ $btnPrimary }} px-4">
                            <i class="bi bi-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </x-admin::card>
    </div>
</div>

@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const TOKEN = '{{ csrf_token() }}';
        const URL_UPLOAD = '{{ route('cbt.admin.master.siswa.upload_foto', $siswa->id) }}';
        const URL_SIMPAN = '{{ route('cbt.admin.master.siswa.update', $siswa->id) }}';
        const FOTO_CADANGAN = '{{ asset('assets/img/siswa_sm.png') }}';
        const avatar = document.getElementById('avatar-siswa');
        const formUpload = document.getElementById('formUploadFoto');
        const btnHapus = document.getElementById('btnHapusFoto');
        const inputFoto = document.getElementById('inputFotoSiswa');

        if (!formUpload) {
            return;
        }

        formUpload.addEventListener('submit', async function (e) {
            e.preventDefault();

            const berkas = inputFoto && inputFoto.files ? inputFoto.files[0] : null;
            if (!berkas) {
                cbtToast('warning', 'Pilih berkas foto terlebih dahulu.');
                return;
            }

            const tombol = formUpload.querySelector('button[type="submit"]');
            if (tombol) {
                tombol.disabled = true;
            }

            try {
                const body = new FormData();
                body.append('_token', TOKEN);
                body.append('foto', berkas);

                const res = await fetch(URL_UPLOAD, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    body: body
                });
                const jawab = await res.json().catch(function () { return {}; });

                if (res.ok && jawab.status) {
                    cbtToast('success', jawab.message || 'Foto siswa berhasil diperbarui.');
                    if (jawab.src && avatar) {
                        avatar.src = jawab.src;
                    }
                } else {
                    cbtToast('error', jawab.message || 'Gagal mengunggah foto.');
                }
            } catch (err) {
                cbtToast('error', 'Terjadi kesalahan sistem saat mengunggah foto.');
            } finally {
                if (tombol) {
                    tombol.disabled = false;
                }
            }
        });

        if (btnHapus) {
            btnHapus.addEventListener('click', async function () {
                const ya = await cbtConfirm(
                    'Foto profil siswa akan dihapus dan kembali ke foto default.',
                    { title: 'Hapus Foto Siswa?', icon: 'warning', okText: 'Ya, Hapus!' }
                );
                if (!ya) {
                    return;
                }

                try {
                    const body = new FormData();
                    body.append('_token', TOKEN);
                    body.append('_method', 'PUT');
                    body.append('foto', '');

                    const res = await fetch(URL_SIMPAN, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: body
                    });
                    const jawab = await res.json().catch(function () { return {}; });

                    if (res.ok && (jawab.status || jawab.insert)) {
                        cbtToast('success', 'Foto siswa berhasil dihapus.');
                        if (avatar) {
                            avatar.src = FOTO_CADANGAN;
                        }
                    } else {
                        cbtToast('error', jawab.message || 'Gagal menghapus foto.');
                    }
                } catch (err) {
                    cbtToast('error', 'Terjadi kesalahan sistem saat menghapus foto.');
                }
            });
        }
    });
</script>
@endpush
