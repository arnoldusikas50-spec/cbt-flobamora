@extends('layouts.cbt_admin')
@section('title', 'User Panitia & Pengawas')
@section('page-title', 'Manajemen User Panitia & Pengawas')
@section('page-icon', 'ri-shield-keyhole-fill')
@section('page-subtitle', 'Kelola akun panitia, proktor, dan hak monitoring sesi ujian')

@section('page-actions')
    <x-admin::button variant="primary" size="sm" icon="ri ri-user-add-fill"
        @click="window.dispatchEvent(new CustomEvent('panitia-open-create'))">
        Tambah Panitia / Pengawas
    </x-admin::button>
@endsection

@section('content')
<div class="fade-in-up" x-data="userPanitiaPage()" @panitia-open-create.window="modalCreateOpen = true">

    {{-- ── Table card ───────────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Panitia & Pengawas" icon="ri ri-shield-keyhole-fill" padding="p-0" class="mb-5 overflow-hidden">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('cbt.admin.users.panitia.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="filter_role_panitia" class="sr-only">Filter peran</label>
                    <select name="role" id="filter_role_panitia"
                            onchange="this.form.submit()"
                            class="h-[34px] w-auto rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <option value="">Semua Peran</option>
                        <option value="panitia"  {{ $roleFilter === 'panitia'  ? 'selected' : '' }}>Panitia</option>
                        <option value="pengawas" {{ $roleFilter === 'pengawas' ? 'selected' : '' }}>Pengawas</option>
                    </select>
                    <div class="relative w-full sm:w-[220px]">
                        <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                        <input type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari nama / username…"
                               aria-label="Cari nama atau username"
                               class="w-full h-[34px] rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    </div>
                    <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-filter-3-line" class="h-[34px]">Filter</x-admin::button>
                    @if ($search || $roleFilter)
                        <x-admin::button variant="ghost" size="sm" icon="ri ri-close-circle-line" href="{{ route('cbt.admin.users.panitia.index') }}" class="h-[34px]">Reset</x-admin::button>
                    @endif
                </form>
                <x-admin::badge variant="secondary">{{ $users->total() }} akun</x-admin::badge>
            </div>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-2.5 text-center font-semibold">#</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Lengkap</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Username</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Peran</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Status</th>
                        <th scope="col" class="px-4 py-2.5 text-center font-semibold">Sesi</th>
                        <th scope="col" class="w-[165px] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($users as $i => $u)
                        @php
                            $inisial = collect(explode(' ', trim($u->name)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                ->implode('') ?: 'P';
                            $warnaAvatar = $u->role === 'panitia'
                                ? 'bg-primary/10 text-primary'
                                : 'bg-info/10 text-info';
                        @endphp
                        <tr class="align-middle transition hover:bg-surface-muted/70">
                            <td class="whitespace-nowrap px-4 py-3 text-center font-mono text-xs text-ink-muted">{{ $users->firstItem() + $i }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full {{ $warnaAvatar }} text-xs font-bold" aria-hidden="true">
                                        {{ $inisial }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="truncate font-semibold text-ink-strong">{{ $u->name }}</div>
                                        @if ($u->email)
                                            <div class="truncate text-xs text-ink-muted">{{ $u->email }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">
                                <button type="button"
                                        @click="salinUsername(@js($u->username))"
                                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-surface-muted px-2 py-0.5 font-bold text-primary transition hover:bg-primary/10"
                                        title="Klik untuk menyalin username"
                                        aria-label="Salin username {{ $u->username }}">
                                    <span>{{ $u->username }}</span>
                                    <i class="ri ri-file-copy-line text-[0.65rem] opacity-70" aria-hidden="true"></i>
                                </button>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if ($u->role === 'panitia')
                                    <x-admin::badge variant="primary" icon="ri-shield-line">Panitia</x-admin::badge>
                                @else
                                    <x-admin::badge variant="info" icon="ri-computer-line">Pengawas</x-admin::badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if ($u->is_active)
                                    <x-admin::badge variant="success" icon="ri-checkbox-circle-fill">Aktif</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger" icon="ri-close-circle-fill">Nonaktif</x-admin::badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                @if ($u->current_session_id)
                                    <x-admin::badge variant="warning"><i class="ri ri-circle-fill text-[0.4rem]" aria-hidden="true"></i> Online</x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Idle</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-center">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <button type="button"
                                            @click="openEdit(@js(['id' => $u->id, 'name' => $u->name, 'username' => $u->username, 'email' => $u->email, 'role' => $u->role]))"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Edit" aria-label="Edit {{ $u->name }}">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                        <span class="sr-only">Edit {{ $u->name }}</span>
                                    </button>
                                    <button type="button"
                                            @click="openPassword({{ $u->id }}, @js($u->name), @js($u->username))"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#2563eb_22%,transparent)] bg-[color-mix(in_srgb,#2563eb_12%,transparent)] text-[#2563eb] hover:border-[#2563eb] hover:bg-[#2563eb]" title="Reset Password" aria-label="Reset password {{ $u->name }}">
                                        <i class="ri ri-key-fill" aria-hidden="true"></i>
                                        <span class="sr-only">Reset password {{ $u->name }}</span>
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST"
                                              action="{{ route('cbt.admin.users.panitia.toggle_status', $u->id) }}"
                                              class="inline-flex"
                                              data-confirm="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $u->name }}?">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 {{ $u->is_active ? 'border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]' : 'border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]' }}"
                                                    title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                                    aria-label="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $u->name }}">
                                                <i class="ri {{ $u->is_active ? 'ri-toggle-fill' : 'ri-toggle-line' }}" aria-hidden="true"></i>
                                                <span class="sr-only">{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $u->name }}</span>
                                            </button>
                                        </form>
                                        @if ($u->current_session_id)
                                            <form method="POST"
                                                  action="{{ route('cbt.admin.users.panitia.reset_login', $u->id) }}"
                                                  class="inline-flex"
                                                  data-confirm="Reset sesi login {{ $u->name }}?">
                                                @csrf
                                                <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" title="Reset Sesi" aria-label="Reset sesi {{ $u->name }}">
                                                    <i class="ri ri-refresh-line" aria-hidden="true"></i>
                                                    <span class="sr-only">Reset sesi {{ $u->name }}</span>
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('cbt.admin.users.panitia.destroy', $u->id) }}"
                                              class="inline-flex" data-confirm="Hapus akun {{ $u->name }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus" aria-label="Hapus {{ $u->name }}">
                                                <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                                <span class="sr-only">Hapus {{ $u->name }}</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-shield-keyhole-line"
                                    title="Tidak Ada Data"
                                    text="Tidak ada data panitia atau pengawas ditemukan."
                                    size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
                <div class="text-xs font-semibold text-ink-muted">
                    Halaman <strong class="text-ink-strong">{{ $users->currentPage() }}</strong> dari <strong class="text-ink-strong">{{ $users->lastPage() }}</strong>
                    &nbsp;&bull;&nbsp; <strong class="text-ink-strong">{{ $users->total() }}</strong> total entri
                </div>
                <div>{{ $users->withQueryString()->links() }}</div>
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah ────────────────────────────────────────────────────── --}}
    <x-admin::modal id="modalCreatePanitia" title="Tambah Panitia / Pengawas" header-icon="ri ri-user-add-fill" size="modal-md" open="modalCreateOpen" dismiss="modalCreateOpen = false">
        <form id="formCreatePanitia" method="POST" action="{{ route('cbt.admin.users.panitia.store') }}">
            @csrf
            <div class="grid grid-cols-12 gap-3.5 p-1">
                <div class="col-span-12">
                    <label for="name" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <x-admin::form-input id="name" name="name" required placeholder="Contoh: Pengawas Ruang 01" />
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="role" class="mb-1 block text-xs font-semibold text-ink-muted">Peran <span class="text-rose-500">*</span></label>
                    <select id="role" name="role" required
                            class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <option value="pengawas">Pengawas</option>
                        <option value="panitia">Panitia</option>
                    </select>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="username" class="mb-1 block text-xs font-semibold text-ink-muted">Username <span class="text-rose-500">*</span></label>
                    <x-admin::form-input id="username" name="username" required class="font-mono" />
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="email" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                    <x-admin::form-input id="email" type="email" name="email" />
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="password" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi <span class="text-rose-500">*</span></label>
                    <div class="flex items-stretch">
                        <input :type="showCreatePass ? 'text' : 'password'" id="password" name="password" required minlength="6"
                               class="w-full rounded-l-lg border border-r-0 border-line-strong bg-surface px-3 py-2 font-mono text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <button type="button" @click="showCreatePass = !showCreatePass"
                                class="inline-flex shrink-0 cursor-pointer items-center border border-line-strong bg-surface px-2.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                                :title="showCreatePass ? 'Sembunyikan sandi' : 'Lihat sandi'">
                            <i class="ri" :class="showCreatePass ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="mt-1 text-[0.7rem] text-ink-muted">Minimal 6 karakter</p>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" size="sm" @click="modalCreateOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" form="formCreatePanitia" variant="primary" size="sm" icon="ri ri-save-line">Simpan Akun</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

    {{-- ── Modal Edit ──────────────────────────────────────────────────────── --}}
    <x-admin::modal id="modalEditPanitia" title="Edit Panitia / Pengawas" header-icon="ri ri-edit-box-line" size="modal-md" open="modalEditOpen" dismiss="modalEditOpen = false">
        <form id="formEditPanitia" :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id" method="POST">
            @csrf @method('PUT')
            <div class="grid grid-cols-12 gap-3.5 p-1">
                <div class="col-span-12">
                    <label for="name-2" class="mb-1 block text-xs font-semibold text-ink-muted">Nama Lengkap</label>
                    <x-admin::form-input id="name-2" name="name" x-model="currentUser.name" required />
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="role-2" class="mb-1 block text-xs font-semibold text-ink-muted">Peran</label>
                    <select id="role-2" name="role" x-model="currentUser.role"
                            class="w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <option value="pengawas">Pengawas</option>
                        <option value="panitia">Panitia</option>
                    </select>
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="username-2" class="mb-1 block text-xs font-semibold text-ink-muted">Username</label>
                    <x-admin::form-input id="username-2" name="username" x-model="currentUser.username" required class="font-mono" />
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="email-2" class="mb-1 block text-xs font-semibold text-ink-muted">Email</label>
                    <x-admin::form-input id="email-2" type="email" name="email" x-model="currentUser.email" />
                </div>
                <div class="col-span-12 md:col-span-6">
                    <label for="password-2" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru</label>
                    <div class="flex items-stretch">
                        <input :type="showEditPass ? 'text' : 'password'" id="password-2" name="password"
                               x-model="editPassword" placeholder="Kosongkan jika tidak diubah" minlength="6"
                               class="w-full rounded-l-lg border border-r-0 border-line-strong bg-surface px-3 py-2 font-mono text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <button type="button" @click="showEditPass = !showEditPass"
                                class="inline-flex shrink-0 cursor-pointer items-center border border-line-strong bg-surface px-2.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                                :title="showEditPass ? 'Sembunyikan sandi' : 'Lihat sandi'">
                            <i class="ri" :class="showEditPass ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="mt-1 text-[0.7rem] text-ink-muted">Minimal 6 karakter, kosongkan jika tidak diubah</p>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" size="sm" @click="modalEditOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" form="formEditPanitia" variant="primary" size="sm" icon="ri ri-save-line">Perbarui</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

    {{-- ── Modal Reset Password ─────────────────────────────────────────────── --}}
    <x-admin::modal id="modalResetPanitiaPass" title="Reset Kata Sandi" header-icon="ri ri-key-fill" size="modal-sm" open="modalPasswordOpen" dismiss="modalPasswordOpen = false">
        <form id="formResetPanitiaPass" :action="'{{ url('cbt/admin/users/panitia') }}/' + currentUser.id + '/change-password'" method="POST">
            @csrf
            <div class="space-y-3 p-1">
                <div class="rounded-lg border border-line bg-surface-muted px-3 py-2 text-xs text-ink">
                    Reset sandi untuk <strong class="text-ink-strong" x-text="currentUser.name"></strong>
                    (<span x-text="currentUser.username" class="font-mono font-semibold text-primary"></span>)
                </div>
                <div>
                    <label for="password-3" class="mb-1 block text-xs font-semibold text-ink-muted">Kata Sandi Baru <span class="text-rose-500">*</span></label>
                    <div class="flex items-stretch">
                        <input :type="showResetPass ? 'text' : 'password'" id="password-3" name="password"
                               x-model="resetPassword" required minlength="6"
                               class="w-full rounded-l-lg border border-r-0 border-line-strong bg-surface px-3 py-2 font-mono text-xs text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                        <button type="button" @click="showResetPass = !showResetPass"
                                class="inline-flex shrink-0 cursor-pointer items-center border border-line-strong bg-surface px-2.5 text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                                :title="showResetPass ? 'Sembunyikan sandi' : 'Lihat sandi'">
                            <i class="ri" :class="showResetPass ? 'ri-eye-close-line' : 'ri-eye-line'" aria-hidden="true"></i>
                        </button>
                        <button type="button" @click="resetPassword = generatePassword()"
                                class="inline-flex shrink-0 cursor-pointer items-center rounded-r-lg border border-l-0 border-line-strong bg-surface px-2.5 text-xs font-semibold text-ink transition hover:bg-surface-muted"
                                title="Buat sandi acak">
                            <i class="ri ri-shuffle-line" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[0.7rem] text-ink-muted">
                        <span>Minimal 6 karakter</span>
                        <button type="button" @click="resetPassword = '123456'" class="cursor-pointer font-semibold text-primary hover:underline">
                            Pakai default (123456)
                        </button>
                    </div>
                </div>
            </div>
        </form>
        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" size="sm" @click="modalPasswordOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" form="formResetPanitiaPass" variant="warning" size="sm" icon="ri ri-save-line">Simpan Password</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
function userPanitiaPage() {
    return {
        modalCreateOpen: false,
        modalEditOpen: false,
        modalPasswordOpen: false,
        showCreatePass: false,
        showEditPass: false,
        showResetPass: false,
        editPassword: '',
        resetPassword: '123456',
        currentUser: { id: null, name: '', username: '', email: '', role: 'panitia' },

        openEdit(u) {
            this.currentUser = {
                id: u.id,
                name: u.name || '',
                username: u.username || '',
                email: u.email || '',
                role: u.role || 'panitia',
            };
            this.editPassword = '';
            this.showEditPass = false;
            this.modalEditOpen = true;
        },

        openPassword(id, name, username) {
            this.currentUser = { id, name, username };
            this.resetPassword = '123456';
            this.showResetPass = true;
            this.modalPasswordOpen = true;
        },

        generatePassword() {
            return Math.random().toString(36).slice(2, 10);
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
