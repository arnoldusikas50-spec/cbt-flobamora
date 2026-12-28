@extends('layouts.cbt_admin')
@section('title', 'User Siswa')
@section('page-title', 'Manajemen User Siswa')
@section('page-icon', 'ri-group-fill')
@section('page-subtitle', 'Kelola akun siswa, status aktivasi, kata sandi, dan sesi login aktif')

@section('content')
@php
    $selectedClassName = $classroomId
        ? ($classrooms->firstWhere('id', (int) $classroomId)?->name ?? 'kelas terpilih')
        : null;
    $fieldCls = 'h-[34px] rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
    $sesiDicabut = \App\Models\User::SESI_DICABUT;
@endphp

<div class="space-y-4" x-data="{
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '', defaultPass: '' },
    openPassword(id, name, username, defaultPass) {
        this.currentUser = { id, name, username, defaultPass };
        this.modalPasswordOpen = true;
    }
}">

    {{-- ── Bilah Filter & Aksi Massal ──────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="p-4">
            <form method="GET" action="{{ route('cbt.admin.users.siswa.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative min-w-[200px] flex-1 sm:max-w-xs">
                    <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari nama, NIS, NISN, username…"
                           aria-label="Cari siswa"
                           class="{{ $fieldCls }} w-full pl-8">
                </div>

                <select name="classroom_id"
                        aria-label="Filter kelas"
                        onchange="this.form.submit()"
                        class="{{ $fieldCls }} min-w-[150px] cursor-pointer">
                    <option value="">Semua Kelas</option>
                    @foreach ($classrooms as $cls)
                        <option value="{{ $cls->id }}" {{ $classroomId == $cls->id ? 'selected' : '' }}>
                            {{ $cls->level }} - {{ $cls->name }}
                        </option>
                    @endforeach
                </select>

                <select name="session_filter"
                        aria-label="Filter sesi"
                        onchange="this.form.submit()"
                        class="{{ $fieldCls }} cursor-pointer">
                    <option value="">Semua Sesi</option>
                    <option value="has_session" {{ $sessionFilter === 'has_session' ? 'selected' : '' }}>Sedang Login</option>
                    <option value="no_session"  {{ $sessionFilter === 'no_session'  ? 'selected' : '' }}>Idle / Logout</option>
                </select>

                <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-search-line" class="h-[34px]">Filter</x-admin::button>
                @if ($search || $classroomId || $sessionFilter)
                    <x-admin::button variant="outline" size="sm" icon="ri ri-close-line" href="{{ route('cbt.admin.users.siswa.index') }}" class="h-[34px]">Reset</x-admin::button>
                @endif
            </form>
        </div>

        <div class="flex flex-col gap-2.5 border-t border-line bg-surface-muted/50 px-4 py-2.5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold text-ink-muted">
                    Aksi massal{{ $selectedClassName ? ' ('.$selectedClassName.')' : ' (semua kelas)' }}:
                </span>
                <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_reset_login') }}" class="inline-flex"
                      data-confirm="Reset seluruh sesi login siswa{{ $selectedClassName ? ' di '.$selectedClassName : '' }}?">
                    @csrf
                    @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
                    <x-admin::button type="submit" variant="warning" size="sm" icon="ri ri-refresh-line">Reset Sesi</x-admin::button>
                </form>
                <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline-flex"
                      data-confirm="Aktifkan (dan buat akun bila belum ada) seluruh siswa{{ $selectedClassName ? ' di '.$selectedClassName : '' }}?">
                    @csrf <input type="hidden" name="action" value="activate_all">
                    @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-check-double-line">Aktifkan Semua</x-admin::button>
                </form>
                <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline-flex"
                      data-confirm="Nonaktifkan seluruh akun siswa{{ $selectedClassName ? ' di '.$selectedClassName : '' }}?">
                    @csrf <input type="hidden" name="action" value="deactivate_all">
                    @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
                    <x-admin::button type="submit" variant="danger" size="sm" icon="ri ri-forbid-line">Nonaktifkan Semua</x-admin::button>
                </form>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                <span class="rounded-full border border-line bg-surface px-2.5 py-0.5 text-ink-muted">
                    Total <strong class="font-mono text-ink-strong">{{ $totalStudents ?? 0 }}</strong>
                </span>
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                    Aktif <strong class="font-mono">{{ $totalActiveAccounts ?? 0 }}</strong>
                </span>
                <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    Online <strong class="font-mono">{{ $totalActiveSessions ?? 0 }}</strong>
                </span>
            </div>
        </div>
    </x-admin::card>

    {{-- ── Tabel Akun Siswa ────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex items-center justify-between border-b border-line bg-surface-muted px-4 py-3">
            <h6 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                <i class="ri ri-group-fill text-primary"></i> Daftar Akun Siswa
            </h6>
            <span class="rounded-full border border-line bg-surface px-2.5 py-0.5 font-mono text-[11px] font-semibold text-ink-muted">
                {{ $students->total() }} hasil
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-xs">
                <thead class="border-b border-line bg-surface-muted/70 text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-3 py-2.5 text-center">No</th>
                        <th scope="col" class="min-w-[200px] px-3 py-2.5 text-left">Siswa</th>
                        <th scope="col" class="w-28 px-3 py-2.5 text-left">No. Peserta</th>
                        <th scope="col" class="w-28 px-3 py-2.5 text-center">Kelas</th>
                        <th scope="col" class="w-36 px-3 py-2.5 text-left">Username</th>
                        <th scope="col" class="w-28 px-3 py-2.5 text-center">Status</th>
                        <th scope="col" class="w-24 px-3 py-2.5 text-center">Sesi</th>
                        <th scope="col" class="w-32 px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $i => $st)
                        @php
                            $hasAccount = $st->user !== null;
                            $isActive = $hasAccount && (bool) $st->user->is_active;
                            $isOnline = $hasAccount && $st->user->current_session_id && $st->user->current_session_id !== $sesiDicabut;
                        @endphp
                        <tr class="align-middle transition hover:bg-surface-muted/60">
                            <td class="border-l-2 px-3 py-2.5 text-center font-mono text-ink-muted {{ $isActive ? 'border-l-emerald-500' : ($hasAccount ? 'border-l-rose-400' : 'border-l-transparent') }}">
                                {{ $students->firstItem() + $i }}
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="font-bold text-ink-strong">{{ $st->name }}</div>
                                <div class="mt-0.5 font-mono text-[10.5px] text-ink-muted">
                                    NIS: {{ $st->nis ?? '—' }}
                                    @if ($st->nisn)
                                        <span class="mx-1">&middot;</span> NISN: {{ $st->nisn }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $st->participant_number ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-center">
                                <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                                    {{ $st->classroom?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 font-mono">
                                @if ($hasAccount)
                                    <span class="font-bold text-primary">{{ $st->user->username }}</span>
                                @else
                                    <span class="italic text-ink-muted opacity-70">Belum dibuat</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                @if (! $hasAccount)
                                    <span class="inline-flex items-center rounded-full bg-surface-muted px-2 py-0.5 text-[11px] font-medium text-ink-muted">Tanpa Akun</span>
                                @elseif ($isActive)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        <i class="ri ri-checkbox-circle-fill"></i> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                                        <i class="ri ri-close-circle-fill"></i> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-center">
                                @if ($isOnline)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Online
                                    </span>
                                @else
                                    <span class="text-[11px] text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @if (! $hasAccount)
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.activate', $st->id) }}" class="inline-flex">
                                            @csrf
                                            <x-admin::button type="submit" variant="primary" size="xs" icon="ri ri-user-add-line">Buat Akun</x-admin::button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.toggle_status', $st->user->id) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border transition {{ $isActive ? 'border-rose-200 bg-rose-50 text-rose-600 hover:border-rose-600 hover:bg-rose-600 hover:text-white dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400' : 'border-emerald-200 bg-emerald-50 text-emerald-600 hover:border-emerald-600 hover:bg-emerald-600 hover:text-white dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-400' }}"
                                                    title="{{ $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                                    aria-label="{{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }} {{ $st->name }}">
                                                <i class="ri {{ $isActive ? 'ri-toggle-fill' : 'ri-toggle-line' }} text-sm" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        @if ($isOnline)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.siswa.reset_login', $st->user->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Paksa logout {{ $st->name }}?">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-600 transition hover:border-violet-600 hover:bg-violet-600 hover:text-white dark:border-violet-900 dark:bg-violet-950/40 dark:text-violet-400"
                                                        title="Reset Sesi / Paksa Logout"
                                                        aria-label="Reset sesi {{ $st->name }}">
                                                    <i class="ri ri-logout-box-r-line text-sm" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $st->user->id }}, @js($st->name), @js($st->user->username), @js($st->nisn ?: $st->nis ?: '123456'))"
                                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-primary/30 bg-primary/10 text-primary transition hover:border-primary hover:bg-primary hover:text-white"
                                                title="Reset Kata Sandi"
                                                aria-label="Reset password {{ $st->name }}">
                                            <i class="ri ri-key-2-line text-sm" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center">
                                <x-admin::empty-state icon="ri-group-line"
                                    title="Tidak Ada Data"
                                    text="Tidak ada data siswa yang cocok dengan filter."
                                    size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
                <div class="text-xs font-semibold text-ink-muted">
                    Halaman <strong class="text-ink-strong">{{ $students->currentPage() }}</strong> dari <strong class="text-ink-strong">{{ $students->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong class="text-ink-strong">{{ $students->total() }}</strong> total entri
                </div>
                <div>{{ $students->withQueryString()->links() }}</div>
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Reset Password ─────────────────────────────────────────────── --}}
    <x-admin::modal id="modalResetSiswaPass" title="Reset Kata Sandi Siswa" header-icon="ri ri-key-2-line" size="modal-sm" open="modalPasswordOpen" dismiss="modalPasswordOpen = false">
        <form id="formResetSiswaPass" :action="'{{ url('cbt/admin/users/siswa') }}/' + currentUser.id + '/reset-password'" method="POST">
            @csrf
            <div class="space-y-3 p-1">
                <div class="rounded-lg border border-line bg-surface-muted px-3 py-2 text-xs text-ink">
                    Reset sandi untuk <strong class="text-ink-strong" x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono font-semibold text-primary"></span>)
                </div>
                <div>
                    <label for="reset_siswa_password" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru</label>
                    <x-admin::form-input id="reset_siswa_password" name="password" x-model="currentUser.defaultPass" required class="font-mono" />
                    <div class="mt-1 text-[11px] text-ink-muted">Standar sandi peserta adalah NISN (atau NIS bila NISN kosong).</div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" size="sm" @click="modalPasswordOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" form="formResetSiswaPass" variant="warning" size="sm" icon="ri ri-save-line">Simpan Password</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection
