@extends('layouts.cbt_admin')

@section('title', 'Pengaturan Aplikasi & Sekolah')
@section('page-title', 'Pengaturan Aplikasi & Sekolah')
@section('page-icon', 'ri-settings-3-fill')
@section('page-subtitle', 'Konfigurasi profil sekolah, pejabat penanggung jawab, logo kop, dan periode aktif CBT')

@php
    // Rute penyimpanan memakai cbt.role:admin, tetapi halamannya boleh dibuka panitia.
    // Tanpa penjagaan, form panitia jadi jebakan: tampak bisa diisi, tersimpan sebagai 403.
    $bolehSimpan = (bool) auth()->user()?->hasRole('admin');

    $deadlineSetting = $setting->deadlineBankSoal();
    $infoDeadline = $setting->infoDeadlineBankSoal();

    $tahunAktif = $academicYears->firstWhere('id', $periodeYear);
    $semesterAktif = $academicSemesters->firstWhere('id', $periodeSemester);

    // Tab dibuka kembali pada pemilik kolom yang gagal validasi supaya pesan kesalahan
    // tidak tersembunyi di balik tab yang tidak aktif.
    $tabAwal = match (true) {
        $errors->has('academic_year_id') || $errors->has('academic_semester_id') => 'periode',
        $errors->has('ba_waktu') || $errors->has('ba_aktif') => 'banksoal',
        $errors->has('gemini_api_key') || $errors->has('gemini_model')
            || $errors->has('telegram_bot_token') || $errors->has('telegram_chat_id') => 'api',
        $errors->has('headmaster_name') || $errors->has('headmaster_nip')
            || $errors->has('proctor_name') || $errors->has('proctor_nip') => 'pejabat',
        default => 'identitas',
    };

    // Kepala sekolah default diambil dari guru berlevel '5': yang namanya cocok
    // dengan setting menang, kalau setting kosong pakai guru kepala sekolah
    // pertama. Nama tersimpan yang tidak cocok guru mana pun dianggap input
    // manual dan dibiarkan apa adanya.
    $kepalaSekolahDefault = $kepalaSekolahs->firstWhere('name', $setting->headmaster_name)
        ?? ($setting->headmaster_name ? null : $kepalaSekolahs->first());

    $nilaiNamaKepala = old('headmaster_name', $setting->headmaster_name ?: $kepalaSekolahDefault?->name);
    $nilaiNipKepala = old('headmaster_nip', $setting->headmaster_nip ?: $kepalaSekolahDefault?->nip);
    $proctorGuru = $guruOptions->firstWhere('name', $setting->proctor_name);

    $tabs = [
        ['key' => 'identitas', 'label' => 'Identitas', 'icon' => 'ri-building-line',
            'judul' => 'Identitas Sekolah', 'ket' => 'Data pokok, kontak, dan alamat sekolah'],
        ['key' => 'pejabat', 'label' => 'Pejabat', 'icon' => 'ri-id-card-line',
            'judul' => 'Kepala Sekolah & Proktor Utama', 'ket' => 'Nama penanggung jawab pada dokumen resmi'],
        ['key' => 'periode', 'label' => 'Periode Aktif', 'icon' => 'ri-calendar-check-line',
            'judul' => 'Tahun Pelajaran & Semester Aktif', 'ket' => 'Menentukan filter dan alokasi ujian'],
        ['key' => 'banksoal', 'label' => 'Deadline Bank Soal', 'icon' => 'ri-alarm-line',
            'judul' => 'Deadline Pengisian Bank Soal', 'ket' => 'Batas waktu guru mengubah butir soal'],
        ['key' => 'aset', 'label' => 'Logo & Kop', 'icon' => 'ri-image-line',
            'judul' => 'Logo, Kop Surat & Stempel', 'ket' => 'Berkas gambar untuk dokumen dan cetak'],
        ['key' => 'api', 'label' => 'Pengaturan API', 'icon' => 'ri-key-2-line',
            'judul' => 'Integrasi API Eksternal', 'ket' => 'Konfigurasi Gemini AI dan Telegram Bot'],
    ];

    $kelasLabel = 'mb-1 block text-xs font-bold uppercase tracking-wider text-ink';
    $kelasBantu = 'mt-1 text-[0.72rem] text-ink-muted';
    // Select periode butuh atribut data-year-id per opsi, jadi ditulis langsung; kelasnya
    // disamakan dengan <x-admin::form-input> agar seluruh kolom form terlihat seragam.
    $kelasDasar = 'w-full rounded-lg border border-line-strong bg-surface py-1.5 pr-7 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $kelasSelect = $kelasDasar . ' pl-3';
    // Versi dengan ikon di kiri: padding kiri dilebarkan supaya teks tidak menumpuk ikon.
    $kelasSelectIkon = $kelasDasar . ' pl-8';
@endphp

@section('content')
<div x-data="{
        activeTab: '{{ $tabAwal }}',

        // Peta id guru → nama/NIP untuk dropdown pejabat. Memilih guru
        // mengisi ulang kedua input teks tanpa menyentuh nilai tersimpan.
        guruMap: @js($guruOptions->mapWithKeys(fn ($g) => [$g->id => ['nama' => $g->name, 'nip' => $g->nip ?? '']])->all()),

        isiPejabat(el, awalan) {
            const g = this.guruMap[el.value];
            if (! g) return;
            el.closest('form').querySelector(`[name='${awalan}_name']`).value = g.nama;
            el.closest('form').querySelector(`[name='${awalan}_nip']`).value = g.nip;
        },

        // `invalid` tidak bubble, jadi didengar lewat capture di <form>: ini
        // satu-satunya cara menangkap submit via Enter yang gagal validasi
        // native — event `submit` tidak pernah terkirim kalau ada kontrol
        // invalid, dan @click tombol hanya menangkap klik, bukan Enter.
        tangkapInvalid(e) {
            const form = e.target.form;
            // Event ini terpanggil per kontrol invalid; selalu buka panel milik
            // yang pertama supaya hasilnya sama dengan jagaKirim.
            const pertama = form.querySelector(':invalid');
            const panel = pertama && [ ...form.querySelectorAll('[data-panel]') ]
                .find((p) => p.contains(pertama));

            if (panel) this.activeTab = panel.dataset.panel;
        },

        // Kontrol `required` yang berada di panel tersembunyi membuat browser menolak
        // submit tanpa pesan apa pun. Buka dulu tab pemilik kolom yang tidak valid.
        jagaKirim(e) {
            const form = e.target.closest('form');
            const panel = [ ...form.querySelectorAll('[data-panel]') ]
                .find((p) => p.querySelector(':invalid'));

            if (! panel) return;

            e.preventDefault();
            this.activeTab = panel.dataset.panel;

            this.$nextTick(() => {
                const salah = form.querySelector(':invalid');
                if (salah) {
                    salah.focus();
                    salah.reportValidity();
                }
            });
        }
     }">

@unless($bolehSimpan)
    <x-admin::card class="mb-3 border-info" padding="p-0">
        <div class="flex items-center gap-2 p-4 text-sm text-ink">
            <i class="ri ri-information-fill text-info-500" aria-hidden="true"></i>
            <span>Anda dapat melihat pengaturan sekolah, tetapi hanya <strong>Administrator</strong> yang dapat mengubah dan menyimpannya.</span>
        </div>
    </x-admin::card>
@endunless

@if ($errors->any())
    <div class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700 dark:border-rose-900/40 dark:bg-rose-950/30 dark:text-rose-300">
        <div class="mb-1 flex items-center gap-1.5 font-bold">
            <i class="ri ri-error-warning-fill" aria-hidden="true"></i> Gagal menyimpan pengaturan:
        </div>
        <ul class="mb-0 list-disc space-y-0.5 pl-5">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ── Navigasi tab ── --}}
<x-admin::card class="mb-3" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
        {{-- Label grup, bukan heading: judul halaman sudah dicetak bar header layout. --}}
        <p class="flex items-center gap-2 text-sm font-bold text-ink-strong">
            <i class="ri ri-equalizer-line text-primary" aria-hidden="true"></i>
            Bagian Pengaturan
        </p>

        <div class="flex flex-wrap items-center gap-2">
            <x-admin::badge variant="secondary" icon="ri-hashtag" title="Nomor Pokok Sekolah Nasional">NPSN {{ $setting->npsn ?: '—' }}</x-admin::badge>
            <x-admin::badge variant="primary" icon="ri-calendar-line">
                {{ $tahunAktif?->year ?? '—' }} · {{ $semesterAktif ? ucfirst($semesterAktif->semester) : '—' }}
            </x-admin::badge>
        </div>
    </div>

    <div class="overflow-x-auto border-t border-line px-3">
        <div class="flex min-w-max gap-1" role="tablist" aria-label="Bagian pengaturan">
            @foreach ($tabs as $tab)
                <button type="button" role="tab"
                        id="tab-{{ $tab['key'] }}"
                        aria-controls="panel-{{ $tab['key'] }}"
                        @click="activeTab = '{{ $tab['key'] }}'"
                        :aria-selected="activeTab === '{{ $tab['key'] }}' ? 'true' : 'false'"
                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-t-lg border-b-2 px-3 pb-2.5 pt-2.5 text-xs transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                        :class="activeTab === '{{ $tab['key'] }}'
                            ? 'border-primary-600 bg-primary-500/10 font-bold text-primary-700 dark:text-primary-300'
                            : 'border-transparent text-ink-muted hover:bg-surface-muted hover:text-ink-strong'">
                    <i class="ri {{ $tab['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>
</x-admin::card>

<form method="POST" action="{{ route('cbt.admin.setting.update') }}" enctype="multipart/form-data"
      x-init="$el.addEventListener('invalid', tangkapInvalid, true)">
    @csrf

    <fieldset @if (! $bolehSimpan) disabled @endif class="m-0 min-w-0 border-0 p-0">

        <x-admin::card class="mb-3" padding="p-0">
            {{-- Judul panel mengikuti tab aktif, jadi kartunya cukup satu. --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface px-4 py-3">
                @foreach ($tabs as $tab)
                    <div x-show="activeTab === '{{ $tab['key'] }}'" class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/15 text-base text-primary-600 dark:text-primary-400">
                            <i class="ri {{ $tab['icon'] }}" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <h6 class="text-sm font-bold text-ink-strong">{{ $tab['judul'] }}</h6>
                            <p class="mt-0.5 text-xs text-ink-muted">{{ $tab['ket'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-4">

                {{-- ── TAB 1: IDENTITAS ── --}}
                <div data-panel="identitas" x-show="activeTab === 'identitas'" x-cloak id="panel-identitas" role="tabpanel" aria-labelledby="tab-identitas">
                    <p class="mb-3 text-xs font-bold uppercase tracking-wider text-ink-muted">Identitas Aplikasi</p>
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-6">
                            <x-admin::form-input name="app_name" label="Nama Aplikasi Ujian" required value="{{ old('app_name', $setting->app_name) }}" placeholder="Nama aplikasi ujian" />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <x-admin::form-input name="school_name" label="Nama Resmi Sekolah" required value="{{ old('school_name', $setting->school_name) }}" placeholder="Nama sekolah" />
                        </div>
                    </div>

                    <p class="mb-3 mt-2 text-xs font-bold uppercase tracking-wider text-ink-muted">Identitas Administratif</p>
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-3">
                            <x-admin::form-input name="npsn" label="NPSN" value="{{ old('npsn', $setting->npsn) }}" placeholder="NPSN" icon="ri ri-hashtag" />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <x-admin::form-input name="nss" label="NSS / Kode Sekolah" value="{{ old('nss', $setting->nss) }}" placeholder="NSS" icon="ri ri-hashtag" />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <x-admin::form-input name="school_code" label="Kode Sekolah" value="{{ old('school_code', $setting->school_code) }}" placeholder="Kode sekolah" icon="ri ri-hashtag" />
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <x-admin::form-input name="jenjang" type="select" label="Jenjang Pendidikan"
                                :options="['SMA' => 'SMA', 'SMK' => 'SMK', 'MA' => 'MA', 'SMP' => 'SMP / MTs']"
                                value="{{ old('jenjang', $setting->jenjang) }}" />
                        </div>
                    </div>

                    <p class="mb-3 mt-2 text-xs font-bold uppercase tracking-wider text-ink-muted">Kontak &amp; Alamat</p>
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-4">
                            <x-admin::form-input name="email" type="email" label="Email Sekolah" value="{{ old('email', $setting->email) }}" placeholder="email@sekolah.sch.id" icon="ri ri-mail-line" />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <x-admin::form-input name="website" label="Website Resmi" value="{{ old('website', $setting->website) }}" placeholder="https://sekolah.sch.id" icon="ri ri-global-line" />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <x-admin::form-input name="phone" label="Nomor Telepon" value="{{ old('phone', $setting->phone) }}" placeholder="08xx-xxxx-xxxx" icon="ri ri-phone-line" />
                        </div>
                        <div class="col-span-12 md:col-span-8">
                            <x-admin::form-input name="address" type="textarea" label="Alamat Jalan" rows="2" value="{{ old('address', $setting->address) }}" placeholder="Jl. ..." />
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <x-admin::form-input name="postal_code" label="Kode Pos" value="{{ old('postal_code', $setting->postal_code) }}" placeholder="Kode pos" icon="ri ri-mail-line" />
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

                {{-- ── TAB 2: PEJABAT ── --}}
                <div data-panel="pejabat" x-show="activeTab === 'pejabat'" x-cloak id="panel-pejabat" role="tabpanel" aria-labelledby="tab-pejabat">
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-6">
                            <div class="rounded-card border border-line bg-surface-muted p-3">
                                <div class="mb-3 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary-500/10 text-primary-600">
                                        <i class="ri ri-user-fill" aria-hidden="true"></i>
                                    </span>
                                    <span class="text-xs font-bold uppercase tracking-wider text-ink">Kepala Sekolah</span>
                                </div>
                                @if ($kepalaSekolahs->isNotEmpty())
                                    <label for="kepala_sekolah_id" class="{{ $kelasLabel }}">Ambil dari Data Guru</label>
                                    <div class="relative mb-3">
                                        <i class="ri ri-user-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                                        <select id="kepala_sekolah_id" class="{{ $kelasSelectIkon }} cursor-pointer" @change="isiPejabat($event.target, 'headmaster')">
                                            <option value="">— Isi manual —</option>
                                            @foreach ($kepalaSekolahs as $ks)
                                                <option value="{{ $ks->id }}" {{ $kepalaSekolahDefault?->id === $ks->id ? 'selected' : '' }}>
                                                    {{ $ks->name }}{{ $ks->nip ? ' — NIP '.$ks->nip : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <x-admin::form-input name="headmaster_name" label="Nama Lengkap & Gelar" value="{{ $nilaiNamaKepala }}" placeholder="Nama lengkap" />
                                <x-admin::form-input name="headmaster_nip" label="NIP Kepala Sekolah" value="{{ $nilaiNipKepala }}" placeholder="NIP" icon="ri ri-hashtag" />
                            </div>
                        </div>

                        <div class="col-span-12 md:col-span-6">
                            <div class="rounded-card border border-line bg-surface-muted p-3">
                                <div class="mb-3 flex items-center gap-2">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-info-500/15 text-info-500">
                                        <i class="ri ri-user-settings-line" aria-hidden="true"></i>
                                    </span>
                                    <span class="text-xs font-bold uppercase tracking-wider text-ink">Proktor Utama CBT</span>
                                </div>
                                @if ($guruOptions->isNotEmpty())
                                    <label for="proctor_guru_id" class="{{ $kelasLabel }}">Ambil dari Data Guru</label>
                                    <div class="relative mb-3">
                                        <i class="ri ri-user-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                                        <select id="proctor_guru_id" class="{{ $kelasSelectIkon }} cursor-pointer" @change="isiPejabat($event.target, 'proctor')">
                                            <option value="">— Pilih guru / isi manual —</option>
                                            @foreach ($guruOptions as $guru)
                                                <option value="{{ $guru->id }}" {{ $proctorGuru?->id === $guru->id ? 'selected' : '' }}>
                                                    {{ $guru->name }}{{ $guru->nip ? ' — NIP '.$guru->nip : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <x-admin::form-input name="proctor_name" label="Nama Lengkap Proktor" value="{{ old('proctor_name', $setting->proctor_name) }}" placeholder="Nama lengkap" />
                                <x-admin::form-input name="proctor_nip" label="NIP Proktor" value="{{ old('proctor_nip', $setting->proctor_nip) }}" placeholder="NIP" icon="ri ri-hashtag" />
                            </div>
                        </div>

                        <div class="col-span-12">
                            <p class="{{ $kelasBantu }}">Nama pejabat dipakai pada kop berita acara, daftar hadir, dan dokumen cetak lainnya.</p>
                        </div>
                    </div>
                </div>

                {{-- ── TAB 3: PERIODE ── --}}
                <div data-panel="periode" x-show="activeTab === 'periode'" x-cloak id="panel-periode" role="tabpanel" aria-labelledby="tab-periode">
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-6">
                            <label for="academic_year_id" class="{{ $kelasLabel }}">Tahun Pelajaran Aktif</label>
                            <select id="academic_year_id" name="academic_year_id" class="{{ $kelasSelect }} cursor-pointer">
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year->id }}" {{ (int) $periodeYear === (int) $year->id ? 'selected' : '' }}>
                                        {{ $year->year }} — {{ $year->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="{{ $kelasBantu }}">Mengatur filter dan alokasi ujian pada periode tahun terpilih.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label for="academic_semester_id" class="{{ $kelasLabel }}">Semester Aktif</label>
                            <select id="academic_semester_id" name="academic_semester_id" class="{{ $kelasSelect }} cursor-pointer">
                                @foreach ($academicSemesters as $semester)
                                    <option value="{{ $semester->id }}" data-year-id="{{ $semester->academic_year_id }}" {{ (int) $periodeSemester === (int) $semester->id ? 'selected' : '' }}>
                                        {{ ucfirst($semester->semester) }} ({{ $semester->academicYear?->year }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="{{ $kelasBantu }}">Semester ganjil atau genap untuk penyelenggaraan ujian saat ini.</p>
                        </div>
                        <div class="col-span-12">
                            <div class="flex flex-wrap items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2">
                                <i class="ri ri-calendar-check-line text-primary" aria-hidden="true"></i>
                                <span class="text-xs text-ink-muted">Periode aktif tersimpan:</span>
                                <x-admin::badge variant="primary">{{ $tahunAktif?->year ?? '—' }} · {{ $semesterAktif ? ucfirst($semesterAktif->semester) : '—' }}</x-admin::badge>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ── TAB 4: DEADLINE BANK SOAL ── --}}
                <div data-panel="banksoal" x-show="activeTab === 'banksoal'" x-cloak id="panel-banksoal" role="tabpanel" aria-labelledby="tab-banksoal">
                    <div class="grid grid-cols-12 gap-3">
                        <div class="col-span-12 md:col-span-5">
                            <x-admin::form-input name="ba_waktu" type="datetime-local" label="Waktu Aktif Bank Soal" value="{{ old('ba_waktu', $deadlineSetting?->format('Y-m-d\TH:i')) }}" placeholder="Pilih waktu" />
                            <p class="{{ $kelasBantu }}">Batas akhir guru mengisi dan mengubah butir soal. Setelah lewat, kartu hitung mundur muncul di layar Bank Soal dan simpan guru ditolak server. Dibiarkan kosong = tanpa batas.</p>
                        </div>
                        <div class="col-span-12 md:col-span-3">
                            <x-admin::form-input name="ba_aktif" type="select" label="Status Bank Soal"
                                :options="['' => '— Belum diatur —', '1' => 'Aktif', '2' => 'Non-Aktif']"
                                value="{{ old('ba_aktif', $setting->ba_aktif ?: '') }}" />
                            <p class="{{ $kelasBantu }}">Penanda periode yang sama dengan tabel <code>setting</code> CI4. Yang menahan penulisan guru hanya <strong>Waktu Aktif Bank Soal</strong>.</p>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $kelasLabel }}">Status Saat Ini</label>
                            @if (! $infoDeadline['has_deadline'])
                                <x-admin::badge variant="secondary" size="sm" icon="ri ri-indeterminate-circle-line">Tidak ada deadline</x-admin::badge>
                            @elseif ($infoDeadline['is_expired'])
                                <x-admin::badge variant="danger" size="sm" icon="ri ri-lock-fill">Sudah lewat — pengisian guru tertutup</x-admin::badge>
                            @else
                                <x-admin::badge variant="success" size="sm" icon="ri ri-history-line">{{ $deadlineSetting->isoFormat('D MMMM Y HH:mm') }} (tinggal {{ intdiv($infoDeadline['sisa_detik'], 86400) }} hari)</x-admin::badge>
                            @endif
                            <p class="{{ $kelasBantu }}">Berlaku untuk semua guru; admin dan panitia tidak dibatasi.</p>
                        </div>
                    </div>
                </div>

                {{-- ── TAB 5: ASET ── --}}
                <div data-panel="aset" x-show="activeTab === 'aset'" x-cloak id="panel-aset" role="tabpanel" aria-labelledby="tab-aset">
                    @php
                        $assets = [
                            ['field' => 'logo_left',  'label' => 'Logo Kiri (Dinas/Provinsi)', 'icon' => 'ri-image-line',       'span' => 'md:col-span-3'],
                            ['field' => 'logo_right', 'label' => 'Logo Kanan (Sekolah)',       'icon' => 'ri-image-line',       'span' => 'md:col-span-3'],
                            ['field' => 'stamp',      'label' => 'Stempel Sekolah',            'icon' => 'ri-medal-line', 'span' => 'md:col-span-3'],
                            ['field' => 'signature',  'label' => 'Tanda Tangan Kepala Sekolah', 'icon' => 'ri-edit-line',        'span' => 'md:col-span-3'],
                            ['field' => 'school_header', 'label' => 'Kop Surat Banner Resmi',  'icon' => 'ri-image-line',  'span' => 'md:col-span-12'],
                        ];
                    @endphp

                    <div class="grid grid-cols-12 gap-3">
                        @foreach ($assets as $a)
                            @php $urlAset = $setting->urlBerkas($a['field']); @endphp
                            <div class="col-span-12 {{ $a['span'] }}">
                                <div class="rounded-card border border-line bg-surface-muted p-3 text-center"
                                     x-data="{
                                        src: '{{ $urlAset }}',
                                        unggah: false,
                                        async pilih(e) {
                                            const berkas = e.target.files ? e.target.files[0] : null;
                                            if (! berkas) return;

                                            const data = new FormData();
                                            data.append('field', '{{ $a['field'] }}');
                                            data.append('file', berkas);

                                            this.unggah = true;
                                            try {
                                                const res = await fetch('{{ route('cbt.admin.setting.upload') }}', {
                                                    method: 'POST',
                                                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                                                    body: data,
                                                });
                                                const isi = await res.json().catch(() => ({}));

                                                if (! res.ok) {
                                                    window.cbtToast('error', isi.message || 'Berkas gagal diunggah.');
                                                    return;
                                                }

                                                this.src = isi.path;
                                                window.cbtToast('success', isi.message || 'Berkas berhasil diunggah.');
                                            } catch (err) {
                                                window.cbtToast('error', 'Koneksi terputus saat mengunggah berkas.');
                                            } finally {
                                                this.unggah = false;
                                                e.target.value = '';
                                            }
                                        }
                                     }">
                                    <span class="mb-2 block text-xs font-semibold uppercase tracking-wider text-ink-muted">{{ $a['label'] }}</span>

                                    <div class="mb-2 flex h-24 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed border-line-strong bg-surface">
                                        <img x-show="src" :src="src" alt="{{ $a['label'] }}" class="max-h-20 max-w-full object-contain" x-on:error="src = ''">
                                        <i x-show="! src" class="ri {{ $a['icon'] }} text-2xl text-ink-muted" aria-hidden="true"></i>
                                    </div>

                                    @if ($bolehSimpan)
                                        <label class="inline-flex w-full cursor-pointer items-center justify-center gap-1 rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-strong transition hover:bg-surface-muted focus-within:ring-2 focus-within:ring-primary-500/40">
                                            <i class="ri ri-upload-line" aria-hidden="true"></i>
                                            <span x-show="! unggah">Unggah</span>
                                            <span x-show="unggah">Mengunggah…</span>
                                            <input type="file" class="hidden" accept="image/png,image/jpeg,image/webp" aria-label="Unggah {{ $a['label'] }}" @change="pilih($event)">
                                        </label>
                                    @else
                                        <span class="text-[0.72rem] text-ink-muted">Hanya administrator dapat mengunggah</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p class="{{ $kelasBantu }}">Format PNG/JPG/WebP maksimal 2 MB. Berkas tersimpan langsung ke folder <code>public/uploads/settings</code>.</p>
                </div>

                {{-- ── TAB 6: PENGATURAN API ── --}}
                <div data-panel="api" x-show="activeTab === 'api'" x-cloak id="panel-api" role="tabpanel" aria-labelledby="tab-api">
                    @php
                        $punyaKunciDb = ! empty($setting->gemini_api_key);
                        $punyaKunciEnv = trim((string) config('ai.gemini.api_key', '')) !== '';
                        $modelTerpilih = old('gemini_model', $setting->gemini_model ?: config('ai.gemini.model', 'gemini-3.5-flash-lite'));
                    @endphp
                    <div class="space-y-5">
                        {{-- Gemini AI API --}}
                        <div class="rounded-xl border border-line bg-surface-muted/40 p-4">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2.5">
                                <div>
                                    <h6 class="m-0 flex items-center gap-1.5 text-sm font-bold text-ink-strong">
                                        <i class="ri ri-sparkling-2-line text-blue-600"></i> Gemini AI API
                                    </h6>
                                    <p class="mt-0.5 text-xs text-ink-muted">Digunakan oleh Soal Generator AI dan Asisten Penilaian Esai.</p>
                                </div>
                                @if ($punyaKunciDb)
                                    <x-admin::badge variant="success" size="sm" icon="ri ri-shield-check-line">Tersimpan di Pengaturan</x-admin::badge>
                                @elseif ($punyaKunciEnv)
                                    <x-admin::badge variant="primary" size="sm" icon="ri ri-terminal-box-line">Menggunakan .env</x-admin::badge>
                                @else
                                    <x-admin::badge variant="warning" size="sm" icon="ri ri-alert-line">Belum diatur</x-admin::badge>
                                @endif
                            </div>

                            <div class="grid grid-cols-12 gap-3">
                                <div class="col-span-12 md:col-span-7">
                                    <label class="{{ $kelasLabel }}" for="gemini_api_key">Gemini API Key</label>
                                    <div class="relative">
                                        <i class="ri ri-key-2-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                                        <input type="password" id="gemini_api_key" name="gemini_api_key" autocomplete="new-password"
                                               placeholder="{{ $punyaKunciDb ? 'Biarkan kosong untuk mempertahankan kunci tersimpan' : 'Masukkan API Key Gemini (AIza...)' }}"
                                               class="{{ $kelasSelectIkon }} font-mono">
                                    </div>
                                    <p class="{{ $kelasBantu }}">Disimpan terenkripsi di database. Jika kosong, sistem memakai <code>AI_GEMINI_API_KEY</code> dari <code>.env</code>.</p>
                                    @if ($punyaKunciDb && $bolehSimpan)
                                        <label class="mt-1.5 inline-flex cursor-pointer items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400">
                                            <input type="checkbox" name="clear_gemini_api_key" value="1" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-rose-600">
                                            Hapus kunci API tersimpan
                                        </label>
                                    @endif
                                </div>

                                <div class="col-span-12 md:col-span-5">
                                    <label class="{{ $kelasLabel }}" for="gemini_model">Model Default Gemini</label>
                                    <div class="relative">
                                        <i class="ri ri-cpu-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                                        <select id="gemini_model" name="gemini_model" class="{{ $kelasSelectIkon }} cursor-pointer">
                                            <option value="gemini-3.5-flash-lite" @selected($modelTerpilih === 'gemini-3.5-flash-lite')>gemini-3.5-flash-lite (Disarankan · Cepat &amp; Hemat)</option>
                                            <option value="gemini-3.5-flash" @selected($modelTerpilih === 'gemini-3.5-flash')>gemini-3.5-flash (Seimbang &amp; Cerdas)</option>
                                            <option value="gemini-2.5-flash" @selected($modelTerpilih === 'gemini-2.5-flash')>gemini-2.5-flash (Legacy)</option>
                                            <option value="gemini-2.5-flash-lite" @selected($modelTerpilih === 'gemini-2.5-flash-lite')>gemini-2.5-flash-lite (Legacy)</option>
                                            <option value="gemini-2.0-flash" @selected($modelTerpilih === 'gemini-2.0-flash')>gemini-2.0-flash (Legacy)</option>
                                        </select>
                                    </div>
                                    @if ($bolehSimpan)
                                        <div class="mt-2">
                                            <x-admin::button type="button" variant="outline" size="sm" icon="ri ri-plug-line" id="btn-test-gemini">
                                                Tes Koneksi Gemini
                                            </x-admin::button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Telegram Bot API --}}
                        <div class="rounded-xl border border-line bg-surface-muted/40 p-4">
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2.5">
                                <div>
                                    <h6 class="m-0 flex items-center gap-1.5 text-sm font-bold text-ink-strong">
                                        <i class="ri ri-telegram-line text-sky-600"></i> Telegram Bot API
                                    </h6>
                                    <p class="mt-0.5 text-xs text-ink-muted">Untuk notifikasi otomatis dan pengiriman laporan harian ujian.</p>
                                </div>
                                @if ($bolehSimpan)
                                    <x-admin::button type="button" variant="outline" size="sm" icon="ri ri-send-plane-line" id="btn-test-telegram">
                                        Tes Kirim Telegram
                                    </x-admin::button>
                                @endif
                            </div>

                            <div class="grid grid-cols-12 gap-3">
                                <div class="col-span-12 md:col-span-6">
                                    <x-admin::form-input name="telegram_bot_token" label="Telegram Bot Token" icon="ri-robot-line"
                                        placeholder="123456789:AA..."
                                        value="{{ old('telegram_bot_token', $setting->telegram_bot_token) }}" />
                                </div>
                                <div class="col-span-12 md:col-span-6">
                                    <x-admin::form-input name="telegram_chat_id" label="Telegram Chat ID" icon="ri-chat-3-line"
                                        placeholder="-1001234567890"
                                        value="{{ old('telegram_chat_id', $setting->telegram_chat_id) }}" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </x-admin::card>

        @if ($bolehSimpan)
            <div class="sticky bottom-0 z-10">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-surface px-4 py-3 shadow-card">
                    <p class="text-xs text-ink-muted">
                        <i class="ri ri-information-line mr-1" aria-hidden="true"></i>
                        Perubahan langsung berlaku untuk seluruh pengguna setelah disimpan.
                    </p>
                    <x-admin::button variant="primary" size="md" icon="ri ri-checkbox-circle-line" type="submit" @click="jagaKirim($event)">
                        Simpan Pengaturan
                    </x-admin::button>
                </div>
            </div>
        @endif

    </fieldset>
</form>

</div>{{-- /x-data --}}

@push('scripts')
<script>
    // Pasangan tahun–semester wajib selaras (PeriodeSelaras): saat tahun berubah,
    // pilihan semester dipindahkan ke semester ganjil tahun tersebut.
    (function () {
        const yearSel = document.getElementById('academic_year_id');
        const semSel = document.getElementById('academic_semester_id');

        if (! yearSel || ! semSel) return;

        yearSel.addEventListener('change', function () {
            const tahunId = this.value;
            if (! tahunId) return;

            const opsi = Array.from(semSel.options).find(function (o) {
                return o.value !== '' && o.dataset.yearId === tahunId;
            });

            if (opsi) semSel.value = opsi.value;
        });
    })();

    (function () {
        const btnGemini = document.getElementById('btn-test-gemini');
        if (btnGemini) {
            btnGemini.addEventListener('click', async function () {
                const key = (document.getElementById('gemini_api_key')?.value || '').trim();
                btnGemini.disabled = true;
                try {
                    const r = await fetch('{{ route("cbt.admin.setting.gemini_test") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_HASH,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ gemini_api_key: key || null })
                    });
                    const d = await r.json();
                    cbtToast(r.ok && d.success ? 'success' : 'error', d.message || 'Gagal menguji koneksi Gemini.');
                } catch (e) {
                    cbtToast('error', 'Gagal menguji koneksi Gemini: ' + e.message);
                } finally {
                    btnGemini.disabled = false;
                }
            });
        }

        const btnTelegram = document.getElementById('btn-test-telegram');
        if (btnTelegram) {
            btnTelegram.addEventListener('click', async function () {
                btnTelegram.disabled = true;
                try {
                    const r = await fetch('{{ route("cbt.admin.setting.telegram_test") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': CSRF_HASH,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({})
                    });
                    const d = await r.json();
                    cbtToast(r.ok && d.success ? 'success' : 'error', d.message || 'Gagal mengirim pesan tes Telegram.');
                } catch (e) {
                    cbtToast('error', 'Gagal mengirim pesan tes Telegram: ' + e.message);
                } finally {
                    btnTelegram.disabled = false;
                }
            });
        }
    })();
</script>
@endpush
@endsection
