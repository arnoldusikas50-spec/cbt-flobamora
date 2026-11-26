@extends('layouts.cbt_admin')
@section('title', 'User Guru')
@section('page-title', 'Manajemen User Guru')
@section('page-icon', 'bi-person-video3')
@section('page-subtitle', 'Kelola akun akses portal guru, status aktivasi, kata sandi, dan sesi login')

@section('breadcrumbs')
    <li class="breadcrumb-item active">User Guru</li>
@endsection

@section('content')
<div class="fade-in-up" x-data="userGuruPage()">

    {{-- ── Bilah aksi massal & filter ──────────────────────────────────────── --}}
    <x-admin::card class="mb-5" padding="p-4">
        <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
            <div class="flex flex-wrap items-center gap-2">
                <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline-flex"
                      data-confirm="Aktifkan seluruh akun guru?">
                    @csrf
                    <input type="hidden" name="action" value="activate_all">
                    <x-admin::button type="submit" variant="success" size="sm" icon="bi bi-check-all">Aktifkan Semua</x-admin::button>
                </form>
                <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline-flex"
                      data-confirm="Nonaktifkan seluruh akun guru?">
                    @csrf
                    <input type="hidden" name="action" value="deactivate_all">
                    <x-admin::button type="submit" variant="danger" size="sm" icon="bi bi-slash-circle">Nonaktifkan Semua</x-admin::button>
                </form>
            </div>

            <form method="GET" action="{{ route('cbt.admin.users.guru.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="filter_status_guru" class="sr-only">Filter status akun</label>
                <select name="status" id="filter_status_guru" onchange="this.form.submit()"
                        class="w-full rounded-lg border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary sm:w-auto">
                    <option value="">Semua Status</option>
                    <option value="active"     {{ $status === 'active'     ? 'selected' : '' }}>Hanya Aktif</option>
                    <option value="inactive"   {{ $status === 'inactive'   ? 'selected' : '' }}>Hanya Nonaktif</option>
                    <option value="no_account" {{ $status === 'no_account' ? 'selected' : '' }}>Belum Ada Akun</option>
                </select>

                <div class="w-full sm:w-56">
                    <x-admin::form-input name="search" :value="$search" icon="bi bi-search" placeholder="Cari nama / NIP / username…" />
                </div>

                <x-admin::button type="submit" variant="primary" size="sm" icon="bi bi-funnel">Filter</x-admin::button>
                @if ($search || $status)
                    <x-admin::button variant="secondary" size="sm" icon="bi bi-x-circle" href="{{ route('cbt.admin.users.guru.index') }}">Reset</x-admin::button>
                @endif
            </form>
        </div>
    </x-admin::card>

    {{-- ── Tabel Daftar Akun Guru ──────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Akun Guru" icon="bi bi-person-video3" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $teachers->total() }} guru</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-3 text-center font-semibold">#</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold">Nama Guru</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold">NIP</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold">Username</th>
                        <th scope="col" class="px-4 py-3 text-center font-semibold">Status Akun</th>
                        <th scope="col" class="px-4 py-3 text-center font-semibold">Sesi Aktif</th>
                        <th scope="col" class="px-4 py-3 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($teachers as $i => $t)
                        @php
                            $inisial = collect(explode(' ', trim($t->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                ->implode('') ?: 'G';
                            $emailTampil = $t->email ?: $t->user?->email;
                        @endphp
                        <tr class="align-middle transition hover:bg-surface-muted/70">
                            <td class="whitespace-nowrap px-4 py-3 text-center font-mono text-xs text-ink-muted">
                                {{ $teachers->firstItem() + $i }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true">
                                        {{ $inisial }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="truncate font-semibold text-ink-strong">{{ $t->name }}</div>
                                        @if ($emailTampil)
                                            <div class="truncate text-xs text-ink-muted">{{ $emailTampil }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-muted">
                                {{ $t->nip ?: '—' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                                @if ($t->user)
                                    <button type="button"
                                            @click="salinUsername(@js($t->user->username))"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-surface-muted px-2 py-0.5 font-bold text-primary transition hover:bg-primary/10"
                                            title="Klik untuk menyalin username">
                                        <span>{{ $t->user->username }}</span>
                                        <i class="bi bi-copy text-[0.65rem] opacity-70" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <span class="italic text-ink-muted opacity-70">Belum dibuat</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if (! $t->user)
                                    <x-admin::badge variant="secondary">Tanpa Akun</x-admin::badge>
                                @elseif ($t->user->is_active)
                                    <x-admin::badge variant="success" icon="bi-check-circle-fill">Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger" icon="bi-x-circle-fill">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if ($t->user && $t->user->current_session_id)
                                    <x-admin::badge variant="warning">
                                        <i class="bi bi-circle-fill text-[0.4rem]" aria-hidden="true"></i> Online
                                    </x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <div class="btn-action-group justify-center">
                                    @if (! $t->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.activate', $t->id) }}" class="inline-flex">
                                            @csrf
                                            <x-admin::button type="submit" variant="primary" size="xs" icon="bi bi-plus-circle">Buat Akun</x-admin::button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.toggle_status', $t->user->id) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit"
                                                    class="btn-action {{ $t->user->is_active ? 'btn-action-status' : 'btn-action-delete' }}"
                                                    title="{{ $t->user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
                                                <i class="bi {{ $t->user->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                                <span class="sr-only">{{ $t->user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</span>
                                            </button>
                                        </form>
                                        @if ($t->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.guru.reset_login', $t->user->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Reset sesi login {{ $t->name }}?">
                                                @csrf
                                                <button type="submit" class="btn-action btn-action-edit" title="Reset sesi login">
                                                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                                                    <span class="sr-only">Reset sesi login</span>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $t->user->id }}, @js($t->name), @js($t->user->username))"
                                                class="btn-action btn-action-view" title="Reset kata sandi">
                                            <i class="bi bi-key-fill" aria-hidden="true"></i>
                                            <span class="sr-only">Reset kata sandi</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="bi-person-video3" message="Tidak ada data guru ditemukan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($teachers->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $teachers->withQueryString()->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Modal Reset Kata Sandi ──────────────────────────────────────────── --}}
    <div x-show="modalPasswordOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1055] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="modalResetGuruPass"
         @keydown.escape.window="modalPasswordOpen = false" @click.self="modalPasswordOpen = false">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between gap-3 border-b border-line bg-surface-muted px-5 py-3">
                <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong" id="modalResetGuruPass">
                    <i class="bi bi-key-fill text-amber-500" aria-hidden="true"></i> Reset Kata Sandi Guru
                </h4>
                <button type="button" @click="modalPasswordOpen = false" aria-label="Tutup"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface hover:text-ink-strong">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <form :action="'{{ url('cbt/admin/users/guru') }}/' + currentUser.id + '/reset-password'" method="POST">
                @csrf
                <div class="space-y-3 p-5">
                    <div class="rounded-lg border border-line bg-surface-muted/60 px-3 py-2 text-xs text-ink">
                        Reset sandi untuk <strong class="text-ink-strong" x-text="currentUser.name"></strong>
                        (<span x-text="currentUser.username" class="font-mono font-semibold text-primary"></span>)
                    </div>
                    <div>
                        <label for="reset_guru_password" class="mb-1 block text-xs font-semibold text-ink-strong">Kata Sandi Baru</label>
                        <div class="flex items-stretch">
                            <input :type="showPass ? 'text' : 'password'" id="reset_guru_password" name="password"
                                   x-model="newPassword" required minlength="6"
                                   class="w-full rounded-l-lg border border-r-0 border-line bg-surface px-3 py-2 font-mono text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                            <button type="button" @click="showPass = !showPass"
                                    class="inline-flex shrink-0 cursor-pointer items-center border border-line bg-surface px-2.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                                    :title="showPass ? 'Sembunyikan sandi' : 'Lihat sandi'">
                                <i class="bi" :class="showPass ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
                            </button>
                            <button type="button" @click="newPassword = Math.random().toString(36).slice(2, 10)"
                                    class="inline-flex shrink-0 cursor-pointer items-center rounded-r-lg border border-l-0 border-line bg-surface px-2.5 text-xs font-semibold text-ink transition hover:bg-surface-muted"
                                    title="Buat sandi acak">
                                <i class="bi bi-shuffle" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-[0.7rem] text-ink-muted">
                            <span>Minimal 6 karakter</span>
                            <button type="button" @click="newPassword = '123456'" class="cursor-pointer font-semibold text-primary hover:underline">
                                Pakai default (123456)
                            </button>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-5 py-3">
                    <x-admin::button type="button" variant="secondary" size="sm" @click="modalPasswordOpen = false">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="warning" size="sm" icon="bi bi-save">Simpan Password</x-admin::button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function userGuruPage() {
    return {
        modalPasswordOpen: false,
        showPass: true,
        newPassword: '123456',
        currentUser: { id: null, name: '', username: '' },

        openPassword(id, name, username) {
            this.currentUser = { id, name, username };
            this.newPassword = '123456';
            this.showPass = true;
            this.modalPasswordOpen = true;
        },

        salinUsername(username) {
            const sukses = () => cbtToast('success', 'Username "' + username + '" tersalin.');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(username).then(sukses).catch(() => {});
            }
        }
    };
}
</script>
@endpush
