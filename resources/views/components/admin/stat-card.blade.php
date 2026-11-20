@props(['label', 'value', 'subtitle' => null, 'icon' => 'bi-info-circle', 'tone' => 'var(--brand-ink)', 'soft' => 'var(--brand-soft)', 'url' => null, 'actionLabel' => null, 'badge' => null])

@php
    // Tanpa URL, kartu bukan tautan: <a href=""> memuat ulang halaman saat diklik.
    $tag = $url ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if($url) href="{{ $url }}" @endif
    class="cbt-stat-card cbt-dash-stat block no-underline {{ $url ? 'cursor-pointer' : '' }}"
    style="--tone: {{ $tone }}; --soft: {{ $soft }};"
    title="{{ $actionLabel ?? $label }}">
    <span class="cbt-dash-stat__aksen" aria-hidden="true"></span>

    <div class="cbt-dash-stat__badan">
        <span class="cbt-stat-icon cbt-dash-stat__ikon" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
        <span class="cbt-dash-stat__info">
            @if($badge)
                <span class="cbt-badge cbt-badge-{{ $badge['variant'] ?? 'secondary' }} text-[0.62rem]">{{ $badge['text'] }}</span>
            @endif
            <span class="cbt-stat-value cbt-dash-stat__nilai block">{{ $value }}</span>
            <span class="cbt-stat-label block">{{ $label }}</span>
        </span>
    </div>

    @if($subtitle)
        <p class="cbt-dash-stat__meta">{{ $subtitle }}</p>
    @endif

    @if($actionLabel)
        <span class="cbt-dash-stat__kaki">
            <span>{{ $actionLabel }}</span>
            <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </span>
    @endif
</{{ $tag }}>
