@props(['variant' => 'secondary', 'class' => null, 'size' => 'sm', 'icon' => null])

@php
    // Warna memakai token tema + ring halus agar kontras terjaga di mode terang maupun gelap.
    $variantClasses = [
        'primary'   => 'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400',
        'secondary' => 'bg-ink/10 text-ink-muted ring-line-strong',
        'success'   => 'bg-success-500/15 text-emerald-700 ring-success-500/25 dark:text-success-500',
        'danger'    => 'bg-danger-500/15 text-rose-700 ring-danger-500/25 dark:text-danger-500',
        'warning'   => 'bg-warning-500/20 text-amber-800 ring-warning-500/30 dark:text-warning-500',
        'info'      => 'bg-info-500/15 text-sky-700 ring-info-500/25 dark:text-info-500',
    ];

    $sizeClasses = [
        'xs' => 'px-1.5 py-px text-[0.65rem]',
        'sm' => 'px-2 py-0.5 text-[0.7rem]',
        'md' => 'px-2.5 py-1 text-[0.75rem]',
    ];

    $cls = 'inline-flex items-center gap-1 whitespace-nowrap rounded-full font-semibold leading-tight ring-1 ring-inset '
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
