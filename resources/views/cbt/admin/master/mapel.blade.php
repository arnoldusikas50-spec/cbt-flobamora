@extends('layouts.cbt_admin')
@section('title', 'Mata Pelajaran')
@section('page-title', 'Manajemen Mata Pelajaran')
@section('page-icon', 'bi-book')
@section('page-subtitle', 'Kelola daftar mata pelajaran dan kode mapel')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="bi bi-journal-plus"
    @click="window.dispatchEvent(new CustomEvent('mapel-open-create'))">
    Tambah Mapel
</x-admin::button>
@endsection

@section('content')
<div x-data="mapelPage()" @mapel-open-create.window="openCreate()">

    {{-- ── Daftar Mata Pelajaran ─────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Mata Pelajaran" icon="bi bi-book" class="mb-5" padding="p-0">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $subjects->total() }} mapel</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Kode Mapel</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Mata Pelajaran</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-left font-semibold">Singkatan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Bank Soal</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($subjects as $s)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5">
                                <code class="font-mono text-[0.85rem] font-bold text-primary">{{ $s->code }}</code>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $s->name }}</td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $s->short_name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge variant="info">{{ $s->examSchedules?->count() ?? 0 }} butir</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="btn-action btn-action-edit"
                                            title="Edit"
                                            @click="openEdit({
                                                id: '{{ $s->id }}',
                                                code: @js($s->code),
                                                name: @js($s->name),
                                                short_name: @js($s->short_name ?? '')
                                            })">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.mapel.destroy', $s->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus mata pelajaran &quot;{{ addslashes($s->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-action btn-action-delete" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-book" message="Belum ada data mata pelajaran." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subjects->hasPages())
            <div class="flex justify-end border-t border-line px-4 py-2">
                {{ $subjects->links() }}
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Mapel ────────────────────────────────────────── --}}
    <x-admin::modal id="modalMapel" title="Tambah Mata Pelajaran" icon="bi bi-book" size="max-w-2xl">
        <form id="formEditMapel" method="POST" action="{{ route('cbt.admin.master.mapel.store') }}">
            @csrf
            <input type="hidden" name="_method" id="mapel_method" value="POST">
            <input type="hidden" id="edit_mapel_id" name="id">

            <div class="grid grid-cols-1 gap-3 p-5 md:grid-cols-2">
                <div>
                    <label for="edit_mapel_code" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Kode Mata Pelajaran <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_code" name="code"
                        class="font-mono" placeholder="mis. MTK" required />
                </div>
                <div>
                    <label for="edit_mapel_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Mata Pelajaran <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_name" name="name"
                        placeholder="mis. Matematika" required />
                </div>
                <div>
                    <label for="edit_mapel_short_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Singkatan <span class="text-ink-muted font-normal">(opsional)</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_short_name" name="short_name"
                        class="font-mono" placeholder="mis. MTK" />
                </div>
            </div>

            <x-slot:footer>
                <x-admin::button type="button" variant="secondary" @click="$store.modals.hide()">Batal</x-admin::button>
                <x-admin::button type="submit" variant="primary" icon="bi bi-save">Simpan</x-admin::button>
            </x-slot:footer>
        </form>
    </x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
function mapelPage() {
    return {
        openCreate() {
            const form  = document.getElementById('formEditMapel');
            form.reset();
            form.action = @js(route('cbt.admin.master.mapel.store'));
            document.getElementById('mapel_method').value      = 'POST';
            document.getElementById('edit_mapel_id').value     = '';
            document.querySelector('#modalMapel [id$="-title"]')
                && (document.querySelector('#modalMapel [id$="-title"]').textContent = 'Tambah Mata Pelajaran');
            $store.modals.show('#modalMapel');
        },

        openEdit(data) {
            const form  = document.getElementById('formEditMapel');
            form.reset();
            form.action = @js(route('cbt.admin.master.mapel.update', '__ID__')).replace('__ID__', data.id);
            document.getElementById('mapel_method').value          = 'PUT';
            document.getElementById('edit_mapel_id').value         = data.id;
            document.getElementById('edit_mapel_code').value       = data.code;
            document.getElementById('edit_mapel_name').value       = data.name;
            document.getElementById('edit_mapel_short_name').value = data.short_name;
            document.querySelector('#modalMapel [id$="-title"]')
                && (document.querySelector('#modalMapel [id$="-title"]').textContent = 'Edit Mata Pelajaran');
            $store.modals.show('#modalMapel');
        },
    };
}
</script>
@endpush
