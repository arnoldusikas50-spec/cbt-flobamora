{{--
    _flash.blade.php — Pesan sesi + error validasi, satu kali untuk semua halaman.
    Di-include oleh layouts/cbt_admin.blade.php dan layouts/cbt_student.blade.php,
    jadi halaman tidak perlu menggambar kotaknya sendiri (yang dulu bikin pesan
    muncul dua kali di admin dan tidak muncul sama sekali di layar siswa).

    Menangani: success, error, warning, info, dan $errors.

    Dua aturan yang menjaga halaman ini tetap berguna di jaringan sekolah:
    1) Tanpa `x-cloak`. Kelasnya disembunyikan oleh `[x-cloak] { display:none }`
       di kedua layout, padahal Alpine diambil dari CDN — kalau CDN-nya mati,
       pesannya tidak pernah tampil sama sekali.
    2) Gaya dipakai lewat utilitas Tailwind, bukan `.cbt-alert` milik stylesheet
       admin, karena layout siswa tidak memuat stylesheet admin. Kedua Tailwind build
       memindai seluruh berkas Blade, jadi utilitas ini tersedia di keduanya.
    Alpine hanya dipakai untuk menutup & menyembunyikan otomatis; tanpa Alpine
    pesan tetap terbaca dan hilang sendiri saat halaman dimuat ulang.
--}}
@php
    $gayaFlash = [
        'success' => ['kelas' => 'bg-emerald-50 border-emerald-200 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-800/60 dark:text-emerald-200', 'ikon' => 'ri-checkbox-circle-fill text-emerald-600 dark:text-emerald-400'],
        'danger'  => ['kelas' => 'bg-rose-50 border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800/60 dark:text-rose-200',           'ikon' => 'ri-error-warning-fill text-rose-600 dark:text-rose-400'],
        'warning' => ['kelas' => 'bg-amber-50 border-amber-200 text-amber-800 dark:bg-amber-950/40 dark:border-amber-800/60 dark:text-amber-200',      'ikon' => 'ri-error-warning-fill text-amber-600 dark:text-amber-400'],
        'info'    => ['kelas' => 'bg-sky-50 border-sky-200 text-sky-800 dark:bg-sky-950/40 dark:border-sky-800/60 dark:text-sky-200',                  'ikon' => 'ri-information-fill text-sky-600 dark:text-sky-400'],
    ];

    $flashItems = [];

    if (session('success')) {
        $flashItems[] = ['variant' => 'success', 'text' => session('success'), 'auto' => true];
    }
    if (session('error')) {
        $flashItems[] = ['variant' => 'danger', 'text' => session('error'), 'auto' => false];
    }
    if (session('warning')) {
        $flashItems[] = ['variant' => 'warning', 'text' => session('warning'), 'auto' => false];
    }
    if (session('info')) {
        $flashItems[] = ['variant' => 'info', 'text' => session('info'), 'auto' => true];
    }
@endphp

@if ($flashItems !== [] || ($errors ?? null)?->any())
    <div class="mb-4 space-y-2.5" aria-live="polite" aria-atomic="true">
        @foreach ($flashItems as $flash)
            @php $g = $gayaFlash[$flash['variant']]; @endphp
            <div role="alert"
                 class="flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm shadow-xs {{ $g['kelas'] }}"
                 x-data="{ shown: true }"
                 x-show="shown"
                 x-transition.opacity
                 @if ($flash['auto']) x-init="setTimeout(() => shown = false, 5000)" @endif>
                <i class="ri {{ $g['ikon'] }} mt-0.5 shrink-0" aria-hidden="true"></i>
                <span class="flex-1 text-xs font-medium leading-relaxed">{{ $flash['text'] }}</span>
                <button type="button" @click="shown = false" class="inline-flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-md opacity-65 transition hover:bg-black/5 hover:opacity-100 dark:hover:bg-white/10"
                        aria-label="Tutup notifikasi">
                    <i class="ri ri-close-line text-[0.7rem]" aria-hidden="true"></i>
                </button>
            </div>
        @endforeach

        @if (($errors ?? null)?->any())
            <div role="alert"
                 class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800 shadow-xs dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200"
                 x-data="{ shown: true }"
                 x-show="shown"
                 x-transition.opacity>
                <i class="ri ri-error-warning-fill mt-0.5 shrink-0 text-rose-600 dark:text-rose-400" aria-hidden="true"></i>
                <div class="flex-1 text-xs">
                    <strong class="mb-1 block font-bold">Terdapat kesalahan input:</strong>
                    <ul class="mb-0 list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="shown = false" class="inline-flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-md opacity-65 transition hover:bg-black/5 hover:opacity-100 dark:hover:bg-white/10"
                        aria-label="Tutup notifikasi">
                    <i class="ri ri-close-line text-[0.7rem]" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    </div>
@endif
