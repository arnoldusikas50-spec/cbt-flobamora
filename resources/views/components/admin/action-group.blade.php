@props(['buttons' => [], 'size' => 'sm', 'class' => null])

<div class="btn-action-group inline-flex items-center gap-1 {{ $class }}">
    @foreach($buttons as $btn)
        @php
            $variant = $btn['variant'] ?? 'ghost';
            $sizeMap = ['xs' => 'w-6 h-6 text-xs', 'sm' => 'w-8 h-8 text-xs', 'md' => 'w-9 h-9 text-sm'];
            $cls = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-[0.72rem] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
            if ($variant === 'edit')    $cls .= ' border-violet-200 bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white focus-visible:ring-violet-400';
            elseif ($variant === 'delete') $cls .= ' border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';
            elseif ($variant === 'view')   $cls .= ' border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white focus-visible:ring-sky-400';
            elseif ($variant === 'warning') $cls .= ' border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-600 hover:text-white focus-visible:ring-amber-400';
            elseif ($variant === 'info')   $cls .= ' border-cyan-200 bg-cyan-50 text-cyan-600 hover:bg-cyan-600 hover:text-white focus-visible:ring-cyan-400';
            elseif ($variant === 'success') $cls .= ' border-emerald-200 bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white focus-visible:ring-emerald-400';
            else                            $cls .= ' border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:ring-slate-400';
        @endphp

        <a href="{{ $btn['href'] ?? '#' }}" 
           class="{{ $cls }} {{ $btn['class'] ?? '' }}"
           title="{{ $btn['title'] ?? '' }}" 
           aria-label="{{ $btn['ariaLabel'] ?? $btn['title'] ?? '' }}"
           @if($btn['disabled'] ?? false) disabled @endif>
            <i class="bi {{ $btn['icon'] ?? 'bi-circle' }}" aria-hidden="true"></i>
            @if($btn['label'] ?? false)
                <span class="sr-only">{{ $btn['label'] }}</span>
            @endif
        </a>
    @endforeach
</div>
