{{--
    Popup pemaksaan kelengkapan profil untuk siswa (padanan _profil_wajib pengawas).

    Render server-side di setiap halaman siswa selama ada field biodata wajib yang
    kosong; tidak ada tombol tutup, backdrop tidak bisa diklik, dan Escape tidak
    menutupnya — satu-satunya jalan adalah tombol ke /cbt/siswa/akun. Di halaman
    akun sendiri popup disembunyikan supaya formnya tetap bisa diisi.
--}}
@php
    $userSiswaWajib = auth()->user();
    $siswaWajib = ($userSiswaWajib !== null && $userSiswaWajib->role === 'siswa')
        ? ($userSiswaWajib->student ?? \App\Models\Student::query()->where('user_id', $userSiswaWajib->id)->first())
        : null;
    $kurangProfilSiswa = ($siswaWajib !== null && ! request()->routeIs('cbt.akun_siswa.*'))
        ? \App\Support\KelengkapanProfilSiswa::kurang($siswaWajib)
        : [];
@endphp

@if ($kurangProfilSiswa !== [])
<div id="wajib-profil-siswa" role="alertdialog" aria-modal="true" aria-labelledby="wajib-profil-siswa-judul"
     class="fixed inset-0 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
     style="z-index: 99999;">
    <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-2xl">
        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 text-xl">
            <i class="ri ri-user-settings-fill" aria-hidden="true"></i>
        </div>
        <h3 id="wajib-profil-siswa-judul" class="text-base font-bold text-slate-900">
            Lengkapi Profil Dulu
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">
            Sebelum mengikuti ujian atau mengakses menu lainnya, Anda wajib melengkapi
            data profil terlebih dahulu. Data berikut masih belum diisi:
        </p>
        <ul class="mt-3 flex flex-wrap justify-center gap-1.5">
            @foreach ($kurangProfilSiswa as $kunci)
                <li class="rounded-full bg-amber-500/15 px-2.5 py-1 text-[0.7rem] font-semibold text-amber-700">
                    {{ \App\Support\KelengkapanProfilSiswa::label($kunci) }}
                </li>
            @endforeach
        </ul>
        <a href="{{ route('cbt.akun_siswa.index') }}"
           class="mt-5 inline-flex items-center justify-center gap-2 rounded-full bg-primary-600 px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-primary-700">
            <i class="ri ri-edit-line" aria-hidden="true"></i> Lengkapi Profil Sekarang
        </a>
    </div>
</div>
@endif
