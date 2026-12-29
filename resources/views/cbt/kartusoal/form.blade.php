@extends('layouts.cbt_admin')

@php
    $isEdit = !empty($kartu->id);
    $itemCount = $kartu->items ? $kartu->items->count() : 0;

    // Peta status → [teks lencana, kelas lencana, ikon]
    $wf = strtolower($kartu->status ?? 'draft');
    $wfProps = [
        'approved'  => ['Disetujui', 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300', 'checkbox-circle-fill'],
        'submitted' => ['Menunggu Review', 'border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300', 'timer-flash-line'],
        'revision'  => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300', 'error-warning-fill'],
        'revisi'    => ['Perlu Revisi', 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300', 'error-warning-fill'],
        'rejected'  => ['Ditolak', 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300', 'close-circle-fill'],
        'draft'     => ['Draft', 'border-line bg-surface-muted text-ink-muted', 'edit-fill'],
    ][$wf] ?? ['Draft', 'border-line bg-surface-muted text-ink-muted', 'edit-fill'];

    // Level tersimpan ikut jadi pilihan walau tidak ada di daftar rombel (hasil impor lama).
    $opsiLevel = collect($levels ?? ['10', '11', '12'])
        ->map(fn ($l) => (string) $l)
        ->push((string) ($kartu->level ?? ''))
        ->filter()
        ->unique()
        ->values();

    // Token desain konsisten dengan index.blade.php, detail.blade.php & admin/bank_soal.blade.php
    $inp = 'h-9 w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $btnBase = 'inline-flex items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnGhost = $btnBase . ' border border-line-strong bg-surface px-3 py-1.5 text-ink-strong hover:bg-surface-muted focus-visible:ring-slate-400';
    $btnPrimary = $btnBase . ' bg-primary-600 px-3.5 py-1.5 text-white shadow-xs hover:bg-primary-700 focus-visible:ring-primary-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[0.68rem] font-semibold';

    // Guru Pengampu default: guru yang menempel pada kartu; bila kosong,
    // jatuh ke guru milik pembuat kartu (edit) atau akun yang login (buat).
    $guruDefault = old('teacher_id');
    if ($guruDefault === null) {
        $guruDefault = $isEdit
            ? ($kartu->teacher_id ?: ($kartu->creator?->teacher?->id ?? ''))
            : (auth()->user()->teacher?->id ?? '');
    }
@endphp

@section('title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Kartu Soal
@endsection
@section('page-title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Kartu Soal
@endsection
@section('page-icon', 'ri-file-check-line')
@section('page-subtitle')
    <i class="ri ri-file-check-line mr-1"></i>{{ $isEdit
        ? 'Perbarui identitas dan judul kartu soal'
        : 'Lengkapi identitas kartu soal, lalu lanjutkan menyusun butir kisi-kisi' }}
@endsection

@section('styles')
<style>
/* ── Form Kartu Soal ───────────────────────────────────────────── */
.ks-form-section + .ks-form-section {
    margin-top: 1.25rem;
    border-top: 1px solid var(--color-line, #e2e8f0);
    padding-top: 1.1rem;
}
.ks-section-title {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    margin-bottom: 0.85rem;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--color-ink-muted, #64748b);
}
.ks-section-title .ri { color: var(--color-primary-600, #4f46e5); }
.ks-hint {
    margin-top: 0.3rem;
    font-size: 0.7rem;
    line-height: 1.35;
    color: var(--color-ink-muted, #64748b);
}
.ks-req { color: #e11d48; }
.ks-count {
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--color-ink-muted, #94a3b8);
}
.ks-form-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-top: 1.25rem;
    border-top: 1px solid var(--color-line, #e2e8f0);
    padding-top: 0.9rem;
}
</style>
@endsection

@section('content')
<div class="fade-in-up">

    {{-- ── Bar ringkas: lencana status + aksi navigasi ── --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="{{ $badgePill }} border-primary-300 bg-primary-50 text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">
                <i class="ri ri-inbox-2-line"></i><span>{{ $itemCount }}</span> Indikator
            </span>
            <span class="{{ $badgePill }} border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                <i class="ri ri-information-line"></i>{{ $isEdit ? 'Mode Edit Kartu' : 'Mode Buat Kartu Baru' }}
            </span>
            <span class="{{ $badgePill }} {{ $wfProps[1] }}">
                <i class="ri ri-{{ $wfProps[2] }}"></i>Status: {{ $wfProps[0] }}
            </span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cbt.kartu_soal.index') }}" class="{{ $btnGhost }}">
                <i class="ri ri-arrow-left-line"></i> Kembali ke Daftar
            </a>
            @if($isEdit)
                <a href="{{ route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']) }}" class="{{ $btnPrimary }}">
                    <i class="ri ri-list-check"></i> Kelola Kisi-kisi &amp; Indikator &rarr;
                </a>
            @endif
        </div>
    </div>

    {{-- ── Kartu Form ── --}}
    <x-admin::card class="mb-4 overflow-hidden" padding="p-0">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/40 px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary-500/10 text-primary-600 dark:text-primary-400">
                    <i class="ri ri-information-line text-sm"></i>
                </span>
                <div>
                    <h6 class="text-sm font-bold text-ink-strong leading-tight">Form Data Master Kartu Soal</h6>
                    <small class="text-[0.68rem] text-ink-muted">Data ini menjadi identitas kartu sebelum indikator kisi-kisi disusun</small>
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
                <div class="ks-section-title"><i class="ri ri-price-tag-3-line"></i>Identitas Kartu</div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div>
                        <label class="{{ $lbl }}" for="subject_id">Mata Pelajaran</label>
                        <div class="relative">
                            <i class="ri ri-book-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                            <select class="{{ $inp }} pl-9" name="subject_id" id="subject_id">
                                <option value="">Pilih Mapel (Opsional)...</option>
                                @foreach($mapels ?? [] as $m)
                                    <option value="{{ $m->id }}" data-code="{{ $m->short_name ?: ($m->code ?: $m->name) }}" {{ ($kartu->subject_id ?? '') == $m->id ? 'selected' : '' }}>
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
                            <i class="ri ri-graduation-cap-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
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

                    <div>
                        <label class="{{ $lbl }}" for="exam_type_id">Jenis Ujian</label>
                        <div class="relative">
                            <i class="ri ri-file-list-3-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                            <select class="{{ $inp }} pl-9" name="exam_type_id" id="exam_type_id">
                                <option value="">{{ $isEdit ? 'Pertahankan Saat Ini' : 'Tanpa Jenis Ujian' }}</option>
                                @foreach($examTypes ?? [] as $et)
                                    <option value="{{ $et->id }}" data-code="{{ $et->code }}" {{ (string) old('exam_type_id', $kartu->exam_type_id ?? '') === (string) $et->id ? 'selected' : '' }}>
                                        {{ $et->optionLabel() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="ks-hint">{{ $isEdit
                            ? 'Kosongkan untuk mempertahankan jenis ujian saat ini.'
                            : 'Opsional — mis. STS, SAS, USP/USBK.' }}</p>
                    </div>

                    @if(($teachers ?? collect())->isNotEmpty())
                    <div>
                        <label class="{{ $lbl }}" for="teacher_id">Guru Pengampu</label>
                        <div class="relative">
                            <i class="ri ri-user-star-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600"></i>
                            <select class="{{ $inp }} pl-9" name="teacher_id" id="teacher_id">
                                <option value="">{{ $isEdit ? 'Pertahankan Saat Ini' : 'Ikuti Akun / Tanpa Guru' }}</option>
                                @foreach($teachers as $t)
                                    <option value="{{ $t->id }}" {{ (string) $guruDefault === (string) $t->id ? 'selected' : '' }}>
                                        {{ $t->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <p class="ks-hint">{{ $isEdit
                            ? 'Kosongkan untuk mempertahankan guru pengampu saat ini.'
                            : 'Opsional — admin/panitia dapat menugaskan kartu ke guru pengampu.' }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Bagian 2: Judul --}}
            <div class="ks-form-section">
                <div class="ks-section-title"><i class="ri ri-article-line"></i>Judul Kartu Soal</div>

                <div class="mb-3">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-ink-muted" for="judul">
                            Judul Kartu Soal <span class="ks-req">*</span>
                        </label>
                        <span class="ks-count"><span id="judulCount">0</span>/150</span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-stretch gap-2">
                        <div class="relative min-w-[240px] flex-1">
                            <i class="ri ri-edit-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-primary-600 dark:text-primary-400"></i>
                            <input type="text" class="{{ $inp }} pl-9" name="judul" id="judul" value="{{ $kartu->judul ?? '' }}" maxlength="150" placeholder="Contoh: Kisi-kisi PAS Matematika Kelas 11 Ganjil" required>
                        </div>
                        <button type="button" class="{{ $btnGhost }} border-primary-300 text-primary-600 hover:bg-primary-50 dark:border-primary-800 dark:text-primary-400 dark:hover:bg-primary-950/30" id="btnAutoJudul" title="Buat judul otomatis dari mapel &amp; tingkat">
                            <i class="ri ri-magic-line"></i> Buat Otomatis
                        </button>
                    </div>
                    <p class="ks-hint">Judul dipakai sebagai nama paket saat kisi-kisi dikloning ke bank soal.</p>
                </div>
            </div>

            {{-- Footer aksi --}}
            <div class="ks-form-foot">
                <p class="ks-hint">Kolom bertanda <span class="ks-req">*</span> wajib diisi.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $isEdit ? route('cbt.kartu_soal.show', ['id' => $kartu->id, 'view' => 'html']) : route('cbt.kartu_soal.index') }}" class="{{ $btnGhost }}">
                        <i class="ri ri-close-line"></i> Batal
                    </a>
                    <button type="submit" class="{{ $btnPrimary }} px-4" id="btnSave">
                        <span class="hidden h-3 w-3 animate-spin rounded-full border-2 border-white/40 border-t-white" id="saveSpinner"></span>
                        <i class="ri ri-check-line" id="saveIcon"></i>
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

    var PERIODE_SINGKAT = @json($periodeLabel ?? '');

    function keRomawiKelas(nilai) {
        var peta = {1:'I',2:'II',3:'III',4:'IV',5:'V',6:'VI',7:'VII',8:'VIII',9:'IX',10:'X',11:'XI',12:'XII'};
        var n = parseInt(nilai, 10);
        return peta[n] || String(nilai);
    }

    document.getElementById('btnAutoJudul').addEventListener('click', function () {
        var mapelOpsi = document.getElementById('subject_id').selectedOptions[0];
        var mapelText = mapelOpsi.textContent.trim();
        var mapelKode = (mapelOpsi.dataset.code || '').trim();
        var mapel = mapelKode || (mapelText !== 'Pilih Mapel (Opsional)...' ? mapelText : '');
        var kelas = document.getElementById('level').value;
        var kodeOpsi = document.getElementById('exam_type_id').selectedOptions[0];
        var kode = (kodeOpsi && kodeOpsi.dataset.code) ? kodeOpsi.dataset.code.trim() : '';

        var ujianMapel = [kode, mapel].filter(function (v) { return v !== ''; }).join('_');

        var bagian = ['Kartu Soal'];
        if (ujianMapel) bagian.push(ujianMapel);
        if (kelas) bagian.push('Kelas ' + keRomawiKelas(kelas));

        var hasil = bagian.join(' ');
        if (PERIODE_SINGKAT) hasil += ' (' + PERIODE_SINGKAT + ')';
        judul.value = hasil;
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
