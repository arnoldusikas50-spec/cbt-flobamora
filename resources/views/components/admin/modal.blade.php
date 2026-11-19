@props(['id', 'title' => null, 'subtitle' => null, 'headerIcon' => null, 'size' => 'modal-lg', 'closeLabel' => 'Tutup', 'closeOnClickOutside' => true, 'class' => null, 'footer' => null])

<div class="modal bg-slate-900/45 {{ $class }}" id="{{ $id }}" role="dialog" aria-modal="true" tabindex="-1"
     x-show="$store.modals.open === '{{ $id }}'" x-cloak x-transition.opacity
     :class="$store.modals.open === '{{ $id }}' ? 'show' : ''"
     @click.self="$store.modals.hide()">
    <div class="modal-dialog modal-dialog-centered {{ $size }}">
        <div class="modal-content border-0 shadow-lg rounded-2xl">
            @if($title)
                <div class="modal-header border-b border-slate-200 bg-slate-50/90 rounded-t-2xl">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 bg-primary-600/10 rounded-lg flex items-center justify-center text-primary-600">
                            @if($headerIcon)
                                <i class="bi {{ $headerIcon }}" aria-hidden="true"></i>
                            @else
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="modal-title font-bold mb-0 text-slate-800">{{ $title }}</h6>
                            @if($subtitle)
                                <div class="text-xs text-slate-500">{{ $subtitle }}</div>
                            @endif
                        </div>
                    </div>
                    <button type="button" class="btn-close" @click="$store.modals.hide()" aria-label="{{ $closeLabel }}"></button>
                </div>
            @endif

            <div class="modal-body p-4">
                {{ $slot }}
            </div>

            @if($footer)
                <div class="modal-footer border-t border-slate-200 bg-slate-50/70 py-2">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
