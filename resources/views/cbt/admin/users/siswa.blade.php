@extends('layouts.cbt_admin')
@section('title', 'User Siswa')
@section('page-title', 'Manajemen User Siswa')
@section('page-icon', 'bi-people-fill')
@section('page-subtitle', 'Kelola akun siswa, status aktivasi, dan sesi ujian berjalan')

@section('content')

{{-- ── Stat mini cards ──────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
    <x-admin::stat-card
        label="Total Siswa"
        :value="$totalStudents"
        icon="bi-people-fill"
        tone="var(--ynex-primary, #845adf)"
        soft="color-mix(in srgb, var(--ynex-primary, #845adf) 12%, transparent)"
    />
    <x-admin::stat-card
        label="Akun Aktif"
        :value="$totalActiveAccounts"
        icon="bi-shield-check"
        tone="var(--ynex-success, #26bf94)"
        soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
    />
    <x-admin::stat-card
        label="Sesi Berjalan"
        :value="$totalActiveSessions"
        icon="bi-broadcast"
        tone="var(--ynex-warning, #f5b849)"
        soft="color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)"
    />
</div>

{{-- ── Mass actions + filter ───────────────────────────────────────────────── --}}
<div class="mb-4 flex flex-col justify-between gap-2 md:flex-row md:items-center">
    <div class="flex flex-wrap gap-2">
        <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_reset_login') }}" class="inline-flex"
              data-confirm="Reset seluruh sesi login siswa?">
            @csrf
            @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
            <x-admin::button type="submit" variant="warning" size="sm" icon="bi bi-arrow-clockwise">Reset Semua Sesi</x-admin::button>
        </form>
        <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline-flex"
              data-confirm="Aktifkan seluruh akun siswa?">
            @csrf <input type="hidden" name="action" value="activate_all">
            @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
            <x-admin::button type="submit" variant="success" size="sm" icon="bi bi-check-all">Aktifkan Semua</x-admin::button>
        </form>
        <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline-flex"
              data-confirm="Nonaktifkan seluruh akun siswa?">
            @csrf <input type="hidden" name="action" value="deactivate_all">
            @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
            <x-admin::button type="submit" variant="danger" size="sm" icon="bi bi-slash-circle">Nonaktifkan Semua</x-admin::button>
        </form>
    </div>
    <form method="GET" action="{{ route('cbt.admin.users.siswa.index') }}" class="flex flex-wrap items-center gap-2">
        <select name="classroom_id"
                class="w-auto min-w-[150px] rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Kelas</option>
            @foreach ($classrooms as $cls)
                <option value="{{ $cls->id }}" {{ $classroomId == $cls->id ? 'selected' : '' }}>
                    {{ $cls->level }} - {{ $cls->name }}
                </option>
            @endforeach
        </select>
        <select name="session_filter"
                class="w-auto rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">Semua Sesi</option>
            <option value="has_session" {{ $sessionFilter === 'has_session' ? 'selected' : '' }}>Sedang Login</option>
            <option value="no_session"  {{ $sessionFilter === 'no_session'  ? 'selected' : '' }}>Idle / Logout</option>
        </select>
        <div class="w-[220px]">
            <x-admin::form-input name="search" :value="$search" icon="bi bi-search" placeholder="Cari NIS / nama…" />
        </div>
        <x-admin::button type="submit" variant="primary" size="sm">Filter</x-admin::button>
        @if ($search || $classroomId || $sessionFilter)
            <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.users.siswa.index') }}">Reset</x-admin::button>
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
    <x-admin::card title="Daftar Akun Siswa" icon="bi bi-people-fill" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $students->total() }} siswa</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[46px] px-4 py-2.5 text-center font-semibold">#</th>
                        <th scope="col" class="w-[10%] px-4 py-2.5 text-left font-semibold">NIS</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-left font-semibold">No. Peserta</th>
                        <th scope="col" class="w-[19%] px-4 py-2.5 text-left font-semibold">Nama Siswa</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-left font-semibold">Kelas</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-left font-semibold">Username</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-center font-semibold">Status</th>
                        <th scope="col" class="w-[10%] px-4 py-2.5 text-center font-semibold">Sesi</th>
                        <th scope="col" class="w-[13%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $i => $st)
                        <tr class="align-middle transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 text-center font-mono text-ink-muted">{{ $students->firstItem() + $i }}</td>
                            <td class="px-4 py-2.5 font-mono font-bold text-ink-strong">{{ $st->nis ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-ink-muted">{{ $st->participant_number ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-bold text-ink-strong">{{ $st->name }}</td>
                            <td class="px-4 py-2.5"><x-admin::badge variant="secondary">{{ $st->classroom?->name ?? '—' }}</x-admin::badge></td>
                            <td class="px-4 py-2.5 font-mono text-ink-muted">
                                @if ($st->user)
                                    <span class="font-bold text-primary">{{ $st->user->username }}</span>
                                @else
                                    <em class="text-ink-muted opacity-70">Belum dibuat</em>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if (! $st->user)
                                    <x-admin::badge variant="secondary">Tanpa Akun</x-admin::badge>
                                @elseif ($st->user->is_active)
                                    <x-admin::badge variant="success" icon="bi-check-circle-fill">Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger" icon="bi-x-circle-fill">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($st->user && $st->user->current_session_id)
                                    <x-admin::badge variant="warning"><i class="bi bi-circle-fill text-[0.4rem]" aria-hidden="true"></i> Online</x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="btn-action-group justify-center">
                                    @if (! $st->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.activate', $st->id) }}" class="inline-flex">
                                            @csrf
                                            <x-admin::button type="submit" variant="primary" size="sm" icon="bi bi-plus-circle">Buat</x-admin::button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.toggle_status', $st->user->id) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit"
                                                    class="btn-action {{ $st->user->is_active ? 'btn-action-delete' : 'btn-action-status' }}"
                                                    title="{{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                <i class="bi {{ $st->user->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        @if ($st->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.siswa.reset_login', $st->user->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Paksa logout {{ $st->name }}?">
                                                @csrf
                                                <button type="submit" class="btn-action btn-action-edit" title="Reset Sesi">
                                                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $st->user->id }}, @js($st->name), @js($st->user->username), @js($st->nis ?: '123456'))"
                                                class="btn-action btn-action-view" title="Reset Password">
                                            <i class="bi bi-key-fill" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-people" message="Tidak ada data siswa ditemukan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $students->withQueryString()->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Modal Reset Password ─────────────────────────────────────────────── --}}
    <div x-show="modalPasswordOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="modalResetSiswaPass"
         @keydown.escape.window="modalPasswordOpen = false" @click.self="modalPasswordOpen = false">
        <div class="w-full max-w-[420px] overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="modalPasswordOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
                <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="modalResetSiswaPass">
                    <i class="bi bi-key-fill text-amber-500" aria-hidden="true"></i> Reset Kata Sandi Siswa
                </h4>
                <button type="button" @click="modalPasswordOpen = false" aria-label="Tutup"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'{{ url('cbt/admin/users/siswa') }}/' + currentUser.id + '/reset-password'" method="POST">
                @csrf
                <div class="p-5">
                    <p class="mb-3 text-[0.82rem] text-ink">
                        Reset sandi untuk <strong class="text-ink-strong" x-text="currentUser.name"></strong>
                        (<span x-text="currentUser.username" class="font-mono"></span>):
                    </p>
                    <div>
                        <label for="password" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru</label>
                        <x-admin::form-input id="password" name="password" x-model="currentUser.defaultPass" required class="font-mono" />
                        <div class="mt-1 text-[0.7rem] text-ink-muted">Standar sandi peserta adalah NIS siswa.</div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" @click="modalPasswordOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="warning" icon="bi bi-save">Simpan Password</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
