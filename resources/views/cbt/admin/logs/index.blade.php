@extends('layouts.cbt_admin')

@section('title', 'Log Aktivitas & Audit Trail')
@section('page-title', 'Log Aktivitas & Audit Trail')
@section('page-icon', 'bi-clock-history')
@section('page-subtitle', 'Rekam jejak otentikasi, aktivitas ujian siswa, pelanggaran integritas, dan aksi proktor')

@section('page-actions')
    @if(auth()->user()?->hasRole(['admin', 'panitia']))
        <div class="inline-flex items-center gap-2">
            {{-- Bulk Delete Button (muncul saat checkbox tercentang) --}}
            <button type="button" @click="hapusTerpilih()" x-show="selectedIds.length > 0" x-cloak
                    class="btn btn-sm btn-danger text-xs font-bold inline-flex items-center gap-1.5 shadow-sm"
                    style="border-radius: 8px;">
                <i class="bi bi-trash-fill"></i>
                Hapus (<span x-text="selectedIds.length"></span>) Terpilih
            </button>

            <button type="button" @click="modalClearOpen=true"
                    class="btn btn-sm btn-outline-danger text-xs font-semibold inline-flex items-center gap-1.5"
                    style="border-radius: 8px;"
                    title="Kosongkan log berdasarkan rentang hari">
                <i class="bi bi-trash3"></i>
                <span>Kosongkan Log</span>
            </button>
        </div>
    @endif
@endsection

@section('styles')
<style>
    .avatar-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.82rem;
        color: white;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        border: 2px solid white;
        flex-shrink: 0;
    }
    .form-check-input-clean {
        width: 16px;
        height: 16px;
        margin: 0 !important;
        cursor: pointer;
        accent-color: var(--cbt-blue-light, #2563eb);
        border: 1.5px solid #cbd5e1;
        border-radius: 4px;
        display: inline-block;
        vertical-align: middle;
    }
    .form-check-input-clean:focus {
        outline: 2px solid rgba(37, 99, 235, 0.3);
        outline-offset: 1px;
    }
    .btn-icon-subtle {
        width: 29px;
        height: 29px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        transition: all 0.15s ease;
        background: #ffffff;
        cursor: pointer;
    }
    .btn-icon-subtle:hover {
        transform: translateY(-1px);
    }
</style>
@endsection

@section('content')
<div x-data="logManager()">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Filter Toolbar ───────────────────────────────────────────────────────── --}}
<div class="cbt-card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
    <div class="cbt-card-body p-3">
        <form method="GET" action="{{ route('cbt.admin.logs.index') }}"
              class="flex flex-wrap items-center justify-between gap-3">
            
            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[280px]">
                {{-- Filter Peran --}}
                <div class="relative min-w-[140px]">
                    <select name="user_group" class="form-select form-select-sm text-xs rounded-lg border-slate-200" style="height:34px;">
                        <option value="">Semua Peran</option>
                        <option value="1" {{ ($userGroup ?? '') === '1' ? 'selected':'' }}>Admin / Panitia</option>
                        <option value="2" {{ ($userGroup ?? '') === '2' ? 'selected':'' }}>Guru Pengampu</option>
                        <option value="3" {{ ($userGroup ?? '') === '3' ? 'selected':'' }}>Siswa Peserta</option>
                    </select>
                </div>

                {{-- Filter Kategori --}}
                <div class="relative min-w-[150px]">
                    <select name="event_type" class="form-select form-select-sm text-xs rounded-lg border-slate-200" style="height:34px;">
                        <option value="">Semua Kategori</option>
                        <option value="auth"      {{ $eventType==='auth'      ? 'selected':'' }}>Login / Logout</option>
                        <option value="exam"      {{ $eventType==='exam'      ? 'selected':'' }}>Aktivitas Ujian</option>
                        <option value="proctor"   {{ $eventType==='proctor'   ? 'selected':'' }}>Aksi Proktor</option>
                        <option value="violation" {{ $eventType==='violation' ? 'selected':'' }}>Pelanggaran</option>
                    </select>
                </div>

                {{-- Filter Tanggal --}}
                <div class="relative">
                    <input type="date" name="date" value="{{ $date }}"
                           class="form-control form-control-sm text-xs rounded-lg border-slate-200" style="height:34px;" title="Filter Tanggal Kejadian">
                </div>

                {{-- Input Pencarian --}}
                <div class="input-group input-group-sm flex-1 min-w-[190px] max-w-[300px]">
                    <span class="input-group-text bg-slate-50 border-slate-200 text-slate-400 border-e-0 rounded-s-lg">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Cari nama, event, NIS, IP…"
                           class="form-control form-control-sm border-s-0 ps-0 text-xs rounded-e-lg border-slate-200" style="height:34px;">
                </div>

                <button type="submit" class="btn btn-sm btn-primary text-xs font-semibold px-3.5 inline-flex items-center gap-1.5" style="height:34px; border-radius: 8px;">
                    <i class="bi bi-funnel"></i> Filter
                </button>

                @if ($search || $eventType || $date || ($userGroup ?? false))
                    <a href="{{ route('cbt.admin.logs.index') }}" class="btn btn-sm btn-outline-secondary text-xs inline-flex items-center gap-1" style="height:34px; border-radius: 8px;" title="Reset filter">
                        <i class="bi bi-x-circle"></i> Reset
                    </a>
                @endif
            </div>

            {{-- Ringkasan Jumlah Data --}}
            <div class="text-xs text-slate-500 font-medium shrink-0 flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-600">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Total: <strong class="text-slate-800 font-bold">{{ number_format($logs->total()) }}</strong> aktivitas</span>
                </span>
            </div>
        </form>
    </div>
</div>

{{-- ── Log Table Card ───────────────────────────────────────────────────────── --}}
<div class="cbt-card mb-4 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
    <div class="cbt-card-header bg-slate-50/80 border-b border-slate-200/80 py-3 px-4 flex justify-between items-center">
        <h4 class="card-title text-sm mb-0 flex items-center font-bold text-slate-800">
            <i class="bi bi-journal-text me-2 text-primary"></i> Daftar Rekaman Audit Trail
        </h4>
        <span class="text-slate-500 text-xs font-medium">
            Menampilkan <strong class="text-slate-700">{{ number_format($logs->count()) }}</strong> dari <strong class="text-slate-700">{{ number_format($logs->total()) }}</strong> data
        </span>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider text-[0.7rem]">
                        @if(auth()->user()?->hasRole(['admin', 'panitia']))
                            <th class="ps-4 text-center" style="width:44px">
                                <div class="flex items-center justify-center">
                                    <input type="checkbox" @change="toggleSelectAll($event)" class="form-check-input-clean" title="Pilih Semua">
                                </div>
                            </th>
                        @endif
                        <th style="min-width: 230px;" class="{{ !auth()->user()?->hasRole(['admin', 'panitia']) ? 'ps-4' : '' }}">Pengguna &amp; Peran</th>
                        <th>Aktivitas &amp; Keterangan</th>
                        <th style="width:13%">IP Address</th>
                        <th style="width:18%">Waktu Kejadian</th>
                        <th class="text-center pe-4" style="width:85px">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        @php
                            $isStudent = !empty($log->student_id);
                            $role = $isStudent ? 'siswa' : ($log->payload['role'] ?? 'admin');
                            
                            $roleBadge = match($role) {
                                'siswa' => ['bg-sky-50 text-sky-700 border-sky-200', 'SISWA', 'bg-sky-600'],
                                'guru'  => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'GURU', 'bg-emerald-600'],
                                default => ['bg-amber-50 text-amber-700 border-amber-200', 'ADMIN', 'bg-amber-600'],
                            };

                            $eventConfig = match($log->event_type) {
                                'LOGIN_SUCCESS' => ['cbt-badge-success', 'bi-box-arrow-in-right', 'Login Berhasil'],
                                'LOGIN_FAILED' => ['cbt-badge-danger', 'bi-shield-x', 'Login Gagal'],
                                'LOGOUT' => ['cbt-badge-secondary', 'bi-box-arrow-right', 'Logout'],
                                'EXAM_STARTED' => ['cbt-badge-primary', 'bi-play-circle', 'Mulai Ujian'],
                                'ANSWER_SAVED' => ['cbt-badge-indigo', 'bi-check2-circle', 'Jawaban Disimpan'],
                                'EXAM_COMPLETED', 'EXAM_FINISHED' => ['cbt-badge-teal', 'bi-trophy', 'Selesai Ujian'],
                                'SESSION_RESET' => ['cbt-badge-warning', 'bi-arrow-counterclockwise', 'Reset Sesi'],
                                'EXTRA_TIME_ADDED' => ['cbt-badge-info', 'bi-clock-history', 'Tambah Waktu'],
                                'STUDENT_UNBLOCKED' => ['cbt-badge-success', 'bi-unlock', 'Buka Blokir'],
                                'FORCE_COMPLETED' => ['cbt-badge-danger', 'bi-stop-circle', 'Paksa Selesai'],
                                'VIOLATION_LOGGED' => ['cbt-badge-danger', 'bi-exclamation-triangle', 'Pelanggaran'],
                                default => ['cbt-badge-secondary', 'bi-dot', ucfirst(str_replace('_', ' ', strtolower($log->event_type)))]
                            };

                            $userName = $log->student?->name ?? ($log->payload['username'] ?? ($log->payload['name'] ?? 'Administrator'));
                            $initial = strtoupper(substr($userName, 0, 1));
                        @endphp
                        <tr id="row-log-{{ $log->id }}" class="hover:bg-slate-50/70 transition-colors">
                            {{-- Checkbox --}}
                            @if(auth()->user()?->hasRole(['admin', 'panitia']))
                                <td class="ps-4 text-center">
                                    <div class="flex items-center justify-center">
                                        <input type="checkbox" value="{{ $log->id }}"
                                               @change="toggleItem({{ $log->id }}, $event)"
                                               :checked="selectedIds.includes({{ $log->id }})"
                                               class="form-check-input-clean item-checkbox">
                                    </div>
                                </td>
                            @endif

                            {{-- Profil & Pengguna (Tergabung harmonis) --}}
                            <td class="{{ !auth()->user()?->hasRole(['admin', 'panitia']) ? 'ps-4' : '' }}">
                                <div class="flex items-center gap-3">
                                    <div class="avatar-circle {{ $roleBadge[2] }}">
                                        <span>{{ $initial }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-bold text-slate-800 text-[0.82rem] leading-tight">{{ $userName }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[0.62rem] font-bold border {{ $roleBadge[0] }}">
                                                {{ $roleBadge[1] }}
                                            </span>
                                        </div>
                                        <div class="text-[0.7rem] text-slate-500 mt-0.5">
                                            @if ($log->student)
                                                NIS: <span class="font-mono text-slate-700 font-semibold">{{ $log->student->nis }}</span> · <span class="text-slate-600">{{ $log->student->classroom?->name ?? '—' }}</span>
                                            @elseif (!empty($log->payload['user_id']))
                                                ID User: #{{ $log->payload['user_id'] }}
                                            @else
                                                Sistem Otentikasi
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Aktivitas & Keterangan --}}
                            <td>
                                <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                    <span class="cbt-badge {{ $eventConfig[0] }} text-[0.68rem] px-2 py-0.5 inline-flex items-center gap-1">
                                        <i class="bi {{ $eventConfig[1] }}"></i>
                                        <span>{{ $eventConfig[2] }}</span>
                                    </span>
                                    <span class="text-[0.62rem] font-mono text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">
                                        {{ $log->event_type }}
                                    </span>
                                </div>
                                <div class="text-slate-700 font-medium text-[0.78rem] leading-relaxed">
                                    @if ($log->examAttempt?->examSchedule)
                                        Ujian: <strong class="text-primary-700">{{ $log->examAttempt->examSchedule->title }}</strong>
                                        @if($log->event_type === 'ANSWER_SAVED' && !empty($log->payload['number']))
                                            <span class="text-slate-500 font-mono text-xs">(Soal #{{ $log->payload['number'] }})</span>
                                        @endif
                                    @elseif (!empty($log->payload['reason']))
                                        <span class="text-rose-600 font-semibold">{{ $log->payload['reason'] }}</span>
                                    @elseif (!empty($log->payload['identifier']))
                                        Identitas input: <code class="font-mono text-slate-600 bg-slate-100 px-1 rounded">{{ $log->payload['identifier'] }}</code>
                                    @else
                                        <span class="text-slate-600">{{ $eventConfig[2] }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- IP Address --}}
                            <td>
                                <span class="font-mono text-slate-600 text-[0.72rem] bg-slate-100 px-2.5 py-1 rounded-md border border-slate-200 inline-block">
                                    {{ $log->ip_address ?? '127.0.0.1' }}
                                </span>
                            </td>

                            {{-- Waktu --}}
                            <td>
                                <div class="font-semibold text-slate-800 text-[0.78rem]">
                                    {{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '—' }}
                                </div>
                                <div class="text-slate-400 text-[0.68rem] flex items-center gap-1 mt-0.5 font-medium">
                                    <i class="bi bi-clock"></i>
                                    <span>{{ $log->occurred_at?->diffForHumans() ?? '' }}</span>
                                </div>
                            </td>

                            {{-- Aksi --}}
                            <td class="text-center pe-4">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openDetail({{ json_encode($log) }})"
                                            class="btn-icon-subtle text-primary hover:bg-blue-50 border border-blue-200"
                                            title="Lihat Detail Payload">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    @if(auth()->user()?->hasRole(['admin', 'panitia']))
                                        <button type="button" @click="hapusItem({{ $log->id }})"
                                                class="btn-icon-subtle text-rose-600 hover:bg-rose-50 border border-rose-200"
                                                title="Hapus Log">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->hasRole(['admin', 'panitia']) ? '6' : '5' }}" class="text-center py-10">
                                <div class="empty-state flex flex-col items-center justify-center">
                                    <i class="bi bi-clock-history text-4xl text-slate-300 mb-2"></i>
                                    <p class="text-slate-500 font-semibold text-sm mb-1">Tidak ada rekaman log yang sesuai dengan filter.</p>
                                    <p class="text-slate-400 text-xs">Coba sesuaikan kriteria filter atau rentang tanggal pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($logs->hasPages())
        <div class="cbt-card-footer bg-slate-50/80 border-t border-slate-200/80 py-2.5 px-4 flex flex-col sm:flex-row justify-between items-center gap-2">
            <span class="text-xs text-slate-500 font-medium">
                Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}
            </span>
            <div>{{ $logs->withQueryString()->links() }}</div>
        </div>
    @endif
</div>

{{-- ── Modal: Detail Payload ──────────────────────────────────────────────── --}}
<div x-show="modalDetailOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="modalDetailOpen=false" class="cbt-card shadow-2xl border-0" style="width:100%;max-width:560px;border-radius:14px;overflow:hidden;">
        <div class="cbt-card-header bg-slate-50 border-b border-slate-200 py-3 px-4 flex justify-between items-center">
            <h4 class="card-title text-sm font-bold text-slate-800 flex items-center gap-2 mb-0">
                <i class="bi bi-file-earmark-code-fill text-primary"></i> Detail Payload &amp; Audit Trail
            </h4>
            <button type="button" @click="modalDetailOpen=false" class="btn-close text-xs" aria-label="Tutup"></button>
        </div>
        <div class="cbt-card-body p-4 text-xs space-y-3">
            <div class="flex justify-between items-center py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-semibold">Tipe Event:</span>
                <span class="font-mono font-bold text-primary-700" x-text="selectedLog?.event_type"></span>
            </div>
            <div class="flex justify-between items-center py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-semibold">IP Address:</span>
                <span class="font-mono text-slate-700" x-text="selectedLog?.ip_address || '—'"></span>
            </div>
            <div class="flex justify-between items-center py-1.5 border-b border-slate-100">
                <span class="text-slate-500 font-semibold">Waktu Kejadian:</span>
                <span class="font-medium text-slate-800" x-text="selectedLog?.occurred_at || '—'"></span>
            </div>
            <div>
                <p class="form-label font-bold text-slate-700 mb-1">Struktur Payload JSON:</p>
                <pre class="p-3 rounded-lg text-emerald-400 bg-slate-900 text-[0.7rem] font-mono overflow-x-auto max-h-60 leading-relaxed"
                     x-text="JSON.stringify(selectedLog?.payload, null, 2)"></pre>
            </div>
        </div>
        <div class="modal-footer bg-slate-50 border-t border-slate-200 py-2.5 px-4 flex justify-end">
            <button type="button" @click="modalDetailOpen=false" class="btn btn-sm btn-secondary font-semibold text-xs px-3" style="border-radius: 8px;">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- ── Modal: Bersihkan Log ───────────────────────────────────────────────── --}}
@if(auth()->user()?->hasRole(['admin', 'panitia']))
<div x-show="modalClearOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="modalClearOpen=false" class="cbt-card shadow-2xl border-0" style="width:100%;max-width:440px;border-radius:14px;overflow:hidden;">
        <div class="cbt-card-header bg-rose-600 text-white py-3 px-4 flex justify-between items-center">
            <h4 class="card-title text-white text-sm font-bold flex items-center gap-2 mb-0">
                <i class="bi bi-trash3-fill"></i> Pembersihan Log Aktivitas
            </h4>
            <button type="button" @click="modalClearOpen=false" class="btn-close btn-close-white text-xs" aria-label="Tutup"></button>
        </div>
        <form method="POST" action="{{ route('cbt.admin.logs.clear') }}">
            @csrf
            <div class="cbt-card-body p-4 text-xs space-y-3">
                <p class="text-slate-600 leading-relaxed mb-2">
                    Pilih kriteria rentang pembersihan log sistem. Data yang telah dihapus <strong>tidak dapat dipulihkan kembali</strong>.
                </p>
                <div>
                    <label for="days" class="form-label font-bold text-slate-700 mb-1">Kriteria Pembersihan:</label>
                    <select id="days" name="days" class="form-select form-select-sm text-xs rounded-lg border-slate-200">
                        <option value="30">Hapus log lebih dari 30 hari yang lalu</option>
                        <option value="60">Hapus log lebih dari 60 hari yang lalu</option>
                        <option value="90">Hapus log lebih dari 90 hari yang lalu</option>
                        <option value="0">Hapus SELURUH rekaman log (Reset Total)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-slate-50 border-t border-slate-200 py-2.5 px-4 flex justify-between items-center">
                <button type="button" @click="modalClearOpen=false" class="btn btn-sm btn-outline-secondary font-semibold text-xs" style="border-radius: 8px;">
                    Batal
                </button>
                <button type="submit" class="btn btn-sm btn-danger font-semibold text-xs inline-flex items-center gap-1.5 px-3" style="border-radius: 8px;">
                    <i class="bi bi-trash3-fill"></i> Eksekusi Pembersihan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

</div>{{-- /x-data --}}
@endsection

@push('scripts')
<script>
function logManager() {
    return {
        modalDetailOpen: false,
        modalClearOpen: false,
        selectedLog: null,
        selectedIds: [],

        openDetail(log) {
            this.selectedLog = log;
            this.modalDetailOpen = true;
        },

        toggleItem(id, evt) {
            if (evt.target.checked) {
                if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
            } else {
                this.selectedIds = this.selectedIds.filter(i => i !== id);
            }
        },

        toggleSelectAll(evt) {
            const checked = evt.target.checked;
            const checkboxes = document.querySelectorAll('.item-checkbox');
            this.selectedIds = [];
            checkboxes.forEach(cb => {
                cb.checked = checked;
                if (checked) {
                    this.selectedIds.push(parseInt(cb.value));
                }
            });
        },

        async hapusItem(id) {
            if (!window.Swal) {
                if (!confirm('Hapus rekaman log aktivitas ini?')) return;
            } else {
                const res = await Swal.fire({
                    title: 'Hapus Rekaman Log Ini?',
                    text: 'Item log aktivitas ini akan dihapus secara permanen.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                });
                if (!res.isConfirmed) return;
            }

            try {
                const r = await fetch(`{{ url('/cbt/admin/logs/hapuslog') }}/${id}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                const d = await r.json();
                if (d) {
                    if (window.Swal) {
                        Swal.fire({ icon: 'success', title: 'Terhapus', text: 'Item log berhasil dihapus.', timer: 1200, showConfirmButton: false });
                    }
                    const row = document.getElementById(`row-log-${id}`);
                    if (row) {
                        row.classList.add('bg-rose-100');
                        setTimeout(() => row.remove(), 400);
                    }
                    this.selectedIds = this.selectedIds.filter(i => i !== id);
                } else {
                    if (window.Swal) Swal.fire('Gagal', 'Tidak dapat menghapus item log.', 'error');
                }
            } catch (e) {
                if (window.Swal) Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            }
        },

        async hapusTerpilih() {
            if (this.selectedIds.length === 0) return;

            if (!window.Swal) {
                if (!confirm(`Hapus ${this.selectedIds.length} log terpilih?`)) return;
            } else {
                const res = await Swal.fire({
                    title: `Hapus ${this.selectedIds.length} Log Terpilih?`,
                    text: 'Seluruh rekaman log yang dicentang akan dihapus permanen.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus Semua!',
                    cancelButtonText: 'Batal'
                });
                if (!res.isConfirmed) return;
            }

            try {
                const r = await fetch(`{{ url('/cbt/admin/logs/hapuslog/selected') }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids: this.selectedIds })
                });
                const d = await r.json();
                if (d) {
                    if (window.Swal) {
                        Swal.fire({ icon: 'success', title: 'Terhapus', text: `${this.selectedIds.length} log berhasil dihapus.`, timer: 1200, showConfirmButton: false });
                    }
                    setTimeout(() => location.reload(), 700);
                } else {
                    if (window.Swal) Swal.fire('Gagal', 'Terjadi kesalahan saat menghapus data terpilih.', 'error');
                }
            } catch (e) {
                if (window.Swal) Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            }
        }
    };
}
</script>
@endpush
