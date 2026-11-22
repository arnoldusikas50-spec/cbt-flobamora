@extends('layouts.cbt_admin')
@section('title', 'Penugasan Guru & Mapping Mata Pelajaran')
@section('page-title', 'Penugasan Guru')
@section('page-icon', 'bi-briefcase-fill')
@section('page-subtitle', 'Manajemen jabatan fungsional dan mapping mata pelajaran & rombel')

@section('breadcrumbs')
    <li class="breadcrumb-item active">Penugasan Mapel</li>
@endsection

@section('content')
@php
    $assignedMapels = collect($guru->mapels)->keyBy('id_mapel');
    $assignedEkstras = collect($guru->ekstras)->keyBy('id_ekstra');
    $mapelClasses = $mapels->mapWithKeys(fn ($m) => [$m->id => $assignedMapels->get($m->id)['kelas'] ?? []])->all();
    $ekstraClasses = collect($ekskul)->mapWithKeys(fn ($name, $id) => [$id => $assignedEkstras->get($id)['kelas'] ?? []])->all();
    $initialState = [
        'level' => (string) ($guru->level ?? '1'),
        'mapel' => array_map('strval', $assignedMapels->keys()->all()),
        'ekstra' => array_map('strval', $assignedEkstras->keys()->all()),
        'mapelClasses' => $mapelClasses,
        'ekstraClasses' => $ekstraClasses,
        'classes' => $kelass->pluck('name')->all(),
    ];
    $cardHead = 'flex flex-wrap items-center justify-between gap-3 border-b border-line bg-slate-50/60 dark:bg-slate-850/60 px-4 py-3';
    $heading = 'flex items-center gap-2 text-xs font-bold text-default';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';
    $inp = 'w-full rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $checkbox = 'mt-0.5 h-4 w-4 shrink-0 rounded border-line accent-primary focus-visible:outline-2 focus-visible:outline-primary';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-1 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-4 py-1.5 font-bold text-white shadow-xs hover:bg-primary-hover focus-visible:ring-primary';
    $btnGhost = $btnBase.' border border-line bg-surface px-3 py-1.5 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 focus-visible:ring-primary';
    $selectAll = $btnBase.' px-2 py-1 text-primary hover:bg-primary/10 focus-visible:ring-primary';
@endphp

<div class="mb-4 flex items-start gap-2.5 rounded-xl border border-primary/30 bg-primary/5 p-3.5 text-xs text-primary">
    <i class="bi bi-info-circle-fill shrink-0 text-base"></i>
    <p class="leading-relaxed">Tentukan jabatan utama dan mata pelajaran yang diampu oleh <b>{{ $guru->name }}</b> pada Tahun Pelajaran <b>{{ $activeTp->year ?? 'Belum ditetapkan' }}</b> (Semester {{ $activeSmt ? ucfirst($activeSmt->semester) : 'Belum ditetapkan' }}).</p>
</div>

<form id="formPenugasan" action="{{ route('cbt.admin.master.guru.save_mapel', $guru->id) }}" method="POST"
      x-data="penugasanGuru(@js($initialState))" @submit.prevent="save($el)">
    @csrf
    <input type="hidden" name="id_guru" value="{{ $guru->id }}">
    <x-admin::card class="mb-5" padding="p-0">
        <div class="{{ $cardHead }}">
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-primary/10 p-2 text-primary"><i class="bi bi-person-badge text-lg"></i></span>
                <div>
                    <h6 class="{{ $heading }}">Konfigurasi Tugas &amp; Jabatan</h6>
                    <p class="text-xs text-slate-400">Pilih jabatan fungsional dan beban mengajar</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnGhost }}"><i class="bi bi-arrow-left"></i>Kembali</a>
                <button type="submit" class="{{ $btnPrimary }}" :disabled="saving">
                    <i class="bi bi-save" x-show="!saving"></i>
                    <span x-show="saving" x-cloak class="h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent" aria-hidden="true"></span>
                    <span x-text="saving ? 'Menyimpan…' : 'Simpan Penugasan'">Simpan Penugasan</span>
                </button>
            </div>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-5">
                    <div class="rounded-xl border border-line bg-slate-50/60 dark:bg-slate-850/60 p-3.5">
                        <h6 class="{{ $heading }} mb-3"><i class="bi bi-star-fill text-amber-500"></i>Jabatan Utama</h6>
                        <div class="mb-3">
                            <label for="levelSelector" class="{{ $lbl }}">Pilih Jabatan</label>
                            <select class="{{ $inp }}" name="level" id="levelSelector" x-model="level">
                                @foreach ($levels as $lId => $lName)
                                    <option value="{{ $lId }}" @selected(($guru->level ?? '1') == $lId)>{{ $lName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="div-wali" x-show="level === '4'" x-cloak>
                            <label for="kelas_wali" class="{{ $lbl }}">Penugasan Wali Kelas</label>
                            <select class="{{ $inp }}" name="kelas_wali" id="kelas_wali">
                                <option value="">-- Pilih Rombel --</option>
                                @foreach ($kelass as $k)
                                    <option value="{{ $k->id }}" @selected($guru->classroom_id == $k->id)>{{ $k->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="rounded-xl border border-line bg-slate-50/60 dark:bg-slate-850/60 p-3.5">
                        <h6 class="{{ $heading }} mb-3"><i class="bi bi-folder-fill text-primary"></i>Beban Mengajar</h6>
                        <div class="mb-4">
                            <p id="mapel-label" class="{{ $lbl }}">Pilihan Mata Pelajaran</p>
                            <div class="max-h-[220px] overflow-y-auto rounded-xl border border-line bg-surface p-3" role="group" aria-labelledby="mapel-label">
                                @forelse ($mapels as $m)
                                    <div class="mb-2 flex items-start gap-2">
                                        <input class="{{ $checkbox }}" type="checkbox" name="mapel[]" value="{{ $m->id }}" id="mapel_{{ $m->id }}"
                                               x-model="mapel" @change="if (!$event.target.checked) mapelClasses[{{ $m->id }}] = []" @checked($assignedMapels->has($m->id))>
                                        <label class="text-xs font-semibold text-default" for="mapel_{{ $m->id }}">{{ $m->name }} <span class="font-normal text-slate-400">({{ $m->code }})</span></label>
                                        <input type="hidden" name="nama_mapel{{ $m->id }}" value="{{ $m->name }}">
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">Belum ada mata pelajaran.</p>
                                @endforelse
                            </div>
                        </div>
                        <p id="ekstra-label" class="{{ $lbl }}">Kegiatan Ekstrakurikuler</p>
                        <div class="max-h-[180px] overflow-y-auto rounded-xl border border-line bg-surface p-3" role="group" aria-labelledby="ekstra-label">
                            @foreach ($ekskul as $exId => $exName)
                                <div class="mb-2 flex items-start gap-2">
                                    <input class="{{ $checkbox }}" type="checkbox" name="ekstra[]" value="{{ $exId }}" id="ekstra_{{ $exId }}"
                                           x-model="ekstra" @change="if (!$event.target.checked) ekstraClasses[{{ $exId }}] = []" @checked($assignedEkstras->has($exId))>
                                    <label class="text-xs font-semibold text-default" for="ekstra_{{ $exId }}">{{ $exName }}</label>
                                    <input type="hidden" name="nama_ekstra{{ $exId }}" value="{{ $exName }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="min-w-0 lg:col-span-7">
                    <div class="h-full rounded-xl border border-line bg-slate-50/60 dark:bg-slate-850/60 p-4">
                        <h6 class="{{ $heading }} mb-3"><i class="bi bi-grid-3x3-gap-fill text-sky-600"></i>Pemetaan Kelas &amp; Rombel</h6>
                        <div id="mapping-container">
                            <div id="mapping-empty" class="py-5 text-center text-slate-400" x-show="mapel.length === 0 && ekstra.length === 0" x-cloak>
                                <i class="bi bi-diagram-3 mb-2 block text-[2.5rem] text-slate-300 dark:text-slate-600"></i>
                                <p class="text-xs">Pilih mata pelajaran atau ekstrakurikuler untuk membuka pemetaan kelas.</p>
                            </div>
                            <div id="mapel-cards-container">
                                @foreach ($mapels as $m)
                                    <div class="mb-3 overflow-hidden rounded-xl border border-line bg-surface" id="card-mapel-{{ $m->id }}" x-show="mapel.includes('{{ $m->id }}')" x-cloak>
                                        <div class="{{ $cardHead }}">
                                            <h6 class="{{ $heading }}"><i class="bi bi-book-fill text-primary"></i>{{ $m->name }}</h6>
                                            <button type="button" class="{{ $selectAll }}" @click="toggleAll(mapelClasses, '{{ $m->id }}')" :disabled="classes.length === 0"
                                                    x-text="allSelected(mapelClasses, '{{ $m->id }}') ? 'Batal Semua' : 'Pilih Semua'">Pilih Semua</button>
                                        </div>
                                        <div class="p-3">
                                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4">
                                                @forelse ($kelass as $k)
                                                    <label class="flex items-start gap-2 text-xs text-default" for="km_{{ $m->id }}_{{ $k->id }}">
                                                        <input class="{{ $checkbox }}" type="checkbox" name="kelasmapel{{ $m->id }}[]" value="{{ $k->name }}" id="km_{{ $m->id }}_{{ $k->id }}"
                                                               x-model="mapelClasses[{{ $m->id }}]" @checked(in_array($k->name, $mapelClasses[$m->id]))>
                                                        {{ $k->name }}
                                                    </label>
                                                @empty
                                                    <p class="col-span-full text-xs text-slate-400">Belum ada kelas / rombel.</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div id="ekstra-cards-container">
                                @foreach ($ekskul as $exId => $exName)
                                    <div class="mb-3 overflow-hidden rounded-xl border border-line bg-surface" id="card-ekstra-{{ $exId }}" x-show="ekstra.includes('{{ $exId }}')" x-cloak>
                                        <div class="{{ $cardHead }}">
                                            <h6 class="{{ $heading }}"><i class="bi bi-award-fill text-amber-500"></i>Ekstrakurikuler: {{ $exName }}</h6>
                                            <button type="button" class="{{ $selectAll }}" @click="toggleAll(ekstraClasses, '{{ $exId }}')" :disabled="classes.length === 0"
                                                    x-text="allSelected(ekstraClasses, '{{ $exId }}') ? 'Batal Semua' : 'Pilih Semua'">Pilih Semua</button>
                                        </div>
                                        <div class="p-3">
                                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-4">
                                                @forelse ($kelass as $k)
                                                    <label class="flex items-start gap-2 text-xs text-default" for="ke_{{ $exId }}_{{ $k->id }}">
                                                        <input class="{{ $checkbox }}" type="checkbox" name="kelasekstra{{ $exId }}[]" value="{{ $k->name }}" id="ke_{{ $exId }}_{{ $k->id }}"
                                                               x-model="ekstraClasses[{{ $exId }}]" @checked(in_array($k->name, $ekstraClasses[$exId]))>
                                                        {{ $k->name }}
                                                    </label>
                                                @empty
                                                    <p class="col-span-full text-xs text-slate-400">Belum ada kelas / rombel.</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-admin::card>
</form>
@endsection

@push('scripts')
<script>
    function penugasanGuru(initial) {
        return {
            ...initial,
            saving: false,
            allSelected(mapping, id) {
                return this.classes.length > 0 && this.classes.every(name => mapping[id].includes(name));
            },
            toggleAll(mapping, id) {
                mapping[id] = this.allSelected(mapping, id) ? [] : [...this.classes];
            },
            async save(form) {
                if (this.saving) return;
                this.saving = true;
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json' },
                        body: new FormData(form),
                    });
                    const result = await response.json();
                    if (!response.ok || !result.status) {
                        await Swal.fire('Gagal!', result.message || 'Gagal menyimpan penugasan.', 'error');
                        return;
                    }
                    await Swal.fire('Berhasil!', result.message || 'Penugasan guru berhasil disimpan.', 'success');
                    window.location.href = @json(route('cbt.admin.master.guru.index'));
                } catch (error) {
                    await Swal.fire('Error!', 'Terjadi kesalahan sistem saat menyimpan penugasan.', 'error');
                } finally {
                    this.saving = false;
                }
            },
        };
    }
</script>
@endpush
