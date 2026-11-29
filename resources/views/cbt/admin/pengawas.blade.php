@extends('layouts.cbt_admin')
@section('title', 'Live Monitor Pengawas Ujian')
@section('page-title', 'Ruang Pengawas Ujian Realtime')
@section('page-icon', 'ri-briefcase-fill')
@section('page-subtitle', 'Pantau aktivitas peserta, tangani kendala login, dan tegakkan integritas ujian')

@section('content')
<div x-data="proctorMonitor({{ $selectedSchedule?->id ?? 'null' }}, '{{ $roomId }}', '{{ $sessionId }}')">


{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
    <div class="flex items-center gap-2.5 flex-wrap">
        <form method="GET" action="{{ route('cbt.admin.pengawas') }}" class="flex items-center gap-2">
            <input type="hidden" name="room_id" :value="roomId">
            <input type="hidden" name="session_id" :value="sessionId">
            <label for="schedule_id" class="text-xs font-semibold text-slate-600 dark:text-slate-300 whitespace-nowrap">Pilih Jadwal:</label>
            <select id="schedule_id" name="schedule_id" onchange="this.form.submit()" class="rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong focus:border-primary focus:ring-1 focus:ring-primary min-w-[220px]">
                @forelse ($schedules as $sch)
                    <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>
                        {{ $sch->title }} ({{ $sch->status }})
                    </option>
                @empty
                    <option value="">— Tidak ada jadwal aktif —</option>
                @endforelse
            </select>
        </form>

        <select x-model="roomId" @change="fetchMonitorData()" class="w-full sm:w-auto min-w-[150px] text-xs rounded-lg border border-line bg-surface py-1.5 px-3 text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" aria-label="Filter ruang">
            <option value="">Semua Ruang</option>
            @foreach ($rooms as $r)
                <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</option>
            @endforeach
        </select>

        <select x-model="sessionId" @change="fetchMonitorData()" class="w-full sm:w-auto min-w-[150px] text-xs rounded-lg border border-line bg-surface py-1.5 px-3 text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" aria-label="Filter sesi">
            <option value="">Semua Sesi</option>
            @foreach ($sessions as $ss)
                <option value="{{ $ss->id }}">{{ $ss->code }} — {{ $ss->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="flex items-center gap-2">
        <x-admin::button variant="outline" size="sm" icon="ri ri-refresh-line" x-bind:disabled="loading" @click="fetchMonitorData()">Segarkan</x-admin::button>
        <button type="button"
                class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full font-semibold px-3 py-1 text-xs transition cursor-pointer"
                :class="autoRefresh ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 border border-line'"
                @click="autoRefresh=!autoRefresh"
                :aria-pressed="autoRefresh ? 'true' : 'false'"
                aria-label="Jeda atau lanjutkan pembaruan otomatis">
            <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400'"></span>
            <span x-text="autoRefresh ? 'Live (5s)' : 'Pause'"></span>
        </button>
    </div>
</div>

@if (! $selectedSchedule)
    {{-- Empty state --}}
    <x-admin::card padding="p-10" class="text-center">
        <i class="ri ri-calendar-close-line text-4xl text-slate-300 mb-3 block"></i>
        @if ($scopeLimited)
            <p class="text-slate-500 text-sm">Anda belum ditugaskan sebagai pengawas ruang pada jadwal aktif. Hubungi panitia untuk pembagian pengawas ruang.</p>
        @else
            <p class="text-slate-500 text-sm">Belum ada Jadwal Ujian Aktif. Aktifkan jadwal melalui menu Jadwal Ujian.</p>
        @endif
    </x-admin::card>
@else
    @if ($scopeLimited)
        <p class="text-slate-500 mb-3 text-xs">
            <i class="ri ri-shield-keyhole-line"></i>
            Tampilan ini dibatasi pada ruang dan sesi sesuai pembagian pengawas Anda.
        </p>
    @endif
    {{-- ── Stat cards ──────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
        @foreach ([
            ['label'=>'Total Terdaftar', 'expr'=>"summary.total_registered",                                      'tone'=>'#1d4ed8','soft'=>'#dbeafe','icon'=>'ri-group-fill'],
            ['label'=>'Belum Mulai',     'expr'=>"summary.not_started",                                           'tone'=>'#475569','soft'=>'#e2e8f0','icon'=>'ri-timer-flash-line'],
            ['label'=>'Sedang Ujian',    'expr'=>"summary.in_progress",                                           'tone'=>'#0369a1','soft'=>'#e0f2fe','icon'=>'ri-computer-line'],
            ['label'=>'Selesai',         'expr'=>"summary.completed",                                             'tone'=>'#15803d','soft'=>'#dcfce7','icon'=>'ri-checkbox-circle-fill'],
            ['label'=>'Masalah/Kunci',   'expr'=>"issuesCount",                                                    'tone'=>'#b91c1c','soft'=>'#fee2e2','icon'=>'ri-error-warning-fill'],
        ] as $sc)
        <div class="p-3.5 rounded-xl border border-line bg-surface shadow-xs flex items-center gap-3">
            <span class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0" style="background:{{ $sc['soft'] }};color:{{ $sc['tone'] }};">
                <i class="ri {{ $sc['icon'] }}"></i>
            </span>
            <div class="min-w-0">
                <span class="font-bold text-slate-800 dark:text-slate-100 text-lg block leading-none" x-text="{{ $sc['expr'] }}">—</span>
                <span class="text-[0.72rem] text-slate-500 mt-1 block">{{ $sc['label'] }}</span>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Participant table ───────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Status Peserta — {{ $selectedSchedule?->title }}" icon="ri ri-briefcase-fill" padding="p-4" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="primary" class="font-mono">Token: {{ $selectedSchedule->token ?? 'NONE' }}</x-admin::badge>
        </x-slot:actions>
        <div class="flex items-center gap-2 mb-3">
            <div class="relative w-[240px]">
                <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                <input type="text" x-model="searchQuery" placeholder="Cari nama / NIS…" class="w-full pl-9 pr-3 py-1.5 text-xs rounded-lg border border-line bg-surface text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            </div>
        </div>
        <div class="overflow-x-auto -mx-4 mt-4">
            <table class="w-full border-collapse mb-0 text-xs">
                    <thead class="border-b border-line bg-surface-muted/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left w-[18%]">Peserta</th>
                            <th class="px-4 py-2.5 text-left w-[14%]">Status & Waktu</th>
                            <th class="px-4 py-2.5 text-left w-[18%]">Progres Soal</th>
                            <th class="px-4 py-2.5 text-center w-[10%]">Pelanggaran</th>
                            <th class="px-4 py-2.5 text-left w-[16%]">IP / Perangkat</th>
                            <th class="px-4 py-2.5 text-center w-[24%]">Aksi Pengawas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="p in filteredParticipants" :key="p.attempt_id">
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-2.5">
                                    <div class="font-bold text-slate-800 dark:text-slate-100 text-xs" x-text="p.student_name"></div>
                                    <div class="font-mono text-slate-400 text-[0.7rem]" x-text="'NIS: '+(p.nis||'-')"></div>
                                    <div class="text-slate-500 text-[0.68rem]" x-text="p.class_name||''"></div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-[0.7rem] font-semibold leading-tight ring-1 ring-inset"
                                          :class="p.status === 'in_progress'
                                              ? 'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400'
                                              : (p.status === 'completed'
                                                  ? 'bg-success-500/15 text-emerald-700 ring-success-500/25 dark:text-success-500'
                                                  : 'bg-danger-500/15 text-rose-700 ring-danger-500/25 dark:text-danger-500')"
                                          x-text="p.status"></span>
                                    <x-admin::badge variant="secondary" x-show="p.is_online">online</x-admin::badge>
                                    <div class="text-slate-500 mt-1 text-[0.7rem]" x-show="p.remaining_minutes!==null">
                                        Sisa: <strong x-text="p.remaining_minutes+' mnt'"></strong>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <div class="rounded-full overflow-hidden bg-slate-200 dark:bg-slate-700" style="width:80px;height:6px;">
                                            <div class="h-full rounded-full bg-primary"
                                                 :style="'width:'+((p.answered_count/(p.total_questions||1))*100)+'%'"></div>
                                        </div>
                                        <span class="font-mono font-semibold text-slate-700 dark:text-slate-300 text-[0.75rem]"
                                              x-text="p.answered_count+'/'+p.total_questions"></span>
                                    </div>
                                    <div class="text-[0.68rem] text-amber-600 dark:text-amber-400" x-show="p.doubtful_count>0">
                                        Ragu: <span x-text="p.doubtful_count"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-[0.7rem] font-semibold leading-tight ring-1 ring-inset"
                                          :class="p.violations_count > 0
                                              ? 'bg-danger-500/15 text-rose-700 ring-danger-500/25 dark:text-danger-500'
                                              : 'bg-ink/10 text-ink-muted ring-line-strong'"
                                          x-text="p.violations_count + 'x'"></span>
                                    <div class="font-mono mt-1 text-[0.66rem]" x-show="p.violations_count>0"
                                         :title="'ringan / sedang / berat'">
                                        <span class="text-lime-600" x-text="p.violations_ringan+'r'"></span>
                                        <span class="text-slate-400">/</span>
                                        <span class="text-amber-600" x-text="p.violations_sedang+'s'"></span>
                                        <span class="text-slate-400">/</span>
                                        <span class="text-red-700" x-text="p.violations_berat+'b'"></span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="font-mono text-slate-600 dark:text-slate-400 text-[0.72rem]" x-text="p.ip_address||'-'"></div>
                                    <div class="text-slate-400 overflow-hidden text-ellipsis whitespace-nowrap text-[0.68rem] max-w-[140px]" :title="p.user_agent" x-text="p.user_agent||'-'"></div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <div class="flex flex-wrap items-center justify-center gap-1">
                                        <template x-if="p.status!=='completed'">
                                            <div class="flex gap-1">
                                                <button @click="resetLogin(p.attempt_id,p.student_name)"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-700 text-xs font-semibold hover:bg-amber-100 transition" title="Reset sesi login">
                                                    <i class="ri ri-refresh-line"></i> Reset
                                                </button>
                                                <button @click="addTime(p.attempt_id,p.student_name)"
                                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-primary/30 bg-primary/5 text-primary text-xs font-semibold hover:bg-primary/10 transition" title="Tambah waktu">
                                                    +waktu
                                                </button>
                                                @if ($canManageTimer)
                                                    <button @click="openResetTimer(p.attempt_id,p.student_name)"
                                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-line bg-surface text-slate-500 hover:text-primary hover:border-primary/40 hover:bg-primary/5 transition" title="Reset waktu pengerjaan">
                                                        <i class="ri ri-timer-line"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </template>
                                        <template x-if="p.status==='blocked'">
                                            <button @click="unblock(p.attempt_id,p.student_name)"
                                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100 transition" title="Buka kunci ujian">
                                                <i class="ri ri-lock-unlock-fill"></i>
                                            </button>
                                        </template>
                                        <template x-if="p.status==='in_progress'||p.status==='blocked'">
                                            <button @click="forceFinish(p.attempt_id,p.student_name)"
                                                    class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 transition" title="Paksa selesai">
                                                <i class="ri ri-stop-fill"></i>
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredParticipants.length===0">
                            <td colspan="6">
                                <div class="py-8 text-center text-slate-400">
                                    <i class="ri ri-group-line text-3xl block mb-2"></i>
                                    <p class="text-sm">Tidak ada data peserta atau belum ada yang memulai ujian.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-admin::card>

    {{-- ── Belum mulai ujian (port CI4 getSiswaBelumUjian) ────────────────────── --}}
    <x-admin::card title="Belum Mulai Ujian" icon="ri ri-timer-flash-line" class="mt-3">
        <x-slot:actions>
            <x-admin::badge variant="secondary" size="xs" x-text="notStarted.length+' siswa'" />
        </x-slot:actions>
        <button @click="showBelumUjian=!showBelumUjian" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-line bg-surface text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                x-text="showBelumUjian ? 'Sembunyikan' : 'Tampilkan'"></button>
        <div class="overflow-x-auto mt-3" x-show="showBelumUjian">
            <table class="w-full border-collapse mb-0 text-xs">
                    <thead class="border-b border-line bg-surface-muted/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-2.5 text-left">No. Peserta</th>
                            <th class="px-4 py-2.5 text-left">Nama</th>
                            <th class="px-4 py-2.5 text-left">NIS</th>
                            <th class="px-4 py-2.5 text-left">Kelas</th>
                            <th class="px-4 py-2.5 text-left">Ruang</th>
                            <th class="px-4 py-2.5 text-left">Sesi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        <template x-for="s in filteredNotStarted" :key="s.student_id">
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-2 font-mono" x-text="s.participant_number||'-'"></td>
                                <td class="px-4 py-2 font-bold text-slate-800 dark:text-slate-100" x-text="s.student_name"></td>
                                <td class="px-4 py-2 font-mono text-slate-500" x-text="s.nis||'-'"></td>
                                <td class="px-4 py-2" x-text="s.class_name||'-'"></td>
                                <td class="px-4 py-2" x-text="s.room_name||'-'"></td>
                                <td class="px-4 py-2" x-text="s.session_name||'-'"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredNotStarted.length===0">
                            <td colspan="6">
                                <div class="py-6 text-center text-slate-400">
                                    <i class="ri ri-checkbox-circle-line text-3xl block mb-2"></i>
                                    <p class="text-sm" x-text="notStarted.length===0
                                        ? 'Semua peserta yang terdata sudah memulai ujian, atau bank soal belum punya cakupan kelas.'
                                        : 'Tidak ditemukan untuk kata kunci pencarian.'"></p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-admin::card>
@endif

{{-- ── Ringkasan live lintas jadwal (port CI4 getLiveStats) ────────────────── --}}
<x-admin::card title="Ringkasan Pelaksanaan" icon="ri ri-line-chart-line" class="mt-3">
    <x-slot:actions>
        <x-admin::badge variant="secondary" x-show="liveEtag">cache 304</x-admin::badge>
    </x-slot:actions>
    <div class="flex items-center gap-2 mb-3">
        <span class="text-xs text-slate-600 dark:text-slate-400">Tanggal:</span>
        <input type="date" x-model="liveTanggal" @change="liveEtag=null; fetchLiveStats()"
               class="w-auto rounded-lg border border-line bg-surface py-1 px-2 text-xs text-ink-strong focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" aria-label="Tanggal ringkasan">
        <x-admin::button variant="outline" size="sm" @click="fetchLiveStats()" x-text="livePolling ? 'Pantau: ON' : 'Pantau: OFF'" />
    </div>
    <div class="overflow-x-auto -mx-4">
        <table class="w-full border-collapse mb-0 text-xs">
                <thead class="border-b border-line bg-surface-muted/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Jadwal</th>
                        <th class="px-4 py-2.5 text-center">Terdaftar</th>
                        <th class="px-4 py-2.5 text-center">Sedang</th>
                        <th class="px-4 py-2.5 text-center">Selesai</th>
                        <th class="px-4 py-2.5 text-center">Belum</th>
                        <th class="px-4 py-2.5 text-center">Kunci</th>
                        <th class="px-4 py-2.5 text-left w-[150px]">Progres</th>
                        <th class="px-4 py-2.5 text-center">Sisa waktu terlama</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-for="j in liveJadwal" :key="j.schedule_id">
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-slate-800 dark:text-slate-100" x-text="j.title"></div>
                                <div class="text-slate-400 text-[0.68rem]"
                                     x-text="(j.mapel||'-')+' • '+fmtJam(j.start_time)+'–'+fmtJam(j.end_time)+(j.expired?' • lewat':'')"></div>
                            </td>
                            <td class="px-4 py-2.5 text-center font-mono" x-text="j.terdaftar"></td>
                            <td class="px-4 py-2.5 text-center font-mono text-sky-700 dark:text-sky-400" x-text="j.sedang"></td>
                            <td class="px-4 py-2.5 text-center font-mono text-emerald-700 dark:text-emerald-400" x-text="j.selesai"></td>
                            <td class="px-4 py-2.5 text-center font-mono text-slate-500" x-text="j.belum"></td>
                            <td class="px-4 py-2.5 text-center font-mono text-red-700 dark:text-red-400" x-text="j.diblokir"></td>
                            <td class="px-4 py-2.5">
                                <div class="rounded-full overflow-hidden bg-slate-200 dark:bg-slate-700" style="height:6px;">
                                    <div class="h-full rounded-full bg-primary"
                                         :style="'width:'+j.pct_selesai+'%'"></div>
                                </div>
                                <div class="text-slate-400 text-end text-[0.65rem]" x-text="j.pct_selesai+'%'"></div>
                            </td>
                            <td class="px-4 py-2.5 text-center font-mono text-[0.72rem]" x-text="formatSisaWaktu(j.sisa_waktu_terlama_detik)"></td>
                        </tr>
                    </template>
                    <tr x-show="liveJadwal.length===0">
                        <td colspan="8">
                            <div class="py-6 text-center text-slate-400">
                                <i class="ri ri-inbox-line text-3xl block mb-2"></i>
                                <p class="text-sm">Tidak ada jadwal ujian pada tanggal tersebut (atau Anda belum ditugaskan).</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-admin::card>

{{-- ── Modal reset waktu (satu-satunya cara admin/panitia mengatur ulang timer) ── --}}
<div x-show="timerTarget" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="timerTarget=null">
    <x-admin::modal id="modalResetTimer" title="Reset Waktu Pengerjaan" header-icon="ri ri-timer-line" open="timerTarget" dismiss="timerTarget = null">
        <x-slot:body>
            <p class="font-bold text-slate-800" x-text="timerNama"></p>
            <p class="text-slate-500 text-xs mt-1">
                Jawaban yang sudah tersimpan tidak dihapus. Timer memakai durasi penuh jadwal dari sekarang.
            </p>
            <label class="text-xs font-semibold text-slate-600 mb-1 block">Alasan (wajib)</label>
            <textarea x-model="timerAlasan" rows="2" class="w-full rounded-lg border border-line bg-surface py-1.5 pl-2.5 pr-3 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" placeholder="Contoh: server mati 40 menit."></textarea>
            <div class="flex items-center gap-2 mt-2">
                <input type="checkbox" id="timerResetPelanggaran" x-model="timerResetPelanggaran" class="w-4 h-4 rounded border-line text-primary focus:ring-primary">
                <label for="timerResetPelanggaran" class="text-sm text-slate-600">Sekaligus nolkan hitungan pelanggaran</label>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="timerTarget=null">Batal</x-admin::button>
            <x-admin::button variant="primary" size="sm" @click="submitResetTimer()" x-bind:disabled="timerLoading" x-text="timerLoading ? 'Memproses…' : 'Reset waktu'" />
        </x-slot:footer>
    </x-admin::modal>
</div>

</div>{{-- /x-data --}}

@push('styles')
<style>
[x-cloak] { display: none !important; }
@keyframes spin { to { transform: rotate(360deg); } }
.spin-icon { animation: spin .7s linear infinite; }
</style>
@endpush

@push('scripts')
@php
    // Nama rute diverifikasi saat render — salah ketik langsung terlihat di test HTTP,
    // bukan saat pengawas menekan tombol di tengah ujian berjalan.
    $endpoints = [
        'liveStats' => route('cbt.proctor.live_stats'),
        'monitor' => route('cbt.proctor.monitor', ['scheduleId' => '__ID__']),
        'resetLogin' => route('cbt.proctor.reset_login', ['attemptId' => '__ID__']),
        'addTime' => route('cbt.proctor.add_time', ['attemptId' => '__ID__']),
        'resetTimer' => route('cbt.proctor.reset_timer', ['attemptId' => '__ID__']),
        'unblock' => route('cbt.proctor.unblock', ['attemptId' => '__ID__']),
        'forceFinish' => route('cbt.proctor.force_finish', ['attemptId' => '__ID__']),
    ];
@endphp
<script>
const MONITOR_EP = @json($endpoints);
const monitorUrl = (key, id) => MONITOR_EP[key].replace('__ID__', id);

function proctorMonitor(scheduleId, roomId = '', sessionId = '') {
    return {
        scheduleId,
        roomId,
        sessionId,
        loading: false,
        autoRefresh: true,
        searchQuery: '',
        showBelumUjian: true,
        participants: [],
        notStarted: [],
        summary: {
            total_registered: 0,
            total_participants: 0,
            in_progress: 0,
            completed: 0,
            blocked: 0,
            not_started: 0
        },
        intervalId: null,
        liveInterval: null,
        liveJadwal: [],
        liveTanggal: '{{ now()->toDateString() }}',
        liveEtag: null,
        livePolling: true,
        timerTarget: null,
        timerNama: '',
        timerAlasan: '',
        timerResetPelanggaran: false,
        timerLoading: false,

        init() {
            if (this.scheduleId) {
                this.fetchMonitorData();
                this.intervalId = setInterval(() => { if (this.autoRefresh) this.fetchMonitorData(); }, 5000);
            }
            this.fetchLiveStats();
            this.liveInterval = setInterval(() => { if (this.livePolling) this.fetchLiveStats(); }, 30000);
        },

        destroy() {
            if (this.intervalId) clearInterval(this.intervalId);
            if (this.liveInterval) clearInterval(this.liveInterval);
        },

        get issuesCount() {
            return this.participants.filter(p => p.status === 'blocked' || p.violations_count > 0).length;
        },

        get filteredParticipants() {
            if (!this.searchQuery) return this.participants;
            const q = this.searchQuery.toLowerCase();
            return this.participants.filter(p =>
                (p.student_name || '').toLowerCase().includes(q) ||
                (p.nis || '').toLowerCase().includes(q) ||
                (p.participant_number || '').toLowerCase().includes(q)
            );
        },

        get filteredNotStarted() {
            if (!this.searchQuery) return this.notStarted;
            const q = this.searchQuery.toLowerCase();
            return this.notStarted.filter(s =>
                (s.student_name || '').toLowerCase().includes(q) ||
                (s.nis || '').toLowerCase().includes(q) ||
                (s.participant_number || '').toLowerCase().includes(q)
            );
        },

        async fetchMonitorData() {
            if (!this.scheduleId) return;
            this.loading = true;
            try {
                const qs = new URLSearchParams();
                if (this.roomId) qs.set('room_id', this.roomId);
                if (this.sessionId) qs.set('session_id', this.sessionId);
                const url = monitorUrl('monitor', this.scheduleId) + (qs.toString() ? `?${qs}` : '');
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (r.ok) {
                    const d = await r.json();
                    this.participants = d.participants || [];
                    this.notStarted = d.not_started || [];
                    this.summary = { ...this.summary, ...(d.summary || {}) };
                }
            } catch(e) { console.error(e); } finally { this.loading = false; }
        },

        // Mengembalikan { ok, message } — pesan error validasi tidak boleh tampil sebagai sukses.
        async _post(url, body={}) {
            let d = {};
            try {
                const r = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept':'application/json' },
                    body: JSON.stringify(body)
                });
                d = await r.json();
                if (r.ok && d.success) return { ok: true, message: d.message || 'Aksi berhasil.' };
                const first = d.errors ? Object.values(d.errors)[0][0] : null;
                return { ok: false, message: first || d.message || 'Aksi gagal.' };
            } catch(e) {
                return { ok: false, message: 'Terjadi kesalahan jaringan.' };
            }
        },

        async resetLogin(id, name) {
            const reason = await window.cbtPrompt(`Alasan reset sesi login untuk ${name}?`, {
                title: 'Reset Sesi Login',
                defaultValue: 'Peserta ganti perangkat / gagal login',
                okText: 'Reset Sesi',
            });
            if (reason === null) return;
            const res = await this._post(monitorUrl('resetLogin', id), { reason: reason.trim() || 'Reset sesi oleh pengawas' });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        async addTime(id, name) {
            const m = await window.cbtPrompt(`Tambah berapa menit untuk ${name}?`, {
                title: 'Tambah Waktu Ujian',
                inputType: 'number',
                defaultValue: '15',
                okText: 'Tambah Waktu',
            });
            if (!m || isNaN(m)) return;
            const res = await this._post(monitorUrl('addTime', id), {
                minutes: parseInt(m, 10),
                reason: 'Kompensasi pengawas'
            });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        async unblock(id, name) {
            if (!await window.cbtConfirm(`Buka kunci ujian untuk ${name}?`, { okText: 'Ya, buka' })) return;
            // Hitungan pelanggaran dipertahankan sebagai bukti; pengawas yang ingin
            // memulainya dari nol melakukannya lewat aksi Reset Waktu.
            const res = await this._post(monitorUrl('unblock', id), {
                reason: 'Dibuka oleh pengawas',
                reset_violations: false
            });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        async forceFinish(id, name) {
            if (!await window.cbtConfirm(`Paksa selesaikan ujian ${name}?`, { okText: 'Ya, selesaikan' })) return;
            const res = await this._post(monitorUrl('forceFinish', id), { reason: 'Diselesaikan paksa oleh pengawas' });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        openResetTimer(id, name) {
            this.timerTarget = id;
            this.timerNama = name;
            this.timerAlasan = '';
            this.timerResetPelanggaran = false;
        },

        async submitResetTimer() {
            if (!this.timerAlasan.trim()) {
                cbtToast('error', 'Alasan reset waktu wajib diisi.');
                return;
            }
            this.timerLoading = true;
            const res = await this._post(monitorUrl('resetTimer', this.timerTarget), {
                reason: this.timerAlasan.trim(),
                reset_violations: this.timerResetPelanggaran
            });
            this.timerLoading = false;
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) {
                this.timerTarget = null;
                this.fetchMonitorData();
            }
        },

        // Ringkasan lintas jadwal memakai ETag: selama tidak ada perubahan, server
        // menjawab 304 tanpa body sehingga monitor berlama-lama tetap murah.
        async fetchLiveStats() {
            const qs = new URLSearchParams({ tanggal: this.liveTanggal });
            const headers = { 'Accept': 'application/json' };
            if (this.liveEtag) headers['If-None-Match'] = this.liveEtag;

            try {
                const r = await fetch(`${MONITOR_EP.liveStats}?${qs}`, { headers });
                const etag = r.headers.get('ETag');
                if (etag) this.liveEtag = etag;
                if (r.status === 304) return;
                if (r.ok) {
                    const d = await r.json();
                    this.liveJadwal = d.jadwal || [];
                }
            } catch(e) { console.error(e); }
        },

        formatSisaWaktu(detik) {
            if (!detik || detik <= 0) return '—';
            const j = Math.floor(detik / 3600);
            const m = Math.floor((detik % 3600) / 60);
            return j > 0 ? `${j} jam ${m} mnt` : `${m} mnt`;
        },

        fmtJam(iso) {
            if (!iso) return '-';
            const d = new Date(iso);
            return Number.isNaN(d.getTime())
                ? String(iso).slice(11, 16)
                : d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
    };
}
</script>
@endpush
@endsection
