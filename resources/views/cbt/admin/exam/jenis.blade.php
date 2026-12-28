@extends('layouts.cbt_admin')
@section('title', 'Jenis Ujian')
@section('page-title', 'Manajemen Jenis Ujian')
@section('page-icon', 'ri-flow-chart')
@section('page-subtitle', 'Kelola tipe asesmen: STS, SAS, USBK, Tryout, dll.')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="ri ri-add-circle-fill"
    @click="window.dispatchEvent(new CustomEvent('jenis-open-create'))">
    Tambah Jenis
</x-admin::button>
@endsection

@section('content')
<div x-data="{
    modalOpen: false,
    editMode: false,
    currentId: null,
    form: { code: '', name: '', is_active: true },
    openCreate() {
        this.editMode = false;
        this.currentId = null;
        this.form = { code: '', name: '', is_active: true };
        this.modalOpen = true;
    },
    openEdit(id, data) {
        this.editMode = true;
        this.currentId = id;
        this.form = data;
        this.modalOpen = true;
    }
}" @jenis-open-create.window="openCreate()">

    {{-- ── Daftar Jenis Ujian ───────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Jenis Ujian" icon="ri ri-flow-chart" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $types->count() }} jenis</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-left">Kode Jenis</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Nama Jenis Asesmen</th>
                        <th scope="col" class="w-[18%] px-3 py-2.5 text-center">Siklus / Tahun</th>
                        <th scope="col" class="w-[12%] px-3 py-2.5 text-center">Status</th>
                        <th scope="col" class="w-[13%] px-3 py-2.5 text-center">Jadwal</th>
                        <th scope="col" class="w-[13%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($types as $t)
                        @php
                            $terkunci = $t->isLocked();
                            $frekuensi = $t->frekuensiTahunan();
                        @endphp
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-bold text-primary">{{ $t->code }}</span>
                                    @if ($terkunci)
                                        <i class="ri ri-lock-fill text-[0.75rem] text-amber-500" title="Standar sistem (terkunci)" aria-hidden="true"></i>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="font-bold text-ink-strong">{{ $t->name }}</span>
                                @if ($terkunci)
                                    <span class="ml-1.5 inline-flex items-center rounded-md bg-amber-50 px-1.5 py-0.5 text-[0.65rem] font-semibold text-amber-700 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800">
                                        Standar
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center text-ink-muted">
                                {{ $frekuensi ?? 'Fleksibel' }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if ($t->is_active)
                                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill"></i> Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="secondary">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <x-admin::badge variant="info">{{ $t->schedules_count }} jadwal</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($terkunci)
                                    <span class="inline-flex items-center gap-1 rounded-lg border border-line bg-surface-muted px-2.5 py-1 text-[0.7rem] font-semibold text-ink-muted" title="Jenis ujian standar sistem tidak dapat diubah atau dihapus">
                                        <i class="ri ri-lock-line" aria-hidden="true"></i> Terkunci
                                    </span>
                                @else
                                    <div class="inline-flex flex-wrap items-center gap-1.5 justify-center">
                                        <button type="button"
                                                @click="openEdit({{ $t->id }}, { code: @js($t->code), name: @js($t->name), is_active: {{ $t->is_active ? 'true' : 'false' }} })"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Edit" aria-label="Edit jenis ujian">
                                            <i class="ri ri-edit-line" aria-hidden="true"></i>
                                        </button>
                                        <form method="POST" action="{{ route('cbt.admin.exam.jenis.destroy', $t->id) }}"
                                              class="inline-flex" data-confirm="Hapus jenis ujian &quot;{{ addslashes($t->name) }}&quot;?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus" aria-label="Hapus jenis ujian">
                                                <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-flow-chart" message="Belum ada jenis ujian terdaftar." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Jenis ────────────────────────────────────────── --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="judulFormJenis"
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
                <h3 class="text-sm font-bold text-ink-strong flex items-center gap-2" id="judulFormJenis">
                    <i class="ri ri-flow-chart text-primary" aria-hidden="true"></i>
                    <span x-text="editMode ? 'Edit Jenis Ujian' : 'Tambah Jenis Ujian'"></span>
                </h3>
                <button type="button" @click="modalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="editMode ? '/cbt/admin/exam/jenis/' + currentId : '{{ route('cbt.admin.exam.jenis.store') }}'" method="POST">
                @csrf
                <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12 md:col-span-6">
                        <label for="code" class="mb-1 block text-xs font-semibold text-ink-muted">Kode Jenis <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="code" name="code" x-model="form.code" required class="font-mono" placeholder="STS, SAS, USBK" />
                    </div>
                    <div class="col-span-12">
                        <label for="name" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Lengkap <span class="text-red-500">*</span></label>
                        <x-admin::form-input id="name" name="name" x-model="form.name" required placeholder="Sumatif Tengah Semester" />
                    </div>
                    <div class="col-span-12">
                        <label for="jenis_active" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active" id="jenis_active"
                                   class="h-4 w-4 cursor-pointer rounded border-line accent-primary">
                            Aktifkan untuk penjadwalan
                        </label>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="ri ri-save-line">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
