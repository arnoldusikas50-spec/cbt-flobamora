@props(['variant' => 'secondary', 'class' => null, 'size' => 'sm', 'icon' => null])

@php
    $fontSize = $size === 'xs' ? '0.65rem' : ($size === 'sm' ? '0.7rem' : '0.75rem');
    $style = trim(($attributes->get('style') ?? '') . ' font-size: ' . $fontSize . ';');
@endphp

<span {{ $attributes->except('style')->merge(['class' => 'cbt-badge cbt-badge-' . $variant . ($class ? ' ' . $class : '')]) }} style="{{ $style }}">
    @if($icon)
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
