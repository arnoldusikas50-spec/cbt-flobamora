{{--
    Pager rumah — satu sumber untuk semua layar yang memanggil links().
    Didaftarkan sebagai view bawaan paginator di AppServiceProvider, jadi layar baru
    ikut rumah tanpa menulis pager sendiri.

    Aturan jendela halaman di bawah adalah salinan persis renderPager()/tombolHalaman()
    di layar master guru & siswa: paint pertama harus menghasilkan markup yang sama
    dengan paint AJAX. Perubahan di sini dilihat oleh penjaga kedua layar itu.

    Rupa pager kini utilitas Tailwind. Tiga set kelas ($tautanNormal / $tautanAktif /
    $tautanMati) dipilih utuh, bukan ditumpuk, supaya bg/text keadaan aktif tidak
    kalah urutan dari warna dasar. Kelas keadaan is-active / is-disabled tetap
    ditulis literal sebagai penanda yang dibaca JS kedua layar master.

    href selalu dari $paginator->url(): angka halaman saja yang ditambahkan, parameter
    yang menempel lewat withQueryString() di controller ikut terbawa apa adanya.
    Hasil nol tidak menawarkan halaman — sama seperti if (entri <= 0) di renderPager()
    guru dan renderPaginasi() siswa.
--}}
@if ($paginator->total() > 0)
    @php
        $halamanAktif = min(max(1, $paginator->currentPage()), max(1, $paginator->lastPage()));
        $halamanTerakhir = max(1, $paginator->lastPage());

        $tautan = 'inline-flex h-7 min-w-7 items-center justify-center rounded-md border px-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40';
        $tautanNormal = $tautan.' border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong';
        $tautanAktif = $tautan.' is-active border-primary-600 bg-primary-600 text-white hover:bg-primary-600 hover:text-white';
        $tautanMati = $tautanNormal.' is-disabled pointer-events-none opacity-50';
    @endphp
    <ul class="flex flex-wrap items-center gap-1">
        <li>
            <a class="{{ $halamanAktif <= 1 ? $tautanMati : $tautanNormal }}"
               href="{{ $paginator->url(max(1, $halamanAktif - 1)) }}"
               data-halaman="{{ max(1, $halamanAktif - 1) }}" aria-label="Halaman sebelumnya">
                <i class="ri ri-arrow-left-s-line"></i>
            </a>
        </li>
        @for ($i = 1; $i <= $halamanTerakhir; $i++)
            @if ($halamanTerakhir > 7 && $i > 2 && $i < $halamanTerakhir - 1 && abs($i - $halamanAktif) > 1)
                @if ($i === 3 || $i === $halamanTerakhir - 2)
                    <li><span class="{{ $tautanMati }}">&hellip;</span></li>
                @endif
            @else
                <li>
                    <a class="{{ $i === $halamanAktif ? $tautanAktif : $tautanNormal }}"
                       href="{{ $paginator->url($i) }}"
                       data-halaman="{{ $i }}" aria-label="Halaman {{ $i }}">{{ $i }}</a>
                </li>
            @endif
        @endfor
        <li>
            <a class="{{ $halamanAktif >= $halamanTerakhir ? $tautanMati : $tautanNormal }}"
               href="{{ $paginator->url(min($halamanTerakhir, $halamanAktif + 1)) }}"
               data-halaman="{{ min($halamanTerakhir, $halamanAktif + 1) }}" aria-label="Halaman berikutnya">
                <i class="ri ri-arrow-right-s-line"></i>
            </a>
        </li>
    </ul>
@endif
