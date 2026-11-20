@extends('layouts.cbt_admin')
@section('title', 'Registrasi & Import Siswa')
@section('page-title', 'Registrasi & Import Siswa')
@section('page-icon', 'bi-person-plus-fill')
@section('page-subtitle', 'Tambahkan data siswa secara manual atau impor dari berkas Excel/CSV')

@section('content')
@php
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpMono = $inp.' font-mono';
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-4 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-4 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnSoft = $btnBase.' border border-primary-500/40 bg-white px-2.5 py-2 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500';
    $btnSuccess = $btnBase.' bg-emerald-600 px-4 py-1.5 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $tabBase = 'inline-flex items-center gap-1 border-b-2 px-3 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2';
    $tabOn = 'border-primary-600 text-primary-700 focus-visible:ring-primary-500';
    $tabOff = 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 focus-visible:ring-slate-400';
@endphp

<div class="cbt-card mb-4" x-data="{ tab: 'manual' }" x-init="tab = new URLSearchParams(window.location.search).get('tab') === 'import' ? 'import' : 'manual'">
    <div class="border-b border-slate-200 px-4">
        <div class="flex flex-wrap items-center gap-1" id="siswaTabs" role="tablist">
            <button class="{{ $tabBase }} -mb-px" :class="tab === 'manual' ? '{{ $tabOn }}' : '{{ $tabOff }}'" type="button" @click="tab = 'manual'">
                <i class="bi bi-pencil-square"></i> Registrasi Manual
            </button>
            <button class="{{ $tabBase }} -mb-px" :class="tab === 'import' ? '{{ $tabOn }}' : '{{ $tabOff }}'" type="button" @click="tab = 'import'">
                <i class="bi bi-file-earmark-excel"></i> Impor Excel / CSV
            </button>
        </div>
    </div>

    <div class="p-4">
        {{-- Tab: Registrasi Manual --}}
        <div x-show="tab === 'manual'" x-transition.opacity>
            <form id="formManualSiswa" action="{{ route('cbt.admin.master.siswa.store') }}" method="POST">
                @csrf
                <div class="mb-4 flex items-center gap-2 rounded-xl border border-blue-100 bg-blue-50 p-3 text-sm">
                    <i class="bi bi-info-circle-fill text-lg text-blue-600"></i>
                    <div>Siswa yang didaftarkan akan otomatis dibuatkan akun login portal peserta ujian dengan username berupa <b>NIS</b>.</div>
                </div>

                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}">Nama Lengkap Siswa <span class="text-red-600">*</span></label>
                        <input type="text" class="{{ $inp }}" name="nama_siswa" required placeholder="Contoh: Muhammad Farhan">
                    </div>
                    <div class="col-span-12 md:col-span-3">
                        <label class="{{ $lbl }}">NIS <span class="text-red-600">*</span></label>
                        <input type="text" class="{{ $inpMono }}" name="nis" required placeholder="Nomor Induk Siswa">
                    </div>
                    <div class="col-span-12 md:col-span-3">
                        <label class="{{ $lbl }}">NISN</label>
                        <input type="text" class="{{ $inpMono }}" name="nisn" placeholder="10 Digit NISN">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}">Nomor Peserta Ujian</label>
                        <input type="text" class="{{ $inpMono }}" name="participant_number" placeholder="Otomatis jika kosong">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}">Kelas / Rombel</label>
                        <select class="{{ $inp }}" name="classroom_id">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($classrooms as $c)
                                <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}">Jenis Kelamin</label>
                        <select class="{{ $inp }}" name="jenis_kelamin">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}">Agama</label>
                        <select class="{{ $inp }}" name="agama">
                            <option value="Islam">Islam</option>
                            <option value="Kristen">Kristen</option>
                            <option value="Katolik">Katolik</option>
                            <option value="Hindu">Hindu</option>
                            <option value="Buddha">Buddha</option>
                            <option value="Khonghucu">Khonghucu</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}">Tempat Lahir</label>
                        <input type="text" class="{{ $inp }}" name="tempat_lahir" placeholder="Kota Lahir">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="{{ $lbl }}">Tanggal Lahir</label>
                        <input type="date" class="{{ $inp }}" name="tanggal_lahir">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}">Nomor HP / WhatsApp</label>
                        <input type="text" class="{{ $inpMono }}" name="hp" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="{{ $lbl }}">Alamat Tempat Tinggal</label>
                        <input type="text" class="{{ $inp }}" name="alamat" placeholder="Alamat jalan / domisili">
                    </div>
                </div>

                <div class="mt-4 flex justify-end gap-2 border-t border-slate-200 pt-3">
                    <a href="{{ route('cbt.admin.master.siswa.index') }}" class="{{ $btnGhost }}">
                        <i class="bi bi-arrow-left"></i> Batal
                    </a>
                    <button type="submit" class="{{ $btnPrimary }}">
                        <i class="bi bi-save"></i> Simpan Data Siswa
                    </button>
                </div>
            </form>
        </div>

        {{-- Tab: Impor Excel / CSV --}}
        <div x-show="tab === 'import'" x-cloak x-transition.opacity>
            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 lg:col-span-5">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <h6 class="mb-3 flex items-center font-bold text-slate-800"><i class="bi bi-info-circle-fill mr-2 text-blue-600"></i>Panduan Impor Massal</h6>
                        <ol class="mb-4 list-decimal space-y-2 pl-3 text-sm text-slate-500">
                            <li>Gunakan format file CSV / Excel yang disediakan oleh sistem.</li>
                            <li>Kolom <b>Nama Lengkap</b> dan <b>NIS</b> wajib diisi dan NIS tidak boleh duplikat.</li>
                            <li>Pilih kelas tujuan agar seluruh siswa yang diimpor otomatis terdaftar di rombel tersebut.</li>
                            <li>Akun login peserta ujian akan otomatis dibuat dengan password default <code class="rounded bg-white px-1.5 py-0.5 text-xs">siswa123</code> jika dikosongkan.</li>
                        </ol>
                        <div class="grid">
                            <a href="{{ route('cbt.admin.master.siswa.template') }}" class="{{ $btnSoft }}">
                                <i class="bi bi-file-earmark-arrow-down"></i> Unduh Format Template CSV
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-7">
                    <form id="formImportSiswa" action="{{ route('cbt.admin.master.siswa.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <div class="mb-3">
                                <label class="{{ $lbl }}">Pilih Rombel / Kelas Tujuan</label>
                                <select name="classroom_id" id="importClassroomSelect" class="{{ $inp }}" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    @foreach ($classrooms as $c)
                                        <option value="{{ $c->id }}" {{ $classId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="{{ $lbl }}">Pilih Berkas Siswa (.csv, .xls, .xlsx)</label>
                                <input type="file" id="fileImportSiswa" name="file_siswa" class="{{ $inp }}" accept=".csv, .xls, .xlsx" required>
                                <p class="mt-1 text-xs text-slate-500">Unduh contoh: <a href="{{ route('cbt.admin.master.siswa.template') }}" class="text-blue-600 hover:underline">Format Template CSV</a>. Kolom wajib: <b>Nama Lengkap</b> dan <b>NIS</b>.</p>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="{{ $btnSuccess }}">
                                    <i class="bi bi-cloud-arrow-up-fill"></i> Impor Sekarang ke Database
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
