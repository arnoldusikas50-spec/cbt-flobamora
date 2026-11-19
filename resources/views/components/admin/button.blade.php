@props(['variant' => 'primary', 'size' => 'sm', 'class' => null, 'icon' => null, 'iconRight' => null, 'loading' => false, 'disabled' => false, 'href' => null, 'confirm' => null, 'confirmTitle' => null, 'confirmOk' => null])

@php
    $variantClasses = [
        'primary'   => 'bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500',
        'secondary' => 'bg-white text-slate-600 border border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus-visible:ring-slate-400',
        'success'   => 'bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:ring-emerald-500',
        'danger'    => 'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500',
        'warning'   => 'bg-amber-500 text-white hover:bg-amber-600 focus-visible:ring-amber-400',
        'info'      => 'bg-cyan-600 text-white hover:bg-cyan-700 focus-visible:ring-cyan-500',
        'outline'   => 'border border-slate-300 bg-transparent text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400',
        'ghost'     => 'bg-transparent text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-400',
    ];

    $sizeClasses = [
        'xs' => 'px-2 py-1 text-[0.65rem]',
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-5 py-2.5 text-base',
    ];

    $base = 'inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 disabled:opacity-50 disabled:pointer-events-none';
    $cls  = $base . ' ' . ($variantClasses[$variant] ?? $variantClasses['primary']) . ' ' . ($sizeClasses[$size] ?? $sizeClasses['sm']);
    $tag  = $href ? 'a' : 'button';
    $attrs = $disabled ? 'disabled' : '';
    if ($confirm) {
        $attrs .= ' data-confirm="' . e($confirm) . '"';
        if ($confirmTitle) $attrs .= ' data-confirm-title="' . e($confirmTitle) . '"';
        if ($confirmOk)    $attrs .= ' data-confirm-ok="' . e($confirmOk) . '"';
    }
    // Atribut di luar props wajib diteruskan: @click, title, x-bind:disabled,
    // dan type="submit" adalah milik pemanggil. Tanpa ini modal/massal tak jalan.
    $tipe  = $attributes->get('type', $tag === 'button' ? 'button' : null);
    $sisa  = $attributes->except('type');
@endphp

<{{ $tag }}
    {{ $href ? 'href="' . e($href) . '"' : 'type="' . e($tipe ?? 'button') . '" ' . $attrs }}
    {{ $sisa }}
    class="{{ $cls }} {{ $class }}"
    @if($loading) aria-busy="true" @endif>
    @if($loading)
        <i class="bi bi-hourglass-split animate-spin" aria-hidden="true"></i>
        <span class="sr-only">Memuat…</span>
    @else
        @if($icon) <i class="bi {{ $icon }}" aria-hidden="true"></i> @endif
        {{ $slot }}
        @if($iconRight) <i class="bi {{ $iconRight }}" aria-hidden="true"></i> @endif
    @endif
</{{ $tag }}>

<style>
    .animate-spin { animation: spin 1s linear infinite; }
    @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>
