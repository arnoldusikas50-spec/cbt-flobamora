@extends('layouts.cbt_admin')
@section('title', 'Pengaturan Aplikasi & Sekolah')
@section('page-title', 'Pengaturan Aplikasi & Sekolah')
@section('page-icon', 'bi-gear-fill')
@section('page-subtitle', 'Konfigurasi profil sekolah, pejabat penanggung jawab, logo kop, dan periode aktif CBT')

@section('content')
<div x-data="{ activeTab:'identitas' }">

{{-- ── Tab nav ── --}}
<x-admin::card class="mb-0 rounded-b-none border-b-0" padding="p-0">
    <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3 font-semibold flex-wrap">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
            <i class="bi bi-gear-fill text-primary"></i> Pengaturan Aplikasi &amp; Sekolah
        </h4>
        <x-admin::badge variant="success">
            <i class="bi bi-shield-check"></i> NPSN: {{ $setting->npsn ?? '69772544' }}
        </x-admin::badge>
    </div>
    <div class="px-4 pt-2">
        <div class="flex flex-wrap gap-1 border-b border-line">
            @foreach ([
                ['key'=>'identitas','label'=>'Identitas Sekolah & Aplikasi','icon'=>'bi-building'],
                ['key'=>'pejabat','label'=>'Kepala Sekolah & Proktor','icon'=>'bi-person-badge'],
                ['key'=>'periode','label'=>'Tahun & Semester Aktif','icon'=>'bi-calendar-check'],
                ['key'=>'banksoal','label'=>'Deadline Bank Soal','icon'=>'bi-alarm'],
                ['key'=>'aset','label'=>'Logo, Kop & Stempel','icon'=>'bi-image'],
            ] as $tab)
            <button type="button" @click="activeTab='{{ $tab['key'] }}'"
                    class="inline-flex items-center gap-1.5 pb-2.5 pt-1 px-3 text-xs rounded-none border-b-2 transition"
                    :class="activeTab==='{{ $tab['key'] }}' ? 'font-bold text-primary border-primary' : 'text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 border-transparent'">
                <i class="bi {{ $tab['icon'] }}"></i>
                <span>{{ $tab['label'] }}</span>
            </button>
            @endforeach
        </div>
    </div>
</x-admin::card>

<form method="POST" action="{{ route('cbt.admin.setting.update') }}" enctype="multipart/form-data">
@csrf

{{-- ── TAB 1: IDENTITAS ── --}}
<x-admin::card x-show="activeTab==='identitas'" class="mb-5 rounded-t-none" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-building mr-1"></i> Identitas Sekolah &amp; Aplikasi</h4>
    </div>
    <div class="p-4">
        <div class="grid grid-cols-12 gap-3">
            <div class="col-span-12 md:col-span-6">
                <x-admin::form-input name="app_name" label="Nama Aplikasi Ujian" required value="{{ old('app_name', $setting->app_name) }}" placeholder="Nama aplikasi ujian" />
            </div>
            <div class="col-span-12 md:col-span-6">
                <x-admin::form-input name="school_name" label="Nama Resmi Sekolah" required value="{{ old('school_name', $setting->school_name) }}" placeholder="Nama sekolah" />
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="npsn" label="NPSN" value="{{ old('npsn', $setting->npsn) }}" placeholder="NPSN" icon="bi bi-hash" />
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="nss" label="NSS / Kode Sekolah" value="{{ old('nss', $setting->nss) }}" placeholder="NSS" icon="bi bi-hash" />
            </div>
            <div class="col-span-12 md:col-span-3">
                <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1 block uppercase tracking-wider">Jenjang Pendidikan</label>
                <select id="jenjang" name="jenjang" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    <option value="SMA" {{ $setting->jenjang == 'SMA' ? 'selected':'' }}>SMA</option>
                    <option value="SMK" {{ $setting->jenjang == 'SMK' ? 'selected':'' }}>SMK</option>
                    <option value="MA"  {{ $setting->jenjang == 'MA'  ? 'selected':'' }}>MA</option>
                    <option value="SMP" {{ $setting->jenjang == 'SMP' ? 'selected':'' }}>SMP / MTs</option>
                </select>
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="email" type="email" label="Email Sekolah" value="{{ old('email', $setting->email) }}" placeholder="email@sekolah.sch.id" icon="bi bi-envelope" />
            </div>
            <div class="col-span-12 md:col-span-6">
                <x-admin::form-input name="website" label="Website Resmi" value="{{ old('website', $setting->website) }}" placeholder="https://sekolah.sch.id" icon="bi bi-globe" />
            </div>
            <div class="col-span-12 md:col-span-6">
                <x-admin::form-input name="phone" label="Nomor Telepon" value="{{ old('phone', $setting->phone) }}" placeholder="08xx-xxxx-xxxx" icon="bi bi-telephone" />
            </div>
            <div class="col-span-12">
                <x-admin::form-input name="address" type="textarea" label="Alamat Jalan" rows="2" value="{{ old('address', $setting->address) }}" placeholder="Jl. ..." />
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="village" label="Desa / Kelurahan" value="{{ old('village', $setting->village) }}" placeholder="Desa/Kelurahan" />
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="district" label="Kecamatan" value="{{ old('district', $setting->district) }}" placeholder="Kecamatan" />
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="city" label="Kota / Kabupaten" value="{{ old('city', $setting->city) }}" placeholder="Kota/Kabupaten" />
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="province" label="Provinsi" value="{{ old('province', $setting->province) }}" placeholder="Provinsi" />
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── TAB 2: PEJABAT ── --}}
<x-admin::card x-show="activeTab==='pejabat'" x-cloak class="mb-5 rounded-t-none" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-person-badge mr-1"></i> Kepala Sekolah &amp; Proktor Utama</h4>
    </div>
    <div class="p-4">
        <div class="grid grid-cols-12 gap-3">
            {{-- Kepala Sekolah ── --}}
            <div class="col-span-12 md:col-span-6">
                <div class="rounded-xl p-3 mb-3 border border-line bg-slate-50/60 dark:bg-slate-850/60">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="rounded flex items-center justify-center w-8 h-8 bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400">
                            <i class="bi bi-person-fill text-xs"></i>
                        </div>
                        <span class="font-bold text-slate-700 dark:text-slate-300 text-xs uppercase tracking-wider inline-flex items-center gap-1">Kepala Sekolah</span>
                    </div>
                    <x-admin::form-input name="headmaster_name" label="Nama Lengkap &amp; Gelar" value="{{ old('headmaster_name', $setting->headmaster_name) }}" placeholder="Nama lengkap" />
                    <x-admin::form-input name="headmaster_nip" label="NIP Kepala Sekolah" value="{{ old('headmaster_nip', $setting->headmaster_nip) }}" placeholder="NIP" icon="bi bi-hash" />
                </div>
            </div>

            {{-- Proktor Utama ── --}}
            <div class="col-span-12 md:col-span-6">
                <div class="rounded-xl p-3 mb-3 border border-line bg-slate-50/60 dark:bg-slate-850/60">
                    <div class="flex items-center gap-2 mb-2">
                        <div class="rounded flex items-center justify-center w-8 h-8 bg-violet-50 dark:bg-violet-950/40 text-violet-600 dark:text-violet-400">
                            <i class="bi bi-person-gear text-xs"></i>
                        </div>
                        <span class="font-bold text-slate-700 dark:text-slate-300 text-xs uppercase tracking-wider inline-flex items-center gap-1">Proktor Utama CBT</span>
                    </div>
                    <x-admin::form-input name="proctor_name" label="Nama Lengkap Proktor" value="{{ old('proctor_name', $setting->proctor_name) }}" placeholder="Nama lengkap" />
                    <x-admin::form-input name="proctor_nip" label="NIP Proktor" value="{{ old('proctor_nip', $setting->proctor_nip) }}" placeholder="NIP" icon="bi bi-hash" />
                </div>
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── TAB 3: PERIODE ── --}}
<x-admin::card x-show="activeTab==='periode'" x-cloak class="mb-5 rounded-t-none" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-calendar-check mr-1"></i> Tahun &amp; Semester Aktif</h4>
    </div>
    <div class="p-4">
        <div class="grid grid-cols-12 gap-3">
            <div class="col-span-12 md:col-span-6">
                <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1 block uppercase tracking-wider">Tahun Pelajaran Aktif</label>
                <select id="academic_year_id" name="academic_year_id" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" {{ ($setting->academic_year_id == $year->id || $year->is_active) ? 'selected':'' }}>
                            {{ $year->year }} — {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[0.72rem] text-slate-400 mt-1">Mengatur filter dan alokasi ujian pada periode tahun terpilih.</p>
            </div>
            <div class="col-span-12 md:col-span-6">
                <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1 block uppercase tracking-wider">Semester Aktif</label>
                <select id="academic_semester_id" name="academic_semester_id" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    @foreach ($academicSemesters as $semester)
                        <option value="{{ $semester->id }}" {{ ($setting->academic_semester_id == $semester->id || $semester->is_active) ? 'selected':'' }}>
                            {{ ucfirst($semester->semester) }} ({{ $semester->academicYear?->year }}) {{ $semester->is_active ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[0.72rem] text-slate-400 mt-1">Semester ganjil atau genap untuk penyelenggaraan ujian saat ini.</p>
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── TAB 4: DEADLINE BANK SOAL ── --}}
@php
    $deadlineSetting = $setting->deadlineBankSoal();
    $infoDeadline = $setting->infoDeadlineBankSoal();
@endphp
<x-admin::card x-show="activeTab==='banksoal'" x-cloak class="mb-5 rounded-t-none" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-alarm mr-1"></i> Deadline Pengisian Bank Soal</h4>
    </div>
    <div class="p-4">
        <div class="grid grid-cols-12 gap-3">
            <div class="col-span-12 md:col-span-5">
                <x-admin::form-input name="ba_waktu" type="datetime-local" label="Waktu Aktif Bank Soal" value="{{ old('ba_waktu', $deadlineSetting?->format('Y-m-d\TH:i')) }}" placeholder="Pilih waktu" />
                <p class="text-[0.72rem] text-slate-400 mt-1">Batas akhir guru mengisi dan mengubah butir soal. Setelah waktu ini lewat, kartu hitung mundur muncul di layar Bank Soal dan simpan guru ditolak server. Dibiarkan kosong = tanpa batas.</p>
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::form-input name="ba_aktif" type="select" label="Status Bank Soal" :options="['' => '— Belum diatur —', '1' => 'Aktif', '2' => 'Non-Aktif']" value="{{ old('ba_aktif', $setting->ba_aktif ?: 0) }}" />
                <p class="text-[0.72rem] text-slate-400 mt-1">Penanda periode yang sama dengan tabel <code>setting</code> CI4. Yang menahan penulisan guru hanya <strong>Waktu Aktif Bank Soal</strong>.</p>
            </div>
            <div class="col-span-12 md:col-span-4">
                <label class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1 block uppercase tracking-wider">Status Saat Ini</label>
                @if (! $infoDeadline['has_deadline'])
                    <x-admin::badge variant="secondary" size="sm" icon="bi bi-dash-circle">Tidak ada deadline</x-admin::badge>
                @elseif ($infoDeadline['is_expired'])
                    <x-admin::badge variant="danger" size="sm" icon="bi bi-lock-fill">Sudah lewat — pengisian guru tertutup</x-admin::badge>
                @else
                    <x-admin::badge variant="success" size="sm" icon="bi bi-clock-history">{{ $deadlineSetting->isoFormat('D MMMM Y HH:mm') }} (tinggal {{ intdiv($infoDeadline['sisa_detik'], 86400) }} hari)</x-admin::badge>
                @endif
                <p class="text-[0.72rem] text-slate-400 mt-1">Berlaku untuk semua guru; admin dan panitia tidak dibatasi.</p>
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── TAB 5: ASET ── --}}
<x-admin::card x-show="activeTab==='aset'" x-cloak class="mb-5 rounded-t-none" padding="p-0">
    <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
        <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100"><i class="bi bi-image mr-1"></i> Logo, Kop &amp; Stempel</h4>
    </div>
    <div class="p-4">
        <div class="grid grid-cols-12 gap-3">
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
                <div class="rounded-xl p-3 text-center border border-line bg-slate-50/60 dark:bg-slate-850/60">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 block uppercase tracking-wider">{{ $a['label'] }}</span>
                    <div class="flex items-center justify-center rounded-lg mb-2 border-2 border-dashed border-line bg-surface" style="height:96px;overflow:hidden;">
                        @if ($setting->{$a['field']})
                            <img src="{{ asset($setting->{$a['field']}) }}" style="max-height:80px;object-fit:contain;">
                        @else
                            <i class="bi {{ $a['icon'] }} text-slate-300 dark:text-slate-600" style="font-size:2rem;"></i>
                        @endif
                    </div>
                    <label class="inline-flex w-full items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg border border-line bg-surface text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer mb-0">
                        <i class="bi bi-upload"></i> Unggah
                        <input type="file" @change="uploadAsset($event, '{{ $a['field'] }}')" class="hidden" accept="image/*">
                    </label>
                </div>
            </div>
            @endforeach

            {{-- Kop surat banner ── --}}
            <div class="col-span-12 md:col-span-6">
                <div class="rounded-xl p-3 text-center border border-line bg-slate-50/60 dark:bg-slate-850/60">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2 block uppercase tracking-wider">Kop Surat Banner Resmi</span>
                    <div class="flex items-center justify-center rounded-lg mb-2 border-2 border-dashed border-line bg-surface" style="height:96px;overflow:hidden;">
                        @if ($setting->school_header)
                            <img src="{{ asset($setting->school_header) }}" style="max-height:80px;max-width:100%;object-fit:contain;">
                        @else
                            <span class="text-slate-400 text-xs">Header Kop Dokumen</span>
                        @endif
                    </div>
                    <label class="inline-flex w-full items-center justify-center gap-1 px-2.5 py-1.5 rounded-lg border border-line bg-surface text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer mb-0">
                        <i class="bi bi-upload"></i> Unggah Banner Kop
                        <input type="file" @change="uploadAsset($event, 'school_header')" class="hidden" accept="image/*">
                    </label>
                </div>
            </div>
        </div>
    </div>
</x-admin::card>

{{-- ── Submit ── --}}
<div class="mb-5 flex justify-end">
    <x-admin::button variant="primary" size="md" icon="bi bi-check2-circle" type="submit">Simpan Seluruh Pengaturan</x-admin::button>
</div>

</form>

</div>{{-- /x-data --}}

@push('scripts')
<script>
    // Asset upload handler — digabungkan di sini untuk konsistensi
    function uploadAsset(event, fieldName) {
        const file = event.target.files[0];
        if (!file) return;
        const preview = document.querySelector(`[data-preview="${fieldName}"]`);
        if (preview && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => preview.src = e.target.result;
            reader.readAsDataURL(file);
        }
    }
</script>
@endpush
@endsection
