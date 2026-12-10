@extends('layouts.cbt_admin')
@section('title', 'Kelas & Rombel')
@section('page-title', 'Manajemen Kelas & Rombel')
@section('page-icon', 'ri-building-line')
@section('page-subtitle', 'Kelola rombongan belajar dan tingkat kelas')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="ri ri-flow-chart"
    @click="window.dispatchEvent(new CustomEvent('kelas-open-create'))">
    Tambah Kelas
</x-admin::button>
@endsection

@section('content')
<div x-data="kelasPage()" @kelas-open-create.window="openCreate()">

    <x-admin::card title="Impor Kelas" icon="ri ri-file-excel-2-line" class="mb-5">
        <form method="POST" action="{{ route('cbt.admin.master.kelas.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-56 flex-1">
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Berkas (.xlsx / .xls / .csv)</label>
                <input type="file" name="file_kelas" accept=".csv,.xls,.xlsx" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700">
            </div>
            <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
            <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                href="{{ route('cbt.admin.master.kelas.template') }}">Template Excel</x-admin::button>
        </form>
        <p class="mt-2 text-xs text-slate-400">Kolom: Nama Kelas, Level, Jurusan (kode/nama). Nama kelas yang sudah ada diperbarui.</p>
    </x-admin::card>

    {{-- ── Daftar Kelas & Rombel ────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Kelas & Rombel" icon="ri ri-building-line" class="mb-5" padding="p-0">
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-admin::button variant="danger" size="sm" icon="ri ri-delete-bin-fill"
                    x-bind:disabled="selectedCount === 0"
                    @click="bulkDelete()">
                    Hapus Terpilih (<span x-text="selectedCount"></span>)
                </x-admin::button>
                <x-admin::badge variant="secondary">{{ $classrooms->total() }} rombel</x-admin::badge>
            </div>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[4%] px-4 py-2.5 text-center">
                            <input type="checkbox" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary-600 focus:ring-primary-500"
                                   @change="toggleAll($event)">
                        </th>
                        <th scope="col" class="w-[30%] px-4 py-2.5 text-left">Nama Kelas / Rombel</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-center">Tingkat</th>
                        <th scope="col" class="w-[20%] px-4 py-2.5 text-left">Jurusan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center">Jumlah Siswa</th>
                        <th scope="col" class="w-[20%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($classrooms as $c)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 text-center">
                                <input type="checkbox" class="kelas-check h-4 w-4 cursor-pointer rounded border-line-strong accent-primary-600 focus:ring-primary-500"
                                       value="{{ $c->id }}" @change="syncSelected()">
                            </td>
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
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                            title="Edit"
                                            @click="openEdit({
                                                id: '{{ $c->id }}',
                                                name: @js($c->name),
                                                level: '{{ $c->level }}',
                                                major_id: '{{ $c->major_id ?? '' }}'
                                            })">
                                        <i class="ri ri-edit-line"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.kelas.destroy', $c->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus rombel &quot;{{ addslashes($c->name) }}&quot;?">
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
                            <td colspan="6" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-building-line" message="Belum ada kelas / rombel terdaftar." />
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
    <x-admin::modal id="modalKelas" title="Tambah Kelas Baru" headerIcon="ri-building-line" size="modal-lg">
        <form id="formEditKelas" method="POST" action="{{ route('cbt.admin.master.kelas.store') }}">
            @csrf
            <input type="hidden" name="_method" id="kelas_method" value="POST">
            <input type="hidden" id="edit_kelas_id" name="id">

            <div class="grid grid-cols-1 gap-3 p-2 md:grid-cols-2">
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
        </form>

        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" @click="$store.modals.hide()">Batal</x-admin::button>
            <x-admin::button type="submit" form="formEditKelas" variant="primary" icon="ri ri-save-line">Simpan</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
function kelasPage() {
    return {
        selectedCount: 0,

        syncSelected() {
            this.selectedCount = document.querySelectorAll('.kelas-check:checked').length;
        },

        toggleAll(e) {
            document.querySelectorAll('.kelas-check').forEach((cb) => { cb.checked = e.target.checked; });
            this.syncSelected();
        },

        async bulkDelete() {
            const ids = [...document.querySelectorAll('.kelas-check:checked')].map((cb) => cb.value);
            if (ids.length === 0) return;

            const lanjut = await cbtConfirm(`Hapus ${ids.length} rombel terpilih? Rombel yang masih memiliki siswa aktif atau baris buku nilai guru akan dilewati.`, {
                title: 'Konfirmasi Hapus Massal',
                icon: 'warning',
                okText: 'Ya, Hapus!',
            });
            if (!lanjut) return;

            const body = new FormData();
            body.set('_token', CSRF_NAME);
            ids.forEach((id) => body.append('ids[]', id));

            try {
                const res = await fetch(@js(route('cbt.admin.master.kelas.bulk_destroy')), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    body,
                });
                const jawab = await res.json().catch(() => ({}));

                if (!res.ok) {
                    cbtToast('error', (jawab && jawab.message) || 'Terjadi kesalahan pada server.');

                    return;
                }

                if (jawab.status) {
                    cbtToast('success', jawab.message || 'Kelas berhasil dihapus.');
                    location.reload();

                    return;
                }

                cbtToast('error', jawab.message || 'Gagal menghapus kelas.');
            } catch (e) {
                cbtToast('error', 'Koneksi ke server terputus.');
            }
        },

        openCreate() {
            const form  = document.getElementById('formEditKelas');
            form.reset();
            form.action = @js(route('cbt.admin.master.kelas.store'));
            document.getElementById('kelas_method').value  = 'POST';
            document.getElementById('edit_kelas_id').value = '';
            const titleEl = document.getElementById('modalKelas-title');
            if (titleEl) titleEl.textContent = 'Tambah Kelas Baru';
            Alpine.store('modals').show('#modalKelas');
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
            const titleEl = document.getElementById('modalKelas-title');
            if (titleEl) titleEl.textContent = 'Edit Kelas / Rombel';
            Alpine.store('modals').show('#modalKelas');
        },
    };
}
</script>
@endpush
