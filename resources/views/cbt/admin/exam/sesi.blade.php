@extends('layouts.cbt_admin')
@section('title', 'Sesi Ujian')
@section('page-title', 'Manajemen Sesi Ujian')
@section('page-icon', 'ri-time-line')
@section('page-subtitle', 'Atur shift pelaksanaan ujian harian beserta jam mulai dan selesai')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="ri ri-time-fill"
    @click="window.dispatchEvent(new CustomEvent('sesi-open-create'))">
    Tambah Sesi
</x-admin::button>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs font-medium text-ink-strong placeholder:text-ink-muted/70 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
@endphp
<div x-data="{
    modalOpen: false,
    editMode: false,
    currentId: null,
    updateUrlTemplate: @js(route('cbt.admin.exam.sesi.update', '__ID__')),
    storeUrl: @js(route('cbt.admin.exam.sesi.store')),
    form: { code: '', name: '', start_time: '07:30', end_time: '09:30' },
    get durasiMenit() {
        if (!this.form.start_time || !this.form.end_time) return null;
        const [sh, sm] = this.form.start_time.split(':').map(Number);
        const [eh, em] = this.form.end_time.split(':').map(Number);
        if (Number.isNaN(sh) || Number.isNaN(eh)) return null;
        return (eh * 60 + em) - (sh * 60 + sm);
    },
    get waktuValid() {
        return this.durasiMenit !== null && this.durasiMenit > 0;
    },
    openCreate() {
        this.editMode = false;
        this.currentId = null;
        this.form = { code: '', name: '', start_time: '07:30', end_time: '09:30' };
        this.modalOpen = true;
    },
    openEdit(id, data) {
        this.editMode = true;
        this.currentId = id;
        this.form = {
            code: data.code || '',
            name: data.name || '',
            start_time: data.start_time || '07:30',
            end_time: data.end_time || '09:30',
        };
        this.modalOpen = true;
    }
}" @sesi-open-create.window="openCreate()">

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
            <div class="font-bold mb-1 flex items-center gap-1.5">
                <i class="ri ri-error-warning-fill"></i> Gagal menyimpan sesi ujian:
            </div>
            <ul class="list-disc pl-5 space-y-0.5 mb-0">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ── Daftar Sesi Ujian ────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Sesi Ujian" icon="ri ri-time-line" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $sessions->count() }} sesi</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-left">Kode Sesi</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Nama Sesi</th>
                        <th scope="col" class="w-[24%] px-3 py-2.5 text-center">Waktu Pelaksanaan</th>
                        <th scope="col" class="w-[16%] px-3 py-2.5 text-center">Siswa Dialokasikan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($sessions as $s)
                        @php
                            $startStr = substr($s->start_time, 0, 5);
                            $endStr = substr($s->end_time, 0, 5);
                            $menit = null;
                            if (strlen($startStr) === 5 && strlen($endStr) === 5) {
                                [$sh, $sm] = array_map('intval', explode(':', $startStr));
                                [$eh, $em] = array_map('intval', explode(':', $endStr));
                                $menit = ($eh * 60 + $em) - ($sh * 60 + $sm);
                            }
                        @endphp
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-mono font-bold text-primary">{{ $s->code }}</td>
                            <td class="px-3 py-2.5 font-bold text-ink-strong">{{ $s->name }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <x-admin::badge variant="warning" class="font-mono">
                                        {{ $startStr }} – {{ $endStr }} {{ zona_waktu_id() }}
                                    </x-admin::badge>
                                    @if ($menit && $menit > 0)
                                        <span class="text-[11px] font-medium text-ink-muted">({{ $menit }} mnt)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <x-admin::badge variant="secondary">{{ $s->student_allocations_count }} siswa</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="inline-flex flex-wrap items-center gap-1.5 justify-center">
                                    <button type="button"
                                            @click="openEdit({{ $s->id }}, { code: @js($s->code), name: @js($s->name), start_time: '{{ $startStr }}', end_time: '{{ $endStr }}' })"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Edit" aria-label="Edit sesi ujian">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.exam.sesi.destroy', $s->id) }}"
                                          class="inline-flex" data-confirm="Hapus sesi ujian &quot;{{ addslashes($s->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus" aria-label="Hapus sesi ujian">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-time-line" message="Belum ada sesi ujian terdaftar." />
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
                    <i class="ri ri-time-line text-primary" aria-hidden="true"></i>
                    <span x-text="editMode ? 'Edit Sesi Ujian' : 'Tambah Sesi Ujian'"></span>
                </h3>
                <button type="button" @click="modalOpen = false"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted hover:bg-surface hover:text-ink-strong transition focus:outline-none"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="editMode ? updateUrlTemplate.replace('__ID__', currentId) : storeUrl" method="POST">
                @csrf
                <template x-if="editMode"><input type="hidden" name="_method" value="PUT"></template>
                <div class="grid grid-cols-12 gap-3.5 p-5">
                    <div class="col-span-12 sm:col-span-5">
                        <label for="sesi_code" class="{{ $lbl }}">Kode Sesi <span class="text-red-500">*</span></label>
                        <input type="text" id="sesi_code" name="code" x-model="form.code" required
                               class="{{ $inp }} font-mono uppercase" placeholder="SESI-1">
                    </div>
                    <div class="col-span-12 sm:col-span-7">
                        <label for="sesi_name" class="{{ $lbl }}">Nama Sesi <span class="text-red-500">*</span></label>
                        <input type="text" id="sesi_name" name="name" x-model="form.name" required
                               class="{{ $inp }}" placeholder="Sesi 1 (Pagi)">
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="sesi_start_time" class="{{ $lbl }}">Jam Mulai <span class="text-red-500">*</span></label>
                        <input type="time" id="sesi_start_time" name="start_time"
                               :value="form.start_time"
                               @change="form.start_time = $event.target.value"
                               @input="form.start_time = $event.target.value"
                               required
                               class="{{ $inp }} font-mono">
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="sesi_end_time" class="{{ $lbl }}">Jam Selesai <span class="text-red-500">*</span></label>
                        <input type="time" id="sesi_end_time" name="end_time"
                               :value="form.end_time"
                               @change="form.end_time = $event.target.value"
                               @input="form.end_time = $event.target.value"
                               required
                               class="{{ $inp }} font-mono">
                    </div>
                    <div class="col-span-12" x-show="durasiMenit !== null">
                        <div class="rounded-lg border px-3 py-2 text-xs flex items-center justify-between"
                             :class="waktuValid ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-700'">
                            <span class="flex items-center gap-1.5 font-medium">
                                <i class="ri" :class="waktuValid ? 'ri-timer-flash-line' : 'ri-error-warning-fill'"></i>
                                <span x-text="waktuValid ? 'Durasi sesi: ' + durasiMenit + ' menit' : 'Jam selesai harus lebih lambat dari jam mulai.'"></span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="ri ri-save-line" x-bind:disabled="!waktuValid">Simpan</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
