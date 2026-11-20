@props(['title' => null, 'subtitle' => null, 'actions' => null, 'border' => null, 'class' => null, 'bodyClass' => null, 'footer' => null, 'shadow' => true, 'padding' => 'p-4', 'icon' => null])

<div class="cbt-card @if($shadow) shadow-sm @endif {{ $class }} {{ $border ? 'border border-' . $border . '-500' : '' }}" {{ $attributes }}>
    @if($title || $subtitle || $actions)
        <div class="cbt-card-header flex items-center justify-between gap-2 {{ $bodyClass ? '' : 'px-4 py-3' }}">
            <div class="flex items-center gap-2">
                @if($title)
                    <h6 class="text-sm font-bold text-slate-800">
                        @if($icon)<i class="{{ str_starts_with($icon, 'bi ') ? $icon : 'bi ' . $icon }}" aria-hidden="true"></i>@endif
                        {{ $title }}
                    </h6>
                @endif
                @if($subtitle)
                    <span class="text-xs text-slate-500">{{ $subtitle }}</span>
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
