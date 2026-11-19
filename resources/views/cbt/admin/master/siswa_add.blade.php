@extends('layouts.cbt_admin')
@section('title', 'Registrasi & Import Siswa')
@section('page-title', 'Registrasi & Import Siswa')
@section('page-icon', 'bi-person-plus-fill')
@section('page-subtitle', 'Tambahkan data siswa secara manual atau impor dari berkas Excel/CSV')

@section('content')

<div class="card pas-card border-0 shadow-sm mb-4" x-data="{ tab: 'manual' }" x-init="tab = new URLSearchParams(window.location.search).get('tab') === 'import' ? 'import' : 'manual'">
    <div class="card-header bg-white border-bottom p-0">
        <ul class="nav nav-tabs nav-tabs-premium px-4" id="siswaTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link" :class="{ 'active': tab === 'manual' }" type="button" @click="tab = 'manual'">
                    <i class="bi bi-pencil-square me-2"></i>Registrasi Manual
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" :class="{ 'active': tab === 'import' }" type="button" @click="tab = 'import'">
                    <i class="bi bi-file-earmark-excel me-2"></i>Impor Excel / CSV
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        {{-- Tab: Registrasi Manual --}}
        <div x-show="tab === 'manual'" x-transition.opacity>
            <form id="formManualSiswa" action="{{ route('cbt.admin.master.siswa.store') }}" method="POST">
                @csrf
                <div class="flex items-center gap-2 p-3 mb-4 rounded-xl bg-blue-50 border border-blue-100 text-sm">
                    <i class="bi bi-info-circle-fill text-blue-600 text-lg"></i>
                    <div>Siswa yang didaftarkan akan otomatis dibuatkan akun login portal peserta ujian dengan username berupa <b>NIS</b>.</div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nama Lengkap Siswa <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="nama_siswa" required placeholder="Contoh: Muhammad Farhan">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NIS <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace" name="nis" required placeholder="Nomor Induk Siswa">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">NISN</label>
                        <input type="text" class="form-control font-monospace" name="nisn" placeholder="10 Digit NISN">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor Peserta Ujian</label>
                        <input type="text" class="form-control font-monospace" name="participant_number" placeholder="Otomatis jika kosong">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Kelas / Rombel</label>
                        <select class="form-select" name="classroom_id">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($classrooms as $c)
                                <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Jenis Kelamin</label>
                        <select class="form-select" name="jenis_kelamin">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Agama</label>
                        <select class="form-select" name="agama">
                            <option value="Islam">Islam</option>
                            <option value="Kristen">Kristen</option>
                            <option value="Katolik">Katolik</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Buddha">Buddha</option>
                            <option value="Khonghucu">Khonghucu</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tempat Lahir</label>
                        <input type="text" class="form-control" name="tempat_lahir" placeholder="Kota Lahir">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal Lahir</label>
                        <input type="date" class="form-control" name="tanggal_lahir">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Nomor HP / WhatsApp</label>
                        <input type="text" class="form-control font-monospace" name="hp" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Alamat Tempat Tinggal</label>
                        <input type="text" class="form-control" name="alamat" placeholder="Alamat jalan / domisili">
                    </div>
                </div>

                <div class="flex justify-end gap-2 mt-4 pt-3 border-t border-slate-200">
                    <a href="{{ route('cbt.admin.master.siswa.index') }}" class="btn btn-outline-secondary px-4">
                        <i class="bi bi-arrow-left me-1"></i> Batal
                    </a>
                    <button type="submit" class="btn btn-primary px-4 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Data Siswa
                    </button>
                </div>
            </form>
        </div>

        {{-- Tab: Impor Excel / CSV --}}
        <div x-show="tab === 'import'" x-cloak x-transition.opacity>
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                        <h6 class="font-bold mb-3 text-slate-800"><i class="bi bi-info-circle-fill text-blue-600 me-2"></i>Panduan Impor Massal</h6>
                        <ol class="small text-slate-500 ps-3 mb-4 space-y-2 list-decimal">
                            <li>Gunakan format file CSV / Excel yang disediakan oleh sistem.</li>
                            <li>Kolom <b>Nama Lengkap</b> dan <b>NIS</b> wajib diisi dan NIS tidak boleh duplikat.</li>
                            <li>Pilih kelas tujuan agar seluruh siswa yang diimpor otomatis terdaftar di rombel tersebut.</li>
                            <li>Akun login peserta ujian akan otomatis dibuat dengan password default <code class="bg-white px-1.5 py-0.5 rounded text-xs">siswa123</code> jika dikosongkan.</li>
                        </ol>
                        <div class="grid">
                            <a href="{{ route('cbt.admin.master.siswa.template') }}" class="btn btn-outline-primary btn-sm fw-bold py-2">
                                <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Format Template CSV
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <form id="formImportSiswa" action="{{ route('cbt.admin.master.siswa.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="p-4 bg-white rounded-xl border border-slate-200">
                            <div class="mb-3">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Rombel / Kelas Tujuan</label>
                                <select name="classroom_id" id="importClassroomSelect" class="form-select" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    @foreach ($classrooms as $c)
                                        <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">Pilih Berkas Siswa (.csv, .xls, .xlsx)</label>
                                <input type="file" id="fileImportSiswa" name="file_siswa" class="form-control" accept=".csv, .xls, .xlsx" required>
                                <p class="form-text mt-1 small text-slate-500">Unduh contoh: <a href="{{ route('cbt.admin.master.siswa.template') }}" class="text-blue-600 hover:underline">Format Template CSV</a>. Kolom wajib: <b>Nama Lengkap</b> dan <b>NIS</b>.</p>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="btn btn-success fw-bold px-4">
                                    <i class="bi bi-cloud-arrow-up-fill me-1"></i> Impor Sekarang ke Database
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
