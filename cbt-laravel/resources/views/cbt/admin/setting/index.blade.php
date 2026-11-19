@extends('layouts.cbt_admin')
@section('title', 'Pengaturan Aplikasi & Sekolah')
@section('page-title', 'Pengaturan Aplikasi & Sekolah')
@section('page-icon', 'bi-gear-fill')
@section('page-subtitle', 'Konfigurasi profil sekolah, pejabat penanggung jawab, logo kop, dan periode aktif CBT')

@section('content')
<div x-data="{ activeTab:'identitas' }">


{{-- ── Tab nav ───────────────────────────────────────────────────────────────── --}}
<div class="cbt-card mb-0" style="border-radius:var(--card-radius) var(--card-radius) 0 0;border-bottom:none;">
    <div class="cbt-card-header" style="flex-wrap:wrap;gap:.25rem;border-bottom:none;padding-bottom:0;">
        <span class="cbt-badge cbt-badge-success">
            <i class="bi bi-shield-check"></i> NPSN: {{ $setting->npsn ?? '69772544' }}
        </span>
    </div>
    <div class="cbt-card-body py-2 px-3">
        <div class="flex flex-wrap border-b" style="gap:.25rem;">
            @foreach ([
                ['key'=>'identitas','label'=>'Identitas Sekolah & Aplikasi','icon'=>'bi-building'],
                ['key'=>'pejabat','label'=>'Kepala Sekolah & Proktor','icon'=>'bi-person-badge'],
                ['key'=>'periode','label'=>'Tahun & Semester Aktif','icon'=>'bi-calendar-check'],
                ['key'=>'banksoal','label'=>'Deadline Bank Soal','icon'=>'bi-alarm'],
                ['key'=>'aset','label'=>'Logo, Kop & Stempel','icon'=>'bi-image'],
            ] as $tab)
            <button type="button" @click="activeTab='{{ $tab['key'] }}'"
                    class="btn btn-sm inline-flex items-center gap-1.5 pb-2 px-3 rounded-none"
                    :class="activeTab==='{{ $tab['key'] }}' ? 'font-bold' : 'text-slate-500'"
                    :style="activeTab==='{{ $tab['key'] }}' ? 'border-bottom:2px solid var(--cbt-blue-light);color:var(--cbt-blue);' : 'border-bottom:2px solid transparent;'">
                <i class="bi {{ $tab['icon'] }}"></i>
                <span style="font-size:.78rem;">{{ $tab['label'] }}</span>
            </button>
            @endforeach
        </div>
    </div>
</div>

<form method="POST" action="{{ route('cbt.admin.setting.update') }}" enctype="multipart/form-data">
@csrf

{{-- ── TAB 1: IDENTITAS ─────────────────────────────────────────────────────── --}}
<div x-show="activeTab==='identitas'" class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-building"></i> Identitas Sekolah &amp; Aplikasi</h4>
    </div>
    <div class="cbt-card-body">
        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 md:col-span-6">
                <label for="app_name" class="form-label">Nama Aplikasi Ujian <span class="text-danger">*</span></label>
                <input id="app_name" type="text" name="app_name" value="{{ old('app_name', $setting->app_name) }}" required class="form-control">
            </div>
            <div class="col-span-12 md:col-span-6">
                <label for="school_name" class="form-label">Nama Resmi Sekolah <span class="text-danger">*</span></label>
                <input id="school_name" type="text" name="school_name" value="{{ old('school_name', $setting->school_name) }}" required class="form-control">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="npsn" class="form-label">NPSN</label>
                <input id="npsn" type="text" name="npsn" value="{{ old('npsn', $setting->npsn) }}" class="form-control font-mono">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="nss" class="form-label">NSS / Kode Sekolah</label>
                <input id="nss" type="text" name="nss" value="{{ old('nss', $setting->nss) }}" class="form-control font-mono">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="jenjang" class="form-label">Jenjang Pendidikan</label>
                <select id="jenjang" name="jenjang" class="form-select">
                    <option value="SMA" {{ $setting->jenjang == 'SMA' ? 'selected':'' }}>SMA</option>
                    <option value="SMK" {{ $setting->jenjang == 'SMK' ? 'selected':'' }}>SMK</option>
                    <option value="MA"  {{ $setting->jenjang == 'MA'  ? 'selected':'' }}>MA</option>
                    <option value="SMP" {{ $setting->jenjang == 'SMP' ? 'selected':'' }}>SMP / MTs</option>
                </select>
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="email" class="form-label">Email Sekolah</label>
                <input id="email" type="email" name="email" value="{{ old('email', $setting->email) }}" class="form-control">
            </div>
            <div class="col-span-12 md:col-span-6">
                <label for="website" class="form-label">Website Resmi</label>
                <input id="website" type="text" name="website" value="{{ old('website', $setting->website) }}" class="form-control">
            </div>
            <div class="col-span-12 md:col-span-6">
                <label for="phone" class="form-label">Nomor Telepon</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone', $setting->phone) }}" class="form-control">
            </div>
            <div class="col-span-12">
                <label for="address" class="form-label">Alamat Jalan</label>
                <textarea id="address" name="address" rows="2" class="form-control">{{ old('address', $setting->address) }}</textarea>
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="village" class="form-label">Desa / Kelurahan</label>
                <input id="village" type="text" name="village" value="{{ old('village', $setting->village) }}" class="form-control">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="district" class="form-label">Kecamatan</label>
                <input id="district" type="text" name="district" value="{{ old('district', $setting->district) }}" class="form-control">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="city" class="form-label">Kota / Kabupaten</label>
                <input id="city" type="text" name="city" value="{{ old('city', $setting->city) }}" class="form-control">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="province" class="form-label">Provinsi</label>
                <input id="province" type="text" name="province" value="{{ old('province', $setting->province) }}" class="form-control">
            </div>
        </div>
    </div>
</div>

{{-- ── TAB 2: PEJABAT ────────────────────────────────────────────────────────── --}}
<div x-show="activeTab==='pejabat'" x-cloak class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-person-badge"></i> Kepala Sekolah &amp; Proktor Utama</h4>
    </div>
    <div class="cbt-card-body">
        <div class="grid grid-cols-12 gap-6">
            {{-- Kepala Sekolah --}}
            <div class="col-span-12 md:col-span-6">
                <div class="rounded p-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="rounded flex items-center justify-center"
                             style="width:32px;height:32px;background:#dbeafe;color:#1d4ed8;font-size:.9rem;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <span class="font-bold text-slate-700 inline-flex items-center gap-1" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;">
                            Kepala Sekolah
                        </span>
                    </div>
                    <div class="mb-3">
                        <label for="headmaster_name" class="form-label">Nama Lengkap &amp; Gelar</label>
                        <input id="headmaster_name" type="text" name="headmaster_name" value="{{ old('headmaster_name', $setting->headmaster_name) }}" class="form-control bg-white">
                    </div>
                    <div>
                        <label for="headmaster_nip" class="form-label">NIP Kepala Sekolah</label>
                        <input id="headmaster_nip" type="text" name="headmaster_nip" value="{{ old('headmaster_nip', $setting->headmaster_nip) }}" class="form-control font-mono bg-white">
                    </div>
                </div>
            </div>

            {{-- Proktor Utama --}}
            <div class="col-span-12 md:col-span-6">
                <div class="rounded p-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                    <div class="flex items-center gap-2 mb-3">
                        <div class="rounded flex items-center justify-center"
                             style="width:32px;height:32px;background:#ede9fe;color:#7c3aed;font-size:.9rem;">
                            <i class="bi bi-person-gear"></i>
                        </div>
                        <span class="font-bold text-slate-700 inline-flex items-center gap-1" style="font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;">
                            Proktor Utama CBT
                        </span>
                    </div>
                    <div class="mb-3">
                        <label for="proctor_name" class="form-label">Nama Lengkap Proktor</label>
                        <input id="proctor_name" type="text" name="proctor_name" value="{{ old('proctor_name', $setting->proctor_name) }}" class="form-control bg-white">
                    </div>
                    <div>
                        <label for="proctor_nip" class="form-label">NIP Proktor</label>
                        <input id="proctor_nip" type="text" name="proctor_nip" value="{{ old('proctor_nip', $setting->proctor_nip) }}" class="form-control font-mono bg-white">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── TAB 3: PERIODE ─────────────────────────────────────────────────────────── --}}
<div x-show="activeTab==='periode'" x-cloak class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-calendar-check"></i> Tahun &amp; Semester Aktif</h4>
    </div>
    <div class="cbt-card-body">
        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 md:col-span-6">
                <label for="academic_year_id" class="form-label">Tahun Pelajaran Aktif</label>
                <select id="academic_year_id" name="academic_year_id" class="form-select">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" {{ ($setting->academic_year_id == $year->id || $year->is_active) ? 'selected':'' }}>
                            {{ $year->year }} — {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Mengatur filter dan alokasi ujian pada periode tahun terpilih.</div>
            </div>
            <div class="col-span-12 md:col-span-6">
                <label for="academic_semester_id" class="form-label">Semester Aktif</label>
                <select id="academic_semester_id" name="academic_semester_id" class="form-select">
                    @foreach ($academicSemesters as $semester)
                        <option value="{{ $semester->id }}" {{ ($setting->academic_semester_id == $semester->id || $semester->is_active) ? 'selected':'' }}>
                            {{ ucfirst($semester->semester) }} ({{ $semester->academicYear?->year }}) {{ $semester->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Semester ganjil atau genap untuk penyelenggaraan ujian saat ini.</div>
            </div>
        </div>
    </div>
</div>

{{-- ── TAB 4: DEADLINE BANK SOAL ────────────────────────────────────────────── --}}
@php
    $deadlineSetting = $setting->deadlineBankSoal();
    $infoDeadline = $setting->infoDeadlineBankSoal();
@endphp
<div x-show="activeTab==='banksoal'" x-cloak class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-alarm"></i> Deadline Pengisian Bank Soal</h4>
    </div>
    <div class="cbt-card-body">
        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 md:col-span-5">
                <label for="ba_waktu" class="form-label">Waktu Aktif Bank Soal</label>
                <input id="ba_waktu" type="datetime-local" name="ba_waktu" class="form-control"
                       value="{{ old('ba_waktu', $deadlineSetting?->format('Y-m-d\TH:i')) }}">
                <div class="form-text">
                    Batas akhir guru mengisi dan mengubah butir soal. Setelah waktu ini lewat,
                    kartu hitung mundur muncul di layar Bank Soal dan simpan guru ditolak server.
                    Dibiarkan kosong = tanpa batas.
                </div>
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="ba_aktif" class="form-label">Status Bank Soal</label>
                <select id="ba_aktif" name="ba_aktif" class="form-select">
                    <option value="">— Belum diatur —</option>
                    <option value="1" {{ (int) old('ba_aktif', $setting->ba_aktif ?: 0) === 1 ? 'selected' : '' }}>Aktif</option>
                    <option value="2" {{ (int) old('ba_aktif', $setting->ba_aktif ?: 0) === 2 ? 'selected' : '' }}>Non-Aktif</option>
                </select>
                <div class="form-text">
                    Penanda periode yang sama dengan tabel <code>setting</code> CI4. Yang menahan
                    penulisan guru hanya <strong>Waktu Aktif Bank Soal</strong>.
                </div>
            </div>
            <div class="col-span-12 md:col-span-4">
                <label class="form-label d-block">Status Saat Ini</label>
                @if (! $infoDeadline['has_deadline'])
                    <span class="cbt-badge cbt-badge-secondary"><i class="bi bi-dash-circle"></i> Tidak ada deadline</span>
                @elseif ($infoDeadline['is_expired'])
                    <span class="cbt-badge cbt-badge-danger"><i class="bi bi-lock-fill"></i> Sudah lewat — pengisian guru tertutup</span>
                @else
                    <span class="cbt-badge cbt-badge-success"><i class="bi bi-clock-history"></i> {{ $deadlineSetting->isoFormat('D MMMM Y HH:mm') }} (tinggal {{ intdiv($infoDeadline['sisa_detik'], 86400) }} hari)</span>
                @endif
                <div class="form-text">Berlaku untuk semua guru; admin dan panitia tidak dibatasi.</div>
            </div>
        </div>
    </div>
</div>

{{-- ── TAB 5: ASET ────────────────────────────────────────────────────────────── --}}
<div x-show="activeTab==='aset'" x-cloak class="cbt-card mb-4" style="border-top-left-radius:0;border-top-right-radius:0;">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-image"></i> Logo, Kop &amp; Stempel</h4>
    </div>
    <div class="cbt-card-body">
        <div class="grid grid-cols-12 gap-6">
            @php
                $assets = [
                    ['field'=>'logo_left',      'label'=>'Logo Kiri (Dinas/Provinsi)', 'icon'=>'bi-image'],
                    ['field'=>'logo_right',     'label'=>'Logo Kanan (Sekolah)',      'icon'=>'bi-image'],
                    ['field'=>'stamp',          'label'=>'Stempel Sekolah',            'icon'=>'bi-patch-check'],
                    ['field'=>'signature',     'label'=>'Tanda Tangan Kepala Sekolah', 'icon'=>'bi-pen'],
                ];
            @endphp

            @foreach ($assets as $a)
            <div class="col-span-12 md:col-span-3">
                <div class="rounded p-3 text-center" style="border:1px solid #e2e8f0;">
                    <span class="form-label block mb-2 font-bold text-slate-700" style="font-size:.78rem;">{{ $a['label'] }}</span>
                    <div class="flex items-center justify-center rounded mb-2"
                         style="height:96px;background:#f8fafc;border:2px dashed #cbd5e1;overflow:hidden;">
                        @if ($setting->{$a['field']})
                            <img src="{{ asset($setting->{$a['field']}) }}" style="max-height:80px;object-fit:contain;">
                        @else
                            <i class="bi {{ $a['icon'] }} text-slate-300" style="font-size:2rem;"></i>
                        @endif
                    </div>
                    <label class="btn btn-sm btn-outline-secondary w-full inline-flex items-center justify-center gap-1 cursor-pointer mb-0">
                        <i class="bi bi-upload"></i> Unggah
                        <input type="file" @change="uploadAsset($event, '{{ $a['field'] }}')" class="hidden" accept="image/*">
                    </label>
                </div>
            </div>
            @endforeach

            {{-- Kop surat banner --}}
            <div class="col-span-12 md:col-span-6">
                <div class="rounded p-3 text-center" style="border:1px solid #e2e8f0;">
                    <span class="form-label block mb-2 font-bold text-slate-700" style="font-size:.78rem;">Kop Surat Banner Resmi</span>
                    <div class="flex items-center justify-center rounded mb-2"
                         style="height:96px;background:#f8fafc;border:2px dashed #cbd5e1;overflow:hidden;">
                        @if ($setting->school_header)
                            <img src="{{ asset($setting->school_header) }}" style="max-height:80px;max-width:100%;object-fit:contain;">
                        @else
                            <span class="text-slate-400" style="font-size:.75rem;">Header Kop Dokumen</span>
                        @endif
                    </div>
                    <label class="btn btn-sm btn-outline-secondary w-full inline-flex items-center justify-center gap-1 cursor-pointer mb-0">
                        <i class="bi bi-upload"></i> Unggah Banner Kop
                        <input type="file" @change="uploadAsset($event, 'school_header')" class="hidden" accept="image/*">
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Submit ─────────────────────────────────────────────────────────────────── --}}
<div class="cbt-card mb-4" style="border-top:none;">
    <div class="cbt-card-footer flex justify-end">
        <button type="submit" class="btn btn-primary inline-flex items-center gap-1">
            <i class="bi bi-check2-circle"></i> Simpan Seluruh Pengaturan
        </button>
    </div>
</div>

</form>

</div>{{-- /x-data --}}

@push('scripts')
<script>
async function uploadAsset(event, field) {
    const file = event.target.files[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('field', field);
    formData.append('file', file);
    formData.append('_token', CSRF_HASH);

    try {
        const r = await fetch('{{ route("cbt.admin.setting.upload") }}', { method:'POST', body: formData });
        const d = await r.json();
        if (d.success) { cbtToast('success', 'Berkas '+field+' berhasil diunggah!'); setTimeout(() => location.reload(), 700); }
        else cbtToast('error', 'Gagal: '+(d.message || 'Format tidak didukung'));
    } catch(e) { cbtToast('error', 'Terjadi kesalahan saat mengunggah.'); }
}
</script>
@endpush
@endsection
