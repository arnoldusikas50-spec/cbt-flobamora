@extends('layouts.cbt_admin')

@section('title', 'Template Rubrik Penilaian')
@section('page-title', 'Template Rubrik Praktik')
@section('page-icon', 'bi-list-check')
@section('page-subtitle', 'Kelola template kriteria dan skala skor rubrik penilaian praktik')

@section('content')
@php
    $inpSm = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $badgeOk = $badgePill.' border-emerald-300 bg-emerald-50 text-emerald-700';
    $badgeWarn = $badgePill.' border-amber-300 bg-amber-50 text-amber-700';
    $badgeNeutral = $badgePill.' border-slate-300 bg-slate-100 text-slate-600';
    $badgeSky = $badgePill.' border-sky-300 bg-sky-50 text-sky-700';
    $iconBase = 'inline-flex h-7 w-7 items-center justify-center rounded-lg text-xs transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $iconSky = $iconBase.' border border-sky-300 bg-white text-sky-600 hover:bg-sky-600 hover:text-white focus-visible:ring-sky-500';
    $iconAmber = $iconBase.' border border-amber-300 bg-white text-amber-600 hover:bg-amber-500 hover:text-white focus-visible:ring-amber-400';
    $iconDanger = $iconBase.' border border-red-300 bg-white text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';
    $cardHead = 'flex flex-col justify-between gap-3 border-b border-slate-200 px-4 py-3 sm:flex-row sm:items-center';
    $cardTitle = 'flex items-center gap-2 text-base font-bold text-primary-700';
    $th = 'px-3 py-2.5 text-left font-bold';
    $thC = 'px-3 py-2.5 text-center font-bold';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400';
@endphp

<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <x-admin::card padding="p-0">
            <div class="{{ $cardHead }}">
                <h4 class="{{ $cardTitle }}">
                    <i class="bi bi-grid-3x3-gap"></i>Daftar Template Penilaian
                </h4>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative" style="width: 220px;">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400"><i class="bi bi-search"></i></span>
                        <input type="text" class="{{ $inpSm }} pl-8" id="searchTemplate" placeholder="Cari template…">
                    </div>
                    <a href="{{ route('cbt.praktik.templates.create') }}" class="{{ $btnPrimary }}">
                        <i class="bi bi-plus-circle"></i> Buat Template
                    </a>
                </div>
            </div>
            <div class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm" id="tableTemplates">
                        <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="{{ $thC }} w-[60px]">No</th>
                                <th class="{{ $th }}">Nama Template</th>
                                <th class="{{ $thC }}">Jenis Praktik</th>
                                <th class="{{ $thC }}">Dibuat Oleh</th>
                                <th class="{{ $thC }}">Akses</th>
                                <th class="{{ $thC }} w-[120px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($templates as $i => $t)
                            <tr class="align-middle transition hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 text-center font-bold text-slate-500">{{ $i + 1 }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="text-sm font-bold text-slate-800">{{ $t->nama_template }}</div>
                                    <div class="text-xs text-slate-500">{{ $t->deskripsi ?: 'Tidak ada deskripsi' }}</div>
                                    <div class="mt-1">
                                        @if ($t->item_count > 0)
                                            <span class="{{ $badgeOk }}"><i class="bi bi-list-check"></i>{{ $t->item_count }} Kriteria</span>
                                        @else
                                            <span class="{{ $badgeWarn }}"><i class="bi bi-exclamation-triangle"></i>Belum ada kriteria</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="{{ $badgeNeutral }}">{{ strtoupper($t->jenis_praktik) }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <div class="text-xs font-bold text-slate-800">{{ $t->nama_guru ?: 'System/Admin' }}</div>
                                    <div class="text-xs text-slate-500">{{ date('d M Y', strtotime($t->created_at)) }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if ($t->is_public)
                                        <span class="{{ $badgeOk }}"><i class="bi bi-globe"></i>Publik</span>
                                    @else
                                        <span class="{{ $badgeNeutral }}"><i class="bi bi-lock"></i>Privat</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <div class="inline-flex items-center justify-center gap-1">
                                        <button type="button" class="{{ $iconSky }}" onclick="viewDetail({{ $t->id }})" title="Lihat Detail Template">
                                            <i class="bi bi-eye-fill"></i>
                                        </button>
                                        @if ($isAdmin || $t->created_by == $user?->id)
                                        <a href="{{ route('cbt.praktik.templates.edit', $t->id) }}" class="{{ $iconAmber }}" title="Edit Template">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <button type="button" class="{{ $iconDanger }}" onclick="deleteTemplate({{ $t->id }}, '{{ addslashes($t->nama_template) }}')" title="Hapus Template">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-3 py-5 text-center text-slate-500">
                                    <i class="bi bi-inbox mb-3 block text-[2.5rem] text-slate-300"></i>
                                    Belum ada template rubrik yang tersedia.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </x-admin::card>
    </div>
</div>

{{-- Modal Detail Template --}}
<div id="modalDetailTemplate" role="dialog" aria-modal="true" aria-labelledby="modalDetailTemplateTitle"
    x-show="$store.modals.open === '#modalDetailTemplate'" x-cloak x-transition.opacity
    class="{{ $modalOverlay }}" @click.self="$store.modals.hide()" tabindex="-1">
    <div class="{{ $modalPanel }} my-8 max-w-[720px]">
        <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-4 py-3">
            <h5 class="flex items-center gap-2 text-sm font-bold text-slate-800" id="modalDetailTemplateTitle">
                <i class="bi bi-info-circle text-sky-600"></i>Detail Template Rubrik
            </h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="max-h-[70vh] overflow-y-auto px-4 py-4" id="modalDetailContent">
            <div class="py-8 text-center">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-slate-200 border-t-primary-600" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <p class="mt-2 text-sm text-slate-500">Memuat data...</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $('#searchTemplate').on('keyup', function() {
        var value = $(this).val().toLowerCase();
        $("#tableTemplates tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    function viewDetail(id) {
        $('#modalDetailContent').html(`
            <div class="py-8 text-center">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-slate-200 border-t-primary-600" role="status"></div>
                <p class="mt-2 text-sm text-slate-500">Memuat data...</p>
            </div>
        `);
        Alpine.store('modals').open = '#modalDetailTemplate';

        $.get(`{{ url('/cbt/praktik/templates') }}/${id}?view=modal`, function(html) {
            $('#modalDetailContent').html(html);
        }).fail(function() {
            $('#modalDetailContent').html('<div class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-700">Gagal memuat data detail template.</div>');
        });
    }

    function deleteTemplate(id, name) {
        Swal.fire({
            title: 'Hapus Template?',
            html: `Template <strong>"${name}"</strong> beserta seluruh kriterianya akan dihapus secara permanen.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/cbt/praktik/templates') }}/${id}`,
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    success: function(res) {
                        if (res.status) {
                            Swal.fire('Terhapus!', res.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal!', res.message || 'Gagal menghapus template', 'error');
                        }
                    },
                    error: function() {
                        Swal.fire('Error!', 'Terjadi kesalahan sistem', 'error');
                    }
                });
            }
        });
    }
</script>
@endpush
