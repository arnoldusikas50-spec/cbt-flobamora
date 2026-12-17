@extends('layouts.cbt_admin')

@section('title', 'Capaian Pembelajaran (Master CP)')
@section('page-title', 'Capaian Pembelajaran')
@section('page-icon', 'ri-book-open-line')
@section('page-subtitle', 'Master CP Kurikulum Merdeka & Standar Capaian' . (! empty($mapelAktif) ? ' — ' . $mapelAktif->name : ''))

@section('page-actions')
    <div class="flex flex-wrap items-center gap-2">
        <x-admin::button variant="secondary" size="sm" icon="ri ri-download-2-line"
            href="{{ route('cbt.quality.capaian.export', array_filter(request()->only(['mapel_id', 'fase', 'tingkat', 'q', 'search']))) }}">
            Export Excel
        </x-admin::button>
        <x-admin::button variant="secondary" size="sm" icon="ri ri-upload-2-line" id="btn-import-cp">
            Import Excel
        </x-admin::button>
        <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" id="btn-tambah-cp">
            Tambah CP
        </x-admin::button>
    </div>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $iconBtn = 'inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40';
    $iconEdit = $iconBtn . ' border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]';
    $iconDelete = $iconBtn . ' border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]';

    $faseTerpilih = (string) request('fase', request('tingkat', ''));
    $faseFilterAktif = \App\Models\CapaianPembelajaran::faseEfektif($faseTerpilih) ?? '';
    $mapelTerpilih = (string) request('mapel_id', '');
    $adaFilter = filled(request('q')) || filled(request('search')) || $faseTerpilih !== '' || $mapelTerpilih !== '';
    $opsiFase = [
        'A' => 'Fase A (Kelas 1-2 SD)',
        'B' => 'Fase B (Kelas 3-4 SD)',
        'C' => 'Fase C (Kelas 5-6 SD)',
        'D' => 'Fase D (Kelas 7-9 SMP)',
        'E' => 'Fase E (Kelas 10 SMA/SMK)',
        'F' => 'Fase F (Kelas 11-12 SMA/SMK)',
    ];
@endphp

<div class="fade-in-up">

    @if (($cpTidakSesuai ?? 0) > 0)
        <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-900" role="alert">
            <i class="ri ri-alert-line mt-0.5 shrink-0 text-amber-600" aria-hidden="true"></i>
            <div>
                <strong>{{ $cpTidakSesuai }} Master CP tidak sesuai jenjang sekolah saat ini ({{ $jenjang ?: 'belum diatur' }}).</strong>
                <div class="mt-0.5 text-amber-800">
                    Fase yang sesuai jenjang ini: {{ $faseJenjang ? implode(', ', array_map(fn ($f) => 'Fase ' . $f, $faseJenjang)) : '-' }}.
                    Perbarui fase atau hapus CP bertanda "Tidak sesuai jenjang".
                </div>
            </div>
        </div>
    @endif

    {{-- ── Daftar Capaian Pembelajaran ──────────────────────────────────────── --}}
    <x-admin::card title="Daftar Capaian Pembelajaran" icon="ri ri-book-open-line" class="mb-5 overflow-hidden" padding="p-0">
        <x-slot:actions>
            <form method="GET" action="{{ route('cbt.quality.capaian.index') }}" class="flex flex-wrap items-center gap-2" id="filter-form">
                <input type="hidden" name="view" value="html">

                <div class="relative w-full sm:w-56">
                    <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="text" name="q" value="{{ request('q', request('search')) }}" placeholder="Cari kode / deskripsi…"
                           class="{{ $inp }} h-[34px] pl-8" aria-label="Cari kode atau deskripsi CP">
                </div>

                <select name="mapel_id" class="h-[34px] w-auto min-w-[150px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20" aria-label="Filter mata pelajaran">
                    <option value="">Semua Mapel</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}" {{ $mapelTerpilih === (string) $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>

                <select name="fase" class="h-[34px] w-auto min-w-[140px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs font-medium text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20" aria-label="Filter fase">
                    <option value="">Semua Fase</option>
                    @foreach($opsiFase as $kodeFase => $labelFase)
                        <option value="{{ $kodeFase }}" {{ $faseFilterAktif === $kodeFase ? 'selected' : '' }}>{{ $labelFase }}</option>
                    @endforeach
                </select>

                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-filter-3-line">Filter</x-admin::button>

                @if($adaFilter)
                    <x-admin::button variant="ghost" size="sm" icon="ri ri-close-circle-line"
                        href="{{ route('cbt.quality.capaian.index', ['view' => 'html']) }}" title="Reset Filter">
                        Reset
                    </x-admin::button>
                @endif
            </form>
        </x-slot:actions>

        <div id="bulkBarCp" class="hidden flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted px-4 py-2">
            <div class="text-xs font-bold text-ink-strong">
                <span id="bulkCountCp">0</span> CP dipilih
            </div>
            <div class="flex items-center gap-2">
                <x-admin::button type="button" variant="secondary" size="sm" id="btn-clear-bulk-cp">Batalkan</x-admin::button>
                <x-admin::button type="button" variant="danger" size="sm" icon="ri ri-delete-bin-line" id="btn-bulk-delete-cp">Hapus Terpilih</x-admin::button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[42px] px-4 py-2.5 text-center font-semibold">
                            <input type="checkbox" id="checkAllCp" class="h-4 w-4 cursor-pointer rounded border-line-strong text-primary-600 focus:ring-primary-500" title="Pilih semua" aria-label="Pilih semua CP">
                        </th>
                        <th scope="col" class="w-[130px] px-4 py-2.5 text-left font-semibold">Kode CP</th>
                        <th scope="col" class="w-[190px] px-4 py-2.5 text-left font-semibold">Mata Pelajaran</th>
                        <th scope="col" class="w-[140px] px-4 py-2.5 text-center font-semibold">Fase / Kelas</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Deskripsi</th>
                        <th scope="col" class="w-[110px] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($capaians as $cp)
                    @php
                        $faseLabel = \App\Models\CapaianPembelajaran::faseEfektif($cp->fase, $cp->tingkat);
                        $kelasLabel = \App\Models\CapaianPembelajaran::labelKelas($cp->fase, $cp->tingkat);
                        $faseText = $faseLabel !== null ? 'Fase ' . $faseLabel : '-';
                        $faseVariant = match ($faseLabel) {
                            'D' => 'info',
                            'E' => 'primary',
                            'F' => 'success',
                            default => 'secondary',
                        };
                        $tidakSesuaiJenjang = $faseLabel !== null && ! in_array($faseLabel, $faseJenjang ?? [], true);
                    @endphp
                    <tr class="align-middle transition hover:bg-surface-muted">
                        <td class="px-4 py-3 text-center">
                            <input type="checkbox" class="cp-check h-4 w-4 cursor-pointer rounded border-line-strong text-primary-600 focus:ring-primary-500" value="{{ $cp->id }}" title="Pilih CP {{ $cp->kode }}" aria-label="Pilih CP {{ $cp->kode }}">
                        </td>
                        <td class="px-4 py-3">
                            <code class="font-mono text-[0.85rem] font-bold text-primary">{{ $cp->kode }}</code>
                        </td>
                        <td class="px-4 py-3 font-semibold text-ink-strong">
                            {{ $cp->subject->name ?? 'Semua / Umum' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex flex-col items-center gap-1">
                                <x-admin::badge :variant="$faseVariant">{{ $faseText }}</x-admin::badge>
                                @if($kelasLabel !== '')
                                    <span class="text-[0.7rem] font-semibold text-ink-muted">{{ $kelasLabel }}</span>
                                @endif
                                @if($tidakSesuaiJenjang)
                                    <x-admin::badge variant="warning" size="xs" icon="ri-alert-line">Tidak sesuai jenjang</x-admin::badge>
                                @endif
                            </div>
                        </td>
                        <td class="max-w-[360px] whitespace-normal px-4 py-3">
                            <div class="text-[0.875em] text-ink line-clamp-2" title="{{ $cp->deskripsi }}">{{ $cp->deskripsi }}</div>
                            @if(! empty($cp->elemen_cp))
                                <div class="mt-1">
                                    <x-admin::badge variant="secondary" size="xs" icon="ri-list-check-2">{{ $cp->elemen_cp }}</x-admin::badge>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="inline-flex items-center justify-center gap-1.5" role="group">
                                <button type="button" class="{{ $iconEdit }} btn-edit-cp"
                                    data-id="{{ $cp->id }}"
                                    data-kode="{{ $cp->kode }}"
                                    data-mapel="{{ $cp->mapel_id }}"
                                    data-tingkat="{{ $cp->tingkat }}"
                                    data-fase="{{ $cp->fase }}"
                                    data-elemen="{{ $cp->elemen_cp }}"
                                    data-sumber="{{ $cp->sumber_regulasi }}"
                                    data-deskripsi="{{ $cp->deskripsi }}"
                                    title="Edit" aria-label="Edit CP {{ $cp->kode }}">
                                    <i class="ri ri-edit-line" aria-hidden="true"></i>
                                </button>
                                <button type="button" class="{{ $iconDelete }} btn-delete-cp"
                                    data-id="{{ $cp->id }}"
                                    data-kode="{{ $cp->kode }}"
                                    title="Hapus" aria-label="Hapus CP {{ $cp->kode }}">
                                    <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center">
                            <x-admin::empty-state icon="ri-book-open-line"
                                title="Belum Ada Capaian Pembelajaran"
                                text="Belum ada data CP untuk filter ini. Klik 'Tambah CP' untuk menambahkan data."
                                size="sm" />
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
            <div class="text-xs font-semibold text-ink-muted">
                Menampilkan <strong class="text-ink-strong">{{ $capaians->firstItem() ?? 0 }}–{{ $capaians->lastItem() ?? 0 }}</strong>
                dari <strong class="text-ink-strong">{{ $capaians->total() }}</strong> CP
            </div>
            @if($capaians->hasPages())
                <div>{{ $capaians->links() }}</div>
            @endif
        </div>
    </x-admin::card>

</div>

{{-- ── Modal Tambah / Edit CP ───────────────────────────────────────────── --}}
<x-admin::modal id="modalCp" title="Tambah Capaian Pembelajaran" header-icon="ri ri-book-open-line" size="modal-lg">
    <form id="form-cp">
        @csrf
        <input type="hidden" id="cp_id" name="id" value="0">

        {{-- Identitas CP --}}
        <div>
            <h4 class="mb-3 flex items-center gap-1.5 text-[0.7rem] font-bold uppercase tracking-wider text-ink-muted">
                <i class="ri ri-profile-line text-primary" aria-hidden="true"></i> Identitas CP
            </h4>
            <div class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="{{ $lbl }}" for="cp_mapel_id">Mata Pelajaran</label>
                    <select class="{{ $inp }} cursor-pointer" id="cp_mapel_id" name="mapel_id">
                        <option value="">-- Semua / Umum (Lintas Mapel) --</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-[0.7rem] leading-snug text-ink-muted">Prefix kode CP mengikuti mapel ini.</p>
                </div>
                <div class="md:col-span-3">
                    <label class="{{ $lbl }}" for="cp_fase">Fase CP <span class="text-rose-600">*</span></label>
                    <select class="{{ $inp }} cursor-pointer" id="cp_fase" name="fase" required>
                        <option value="">-- Pilih Fase --</option>
                        <option value="A">A (Kelas 1-2 SD)</option>
                        <option value="B">B (Kelas 3-4 SD)</option>
                        <option value="C">C (Kelas 5-6 SD)</option>
                        <option value="D">D (Kelas 7-9 SMP)</option>
                        <option value="E">E (Kelas 10 SMA/SMK)</option>
                        <option value="F">F (Kelas 11-12 SMA/SMK)</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="{{ $lbl }}" for="cp_tingkat">Kelas <span class="font-normal text-ink-muted">(opsional)</span></label>
                    <select class="{{ $inp }} cursor-pointer" id="cp_tingkat" name="tingkat">
                        <option value="">-- Otomatis dari fase --</option>
                        @foreach(($tingkatList ?? []) as $tk)
                            <option value="{{ $tk }}">Kelas {{ $tk }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-[0.7rem] leading-snug text-ink-muted">Kelas harus sesuai fasenya.</p>
                </div>
            </div>
        </div>

        {{-- Isi CP --}}
        <div class="mt-5 border-t border-line pt-4">
            <h4 class="mb-3 flex items-center gap-1.5 text-[0.7rem] font-bold uppercase tracking-wider text-ink-muted">
                <i class="ri ri-file-text-line text-primary" aria-hidden="true"></i> Isi CP
            </h4>
            <div class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label class="{{ $lbl }}" for="cp_kode">Kode CP <span class="text-rose-600">*</span></label>
                    <div class="flex items-center gap-1.5">
                        <input type="text" class="{{ $inp }} font-mono uppercase" id="cp_kode" name="kode"
                               placeholder="Otomatis per mapel" maxlength="20" required>
                        <button type="button" id="btn-generate-kode"
                                class="inline-flex h-[30px] shrink-0 items-center gap-1 rounded-lg border border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] px-2.5 text-xs font-semibold text-[#6d28d9] transition hover:bg-[#6d28d9] hover:text-white cursor-pointer"
                                title="Generate kode CP per mapel">
                            <i class="ri ri-magic-line" aria-hidden="true"></i> Generate
                        </button>
                    </div>
                    <p class="mt-1.5 text-[0.7rem] leading-snug text-ink-muted">Unik per mapel &amp; fase. Kosongkan untuk generate otomatis.</p>
                </div>
                <div class="md:col-span-6">
                    <label class="{{ $lbl }}" for="cp_elemen_cp">Elemen CP</label>
                    <input type="text" class="{{ $inp }}" id="cp_elemen_cp" name="elemen_cp"
                           placeholder="Contoh: Bilangan dan Operasi" maxlength="100">
                    <p class="mt-1.5 text-[0.7rem] leading-snug text-ink-muted">Nama elemen atau lingkup materi CP.</p>
                </div>
                <div class="md:col-span-12">
                    <label class="{{ $lbl }}" for="cp_deskripsi">Deskripsi CP <span class="text-rose-600">*</span></label>
                    <textarea class="{{ $inp }} resize-y px-3 py-2 text-[0.8125rem] leading-relaxed" id="cp_deskripsi" name="deskripsi" rows="4"
                              placeholder="Deskripsi lengkap Capaian Pembelajaran sesuai kurikulum..." required></textarea>
                </div>
                <div class="md:col-span-12">
                    <label class="{{ $lbl }}" for="cp_sumber_regulasi">Sumber Regulasi <span class="font-normal text-ink-muted">(opsional)</span></label>
                    <input type="text" class="{{ $inp }}" id="cp_sumber_regulasi" name="sumber_regulasi"
                           placeholder="Contoh: Permendikbudristek No. 56 Tahun 2022" maxlength="500">
                    <p class="mt-1.5 text-[0.7rem] leading-snug text-ink-muted">Ditampilkan sebagai “(Mengacu pada …)” di dokumen modul ajar.</p>
                </div>
            </div>
        </div>
    </form>

    <x-slot:footer>
        <x-admin::button type="button" variant="secondary" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
        <x-admin::button type="submit" form="form-cp" id="btn-simpan-cp" variant="primary" size="sm">
            <i id="ikon-simpan-cp" class="ri ri-save-3-line" aria-hidden="true"></i>
            <i id="spinner-cp" class="ri ri-loader-4-line hidden animate-spin" aria-hidden="true"></i>
            Simpan CP
        </x-admin::button>
    </x-slot:footer>
</x-admin::modal>

{{-- ── Modal Import CP ──────────────────────────────────────────────────── --}}
<x-admin::modal id="modalImportCp" title="Impor CP dari Excel" header-icon="ri ri-upload-2-line" size="modal-lg">
    <form id="form-import-cp" enctype="multipart/form-data">
        @csrf
        <div class="space-y-4">
            <div>
                <label class="{{ $lbl }}" for="file_cp">File Excel / CSV <span class="text-rose-600">*</span></label>
                <input type="file" id="file_cp" name="file_cp" accept=".xlsx,.xls,.csv" required
                       class="block w-full cursor-pointer rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs font-medium text-ink-strong file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/20">
                <p class="mt-1.5 text-[0.7rem] leading-snug text-ink-muted">Format .xlsx, .xls, atau .csv. Maksimal 10 MB.</p>
            </div>
            <div class="rounded-lg border border-line bg-surface-muted px-3 py-2.5 text-[0.75rem] leading-relaxed text-ink-muted">
                <p class="font-semibold text-ink-strong">Kolom berkas:</p>
                <p class="mt-0.5"><code>Kode CP</code>, <code>Mata Pelajaran</code>, <code>Fase</code>, <code>Kelas</code>, <code>Elemen CP</code>, <code>Deskripsi</code>, <code>Sumber Regulasi</code>.</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    <li>Kode CP kosong akan dibuat otomatis.</li>
                    <li>Kode yang sudah ada (mapel &amp; fase sama) akan diperbarui.</li>
                    <li>Nama mapel harus sama dengan data mata pelajaran.</li>
                </ul>
                <a href="{{ route('cbt.quality.capaian.template') }}" class="mt-1.5 inline-flex items-center gap-1 font-semibold text-primary hover:underline">
                    <i class="ri ri-download-2-line" aria-hidden="true"></i> Unduh template
                </a>
            </div>
        </div>
    </form>

    <x-slot:footer>
        <x-admin::button type="button" variant="secondary" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
        <x-admin::button type="submit" form="form-import-cp" id="btn-impor-cp" variant="primary" size="sm">
            <i id="ikon-impor-cp" class="ri ri-upload-2-line" aria-hidden="true"></i>
            <i id="spinner-impor-cp" class="ri ri-loader-4-line hidden animate-spin" aria-hidden="true"></i>
            Impor CP
        </x-admin::button>
    </x-slot:footer>
</x-admin::modal>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const byId = function (id) { return document.getElementById(id); };
    const mapelFilter = @json((string) request('mapel_id', ''));
    // Peta kelas => fase dari server (CapaianPembelajaran::petaFaseKelas()).
    const FASE_KELAS_MAP = @json($faseKelasMap ?? []);

    function apiSend(url, method, data) {
        let body;
        const isGet = method.toUpperCase() === 'GET';
        if (!isGet) {
            if (data instanceof FormData) {
                body = data;
                if (!body.has('_token')) body.append('_token', CSRF);
            } else {
                body = new URLSearchParams(data || {});
                body.set('_token', CSRF);
            }
        }
        return fetch(url, {
            method: method,
            body: body,
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, status: res.status, json: json };
            });
        });
    }

    function setModalTitle(text) {
        const t = byId('modalCp-title');
        if (t) t.textContent = text;
    }

    let kodeOtomatis = true;

    function generateKodeOtomatis() {
        const mapel = byId('cp_mapel_id').value;
        if (!mapel) return;
        const params = new URLSearchParams({ mapel_id: mapel });
        if (byId('cp_fase').value) params.set('fase', byId('cp_fase').value);
        apiSend('{{ route('cbt.quality.capaian.kode') }}?' + params.toString(), 'GET').then(function (res) {
            if (res.ok && res.json.success && res.json.kode) {
                byId('cp_kode').value = res.json.kode;
                kodeOtomatis = true;
            }
        }).catch(function () {});
    }

    // --- Buka modal tambah ---
    byId('btn-tambah-cp').addEventListener('click', function () {
        setModalTitle('Tambah Capaian Pembelajaran');
        byId('form-cp').reset();
        byId('cp_id').value = 0;
        kodeOtomatis = true;
        if (mapelFilter) byId('cp_mapel_id').value = mapelFilter;
        generateKodeOtomatis();
        Alpine.store('modals').show('#modalCp');
    });

    // --- Generate kode manual ---
    byId('btn-generate-kode').addEventListener('click', function () {
        if (!byId('cp_mapel_id').value) {
            Swal.fire({ icon: 'info', title: 'Pilih Mata Pelajaran', text: 'Pilih mata pelajaran dulu agar kode CP dapat dibuat.' });
            return;
        }
        generateKodeOtomatis();
    });

    byId('cp_kode').addEventListener('input', function () {
        kodeOtomatis = this.value.trim() === '';
    });

    byId('cp_mapel_id').addEventListener('change', function () {
        if (kodeOtomatis || byId('cp_kode').value.trim() === '') generateKodeOtomatis();
    });

    // --- Buka modal edit ---
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-edit-cp');
        if (!btn) return;
        const b = btn.dataset;
        setModalTitle('Edit CP: ' + b.kode);
        kodeOtomatis = false;
        byId('cp_id').value = b.id;
        byId('cp_kode').value = b.kode;
        byId('cp_mapel_id').value = b.mapel || '';
        const faseTerisi = (b.fase || FASE_KELAS_MAP[b.tingkat] || '').toUpperCase();
        byId('cp_fase').value = faseTerisi;
        // Kelas hanya diisi bila tingkat berupa angka kelas yang cocok dengan fasenya.
        byId('cp_tingkat').value = (FASE_KELAS_MAP[b.tingkat] === faseTerisi) ? b.tingkat : '';
        byId('cp_elemen_cp').value = b.elemen || '';
        byId('cp_sumber_regulasi').value = b.sumber || '';
        byId('cp_deskripsi').value = b.deskripsi;
        Alpine.store('modals').show('#modalCp');
    });

    // --- Kelas dan fase saling mengisi ---
    byId('cp_tingkat').addEventListener('change', function () {
        if (this.value && FASE_KELAS_MAP[this.value]) byId('cp_fase').value = FASE_KELAS_MAP[this.value];
    });
    byId('cp_fase').addEventListener('change', function () {
        const kel = byId('cp_tingkat');
        if (kel.value && FASE_KELAS_MAP[kel.value] !== this.value) kel.value = '';
        if (byId('cp_id').value === '0' && (kodeOtomatis || byId('cp_kode').value.trim() === '')) generateKodeOtomatis();
    });

    // --- Simpan CP (Insert / Update) ---
    byId('form-cp').addEventListener('submit', function (e) {
        e.preventDefault();
        byId('ikon-simpan-cp').classList.add('hidden');
        byId('spinner-cp').classList.remove('hidden');
        byId('btn-simpan-cp').disabled = true;

        apiSend('{{ route('cbt.quality.capaian.store') }}', 'POST', new FormData(this)).then(function (res) {
            const body = res.json;
            if (res.ok && body.success) {
                Alpine.store('modals').hide();
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: body.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(function () {
                    location.reload();
                });
            } else {
                var errHtml = '';
                if (body && body.errors) {
                    Object.values(body.errors).forEach(function (v) { v.forEach(function (m) { errHtml += '<li>' + m + '</li>'; }); });
                } else {
                    errHtml = (body && body.message) || 'Terjadi kesalahan sistem.';
                }
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: '<ul>' + errHtml + '</ul>' });
            }
        }).catch(function () {
            Swal.fire({ icon: 'error', title: 'Validasi Gagal', html: '<ul><li>Terjadi kesalahan sistem.</li></ul>' });
        }).finally(function () {
            byId('spinner-cp').classList.add('hidden');
            byId('ikon-simpan-cp').classList.remove('hidden');
            byId('btn-simpan-cp').disabled = false;
        });
    });

    // --- Buka modal import ---
    byId('btn-import-cp').addEventListener('click', function () {
        byId('form-import-cp').reset();
        Alpine.store('modals').show('#modalImportCp');
    });

    // --- Simpan import CP ---
    byId('form-import-cp').addEventListener('submit', function (e) {
        e.preventDefault();
        byId('ikon-impor-cp').classList.add('hidden');
        byId('spinner-impor-cp').classList.remove('hidden');
        byId('btn-impor-cp').disabled = true;

        apiSend('{{ route('cbt.quality.capaian.import') }}', 'POST', new FormData(this)).then(function (res) {
            const body = res.json || {};
            if (res.ok && body.success) {
                Alpine.store('modals').hide();
                var html = '';
                if (Array.isArray(body.errors) && body.errors.length > 0) {
                    html = '<ul style="text-align:left">' + body.errors.slice(0, 10).map(function (m) {
                        return '<li>' + m + '</li>';
                    }).join('') + '</ul>';
                }
                Swal.fire({
                    icon: 'success',
                    title: 'Impor Berhasil',
                    html: '<p>' + body.message + '</p>' + html,
                    confirmButtonText: 'Tutup'
                }).then(function () {
                    location.reload();
                });
            } else {
                var errHtml = '';
                if (body.errors && typeof body.errors === 'object') {
                    Object.values(body.errors).forEach(function (v) {
                        (Array.isArray(v) ? v : [v]).forEach(function (m) { errHtml += '<li>' + m + '</li>'; });
                    });
                } else {
                    errHtml = '<li>' + (body.message || 'Terjadi kesalahan sistem.') + '</li>';
                }
                Swal.fire({ icon: 'error', title: 'Impor Gagal', html: '<ul style="text-align:left">' + errHtml + '</ul>' });
            }
        }).catch(function () {
            Swal.fire({ icon: 'error', title: 'Impor Gagal', html: '<ul style="text-align:left"><li>Terjadi kesalahan jaringan.</li></ul>' });
        }).finally(function () {
            byId('spinner-impor-cp').classList.add('hidden');
            byId('ikon-impor-cp').classList.remove('hidden');
            byId('btn-impor-cp').disabled = false;
        });
    });

    // --- Hapus CP ---
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-delete-cp');
        if (!btn) return;
        var id = btn.dataset.id, kode = btn.dataset.kode;
        Swal.fire({
            icon: 'warning',
            title: 'Hapus CP?',
            text: 'Kode "' + kode + '" akan dihapus permanen.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            apiSend('{{ url('cbt/quality/capaian-pembelajaran') }}/' + encodeURIComponent(id), 'DELETE').then(function (res) {
                const body = res.json;
                if (res.ok && body.success) {
                    Swal.fire({ icon: 'success', text: body.message, timer: 1500, showConfirmButton: false })
                        .then(function () { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', title: 'Tidak dapat dihapus', text: body.message });
                }
            }).catch(function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan jaringan.' });
            });
        });
    });

    // --- Bulk delete CP ---
    const cpChecks = function () { return Array.from(document.querySelectorAll('.cp-check')); };
    const cpChecked = function () { return cpChecks().filter(function (c) { return c.checked; }); };
    function updateBulkBarCp() {
        const n = cpChecked().length;
        const countEl = byId('bulkCountCp');
        if (countEl) countEl.textContent = n;
        const bar = byId('bulkBarCp');
        if (bar) {
            bar.classList.toggle('hidden', n === 0);
            bar.classList.toggle('flex', n > 0);
        }
        const all = byId('checkAllCp');
        if (all) all.checked = cpChecks().length > 0 && n === cpChecks().length;
    }
    const checkAllCp = byId('checkAllCp');
    if (checkAllCp) {
        checkAllCp.addEventListener('change', function () {
            cpChecks().forEach(function (c) { c.checked = checkAllCp.checked; });
            updateBulkBarCp();
        });
    }
    document.addEventListener('change', function (e) {
        if (e.target && e.target.classList && e.target.classList.contains('cp-check')) updateBulkBarCp();
    });
    const btnClearBulkCp = byId('btn-clear-bulk-cp');
    if (btnClearBulkCp) {
        btnClearBulkCp.addEventListener('click', function () {
            cpChecks().forEach(function (c) { c.checked = false; });
            updateBulkBarCp();
        });
    }
    updateBulkBarCp();

    byId('btn-bulk-delete-cp').addEventListener('click', function () {
        const ids = cpChecked().map(function (c) { return c.value; });
        if (!ids.length) return;
        Swal.fire({
            icon: 'warning',
            title: 'Hapus ' + ids.length + ' CP Terpilih?',
            text: 'CP yang dipilih akan dihapus permanen. CP yang masih dipakai akan dilewati.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Hapus Terpilih',
            confirmButtonColor: '#d33',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            const fd = new FormData();
            ids.forEach(function (id) { fd.append('ids[]', id); });
            apiSend('{{ route('cbt.quality.capaian.bulk_delete') }}', 'POST', fd).then(function (res) {
                const body = res.json || {};
                if (res.ok && body.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: body.message, timer: 1800, showConfirmButton: false })
                        .then(function () { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', title: 'Tidak dapat dihapus', text: body.message || 'Terjadi kesalahan sistem.' });
                }
            }).catch(function () {
                Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan jaringan.' });
            });
        });
    });

});
</script>
@endpush
