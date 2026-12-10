@extends('layouts.cbt_admin')
@section('title', 'User Siswa')
@section('page-title', 'Manajemen User Siswa')
@section('page-icon', 'ri-group-fill')
@section('page-subtitle', 'Kelola akun siswa, status aktivasi, dan sesi ujian berjalan')

@section('content')
<div class="fade-in-up" x-data="{
    modalPasswordOpen: false,
    currentUser: { id: null, name: '', username: '', defaultPass: '' },
    openPassword(id, name, username, defaultPass) {
        this.currentUser = { id, name, username, defaultPass };
        this.modalPasswordOpen = true;
    }
}">

    {{-- ── Bilah aksi massal & filter ──────────────────────────────────────── --}}
    <x-admin::card class="mb-5" padding="p-4">
        <div class="flex flex-col justify-between gap-3 xl:flex-row xl:items-center">
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_reset_login') }}" class="inline-flex"
                      data-confirm="Reset seluruh sesi login siswa?">
                    @csrf
                    @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
                    <x-admin::button type="submit" variant="warning" size="sm" icon="ri ri-refresh-line">Reset Semua Sesi</x-admin::button>
                </form>
                <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline-flex"
                      data-confirm="Aktifkan seluruh akun siswa?">
                    @csrf <input type="hidden" name="action" value="activate_all">
                    @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-check-double-line">Aktifkan Semua</x-admin::button>
                </form>
                <form method="POST" action="{{ route('cbt.admin.users.siswa.batch_activate') }}" class="inline-flex"
                      data-confirm="Nonaktifkan seluruh akun siswa?">
                    @csrf <input type="hidden" name="action" value="deactivate_all">
                    @if ($classroomId) <input type="hidden" name="classroom_id" value="{{ $classroomId }}"> @endif
                    <x-admin::button type="submit" variant="danger" size="sm" icon="ri ri-forbid-line">Nonaktifkan Semua</x-admin::button>
                </form>
            </div>

            <form method="GET" action="{{ route('cbt.admin.users.siswa.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="classroom_id"
                        aria-label="Filter kelas"
                        onchange="this.form.submit()"
                        class="h-[34px] w-full sm:w-auto min-w-[150px] rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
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
                        class="h-[34px] w-full sm:w-auto rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="">Semua Sesi</option>
                    <option value="has_session" {{ $sessionFilter === 'has_session' ? 'selected' : '' }}>Sedang Login</option>
                    <option value="no_session"  {{ $sessionFilter === 'no_session'  ? 'selected' : '' }}>Idle / Logout</option>
                </select>

                <div class="relative w-full sm:w-[220px]">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari NIS / nama…"
                           aria-label="Cari NIS atau nama siswa"
                           class="w-full h-[34px] rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                </div>

                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-filter-3-line" class="h-[34px]">Filter</x-admin::button>
                @if ($search || $classroomId || $sessionFilter)
                    <x-admin::button variant="ghost" size="sm" icon="ri ri-close-circle-line" href="{{ route('cbt.admin.users.siswa.index') }}" class="h-[34px]">Reset</x-admin::button>
                @endif
            </form>
        </div>
    </x-admin::card>

    {{-- ── Table Card ──────────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Akun Siswa" icon="ri ri-group-fill" padding="p-0" class="mb-5 overflow-hidden">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $students->total() }} siswa</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[50px] px-4 py-2.5 text-center font-semibold">#</th>
                        <th scope="col" class="w-[10%] px-4 py-2.5 text-left font-semibold">NIS</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-left font-semibold">No. Peserta</th>
                        <th scope="col" class="w-[19%] px-4 py-2.5 text-left font-semibold">Nama Siswa</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-left font-semibold">Kelas</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-left font-semibold">Username</th>
                        <th scope="col" class="w-[12%] px-4 py-2.5 text-center font-semibold">Status</th>
                        <th scope="col" class="w-[10%] px-4 py-2.5 text-center font-semibold">Sesi</th>
                        <th scope="col" class="w-[130px] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($students as $i => $st)
                        <tr class="align-middle transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5 text-center font-mono text-xs text-ink-muted">{{ $students->firstItem() + $i }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs font-semibold text-ink-strong">{{ $st->nis ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-ink-muted">{{ $st->participant_number ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $st->name }}</td>
                            <td class="px-4 py-2.5">
                                <x-admin::badge variant="secondary">{{ $st->classroom?->name ?? '—' }}</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs">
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
                                    <x-admin::badge variant="success" icon="ri-checkbox-circle-fill">Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger" icon="ri-close-circle-fill">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                @if ($st->user && $st->user->current_session_id)
                                    <x-admin::badge variant="warning"><i class="ri ri-circle-fill text-[0.4rem]" aria-hidden="true"></i> Online</x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1">
                                    @if (! $st->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.activate', $st->id) }}" class="inline-flex">
                                            @csrf
                                            <x-admin::button type="submit" variant="primary" size="xs" icon="ri ri-add-circle-line">Buat</x-admin::button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.siswa.toggle_status', $st->user->id) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 {{ $st->user->is_active ? 'border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]' : 'border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]' }}"
                                                    title="{{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                                    aria-label="{{ $st->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $st->name }}">
                                                <i class="ri {{ $st->user->is_active ? 'ri-toggle-fill' : 'ri-toggle-line' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                        @if ($st->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.siswa.reset_login', $st->user->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Paksa logout {{ $st->name }}?">
                                                @csrf
                                                <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Reset Sesi" aria-label="Reset sesi {{ $st->name }}">
                                                    <i class="ri ri-refresh-line" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $st->user->id }}, @js($st->name), @js($st->user->username), @js($st->nisn ?: $st->nis ?: '123456'))"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#2563eb_22%,transparent)] bg-[color-mix(in_srgb,#2563eb_12%,transparent)] text-[#2563eb] hover:border-[#2563eb] hover:bg-[#2563eb]" title="Reset Password" aria-label="Reset password {{ $st->name }}">
                                            <i class="ri ri-key-fill" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-group-line"
                                    title="Tidak Ada Data"
                                    text="Tidak ada data siswa ditemukan."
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
    <x-admin::modal id="modalResetSiswaPass" title="Reset Kata Sandi Siswa" header-icon="ri ri-key-fill" size="modal-sm" open="modalPasswordOpen" dismiss="modalPasswordOpen = false">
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
                    <div class="mt-1 text-[0.7rem] text-ink-muted">Standar sandi peserta adalah NIS siswa.</div>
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
