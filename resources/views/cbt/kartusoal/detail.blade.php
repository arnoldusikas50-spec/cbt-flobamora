@extends('layouts.cbt_admin')

@php
    $itemCount = $kartu->items ? $kartu->items->count() : 0;
    $wf = strtolower($kartu->status ?? 'draft');
    // Enum kolom `status` memakai 'revision', bukan 'revisi' — nilai lama membuat
    // kartu hasil revisi tidak pernah tampil sebagai editable meski server mengizinkan.
    $isEditable = in_array($wf, ['draft', 'revision'], true);
    $bisaKelola = auth()->user()?->hasRole(['admin', 'panitia'])
        || (int) $kartu->created_by === (int) auth()->id();
    $wfProps = [
        'approved' => ['Disetujui', 'success', 'check-circle-fill'],
        'submitted' => ['Menunggu Validasi', 'info', 'hourglass-split'],
        'revision' => ['Perlu Revisi', 'warning', 'exclamation-circle-fill'],
        'draft' => ['Draft', 'secondary', 'pencil-fill']
    ][$wf] ?? ['Draft', 'secondary', 'pencil-fill'];
@endphp

@section('title', 'Kelola Butir Kartu Soal')
@section('page-title', 'Kelola Butir & Kisi-kisi')
@section('page-icon', 'bi-list-check')

@section('page-meta')
    <span class="badge bg-primary bg-opacity-10 text-primary border px-2.5 py-1 rounded-full">
        <i class="bi bi-journal-text me-1"></i>{{ $kartu->judul }}
    </span>
    <span class="badge bg-{{ $wfProps[1] }} bg-opacity-10 text-{{ $wfProps[1] }} border px-2.5 py-1 rounded-full">
        <i class="bi bi-{{ $wfProps[2] }} me-1"></i>Status: {{ $wfProps[0] }}
    </span>
    <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2.5 py-1 rounded-full">
        <i class="bi bi-person me-1"></i>Penyusun: {{ $kartu->creator->name ?? 'Admin' }}
    </span>
    <span class="badge bg-light text-dark border px-2.5 py-1 rounded-full">
        <i class="bi bi-book me-1"></i>{{ $kartu->subject?->name ?? 'Lintas mapel' }}
    </span>
    <span class="badge bg-{{ $kartu->level ? 'light text-dark' : 'warning bg-opacity-10 text-warning' }} border px-2.5 py-1 rounded-full">
        <i class="bi bi-mortarboard me-1"></i>{{ $kartu->level ? 'Kelas '.$kartu->level : 'Tingkat belum diatur' }}
    </span>
    <span class="badge bg-light text-dark border px-2.5 py-1 rounded-full">
        <i class="bi bi-calendar3 me-1"></i>{{ trim(($kartu->academicYear?->year ?? '-').' '.($kartu->academicSemester?->semester ?? '')) }}
    </span>
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item">
        <a href="{{ route('cbt.kartu_soal.index') }}" class="no-underline">Kartu Soal</a>
    </li>
    <li class="breadcrumb-item active">Kelola Butir</li>
@endsection

@section('styles')
<style>
    .ks-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>
@endsection

@section('content')
        <!-- Info Kartu & Toolbar Aksi -->
        <div class="card border-0 shadow-sm rounded-xl mb-3">
            <div class="card-body p-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-dark text-base">{{ $kartu->judul }}</div>
                        <div class="text-muted text-[0.875em] ks-clamp-2 mt-0.5">
                            {{ $kartu->deskripsi ?? 'Belum ada catatan deskripsi tambahan untuk kisi-kisi kartu soal ini.' }}
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2 items-center ms-auto">
                        <a href="{{ route('cbt.kartu_soal.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        {{-- <details> biasa, bukan dropdown Alpine: layout ini memuat Alpine dari CDN,
                             jadi kontrol cetak tidak boleh ikut mati saat aset CDN tidak terjangkau. --}}
                        <details class="d-inline-block position-relative">
                            <summary class="btn btn-outline-info btn-sm" style="display:inline-flex; align-items:center;"
                                     title="Cetak kisi-kisi atau salah satu paket soal">
                                <i class="bi bi-printer me-1"></i> Cetak <i class="bi bi-chevron-down ms-1"></i>
                            </summary>
                            <div class="border rounded bg-white shadow" style="position:absolute; right:0; top:calc(100% + 4px); z-index:1030; min-width:280px; padding:4px 0;">
                                <a href="{{ route('cbt.kartu_soal.print_pdf', $kartu->id) }}" target="_blank"
                                   onclick="this.closest('details').open = false"
                                   class="d-block px-3 py-2 text-dark text-decoration-none">
                                    <strong>Kisi-kisi &amp; Kartu Soal</strong>
                                    <span class="d-block text-muted" style="font-size:0.8em;">seluruh butir pada kartu ini</span>
                                </a>
                                @if ($paketBanks === [])
                                    <div class="px-3 py-2 text-muted border-top" style="font-size:0.85em;">
                                        Belum ada paket soal. Tekan <em>Buat Bank Soal</em> untuk menyusun Paket A.
                                    </div>
                                @else
                                    <div class="border-top" style="margin:4px 0;"></div>
                                    @foreach ($paketBanks as $pb)
                                        <a href="{{ route('cbt.kartu_soal.print_pdf_paket', ['id' => $kartu->id, 'bank' => $pb['id']]) }}"
                                           target="_blank" onclick="this.closest('details').open = false"
                                           class="d-block px-3 py-2 text-dark text-decoration-none">
                                            <strong>Paket {{ $pb['letter'] }}</strong> — {{ $pb['label'] }}
                                            <span class="d-block text-muted" style="font-size:0.8em;">
                                                {{ $pb['code'] }} · {{ $pb['question_count'] }} butir
                                            </span>
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                        </details>
                        <a href="{{ route('cbt.kartu_soal.edit', $kartu->id) }}" class="btn btn-outline-warning btn-sm">
                            <i class="bi bi-pencil me-1"></i> Edit Master
                        </a>
                        <button type="button" class="btn btn-outline-success btn-sm font-semibold" onclick="openModalGenBank({{ $kartu->id }}, '{{ addslashes($kartu->judul) }}')" title="Buat Paket Bank Soal Baru dari Kisi-kisi Ini">
                            <i class="bi bi-box-seam me-1"></i> Buat Bank Soal
                        </button>
                        @if($bisaKelola)
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="openModalDuplikat()" title="Salin kartu soal ini ke periode lain">
                                <i class="bi bi-files me-1"></i> Duplikat
                            </button>
                        @endif

                        @if($isEditable)
                            <button type="button" class="btn btn-primary btn-sm font-bold shadow-sm" @click="$store.modals.open = '#modalTambahButir'">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Butir Soal
                            </button>
                            <button type="button" class="btn btn-success btn-sm font-bold" onclick="submitReview()">
                                <i class="bi bi-send me-1"></i> Ajukan Review (Submit)
                            </button>
                        @endif

                        @if(auth()->user()?->hasRole(['admin', 'panitia']) && $wf === 'submitted')
                            <button type="button" class="btn btn-success btn-sm font-bold" onclick="approveKartu()">
                                <i class="bi bi-check-lg me-1"></i> Setujui (Approve)
                            </button>
                            <button type="button" class="btn btn-warning btn-sm font-bold" onclick="revisiKartu()">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Minta Revisi
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Ringkasan mutu kisi-kisi: proporsionalitas materi + cakupan TP (CI4 apiValidasiMateri) -->
        @if(! empty($validasi))
            <div class="card border-0 shadow-sm rounded-xl mb-3">
                <div class="card-body p-3">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="badge bg-{{ $validasi['pct_tp_cover'] >= 70 ? 'success' : 'warning' }} bg-opacity-10 text-{{ $validasi['pct_tp_cover'] >= 70 ? 'success' : 'warning' }} border px-2.5 py-1 rounded-full">
                            <i class="bi bi-bullseye me-1"></i> Cakupan TP {{ $validasi['pct_tp_cover'] }}% ({{ $validasi['tp_tercover'] }} dari {{ $validasi['tp_total'] }} TP aktif)
                        </span>
                        <span class="badge bg-primary bg-opacity-10 text-primary border px-2.5 py-1 rounded-full">
                            <i class="bi bi-list-ol me-1"></i> {{ $validasi['total_soal'] }} butir
                        </span>
                        @foreach($validasi['per_jenis'] as $jenis)
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2.5 py-1 rounded-full">
                                {{ strtoupper($jenis['jenis_soal']) }}: {{ $jenis['jumlah'] }}
                            </span>
                        @endforeach
                        @foreach($validasi['per_materi'] as $materi)
                            <span class="badge bg-light text-slate-600 border px-2.5 py-1 rounded-full" title="{{ $materi['materi'] }}">
                                <i class="bi bi-card-checklist me-1"></i>{{ Str::limit($materi['materi'], 24) }}: {{ $materi['persen'] }}%
                            </span>
                        @endforeach
                    </div>
                    @foreach($validasi['warnings'] as $peringatan)
                        <div class="alert alert-{{ $peringatan['level'] === 'info' ? 'info' : 'warning' }} py-2 px-3 text-xs mt-2 mb-0">
                            <i class="bi bi-{{ $peringatan['level'] === 'info' ? 'info-circle' : 'exclamation-triangle' }} me-1"></i>{{ $peringatan['pesan'] }}
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Tabel Daftar Butir Soal -->
        <div class="card border-0 shadow-sm rounded-xl overflow-hidden mb-4">
            <div class="card-header bg-white border-b py-3 px-4 flex flex-wrap justify-between items-center gap-2">
                <div class="flex items-center gap-2">
                    <h6 class="card-title font-bold text-dark mb-0 flex items-center gap-2 text-sm">
                        <i class="bi bi-collection text-primary"></i>
                        <span>Daftar Butir Soal Terkait (<span id="totalItemsCount">{{ $itemCount }}</span> Butir)</span>
                    </h6>
                    <button id="btnBulkDelete" type="button" class="btn btn-sm btn-danger rounded-pill px-3 py-0.5 text-xs font-bold shadow-sm d-none" onclick="bulkDeleteItems()">
                        <i class="bi bi-trash-fill me-1"></i> Hapus Terpilih (<span id="countChecked">0</span>)
                    </button>
                    @if($isEditable)
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0.5 text-xs font-bold" onclick="autoReorderItems()" title="Kelompokkan per jenis soal lalu nomori ulang 1..N">
                            <i class="bi bi-sort-numeric-down me-1"></i> Urut Otomatis
                        </button>
                    @endif
                </div>
                <div class="text-xs text-slate-400">
                    <i class="bi bi-arrows-move me-1"></i> Tarik baris untuk mengubah urutan nomor
                </div>
            </div>

            <!-- Filter Bar (CI4 Parity) -->
            <div class="bg-slate-50 border-b p-2.5 flex flex-wrap gap-2 items-center text-xs">
                <div class="input-group input-group-sm flex-1 min-w-[200px]">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-slate-400"></i></span>
                    <input type="text" id="filterSearch" class="form-control form-control-sm text-xs" placeholder="Cari konten soal, indikator, materi..." onkeyup="filterRows()">
                </div>
                <select id="filterJenis" class="form-select form-select-sm text-xs w-auto" onchange="filterRows()">
                    <option value="">Semua Bentuk Soal</option>
                    <option value="pg">Pilihan Ganda (PG)</option>
                    <option value="pgk">PG Kompleks (PGK)</option>
                    <option value="jodohkan">Menjodohkan</option>
                    <option value="isian">Isian Singkat</option>
                    <option value="esai">Esai / Uraian</option>
                </select>
                <select id="filterBank" class="form-select form-select-sm text-xs w-auto" onchange="filterRows()">
                    <option value="">Semua Bank Asal</option>
                    @foreach($banks ?? [] as $b)
                        <option value="{{ $b->code }}">{{ $b->code }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-sm btn-outline-secondary text-xs" onclick="resetFilter()" title="Reset Filter">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-xs" id="itemsTable">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b">
                            <tr>
                                <th style="width: 40px" class="text-center p-2">
                                    <input type="checkbox" id="checkAll" class="form-check-input" onclick="toggleCheckAll(this)">
                                </th>
                                <th style="width: 50px" class="text-center">No.</th>
                                <th style="width: 200px">Bank Asal</th>
                                <th style="width: 80px" class="text-center">No. Bank</th>
                                <th style="width: 90px" class="text-center">Bentuk</th>
                                <th>Cuplikan Butir Soal</th>
                                <th style="width: 80px" class="text-center">Bobot / Lvl</th>
                                <th style="width: 100px" class="text-center pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 draggable-tbody" id="tbodyItems">
                            @forelse($kartu->items as $idx => $item)
                            @php
                                $itemSoal = $item->asQuestion();
                                $qType = strtolower($item->resolved_question_type);
                                $bloom = strtoupper($item->level_kognitif ?: ($itemSoal?->bloom_level ?? 'C3'));
                                $isBlueprint = ! $item->soal_id;
                                $cuplikan = $itemSoal?->content ?: $item->indikator_soal ?: '';
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors draggable-row cursor-move item-row"
                                draggable="{{ $isEditable ? 'true' : 'false' }}"
                                data-id="{{ $item->id }}"
                                data-number="{{ $item->nomor ?? ($idx + 1) }}"
                                data-type="{{ $qType }}"
                                data-bank="{{ $item->bank->code ?? '' }}">
                                <td class="text-center p-2">
                                    <input type="checkbox" class="check-item form-check-input" value="{{ $item->id }}" onchange="updateCheckedCount()">
                                </td>
                                <td class="text-center font-bold text-slate-600 align-middle">
                                    <span class="inline-flex items-center justify-center px-1.5 py-0.5 rounded bg-slate-100 border text-slate-700 font-bold text-xs gap-1">
                                        <i class="bi bi-grip-vertical text-slate-400"></i>{{ $item->nomor ?? ($idx + 1) }}
                                    </span>
                                </td>
                                <td>
                                    @if($isBlueprint)
                                        <div class="font-bold text-amber-600 text-xs">BLUEPRINT</div>
                                        <div class="text-slate-400 text-[0.7rem] truncate max-w-[170px]">Tulis sendiri di kisi-kisi</div>
                                    @else
                                        <div class="font-bold text-primary-700 text-xs">{{ $item->bank->code ?? '-' }}</div>
                                        <div class="text-slate-400 text-[0.7rem] truncate max-w-[170px]">{{ $item->bank->name ?? '-' }}</div>
                                    @endif
                                </td>
                                <td class="text-center font-bold text-slate-700">
                                    {{ $itemSoal?->number ? '#'.$itemSoal->number : '-' }}
                                </td>
                                <td class="text-center">
                                    <span class="cbt-badge cbt-badge-secondary uppercase text-[0.68rem] font-bold">{{ $qType }}</span>
                                </td>
                                <td class="text-slate-700 leading-relaxed py-2.5">
                                    <div class="font-semibold text-slate-800 line-clamp-2">
                                        {{ Str::limit(strip_tags($cuplikan), 130) ?: '-' }}
                                    </div>
                                    @if($item->indikator_soal)
                                        <div class="text-[0.68rem] text-slate-400 mt-0.5">
                                            <i class="bi bi-bookmark-check text-primary"></i> Indikator: {{ Str::limit($item->indikator_soal, 70) }}
                                        </div>
                                    @endif
                                    @php
                                        $tpSoal = $item->soal?->tujuan_pembelajaran_id;
                                        $tpItem = $item->tujuanPembelajaran ?: ($tpSoal ? $item->soal?->tujuanPembelajaran : null);
                                        $tpBeda = $item->tujuan_pembelajaran_id && $tpSoal && (int) $item->tujuan_pembelajaran_id !== (int) $tpSoal;
                                    @endphp
                                    @if($tpItem)
                                        <div class="text-[0.68rem] mt-0.5 {{ $tpBeda ? 'text-red-600 font-semibold' : 'text-slate-500' }}">
                                            <i class="bi bi-signpost-split {{ $tpBeda ? 'text-red-500' : 'text-primary' }}"></i>
                                            TP: {{ $tpItem->kode }} {{ Str::limit((string) $tpItem->deskripsi, 60) }}
                                            @if($tpBeda)
                                                <span class="badge bg-danger bg-opacity-10 text-danger border ms-1">beda dari tujuan soal bank</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center font-semibold text-slate-700">
                                    <div>{{ $itemSoal?->weight ?? 1.0 }}</div>
                                    <span class="cbt-badge cbt-badge-info text-[0.65rem] mt-0.5">{{ $bloom }}</span>
                                </td>
                                <td class="text-center pe-3">
                                    <div class="btn-action-group justify-center">
                                        <button type="button" class="btn btn-action btn-action-status" onclick="previewSoal({{ $idx }})" title="Pratinjau Butir Soal">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        @if($isEditable)
                                        <button type="button" class="btn btn-action btn-action-info" onclick="cloneItem({{ $item->id }})" title="Duplikasi Butir (sebagai blueprint)">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                        <button type="button" class="btn btn-action btn-action-delete" onclick="hapusItem({{ $item->id }})" title="Hapus Butir">
                                            <i class="bi bi-trash-fill"></i>
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr id="rowEmpty">
                                <td colspan="8" class="text-center py-8 text-slate-400">
                                    <i class="bi bi-inbox text-4xl block mb-2 text-slate-300"></i>
                                    Belum ada butir soal yang ditambahkan pada kisi-kisi kartu soal ini.
                                    @if($isEditable)
                                    <br>
                                    <button type="button" class="btn btn-sm btn-primary mt-2 text-xs" @click="$store.modals.open = '#modalTambahButir'">
                                        <i class="bi bi-plus-lg me-1"></i> Tambah Butir Sekarang
                                    </button>
                                    @endif
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

@if($bisaKelola)
<!-- Modal Duplikasi Kartu Soal ke Periode Lain -->
<div class="modal" id="modalDuplikat" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalDuplikat'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalDuplikat' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1" aria-labelledby="modalDuplikatLabel">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-800 text-white py-3 px-4 flex justify-between items-center">
                <h6 class="modal-title font-bold text-sm text-white flex items-center gap-2 mb-0" id="modalDuplikatLabel">
                    <i class="bi bi-files"></i> Duplikat Kartu Soal
                </h6>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <form id="formDuplikat" onsubmit="submitDuplikat(event)">
                <div class="modal-body p-4">
                    <div class="alert alert-info bg-blue-50 border border-blue-200 text-blue-900 rounded-lg p-2.5 mb-3 flex items-start gap-2 text-xs">
                        <i class="bi bi-info-circle mt-0.5"></i>
                        <span>Seluruh butir kisi-kisi disalin sebagai blueprint. Tautan bank/soal dikosongkan agar salinan tidak memakai soal bank lama.</span>
                    </div>
                    <label class="form-label text-xs font-bold mb-1">Tahun Ajaran Tujuan</label>
                    <select name="academic_year_id" id="dupTahun" class="form-select form-select-sm mb-2" onchange="filterSemesterDuplikat()" required>
                        @forelse($tahunAjaran as $th)
                            <option value="{{ $th->id }}">{{ $th->name }}</option>
                        @empty
                            <option value="">Belum ada tahun ajaran</option>
                        @endforelse
                    </select>
                    <label class="form-label text-xs font-bold mb-1">Semester Tujuan</label>
                    <select name="academic_semester_id" id="dupSemester" class="form-select form-select-sm mb-2" required>
                        @foreach($semester as $smt)
                            <option value="{{ $smt->id }}" data-year="{{ $smt->academic_year_id }}">
                                {{ $smt->academicYear?->name ?? 'Tahun #'.$smt->academic_year_id }} — {{ ucfirst($smt->semester) }}
                            </option>
                        @endforeach
                    </select>
                    <label class="form-label text-xs font-bold mb-1">Judul Salinan</label>
                    <input type="text" name="judul" class="form-control form-control-sm" maxlength="150" value="{{ $kartu->judul }}">
                </div>
                <div class="modal-footer py-2 px-4 bg-slate-50 border-t flex justify-between items-center">
                    <button type="button" class="btn btn-sm btn-outline-secondary text-xs" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" id="btnSubmitDuplikat" class="btn btn-sm btn-primary text-xs font-bold">
                        <i class="bi bi-files me-1"></i> Duplikat Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal Preview Butir Soal (CI4 Parity) -->
<div class="modal" id="modalPreviewSoal" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalPreviewSoal'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalPreviewSoal' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1" aria-labelledby="previewTitle">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header bg-slate-800 text-white py-3 px-4 flex justify-between items-center">
                <h6 class="modal-title font-bold text-sm text-white flex items-center gap-2 mb-0" id="previewTitle">
                    <i class="bi bi-eye"></i> Pratinjau Butir Soal
                </h6>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-xs" id="previewBody">
                <div class="text-center py-4 text-slate-400">Memuat...</div>
            </div>
            <div class="modal-footer py-2 px-4 bg-slate-50 border-t flex justify-between items-center">
                <span id="previewFooterBadge" class="text-xs text-slate-500 font-semibold"></span>
                <button type="button" class="btn btn-sm btn-outline-secondary text-xs" @click="$store.modals.hide()">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Generate Bank Soal (CI4 Parity: modalIndexGenBank) -->
<div class="modal" id="modalIndexGenBank" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalIndexGenBank'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalIndexGenBank' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1" aria-labelledby="modalIdxGenTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-xl overflow-hidden">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title font-bold text-sm text-white flex items-center" id="modalIdxGenTitle">
                    <i class="bi bi-box-seam me-2"></i> Buat Bank Soal Baru dari Kisi-kisi
                </h5>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()" aria-label="Close"></button>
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
                <div class="modal-body p-4 text-xs">
                    <div class="alert alert-info bg-blue-50 border border-blue-200 text-blue-900 rounded-lg p-2.5 mb-3 flex items-start gap-2">
                        <i class="bi bi-info-circle-fill text-primary text-sm mt-0.5"></i>
                        <div>
                            Fitur ini akan membuat <strong>Paket Soal Baru (Bank Soal)</strong> dan secara otomatis mengkloning butir soal dari Kisi-kisi Kartu Soal <strong class="text-primary-700">{{ $kartu->judul }}</strong>.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-slate-700">Kode Bank Soal / Paket <span class="text-danger">*</span></label>
                        <input type="text" name="bank_kode" id="idx_bank_kode" class="form-control text-xs" value="PAKET-{{ $kartu->id }}-{{ date('Y') }}-{{ $hurufBaru }}" required>
                        <small class="text-slate-400">Kode unik paket bank soal untuk jadwal ujian. Huruf di ujungnya menjadi label Paket pada menu Cetak.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-slate-700">Nama Paket Soal</label>
                        <input type="text" name="bank_nama" id="idx_bank_nama" class="form-control text-xs" value="Paket Soal {{ $hurufBaru }} - {{ $kartu->judul }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-slate-700">Jenis Sub-Tes</label>
                        <select name="subtes_code" id="idx_subtes_code" class="form-select text-xs">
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
                <div class="modal-footer py-2 px-4 bg-slate-50 border-t flex justify-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary text-xs" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary inline-flex items-center gap-1 text-xs font-bold shadow-sm" id="btnSubmitIdxGenBank">
                        <i class="bi bi-box-seam me-1"></i> Buat Bank Soal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Butir Soal -->
<div class="modal" id="modalTambahButir" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalTambahButir'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalTambahButir' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-base font-bold">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Butir ke Kartu Soal
                </h5>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()"></button>
            </div>
            <form id="formTambahButir">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-bold text-sm d-block">Sumber Butir</label>
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <input type="radio" class="btn-check" name="sumber" id="srcBank" value="bank" checked autocomplete="off">
                            <label class="btn btn-outline-primary text-xs font-bold" for="srcBank">
                                <i class="bi bi-box-seam me-1"></i> Ambil dari Bank Soal
                            </label>
                            <input type="radio" class="btn-check" name="sumber" id="srcBlueprint" value="blueprint" autocomplete="off">
                            <label class="btn btn-outline-warning text-xs font-bold" for="srcBlueprint">
                                <i class="bi bi-pencil-square me-1"></i> Tulis Butir Baru
                            </label>
                        </div>
                    </div>

                    <div id="grpBank">
                        <div class="mb-3">
                            <label class="form-label font-bold text-sm">Pilih Bank Soal</label>
                            <select name="bank_id" id="modal_bank_id" class="form-select form-select-sm">
                                <option value="">-- Pilih Bank Soal --</option>
                                @foreach($banks ?? [] as $b)
                                    <option value="{{ $b->id }}">{{ $b->code }} - {{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-bold text-sm">Pilih Butir Soal</label>
                            <select name="soal_id" id="modal_soal_id" class="form-select form-select-sm" disabled>
                                <option value="">-- Pilih Bank Terlebih Dahulu --</option>
                            </select>
                        </div>
                    </div>

                    <div id="grpBlueprint" class="d-none">
                        <div class="alert alert-warning bg-amber-50 border border-amber-200 text-amber-900 rounded-lg p-2 text-xs mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i>
                            Butir ditulis langsung pada kisi-kisi. Saat Bank Soal di-generate, butir ini otomatis dibuat sebagai soal baru.
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-bold text-sm">Jenis Soal</label>
                            <select name="question_type" id="bp_question_type" class="form-select form-select-sm">
                                <option value="pg">Pilihan Ganda</option>
                                <option value="pgk">Pilihan Ganda Kompleks</option>
                                <option value="jodohkan">Menjodohkan</option>
                                <option value="isian">Isian Singkat</option>
                                <option value="esai">Uraian / Essay</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-bold text-sm">Isi Butir Soal</label>
                            <textarea name="butir_soal" id="bp_butir_soal" rows="4" class="form-control form-control-sm" placeholder="Tulis stem / pokok soal di sini..."></textarea>
                        </div>

                        <div class="mb-3" id="grpOpsi">
                            <label class="form-label font-bold text-sm">Pilihan Jawaban</label>
                            @foreach(['A', 'B', 'C', 'D', 'E'] as $huruf)
                                <div class="input-group input-group-sm mb-1">
                                    <span class="input-group-text fw-bold" style="width:34px">{{ $huruf }}</span>
                                    <input type="text" name="opsi_json[{{ $huruf }}]" class="form-control form-control-sm bp-opsi" placeholder="Pilihan {{ $huruf }}">
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-bold text-sm">Kunci Jawaban</label>
                            <input type="text" name="jawaban_benar_json" id="bp_kunci" class="form-control form-control-sm" placeholder="Contoh: B">
                            <div class="form-text text-xs">Pilihan ganda kompleks: pisahkan dengan koma (A,C). Uraian: tulis rubrik/kunci.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-bold text-sm">Pembahasan</label>
                            <textarea name="pembahasan" rows="2" class="form-control form-control-sm" placeholder="Opsional"></textarea>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">Tujuan Pembelajaran</label>
                        @if($kartu->subject_id)
                            <select name="tujuan_pembelajaran_id" id="modal_tujuan_id" class="form-select form-select-sm">
                                <option value="">-- Ikuti tujuan soal bank / kosong --</option>
                                @foreach($daftarTujuan ?? [] as $tp)
                                    <option value="{{ $tp->id }}">{{ $tp->kode }} — {{ Str::limit((string) $tp->deskripsi, 70) }}</option>
                                @endforeach
                            </select>
                            <div class="form-text text-xs" id="tpPetunjuk">
                                Hanya TP aktif pada mapel &amp; periode kartu ini yang ditawarkan.
                                Bila dibiarkan kosong, butir yang menaut soal akan mengikuti tujuan pada soal bank asalnya.
                            </div>
                        @else
                            <div class="alert alert-warning text-xs py-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i>
                                Kartu soal ini belum memiliki mapel, jadi Tujuan Pembelajaran tidak dapat divalidasi.
                                <a href="{{ route('cbt.kartu_soal.edit', $kartu->id) }}">Tetapkan mapel pada kartu</a> dahulu.
                            </div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">Nomor Urut di Kartu Soal</label>
                        <input type="number" name="nomor" class="form-control form-control-sm" value="{{ $itemCount + 1 }}" min="1">
                        <div class="form-text text-xs">Biarkan default untuk menambahkan di urutan terakhir.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" id="btnSubmitButir" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Tambahkan Butir
                    </button>
                </div>
            </form>
        </div>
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
        document.getElementById('previewTitle').innerHTML = `<i class="bi bi-eye me-1"></i> Butir No. ${item.nomor} — ${asal}`;
        document.getElementById('previewFooterBadge').innerHTML = `Tipe: <span class="badge bg-secondary uppercase">${item.question_type}</span> | Bobot: <strong>${item.weight}</strong> | Bloom: <span class="badge bg-info">${item.bloom_level}</span>`;

        let html = '';
        if (item.competency_target) {
            html += `<div class="p-2.5 mb-3 bg-blue-50 border border-blue-200 rounded-lg text-blue-900"><i class="bi bi-bookmark-check text-primary me-1"></i><strong>TP / Indikator:</strong> ${item.competency_target}</div>`;
        }
        if (item.audio_file) {
            html += `<div class="mb-3 p-2 bg-slate-100 rounded border"><span class="text-xs font-bold block mb-1">Audio Stimulus:</span><audio controls src="${item.audio_file}" class="w-full h-8"></audio></div>`;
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
                    ${isCorrect ? '<span class="cbt-badge cbt-badge-success text-[0.65rem] ms-auto">Kunci Benar</span>' : ''}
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
            btn.classList.remove('d-none');
        } else {
            btn.classList.add('d-none');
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
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyalin...';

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
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyusun Bank Soal...';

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
            btn.innerHTML = '<i class="bi bi-box-seam me-1"></i> Buat Bank Soal';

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
            btn.innerHTML = '<i class="bi bi-box-seam me-1"></i> Buat Bank Soal';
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
                        badge.innerHTML = `<i class="bi bi-grip-vertical text-slate-400"></i>${newNo}`;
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
                        toastr.success('Urutan butir soal berhasil diperbarui');
                    }
                })
                .catch(() => toastr.error('Gagal memperbarui urutan'));
            });
        }
    });

$(function () {
    // Load soals when bank is selected
    $('#modal_bank_id').on('change', function () {
        const bankId = $(this).val();
        const soalSelect = $('#modal_soal_id');
        soalSelect.empty().prop('disabled', true);

        if (!bankId) {
            soalSelect.html('<option value="">-- Pilih Bank Terlebih Dahulu --</option>');
            return;
        }

        soalSelect.html('<option value="">Memuat soal...</option>');

        $.ajax({
            url: '{{ url('cbt/question-banks') }}/' + bankId,
            type: 'GET',
            headers: { 'Accept': 'application/json' },
            success: function (res) {
                soalSelect.empty().prop('disabled', false);
                const questions = (res.data && res.data.questions) ? res.data.questions : [];
                if (questions.length === 0) {
                    soalSelect.html('<option value="">Tidak ada butir soal di bank ini</option>').prop('disabled', true);
                    return;
                }

                soalSelect.append('<option value="">-- Pilih Butir Soal --</option>');
                questions.forEach(function (q) {
                    const stripText = (q.content || '').replace(/<[^>]*>/g, '').substring(0, 60);
                    const opsi = $('<option>').val(q.id).text('No. ' + q.number + ' (' + (q.question_type || 'PG').toUpperCase() + ') - ' + stripText + '...');
                    if (q.tujuan_pembelajaran_id) {
                        opsi.data('tp', q.tujuan_pembelajaran_id);
                    }
                    soalSelect.append(opsi);
                });
            },
            error: function () {
                soalSelect.html('<option value="">Gagal memuat butir soal</option>');
            }
        });
    });

    // Butir bank membawa tujuan asalnya; tujuan kartu hanya boleh diisi nilai yang sah
    // pada mapel & periode kartu, jadi opsi di luar daftar tidak pernah dipilihkan.
    $('#modal_soal_id').on('change', function () {
        const tujuanSelect = $('#modal_tujuan_id');
        const petunjuk = $('#tpPetunjuk');

        if (!tujuanSelect.length) return;

        const tp = $(this).find(':selected').data('tp');

        if (!tp) {
            tujuanSelect.val('');
            return;
        }

        if (tujuanSelect.find('option[value="' + tp + '"]').length) {
            tujuanSelect.val(String(tp));
            petunjuk.text('Mengikuti Tujuan Pembelajaran pada soal bank yang ditaut.');
        } else {
            tujuanSelect.val('');
            petunjuk.text('Tujuan soal bank ini tidak ada di daftar TP mapel/periode kartu. Pilih TP atau kosongkan agar mengikuti tujuan soal.');
        }
    });

    // Toggle sumber butir: ambil dari bank soal atau tulis blueprint sendiri
    function setSumberMode(mode) {
        const isBank = mode !== 'blueprint';
        $('#grpBank').toggleClass('d-none', !isBank);
        $('#grpBlueprint').toggleClass('d-none', isBank);
        $('#grpBank').find('select, input, textarea').prop('disabled', !isBank);
        $('#grpBlueprint').find('select, input, textarea').prop('disabled', isBank);
        if (isBank) {
            $('#modal_soal_id').prop('disabled', !$('#modal_bank_id').val());
        } else {
            applyJenisBlueprint();
        }
    }

    function applyJenisBlueprint() {
        const tipe = $('#bp_question_type').val();
        const pakaiOpsi = tipe === 'pg' || tipe === 'pgk';
        $('#grpOpsi').toggleClass('d-none', !pakaiOpsi);
        $('#grpOpsi').find('input').prop('disabled', !pakaiOpsi);
    }

    $('input[name="sumber"]').on('change', function () {
        setSumberMode($(this).val());
    });

    $('#bp_question_type').on('change', applyJenisBlueprint);

    // Form submit tambah butir
    $('#formTambahButir').on('submit', function (e) {
        e.preventDefault();

        if ($('#srcBlueprint').is(':checked') && $.trim($('#bp_butir_soal').val()) === '') {
            Swal.fire({ icon: 'warning', title: 'Butir Kosong', text: 'Isi butir soal harus ditulis pada mode blueprint.' });
            return;
        }

        const btn = $('#btnSubmitButir');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

        $.ajax({
            url: '{{ route('cbt.kartu_soal.items.store', $kartu->id) }}',
            type: 'POST',
            data: $(this).serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: res.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function () {
                        location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: res.message });
                    btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i> Tambahkan Butir');
                }
            },
            error: function (xhr) {
                btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i> Tambahkan Butir');
                let msg = 'Terjadi kesalahan sistem.';
                if (xhr.responseJSON) {
                    const errs = xhr.responseJSON.errors;
                    msg = errs ? Object.values(errs)[0][0] : (xhr.responseJSON.message || msg);
                }
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', text: msg });
            }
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
        $.ajax({
            url: '{{ url('cbt/kartu-soal/' . $kartu->id . '/items') }}/' + itemId,
            type: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire({ icon: 'success', text: res.message, timer: 1500, showConfirmButton: false })
                        .then(function () { location.reload(); });
                } else {
                    Swal.fire({ icon: 'error', text: res.message });
                }
            },
            error: function () {
                Swal.fire({ icon: 'error', text: 'Terjadi kesalahan sistem.' });
            }
        });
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
        $.ajax({
            url: '{{ route('cbt.kartu_soal.submit', $kartu->id) }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire('Diajukan', res.message, 'success').then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function (xhr) {
                Swal.fire('Gagal', xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan sistem.', 'error');
            }
        });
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
        $.ajax({
            url: '{{ route('cbt.kartu_soal.approve', $kartu->id) }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire('Disetujui', res.message, 'success').then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function (xhr) {
                Swal.fire('Gagal', xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan sistem.', 'error');
            }
        });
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
        $.ajax({
            url: '{{ route('cbt.kartu_soal.return_revision', $kartu->id) }}',
            type: 'POST',
            data: { catatan: result.value },
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                'Accept': 'application/json'
            },
            success: function (res) {
                if (res.success) {
                    Swal.fire('Dikembalikan', res.message, 'warning').then(function () { location.reload(); });
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function (xhr) {
                Swal.fire('Gagal', xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kesalahan sistem.', 'error');
            }
        });
    });
}
</script>
@endpush
