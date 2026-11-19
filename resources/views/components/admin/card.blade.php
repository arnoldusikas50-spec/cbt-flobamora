@props(['title' => null, 'subtitle' => null, 'actions' => null, 'border' => null, 'class' => null, 'bodyClass' => null, 'footer' => null, 'shadow' => true, 'padding' => 'p-4'])

<div class="cbt-card @if($shadow) shadow-sm @endif {{ $class }} {{ $border ? 'border-' . $border : '' }}" style="border-radius: var(--card-radius, 0.5rem);">
    @if($title || $subtitle || $actions)
        <div class="cbt-card-header d-flex align-items-center justify-between gap-2 {{ $bodyClass ? '' : 'px-4 py-3' }}">
            <div class="d-flex align-items-center gap-2">
                @if($title)
                    <h6 class="card-title mb-0 fw-bold text-dark">{{ $title }}</h6>
                @endif
                @if($subtitle)
                    <span class="text-xs text-muted">{{ $subtitle }}</span>
                @endif
            </div>
            @if($actions)
                <div class="flex gap-2">{{ $actions }}</div>
            @endif
        </div>
    @endif

    <div class="cbt-card-body {{ $padding }} {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if($footer)
        <div class="cbt-card-footer {{ $padding }}">
            {{ $footer }}
        </div>
    @endif
</div>
