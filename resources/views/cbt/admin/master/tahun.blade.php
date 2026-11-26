@extends('layouts.cbt_admin')
@section('title', 'Tahun Pelajaran & Semester')
@section('page-title', 'Tahun Pelajaran & Semester')
@section('page-icon', 'bi-calendar-check')
@section('page-subtitle', 'Kelola tahun ajaran aktif dan periode semester')

@section('page-actions')
    <x-admin::button variant="primary" size="sm" icon="bi bi-calendar-plus"
                     @click="window.dispatchEvent(new CustomEvent('tahun-create'))">
        Tambah Tahun Pelajaran
    </x-admin::button>
@endsection

@section('content')
<div class="fade-in-up" x-data="tahunPage()" @tahun-create.window="openCreate()">

    <x-admin::card title="Daftar Tahun Pelajaran" icon="bi-calendar-check" padding="p-0" class="mb-5">
        <x-slot:actions>
            @if ($activeYear)
                <x-admin::badge variant="success" size="sm" icon="bi-check-circle-fill">
                    Aktif: {{ $activeYear->year }}{{ $activeSemester ? ' · Sem ' . ucfirst($activeSemester->semester) : '' }}
                </x-admin::badge>
            @endif
            <x-admin::badge variant="secondary" size="sm">{{ $academicYears->count() }} tahun</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">
                        <th scope="col" class="w-[18%] px-4 py-3 text-left">Tahun Pelajaran</th>
                        <th scope="col" class="w-[24%] px-4 py-3 text-left">Nama</th>
                        <th scope="col" class="w-[28%] px-4 py-3 text-left">Semester (Klik untuk Aktifkan)</th>
                        <th scope="col" class="w-[16%] px-4 py-3 text-center">Status Tahun</th>
                        <th scope="col" class="w-[14%] px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($academicYears as $y)
                        <tr class="transition-colors hover:bg-surface-muted/70 {{ $y->is_active ? 'bg-emerald-500/[0.03]' : '' }}">
                            <td class="px-4 py-3 align-middle font-mono text-sm font-bold text-ink-strong">
                                {{ $y->year }}
                            </td>
                            <td class="px-4 py-3 align-middle text-ink">
                                {{ $y->name ?: '—' }}
                            </td>
                            <td class="px-4 py-3 align-middle">
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    @forelse ($y->semesters as $sem)
                                        @if ($sem->is_active)
                                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/15 px-2.5 py-1 text-[0.72rem] font-bold text-emerald-700 dark:text-emerald-300"
                                                  title="Semester sedang aktif">
                                                <i class="bi bi-check-circle-fill text-[0.7rem]" aria-hidden="true"></i>
                                                <span>Sem {{ ucfirst($sem->semester) }}</span>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('cbt.admin.master.tahun.set_semester_active', $sem->id) }}" class="inline-flex">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-line bg-surface px-2.5 py-1 text-[0.72rem] font-semibold text-ink-muted shadow-xs transition hover:border-emerald-500/50 hover:bg-emerald-500/10 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary dark:hover:text-emerald-300"
                                                        title="Aktifkan Semester {{ ucfirst($sem->semester) }} ({{ $y->year }})">
                                                    <i class="bi bi-circle text-[0.6rem] opacity-60" aria-hidden="true"></i>
                                                    <span>Sem {{ ucfirst($sem->semester) }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    @empty
                                        <span class="text-xs text-ink-muted">Belum ada semester</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                @if ($y->is_active)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/40 bg-emerald-500/15 px-3 py-1 text-[0.72rem] font-bold text-emerald-700 dark:text-emerald-300">
                                        <i class="bi bi-toggle-on text-sm" aria-hidden="true"></i>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <form method="POST" action="{{ route('cbt.admin.master.tahun.set_active', $y->id) }}" class="inline-flex">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-line bg-surface px-3 py-1 text-[0.72rem] font-semibold text-ink-muted shadow-xs transition hover:border-primary/50 hover:bg-primary/10 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                title="Aktifkan tahun pelajaran {{ $y->year }}">
                                            <i class="bi bi-toggle-off text-sm" aria-hidden="true"></i>
                                            <span>Aktifkan</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                <div class="btn-action-group justify-center">
                                    <button type="button"
                                            @click="openEdit(@js([
                                                'id' => $y->id,
                                                'year' => $y->year,
                                                'name' => $y->name ?? '',
                                                'is_active' => (bool) $y->is_active,
                                            ]))"
                                            class="btn-action btn-action-edit"
                                            title="Edit tahun pelajaran" aria-label="Edit tahun pelajaran {{ $y->year }}">
                                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.master.tahun.destroy', $y->id) }}"
                                          class="inline-flex" data-confirm="Hapus tahun pelajaran {{ $y->year }}?">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="btn-action btn-action-delete"
                                                title="Hapus tahun pelajaran" aria-label="Hapus tahun pelajaran {{ $y->year }}">
                                            <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-admin::empty-state icon="bi-calendar-check"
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

    {{-- Modal Tambah / Edit Tahun Pelajaran --}}
    <x-admin::modal id="modalTahun" title="Form Tahun Pelajaran" header-icon="bi-calendar-check" size="modal-lg">
        <x-slot:body>
            <form id="formEditTahun" method="POST" :action="formAction">
                @csrf
                <input type="hidden" name="_method" :value="formMethod">
                <input type="hidden" name="id" :value="form.id">

                <div class="mb-3 flex items-center gap-2 border-b border-line pb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400"
                          x-text="isEdit ? 'Edit Tahun Pelajaran' : 'Tambah Tahun Pelajaran Baru'"></span>
                </div>

                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <div>
                        <label for="edit_tahun_year" class="mb-1 block text-xs font-bold uppercase tracking-wider text-ink">
                            Tahun Pelajaran <span class="text-danger-500">*</span>
                        </label>
                        <input type="text" name="year" id="edit_tahun_year" x-model="form.year"
                               class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 font-mono text-xs font-medium text-ink-strong placeholder:text-ink-muted/70 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                               placeholder="Contoh: 2025/2026" required>
                    </div>
                    <div>
                        <label for="edit_tahun_name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-ink">
                            Nama <span class="font-normal normal-case text-ink-muted">(opsional)</span>
                        </label>
                        <input type="text" name="name" id="edit_tahun_name" x-model="form.name"
                               class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink-strong placeholder:text-ink-muted/70 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                               placeholder="Contoh: Tahun Pelajaran 2025/2026">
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
        </x-slot:body>

        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
            <x-admin::button variant="primary" size="sm" icon="bi bi-save" type="submit" form="formEditTahun">Simpan</x-admin::button>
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
            isEdit: false,
            formAction: storeUrl,
            formMethod: 'POST',
            form: {
                id: '',
                year: '',
                name: '',
                is_active: false,
            },

            openCreate() {
                this.isEdit = false;
                this.formAction = storeUrl;
                this.formMethod = 'POST';
                this.form = { id: '', year: '', name: '', is_active: false };
                Alpine.store('modals').show('#modalTahun');
            },

            openEdit(item) {
                this.isEdit = true;
                this.formAction = updateTpl.replace('__ID__', item.id);
                this.formMethod = 'PUT';
                this.form = {
                    id: item.id,
                    year: item.year || '',
                    name: item.name || '',
                    is_active: !!item.is_active,
                };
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
