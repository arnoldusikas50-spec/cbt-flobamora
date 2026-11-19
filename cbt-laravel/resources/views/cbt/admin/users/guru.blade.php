@extends('layouts.cbt_admin')
@section('title', 'User Guru')
@section('page-title', 'Manajemen User Guru')
@section('page-icon', 'bi-person-video3')
@section('page-subtitle', 'Kelola akun akses portal guru, status aktivasi, dan reset sesi login')

{{-- Remah lebih pendek dari page-title: roti panjang "Manajemen User Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">User Guru</li>
@endsection

@section('content')

{{-- ── Stat mini cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4 mb-3">
    <div class="col-span-12 sm:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:#ede9fe;color:#7c3aed;font-size:1.1rem;">
                <i class="bi bi-person-workspace"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Total Guru</p>
                <p class="font-black text-slate-800 mb-0" style="font-size:1.25rem;">{{ $totalTeachers }}</p>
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
                <p class="font-black mb-0" style="font-size:1.25rem;color:#15803d;">{{ $totalActive }}</p>
            </div>
        </div>
    </div>
    <div class="col-span-12 sm:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:#fef9c3;color:#a16207;font-size:1.1rem;">
                <i class="bi bi-person-exclamation"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Belum Ada Akun</p>
                <p class="font-black mb-0" style="font-size:1.25rem;color:#a16207;">{{ $totalNoAccount }}</p>
            </div>
        </div>
    </div>
</div>

{{-- ── Mass actions + filter ───────────────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-3">
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline"
              data-confirm="Aktifkan seluruh akun guru?">
            @csrf <input type="hidden" name="action" value="activate_all">
            <button type="submit" class="btn btn-sm btn-success inline-flex items-center gap-1">
                <i class="bi bi-check-all"></i> Aktifkan Semua
            </button>
        </form>
        <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline"
              data-confirm="Nonaktifkan seluruh akun guru?">
            @csrf <input type="hidden" name="action" value="deactivate_all">
            <button type="submit" class="btn btn-sm btn-outline-danger inline-flex items-center gap-1">
                <i class="bi bi-slash-circle"></i> Nonaktifkan Semua
            </button>
        </form>
    </div>
    <form method="GET" action="{{ route('cbt.admin.users.guru.index') }}"
          class="flex flex-wrap items-center gap-2">
        <select name="status" class="form-select form-select-sm" style="width:auto;">
            <option value="">Semua Status</option>
            <option value="active"     {{ $status === 'active'     ? 'selected' : '' }}>Hanya Aktif</option>
            <option value="inactive"   {{ $status === 'inactive'   ? 'selected' : '' }}>Hanya Nonaktif</option>
            <option value="no_account" {{ $status === 'no_account' ? 'selected' : '' }}>Belum Ada Akun</option>
        </select>
        <div class="input-group input-group-sm" style="width:230px;">
            <span class="input-group-text bg-white border-e-0"><i class="bi bi-search text-slate-400"></i></span>
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari nama / NIP / username…" class="form-control border-s-0 ps-0">
        </div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if ($search || $status)
            <a href="{{ route('cbt.admin.users.guru.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </form>
</div>

{{-- ── Table card ───────────────────────────────────────────────────────────── --}}
<div x-data="{
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '' },
    openPassword(id, name, username) {
        this.currentUser = { id, name, username };
        this.modalPasswordOpen = true;
    }
}">
<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-person-video3"></i> Daftar Akun Guru</h4>
        <span class="text-slate-500" style="font-size:.8rem;">{{ $teachers->total() }} guru</span>
    </div>
    <div class="cbt-card-body p-0">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4 text-center" style="width:50px">#</th>
                        <th style="width:22%">Nama Guru</th>
                        <th style="width:14%">NIP</th>
                        <th style="width:16%">Username</th>
                        <th class="text-center" style="width:13%">Status Akun</th>
                        <th class="text-center" style="width:13%">Sesi Aktif</th>
                        <th class="text-center pe-4" style="width:22%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($teachers as $i => $t)
                        <tr>
                            <td class="ps-4 text-center text-slate-500 font-mono">{{ $teachers->firstItem() + $i }}</td>
                            <td class="font-bold text-slate-800">{{ $t->name }}</td>
                            <td class="font-mono text-slate-600">{{ $t->nip ?? '—' }}</td>
                            <td class="font-mono text-slate-600">
                                @if ($t->user)
                                    <span style="color:var(--cbt-blue);font-weight:700;">{{ $t->user->username }}</span>
                                @else
                                    <em class="text-slate-400">Belum dibuat</em>
                                @endif
                            </td>
                            <td class="text-center">
                                @if (! $t->user)
                                    <span class="cbt-badge cbt-badge-secondary">Tanpa Akun</span>
                                @elseif ($t->user->is_active)
                                    <span class="cbt-badge cbt-badge-success"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                                @else
                                    <span class="cbt-badge cbt-badge-danger"><i class="bi bi-x-circle-fill"></i> Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($t->user && $t->user->current_session_id)
                                    <span class="cbt-badge cbt-badge-warning"><i class="bi bi-circle-fill" style="font-size:.4rem;"></i> Online</span>
                                @else
                                    <span class="text-slate-400" style="font-size:.75rem;">Idle</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    @if (! $t->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.activate', $t->id) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary" title="Buat Akun">
                                                <i class="bi bi-plus-circle"></i> Buat Akun
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.toggle_status', $t->user->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm {{ $t->user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    title="{{ $t->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $t->user->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                            </button>
                                        </form>
                                        @if ($t->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.guru.reset_login', $t->user->id) }}"
                                                  class="inline"
                                                  data-confirm="Reset sesi login {{ $t->name }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Reset Login">
                                                    <i class="bi bi-arrow-clockwise"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $t->user->id }}, '{{ addslashes($t->name) }}', '{{ $t->user->username }}')"
                                                class="btn btn-sm btn-outline-secondary" title="Reset Password">
                                            <i class="bi bi-key-fill"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">
                            <div class="empty-state"><i class="bi bi-person-video3"></i><p>Tidak ada data guru ditemukan.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($teachers->hasPages())
        <div class="cbt-card-footer">{{ $teachers->withQueryString()->links() }}</div>
    @endif
</div>

{{-- Modal Reset Password (Alpine) --}}
<div x-show="modalPasswordOpen" x-cloak
     class="modal-backdrop-cbt"
     style="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);">
    <div @click.away="modalPasswordOpen = false"
         class="cbt-card" style="width:100%;max-width:400px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-key-fill" style="color:#d97706;"></i> Reset Kata Sandi Guru</h4>
            <button type="button" @click="modalPasswordOpen = false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form :action="'{{ url('cbt/admin/users/guru') }}/' + currentUser.id + '/reset-password'" method="POST">
            @csrf
            <div class="cbt-card-body">
                <p class="text-slate-600 mb-3" style="font-size:.82rem;">
                    Reset sandi untuk <strong x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono"></span>):
                </p>
                <div>
                    <label for="password" class="form-label">Kata Sandi Baru</label>
                    <input id="password" type="text" name="password" value="123456" required class="form-control font-mono">
                    <div class="form-text">Default: <code>123456</code></div>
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
