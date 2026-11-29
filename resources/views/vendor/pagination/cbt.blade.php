{{--
    Pager rumah — satu sumber untuk semua layar yang memanggil links().
    Didaftarkan sebagai view bawaan paginator di AppServiceProvider, jadi layar baru
    ikut rumah tanpa menulis pager sendiri.

    Aturan jendela halaman di bawah adalah salinan persis renderPager()/tombolHalaman()
    di layar master guru & siswa: paint pertama harus menghasilkan markup yang sama
    dengan paint AJAX. Perubahan di sini dilihat oleh penjaga kedua layar itu.

    Rupa pager adalah komponen Tailwind v4 (.cbt-pager / .cbt-pager-link, didefinisikan
    di resources/css/admin.css). Kelas keadaan is-active / is-disabled ditulis literal
    di sini dan di salinan JS supaya perbandingan kosakata kedua paint tetap jujur.

    href selalu dari $paginator->url(): angka halaman saja yang ditambahkan, parameter
    yang menempel lewat withQueryString() di controller ikut terbawa apa adanya.
    Hasil nol tidak menawarkan halaman — sama seperti if (entri <= 0) di renderPager()
    guru dan renderPaginasi() siswa.
--}}
@if ($paginator->total() > 0)
    @php
        $halamanAktif = min(max(1, $paginator->currentPage()), max(1, $paginator->lastPage()));
        $halamanTerakhir = max(1, $paginator->lastPage());
    @endphp
    <ul class="cbt-pager">
        <li>
            <a class="cbt-pager-link {{ $halamanAktif <= 1 ? 'is-disabled' : '' }}"
               href="{{ $paginator->url(max(1, $halamanAktif - 1)) }}"
               data-halaman="{{ max(1, $halamanAktif - 1) }}" aria-label="Halaman sebelumnya">
                <i class="ri ri-arrow-left-s-line"></i>
            </a>
        </li>
        @for ($i = 1; $i <= $halamanTerakhir; $i++)
            @if ($halamanTerakhir > 7 && $i > 2 && $i < $halamanTerakhir - 1 && abs($i - $halamanAktif) > 1)
                @if ($i === 3 || $i === $halamanTerakhir - 2)
                    <li><span class="cbt-pager-link is-disabled">&hellip;</span></li>
                @endif
            @else
                <li>
                    <a class="cbt-pager-link {{ $i === $halamanAktif ? 'is-active' : '' }}"
                       href="{{ $paginator->url($i) }}"
                       data-halaman="{{ $i }}" aria-label="Halaman {{ $i }}">{{ $i }}</a>
                </li>
            @endif
        @endfor
        <li>
            <a class="cbt-pager-link {{ $halamanAktif >= $halamanTerakhir ? 'is-disabled' : '' }}"
               href="{{ $paginator->url(min($halamanTerakhir, $halamanAktif + 1)) }}"
               data-halaman="{{ min($halamanTerakhir, $halamanAktif + 1) }}" aria-label="Halaman berikutnya">
                <i class="ri ri-arrow-right-s-line"></i>
            </a>
        </li>
    </ul>
@endif
