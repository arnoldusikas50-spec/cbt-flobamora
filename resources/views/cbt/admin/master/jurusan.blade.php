@extends('layouts.cbt_admin')
@section('title', 'Data Jurusan')
@section('page-title', 'Manajemen Data Jurusan')
@section('page-icon', 'ri-flow-chart')
@section('page-subtitle', 'Kelola program keahlian / jurusan sekolah')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="ri ri-add-circle-fill"
    @click="window.dispatchEvent(new CustomEvent('jurusan-open-create'))">
    Tambah Jurusan
</x-admin::button>
@endsection

@section('content')
<div x-data="jurusanPage()" @jurusan-open-create.window="openCreate()">

    <x-admin::card title="Impor Jurusan" icon="ri ri-file-excel-2-line" class="mb-5">
        <form method="POST" action="{{ route('cbt.admin.master.jurusan.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-56 flex-1">
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Berkas (.xlsx / .xls / .csv)</label>
                <input type="file" name="file_jurusan" accept=".csv,.xls,.xlsx" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700">
            </div>
            <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
            <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                href="{{ route('cbt.admin.master.jurusan.template') }}">Template Excel</x-admin::button>
        </form>
        <p class="mt-2 text-xs text-slate-400">Kolom: Kode Jurusan, Nama Jurusan, Singkatan, Deskripsi. Kode yang sudah ada diperbarui.</p>
    </x-admin::card>

    {{-- ── Daftar Program Keahlian / Jurusan ────────────────────────────────── --}}
    <x-admin::card title="Daftar Program Keahlian / Jurusan" icon="ri ri-flow-chart" class="mb-5" padding="p-0">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $majors->total() }} jurusan</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Kode Jurusan</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Program Keahlian</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-left font-semibold">Singkatan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Jumlah Rombel</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($majors as $m)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5">
                                <code class="font-mono text-[0.85rem] font-bold text-primary">{{ $m->code }}</code>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $m->name }}</td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $m->short_name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge variant="secondary">{{ $m->classrooms_count ?? 0 }} rombel</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                            title="Edit"
                                            @click="openEdit({
                                                id: '{{ $m->id }}',
                                                code: @js($m->code),
                                                name: @js($m->name),
                                                short_name: @js($m->short_name ?? '')
                                            })">
                                        <i class="ri ri-edit-line"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.jurusan.destroy', $m->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus jurusan &quot;{{ addslashes($m->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus">
                                            <i class="ri ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-flow-chart" message="Belum ada data jurusan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($majors->hasPages())
            <div class="flex justify-end border-t border-line px-4 py-2">
                {{ $majors->links() }}
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Jurusan ──────────────────────────────────────── --}}
    <x-admin::modal id="modalJurusan" title="Tambah Jurusan Baru" headerIcon="ri-flow-chart" size="modal-lg">
        <form id="formEditJurusan" method="POST" action="{{ route('cbt.admin.master.jurusan.store') }}">
            @csrf
            <input type="hidden" name="_method" id="jurusan_method" value="POST">
            <input type="hidden" id="edit_jurusan_id" name="id">

            <div class="grid grid-cols-1 gap-3 p-2 md:grid-cols-2">
                <div>
                    <label for="edit_jurusan_code" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Kode Jurusan <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_jurusan_code" name="code"
                        class="font-mono" placeholder="mis. RPL" required />
                </div>
                <div>
                    <label for="edit_jurusan_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Program Keahlian <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_jurusan_name" name="name"
                        placeholder="mis. Rekayasa Perangkat Lunak" required />
                </div>
                <div>
                    <label for="edit_jurusan_short_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Singkatan <span class="text-ink-muted font-normal">(opsional)</span>
                    </label>
                    <x-admin::form-input id="edit_jurusan_short_name" name="short_name"
                        class="font-mono" placeholder="mis. RPL" />
                </div>
            </div>
        </form>

        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" @click="$store.modals.hide()">Batal</x-admin::button>
            <x-admin::button type="submit" form="formEditJurusan" variant="primary" icon="ri ri-save-line">Simpan</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
function jurusanPage() {
    return {
        openCreate() {
            const form = document.getElementById('formEditJurusan');
            form.reset();
            form.action = @js(route('cbt.admin.master.jurusan.store'));
            document.getElementById('jurusan_method').value  = 'POST';
            document.getElementById('edit_jurusan_id').value = '';
            const titleEl = document.getElementById('modalJurusan-title');
            if (titleEl) titleEl.textContent = 'Tambah Jurusan Baru';
            Alpine.store('modals').show('#modalJurusan');
        },

        openEdit(data) {
            const form = document.getElementById('formEditJurusan');
            form.reset();
            form.action = @js(route('cbt.admin.master.jurusan.update', '__ID__')).replace('__ID__', data.id);
            document.getElementById('jurusan_method').value          = 'PUT';
            document.getElementById('edit_jurusan_id').value         = data.id;
            document.getElementById('edit_jurusan_code').value       = data.code;
            document.getElementById('edit_jurusan_name').value       = data.name;
            document.getElementById('edit_jurusan_short_name').value = data.short_name;
            const titleEl = document.getElementById('modalJurusan-title');
            if (titleEl) titleEl.textContent = 'Edit Jurusan';
            Alpine.store('modals').show('#modalJurusan');
        },
    };
}
</script>
@endpush
