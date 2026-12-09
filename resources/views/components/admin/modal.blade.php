@props(['id', 'title' => null, 'subtitle' => null, 'headerIcon' => null, 'size' => 'modal-lg', 'closeLabel' => 'Tutup', 'class' => null, 'footer' => null, 'open' => null, 'dismiss' => null])

@php
    // Default: ikuti store global (penandanya '#id'). Halaman yang punya state
    // sendiri (modalOpen, restoreModalOpen, timerTarget) mengirim ekspresi lewat
    // prop `open`, karena x-show tidak bisa membaca store dengan id tanpa '#'.
    $terbuka = $open ?: "\$store.modals.open === '#{$id}'";
    $tutup = $dismiss ?: ($open ? "{$open} = false" : '$store.modals.hide()');
    $lebar = ['modal-sm' => 'max-w-sm', 'modal-lg' => 'max-w-3xl', 'modal-xl' => 'max-w-5xl'][$size] ?? 'max-w-lg';
@endphp

<div class="fixed inset-0 z-[1055] flex items-center justify-center overflow-y-auto bg-slate-900/60 p-4 backdrop-blur-xs {{ $class }}" id="{{ $id }}" role="dialog" aria-modal="true" tabindex="-1"
     @if ($title) aria-labelledby="{{ $id }}-title" @endif
     x-focus-trap
     x-show="{{ $terbuka }}" x-cloak x-transition.opacity.duration.200ms
     @click.self="{{ $tutup }}" @keydown.escape.window="{{ $tutup }}">
    <div class="relative w-full {{ $lebar }}"
         x-show="{{ $terbuka }}"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95 translate-y-2"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 translate-y-2">
        <div class="max-h-[calc(100vh-2rem)] overflow-y-auto rounded-2xl border border-line bg-surface shadow-pop">
            @if($title)
                <div class="flex items-start justify-between gap-3 rounded-t-2xl border-b border-line bg-surface-muted px-5 py-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/15 text-primary-600 dark:text-primary-400">
                            @if($headerIcon)
                                <i class="ri {{ $headerIcon }}" aria-hidden="true"></i>
                            @else
                                <i class="ri ri-information-line" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="text-sm font-bold text-ink-strong" id="{{ $id }}-title">{{ $title }}</h6>
                            @if($subtitle)
                                <div class="text-xs text-ink-muted">{{ $subtitle }}</div>
                            @endif
                        </div>
                    </div>
                    <button type="button" @click="{{ $tutup }}" aria-label="{{ $closeLabel }}"
                        class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                        <i class="ri ri-close-line" aria-hidden="true"></i>
                    </button>
                </div>
            @endif

            <div class="p-4 text-ink">
                {{ $body ?? $slot }}
            </div>

            @if($footer)
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
