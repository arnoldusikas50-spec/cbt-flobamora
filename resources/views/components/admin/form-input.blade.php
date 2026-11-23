@props(['name', 'id' => null, 'label' => null, 'type' => 'text', 'value' => old($name ?? ''), 'placeholder' => null, 'required' => false, 'error' => null, 'helper' => null, 'icon' => null, 'class' => null, 'options' => null, 'rows' => null])

@php
    $baseInput = 'w-full rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-xs font-medium text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';

    // Kesalahan validasi Laravel ditampilkan otomatis, supaya setelah halaman dimuat
    // ulang pengguna tidak perlu menebak kolom mana yang ditolak server.
    $pesanError = $error;
    if (! $pesanError && $name && isset($errors) && $errors->has($name)) {
        $pesanError = $errors->first($name);
    }

    $hasError = ! empty($pesanError);
    if ($hasError) {
        $baseInput .= ' border-red-500 focus:ring-red-500/25';
    }
    $iconLeft = $icon ? '<div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"><i class="bi ' . e($icon) . '"></i></div>' : '';
    // Halaman memanggil field berdasarkan id (mis. edit_admin_name) untuk mengisi
    // form lewat JS; id bawaan dari name tetap dipakai bila tidak diberikan.
    $fieldId = $id ?: $name;

    // old() tetap menang, tetapi prop `value` kini ikut dihormati. Sebelumnya select
    // mengabaikannya sehingga pilihan selalu tampil pada opsi pertama, bukan pada nilai
    // yang tersimpan di basis data.
    $terpilih = old($name) ?? $value;
@endphp

<div class="mb-3 {{ $class }}">
    @if($label)
        <label for="{{ $fieldId }}" class="block mb-1 text-xs font-bold text-slate-600 uppercase tracking-wider">{{ $label }}</label>
    @endif

    <div class="relative {{ $hasError ? 'mb-1' : '' }}">
        {!! $iconLeft !!}

        @if($options && $type === 'select')
            <select id="{{ $fieldId }}" name="{{ $name }}" class="{{ $baseInput }} pl-8" @if($required) required @endif>
                @foreach($options as $val => $txt)
                    {{-- Perbandingan longgar membuat null == 0 memilih placeholder "0"; bandingkan sebagai string. --}}
                    <option value="{{ $val }}" {{ $terpilih !== null && (string) $terpilih === (string) $val ? 'selected' : '' }}>{{ $txt }}</option>
                @endforeach
            </select>
        @elseif($type === 'textarea')
            <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="{{ $rows ?? 4 }}" class="{{ $baseInput }} pl-8" @if($required) required @endif placeholder="{{ e($placeholder) }}">{{ e($value) }}</textarea>
        @else
            <input type="{{ $type }}" id="{{ $fieldId }}" name="{{ $name }}" value="{{ e($value) }}" class="{{ $baseInput }} pl-8" @if($required) required @endif placeholder="{{ e($placeholder) }}">
        @endif
    </div>

    @if($hasError)
        <p class="mt-1 text-xs text-red-600 font-medium">{{ $pesanError }}</p>
    @endif

    @if($helper)
        <p class="mt-1 text-xs text-slate-500">{{ $helper }}</p>
    @endif
</div>
