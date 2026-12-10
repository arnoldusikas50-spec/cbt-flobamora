@extends('layouts.cbt_admin')

@section('title', 'Template Rubrik Penilaian')
@section('page-title', 'Template Rubrik Praktik')
@section('page-icon', 'ri-list-check')
@section('page-subtitle', 'Kelola template kriteria dan skala skor rubrik penilaian praktik')

@section('page-actions')
    <div class="flex flex-wrap items-center gap-2">
        <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.praktik.index') }}">
            Ujian Praktik
        </x-admin::button>
        <x-admin::button variant="primary" size="sm" icon="ri ri-add-circle-line" href="{{ route('cbt.praktik.templates.create') }}">
            Buat Template
        </x-admin::button>
    </div>
@endsection

@section('content')
<div class="fade-in-up">
    <x-admin::card title="Daftar Template Penilaian" icon="ri ri-grid-line" class="mb-5 overflow-hidden" padding="p-0">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-56">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="text"
                           id="searchTemplate"
                           placeholder="Cari template..."
                           aria-label="Cari template"
                           class="w-full h-[34px] rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                </div>
                <x-admin::badge variant="secondary">{{ count($templates) }} template</x-admin::badge>
            </div>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm" id="tableTemplates">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[60px] px-4 py-2.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Template</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Jenis Praktik</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Dibuat Oleh</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Akses</th>
                        <th scope="col" class="w-[130px] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($templates as $i => $t)
                        <tr class="align-middle transition hover:bg-surface-muted">
                            <td class="px-4 py-3 text-center font-mono text-xs text-ink-muted">
                                #{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-ink-strong">{{ $t->nama_template }}</div>
                                <div class="text-xs text-ink-muted mt-0.5">{{ $t->deskripsi ?: 'Tidak ada deskripsi' }}</div>
                                <div class="mt-1.5">
                                    @if ($t->item_count > 0)
                                        <x-admin::badge variant="success" size="xs" icon="ri-list-check">{{ $t->item_count }} Kriteria</x-admin::badge>
                                    @else
                                        <x-admin::badge variant="warning" size="xs" icon="ri-error-warning-line">Belum ada kriteria</x-admin::badge>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-admin::badge variant="secondary">{{ strtoupper($t->jenis_praktik) }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="text-xs font-semibold text-ink-strong">{{ $t->nama_guru ?: 'System / Admin' }}</div>
                                <div class="text-[0.7rem] text-ink-muted mt-0.5">{{ date('d M Y', strtotime($t->created_at)) }}</div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($t->is_public)
                                    <x-admin::badge variant="success" icon="ri-global-line">Publik</x-admin::badge>
                                @else
                                    <x-admin::badge variant="secondary" icon="ri-lock-line">Privat</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-primary-500/25 bg-primary-500/10 text-primary-600 dark:text-primary-400 hover:bg-primary-600 hover:text-white transition cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                            onclick="viewDetail({{ $t->id }})"
                                            title="Lihat Detail Template"
                                            aria-label="Lihat detail {{ $t->nama_template }}">
                                        <i class="ri ri-eye-line" aria-hidden="true"></i>
                                    </button>
                                    @if ($isAdmin || $t->created_by == $user?->id)
                                        <a href="{{ route('cbt.praktik.templates.edit', $t->id) }}"
                                           class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                           title="Edit Template"
                                           aria-label="Edit {{ $t->nama_template }}">
                                            <i class="ri ri-edit-line" aria-hidden="true"></i>
                                        </a>
                                        <button type="button"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                                onclick="deleteTemplate({{ $t->id }}, '{{ addslashes($t->nama_template) }}')"
                                                title="Hapus Template"
                                                aria-label="Hapus {{ $t->nama_template }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-inbox-line"
                                    title="Belum Ada Template"
                                    text="Belum ada template rubrik yang tersedia."
                                    size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>
</div>

{{-- ── Modal Detail Template ───────────────────────────────────────────────── --}}
<x-admin::modal id="modalDetailTemplate" title="Detail Template Rubrik" header-icon="ri ri-information-line" size="modal-lg">
    <div id="modalDetailContent">
        <div class="py-8 text-center">
            <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-line-strong border-t-primary-600" role="status">
                <span class="sr-only">Memuat...</span>
            </div>
            <p class="mt-2 text-xs text-ink-muted">Memuat data...</p>
        </div>
    </div>

    <x-slot:footer>
        <x-admin::button type="button" variant="secondary" size="sm" @click="$store.modals.hide()">Tutup</x-admin::button>
    </x-slot:footer>
</x-admin::modal>
@endsection

@push('scripts')
<script>
    document.getElementById('searchTemplate').addEventListener('keyup', function() {
        var value = this.value.toLowerCase();
        document.querySelectorAll("#tableTemplates tbody tr").forEach(function(row) {
            row.style.display = row.textContent.toLowerCase().indexOf(value) > -1 ? '' : 'none';
        });
    });

    function viewDetail(id) {
        document.getElementById('modalDetailContent').innerHTML = `
            <div class="py-8 text-center">
                <div class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-line-strong border-t-primary-600" role="status"></div>
                <p class="mt-2 text-xs text-ink-muted">Memuat data...</p>
            </div>
        `;
        Alpine.store('modals').show('#modalDetailTemplate');

        fetch(`{{ url('/cbt/praktik/templates') }}/${id}?view=modal`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(function(res) { return res.ok ? res.text() : Promise.reject(res); })
            .then(function(html) {
                document.getElementById('modalDetailContent').innerHTML = html;
            })
            .catch(function() {
                document.getElementById('modalDetailContent').innerHTML = '<div class="rounded-lg border border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/30 px-3 py-2 text-sm text-rose-700 dark:text-rose-300">Gagal memuat data detail template.</div>';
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
                fetch(`{{ url('/cbt/praktik/templates') }}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                })
                    .then(function(res) { return res.json().catch(function() { return {}; }).then(function(json) { return { ok: res.ok, json: json }; }); })
                    .then(function(res) {
                        if (res.json.status) {
                            Swal.fire('Terhapus!', res.json.message, 'success').then(() => location.reload());
                        } else {
                            Swal.fire('Gagal!', res.json.message || 'Gagal menghapus template', 'error');
                        }
                    })
                    .catch(function() {
                        Swal.fire('Error!', 'Terjadi kesalahan sistem', 'error');
                    });
            }
        });
    }
</script>
@endpush
