@props(['name', 'id' => null, 'label' => null, 'type' => 'text', 'value' => old($name ?? ''), 'placeholder' => null, 'required' => false, 'error' => null, 'helper' => null, 'icon' => null, 'class' => null, 'options' => null, 'rows' => null])

@php
    $padLeft  = $icon ? 'pl-8' : 'pl-3';
    $padRight = ($options && $type === 'select') ? 'pr-7' : 'pr-3';
    $baseInput = "w-full rounded-lg border border-line-strong bg-surface py-1.5 {$padLeft} {$padRight} text-xs font-medium text-ink-strong placeholder:text-ink-muted/70 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20";

    // Kesalahan validasi Laravel ditampilkan otomatis, supaya setelah halaman dimuat
    // ulang pengguna tidak perlu menebak kolom mana yang ditolak server.
    $pesanError = $error;
    if (! $pesanError && $name && isset($errors) && $errors->has($name)) {
        $pesanError = $errors->first($name);
    }

    $hasError = ! empty($pesanError);
    if ($hasError) {
        $baseInput .= ' border-danger-500 focus:border-danger-500 focus:ring-danger-500/20';
    }
    $iconLeft = $icon ? '<div class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"><i class="ri ' . e($icon) . '"></i></div>' : '';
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
        <label for="{{ $fieldId }}" class="mb-1 block text-xs font-bold uppercase tracking-wider text-ink">{{ $label }}</label>
    @endif

    <div class="relative {{ $hasError ? 'mb-1' : '' }}">
        {!! $iconLeft !!}

        @if($options && $type === 'select')
            <select id="{{ $fieldId }}" name="{{ $name }}" {{ $attributes->except('class') }} class="{{ $baseInput }}" @if($required) required @endif>
                @foreach($options as $val => $txt)
                    {{-- Perbandingan longgar membuat null == 0 memilih placeholder "0"; bandingkan sebagai string. --}}
                    <option value="{{ $val }}" {{ $terpilih !== null && (string) $terpilih === (string) $val ? 'selected' : '' }}>{{ $txt }}</option>
                @endforeach
            </select>
        @elseif($type === 'textarea')
            <textarea id="{{ $fieldId }}" name="{{ $name }}" rows="{{ $rows ?? 4 }}" {{ $attributes->except('class') }} class="{{ $baseInput }}" @if($required) required @endif placeholder="{{ e($placeholder) }}">{{ e($value) }}</textarea>
        @else
            <input type="{{ $type }}" id="{{ $fieldId }}" name="{{ $name }}" value="{{ e($value) }}" {{ $attributes->except('class') }} class="{{ $baseInput }}" @if($required) required @endif placeholder="{{ e($placeholder) }}">
        @endif
    </div>

    @if($hasError)
        <p class="mt-1 text-xs font-medium text-danger-500">{{ $pesanError }}</p>
    @endif

    @if($helper)
        <p class="mt-1 text-xs text-ink-muted">{{ $helper }}</p>
    @endif
</div>
