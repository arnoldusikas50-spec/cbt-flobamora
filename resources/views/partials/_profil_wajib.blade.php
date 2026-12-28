{{--
    Popup pemaksaan kelengkapan profil untuk pengawas.

    Render server-side di setiap halaman staf selama ada field wajib yang kosong;
    tidak ada tombol tutup, backdrop tidak bisa diklik, dan Escape tidak
    menutupnya — satu-satunya jalan adalah tombol ke /cbt/profil. Di halaman
    profil sendiri popup disembunyikan supaya formnya tetap bisa diisi.
--}}
@php
    $userWajib = auth()->user();
    $kurangProfil = $userWajib !== null
        && \App\Support\StaffRole::isSupervisor($userWajib)
        && ! request()->routeIs('cbt.profil.*')
        ? \App\Support\KelengkapanProfil::kurang($userWajib)
        : [];
@endphp

@if ($kurangProfil !== [])
<div id="wajib-profil" role="alertdialog" aria-modal="true" aria-labelledby="wajib-profil-judul"
     class="fixed inset-0 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
     style="z-index: 99999;">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-2xl dark:border-slate-700 dark:bg-slate-800">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 text-xl">
            <i class="ri ri-user-settings-fill" aria-hidden="true"></i>
        </div>
        <h3 id="wajib-profil-judul" class="text-base font-bold text-slate-900 dark:text-white">
            Lengkapi Profil Dulu
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            Sebagai pengawas, Anda wajib melengkapi seluruh data profil sebelum
            menggunakan portal. Data berikut masih belum diisi:
        </p>
        <ul class="mt-3 flex flex-wrap justify-center gap-1.5">
            @foreach ($kurangProfil as $kunci)
                <li class="rounded-full bg-amber-500/15 px-2.5 py-1 text-[0.7rem] font-semibold text-amber-700 dark:text-amber-300">
                    {{ \App\Support\KelengkapanProfil::label($kunci) }}
                </li>
            @endforeach
        </ul>
        <a href="{{ route('cbt.profil.index') }}"
           class="mt-5 inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700">
            <i class="ri ri-edit-line" aria-hidden="true"></i> Lengkapi Profil Sekarang
        </a>
    </div>
</div>
@endif
