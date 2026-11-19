@extends('layouts.cbt_admin')
@section('title', 'Live Monitor Pengawas Ujian')
@section('page-title', 'Ruang Pengawas Ujian Realtime')
@section('page-icon', 'bi-briefcase-fill')
@section('page-subtitle', 'Pantau aktivitas peserta, tangani kendala login, dan tegakkan integritas ujian')

@section('content')
<div x-data="proctorMonitor({{ $selectedSchedule?->id ?? 'null' }}, '{{ $roomId }}', '{{ $sessionId }}')">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3">
    <div class="flex items-center gap-2 flex-wrap">
        <form method="GET" action="{{ route('cbt.admin.pengawas') }}" class="flex items-center gap-2">
            <input type="hidden" name="room_id" :value="roomId">
            <input type="hidden" name="session_id" :value="sessionId">
            <label for="schedule_id" class="form-label mb-0 font-bold text-slate-700" style="font-size:.8rem;white-space:nowrap;">Pilih Jadwal:</label>
            <select id="schedule_id" name="schedule_id" onchange="this.form.submit()" class="form-select form-select-sm" style="min-width:220px;">
                @forelse ($schedules as $sch)
                    <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>
                        {{ $sch->title }} ({{ $sch->status }})
                    </option>
                @empty
                    <option value="">— Tidak ada jadwal aktif —</option>
                @endforelse
            </select>
        </form>

        <select x-model="roomId" @change="fetchMonitorData()" class="form-select form-select-sm" style="min-width:150px;" aria-label="Filter ruang">
            <option value="">Semua Ruang</option>
            @foreach ($rooms as $r)
                <option value="{{ $r->id }}">{{ $r->code }} — {{ $r->name }}</option>
            @endforeach
        </select>

        <select x-model="sessionId" @change="fetchMonitorData()" class="form-select form-select-sm" style="min-width:150px;" aria-label="Filter sesi">
            <option value="">Semua Sesi</option>
            @foreach ($sessions as $ss)
                <option value="{{ $ss->id }}">{{ $ss->code }} — {{ $ss->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="flex items-center gap-2">
        <button @click="fetchMonitorData()" :disabled="loading"
                class="btn btn-sm btn-outline-secondary inline-flex items-center gap-1">
            <i class="bi bi-arrow-repeat" :class="loading ? 'spin-icon' : ''"></i> Segarkan
        </button>
        <span class="cbt-badge"
              :class="autoRefresh ? 'cbt-badge-success' : 'cbt-badge-secondary'"
              style="cursor:pointer;" @click="autoRefresh=!autoRefresh">
            <span x-text="autoRefresh ? '⬤ Live (5s)' : '⏸ Pause'"></span>
        </span>
    </div>
</div>

@if (! $selectedSchedule)
    {{-- Empty state --}}
    <div class="cbt-card">
        <div class="empty-state py-5">
            <i class="bi bi-calendar-x"></i>
            @if ($scopeLimited)
                <p>Anda belum ditugaskan sebagai pengawas ruang pada jadwal aktif. Hubungi panitia untuk pembagian pengawas ruang.</p>
            @else
                <p>Belum ada Jadwal Ujian Aktif. Aktifkan jadwal melalui menu Jadwal Ujian.</p>
            @endif
        </div>
    </div>
@else
    @if ($scopeLimited)
        <p class="text-slate-500 mb-3" style="font-size:.75rem;">
            <i class="bi bi-shield-lock"></i>
            Tampilan ini dibatasi pada ruang dan sesi sesuai pembagian pengawas Anda.
        </p>
    @endif
    {{-- ── Stat cards ──────────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-3">
        @foreach ([
            ['label'=>'Total Terdaftar', 'expr'=>"summary.total_registered",                                      'color'=>'#1d4ed8','bg'=>'#dbeafe','icon'=>'bi-people-fill'],
            ['label'=>'Belum Mulai',     'expr'=>"summary.not_started",                                           'color'=>'#475569','bg'=>'#e2e8f0','icon'=>'bi-hourglass-split'],
            ['label'=>'Sedang Ujian',    'expr'=>"summary.in_progress",                                           'color'=>'#0369a1','bg'=>'#e0f2fe','icon'=>'bi-pc-display'],
            ['label'=>'Selesai',         'expr'=>"summary.completed",                                             'color'=>'#15803d','bg'=>'#dcfce7','icon'=>'bi-check-circle-fill'],
            ['label'=>'Masalah/Kunci',   'expr'=>"issuesCount",                                                    'color'=>'#b91c1c','bg'=>'#fee2e2','icon'=>'bi-exclamation-triangle-fill'],
        ] as $sc)
        <div>
            <div class="cbt-card flex items-center gap-3 p-3">
                <div class="rounded-lg flex items-center justify-center shrink-0"
                     style="width:40px;height:40px;background:{{ $sc['bg'] }};color:{{ $sc['color'] }};font-size:1.15rem;">
                    <i class="bi {{ $sc['icon'] }}"></i>
                </div>
                <div>
                    <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">{{ $sc['label'] }}</p>
                    <p class="font-black mb-0" style="font-size:1.35rem;color:{{ $sc['color'] }};" x-text="{{ $sc['expr'] }}">—</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ── Participant table ───────────────────────────────────────────────────── --}}
    <div class="cbt-card border-primary">
        <div class="cbt-card-header">
            <h4 class="card-title">
                <i class="bi bi-briefcase-fill"></i>
                Daftar Status Peserta — {{ $selectedSchedule->title }}
                <span class="cbt-badge cbt-badge-indigo font-mono ms-2">Token: {{ $selectedSchedule->token ?? 'NONE' }}</span>
            </h4>
            <div class="input-group input-group-sm" style="width:220px;">
                <span class="input-group-text bg-white border-e-0"><i class="bi bi-search text-slate-400"></i></span>
                <input type="text" x-model="searchQuery" placeholder="Cari nama / NIS…" class="form-control border-s-0 ps-0">
            </div>
        </div>
        <div class="cbt-card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width:18%">Peserta</th>
                            <th style="width:14%">Status & Waktu</th>
                            <th style="width:18%">Progres Soal</th>
                            <th class="text-center" style="width:10%">Pelanggaran</th>
                            <th style="width:16%">IP / Perangkat</th>
                            <th class="text-center pe-4" style="width:24%">Aksi Pengawas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="p in filteredParticipants" :key="p.attempt_id">
                            <tr>
                                <td class="ps-4">
                                    <div class="font-bold text-slate-800" x-text="p.student_name"></div>
                                    <div class="font-mono text-slate-400" style="font-size:.7rem;" x-text="'NIS: '+(p.nis||'-')"></div>
                                    <div class="text-slate-500" style="font-size:.68rem;" x-text="p.class_name||''"></div>
                                </td>
                                <td>
                                    <span class="cbt-badge"
                                          :class="{
                                              'cbt-badge-primary': p.status==='in_progress',
                                              'cbt-badge-success': p.status==='completed',
                                              'cbt-badge-danger':  p.status==='blocked'
                                          }"
                                          x-text="p.status">
                                    </span>
                                    <span class="cbt-badge cbt-badge-secondary" x-show="p.is_online">online</span>
                                    <div class="text-slate-500 mt-1" style="font-size:.7rem;" x-show="p.remaining_minutes!==null">
                                        Sisa: <strong x-text="p.remaining_minutes+' mnt'"></strong>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <div class="rounded-full overflow-hidden" style="width:80px;height:6px;background:#e2e8f0;">
                                            <div class="h-full rounded-full" style="background:var(--cbt-blue-light);"
                                                 :style="'width:'+((p.answered_count/(p.total_questions||1))*100)+'%'"></div>
                                        </div>
                                        <span class="font-mono font-semibold text-slate-700" style="font-size:.75rem;"
                                              x-text="p.answered_count+'/'+p.total_questions"></span>
                                    </div>
                                    <div style="font-size:.68rem;color:#d97706;" x-show="p.doubtful_count>0">
                                        Ragu: <span x-text="p.doubtful_count"></span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="cbt-badge"
                                          :class="p.violations_count>0 ? 'cbt-badge-danger' : 'cbt-badge-secondary'"
                                          x-text="p.violations_count+'x'"></span>
                                    <div class="font-mono mt-1" style="font-size:.66rem;" x-show="p.violations_count>0"
                                         :title="'ringan / sedang / berat'">
                                        <span style="color:#65a30d;" x-text="p.violations_ringan+'r'"></span>
                                        <span class="text-slate-400">/</span>
                                        <span style="color:#d97706;" x-text="p.violations_sedang+'s'"></span>
                                        <span class="text-slate-400">/</span>
                                        <span style="color:#b91c1c;" x-text="p.violations_berat+'b'"></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="font-mono text-slate-600" style="font-size:.72rem;" x-text="p.ip_address||'-'"></div>
                                    <div class="text-slate-400 overflow-hidden text-ellipsis whitespace-nowrap" style="font-size:.68rem;max-width:140px;" :title="p.user_agent" x-text="p.user_agent||'-'"></div>
                                </td>
                                <td class="text-center pe-4">
                                    <div class="btn-action-group">
                                        <template x-if="p.status!=='completed'">
                                            <div class="btn-action-group">
                                                <button @click="resetLogin(p.attempt_id,p.student_name)"
                                                        class="btn btn-sm btn-outline-warning" title="Reset sesi login">
                                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                                </button>
                                                <button @click="addTime(p.attempt_id,p.student_name)"
                                                        class="btn btn-sm btn-outline-primary" title="Tambah waktu">
                                                    +waktu
                                                </button>
                                                @if ($canManageTimer)
                                                    <button @click="openResetTimer(p.attempt_id,p.student_name)"
                                                            class="btn btn-sm btn-outline-dark" title="Reset waktu pengerjaan">
                                                        <i class="bi bi-stopwatch"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </template>
                                        <template x-if="p.status==='blocked'">
                                            <button @click="unblock(p.attempt_id,p.student_name)"
                                                    class="btn btn-sm btn-outline-success" title="Buka kunci ujian">
                                                <i class="bi bi-unlock-fill"></i>
                                            </button>
                                        </template>
                                        <template x-if="p.status==='in_progress'||p.status==='blocked'">
                                            <button @click="forceFinish(p.attempt_id,p.student_name)"
                                                    class="btn btn-sm btn-outline-danger" title="Paksa selesai">
                                                <i class="bi bi-stop-fill"></i>
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredParticipants.length===0">
                            <td colspan="6">
                                <div class="empty-state"><i class="bi bi-people"></i><p>Tidak ada data peserta atau belum ada yang memulai ujian.</p></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ── Belum mulai ujian (port CI4 getSiswaBelumUjian) ────────────────────── --}}
    <div class="cbt-card mt-3">
        <div class="cbt-card-header">
            <h4 class="card-title">
                <i class="bi bi-hourglass-split"></i>
                Belum Mulai Ujian
                <span class="cbt-badge cbt-badge-secondary ms-2" x-text="notStarted.length+' siswa'"></span>
            </h4>
            <button @click="showBelumUjian=!showBelumUjian" class="btn btn-sm btn-outline-secondary"
                    x-text="showBelumUjian ? 'Sembunyikan' : 'Tampilkan'"></button>
        </div>
        <div class="cbt-card-body p-0" x-show="showBelumUjian">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">No. Peserta</th>
                            <th>Nama</th>
                            <th>NIS</th>
                            <th>Kelas</th>
                            <th>Ruang</th>
                            <th class="pe-4">Sesi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="s in filteredNotStarted" :key="s.student_id">
                            <tr>
                                <td class="ps-4 font-mono" x-text="s.participant_number||'-'"></td>
                                <td class="font-bold text-slate-800" x-text="s.student_name"></td>
                                <td class="font-mono text-slate-500" x-text="s.nis||'-'"></td>
                                <td x-text="s.class_name||'-'"></td>
                                <td x-text="s.room_name||'-'"></td>
                                <td class="pe-4" x-text="s.session_name||'-'"></td>
                            </tr>
                        </template>
                        <tr x-show="filteredNotStarted.length===0">
                            <td colspan="6">
                                <div class="empty-state py-4">
                                    <i class="bi bi-check2-circle"></i>
                                    <p x-text="notStarted.length===0
                                        ? 'Semua peserta yang terdata sudah memulai ujian, atau bank soal belum punya cakupan kelas.'
                                        : 'Tidak ditemukan untuk kata kunci pencarian.'"></p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

{{-- ── Ringkasan live lintas jadwal (port CI4 getLiveStats) ────────────────── --}}
<div class="cbt-card mt-3">
    <div class="cbt-card-header">
        <h4 class="card-title">
            <i class="bi bi-graph-up-arrow"></i>
            Ringkasan Pelaksanaan — <span x-text="liveTanggal"></span>
            <span class="cbt-badge cbt-badge-secondary ms-2" x-show="liveEtag">cache 304</span>
        </h4>
        <div class="d-flex items-center gap-2">
            <input type="date" x-model="liveTanggal" @change="liveEtag=null; fetchLiveStats()"
                   class="form-control form-control-sm" style="width:auto;" aria-label="Tanggal ringkasan">
            <button @click="fetchLiveStats()" class="btn btn-sm btn-outline-secondary"
                    x-text="livePolling ? 'Pantau: ON' : 'Pantau: OFF'"></button>
        </div>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Jadwal</th>
                        <th class="text-center">Terdaftar</th>
                        <th class="text-center">Sedang</th>
                        <th class="text-center">Selesai</th>
                        <th class="text-center">Belum</th>
                        <th class="text-center">Kunci</th>
                        <th style="width:150px">Progres</th>
                        <th class="text-center pe-4">Sisa waktu terlama</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="j in liveJadwal" :key="j.schedule_id">
                        <tr>
                            <td class="ps-4">
                                <div class="font-bold text-slate-800" x-text="j.title"></div>
                                <div class="text-slate-400" style="font-size:.68rem;"
                                     x-text="(j.mapel||'-')+' • '+fmtJam(j.start_time)+'–'+fmtJam(j.end_time)+(j.expired?' • lewat':'')"></div>
                            </td>
                            <td class="text-center font-mono" x-text="j.terdaftar"></td>
                            <td class="text-center font-mono" style="color:#0369a1;" x-text="j.sedang"></td>
                            <td class="text-center font-mono" style="color:#15803d;" x-text="j.selesai"></td>
                            <td class="text-center font-mono text-slate-500" x-text="j.belum"></td>
                            <td class="text-center font-mono" style="color:#b91c1c;" x-text="j.diblokir"></td>
                            <td>
                                <div class="rounded-full overflow-hidden" style="height:6px;background:#e2e8f0;">
                                    <div class="h-full rounded-full" style="background:var(--cbt-blue-light);"
                                         :style="'width:'+j.pct_selesai+'%'"></div>
                                </div>
                                <div class="text-slate-400 text-end" style="font-size:.65rem;" x-text="j.pct_selesai+'%'"></div>
                            </td>
                            <td class="text-center pe-4 font-mono" style="font-size:.72rem;" x-text="formatSisaWaktu(j.sisa_waktu_terlama_detik)"></td>
                        </tr>
                    </template>
                    <tr x-show="liveJadwal.length===0">
                        <td colspan="8">
                            <div class="empty-state py-4">
                                <i class="bi bi-inbox"></i>
                                <p>Tidak ada jadwal ujian pada tanggal tersebut (atau Anda belum ditugaskan).</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ── Modal reset waktu (satu-satunya cara admin/panitia mengatur ulang timer) ── --}}
<div x-show="timerTarget" x-cloak style="{{ $overlayStyle }}" @keydown.escape.window="timerTarget=null">
    <div class="cbt-card" style="max-width:420px;width:100%;" x-show="timerTarget">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-stopwatch"></i> Reset Waktu Pengerjaan</h4>
        </div>
        <div class="cbt-card-body">
            <p class="font-bold text-slate-800" x-text="timerNama"></p>
            <p class="text-slate-500" style="font-size:.75rem;">
                Jawaban yang sudah tersimpan tidak dihapus. Timer memakai durasi penuh jadwal dari sekarang.
            </p>
            <label class="form-label" style="font-size:.75rem;font-weight:700;">Alasan (wajib)</label>
            <textarea x-model="timerAlasan" rows="2" class="form-control form-control-sm mb-2"
                      placeholder="Contoh: server mati 40 menit."></textarea>
            <label class="form-check mb-3" style="font-size:.8rem;">
                <input type="checkbox" class="form-check-input" x-model="timerResetPelanggaran">
                <span class="form-check-label">Sekaligus nolkan hitungan pelanggaran</span>
            </label>
            <div class="d-flex gap-2 justify-content-end">
                <button @click="timerTarget=null" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button @click="submitResetTimer()" :disabled="timerLoading"
                        class="btn btn-sm btn-primary" x-text="timerLoading ? 'Memproses…' : 'Reset waktu'"></button>
            </div>
        </div>
    </div>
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
            const reason = prompt(`Alasan reset sesi login untuk ${name}?`, 'Peserta ganti perangkat / gagal login');
            if (reason === null) return;
            const res = await this._post(monitorUrl('resetLogin', id), { reason: reason.trim() || 'Reset sesi oleh pengawas' });
            cbtToast(res.ok ? 'success' : 'error', res.message);
            if (res.ok) this.fetchMonitorData();
        },

        async addTime(id, name) {
            const m = prompt(`Tambah berapa menit untuk ${name}?`, '15');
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
