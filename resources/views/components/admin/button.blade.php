@props(['variant' => 'primary', 'size' => 'sm', 'class' => null, 'icon' => null, 'iconRight' => null, 'loading' => false, 'disabled' => false, 'href' => null, 'confirm' => null, 'confirmTitle' => null, 'confirmOk' => null])

@php
    $variantClasses = [
        'primary'   => 'bg-primary-600 text-white shadow-xs hover:bg-primary-700 focus-visible:ring-primary-500',
        'secondary' => 'border border-line-strong bg-surface text-ink shadow-xs hover:bg-surface-muted hover:text-ink-strong focus-visible:ring-primary-500/40',
        'success'   => 'bg-emerald-600 text-white shadow-xs hover:bg-emerald-700 focus-visible:ring-emerald-500',
        'danger'    => 'bg-rose-600 text-white shadow-xs hover:bg-rose-700 focus-visible:ring-rose-500',
        'warning'   => 'bg-amber-500 text-amber-950 shadow-xs hover:bg-amber-600 focus-visible:ring-amber-400',
        'info'      => 'bg-cyan-600 text-white shadow-xs hover:bg-cyan-700 focus-visible:ring-cyan-500',
        'outline'   => 'border border-line-strong bg-transparent text-ink hover:bg-surface-muted hover:text-ink-strong focus-visible:ring-primary-500/40',
        'ghost'     => 'bg-transparent text-ink-muted hover:bg-surface-muted hover:text-ink-strong focus-visible:ring-primary-500/40',
    ];

    $sizeClasses = [
        'xs' => 'px-2.5 py-1 text-[0.68rem]',
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-5 py-2.5 text-base',
    ];

    $base = 'inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg font-semibold transition duration-150 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 focus-visible:ring-offset-surface disabled:pointer-events-none disabled:opacity-50 no-underline';
    $cls  = $base . ' ' . ($variantClasses[$variant] ?? $variantClasses['primary']) . ' ' . ($sizeClasses[$size] ?? $sizeClasses['sm']);
    $tag  = $href ? 'a' : 'button';
    // Pemanggil mengirim "ri-add-line" maupun "ri ri-add-line"; normalkan jadi
    // satu prefiks supaya tidak jadi "ri ri ri-…".
    $ikon  = fn ($i) => 'ri ' . preg_replace('/^(ri\s+)+/', '', trim((string) $i));
    // Atribut di luar props wajib diteruskan: @click, title, x-bind:disabled,
    // dan type="submit" adalah milik pemanggil. Tanpa ini modal/massal tak jalan.
    $tipe  = $attributes->get('type', $tag === 'button' ? 'button' : null);
    $sisa  = $attributes->except('type');
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @else type="{{ $tipe ?? 'button' }}" @endif
    @if($disabled) disabled @endif
    @if($confirm) data-confirm="{{ $confirm }}" @endif
    @if($confirmTitle) data-confirm-title="{{ $confirmTitle }}" @endif
    @if($confirmOk) data-confirm-ok="{{ $confirmOk }}" @endif
    {{ $sisa }}
    class="{{ $cls }} {{ $class }}"
    @if($loading) aria-busy="true" @endif>
    @if($loading)
        <i class="ri ri-timer-flash-line animate-spin" aria-hidden="true"></i>
        <span class="sr-only">Memuat…</span>
    @else
        @if($icon) <i class="{{ $ikon($icon) }}" aria-hidden="true"></i> @endif
        {{ $slot }}
        @if($iconRight) <i class="{{ $ikon($iconRight) }}" aria-hidden="true"></i> @endif
    @endif
</{{ $tag }}>
