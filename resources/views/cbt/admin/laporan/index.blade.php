@extends('layouts.cbt_admin')

@section('title', 'Arsip Laporan Pelaksanaan Ujian')
@section('page-title', 'Arsip Laporan')
@section('page-icon', 'bi-file-earmark-pdf-fill')
@section('page-subtitle', 'Berita Acara, Pakta Integritas, dan lampiran pelaksanaan ujian')

@section('content')
@php
    $actor = auth()->user();
    $canApprove = $canApprove ?? false;
    $statusLabel = [
        \App\Models\ExamOfficialReport::STATUS_CHECKING => 'Penelaahan',
        \App\Models\ExamOfficialReport::STATUS_APPROVED => 'Disetujui',
        \App\Models\ExamOfficialReport::STATUS_CORRECTION => 'Perlu Perbaikan',
    ];
    $statusClass = [
        \App\Models\ExamOfficialReport::STATUS_CHECKING => 'text-bg-warning',
        \App\Models\ExamOfficialReport::STATUS_APPROVED => 'text-bg-success',
        \App\Models\ExamOfficialReport::STATUS_CORRECTION => 'text-bg-danger',
    ];
@endphp

<div x-data="laporanArsip()">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

<div class="flex flex-wrap justify-between items-center gap-2 mb-3">
    <div class="text-xs text-slate-500">
        <i class="bi bi-info-circle me-1"></i>
        Periode aktif: <strong>{{ $periode }}</strong>.
        @unless($actor->hasRole(['admin', 'panitia']))
            Anda melihat laporan milik sendiri.
        @else
            Anda melihat seluruh laporan yang diarsipkan.
        @endunless
    </div>
    <div class="flex gap-2">
        <a href="{{ route('cbt.laporan.harian') }}" class="btn btn-outline-primary btn-sm inline-flex items-center gap-1">
            <i class="bi bi-calendar-day"></i> Laporan Harian
        </a>
        <button type="button" @click="paktaOpen=true" class="btn btn-outline-secondary btn-sm inline-flex items-center gap-1">
            <i class="bi bi-file-person"></i> Pakta Integritas
        </button>
        <button type="button" @click="baOpen=true; loadJadwal()" class="btn btn-primary btn-sm inline-flex items-center gap-1">
            <i class="bi bi-clipboard2-pulse"></i> Berita Acara
        </button>
        <button type="button" @click="uploadOpen=true" class="btn btn-outline-dark btn-sm inline-flex items-center gap-1">
            <i class="bi bi-upload"></i> Unggah Laporan
        </button>
    </div>
</div>

@if($pakta)
    <div class="cbt-card mb-3 border-info">
        <div class="cbt-card-body py-2 px-3 small">
            <i class="bi bi-shield-check me-1 text-info"></i>
            Pakta Integritas Anda pada periode ini sudah tercatat
            (<a href="{{ route('cbt.laporan.cetak', $pakta->id) }}">#{{ $pakta->id }}</a>)
            dengan status <span class="badge {{ $statusClass[$pakta->status] ?? 'text-bg-secondary' }}">{{ $statusLabel[$pakta->status] ?? '-' }}</span>.
        </div>
    </div>
@endif

{{-- ── Filter ───────────────────────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('cbt.laporan.index') }}" class="cbt-card mb-4">
    <div class="cbt-card-body py-3">
        <div class="grid grid-cols-12 gap-3 items-end">
            <div class="col-span-12 md:col-span-3">
                <label class="form-label" for="filter_q">Cari judul</label>
                <input type="search" id="filter_q" name="q" class="form-control form-control-sm"
                       value="{{ request('q') }}" placeholder="judul laporan">
            </div>
            <div class="col-span-6 md:col-span-3">
                <label class="form-label" for="filter_type">Jenis laporan</label>
                <select id="filter_type" name="document_type" class="form-select form-select-sm">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected(request('document_type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-6 md:col-span-2">
                <label class="form-label" for="filter_status">Status</label>
                <select id="filter_status" name="status" class="form-select form-select-sm">
                    <option value="">Semua status</option>
                    @foreach ($statusLabel as $value => $label)
                        <option value="{{ $value }}" @selected((string) request('status') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-6 md:col-span-2">
                <label class="form-label" for="filter_date">Tanggal ujian</label>
                <input type="date" id="filter_date" name="tanggal" class="form-control form-control-sm" value="{{ request('tanggal') }}">
            </div>
            <div class="col-span-6 md:col-span-2 flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-fill"><i class="bi bi-funnel"></i> Terapkan</button>
                <a href="{{ route('cbt.laporan.index') }}" class="btn btn-link btn-sm">Bersihkan</a>
            </div>
        </div>
    </div>
</form>

{{-- ── Tabel arsip ──────────────────────────────────────────────────────────── --}}
<div class="cbt-card">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-archive"></i> Daftar Laporan ({{ $reports->count() }})</h4>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:28%">Judul</th>
                        <th style="width:13%">Jenis</th>
                        <th style="width:18%">Jadwal / Ruang / Sesi</th>
                        <th style="width:10%">Tanggal</th>
                        <th style="width:12%">Diunggah oleh</th>
                        <th style="width:9%">Status</th>
                        <th class="text-end pe-4" style="width:10%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $r)
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold">{{ $r->title }}</div>
                                @if($r->description)
                                    <div class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($r->description, 90) }}</div>
                                @endif
                                @if($r->status === \App\Models\ExamOfficialReport::STATUS_CORRECTION && $r->correction_reason)
                                    <div class="text-xs text-danger mt-1">
                                        <i class="bi bi-exclamation-triangle"></i> {{ \Illuminate\Support\Str::limit($r->correction_reason, 120) }}
                                    </div>
                                @endif
                                <div class="mt-1">
                                    @if($r->attachment_path)
                                        <a class="badge text-bg-secondary" href="{{ asset($r->attachment_path) }}" target="_blank" rel="noopener">
                                            <i class="bi bi-paperclip"></i> berkas
                                        </a>
                                    @endif
                                    @if(count($r->photos()) > 0)
                                        <span class="badge text-bg-light">{{ count($r->photos()) }} foto</span>
                                    @endif
                                </div>
                            </td>
                            <td><span class="badge text-bg-light">{{ $r->document_type }}</span></td>
                            <td class="small">
                                {{ $r->schedule?->title ?? '—' }}
                                @if($r->examRoom || $r->examSession)
                                    <div class="text-slate-500">{{ $r->examRoom?->name ?? '-' }} / {{ $r->examSession?->name ?? '-' }}</div>
                                @endif
                            </td>
                            <td class="small">{{ $r->exam_date?->format('d/m/Y') ?? $r->created_at?->format('d/m/Y') }}</td>
                            <td class="small">{{ $r->uploader?->name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $statusClass[$r->status] ?? 'text-bg-secondary' }}">
                                    {{ $statusLabel[$r->status] ?? 'Penelaahan' }}
                                </span>
                                @if($r->approver)
                                    <div class="text-xs text-slate-500">{{ $r->approver->name }} · {{ $r->approved_at?->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Aksi laporan">
                                    @if($r->content)
                                        <a class="btn btn-outline-secondary" target="_blank" rel="noopener"
                                           href="{{ route('cbt.laporan.cetak', $r->id) }}" title="Cetak laporan">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    @endif
                                    <a class="btn btn-outline-secondary" target="_blank" rel="noopener"
                                       href="{{ route('cbt.laporan.show', $r->id) }}" title="Detail laporan">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($r->document_type === \App\Models\ExamOfficialReport::TYPE_BERITA_ACARA && $r->isEditableBy($actor))
                                        <button type="button" class="btn btn-outline-primary" title="Ubah berita acara"
                                                @click="editBeritaAcara({{ $r->id }})">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endif
                                    @if($r->document_type === \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS && $r->isEditableBy($actor))
                                        <button type="button" class="btn btn-outline-primary" title="Ubah pakta integritas"
                                                @click="editPakta({{ $r->id }})">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endif
                                    @if($canApprove && $r->status !== \App\Models\ExamOfficialReport::STATUS_APPROVED)
                                        <button type="button" class="btn btn-outline-success" title="Setujui laporan"
                                                @click="approve({{ $r->id }})">
                                            <i class="bi bi-check2-circle"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" title="Kembalikan untuk perbaikan"
                                                @click="openReject({{ $r->id }}, '{{ $r->title }}')">
                                            <i class="bi bi-x-circle"></i>
                                        </button>
                                    @endif
                                    @if($r->isDeletableBy($actor))
                                        <button type="button" class="btn btn-outline-danger" title="Hapus laporan"
                                                @click="hapus({{ $r->id }}, '{{ $r->title }}')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-slate-500">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Belum ada laporan tersimpan pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ── Modal Unggah Laporan ─────────────────────────────────────────────────── --}}
<div x-show="uploadOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="uploadOpen=false" class="cbt-card" style="width:100%;max-width:520px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-upload" style="color:var(--cbt-blue-light);"></i> Unggah Laporan</h4>
            <button type="button" @click="uploadOpen=false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form @submit.prevent="submitUpload()">
            <div class="cbt-card-body">
                <div class="mb-3">
                    <label class="form-label" for="upload_judul">Judul <span class="text-danger">*</span></label>
                    <input type="text" id="upload_judul" class="form-control" x-model="upload.judul" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="upload_type">Jenis laporan</label>
                    <select id="upload_type" class="form-select" x-model="upload.document_type">
                        @foreach (collect($types)->reject(fn ($t) => in_array($t, [\App\Models\ExamOfficialReport::TYPE_BERITA_ACARA, \App\Models\ExamOfficialReport::TYPE_PAKTA_INTEGRITAS], true)) as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="upload_ket">Keterangan</label>
                    <textarea id="upload_ket" class="form-control" rows="3" x-model="upload.keterangan"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="upload_file">Berkas PDF <span class="text-danger">*</span></label>
                    <input type="file" id="upload_file" class="form-control" accept="application/pdf"
                           @change="upload.file = $event.target.files[0]" required>
                    <div class="form-text">Maksimal 5 MB, format PDF.</div>
                </div>
            </div>
            <div class="cbt-card-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm" @click="uploadOpen=false">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" :disabled="loading">
                        <span x-show="loading" class="spinner-border spinner-border-sm me-1"></span>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Berita Acara ───────────────────────────────────────────────────── --}}
<div x-show="baOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="baOpen=false" class="cbt-card" style="width:100%;max-width:820px;max-height:92vh;overflow-y:auto;">
        <div class="cbt-card-header">
            <h4 class="card-title">
                <i class="bi bi-clipboard2-pulse" style="color:var(--cbt-blue-light);"></i>
                <span x-text="ba.id ? 'Ubah Berita Acara #' + ba.id : 'Berita Acara Pelaksanaan Ujian'"></span>
            </h4>
            <button type="button" @click="baOpen=false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form @submit.prevent="submitBeritaAcara()">
            <div class="cbt-card-body">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label" for="ba_tanggal">Tanggal ujian <span class="text-danger">*</span></label>
                        <input type="date" id="ba_tanggal" class="form-control" x-model="ba.tanggal"
                               @change="pilihTanggal()" required>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label" for="ba_jadwal">Mata pelajaran / jadwal <span class="text-danger">*</span></label>
                        <select id="ba_jadwal" class="form-select" x-model="ba.schedule_id" @change="pilihJadwal()" required>
                            <option value="">— Pilih jadwal —</option>
                            <template x-for="j in jadwal" :key="j.schedule_id">
                                <option :value="j.schedule_id" x-text="`${j.subject || j.title} (${j.start_time}–${j.end_time})`"></option>
                            </template>
                        </select>
                        <div class="form-text" x-show="jadwal.length === 0 && ba.tanggal">
                            Tidak ada jadwal aktif pada tanggal ini.
                        </div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label" for="ba_pair">Ruang &amp; sesi <span class="text-danger">*</span></label>
                        <select id="ba_pair" class="form-select" x-model="ba.pair" @change="pilihPair()" required>
                            <option value="">— Pilih ruang &amp; sesi —</option>
                            <template x-for="p in pairs" :key="`${p.room_id}-${p.session_id}`">
                                <option :value="`${p.room_id}-${p.session_id}`"
                                        x-text="p.room_name + ' / ' + p.session_name + (p.existing_report_id ? ' (sudah ada)' : '')"></option>
                            </template>
                        </select>
                    </div>

                    <div class="col-span-6 md:col-span-3">
                        <label class="form-label" for="ba_mulai">Jam mulai</label>
                        <input type="time" id="ba_mulai" class="form-control" x-model="ba.start_time">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="form-label" for="ba_selesai">Jam selesai</label>
                        <input type="time" id="ba_selesai" class="form-control" x-model="ba.end_time">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="form-label" for="ba_pengawas">Nama pengawas ruang</label>
                        <input type="text" id="ba_pengawas" class="form-control" x-model="ba.proctor_name"
                               placeholder="otomatis dari penugasan">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="form-label" for="ba_nip">NIP koordinator</label>
                        <input type="text" id="ba_nip" class="form-control" x-model="ba.supervisor_nip">
                    </div>

                    <div class="col-span-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0" for="ba_cari">Peserta hadir pada sesi ini
                                <span class="badge text-bg-light" x-text="`${roster.length} terdaftar`"></span>
                            </label>
                            <input type="search" id="ba_cari" class="form-control form-control-sm" style="width:200px"
                                   x-model="ba.cari" placeholder="cari nama / nomor peserta">
                        </div>
                        <div class="table-responsive" style="max-height:260px;overflow-y:auto;">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:20%">No. Peserta</th>
                                        <th>Nama</th>
                                        <th style="width:16%">Kelas</th>
                                        <th style="width:10%" class="text-center">Status</th>
                                        <th style="width:20%">Alasan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="s in rosterFiltered" :key="s.student_id">
                                        <tr>
                                            <td class="small" x-text="s.participant_number || s.nis || '-'"></td>
                                            <td class="small" x-text="s.name"></td>
                                            <td class="small" x-text="s.class_name || '-'"></td>
                                            <td class="text-center">
                                                <input class="form-check-input" type="checkbox" role="switch"
                                                       :checked="absensi[s.student_id]"
                                                       @change="toggleAbsen(s.student_id, $event.target.checked)"
                                                       aria-label="Tandai tidak hadir">
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm" x-show="absensi[s.student_id]"
                                                        x-model="alasan[s.student_id]" aria-label="Alasan tidak hadir">
                                                    @foreach ($reasons as $reason)
                                                        <option value="{{ $reason }}">{{ $reason }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" x-show="alasan[s.student_id] === 'Lainnya'"
                                                       class="form-control form-control-sm mt-1" x-model="catatan[s.student_id]"
                                                       placeholder="rinci alasan" aria-label="Rincian alasan">
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="roster.length === 0">
                                        <td colspan="5" class="text-center text-slate-500 small py-3">
                                            Pilih tanggal, jadwal, lalu ruang &amp; sesi untuk memuat daftar peserta.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="small text-slate-500 mt-1">
                            Hadir <strong x-text="jumlahHadir"></strong> · Tidak hadir <strong x-text="jumlahAbsen"></strong>
                            dari <strong x-text="roster.length">0</strong> peserta. Angka ini dihitung ulang di server.
                        </div>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="ba_kendala">Kendala pelaksanaan</label>
                        <textarea id="ba_kendala" class="form-control" rows="2" x-model="ba.obstacles"
                                  placeholder="mis. listrik padam, jaringan lambat"></textarea>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="ba_solusi">Solusi / tindak lanjut</label>
                        <textarea id="ba_solusi" class="form-control" rows="2" x-model="ba.solutions"></textarea>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="ba_pengawas_list">Pengawas bertugas (opsional)</label>
                        <input type="text" id="ba_pengawas_list" class="form-control" x-model="ba.supervisorsText"
                               placeholder="Nama — NIP; Nama — NIP">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="ba_foto">Dokumentasi foto (maks 3, masing-masing 5 MB)</label>
                        <input type="file" id="ba_foto" class="form-control" accept="image/*" multiple
                               @change="ba.foto = Array.from($event.target.files).slice(0, 3)">
                        <div class="form-text" x-show="ba.foto.length">
                            <span x-text="ba.foto.map(f => f.name).join(', ')"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="cbt-card-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm" @click="baOpen=false">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" :disabled="loading || !ba.pair">
                    <span x-show="loading" class="spinner-border spinner-border-sm me-1"></span>Simpan Berita Acara
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Pakta Integritas ───────────────────────────────────────────────── --}}
<div x-show="paktaOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="paktaOpen=false" class="cbt-card" style="width:100%;max-width:620px;max-height:92vh;overflow-y:auto;">
        <div class="cbt-card-header">
            <h4 class="card-title">
                <i class="bi bi-file-person" style="color:var(--cbt-blue-light);"></i>
                <span x-text="pakta.id ? 'Ubah Pakta Integritas #' + pakta.id : 'Pakta Integritas'"></span>
            </h4>
            <button type="button" @click="paktaOpen=false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form @submit.prevent="submitPakta()">
            <div class="cbt-card-body">
                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-8">
                        <label class="form-label" for="pakta_nama">Nama lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="pakta_nama" class="form-control" x-model="pakta.nama" required>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="form-label" for="pakta_nip">NIP</label>
                        <input type="text" id="pakta_nip" class="form-control" x-model="pakta.nip">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_jabatan">Jabatan</label>
                        <input type="text" id="pakta_jabatan" class="form-control" x-model="pakta.jabatan">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_instansi">Instansi</label>
                        <input type="text" id="pakta_instansi" class="form-control" x-model="pakta.instansi">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_hp">No. HP</label>
                        <input type="text" id="pakta_hp" class="form-control" x-model="pakta.no_hp">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_email">Email</label>
                        <input type="email" id="pakta_email" class="form-control" x-model="pakta.email">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_provinsi">Provinsi</label>
                        <input type="text" id="pakta_provinsi" class="form-control" x-model="pakta.provinsi">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_kota">Kota/Kabupaten</label>
                        <input type="text" id="pakta_kota" class="form-control" x-model="pakta.kota">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_tempat">Tempat</label>
                        <input type="text" id="pakta_tempat" class="form-control" x-model="pakta.tempat">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="form-label" for="pakta_tanggal">Tanggal pelaksanaan <span class="text-danger">*</span></label>
                        <input type="date" id="pakta_tanggal" class="form-control" x-model="pakta.tanggal_pelaksanaan" required>
                    </div>
                    <div class="col-span-12 text-xs text-slate-500">
                        Satu paket Pakta Integritas per periode ({{ $periode }}). Isi bertanda * wajib diisi.
                    </div>
                </div>
            </div>
            <div class="cbt-card-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm" @click="paktaOpen=false">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm" :disabled="loading">
                    <span x-show="loading" class="spinner-border spinner-border-sm me-1"></span>Simpan Pakta
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ── Modal Kembalikan Laporan ─────────────────────────────────────────────── --}}
<div x-show="rejectOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="rejectOpen=false" class="cbt-card" style="width:100%;max-width:480px;">
        <div class="cbt-card-header">
            <h4 class="card-title"><i class="bi bi-x-circle text-danger" style="color:var(--cbt-blue-light);"></i> Kembalikan Laporan</h4>
            <button type="button" @click="rejectOpen=false" class="btn-close" aria-label="Tutup"></button>
        </div>
        <form @submit.prevent="submitReject()">
            <div class="cbt-card-body">
                <p class="small text-slate-500 mb-2">
                    Laporan <strong x-text="reject.title"></strong> dikembalikan ke pengunggah untuk diperbaiki.
                </p>
                <label class="form-label" for="reject_alasan">Alasan perbaikan <span class="text-danger">*</span></label>
                <textarea id="reject_alasan" class="form-control" rows="3" x-model="reject.alasan" required maxlength="1000"></textarea>
            </div>
            <div class="cbt-card-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-light btn-sm" @click="rejectOpen=false">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm" :disabled="loading">Kembalikan</button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection

@push('scripts')
@php
    $endpoints = [
        'jadwal' => route('cbt.laporan.referensi.jadwal'),
        'ruangSesi' => route('cbt.laporan.referensi.ruang_sesi', ['scheduleId' => '__S__']),
        'roster' => route('cbt.laporan.referensi.roster'),
        'show' => route('cbt.laporan.show', ['id' => '__ID__']),
        'beritaAcara' => route('cbt.laporan.berita_acara.store'),
        'beritaAcaraUpdate' => route('cbt.laporan.berita_acara.update', ['id' => '__ID__']),
        'pakta' => route('cbt.laporan.pakta.store'),
        'paktaUpdate' => route('cbt.laporan.pakta.update', ['id' => '__ID__']),
        'unggah' => route('cbt.laporan.upload'),
        'approve' => route('cbt.laporan.approve', ['id' => '__ID__']),
        'reject' => route('cbt.laporan.reject', ['id' => '__ID__']),
        'delete' => route('cbt.laporan.delete', ['id' => '__ID__']),
    ];
@endphp
<script>
const LAPORAN_EP = @json($endpoints);
const laporanUrl = (key, id = null) =>
    LAPORAN_EP[key].replace('__S__', id).replace('__ID__', id);

function laporanArsip() {
    return {
        loading: false,
        uploadOpen: false,
        baOpen: false,
        paktaOpen: false,
        rejectOpen: false,

        upload: { judul: '', document_type: 'Laporan Pelaksanaan', keterangan: '', file: null },

        jadwal: [],
        pairs: [],
        roster: [],
        absensi: {},
        alasan: {},
        catatan: {},

        ba: {
            id: null, tanggal: '', schedule_id: '', pair: '', start_time: '', end_time: '',
            proctor_name: '', supervisor_nip: '', obstacles: '', solutions: '', supervisorsText: '',
            foto: [], cari: '',
        },

        pakta: {
            id: null, nama: '{{ $actor->name }}', nip: '', jabatan: '', instansi: '', no_hp: '',
            email: '{{ $actor->email }}', provinsi: '', kota: '', tempat: '', tanggal_pelaksanaan: '',
        },

        reject: { id: null, title: '', alasan: '' },

        get rosterFiltered() {
            const q = (this.ba.cari || '').toLowerCase();
            if (!q) return this.roster;
            return this.roster.filter(s =>
                [s.name, s.participant_number, s.nis, s.class_name].filter(Boolean)
                    .join(' ').toLowerCase().includes(q));
        },

        get jumlahAbsen() {
            return Object.values(this.absensi).filter(Boolean).length;
        },

        get jumlahHadir() {
            return Math.max(0, this.roster.length - this.jumlahAbsen);
        },

        toggleAbsen(id, checked) {
            this.absensi[id] = checked;
            if (checked && !this.alasan[id]) this.alasan[id] = 'Sakit';
        },

        async loadJadwal() {
            this.ba.tanggal = this.ba.tanggal || new Date().toISOString().slice(0, 10);
            await this.pilihTanggal();
        },

        async pilihTanggal() {
            this.jadwal = [];
            this.pairs = [];
            this.roster = [];
            this.ba.schedule_id = '';
            if (!this.ba.tanggal) return;

            const d = await this.getJson(`${laporanUrl("jadwal")}?tanggal=${this.ba.tanggal}`);
            this.jadwal = d?.data ?? [];
        },

        async pilihJadwal() {
            this.pairs = [];
            this.roster = [];
            this.ba.pair = '';
            if (!this.ba.schedule_id) return;

            const url = `${laporanUrl("ruangSesi", this.ba.schedule_id)}?tanggal=${this.ba.tanggal}`;
            const d = await this.getJson(url);
            this.pairs = d?.data ?? [];
        },

        async pilihPair() {
            this.roster = [];
            this.absensi = {};
            this.alasan = {};
            this.catatan = {};
            if (!this.ba.pair) return;

            const [room_id, session_id] = this.ba.pair.split('-');
            const d = await this.getJson(
                `${laporanUrl("roster")}?schedule_id=${this.ba.schedule_id}&room_id=${room_id}&session_id=${session_id}`
            );
            this.roster = d?.data ?? [];

            const jadwalTerpilih = this.jadwal.find(j => String(j.schedule_id) === String(this.ba.schedule_id));
            this.ba.start_time = this.ba.start_time || (jadwalTerpilih?.start_time ?? '');
            this.ba.end_time = this.ba.end_time || (jadwalTerpilih?.end_time ?? '');
        },

        async editBeritaAcara(id) {
            const d = await this.getJson(laporanUrl('show', id));
            if (!d?.success) return;
            const r = d.data;
            const c = r.content ?? {};

            this.baOpen = true;
            this.ba.id = r.id;
            this.ba.tanggal = r.exam_date || '';
            this.ba.proctor_name = c.proctor_name ?? r.proctor_name ?? '';
            this.ba.obstacles = c.obstacles ?? '';
            this.ba.solutions = c.solutions ?? '';
            this.ba.start_time = c.start_time ?? '';
            this.ba.end_time = c.end_time ?? '';
            this.ba.supervisorsText = (c.supervisors ?? []).map(s => `${s.name}${s.nip ? ' — ' + s.nip : ''}`).join('; ');

            await this.pilihTanggal();
            if (!this.jadwal.some(j => String(j.schedule_id) === String(r.schedule_id))) {
                this.jadwal.unshift({
                    schedule_id: r.schedule_id, title: r.schedule_title,
                    subject: null, start_time: '', end_time: '',
                });
            }
            this.ba.schedule_id = String(r.schedule_id);

            await this.pilihJadwal();
            const pairKey = `${r.room_id}-${r.session_id}`;
            if (!this.pairs.some(p => `${p.room_id}-${p.session_id}` === pairKey)) {
                this.pairs.unshift({
                    room_id: r.room_id, room_name: r.room_name,
                    session_id: r.session_id, session_name: r.session_name,
                    existing_report_id: r.id,
                });
            }
            this.ba.pair = pairKey;

            await this.pilihPair();

            (c.absences ?? []).forEach(a => {
                this.absensi[a.student_id] = true;
                this.alasan[a.student_id] = a.reason || 'Sakit';
                this.catatan[a.student_id] = a.note || '';
            });
        },

        async editPakta(id) {
            const d = await this.getJson(laporanUrl('show', id));
            if (!d?.success) return;
            const c = d.data.content ?? {};
            this.paktaOpen = true;
            this.pakta.id = d.data.id;
            Object.keys(this.pakta).forEach(k => {
                if (k !== 'id' && c[k] !== undefined) this.pakta[k] = c[k] ?? '';
            });
        },

        baPayload() {
            const [room_id, session_id] = this.ba.pair.split('-');
            const absences = this.roster
                .filter(s => this.absensi[s.student_id])
                .map(s => ({
                    student_id: s.student_id,
                    reason: this.alasan[s.student_id] || 'Tanpa Berita',
                    note: this.alasan[s.student_id] === 'Lainnya' ? (this.catatan[s.student_id] || null) : null,
                }));
            const supervisors = (this.ba.supervisorsText || '')
                .split(';').map(x => x.trim()).filter(Boolean)
                .map(x => {
                    const [name, nip] = x.split('—').map(p => p.trim());
                    return { name: name || x, nip: nip || null };
                });

            return {
                schedule_id: Number(this.ba.schedule_id),
                room_id: Number(room_id),
                session_id: Number(session_id),
                exam_date: this.ba.tanggal,
                start_time: this.ba.start_time || '00:00',
                end_time: this.ba.end_time || '00:00',
                proctor_name: this.ba.proctor_name || null,
                supervisor_nip: this.ba.supervisor_nip || null,
                absences,
                supervisors,
                obstacles: this.ba.obstacles || null,
                solutions: this.ba.solutions || null,
            };
        },

        async submitBeritaAcara() {
            this.loading = true;
            try {
                const body = new FormData();
                const payload = this.baPayload();
                Object.entries(payload).forEach(([k, v]) => {
                    if (Array.isArray(v)) {
                        this.appendNested(body, k, v);
                    } else {
                        body.append(k, v ?? '');
                    }
                });
                this.ba.foto.forEach((f, i) => body.append(`foto_${i + 1}`, f));
                if (this.ba.id) body.append('_method', 'PUT');

                const url = this.ba.id ? laporanUrl('beritaAcaraUpdate', this.ba.id) : laporanUrl('beritaAcara');
                const r = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body,
                });
                const d = await r.json();
                this.selesai(d, 'Berita Acara tersimpan.', () => { this.baOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        appendNested(form, key, rows) {
            rows.forEach((row, i) => Object.entries(row).forEach(([field, value]) => {
                if (value !== null && value !== undefined) {
                    form.append(`${key}[${i}][${field}]`, value);
                }
            }));
        },

        async submitPakta() {
            this.loading = true;
            try {
                const url = this.pakta.id ? laporanUrl('paktaUpdate', this.pakta.id) : laporanUrl('pakta');
                const r = await fetch(url, {
                    method: this.pakta.id ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify(this.pakta),
                });
                const d = await r.json();
                this.selesai(d, 'Pakta Integritas tersimpan.', () => { this.paktaOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async submitUpload() {
            if (!this.upload.file) {
                cbtToast('error', 'Berkas PDF belum dipilih.');
                return;
            }
            this.loading = true;
            try {
                const body = new FormData();
                body.append('judul', this.upload.judul);
                body.append('document_type', this.upload.document_type);
                body.append('keterangan', this.upload.keterangan ?? '');
                body.append('file_laporan', this.upload.file);

                const r = await fetch(laporanUrl('unggah'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body,
                });
                const d = await r.json();
                this.selesai(d, 'Laporan terunggah.', () => { this.uploadOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        openReject(id, title) {
            this.reject = { id, title, alasan: '' };
            this.rejectOpen = true;
        },

        async submitReject() {
            this.loading = true;
            try {
                const r = await fetch(laporanUrl('reject', this.reject.id), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                    body: JSON.stringify({ alasan: this.reject.alasan }),
                });
                const d = await r.json();
                this.selesai(d, 'Laporan dikembalikan.', () => { this.rejectOpen = false; });
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async approve(id) {
            if (!await window.cbtConfirm('Setujui laporan ini? Isian tidak dapat diubah lagi setelah disetujui.', { okText: 'Setujui' })) return;
            await this.postAksi(laporanUrl('approve', id), 'Laporan disetujui.');
        },

        async hapus(id, title) {
            if (!await window.cbtConfirm(`Hapus "${title}" beserta berkasnya dari arsip?`, { okText: 'Ya, hapus' })) return;
            await this.postAksi(laporanUrl('delete', id), 'Laporan dihapus.', 'DELETE');
        },

        async postAksi(url, ok, method = 'POST') {
            this.loading = true;
            try {
                const r = await fetch(url, {
                    method,
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' },
                });
                const d = await r.json();
                this.selesai(d, ok);
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async getJson(url) {
            try {
                const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                return await r.json();
            } catch (e) {
                return null;
            }
        },

        selesai(d, ok, tutup = null) {
            if (r_ok(d)) {
                cbtToast('success', d.message || ok);
                if (tutup) tutup();
                setTimeout(() => location.reload(), 700);
                return;
            }
            const err = d?.errors ? Object.values(d.errors)[0][0] : (d?.message || 'Gagal memproses laporan.');
            cbtToast('error', err);
        },
    };
}

function r_ok(d) {
    return d && d.success === true;
}
</script>
@endpush
