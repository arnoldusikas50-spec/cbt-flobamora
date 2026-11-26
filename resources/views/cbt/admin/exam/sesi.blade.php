@extends('layouts.cbt_admin')
@section('title', 'Sesi Ujian')
@section('page-title', 'Manajemen Sesi Ujian')
@section('page-icon', 'bi-clock')
@section('page-subtitle', 'Atur shift pelaksanaan ujian harian beserta jam mulai dan selesai')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="bi bi-clock-fill"
    @click="window.dispatchEvent(new CustomEvent('sesi-open-create'))">
    Tambah Sesi
</x-admin::button>
@endsection

@section('content')
<div x-data="{
    modalOpen: false,
    editMode: false,
    currentId: null,
    form: { code: '', name: '', start_time: '07:30', end_time: '09:30' },
    openCreate() {
        this.editMode = false;
        this.currentId = null;
        this.form = { code: '', name: '', start_time: '07:30', end_time: '09:30' };
        this.modalOpen = true;
    },
    openEdit(id, data) {
        this.editMode = true;
        this.currentId = id;
        this.form = data;
        this.modalOpen = true;
    }
}" @sesi-open-create.window="openCreate()">

    {{-- ── Daftar Sesi Ujian ────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Sesi Ujian" icon="bi bi-clock" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $sessions->count() }} sesi</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-left">Kode Sesi</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Nama Sesi</th>
                        <th scope="col" class="w-[22%] px-3 py-2.5 text-center">Waktu Pelaksanaan</th>
                        <th scope="col" class="w-[18%] px-3 py-2.5 text-center">Siswa Dialokasikan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($sessions as $s)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-mono font-bold text-primary">{{ $s->code }}</td>
                            <td class="px-3 py-2.5 font-bold text-ink-strong">{{ $s->name }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <x-admin::badge variant="warning" class="font-mono">
                                    {{ substr($s->start_time, 0, 5) }} – {{ substr($s->end_time, 0, 5) }} WIB
                                </x-admin::badge>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <x-admin::badge variant="secondary">{{ $s->student_allocations_count }} siswa</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="btn-action-group justify-center">
                                    <button type="button"
                                            @click="openEdit({{ $s->id }}, { code: @js($s->code), name: @js($s->name), start_time: '{{ substr($s->start_time, 0, 5) }}', end_time: '{{ substr($s->end_time, 0, 5) }}' })"
                                            class="btn-action btn-action-edit" title="Edit" aria-label="Edit sesi ujian">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.exam.sesi.destroy', $s->id) }}"
                                          class="inline-flex" data-confirm="Hapus sesi ujian &quot;{{ addslashes($s->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-action btn-action-delete" title="Hapus" aria-label="Hapus sesi ujian">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-clock" message="Belum ada sesi ujian terdaftar." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Sesi ─────────────────────────────────────────── --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="judulFormSesi"
         @keydown.escape.window="modalOpen = false" @click.self="modalOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="modalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between border-b border-line bg-surface-muted px-5 py-3">
                <h3 class="text-sm font-bold text-ink-strong flex items-center gap-2" id="judulFormSesi">
                    <i class="bi bi-clock text-primary" aria-hidden="true"></i>
                    <span x-text="editMode ? 'Edit Sesi Ujian' : 'Tambah Sesi Ujian'"></span>
                </h3>
                <button type="button" @click="modalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="editMode ? '/cbt/admin/exam/sesi/' + currentId : '{{ route('cbt.admin.exam.sesi.store') }}'" method="POST">
                @csrf
                <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12 md:col-span-5">
                        <label for="code" class="mb-1 block text-xs font-semibold text-ink-muted">Kode Sesi <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="code" name="code" x-model="form.code" required class="font-mono" placeholder="SESI-1" />
                    </div>
                    <div class="col-span-12">
                        <label for="name" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Sesi <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="name" name="name" x-model="form.name" required placeholder="Sesi 1 (Pagi)" />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="start_time" class="mb-1 block text-xs font-semibold text-ink-muted">Jam Mulai <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="start_time" type="time" name="start_time" x-model="form.start_time" required />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="end_time" class="mb-1 block text-xs font-semibold text-ink-muted">Jam Selesai <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="end_time" type="time" name="end_time" x-model="form.end_time" required />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="bi bi-save">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
