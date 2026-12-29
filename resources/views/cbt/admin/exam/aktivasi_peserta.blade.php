@extends('layouts.cbt_admin')
@section('title', 'Aktivasi Peserta')
@section('page-title', 'Aktivasi Peserta Ujian')
@section('page-icon', 'ri-user-follow-line')
@section('page-subtitle', 'Aktifkan atau nonaktifkan akun siswa secara massal per ruang dan sesi')

@section('content')
<div class="space-y-4" x-data="aktivasiPesertaPage()">

    {{-- ── Filter Ruang & Sesi ──────────────────────────────────────────────── --}}
    <x-admin::card padding="p-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2 lg:max-w-2xl">
                <div>
                    <label for="ruang_id" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Ruang Ujian <span class="text-rose-500">*</span>
                    </label>
                    <select id="ruang_id" x-model="ruangId" @change="loadSiswa()"
                            class="h-[36px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">— Pilih Ruang Ujian —</option>
                        @foreach ($rooms as $r)
                            <option value="{{ $r->id }}">{{ $r->name }} ({{ $r->code }} · Kap. {{ $r->capacity }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="session_id" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Sesi Ujian <span class="text-rose-500">*</span>
                    </label>
                    <select id="session_id" x-model="sessionId" @change="loadSiswa()"
                            class="h-[36px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">— Pilih Sesi Ujian —</option>
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }} ({{ substr($s->start_time, 0, 5) }}–{{ substr($s->end_time, 0, 5) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-admin::button type="button" variant="outline" size="sm" icon="ri ri-refresh-line"
                                 @click="loadSiswa()" x-bind:disabled="!ruangId || !sessionId || loading">
                    Muat Ulang
                </x-admin::button>
                <x-admin::button type="button" variant="success" size="sm" icon="ri ri-checkbox-circle-line"
                                 @click="toggleSession(true)" x-bind:disabled="!loaded || rows.length === 0 || busy">
                    Aktifkan 1 Sesi
                </x-admin::button>
                <x-admin::button type="button" variant="danger" size="sm" icon="ri ri-close-circle-line"
                                 @click="toggleSession(false)" x-bind:disabled="!loaded || rows.length === 0 || busy">
                    Nonaktifkan 1 Sesi
                </x-admin::button>
            </div>
        </div>

        <p class="mt-3 mb-0 flex items-center gap-1.5 text-[11px] text-ink-muted">
            <i class="ri ri-information-line text-primary" aria-hidden="true"></i>
            <span>Siswa yang belum memiliki akun <strong class="text-ink-strong">User</strong> akan dibuatkan otomatis saat diaktifkan (username: NISN/NIS/No. Peserta, kata sandi awal: <code class="font-mono text-ink-strong">123456</code>).</span>
        </p>
    </x-admin::card>

    {{-- ── Ringkasan Status ─────────────────────────────────────────────────── --}}
    <div x-show="loaded" x-cloak class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary">
                <i class="ri ri-group-line text-lg" aria-hidden="true"></i>
            </span>
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Total Peserta</div>
                <div class="font-mono text-sm font-extrabold text-ink-strong" x-text="rows.length + ' siswa'"></div>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/5 px-4 py-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                <i class="ri ri-user-follow-line text-lg" aria-hidden="true"></i>
            </span>
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Akun Aktif</div>
                <div class="font-mono text-sm font-extrabold text-emerald-700 dark:text-emerald-400" x-text="activeCount + ' siswa'"></div>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl border border-amber-500/30 bg-amber-500/5 px-4 py-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-400">
                <i class="ri ri-user-unfollow-line text-lg" aria-hidden="true"></i>
            </span>
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-ink-muted">Belum Aktif</div>
                <div class="font-mono text-sm font-extrabold text-amber-700 dark:text-amber-400" x-text="(rows.length - activeCount) + ' siswa'"></div>
            </div>
        </div>
    </div>

    {{-- ── Bilah Aksi Seleksi Aktif ─────────────────────────────────────────── --}}
    <div x-show="selectedIds.length > 0" x-cloak x-transition
         class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-primary/30 bg-primary/5 px-4 py-2.5 text-xs">
        <div class="flex items-center gap-2 font-semibold text-ink-strong">
            <i class="ri ri-checkbox-multiple-line text-base text-primary" aria-hidden="true"></i>
            <span><span class="font-mono font-bold text-primary" x-text="selectedIds.length"></span> peserta dipilih</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="selectedIds = []"
                    class="cursor-pointer rounded-lg border border-line bg-surface px-2.5 py-1 text-[11px] font-semibold text-ink-muted transition hover:text-ink-strong">
                Batalkan
            </button>
            <x-admin::button type="button" variant="success" size="sm" icon="ri ri-check-line"
                             @click="toggleSelected(true)" x-bind:disabled="busy">
                Aktifkan Terpilih
            </x-admin::button>
            <x-admin::button type="button" variant="danger" size="sm" icon="ri ri-forbid-line"
                             @click="toggleSelected(false)" x-bind:disabled="busy">
                Nonaktifkan Terpilih
            </x-admin::button>
        </div>
    </div>

    {{-- ── Daftar Peserta ───────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-line bg-surface-muted/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <i class="ri ri-list-check text-primary" aria-hidden="true"></i>
                <h6 class="m-0 text-sm font-bold text-ink-strong">Daftar Peserta Ruang &amp; Sesi</h6>
                <x-admin::badge variant="secondary" x-show="loaded" x-text="filteredRows.length + ' tampil'"></x-admin::badge>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-show="loaded" x-cloak>
                <div class="relative w-full sm:w-56">
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search" x-model="search" placeholder="Cari nama / NIS / no. peserta…"
                           class="h-[34px] w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <select x-model="filterStatus" aria-label="Filter status akun"
                        class="h-[34px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="no_account">Belum Punya Akun</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-11 px-3 py-2.5 text-center">
                            <input type="checkbox"
                                   class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                   :checked="allFilteredSelected"
                                   :disabled="!loaded || filteredRows.length === 0"
                                   @change="toggleSelectAll($event.target.checked)"
                                   aria-label="Pilih semua peserta tampil">
                        </th>
                        <th scope="col" class="w-12 px-2 py-2.5 text-center">No</th>
                        <th scope="col" class="px-3 py-2.5 text-left">Nama Peserta</th>
                        <th scope="col" class="w-36 px-3 py-2.5 text-left">No. Peserta / NIS</th>
                        <th scope="col" class="w-20 px-3 py-2.5 text-center">Meja</th>
                        <th scope="col" class="w-36 px-3 py-2.5 text-left">Username</th>
                        <th scope="col" class="w-36 px-3 py-2.5 text-center">Status Akun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <template x-if="!loaded && !loading">
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <x-admin::empty-state icon="ri-user-follow-line" title="Pilih Ruang & Sesi" text="Pilih ruang ujian dan sesi di atas untuk memuat daftar peserta." size="sm" />
                            </td>
                        </tr>
                    </template>

                    <template x-if="loading">
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-ink-muted">
                                <i class="ri ri-loader-4-line mr-1.5 inline-block animate-spin text-base align-middle"></i>
                                Memuat daftar peserta…
                            </td>
                        </tr>
                    </template>

                    <template x-for="(row, idx) in filteredRows" :key="row.id">
                        <tr class="transition hover:bg-surface-muted/60" :class="selectedIds.includes(row.id) ? 'bg-primary/5' : ''">
                            <td class="px-3 py-2.5 text-center">
                                <input type="checkbox" :value="row.id" x-model="selectedIds"
                                       class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                       :aria-label="'Pilih ' + row.name">
                            </td>
                            <td class="px-2 py-2.5 text-center font-mono text-ink-muted" x-text="idx + 1"></td>
                            <td class="px-3 py-2.5 font-semibold text-ink-strong" x-text="row.name"></td>
                            <td class="px-3 py-2.5">
                                <div class="font-mono font-semibold text-primary" x-text="row.participant_number || '—'"></div>
                                <div class="font-mono text-[10.5px] text-ink-muted">NIS: <span x-text="row.nis || '—'"></span></div>
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono font-bold text-ink-strong" x-text="row.seat_number || '—'"></td>
                            <td class="px-3 py-2.5 font-mono text-ink-muted" x-text="row.username || '—'"></td>
                            <td class="px-3 py-2.5 text-center">
                                <template x-if="row.has_account && row.is_active">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                        <i class="ri ri-checkbox-circle-fill"></i> Aktif
                                    </span>
                                </template>
                                <template x-if="row.has_account && !row.is_active">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700 dark:text-rose-400">
                                        <i class="ri ri-close-circle-fill"></i> Nonaktif
                                    </span>
                                </template>
                                <template x-if="!row.has_account">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                                        <i class="ri ri-user-add-line"></i> Belum Ada Akun
                                    </span>
                                </template>
                            </td>
                        </tr>
                    </template>

                    <template x-if="loaded && !loading && filteredRows.length === 0">
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <x-admin::empty-state icon="ri-group-line" message="Tidak ada peserta pada ruang dan sesi ini." size="sm" />
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </x-admin::card>

</div>
@endsection

@push('scripts')
<script>
function aktivasiPesertaPage() {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const dataUrl = @json(route('cbt.activation.siswa_ruang'));
    const activateUrl = @json(route('cbt.activation.activate'));
    const sessionUrl = @json(route('cbt.activation.session'));

    return {
        ruangId: '',
        sessionId: '',
        rows: [],
        selectedIds: [],
        search: '',
        filterStatus: '',
        loaded: false,
        loading: false,
        busy: false,

        get filteredRows() {
            const q = this.search.trim().toLowerCase();
            return this.rows.filter(r => {
                const matchSearch = !q
                    || (r.name || '').toLowerCase().includes(q)
                    || (r.nis || '').toLowerCase().includes(q)
                    || (r.participant_number || '').toLowerCase().includes(q)
                    || (r.username || '').toLowerCase().includes(q);
                const matchStatus = !this.filterStatus
                    || (this.filterStatus === 'active' && r.has_account && r.is_active)
                    || (this.filterStatus === 'inactive' && r.has_account && !r.is_active)
                    || (this.filterStatus === 'no_account' && !r.has_account);
                return matchSearch && matchStatus;
            });
        },

        get activeCount() {
            return this.rows.filter(r => r.has_account && r.is_active).length;
        },

        get allFilteredSelected() {
            const ids = this.filteredRows.map(r => r.id);
            return ids.length > 0 && ids.every(id => this.selectedIds.includes(id));
        },

        toggleSelectAll(checked) {
            const ids = this.filteredRows.map(r => r.id);
            if (checked) {
                this.selectedIds = Array.from(new Set([...this.selectedIds, ...ids]));
            } else {
                this.selectedIds = this.selectedIds.filter(id => !ids.includes(id));
            }
        },

        async loadSiswa() {
            this.selectedIds = [];
            if (!this.ruangId || !this.sessionId) {
                this.rows = [];
                this.loaded = false;
                return;
            }
            this.loading = true;
            try {
                const res = await fetch(`${dataUrl}?ruang_id=${encodeURIComponent(this.ruangId)}&session_id=${encodeURIComponent(this.sessionId)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Gagal memuat daftar peserta.');
                }
                this.rows = data.siswa || [];
                this.loaded = true;
            } catch (e) {
                cbtToast('error', e.message || 'Gagal memuat daftar peserta.');
                this.rows = [];
                this.loaded = false;
            } finally {
                this.loading = false;
            }
        },

        async toggleSelected(active) {
            if (this.selectedIds.length === 0) return;
            this.busy = true;
            try {
                const res = await fetch(activateUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ ids: this.selectedIds, active }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Gagal memperbarui status peserta.');
                }
                cbtToast('success', data.msg || 'Status peserta diperbarui.');
                await this.loadSiswa();
            } catch (e) {
                cbtToast('error', e.message || 'Terjadi kesalahan.');
            } finally {
                this.busy = false;
            }
        },

        async toggleSession(active) {
            if (!this.ruangId || !this.sessionId) return;
            const aksi = active ? 'mengaktifkan' : 'menonaktifkan';
            const lanjut = await cbtConfirm(`Yakin ingin ${aksi} seluruh peserta pada ruang dan sesi ini?`, {
                title: active ? 'Aktifkan 1 Sesi' : 'Nonaktifkan 1 Sesi',
                icon: 'warning',
                okText: 'Ya, Lanjutkan',
            });
            if (!lanjut) return;

            this.busy = true;
            try {
                const res = await fetch(sessionUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        ruang_id: Number(this.ruangId),
                        session_id: Number(this.sessionId),
                        active,
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Gagal memperbarui status sesi.');
                }
                cbtToast('success', data.msg || 'Status sesi diperbarui.');
                await this.loadSiswa();
            } catch (e) {
                cbtToast('error', e.message || 'Terjadi kesalahan.');
            } finally {
                this.busy = false;
            }
        },
    };
}
</script>
@endpush
