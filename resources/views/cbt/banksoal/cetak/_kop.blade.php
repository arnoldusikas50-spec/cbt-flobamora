@php
    $logoLeft = $setting->urlBerkas('logo_left');
    $logoRight = $setting->urlBerkas('logo_right');
    $namaSekolah = $setting->namaSekolah();
    $npsn = $setting->npsn ?? '';
    $alamatKop = method_exists($setting, 'alamatLengkap') ? $setting->alamatLengkap() : ($setting->address ?? '');
    $kontak = collect([
        $setting->phone ? 'Telp. ' . $setting->phone : null,
        $setting->email ? 'Email: ' . $setting->email : null,
    ])->filter()->implode(' • ');
@endphp

<table class="kop-table">
    <tr>
        <td class="kop-logo">
            @if ($logoLeft)
                <img src="{{ $logoLeft }}" alt="Logo Kiri">
            @endif
        </td>
        <td class="kop-text">
            <div class="kop-school">{{ strtoupper($namaSekolah) }}</div>
            @if ($npsn !== '')
                <div class="kop-sub-bold">NPSN: {{ $npsn }}</div>
            @endif
            @if ($alamatKop !== '')
                <div class="kop-addr">{{ $alamatKop }}</div>
            @endif
            @if ($kontak !== '')
                <div class="kop-addr">{{ $kontak }}</div>
            @endif
        </td>
        <td class="kop-logo">
            @if ($logoRight)
                <img src="{{ $logoRight }}" alt="Logo Kanan">
            @endif
        </td>
    </tr>
</table>
<div class="kop-divider"></div>
