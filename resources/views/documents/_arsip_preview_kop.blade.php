@php
    $kopSekolah = $app->urlBerkas('school_header');
    $logoKiri = $app->urlBerkas('logo_left') ?? asset('assets/img/logo.png');
    $logoKanan = $app->urlBerkas('logo_right') ?? asset('assets/img/logo.png');
@endphp
@if ($kopSekolah)
    <div class="kop-image-wrap">
        <img src="{{ $kopSekolah }}" alt="Kop Sekolah" onerror="this.style.visibility='hidden'">
    </div>
@else
    <table class="kop-table">
        <tr>
            <td style="width: 15%; text-align: center;">
                <img src="{{ $logoKiri }}" class="kop-logo" alt="Logo Kiri" onerror="this.style.visibility='hidden'">
            </td>
            <td style="width: 70%; text-align: center;">
                <h4 class="kop-school">{{ $app->namaSekolah() }}</h4>
                <p class="kop-addr">{{ $app->alamatLengkap() ?: ($app->address ?? 'Jalan Pendidikan No. 1') }}@if($app->npsn) · NPSN: {{ $app->npsn }}@endif</p>
            </td>
            <td style="width: 15%; text-align: center;">
                <img src="{{ $logoKanan }}" class="kop-logo" alt="Logo Kanan" onerror="this.style.visibility='hidden'">
            </td>
        </tr>
    </table>
@endif
