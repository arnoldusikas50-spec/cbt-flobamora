@props(['width' => '100%', 'height' => '1rem', 'class' => null, 'circle' => false, 'lines' => null])

<div class="skeleton-loader {{ $class }}" style="width: {{ $width }}; height: {{ $height }}; border-radius: {{ $circle ? '50%' : '0.375rem' }};">
    @if($lines)
        @for($i = 0; $i < $lines; $i++)
            <div class="skeleton-line" style="height: 0.875rem; margin-bottom: 0.5rem; border-radius: 0.375rem; {{ $i === $lines - 1 ? 'width: 60%;' : '' }}"></div>
        @endfor
    @endif
</div>

<style>
    .skeleton-loader {
        background: linear-gradient(90deg, var(--surface-muted, #f8fafc) 25%, var(--line, #f2f4f5) 50%, var(--surface-muted, #f8fafc) 75%);
        background-size: 200% 100%;
        animation: skeleton-pulse 1.4s ease-in-out infinite;
    }
    .skeleton-line {
        background: linear-gradient(90deg, var(--surface-muted, #f8fafc) 25%, var(--line, #f2f4f5) 50%, var(--surface-muted, #f8fafc) 75%);
        background-size: 200% 100%;
        animation: skeleton-pulse 1.4s ease-in-out infinite;
    }
    @keyframes skeleton-pulse {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
</style>
