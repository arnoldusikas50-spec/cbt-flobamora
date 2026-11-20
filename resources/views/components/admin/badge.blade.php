@props(['variant' => 'secondary', 'class' => null, 'size' => 'sm', 'icon' => null])

@php
    // Warna memakai token tema. Varian status sengaja transparan (xx/15) supaya
    // terbaca di atas permukaan terang MAUPUN gelap tanpa aturan `dark:` terpisah.
    $variantClasses = [
        'primary'   => 'bg-primary-500/15 text-primary-500',
        'secondary' => 'bg-ink/10 text-ink-muted',
        'success'   => 'bg-success-500/15 text-success-500',
        'danger'    => 'bg-danger-500/15 text-danger-500',
        'warning'   => 'bg-warning-500/20 text-warning-500',
        'info'      => 'bg-info-500/15 text-info-500',
    ];

    $sizeClasses = [
        'xs' => 'px-1.5 py-px text-[0.65rem]',
        'sm' => 'px-2 py-0.5 text-[0.7rem]',
        'md' => 'px-2.5 py-1 text-[0.75rem]',
    ];

    $cls = 'inline-flex items-center gap-1 whitespace-nowrap rounded-full font-semibold leading-tight '
        . ($variantClasses[$variant] ?? $variantClasses['secondary'])
        . ' ' . ($sizeClasses[$size] ?? $sizeClasses['sm'])
        . ($class ? ' ' . $class : '');
@endphp

<span {{ $attributes->merge(['class' => $cls]) }}>
    @if($icon)
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
