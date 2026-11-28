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
	<link rel="stylesheet" href="{{ asset('assets/plugins/bootstrap-icon/bootstrap-icons.css') }}">

	<style>
		@keyframes fadeIn {
			from { opacity: 0; transform: translateY(20px); }
			to { opacity: 1; transform: translateY(0); }
		}
		@keyframes shake {
			0%, 100% { transform: translateX(0); }
			25% { transform: translateX(-5px); }
			75% { transform: translateX(5px); }
		}
		.anim-fade-up { animation: fadeIn 0.6s ease-out forwards; }
		.anim-shake { animation: shake 0.4s ease-in-out; }
	</style>
</head>

<body class="h-full bg-slate-50 font-sans antialiased">
	<div class="fixed inset-x-0 top-0 z-0 h-[185px] bg-[#00238f] bg-contain bg-left bg-no-repeat"
		style="background-image: url('{{ asset('assets/img/header-bg.png') }}');">
		<img class="absolute left-1/2 top-12 -translate-x-1/2" src="{{ asset('assets/img/logo_cbt.png') }}"
			alt="DISDIK NTT">
	</div>

	<div class="relative z-[1] flex min-h-screen flex-col items-center px-5 pb-10 pt-[130px]">
		<div class="anim-fade-up mt-3.5 w-full max-w-[390px] rounded-[1.25rem] border border-black/5 bg-white shadow-lg"
			style="background-image: url('{{ asset('assets/img/logo-card.png') }}'); background-repeat: no-repeat; background-position: top right; background-size: 230px;">
			<div class="p-10">
				<h1 class="mb-2 font-heading text-2xl font-bold text-slate-800">Selamat Datang</h1>
				<p class="mb-6 text-sm text-slate-500">Silakan login menggunakan username dan password yang kamu miliki</p>

				<form action="{{ route('login') }}" id="login" method="POST" x-data="{ show: false, sending: false }"
					@submit="sending = true">
					@csrf
					<input type="hidden" name="role_type" value="student">

					<label for="identity" class="sr-only">Username</label>
					<div
						class="flex items-center gap-3 border-b-2 border-slate-200 py-2.5 transition-colors focus-within:border-primary-500">
						<i class="bi bi-person-circle text-xl text-slate-500" aria-hidden="true"></i>
						<input type="text" name="identifier" id="identity" value="{{ old('identifier') }}"
							placeholder="Username" autocomplete="off" required autofocus
							class="w-full bg-transparent text-[0.95rem] font-medium text-slate-800 outline-none placeholder:font-normal placeholder:text-slate-400">
					</div>

					<label for="password" class="sr-only">Password</label>
					<div
						class="mt-6 flex items-center gap-3 border-b-2 border-slate-200 py-2.5 transition-colors focus-within:border-primary-500">
						<i class="bi bi-lock-fill text-xl text-slate-500" aria-hidden="true"></i>
						<input :type="show ? 'text' : 'password'" name="password" id="password" placeholder="Password"
							autocomplete="off" required
							class="w-full bg-transparent text-[0.95rem] font-medium text-slate-800 outline-none placeholder:font-normal placeholder:text-slate-400">
						<button type="button" @click="show = !show" :aria-pressed="show ? 'true' : 'false'"
							aria-label="Tampilkan atau sembunyikan sandi"
							class="inline-flex items-center rounded-lg p-1 text-xl text-slate-500 transition-colors hover:bg-slate-100 hover:text-primary-600 focus-visible:bg-slate-100 focus-visible:text-primary-600 focus-visible:outline-none">
							<i class="bi" :class="show ? 'bi-eye-slash-fill' : 'bi-eye-fill'" aria-hidden="true"></i>
						</button>
					</div>

					<button type="submit" :disabled="sending"
						class="mt-10 w-full rounded-full bg-gradient-to-br from-primary-500 to-primary-600 py-3 text-[0.95rem] font-semibold text-white shadow-lg shadow-primary-500/30 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl hover:shadow-primary-500/40 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-70">
						Login
					</button>
				</form>
			</div>
		</div>

		<div class="mt-3 w-[90%] max-w-[450px]">
			@if ($errors->any())
				<div class="anim-shake rounded-3xl bg-white p-3 text-center font-bold text-rose-600 shadow">
					@foreach ($errors->all() as $err)
						<div>{{ $err }}</div>
					@endforeach
				</div>
			@elseif (session('error'))
				<div class="anim-shake rounded-3xl bg-white p-3 text-center font-bold text-rose-600 shadow">
					{{ session('error') }}</div>
			@elseif (session('success'))
				<div class="rounded-3xl bg-white p-3 text-center font-bold text-emerald-600 shadow">
					{{ session('success') }}</div>
			@endif
		</div>
	</div>
</body>

</html>
