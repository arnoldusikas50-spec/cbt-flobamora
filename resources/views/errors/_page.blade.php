@php
    $user = auth()->user();
    $isStaffUser = $user && ($user->role ?? 'siswa') !== 'siswa';
    $isBackendPath = request()->is('cbt/admin*', 'admin*', 'auth*');
    $isBackend = $isStaffUser || $isBackendPath;

    $staffRole = $isStaffUser && class_exists(\App\Support\StaffRole::class)
        ? \App\Support\StaffRole::of($user)
        : 'admin';

    $schoolName = 'CBT';
    try {
        $schoolName = \App\Models\AppSetting::instance()->school_name ?? 'CBT';
    } catch (\Throwable) {
        // Fallback aman jika database belum tersedia saat error terjadi
    }

    $homeUrl = $isBackend
        ? ($isStaffUser ? route('cbt.admin.dashboard') : route('login.admin'))
        : ($user ? route('cbt.siswa.dashboard') : route('login'));

    $homeLabel = $isBackend
        ? ($isStaffUser ? 'Ke Dashboard Admin' : 'Login Staf')
        : ($user ? 'Kembali ke Beranda' : 'Ke Halaman Login');

    $customMessage = isset($exception) && method_exists($exception, 'getMessage')
        ? trim((string) $exception->getMessage())
        : '';

    $is403 = (int) $code === 403;
@endphp
<!DOCTYPE html>
<html lang="id" @if($isBackend) data-role="{{ $staffRole }}" @endif class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} - {{ $subtitle }} | {{ $schoolName }}</title>
    <link rel="shortcut icon" href="{{ asset('assets/img/logo_cbt.png') }}" type="image/x-icon">

    @if($isBackend)
        <script>
            (function () {
                var gelap = false;
                try {
                    gelap = localStorage.getItem('cbt-theme') === 'dark';
                } catch (e) {}
                document.documentElement.classList.toggle('dark', gelap);
            })();
        </script>
    @endif

    <link rel="stylesheet" href="{{ asset('assets/app/css/google-fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/remixicon/remixicon.css') }}">
    @vite([$isBackend ? 'resources/css/admin.css' : 'resources/css/app.css'])
</head>
<body class="relative min-h-full overflow-x-hidden font-sans antialiased {{ $isBackend ? 'bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100' : 'bg-slate-50 text-slate-800' }}">

    {{-- Gelombang Dekoratif Atas Kiri (Biru Proyek #00238f / #0b5fef) --}}
    <svg class="pointer-events-none fixed left-0 top-0 z-0 h-28 w-52 sm:h-40 sm:w-72" viewBox="0 0 280 160" fill="none" aria-hidden="true">
        <path d="M0 0H260C220 42 185 18 140 58C95 98 48 92 0 148V0Z" fill="#0b5fef" fill-opacity="0.14"/>
        <path d="M0 0H210C172 34 142 16 105 52C68 88 34 80 0 118V0Z" fill="#00238f"/>
    </svg>

    {{-- Gelombang Dekoratif Bawah --}}
    <svg class="pointer-events-none fixed inset-x-0 bottom-0 z-0 h-20 w-full sm:h-28" preserveAspectRatio="none" viewBox="0 0 1440 120" fill="none" aria-hidden="true">
        <path d="M0 44C260 110 520 115 840 62C1120 16 1300 18 1440 52V120H0V44Z" fill="#FACC15"/>
        <path d="M0 58C260 120 530 120 850 70C1130 26 1310 28 1440 62V120H0V58Z" fill="#00238f"/>
    </svg>

    <main class="relative z-10 flex min-h-screen flex-col items-center justify-center px-5 py-14 sm:py-16">
        <div class="mx-auto w-full max-w-4xl">

            @if($isBackend)
                <div class="mb-5 flex justify-center">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white/90 px-4 py-1 text-[11px] font-bold uppercase tracking-wider text-[#00238f] shadow-2xs dark:border-slate-800 dark:bg-slate-900 dark:text-blue-300">
                        <span class="h-2 w-2 rounded-full {{ $is403 ? 'bg-rose-500' : 'bg-amber-400' }}"></span>
                        Panel Staf &amp; Admin &bull; {{ $schoolName }}
                    </span>
                </div>
            @endif

            <div class="grid grid-cols-1 items-center gap-6 md:grid-cols-12 md:gap-8">
                {{-- Kolom Kiri: Karakter Siswa + Ikon Mengambang --}}
                <div class="relative flex items-center justify-center md:col-span-5">
                    @if($is403)
                        <svg viewBox="0 0 320 340" class="h-64 w-64 sm:h-72 sm:w-72 drop-shadow-xs" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            {{-- Shadow bawah --}}
                            <ellipse cx="155" cy="314" rx="95" ry="12" fill="#DBEAFE" class="dark:fill-slate-800"/>

                            {{-- Kertas ujian mengambang kiri atas --}}
                            <g transform="rotate(-12 48 58)">
                                <rect x="28" y="34" width="52" height="64" rx="8" fill="#FFFFFF" stroke="#BFDBFE" stroke-width="2.5"/>
                                <circle cx="43" cy="54" r="5" stroke="#3B82F6" stroke-width="2"/>
                                <rect x="53" y="51" width="18" height="5" rx="2.5" fill="#BFDBFE"/>
                                <rect x="38" y="67" width="33" height="5" rx="2.5" fill="#BFDBFE"/>
                                <rect x="38" y="78" width="24" height="5" rx="2.5" fill="#BFDBFE"/>
                            </g>

                            {{-- Rambu stop merah atas --}}
                            <circle cx="248" cy="48" r="24" fill="#EF4444"/>
                            <rect x="234" y="44" width="28" height="8" rx="4" fill="#FFFFFF"/>

                            {{-- Tanda seru --}}
                            <path d="M286 58L282 74M298 62L292 77" stroke="#0b5fef" stroke-width="4" stroke-linecap="round"/>
                            <circle cx="281" cy="82" r="2.3" fill="#0b5fef"/>
                            <circle cx="290" cy="85" r="2.3" fill="#0b5fef"/>

                            {{-- Siswa duduk bersila --}}
                            {{-- Kaki bersila (celana biru/abu sekolah) --}}
                            <ellipse cx="122" cy="296" rx="46" ry="14" fill="#1E3A8A"/>
                            <ellipse cx="184" cy="296" rx="46" ry="14" fill="#1D4ED8"/>
                            {{-- Sepatu --}}
                            <ellipse cx="94" cy="298" rx="16" ry="10" fill="#FFFFFF" stroke="#1E3A8A" stroke-width="3"/>
                            <ellipse cx="212" cy="298" rx="16" ry="10" fill="#FFFFFF" stroke="#1E3A8A" stroke-width="3"/>

                            {{-- Badan / Kemeja Putih --}}
                            <path d="M110 186C110 172 124 164 152 164C180 164 194 172 194 186L200 250H104L110 186Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2.5"/>
                            {{-- Dasi sekolah --}}
                            <path d="M148 168H156L160 220L152 230L144 220L148 168Z" fill="#2563EB"/>
                            {{-- Saku & badge --}}
                            <rect x="118" y="192" width="16" height="18" rx="3" fill="#EFF6FF" stroke="#93C5FD" stroke-width="1.5"/>
                            <rect x="122" y="196" width="8" height="8" rx="1.5" fill="#EF4444"/>

                            {{-- Lengan kiri --}}
                            <path d="M112 184L92 222L116 238" stroke="#FFFFFF" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M112 184L92 222L116 238" stroke="#CBD5E1" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>

                            {{-- Lengan kanan + Telapak tangan "STOP" --}}
                            <path d="M190 186L228 192L242 154" stroke="#FFFFFF" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M190 186L228 192L242 154" stroke="#CBD5E1" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            {{-- Telapak tangan --}}
                            <rect x="230" y="132" width="24" height="26" rx="10" fill="#FDBA74" stroke="#EA580C" stroke-width="2"/>
                            <path d="M235 134V120M241 132V117M247 133V119M253 136V124" stroke="#FDBA74" stroke-width="5" stroke-linecap="round"/>

                            {{-- Laptop di pangkuan --}}
                            <rect x="106" y="226" width="94" height="58" rx="6" fill="#CBD5E1" stroke="#94A3B8" stroke-width="2.5"/>
                            <circle cx="153" cy="255" r="5" fill="#94A3B8"/>
                            <rect x="96" y="282" width="114" height="8" rx="4" fill="#64748B"/>

                            {{-- Leher & Kepala --}}
                            <rect x="142" y="148" width="20" height="20" rx="8" fill="#FDBA74"/>
                            <circle cx="110" cy="126" r="9" fill="#FDBA74"/>
                            <circle cx="194" cy="126" r="9" fill="#FDBA74"/>
                            <rect x="114" y="84" width="76" height="72" rx="34" fill="#FDBA74"/>

                            {{-- Rambut --}}
                            <path d="M108 114C108 82 130 68 154 68C178 68 198 84 198 112C186 98 174 96 164 102C152 94 134 96 122 106C116 108 112 112 108 114Z" fill="#291D1A"/>

                            {{-- Ekspresi terkejut --}}
                            <path d="M128 112L140 109" stroke="#291D1A" stroke-width="3.5" stroke-linecap="round"/>
                            <path d="M164 109L176 112" stroke="#291D1A" stroke-width="3.5" stroke-linecap="round"/>
                            <circle cx="135" cy="124" r="4.5" fill="#1E293B"/>
                            <circle cx="169" cy="124" r="4.5" fill="#1E293B"/>
                            <circle cx="136.5" cy="122.5" r="1.5" fill="#FFFFFF"/>
                            <circle cx="170.5" cy="122.5" r="1.5" fill="#FFFFFF"/>
                            <ellipse cx="152" cy="142" rx="7" ry="5" fill="#9A3412"/>
                        </svg>
                    @else
                        <svg viewBox="0 0 320 340" class="h-64 w-64 sm:h-72 sm:w-72 drop-shadow-xs" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            {{-- Shadow bawah --}}
                            <ellipse cx="150" cy="314" rx="88" ry="12" fill="#DBEAFE" class="dark:fill-slate-800"/>

                            {{-- Kaca pembesar mengambang kiri atas --}}
                            <circle cx="96" cy="48" r="16" fill="#FFFFFF" stroke="#0b5fef" stroke-width="4"/>
                            <path d="M108 60L122 74" stroke="#0b5fef" stroke-width="5" stroke-linecap="round"/>

                            {{-- Tanda tanya --}}
                            <path d="M52 74C52 67 58 62 65 62C72 62 77 67 77 73C77 78 74 81 69 83C66 84.5 65 86.5 65 90" stroke="#00238f" stroke-width="5" stroke-linecap="round"/>
                            <circle cx="65" cy="98" r="3" fill="#00238f"/>

                            {{-- Siswi berseragam --}}
                            {{-- Kuncir kuda --}}
                            <path d="M106 104C82 104 72 132 76 164C78 176 88 184 96 176C98 158 102 136 112 122Z" fill="#291D1A"/>

                            {{-- Rok lipit biru --}}
                            <path d="M112 246H188L204 310H96L112 246Z" fill="#2563EB"/>
                            <path d="M132 246L124 310M150 246V310M168 246L176 310" stroke="#1E40AF" stroke-width="2.5"/>

                            {{-- Kemeja Putih --}}
                            <path d="M116 178C116 166 128 160 150 160C172 160 184 166 184 178L190 248H110L116 178Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2.5"/>
                            {{-- Dasi --}}
                            <path d="M146 164H154L158 218L150 228L142 218L146 164Z" fill="#2563EB"/>
                            {{-- Badge saku --}}
                            <rect x="162" y="190" width="15" height="17" rx="3" fill="#EFF6FF" stroke="#93C5FD" stroke-width="1.5"/>
                            <rect x="166" y="194" width="7" height="7" rx="1.5" fill="#EF4444"/>

                            {{-- Lengan kiri berpikir (tangan di dagu) --}}
                            <path d="M116 184L98 212L136 166" stroke="#FFFFFF" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M116 184L98 212L136 166" stroke="#CBD5E1" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="138" cy="162" r="8" fill="#FDBA74"/>

                            {{-- Lengan kanan memegang kaca pembesar --}}
                            <path d="M184 184L216 206L230 184" stroke="#FFFFFF" stroke-width="16" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M184 184L216 206L230 184" stroke="#CBD5E1" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="232" cy="182" r="9" fill="#FDBA74"/>

                            {{-- Kaca pembesar besar di tangan --}}
                            <path d="M232 182L236 156" stroke="#1E293B" stroke-width="7" stroke-linecap="round"/>
                            <circle cx="242" cy="128" r="30" fill="#E0F2FE" fill-opacity="0.85" stroke="#1E3A8A" stroke-width="6"/>
                            <path d="M226 116C230 108 238 104 246 105" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round"/>

                            {{-- Leher & Kepala --}}
                            <rect x="140" y="144" width="20" height="20" rx="8" fill="#FDBA74"/>
                            <circle cx="110" cy="122" r="8.5" fill="#FDBA74"/>
                            <circle cx="190" cy="122" r="8.5" fill="#FDBA74"/>
                            <rect x="114" y="80" width="72" height="70" rx="34" fill="#FDBA74"/>

                            {{-- Rambut & poni --}}
                            <path d="M110 112C110 80 130 66 152 66C174 66 192 82 192 110C178 96 162 92 150 98C138 92 124 96 110 112Z" fill="#291D1A"/>

                            {{-- Ekspresi bingung --}}
                            <path d="M128 108L140 106" stroke="#291D1A" stroke-width="3" stroke-linecap="round"/>
                            <path d="M162 106L174 109" stroke="#291D1A" stroke-width="3" stroke-linecap="round"/>
                            <circle cx="135" cy="120" r="4.5" fill="#1E293B"/>
                            <circle cx="167" cy="120" r="4.5" fill="#1E293B"/>
                            <circle cx="136.5" cy="118.5" r="1.5" fill="#FFFFFF"/>
                            <circle cx="168.5" cy="118.5" r="1.5" fill="#FFFFFF"/>
                            <circle cx="152" cy="138" r="4.5" fill="#9A3412"/>
                        </svg>
                    @endif
                </div>

                {{-- Kolom Kanan: Badge Sekolah, Angka Besar, Pill Subtitle, Deskripsi, Tombol --}}
                <div class="relative flex flex-col items-center text-center md:col-span-7">
                    {{-- Pill Nama Sekolah / CBT --}}
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#00238f] px-5 py-1.5 text-xs sm:text-sm font-extrabold tracking-wide text-white shadow-sm">
                        {{ $schoolName }}
                    </span>

                    {{-- Angka Error Besar + Garis Burst Kuning --}}
                    <div class="relative mt-2 flex items-center justify-center gap-3 sm:gap-4">
                        <svg class="h-12 w-7 sm:h-16 sm:w-9 shrink-0" viewBox="0 0 36 64" fill="none" aria-hidden="true">
                            <path d="M4 14L30 24L4 22Z" fill="#FACC15"/>
                            <path d="M2 34L32 34L2 42Z" fill="#FACC15"/>
                            <path d="M8 52L28 44L14 58Z" fill="#FACC15"/>
                        </svg>

                        <h1 class="font-heading text-7xl sm:text-[6.5rem] font-black tracking-tight leading-none text-[#00238f] dark:text-blue-400 select-none">
                            {{ $code }}
                        </h1>

                        <svg class="h-12 w-7 sm:h-16 sm:w-9 shrink-0" viewBox="0 0 36 64" fill="none" aria-hidden="true">
                            <path d="M32 14L6 24L32 22Z" fill="#FACC15"/>
                            <path d="M34 34L4 34L34 42Z" fill="#FACC15"/>
                            <path d="M28 52L8 44L22 58Z" fill="#FACC15"/>
                        </svg>
                    </div>

                    {{-- Pill Kuning Status (Forbidden / Not Found) --}}
                    <div class="mt-2 inline-flex items-center rounded-full bg-[#FACC15] px-7 py-1.5 shadow-xs">
                        <span class="font-heading text-lg sm:text-xl font-black tracking-wide text-[#00238f]">
                            {{ $subtitle }}
                        </span>
                    </div>

                    {{-- Deskripsi --}}
                    <p class="mt-4 max-w-sm text-sm sm:text-base font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ $customMessage !== '' && $is403 ? $customMessage : ($isBackend ? $backendDescription : $studentDescription) }}
                    </p>

                    {{-- Tombol Pill CTA --}}
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ $homeUrl }}"
                           class="inline-flex items-center justify-center gap-2 rounded-full bg-[#0b5fef] px-7 py-3 text-xs sm:text-sm font-bold text-white shadow-lg shadow-blue-900/20 transition hover:-translate-y-0.5 hover:bg-[#00238f]">
                            <i class="ri ri-home-5-fill text-base" aria-hidden="true"></i>
                            <span>{{ $homeLabel }}</span>
                        </a>

                        <button type="button" onclick="window.history.back()"
                                class="inline-flex items-center justify-center gap-1.5 rounded-full border border-blue-200 bg-white px-5 py-3 text-xs sm:text-sm font-bold text-[#00238f] transition hover:bg-blue-50 cursor-pointer dark:border-slate-700 dark:bg-slate-900 dark:text-blue-300 dark:hover:bg-slate-800">
                            <i class="ri ri-arrow-left-line text-base" aria-hidden="true"></i>
                            <span>Kembali</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
