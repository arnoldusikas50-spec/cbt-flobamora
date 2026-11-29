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

    $defaultTab = 'identitas';
    if ($errors->hasAny(['username', 'current_password', 'new_password'])) {
        $defaultTab = 'akun';
    } elseif ($errors->hasAny(['api_key'])) {
        $defaultTab = 'ai';
    } elseif ($errors->hasAny(['berkas', 'data_uri'])) {
        $defaultTab = 'berkas';
    }

    $tabAktif = request('tab', $defaultTab);
    $tab = array_values(array_filter([
        ['key' => 'identitas', 'label' => 'Identitas & Biodata', 'icon' => 'ri-id-card-line'],
        ['key' => 'berkas', 'label' => 'Foto & Tanda Tangan', 'icon' => 'ri-image-line'],
        ['key' => 'akun', 'label' => 'Keamanan Akun', 'icon' => 'ri-shield-keyhole-line'],
        $bolehAi ? ['key' => 'ai', 'label' => 'Kunci AI Gemini', 'icon' => 'ri-robot-line'] : null,
    ]));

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

    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inpSm = 'w-full rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $inpFile = 'block w-full cursor-pointer rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs text-ink-muted file:mr-2.5 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary-500/15 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-primary-700 dark:file:text-primary-400 hover:file:bg-primary-500/25';
    $lbl = 'mb-1.5 block text-xs font-semibold text-ink-strong';
    $help = 'mt-1 text-[0.72rem] text-ink-muted';
    $chk = 'h-4 w-4 rounded border-line-strong accent-primary-600 focus:ring-primary-500 cursor-pointer';
@endphp

<div class="fade-in-up space-y-5" x-data="{
    activeTab: '{{ $tabAktif }}',
    photoPreview: null,
    showCurrentPwd: false,
    showNewPwd: false,
    showApiKey: false,
    pilihFoto(event) {
        const file = event.target.files && event.target.files[0];
        if (!file) { this.photoPreview = null; return; }
        const reader = new FileReader();
        reader.onload = (e) => { this.photoPreview = e.target.result; };
        reader.readAsDataURL(file);
    }
}">

    {{-- ── 1. Kartu Ringkasan Profil ──────────────────────────────────────────── --}}
    <x-admin::card padding="p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div class="relative shrink-0">
                    @if ($foto)
                        <img src="{{ $foto }}" alt="Foto {{ $user->name }}"
                             class="h-16 w-16 rounded-2xl object-cover border border-line-strong shadow-xs">
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-500/15 text-primary-600 dark:text-primary-400 text-2xl font-bold border border-primary-500/20">
                            {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                        </div>
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-base font-bold text-ink-strong truncate">{{ $user->name }}</h4>
                        <x-admin::badge :variant="$roleBadge" size="xs">{{ $roleLabel }}</x-admin::badge>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-muted">
                        @if ($user->username)
                            <span class="inline-flex items-center gap-1 font-mono">
                                <i class="ri ri-at-line" aria-hidden="true"></i>{{ $user->username }}
                            </span>
                        @endif
                        @if ($user->email)
                            <span class="inline-flex items-center gap-1">
                                <i class="ri ri-mail-line" aria-hidden="true"></i>{{ $user->email }}
                            </span>
                        @endif
                        @if ($dataProfil->phone)
                            <span class="inline-flex items-center gap-1">
                                <i class="ri ri-phone-line" aria-hidden="true"></i>{{ $dataProfil->phone }}
                            </span>
                        @endif
                    </div>
                    @if ($user->last_login_at)
                        <div class="mt-1 text-[0.7rem] text-ink-muted">
                            Login terakhir: {{ $user->last_login_at->diffForHumans() }}
                            @if ($user->last_login_ip)
                                · IP <span class="font-mono">{{ $user->last_login_ip }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <x-admin::button variant="secondary" size="sm" icon="ri-camera-line" @click="activeTab = 'berkas'">
                    Ubah Foto &amp; TTD
                </x-admin::button>
                <x-admin::button variant="outline" size="sm" icon="ri-key-line" @click="activeTab = 'akun'">
                    Keamanan Akun
                </x-admin::button>
            </div>
        </div>
    </x-admin::card>

    {{-- ── 2. Kartu Utama dengan Navigasi Tab ─────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        {{-- Bar Tab --}}
        <div class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-4 sm:px-5 pt-2">
            <div class="flex flex-wrap gap-1 -mb-px" role="tablist" aria-label="Menu Profil">
                @foreach ($tab as $item)
                    <button type="button"
                            role="tab"
                            :aria-selected="activeTab === '{{ $item['key'] }}'"
                            @click="activeTab = '{{ $item['key'] }}'"
                            class="inline-flex items-center gap-1.5 border-b-2 px-3.5 py-2.5 text-xs font-semibold transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                            :class="activeTab === '{{ $item['key'] }}'
                                ? 'border-primary-600 text-primary-700 dark:border-primary-400 dark:text-primary-400 bg-surface rounded-t-lg'
                                : 'border-transparent text-ink-muted hover:text-ink-strong hover:border-line-strong'">
                        <i class="ri {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- ── TAB 1: IDENTITAS & BIODATA ──────────────────────────────────────── --}}
        <div x-show="activeTab === 'identitas'" x-cloak>
            <form method="POST" action="{{ route('cbt.profil.identitas', ['tab' => 'identitas']) }}">
                @csrf
                <div class="p-5">
                    <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
                        <i class="ri ri-id-card-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                        <h5 class="text-sm font-bold text-ink-strong">Identitas &amp; Biodata</h5>
                    </div>

                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label for="name" class="{{ $lbl }}">Nama Lengkap <span class="text-rose-600">*</span></label>
                            <input id="name" type="text" name="name" required maxlength="150"
                                   value="{{ old('name', $dataProfil->name ?? $user->name) }}" class="{{ $inp }}">
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label for="email" class="{{ $lbl }}">Email</label>
                            <input id="email" type="email" name="email" maxlength="150"
                                   value="{{ old('email', $dataProfil->email ?? $user->email) }}" class="{{ $inp }}">
                            <div class="{{ $help }}">Perubahan email di sini juga memperbarui email akun login Anda.</div>
                        </div>

                        @if ($isGuru)
                            <div class="col-span-12 md:col-span-4">
                                <label for="nip" class="{{ $lbl }}">NIP</label>
                                <input id="nip" type="text" value="{{ $guru?->nip ?? '—' }}" class="{{ $inp }} cursor-not-allowed opacity-65" disabled>
                                <div class="{{ $help }}">Diisi oleh admin atau sinkronisasi Dapodik.</div>
                            </div>
                        @endif

                        <div class="col-span-12 {{ $isGuru ? 'md:col-span-4' : 'md:col-span-6' }}">
                            <label for="phone" class="{{ $lbl }}">No. HP / WhatsApp</label>
                            <input id="phone" type="text" name="phone" maxlength="25" placeholder="08xxxxxxxxxx"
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
                            <input id="religion" type="text" name="religion" maxlength="30"
                                   value="{{ old('religion', $dataProfil->religion) }}" class="{{ $inp }}">
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label for="birth_place" class="{{ $lbl }}">Tempat Lahir</label>
                            <input id="birth_place" type="text" name="birth_place" maxlength="100"
                                   value="{{ old('birth_place', $dataProfil->birth_place) }}" class="{{ $inp }}">
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label for="birth_date" class="{{ $lbl }}">Tanggal Lahir</label>
                            <input id="birth_date" type="date" name="birth_date" class="{{ $inp }}"
                                   value="{{ old('birth_date', $dataProfil->birth_date?->format('Y-m-d')) }}">
                        </div>

                        <div class="col-span-12">
                            <label for="address" class="{{ $lbl }}">Alamat Lengkap</label>
                            <textarea id="address" name="address" rows="3" maxlength="2000" class="{{ $inp }}">{{ old('address', $dataProfil->address) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/60 dark:bg-slate-850/60 px-5 py-3">
                    <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="submit">
                        Simpan
                    </x-admin::button>
                </div>
            </form>
        </div>

        {{-- ── TAB 2: FOTO & TANDA TANGAN ──────────────────────────────────────── --}}
        <div x-show="activeTab === 'berkas'" x-cloak>
            <div class="p-5">
                <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
                    <i class="ri ri-image-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                    <h5 class="text-sm font-bold text-ink-strong">Foto Profil &amp; Tanda Tangan Digital</h5>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    {{-- Kolom 1: Foto Profil --}}
                    <div class="min-w-0 rounded-xl border border-line bg-surface-muted/50 p-4">
                        <h6 class="mb-3 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-ink-strong">
                            <i class="ri ri-user-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Foto Profil
                        </h6>

                        <div class="mb-3 flex flex-col items-center justify-center rounded-xl border border-line bg-surface p-4 text-center min-h-[172px]">
                            <template x-if="photoPreview">
                                <img :src="photoPreview" alt="Pratinjau foto baru"
                                     class="h-32 w-32 rounded-full object-cover border-2 border-primary-500 shadow-xs">
                            </template>
                            <template x-if="!photoPreview">
                                <div>
                                    @if ($foto)
                                        <img src="{{ $foto }}" alt="Foto profil"
                                             class="h-32 w-32 rounded-full object-cover border border-line-strong shadow-xs mx-auto">
                                    @else
                                        <i class="ri ri-account-circle-line text-6xl text-ink-muted/60 block mb-1" aria-hidden="true"></i>
                                        <p class="mb-0 text-xs text-ink-muted">Belum ada foto profil</p>
                                    @endif
                                </div>
                            </template>
                        </div>

                        <form method="POST" action="{{ route('cbt.profil.foto.unggah', ['tab' => 'berkas']) }}" enctype="multipart/form-data" class="space-y-2.5">
                            @csrf
                            <input type="file" name="berkas" class="{{ $inpFile }}" @change="pilihFoto($event)"
                                   accept=".{{ implode(',.', $batas['foto']['extensions']) }}" required>
                            <p class="{{ $help }}">
                                Format: {{ strtoupper(implode(', ', $batas['foto']['extensions'])) }} · Maks {{ $batas['foto']['max_kb'] }} KB.
                            </p>
                            <x-admin::button variant="primary" size="sm" icon="ri-upload-line" type="submit" class="w-full">
                                Unggah Foto
                            </x-admin::button>
                        </form>

                        @if ($fotoPath)
                            <form method="POST" action="{{ route('cbt.profil.foto.hapus', ['tab' => 'berkas']) }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <x-admin::button variant="outline" size="sm" icon="ri-delete-bin-line" type="submit"
                                    class="w-full border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800/70 dark:text-rose-400 dark:hover:bg-rose-950/30">
                                    Hapus Foto
                                </x-admin::button>
                            </form>
                        @endif
                    </div>

                    {{-- Kolom 2: Tanda Tangan Digital --}}
                    <div class="min-w-0 rounded-xl border border-line bg-surface-muted/50 p-4">
                        <h6 class="mb-3 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-ink-strong">
                            <i class="ri ri-edit-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i> Tanda Tangan Digital
                        </h6>

                        <div class="mb-2 rounded-xl border border-line-strong bg-white p-2 shadow-xs">
                            <canvas id="ttdCanvas" width="300" height="130"
                                    class="w-full touch-none cursor-crosshair rounded-lg bg-white block"></canvas>
                        </div>
                        <p class="{{ $help }} mb-2.5">Goreskan tanda tangan Anda pada kotak putih di atas.</p>

                        <div class="flex items-center gap-2 mb-2">
                            <x-admin::button variant="secondary" size="sm" icon="ri-eraser-line" id="ttdBersih" class="shrink-0">
                                Bersihkan
                            </x-admin::button>
                            <form method="POST" action="{{ route('cbt.profil.tanda_tangan', ['tab' => 'berkas']) }}" id="formTtd" class="flex-1">
                                @csrf
                                <input type="hidden" name="data_uri" id="ttdData" value="">
                                <x-admin::button variant="primary" size="sm" icon="ri-checkbox-circle-line" type="submit" class="w-full">
                                    Simpan TTD
                                </x-admin::button>
                            </form>
                        </div>

                        @if ($tandaTanganPath)
                            <div class="mt-3 rounded-xl border border-line bg-white p-2.5 text-center">
                                <div class="text-[0.68rem] font-semibold uppercase tracking-wider text-slate-400 mb-1">Tersimpan</div>
                                <img src="{{ $tandaTangan }}" alt="Tanda tangan tersimpan" class="max-h-14 mx-auto">
                            </div>
                            <form method="POST" action="{{ route('cbt.profil.tanda_tangan', ['tab' => 'berkas']) }}" class="mt-2">
                                @csrf
                                <x-admin::button variant="outline" size="sm" icon="ri-delete-bin-line" type="submit"
                                    class="w-full border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800/70 dark:text-rose-400 dark:hover:bg-rose-950/30">
                                    Hapus TTD
                                </x-admin::button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ── TAB 3: KEAMANAN AKUN ────────────────────────────────────────────── --}}
        <div x-show="activeTab === 'akun'" x-cloak>
            <form method="POST" action="{{ route('cbt.profil.akun', ['tab' => 'akun']) }}">
                @csrf
                <div class="p-5">
                    <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
                        <i class="ri ri-shield-keyhole-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                        <h5 class="text-sm font-bold text-ink-strong">Keamanan Akun &amp; Kredensial Login</h5>
                    </div>

                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-4">
                            <label for="username" class="{{ $lbl }}">Nama Pengguna (Username)</label>
                            <input id="username" type="text" name="username" maxlength="50" minlength="3"
                                   value="{{ old('username', $user->username) }}" class="{{ $inp }}">
                            <div class="{{ $help }}">Minimal 3 karakter, digunakan untuk login.</div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label for="current_password" class="{{ $lbl }}">Password Saat Ini <span class="text-rose-600">*</span></label>
                            <div class="relative">
                                <input id="current_password" :type="showCurrentPwd ? 'text' : 'password'" name="current_password" required
                                       autocomplete="current-password" class="{{ $inp }} pr-9">
                                <button type="button" @click="showCurrentPwd = !showCurrentPwd"
                                        aria-label="Tampilkan atau sembunyikan password saat ini"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink-strong cursor-pointer">
                                    <i class="ri" :class="showCurrentPwd ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="{{ $help }}">Wajib diisi untuk memverifikasi perubahan.</div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label for="new_password" class="{{ $lbl }}">Password Baru</label>
                            <div class="relative">
                                <input id="new_password" :type="showNewPwd ? 'text' : 'password'" name="new_password"
                                       minlength="{{ $batas['password_min'] }}" autocomplete="new-password" class="{{ $inp }} pr-9">
                                <button type="button" @click="showNewPwd = !showNewPwd"
                                        aria-label="Tampilkan atau sembunyikan password baru"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink-strong cursor-pointer">
                                    <i class="ri" :class="showNewPwd ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="{{ $help }}">Minimal {{ $batas['password_min'] }} karakter. Kosongkan bila tidak ingin mengganti.</div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/60 dark:bg-slate-850/60 px-5 py-3">
                    <x-admin::button variant="primary" size="sm" icon="ri-key-line" type="submit">
                        Perbarui Kredensial
                    </x-admin::button>
                </div>
            </form>
        </div>

        {{-- ── TAB 4: KUNCI AI GEMINI ──────────────────────────────────────────── --}}
        @if ($bolehAi)
            <div x-show="activeTab === 'ai'" x-cloak>
                <form method="POST" action="{{ route('cbt.profil.kunci_gemini', ['tab' => 'ai']) }}">
                    @csrf
                    <div class="p-5">
                        <div class="mb-4 flex items-center gap-2 border-b border-line pb-3">
                            <i class="ri ri-robot-line text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                            <h5 class="text-sm font-bold text-ink-strong">Kunci API Gemini Pribadi</h5>
                        </div>

                        <div class="mb-4 flex items-start gap-3 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-3 text-xs text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-200" role="status">
                            <i class="ri ri-shield-check-line mt-0.5 text-base text-sky-600 dark:text-sky-400 shrink-0" aria-hidden="true"></i>
                            <div>
                                <div class="font-semibold">Penyimpanan Terenkripsi</div>
                                <p class="mt-0.5 mb-0 leading-relaxed">
                                    Kunci disimpan terenkripsi dan tidak pernah ditampilkan kembali.
                                    @if ($kunciSamaran)
                                        Kunci aktif saat ini: <code class="font-mono font-bold">{{ $kunciSamaran }}</code>.
                                    @else
                                        Belum ada kunci pribadi — fitur AI memakai kunci bawaan sistem.
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="max-w-xl space-y-3">
                            <div>
                                <label for="api_key" class="{{ $lbl }}">{{ $kunciSamaran ? 'Ganti Kunci API' : 'Kunci API Gemini' }}</label>
                                <div class="relative">
                                    <input id="api_key" :type="showApiKey ? 'text' : 'password'" name="api_key" maxlength="400" autocomplete="off"
                                           class="{{ $inp }} pr-9 font-mono" placeholder="AIza...">
                                    <button type="button" @click="showApiKey = !showApiKey"
                                            aria-label="Tampilkan atau sembunyikan kunci API"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-ink-muted hover:text-ink-strong cursor-pointer">
                                        <i class="ri" :class="showApiKey ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                                    </button>
                                </div>
                                @if ($kunciSamaran)
                                    <div class="{{ $help }}">Kosongkan kolom lalu simpan untuk menghapus kunci pribadi dan kembali memakai kunci sistem.</div>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                <input class="{{ $chk }}" type="checkbox" value="1" id="uji" name="uji">
                                <label class="text-xs text-ink cursor-pointer" for="uji">Uji validitas kunci ke layanan Gemini sebelum disimpan</label>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-line bg-slate-50/60 dark:bg-slate-850/60 px-5 py-3">
                        <x-admin::button variant="primary" size="sm" icon="ri-save-line" type="submit">
                            Simpan Kunci
                        </x-admin::button>
                    </div>
                </form>
            </div>
        @endif
    </x-admin::card>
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

        document.getElementById('ttdBersih')?.addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            simpanan.value = '';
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
