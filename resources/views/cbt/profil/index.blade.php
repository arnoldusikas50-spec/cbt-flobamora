@extends('layouts.cbt_admin')
@section('title', 'Profil Saya')
@section('page-title', 'Profil Saya')
@section('page-icon', 'ri-account-circle-line')
@section('page-subtitle', 'Kelola identitas pribadi, foto profil, tanda tangan digital, dan keamanan akun')

@section('content')
@php
    $isGuru = $user->role === 'guru';
    $bolehAi = in_array($user->role, ['guru', 'admin'], true);
    $dataProfil = $profil ?? $user;

    $roleLabel = match ($user->role) {
        'admin' => 'Administrator',
        'guru' => 'Guru',
        'panitia' => 'Panitia Ujian',
        'pengawas' => 'Pengawas',
        default => ucfirst((string) $user->role),
    };
    $roleBadge = match ($user->role) {
        'admin' => 'primary',
        'guru' => 'success',
        'panitia' => 'info',
        'pengawas' => 'warning',
        default => 'secondary',
    };

    $daftarAgama = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu', 'Lainnya'];
    $agamaTerpilih = old('religion', $dataProfil->religion);

    $inp = 'h-9 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inpArea = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inpFile = 'block w-full cursor-pointer rounded-lg border border-line-strong bg-surface px-2 py-1.5 text-xs text-ink-muted file:mr-2.5 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary-500/15 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-primary-700 dark:file:text-primary-400 hover:file:bg-primary-500/25';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-strong';
    $help = 'mt-1 text-[0.68rem] text-ink-muted';
    $chk = 'h-4 w-4 rounded border-line-strong accent-primary-600 focus:ring-primary-500 cursor-pointer';
@endphp

<div class="fade-in-up" x-data="{
    photoPreview: null,
    fotoModalOpen: false,
    ttdModalOpen: false,
    showCurrentPwd: false,
    showNewPwd: false,
    showApiKey: false,
    pilihFoto(event) {
        const file = event.target.files && event.target.files[0];
        if (!file) { this.photoPreview = null; return; }
        const reader = new FileReader();
        reader.onload = (e) => { this.photoPreview = e.target.result; };
        reader.readAsDataURL(file);
    },
    bukaTtd() {
        this.ttdModalOpen = true;
        if (typeof window.cbtTtdReset === 'function') { window.cbtTtdReset(); }
    }
}"
   x-init="$watch('fotoModalOpen', (open) => {
       if (open) return;
       photoPreview = null;
       const berkas = document.getElementById('inputFotoProfil');
       if (berkas) { berkas.value = ''; }
   })">

    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="grid grid-cols-12">

            {{-- ── KOLOM KIRI: Ringkasan, Foto & Tanda Tangan ─────────────────── --}}
            <aside class="col-span-12 flex flex-col divide-y divide-line border-b border-line bg-surface-muted/35 lg:col-span-4 lg:border-b-0 lg:border-r">

                {{-- Judul Kolom Berkas --}}
                <div class="flex items-center gap-2 px-5 py-3">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-500/10 text-primary-600 dark:text-primary-400">
                        <i class="ri ri-image-2-line text-sm" aria-hidden="true"></i>
                    </span>
                    <h5 class="text-sm font-bold text-ink-strong">Foto &amp; Tanda Tangan</h5>
                </div>

                {{-- Ringkasan Identitas & Foto Profil --}}
                <div class="p-5">
                    <div class="flex flex-col items-center text-center">
                        <div class="relative mb-3">
                            <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-full border-2 bg-surface shadow-xs transition"
                                 :class="photoPreview ? 'border-primary-500' : 'border-line-strong'">
                                <template x-if="photoPreview">
                                    <img :src="photoPreview" alt="Pratinjau foto baru" class="h-full w-full object-cover">
                                </template>
                                <template x-if="!photoPreview">
                                    <div class="flex h-full w-full items-center justify-center">
                                        @if ($foto)
                                            <img src="{{ $foto }}" alt="Foto {{ $user->name }}" class="h-full w-full object-cover">
                                        @else
                                            <span class="text-2xl font-bold text-primary-600 dark:text-primary-400">
                                                {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                                            </span>
                                        @endif
                                    </div>
                                </template>
                            </div>
                            <span x-show="photoPreview" x-cloak
                                  class="absolute -bottom-1 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-primary-600 px-2 py-0.5 text-[0.6rem] font-semibold text-white shadow-xs">
                                Pratinjau baru
                            </span>
                        </div>

                        @unless ($foto)
                            <p class="mb-1 text-[0.66rem] text-ink-muted">Belum ada foto profil</p>
                        @endunless
                        <h4 class="text-sm font-bold text-ink-strong">{{ $user->name }}</h4>
                        <div class="mt-1 flex items-center justify-center gap-1.5">
                            <x-admin::badge :variant="$roleBadge" size="xs">{{ $roleLabel }}</x-admin::badge>
                        </div>

                        <div class="mt-2.5 flex flex-col gap-1 text-[0.72rem] text-ink-muted">
                            @if ($user->username)
                                <span class="inline-flex items-center justify-center gap-1 font-mono">
                                    <i class="ri ri-at-line" aria-hidden="true"></i>{{ $user->username }}
                                </span>
                            @endif
                            @if ($user->email)
                                <span class="inline-flex items-center justify-center gap-1 break-all">
                                    <i class="ri ri-mail-line" aria-hidden="true"></i>{{ $user->email }}
                                </span>
                            @endif
                            @if ($user->last_login_at)
                                <span class="mt-1 text-[0.66rem] text-ink-muted/80">
                                    Login terakhir {{ $user->last_login_at->diffForHumans() }}
                                    @if ($user->last_login_ip)
                                        · <span class="font-mono">{{ $user->last_login_ip }}</span>
                                    @endif
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Tombol Aksi Foto Profil (unggah di modal popup) --}}
                    <div class="mt-4 flex items-center gap-2 border-t border-line pt-4">
                        <x-admin::button variant="primary" size="sm" icon="ri-camera-line" type="button" class="flex-1" @click="fotoModalOpen = true">
                            {{ $fotoPath ? 'Ubah Foto' : 'Unggah Foto' }}
                        </x-admin::button>
                        @if ($fotoPath)
                            <form method="POST" action="{{ route('cbt.profil.foto.hapus') }}" data-confirm="Foto profil akan dihapus permanen." data-confirm-title="Hapus Foto Profil?" data-confirm-ok="Ya, hapus">
                                @csrf
                                @method('DELETE')
                                <x-admin::button variant="outline" size="sm" icon="ri-delete-bin-line" type="submit"
                                    title="Hapus foto profil"
                                    class="border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800/70 dark:text-rose-400 dark:hover:bg-rose-950/30">
                                    Hapus
                                </x-admin::button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Pratinjau Tanda Tangan Digital (kanvas di modal popup) --}}
                <div class="p-5">
                    <div class="mb-2.5 flex items-center justify-between gap-2">
                        <h6 class="flex items-center gap-1.5 text-[0.7rem] font-bold uppercase tracking-wider text-ink-strong">
                            <i class="ri ri-edit-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Tanda Tangan Digital
                        </h6>
                        @if ($tandaTanganPath)
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[0.62rem] font-semibold text-emerald-700 dark:text-emerald-400">
                                <i class="ri ri-checkbox-circle-line" aria-hidden="true"></i> Tersimpan
                            </span>
                        @endif
                    </div>

                    <div class="flex h-28 flex-col items-center justify-center rounded-xl border border-dashed border-line-strong bg-white p-3 text-center">
                        @if ($tandaTanganPath)
                            <img src="{{ $tandaTangan }}" alt="Tanda tangan tersimpan" class="max-h-20 max-w-full object-contain">
                        @else
                            <i class="ri ri-quill-pen-line text-3xl text-slate-300 mb-1" aria-hidden="true"></i>
                            <p class="text-[0.72rem] text-slate-400">Belum ada tanda tangan</p>
                        @endif
                    </div>
                    <p class="{{ $help }}">Dipakai otomatis pada dokumen &amp; laporan resmi.</p>

                    <div class="mt-2.5 flex items-center gap-2">
                        <x-admin::button variant="primary" size="sm" icon="ri-edit-line" type="button" class="flex-1" @click="bukaTtd()">
                            {{ $tandaTanganPath ? 'Ubah TTD' : 'Buat TTD' }}
                        </x-admin::button>
                        @if ($tandaTanganPath)
                            <form method="POST" action="{{ route('cbt.profil.tanda_tangan') }}" data-confirm="Tanda tangan digital akan dihapus permanen." data-confirm-title="Hapus Tanda Tangan?" data-confirm-ok="Ya, hapus">
                                @csrf
                                <x-admin::button variant="outline" size="sm" icon="ri-delete-bin-line" type="submit"
                                    title="Hapus tanda tangan"
                                    class="border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800/70 dark:text-rose-400 dark:hover:bg-rose-950/30">
                                    Hapus
                                </x-admin::button>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Catatan Privasi Berkas --}}
                <div class="mt-auto flex items-start gap-2 p-5 text-[0.68rem] leading-relaxed text-ink-muted">
                    <i class="ri ri-lock-line mt-0.5 shrink-0 text-primary-500" aria-hidden="true"></i>
                    <span>Foto dan tanda tangan disimpan di folder akun Anda dan hanya dipakai untuk dokumen CBT.</span>
                </div>
            </aside>

            {{-- ── KOLOM KANAN: Form Biodata, Keamanan & AI dalam 1 Alur ─────── --}}
            <div class="col-span-12 divide-y divide-line lg:col-span-8">

                {{-- Seksi 1: Identitas & Biodata --}}
                <form method="POST" action="{{ route('cbt.profil.identitas') }}">
                    @csrf
                    <div class="p-5">
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-primary-500/10 text-primary-600 dark:text-primary-400">
                                    <i class="ri ri-id-card-line text-sm" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <h5 class="text-sm font-bold text-ink-strong">Identitas &amp; Biodata</h5>
                                    <p class="text-[0.68rem] text-ink-muted">Tampil di kartu ujian, daftar hadir, dan laporan.</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3.5">
                            <div class="col-span-12 md:col-span-6">
                                <label for="name" class="{{ $lbl }}">Nama Lengkap <span class="text-rose-600">*</span></label>
                                <input id="name" type="text" name="name" required maxlength="150" autocomplete="name"
                                       value="{{ old('name', $dataProfil->name ?? $user->name) }}" class="{{ $inp }}">
                            </div>
                            <div class="col-span-12 md:col-span-6">
                                <label for="email" class="{{ $lbl }}">Email</label>
                                <input id="email" type="email" name="email" maxlength="150" autocomplete="email"
                                       value="{{ old('email', $dataProfil->email ?? $user->email) }}" class="{{ $inp }}">
                                <div class="{{ $help }}">Juga memperbarui email login Anda.</div>
                            </div>

                            @if ($isGuru)
                                <div class="col-span-12 md:col-span-4">
                                    <label for="nip" class="{{ $lbl }}">NIP</label>
                                    <input id="nip" type="text" value="{{ $guru?->nip ?? '—' }}" class="{{ $inp }} cursor-not-allowed opacity-65" disabled>
                                    <div class="{{ $help }}">Dari admin / sinkronisasi Dapodik.</div>
                                </div>
                            @endif

                            <div class="col-span-12 {{ $isGuru ? 'md:col-span-4' : 'md:col-span-6' }}">
                                <label for="phone" class="{{ $lbl }}">No. HP / WhatsApp</label>
                                <input id="phone" type="tel" name="phone" maxlength="25" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx"
                                       value="{{ old('phone', $dataProfil->phone) }}" class="{{ $inp }}">
                            </div>
                            <div class="col-span-12 {{ $isGuru ? 'md:col-span-4' : 'md:col-span-6' }}">
                                <label for="gender" class="{{ $lbl }}">Jenis Kelamin</label>
                                <select id="gender" name="gender" class="{{ $inp }} cursor-pointer">
                                    <option value="">— Pilih —</option>
                                    <option value="L" @selected(old('gender', $dataProfil->gender) === 'L')>Laki-laki</option>
                                    <option value="P" @selected(old('gender', $dataProfil->gender) === 'P')>Perempuan</option>
                                </select>
                            </div>

                            <div class="col-span-12 md:col-span-4">
                                <label for="religion" class="{{ $lbl }}">Agama</label>
                                <select id="religion" name="religion" class="{{ $inp }} cursor-pointer">
                                    <option value="">— Pilih agama —</option>
                                    @foreach ($daftarAgama as $agm)
                                        <option value="{{ $agm }}" @selected($agamaTerpilih === $agm)>{{ $agm }}</option>
                                    @endforeach
                                    @if (filled($agamaTerpilih) && ! in_array($agamaTerpilih, $daftarAgama, true))
                                        <option value="{{ $agamaTerpilih }}" selected>{{ $agamaTerpilih }} (data lama)</option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label for="birth_place" class="{{ $lbl }}">Tempat Lahir</label>
                                <input id="birth_place" type="text" name="birth_place" maxlength="100"
                                       value="{{ old('birth_place', $dataProfil->birth_place) }}" class="{{ $inp }}">
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label for="birth_date" class="{{ $lbl }}">Tanggal Lahir</label>
                                <input id="birth_date" type="date" name="birth_date" autocomplete="bday" class="{{ $inp }}"
                                       value="{{ old('birth_date', $dataProfil->birth_date?->format('Y-m-d')) }}">
                            </div>

                            <div class="col-span-12">
                                <label for="address" class="{{ $lbl }}">Alamat Lengkap</label>
                                <textarea id="address" name="address" rows="2" maxlength="2000" autocomplete="street-address" class="{{ $inpArea }}">{{ old('address', $dataProfil->address) }}</textarea>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="submit">
                                Simpan Biodata
                            </x-admin::button>
                        </div>
                    </div>
                </form>

                {{-- Seksi 2: Keamanan Akun --}}
                <form method="POST" action="{{ route('cbt.profil.akun') }}">
                    @csrf
                    <div class="p-5">
                        <div class="mb-4 flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                                <i class="ri ri-shield-keyhole-line text-sm" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h5 class="text-sm font-bold text-ink-strong">Keamanan Akun &amp; Password</h5>
                                <p class="text-[0.68rem] text-ink-muted">Perbarui username dan password login Anda.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-3.5">
                            <div class="col-span-12 md:col-span-4">
                                <label for="username" class="{{ $lbl }}">Username</label>
                                <input id="username" type="text" name="username" maxlength="50" minlength="3" autocomplete="username"
                                       value="{{ old('username', $user->username) }}" class="{{ $inp }} font-mono">
                                <div class="{{ $help }}">Min. 3 karakter.</div>
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label for="current_password" class="{{ $lbl }}">Password Saat Ini <span class="text-rose-600">*</span></label>
                                <div class="relative">
                                    <input id="current_password" :type="showCurrentPwd ? 'text' : 'password'" name="current_password" required
                                           autocomplete="current-password" class="{{ $inp }} pr-9">
                                    <button type="button" @click="showCurrentPwd = !showCurrentPwd"
                                            aria-label="Tampilkan atau sembunyikan password saat ini"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 cursor-pointer text-ink-muted hover:text-ink-strong">
                                        <i class="ri" :class="showCurrentPwd ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="{{ $help }}">Wajib untuk verifikasi.</div>
                            </div>
                            <div class="col-span-12 md:col-span-4">
                                <label for="new_password" class="{{ $lbl }}">Password Baru</label>
                                <div class="relative">
                                    <input id="new_password" :type="showNewPwd ? 'text' : 'password'" name="new_password"
                                           minlength="{{ $batas['password_min'] }}" autocomplete="new-password" class="{{ $inp }} pr-9">
                                    <button type="button" @click="showNewPwd = !showNewPwd"
                                            aria-label="Tampilkan atau sembunyikan password baru"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 cursor-pointer text-ink-muted hover:text-ink-strong">
                                        <i class="ri" :class="showNewPwd ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <div class="{{ $help }}">Min. {{ $batas['password_min'] }} karakter. Kosongkan jika tetap.</div>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <x-admin::button variant="primary" size="sm" icon="ri-key-line" type="submit">
                                Perbarui Kredensial
                            </x-admin::button>
                        </div>
                    </div>
                </form>

                {{-- Seksi 3: Kunci AI Gemini (khusus guru & admin) --}}
                @if ($bolehAi)
                    <form method="POST" action="{{ route('cbt.profil.kunci_gemini') }}">
                        @csrf
                        <div class="p-5">
                            <div class="mb-4 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-400">
                                        <i class="ri ri-robot-line text-sm" aria-hidden="true"></i>
                                    </span>
                                    <div>
                                        <h5 class="text-sm font-bold text-ink-strong">Kunci AI Gemini Pribadi</h5>
                                        <p class="text-[0.68rem] text-ink-muted">Opsional. Kunci API Gemini milik sendiri untuk fitur AI.</p>
                                    </div>
                                </div>
                                @if ($kunciSamaran)
                                    <code class="rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 font-mono text-[0.68rem] font-semibold text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300">{{ $kunciSamaran }}</code>
                                @else
                                    <span class="rounded-md bg-surface-muted px-2 py-0.5 text-[0.68rem] font-medium text-ink-muted">Kunci sistem</span>
                                @endif
                            </div>

                            <div class="grid grid-cols-12 items-end gap-3.5">
                                <div class="col-span-12 md:col-span-8">
                                    <label for="api_key" class="{{ $lbl }}">{{ $kunciSamaran ? 'Ganti Kunci API' : 'Kunci API Gemini' }}</label>
                                    <div class="relative">
                                        <input id="api_key" :type="showApiKey ? 'text' : 'password'" name="api_key" maxlength="400" autocomplete="off"
                                               class="{{ $inp }} pr-9 font-mono" placeholder="AIza...">
                                        <button type="button" @click="showApiKey = !showApiKey"
                                                aria-label="Tampilkan atau sembunyikan kunci API"
                                                class="absolute right-2.5 top-1/2 -translate-y-1/2 cursor-pointer text-ink-muted hover:text-ink-strong">
                                            <i class="ri" :class="showApiKey ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    @if ($kunciSamaran)
                                        <div class="{{ $help }}">Kosongkan lalu simpan untuk kembali memakai kunci sistem.</div>
                                    @endif
                                </div>
                                <div class="col-span-12 md:col-span-4 flex justify-end">
                                    <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="submit" class="w-full md:w-auto">
                                        Simpan Kunci
                                    </x-admin::button>
                                </div>
                            </div>

                            <label for="uji" class="mt-3 inline-flex cursor-pointer items-center gap-2 text-xs text-ink">
                                <input class="{{ $chk }}" type="checkbox" value="1" id="uji" name="uji">
                                Uji validitas kunci ke layanan Gemini sebelum disimpan
                            </label>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </x-admin::card>

    {{-- ── Modal Popup Ubah Foto Profil ───────────────────────────────────────── --}}
    <div x-show="fotoModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-labelledby="fotoModalTitle"
         @keydown.escape.window="fotoModalOpen = false">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]" @click="fotoModalOpen = false" x-transition.opacity></div>

        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-line-strong bg-surface shadow-2xl"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                <div class="flex items-center gap-2">
                    <i class="ri ri-camera-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                    <h5 id="fotoModalTitle" class="text-sm font-bold text-ink-strong">
                        {{ $fotoPath ? 'Ubah Foto Profil' : 'Unggah Foto Profil' }}
                    </h5>
                </div>
                <button type="button" @click="fotoModalOpen = false" aria-label="Tutup"
                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong">
                    <i class="ri ri-close-line text-lg" aria-hidden="true"></i>
                </button>
            </div>

            <form id="formFotoProfil" method="POST" action="{{ route('cbt.profil.foto.unggah') }}" enctype="multipart/form-data">
                @csrf
                <div class="space-y-4 p-5">
                    <div class="flex flex-col items-center">
                        <div class="flex h-32 w-32 items-center justify-center overflow-hidden rounded-full border-2 bg-surface-muted shadow-xs"
                             :class="photoPreview ? 'border-primary-500' : 'border-line-strong'">
                            <template x-if="photoPreview">
                                <img :src="photoPreview" alt="Pratinjau foto baru" class="h-full w-full object-cover">
                            </template>
                            <template x-if="!photoPreview">
                                <div class="flex h-full w-full items-center justify-center">
                                    @if ($foto)
                                        <img src="{{ $foto }}" alt="Foto profil" class="h-full w-full object-cover">
                                    @else
                                        <span class="text-3xl font-bold text-primary-600 dark:text-primary-400">
                                            {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                                        </span>
                                    @endif
                                </div>
                            </template>
                        </div>
                        <span x-show="photoPreview" x-cloak class="mt-2 rounded-full bg-primary-500/10 px-2.5 py-0.5 text-[0.65rem] font-semibold text-primary-700 dark:text-primary-400">
                            Pratinjau foto baru
                        </span>
                    </div>

                    <div>
                        <label for="inputFotoProfil" class="{{ $lbl }}">Pilih Berkas Foto</label>
                        <input id="inputFotoProfil" type="file" name="berkas" class="{{ $inpFile }}" @change="pilihFoto($event)"
                               accept=".{{ implode(',.', $batas['foto']['extensions']) }}" required>
                        <p class="{{ $help }}">
                            Format: {{ strtoupper(implode(', ', $batas['foto']['extensions'])) }} · Maks {{ $batas['foto']['max_kb'] }} KB. Disarankan rasio 1:1 (persegi).
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted/60 px-5 py-3">
                    <x-admin::button variant="outline" size="sm" type="button" @click="fotoModalOpen = false">
                        Batal
                    </x-admin::button>
                    <x-admin::button variant="primary" size="sm" icon="ri-upload-line" type="submit">
                        Unggah Foto
                    </x-admin::button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Modal Popup Kanvas Tanda Tangan Digital ────────────────────────────── --}}
    <div x-show="ttdModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         role="dialog" aria-modal="true" aria-labelledby="ttdModalTitle"
         @keydown.escape.window="ttdModalOpen = false">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px]" @click="ttdModalOpen = false" x-transition.opacity></div>

        <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-line-strong bg-surface shadow-2xl"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
                <div class="flex items-center gap-2">
                    <i class="ri ri-edit-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                    <h5 id="ttdModalTitle" class="text-sm font-bold text-ink-strong">
                        {{ $tandaTanganPath ? 'Ubah Tanda Tangan Digital' : 'Buat Tanda Tangan Digital' }}
                    </h5>
                </div>
                <button type="button" @click="ttdModalOpen = false" aria-label="Tutup"
                        class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong">
                    <i class="ri ri-close-line text-lg" aria-hidden="true"></i>
                </button>
            </div>

            <div class="p-5">
                <p class="mb-3 text-xs text-ink-muted">Goreskan tanda tangan Anda pada kotak putih di bawah menggunakan mouse atau layar sentuh.</p>
                <div class="relative overflow-hidden rounded-xl border border-dashed border-line-strong bg-white shadow-xs">
                    <canvas id="ttdCanvas" width="520" height="200"
                            class="block h-48 w-full touch-none cursor-crosshair bg-white"></canvas>
                    <div class="pointer-events-none absolute inset-x-8 bottom-7 border-b border-dashed border-slate-200"></div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-surface-muted/60 px-5 py-3">
                <x-admin::button variant="secondary" size="sm" icon="ri-eraser-line" type="button" id="ttdBersih">
                    Bersihkan
                </x-admin::button>
                <div class="flex items-center gap-2">
                    <x-admin::button variant="outline" size="sm" type="button" @click="ttdModalOpen = false">
                        Batal
                    </x-admin::button>
                    <form method="POST" action="{{ route('cbt.profil.tanda_tangan') }}" id="formTtd">
                        @csrf
                        <input type="hidden" name="data_uri" id="ttdData" value="">
                        <x-admin::button variant="primary" size="sm" icon="ri-checkbox-circle-line" type="submit">
                            Simpan TTD
                        </x-admin::button>
                    </form>
                </div>
            </div>
        </div>
    </div>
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

        window.cbtTtdReset = () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            simpanan.value = '';
        };

        document.getElementById('ttdBersih')?.addEventListener('click', () => {
            window.cbtTtdReset();
        });

        // Form tanpa data_uri berarti "hapus", jadi kirim kanvas kosong dari form
        // utama tidak boleh diam-diam menghapus tanda tangan yang sudah ada.
        document.getElementById('formTtd')?.addEventListener('submit', (e) => {
            if (simpanan.value === '') {
                e.preventDefault();
                if (typeof window.cbtAlert === 'function') {
                    window.cbtAlert('Goreskan tanda tangan pada kanvas terlebih dahulu.', {
                        title: 'Tanda Tangan Kosong',
                        icon: 'warning',
                    });
                } else {
                    Swal.fire('Tanda Tangan Kosong', 'Goreskan tanda tangan pada kanvas terlebih dahulu.', 'warning');
                }
            }
        });
    })();
</script>
@endpush
