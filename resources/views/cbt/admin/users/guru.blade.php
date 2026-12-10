@extends('layouts.cbt_admin')
@section('title', 'User Guru')
@section('page-title', 'Manajemen User Guru')
@section('page-icon', 'ri-vidicon-line')
@section('page-subtitle', 'Kelola akun akses portal guru, status aktivasi, kata sandi, dan sesi login')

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
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-check-double-line">Aktifkan Semua</x-admin::button>
                </form>
                <form method="POST" action="{{ route('cbt.admin.users.guru.batch_activate') }}" class="inline-flex"
                      data-confirm="Nonaktifkan seluruh akun guru?">
                    @csrf
                    <input type="hidden" name="action" value="deactivate_all">
                    <x-admin::button type="submit" variant="danger" size="sm" icon="ri ri-forbid-line">Nonaktifkan Semua</x-admin::button>
                </form>
            </div>

            <form method="GET" action="{{ route('cbt.admin.users.guru.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="filter_status_guru" class="sr-only">Filter status akun</label>
                <select name="status" id="filter_status_guru" onchange="this.form.submit()"
                        class="h-[34px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 sm:w-auto">
                    <option value="">Semua Status</option>
                    <option value="active"     {{ $status === 'active'     ? 'selected' : '' }}>Hanya Aktif</option>
                    <option value="inactive"   {{ $status === 'inactive'   ? 'selected' : '' }}>Hanya Nonaktif</option>
                    <option value="no_account" {{ $status === 'no_account' ? 'selected' : '' }}>Belum Ada Akun</option>
                </select>

                <div class="relative w-full sm:w-56">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="Cari nama / NIP / username…"
                           aria-label="Cari nama, NIP, atau username"
                           class="w-full h-[34px] rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                </div>

                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-filter-3-line" class="h-[34px]">Filter</x-admin::button>
                @if ($search || $status)
                    <x-admin::button variant="ghost" size="sm" icon="ri ri-close-circle-line" href="{{ route('cbt.admin.users.guru.index') }}" class="h-[34px]">Reset</x-admin::button>
                @endif
            </form>
        </div>
    </x-admin::card>

    {{-- ── Tabel Daftar Akun Guru ──────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Akun Guru" icon="ri ri-vidicon-line" padding="p-0" class="mb-5 overflow-hidden">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $teachers->total() }} guru</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-2.5 text-center font-semibold">#</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Guru</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">NIP</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Username</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Status Akun</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Sesi Aktif</th>
                        <th scope="col" class="w-[140px] px-4 py-2.5 text-center font-semibold">Aksi</th>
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
                                        <i class="ri ri-file-copy-line text-[0.65rem] opacity-70" aria-hidden="true"></i>
                                    </button>
                                @else
                                    <span class="italic text-ink-muted opacity-70">Belum dibuat</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if (! $t->user)
                                    <x-admin::badge variant="secondary">Tanpa Akun</x-admin::badge>
                                @elseif ($t->user->is_active)
                                    <x-admin::badge variant="success" icon="ri-checkbox-circle-fill">Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger" icon="ri-close-circle-fill">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if ($t->user && $t->user->current_session_id)
                                    <x-admin::badge variant="warning">
                                        <i class="ri ri-circle-fill text-[0.4rem]" aria-hidden="true"></i> Online
                                    </x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-center">
                                <div class="inline-flex items-center justify-center gap-1">
                                    @if (! $t->user)
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.activate', $t->id) }}" class="inline-flex">
                                            @csrf
                                            <x-admin::button type="submit" variant="primary" size="xs" icon="ri ri-add-circle-line">Buat Akun</x-admin::button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('cbt.admin.users.guru.toggle_status', $t->user->id) }}" class="inline-flex">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 {{ $t->user->is_active ? 'border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]' : 'border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]' }}"
                                                    title="{{ $t->user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
                                                <i class="ri {{ $t->user->is_active ? 'ri-toggle-fill' : 'ri-toggle-line' }}" aria-hidden="true"></i>
                                                <span class="sr-only">{{ $t->user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</span>
                                            </button>
                                        </form>
                                        @if ($t->user->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.guru.reset_login', $t->user->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Reset sesi login {{ $t->name }}?">
                                                @csrf
                                                <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Reset sesi login">
                                                    <i class="ri ri-refresh-line" aria-hidden="true"></i>
                                                    <span class="sr-only">Reset sesi login</span>
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                @click="openPassword({{ $t->user->id }}, @js($t->name), @js($t->user->username))"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#2563eb_22%,transparent)] bg-[color-mix(in_srgb,#2563eb_12%,transparent)] text-[#2563eb] hover:border-[#2563eb] hover:bg-[#2563eb]" title="Reset kata sandi">
                                            <i class="ri ri-key-fill" aria-hidden="true"></i>
                                            <span class="sr-only">Reset kata sandi</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-vidicon-line" message="Tidak ada data guru ditemukan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($teachers->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
                <div class="text-xs font-semibold text-ink-muted">
                    Halaman <strong class="text-ink-strong">{{ $teachers->currentPage() }}</strong> dari <strong class="text-ink-strong">{{ $teachers->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong class="text-ink-strong">{{ $teachers->total() }}</strong> total entri
                </div>
                <div>{{ $teachers->withQueryString()->links() }}</div>
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Reset Kata Sandi ──────────────────────────────────────────── --}}
    <x-admin::modal id="modalResetGuruPass" title="Reset Kata Sandi Guru" header-icon="ri ri-key-fill" size="modal-sm" open="modalPasswordOpen" dismiss="modalPasswordOpen = false">
        <form id="formResetGuruPass" :action="'{{ url('cbt/admin/users/guru') }}/' + currentUser.id + '/reset-password'" method="POST">
            @csrf
            <div class="space-y-3 p-1">
                <div class="rounded-lg border border-line bg-surface-muted px-3 py-2 text-xs text-ink">
                    Reset sandi untuk <strong class="text-ink-strong" x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono font-semibold text-primary"></span>)
                </div>
                <div>
                    <label for="reset_guru_password" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru</label>
                    <div class="flex items-stretch">
                        <input :type="showPass ? 'text' : 'password'" id="reset_guru_password" name="password"
                               x-model="newPassword" required minlength="6"
                               class="w-full rounded-l-lg border border-r-0 border-line-strong bg-surface px-3 py-2 font-mono text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <button type="button" @click="showPass = !showPass"
                                class="inline-flex shrink-0 cursor-pointer items-center border border-line-strong bg-surface px-2.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                                :title="showPass ? 'Sembunyikan sandi' : 'Lihat sandi'">
                            <i class="ri" :class="showPass ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                        </button>
                        <button type="button" @click="newPassword = Math.random().toString(36).slice(2, 10)"
                                class="inline-flex shrink-0 cursor-pointer items-center rounded-r-lg border border-l-0 border-line-strong bg-surface px-2.5 text-xs font-semibold text-ink transition hover:bg-surface-muted"
                                title="Buat sandi acak">
                            <i class="ri ri-shuffle-line" aria-hidden="true"></i>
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
        </form>
        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" size="sm" @click="modalPasswordOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" form="formResetGuruPass" variant="warning" size="sm" icon="ri ri-save-line">Simpan Password</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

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
            const sukses = () => {
                if (typeof window.cbtToast === 'function') {
                    window.cbtToast('success', 'Username "' + username + '" tersalin.');
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(username).then(sukses).catch(() => this.fallbackCopy(username, sukses));
            } else {
                this.fallbackCopy(username, sukses);
            }
        },

        fallbackCopy(text, onDone) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try {
                document.execCommand('copy');
                onDone();
            } finally {
                document.body.removeChild(ta);
            }
        }
    };
}
</script>
@endpush
