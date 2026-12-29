@extends('layouts.cbt_student')

@section('title', 'Akun Saya')

@section('content')
@php
    $hasSecurityError = $errors->has('username') || $errors->has('current_password') || $errors->has('new_password');
    $kurangProfil = \App\Support\KelengkapanProfilSiswa::kurang($siswa);
    $genderCode = $siswa?->gender ?? $siswa?->jenis_kelamin ?? 'L';
    $birthDate = $siswa?->birth_date ?? $siswa?->tanggal_lahir;
    $birthDateFormatted = $birthDate
        ? ($birthDate instanceof \Carbon\CarbonInterface ? $birthDate->format('d M Y') : date('d M Y', strtotime((string) $birthDate)))
        : '-';
@endphp

<div class="space-y-4 sm:space-y-6"
     x-data="{ showPasswordModal: {{ $hasSecurityError ? 'true' : 'false' }} }"
     @keydown.escape.window="showPasswordModal = false">
    <!-- ══ TOP ACTION BAR (Konsisten dengan /cbt/siswa/jadwal) ══ -->
    <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-3 bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
        <a href="{{ route('cbt.siswa.dashboard') }}" class="inline-flex items-center gap-1.5 sm:gap-2 px-4 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-full text-xs font-bold transition min-h-[36px] focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 focus-visible:ring-offset-2">
            <i class="ri ri-arrow-left-line text-primary-600"></i>
            <span>Kembali</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="showPasswordModal = true"
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/90 rounded-full text-xs font-bold shadow-xs transition min-h-[36px] cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2">
                <i class="ri ri-shield-keyhole-line text-amber-600"></i>
                <span class="sm:hidden">Keamanan</span>
                <span class="hidden sm:inline">Ganti Password &amp; Username</span>
            </button>

            <a href="{{ route('cbt.siswa.jadwal') }}" class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-primary-600 hover:bg-primary-700 text-white rounded-full text-xs font-bold shadow-xs transition min-h-[36px] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                <i class="ri ri-edit-box-line"></i>
                <span class="sm:hidden">Ujian</span>
                <span class="hidden sm:inline">Daftar Ujian</span>
            </a>
        </div>
    </div>

    {{-- Flash Status --}}
    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/90 px-4 py-3 text-xs text-emerald-800 flex items-center gap-2.5 shadow-xs" role="status">
            <i class="ri ri-checkbox-circle-fill text-emerald-600 text-base shrink-0"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @elseif(session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 px-4 py-3 text-xs text-rose-800 flex items-center gap-2.5 shadow-xs" role="alert">
            <i class="ri ri-error-warning-fill text-rose-600 text-base shrink-0"></i>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif

    @if($kurangProfil !== [])
        <div class="rounded-2xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs text-amber-900 flex items-start gap-2.5 shadow-xs" role="alert">
            <i class="ri ri-error-warning-fill text-amber-600 text-base shrink-0 mt-0.5"></i>
            <div class="space-y-1.5">
                <p class="font-bold">Profil Anda belum lengkap. Lengkapi data wajib berikut sebelum mengikuti ujian atau mengakses menu lainnya:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($kurangProfil as $kunci)
                        <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                            {{ \App\Support\KelengkapanProfilSiswa::label($kunci) }}
                        </span>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
        <!-- ══ LEFT COLUMN: PROFILE CARD ══ -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <!-- Header Gradient with Photo & Watermark -->
            <div class="relative bg-gradient-to-br from-primary-600 to-[#00238f] p-5 sm:p-7 text-center overflow-hidden">
                <div aria-hidden="true"
                     class="pointer-events-none select-none absolute inset-0 bg-white opacity-[0.07]"
                     style="-webkit-mask-image: url('{{ asset('assets/img/logo-card.png') }}'); mask-image: url('{{ asset('assets/img/logo-card.png') }}'); -webkit-mask-repeat: no-repeat; mask-repeat: no-repeat; -webkit-mask-position: top right; mask-position: top right; -webkit-mask-size: 200px; mask-size: 200px;">
                </div>

                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-20 h-20 sm:w-28 sm:h-28 rounded-2xl border-[3px] border-white/90 shadow-lg overflow-hidden bg-white/15 flex items-center justify-center text-white text-3xl sm:text-4xl">
                        @if($siswa?->foto_url)
                            <img src="{{ $siswa->foto_url }}" alt="Foto Siswa" class="w-full h-full object-cover">
                        @else
                            <i class="ri ri-user-fill"></i>
                        @endif
                    </div>

                    <span class="mt-3 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/15 text-white/90 border border-white/20">
                        Profil Saya
                    </span>
                </div>
            </div>

            <div class="p-4 sm:p-5 text-center space-y-2.5">
                <div>
                    <h3 class="text-base sm:text-lg font-extrabold text-slate-900 leading-snug">{{ $siswa?->name ?? $user->name }}</h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 font-mono mt-0.5">
                        NIS: {{ $siswa?->nis ?? '-' }} &bull; ID: {{ $user->username }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center justify-center gap-1.5 pt-0.5">
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-bold bg-primary-50 text-primary-700 border border-primary-200/80">
                        <i class="ri ri-graduation-cap-fill"></i>
                        <span>{{ $siswa?->classroom?->name ?? 'Semua Kelas' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                        <i class="ri ri-shield-check-line"></i>
                        <span>Siswa Aktif</span>
                    </span>
                </div>
            </div>

            <div class="border-t border-slate-100 grid grid-cols-2 lg:grid-cols-1 divide-y divide-slate-100 text-xs">
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center px-4 sm:px-5 py-2.5 sm:py-3 border-r lg:border-r-0 border-slate-100">
                    <span class="text-[10px] lg:text-xs text-slate-400 lg:text-slate-500 font-medium flex items-center gap-1.5">
                        <i class="ri ri-article-line text-primary-600"></i>
                        <span>NISN</span>
                    </span>
                    <span class="font-bold font-mono text-slate-800 mt-0.5 lg:mt-0">{{ $siswa?->nisn ?? '-' }}</span>
                </div>
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center px-4 sm:px-5 py-2.5 sm:py-3">
                    <span class="text-[10px] lg:text-xs text-slate-400 lg:text-slate-500 font-medium flex items-center gap-1.5">
                        <i class="ri ri-user-line text-primary-600"></i>
                        <span>Jenis Kelamin</span>
                    </span>
                    <span class="font-bold text-slate-800 mt-0.5 lg:mt-0">{{ $genderCode === 'P' ? 'Perempuan' : 'Laki-laki' }}</span>
                </div>
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center px-4 sm:px-5 py-2.5 sm:py-3 border-r lg:border-r-0 border-slate-100">
                    <span class="text-[10px] lg:text-xs text-slate-400 lg:text-slate-500 font-medium flex items-center gap-1.5">
                        <i class="ri ri-calendar-line text-primary-600"></i>
                        <span>Tanggal Lahir</span>
                    </span>
                    <span class="font-bold text-slate-800 mt-0.5 lg:mt-0">{{ $birthDateFormatted }}</span>
                </div>
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-center px-4 sm:px-5 py-2.5 sm:py-3">
                    <span class="text-[10px] lg:text-xs text-slate-400 lg:text-slate-500 font-medium flex items-center gap-1.5">
                        <i class="ri ri-phone-line text-primary-600"></i>
                        <span>No. HP</span>
                    </span>
                    <span class="font-bold text-slate-800 font-mono mt-0.5 lg:mt-0">{{ $siswa?->hp ?? '-' }}</span>
                </div>
            </div>

            <div class="border-t border-slate-100 p-4 sm:p-5 bg-slate-50/60">
                <button type="button" @click="showPasswordModal = true"
                        class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 hover:border-primary-300 hover:text-primary-700 rounded-xl text-xs font-bold shadow-xs transition cursor-pointer min-h-[40px]">
                    <i class="ri ri-lock-password-line text-primary-600"></i>
                    <span>Ubah Password &amp; Username</span>
                </button>
            </div>
        </div>

        <!-- ══ RIGHT COLUMN: FORM DATA SISWA & INFO ══ -->
        <div class="lg:col-span-7 space-y-4 sm:space-y-6">
            <!-- Form Data Pribadi Card -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center text-sm font-bold shrink-0">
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

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Nama Lengkap <span class="text-rose-600">*</span>
                            </label>
                            <input id="name" type="text" name="name" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('name', $siswa?->name) }}">
                            @error('name')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="birth_place" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Tempat Lahir <span class="text-rose-600">*</span>
                            </label>
                            <input id="birth_place" type="text" name="birth_place" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('birth_place', $siswa?->birth_place) }}">
                        </div>

                        <div>
                            <label for="birth_date" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Tanggal Lahir <span class="text-rose-600">*</span>
                            </label>
                            <input id="birth_date" type="date" name="birth_date" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('birth_date', $siswa?->birth_date?->format('Y-m-d')) }}">
                        </div>

                        <div>
                            <label for="phone" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                No. HP <span class="text-rose-600">*</span>
                            </label>
                            <input id="phone" type="tel" name="phone" required
                                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('phone', $siswa?->hp) }}">
                        </div>

                        <div>
                            <label for="gender" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Jenis Kelamin <span class="text-rose-600">*</span>
                            </label>
                            <select id="gender" name="gender" required
                                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition bg-white">
                                <option value="">Pilih...</option>
                                <option value="L" {{ old('gender', $genderCode) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('gender', $genderCode) === 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:gap-4 pt-3.5 border-t border-slate-100">
                        <div>
                            <label for="child_order" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Anak ke-berapa <span class="text-rose-600">*</span>
                            </label>
                            <input id="child_order" type="number" name="child_order" min="1" max="20" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('child_order', $siswa?->child_order) }}">
                        </div>

                        <div>
                            <label for="total_siblings" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Jumlah Saudara <span class="text-rose-600">*</span>
                            </label>
                            <input id="total_siblings" type="number" name="total_siblings" min="0" max="20" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('total_siblings', $siswa?->total_siblings) }}">
                        </div>

                        <div>
                            <label for="weight" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Berat (kg) <span class="text-rose-600">*</span>
                            </label>
                            <input id="weight" type="number" name="weight" min="0" max="300" step="0.01" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('weight', $siswa?->weight) }}">
                        </div>

                        <div>
                            <label for="height" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Tinggi (cm) <span class="text-rose-600">*</span>
                            </label>
                            <input id="height" type="number" name="height" min="0" max="300" step="0.01" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('height', $siswa?->height) }}">
                        </div>

                        <div>
                            <label for="distance_to_school" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Jarak (km) <span class="text-rose-600">*</span>
                            </label>
                            <input id="distance_to_school" type="number" name="distance_to_school" min="0" max="500" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('distance_to_school', $siswa?->distance_to_school) }}">
                        </div>

                        <div>
                            <label for="travel_time" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                                Tempuh (menit) <span class="text-rose-600">*</span>
                            </label>
                            <input id="travel_time" type="number" name="travel_time" min="0" max="1440" required
                                   class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                                   value="{{ old('travel_time', $siswa?->travel_time) }}">
                        </div>
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-5 bg-primary-600 hover:bg-primary-700 text-white rounded-full text-xs font-bold shadow-sm transition cursor-pointer min-h-[42px] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                            <i class="ri ri-save-line"></i>
                            <span>Simpan Data Pribadi</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Informasi Lainnya Card -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-4 sm:p-6 space-y-3.5">
                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                    <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm font-bold shrink-0">
                        <i class="ri ri-information-line"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Informasi Lembaga &amp; Ujian</h3>
                        <p class="text-[11px] text-slate-400">Data institusi dan periode aktif</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="flex items-center gap-2.5 p-3 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center text-base shrink-0">
                            <i class="ri ri-building-line"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Sekolah</span>
                            <span class="font-bold text-xs text-slate-800 truncate block">{{ \App\Models\AppSetting::instance()->school_name ?? 'SMK/SMA Negeri' }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 p-3 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base shrink-0">
                            <i class="ri ri-calendar-check-line"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[10px] uppercase font-bold text-slate-400">Tahun Ajaran</span>
                            <span class="font-bold text-xs text-slate-800 truncate block">{{ date('Y') }}/{{ date('Y') + 1 }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ MODAL GANTI PASSWORD & USERNAME ══ -->
    <div x-show="showPasswordModal"
         x-cloak
         style="display: none;"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-password-judul"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
        <div class="fixed inset-0" @click="showPasswordModal = false" aria-hidden="true"></div>

        <div x-show="showPasswordModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-5 py-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center text-base shrink-0">
                        <i class="ri ri-shield-keyhole-fill"></i>
                    </div>
                    <div>
                        <h3 id="modal-password-judul" class="text-sm font-bold text-slate-900">Ganti Password &amp; Username</h3>
                        <p class="text-[11px] text-slate-500">Perbarui nama pengguna dan kata sandi akun ujian Anda</p>
                    </div>
                </div>
                <button type="button" @click="showPasswordModal = false"
                        aria-label="Tutup modal"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition cursor-pointer">
                    <i class="ri ri-close-line text-lg leading-none"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('cbt.akun_siswa.update') }}" class="space-y-4 p-5">
                @csrf

                <div>
                    <label for="username" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                        Username
                    </label>
                    <input id="username" type="text" name="username" minlength="3" maxlength="50"
                           autocomplete="username"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition"
                           value="{{ old('username', $user->username) }}">
                    <p class="text-[11px] text-slate-400 mt-1">Kosongkan untuk tidak mengubah username.</p>
                    @error('username')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="current_password" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                        Password Saat Ini <span class="text-rose-600">*</span>
                    </label>
                    <div class="relative" x-data="{ show: false }">
                        <input id="current_password" :type="show ? 'text' : 'password'" name="current_password" required
                               autocomplete="current-password" placeholder="Masukkan password saat ini"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-11 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        <button type="button" @click="show = !show" tabindex="-1"
                                class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-primary-600 transition cursor-pointer"
                                :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                            <i class="ri" :class="show ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">
                        Password Baru
                    </label>
                    <div class="relative" x-data="{ show: false }">
                        <input id="new_password" :type="show ? 'text' : 'password'" name="new_password"
                               minlength="{{ $passwordMinimal }}" autocomplete="new-password" placeholder="Masukkan password baru"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-11 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition">
                        <button type="button" @click="show = !show" tabindex="-1"
                                class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-primary-600 transition cursor-pointer"
                                :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                            <i class="ri" :class="show ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Minimal {{ $passwordMinimal }} karakter dan tidak boleh sama dengan password lama.</p>
                    @error('new_password')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="bg-sky-50/80 border border-sky-200 rounded-xl p-3 text-[11px] text-sky-800 flex items-start gap-2">
                    <i class="ri ri-information-fill text-sky-600 text-sm shrink-0 mt-0.5"></i>
                    <span><strong>Tips:</strong> Gunakan kombinasi huruf, angka, dan simbol agar password kuat.</span>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" @click="showPasswordModal = false"
                            class="inline-flex items-center justify-center px-4 py-2 rounded-full border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition cursor-pointer min-h-[38px]">
                        Batal
                    </button>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-1.5 px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-full text-xs font-bold shadow-sm transition cursor-pointer min-h-[38px] focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-400 focus-visible:ring-offset-2">
                        <i class="ri ri-save-line"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
