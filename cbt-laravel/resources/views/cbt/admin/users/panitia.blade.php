@extends('layouts.cbt_admin')
@section('title', 'User Panitia & Pengawas')
@section('page-title', 'Manajemen User Panitia & Pengawas')
@section('page-icon', 'bi-shield-lock-fill')
@section('page-subtitle', 'Kelola akun panitia, proktor, dan hak monitoring sesi ujian')

@section('content')

<div x-data="{
    modalCreateOpen: false,
    modalEditOpen: false,
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '', email: '', role: 'panitia' },
    openEdit(u) { this.currentUser = { id: u.id, name: u.name, username: u.username, email: u.email || '', role: u.role }; this.modalEditOpen = true; },
    openPassword(u) { this.currentUser = { id: u.id, name: u.name, username: u.username }; this.modalPasswordOpen = true; }
}">

{{-- ── Stat mini cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4 mb-3">
    @foreach ([
        ['icon'=>'bi-shield-shaded', 'bg'=>'#dbeafe','color'=>'#1d4ed8','label'=>'Total Panitia',   'val'=>$totalPanitia],
        ['icon'=>'bi-person-video2', 'bg'=>'#ede9fe','color'=>'#7c3aed','label'=>'Total Pengawas',  'val'=>$totalPengawas],
        ['icon'=>'bi-shield-check',  'bg'=>'#dcfce7','color'=>'#15803d','label'=>'Akun Aktif',      'val'=>$totalActive],
    ] as $stat)
    <div class="col-span-12 sm:col-span-4">
        <div class="cbt-card flex items-center gap-3 p-3">
            <div class="rounded-lg flex items-center justify-center shrink-0"
                 style="width:40px;height:40px;background:{{ $stat['bg'] }};color:{{ $stat['color'] }};font-size:1.1rem;">
                <i class="bi {{ $stat['icon'] }}"></i>
            </div>
            <div>
                <p class="text-slate-500 mb-0" style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">{{ $stat['label'] }}</p>
                <p class="font-black text-slate-800 mb-0" style="font-size:1.25rem;color:{{ $stat['color'] }};">{{ $stat['val'] }}</p>
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-3">
    <button @click="modalCreateOpen = true"
            class="btn btn-primary btn-sm inline-flex items-center gap-1 shrink-0">
        <i class="bi bi-person-plus-fill"></i> Tambah Panitia / Pengawas
    </button>
    <form method="GET" action="{{ route('cbt.admin.users.panitia.index') }}"
          class="flex flex-wrap items-center gap-2">
        <select name="role" class="form-select form-select-sm" style="width:auto;">
            <option value="">Semua Peran</option>
            <option value="panitia"  {{ $roleFilter === 'panitia'  ? 'selected' : '' }}>Panitia</option>
            <option value="pengawas" {{ $roleFilter === 'pengawas' ? 'selected' : '' }}>Pengawas</option>
        </select>
        <div class="input-group input-group-sm" style="width:230px;">
            <span class="input-group-text bg-white border-e-0"><i class="bi bi-search text-slate-400"></i></span>
            <input type="text" name="search" value="{{ $search }}"
                   placeholder="Cari nama / username…" class="form-control border-s-0 ps-0">
        </div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        @if ($search || $roleFilter)
            <a href="{{ route('cbt.admin.users.panitia.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        @endif
    </form>
</div>

{{-- ── Table card ───────────────────────────────────────────────────────────── --}}
<div class="cbt-card mb-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-shield-lock-fill"></i> Daftar Panitia & Pengawas</h4>
        <span class="text-slate-500" style="font-size:.8rem;">{{ $users->total() }} akun</span>
    </div>
    <div class="cbt-card-body p-0">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4 text-center" style="width:46px">#</th>
                        <th style="width:20%">Nama Lengkap</th>
                        <th style="width:14%">Username</th>
                        <th style="width:18%">Email</th>
                        <th class="text-center" style="width:12%">Peran</th>
                        <th class="text-center" style="width:11%">Status</th>
                        <th class="text-center" style="width:10%">Sesi</th>
                        <th class="text-center pe-4" style="width:15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $i => $u)
                        <tr>
                            <td class="ps-4 text-center text-slate-500 font-mono">{{ $users->firstItem() + $i }}</td>
                            <td class="font-bold text-slate-800">{{ $u->name }}</td>
                            <td class="font-mono text-slate-600">{{ $u->username }}</td>
                            <td class="text-slate-600">{{ $u->email ?? '—' }}</td>
                            <td class="text-center">
                                @if ($u->role === 'panitia')
                                    <span class="cbt-badge cbt-badge-primary"><i class="bi bi-shield-shaded"></i> Panitia</span>
                                @else
                                    <span class="cbt-badge cbt-badge-indigo"><i class="bi bi-display"></i> Pengawas</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($u->is_active)
                                    <span class="cbt-badge cbt-badge-success"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                                @else
                                    <span class="cbt-badge cbt-badge-danger"><i class="bi bi-x-circle-fill"></i> Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($u->current_session_id)
                                    <span class="cbt-badge cbt-badge-warning"><i class="bi bi-circle-fill" style="font-size:.4rem;"></i> Online</span>
                                @else
                                    <span class="text-slate-400" style="font-size:.75rem;">Idle</span>
                                @endif
                            </td>
                            <td class="text-center pe-4">
                                <div class="btn-action-group">
                                    <button type="button" @click="openEdit({{ $u->toJson() }})"
                                            class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" @click="openPassword({{ $u->toJson() }})"
                                            class="btn btn-sm btn-outline-warning" title="Reset Password">
                                        <i class="bi bi-key-fill"></i>
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.toggle_status', $u->id) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $u->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                                            </button>
                                        </form>
                                        @if ($u->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.panitia.reset_login', $u->id) }}"
                                                  class="inline"
                                                  data-confirm="Reset sesi login {{ $u->name }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Reset Sesi">
                                                    <i class="bi bi-arrow-clockwise"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.destroy', $u->id) }}"
                                              class="inline" data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8">
                            <div class="empty-state"><i class="bi bi-shield-lock"></i><p>Tidak ada data panitia ditemukan.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($users->hasPages())
        <div class="cbt-card-footer">{{ $users->withQueryString()->links() }}</div>
    @endif
</div>

{{-- ── Modals (Alpine) ─────────────────────────────────────────────────────── --}}
@php $overlayStyle = "position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- Tambah --}}
<div x-show="modalCreateOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="modalCreateOpen = false" class="cbt-card" style="width:100%;max-width:460px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-person-plus-fill" style="color:var(--cbt-blue-light);"></i> Tambah Panitia / Pengawas</h4>
            <button type="button" @click="modalCreateOpen = false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form method="POST" action="{{ route('cbt.admin.users.panitia.store') }}">
            @csrf
            <div class="cbt-card-body">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12">
                        <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input id="name" type="text" name="name" required class="form-control" placeholder="Contoh: Pengawas Ruang 01">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="role" class="form-label">Peran <span class="text-danger">*</span></label>
                        <select id="role" name="role" required class="form-select">
                            <option value="pengawas">Pengawas</option>
                            <option value="panitia">Panitia</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                        <input id="username" type="text" name="username" required class="form-control font-mono">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="password" class="form-label">Kata Sandi <span class="text-danger">*</span></label>
                        <input id="password" type="password" name="password" required minlength="6" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="modalCreateOpen = false" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary inline-flex items-center gap-1">
                    <i class="bi bi-save"></i> Simpan Akun
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Edit --}}
<div x-show="modalEditOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="modalEditOpen = false" class="cbt-card" style="width:100%;max-width:460px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-pencil-square" style="color:var(--cbt-blue-light);"></i> Edit Panitia / Pengawas</h4>
            <button type="button" @click="modalEditOpen = false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id" method="POST">
            @csrf @method('PUT')
            <div class="cbt-card-body">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12">
                        <label for="name-2" class="form-label">Nama Lengkap</label>
                        <input id="name-2" type="text" name="name" x-model="currentUser.name" required class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="role-2" class="form-label">Peran</label>
                        <select id="role-2" name="role" x-model="currentUser.role" class="form-select">
                            <option value="pengawas">Pengawas</option>
                            <option value="panitia">Panitia</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="username-2" class="form-label">Username</label>
                        <input id="username-2" type="text" name="username" x-model="currentUser.username" required class="form-control font-mono">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="email-2" class="form-label">Email</label>
                        <input id="email-2" type="email" name="email" x-model="currentUser.email" class="form-control">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label for="password-2" class="form-label">Kata Sandi Baru</label>
                        <input id="password-2" type="password" name="password" placeholder="Kosongkan jika tidak diubah" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="modalEditOpen = false" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary inline-flex items-center gap-1">
                    <i class="bi bi-save"></i> Perbarui
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Reset Password --}}
<div x-show="modalPasswordOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="modalPasswordOpen = false" class="cbt-card" style="width:100%;max-width:400px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-key-fill" style="color:#d97706;"></i> Reset Kata Sandi</h4>
            <button type="button" @click="modalPasswordOpen = false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id + '/change-password'" method="POST">
            @csrf
            <div class="cbt-card-body">
                <p class="text-slate-600 mb-3" style="font-size:.82rem;">
                    Reset sandi untuk <strong x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono"></span>):
                </p>
                <div>
                    <label for="password-3" class="form-label">Kata Sandi Baru <span class="text-danger">*</span></label>
                    <input id="password-3" type="password" name="password" required minlength="6" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="modalPasswordOpen = false" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-sm btn-warning inline-flex items-center gap-1">
                    <i class="bi bi-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
