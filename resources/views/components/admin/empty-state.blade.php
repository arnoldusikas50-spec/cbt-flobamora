@props(['icon' => 'ri-folder-line', 'title' => 'Tidak Ada Data', 'text' => 'Tidak ada data yang tersedia.', 'action' => null, 'class' => null, 'iconClass' => null, 'size' => 'md'])

@php
    $sizeClasses = [
        'sm' => ['pad' => 'px-4 py-8',  'icon' => 'text-3xl'],
        'md' => ['pad' => 'px-6 py-12', 'icon' => 'text-5xl'],
        'lg' => ['pad' => 'px-8 py-16', 'icon' => 'text-6xl'],
    ];
    $s   = $sizeClasses[$size] ?? $sizeClasses['md'];
    $cls = 'flex flex-col items-center justify-center gap-1 text-center ' . $s['pad']
        . ($class ? ' ' . $class : '');
@endphp

<div {{ $attributes->merge(['class' => $cls]) }}>
    <i class="ri {{ $icon }} {{ $s['icon'] }} {{ $iconClass }} mb-1 text-ink-muted/70" aria-hidden="true"></i>
    <div class="text-sm font-semibold text-ink">{{ $title }}</div>
    <p class="max-w-md text-sm text-ink-muted">{{ $text }}</p>

    @if($action)
        <div class="mt-3">
            @if($action instanceof \Illuminate\View\ComponentSlot)
                {{ $action }}
            @else
                <x-admin::button variant="primary" size="sm" href="{{ $action['url'] ?? null }}">{{ $action['label'] ?? 'Aksi' }}</x-admin::button>
            @endif
        </div>
    @endif
</div>
