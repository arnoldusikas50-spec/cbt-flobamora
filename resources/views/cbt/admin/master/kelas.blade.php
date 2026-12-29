@extends('layouts.cbt_admin')
@section('title', 'Kelas & Rombel')
@section('page-title', 'Manajemen Kelas & Rombel')
@section('page-icon', 'ri-building-line')
@section('page-subtitle', 'Kelola rombongan belajar, tingkat kelas, dan jurusan')

@section('page-actions')
<div class="flex flex-wrap items-center gap-2">
    <x-admin::button variant="outline" size="sm" icon="ri ri-file-excel-2-line"
        @click="window.dispatchEvent(new CustomEvent('kelas-toggle-import'))">
        Impor Excel
    </x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="ri ri-add-line"
        @click="window.dispatchEvent(new CustomEvent('kelas-open-create'))">
        Tambah Kelas
    </x-admin::button>
</div>
@endsection

@section('content')
<div class="space-y-4" x-data="kelasPage()"
     @kelas-open-create.window="openCreate()"
     @kelas-toggle-import.window="importOpen = !importOpen">

    {{-- ── Panel Impor Excel (Collapsible) ──────────────────────────────────── --}}
    <div x-show="importOpen" x-cloak x-transition>
        <x-admin::card title="Impor Kelas" icon="ri ri-file-excel-2-line" padding="p-4">
            <x-slot:actions>
                <button type="button" @click="importOpen = false"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                        aria-label="Tutup panel impor">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </x-slot:actions>

            <form method="POST" action="{{ route('cbt.admin.master.kelas.import') }}" enctype="multipart/form-data"
                  class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="file_kelas" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Berkas Excel / CSV <span class="font-normal">(.xlsx / .xls / .csv)</span>
                    </label>
                    <input type="file" id="file_kelas" name="file_kelas" accept=".csv,.xls,.xlsx" required
                           class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/15 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                        href="{{ route('cbt.admin.master.kelas.template') }}">Template Excel</x-admin::button>
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
                </div>
            </form>
            <p class="mt-2.5 mb-0 flex items-center gap-1.5 text-[11px] text-ink-muted">
                <i class="ri ri-information-line text-primary" aria-hidden="true"></i>
                <span>Kolom wajib: <strong class="text-ink-strong">Nama Kelas</strong>, <strong class="text-ink-strong">Level</strong>, <strong class="text-ink-strong">Jurusan</strong> (kode/nama). Nama kelas yang sudah ada akan diperbarui otomatis.</span>
            </p>
        </x-admin::card>
    </div>

    {{-- ── Bilah Aksi Seleksi Aktif ─────────────────────────────────────────── --}}
    <div x-show="selectedCount > 0" x-cloak x-transition
         class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-rose-500/30 bg-rose-500/5 px-4 py-2.5 text-xs">
        <div class="flex items-center gap-2 font-semibold text-ink-strong">
            <i class="ri ri-checkbox-multiple-line text-base text-rose-600 dark:text-rose-400" aria-hidden="true"></i>
            <span><span class="font-mono font-bold text-rose-600 dark:text-rose-400" x-text="selectedCount"></span> rombel dipilih</span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="clearSelection()"
                    class="cursor-pointer rounded-lg border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold text-ink-muted transition hover:text-ink-strong">
                Batalkan
            </button>
            <x-admin::button type="button" variant="danger" size="sm" icon="ri ri-delete-bin-fill"
                @click="bulkDelete()">
                Hapus Terpilih (<span x-text="selectedCount"></span>)
            </x-admin::button>
        </div>
    </div>

    {{-- ── Daftar Kelas & Rombel ────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        {{-- Bilah Pencarian & Filter --}}
        <div class="flex flex-col gap-3 border-b border-line bg-surface-muted/60 px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-2">
                <i class="ri ri-building-line text-primary" aria-hidden="true"></i>
                <h6 class="m-0 text-sm font-bold text-ink-strong">Daftar Kelas &amp; Rombel</h6>
                <x-admin::badge variant="secondary">{{ number_format($classrooms->total()) }} rombel</x-admin::badge>
            </div>

            <form method="GET" action="{{ route('cbt.admin.master.kelas.index') }}" class="flex w-full flex-wrap items-center gap-2 lg:w-auto">
                <select name="level" aria-label="Filter tingkat kelas"
                        @change="$el.form.submit()"
                        class="h-[34px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Tingkat</option>
                    <option value="10" {{ ($level ?? '') == '10' ? 'selected' : '' }}>Kelas 10</option>
                    <option value="11" {{ ($level ?? '') == '11' ? 'selected' : '' }}>Kelas 11</option>
                    <option value="12" {{ ($level ?? '') == '12' ? 'selected' : '' }}>Kelas 12</option>
                </select>

                <div class="relative flex-1 sm:w-56">
                    <label for="search_kelas" class="sr-only">Cari kelas atau jurusan</label>
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search" id="search_kelas" name="search" value="{{ $search ?? '' }}"
                           placeholder="Cari nama kelas / jurusan…"
                           class="h-[34px] w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-search-line">Cari</x-admin::button>
                @if (!empty($search) || !empty($level))
                    <a href="{{ route('cbt.admin.master.kelas.index') }}"
                       class="inline-flex h-[34px] items-center gap-1 rounded-lg border border-line bg-surface px-2.5 text-xs font-semibold text-ink-muted no-underline transition hover:text-ink-strong"
                       title="Reset filter">
                        <i class="ri ri-close-line" aria-hidden="true"></i> Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-11 px-3 py-2.5 text-center">
                            <input type="checkbox" id="kelas-check-all"
                                   class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary focus:ring-primary"
                                   @change="toggleAll($event)"
                                   aria-label="Pilih semua rombel tampil">
                        </th>
                        <th scope="col" class="w-12 px-2 py-2.5 text-center font-semibold">No</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Kelas / Rombel</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Tingkat</th>
                        <th scope="col" class="w-[22%] px-4 py-2.5 text-left font-semibold">Jurusan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Jumlah Siswa</th>
                        <th scope="col" class="w-28 px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($classrooms as $c)
                        <tr class="transition hover:bg-surface-muted/60">
                            <td class="px-3 py-2.5 text-center">
                                <input type="checkbox" class="kelas-check h-4 w-4 cursor-pointer rounded border-line-strong accent-primary focus:ring-primary"
                                       value="{{ $c->id }}" @change="syncSelected()"
                                       aria-label="Pilih {{ $c->name }}">
                            </td>
                            <td class="px-2 py-2.5 text-center font-mono text-xs text-ink-muted">
                                {{ ($classrooms->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $c->name }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge variant="primary">Kelas {{ $c->level }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $c->majorRelation?->name ?? $c->major ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge :variant="$c->students_count > 0 ? 'info' : 'secondary'">
                                    {{ number_format($c->students_count) }} Siswa
                                </x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-surface text-[0.82rem] text-ink-muted transition hover:border-primary/40 hover:bg-primary/10 hover:text-primary active:scale-95"
                                            title="Edit {{ $c->name }}"
                                            aria-label="Edit {{ $c->name }}"
                                            @click="openEdit({
                                                id: '{{ $c->id }}',
                                                name: @js($c->name),
                                                level: '{{ $c->level }}',
                                                major_id: '{{ $c->major_id ?? '' }}'
                                            })">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.kelas.destroy', $c->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus rombel &quot;{{ addslashes($c->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[0.82rem] text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white active:scale-95 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-600 dark:hover:text-white"
                                                title="Hapus {{ $c->name }}"
                                                aria-label="Hapus {{ $c->name }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <x-admin::empty-state icon="ri-building-line" :message="(!empty($search) || !empty($level)) ? 'Tidak ada kelas / rombel yang sesuai filter.' : 'Belum ada kelas / rombel terdaftar.'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($classrooms->hasPages() || $classrooms->total() > 0)
            <div class="flex flex-col items-center justify-between gap-2 border-t border-line bg-surface-muted/40 px-4 py-2.5 text-xs text-ink-muted sm:flex-row">
                <span>
                    Menampilkan <strong class="font-mono text-ink-strong">{{ $classrooms->firstItem() ?? 0 }}&ndash;{{ $classrooms->lastItem() ?? 0 }}</strong>
                    dari <strong class="font-mono text-ink-strong">{{ number_format($classrooms->total()) }}</strong> rombel
                </span>
                @if ($classrooms->hasPages())
                    <div>{{ $classrooms->links() }}</div>
                @endif
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Kelas ────────────────────────────────────────── --}}
    <x-admin::modal id="modalKelas" title="Tambah Kelas Baru" headerIcon="ri-building-line" size="modal-lg">
        <form id="formEditKelas" method="POST" action="{{ route('cbt.admin.master.kelas.store') }}">
            @csrf
            <input type="hidden" name="_method" id="kelas_method" value="POST">
            <input type="hidden" id="edit_kelas_id" name="id">

            <div class="grid grid-cols-1 gap-4 p-1 md:grid-cols-2">
                <div>
                    <label for="edit_kelas_level" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Tingkat Kelas <span class="text-rose-500">*</span>
                    </label>
                    <select name="level" id="edit_kelas_level"
                            class="h-[38px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            required>
                        <option value="10">Kelas 10</option>
                        <option value="11">Kelas 11</option>
                        <option value="12">Kelas 12</option>
                    </select>
                </div>
                <div>
                    <label for="edit_kelas_major_id" class="mb-1 block text-xs font-semibold text-ink-muted">Jurusan</label>
                    <select name="major_id" id="edit_kelas_major_id"
                            class="h-[38px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">— Pilih Jurusan —</option>
                        @foreach ($majors as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="edit_kelas_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Rombel / Kelas <span class="text-rose-500">*</span>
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
        importOpen: false,
        selectedCount: 0,

        syncSelected() {
            this.selectedCount = document.querySelectorAll('.kelas-check:checked').length;
            const total = document.querySelectorAll('.kelas-check').length;
            const allEl = document.getElementById('kelas-check-all');
            if (allEl) allEl.checked = total > 0 && this.selectedCount === total;
        },

        toggleAll(e) {
            document.querySelectorAll('.kelas-check').forEach((cb) => { cb.checked = e.target.checked; });
            this.syncSelected();
        },

        clearSelection() {
            document.querySelectorAll('.kelas-check').forEach((cb) => { cb.checked = false; });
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
