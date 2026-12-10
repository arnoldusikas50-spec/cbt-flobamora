@extends('layouts.cbt_admin')

@php
    $itemCount = $kartu->items ? $kartu->items->count() : 0;
    $wf = strtolower($kartu->status ?? 'draft');
    // Enum kolom `status` memakai 'revision', bukan 'revisi' — nilai lama membuat
    // kartu hasil revisi tidak pernah tampil sebagai editable meski server mengizinkan.
    $bisaKelola = auth()->user()?->hasRole(['admin', 'panitia'])
        || (int) $kartu->created_by === (int) auth()->id();
    $isEditable = $bisaKelola && in_array($wf, ['draft', 'revision'], true);
    $wfProps = [
        'approved' => ['Disetujui', 'border-emerald-300 bg-emerald-50 text-emerald-700', 'checkbox-circle-fill'],
        'submitted' => ['Menunggu Validasi', 'border-sky-300 bg-sky-50 text-sky-700', 'timer-flash-line'],
        'revision' => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700', 'error-warning-fill'],
        'draft' => ['Draft', 'border-slate-300 bg-slate-100 text-slate-600', 'edit-fill']
    ][$wf] ?? ['Draft', 'border-slate-300 bg-slate-100 text-slate-600', 'edit-fill'];

    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpSm = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-bold text-slate-600';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-full text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    // Tanpa display class: `.inline-flex` di bundel menang atas `.hidden`, jadi
    // tombol yang tampil-hilang lewat JS harus mulai dari hidden saja.
    $btnBaseHidden = 'hidden items-center justify-center gap-1.5 rounded-full text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-slate-300 bg-white px-3 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnPrimary = $btnBase . ' bg-primary-600 px-4 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[0.7rem] font-semibold';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalHead = 'flex items-start justify-between gap-3 bg-primary-600 px-5 py-3 text-white';
    $modalBody = 'p-4';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-2.5';
    $modalTitle = 'flex items-center gap-2 text-sm font-bold';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-primary-100 transition hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70';
@endphp

@section('title', 'Kelola Butir Kartu Soal')
@section('page-title', 'Kelola Butir & Kisi-kisi')
@section('page-icon', 'ri-list-check')

@section('page-meta')
    <span class="{{ $badgePill }} border-primary-500/30 bg-primary-50 text-primary-700">
        <i class="ri ri-file-text-line"></i>{{ $kartu->judul }}
    </span>
    <span class="{{ $badgePill }} {{ $wfProps[1] }}">
        <i class="ri ri-{{ $wfProps[2] }}"></i>Status: {{ $wfProps[0] }}
    </span>
    <span class="{{ $badgePill }} border-slate-300 bg-slate-100 text-slate-600">
        <i class="ri ri-user-line"></i>Penyusun: {{ $kartu->creator->name ?? 'Admin' }}
    </span>
    <span class="{{ $badgePill }} border-slate-200 bg-slate-50 text-slate-600">
        <i class="ri ri-book-line"></i>{{ $kartu->subject?->name ?? 'Lintas mapel' }}
    </span>
    <span class="{{ $badgePill }} {{ $kartu->level ? 'border-slate-200 bg-slate-50 text-slate-600' : 'border-amber-300 bg-amber-50 text-amber-700' }}">
        <i class="ri ri-graduation-cap-line"></i>{{ $kartu->level ? 'Kelas '.$kartu->level : 'Tingkat belum diatur' }}
    </span>
    <span class="{{ $badgePill }} border-slate-200 bg-slate-50 text-slate-600">
        <i class="ri ri-calendar-2-line"></i>{{ trim(($kartu->academicYear?->year ?? '-').' '.($kartu->academicSemester?->semester ?? '')) }}
    </span>
@endsection

@section('styles')
<style>
    .ks-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .ks-print-summary::-webkit-details-marker { display: none; }
    .ks-print-summary::marker { content: ''; }
    #itemsTable thead th {
        position: sticky;
        top: 0;
        z-index: 5;
        background: #f1f5f9;
        box-shadow: inset 0 -2px 0 #e2e8f0;
    }
    .ks-items-wrap { max-height: 62vh; overflow: auto; -webkit-overflow-scrolling: touch; }
</style>
@endsection

@section('content')
        <!-- Info Kartu & Toolbar Aksi -->
        <x-admin::card class="mb-3 overflow-hidden" padding="p-3">
            <div class="p-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-base font-bold text-slate-800">{{ $kartu->judul }}</div>
                        <div class="ks-clamp-2 mt-0.5 text-[0.875em] text-slate-500">
                            {{ $kartu->deskripsi ?? 'Belum ada catatan deskripsi tambahan untuk kisi-kisi kartu soal ini.' }}
                        </div>
                    </div>
                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <a href="{{ route('cbt.kartu_soal.index') }}" class="{{ $btnGhost }}">
                            <i class="ri ri-arrow-left-line"></i> Kembali
                        </a>
                        {{-- <details> biasa, bukan dropdown Alpine: layout ini memuat Alpine dari CDN,
                             jadi kontrol cetak tidak boleh ikut mati saat aset CDN tidak terjangkau. --}}
                        <details class="ks-print-menu relative">
                            <summary class="ks-print-summary {{ $btnBase }} cursor-pointer list-none border border-sky-300 bg-white px-3 py-1.5 text-sky-700 hover:bg-sky-50 focus-visible:ring-sky-400"
                                     title="Cetak kisi-kisi atau salah satu paket soal">
                                <i class="ri ri-printer-line"></i> Cetak <i class="ri ri-arrow-down-s-line"></i>
                            </summary>
                            <div class="absolute right-0 top-[calc(100%+4px)] z-[1030] min-w-[280px] rounded-xl border border-slate-200 bg-white p-1 shadow-xl">
                                <a href="{{ route('cbt.kartu_soal.print_pdf', $kartu->id) }}" target="_blank"
                                   onclick="this.closest('details').open = false"
                                   class="block rounded-lg px-3 py-2 text-slate-700 no-underline hover:bg-slate-50">
                                    <strong class="block text-xs">Cetak Browser (Kisi-kisi &amp; Kartu Soal)</strong>
                                    <span class="block text-[0.8em] text-slate-500">seluruh butir pada kartu ini</span>
                                </a>
                                <a href="{{ route('cbt.kartu_soal.download_pdf', $kartu->id) }}"
                                   onclick="this.closest('details').open = false"
                                   class="block rounded-lg px-3 py-2 text-rose-700 no-underline hover:bg-rose-50">
                                    <strong class="block text-xs"><i class="ri ri-file-pdf-2-line"></i> Download PDF (DomPDF)</strong>
                                    <span class="block text-[0.8em] text-slate-500">unduh file .pdf siap cetak</span>
                                </a>
                                <a href="{{ route('cbt.kartu_soal.download_word', $kartu->id) }}"
                                   onclick="this.closest('details').open = false"
                                   class="block rounded-lg px-3 py-2 text-blue-700 no-underline hover:bg-blue-50">
                                    <strong class="block text-xs"><i class="ri ri-file-word-2-line"></i> Download Word (.docx)</strong>
                                    <span class="block text-[0.8em] text-slate-500">unduh dokumen Microsoft Word</span>
                                </a>
                                @if ($paketBanks === [])
                                    <div class="mt-1 border-t border-slate-100 px-3 py-2 text-[0.85em] text-slate-500">
                                        Belum ada paket soal. Tekan <em>Buat Bank Soal</em> untuk menyusun Paket A.
                                    </div>
                                @else
                                    <div class="my-1 border-t border-slate-100"></div>
                                    @foreach ($paketBanks as $pb)
                                        <a href="{{ route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $pb['id']]) }}"
                                           target="_blank" onclick="this.closest('details').open = false"
                                           class="block rounded-lg px-3 py-2 text-slate-700 no-underline hover:bg-slate-50">
                                            <strong class="block text-xs">Cetak Paket {{ $pb['letter'] }}</strong> — {{ $pb['label'] }}
                                            <span class="block text-[0.8em] text-slate-500">
                                                {{ $pb['code'] }} · {{ $pb['question_count'] }} butir
                                            </span>
                                        </a>
                                        <a href="{{ route('cbt.kartu_soal.download_pdf_paket', ['id' => $kartu->id, 'bank' => $pb['id']]) }}"
                                           onclick="this.closest('details').open = false"
                                           class="block rounded-lg px-3 py-1.5 pl-6 text-xs text-rose-700 no-underline hover:bg-rose-50">
                                            <i class="ri ri-file-pdf-2-line"></i> Download PDF Paket {{ $pb['letter'] }}
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                        </details>
                        @if($bisaKelola)
                            <a href="{{ route('cbt.kartu_soal.edit', $kartu->id) }}"
                               class="{{ $btnBase }} border border-amber-300 bg-white px-3 py-1.5 text-amber-700 hover:bg-amber-50 focus-visible:ring-amber-400">
                                <i class="ri ri-edit-line"></i> Edit Master
                            </a>
                            <button type="button" class="{{ $btnBase }} border border-emerald-300 bg-white px-3 py-1.5 text-emerald-700 hover:bg-emerald-50 focus-visible:ring-emerald-400" onclick="openModalGenBank({{ $kartu->id }}, '{{ addslashes($kartu->judul) }}')" title="Buat Paket Bank Soal Baru dari Kisi-kisi Ini">
                                <i class="ri ri-archive-line"></i> Buat Bank Soal
                            </button>
                        @endif
                        @if($bisaKelola)
                            <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-white px-3 py-1.5 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" onclick="openModalDuplikat()" title="Salin kartu soal ini ke periode lain">
                                <i class="ri ri-file-copy-2-line"></i> Duplikat
                            </button>
                        @endif

                        @if($isEditable)
                            <button type="button" class="{{ $btnPrimary }}" @click="$store.modals.open = '#modalTambahButir'">
                                <i class="ri ri-add-line"></i> Tambah Butir Soal
                            </button>
                            <button type="button" class="{{ $btnBase }} bg-emerald-600 px-3 py-1.5 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="submitReview()">
                                <i class="ri ri-send-plane-line"></i> Ajukan Review (Submit)
                            </button>
                        @endif

                        @if(auth()->user()?->hasRole(['admin', 'panitia']) && $wf === 'submitted')
                            <button type="button" class="{{ $btnBase }} bg-emerald-600 px-3 py-1.5 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500" onclick="approveKartu()">
                                <i class="ri ri-check-line"></i> Setujui (Approve)
                            </button>
                            <button type="button" class="{{ $btnBase }} bg-amber-500 px-3 py-1.5 text-white shadow-sm hover:bg-amber-600 focus-visible:ring-amber-400" onclick="revisiKartu()">
                                <i class="ri ri-arrow-go-back-line"></i> Minta Revisi
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </x-admin::card>

        <!-- Ringkasan mutu kisi-kisi: proporsionalitas materi + cakupan TP (CI4 apiValidasiMateri) -->
        @if(! empty($validasi))
            <x-admin::card class="mb-3 overflow-hidden" padding="p-3">
                <div class="p-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="{{ $badgePill }} {{ $validasi['pct_tp_cover'] >= 70 ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-amber-300 bg-amber-50 text-amber-700' }}">
                            <i class="ri ri-focus-3-line"></i> Cakupan TP {{ $validasi['pct_tp_cover'] }}% ({{ $validasi['tp_tercover'] }} dari {{ $validasi['tp_total'] }} TP aktif)
                        </span>
                        <span class="{{ $badgePill }} border-primary-500/30 bg-primary-50 text-primary-700">
                            <i class="ri ri-list-ordered"></i> {{ $validasi['total_soal'] }} butir
                        </span>
                        @foreach($validasi['per_jenis'] as $jenis)
                            <span class="{{ $badgePill }} border-slate-300 bg-slate-100 text-slate-600">
                                {{ strtoupper($jenis['jenis_soal']) }}: {{ $jenis['jumlah'] }}
                            </span>
                        @endforeach
                        @foreach($validasi['per_materi'] as $materi)
                            <span class="{{ $badgePill }} border-slate-200 bg-slate-50 text-slate-600" title="{{ $materi['materi'] }}">
                                <i class="ri ri-checkbox-multiple-line"></i>{{ Str::limit($materi['materi'], 24) }}: {{ $materi['persen'] }}%
                            </span>
                        @endforeach
                    </div>
                    @foreach($validasi['warnings'] as $peringatan)
                        <div class="mt-2 flex items-start gap-2 rounded-xl border px-3 py-2 text-xs {{ $peringatan['level'] === 'info' ? 'border-sky-300 bg-sky-50 text-sky-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
                            <i class="ri ri-{{ $peringatan['level'] === 'info' ? 'information-line' : 'error-warning-line' }} mt-0.5 shrink-0"></i>
                            <span>{{ $peringatan['pesan'] }}</span>
                        </div>
                    @endforeach
                </div>
            </x-admin::card>
        @endif

        <!-- Tabel Daftar Butir Soal -->
        <x-admin::card class="mb-4 overflow-hidden" padding="p-0">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
                        <i class="ri ri-stack-line text-primary-600"></i>
                        <span>Daftar Butir Soal Terkait (<span id="totalItemsCount">{{ $itemCount }}</span> Butir)</span>
                    </h6>
                    <button id="btnBulkDelete" type="button" class="{{ $btnBaseHidden }} bg-red-600 px-3 py-0.5 text-white shadow-sm hover:bg-red-700 focus-visible:ring-red-500" onclick="bulkDeleteItems()">
                        <i class="ri ri-delete-bin-fill"></i> Hapus Terpilih (<span id="countChecked">0</span>)
                    </button>
                    @if($isEditable)
                        <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-white px-3 py-0.5 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" onclick="autoReorderItems()" title="Kelompokkan per jenis soal lalu nomori ulang 1..N">
                            <i class="ri ri-arrow-down-line"></i> Urut Otomatis
                        </button>
                    @endif
                </div>
                <div class="text-xs text-slate-400">
                    <i class="ri ri-drag-move-line"></i> Tarik baris untuk mengubah urutan nomor
                </div>
            </div>

            <!-- Filter Bar (CI4 Parity) -->
            <div class="border-b border-slate-200 bg-slate-50/80 p-3 text-xs">
                <div class="grid grid-cols-1 items-center gap-2 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="relative sm:col-span-2 lg:col-span-5">
                        <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="filterSearch" class="{{ $inpSm }} py-2 pl-8 pr-3" placeholder="Cari konten soal, indikator, materi..." onkeyup="filterRows()">
                    </div>
                    <div class="lg:col-span-3">
                        <select id="filterJenis" class="{{ $inpSm }} py-2" onchange="filterRows()" aria-label="Bentuk soal">
                            <option value="">Semua Bentuk Soal</option>
                            <option value="pg">Pilihan Ganda (PG)</option>
                            <option value="pgk">PG Kompleks (PGK)</option>
                            <option value="pgkk">PGK Benar/Salah (PGKK)</option>
                            <option value="jodohkan">Menjodohkan</option>
                            <option value="isian">Isian Singkat</option>
                            <option value="esai">Esai / Uraian</option>
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <select id="filterBank" class="{{ $inpSm }} py-2" onchange="filterRows()" aria-label="Bank asal">
                            <option value="">Semua Bank Asal</option>
                            @foreach($banks ?? [] as $b)
                                <option value="{{ $b->code }}">{{ $b->code }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-1">
                        <button type="button" class="{{ $btnGhost }} w-full py-2" onclick="resetFilter()" title="Reset Filter">
                            <i class="ri ri-arrow-go-back-line"></i> Reset
                        </button>
                    </div>
                </div>
            </div>

            <div class="p-0">
                <div class="ks-items-wrap">
                    <table class="w-full text-xs" id="itemsTable">
                        <thead class="border-b border-slate-200 text-slate-700">
                            <tr>
                                <th class="w-10 p-2 text-center">
                                    <input type="checkbox" id="checkAll" class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" onclick="toggleCheckAll(this)">
                                </th>
                                <th class="w-[50px] text-center">No.</th>
                                <th class="w-[200px]">Bank Asal</th>
                                <th class="w-20 text-center">No. Bank</th>
                                <th class="w-[90px] text-center">Bentuk</th>
                                <th>Cuplikan Butir Soal</th>
                                <th class="w-20 text-center">Bobot / Lvl</th>
                                <th class="w-[100px] px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="draggable-tbody" id="tbodyItems">
                            @forelse($kartu->items as $item)
                            @php
                                $pos = $loop->index;
                                $itemSoal = $item->asQuestion();
                                $qType = strtolower($item->resolved_question_type);
                                $bloom = strtoupper($item->level_kognitif ?: ($itemSoal?->bloom_level ?? 'C3'));
                                $isBlueprint = ! $item->soal_id;
                                $cuplikan = $itemSoal?->content ?: $item->indikator_soal ?: '';
                            @endphp
                            <tr class="draggable-row item-row cursor-move border-t border-slate-100 transition-colors hover:bg-slate-50"
                                draggable="{{ $isEditable ? 'true' : 'false' }}"
                                data-id="{{ $item->id }}"
                                data-number="{{ $item->nomor ?? ($pos + 1) }}"
                                data-type="{{ $qType }}"
                                data-bank="{{ $item->bank->code ?? '' }}">
                                <td class="p-2 text-center">
                                    <input type="checkbox" class="check-item h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" value="{{ $item->id }}" onchange="updateCheckedCount()">
                                </td>
                                <td class="text-center align-middle font-bold text-slate-600">
                                    <span class="inline-flex items-center justify-center gap-1 rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-xs font-bold text-slate-700">
                                        <i class="ri ri-more-2-fill text-slate-400"></i>{{ $item->nomor ?? ($pos + 1) }}
                                    </span>
                                </td>
                                <td>
                                    @if($isBlueprint)
                                        <div class="text-xs font-bold text-amber-600">BLUEPRINT</div>
                                        <div class="max-w-[170px] truncate text-[0.7rem] text-slate-400">Tulis sendiri di kisi-kisi</div>
                                    @else
                                        <div class="text-xs font-bold text-primary-700">{{ $item->bank->code ?? '-' }}</div>
                                        <div class="max-w-[170px] truncate text-[0.7rem] text-slate-400">{{ $item->bank->name ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="text-center font-bold text-slate-700">
                                    {{ $itemSoal?->number ? '#'.$itemSoal->number : '-' }}
                                </td>
                                <td class="text-center">
                                    <x-admin::badge variant="secondary" class="text-[0.68rem] font-bold uppercase">{{ $qType }}</x-admin::badge>
                                </td>
                                <td class="py-2.5 leading-relaxed text-slate-700">
                                    <div class="line-clamp-2 font-semibold text-slate-800">
                                        {{ Str::limit(strip_tags($cuplikan), 130) ?: '-' }}
                                    </div>
                                    @if($item->indikator_soal)
                                        <div class="mt-0.5 text-[0.68rem] text-slate-400">
                                            <i class="ri ri-bookmark-line text-primary-600"></i> Indikator: {{ Str::limit($item->indikator_soal, 70) }}
                                        </div>
                                    @endif
                                    @php
                                        $tpSoal = $item->soal?->tujuan_pembelajaran_id;
                                        $tpItem = $item->tujuanPembelajaran ?: ($tpSoal ? $item->soal?->tujuanPembelajaran : null);
                                        $tpBeda = $item->tujuan_pembelajaran_id && $tpSoal && (int) $item->tujuan_pembelajaran_id !== (int) $tpSoal;
                                    @endphp
                                    @if($tpItem)
                                        <div class="mt-0.5 text-[0.68rem] {{ $tpBeda ? 'font-semibold text-red-600' : 'text-slate-500' }}">
                                            <i class="ri ri-signpost-line {{ $tpBeda ? 'text-red-500' : 'text-primary-600' }}"></i>
                                            TP: {{ $tpItem->kode }} {{ Str::limit((string) $tpItem->deskripsi, 60) }}
                                            @if($tpBeda)
                                                <span class="{{ $badgePill }} ml-1 border-red-300 bg-red-50 text-red-700">beda dari tujuan soal bank</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center font-semibold text-slate-700">
                                    <div>{{ $itemSoal?->weight ?? 1.0 }}</div>
                                    <x-admin::badge variant="info" class="mt-0.5 text-[0.65rem]">{{ $bloom }}</x-admin::badge>
                                </td>
                                <td class="whitespace-nowrap px-3 text-center">
                                    <div class="inline-flex flex-wrap items-center gap-1.5 flex-nowrap justify-center">
                                        <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0d9488_22%,transparent)] bg-[color-mix(in_srgb,#0d9488_12%,transparent)] text-[#0d9488] hover:border-[#0d9488] hover:bg-[#0d9488]" onclick="previewSoal({{ $pos }})" title="Pratinjau Butir Soal">
                                            <i class="ri ri-eye-line"></i>
                                        </button>
                                        @if($isEditable)
                                        <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#0284c7_22%,transparent)] bg-[color-mix(in_srgb,#0284c7_12%,transparent)] text-[#0284c7] hover:border-[#0284c7] hover:bg-[#0284c7]" onclick="cloneItem({{ $item->id }})" title="Duplikasi Butir (sebagai blueprint)">
                                            <i class="ri ri-file-copy-line"></i>
                                        </button>
                                        <button type="button" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" onclick="hapusItem({{ $item->id }})" title="Hapus Butir">
                                            <i class="ri ri-delete-bin-fill"></i>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr id="rowEmpty">
                                <td colspan="8" class="py-8 text-center text-slate-400">
                                    <i class="ri ri-inbox-line mb-2 block text-4xl text-slate-300"></i>
                                    Belum ada butir soal yang ditambahkan pada kisi-kisi kartu soal ini.
                                    @if($isEditable)
                                    <br>
                                    <button type="button" class="{{ $btnPrimary }} mt-2" @click="$store.modals.open = '#modalTambahButir'">
                                        <i class="ri ri-add-line"></i> Tambah Butir Sekarang
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </x-admin::card>

@if($bisaKelola)
<!-- Modal Duplikasi Kartu Soal ke Periode Lain -->
<div id="modalDuplikat" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalDuplikat'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" aria-labelledby="modalDuplikatLabel" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-lg">
        <div class="{{ $modalHead }}">
            <h6 class="{{ $modalTitle }}" id="modalDuplikatLabel">
                <i class="ri ri-file-copy-2-line"></i> Duplikat Kartu Soal
            </h6>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Close"><i class="ri ri-close-line"></i></button>
        </div>
        <form id="formDuplikat" onsubmit="submitDuplikat(event)">
            <div class="{{ $modalBody }}">
                <div class="mb-3 flex items-start gap-2 rounded-xl border border-sky-300 bg-sky-50 px-3 py-2 text-xs text-sky-800">
                    <i class="ri ri-information-line mt-0.5 shrink-0"></i>
                    <span>Seluruh butir kisi-kisi disalin sebagai blueprint. Tautan bank/soal dikosongkan agar salinan tidak memakai soal bank lama.</span>
                </div>
                <label class="{{ $lbl }}">Tahun Ajaran Tujuan</label>
                <select name="academic_year_id" id="dupTahun" class="{{ $inpSm }} mb-2" onchange="filterSemesterDuplikat()" required>
                    @forelse($tahunAjaran as $th)
                        <option value="{{ $th->id }}">{{ $th->name }}</option>
                    @empty
                        <option value="">Belum ada tahun ajaran</option>
                    @endforelse
                </select>
                <label class="{{ $lbl }}">Semester Tujuan</label>
                <select name="academic_semester_id" id="dupSemester" class="{{ $inpSm }} mb-2" required>
                    @foreach($semester as $smt)
                        <option value="{{ $smt->id }}" data-year="{{ $smt->academic_year_id }}">
                            {{ $smt->academicYear?->name ?? 'Tahun #'.$smt->academic_year_id }} — {{ ucfirst($smt->semester) }}
                        </option>
                    @endforeach
                </select>
                <label class="{{ $lbl }}">Judul Salinan</label>
                <input type="text" name="judul" class="{{ $inpSm }}" maxlength="150" value="{{ $kartu->judul }}">
            </div>
            <div class="{{ $modalFoot }} justify-between">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btnSubmitDuplikat" class="{{ $btnPrimary }}">
                    <i class="ri ri-file-copy-2-line"></i> Duplikat Sekarang
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal Preview Butir Soal (CI4 Parity) -->
<div id="modalPreviewSoal" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalPreviewSoal'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" aria-labelledby="previewTitle" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-3xl">
        <div class="{{ $modalHead }}">
            <h6 class="{{ $modalTitle }}" id="previewTitle">
                <i class="ri ri-eye-line"></i> Pratinjau Butir Soal
            </h6>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Close"><i class="ri ri-close-line"></i></button>
        </div>
        <div class="max-h-[75vh] overflow-y-auto p-4 text-xs" id="previewBody">
            <div class="py-4 text-center text-slate-400">Memuat...</div>
        </div>
        <div class="{{ $modalFoot }} justify-between">
            <span id="previewFooterBadge" class="text-xs font-semibold text-slate-500"></span>
            <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Generate Bank Soal (CI4 Parity: modalIndexGenBank) -->
<div id="modalIndexGenBank" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalIndexGenBank'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" aria-labelledby="modalIdxGenTitle" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-lg">
        <div class="flex items-start justify-between gap-3 bg-primary-600 px-5 py-3 text-white">
            <h5 class="{{ $modalTitle }}" id="modalIdxGenTitle">
                <i class="ri ri-archive-line"></i> Buat Bank Soal Baru dari Kisi-kisi
            </h5>
            <button type="button" class="-mr-2 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-primary-100 transition hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" @click="$store.modals.hide()" aria-label="Close"><i class="ri ri-close-line"></i></button>
        </div>
        <form id="formIndexGenBank" onsubmit="submitIndexGenBank(event)">
            <input type="hidden" name="kartu_id" id="idx_kartu_id" value="{{ $kartu->id }}">
            @php
                // Huruf paket berikutnya. Prefill kode/nama tidak boleh menabrak paket yang sudah
                // ada: kode bank ditegakkan unik oleh server (409), dan tanpa huruf kedua paket
                // akan memakai kode yang sama persis sehingga yang baru selalu ditolak.
                $terpakai = array_column($paketBanks ?? [], 'letter');
                $hurufBaru = 'A';
                foreach (range('A', 'Z') as $h) {
                    if (! in_array($h, $terpakai, true)) {
                        $hurufBaru = $h;
                        break;
                    }
                }
            @endphp
            <div class="{{ $modalBody }} text-xs">
                <div class="mb-3 flex items-start gap-2 rounded-xl border border-sky-300 bg-sky-50 px-3 py-2 text-sky-800">
                    <i class="ri ri-information-fill mt-0.5 shrink-0 text-primary-600"></i>
                    <div>
                        Fitur ini akan membuat <strong>Paket Soal Baru (Bank Soal)</strong> dan secara otomatis mengkloning butir soal dari Kisi-kisi Kartu Soal <strong class="text-primary-700">{{ $kartu->judul }}</strong>.
                    </div>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Kode Bank Soal / Paket <span class="text-red-600">*</span></label>
                    <input type="text" name="bank_kode" id="idx_bank_kode" class="{{ $inpSm }}" value="PAKET-{{ $kartu->id }}-{{ date('Y') }}-{{ $hurufBaru }}" required>
                    <small class="mt-1 block text-[0.7rem] text-slate-400">Kode unik paket bank soal untuk jadwal ujian. Huruf di ujungnya menjadi label Paket pada menu Cetak.</small>
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Nama Paket Soal</label>
                    <input type="text" name="bank_nama" id="idx_bank_nama" class="{{ $inpSm }}" value="Paket Soal {{ $hurufBaru }} - {{ $kartu->judul }}">
                </div>

                <div class="mb-3">
                    <label class="{{ $lbl }}">Jenis Sub-Tes</label>
                    <select name="subtes_code" id="idx_subtes_code" class="{{ $inpSm }}">
                        <option value="GENERAL">📘 General / Reguler (CBT biasa)</option>
                        <option value="BIN">🇮🇩 Bahasa Indonesia</option>
                        <option value="MTK">➕ Matematika</option>
                        <option value="BING">🇬🇧 Bahasa Inggris</option>
                        <option value="FIS">⚛️ Fisika</option>
                        <option value="KIM">🧪 Kimia</option>
                        <option value="BIO">🧬 Biologi</option>
                        <option value="LITERASI">📖 Literasi Membaca</option>
                        <option value="NUMERASI">📊 Literasi Numerasi & Data</option>
                    </select>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" class="{{ $btnPrimary }}" id="btnSubmitIdxGenBank">
                    <i class="ri ri-archive-line"></i> Buat Bank Soal
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Butir Soal -->
<div id="modalTambahButir" role="dialog" aria-modal="true" aria-labelledby="modalTambahButirTitle" x-show="$store.modals.open === '#modalTambahButir'" x-cloak x-transition.opacity @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()" tabindex="-1" class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-2xl">
        <div class="flex items-start justify-between gap-3 bg-primary-600 px-5 py-3 text-white">
            <h5 class="{{ $modalTitle }}" id="modalTambahButirTitle">
                <i class="ri ri-add-circle-line" aria-hidden="true"></i> Tambah Butir ke Kartu Soal
            </h5>
            <button type="button" class="-mr-2 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-primary-100 transition hover:bg-white/15 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70" @click="$store.modals.hide()" aria-label="Close"><i class="ri ri-close-line"></i></button>
        </div>
        <form id="formTambahButir">
            @csrf
            <div class="{{ $modalBody }}">
                <div class="mb-3">
                    <label class="mb-1 block text-sm font-bold text-slate-700">Sumber Butir</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" class="peer sr-only" name="sumber" id="srcBank" value="bank" checked autocomplete="off">
                            <span class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition peer-checked:border-primary-500 peer-checked:bg-primary-50 peer-checked:text-primary-700 peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500/40">
                                <i class="ri ri-archive-line"></i> Ambil dari Bank Soal
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" class="peer sr-only" name="sumber" id="srcBlueprint" value="blueprint" autocomplete="off">
                            <span class="flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-amber-700 peer-focus-visible:ring-2 peer-focus-visible:ring-amber-400/40">
                                <i class="ri ri-edit-box-line"></i> Tulis Butir Baru
                            </span>
                        </label>
                    </div>
                </div>

                <div id="grpBank">
                    <div class="mb-3">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Pilih Bank Soal</label>
                        <select name="bank_id" id="modal_bank_id" class="{{ $inpSm }}">
                            <option value="">-- Pilih Bank Soal --</option>
                            @foreach($banks ?? [] as $b)
                                <option value="{{ $b->id }}">{{ $b->code }} - {{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Pilih Butir Soal</label>
                        <select name="soal_id" id="modal_soal_id" class="{{ $inpSm }}" disabled>
                            <option value="">-- Pilih Bank Terlebih Dahulu --</option>
                        </select>
                    </div>
                </div>

                <div id="grpBlueprint" class="hidden">
                    <div class="mb-3 flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                        <i class="ri ri-information-fill mt-0.5 shrink-0"></i>
                        <span>Butir ditulis langsung pada kisi-kisi. Saat Bank Soal di-generate, butir ini otomatis dibuat sebagai soal baru.</span>
                    </div>

                    <div class="mb-3">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Jenis Soal</label>
                        <select name="question_type" id="bp_question_type" class="{{ $inpSm }}">
                            <option value="pg">Pilihan Ganda</option>
                            <option value="pgk">Pilihan Ganda Kompleks</option>
                            <option value="jodohkan">Menjodohkan</option>
                            <option value="isian">Isian Singkat</option>
                            <option value="esai">Uraian / Essay</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Isi Butir Soal</label>
                        <textarea name="butir_soal" id="bp_butir_soal" rows="4" class="{{ $inpSm }}" placeholder="Tulis stem / pokok soal di sini..."></textarea>
                    </div>

                    <div class="mb-3" id="grpOpsi">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Pilihan Jawaban</label>
                        @foreach(['A', 'B', 'C', 'D', 'E'] as $huruf)
                            <div class="mb-1 flex items-stretch">
                                <span class="flex w-[34px] items-center justify-center rounded-l-lg border border-r-0 border-slate-300 bg-slate-50 text-xs font-bold text-slate-600">{{ $huruf }}</span>
                                <input type="text" name="opsi_json[{{ $huruf }}]" class="bp-opsi {{ $inpSm }} rounded-l-none" placeholder="Pilihan {{ $huruf }}">
                            </div>
                        @endforeach
                    </div>

                    <div class="mb-3">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Kunci Jawaban</label>
                        <input type="text" name="jawaban_benar_json" id="bp_kunci" class="{{ $inpSm }}" placeholder="Contoh: B">
                        <div class="mt-1 text-xs text-slate-500">Pilihan ganda kompleks: pisahkan dengan koma (A,C). Uraian: tulis rubrik/kunci.</div>
                    </div>

                    <div class="mb-3">
                        <label class="mb-1 block text-sm font-bold text-slate-700">Pembahasan</label>
                        <textarea name="pembahasan" rows="2" class="{{ $inpSm }}" placeholder="Opsional"></textarea>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="mb-1 block text-sm font-bold text-slate-700">Tujuan Pembelajaran</label>
                    @if($kartu->subject_id)
                        <select name="tujuan_pembelajaran_id" id="modal_tujuan_id" class="{{ $inpSm }}">
                            <option value="">-- Ikuti tujuan soal bank / kosong --</option>
                            @foreach($daftarTujuan ?? [] as $tp)
                                <option value="{{ $tp->id }}">{{ $tp->kode }} — {{ Str::limit((string) $tp->deskripsi, 70) }}</option>
                            @endforeach
                        </select>
                        <div class="mt-1 text-xs text-slate-500" id="tpPetunjuk">
                            Hanya TP aktif pada mapel &amp; periode kartu ini yang ditawarkan.
                            Bila dibiarkan kosong, butir yang menaut soal akan mengikuti tujuan pada soal bank asalnya.
                        </div>
                    @else
                        <div class="flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                            <i class="ri ri-error-warning-line mt-0.5 shrink-0"></i>
                            <span>
                                Kartu soal ini belum memiliki mapel, jadi Tujuan Pembelajaran tidak dapat divalidasi.
                                <a href="{{ route('cbt.kartu_soal.edit', $kartu->id) }}" class="font-semibold underline">Tetapkan mapel pada kartu</a> dahulu.
                            </span>
                        </div>
                    @endif
                </div>

                <div class="mb-3">
                    <label class="mb-1 block text-sm font-bold text-slate-700">Nomor Urut di Kartu Soal</label>
                    <input type="number" name="nomor" class="{{ $inpSm }}" value="{{ $itemCount + 1 }}" min="1">
                    <div class="mt-1 text-xs text-slate-500">Biarkan default untuk menambahkan di urutan terakhir.</div>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btnSubmitButir" class="{{ $btnPrimary }}">
                    <i class="ri ri-save-line"></i> Tambahkan Butir
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
    @php
        $itemsRaw = $kartu->items->map(function ($it) {
            $q = $it->asQuestion();

            return [
                'id' => $it->id,
                'nomor' => $it->nomor,
                'is_blueprint' => ! $it->soal_id,
                'bank_code' => $it->bank->code ?? 'BLUEPRINT',
                'bank_name' => $it->bank->name ?? 'Ditulis langsung pada kisi-kisi',
                'soal_number' => $q?->number,
                'question_type' => $it->resolved_question_type,
                'content' => $q?->content ?? '',
                'options' => $q?->options ?? [],
                'answer_key' => $q?->answer_key ?? '',
                'audio_file' => $q?->audio_file ? asset($q->audio_file) : null,
                'weight' => $q?->weight ?? 1.0,
                'bloom_level' => $it->level_kognitif ?: ($q?->bloom_level ?? 'C3'),
                'competency_target' => $it->indikator_soal ?: ($q?->competency_target ?? ''),
                'pembahasan' => $it->pembahasan ?? '',
            ];
        })->values();
    @endphp
    const itemsRawData = @json($itemsRaw);

    // Pratinjau Butir Soal Modal
    function previewSoal(idx) {
        const item = itemsRawData[idx];
        if (!item) return;

        const asal = item.is_blueprint ? 'Blueprint' : `${item.bank_code} (#${item.soal_number ?? '-'})`;
        document.getElementById('previewTitle').innerHTML = `<i class="ri ri-eye-line mr-1"></i> Butir No. ${item.nomor} — ${asal}`;
        document.getElementById('previewFooterBadge').innerHTML = `Tipe: <span class="inline-flex items-center rounded-full border border-slate-300 bg-slate-100 px-1.5 text-[0.65rem] font-bold uppercase text-slate-600">${item.question_type}</span> | Bobot: <strong>${item.weight}</strong> | Bloom: <span class="inline-flex items-center rounded-full border border-sky-300 bg-sky-50 px-1.5 text-[0.65rem] font-bold text-sky-700">${item.bloom_level}</span>`;

        let html = '';
        if (item.competency_target) {
            html += `<div class="p-2.5 mb-3 bg-sky-50 border border-sky-200 rounded-lg text-sky-900"><i class="ri ri-bookmark-line text-primary-600 mr-1"></i><strong>TP / Indikator:</strong> ${item.competency_target}</div>`;
        }
        if (item.audio_file) {
            html += `<div class="mb-3 p-2 bg-slate-100 rounded border border-slate-200"><span class="text-xs font-bold block mb-1">Audio Stimulus:</span><audio controls src="${item.audio_file}" class="w-full h-8"></audio></div>`;
        }
        html += `<div class="prose prose-sm max-w-none mb-4 text-sm font-medium leading-relaxed">${item.content}</div>`;

        if (item.options && typeof item.options === 'object' && Object.keys(item.options).length > 0) {
            html += `<div class="font-bold text-slate-700 mb-2">Pilihan Jawaban:</div><ul class="space-y-1.5 ps-0 list-none">`;
            for (const [key, val] of Object.entries(item.options)) {
                let isCorrect = false;
                if (Array.isArray(item.answer_key)) {
                    isCorrect = item.answer_key.map(k => String(k).toUpperCase()).includes(String(key).toUpperCase());
                } else {
                    isCorrect = String(item.answer_key).toUpperCase() === String(key).toUpperCase();
                }
                html += `<li class="p-2 rounded-lg flex items-start gap-2.5 ${isCorrect ? 'bg-emerald-50 border border-emerald-300 font-bold text-emerald-800' : 'bg-slate-50 border border-slate-200 text-slate-700'}">
                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full ${isCorrect ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700'} font-bold text-xs shrink-0">${key.toUpperCase()}</span>
                    <div class="flex-1 text-xs">${val}</div>
                    ${isCorrect ? '<span class="ml-auto inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50 px-1.5 py-0.5 text-[0.65rem] font-bold text-emerald-700">Kunci Benar</span>' : ''}
                </li>`;
            }
            html += `</ul>`;
        } else if (item.answer_key && String(item.answer_key).length > 0) {
            const ansStr = typeof item.answer_key === 'object' ? item.answer_key.join(', ') : item.answer_key;
            html += `<div class="p-2.5 bg-emerald-50 border border-emerald-300 rounded-lg text-emerald-800"><strong>Kunci Jawaban:</strong> ${ansStr}</div>`;
        }

        if (item.pembahasan) {
            html += `<div class="mt-3 p-2.5 bg-slate-50 border border-slate-200 rounded-lg text-slate-700"><strong>Pembahasan:</strong><div class="mt-1">${item.pembahasan}</div></div>`;
        }

        document.getElementById('previewBody').innerHTML = html;
        Alpine.store('modals').open = '#modalPreviewSoal';
    }

    // Live Filter
    function filterRows() {
        const search = document.getElementById('filterSearch').value.toLowerCase();
        const jenis = document.getElementById('filterJenis').value.toLowerCase();
        const bank = document.getElementById('filterBank').value.toLowerCase();

        document.querySelectorAll('#tbodyItems tr.item-row').forEach(row => {
            const text = row.innerText.toLowerCase();
            const rowType = (row.getAttribute('data-type') || '').toLowerCase();
            const rowBank = (row.getAttribute('data-bank') || '').toLowerCase();

            const matchSearch = !search || text.includes(search);
            const matchJenis = !jenis || rowType.includes(jenis);
            const matchBank = !bank || rowBank.includes(bank);

            if (matchSearch && matchJenis && matchBank) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function resetFilter() {
        document.getElementById('filterSearch').value = '';
        document.getElementById('filterJenis').value = '';
        document.getElementById('filterBank').value = '';
        filterRows();
    }

    // Checkbox All & Bulk Actions
    function toggleCheckAll(el) {
        document.querySelectorAll('.check-item').forEach(cb => {
            if (cb.closest('tr').style.display !== 'none') {
                cb.checked = el.checked;
            }
        });
        updateCheckedCount();
    }

    function updateCheckedCount() {
        const checked = document.querySelectorAll('.check-item:checked');
        const count = checked.length;
        document.getElementById('countChecked').innerText = count;
        const btn = document.getElementById('btnBulkDelete');
        if (count > 0) {
            btn.classList.remove('hidden');
            btn.classList.add('inline-flex');
        } else {
            btn.classList.add('hidden');
            btn.classList.remove('inline-flex');
        }
    }

    function bulkDeleteItems() {
        const checked = Array.from(document.querySelectorAll('.check-item:checked')).map(cb => parseInt(cb.value));
        if (checked.length === 0) return;

        Swal.fire({
            title: `Hapus ${checked.length} Butir Soal?`,
            text: 'Butir soal terpilih akan dihapus dari kisi-kisi kartu soal.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus Terpilih',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;
            Swal.fire({ title: 'Menghapus...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            fetch(`{{ route('cbt.kartu_soal.items.bulk_delete', $kartu->id) }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ids: checked })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Terhapus', text: data.message, timer: 1500, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Gagal menghapus butir soal.', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        });
    }

    // Duplikasi kartu soal ke periode lain
    function openModalDuplikat() {
        filterSemesterDuplikat();
        Alpine.store('modals').open = '#modalDuplikat';
    }

    function filterSemesterDuplikat() {
        const tahun = document.getElementById('dupTahun')?.value;
        const semester = document.getElementById('dupSemester');
        if (!semester) return;

        Array.from(semester.options).forEach(opt => {
            opt.hidden = opt.dataset.year !== tahun;
        });

        const terpilih = semester.options[semester.selectedIndex];
        if (!terpilih || terpilih.hidden) {
            const pertama = Array.from(semester.options).find(opt => !opt.hidden);
            if (pertama) semester.value = pertama.value;
        }
    }

    function submitDuplikat(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitDuplikat');
        const asli = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyalin...';

        fetch(`{{ route('cbt.kartu_soal.duplicate', $kartu->id) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: new FormData(document.getElementById('formDuplikat'))
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1500, showConfirmButton: false })
                    .then(() => { window.location.href = data.redirect; });
            } else {
                btn.disabled = false;
                btn.innerHTML = asli;
                Swal.fire('Gagal', data.message || 'Gagal menduplikasi kartu soal.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = asli;
            Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error');
        });
    }

    // Kloning satu butir (blueprint) & penomoran ulang otomatis
    function cloneItem(itemId) {
        Swal.fire({
            title: 'Duplikasi Butir Ini?',
            text: 'Butir baru disalin sebagai blueprint tanpa tautan bank/soal.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Duplikasi',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;

            const url = "{{ route('cbt.kartu_soal.items.clone', ['id' => $kartu->id, 'itemId' => 'ITEM_ID']) }}"
                .replace('ITEM_ID', itemId);

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ as_template: 1 })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Tersalin', text: data.message, timer: 1200, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Gagal menduplikasi butir.', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        });
    }

    function autoReorderItems() {
        Swal.fire({
            title: 'Urutkan & Nomori Ulang?',
            text: 'Butir dikelompokkan per jenis soal lalu dinomori ulang 1..N.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Urutkan',
            cancelButtonText: 'Batal'
        }).then(result => {
            if (!result.isConfirmed) return;

            fetch(`{{ route('cbt.kartu_soal.items.auto_reorder', $kartu->id) }}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1200, showConfirmButton: false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message || 'Gagal mengurutkan butir.', 'error');
                }
            })
            .catch(() => Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error'));
        });
    }

    // Modal Generate Bank Soal
    function openModalGenBank(id, judul) {
        document.getElementById('idx_kartu_id').value = id;
        Alpine.store('modals').open = '#modalIndexGenBank';
    }

    function submitIndexGenBank(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitIdxGenBank');
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyusun Bank Soal...';

        const formData = new FormData(document.getElementById('formIndexGenBank'));

        fetch(`{{ route('cbt.kartu_soal.generate_bank', $kartu->id) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri ri-archive-line mr-1"></i> Buat Bank Soal';

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Bank Soal Terbuat!',
                    text: data.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        location.reload();
                    }
                });
            } else {
                Swal.fire('Gagal', data.message || 'Gagal menghasilkan bank soal.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri ri-archive-line mr-1"></i> Buat Bank Soal';
            Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
        });
    }

    // HTML5 Drag and Drop Row Reordering (CI4 Parity)
    document.addEventListener('DOMContentLoaded', function () {
        let draggedRow = null;
        const tbody = document.querySelector('.draggable-tbody');

        if (tbody) {
            tbody.addEventListener('dragstart', function (e) {
                const tr = e.target.closest('tr.draggable-row');
                if (!tr) return;
                draggedRow = tr;
                e.dataTransfer.effectAllowed = 'move';
                tr.classList.add('opacity-40', 'bg-blue-50');
            });

            tbody.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                const targetRow = e.target.closest('tr.draggable-row');
                if (targetRow && targetRow !== draggedRow && targetRow.parentNode === tbody) {
                    const rect = targetRow.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    tbody.insertBefore(draggedRow, next && targetRow.nextSibling || targetRow);
                }
            });

            tbody.addEventListener('dragend', function () {
                if (draggedRow) {
                    draggedRow.classList.remove('opacity-40', 'bg-blue-50');
                    draggedRow = null;
                }
            });

            tbody.addEventListener('drop', function (e) {
                e.preventDefault();
                const rows = Array.from(tbody.querySelectorAll('tr.draggable-row'));
                const itemsPayload = [];

                rows.forEach((row, idx) => {
                    const newNo = idx + 1;
                    const id = row.getAttribute('data-id');
                    itemsPayload.push({ id: parseInt(id), nomor: newNo });
                    const badge = row.querySelector('td:nth-child(2) span');
                    if (badge) {
                        badge.innerHTML = `<i class="ri ri-more-2-fill text-slate-400"></i>${newNo}`;
                    }
                });

                fetch(`{{ route('cbt.kartu_soal.items.reorder', $kartu->id) }}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ items: itemsPayload })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({ icon: "success", title: "Berhasil", text: 'Urutan butir soal berhasil diperbarui', timer: 1500, showConfirmButton: false });
                    }
                })
                .catch(() => Swal.fire("Gagal", 'Gagal memperbarui urutan', "error"));
            });
        }
    });

document.addEventListener('DOMContentLoaded', function () {
    // Menu Cetak (<details>): tutup saat klik di luar atau tekan Escape.
    document.querySelectorAll('details.ks-print-menu').forEach(function (menu) {
        document.addEventListener('click', function (e) {
            if (menu.open && !menu.contains(e.target)) menu.open = false;
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.open) {
                menu.open = false;
                menu.querySelector('summary')?.focus();
            }
        });
    });

    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    function apiJson(url, method, data) {
        const body = data instanceof FormData ? data : new URLSearchParams(data || {});
        if (!(body instanceof FormData) && !body.has('_token')) body.set('_token', CSRF);
        return fetch(url, {
            method: method,
            body: method === 'GET' ? undefined : body,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF,
            },
            credentials: 'same-origin',
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, status: res.status, json: json };
            });
        });
    }

    const byId = function (id) { return document.getElementById(id); };
    const setOptions = function (select, html, disabled) {
        select.innerHTML = html;
        select.disabled = !!disabled;
    };

    // Load soals when bank is selected
    byId('modal_bank_id').addEventListener('change', function () {
        const bankId = this.value;
        const soalSelect = byId('modal_soal_id');
        soalSelect.innerHTML = '';
        soalSelect.disabled = true;

        if (!bankId) {
            setOptions(soalSelect, '<option value="">-- Pilih Bank Terlebih Dahulu --</option>');
            return;
        }

        setOptions(soalSelect, '<option value="">Memuat soal...</option>');

        apiJson('{{ url('cbt/question-banks') }}/' + encodeURIComponent(bankId), 'GET').then(function (res) {
            soalSelect.innerHTML = '';
            soalSelect.disabled = false;
            const data = res.json.data || {};
            const questions = data.questions || [];
            if (questions.length === 0) {
                setOptions(soalSelect, '<option value="">Tidak ada butir soal di bank ini</option>', true);
                return;
            }

            soalSelect.appendChild(new Option('-- Pilih Butir Soal --', ''));
            questions.forEach(function (q) {
                const stripText = (q.content || '').replace(/<[^>]*>/g, '').substring(0, 60);
                const opt = new Option('No. ' + q.number + ' (' + (q.question_type || 'PG').toUpperCase() + ') - ' + stripText + '...', q.id);
                if (q.tujuan_pembelajaran_id) {
                    opt.dataset.tp = q.tujuan_pembelajaran_id;
                }
                soalSelect.appendChild(opt);
            });
        }).catch(function () {
            setOptions(soalSelect, '<option value="">Gagal memuat butir soal</option>');
        });
    });

    // Butir bank membawa tujuan asalnya; tujuan kartu hanya boleh diisi nilai yang sah
    // pada mapel & periode kartu, jadi opsi di luar daftar tidak pernah dipilihkan.
    byId('modal_soal_id').addEventListener('change', function () {
        const tujuanSelect = byId('modal_tujuan_id');
        const petunjuk = byId('tpPetunjuk');

        if (!tujuanSelect) return;

        const tp = this.selectedOptions[0] ? this.selectedOptions[0].dataset.tp : null;

        if (!tp) {
            tujuanSelect.value = '';
            return;
        }

        const ada = Array.from(tujuanSelect.options).some(function (o) { return o.value === String(tp); });
        if (ada) {
            tujuanSelect.value = String(tp);
            petunjuk.textContent = 'Mengikuti Tujuan Pembelajaran pada soal bank yang ditaut.';
        } else {
            tujuanSelect.value = '';
            petunjuk.textContent = 'Tujuan soal bank ini tidak ada di daftar TP mapel/periode kartu. Pilih TP atau kosongkan agar mengikuti tujuan soal.';
        }
    });

    // Toggle sumber butir: ambil dari bank soal atau tulis blueprint sendiri
    function setSumberMode(mode) {
        const isBank = mode !== 'blueprint';
        byId('grpBank').classList.toggle('hidden', !isBank);
        byId('grpBlueprint').classList.toggle('hidden', isBank);
        byId('grpBank').querySelectorAll('select, input, textarea').forEach(function (el) { el.disabled = !isBank; });
        byId('grpBlueprint').querySelectorAll('select, input, textarea').forEach(function (el) { el.disabled = isBank; });
        if (isBank) {
            byId('modal_soal_id').disabled = !byId('modal_bank_id').value;
        } else {
            applyJenisBlueprint();
        }
    }

    function applyJenisBlueprint() {
        const tipe = byId('bp_question_type').value;
        const pakaiOpsi = tipe === 'pg' || tipe === 'pgk';
        byId('grpOpsi').classList.toggle('hidden', !pakaiOpsi);
        byId('grpOpsi').querySelectorAll('input').forEach(function (el) { el.disabled = !pakaiOpsi; });
    }

    document.querySelectorAll('input[name="sumber"]').forEach(function (radio) {
        radio.addEventListener('change', function () { setSumberMode(this.value); });
    });

    byId('bp_question_type').addEventListener('change', applyJenisBlueprint);

    // Form submit tambah butir
    byId('formTambahButir').addEventListener('submit', function (e) {
        e.preventDefault();

        const srcBp = document.getElementById('srcBlueprint');
        if (srcBp && srcBp.checked && (byId('bp_butir_soal').value || '').trim() === '') {
            Swal.fire({ icon: 'warning', title: 'Butir Kosong', text: 'Isi butir soal harus ditulis pada mode blueprint.' });
            return;
        }

        const btn = byId('btnSubmitButir');
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyimpan...';

        apiJson('{{ route('cbt.kartu_soal.items.store', $kartu->id) }}', 'POST', new FormData(this)).then(function (res) {
            const body = res.json;
            if (res.ok && body.success) {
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
                Swal.fire({ icon: 'error', title: 'Gagal', text: body.message });
                btn.disabled = false;
                btn.innerHTML = '<i class="ri ri-save-line mr-1"></i> Tambahkan Butir';
            }
        }).catch(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="ri ri-save-line mr-1"></i> Tambahkan Butir';
            Swal.fire({ icon: 'error', title: 'Validasi Gagal', text: 'Terjadi kesalahan sistem.' });
        });
    });
});

function hapusItem(itemId) {
    Swal.fire({
        title: 'Hapus Butir Soal?',
        text: 'Butir soal ini akan dihapus dari kisi-kisi kartu soal.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (!result.isConfirmed) return;
        fetch('{{ url('cbt/kartu-soal/' . $kartu->id . '/items') }}/' + encodeURIComponent(itemId), {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: res.ok, json: json };
                });
            })
            .then(function (res) {
                if (res.ok && res.json.success) {
                    Swal.fire({ icon: 'success', text: res.json.message, timer: 1500, showConfirmButton: false })
                        .then(function () { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', text: res.json.message });
                }
            })
            .catch(function () {
                Swal.fire({ icon: 'error', text: 'Terjadi kesalahan sistem.' });
            });
    });
}

function postKartu(url, okTitle, okIcon) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        credentials: 'same-origin',
    })
        .then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, json: json };
            });
        })
        .then(function (res) {
            const body = res.json;
            if (res.ok && body.success) {
                Swal.fire(okTitle, body.message, okIcon).then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', body.message, 'error');
            }
        })
        .catch(function () {
            Swal.fire('Gagal', 'Terjadi kesalahan sistem.', 'error');
        });
}

function submitReview() {
    Swal.fire({
        title: 'Ajukan Review?',
        text: 'Kartu soal akan diajukan ke Admin/Panitia untuk divalidasi dan disetujui.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Ajukan Review',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (!result.isConfirmed) return;
        postKartu('{{ route('cbt.kartu_soal.submit', $kartu->id) }}', 'Diajukan', 'success');
    });
}

function approveKartu() {
    Swal.fire({
        title: 'Setujui Kartu Soal?',
        text: 'Kartu soal ini akan disetujui untuk digunakan dalam ujian resmi.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        confirmButtonText: 'Ya, Setujui',
        cancelButtonText: 'Batal'
    }).then(function (result) {
        if (!result.isConfirmed) return;
        postKartu('{{ route('cbt.kartu_soal.approve', $kartu->id) }}', 'Disetujui', 'success');
    });
}

function revisiKartu() {
    Swal.fire({
        title: 'Minta Revisi Kisi-kisi',
        input: 'textarea',
        inputLabel: 'Catatan Revisi untuk Guru',
        inputPlaceholder: 'Tuliskan butir yang perlu diperbaiki...',
        inputAttributes: { required: 'required' },
        showCancelButton: true,
        confirmButtonColor: '#ea580c',
        confirmButtonText: 'Kirim Revisi',
        cancelButtonText: 'Batal',
        preConfirm: function (val) {
            if (!val) { Swal.showValidationMessage('Catatan revisi wajib diisi!'); }
            return val;
        }
    }).then(function (result) {
        if (!result.isConfirmed) return;
        fetch('{{ route('cbt.kartu_soal.return_revision', $kartu->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: new URLSearchParams({ catatan: result.value }),
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: res.ok, json: json };
                });
            })
            .then(function (res) {
                const body = res.json;
                if (res.ok && body.success) {
                    Swal.fire('Dikembalikan', body.message, 'warning').then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', body.message, 'error');
                }
            })
            .catch(function () {
                Swal.fire('Gagal', 'Terjadi kesalahan sistem.', 'error');
            });
    });
}
</script>
@endpush
