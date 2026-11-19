{{--
  Kop surat dokumen resmi CBT.

  Sumber datanya selalu Pengaturan Aplikasi (app_settings), tidak pernah parameter URL:
  CI4 menyimpan kop di tiga tabel (cbt_kop_absensi / cbt_kop_berita / cbt_kop_kartu) yang
  halaman penyimpanannya belum pernah diimplementasikan, sehingga yang tercetak adalah
  nama sekolah yang diketik siapa pun yang membuka URL cetak.

  Wajib : AppSetting $app
  Opsi  : $judul, $subjudul, $mode ('resmi' untuk A4 | 'kartu' untuk label kecil)
--}}
@php
    $mode = $mode ?? 'resmi';
    $kop = $app->urlBerkas('school_header');
    $logoKiri = $app->urlBerkas('logo_left');
    $logoKanan = $app->urlBerkas('logo_right');
    $sekolah = $app->namaSekolah();
    $alamat = $app->alamatLengkap();
    $tinggiLogo = $mode === 'kartu' ? '22px' : '60px';
@endphp

@if ($mode === 'kartu')
    <div style="text-align:center;border-bottom:1px solid #000;padding-bottom:3px;margin-bottom:4px;">
        @if ($kop)
            <img src="{{ $kop }}" alt="Kop sekolah" style="width:100%;max-height:34px;object-fit:contain;">
        @else
            <table style="width:100%;border-collapse:collapse;">
                <tr>
                    <td style="width:16%;text-align:left;vertical-align:middle;">
                        @if ($logoKiri)<img src="{{ $logoKiri }}" alt="logo" style="max-height:{{ $tinggiLogo }};max-width:100%;">@endif
                    </td>
                    <td style="vertical-align:middle;">
                        <div style="font-size:9pt;font-weight:bold;text-transform:uppercase;line-height:1.15;">{{ $sekolah }}</div>
                        @if ($app->npsn)<div style="font-size:7pt;">NPSN {{ $app->npsn }}</div>@endif
                    </td>
                    <td style="width:16%;text-align:right;vertical-align:middle;">
                        @if ($logoKanan)<img src="{{ $logoKanan }}" alt="logo" style="max-height:{{ $tinggiLogo }};max-width:100%;">@endif
                    </td>
                </tr>
            </table>
        @endif
    </div>
@else
    <table style="width:100%;border-collapse:collapse;margin-bottom:6px;">
        <tr>
            <td style="width:18%;text-align:left;vertical-align:middle;">
                @if ($logoKiri)<img src="{{ $logoKiri }}" alt="logo" style="max-height:{{ $tinggiLogo }};max-width:100%;">@endif
            </td>
            <td style="text-align:center;">
                @if ($kop)
                    <img src="{{ $kop }}" alt="Kop sekolah" style="width:100%;max-height:90px;object-fit:contain;">
                @else
                    <div style="font-size:16pt;font-weight:bold;text-transform:uppercase;line-height:1.2;">{{ $sekolah }}</div>
                    <div style="font-size:11pt;">@if ($app->npsn)NPSN {{ $app->npsn }}@endif</div>
                    @if ($alamat)
                        <div style="font-size:9pt;">{{ $alamat }}</div>
                    @endif
                @endif
            </td>
            <td style="width:18%;text-align:right;vertical-align:middle;">
                @if ($logoKanan)<img src="{{ $logoKanan }}" alt="logo" style="max-height:{{ $tinggiLogo }};max-width:100%;">@endif
            </td>
        </tr>
    </table>

    <div style="border-bottom:3px double #000;margin:0 0 14px;"></div>

    @isset($judul)
        <div style="text-align:center;margin-bottom:12px;">
            <div style="font-size:14pt;font-weight:bold;text-transform:uppercase;text-decoration:underline;">{{ $judul }}</div>
            @isset($subjudul)
                <div style="font-size:11pt;margin-top:3px;">{{ $subjudul }}</div>
            @endisset
        </div>
    @endisset
@endif
