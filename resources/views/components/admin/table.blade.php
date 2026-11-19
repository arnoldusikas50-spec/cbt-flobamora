@props(['class' => null, 'hover' => true, 'striped' => false, 'bordered' => true, 'responsive' => true])

<div @if($responsive) class="table-responsive overflow-x-auto" @else class="" @endif>
    <table class="table table-hover align-middle mb-0 {{ $class }}" 
           @if(!$hover) style="--bs-table-hover-bg: transparent;" @endif
           @if($striped) class="table-striped" @endif
           @if($bordered) class="border" @endif>
        {{ $slot }}
    </table>
</div>
