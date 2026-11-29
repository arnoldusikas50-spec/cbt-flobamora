@props(['title' => null, 'subtitle' => null, 'actions' => null, 'border' => null, 'class' => null, 'bodyClass' => null, 'footer' => null, 'shadow' => true, 'padding' => 'p-4', 'icon' => null])

@php
    // Token tema, bukan warna literal: `bg-surface` / `border-line` / `text-ink-*`
    // otomatis ikut html.dark tanpa satu pun `dark:` di markup.
    //
    // Nama kelas border ditulis UTUH di peta (bukan dirangkai `'border-'.$border`)
    // supaya pemindai Tailwind menemukan string-nya; kelas hasil rangkaian tidak
    // pernah di-generate dan bordernya diam-diam memakai warna garis bawaan.
    $borderClasses = [
        'primary'   => 'border-primary-500',
        'secondary' => 'border-secondary-500',
        'success'   => 'border-success-500',
        'warning'   => 'border-warning-500',
        'danger'    => 'border-danger-500',
        'info'      => 'border-info-500',
    ];

    $cls = 'rounded-card border bg-surface '
        . ($border ? ($borderClasses[$border] ?? 'border-line') : 'border-line')
        . ($shadow ? ' shadow-card' : '')
        . ($class ? ' ' . $class : '');
@endphp

<div {{ $attributes->merge(['class' => $cls]) }}>
    @if($title || $subtitle || $actions)
        <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
            <div class="flex min-w-0 items-center gap-2">
                @if($title)
                    <h6 class="flex items-center gap-2 truncate text-sm font-bold text-ink-strong">
                        @if($icon)<i class="{{ str_starts_with($icon, 'ri ') ? $icon : 'ri ' . $icon }} text-primary-500" aria-hidden="true"></i>@endif
                        <span class="truncate">{{ $title }}</span>
                    </h6>
                @endif
                @if($subtitle)
                    <span class="truncate text-xs text-ink-muted">{{ $subtitle }}</span>
                @endif
            </div>
            @if($actions)
                {{-- `shrink-0` menjaga bar aksi tetap utuh saat judul panjang. --}}
                <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif

    <div class="{{ $padding }} {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if($footer)
        <div class="border-t border-line {{ $padding }}">
            {{ $footer }}
        </div>
    @endif
</div>
