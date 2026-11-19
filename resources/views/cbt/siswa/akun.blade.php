@extends('layouts.cbt_student')

@section('title', 'Akun Saya')

@section('header-right')
    <a href="{{ route('cbt.siswa.dashboard') }}"
       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-bold shadow-xs transition">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar Ujian
    </a>
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Page Header (CI4 Parity) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-2 border-b border-slate-200/80">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                <i class="bi bi-person-circle text-blue-600"></i>
                <span>Profil Saya</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Kelola informasi akun dan kata sandi Anda</p>
        </div>
        <div>
            <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs transition">
                <i class="bi bi-house-door-fill"></i>
                <span>Beranda</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- ══ LEFT COLUMN: PROFILE CARD (CI4 Parity) ══ -->
        <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Header Gradient with Photo -->
            <div class="bg-gradient-to-r from-blue-600 to-[#00238f] p-8 text-center relative flex justify-center">
                <div class="w-36 h-36 rounded-2xl border-4 border-white shadow-lg overflow-hidden bg-white/20 flex items-center justify-center text-white text-5xl">
                    @if($siswa?->foto_url)
                        <img src="{{ $siswa->foto_url }}" alt="Foto Siswa" class="w-full h-full object-cover">
                    @else
                        <i class="bi bi-person-fill"></i>
                    @endif
                </div>
            </div>

            <div class="p-6 text-center space-y-3">
                <h3 class="text-lg font-extrabold text-slate-900">{{ $siswa?->name ?? $user->name }}</h3>
                <p class="text-xs text-slate-500 font-mono">NIS: {{ $siswa?->nis ?? '-' }}</p>

                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="bi bi-mortarboard-fill"></i>
                        <span>{{ $siswa?->classroom?->name ?? 'Semua Kelas' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="bi bi-shield-check"></i>
                        <span>Siswa Aktif</span>
                    </span>
                </div>
            </div>

            <div class="border-t border-slate-100 divide-y divide-slate-100 text-xs">
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="bi bi-card-text text-blue-600"></i>
                        <span>NISN</span>
                    </span>
                    <span class="font-bold font-mono text-slate-800">{{ $siswa?->nisn ?? '-' }}</span>
                </div>
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="bi bi-gender-ambiguous text-blue-600"></i>
                        <span>Jenis Kelamin</span>
                    </span>
                    <span class="font-bold text-slate-800">{{ ($siswa?->jenis_kelamin ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' }}</span>
                </div>
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="bi bi-calendar-date text-blue-600"></i>
                        <span>Tanggal Lahir</span>
                    </span>
                    <span class="font-bold text-slate-800">{{ $siswa?->tanggal_lahir ? date('d M Y', strtotime($siswa->tanggal_lahir)) : '-' }}</span>
                </div>
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="bi bi-telephone text-blue-600"></i>
                        <span>No. HP</span>
                    </span>
                    <span class="font-bold text-slate-800 font-mono">{{ $siswa?->hp ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- ══ RIGHT COLUMN: FORM GANTI PASSWORD & INFO (CI4 Parity) ══ -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Form Ganti Password Card -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-4">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Ganti Password</h3>
                        <p class="text-xs text-slate-500">Perbarui kata sandi akun ujian Anda</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('cbt.akun_siswa.update') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Nama Pengguna (Username Login)
                        </label>
                        <input id="username" type="text" name="username" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               minlength="3" maxlength="50" value="{{ old('username', $user->username) }}">
                        <p class="text-[11px] text-slate-400 mt-1">Ubah hanya bila diminta panitia; nomor peserta ujian tetap.</p>
                    </div>

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Password Saat Ini <span class="text-rose-600">*</span>
                        </label>
                        <input id="current_password" type="password" name="current_password" required
                               autocomplete="current-password" placeholder="Masukkan password saat ini"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    </div>

                    <div>
                        <label for="new_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Password Baru
                        </label>
                        <input id="new_password" type="password" name="new_password"
                               minlength="{{ $passwordMinimal }}" autocomplete="new-password" placeholder="Masukkan password baru"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                        <p class="text-[11px] text-slate-400 mt-1">Minimal {{ $passwordMinimal }} karakter dan tidak boleh sama dengan password lama.</p>
                    </div>

                    <div class="bg-sky-50 border border-sky-200 rounded-2xl p-3.5 text-xs text-sky-800 flex items-start gap-2.5">
                        <i class="bi bi-info-circle-fill text-sky-600 text-sm shrink-0 mt-0.5"></i>
                        <span><strong>Tips keamanan:</strong> Gunakan kombinasi huruf, angka, dan simbol untuk password yang kuat dan mudah diingat.</span>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 py-3 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/20 transition">
                            <i class="bi bi-save"></i>
                            <span>Simpan Password Baru</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Informasi Lainnya Card (CI4 Parity) -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <i class="bi bi-info-circle text-blue-600 text-base"></i>
                    <h4 class="text-sm font-bold text-slate-800">Informasi Lembaga & Ujian</h4>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                            <i class="bi bi-building"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Sekolah</span>
                            <span class="font-bold text-xs text-slate-800 truncate block">{{ \App\Models\AppSetting::instance()->school_name ?? 'SMK/SMA Negeri' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Tahun Ajaran</span>
                            <span class="font-bold text-xs text-slate-800 truncate block">{{ date('Y') }}/{{ date('Y') + 1 }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
