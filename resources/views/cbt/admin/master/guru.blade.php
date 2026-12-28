@extends('layouts.cbt_admin')
@section('title', 'Direktori Data Guru & GTK')
@section('page-title', 'Manajemen Data Guru')
@section('page-icon', 'ri-vidicon-line')
@section('page-subtitle', 'Kelola profil pendidik, kepegawaian, penugasan, & sinkronisasi Dapodik')

@section('page-actions')
{{-- flex-wrap wajib: tanpa itu tiga tombol tetap satu baris dan meluber keluar
     bar header saat layar menyempit (wrapper inline-flex mengalahkan flex-wrap
     milik .page-actions di layout). --}}
<div class="flex flex-wrap items-center gap-2">
    <x-admin::button variant="secondary" size="sm" icon="ri ri-file-download-line" href="{{ route('cbt.admin.master.guru.template') }}" title="Unduh format impor CSV">Format</x-admin::button>
    <x-admin::button variant="secondary" size="sm" icon="ri ri-download-cloud-2-fill" href="{{ route('cbt.admin.dapodik.index') }}" title="Buka pusat sinkronisasi Dapodik">Sinkron Dapodik</x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="ri ri-user-add-fill" href="{{ route('cbt.admin.master.guru.create') }}" title="Tambah guru baru atau impor massal">Tambah / Import</x-admin::button>
</div>
@endsection

{{-- Remah yang lebih pendek dari page-title: roti panjang "Manajemen Data Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}

@section('content')
<div class="fade-in-up" x-data="guruManager()">

    {{-- ── Stat Mini Cards ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <x-admin::stat-card
            label="Total Guru"
            :value="$totalGuru"
            icon="ri-id-card-line"
            tone="var(--ynex-primary, #0b5fef)"
            soft="color-mix(in srgb, var(--ynex-primary, #0b5fef) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Guru Aktif"
            :value="$guruAktif"
            icon="ri-checkbox-circle-fill"
            tone="var(--ynex-success, #26bf94)"
            soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Sinkron Dapodik"
            :value="$guruDapodik"
            icon="ri-cloud-fill"
            tone="var(--ynex-info, #49b6f5)"
            soft="color-mix(in srgb, var(--ynex-info, #49b6f5) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Mata Pelajaran"
            :value="$totalMapel"
            icon="ri-book-fill"
            tone="var(--ynex-warning, #f5b849)"
            soft="color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)"
        />
    </div>

    {{-- ── Daftar Guru ──────────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Tenaga Pendidik" icon="ri ri-profile-fill" class="mb-5 overflow-hidden" padding="p-0">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <select id="dapodik-filter-guru"
                        @change="fetchGuruData(1)"
                        class="h-[34px] w-full sm:w-auto min-w-[150px] text-xs rounded-lg border border-line-strong bg-surface px-3 text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                    <option value="all" @selected($dapodik === 'all')>Semua Data</option>
                    <option value="synced" @selected($dapodik === 'synced')>Terhubung Dapodik</option>
                    <option value="local" @selected($dapodik === 'local')>Hanya Data Lokal</option>
                </select>
                <div class="relative w-full sm:w-60">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none"></i>
                    <input type="text" id="guruSearch" value="{{ $search }}"
                           @input.debounce.350ms="fetchGuruData(1)"
                           @keydown.enter.prevent="fetchGuruData(1)"
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-line-strong bg-surface text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                           placeholder="Cari nama / NIP / NUPTK...">
                </div>
            </div>
        </x-slot:actions>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm" id="tableGuru">
                    <thead class="border-b border-line bg-surface-muted text-[0.68rem] font-semibold text-ink-muted uppercase tracking-wider">
                        <tr>
                            <th class="w-[70px] pl-4 pr-3 py-2.5">No</th>
                            <th class="px-4 py-2.5">Informasi Personal &amp; NIP</th>
                            <th class="px-4 py-2.5">Mata Pelajaran Diampu</th>
                            <th class="px-4 py-2.5 text-center">Status</th>
                            <th class="w-[170px] pl-3 pr-4 py-2.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="guruTableBody" class="divide-y divide-line">
                        @forelse ($teachers as $idx => $guru)
                            @php
                                $num = $teachers->firstItem() + $idx;
                                $statusActive = $guru->is_active ?? true;
                                $foto = $guru->photo ? asset($guru->photo) : asset('assets/img/guru.png');
                                $mapelsList = $guru->mapelsLengkap($namaKelas ?? []);
                            @endphp
                            <tr class="transition hover:bg-surface-muted">
                                <td class="pl-4 pr-3 py-2.5 align-middle font-mono text-ink-muted text-xs">#{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-4 py-2.5 align-middle">
                                    <div class="flex items-center">
                                        <div class="relative mr-3 shrink-0">
                                            <img src="{{ $foto }}" class="avatar-img bg-surface-muted h-10 w-10 rounded-full border border-line object-cover" alt="{{ $guru->name }}">
                                            @if ($statusActive)
                                                <span class="absolute bottom-0 right-0 h-2.5 w-2.5 bg-emerald-500 border border-surface rounded-full"></span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-ink-strong text-sm mb-0.5">{{ $guru->name }}</div>
                                            <div class="text-xs text-ink-muted font-mono"><i class="ri ri-id-card-line mr-1"></i>NIP: {{ $guru->nip ?: '-' }}</div>
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @if ($guru->dapodik_id)
                                                    <x-admin::badge variant="success" size="xs" icon="ri ri-cloud-fill">Dapodik</x-admin::badge>
                                                @endif
                                                @if ($guru->level)
                                                    <x-admin::badge variant="primary" size="xs">{{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? $guru->level }}</x-admin::badge>
                                                @endif
                                                @if ($guru->classroom)
                                                    <x-admin::badge variant="info" size="xs">Wali {{ $guru->classroom->name }}</x-admin::badge>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 align-middle">
                                    <div class="min-w-[200px] max-w-[320px]">
                                        @if (count($mapelsList) > 0)
                                            @foreach ($mapelsList as $m)
                                                <div class="mb-1.5 last:mb-0">
                                                    <div class="font-semibold text-ink-strong text-xs mb-0.5">
                                                        <i class="ri ri-book-fill text-primary-600 dark:text-primary-400 mr-1"></i>{{ $m['nama_mapel'] ?? 'Mapel' }}
                                                    </div>
                                                    @if (!empty($m['nama_kelas']))
                                                        <div class="flex flex-wrap gap-1">
                                                            @foreach ($m['nama_kelas'] as $labelKelas)
                                                                <x-admin::badge variant="secondary" size="xs">{{ $labelKelas }}</x-admin::badge>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="text-ink-muted text-xs">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 align-middle text-center">
                                    <x-admin::badge variant="{{ $statusActive ? 'success' : 'secondary' }}" size="xs">
                                        {{ $statusActive ? 'Aktif' : 'Nonaktif' }}
                                    </x-admin::badge>
                                </td>
                                <td class="pl-3 pr-4 py-2.5 align-middle text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <button type="button" data-aksi="detail" data-guru-id="{{ $guru->id }}"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-primary-500/25 bg-primary-500/10 text-primary-600 dark:text-primary-400 hover:bg-primary-600 hover:text-white transition duration-150 hover:-translate-y-px hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                                                title="Detail Profil" aria-label="Detail profil {{ $guru->name }}">
                                            <i class="ri ri-eye-line"></i>
                                        </button>
                                        <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                           href="{{ route('cbt.admin.master.guru.edit', $guru->id) }}" title="Edit Profil" aria-label="Edit profil {{ $guru->name }}">
                                            <i class="ri ri-edit-line"></i>
                                        </a>
                                        <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500 hover:text-white transition duration-150 hover:-translate-y-px hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 cursor-pointer no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                                           href="{{ route('cbt.admin.master.guru.edit_mapel', $guru->id) }}" title="Penugasan Mapel & Kelas" aria-label="Penugasan mapel {{ $guru->name }}">
                                            <i class="ri ri-equalizer-line"></i>
                                        </a>
                                        <button type="button" data-aksi="hapus" data-guru-id="{{ $guru->id }}" data-guru-nama="{{ $guru->name }}"
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                                title="Hapus" aria-label="Hapus data {{ $guru->name }}">
                                            <i class="ri ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center">
                                    <x-admin::empty-state icon="ri-user-line"
                                                          title="Belum Ada Data Guru"
                                                          text="Belum ada data guru untuk filter ini."
                                                          size="sm" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 border-t border-line bg-surface-muted">
                <div class="text-xs font-semibold text-ink-muted" id="total-entri">
                    Menampilkan <strong class="text-ink-strong">{{ $teachers->firstItem() ?? 0 }}</strong> - <strong class="text-ink-strong">{{ $teachers->lastItem() ?? 0 }}</strong> dari <strong class="text-ink-strong">{{ $teachers->total() }}</strong> entri
                </div>
                <div id="pagination-wrapper">
                    {{-- Aturan jendela halaman tidak lagi ditulis di sini: view bawaan
                         paginator resources/views/vendor/pagination/cbt.blade.php yang
                         memakainya, dan penjaga layar ini membandingkan view itu dengan
                         renderPager()/tombolHalaman() di blok script di bawah. --}}
                    {{ $teachers->links() }}
                </div>
            </div>
        </x-admin::card>

    {{-- Modal Detail Guru --}}
    <x-admin::modal id="modalDetailGuru" title="Detail Profil & Data Dapodik Guru" subtitle="" header-icon="ri ri-id-card-fill">
        <x-slot:body>
            <div id="modalDetailBody" class="text-center py-4">
                <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-primary-100 border-t-primary-600" role="status">
                    <span class="sr-only">Memuat...</span>
                </div>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Tutup</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection

@push('scripts')

<script>
// Rupa pager: tiga set utilitas utuh, bukan kelas dasar bertumpuk.
const PAGER_BASE = 'inline-flex h-7 min-w-7 items-center justify-center rounded-md border px-2 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500/40';
const PAGER_NORMAL = PAGER_BASE + ' border-line bg-surface text-ink-muted hover:bg-surface-muted hover:text-ink-strong';
const PAGER_AKTIF = PAGER_BASE + ' is-active border-primary-600 bg-primary-600 text-white hover:bg-primary-600 hover:text-white';
const PAGER_MATI = PAGER_NORMAL + ' is-disabled pointer-events-none opacity-50';

    const URL_LIST   = @json(route('cbt.admin.master.guru.list'));
    const URL_SHOW   = @json(route('cbt.admin.master.guru.show', ['guru' => '__ID__']));
    const URL_EDIT   = @json(route('cbt.admin.master.guru.edit', ['guru' => '__ID__']));
    const URL_MAPEL  = @json(route('cbt.admin.master.guru.edit_mapel', ['id' => '__ID__']));
    const URL_AKSI   = @json(route('cbt.admin.master.guru.detail', ['id' => '__ID__']));
    const URL_DELETE = @json(route('cbt.admin.master.guru.destroy', ['guru' => '__ID__']));
    const FOTO_CADANGAN = @json(asset('assets/img/guru.png'));
    const TOKEN_CSRF = @json(csrf_token());

    /** Teks aman untuk innerHTML — nilai dari server tidak pernah disisipkan mentah. */
    function esc(nilai) {
        return String(nilai ?? '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /** Id hanya dipakai sebagai angka; kalau bukan, tautan dinonaktifkan, bukan disisipkan mentah. */
    function urlTautan(template, id) {
        const angka = Number(id);

        return Number.isInteger(angka) && angka > 0 ? template.replace('__ID__', String(angka)) : '#';
    }

    // Lencana Tailwind — sengaja sama persis dengan komponen badge admin (admin::badge) supaya baris
    // hasil AJAX tidak berbeda rupa dengan baris hasil render Blade.
    const BADGE_VARIAN = {
        primary:   'bg-primary-500/15 text-primary-700 ring-primary-500/25 dark:text-primary-400',
        secondary: 'bg-ink/10 text-ink-muted ring-line-strong',
        success:   'bg-success-500/15 text-emerald-700 ring-success-500/25 dark:text-success-500',
        danger:    'bg-danger-500/15 text-rose-700 ring-danger-500/25 dark:text-danger-500',
        warning:   'bg-warning-500/20 text-amber-800 ring-warning-500/30 dark:text-warning-500',
        info:      'bg-info-500/15 text-sky-700 ring-info-500/25 dark:text-info-500',
    };

    function badge(variant, isi) {
        return `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full font-semibold leading-tight ring-1 ring-inset px-1.5 py-px text-[0.65rem] ${BADGE_VARIAN[variant] || BADGE_VARIAN.secondary}">${isi}</span>`;
    }

    function blokMapel(mapels) {
        if (!Array.isArray(mapels) || mapels.length === 0) {
            return '<span class="text-ink-muted text-xs">&mdash;</span>';
        }

        return mapels.map((m) => {
            const nama = esc((m && m.nama_mapel) || 'Mapel');
            const daftarKelas = Array.isArray(m && m.nama_kelas)
                ? m.nama_kelas
                : (Array.isArray(m && m.kelas) ? m.kelas : []);
            const kelas = daftarKelas.length > 0
                ? `<div class="flex flex-wrap gap-1">${daftarKelas.map((k) => badge('secondary', esc(k))).join('')}</div>`
                : '';

            return `
                <div class="mb-1.5 last:mb-0">
                    <div class="font-semibold text-ink-strong text-xs mb-0.5">
                        <i class="ri ri-book-fill text-primary-600 dark:text-primary-400 mr-1"></i>${nama}
                    </div>
                    ${kelas}
                </div>
            `;
        }).join('');
    }

    /** Satu baris tabel — kelasnya harus sama dengan baris hasil render Blade. */
    function barisGuru(guru, nomor) {
        const aktif = guru.active === '1';
        const nama = esc(guru.nama_guru);
        const lencana = [];

        if (guru.dapo_id || guru.ptk_id) {
            lencana.push(badge('success', '<i class="ri ri-cloud-fill" aria-hidden="true"></i>Dapodik'));
        }
        if (guru.level) {
            lencana.push(badge('primary', esc(guru.level)));
        }
        if (guru.nama_kelas) {
            lencana.push(badge('info', 'Wali ' + esc(guru.nama_kelas)));
        }

        return `
            <tr class="transition hover:bg-surface-muted">
                <td class="pl-4 pr-3 py-2.5 align-middle font-mono text-ink-muted text-xs">#${esc(String(nomor).padStart(2, '0'))}</td>
                <td class="px-4 py-2.5 align-middle">
                    <div class="flex items-center">
                        <div class="relative mr-3 shrink-0">
                            <img src="${esc(guru.foto)}" class="avatar-img bg-surface-muted h-10 w-10 rounded-full border border-line object-cover" alt="${nama}">
                            ${aktif ? '<span class="absolute bottom-0 right-0 h-2.5 w-2.5 bg-emerald-500 border border-surface rounded-full"></span>' : ''}
                        </div>
                        <div class="min-w-0">
                            <div class="font-semibold text-ink-strong text-sm mb-0.5">${nama}</div>
                            <div class="text-xs text-ink-muted font-mono"><i class="ri ri-id-card-line mr-1"></i>NIP: ${esc(guru.nip || '-')}</div>
                            <div class="flex flex-wrap gap-1 mt-1">${lencana.join('')}</div>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-2.5 align-middle">
                    <div class="min-w-[200px] max-w-[320px]">
                        ${blokMapel(guru.mapels)}
                    </div>
                </td>
                <td class="px-4 py-2.5 align-middle text-center">
                    ${badge(aktif ? 'success' : 'secondary', aktif ? 'Aktif' : 'Nonaktif')}
                </td>
                <td class="pl-3 pr-4 py-2.5 align-middle text-center">
                    <div class="flex items-center justify-center gap-1">
                        <button type="button" data-aksi="detail" data-guru-id="${esc(guru.id_guru)}"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-primary-500/25 bg-primary-500/10 text-primary-600 dark:text-primary-400 hover:bg-primary-600 hover:text-white transition duration-150 hover:-translate-y-px hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500" title="Detail Profil" aria-label="Detail profil ${nama}">
                            <i class="ri ri-eye-line"></i>
                        </button>
                        <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]" href="${urlTautan(URL_EDIT, guru.id_guru)}" title="Edit Profil" aria-label="Edit profil ${nama}">
                            <i class="ri ri-edit-line"></i>
                        </a>
                        <a class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500 hover:text-white transition duration-150 hover:-translate-y-px hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 cursor-pointer no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400" href="${urlTautan(URL_MAPEL, guru.id_guru)}" title="Penugasan Mapel & Kelas" aria-label="Penugasan mapel ${nama}">
                            <i class="ri ri-equalizer-line"></i>
                        </a>
                        <button type="button" data-aksi="hapus" data-guru-id="${esc(guru.id_guru)}" data-guru-nama="${esc(guru.nama_guru)}"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus" aria-label="Hapus data ${nama}">
                            <i class="ri ri-delete-bin-line"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    function barisPesan(ikon, isi) {
        return `
            <tr>
                <td colspan="5" class="px-4 py-10 text-center">
                    <div class="flex flex-col items-center justify-center gap-1 text-center px-4 py-8">
                        <i class="ri ${esc(ikon)} text-3xl text-ink-muted/70 mb-1" aria-hidden="true"></i>
                        <p class="text-sm text-ink-muted mb-0">${esc(isi)}</p>
                    </div>
                </td>
            </tr>
        `;
    }

    function barisDetail(label, isi) {
        return `
            <tr>
                <td class="w-[150px] px-2 py-2 align-middle text-xs font-semibold text-ink-muted">${esc(label)}</td>
                <td class="px-2 py-2 align-middle text-xs font-semibold text-ink-strong break-words">${isi}</td>
            </tr>
        `;
    }

    function guruManager() {
        return {
            currentPage: {{ (int) $teachers->currentPage() }},
            guruData: [],

            init() {
                this.pasangDelegasi();
                this.perbaikiFotoRusak();
            },

            // Gambar yang gagal dimuat sebelum listener error terpasang (baris hasil render
            // Blade) tidak memicu event error lagi, jadi diperiksa ulang saat init.
            perbaikiFotoRusak() {
                document.querySelectorAll('img.avatar-img').forEach((img) => {
                    if (img.complete && img.naturalWidth === 0 && img.src !== FOTO_CADANGAN) {
                        img.src = FOTO_CADANGAN;
                    }
                });
            },

            // Satu listener untuk tombol baris maupun tautan pager, baik baris hasil
            // Blade (sudah ada saat init) maupun baris hasil AJAX (disisipkan kemudian).
            pasangDelegasi() {
                document.getElementById('pagination-wrapper')?.addEventListener('click', (e) => {
                    const tautan = e.target.closest('[data-halaman]');
                    if (!tautan) return;
                    e.preventDefault();
                    this.fetchGuruData(Number(tautan.dataset.halaman) || 1);
                });

                document.getElementById('guruTableBody')?.addEventListener('click', (e) => {
                    const tombol = e.target.closest('[data-aksi]');
                    if (!tombol) return;
                    if (tombol.dataset.aksi === 'detail') this.bukaDetail(tombol.dataset.guruId);
                    if (tombol.dataset.aksi === 'hapus') this.hapusGuru(tombol.dataset.guruId, tombol.dataset.guruNama);
                });
            },

            nilaiFilter() {
                return {
                    search: document.getElementById('guruSearch')?.value || '',
                    dapodik: document.getElementById('dapodik-filter-guru')?.value || 'all',
                };
            },

            tautanHalaman(halaman) {
                const filter = this.nilaiFilter();
                const param = new URLSearchParams(window.location.search || '');
                param.set('page', String(Number(halaman) || 1));
                param.set('search', filter.search);
                param.set('dapodik', filter.dapodik);

                return `${window.location.pathname}?${param.toString()}`;
            },

            tombolHalaman(halaman, label, kelas, aria) {
                const nomor = Number(halaman) || 1;
                const labelAria = aria || `Halaman ${nomor}`;

                const keadaan = kelas || '';
                const rupa = keadaan.includes('is-active') ? PAGER_AKTIF : (keadaan.includes('is-disabled') ? PAGER_MATI : PAGER_NORMAL);

                return `<li><a class="${rupa}" href="${esc(this.tautanHalaman(nomor))}" data-halaman="${nomor}" aria-label="${esc(labelAria)}">${label}</a></li>`;
            },

            renderPager(pagination) {
                const wadah = document.getElementById('pagination-wrapper');
                const entri = Number(pagination.total) || 0;

                // Janji yang sama dengan footer Blade: hasil nol tidak boleh menawarkan halaman.
                if (entri <= 0) {
                    wadah.innerHTML = '';

                    return;
                }

                const total = Math.max(1, Number(pagination.total_pages) || 1);
                const halaman = Math.min(Math.max(1, Number(pagination.page) || 1), total);

                let item = this.tombolHalaman(Math.max(1, halaman - 1), '<i class="ri ri-arrow-left-s-line"></i>', halaman <= 1 ? 'is-disabled' : '', 'Halaman sebelumnya');

                for (let i = 1; i <= total; i++) {
                    if (total > 7 && i > 2 && i < total - 1 && Math.abs(i - halaman) > 1) {
                        if (i === 3 || i === total - 2) {
                            item += `<li><span class="${PAGER_MATI}">&hellip;</span></li>`;
                        }
                        continue;
                    }
                    item += this.tombolHalaman(i, String(i), i === halaman ? 'is-active' : '');
                }

                item += this.tombolHalaman(Math.min(total, halaman + 1), '<i class="ri ri-arrow-right-s-line"></i>', halaman >= total ? 'is-disabled' : '', 'Halaman berikutnya');

                wadah.innerHTML = `<ul class="flex flex-wrap items-center gap-1">${item}</ul>`;
            },

            async fetchGuruData(page) {
                this.currentPage = page;
                document.getElementById('guruTableBody').innerHTML = barisPesan('ri-refresh-line', 'Memuat data guru...');

                const filter = this.nilaiFilter();
                const param = new URLSearchParams({
                    page: String(page),
                    search: filter.search,
                    dapodik: filter.dapodik,
                });

                try {
                    const res = await fetch(URL_LIST + '?' + param.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const response = await res.json();

                    if (!response.status) {
                        document.getElementById('guruTableBody').innerHTML = barisPesan('ri-error-warning-line', 'Data guru tidak dapat dimuat.');

                        return;
                    }

                    const pag = response.data.pagination;
                    this.guruData = response.data.gurus || [];

                    // Halaman aktif diambil dari jawaban server, bukan dari angka yang tadi dikirim:
                    // server memotong ?page di luar rentang, dan state klien harus ikut terpotong.
                    this.currentPage = Number(pag.page) || 1;

                    document.getElementById('guruTableBody').innerHTML = this.guruData.length > 0
                        ? this.guruData.map((g, i) => barisGuru(g, (Number(pag.offset) || 0) + i + 1)).join('')
                        : barisPesan('ri-user-line', 'Belum ada data guru untuk filter ini.');

                    document.getElementById('total-entri').textContent = `Menampilkan ${pag.from} - ${pag.to} dari ${pag.total} entri`;
                    this.renderPager(pag);
                } catch (e) {
                    document.getElementById('guruTableBody').innerHTML = barisPesan('ri-wifi-off-line', 'Koneksi ke server terputus. Data guru tidak dimuat.');
                }
            },

            async bukaDetail(id) {
                document.getElementById('modalDetailBody').innerHTML = `
                    <div class="text-center py-4">
                        <div class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-primary-100 border-t-primary-600" role="status">
                            <span class="sr-only">Memuat...</span>
                        </div>
                    </div>
                `;
                Alpine.store('modals').show('#modalDetailGuru');

                try {
                    const res = await fetch(urlTautan(URL_SHOW, id), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const jawab = await res.json();

                    if (!jawab.status || !jawab.data) {
                        this.gagalDetail();

                        return;
                    }

                    const g = jawab.data;
                    const aktif = g.active === '1';
                    const dapodik = (g.dapo_id || g.ptk_id)
                        ? '<span class="text-emerald-600 font-bold"><i class="ri ri-cloud-fill mr-1"></i>Terhubung Dapodik</span>'
                        : '<span class="text-slate-500">Hanya Data Lokal</span>';

                    document.getElementById('modalDetailBody').innerHTML = `
                        <div class="flex flex-wrap gap-4 text-left">
                            <div class="min-w-[180px] text-center">
                                <img src="${esc(g.foto)}" class="avatar-img bg-surface-muted h-[110px] w-[110px] rounded-full object-cover mx-auto mb-2" alt="${esc(g.nama_guru)}">
                                <div class="font-bold text-slate-800 mb-0">${esc(g.nama_guru)}</div>
                                <div class="text-xs text-slate-500 mb-2">${esc(g.nip ? 'NIP: ' + g.nip : 'Tanpa NIP')}</div>
                                ${badge(aktif ? 'success' : 'secondary', aktif ? 'Aktif' : 'Nonaktif')}
                            </div>
                            <div class="min-w-[260px] flex-1 overflow-x-auto">
                                <table class="w-full border-collapse text-left">
                                    ${barisDetail('Email / Username', `${esc(g.email || '-')} <span class="text-slate-500">&middot; ${esc(g.username || '-')}</span>`)}
                                    ${barisDetail('NUPTK', esc(g.nuptk || '-'))}
                                    ${barisDetail('NIK / KTP', esc(g.no_ktp || '-'))}
                                    ${barisDetail('No. HP / WA', esc(g.no_hp || '-'))}
                                    ${barisDetail('Jabatan Fungsional', esc(g.level || '-'))}
                                    ${barisDetail('Penugasan Wali', esc(g.nama_kelas ? 'Wali Kelas ' + g.nama_kelas : '-'))}
                                    ${barisDetail('Status Dapodik', dapodik)}
                                    ${barisDetail('Mapel Diampu', blokMapel(g.mapels))}
                                </table>
                            </div>
                        </div>
                    `;
                } catch (e) {
                    this.gagalDetail();
                }
            },

            gagalDetail() {
                document.getElementById('modalDetailBody').innerHTML = '<div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">Gagal memuat detail profil guru.</div>';
            },

            async hapusGuru(id, nama) {
                const lanjut = await cbtConfirm(`Anda yakin ingin menghapus data guru "${nama}"?`, {
                    title: 'Hapus Data Guru?',
                    icon: 'warning',
                    okText: 'Ya, Hapus!',
                });

                if (!lanjut) return;

                const body = new FormData();
                body.set('_token', TOKEN_CSRF);
                body.set('_method', 'delete');

                try {
                    const res = await fetch(urlTautan(URL_DELETE, id), {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        body,
                    });
                    const jawab = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        // Penolakan server datang sebagai HTTP 422, jadi cabang bank soal terkait ada di sini.
                        if (res.status === 422 && jawab && Number(jawab.count) > 0) {
                            this.tawarkanInspeksi(id, jawab.count);

                            return;
                        }

                        cbtToast('error', (jawab && jawab.message) || 'Terjadi kesalahan pada server.');

                        return;
                    }

                    if (jawab.status) {
                        cbtToast('success', jawab.message || 'Data guru berhasil dihapus.');
                        this.fetchGuruData(this.currentPage);

                        return;
                    }

                    cbtToast('error', jawab.message || 'Gagal menghapus data guru.');
                } catch (e) {
                    cbtToast('error', 'Koneksi ke server terputus.');
                }
            },

            async tawarkanInspeksi(id, jumlah) {
                const buka = await cbtConfirm(`Guru ini memiliki ${jumlah} bank soal terkait. Buka halaman detail untuk meninjau dampaknya sebelum menghapus permanen?`, {
                    title: 'Data Terkait Ditemukan!',
                    icon: 'warning',
                    okText: 'Buka Detail',
                });

                if (buka) {
                    window.location.href = urlTautan(URL_AKSI, id);
                }
            },
        };
    }

    // Foto rusak / belum terunggah: fallback ke gambar cadangan, tanpa atribut onerror inline.
    document.addEventListener('error', function (e) {
        const img = e.target;
        if (img && img.tagName === 'IMG' && img.classList.contains('avatar-img') && img.src !== FOTO_CADANGAN) {
            img.src = FOTO_CADANGAN;
        }
    }, true);
</script>
@endpush
