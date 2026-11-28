<!DOCTYPE html>
<html lang="id">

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
    @endphp

    <link rel="icon" type="image/png" href="{{ $schoolLogo }}">

    {{-- Outfit + Fira Code diambil dari salinan woff2 lokal (assets/fonts/google),
         bukan fonts.googleapis.com — lihat catatan di google-fonts.css. --}}
    <link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">

    <!-- Tailwind CSS (local build via Vite) -->
    @vite(['resources/css/app.css'])

    <!-- Alpine.js (bundel Vite lokal — Penyelarasan S6; sebelumnya CDN) -->
    @vite(['resources/js/app.js'])

    {{-- Bootstrap Icons lokal (sama seperti layout admin), bukan CDN. --}}
    <link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap-icon/bootstrap-icons.css') }}">

    <style>
        [x-cloak] { display: none !important; }

        :root {
            --ynex-primary: #0b5fef;
            --ynex-primary-600: #0a53d3;
            --ynex-primary-700: #0943aa;
            --ynex-primary-light: #90b9ff;
            --ynex-primary-soft: #f0f6ff;
            --navy: #1b2234;
            --navy-hover: #334155;
            --brand: var(--ynex-primary);
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
            --field: #f8fafc;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --font-main: 'Manrope', 'Outfit', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        * { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }

        body {
            font-family: var(--font-main);
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 1.5rem;
            padding: 2.5rem 1.25rem;
            overflow-x: hidden;
            /* Ynex-style gradient background — indigo-violet pucat */
            background:
                radial-gradient(1100px 560px at 100% 0%, rgba(165, 180, 252, 0.4), transparent 62%),
                radial-gradient(900px 640px at 0% 100%, rgba(199, 210, 254, 0.5), transparent 60%),
                radial-gradient(700px 500px at 0% 0%, rgba(238, 242, 255, 0.9), transparent 55%),
                linear-gradient(135deg, #eef0fb 0%, #edeaf8 52%, #f4ecf7 100%);
        }

        /* Watermark logo samar di sudut-sudut layar */
        .wm {
            position: fixed;
            z-index: 0;
            opacity: 0.07;
            pointer-events: none;
            user-select: none;
            -webkit-user-drag: none;
        }
        .wm-1 { width: 320px; top: -80px; left: -70px; transform: rotate(-8deg); }
        .wm-2 { width: 250px; top: 14%; right: -70px; opacity: 0.06; transform: rotate(10deg); }
        .wm-3 { width: 300px; bottom: -90px; left: 5%; opacity: 0.065; transform: rotate(6deg); }
        .wm-4 { width: 230px; bottom: 8%; right: 5%; opacity: 0.055; transform: rotate(-12deg); }

        /* Kartu login putih */
        .login-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 460px;
            background: #fff;
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 28px;
            padding: 2.5rem 2.25rem 2rem;
            box-shadow: 0 32px 64px -24px rgba(15, 23, 42, 0.28);
            animation: cardAppear 0.7s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .logo-badge {
            width: 78px;
            height: 78px;
            margin: 0 auto 1.25rem;
            border-radius: 50%;
            background: #fff;
            border: 1px solid var(--line);
            box-shadow: 0 12px 26px -14px rgba(15, 23, 42, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .logo-badge img { max-height: 58px; max-width: 58px; object-fit: contain; }

        .login-title {
            margin: 0 0 0.4rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink);
        }

        .login-sub {
            margin: 0 0 1.75rem;
            text-align: center;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--muted);
        }

        /* Field */
        .field { margin-bottom: 1.15rem; }

        .field-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 0.45rem;
        }

        .input-box {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            background: var(--field);
            border: 1.5px solid transparent;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            transition: var(--transition);
        }

        .input-box:focus-within {
            background: #fff;
            border-color: var(--ynex-primary-light);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        .input-box > i {
            font-size: 1.1rem;
            color: #94a3b8;
            transition: var(--transition);
        }
        .input-box:focus-within > i { color: var(--ynex-primary); }

        .input-box input {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            width: 100%;
            padding: 0;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--ink);
        }
        .input-box input::placeholder { color: #94a3b8; font-weight: 400; }
        .input-box input[type="password"] { font-family: inherit; letter-spacing: 0.1em; }

        .btn-eye {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 1rem;
            padding: 0.25rem 0.35rem;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-eye:hover, .btn-eye:focus-visible { color: var(--ynex-primary); background: var(--ynex-primary-soft); }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.35rem;
            font-size: 0.82rem;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }
        .remember-row input {
            width: 16px;
            height: 16px;
            accent-color: var(--brand);
            cursor: pointer;
        }

        /* Tombol masuk — Ynex indigo gradient */
        .btn-masuk {
            width: 100%;
            margin-top: 1.35rem;
            background: linear-gradient(135deg, var(--ynex-primary) 0%, var(--ynex-primary-700) 100%);
            color: #fff;
            border: none;
            border-radius: 12px;
            padding: 0.95rem 1rem;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: 0 12px 28px -8px rgba(92, 106, 196, 0.5);
        }
        .btn-masuk:hover { background: linear-gradient(135deg, var(--ynex-primary-600) 0%, var(--ynex-primary-700) 100%); transform: translateY(-1px); color: #fff; box-shadow: 0 16px 36px -8px rgba(92, 106, 196, 0.6); }
        .btn-masuk:active { transform: translateY(0); }
        .btn-masuk:disabled { cursor: progress; opacity: 0.8; transform: none; box-shadow: none; }

        .spinner-auth {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spinAuth 0.6s linear infinite;
        }
        @keyframes spinAuth { to { transform: rotate(360deg); } }

        /* Catatan info bergaya panel referensi */
        .info-note {
            display: flex;
            gap: 0.6rem;
            margin-top: 1.25rem;
            padding: 0.85rem 1rem;
            background: #eef3fd;
            border: 1px solid #dfe9fb;
            border-radius: 12px;
            font-size: 0.8rem;
            line-height: 1.6;
            color: #475569;
        }
        .info-note i { color: var(--ynex-primary); font-size: 0.95rem; margin-top: 0.15rem; }
        .info-note strong { color: var(--ink); }

        .switch-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            margin-top: 1.15rem;
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--brand);
            text-decoration: none;
            transition: var(--transition);
        }
        .switch-wrap { text-align: center; }
        .switch-link:hover { color: var(--ynex-primary-700); text-decoration: underline; }

        /* Alert */
        .alert-box {
            border-radius: 12px;
            padding: 0.85rem 1rem;
            font-size: 0.8rem;
            margin-bottom: 1.15rem;
        }
        .alert-error { background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; }
        .alert-error .alert-head { font-weight: 700; display: flex; align-items: center; gap: 0.4rem; margin-bottom: 0.35rem; color: #be123c; }
        .alert-error ul { margin: 0; padding-left: 1.1rem; }
        .alert-error li { font-size: 0.75rem; line-height: 1.5; }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; display: flex; align-items: center; gap: 0.5rem; }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }
        .anim-shake { animation: shake 0.4s ease-in-out; }

        /* Footer di bawah kartu */
        .page-footer {
            position: relative;
            z-index: 1;
            text-align: center;
            font-size: 0.78rem;
            color: #7c86a1;
            line-height: 1.7;
        }

        @media (max-width: 520px) {
            body { padding: 1.75rem 1rem; }
            .login-card { padding: 2rem 1.35rem 1.5rem; border-radius: 22px; }
            .wm-2, .wm-4 { display: none; }
            .wm-1 { width: 210px; }
            .wm-3 { width: 200px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .login-card, .anim-shake, .spinner-auth { animation: none !important; }
            * { transition-duration: 0.01ms !important; }
        }
    </style>
</head>

<body>

    <!-- Watermark latar -->
    <img class="wm wm-1" src="{{ asset('assets/img/logo.png') }}" alt="" aria-hidden="true">
    <img class="wm wm-2" src="{{ asset('assets/img/logo.png') }}" alt="" aria-hidden="true">
    <img class="wm wm-3" src="{{ asset('assets/img/logo.png') }}" alt="" aria-hidden="true">
    <img class="wm wm-4" src="{{ asset('assets/img/logo.png') }}" alt="" aria-hidden="true">

    <main class="login-card" x-data="{ showPass: false, submitting: false }">
        <div class="logo-badge">
            <img src="{{ $schoolLogo }}" alt="Logo {{ $appSetting->school_name ?? 'CBT' }}">
        </div>

        <h1 class="login-title">Panel Administrator</h1>

        {{-- Error Alerts --}}
        @if($errors->any())
            <div id="auth-error" role="alert" aria-live="assertive" class="alert-box alert-error anim-shake">
                <div class="alert-head">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>Gagal Masuk:</span>
                </div>
                <ul>
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @elseif(session('error'))
            <div id="auth-error" role="alert" aria-live="assertive" class="alert-box alert-error anim-shake flex items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Success Alert --}}
        @if(session('success'))
            <div role="status" aria-live="polite" class="alert-box alert-success">
                <i class="bi bi-check-circle-fill text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" x-on:submit="submitting = true">
            @csrf
            <input type="hidden" name="role_type" value="staff">

            <div class="field">
                <label class="field-label" for="identity">Username</label>
                <div class="input-box">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <input type="text"
                           id="identity"
                           name="identifier"
                           value="{{ old('identifier') }}"
                           placeholder="Masukkan username"
                           required
                           autofocus
                           autocomplete="username"
                           aria-invalid="{{ $errors->has('identifier') ? 'true' : 'false' }}"
                           @if($errors->any()) aria-describedby="auth-error" @endif>
                </div>
            </div>

            <div class="field">
                <label class="field-label" for="password">Kata Sandi</label>
                <div class="input-box">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input :type="showPass ? 'text' : 'password'"
                           id="password"
                           name="password"
                           placeholder="Masukkan kata sandi"
                           required
                           autocomplete="current-password"
                           aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                           @if($errors->any()) aria-describedby="auth-error" @endif>
                    <button type="button"
                            class="btn-eye"
                            x-on:click="showPass = !showPass"
                            :aria-pressed="showPass"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            title="Tampilkan kata sandi">
                        <i :class="showPass ? 'bi-eye-slash-fill' : 'bi-eye-fill'" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <label class="remember-row" for="remember">
                <input type="checkbox" id="remember" name="remember" value="1">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit" class="btn-masuk" :disabled="submitting" :aria-busy="submitting">
                <template x-if="submitting">
                    <span class="spinner-auth" aria-hidden="true"></span>
                </template>
                <span x-text="submitting ? 'MEMPROSES…' : 'L O G I N'">L O G I N</span>
                <i class="bi bi-arrow-right" x-show="!submitting" aria-hidden="true"></i>
            </button>
        </form>

    </main>

    <footer class="page-footer">
        <div>&copy; {{ date('Y') }} {{ $appSetting->school_name ?? 'CBT by Ikasmedia' }} &bull; Versi {{ config('cbt.version') }}</div>
        <div>Seluruh hak cipta dilindungi.</div>
    </footer>

</body>
</html>
