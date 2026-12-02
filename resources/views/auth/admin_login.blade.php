<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - CBT Panel Management</title>

    @php
        $appSetting = \App\Models\AppSetting::instance();
        // Pakai logo sekolah hanya bila filenya benar-benar ada; kalau tidak, jatuh ke logo default.
        $schoolLogo = $appSetting->logo_left && file_exists(public_path('storage/' . $appSetting->logo_left))
            ? asset('storage/' . $appSetting->logo_left)
            : asset('assets/img/logo.png');

        $loginFailed = (bool) session('error');
        $loginHasError = $errors->any() || $loginFailed;
        $identifierInvalid = $errors->has('identifier') || $loginFailed;
        $passwordInvalid = $errors->has('password') || $loginFailed;
        $loginErrorMessages = $errors->any() ? $errors->all() : array_filter([session('error')]);
    @endphp

    <link rel="icon" type="image/png" href="{{ $schoolLogo }}">

    {{-- Font lokal (Manrope / Outfit / Inter / Fira Code) & RemixIcon lokal — tanpa CDN --}}
    <link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('assets/plugins/remixicon/remixicon.css') }}">

    <style>
        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes alertShake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        .anim-card { animation: cardAppear 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .anim-shake { animation: alertShake 0.38s ease-in-out both; }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #f8fafc inset !important;
            transition: background-color 5000s ease-in-out 0s;
            -webkit-text-fill-color: #0f172a;
        }
        @media (prefers-reduced-motion: reduce) {
            .anim-card, .anim-shake { animation: none !important; }
        }
    </style>
</head>

<body class="relative flex min-h-full flex-col items-center justify-center overflow-x-hidden bg-slate-50 px-4 py-8 font-sans text-slate-900 antialiased sm:px-6">

    {{-- Latar belakang ambient & watermark samar (murni dekoratif) --}}
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
        <div class="absolute -top-32 right-0 h-[460px] w-[460px] rounded-full bg-primary-200/40 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-16 h-[420px] w-[420px] rounded-full bg-indigo-200/45 blur-3xl"></div>
        <div class="absolute left-1/4 top-1/3 h-[300px] w-[300px] rounded-full bg-sky-100/60 blur-3xl"></div>

        <img class="absolute -left-16 -top-16 w-56 -rotate-12 opacity-[0.05] select-none sm:w-72"
            src="{{ asset('assets/img/logo.png') }}" alt="">
        <img class="absolute -right-14 top-16 hidden w-56 rotate-12 opacity-[0.045] select-none sm:block"
            src="{{ asset('assets/img/logo.png') }}" alt="">
        <img class="absolute -bottom-20 left-[6%] w-52 rotate-6 opacity-[0.05] select-none sm:w-68"
            src="{{ asset('assets/img/logo.png') }}" alt="">
        <img class="absolute bottom-8 right-[6%] hidden w-52 -rotate-12 opacity-[0.045] select-none sm:block"
            src="{{ asset('assets/img/logo.png') }}" alt="">
    </div>

    {{-- Kartu Login Staf --}}
    <main
        class="anim-card relative z-10 w-full max-w-[430px] rounded-3xl border border-slate-200/80 bg-white/95 p-6 shadow-xl shadow-slate-900/[0.06] backdrop-blur-md sm:p-8"
        x-data="{
            identifier: @js(old('identifier', '')),
            showPass: false,
            submitting: false,
            capsLock: false,
            checkCaps(e) {
                if (e && typeof e.getModifierState === 'function') {
                    this.capsLock = e.getModifierState('CapsLock');
                }
            }
        }">

        {{-- Header & Identitas --}}
        <div class="flex flex-col items-center text-center">
            <div class="mb-4 flex h-18 w-18 items-center justify-center rounded-2xl border border-slate-200/80 bg-white p-2.5 shadow-sm ring-4 ring-slate-100/70">
                <img src="{{ $schoolLogo }}" alt="Logo {{ $appSetting->school_name ?? 'CBT' }}"
                    class="max-h-12 max-w-12 object-contain">
            </div>


            <h1 class="font-heading text-2xl font-extrabold tracking-tight text-slate-900">
                Panel Administrator
            </h1>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                Masuk menggunakan akun administrator, guru, panitia, atau pengawas.
            </p>
        </div>

        {{-- Alert Error / Sukses --}}
        <div class="mt-6">
            @if ($loginHasError)
                <div id="auth-error"
                    class="anim-shake mb-5 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/90 px-3.5 py-3 text-rose-900"
                    role="alert" aria-live="assertive"
                    x-data="{ open: true }" x-show="open"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0">
                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
                        <i class="ri ri-error-warning-fill text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-rose-800">Gagal Masuk</p>
                        <ul class="mt-0.5 space-y-0.5 text-xs leading-relaxed text-rose-700">
                            @foreach ($loginErrorMessages as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" @click="open = false" aria-label="Tutup notifikasi"
                        class="shrink-0 rounded-lg p-1 text-rose-400 transition-colors hover:bg-rose-100 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300">
                        <i class="ri ri-close-line text-base" aria-hidden="true"></i>
                    </button>
                </div>
            @elseif (session('success'))
                <div id="auth-success"
                    class="mb-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-3 text-emerald-900"
                    role="status" aria-live="polite"
                    x-data="{ open: true }" x-init="setTimeout(() => open = false, 5000)" x-show="open"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0">
                    <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600">
                        <i class="ri ri-checkbox-circle-fill text-base" aria-hidden="true"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-emerald-800">Berhasil</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-emerald-700">{{ session('success') }}</p>
                    </div>
                    <button type="button" @click="open = false" aria-label="Tutup notifikasi"
                        class="shrink-0 rounded-lg p-1 text-emerald-400 transition-colors hover:bg-emerald-100 hover:text-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                        <i class="ri ri-close-line text-base" aria-hidden="true"></i>
                    </button>
                </div>
            @endif

            {{-- Form Login --}}
            <form action="{{ route('login.staff') }}" method="POST" @submit="submitting = true" class="space-y-4">
                @csrf

                {{-- Username / Email --}}
                <div>
                    <label for="identity" class="mb-1.5 block text-xs font-bold tracking-wide text-slate-700">
                        Username atau Email
                    </label>
                    <div class="group flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 transition-all {{ $identifierInvalid ? 'border-rose-300 bg-rose-50/40 focus-within:border-rose-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-rose-500/10' : 'border-slate-200 bg-slate-50/80 focus-within:border-primary-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-primary-500/10' }}">
                        <i class="ri ri-user-line text-lg transition-colors {{ $identifierInvalid ? 'text-rose-500' : 'text-slate-400 group-focus-within:text-primary-600' }}" aria-hidden="true"></i>
                        <input
                            type="text"
                            id="identity"
                            name="identifier"
                            x-model="identifier"
                            placeholder="Masukkan username atau email"
                            required
                            autofocus
                            autocomplete="username"
                            aria-invalid="{{ $identifierInvalid ? 'true' : 'false' }}"
                            @if ($loginHasError) aria-describedby="auth-error" @endif
                            class="w-full bg-transparent text-sm font-medium text-slate-900 outline-none placeholder:font-normal placeholder:text-slate-400">
                        <button
                            type="button"
                            x-show="identifier.length > 0"
                            x-cloak
                            @click="identifier = ''; $nextTick(() => document.getElementById('identity').focus())"
                            aria-label="Bersihkan username"
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-200/70 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <i class="ri ri-close-line text-sm" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- Kata Sandi --}}
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="password" class="block text-xs font-bold tracking-wide text-slate-700">
                            Kata Sandi
                        </label>
                        <span x-show="capsLock" x-cloak
                            class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 ring-1 ring-amber-200/80">
                            <i class="ri ri-alert-line text-xs" aria-hidden="true"></i>
                            Caps Lock aktif
                        </span>
                    </div>
                    <div class="group flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 transition-all {{ $passwordInvalid ? 'border-rose-300 bg-rose-50/40 focus-within:border-rose-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-rose-500/10' : 'border-slate-200 bg-slate-50/80 focus-within:border-primary-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-primary-500/10' }}">
                        <i class="ri ri-lock-line text-lg transition-colors {{ $passwordInvalid ? 'text-rose-500' : 'text-slate-400 group-focus-within:text-primary-600' }}" aria-hidden="true"></i>
                        <input
                            :type="showPass ? 'text' : 'password'"
                            id="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            required
                            autocomplete="current-password"
                            @keydown="checkCaps($event)"
                            @keyup="checkCaps($event)"
                            @focus="checkCaps($event)"
                            aria-invalid="{{ $passwordInvalid ? 'true' : 'false' }}"
                            @if ($loginHasError) aria-describedby="auth-error" @endif
                            class="w-full bg-transparent text-sm font-medium text-slate-900 outline-none placeholder:font-normal placeholder:text-slate-400">
                        <button
                            type="button"
                            @click="showPass = !showPass"
                            :aria-pressed="showPass ? 'true' : 'false'"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            title="Tampilkan / sembunyikan kata sandi"
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-primary-50 hover:text-primary-600 focus-visible:bg-primary-50 focus-visible:text-primary-600 focus-visible:outline-none">
                            <i class="ri text-lg" :class="showPass ? 'ri-eye-close-fill' : 'ri-eye-fill'" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                {{-- Ingat Saya --}}
                <div class="pt-0.5">
                    <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 select-none">
                        <input
                            type="checkbox"
                            id="remember"
                            name="remember"
                            value="1"
                            {{ old('remember') ? 'checked' : '' }}
                            class="h-4 w-4 cursor-pointer rounded border-slate-300 text-primary-600 accent-primary-600 focus:ring-2 focus:ring-primary-500/30">
                        <span class="text-xs font-medium text-slate-600">Ingat saya di perangkat ini</span>
                    </label>
                </div>

                {{-- Tombol Submit --}}
                <button
                    type="submit"
                    :disabled="submitting"
                    :aria-busy="submitting ? 'true' : 'false'"
                    class="mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-primary-600 to-primary-500 px-4 py-3 text-sm font-bold tracking-wide text-white shadow-lg shadow-primary-500/25 transition-all duration-200 hover:-translate-y-0.5 hover:from-primary-700 hover:to-primary-600 hover:shadow-xl hover:shadow-primary-500/30 active:translate-y-0 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-primary-500/30 disabled:cursor-not-allowed disabled:opacity-75 disabled:hover:translate-y-0">
                    <i x-show="submitting" x-cloak class="ri ri-loader-4-line animate-spin text-lg" aria-hidden="true"></i>
                    <span x-text="submitting ? 'Memproses...' : 'Masuk ke Panel'">Masuk ke Panel</span>
                    <i x-show="!submitting" class="ri ri-arrow-right-line text-base" aria-hidden="true"></i>
                </button>
            </form>
        </div>

    </main>

    {{-- Footer --}}
    <footer class="relative z-10 mt-6 text-center text-xs leading-relaxed text-slate-500">
        <div>&copy; {{ date('Y') }} {{ $appSetting->school_name ?? 'CBT by Ikasmedia' }} &bull; Versi {{ config('cbt.version') }}</div>
        <div class="text-slate-400">Seluruh hak cipta dilindungi.</div>
    </footer>

</body>
</html>
