@extends('layouts.cbt_admin')

@php
    $isEdit = !empty($kartu->id);
    $itemCount = $kartu->items ? $kartu->items->count() : 0;

    // Peta status → [teks lencana, kelas lencana, ikon]
    $wf = strtolower($kartu->status ?? 'draft');
    $wfProps = [
        'approved'  => ['Disetujui', 'border-emerald-300 bg-emerald-50 text-emerald-700', 'check-circle-fill'],
        'submitted' => ['Menunggu Validasi', 'border-sky-300 bg-sky-50 text-sky-700', 'hourglass-split'],
        'revisi'    => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700', 'exclamation-circle-fill'],
        'draft'     => ['Draft', 'border-slate-300 bg-slate-100 text-slate-600', 'pencil-fill'],
    ][$wf] ?? ['Draft', 'border-slate-300 bg-slate-100 text-slate-600', 'pencil-fill'];

    // Level tersimpan ikut jadi pilihan walau tidak ada di daftar rombel (hasil impor lama).
    $opsiLevel = collect($levels ?? ['10', '11', '12'])
        ->map(fn ($l) => (string) $l)
        ->push((string) ($kartu->level ?? ''))
        ->filter()
        ->unique()
        ->values();

    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-full text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-slate-300 bg-white px-3 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnPrimary = $btnBase . ' bg-primary-600 px-4 py-2 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-3 py-1.5 text-xs font-bold';
@endphp

@section('title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Kartu Soal
@endsection
@section('page-title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Kartu Soal
@endsection
@section('page-icon', 'bi-journal-check')
@section('page-subtitle')
    <i class="bi bi-journal-check mr-1"></i>{{ $isEdit
        ? 'Perbarui identitas, judul, dan catatan kartu soal'
        : 'Lengkapi identitas kartu soal, lalu lanjutkan menyusun butir kisi-kisi' }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item">
        <a href="{{ route('cbt.kartu_soal.index') }}" class="no-underline">Kartu Soal</a>
    </li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Edit' : 'Baru' }}</li>
@endsection

@section('styles')
<style>
/* ── Form Kartu Soal ───────────────────────────────────────────── */
.ks-form-section + .ks-form-section {
    margin-top: 1.25rem;
    border-top: 1px solid #e2e8f0;
    padding-top: 1.1rem;
}
.ks-section-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.85rem;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #475569;
}
.ks-section-title .bi { color: #4f46e5; }
.ks-hint {
    margin-top: 0.35rem;
    font-size: 0.72rem;
    line-height: 1.35;
    color: #64748b;
}
.ks-req { color: #dc2626; }
.ks-count {
    font-size: 0.7rem;
    font-weight: 600;
    color: #94a3b8;
}
.ks-form-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-top: 1.25rem;
    border-top: 1px solid #e2e8f0;
    padding-top: 0.9rem;
}
</style>
@endsection

@section('content')
<div class="fade-in-up">

    {{-- ── Bar ringkas: lencana status + aksi navigasi ── --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="{{ $badgePill }} border-primary-500/30 bg-primary-50 text-primary-700">
                <i class="bi bi-inboxes"></i><span>{{ $itemCount }}</span> Butir Terkait
            </span>
            <span class="{{ $badgePill }} border-sky-300 bg-sky-50 text-sky-700">
                <i class="bi bi-info-circle"></i>{{ $isEdit ? 'Mode Edit Kartu' : 'Mode Buat Kartu Baru' }}
            </span>
            <span class="{{ $badgePill }} {{ $wfProps[1] }}">
                <i class="bi bi-{{ $wfProps[2] }}"></i>Status: {{ $wfProps[0] }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cbt.kartu_soal.index') }}" class="{{ $btnGhost }}">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar
            </a>
            @if($isEdit)
                <a href="{{ route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']) }}" class="{{ $btnPrimary }}">
                    <i class="bi bi-list-check"></i> Kelola Butir Soal &amp; Kisi-kisi &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- ── Kartu Form ── --}}
    <x-admin::card class="mb-4 overflow-hidden" padding="p-0">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-4 py-3">
            <div class="flex items-center gap-2">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-primary-50 text-primary-600">
                    <i class="bi bi-info-square text-base"></i>
                </span>
                <div>
                    <h6 class="text-sm font-bold text-slate-800">Form Data Master Kartu Soal</h6>
                    <small class="text-xs text-slate-500">Data ini menjadi identitas kartu sebelum butir kisi-kisi disusun</small>
                </div>
            </div>
        </div>

        <form id="kartuForm" class="p-4">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            {{-- Bagian 1: Identitas --}}
            <div class="ks-form-section">
                <div class="ks-section-title"><i class="bi bi-tag"></i>Identitas Kartu</div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="{{ $lbl }}" for="subject_id">Mata Pelajaran</label>
                        <div class="relative">
                            <i class="bi bi-book pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                            <select class="{{ $inp }} pl-9" name="subject_id" id="subject_id">
                                <option value="">Pilih Mapel (Opsional)...</option>
                                @foreach($mapels ?? [] as $m)
                                    <option value="{{ $m->id }}" {{ ($kartu->subject_id ?? '') == $m->id ? 'selected' : '' }}>
                                        {{ $m->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="ks-hint">Kosongkan bila kartu ini mencakup lintas mata pelajaran.</p>
                    </div>

                    <div>
                        <label class="{{ $lbl }}" for="level">Tingkat / Kelas Target</label>
                        <div class="relative">
                            <i class="bi bi-mortarboard pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                            <select class="{{ $inp }} pl-9" name="level" id="level">
                                <option value="">Pilih Tingkat...</option>
                                @foreach($opsiLevel as $l)
                                    <option value="{{ $l }}" {{ (string) ($kartu->level ?? '') === (string) $l ? 'selected' : '' }}>
                                        Kelas {{ $l }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="ks-hint">Daftar tingkat mengikuti data rombel; tingkat tersimpan tetap ditampilkan.</p>
                    </div>
                </div>
            </div>

            {{-- Bagian 2: Judul & deskripsi --}}
            <div class="ks-form-section">
                <div class="ks-section-title"><i class="bi bi-card-heading"></i>Judul &amp; Deskripsi</div>

                <div class="mb-3">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-slate-500" for="judul">
                            Judul Kartu Soal <span class="ks-req">*</span>
                        </label>
                        <span class="ks-count"><span id="judulCount">0</span>/150</span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-stretch gap-2">
                        <div class="relative min-w-[240px] flex-1">
                            <i class="bi bi-pencil pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                            <input type="text" class="{{ $inp }} pl-9" name="judul" id="judul" value="{{ $kartu->judul ?? '' }}" maxlength="150" placeholder="Contoh: Kisi-kisi PAS Matematika Kelas 11 Ganjil" required>
                        </div>
                        <button type="button" class="{{ $btnBase }} border border-primary-500/40 bg-white px-3 py-2 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500" id="btnAutoJudul" title="Buat judul otomatis dari mapel &amp; tingkat">
                            <i class="bi bi-magic"></i> Buat Otomatis
                        </button>
                    </div>
                    <p class="ks-hint">Judul dipakai sebagai nama paket saat kisi-kisi dikloning ke bank soal.</p>
                </div>

                <div>
                    <label class="{{ $lbl }}" for="deskripsi">Deskripsi / Catatan Tambahan</label>
                    <textarea class="{{ $inp }}" name="deskripsi" id="deskripsi" rows="3" placeholder="Deskripsi singkat tentang kisi-kisi kartu soal ini...">{{ $kartu->deskripsi ?? '' }}</textarea>
                    <p class="ks-hint">Opsional &mdash; ruang lingkup, acuan kurikulum, atau hal yang perlu ditinjau.</p>
                </div>
            </div>

            {{-- Footer aksi --}}
            <div class="ks-form-foot">
                <p class="ks-hint">Kolom bertanda <span class="ks-req">*</span> wajib diisi.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $isEdit ? route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']) : route('cbt.kartu_soal.index') }}" class="{{ $btnGhost }}">
                        <i class="bi bi-x-lg"></i> Batal
                    </a>
                    <button type="submit" class="{{ $btnPrimary }} px-4" id="btnSave">
                        <span class="hidden h-3 w-3 animate-spin rounded-full border-2 border-white/40 border-t-white" id="saveSpinner"></span>
                        <i class="bi bi-check-lg" id="saveIcon"></i>
                        <span id="saveText">{{ $isEdit ? 'Simpan Master' : 'Simpan &amp; Lanjutkan' }}</span>
                    </button>
                </div>
            </div>
        </form>
    </x-admin::card>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var judul = document.getElementById('judul');
    var judulCount = document.getElementById('judulCount');

    function segarkanHitungJudul() {
        judulCount.textContent = (judul.value || '').length;
    }
    segarkanHitungJudul();
    judul.addEventListener('input', segarkanHitungJudul);

    document.getElementById('btnAutoJudul').addEventListener('click', function () {
        var mapelText = document.getElementById('subject_id').selectedOptions[0].textContent.trim();
        var kelas = document.getElementById('level').value;
        if (mapelText && mapelText !== 'Pilih Mapel (Opsional)...') {
            judul.value = 'Kisi-kisi Kartu Soal ' + mapelText + (kelas ? ' Kelas ' + kelas : '');
        } else {
            judul.value = 'Kisi-kisi Kartu Soal ' + (kelas ? 'Kelas ' + kelas : 'Umum');
        }
        segarkanHitungJudul();
    });

    document.getElementById('kartuForm').addEventListener('submit', function (e) {
        e.preventDefault();
        var spinner = document.getElementById('saveSpinner');
        var icon = document.getElementById('saveIcon');
        var btnSave = document.getElementById('btnSave');
        spinner.classList.remove('hidden');
        spinner.classList.add('inline-block');
        icon.classList.add('hidden');
        btnSave.disabled = true;

        var isEdit = {{ $isEdit ? 'true' : 'false' }};
        var url = isEdit
            ? '{{ $isEdit ? route('cbt.kartu_soal.update', $kartu->id) : '' }}'
            : '{{ route('cbt.kartu_soal.store') }}';
        var halamanDetail = '{{ route('cbt.kartu_soal.show', ['id' => '__ID__', 'view' => 'html']) }}';

        fetch(url, {
            method: isEdit ? 'PUT' : 'POST',
            body: new FormData(this),
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: res.ok, status: res.status, json: json };
                });
            })
            .then(function (res) {
                var body = res.json;
                if (res.ok && body.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: body.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(function () {
                        if (!isEdit && body.data && body.data.id) {
                            window.location.href = halamanDetail.replace('__ID__', body.data.id);
                        } else {
                            window.location.href = '{{ route('cbt.kartu_soal.index') }}';
                        }
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: body.message || 'Terjadi kesalahan sistem.' });
                }
            })
            .catch(function () {
                Swal.fire({ icon: 'error', title: 'Validasi Gagal', text: 'Terjadi kesalahan sistem.' });
            })
            .finally(function () {
                spinner.classList.add('hidden');
                spinner.classList.remove('inline-block');
                icon.classList.remove('hidden');
                btnSave.disabled = false;
            });
    });
});
</script>
@endpush
