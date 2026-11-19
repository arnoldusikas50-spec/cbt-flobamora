@extends('layouts.cbt_admin')
@section('title', 'Edit Profil Siswa')
@section('page-title', 'Edit Data Siswa')
@section('page-icon', 'bi-person-gear')
@section('page-subtitle', 'Kelola informasi biodata peserta didik, data orang tua, dan akses akun')

@section('content')

<div class="row g-4">
    {{-- Sidebar Profile Card --}}
    <div class="col-xl-4 col-md-5">
        <div class="card pas-card text-center p-4 border-0 shadow-sm mb-4">
            @php
                $foto = $siswa->photo ? asset($siswa->photo) : asset('assets/img/siswa_sm.png');
            @endphp
            <div class="mx-auto mb-3 relative" style="width:140px;">
                <img id="avatar-siswa" src="{{ $foto }}"
                     class="rounded-full shadow-sm border-4 border-slate-100 mx-auto"
                     alt="Avatar"
                     onerror="this.src='/assets/img/siswa_sm.png'"
                     style="width:130px;height:130px;object-fit:cover;">
            </div>

            <h5 class="font-bold mb-1 text-slate-800">{{ $siswa->name }}</h5>
            <p class="text-slate-400 text-sm mb-2"><i class="bi bi-hash"></i> NIS: {{ $siswa->nis }} | NISN: {{ $siswa->nisn ?: '-' }}</p>

            <div class="flex justify-center gap-1 mb-3">
                <span class="badge bg-primary bg-opacity-10 text-primary border px-3 py-1.5 rounded-pill">
                    {{ $siswa->classroom?->name ?? 'Tanpa Rombel' }}
                </span>
                @php
                    $statusMap = ['1' => 'Aktif', '2' => 'Lulus', '3' => 'Pindah', '4' => 'Keluar'];
                    $statusCol = ['1' => 'success', '2' => 'primary', '3' => 'warning', '4' => 'danger'];
                    $st = $statusMap[$siswa->status] ?? 'Aktif';
                    $cl = $statusCol[$siswa->status] ?? 'success';
                @endphp
                <span class="badge bg-{{ $cl }} bg-opacity-10 text-{{ $cl }} border px-3 py-1.5 rounded-pill">
                    {{ $st }}
                </span>
            </div>

            <div class="border-t border-slate-200 pt-3 text-start">
                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Unggah Foto Siswa</label>
                <form id="formUploadFoto" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="foto" id="inputFotoSiswa" class="form-control form-control-sm mb-2" accept="image/*">
                    <div class="flex justify-between gap-1">
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnHapusFoto">
                            <i class="bi bi-trash me-1"></i> Hapus Foto
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">
                            <i class="bi bi-upload me-1"></i> Unggah
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Main Edit Tabs --}}
    <div class="col-xl-8 col-md-7">
        <div class="card pas-card border-0 shadow-sm mb-4" x-data="{ tab: 'akademik' }">
            <div class="card-header bg-white border-0 p-0">
                <ul class="nav nav-tabs nav-tabs-premium px-4" id="editSiswaTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link" :class="{ 'active': tab === 'akademik' }" type="button" @click="tab = 'akademik'">
                            <i class="bi bi-mortarboard-fill me-1"></i> Akademik &amp; Status
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" :class="{ 'active': tab === 'biodata' }" type="button" @click="tab = 'biodata'">
                            <i class="bi bi-person-lines-fill me-1"></i> Biodata Diri
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" :class="{ 'active': tab === 'ortu' }" type="button" @click="tab = 'ortu'">
                            <i class="bi bi-people-fill me-1"></i> Orang Tua &amp; Wali
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" :class="{ 'active': tab === 'akun' }" type="button" @click="tab = 'akun'">
                            <i class="bi bi-shield-lock-fill me-1"></i> Akun Ujian
                        </button>
                    </li>
                </ul>
            </div>

            <form id="formEditSiswa" action="{{ route('cbt.admin.master.siswa.update', $siswa->id) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="id_siswa" value="{{ $siswa->id }}">

                <div class="card-body p-4">
                    {{-- Tab 1: Akademik & Status --}}
                    <div x-show="tab === 'akademik'" x-transition.opacity>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap Siswa <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama" value="{{ $siswa->name }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NIS <span class="text-danger">*</span></label>
                                <input type="text" class="form-control font-monospace" name="nis" value="{{ $siswa->nis }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NISN</label>
                                <input type="text" class="form-control font-monospace" name="nisn" value="{{ $siswa->nisn }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor Peserta Ujian</label>
                                <input type="text" class="form-control font-monospace" name="participant_number" value="{{ $siswa->participant_number }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kelas / Rombel</label>
                                <select class="form-select" name="classroom_id">
                                    <option value="">-- Tanpa Rombel --</option>
                                    @foreach ($classrooms as $c)
                                        <option value="{{ $c->id }}" {{ $siswa->classroom_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Status Akademik</label>
                                <select class="form-select" name="status">
                                    <option value="1" {{ $siswa->status == '1' ? 'selected' : '' }}>Aktif</option>
                                    <option value="2" {{ $siswa->status == '2' ? 'selected' : '' }}>Lulus</option>
                                    <option value="3" {{ $siswa->status == '3' ? 'selected' : '' }}>Pindah</option>
                                    <option value="4" {{ $siswa->status == '4' ? 'selected' : '' }}>Keluar</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Diterima di Kelas Awal</label>
                                <input type="text" class="form-control" name="kelas_awal" value="{{ $siswa->initial_class }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal Diterima</label>
                                <input type="date" class="form-control" name="tahun_masuk" value="{{ $siswa->entry_year }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Sekolah Asal</label>
                                <input type="text" class="form-control" name="sekolah_asal" value="{{ $siswa->previous_school }}">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Biodata Diri --}}
                    <div x-show="tab === 'biodata'" x-cloak x-transition.opacity>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NIK / No. KTP</label>
                                <input type="text" class="form-control font-monospace" name="nik" value="{{ $siswa->nik }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Jenis Kelamin</label>
                                <select class="form-select" name="jenis_kelamin">
                                    <option value="L" {{ $siswa->gender == 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                    <option value="P" {{ $siswa->gender == 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tempat Lahir</label>
                                <input type="text" class="form-control" name="tempat_lahir" value="{{ $siswa->birth_place }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal Lahir</label>
                                <input type="date" class="form-control" name="tanggal_lahir" value="{{ $siswa->birth_date ? $siswa->birth_date->format('Y-m-d') : '' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Agama</label>
                                <select class="form-select" name="agama">
                                    @foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu', 'Lainnya'] as $agm)
                                        <option value="{{ $agm }}" {{ $siswa->religion == $agm ? 'selected' : '' }}>{{ $agm }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">No. HP / WA Siswa</label>
                                <input type="text" class="form-control font-monospace" name="hp" value="{{ $siswa->phone }}">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat Jalan</label>
                                <textarea class="form-control" name="alamat" rows="2">{{ $siswa->address }}</textarea>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">RT</label>
                                <input type="text" class="form-control" name="rt" value="{{ $siswa->rt }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">RW</label>
                                <input type="text" class="form-control" name="rw" value="{{ $siswa->rw }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kelurahan / Desa</label>
                                <input type="text" class="form-control" name="kelurahan" value="{{ $siswa->village }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kecamatan</label>
                                <input type="text" class="form-control" name="kecamatan" value="{{ $siswa->district }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kabupaten / Kota</label>
                                <input type="text" class="form-control" name="kabupaten" value="{{ $siswa->city }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kode Pos</label>
                                <input type="text" class="form-control font-monospace" name="kode_pos" value="{{ $siswa->postal_code }}">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 3: Data Orang Tua & Wali --}}
                    <div x-show="tab === 'ortu'" x-cloak x-transition.opacity>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Status Keluarga</label>
                                <input type="text" class="form-control" name="status_keluarga" value="{{ $siswa->family_status }}" placeholder="Anak Kandung / Anak Angkat">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Anak Ke-</label>
                                <input type="number" class="form-control" name="anak_ke" value="{{ $siswa->child_order }}">
                            </div>

                            <div class="col-12"><hr class="my-2 border-t border-slate-200"></div>

                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-blue-600 uppercase tracking-wider mb-1">Nama Ayah</label>
                                <input type="text" class="form-control" name="nama_ayah" value="{{ $siswa->father_name }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-blue-600 uppercase tracking-wider mb-1">No. HP Ayah</label>
                                <input type="text" class="form-control font-monospace" name="nohp_ayah" value="{{ $siswa->father_phone }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pekerjaan Ayah</label>
                                <input type="text" class="form-control" name="pekerjaan_ayah" value="{{ $siswa->father_job }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat Ayah</label>
                                <input type="text" class="form-control" name="alamat_ayah" value="{{ $siswa->father_address }}">
                            </div>

                            <div class="col-12"><hr class="my-2 border-t border-slate-200"></div>

                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-blue-600 uppercase tracking-wider mb-1">Nama Ibu</label>
                                <input type="text" class="form-control" name="nama_ibu" value="{{ $siswa->mother_name }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-blue-600 uppercase tracking-wider mb-1">No. HP Ibu</label>
                                <input type="text" class="form-control font-monospace" name="nohp_ibu" value="{{ $siswa->mother_phone }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pekerjaan Ibu</label>
                                <input type="text" class="form-control" name="pekerjaan_ibu" value="{{ $siswa->mother_job }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat Ibu</label>
                                <input type="text" class="form-control" name="alamat_ibu" value="{{ $siswa->mother_address }}">
                            </div>
                        </div>
                    </div>

                    {{-- Tab 4: Akun & Login --}}
                    <div x-show="tab === 'akun'" x-cloak x-transition.opacity>
                        <div class="flex items-center gap-2 p-3 mb-3 rounded-xl bg-blue-50 border border-blue-100 text-sm">
                            <i class="bi bi-info-circle-fill text-blue-600"></i>
                            <div>Username siswa otomatis terikat dengan NIS. Ubah kata sandi portal jika siswa lupa password.</div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Username</label>
                                <input type="text" class="form-control font-monospace" value="{{ $siswa->user?->username ?? $siswa->nis }}" readonly disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kata Sandi Baru</label>
                                <input type="password" class="form-control font-monospace" name="password" placeholder="Kosongkan jika tidak diubah">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-between items-center mt-4 pt-3 border-t border-slate-200">
                        <a href="{{ route('cbt.admin.master.siswa.index') }}" class="btn btn-outline-secondary px-3">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Siswa
                        </a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $('#formUploadFoto').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);

        $.ajax({
            url: '{{ route('cbt.admin.master.siswa.upload_foto', $siswa->id) }}',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function (res) {
                if (res.status) {
                    Swal.fire('Berhasil!', res.message || 'Foto siswa berhasil diperbarui.', 'success');
                    if (res.src) {
                        $('#avatar-siswa').attr('src', res.src);
                    }
                } else {
                    Swal.fire('Gagal!', res.message || 'Gagal mengunggah foto.', 'error');
                }
            },
            error: function () {
                Swal.fire('Error!', 'Terjadi kesalahan sistem saat mengunggah foto.', 'error');
            }
        });
    });

    $('#btnHapusFoto').on('click', function () {
        Swal.fire({
            title: 'Hapus Foto Siswa?',
            text: 'Foto profil siswa akan dihapus dan kembali ke foto default.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                $.ajax({
                    url: '{{ route('cbt.admin.master.siswa.update', $siswa->id) }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'PUT',
                        foto: ''
                    },
                    dataType: 'json',
                    success: function (r) {
                        if (r.status || r.insert) {
                            Swal.fire('Berhasil!', 'Foto siswa berhasil dihapus.', 'success');
                            $('#avatar-siswa').attr('src', '/assets/img/siswa_sm.png');
                        }
                    }
                });
            }
        });
    });
</script>
@endpush
