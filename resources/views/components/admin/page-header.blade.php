@props(['title', 'subtitle' => null, 'icon' => 'bi-speedometer2', 'actions' => null, 'breadcrumbs' => null])

<div class="cbt-page-header fade-in-up">
    <div class="page-header-grid">
        <div class="page-header-main">
            <h3 class="mb-0 font-heading font-bold">
                <i class="bi {{ $icon }} me-2 text-primary-600" aria-hidden="true"></i>
                {{ $title }}
            </h3>
            @if($subtitle)
                <p class="page-subtitle mb-0">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="page-header-side">
            @if($actions)
                <div class="page-actions flex gap-2">{{ $actions }}</div>
            @endif
            <ol class="breadcrumb mb-0 flex-wrap">
                <li class="breadcrumb-item">
                    <a href="{{ route('cbt.admin.dashboard') }}" class="text-decoration-none text-slate-600 hover:text-primary-600">
                        <i class="bi bi-house-door me-1" aria-hidden="true"></i>Dashboard
                    </a>
                </li>
                @if($breadcrumbs)
                    {{ $breadcrumbs }}
                @else
                    <li class="breadcrumb-item active text-slate-400">{{ $title }}</li>
                @endif
            </ol>
        </div>
    </div>
</div>
