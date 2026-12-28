@extends('layouts.cbt_admin')
@section('title', 'Rekap Nilai')
@section('page-title', 'Rekap Nilai & Koreksi Jawaban')
@section('page-icon', 'ri-file-text-line')
@section('page-subtitle', 'Hasil ujian peserta, koreksi cepat isian & esai, katrol nilai, rekap per mapel/kelas, dan unduhan Excel')

@section('content')
@php
    $filter             = $filter ?? ['q' => '', 'kelas' => '', 'mapel' => ''];
    $bolehKelola        = (bool) ($bolehKelola ?? false);
    $rekap              = $rekap ?? collect();
    $jumlahPerluKoreksi = (int) ($jumlahPerluKoreksi ?? 0);
    $kelasOpsi          = $kelasOpsi ?? collect();
    $mapelOpsi          = $mapelOpsi ?? collect();

    $angka = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $field = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $labelCls = 'mb-1 block text-[11px] font-semibold text-ink-muted';

    $firstPending = $selectedSchedule
        ? $results->first(fn ($r) => ($r->pending_manual_count ?? 0) > 0)
        : null;
@endphp

<div x-data="gradeManager({{ $selectedSchedule?->id ?? 'null' }})" class="min-w-0 space-y-4">

{{-- ── Toolbar & Filter ─────────────────────────────────────────────────────── --}}
<x-admin::card class="min-w-0 overflow-hidden" padding="p-0">
    <div class="flex flex-col gap-3 border-b border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <h5 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-filter-3-line text-primary-600"></i> Filter &amp; Aksi Rekap Nilai
            </h5>
            @if ($selectedSchedule)
                <span class="rounded-full border border-line bg-surface-muted px-2.5 py-0.5 text-[11px] font-medium text-ink-muted">
                    {{ $selectedSchedule->title }}
                </span>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($firstPending && $bolehKelola)
                <x-admin::button variant="primary" size="sm" icon="ri ri-flashlight-line"
                                 href="{{ route('cbt.admin.nilai.koreksi', ['id' => $selectedSchedule->id, 'attempt' => $firstPending->exam_attempt_id]) }}">
                    Mulai Koreksi ({{ $jumlahPerluKoreksi }})
                </x-admin::button>
            @endif
            @if ($selectedSchedule && $bolehKelola)
                <x-admin::button type="button" variant="outline" size="sm" icon="ri ri-refresh-line" @click="recalculate()" x-bind:disabled="calculating">
                    <span x-text="calculating ? 'Menghitung…' : 'Hitung Ulang'"></span>
                </x-admin::button>
                @if ($jumlahPerluKoreksi > 0)
                    <x-admin::button type="button" variant="warning" size="sm" icon="ri ri-lock-line"
                                     disabled
                                     title="Selesaikan koreksi {{ $jumlahPerluKoreksi }} butir isian/esai terlebih dahulu sebelum mengkatrol nilai.">
                        Katrol (Terkunci: {{ $jumlahPerluKoreksi }})
                    </x-admin::button>
                @else
                    <x-admin::button type="button" variant="warning" size="sm" icon="ri ri-equalizer-line" @click="katrolOpen = true">
                        Katrol
                    </x-admin::button>
                @endif
                <x-admin::button variant="success" size="sm" icon="ri ri-file-excel-2-line" href="{{ route('cbt.grades.export_csv', array_merge(['scheduleId' => $selectedSchedule->id], array_filter(['kelas' => $filter['kelas'], 'q' => $filter['q']]))) }}">
                    Excel Nilai
                </x-admin::button>
            @endif
            @if ($bolehKelola)
                <x-admin::button variant="outline" size="sm" icon="ri ri-table-line" href="{{ route('cbt.grades.rekap_export', array_filter(['mapel' => $filter['mapel'], 'kelas' => $filter['kelas']])) }}">
                    Excel Rekap
                </x-admin::button>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('cbt.admin.nilai') }}" class="bg-surface-muted/40 p-4">
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-12">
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

            <div class="flex min-w-0 items-center gap-1.5 sm:col-span-2 lg:col-span-2">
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
        <div class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center text-ink-muted">
            <i class="ri ri-file-text-line text-4xl text-slate-300"></i>
            <p class="text-sm font-medium text-ink-strong">Belum ada jadwal dipilih</p>
            <p class="text-xs text-slate-500">Pilih jadwal ujian di atas untuk meninjau rekapitulasi nilai peserta.</p>
        </div>
    </x-admin::card>
@else
    @php
        $stat     = $statistik ?? null;
        $count    = $stat ? $stat['total'] : $results->count();
        $avgScore = $stat ? $stat['avg'] : ($count > 0 ? round($results->avg('final_score'), 1) : 0);
        $maxScore = $stat ? $stat['max'] : ($count > 0 ? round($results->max('final_score'), 1) : 0);
        $minScore = $stat ? $stat['min'] : ($count > 0 ? round($results->min('final_score'), 1) : 0);
        $kkm      = $selectedSchedule->kkmEfektif();
    @endphp

    {{-- ── Stat cards ──────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        <x-admin::stat-card label="Peserta Terdata" :value="$count" icon="ri-group-fill" tone="#1d4ed8" soft="#dbeafe" />
        <x-admin::stat-card label="Rata-Rata Nilai" :value="$avgScore" icon="ri-line-chart-line" tone="#7c3aed" soft="#ede9fe" />
        <x-admin::stat-card label="Nilai Tertinggi" :value="$maxScore" icon="ri-trophy-fill" tone="#15803d" soft="#dcfce7" />
        <x-admin::stat-card label="Nilai Terendah" :value="$minScore" icon="ri-arrow-down-circle-line" tone="#a16207" soft="#fef9c3" />
        <x-admin::stat-card label="Perlu Koreksi" :value="$jumlahPerluKoreksi" icon="ri-edit-box-line" tone="#b91c1c" soft="#fee2e2" class="col-span-2 sm:col-span-1" />
    </div>

    {{-- ── Switcher Tab: Hasil Peserta vs Rekap Mapel & Kelas ──────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex rounded-xl border border-line bg-surface p-1 shadow-xs" role="tablist">
            <button type="button" role="tab"
                    :aria-selected="activeTab === 'hasil' ? 'true' : 'false'"
                    :class="activeTab === 'hasil' ? 'bg-primary text-white shadow-xs' : 'text-ink-muted hover:text-ink-strong'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    @click="activeTab = 'hasil'">
                <i class="ri ri-file-list-3-line"></i> Hasil Nilai Peserta
                <span class="rounded-full px-1.5 py-0.2 font-mono text-[10px]"
                      :class="activeTab === 'hasil' ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-muted'">{{ $count }}</span>
            </button>
            <button type="button" role="tab"
                    :aria-selected="activeTab === 'rekap' ? 'true' : 'false'"
                    :class="activeTab === 'rekap' ? 'bg-primary text-white shadow-xs' : 'text-ink-muted hover:text-ink-strong'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    @click="activeTab = 'rekap'">
                <i class="ri ri-table-line"></i> Rekap Mapel &amp; Kelas
                <span class="rounded-full px-1.5 py-0.2 font-mono text-[10px]"
                      :class="activeTab === 'rekap' ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-muted'">{{ $rekap->count() }}</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
            <span class="rounded-full border border-line bg-surface px-2.5 py-1">KKM: <strong class="font-mono text-ink-strong">{{ $angka($kkm) }}</strong></span>
            <span class="rounded-full border border-line bg-surface px-2.5 py-1">Total soal: <strong class="font-mono text-ink-strong">{{ (int) ($results->first()?->total_questions ?? 0) }}</strong></span>
        </div>
    </div>

    {{-- ── Grade table ──────────────────────────────────────────────────────── --}}
    <x-admin::card x-show="activeTab === 'hasil'" class="min-w-0 overflow-hidden" padding="p-0">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
            <div class="flex items-center gap-2">
                <i class="ri ri-file-text-line text-primary-600"></i>
                <h4 class="m-0 text-sm font-bold text-ink-strong">Daftar Hasil Nilai Siswa</h4>
            </div>
            @if ($jumlahPerluKoreksi > 0)
                <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-300">
                    <i class="ri ri-time-line"></i> {{ $jumlahPerluKoreksi }} butir menunggu koreksi manual
                </span>
            @else
                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-800/60 dark:bg-emerald-950/30 dark:text-emerald-300">
                    <i class="ri ri-checkbox-circle-fill"></i> Seluruh koreksi manual selesai
                </span>
            @endif
        </div>
        <div class="w-full min-w-0 overflow-x-auto">
            <table class="w-full border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                        <th class="px-4 py-2.5">Nama Peserta</th>
                        <th class="whitespace-nowrap px-3 py-2.5">NIS</th>
                        <th class="whitespace-nowrap px-3 py-2.5">Kelas</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Objektif</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Esai</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Isian</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Dasar</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Katrol</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Akhir</th>
                        <th class="whitespace-nowrap px-3 py-2.5 text-center">Status</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($results as $res)
                        @php $adaPending = ($res->pending_manual_count ?? 0) > 0; @endphp
                        <tr class="transition-colors hover:bg-surface-muted/60 {{ $adaPending ? 'bg-amber-50/30 dark:bg-amber-950/10' : '' }}">
                            <td class="border-l-2 px-4 py-2.5 font-semibold text-ink-strong {{ $adaPending ? 'border-l-amber-400' : 'border-l-transparent' }}">
                                {{ $res->student?->name ?? 'Peserta #'.$res->student_id }}
                            </td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $res->student?->nis ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-ink-muted">{{ $res->student?->classroom?->name ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-center font-mono font-semibold text-ink-strong">
                                {{ $angka($res->breakdown['multiple_choice_score'] ?? 0) }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono font-semibold text-ink-strong">
                                {{ $angka($res->breakdown['essay_score'] ?? 0) }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono font-semibold text-ink-strong">
                                {{ $angka($res->breakdown['short_answer_score'] ?? 0) }}
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono text-ink-muted">{{ $angka($res->raw_score) }}</td>
                            <td class="px-3 py-2.5 text-center font-mono">
                                @if ((float) $res->katrol_points !== 0.0)
                                    <span class="font-semibold {{ (float) $res->katrol_points > 0 ? 'text-sky-600 dark:text-sky-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ (float) $res->katrol_points > 0 ? '+' : '' }}{{ $angka($res->katrol_points) }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono text-sm font-extrabold {{ $res->final_score >= $kkm ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $angka($res->final_score) }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if ($res->final_score >= $kkm)
                                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill"></i> LULUS</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="ri ri-close-circle-fill"></i> REMIDI</x-admin::badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                <a href="{{ route('cbt.admin.nilai.koreksi', ['id' => $selectedSchedule->id, 'attempt' => $res->exam_attempt_id]) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold transition-colors {{ $adaPending ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-300' : 'border-primary/30 text-primary hover:bg-primary/10' }}">
                                    <i class="ri ri-edit-box-line"></i>
                                    {{ $bolehKelola ? 'Koreksi' : 'Tinjau' }}
                                    @if ($adaPending)
                                        <span class="rounded-full bg-amber-600 px-1.5 py-0.2 font-mono text-[10px] font-bold text-white">{{ $res->pending_manual_count }}</span>
                                    @endif
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-12 text-center">
                                <i class="ri ri-file-text-line mb-2 block text-3xl text-slate-300"></i>
                                <p class="text-sm font-medium text-ink-strong">Belum ada hasil nilai</p>
                                <p class="text-xs text-slate-500">Belum ada hasil nilai yang cocok untuk jadwal dan filter ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (method_exists($results, 'links') && $results->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $results->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Katrol nilai modal ───────────────────────────────────────────────── --}}
    <div x-show="katrolOpen" x-cloak
         @keydown.escape.window="katrolOpen = false"
         @click.self="katrolOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="max-h-[92vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-line bg-surface shadow-2xl">
            <div class="flex items-start justify-between border-b border-line bg-surface-muted px-5 py-3.5">
                <div>
                    <h4 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                        <i class="ri ri-equalizer-line text-primary"></i> Katrol Nilai Adil
                    </h4>
                    <p class="mt-0.5 text-xs text-ink-muted">Jadwal: <strong class="text-ink-strong">{{ $selectedSchedule->title }}</strong> · KKM <strong class="font-mono">{{ $angka($kkm) }}</strong></p>
                </div>
                <button type="button" @click="katrolOpen = false" class="rounded-lg p-1 text-ink-muted transition hover:bg-surface hover:text-ink-strong" aria-label="Tutup">
                    <i class="ri ri-close-line text-base"></i>
                </button>
            </div>
            <div class="space-y-4 p-5">
                @if ($jumlahPerluKoreksi > 0)
                    <div class="flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2.5 text-xs text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-300">
                        <i class="ri ri-error-warning-fill mt-0.5 shrink-0 text-sm"></i>
                        <span>Masih ada <strong>{{ $jumlahPerluKoreksi }} butir</strong> isian/esai belum dikoreksi manual. Selesaikan koreksi terlebih dahulu agar katrol tidak menumpuk saat nilai dasar bertambah nanti.</span>
                    </div>
                @endif

                <div>
                    <label for="katrolMode" class="{{ $labelCls }}">Mode katrol</label>
                    <select id="katrolMode" x-model="katrolMode" @change="katrolPreview = null" class="{{ $field }}">
                        <option value="linear">Linear / Rentang Proporsional (Direkomendasikan — jaga urutan peringkat)</option>
                        <option value="akar">Kurva Akar √nilai × 10 (dorong nilai rendah, tetap adil)</option>
                        <option value="tambah">Tambah poin ke nilai dasar</option>
                        <option value="minimal">Naikkan ke nilai minimal</option>
                        <option value="reset">Hapus katrol (reset seluruh peserta)</option>
                    </select>
                </div>

                <div x-show="katrolMode === 'linear'" class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="katrolTargetMin" class="{{ $labelCls }}">Target Nilai Min</label>
                        <input type="number" id="katrolTargetMin" min="0" max="100" step="0.5" x-model="katrolTargetMin" @input="katrolPreview = null" class="{{ $field }} font-mono font-bold">
                    </div>
                    <div>
                        <label for="katrolTargetMax" class="{{ $labelCls }}">Target Nilai Max</label>
                        <input type="number" id="katrolTargetMax" min="0" max="100" step="0.5" x-model="katrolTargetMax" @input="katrolPreview = null" class="{{ $field }} font-mono font-bold">
                    </div>
                </div>

                <div x-show="katrolMode === 'tambah' || katrolMode === 'minimal'">
                    <label for="katrolNilai" class="{{ $labelCls }}">
                        <span x-text="katrolMode === 'tambah' ? 'Poin tambahan (0–100)' : 'Nilai minimal (0–100)'"></span>
                    </label>
                    <input type="number" id="katrolNilai" min="0" max="100" step="0.5" x-model="katrolNilai" @input="katrolPreview = null" class="{{ $field }} font-mono font-bold">
                </div>

                <div x-show="katrolMode !== 'reset'">
                    <label for="katrolAlasan" class="{{ $labelCls }}">Alasan / Catatan Kebijakan (opsional)</label>
                    <input type="text" id="katrolAlasan" maxlength="140" x-model="katrolAlasan"
                           placeholder="Mis. Tingkat kesukaran soal tinggi, rata-rata kelas rendah"
                           class="{{ $field }}">
                </div>

                <div x-show="katrolMode !== 'reset'" class="space-y-2 rounded-xl border border-line bg-surface-muted/50 p-3">
                    <label class="flex items-center gap-2 text-xs font-medium text-ink-strong">
                        <input type="checkbox" x-model="katrolBelumTuntas" @change="katrolPreview = null" class="rounded border-line text-primary focus:ring-primary">
                        Hanya peserta yang nilai <strong>dasarnya</strong> di bawah KKM {{ $angka($kkm) }}
                        <span x-show="katrolMode === 'tambah'" class="text-[10px] text-ink-muted">(dijepit maks. KKM)</span>
                    </label>

                    <label class="flex items-center gap-2 text-xs font-medium text-ink-strong">
                        <input type="checkbox" x-model="katrolKecualikanPelanggar" @change="katrolPreview = null" class="rounded border-line text-primary focus:ring-primary">
                        Kecualikan peserta dengan catatan pelanggaran ujian
                    </label>

                    @if ($filter['kelas'] !== '')
                        <label class="flex items-center gap-2 text-xs font-medium text-ink-strong">
                            <input type="checkbox" x-model="katrolHanyaKelas" @change="katrolPreview = null" class="rounded border-line text-primary focus:ring-primary">
                            Hanya kelas terfilter ({{ $kelasOpsi->firstWhere('id', (int) $filter['kelas'])?->name ?? 'Kelas terpilih' }})
                        </label>
                    @endif
                </div>

                {{-- Hasil Pratinjau --}}
                <div x-show="katrolPreview" x-cloak class="overflow-hidden rounded-xl border border-primary/30 bg-primary/5">
                    <div class="grid grid-cols-3 divide-x divide-line border-b border-line bg-surface-muted/70 text-center text-[11px]">
                        <div class="p-2">
                            <p class="text-ink-muted">Rata-Rata</p>
                            <p class="font-mono font-bold text-ink-strong">
                                <span x-text="katrolPreview?.avg_before"></span> → <span class="text-primary" x-text="katrolPreview?.avg_after"></span>
                            </p>
                        </div>
                        <div class="p-2">
                            <p class="text-ink-muted">Tuntas</p>
                            <p class="font-mono font-bold text-ink-strong">
                                <span x-text="katrolPreview?.tuntas_before"></span> → <span class="text-emerald-600" x-text="katrolPreview?.tuntas_after"></span>
                            </p>
                        </div>
                        <div class="p-2">
                            <p class="text-ink-muted">Peserta</p>
                            <p class="font-mono font-bold text-ink-strong" x-text="katrolPreview?.total"></p>
                        </div>
                    </div>
                    <div class="max-h-36 overflow-y-auto px-3 py-2 text-[11px]">
                        <template x-for="(s, idx) in (katrolPreview?.samples || [])" :key="idx">
                            <div class="flex items-center justify-between border-b border-line/60 py-1 last:border-0">
                                <span class="truncate pr-2 text-ink-strong" x-text="s.name"></span>
                                <span class="shrink-0 font-mono">
                                    <span class="text-ink-muted" x-text="s.raw"></span> →
                                    <strong class="text-primary" x-text="s.after"></strong>
                                    <span class="text-[10px] text-emerald-600" x-text="'(' + (s.poin >= 0 ? '+' : '') + s.poin + ')'"></span>
                                </span>
                            </div>
                        </template>
                    </div>
                </div>

                <p class="rounded-lg border border-line bg-surface-muted/70 p-3 text-[11px] leading-relaxed text-ink-muted">
                    Semua mode dihitung dari <strong>nilai dasar</strong> sehingga idempoten (tidak menumpuk poin). Mode <strong>Linear</strong> menjaga urutan peringkat asli siswa.
                </p>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                <x-admin::button type="button" variant="outline" size="sm" @click="katrolOpen = false">Batal</x-admin::button>
                <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-eye-line" @click="pratinjauKatrol()" x-bind:disabled="katrolPreviewLoading">
                    <span x-text="katrolPreviewLoading ? 'Memuat…' : 'Pratinjau'"></span>
                </x-admin::button>
                <x-admin::button type="button" variant="primary" size="sm" icon="ri ri-check-line" @click="simpanKatrol()"
                                 x-bind:disabled="katrolSaving || ({{ $jumlahPerluKoreksi }} > 0 && katrolMode !== 'reset')">
                    <span x-text="katrolSaving ? 'Menerapkan…' : 'Terapkan Katrol'"></span>
                </x-admin::button>
            </div>
        </div>
    </div>
@endif

{{-- ── Rekap per mapel & kelas ─────────────────────────────────────────────── --}}
@if ($selectedSchedule)
<div x-show="activeTab === 'rekap'" x-cloak>
@else
<div>
@endif
<x-admin::card class="min-w-0 overflow-hidden" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3">
        <div class="flex items-center gap-2">
            <i class="ri ri-table-line text-primary-600"></i>
            <h4 class="m-0 text-sm font-bold text-ink-strong">Nilai Per Mapel &amp; Kelas</h4>
        </div>
        <p class="m-0 text-xs text-ink-muted">
            Agregat seluruh jadwal dalam lingkup Anda{{ $filter['mapel'] !== '' || $filter['kelas'] !== '' ? ' (mengikuti filter mapel/kelas)' : '' }}.
        </p>
    </div>
    <div class="w-full min-w-0 overflow-x-auto">
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                    <th class="px-4 py-2.5">Mata Pelajaran</th>
                    <th class="whitespace-nowrap px-3 py-2.5">Kelas</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Jadwal</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Peserta</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Rata-Rata</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Tertinggi</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Terendah</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Tuntas</th>
                    <th class="whitespace-nowrap px-3 py-2.5 text-center">Belum</th>
                    <th class="whitespace-nowrap px-4 py-2.5 text-center">% Tuntas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($rekap as $r)
                    <tr class="transition-colors hover:bg-surface-muted/60">
                        <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $r->mapel }}</td>
                        <td class="px-3 py-2.5 text-ink-muted">{{ $r->kelas }}</td>
                        <td class="px-3 py-2.5 text-center font-mono">{{ $r->jadwal }}</td>
                        <td class="px-3 py-2.5 text-center font-mono">{{ $r->peserta }}</td>
                        <td class="px-3 py-2.5 text-center font-mono font-semibold text-ink-strong">{{ $angka($r->rata) }}</td>
                        <td class="px-3 py-2.5 text-center font-mono text-emerald-600 dark:text-emerald-400">{{ $angka($r->tertinggi) }}</td>
                        <td class="px-3 py-2.5 text-center font-mono text-rose-600 dark:text-rose-400">{{ $angka($r->terendah) }}</td>
                        <td class="px-3 py-2.5 text-center font-mono">{{ $r->tuntas }}</td>
                        <td class="px-3 py-2.5 text-center font-mono">{{ $r->belum }}</td>
                        <td class="px-4 py-2.5 text-center">
                            <div class="inline-flex items-center gap-2">
                                <div class="hidden h-1.5 w-16 overflow-hidden rounded-full bg-surface-muted sm:block">
                                    <div class="h-full rounded-full {{ $r->persen_tuntas >= 75 ? 'bg-emerald-500' : 'bg-amber-500' }}"
                                         style="width: {{ min(100, max(0, (float) $r->persen_tuntas)) }}%"></div>
                                </div>
                                <span class="inline-flex min-w-[3.2rem] items-center justify-center rounded-full px-2 py-0.5 font-mono text-[11px] font-bold {{ $r->persen_tuntas >= 75 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' }}">
                                    {{ $r->persen_tuntas }}%
                                </span>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="py-12 text-center">
                            <i class="ri ri-table-line mb-2 block text-3xl text-slate-300"></i>
                            <p class="text-sm text-slate-500">Belum ada hasil ujian yang bisa direkap.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin::card>
</div>

</div>{{-- /x-data --}}

@push('scripts')
<script>
function gradeManager(scheduleId) {
    return {
        scheduleId,
        activeTab: 'hasil',
        calculating: false,
        katrolOpen: false,
        katrolSaving: false,
        katrolPreviewLoading: false,
        katrolPreview: null,
        katrolMode: 'linear',
        katrolNilai: 5,
        katrolTargetMin: {{ $selectedSchedule ? (float) $selectedSchedule->kkmEfektif() : 75 }},
        katrolTargetMax: 92,
        katrolBelumTuntas: false,
        katrolKecualikanPelanggar: true,
        katrolAlasan: '',
        katrolHanyaKelas: {{ $filter['kelas'] !== '' ? 'true' : 'false' }},
        kelasFilterId: @json($filter['kelas'] !== '' ? (int) $filter['kelas'] : null),

        payloadKatrol(preview = false) {
            return {
                mode: this.katrolMode,
                nilai: this.katrolMode === 'reset' ? 0 : parseFloat(this.katrolNilai || 0),
                target_min: parseFloat(this.katrolTargetMin || 0),
                target_max: parseFloat(this.katrolTargetMax || 0),
                hanya_belum_tuntas: this.katrolMode === 'reset' ? false : this.katrolBelumTuntas,
                kecualikan_pelanggar: this.katrolKecualikanPelanggar,
                kelas_id: this.katrolHanyaKelas ? this.kelasFilterId : null,
                alasan: this.katrolAlasan.trim() || null,
                preview
            };
        },

        async pratinjauKatrol() {
            if (!this.scheduleId) return;
            this.katrolPreviewLoading = true;
            try {
                const r = await fetch(`/cbt/grades/${this.scheduleId}/katrol`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify(this.payloadKatrol(true))
                });
                const d = await r.json();
                if (!r.ok) {
                    cbtToast('error', d.message || 'Pratinjau gagal.');
                    return;
                }
                this.katrolPreview = d.data;
            } catch (e) {
                cbtToast('error', 'Gagal: ' + e.message);
            } finally {
                this.katrolPreviewLoading = false;
            }
        },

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

            if ((mode === 'tambah' || mode === 'minimal') && !Number.isFinite(nilai)) {
                cbtToast('error', 'Isi angka 0–100 lebih dahulu.');
                return;
            }

            const pesan = mode === 'reset'
                ? 'Hapus katrol seluruh peserta pada lingkup ini? Nilai akhir kembali ke nilai dasar.'
                : (mode === 'linear'
                    ? `Terapkan katrol linear ke rentang ${this.katrolTargetMin}–${this.katrolTargetMax}?`
                    : (mode === 'akar'
                        ? 'Terapkan katrol kurva akar (√nilai × 10)?'
                        : (mode === 'tambah'
                            ? `Tambah ${nilai} poin pada nilai dasar${this.katrolBelumTuntas ? ' peserta di bawah KKM (maks. KKM)' : ''}?`
                            : `Naikkan nilai akhir minimal ${nilai}?`)));

            if (!await window.cbtConfirm(pesan, { okText: 'Ya, terapkan' })) return;

            this.katrolSaving = true;
            try {
                const r = await fetch(`/cbt/grades/${this.scheduleId}/katrol`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify(this.payloadKatrol(false))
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
