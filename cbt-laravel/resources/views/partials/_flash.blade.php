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
    2) Gaya dipakai lewat utilitas Tailwind, bukan `.cbt-alert` milik backend.css,
       karena layout siswa tidak memuat stylesheet admin. Kedua Tailwind build
       memindai seluruh berkas Blade, jadi utilitas ini tersedia di keduanya.
    Alpine hanya dipakai untuk menutup & menyembunyikan otomatis; tanpa Alpine
    pesan tetap terbaca dan hilang sendiri saat halaman dimuat ulang.
--}}
@php
    $gayaFlash = [
        'success' => ['kelas' => 'bg-emerald-50 border-emerald-200 text-emerald-800', 'ikon' => 'bi-check-circle-fill'],
        'danger'  => ['kelas' => 'bg-rose-50 border-rose-200 text-rose-800',           'ikon' => 'bi-exclamation-triangle-fill'],
        'warning' => ['kelas' => 'bg-amber-50 border-amber-200 text-amber-800',        'ikon' => 'bi-exclamation-circle-fill'],
        'info'    => ['kelas' => 'bg-sky-50 border-sky-200 text-sky-800',              'ikon' => 'bi-info-circle-fill'],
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

@if ($flashItems !== [] || $errors->any())
    <div class="mb-4 space-y-2" aria-live="polite" aria-atomic="true">
        @foreach ($flashItems as $flash)
            @php $g = $gayaFlash[$flash['variant']]; @endphp
            <div role="alert"
                 class="flex items-start gap-2 rounded-lg border px-3 py-2.5 text-sm {{ $g['kelas'] }}"
                 x-data="{ shown: true }"
                 x-show="shown"
                 x-transition.opacity
                 @if ($flash['auto']) x-init="setTimeout(() => shown = false, 5000)" @endif>
                <i class="bi {{ $g['ikon'] }}" style="flex-shrink:0;" aria-hidden="true"></i>
                <span style="flex:1;">{{ $flash['text'] }}</span>
                <button type="button" @click="shown = false" class="opacity-60 hover:opacity-100 px-1 leading-none"
                        aria-label="Tutup notifikasi">&times;</button>
            </div>
        @endforeach

        @if ($errors->any())
            <div role="alert"
                 class="flex items-start gap-2 rounded-lg border px-3 py-2.5 text-sm bg-rose-50 border-rose-200 text-rose-800"
                 x-data="{ shown: true }"
                 x-show="shown"
                 x-transition.opacity>
                <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0;" aria-hidden="true"></i>
                <div style="flex:1;">
                    <strong class="block mb-1">Terdapat kesalahan input:</strong>
                    <ul class="mb-0" style="font-size:.8rem;padding-left:1rem;">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="shown = false" class="opacity-60 hover:opacity-100 px-1 leading-none"
                        aria-label="Tutup notifikasi">&times;</button>
            </div>
        @endif
    </div>
@endif
