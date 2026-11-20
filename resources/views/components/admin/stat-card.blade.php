@props(['label', 'value', 'subtitle' => null, 'icon' => 'bi-info-circle', 'tone' => 'var(--brand-ink)', 'soft' => 'var(--brand-soft)', 'url' => null, 'actionLabel' => null, 'badge' => null])

@php
    // Tanpa URL, kartu bukan tautan: <a href=""> memuat ulang halaman saat diklik.
    $tag = $url ? 'a' : 'div';
    // `--tone`/`--soft` tetap berupa variabel CSS karena nilainya datang per-kartu
    // (hex atau color-mix dari pemanggil); Tailwind membacanya lewat bg-[var(--soft)].
    $style = '--tone: ' . $tone . '; --soft: ' . $soft . ';';
    $cls = 'group relative block overflow-hidden rounded-card border border-line bg-surface p-4 no-underline shadow-card transition duration-200 '
        . 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40 '
        . ($url ? 'cursor-pointer hover:-translate-y-0.5 hover:shadow-pop' : '');
@endphp

<{{ $tag }}
    @if($url) href="{{ $url }}" @endif
    {{ $attributes->merge(['class' => $cls, 'style' => $style]) }}
    title="{{ $actionLabel ?? $label }}">
    <span class="absolute inset-y-0 left-0 w-1 bg-[var(--tone)]" aria-hidden="true"></span>

    <div class="flex items-start gap-3">
        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-[var(--soft)] text-lg text-[var(--tone)]" aria-hidden="true">
            <i class="bi {{ $icon }}"></i>
        </span>
        <span class="min-w-0 flex-1">
            @if($badge)
                <x-admin::badge :variant="$badge['variant'] ?? 'secondary'" size="xs" class="mb-1">{{ $badge['text'] }}</x-admin::badge>
            @endif
            <span class="block text-2xl font-bold leading-tight text-ink-strong">{{ $value }}</span>
            <span class="block text-sm text-ink-muted">{{ $label }}</span>
        </span>
    </div>

    @if($subtitle)
        <p class="mb-0 mt-3 text-xs text-ink-muted">{{ $subtitle }}</p>
    @endif

    @if($actionLabel)
        <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-[var(--tone)]">
            <span>{{ $actionLabel }}</span>
            <i class="bi bi-arrow-right transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
        </span>
    @endif
</{{ $tag }}>
