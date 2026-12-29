@extends('layouts.cbt_admin')
@section('title', 'Data Jurusan')
@section('page-title', 'Manajemen Data Jurusan')
@section('page-icon', 'ri-flow-chart')
@section('page-subtitle', 'Kelola program keahlian / jurusan sekolah')

@section('page-actions')
<div class="flex flex-wrap items-center gap-2">
    <x-admin::button variant="outline" size="sm" icon="ri ri-file-excel-2-line"
        @click="window.dispatchEvent(new CustomEvent('jurusan-toggle-import'))">
        Impor Excel
    </x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="ri ri-add-line"
        @click="window.dispatchEvent(new CustomEvent('jurusan-open-create'))">
        Tambah Jurusan
    </x-admin::button>
</div>
@endsection

@section('content')
<div class="space-y-4" x-data="jurusanPage()"
     @jurusan-open-create.window="openCreate()"
     @jurusan-toggle-import.window="importOpen = !importOpen">

    {{-- ── Panel Impor Excel (Collapsible) ──────────────────────────────────── --}}
    <div x-show="importOpen" x-cloak x-transition>
        <x-admin::card title="Impor Jurusan" icon="ri ri-file-excel-2-line" padding="p-4">
            <x-slot:actions>
                <button type="button" @click="importOpen = false"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                        aria-label="Tutup panel impor">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </x-slot:actions>

            <form method="POST" action="{{ route('cbt.admin.master.jurusan.import') }}" enctype="multipart/form-data"
                  class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="file_jurusan" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Berkas Excel / CSV <span class="font-normal">(.xlsx / .xls / .csv)</span>
                    </label>
                    <input type="file" id="file_jurusan" name="file_jurusan" accept=".csv,.xls,.xlsx" required
                           class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/15 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                        href="{{ route('cbt.admin.master.jurusan.template') }}">Template Excel</x-admin::button>
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
                </div>
            </form>
            <p class="mt-2.5 mb-0 flex items-center gap-1.5 text-[11px] text-ink-muted">
                <i class="ri ri-information-line text-primary" aria-hidden="true"></i>
                <span>Kolom wajib: <strong class="text-ink-strong">Kode Jurusan</strong>, <strong class="text-ink-strong">Nama Jurusan</strong>, <strong class="text-ink-strong">Singkatan</strong>, <strong class="text-ink-strong">Deskripsi</strong>. Kode yang sudah ada akan diperbarui otomatis.</span>
            </p>
        </x-admin::card>
    </div>

    {{-- ── Daftar Program Keahlian / Jurusan ────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        {{-- Bilah Pencarian & Info --}}
        <div class="flex flex-col gap-3 border-b border-line bg-surface-muted/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <i class="ri ri-flow-chart text-primary" aria-hidden="true"></i>
                <h6 class="m-0 text-sm font-bold text-ink-strong">Daftar Program Keahlian / Jurusan</h6>
                <x-admin::badge variant="secondary">{{ number_format($majors->total()) }} jurusan</x-admin::badge>
            </div>

            <form method="GET" action="{{ route('cbt.admin.master.jurusan.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <label for="search_jurusan" class="sr-only">Cari jurusan</label>
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search" id="search_jurusan" name="search" value="{{ $search ?? '' }}"
                           placeholder="Cari kode, nama, atau singkatan…"
                           class="h-[34px] w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-search-line">Cari</x-admin::button>
                @if (!empty($search))
                    <a href="{{ route('cbt.admin.master.jurusan.index') }}"
                       class="inline-flex h-[34px] items-center gap-1 rounded-lg border border-line bg-surface px-2.5 text-xs font-semibold text-ink-muted no-underline transition hover:text-ink-strong"
                       title="Reset pencarian">
                        <i class="ri ri-close-line" aria-hidden="true"></i> Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-3 py-2.5 text-center font-semibold">No</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-left font-semibold">Kode Jurusan</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Program Keahlian</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Singkatan</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-center font-semibold">Jumlah Rombel</th>
                        <th scope="col" class="w-28 px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($majors as $m)
                        @php
                            $jumlahRombel = (int) ($m->classrooms_count ?? 0);
                        @endphp
                        <tr class="transition hover:bg-surface-muted/60">
                            <td class="px-3 py-2.5 text-center font-mono text-xs text-ink-muted">
                                {{ ($majors->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="px-4 py-2.5">
                                <code class="inline-flex items-center rounded-md border border-primary/20 bg-primary/10 px-2 py-0.5 font-mono text-xs font-bold text-primary">{{ $m->code }}</code>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $m->name }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if (!empty($m->short_name))
                                    <span class="inline-flex items-center rounded-md border border-line bg-surface-muted px-2 py-0.5 font-mono text-xs font-semibold text-ink-strong">{{ $m->short_name }}</span>
                                @else
                                    <span class="text-xs text-ink-muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge :variant="$jumlahRombel > 0 ? 'info' : 'secondary'">
                                    {{ number_format($jumlahRombel) }} rombel
                                </x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-surface text-[0.82rem] text-ink-muted transition hover:border-primary/40 hover:bg-primary/10 hover:text-primary active:scale-95"
                                            title="Edit {{ $m->name }}"
                                            aria-label="Edit {{ $m->name }}"
                                            @click="openEdit({
                                                id: '{{ $m->id }}',
                                                code: @js($m->code),
                                                name: @js($m->name),
                                                short_name: @js($m->short_name ?? '')
                                            })">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.jurusan.destroy', $m->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus jurusan &quot;{{ addslashes($m->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[0.82rem] text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white active:scale-95 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-600 dark:hover:text-white"
                                                title="Hapus {{ $m->name }}"
                                                aria-label="Hapus {{ $m->name }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <x-admin::empty-state icon="ri-flow-chart" :message="!empty($search) ? 'Tidak ada jurusan yang cocok dengan pencarian.' : 'Belum ada data jurusan.'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($majors->hasPages() || $majors->total() > 0)
            <div class="flex flex-col items-center justify-between gap-2 border-t border-line bg-surface-muted/40 px-4 py-2.5 text-xs text-ink-muted sm:flex-row">
                <span>
                    Menampilkan <strong class="font-mono text-ink-strong">{{ $majors->firstItem() ?? 0 }}&ndash;{{ $majors->lastItem() ?? 0 }}</strong>
                    dari <strong class="font-mono text-ink-strong">{{ number_format($majors->total()) }}</strong> jurusan
                </span>
                @if ($majors->hasPages())
                    <div>{{ $majors->links() }}</div>
                @endif
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Jurusan ──────────────────────────────────────── --}}
    <x-admin::modal id="modalJurusan" title="Tambah Jurusan Baru" headerIcon="ri-flow-chart" size="modal-lg">
        <form id="formEditJurusan" method="POST" action="{{ route('cbt.admin.master.jurusan.store') }}">
            @csrf
            <input type="hidden" name="_method" id="jurusan_method" value="POST">
            <input type="hidden" id="edit_jurusan_id" name="id">

            <div class="grid grid-cols-1 gap-4 p-1 md:grid-cols-2">
                <div>
                    <label for="edit_jurusan_code" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Kode Jurusan <span class="text-rose-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_jurusan_code" name="code"
                        class="font-mono uppercase" placeholder="mis. RPL" required />
                </div>
                <div>
                    <label for="edit_jurusan_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Program Keahlian <span class="text-rose-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_jurusan_name" name="name"
                        placeholder="mis. Rekayasa Perangkat Lunak" required />
                </div>
                <div class="md:col-span-2">
                    <label for="edit_jurusan_short_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Singkatan <span class="font-normal text-ink-muted">(opsional)</span>
                    </label>
                    <x-admin::form-input id="edit_jurusan_short_name" name="short_name"
                        class="font-mono uppercase" placeholder="mis. RPL" maxlength="50" />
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
        importOpen: false,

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
