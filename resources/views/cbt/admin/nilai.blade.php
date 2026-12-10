@extends('layouts.cbt_admin')
@section('title', 'Rekap Nilai')
@section('page-title', 'Rekap Nilai & Koreksi Jawaban')
@section('page-icon', 'ri-file-text-line')
@section('page-subtitle', 'Hasil ujian peserta, koreksi manual isian singkat & esai, katrol nilai, rekap per mapel/kelas, dan unduhan Excel')

@section('content')
@php
    $filter             = $filter ?? ['q' => '', 'kelas' => '', 'mapel' => ''];
    $bolehKelola        = (bool) ($bolehKelola ?? false);
    $rekap              = $rekap ?? collect();
    $jumlahPerluKoreksi = (int) ($jumlahPerluKoreksi ?? 0);
    $kelasOpsi          = $kelasOpsi ?? collect();
    $mapelOpsi          = $mapelOpsi ?? collect();

    // Satuan angka nilai: 85.00 tampil "85", 82.50 tampil "82.5".
    $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $field = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $labelCls = 'mb-1 block text-xs font-semibold text-ink-muted';
@endphp

<div x-data="gradeManager({{ $selectedSchedule?->id ?? 'null' }})" class="min-w-0 space-y-4">

{{-- ── Toolbar & Filter ─────────────────────────────────────────────────────── --}}
<x-admin::card class="min-w-0 overflow-hidden" padding="p-0">
    <div class="flex flex-col gap-3 border-b border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <h5 class="flex items-center gap-2 text-sm font-bold text-ink-strong m-0">
            <i class="ri ri-filter-3-line text-primary-600"></i> Filter &amp; Aksi Rekap Nilai
        </h5>
        <div class="flex flex-wrap items-center gap-2">
            @if ($selectedSchedule && $bolehKelola)
                <x-admin::button type="button" variant="outline" size="sm" icon="ri ri-refresh-line" @click="recalculate()" x-bind:disabled="calculating">
                    <span x-text="calculating ? 'Menghitung…' : 'Hitung Ulang Nilai'"></span>
                </x-admin::button>
                <x-admin::button type="button" variant="warning" size="sm" icon="ri ri-equalizer-line" @click="katrolOpen = true">
                    Katrol Nilai
                </x-admin::button>
                <x-admin::button variant="success" size="sm" icon="ri ri-file-excel-2-line" href="{{ route('cbt.grades.export_csv', array_merge(['scheduleId' => $selectedSchedule->id], array_filter(['kelas' => $filter['kelas'], 'q' => $filter['q']]))) }}">
                    Ekspor Excel
                </x-admin::button>
            @endif
            @if ($bolehKelola)
                <x-admin::button variant="outline" size="sm" icon="ri ri-table-line" href="{{ route('cbt.grades.rekap_export', array_filter(['mapel' => $filter['mapel'], 'kelas' => $filter['kelas']])) }}">
                    Ekspor Rekap
                </x-admin::button>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('cbt.admin.nilai') }}" class="bg-surface-muted/40 p-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
            <div class="min-w-0 lg:col-span-3">
                <label for="schedule_id" class="{{ $labelCls }}">Jadwal Ujian</label>
                <select id="schedule_id" name="schedule_id" onchange="this.form.submit()" class="{{ $field }}">
                    @forelse ($schedules as $sch)
                        <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>{{ $sch->title }}</option>
                    @empty
                        <option value="">— Tidak ada jadwal —</option>
                    @endforelse
                </select>
            </div>

            <div class="min-w-0 lg:col-span-3">
                <label for="filterQ" class="{{ $labelCls }}">Cari Peserta</label>
                <div class="relative">
                    <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                    <input type="search" id="filterQ" name="q" value="{{ $filter['q'] }}" placeholder="Nama atau NIS..."
                           class="{{ $field }} pl-8">
                </div>
            </div>

            <div class="min-w-0 lg:col-span-2">
                <label for="filterKelas" class="{{ $labelCls }}">Kelas</label>
                <select id="filterKelas" name="kelas" onchange="this.form.submit()" class="{{ $field }}">
                    <option value="">— Semua kelas —</option>
                    @foreach ($kelasOpsi as $k)
                        <option value="{{ $k->id }}" {{ (string) $filter['kelas'] === (string) $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0 lg:col-span-2">
                <label for="filterMapel" class="{{ $labelCls }}">Mata Pelajaran</label>
                <select id="filterMapel" name="mapel" onchange="this.form.submit()" class="{{ $field }}">
                    <option value="">— Semua mapel —</option>
                    @foreach ($mapelOpsi as $m)
                        <option value="{{ $m->id }}" {{ (string) $filter['mapel'] === (string) $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-0 sm:col-span-2 lg:col-span-2 flex items-center gap-1.5">
                <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-search-line" class="flex-1 justify-center">
                    Terapkan
                </x-admin::button>
                @if ($filter['q'] !== '' || $filter['kelas'] !== '' || $filter['mapel'] !== '')
                    <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.nilai', ['schedule_id' => $selectedSchedule?->id]) }}" icon="ri ri-close-line" title="Reset filter">
                        <span class="sr-only">Reset</span>
                    </x-admin::button>
                @endif
            </div>
        </div>
    </form>
</x-admin::card>

@if (! $selectedSchedule)
    <x-admin::card padding="p-0">
        <div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center text-ink-muted [&_i]:mb-2 [&_i]:text-[2.5rem] [&_i]:opacity-40 py-12 text-center">
            <i class="ri ri-file-text-line text-4xl text-slate-300 mb-2 block"></i>
            <p class="text-sm text-slate-500">Pilih jadwal ujian di atas untuk meninjau rekapitulasi nilai peserta.</p>
        </div>
    </x-admin::card>
@else
    @php
        $stat     = $statistik ?? null;
        $count    = $stat ? $stat['total'] : $results->count();
        $avgScore = $stat ? $stat['avg'] : ($count > 0 ? round($results->avg('final_score'), 1) : 0);
        $maxScore = $stat ? $stat['max'] : ($count > 0 ? round($results->max('final_score'), 1) : 0);
        $minScore = $stat ? $stat['min'] : ($count > 0 ? round($results->min('final_score'), 1) : 0);
        // Ambang lulus mengikuti KKM jadwal (fallback bank soal), bukan 75 tetap.
        $kkm      = $selectedSchedule->kkmEfektif();
    @endphp

    {{-- ── Stat cards ──────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <x-admin::stat-card label="Peserta Terdata" :value="$count" icon="ri-group-fill" tone="#1d4ed8" soft="#dbeafe" />
        <x-admin::stat-card label="Rata-Rata Nilai" :value="$avgScore" icon="ri-line-chart-line" tone="#7c3aed" soft="#ede9fe" />
        <x-admin::stat-card label="Nilai Tertinggi" :value="$maxScore" icon="ri-trophy-fill" tone="#15803d" soft="#dcfce7" />
        <x-admin::stat-card label="Nilai Terendah" :value="$minScore" icon="ri-line-chart-line" tone="#a16207" soft="#fef9c3" />
        <x-admin::stat-card label="Perlu Koreksi" :value="$jumlahPerluKoreksi" icon="ri-edit-box-line" tone="#b91c1c" soft="#fee2e2" class="col-span-2 sm:col-span-1" />
    </div>

    {{-- ── Grade table ──────────────────────────────────────────────────────── --}}
    <x-admin::card class="min-w-0 overflow-hidden" padding="p-0">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <div class="flex items-center gap-2">
                <i class="ri ri-file-text-line text-primary-600"></i>
                <h4 class="font-bold text-sm text-ink-strong m-0">Daftar Hasil Nilai Siswa</h4>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                <span class="rounded-full border border-line bg-surface-muted px-2.5 py-0.5">KKM: <strong class="text-ink-strong">{{ $angka($kkm) }}</strong></span>
                <span class="rounded-full border border-line bg-surface-muted px-2.5 py-0.5">Total soal: <strong class="text-ink-strong">{{ (int) ($results->first()?->total_questions ?? 0) }}</strong></span>
            </div>
        </div>
        <div class="w-full min-w-0 overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold text-ink-muted uppercase tracking-wider">
                        <th class="px-4 py-2.5">Nama Peserta</th>
                        <th class="px-3 py-2.5 whitespace-nowrap">NIS</th>
                        <th class="px-3 py-2.5 whitespace-nowrap">Kelas</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">PG / Objektif</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Esai</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Isian</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Nilai Dasar</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Katrol</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Nilai Akhir</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Status</th>
                        <th class="px-4 py-2.5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($results as $res)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="ps-5 py-3 font-semibold text-slate-800 dark:text-slate-200">
                                {{ $res->student?->name ?? 'Peserta #'.$res->student_id }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $res->student?->nis ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">{{ $res->student?->classroom?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{-- Baris tanpa rincian bentuk soal (mis. attempt sudah tidak ada)
                                     tidak boleh meminjam nilai akhir: skor objektif yang tidak
                                     diketahui tampil 0, sama seperti kolom esai dan isian. --}}
                                {{ $angka($res->breakdown['multiple_choice_score'] ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ $angka($res->breakdown['essay_score'] ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ $angka($res->breakdown['short_answer_score'] ?? 0) }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono text-slate-600 dark:text-slate-400">{{ $angka($res->raw_score) }}</td>
                            <td class="px-4 py-3 text-center font-mono text-xs">
                                @if ((float) $res->katrol_points !== 0.0)
                                    <span class="font-semibold {{ (float) $res->katrol_points > 0 ? 'text-sky-600 dark:text-sky-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ (float) $res->katrol_points > 0 ? '+' : '' }}{{ $angka($res->katrol_points) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-bold text-sm {{ $res->final_score >= $kkm ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $angka($res->final_score) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($res->final_score >= $kkm)
                                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill"></i> LULUS</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="ri ri-close-circle-fill"></i> REMIDI</x-admin::badge>
                                @endif
                            </td>
                            <td class="pe-5 py-3 text-right whitespace-nowrap">
                                {{-- Koreksi jawaban punya halaman sendiri; tabel nilai hanya
                                     menautkannya, supaya alamat koreksi tidak hilang saat
                                     rekap berpindah halaman/filter. --}}
                                <a href="{{ route('cbt.admin.nilai.koreksi', ['id' => $selectedSchedule->id, 'attempt' => $res->exam_attempt_id]) }}"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium {{ ($res->pending_manual_count ?? 0) > 0 ? 'text-amber-700 border-amber-300 bg-amber-50 hover:bg-amber-100 dark:text-amber-300 dark:border-amber-700 dark:bg-amber-950/40' : 'text-primary border-primary/30 hover:bg-primary/10' }} border transition-colors">
                                    <i class="ri ri-edit-box-line"></i>
                                    {{ $bolehKelola ? 'Koreksi Jawaban' : 'Tinjau Jawaban' }}
                                    @if (($res->pending_manual_count ?? 0) > 0)
                                        <span class="rounded-full bg-amber-600 px-1.5 py-0.2 text-[10px] font-bold text-white">{{ $res->pending_manual_count }}</span>
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-10 text-center">
                                <i class="ri ri-file-text-line text-3xl text-slate-300 mb-2 block"></i>
                                <p class="text-sm text-slate-500">Belum ada hasil nilai untuk jadwal ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (method_exists($results, 'links') && $results->hasPages())
            <div class="border-t border-line px-5 py-3.5">{{ $results->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Katrol nilai ─────────────────────────────────────────────────────── --}}
    <div x-show="katrolOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.away="katrolOpen=false" class="w-full max-w-lg bg-surface border border-line rounded-xl shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-line">
                <div>
                    <h4 class="font-semibold text-sm text-ink flex items-center gap-2">
                        <i class="ri ri-equalizer-line text-primary"></i> Katrol Nilai
                    </h4>
                    <p class="text-xs text-slate-500 mt-0.5">Berlaku untuk jadwal <strong class="text-slate-700 dark:text-slate-300">{{ $selectedSchedule->title }}</strong></p>
                </div>
                <button type="button" @click="katrolOpen=false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Tutup">
                    <i class="ri ri-close-line text-sm"></i>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div>
                    <label for="katrolMode" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Mode katrol</label>
                    <select id="katrolMode" x-model="katrolMode" class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="tambah">Tambah poin ke nilai dasar</option>
                        <option value="minimal">Naikkan ke nilai minimal</option>
                        <option value="reset">Hapus katrol (kembali ke nilai dasar)</option>
                    </select>
                </div>

                <div x-show="katrolMode !== 'reset'">
                    <label for="katrolNilai" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        <span x-text="katrolMode === 'tambah' ? 'Poin tambahan (0–100)' : 'Nilai minimal (0–100)'"></span>
                    </label>
                    <input type="number" id="katrolNilai" min="0" max="100" step="0.5" x-model="katrolNilai"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary">
                </div>

                <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                    <input type="checkbox" x-model="katrolBelumTuntas" class="rounded border-line text-primary focus:ring-primary">
                    Hanya peserta yang belum tuntas (nilai akhir di bawah KKM {{ $angka($kkm) }})
                </label>

                @if ($filter['kelas'] !== '')
                    <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                        <input type="checkbox" x-model="katrolHanyaKelas" class="rounded border-line text-primary focus:ring-primary">
                        Hanya untuk kelas yang sedang difilter ({{ $kelasOpsi->firstWhere('id', (int) $filter['kelas'])?->name ?? 'Kelas terpilih' }})
                    </label>
                @endif

                <p class="text-[0.7rem] leading-relaxed text-slate-500 bg-slate-50 dark:bg-slate-850/60 border border-line rounded-lg p-3">
                    Katrol selalu dihitung dari <strong>nilai dasar</strong> hasil penyekoran, bukan dari nilai akhir sebelumnya —
                    menerapkan tambahan dua kali tidak menumpuk poin. Jawaban peserta tidak diubah, dan hitung ulang nilai
                    tetap mempertahankan katrol.
                </p>
            </div>
            <div class="px-5 py-3 border-t border-line bg-slate-50 dark:bg-slate-850/50 flex justify-end gap-2">
                <button type="button" @click="katrolOpen=false" class="px-3 py-1.5 rounded-lg text-xs font-medium border border-line hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">Batal</button>
                <button type="button" @click="simpanKatrol()" x-bind:disabled="katrolSaving"
                        class="px-3 py-1.5 rounded-lg text-xs font-medium bg-primary text-white hover:bg-primary-dark transition-colors disabled:opacity-60">
                    <span x-text="katrolSaving ? 'Menerapkan…' : 'Terapkan Katrol'"></span>
                </button>
            </div>
        </div>
    </div>
@endif

{{-- ── Rekap per mapel & kelas ─────────────────────────────────────────────── --}}
<x-admin::card class="min-w-0 overflow-hidden" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
        <div class="flex items-center gap-2">
            <i class="ri ri-table-line text-primary-600"></i>
            <h4 class="font-bold text-sm text-ink-strong m-0">Nilai Per Mapel &amp; Kelas</h4>
        </div>
        <p class="text-xs text-ink-muted m-0">
            Rekap Nilai Per Mapel &amp; Kelas — agregat seluruh jadwal dalam lingkup Anda{{ $filter['mapel'] !== '' || $filter['kelas'] !== '' ? ' (mengikuti filter mapel/kelas)' : '' }}.
        </p>
    </div>
    <div class="w-full min-w-0 overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold text-ink-muted uppercase tracking-wider">
                    <th class="px-4 py-2.5">Mata Pelajaran</th>
                    <th class="px-3 py-2.5 whitespace-nowrap">Kelas</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Jadwal</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Peserta</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Rata-Rata</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Tertinggi</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Terendah</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Tuntas</th>
                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Belum</th>
                    <th class="px-4 py-2.5 text-center whitespace-nowrap">% Tuntas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($rekap as $r)
                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                        <td class="ps-5 py-3 font-semibold text-slate-800 dark:text-slate-200">{{ $r->mapel }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-400">{{ $r->kelas }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs">{{ $r->jadwal }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs">{{ $r->peserta }}</td>
                        <td class="px-4 py-3 text-center font-mono font-semibold">{{ $angka($r->rata) }}</td>
                        <td class="px-4 py-3 text-center font-mono text-emerald-600 dark:text-emerald-400">{{ $angka($r->tertinggi) }}</td>
                        <td class="px-4 py-3 text-center font-mono text-rose-600 dark:text-rose-400">{{ $angka($r->terendah) }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs">{{ $r->tuntas }}</td>
                        <td class="px-4 py-3 text-center font-mono text-xs">{{ $r->belum }}</td>
                        <td class="pe-5 py-3 text-center">
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold {{ $r->persen_tuntas >= 75 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' }}">
                                {{ $r->persen_tuntas }}%
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="py-10 text-center">
                            <i class="ri ri-table-line text-3xl text-slate-300 mb-2 block"></i>
                            <p class="text-sm text-slate-500">Belum ada hasil ujian yang bisa direkap.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>

</div>{{-- /x-data --}}

@push('scripts')
<script>
function gradeManager(scheduleId) {
    return {
        scheduleId,
        calculating: false,
        katrolOpen: false,
        katrolSaving: false,
        katrolMode: 'tambah',
        katrolNilai: 5,
        katrolBelumTuntas: true,
        katrolHanyaKelas: {{ $filter['kelas'] !== '' ? 'true' : 'false' }},
        kelasFilterId: @json($filter['kelas'] !== '' ? (int) $filter['kelas'] : null),

        async recalculate() {
            if (!this.scheduleId || this.calculating) return;
            if (!await window.cbtConfirm('Hitung ulang nilai seluruh peserta pada jadwal ini?', { okText: 'Ya, hitung ulang' })) return;

            this.calculating = true;
            try {
                const r = await fetch(`/cbt/grades/${this.scheduleId}/recalculate`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' }
                });
                const d = await r.json();
                if (!r.ok) {
                    cbtToast('error', d.message || 'Gagal menghitung ulang nilai.');
                    return;
                }
                cbtToast('success', d.message || 'Nilai berhasil dihitung ulang.');
                setTimeout(() => location.reload(), 700);
            } catch (e) {
                cbtToast('error', 'Gagal: ' + e.message);
            } finally {
                this.calculating = false;
            }
        },

        async simpanKatrol() {
            if (!this.scheduleId) return;

            const mode = this.katrolMode;
            const nilai = parseFloat(this.katrolNilai);

            if (mode !== 'reset' && !Number.isFinite(nilai)) {
                cbtToast('error', 'Isi angka 0–100 lebih dahulu.');
                return;
            }

            const pesan = mode === 'reset'
                ? 'Hapus katrol seluruh peserta jadwal ini? Nilai akhir kembali ke nilai dasar.'
                : (mode === 'tambah'
                    ? `Tambah ${nilai} poin pada nilai dasar peserta${this.katrolBelumTuntas ? ' yang belum tuntas' : ''}?`
                    : `Naikkan nilai akhir peserta${this.katrolBelumTuntas ? ' yang belum tuntas' : ''} minimal ${nilai}?`);

            if (!await window.cbtConfirm(pesan, { okText: 'Ya, terapkan' })) return;

            this.katrolSaving = true;
            try {
                const r = await fetch(`/cbt/grades/${this.scheduleId}/katrol`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        mode,
                        nilai: mode === 'reset' ? 0 : nilai,
                        hanya_belum_tuntas: this.katrolBelumTuntas,
                        kelas_id: this.katrolHanyaKelas ? this.kelasFilterId : null
                    })
                });
                const d = await r.json();
                if (!r.ok) {
                    cbtToast('error', d.message || 'Katrol ditolak server.');
                    return;
                }
                cbtToast('success', d.message || 'Katrol diterapkan.');
                setTimeout(() => location.reload(), 700);
            } catch (e) { cbtToast('error', 'Gagal: ' + e.message); } finally { this.katrolSaving = false; }
        }
    };
}
</script>
@endpush
@endsection
