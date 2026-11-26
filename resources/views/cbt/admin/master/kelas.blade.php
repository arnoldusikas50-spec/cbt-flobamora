@extends('layouts.cbt_admin')
@section('title', 'Kelas & Rombel')
@section('page-title', 'Manajemen Kelas & Rombel')
@section('page-icon', 'bi-building')
@section('page-subtitle', 'Kelola rombongan belajar dan tingkat kelas')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="bi bi-diagram-3-fill"
    @click="window.dispatchEvent(new CustomEvent('kelas-open-create'))">
    Tambah Kelas
</x-admin::button>
@endsection

@section('content')
<div x-data="kelasPage()" @kelas-open-create.window="openCreate()">

    {{-- ── Daftar Kelas & Rombel ────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Kelas &amp; Rombel" icon="bi bi-building" class="mb-5" padding="p-0">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $classrooms->total() }} rombel</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[32%] px-4 py-2.5 text-left">Nama Kelas / Rombel</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center">Tingkat</th>
                        <th scope="col" class="w-[22%] px-4 py-2.5 text-left">Jurusan</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-center">Jumlah Siswa</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($classrooms as $c)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $c->name }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge variant="primary">Kelas {{ $c->level }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $c->majorRelation?->name ?? $c->major ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge variant="secondary">{{ $c->students_count }} Siswa</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="btn-action btn-action-edit"
                                            title="Edit"
                                            @click="openEdit({
                                                id: '{{ $c->id }}',
                                                name: @js($c->name),
                                                level: '{{ $c->level }}',
                                                major_id: '{{ $c->major_id ?? '' }}'
                                            })">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.kelas.destroy', $c->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus rombel &quot;{{ addslashes($c->name) }}&quot;?">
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
                                <x-admin::empty-state icon="bi-building" message="Belum ada kelas / rombel terdaftar." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($classrooms->hasPages())
            <div class="flex justify-end border-t border-line px-4 py-2">
                {{ $classrooms->links() }}
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Kelas ────────────────────────────────────────── --}}
    <x-admin::modal id="modalKelas" title="Tambah Kelas Baru" icon="bi bi-building" size="max-w-2xl">
        <form id="formEditKelas" method="POST" action="{{ route('cbt.admin.master.kelas.store') }}">
            @csrf
            <input type="hidden" name="_method" id="kelas_method" value="POST">
            <input type="hidden" id="edit_kelas_id" name="id">

            <div class="grid grid-cols-1 gap-3 p-5 md:grid-cols-2">
                <div>
                    <label for="edit_kelas_level" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Tingkat Kelas <span class="text-red-500">*</span>
                    </label>
                    <select name="level" id="edit_kelas_level"
                            class="w-full rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                            required>
                        <option value="10">Kelas 10</option>
                        <option value="11">Kelas 11</option>
                        <option value="12">Kelas 12</option>
                    </select>
                </div>
                <div>
                    <label for="edit_kelas_major_id" class="mb-1 block text-xs font-semibold text-ink-muted">Jurusan</label>
                    <select name="major_id" id="edit_kelas_major_id"
                            class="w-full rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Pilih Jurusan —</option>
                        @foreach ($majors as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="edit_kelas_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Rombel / Kelas <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_kelas_name" name="name"
                        placeholder="Contoh: X MIPA 1, XI RPL 2" required />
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
function kelasPage() {
    return {
        openCreate() {
            const form  = document.getElementById('formEditKelas');
            form.reset();
            form.action = @js(route('cbt.admin.master.kelas.store'));
            document.getElementById('kelas_method').value  = 'POST';
            document.getElementById('edit_kelas_id').value = '';
            document.querySelector('#modalKelas [id$="-title"]')
                && (document.querySelector('#modalKelas [id$="-title"]').textContent = 'Tambah Kelas Baru');
            $store.modals.show('#modalKelas');
        },

        openEdit(data) {
            const form  = document.getElementById('formEditKelas');
            form.reset();
            form.action = @js(route('cbt.admin.master.kelas.update', '__ID__')).replace('__ID__', data.id);
            document.getElementById('kelas_method').value          = 'PUT';
            document.getElementById('edit_kelas_id').value         = data.id;
            document.getElementById('edit_kelas_name').value       = data.name;
            document.getElementById('edit_kelas_level').value      = data.level;
            document.getElementById('edit_kelas_major_id').value   = data.major_id || '';
            document.querySelector('#modalKelas [id$="-title"]')
                && (document.querySelector('#modalKelas [id$="-title"]').textContent = 'Edit Kelas / Rombel');
            $store.modals.show('#modalKelas');
        },
    };
}
</script>
@endpush
