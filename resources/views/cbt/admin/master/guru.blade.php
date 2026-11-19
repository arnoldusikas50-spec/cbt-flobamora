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
    <x-admin::card title="Daftar Tenaga Pendidik" icon="bi bi-person-lines-fill" class="mb-4" shadow>
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <select id="dapodik-filter-guru"
                        class="w-full sm:w-auto min-w-[150px] text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25">
                    <option value="all" @selected($dapodik === 'all')>Semua Data</option>
                    <option value="synced" @selected($dapodik === 'synced')>Terhubung Dapodik</option>
                    <option value="local" @selected($dapodik === 'local')>Hanya Data Lokal</option>
                </select>
                <div class="relative w-full sm:w-60">
                    <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs pointer-events-none"></i>
                    <input type="text" id="guruSearch" value="{{ $search }}"
                           class="w-full h-[34px] pl-9 pr-3 text-xs rounded-lg border border-slate-300 bg-white py-1.5 pl-2.5 pr-7 text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25"
                           placeholder="Cari nama / NIP / NUPTK...">
                </div>
            </div>
        </x-slot:actions>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse mb-0" id="tableGuru">
                    <thead class="bg-light">
                        <tr class="text-uppercase text-xs text-muted">
                            <th class="ps-4 py-3" style="width: 70px;">No</th>
                            <th class="py-3">Informasi Personal &amp; NIP</th>
                            <th class="py-3">Mata Pelajaran Diampu</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="pe-4 py-3 text-center" style="width: 170px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="guruTableBody">
                        @forelse ($teachers as $idx => $guru)
                            @php
                                $num = $teachers->firstItem() + $idx;
                                $statusActive = $guru->is_active ?? true;
                                $foto = $guru->photo ? asset($guru->photo) : asset('assets/img/guru.png');
                                $mapelsList = $guru->mapelsLengkap($namaKelas ?? []);
                            @endphp
                            <tr>
                                <td class="ps-4 fw-semibold text-muted font-mono text-xs">#{{ str_pad($num, 2, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="relative me-3 shrink-0">
                                            <img src="{{ $foto }}" class="avatar-img" alt="{{ $guru->name }}">
                                            @if ($statusActive)
                                                <span class="absolute bottom-0 end-0 bg-success border border-white rounded-circle p-1" style="width: 10px; height: 10px;"></span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark mb-0">{{ $guru->name }}</div>
                                            <div class="text-xs text-muted"><i class="bi bi-person-badge me-1"></i>NIP: {{ $guru->nip ?: '-' }}</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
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
                                <td>
                                    <div style="min-width: 200px; max-width: 320px;">
                                        @if (count($mapelsList) > 0)
                                            @foreach ($mapelsList as $m)
                                                <div class="mb-1.5">
                                                    <div class="fw-semibold text-dark text-xs mb-0.5">
                                                        <i class="bi bi-book-fill text-primary me-1"></i>{{ $m['nama_mapel'] ?? 'Mapel' }}
                                                    </div>
                                                    @if (!empty($m['nama_kelas']))
                                                        <div class="d-flex flex-wrap gap-1">
                                                            @foreach ($m['nama_kelas'] as $labelKelas)
                                                                <x-admin::badge variant="secondary" size="xs">{{ $labelKelas }}</x-admin::badge>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="text-muted text-xs">—</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center">
                                    <x-admin::badge variant="{{ $statusActive ? 'success' : 'secondary' }}" size="xs">
                                        {{ $statusActive ? 'Aktif' : 'Nonaktif' }}
                                    </x-admin::badge>
                                </td>
                                <td class="pe-4 text-center">
                                    <div class="btn-action-group">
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
                                    <div class="empty-state">
                                        <i class="bi bi-person-workspace"></i>
                                        <p>Belum ada data guru untuk filter ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            <div class="flex flex-wrap align-items-center justify-content-between p-3 border-t border-slate-200 bg-slate-50/50">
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
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Memuat...</span>
                </div>
            </div>
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Tutup</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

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

    let guruData = [];
    let currentPage = {{ (int) $teachers->currentPage() }};

    /** Teks aman untuk innerHTML — nilai dari server tidak pernah disisipkan mentah. */
    function esc(nilai) {
        return $('<div>').text(nilai ?? '').html();
    }

    /** Id hanya dipakai sebagai angka; kalau bukan, tautan dinonaktifkan, bukan disisipkan mentah. */
    function urlTautan(template, id) {
        const angka = Number(id);

        return Number.isInteger(angka) && angka > 0 ? template.replace('__ID__', String(angka)) : '#';
    }

    function badgeKelas(k) {
        return `<span class="badge bg-secondary bg-opacity-10 text-secondary border fw-normal" style="font-size: 0.7rem; padding: 0.2em 0.5em;">${esc(k)}</span>`;
    }
    function blokMapel(mapels) {
        if (!Array.isArray(mapels) || mapels.length === 0) {
            return '<span class="text-muted text-xs">&mdash;</span>';
        }

        return mapels.map((m) => {
            const nama = esc((m && m.nama_mapel) || 'Mapel');
            const daftarKelas = Array.isArray(m && m.nama_kelas)
                ? m.nama_kelas
                : (Array.isArray(m && m.kelas) ? m.kelas : []);
            const kelas = daftarKelas.length > 0
                ? `<div class="d-flex flex-wrap gap-1">${daftarKelas.map((k) => badgeKelas(k)).join('')}</div>`
                : '';

            return `
                <div class="mb-1.5">
                    <div class="fw-semibold text-dark text-xs mb-0.5">
                        <i class="bi bi-book-fill text-primary me-1"></i>${nama}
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
        const badge = [];

        if (guru.dapo_id || guru.ptk_id) {
            badge.push('<span class="cbt-badge cbt-badge-success"><i class="bi bi-cloud-check-fill mr-1"></i>Dapodik</span>');
        }
        if (guru.level) {
            badge.push(`<span class="cbt-badge cbt-badge-primary">${esc(guru.level)}</span>`);
        }
        if (guru.nama_kelas) {
            badge.push(`<span class="badge bg-info bg-opacity-10 text-info border">Wali ${esc(guru.nama_kelas)}</span>`);
        }

        return `
            <tr>
                <td class="ps-4 fw-semibold text-muted font-mono text-xs">#${esc(String(nomor).padStart(2, '0'))}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="relative me-3 shrink-0">
                            <img src="${esc(guru.foto)}" class="avatar-img" alt="${nama}">
                            ${aktif ? '<span class="absolute bottom-0 end-0 bg-success border border-white rounded-circle p-1" style="width: 10px; height: 10px;"></span>' : ''}
                        </div>
                        <div class="min-w-0">
                            <div class="fw-bold text-dark mb-0">${nama}</div>
                            <div class="text-xs text-muted"><i class="bi bi-person-badge me-1"></i>NIP: ${esc(guru.nip || '-')}</div>
                            <div class="d-flex flex-wrap gap-1 mt-1">${badge.join('')}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div style="min-width: 200px; max-width: 320px;">
                        ${blokMapel(guru.mapels)}
                    </div>
                </td>
                <td class="text-center">
                    <span class="badge-action-status ${aktif ? '' : 'inactive'}">${aktif ? 'Aktif' : 'Nonaktif'}</span>
                </td>
                <td class="pe-4 text-center">
                    <div class="btn-action-group">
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
                    <div class="empty-state">
                        <i class="bi ${esc(ikon)}"></i>
                        <p>${esc(isi)}</p>
                    </div>
                </td>
            </tr>
        `;
    }

    function tautanHalaman(halaman) {
        const param = new URLSearchParams(window.location.search || '');
        param.set('page', String(halaman));
        param.set('search', $('#guruSearch').val() || '');
        param.set('dapodik', $('#dapodik-filter-guru').val() || 'all');

        return `${window.location.pathname}?${esc(param.toString())}`;
    }

    function tombolHalaman(halaman, label, kelas, aria) {
        const nomor = Number(halaman) || 1;
        const labelAria = aria || `Halaman ${nomor}`;

        return `<li class="page-item ${kelas}"><a class="page-link" href="${tautanHalaman(nomor)}" data-halaman="${nomor}" aria-label="${esc(labelAria)}">${label}</a></li>`;
    }

    function renderPager(pagination) {
        const entri = Number(pagination.total) || 0;

        // Janji yang sama dengan footer Blade: hasil nol tidak boleh menawarkan halaman.
        if (entri <= 0) {
            $('#pagination-wrapper').html('');

            return;
        }

        const total = Math.max(1, Number(pagination.total_pages) || 1);
        const halaman = Math.min(Math.max(1, Number(pagination.page) || 1), total);

        let item = tombolHalaman(Math.max(1, halaman - 1), '<i class="bi bi-chevron-left"></i>', halaman <= 1 ? 'disabled' : '', 'Halaman sebelumnya');

        for (let i = 1; i <= total; i++) {
            if (total > 7 && i > 2 && i < total - 1 && Math.abs(i - halaman) > 1) {
                if (i === 3 || i === total - 2) {
                    item += '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                }
                continue;
            }
            item += tombolHalaman(i, String(i), i === halaman ? 'active' : '');
        }

        item += tombolHalaman(Math.min(total, halaman + 1), '<i class="bi bi-chevron-right"></i>', halaman >= total ? 'disabled' : '', 'Halaman berikutnya');

        $('#pagination-wrapper').html(`<ul class="pagination pagination-sm mb-0">${item}</ul>`);
    }

    function fetchGuruData(page) {
        currentPage = page;
        $('#guruTableBody').html(barisPesan('bi-arrow-repeat', 'Memuat data guru...'));

        $.ajax({
            url: URL_LIST,
            type: 'GET',
            dataType: 'json',
            data: {
                page: page,
                search: $('#guruSearch').val() || '',
                dapodik: $('#dapodik-filter-guru').val() || 'all',
            },
            success: function (response) {
                if (!response.status) {
                    $('#guruTableBody').html(barisPesan('bi-exclamation-triangle', 'Data guru tidak dapat dimuat.'));

                    return;
                }

                const pag = response.data.pagination;
                guruData = response.data.gurus || [];

                // Halaman aktif diambil dari jawaban server, bukan dari angka yang tadi dikirim:
                // server memotong ?page di luar rentang, dan state klien harus ikut terpotong.
                currentPage = Number(pag.page) || 1;

                $('#guruTableBody').html(guruData.length > 0
                    ? guruData.map((g, i) => barisGuru(g, (Number(pag.offset) || 0) + i + 1)).join('')
                    : barisPesan('bi-person-workspace', 'Belum ada data guru untuk filter ini.'));

                $('#total-entri').text(`Menampilkan ${pag.from} - ${pag.to} dari ${pag.total} entri`);
                renderPager(pag);
            },
            error: function () {
                $('#guruTableBody').html(barisPesan('bi-wifi-off', 'Koneksi ke server terputus. Data guru tidak dimuat.'));
            },
        });
    }

    function barisDetail(label, isi) {
        return `
            <tr>
                <td class="text-muted text-xs fw-bold" style="width: 150px;">${esc(label)}</td>
                <td class="text-xs fw-semibold text-dark">${isi}</td>
            </tr>
        `;
    }

    function bukaDetail(id) {
        $('#modalDetailBody').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Memuat...</span>
                </div>
            </div>
        `);
        Alpine.store('modals').show('#modalDetailGuru');

        $.get(urlTautan(URL_SHOW, id), function (res) {
            if (!res.status || !res.data) {
                $('#modalDetailBody').html('<div class="alert alert-danger mb-0">Gagal memuat detail profil guru.</div>');

                return;
            }

            const g = res.data;
            const aktif = g.active === '1';
            const dapodik = (g.dapo_id || g.ptk_id)
                ? '<span class="text-success fw-bold"><i class="bi bi-cloud-check-fill mr-1"></i>Terhubung Dapodik</span>'
                : '<span class="text-muted">Hanya Data Lokal</span>';

            $('#modalDetailBody').html(`
                <div class="d-flex flex-wrap gap-4">
                    <div class="text-center" style="min-width: 180px;">
                        <img src="${esc(g.foto)}" class="avatar-img mb-2" style="width: 110px; height: 110px;" alt="${esc(g.nama_guru)}">
                        <div class="fw-bold text-dark mb-0">${esc(g.nama_guru)}</div>
                        <div class="text-xs text-muted mb-2">${esc(g.nip ? 'NIP: ' + g.nip : 'Tanpa NIP')}</div>
                        <span class="badge-action-status ${aktif ? '' : 'inactive'}">${aktif ? 'Aktif' : 'Nonaktif'}</span>
                    </div>
                    <div class="flex-grow-1" style="min-width: 260px;">
                        <table class="table table-sm align-middle mb-0">
                            ${barisDetail('Email / Username', `${esc(g.email || '-')} <span class="text-muted">&middot; ${esc(g.username || '-')}</span>`)}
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
            `);
        }).fail(function () {
            $('#modalDetailBody').html('<div class="alert alert-danger mb-0">Gagal memuat detail profil guru.</div>');
        });
    }

    function tawarkanInspeksi(id, jumlah) {
        Swal.fire({
            title: 'Data Terkait Ditemukan!',
            text: `Guru ini memiliki ${jumlah} bank soal terkait. Buka halaman detail untuk meninjau dampaknya sebelum menghapus permanen?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Buka Detail',
            cancelButtonText: 'Batal',
        }).then((nav) => {
            if (nav.isConfirmed) {
                window.location.href = urlTautan(URL_AKSI, id);
            }
        });
    }

    function hapusGuru(id, nama) {
        Swal.fire({
            title: 'Hapus Data Guru?',
            text: `Anda yakin ingin menghapus data guru "${nama}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: urlTautan(URL_DELETE, id),
                type: 'POST',
                dataType: 'json',
                data: {
                    _token: TOKEN_CSRF,
                    _method: 'delete',
                },
                success: function (res) {
                    if (res.status) {
                        Swal.fire('Berhasil!', res.message || 'Data guru berhasil dihapus.', 'success').then(() => {
                            fetchGuruData(currentPage);
                        });

                        return;
                    }

                    Swal.fire('Gagal!', res.message || 'Gagal menghapus data guru.', 'error');
                },
                // Penolakan server datang sebagai HTTP 422, jadi cabang bank soal terkait ada di sini.
                error: function (xhr) {
                    const tolak = xhr.responseJSON;

                    if (xhr.status === 422 && tolak && Number(tolak.count) > 0) {
                        tawarkanInspeksi(id, tolak.count);

                        return;
                    }

                    Swal.fire('Error!', (tolak && tolak.message) || 'Terjadi kesalahan pada server.', 'error');
                },
            });
        });
    }

    $(document).ready(function () {
        let penunda;
        $('#guruSearch').on('input', function () {
            clearTimeout(penunda);
            penunda = setTimeout(() => fetchGuruData(1), 350);
        }).on('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(penunda);
                fetchGuruData(1);
            }
        });

        $('#dapodik-filter-guru').on('change', () => fetchGuruData(1));

        $('#pagination-wrapper').on('click', '[data-halaman]', function (e) {
            e.preventDefault();
            fetchGuruData(Number($(this).data('halaman')) || 1);
        });

        $('#guruTableBody').on('click', '[data-aksi="detail"]', function () {
            bukaDetail($(this).data('guru-id'));
        }).on('click', '[data-aksi="hapus"]', function () {
            hapusGuru($(this).data('guru-id'), $(this).data('guru-nama'));
        });
    });

    // Foto rusak / belum terunggah: fallback ke gambar cadangan, tanpa atribut onerror inline.
    document.addEventListener('error', function (e) {
        const img = e.target;
        if (img && img.tagName === 'IMG' && img.classList.contains('avatar-img') && img.src !== FOTO_CADANGAN) {
            img.src = FOTO_CADANGAN;
        }
    }, true);
</script>
@endpush
