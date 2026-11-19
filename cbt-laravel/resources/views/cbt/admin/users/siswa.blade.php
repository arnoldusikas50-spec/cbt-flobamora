@extends('layouts.cbt_admin')
@section('title', 'User Siswa')
@section('page-title', 'Manajemen User Siswa')
@section('page-icon', 'bi-people-fill')
@section('page-subtitle', 'Kelola akun siswa, status aktivasi, dan sesi ujian berjalan')

@section('content')

{{-- ── Stat mini cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4 mb-3">
    <div class="col-span-12 sm:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:#ede9fe;color:#7c3aed;font-size:1.1rem;">
                <i class="bi bi-people-fill"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Total Siswa</p>
                <p class="font-black text-slate-800 mb-0" style="font-size:1.25rem;">{{ $totalStudents }}</p>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:#dcfce7;color:#15803d;font-size:1.1rem;">
                <i class="bi bi-shield-check"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Akun Aktif</p>
                <p class="font-black mb-0" style="font-size:1.25rem;color:#15803d;">{{ $totalActiveAccounts }}</p>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:#fef9c3;color:#a16207;font-size:1.1rem;">
                <i class="bi bi-broadcast"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Sesi Berjalan</p>
                <p class="font-black mb-0" style="font-size:1.25rem;color:#a16207;">{{ $totalActiveSessions }}</p>
            </div>
        </div>
    </div>
</div>

{{-- ── Mass actions + filter ───────────────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-start justify-between gap-2 mb-3">
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_reset_login') }}" class="inline"
              data-confirm="Reset seluruh sesi login siswa?">
            @csrf
            @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
            <button type="submit" class="btn btn-sm btn-warning inline-flex items-center gap-1">
                <i class="bi bi-arrow-clockwise"></i> Reset Semua Sesi
            </button>
        </form>
        <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline"
              data-confirm="Aktifkan seluruh akun siswa?">
            @csrf <input type="hidden" name="action" value="activate_all">
            @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
            <button type="submit" class="btn btn-sm btn-success inline-flex items-center gap-1">
                <i class="bi bi-check-all"></i> Aktifkan Semua
            </button>
        </form>
        <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline"
              data-confirm="Nonaktifkan seluruh akun siswa?">
            @csrf <input type="hidden" name="action" value="deactivate_all">
            @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
            <button type="submit" class="btn btn-sm btn-outline-danger inline-flex items-center gap-1">
                <i class="bi bi-slash-circle"></i> Nonaktifkan Semua
            </button>
        </form>
    </div>
    <form method="GET" action="{{ route('cbt.admin.users.siswa.index') }}"
          class="flex flex-wrap items-center gap-2">
        <select name="classroom_id" class="form-select form-select-sm" style="width:auto;min-width:150px;">
            <option value="">Semua Kelas</option>
            @foreach ($classrooms as $cls)
                <option value="{{ $cls->id }}" {{ $classroomId == $cls->id ? 'selected' : '' }}>
                    {{ $cls->level }} - {{ $cls->name }}
                </option>
            @endforeach
        </select>
        <select name="session_filter" class="form-select form-select-sm" style="width:auto;">
            <option value="">Semua Sesi</option>
            <option value="has_session" {{ $sessionFilter === 'has_session' ? 'selected' : '' }}>Sedang Login</option>
            <option value="no_session"  {{ $sessionFilter === 'no_session'  ? 'selected' : '' }}>Idle / Logout</option>
        </select>
        <div class="input-group input-group-sm" style="width:220px;">
            <span class="input-group-text bg-white border-e-0"><i class="bi bi-search text-slate-400"></i></span>
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari NIS / nama…" class="form-control border-s-0 ps-0">
        </div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if ($search || $classroomId || $sessionFilter)
            <a href="{{ route('cbt.admin.users.siswa.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </form>
</div>

{{-- ── Table ─────────────────────────────────────────────────────────────────── --}}
<div x-data="{
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '', defaultPass: '' },
    openPassword(id, name, username, defaultPass) {
        this.currentUser = { id, name, username, defaultPass };
        this.modalPasswordOpen = true;
    }
}">
<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-people-fill"></i> Daftar Akun Siswa</h4>
        <span class="text-slate-500" style="font-size:.8rem;">{{ $students->total() }} siswa</span>
    </div>
    <div class="cbt-card-body p-0">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4 text-center" style="width:46px">#</th>
                        <th style="width:10%">NIS</th>
                        <th style="width:12%">No. Peserta</th>
                        <th style="width:19%">Nama Siswa</th>
                        <th style="width:12%">Kelas</th>
                        <th style="width:12%">Username</th>
                        <th class="text-center" style="width:12%">Status</th>
                        <th class="text-center" style="width:10%">Sesi</th>
                        <th class="text-center pe-4" style="width:13%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $i => $st)
                        <tr>
                            <td class="ps-4 text-center text-slate-500 font-mono">{{ $students->firstItem() + $i }}</td>
                            <td class="font-mono font-bold text-slate-800">{{ $st->nis ?? '—' }}</td>
                            <td class="font-mono text-slate-600">{{ $st->participant_number ?? '—' }}</td>
                            <td class="font-bold text-slate-800">{{ $st->name }}</td>
                            <td><span class="cbt-badge cbt-badge-secondary">{{ $st->classroom?->name ?? '—' }}</span></td>
                            <td class="font-mono text-slate-600">
                                @if ($st->user)
                                    <span style="color:var(--cbt-blue);font-weight:700;">{{ $st->user->username }}</span>
                                @else
                                    <em class="text-slate-400">Belum dibuat</em>
                                @endif
                            </td>
                            <td class="text-center">
                                @if (! $st->user)
                                    <span class="cbt-badge cbt-badge-secondary">Tanpa Akun</span>
                                @elseif ($st->user->is_active)
                                    <span class="cbt-badge cbt-badge-success"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                                @else
                                    <span class="cbt-badge cbt-badge-danger"><i class="bi bi-x-circle-fill"></i> Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($st->user && $st->user->current_session_id)
                                    <span class="cbt-badge cbt-badge-warning"><i class="bi bi-circle-fill" style="font-size:.4rem;"></i> Online</span>
                                @else
                                    <span class="text-slate-400" style="font-size:.75rem;">Idle</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    @if (! $st->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.activate', $st->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-plus-circle"></i> Buat
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.toggle_status', $st->user->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm {{ $st->user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    title="{{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $st->user->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                            </button>
                                        </form>
                                        @if ($st->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.siswa.reset_login', $st->user->id) }}"
                                                  class="inline"
                                                  data-confirm="Paksa logout {{ $st->name }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset Sesi">
                                                    <i class="bi bi-arrow-clockwise"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $st->user->id }}, '{{ addslashes($st->name) }}', '{{ $st->user->username }}', '{{ $st->nis ?: '123456' }}')"
                                                class="btn btn-sm btn-outline-secondary" title="Reset Password">
                                            <i class="bi bi-key-fill"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9">
                            <div class="empty-state"><i class="bi bi-people"></i><p>Tidak ada data siswa ditemukan.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($students->hasPages())
        <div class="cbt-card-footer">{{ $students->withQueryString()->links() }}</div>
    @endif
</div>

{{-- Modal Reset Password (Alpine) --}}
<div x-show="modalPasswordOpen" x-cloak
     style="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);">
    <div @click.away="modalPasswordOpen = false" class="cbt-card" style="width:100%;max-width:420px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-key-fill" style="color:#d97706;"></i> Reset Kata Sandi Siswa</h4>
            <button type="button" @click="modalPasswordOpen = false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form :action="'{{ url('cbt/admin/users/siswa') }}/' + currentUser.id + '/reset-password'" method="POST">
            @csrf
            <div class="cbt-card-body">
                <p class="text-slate-600 mb-3" style="font-size:.82rem;">
                    Reset sandi untuk <strong x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono"></span>):
                </p>
                <div>
                    <label for="password" class="form-label">Kata Sandi Baru</label>
                    <input id="password" type="text" name="password" :value="currentUser.defaultPass" required class="form-control font-mono">
                    <div class="form-text">Standar sandi peserta adalah NIS siswa.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="modalPasswordOpen = false" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-sm btn-warning inline-flex items-center gap-1">
                    <i class="bi bi-save"></i> Simpan Password
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
