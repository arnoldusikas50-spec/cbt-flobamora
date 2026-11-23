@extends('layouts.cbt_admin')
@section('title', 'Direktori Data Guru & GTK')
@section('page-title', 'Manajemen Data Guru')
@section('page-icon', 'bi-person-video3')
@section('page-subtitle', 'Kelola profil pendidik, kepegawaian, penugasan, & sinkronisasi Dapodik')

@section('page-actions')
{{-- flex-wrap wajib: tanpa itu tiga tombol tetap satu baris dan meluber keluar
     bar header saat layar menyempit (wrapper inline-flex mengalahkan flex-wrap
     milik .page-actions di layout). --}}
<div class="flex flex-wrap items-center gap-2">
    <x-admin::button variant="secondary" size="sm" icon="bi bi-file-earmark-arrow-down" href="{{ route('cbt.admin.master.guru.template') }}" title="Unduh format impor CSV">Format</x-admin::button>
    <x-admin::button variant="secondary" size="sm" icon="bi bi-cloud-arrow-down-fill" href="{{ route('cbt.admin.dapodik.index') }}" title="Buka pusat sinkronisasi Dapodik">Sinkron Dapodik</x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="bi bi-person-plus-fill" href="{{ route('cbt.admin.master.guru.create') }}" title="Tambah guru baru atau impor massal">Tambah / Import</x-admin::button>
</div>
@endsection

{{-- Remah yang lebih pendek dari page-title: roti panjang "Manajemen Data Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">Data Guru</li>
@endsection

@section('content')
<div x-data="guruManager()">

    {{-- ── Stat Mini Cards ──────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <x-admin::stat-card
            label="Total Guru"
            :value="$totalGuru"
            icon="bi-person-badge"
            tone="var(--ynex-primary, #845adf)"
            soft="color-mix(in srgb, var(--ynex-primary, #845adf) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Guru Aktif"
            :value="$guruAktif"
            icon="bi-check-circle-fill"
            tone="var(--ynex-success, #26bf94)"
            soft="color-mix(in srgb, var(--ynex-success, #26bf94) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Sinkron Dapodik"
            :value="$guruDapodik"
            icon="bi-cloud-check-fill"
            tone="var(--ynex-info, #49b6f5)"
            soft="color-mix(in srgb, var(--ynex-info, #49b6f5) 12%, transparent)"
        />
        <x-admin::stat-card
            label="Mata Pelajaran"
            :value="$totalMapel"
            icon="bi-book-fill"
            tone="var(--ynex-warning, #f5b849)"
            soft="color-mix(in srgb, var(--ynex-warning, #f5b849) 12%, transparent)"
        />
    </div>

    {{-- ── Daftar Guru ──────────────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Tenaga Pendidik" icon="bi bi-person-lines-fill" class="mb-5">
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <select id="dapodik-filter-guru"
                        @change="fetchGuruData(1)"
                        class="w-full sm:w-auto min-w-[150px] text-xs rounded-lg border border-line bg-surface py-1.5 px-3 text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500">
                    <option value="all" @selected($dapodik === 'all')>Semua Data</option>
                    <option value="synced" @selected($dapodik === 'synced')>Terhubung Dapodik</option>
                    <option value="local" @selected($dapodik === 'local')>Hanya Data Lokal</option>
                </select>
                <div class="relative w-full sm:w-60">
                    <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input type="text" id="guruSearch" value="{{ $search }}"
                           @input.debounce.350ms="fetchGuruData(1)"
                           @keydown.enter.prevent="fetchGuruData(1)"
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-line bg-surface py-1.5 text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500"
                           placeholder="Cari nama / NIP / NUPTK...">
                </div>
            </div>
        </x-slot:actions>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm text-slate-700 dark:text-slate-300" id="tableGuru">
                    <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="w-[70px] pl-4 pr-3 py-2.5">No</th>
                            <th class="px-3 py-2.5">Informasi Personal &amp; NIP</th>
                            <th class="px-3 py-2.5">Mata Pelajaran Diampu</th>
                            <th class="px-3 py-2.5 text-center">Status</th>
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
                            <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                <td class="pl-4 pr-3 py-3 align-middle font-semibold text-slate-500 font-mono text-xs">#{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex items-center">
                                        <div class="relative mr-3 shrink-0">
                                            <img src="{{ $foto }}" class="avatar-img h-10 w-10 rounded-full object-cover" alt="{{ $guru->name }}">
                                            @if ($statusActive)
                                                <span class="absolute bottom-0 right-0 h-2.5 w-2.5 bg-emerald-500 border border-white rounded-full"></span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-800 mb-0">{{ $guru->name }}</div>
                                            <div class="text-xs text-slate-500"><i class="bi bi-person-badge mr-1"></i>NIP: {{ $guru->nip ?: '-' }}</div>
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @if ($guru->dapodik_id)
                                                    <x-admin::badge variant="success" size="xs" icon="bi bi-cloud-check-fill">Dapodik</x-admin::badge>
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
                                <td class="px-3 py-3 align-middle">
                                    <div class="min-w-[200px] max-w-[320px]">
                                        @if (count($mapelsList) > 0)
                                            @foreach ($mapelsList as $m)
                                                <div class="mb-1.5">
                                                    <div class="font-semibold text-slate-800 text-xs mb-0.5">
                                                        <i class="bi bi-book-fill text-primary-600 mr-1"></i>{{ $m['nama_mapel'] ?? 'Mapel' }}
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
                                            <span class="text-slate-500 text-xs">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle text-center">
                                    <x-admin::badge variant="{{ $statusActive ? 'success' : 'secondary' }}" size="xs">
                                        {{ $statusActive ? 'Aktif' : 'Nonaktif' }}
                                    </x-admin::badge>
                                </td>
                                <td class="pl-3 pr-4 py-3 align-middle text-center">
                                    <div class="inline-flex items-center justify-center gap-1">
                                        <button type="button" data-aksi="detail" data-guru-id="{{ $guru->id }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-400"
                                                title="Detail Profil" aria-label="Detail profil {{ $guru->name }}">
                                            <i class="bi bi-magic"></i>
                                        </button>
                                        <a class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400"
                                           href="{{ route('cbt.admin.master.guru.edit', $guru->id) }}" title="Edit Profil" aria-label="Edit profil {{ $guru->name }}">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <a class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                                           href="{{ route('cbt.admin.master.guru.edit_mapel', $guru->id) }}" title="Penugasan Mapel & Kelas" aria-label="Penugasan mapel {{ $guru->name }}">
                                            <i class="bi bi-sliders"></i>
                                        </a>
                                        <button type="button" data-aksi="hapus" data-guru-id="{{ $guru->id }}" data-guru-nama="{{ $guru->name }}"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                                title="Hapus" aria-label="Hapus data {{ $guru->name }}">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="flex flex-col items-center justify-center gap-2 px-4 py-12 text-center text-slate-500">
                                        <i class="bi bi-person-workspace text-4xl text-slate-300"></i>
                                        <p class="text-sm">Belum ada data guru untuk filter ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <div class="flex flex-wrap items-center justify-between gap-3 p-3 border-t border-slate-200 bg-slate-50/50">
                <div class="text-xs font-bold text-slate-500" id="total-entri">
                    Menampilkan {{ $teachers->firstItem() ?? 0 }} - {{ $teachers->lastItem() ?? 0 }} dari {{ $teachers->total() }} entri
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
    <x-admin::modal id="modalDetailGuru" title="Detail Profil & Data Dapodik Guru" subtitle="" header-icon="bi bi-person-badge-fill">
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
        primary:   'bg-primary-500/15 text-primary-500',
        secondary: 'bg-ink/10 text-ink-muted',
        success:   'bg-success-500/15 text-success-500',
        danger:    'bg-danger-500/15 text-danger-500',
        warning:   'bg-warning-500/20 text-warning-500',
        info:      'bg-info-500/15 text-info-500',
    };

    function badge(variant, isi) {
        return `<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full font-semibold leading-tight px-1.5 py-px text-[0.65rem] ${BADGE_VARIAN[variant] || BADGE_VARIAN.secondary}">${isi}</span>`;
    }

    function blokMapel(mapels) {
        if (!Array.isArray(mapels) || mapels.length === 0) {
            return '<span class="text-slate-500 text-xs">&mdash;</span>';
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
                <div class="mb-1.5">
                    <div class="font-semibold text-slate-800 text-xs mb-0.5">
                        <i class="bi bi-book-fill text-primary-600 mr-1"></i>${nama}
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
            lencana.push(badge('success', '<i class="bi bi-cloud-check-fill" aria-hidden="true"></i>Dapodik'));
        }
        if (guru.level) {
            lencana.push(badge('primary', esc(guru.level)));
        }
        if (guru.nama_kelas) {
            lencana.push(badge('info', 'Wali ' + esc(guru.nama_kelas)));
        }

        return `
            <tr class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                <td class="pl-4 pr-3 py-3 align-middle font-semibold text-slate-500 font-mono text-xs">#${esc(String(nomor).padStart(2, '0'))}</td>
                <td class="px-3 py-3 align-middle">
                    <div class="flex items-center">
                        <div class="relative mr-3 shrink-0">
                            <img src="${esc(guru.foto)}" class="avatar-img h-10 w-10 rounded-full object-cover" alt="${nama}">
                            ${aktif ? '<span class="absolute bottom-0 right-0 h-2.5 w-2.5 bg-emerald-500 border border-white rounded-full"></span>' : ''}
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 mb-0">${nama}</div>
                            <div class="text-xs text-slate-500"><i class="bi bi-person-badge mr-1"></i>NIP: ${esc(guru.nip || '-')}</div>
                            <div class="flex flex-wrap gap-1 mt-1">${lencana.join('')}</div>
                        </div>
                    </div>
                </td>
                <td class="px-3 py-3 align-middle">
                    <div class="min-w-[200px] max-w-[320px]">
                        ${blokMapel(guru.mapels)}
                    </div>
                </td>
                <td class="px-3 py-3 align-middle text-center">
                    ${badge(aktif ? 'success' : 'secondary', aktif ? 'Aktif' : 'Nonaktif')}
                </td>
                <td class="pl-3 pr-4 py-3 align-middle text-center">
                    <div class="inline-flex items-center justify-center gap-1">
                        <button type="button" data-aksi="detail" data-guru-id="${esc(guru.id_guru)}"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-violet-200 bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-400" title="Detail Profil" aria-label="Detail profil ${nama}">
                            <i class="bi bi-magic"></i>
                        </button>
                        <a class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400" href="${urlTautan(URL_EDIT, guru.id_guru)}" title="Edit Profil" aria-label="Edit profil ${nama}">
                            <i class="bi bi-pencil-fill"></i>
                        </a>
                        <a class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400" href="${urlTautan(URL_MAPEL, guru.id_guru)}" title="Penugasan Mapel & Kelas" aria-label="Penugasan mapel ${nama}">
                            <i class="bi bi-sliders"></i>
                        </a>
                        <button type="button" data-aksi="hapus" data-guru-id="${esc(guru.id_guru)}" data-guru-nama="${esc(guru.nama_guru)}"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg border border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400" title="Hapus" aria-label="Hapus data ${nama}">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    function barisPesan(ikon, isi) {
        return `
            <tr>
                <td colspan="5">
                    <div class="flex flex-col items-center justify-center gap-2 px-4 py-12 text-center text-slate-500">
                        <i class="bi ${esc(ikon)} text-4xl text-slate-300"></i>
                        <p class="text-sm">${esc(isi)}</p>
                    </div>
                </td>
            </tr>
        `;
    }

    function barisDetail(label, isi) {
        return `
            <tr>
                <td class="w-[150px] px-2 py-2 align-middle text-xs font-bold text-slate-500">${esc(label)}</td>
                <td class="px-2 py-2 align-middle text-xs font-semibold text-slate-800 break-words">${isi}</td>
            </tr>
        `;
    }

    function guruManager() {
        return {
            currentPage: {{ (int) $teachers->currentPage() }},
            guruData: [],

            init() {
                this.pasangDelegasi();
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

                return `<li class="page-item ${kelas}"><a class="page-link" href="${esc(this.tautanHalaman(nomor))}" data-halaman="${nomor}" aria-label="${esc(labelAria)}">${label}</a></li>`;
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

                let item = this.tombolHalaman(Math.max(1, halaman - 1), '<i class="bi bi-chevron-left"></i>', halaman <= 1 ? 'disabled' : '', 'Halaman sebelumnya');

                for (let i = 1; i <= total; i++) {
                    if (total > 7 && i > 2 && i < total - 1 && Math.abs(i - halaman) > 1) {
                        if (i === 3 || i === total - 2) {
                            item += '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                        }
                        continue;
                    }
                    item += this.tombolHalaman(i, String(i), i === halaman ? 'active' : '');
                }

                item += this.tombolHalaman(Math.min(total, halaman + 1), '<i class="bi bi-chevron-right"></i>', halaman >= total ? 'disabled' : '', 'Halaman berikutnya');

                wadah.innerHTML = `<ul class="pagination pagination-sm mb-0">${item}</ul>`;
            },

            async fetchGuruData(page) {
                this.currentPage = page;
                document.getElementById('guruTableBody').innerHTML = barisPesan('bi-arrow-repeat', 'Memuat data guru...');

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
                        document.getElementById('guruTableBody').innerHTML = barisPesan('bi-exclamation-triangle', 'Data guru tidak dapat dimuat.');

                        return;
                    }

                    const pag = response.data.pagination;
                    this.guruData = response.data.gurus || [];

                    // Halaman aktif diambil dari jawaban server, bukan dari angka yang tadi dikirim:
                    // server memotong ?page di luar rentang, dan state klien harus ikut terpotong.
                    this.currentPage = Number(pag.page) || 1;

                    document.getElementById('guruTableBody').innerHTML = this.guruData.length > 0
                        ? this.guruData.map((g, i) => barisGuru(g, (Number(pag.offset) || 0) + i + 1)).join('')
                        : barisPesan('bi-person-workspace', 'Belum ada data guru untuk filter ini.');

                    document.getElementById('total-entri').textContent = `Menampilkan ${pag.from} - ${pag.to} dari ${pag.total} entri`;
                    this.renderPager(pag);
                } catch (e) {
                    document.getElementById('guruTableBody').innerHTML = barisPesan('bi-wifi-off', 'Koneksi ke server terputus. Data guru tidak dimuat.');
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
                        ? '<span class="text-emerald-600 font-bold"><i class="bi bi-cloud-check-fill mr-1"></i>Terhubung Dapodik</span>'
                        : '<span class="text-slate-500">Hanya Data Lokal</span>';

                    document.getElementById('modalDetailBody').innerHTML = `
                        <div class="flex flex-wrap gap-4 text-left">
                            <div class="min-w-[180px] text-center">
                                <img src="${esc(g.foto)}" class="avatar-img h-[110px] w-[110px] rounded-full object-cover mx-auto mb-2" alt="${esc(g.nama_guru)}">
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
