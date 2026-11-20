@props(['id', 'title' => null, 'subtitle' => null, 'headerIcon' => null, 'size' => 'modal-lg', 'closeLabel' => 'Tutup', 'class' => null, 'footer' => null, 'open' => null, 'dismiss' => null])

@php
    // Default: ikuti store global (penandanya '#id'). Halaman yang punya state
    // sendiri (modalOpen, restoreModalOpen, timerTarget) mengirim ekspresi lewat
    // prop `open`, karena x-show tidak bisa membaca store dengan id tanpa '#'.
    $terbuka = $open ?: "\$store.modals.open === '#{$id}'";
    $tutup = $dismiss ?: ($open ? "{$open} = false" : '$store.modals.hide()');
    $lebar = ['modal-sm' => 'max-w-sm', 'modal-lg' => 'max-w-3xl', 'modal-xl' => 'max-w-5xl'][$size] ?? 'max-w-lg';
@endphp

<div class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto p-4 {{ $class }}" id="{{ $id }}" role="dialog" aria-modal="true" tabindex="-1"
     @if ($title) aria-labelledby="{{ $id }}-title" @endif
     x-show="{{ $terbuka }}" x-cloak x-transition.opacity
     @click.self="{{ $tutup }}" @keydown.escape.window="{{ $tutup }}">
    <div class="relative w-full {{ $lebar }}">
        <div class="max-h-[calc(100vh-2rem)] overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl">
            @if($title)
                <div class="flex items-start justify-between gap-3 rounded-t-2xl border-b border-slate-200 bg-slate-50/90 px-5 py-3">
                    <div class="flex items-center gap-2">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary-600/10 text-primary-600">
                            @if($headerIcon)
                                <i class="bi {{ $headerIcon }}" aria-hidden="true"></i>
                            @else
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="text-sm font-bold text-slate-800" id="{{ $id }}-title">{{ $title }}</h6>
                            @if($subtitle)
                                <div class="text-xs text-slate-500">{{ $subtitle }}</div>
                            @endif
                        </div>
                    </div>
                    <button type="button" @click="{{ $tutup }}" aria-label="{{ $closeLabel }}"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-200/70 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            @endif

            <div class="p-4">
                {{ $body ?? $slot }}
            </div>

            @if($footer)
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-5 py-2.5">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
