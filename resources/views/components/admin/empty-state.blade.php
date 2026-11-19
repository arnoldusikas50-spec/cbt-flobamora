@props(['icon' => 'bi-folder-x', 'title' => 'Tidak Ada Data', 'text' => 'Tidak ada data yang tersedia.', 'action' => null, 'class' => null, 'iconClass' => null, 'size' => 'md'])

@php
    $sizeClasses = [
        'sm' => 'font-size: 1.75rem; padding: 2rem 1rem;',
        'md' => 'font-size: 2.5rem; padding: 3rem 1.5rem;',
        'lg' => 'font-size: 3.5rem; padding: 4rem 2rem;',
    ];
@endphp

<div class="empty-state {{ $class }}" style="{{ $sizeClasses[$size] ?? $sizeClasses['md'] }} text-align:center;">
    <i class="bi {{ $icon }} empty-state-icon {{ $iconClass }}" aria-hidden="true" style="font-size: inherit;"></i>
    <div class="empty-state-title font-semibold text-slate-700">{{ $title }}</div>
    <p class="empty-state-text text-slate-500">{{ $text }}</p>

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
