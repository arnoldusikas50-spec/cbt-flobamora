<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<title>Login Siswa - Asesmen Berbasis Komputer</title>
	<meta content="width=device-width, initial-scale=1" name="viewport">

	<link rel="shortcut icon" href="{{ asset('assets/img/logo_cbt.png') }}" type="image/x-icon">
	<meta name="description"
		content="Aplikasi Asesmen Berbasis Komputer membantu sekolah dan siswa dalam pelaksanaan penilaian di sekolah.">
	<meta name="keyword"
		content="ANBK, AKM, Ujian, Ujian Nasional, Ulangan Harian, Ulangan Semester, Mid Semester, Asesmen Nasional, Ujian Sekolah">

	{{-- Font lokal Manrope & Tailwind + Alpine dari bundel Vite lokal (tanpa Bootstrap/jQuery). --}}
	<link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">
	@vite(['resources/css/app.css', 'resources/js/app.js'])
	<link rel="stylesheet" href="{{ asset('assets/plugins/remixicon/remixicon.css') }}">

	<style>
		@keyframes fadeIn {
			from { opacity: 0; transform: translateY(16px); }
			to { opacity: 1; transform: translateY(0); }
		}
		@keyframes alertIn {
			from { opacity: 0; transform: translateY(-6px); }
			to { opacity: 1; transform: translateY(0); }
		}
		.anim-fade-up { animation: fadeIn 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
		.anim-alert-in { animation: alertIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) both; }
		input:-webkit-autofill,
		input:-webkit-autofill:hover,
		input:-webkit-autofill:focus {
			-webkit-box-shadow: 0 0 0 1000px transparent inset !important;
			transition: background-color 5000s ease-in-out 0s;
			-webkit-text-fill-color: #1e293b;
		}
		@media (prefers-reduced-motion: reduce) {
			.anim-fade-up, .anim-alert-in { animation: none !important; }
		}
	</style>
</head>

<body class="h-full bg-slate-50 font-sans antialiased">
	<div class="fixed inset-x-0 top-0 z-0 h-[185px] bg-[#00238f] bg-contain bg-left bg-no-repeat"
		style="background-image: url('{{ asset('assets/img/header-bg.png') }}');">
		<img class="absolute left-1/2 top-12 -translate-x-1/2" src="{{ asset('assets/img/logo_cbt.png') }}"
			alt="DISDIK NTT">
	</div>

	<div class="relative z-[1] flex min-h-screen flex-col items-center px-5 pb-10 pt-[130px]">
		@php
			$loginFailed = (bool) session('error');
			$loginHasError = $errors->any() || $loginFailed;
			$identifierInvalid = $errors->has('identifier') || $loginFailed;
			$passwordInvalid = $errors->has('password') || $loginFailed;
			$loginErrorMessages = $errors->any() ? $errors->all() : array_filter([session('error')]);
		@endphp

		<div class="anim-fade-up mt-3.5 w-full max-w-[400px] rounded-[1.25rem] border border-slate-200/70 bg-white shadow-xl shadow-slate-900/5"
			style="background-image: url('{{ asset('assets/img/logo-card.png') }}'); background-repeat: no-repeat; background-position: top right; background-size: 230px;">
			<div class="p-7 sm:p-9">
				<h1 class="mb-1.5 font-heading text-2xl font-bold text-slate-800">Selamat Datang</h1>
				<p class="mb-6 text-sm leading-relaxed text-slate-500">Silakan login menggunakan username dan password yang kamu miliki</p>

				@if ($loginHasError)
					<div id="login-toast"
						class="anim-alert-in mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50/90 px-3.5 py-3 text-rose-900"
						role="alert" aria-live="assertive" x-data="{ open: true }" x-show="open"
						x-transition:leave="transition ease-in duration-150"
						x-transition:leave-start="opacity-100"
						x-transition:leave-end="opacity-0">
						<span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100 text-rose-600">
							<i class="ri ri-error-warning-fill text-base" aria-hidden="true"></i>
						</span>
						<div class="min-w-0 flex-1">
							<p class="text-xs font-bold text-rose-800">Login belum berhasil</p>
							<div class="mt-0.5 space-y-0.5 text-xs leading-relaxed text-rose-700">
								@foreach ($loginErrorMessages as $message)
									<p>{{ $message }}</p>
								@endforeach
							</div>
						</div>
						<button type="button" @click="open = false" aria-label="Tutup notifikasi"
							class="shrink-0 rounded-lg p-1 text-rose-400 transition-colors hover:bg-rose-100 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-300">
							<i class="ri ri-close-line text-base" aria-hidden="true"></i>
						</button>
					</div>
				@elseif (session('success'))
					<div id="login-toast"
						class="anim-alert-in mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-3 text-emerald-900"
						role="status" aria-live="polite" x-data="{ open: true }" x-init="setTimeout(() => open = false, 5000)" x-show="open"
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

				<form action="{{ route('login') }}" id="login" method="POST" x-data="{ show: false, sending: false }"
					@submit="sending = true">
					@csrf

					<label for="identity" class="sr-only">Username</label>
					<div class="group flex items-center gap-3 border-b-2 py-2.5 transition-colors {{ $identifierInvalid ? 'border-rose-300 focus-within:border-rose-500' : 'border-slate-200 focus-within:border-primary-500' }}">
						<i class="ri ri-account-circle-line text-xl transition-colors {{ $identifierInvalid ? 'text-rose-500' : 'text-slate-400 group-focus-within:text-primary-600' }}" aria-hidden="true"></i>
						<input type="text" name="identifier" id="identity" value="{{ old('identifier') }}"
							placeholder="Username" autocomplete="username" required autofocus
							aria-invalid="{{ $identifierInvalid ? 'true' : 'false' }}"
							@if ($loginHasError) aria-describedby="login-toast" @endif
							class="w-full bg-transparent text-[0.95rem] font-medium text-slate-800 outline-none placeholder:font-normal placeholder:text-slate-400">
					</div>

					<label for="password" class="sr-only">Password</label>
					<div class="group mt-5 flex items-center gap-3 border-b-2 py-2.5 transition-colors {{ $passwordInvalid ? 'border-rose-300 focus-within:border-rose-500' : 'border-slate-200 focus-within:border-primary-500' }}">
						<i class="ri ri-lock-fill text-xl transition-colors {{ $passwordInvalid ? 'text-rose-500' : 'text-slate-400 group-focus-within:text-primary-600' }}" aria-hidden="true"></i>
						<input :type="show ? 'text' : 'password'" name="password" id="password" placeholder="Password"
							autocomplete="current-password" required
							aria-invalid="{{ $passwordInvalid ? 'true' : 'false' }}"
							@if ($loginHasError) aria-describedby="login-toast" @endif
							class="w-full bg-transparent text-[0.95rem] font-medium text-slate-800 outline-none placeholder:font-normal placeholder:text-slate-400">
						<button type="button" @click="show = !show" :aria-pressed="show ? 'true' : 'false'"
							aria-label="Tampilkan atau sembunyikan sandi"
							class="inline-flex items-center rounded-lg p-1 text-xl text-slate-400 transition-colors hover:bg-slate-100 hover:text-primary-600 focus-visible:bg-slate-100 focus-visible:text-primary-600 focus-visible:outline-none">
							<i class="ri" :class="show ? 'ri-eye-close-fill' : 'ri-eye-fill'" aria-hidden="true"></i>
						</button>
					</div>

					<button type="submit" :disabled="sending"
						class="mt-8 inline-flex w-full items-center justify-center gap-2 rounded-full bg-gradient-to-br from-primary-500 to-primary-600 py-3 text-[0.95rem] font-semibold text-white shadow-lg shadow-primary-500/30 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-primary-500/40 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-75 cursor-pointer">
						<i x-show="sending" x-cloak class="ri ri-loader-4-line animate-spin text-lg" aria-hidden="true"></i>
						<span x-text="sending ? 'Memproses...' : 'Login'">Login</span>
					</button>
				</form>
			</div>
		</div>
	</div>
</body>

</html>
