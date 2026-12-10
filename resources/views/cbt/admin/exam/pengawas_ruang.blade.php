@extends('layouts.cbt_admin')
@section('title', 'Pengawas Ruang')
@section('page-title', 'Pengawas Ruang')
@section('page-icon', 'ri-id-card-fill')
@section('page-subtitle', 'Plotting guru pengawas per mata pelajaran, ruang, dan sesi ujian')

@section('content')
<div x-data="{
    modalOpen: false,
    editMode: false,
    currentId: null,
    storeUrl: @js(route('cbt.admin.exam.pengawas_ruang.store')),
    updateUrlTemplate: @js(route('cbt.admin.exam.pengawas_ruang.update', '__ID__')),
    usedPairKeys: @js($usedPairs->map(fn ($p) => $p->exam_room_id.':'.$p->exam_session_id)->values()),
    form: {
        teacher_id: '',
        pair: '',
        exam_room_id: '',
        exam_session_id: '',
        fallbackPairLabel: '',
    },
    openCreate() {
        this.editMode = false;
        this.currentId = null;
        this.form = { teacher_id: '', pair: '', exam_room_id: '', exam_session_id: '', fallbackPairLabel: '' };
        this.modalOpen = true;
    },
    openEdit(id, data) {
        this.editMode = true;
        this.currentId = id;
        this.form = {
            teacher_id: String(data.teacher_id || ''),
            pair: data.pair || '',
            exam_room_id: String(data.room_id || ''),
            exam_session_id: String(data.session_id || ''),
            fallbackPairLabel: data.pair_label || '',
        };
        this.modalOpen = true;
    },
    onPairChange(val) {
        this.form.pair = val;
        const [r, s] = (val || '').split(':');
        this.form.exam_room_id = r || '';
        this.form.exam_session_id = s || '';
    }
}">

    {{-- ── Toolbar ──────────────────────────────────────────────────────────── --}}
    <div class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <form method="GET" action="{{ route('cbt.admin.exam.pengawas_ruang.index') }}" class="flex items-center gap-2">
            <label for="schedule_id" class="mb-0 block text-xs font-semibold whitespace-nowrap text-ink-muted">Pilih Jadwal:</label>
            <select id="schedule_id" name="schedule_id" @change="$el.form.submit()"
                    class="w-[300px] rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                @forelse ($schedules as $sch)
                    <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>
                        {{ $sch->title }} — {{ $sch->questionBank?->name ?? 'Bank Soal' }}
                        ({{ format_tanggal_id($sch->start_time, 'd M Y') }} {{ format_waktu_id($sch->start_time, false) }}–{{ format_waktu_id($sch->end_time, false) }}, {{ ucfirst($sch->status) }})
                    </option>
                @empty
                    <option value="" disabled selected>-- Belum ada jadwal --</option>
                @endforelse
            </select>
        </form>
        <x-admin::button type="button" variant="primary" size="sm" icon="ri ri-id-card-fill"
            @click="openCreate()" :disabled="! $selectedSchedule">
            Tugaskan Pengawas
        </x-admin::button>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-danger-500/30 bg-danger-500/10 p-3 text-xs text-ink" role="alert">
            <p class="mb-1 font-bold text-danger-500">Penugasan tidak disimpan:</p>
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ── Daftar Penugasan Pengawas ────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Penugasan Pengawas" icon="ri ri-id-card-fill" padding="p-0" class="mb-5">
        <x-slot:actions>
            @if ($selectedSchedule)
                <x-admin::badge variant="info">{{ $selectedSchedule->title }}</x-admin::badge>
                <x-admin::badge
                    variant="{{ $pairCoverage['total'] > 0 && $pairCoverage['covered'] >= $pairCoverage['total'] ? 'success' : 'warning' }}"
                    title="Jumlah pasangan ruang+sesi yang sudah punya minimal satu pengawas dari total pasangan yang dipakai siswa">
                    {{ $pairCoverage['covered'] }}/{{ $pairCoverage['total'] }} ruang-sesi terjaga
                </x-admin::badge>
            @endif
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[25%] px-4 py-2.5 text-left">Ruang Ujian</th>
                        <th scope="col" class="w-[18%] px-3 py-2.5 text-left">Sesi</th>
                        <th scope="col" class="w-[25%] px-3 py-2.5 text-left">Nama Guru Pengawas</th>
                        <th scope="col" class="w-[18%] px-3 py-2.5 text-left">NIP</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($allocations as $al)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 font-bold text-ink-strong">
                                {{ $al->examRoom->name }}
                                <x-admin::badge variant="secondary" class="ml-1">{{ $al->examRoom->code }}</x-admin::badge>
                            </td>
                            <td class="px-3 py-2.5">
                                <x-admin::badge variant="warning" title="{{ $al->examSession->start_time ? \Carbon\Carbon::parse($al->examSession->start_time)->format('H:i').'–'.\Carbon\Carbon::parse($al->examSession->end_time ?? $al->examSession->start_time)->format('H:i') : '' }}">
                                    {{ $al->examSession->name }}
                                </x-admin::badge>
                            </td>
                            <td class="px-3 py-2.5 font-bold text-primary">{{ $al->teacher->name }}</td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $al->teacher->nip ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="inline-flex flex-wrap items-center gap-1.5 justify-center">
                                    @php
                                        $sStartLabel = $al->examSession?->start_time ? \Carbon\Carbon::parse($al->examSession->start_time)->format('H:i') : null;
                                        $sEndLabel = $al->examSession?->end_time ? \Carbon\Carbon::parse($al->examSession->end_time)->format('H:i') : null;
                                        $pairLabel = ($al->examRoom?->name ?? 'Ruang #'.$al->exam_room_id).' — '.($al->examSession?->name ?? 'Sesi').($sStartLabel ? ' ('.$sStartLabel.($sEndLabel ? '–'.$sEndLabel : '').')' : '');
                                    @endphp
                                    <button type="button"
                                            @click="openEdit({{ $al->id }}, {
                                                teacher_id: {{ (int) $al->teacher_id }},
                                                pair: '{{ $al->exam_room_id }}:{{ $al->exam_session_id }}',
                                                room_id: {{ (int) $al->exam_room_id }},
                                                session_id: {{ (int) $al->exam_session_id }},
                                                pair_label: @js($pairLabel)
                                            })"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Edit" aria-label="Edit penugasan pengawas">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST" action="{{ route('cbt.admin.exam.pengawas_ruang.destroy', $al->id) }}"
                                          class="inline-flex" data-confirm="Hapus penugasan pengawas ini?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus" aria-label="Hapus penugasan pengawas">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state
                                    icon="{{ $selectedSchedule ? 'ri-id-card-line' : 'ri-calendar-close-line' }}"
                                    message="{{ $selectedSchedule ? 'Belum ada pengawas yang ditugaskan untuk jadwal ini.' : 'Belum ada jadwal ujian berstatus draft atau aktif.' }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin::card>

    {{-- ── Modal Assign Proctor ─────────────────────────────────────────────── --}}
    @if ($selectedSchedule)
    <div x-show="modalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="judulTugaskanPengawas"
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
                <h3 class="text-sm font-bold text-ink-strong flex items-center gap-2" id="judulTugaskanPengawas">
                    <i class="ri ri-id-card-fill text-primary" aria-hidden="true"></i>
                    <span x-text="editMode ? 'Edit Penugasan Pengawas' : 'Tugaskan Pengawas Ruang'"></span>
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
                <input type="hidden" name="exam_schedule_id" value="{{ $selectedSchedule->id }}">
                <input type="hidden" name="exam_room_id" id="exam_room_id" :value="form.exam_room_id">
                <input type="hidden" name="exam_session_id" id="exam_session_id" :value="form.exam_session_id">
                <div class="grid grid-cols-12 gap-4 p-5">
                    <div class="col-span-12 rounded-lg border border-line bg-surface-muted px-3 py-2 text-[11px] text-ink-muted">
                        <i class="ri ri-calendar-event-line mr-1" aria-hidden="true"></i>
                        <strong class="text-ink-strong">{{ $selectedSchedule->title }}</strong>
                        · {{ format_tanggal_id($selectedSchedule->start_time, 'd M Y') }}
                        {{ $selectedSchedule->start_time?->format('H:i') }}–{{ $selectedSchedule->end_time?->format('H:i') }}
                        · {{ ucfirst($selectedSchedule->status) }}
                    </div>
                    <div class="col-span-12">
                        <label for="teacher_id" class="mb-1 block text-xs font-semibold text-ink-muted">Guru Pengawas <span class="text-red-500">*</span></label>
                        <select id="teacher_id" name="teacher_id" x-model="form.teacher_id" required
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="">— Pilih Guru —</option>
                            @foreach ($teachers as $tch)
                                <option value="{{ $tch->id }}">{{ $tch->name }} ({{ $tch->nip ?? 'No NIP' }}){{ $assignedTeacherIds->contains($tch->id) ? ' — sudah ditugaskan' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12">
                        <label for="pair_select" class="mb-1 block text-xs font-semibold text-ink-muted">Ruang &amp; Sesi Ujian <span class="text-red-500">*</span></label>
                        <select id="pair_select" x-model="form.pair" required
                                @change="onPairChange($event.target.value)"
                                class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="">— Pilih Pasangan Ruang &amp; Sesi —</option>
                            <template x-if="editMode && form.pair && !usedPairKeys.includes(form.pair)">
                                <option :value="form.pair" x-text="form.fallbackPairLabel"></option>
                            </template>
                            @foreach ($usedPairs as $pair)
                                @php
                                    $pairKey = $pair->exam_room_id.'-'.$pair->exam_session_id;
                                    $sStart = $pair->examSession?->start_time ? \Carbon\Carbon::parse($pair->examSession->start_time)->format('H:i') : null;
                                    $sEnd = $pair->examSession?->end_time ? \Carbon\Carbon::parse($pair->examSession->end_time)->format('H:i') : null;
                                @endphp
                                <option value="{{ $pair->exam_room_id }}:{{ $pair->exam_session_id }}">
                                    {{ $pair->examRoom?->name ?? 'Ruang #'.$pair->exam_room_id }} — {{ $pair->examSession?->name ?? 'Sesi' }}{{ $sStart ? ' ('.$sStart.($sEnd ? '–'.$sEnd : '').')' : '' }}{{ $coveredPairKeys->has($pairKey) ? ' · sudah ada pengawas' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[0.7rem] text-ink-muted">
                            Hanya pasangan ruang+sesi yang dipakai alokasi siswa yang ditampilkan.
                            {{ $pairCoverage['total'] > 0 ? 'Cakupan saat ini '.$pairCoverage['covered'].'/'.$pairCoverage['total'].'.' : '' }}
                        </p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" icon="ri ri-save-line">
                        <span x-text="editMode ? 'Simpan Perubahan' : 'Simpan Penugasan'"></span>
                    </x-admin::button>
                </div>
            </form>
        </div>
    </div>
    @endif

</div>
@endsection
