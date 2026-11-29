@extends('layouts.cbt_student')

@section('title', 'Akun Saya')

@section('content')
<div class="space-y-6">
    <!-- Top Action Bar (Consistent with other student pages) -->
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
            <i class="ri ri-arrow-left-line"></i>
            <span>Kembali</span>
        </a>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2">
                <i class="ri ri-edit-box-line"></i>
                <span class="hidden sm:inline">Daftar Ujian</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- ══ LEFT COLUMN: PROFILE CARD ══ -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Header Gradient with Photo -->
            <div class="bg-gradient-to-r from-blue-600 to-[#00238f] p-6 sm:p-8 text-center relative flex justify-center">
                <div class="w-36 h-36 rounded-2xl border-4 border-white shadow-lg overflow-hidden bg-white/20 flex items-center justify-center text-white text-5xl">
                    @if($siswa?->foto_url)
                        <img src="{{ $siswa->foto_url }}" alt="Foto Siswa" class="w-full h-full object-cover">
                    @else
                        <i class="ri ri-user-fill"></i>
                    @endif
                </div>
            </div>

            <div class="p-5 sm:p-6 text-center space-y-3">
                <h3 class="text-lg font-extrabold text-slate-900">{{ $siswa?->name ?? $user->name }}</h3>
                <p class="text-xs text-slate-500 font-mono">NIS: {{ $siswa?->nis ?? '-' }}</p>
                <p class="text-xs text-slate-500 font-semibold uppercase tracking-wider">Profil Saya</p>

                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                        <i class="ri ri-graduation-cap-fill"></i>
                        <span>{{ $siswa?->classroom?->name ?? 'Semua Kelas' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <i class="ri ri-shield-check-line"></i>
                        <span>Siswa Aktif</span>
                    </span>
                </div>
            </div>

            <div class="border-t border-slate-100 divide-y divide-slate-100 text-xs">
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="ri ri-article-line text-blue-600"></i>
                        <span>NISN</span>
                    </span>
                    <span class="font-bold font-mono text-slate-800">{{ $siswa?->nisn ?? '-' }}</span>
                </div>
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="ri ri-user-line text-blue-600"></i>
                        <span>Jenis Kelamin</span>
                    </span>
                    <span class="font-bold text-slate-800">{{ ($siswa?->jenis_kelamin ?? 'L') === 'P' ? 'Perempuan' : 'Laki-laki' }}</span>
                </div>
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="ri ri-calendar-line text-blue-600"></i>
                        <span>Tanggal Lahir</span>
                    </span>
                    <span class="font-bold text-slate-800">{{ $siswa?->tanggal_lahir ? date('d M Y', strtotime($siswa->tanggal_lahir)) : '-' }}</span>
                </div>
                <div class="flex justify-between items-center px-6 py-3.5">
                    <span class="text-slate-500 font-medium flex items-center gap-2">
                        <i class="ri ri-phone-line text-blue-600"></i>
                        <span>No. HP</span>
                    </span>
                    <span class="font-bold text-slate-800 font-mono">{{ $siswa?->hp ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- ══ RIGHT COLUMN: FORM DATA SISWA & PASSWORD ══ -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Form Data Pribadi Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm font-bold">
                        <i class="ri ri-id-card-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Data Pribadi</h3>
                        <p class="text-[11px] text-slate-400">Lengkapi informasi diri Anda</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('cbt.akun_siswa.update_profile') }}" class="space-y-4">
                    @csrf
                    @php
                        $profileErrors = $errors->getMessages();
                        unset($profileErrors['username'], $profileErrors['current_password'], $profileErrors['new_password']);
                    @endphp
                    @if(! empty($profileErrors))
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 space-y-1">
                            @foreach($profileErrors as $messages)
                                @foreach($messages as $message)
                                    <p class="flex items-start gap-1.5"><i class="ri ri-error-warning-line mt-0.5 shrink-0"></i><span>{{ $message }}</span></p>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Nama Lengkap <span class="text-rose-600">*</span>
                            </label>
                            <input id="name" type="text" name="name" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('name', $siswa?->name) }}">
                            @error('name')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="birth_place" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Tempat Lahir
                            </label>
                            <input id="birth_place" type="text" name="birth_place"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('birth_place', $siswa?->birth_place) }}">
                        </div>

                        <div>
                            <label for="birth_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Tanggal Lahir
                            </label>
                            <input id="birth_date" type="date" name="birth_date"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('birth_date', $siswa?->birth_date?->format('Y-m-d')) }}">
                        </div>

                        <div>
                            <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                No. HP
                            </label>
                            <input id="phone" type="tel" name="phone"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('phone', $siswa?->hp) }}">
                        </div>

                        <div>
                            <label for="gender" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Jenis Kelamin
                            </label>
                            <select id="gender" name="gender"
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition bg-white">
                                <option value="">Pilih...</option>
                                <option value="L" {{ old('gender', $siswa?->gender ?? 'L') === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('gender', $siswa?->gender) === 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                        <div>
                            <label for="child_order" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Anak ke-berapa
                            </label>
                            <input id="child_order" type="number" name="child_order" min="1" max="20"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('child_order', $siswa?->child_order) }}">
                        </div>

                        <div>
                            <label for="total_siblings" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Jumlah Saudara
                            </label>
                            <input id="total_siblings" type="number" name="total_siblings" min="0" max="20"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('total_siblings', $siswa?->total_siblings) }}">
                        </div>

                        <div>
                            <label for="weight" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Berat Badan (kg)
                            </label>
                            <input id="weight" type="number" name="weight" min="0" max="300" step="0.01"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('weight', $siswa?->weight) }}">
                        </div>

                        <div>
                            <label for="height" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Tinggi Badan (cm)
                            </label>
                            <input id="height" type="number" name="height" min="0" max="300" step="0.01"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('height', $siswa?->height) }}">
                        </div>

                        <div>
                            <label for="distance_to_school" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Jarak ke Sekolah (km)
                            </label>
                            <input id="distance_to_school" type="number" name="distance_to_school" min="0" max="500"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('distance_to_school', $siswa?->distance_to_school) }}">
                        </div>

                        <div>
                            <label for="travel_time" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                                Waktu Tempuh (menit)
                            </label>
                            <input id="travel_time" type="number" name="travel_time" min="0" max="1440"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   value="{{ old('travel_time', $siswa?->travel_time) }}">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 py-3 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-400 focus-visible:ring-offset-2">
                            <i class="ri ri-save-line"></i>
                            <span>Simpan Data Pribadi</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Form Ganti Password Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-sm font-bold">
                        <i class="ri ri-shield-keyhole-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Ganti Username &amp; Password</h3>
                        <p class="text-[11px] text-slate-400">Perbarui nama pengguna dan kata sandi akun ujian Anda</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('cbt.akun_siswa.update') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Username
                        </label>
                        <input id="username" type="text" name="username" minlength="3" maxlength="50"
                               autocomplete="username"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               value="{{ old('username', $user->username) }}">
                        <p class="text-[11px] text-slate-400 mt-1">Kosongkan untuk tidak mengubah username.</p>
                        @error('username')
                            <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Password Saat Ini <span class="text-rose-600">*</span>
                        </label>
                        <div class="relative" x-data="{ show: false }">
                            <input id="current_password" :type="show ? 'text' : 'password'" name="current_password" required
                                   autocomplete="current-password" placeholder="Masukkan password saat ini"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-11 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                            <button type="button" @click="show = !show" tabindex="-1"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 transition"
                                    :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                                <i class="ri" :class="show ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new_password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                            Password Baru
                        </label>
                        <div class="relative" x-data="{ show: false }">
                            <input id="new_password" :type="show ? 'text' : 'password'" name="new_password"
                                   minlength="{{ $passwordMinimal }}" autocomplete="new-password" placeholder="Masukkan password baru"
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-11 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                            <button type="button" @click="show = !show" tabindex="-1"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-slate-600 transition"
                                    :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                                <i class="ri" :class="show ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">Minimal {{ $passwordMinimal }} karakter dan tidak boleh sama dengan password lama. Kosongkan untuk tidak mengubah.</p>
                        @error('new_password')
                            <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="bg-sky-50 border border-sky-200 rounded-2xl p-3.5 text-xs text-sky-800 flex items-start gap-2.5">
                        <i class="ri ri-information-fill text-sky-600 text-sm shrink-0 mt-0.5"></i>
                        <span><strong>Tips keamanan:</strong> Gunakan kombinasi huruf, angka, dan simbol untuk password yang kuat dan mudah diingat.</span>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 py-3 px-5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/20 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400 focus-visible:ring-offset-2">
                            <i class="ri ri-save-line"></i>
                            <span>Simpan Password Baru</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Informasi Lainnya Card -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm font-bold">
                        <i class="ri ri-information-line"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Informasi Lembaga & Ujian</h3>
                        <p class="text-[11px] text-slate-400">Data institusi dan periode aktif</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
                            <i class="ri ri-building-line"></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Sekolah</span>
                            <span class="font-bold text-xs text-slate-800 truncate block">{{ \App\Models\AppSetting::instance()->school_name ?? 'SMK/SMA Negeri' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-3.5 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                            <i class="ri ri-calendar-check-line"></i>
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
