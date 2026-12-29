@extends('layouts.cbt_admin')
@section('title', 'Tahun Pelajaran & Semester')
@section('page-title', 'Tahun Pelajaran & Semester')
@section('page-icon', 'ri-calendar-check-line')
@section('page-subtitle', 'Kelola tahun ajaran aktif dan periode semester')

@section('page-actions')
    <x-admin::button variant="primary" size="sm" icon="ri ri-add-line"
                     @click="window.dispatchEvent(new CustomEvent('tahun-create'))">
        Tambah Tahun Pelajaran
    </x-admin::button>
@endsection

@section('content')
<div class="space-y-4" x-data="tahunPage()" @tahun-create.window="openCreate()">

    {{-- ── Ringkasan Periode Aktif ──────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-xl border {{ $activeYear ? 'border-emerald-500/30 bg-emerald-500/5' : 'border-amber-500/30 bg-amber-500/5' }} px-4 py-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg {{ $activeYear ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400' }}">
                <i class="ri {{ $activeYear ? 'ri-calendar-check-fill' : 'ri-error-warning-line' }} text-lg" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Tahun Pelajaran Aktif</div>
                <div class="truncate font-mono text-sm font-extrabold text-ink-strong">{{ $activeYear?->year ?? 'Belum ditentukan' }}</div>
            </div>
        </div>

        <div class="flex items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary">
                <i class="ri ri-time-line text-lg" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Semester Aktif</div>
                <div class="truncate text-sm font-extrabold text-ink-strong">
                    {{ $activeSemester ? 'Semester '.ucfirst($activeSemester->semester) : 'Belum ditentukan' }}
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-400">
                <i class="ri ri-database-2-line text-lg" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Total Terdaftar</div>
                <div class="truncate font-mono text-sm font-extrabold text-ink-strong">{{ number_format($academicYears->count()) }} tahun ajaran</div>
            </div>
        </div>
    </div>

    {{-- ── Daftar Tahun Pelajaran ───────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/60 px-4 py-3">
            <div class="flex items-center gap-2">
                <i class="ri ri-calendar-check-line text-primary" aria-hidden="true"></i>
                <h6 class="m-0 text-sm font-bold text-ink-strong">Daftar Tahun Pelajaran</h6>
                <x-admin::badge variant="secondary">{{ number_format($academicYears->count()) }} tahun</x-admin::badge>
            </div>
            @if ($activeYear)
                <x-admin::badge variant="success" icon="ri-checkbox-circle-fill">
                    Aktif: {{ $activeYear->year }}{{ $activeSemester ? ' · Sem ' . ucfirst($activeSemester->semester) : '' }}
                </x-admin::badge>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-3 py-2.5 text-center font-semibold">No</th>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Tahun Pelajaran</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama</th>
                        <th scope="col" class="w-[26%] px-4 py-2.5 text-left font-semibold">Semester</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-center font-semibold">Status Tahun</th>
                        <th scope="col" class="w-28 px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($academicYears as $y)
                        <tr class="transition hover:bg-surface-muted/60 {{ $y->is_active ? 'bg-emerald-500/[0.04]' : '' }}">
                            <td class="px-3 py-2.5 text-center font-mono text-xs text-ink-muted">
                                {{ $loop->iteration }}
                            </td>
                            <td class="px-4 py-2.5">
                                <code class="inline-flex items-center rounded-md border {{ $y->is_active ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400' : 'border-primary/20 bg-primary/10 text-primary' }} px-2 py-0.5 font-mono text-xs font-bold">{{ $y->year }}</code>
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
                                                        class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-line-strong bg-surface px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted shadow-xs transition hover:border-emerald-500/50 hover:bg-emerald-500/10 hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary dark:hover:text-emerald-400"
                                                        title="Aktifkan Semester {{ ucfirst($sem->semester) }} ({{ $y->year }})">
                                                    <i class="ri ri-circle-line text-[0.55rem] opacity-60" aria-hidden="true"></i>
                                                    <span>Sem {{ ucfirst($sem->semester) }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    @empty
                                        <span class="text-xs italic text-ink-muted">Belum ada semester</span>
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
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-line-strong bg-surface px-2.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted shadow-xs transition hover:border-primary/50 hover:bg-primary/10 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                                title="Aktifkan tahun pelajaran {{ $y->year }}">
                                            <i class="ri ri-toggle-line text-xs" aria-hidden="true"></i>
                                            <span>Aktifkan</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-surface text-[0.82rem] text-ink-muted transition hover:border-primary/40 hover:bg-primary/10 hover:text-primary active:scale-95"
                                            title="Edit {{ $y->year }}"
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
                                                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[0.82rem] text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white active:scale-95 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-600 dark:hover:text-white"
                                                title="Hapus {{ $y->year }}"
                                                aria-label="Hapus tahun pelajaran {{ $y->year }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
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

        <div class="flex flex-wrap items-center gap-1.5 border-t border-line bg-surface-muted/40 px-4 py-2.5 text-[11px] text-ink-muted">
            <i class="ri ri-information-line text-primary" aria-hidden="true"></i>
            <span>Klik tombol <strong class="text-ink-strong">Sem Ganjil / Genap</strong> atau <strong class="text-ink-strong">Aktifkan</strong> untuk mengganti periode aktif secara langsung.</span>
        </div>
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Tahun Pelajaran ──────────────────────────────── --}}
    <x-admin::modal id="modalTahun" title="Tambah Tahun Pelajaran" headerIcon="ri-calendar-check-line" size="modal-lg">
        <form id="formEditTahun" method="POST" :action="formAction">
            @csrf
            <input type="hidden" name="_method" :value="formMethod">
            <input type="hidden" name="id" :value="form.id">

            <div class="grid grid-cols-1 gap-4 p-1 md:grid-cols-2">
                <div>
                    <label for="edit_tahun_year" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Tahun Pelajaran <span class="text-rose-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_tahun_year" name="year" x-model="form.year"
                        class="font-mono" placeholder="mis. 2026/2027" required />
                </div>
                <div>
                    <label for="edit_tahun_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama <span class="font-normal text-ink-muted">(opsional)</span>
                    </label>
                    <x-admin::form-input id="edit_tahun_name" name="name" x-model="form.name"
                        placeholder="mis. Tahun Pelajaran 2026/2027" />
                </div>
                <div class="md:col-span-2 space-y-2.5">
                    <label for="edit_tahun_is_active" class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2 text-xs font-medium text-ink transition hover:border-primary/40">
                        <input class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                               type="checkbox" name="is_active" id="edit_tahun_is_active" value="1" x-model="form.is_active">
                        <span>Tetapkan sebagai Tahun Pelajaran Aktif</span>
                    </label>
                    <p x-show="formMethod === 'POST'" class="m-0 flex items-center gap-1.5 text-[11px] text-ink-muted">
                        <i class="ri ri-information-line text-primary" aria-hidden="true"></i>
                        <span>Semester <strong class="text-ink-strong">Ganjil</strong> dan <strong class="text-ink-strong">Genap</strong> akan dibuat otomatis.</span>
                    </p>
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
