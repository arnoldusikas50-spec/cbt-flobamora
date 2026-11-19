@props(['variant' => 'secondary', 'class' => null, 'size' => 'sm', 'icon' => null])

<span class="cbt-badge cbt-badge-{{ $variant }} {{ $class }}" style="font-size: {{ $size === 'xs' ? '0.65rem' : ($size === 'sm' ? '0.7rem' : '0.75rem') }};">
    @if($icon)
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
