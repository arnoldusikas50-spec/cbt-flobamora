@extends('layouts.cbt_admin')
@section('title', 'Tahun Pelajaran & Semester')
@section('page-title', 'Tahun Pelajaran & Semester')
@section('page-icon', 'ri-calendar-check-line')
@section('page-subtitle', 'Kelola tahun ajaran aktif dan periode semester')

@section('page-actions')
    <x-admin::button variant="primary" size="sm" icon="ri ri-calendar-todo-line"
                     @click="window.dispatchEvent(new CustomEvent('tahun-create'))">
        Tambah Tahun Pelajaran
    </x-admin::button>
@endsection

@section('content')
<div x-data="tahunPage()" @tahun-create.window="openCreate()">

    <x-admin::card title="Impor Tahun Pelajaran" icon="ri ri-file-excel-2-line" class="mb-5">
        <form method="POST" action="{{ route('cbt.admin.master.tahun.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-56 flex-1">
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Berkas (.xlsx / .xls / .csv)</label>
                <input type="file" name="file_tahun" accept=".csv,.xls,.xlsx" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700">
            </div>
            <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
            <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                href="{{ route('cbt.admin.master.tahun.template') }}">Template Excel</x-admin::button>
        </form>
        <p class="mt-2 text-xs text-slate-400">Kolom: Tahun Pelajaran (contoh 2025/2026), Nama Tahun. Tahun baru otomatis dibuatkan semester Ganjil &amp; Genap.</p>
    </x-admin::card>

    {{-- ── Daftar Tahun Pelajaran ────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Tahun Pelajaran" icon="ri ri-calendar-check-line" class="mb-5" padding="p-0">
        <x-slot:actions>
            @if ($activeYear)
                <x-admin::badge variant="success" icon="ri-checkbox-circle-fill">
                    Aktif: {{ $activeYear->year }}{{ $activeSemester ? ' · Sem ' . ucfirst($activeSemester->semester) : '' }}
                </x-admin::badge>
            @endif
            <x-admin::badge variant="secondary">{{ $academicYears->count() }} tahun</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Tahun Pelajaran</th>
                        <th scope="col" class="w-[24%] px-4 py-2.5 text-left font-semibold">Nama</th>
                        <th scope="col" class="w-[28%] px-4 py-2.5 text-left font-semibold">Semester</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-center font-semibold">Status Tahun</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($academicYears as $y)
                        <tr class="transition hover:bg-surface-muted {{ $y->is_active ? 'bg-emerald-500/[0.03]' : '' }}">
                            <td class="px-4 py-2.5">
                                <code class="font-mono text-[0.85rem] font-bold text-primary">{{ $y->year }}</code>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">
                                {{ $y->name ?: '—' }}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    @forelse ($y->semesters as $sem)
                                        @if ($sem->is_active)
                                            <x-admin::badge variant="success" icon="ri-checkbox-circle-fill" title="Semester sedang aktif">
                                                Sem {{ ucfirst($sem->semester) }}
                                            </x-admin::badge>
                                        @else
                                            <form method="POST" action="{{ route('cbt.admin.master.tahun.set_semester_active', $sem->id) }}" class="inline-flex">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted shadow-xs transition hover:border-emerald-500/50 hover:bg-emerald-500/10 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary dark:hover:text-emerald-400"
                                                        title="Aktifkan Semester {{ ucfirst($sem->semester) }} ({{ $y->year }})">
                                                    <i class="ri ri-circle-line text-[0.55rem] opacity-60" aria-hidden="true"></i>
                                                    <span>Sem {{ ucfirst($sem->semester) }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    @empty
                                        <span class="text-xs text-ink-muted">Belum ada semester</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($y->is_active)
                                    <x-admin::badge variant="success" icon="ri-toggle-fill">Aktif</x-admin::badge>
                                @else
                                    <form method="POST" action="{{ route('cbt.admin.master.tahun.set_active', $y->id) }}" class="inline-flex">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-line bg-surface px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted shadow-xs transition hover:border-primary/50 hover:bg-primary/10 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                title="Aktifkan tahun pelajaran {{ $y->year }}">
                                            <i class="ri ri-toggle-line text-xs" aria-hidden="true"></i>
                                            <span>Aktifkan</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="btn-action btn-action-edit"
                                            title="Edit"
                                            aria-label="Edit tahun pelajaran {{ $y->year }}"
                                            @click="openEdit(@js([
                                                'id' => $y->id,
                                                'year' => $y->year,
                                                'name' => $y->name ?? '',
                                                'is_active' => (bool) $y->is_active,
                                            ]))">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.tahun.destroy', $y->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus tahun pelajaran &quot;{{ addslashes($y->year) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="btn-action btn-action-delete"
                                                title="Hapus"
                                                aria-label="Hapus tahun pelajaran {{ $y->year }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-calendar-check-line"
                                                      title="Belum Ada Tahun Pelajaran"
                                                      text="Tambahkan tahun pelajaran baru untuk mulai mengatur periode semester."
                                                      size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Tahun Pelajaran ──────────────────────────────── --}}
    <x-admin::modal id="modalTahun" title="Tambah Tahun Pelajaran" headerIcon="ri-calendar-check-line" size="modal-lg">
        <form id="formEditTahun" method="POST" :action="formAction">
            @csrf
            <input type="hidden" name="_method" :value="formMethod">
            <input type="hidden" name="id" :value="form.id">

            <div class="grid grid-cols-1 gap-3 p-2 md:grid-cols-2">
                <div>
                    <label for="edit_tahun_year" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Tahun Pelajaran <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_tahun_year" name="year" x-model="form.year"
                        class="font-mono" placeholder="mis. 2025/2026" required />
                </div>
                <div>
                    <label for="edit_tahun_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama <span class="font-normal text-ink-muted">(opsional)</span>
                    </label>
                    <x-admin::form-input id="edit_tahun_name" name="name" x-model="form.name"
                        placeholder="mis. Tahun Pelajaran 2025/2026" />
                </div>
                <div class="md:col-span-2">
                    <label for="edit_tahun_is_active" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2 text-xs font-medium text-ink transition hover:border-primary-500/40">
                        <input class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary-600"
                               type="checkbox" name="is_active" id="edit_tahun_is_active" value="1" x-model="form.is_active">
                        <span>Tetapkan sebagai Tahun Pelajaran Aktif</span>
                    </label>
                </div>
            </div>
        </form>

        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" @click="$store.modals.hide()">Batal</x-admin::button>
            <x-admin::button type="submit" form="formEditTahun" variant="primary" icon="ri ri-save-line">Simpan</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
    function daftarkanTahunPage() {
        const storeUrl = @js(route('cbt.admin.master.tahun.store'));
        const updateTpl = @js(route('cbt.admin.master.tahun.update', ['tahun' => '__ID__']));

        Alpine.data('tahunPage', () => ({
            formAction: storeUrl,
            formMethod: 'POST',
            form: {
                id: '',
                year: '',
                name: '',
                is_active: false,
            },

            openCreate() {
                this.formAction = storeUrl;
                this.formMethod = 'POST';
                this.form = { id: '', year: '', name: '', is_active: false };
                const titleEl = document.getElementById('modalTahun-title');
                if (titleEl) titleEl.textContent = 'Tambah Tahun Pelajaran';
                Alpine.store('modals').show('#modalTahun');
            },

            openEdit(item) {
                this.formAction = updateTpl.replace('__ID__', item.id);
                this.formMethod = 'PUT';
                this.form = {
                    id: item.id,
                    year: item.year || '',
                    name: item.name || '',
                    is_active: !!item.is_active,
                };
                const titleEl = document.getElementById('modalTahun-title');
                if (titleEl) titleEl.textContent = 'Edit Tahun Pelajaran';
                Alpine.store('modals').show('#modalTahun');
            },
        }));
    }

    if (window.Alpine) {
        daftarkanTahunPage();
    } else {
        document.addEventListener('alpine:init', daftarkanTahunPage);
    }
</script>
@endpush
