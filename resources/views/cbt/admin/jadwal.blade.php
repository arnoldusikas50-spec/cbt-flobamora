@extends('layouts.cbt_admin')

@section('title', 'Manajemen Jadwal Ujian')
@section('page-title', 'Manajemen Jadwal Ujian')
@section('page-icon', 'bi-calendar3')
@section('page-subtitle')
    <i class="bi bi-calendar-event me-1"></i>{{ $tp_active->year ?? '-' }} &mdash; Semester {{ $smt_active->semester ?? '-' }} &bull; Atur periode, token, aktivasi jadwal, dan pantau durasi pengerjaan
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item active">Jadwal Ujian</li>
@endsection

@section('content')
@php
    $canManage = (bool) ($canManage ?? false);
    $mode      = (string) ($mode ?? '1');
    $type      = (string) ($type ?? '0');
    $filterId  = $filter_id ?? null;
    $now       = now();

    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    //
    // Permukaan & garis memakai token tema (bg-surface, border-line, ink) supaya
    // kotak ini ikut mode gelap tanpa satu pun aturan `dark:` di markup.
    // Hierarki aksi: satu tombol utama (Tambah Jadwal) per layar, sisanya netral.
    $btnDasar  = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-xs transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $btnNetral = $btnDasar.' border border-line bg-surface text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white focus-visible:ring-slate-400';
    $btnUtama  = $btnDasar.' bg-primary text-white hover:opacity-90 focus-visible:ring-primary';
    $btnMerah  = $btnDasar.' bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500';
    $kendali   = 'w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $labelForm = 'mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-400';

    $ikonDasar = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border text-[0.72rem] transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1';
    $ikonKuning = $ikonDasar.' border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-slate-900 focus-visible:ring-amber-400';
    $ikonUngu   = $ikonDasar.' border-violet-200 bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white focus-visible:ring-violet-400';
    $ikonBiru   = $ikonDasar.' border-sky-200 bg-sky-50 text-sky-600 hover:bg-sky-600 hover:text-white focus-visible:ring-sky-400';
    $ikonMerah  = $ikonDasar.' border-red-200 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';

    // ── Nada kode warna jadwal ──────────────────────────────────────────────
    // Satu sumber untuk legenda, titik status di tabel, dan garis aksen kartu
    // grid, supaya warna tidak bisa drif antar-tampilan. Nilai `badge` adalah
    // nama varian <x-admin::badge>, bukan nama kelas mentah.
    $nada = [
        'slate'   => ['dot' => 'text-slate-400',   'badge' => 'secondary', 'aksen' => 'bg-slate-400',   'nama' => 'Tidak aktif'],
        'primary' => ['dot' => 'text-primary-600', 'badge' => 'primary',   'aksen' => 'bg-primary-500', 'nama' => 'Sedang dilaksanakan / Aktif'],
        'sky'     => ['dot' => 'text-sky-500',     'badge' => 'info',      'aksen' => 'bg-sky-500',     'nama' => 'Belum waktu jadwal'],
        'amber'   => ['dot' => 'text-amber-500',   'badge' => 'warning',   'aksen' => 'bg-amber-500',   'nama' => 'Belum ada Siswa Login'],
        'rose'    => ['dot' => 'text-rose-500',    'badge' => 'danger',    'aksen' => 'bg-rose-500',    'nama' => 'Selesai, belum rekap nilai'],
        'emerald' => ['dot' => 'text-emerald-500', 'badge' => 'success',   'aksen' => 'bg-emerald-500', 'nama' => 'Selesai, sudah rekap nilai'],
    ];
    $legenda = ['slate', 'primary', 'sky', 'amber', 'rose', 'emerald'];

    // Status dihitung dari kolom nyata (status, jendela waktu, jumlah attempt &
    // hasil) — bukan atribut runtime yang dipasang controller.
    $nadaJadwal = function ($s) use ($now) {
        if ($s->status !== 'active') {
            return ['nada' => 'slate', 'teks' => 'Tidak aktif'];
        }
        if ($now->lt($s->start_time)) {
            return ['nada' => 'sky', 'teks' => 'Belum waktu jadwal'];
        }
        if ($now->gt($s->end_time)) {
            if ((int) $s->results_count > 0) {
                return ['nada' => 'emerald', 'teks' => 'Selesai, sudah rekap nilai'];
            }
            if ((int) $s->attempts_count > 0) {
                return ['nada' => 'rose', 'teks' => 'Selesai, belum rekap nilai'];
            }

            return ['nada' => 'amber', 'teks' => 'Belum ada Siswa Login'];
        }
        if ((int) $s->attempts_count > 0) {
            return ['nada' => 'primary', 'teks' => 'Sedang dilaksanakan / Aktif'];
        }

        return ['nada' => 'amber', 'teks' => 'Belum ada Siswa Login'];
    };

    // Dua kantong data untuk Alpine: 'form' untuk prefill modal, 'tampil' untuk
    // isi modal detail — supaya field form tidak ikut terbawa ke payload simpan.
    $schedulesRaw = collect($schedules->items())->map(function ($s) use ($nadaJadwal) {
        $bank   = $s->questionBank;
        $status = $nadaJadwal($s);

        return [
            'form' => [
                'id' => $s->id,
                'title' => $s->title,
                'question_bank_id' => $s->question_bank_id,
                'exam_type_id' => $s->exam_type_id,
                'academic_year_id' => $s->academic_year_id,
                'academic_semester_id' => $s->academic_semester_id,
                'start_time' => $s->start_time?->format('Y-m-d\TH:i'),
                'end_time' => $s->end_time?->format('Y-m-d\TH:i'),
                'duration_minutes' => (int) $s->duration_minutes,
                'jam_ke' => (int) ($s->jam_ke ?? 1),
                'kkm' => $s->kkm !== null ? (float) $s->kkm : null,
                'status' => $s->status,
                'token' => $s->token,
                'require_token' => (bool) $s->require_token,
                'randomize_questions' => (bool) $s->randomize_questions,
                'randomize_options' => (bool) $s->randomize_options,
                'show_results' => (bool) $s->show_results,
                'monitor_pelanggaran' => (bool) $s->monitor_pelanggaran,
                'auto_block_violations' => (bool) $s->auto_block_violations,
                'remedial_max_attempts' => (int) $s->remedial_max_attempts,
            ],
            'tampil' => [
                'judul' => $s->title,
                'jenis' => $s->examType?->name ?? '—',
                'kode' => $bank?->code ?? '—',
                'mulai' => $s->start_time?->format('d/m/Y H:i') ?? '—',
                'sampai' => $s->end_time?->format('d/m/Y H:i') ?? '—',
                'durasi' => (int) $s->duration_minutes,
                'acakSoal' => $s->randomize_questions ? 'Ya' : 'Tidak',
                'acakOpsi' => $s->randomize_options ? 'Ya' : 'Tidak',
                'hasilTampil' => $s->show_results ? 'Ya' : 'Tidak',
                'pelanggaran' => $s->monitor_pelanggaran ? 'Ya' : 'Tidak',
                'tokenLabel' => $s->require_token ? 'Ya' : 'Tidak',
                'tokenValue' => $s->token ?? '',
                'status' => $status['teks'],
                'kkm' => $s->kkm !== null ? (string) (float) $s->kkm : '-',
                'rekap' => (int) $s->results_count > 0 ? 'Sudah' : 'Belum',
                'total' => (int) $s->attempts_count,
            ],
        ];
    })->values();
@endphp

<div class="fade-in-up" x-data="jadwalManager()">

    @unless($canManage)
        <x-admin::card class="mb-4 border-info" padding="p-0">
            <div class="flex items-center gap-2 p-4 text-sm text-ink">
                <i class="bi bi-info-circle-fill text-info-500" aria-hidden="true"></i>
                <span>Anda hanya dapat melihat jadwal. Penambahan, perubahan, dan penghapusan jadwal hanya untuk admin dan panitia.</span>
            </div>
        </x-admin::card>
    @endunless

    {{-- ── Legenda kode warna & bar aksi ─────────────────────────────────── --}}
    <x-admin::card title="Jadwal Penilaian" class="mb-5">
        <x-slot:actions>
            <button type="button" @click="location.reload()" class="{{ $btnNetral }}">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Reload
            </button>
            @if($canManage)
                <button type="button" id="btnBuatJadwal" @click="buat()" class="{{ $btnUtama }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Jadwal
                </button>
            @endif
            <div class="inline-flex overflow-hidden rounded-lg border border-line shadow-xs" role="group" aria-label="Pilihan mode tampilan">
                <a href="{{ request()->fullUrlWithQuery(['mode' => '1']) }}"
                   class="inline-flex items-center px-2.5 py-1.5 text-xs no-underline transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary {{ $mode == '1' ? 'bg-primary text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted' }}"
                   title="Tampilan tabel (daftar)" aria-current="{{ $mode == '1' ? 'true' : 'false' }}">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['mode' => '2']) }}"
                   class="inline-flex items-center border-l border-line px-2.5 py-1.5 text-xs no-underline transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary {{ $mode == '2' ? 'bg-primary text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted' }}"
                   title="Tampilan kartu (grid)" aria-current="{{ $mode == '2' ? 'true' : 'false' }}">
                    <i class="bi bi-grid-fill" aria-hidden="true"></i>
                </a>
            </div>
        </x-slot:actions>

        <div class="p-4 bg-surface-muted/70">
            <p class="mb-2 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-ink-muted">
                <i class="bi bi-palette-fill text-primary" aria-hidden="true"></i>Kode Warna Jadwal
            </p>
            <ul class="grid grid-cols-1 gap-x-6 gap-y-1 text-xs sm:grid-cols-2">
                @foreach ($legenda as $kunci)
                    <li class="flex items-center gap-2">
                        <i class="bi bi-square-fill {{ $nada[$kunci]['dot'] }}" aria-hidden="true"></i>
                        <span class="font-semibold text-ink">{{ $nada[$kunci]['nama'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </x-admin::card>

    {{-- ── Bilah filter & aksi massal ────────────────────────────────────── --}}
    <x-admin::card class="mb-5" padding="p-0">
        <div class="p-4" x-data="{ jenis: '{{ $type }}' }">
            <form method="GET" action="{{ route('cbt.admin.jadwal') }}" class="grid grid-cols-12 items-end gap-2">
                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="col-span-12 flex items-center gap-1.5 text-xs font-bold text-ink sm:col-span-2">
                    <i class="bi bi-funnel text-primary-600" aria-hidden="true"></i>Filter
                </div>

                <div class="col-span-12 sm:col-span-3">
                    <label for="filterType" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Jenis filter</label>
                    <select name="type" id="filterType" class="{{ $kendali }}" x-model="jenis"
                            @change="jenis === '0' && $el.form.submit()">
                        <option value="0">— Semua Jadwal —</option>
                        <option value="1">Guru Penyusun</option>
                        <option value="2">Mata Pelajaran</option>
                        <option value="3">Tingkat / Level</option>
                    </select>
                </div>

                {{-- Sub-pilihan dinamis: hanya yang relevan yang aktif & terkirim --}}
                <div class="col-span-12 sm:col-span-3" x-show="jenis === '1'" x-cloak>
                    <label for="filterGuru" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Guru penyusun</label>
                    <select name="id" id="filterGuru" class="{{ $kendali }}" :disabled="jenis !== '1'" @change="$el.form.submit()">
                        <option value="">— Pilih Guru —</option>
                        @foreach($gurus ?? [] as $g)
                            <option value="{{ $g->id }}" {{ $type == '1' && $filterId == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-12 sm:col-span-3" x-show="jenis === '2'" x-cloak>
                    <label for="filterMapel" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Mata pelajaran</label>
                    <select name="id" id="filterMapel" class="{{ $kendali }}" :disabled="jenis !== '2'" @change="$el.form.submit()">
                        <option value="">— Pilih Mata Pelajaran —</option>
                        @foreach($mapels ?? [] as $m)
                            <option value="{{ $m->id }}" {{ $type == '2' && $filterId == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-12 sm:col-span-3" x-show="jenis === '3'" x-cloak>
                    <label for="filterLevel" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Tingkat</label>
                    <select name="id" id="filterLevel" class="{{ $kendali }}" :disabled="jenis !== '3'" @change="$el.form.submit()">
                        <option value="">— Pilih Tingkat —</option>
                        @foreach($levels ?? ['10', '11', '12'] as $lvl)
                            <option value="{{ $lvl }}" {{ $type == '3' && $filterId == $lvl ? 'selected' : '' }}>Kelas {{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-12 sm:col-span-6 lg:col-span-4 lg:col-start-6">
                    <label for="filterQ" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Pencarian</label>
                    <div class="flex items-stretch">
                        <span class="inline-flex items-center rounded-l-lg border border-r-0 border-line bg-surface-muted px-2.5 text-ink-muted">
                            <i class="bi bi-search" aria-hidden="true"></i>
                        </span>
                        <input type="text" name="q" id="filterQ" value="{{ $search ?? '' }}"
                               class="w-full rounded-r-lg border border-line bg-surface py-1.5 pl-2.5 pr-2.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                               placeholder="Cari nama ujian / token...">
                    </div>
                </div>

                @if($canManage)
                    <div class="col-span-12 flex flex-wrap items-center justify-end gap-3 lg:col-span-12">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                            <input type="checkbox" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                   :checked="terpilih.length > 0 && terpilih.length === {{ $schedules->count() }}"
                                   @change="pilihSemua($event.target.checked)">
                            Pilih semua di halaman ini
                        </label>
                        <button type="button" @click="hapusTerpilih()" :disabled="terpilih.length === 0"
                                class="{{ $btnMerah }} disabled:cursor-not-allowed disabled:opacity-40">
                            <i class="bi bi-trash3-fill" aria-hidden="true"></i>Hapus Terpilih
                            <span x-show="terpilih.length > 0" x-cloak>(<span x-text="terpilih.length"></span>)</span>
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </x-admin::card>

    @if($mode == '1')
        {{-- ── Mode 1: tabel ─────────────────────────────────────────────── --}}
        <x-admin::card title="Daftar Jadwal Penyelenggaraan Ujian" icon="bi bi-calendar3" class="mb-5" padding="p-0">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted/60 text-left text-[0.7rem] uppercase tracking-wide text-ink-muted">
                            <th scope="col" class="w-12 px-3 py-2.5 text-center font-bold">No.</th>
                            <th scope="col" class="px-3 py-2.5 font-bold">Kode Bank Soal &amp; Judul Ujian</th>
                            <th scope="col" class="px-3 py-2.5 font-bold">Mata Pelajaran</th>
                            <th scope="col" class="px-3 py-2.5 font-bold">Kelas Target</th>
                            <th scope="col" class="w-16 px-3 py-2.5 text-center font-bold">KKM</th>
                            <th scope="col" class="w-28 px-3 py-2.5 text-center font-bold">Token</th>
                            <th scope="col" class="w-36 px-3 py-2.5 text-center font-bold">Status &amp; Alokasi</th>
                            <th scope="col" class="px-3 py-2.5 text-center font-bold">Aksi</th>
                            @if($canManage)
                                <th scope="col" class="w-12 px-3 py-2.5 text-center font-bold">
                                    <span class="sr-only">Pilih</span>
                                </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @php $no = $schedules->firstItem() ?? 1; @endphp
                        @forelse ($schedules as $s)
                            @php
                                $bank = $s->questionBank;
                                $status = $nadaJadwal($s);
                                $statusActive = $s->status === 'active';
                                $alokasi = $s->proctorAllocations->count() > 0 || (int) $s->jam_ke > 0;
                            @endphp
                            <tr class="transition-colors hover:bg-surface-muted/60">
                                <td class="px-3 py-3 text-center font-mono font-semibold text-slate-400">#{{ str_pad($no++, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-3 py-3">
                                    <div class="mb-1 flex items-center gap-1.5">
                                        <i class="bi bi-square-fill {{ $nada[$status['nada']]['dot'] }}" aria-hidden="true"
                                           title="{{ $status['teks'] }}"></i>
                                        <span class="font-mono font-bold text-ink-strong">{{ $bank?->code ?? 'PTS2026' }}</span>
                                    </div>
                                    <div class="max-w-[280px] truncate text-xs font-semibold text-ink-muted" title="{{ $s->title }}">
                                        {{ $s->title }}
                                    </div>
                                    <div class="text-[0.72rem] text-ink-muted">
                                        <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>{{ $s->start_time?->format('d/m/Y H:i') }} s.d. {{ $s->end_time?->format('d/m/Y H:i') }} &bull; {{ $s->duration_minutes }} mnt &bull; Jam ke-{{ (int) $s->jam_ke }}
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    <x-admin::badge variant="primary">
                                        <i class="bi bi-book" aria-hidden="true"></i>{{ $bank?->subject?->name ?? '—' }}
                                    </x-admin::badge>
                                </td>
                                <td class="px-3 py-3">
                                    <x-admin::badge variant="warning">
                                        <i class="bi bi-building" aria-hidden="true"></i>{{ $bank?->level ? 'Kelas '.$bank->level : 'Umum' }}
                                    </x-admin::badge>
                                </td>
                                <td class="px-3 py-3 text-center font-bold text-ink-strong">
                                    {{ $s->kkm !== null ? (float) $s->kkm : '-' }}
                                </td>
                                <td class="px-3 py-3 text-center">
                                    @if($s->token)
                                        <button type="button" @click="salinToken('{{ $s->token }}')"
                                                title="Klik untuk menyalin token"
                                                class="cursor-pointer rounded-md border border-line bg-surface-muted px-2 py-1 font-mono text-xs font-bold text-primary transition select-all hover:bg-primary-500/10">
                                            {{ $s->token }}
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <x-admin::badge :variant="$statusActive ? 'success' : 'danger'">
                                        {{ $statusActive ? 'Aktif' : 'Non Aktif' }}
                                    </x-admin::badge>
                                    <br>
                                    <x-admin::badge :variant="$alokasi ? 'info' : 'secondary'" class="mt-1">
                                        {{ $alokasi ? 'Sudah Alokasi' : 'Belum Alokasi' }}
                                    </x-admin::badge>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex items-center justify-center gap-1">
                                        @if($canManage)
                                            <button type="button" class="{{ $ikonKuning }}"
                                                    @click="gantiStatus({{ $s->id }}, '{{ $statusActive ? 'closed' : 'active' }}')"
                                                    title="{{ $statusActive ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}">
                                                <i class="bi bi-power" aria-hidden="true"></i>
                                                <span class="sr-only">{{ $statusActive ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}</span>
                                            </button>
                                        @endif
                                        <button type="button" class="{{ $ikonUngu }}"
                                                @click="bukaDetail({{ $s->id }})" title="Detail jadwal">
                                            <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                            <span class="sr-only">Detail jadwal</span>
                                        </button>
                                        <a href="{{ route('cbt.admin.pengawas', ['schedule_id' => $s->id]) }}"
                                           class="{{ $ikonBiru }}" title="Monitor pengawas realtime">
                                            <i class="bi bi-display" aria-hidden="true"></i>
                                            <span class="sr-only">Monitor pengawas</span>
                                        </a>
                                        @if($canManage)
                                            <button type="button" class="{{ $ikonBiru }}"
                                                    @click="openEdit({{ $s->id }})" title="Ubah jadwal">
                                                <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                                <span class="sr-only">Ubah jadwal</span>
                                            </button>
                                            <button type="button" class="{{ $ikonMerah }}"
                                                    @click="hapusJadwal({{ $s->id }}, @js($s->title))" title="Hapus jadwal">
                                                <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                                <span class="sr-only">Hapus jadwal</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                                @if($canManage)
                                    <td class="px-3 py-3 text-center">
                                        <input type="checkbox" value="{{ $s->id }}" x-model="terpilih"
                                               class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                               aria-label="Pilih jadwal {{ $s->title }}">
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? '9' : '8' }}" class="px-4 py-12 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-surface-muted">
                                            <i class="bi bi-calendar-x text-3xl text-slate-400" aria-hidden="true"></i>
                                        </div>
                                        <p class="mb-1 font-heading text-sm font-bold text-ink-strong">Belum ada jadwal ujian</p>
                                        <p class="mb-0 text-xs text-ink-muted">Klik tombol &ldquo;Tambah Jadwal&rdquo; di atas untuk membuat jadwal ujian baru.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($schedules->hasPages())
                <div class="border-t border-line px-4 py-3">
                    {{ $schedules->withQueryString()->links() }}
                </div>
            @endif
        </x-admin::card>
    @else
        {{-- ── Mode 2: grid kartu ────────────────────────────────────────── --}}
        @if ($schedules->isEmpty())
            <x-admin::empty-state icon="bi bi-calendar-x" title="Belum Ada Jadwal Ujian" text="Klik tombol &ldquo;Tambah Jadwal&rdquo; di atas untuk membuat jadwal ujian baru." size="sm" />
        @else
            <div class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($schedules as $s)
                    @php
                        $bank = $s->questionBank;
                        $status = $nadaJadwal($s);
                        $statusActive = $s->status === 'active';
                        $totalSoal = $bank?->questions?->count() ?? 0;
                        $alokasi = $s->proctorAllocations->count() > 0 || (int) $s->jam_ke > 0;
                    @endphp
                    <article class="flex h-full flex-col overflow-hidden rounded-card border border-line bg-surface shadow-card">
                        <div class="h-1 {{ $nada[$status['nada']]['aksen'] }}" aria-hidden="true"></div>
                        <div class="flex-1 p-4">
                            <div class="mb-2 flex items-start justify-between gap-2">
                                <x-admin::badge variant="primary" class="font-mono">{{ $bank?->code ?? 'PTS2026' }}</x-admin::badge>
                                <x-admin::badge :variant="$statusActive ? 'success' : 'danger'">
                                    {{ $statusActive ? 'Aktif' : 'Non Aktif' }}
                                </x-admin::badge>
                            </div>
                            <h3 class="mb-1 truncate font-heading text-sm font-bold text-ink-strong" title="{{ $s->title }}">{{ $s->title }}</h3>
                            <p class="mb-3 text-xs text-ink-muted"><i class="bi bi-book me-1" aria-hidden="true"></i>{{ $bank?->subject?->name ?? '—' }}</p>

                            <div class="mb-2 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-line pt-2 text-[0.72rem] text-ink-muted">
                                <span><i class="bi bi-list-ol me-1" aria-hidden="true"></i>{{ $totalSoal }} Soal</span>
                                <span>KKM: <b class="text-ink-strong">{{ $s->kkm !== null ? (float) $s->kkm : '-' }}</b></span>
                                <span><i class="bi bi-building me-1" aria-hidden="true"></i>{{ $bank?->level ? 'Kelas '.$bank->level : 'Umum' }}</span>
                                <span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $s->duration_minutes }} mnt</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin::badge :variant="$alokasi ? 'info' : 'secondary'">
                                    {{ $alokasi ? 'Sudah Alokasi' : 'Belum Alokasi' }}
                                </x-admin::badge>
                                <x-admin::badge :variant="$nada[$status['nada']]['badge']">{{ $status['teks'] }}</x-admin::badge>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t border-line bg-surface-muted px-4 py-2.5">
                            <button type="button" @click="bukaDetail({{ $s->id }})" class="{{ $btnNetral }}">
                                Detail <i class="bi bi-arrow-right-circle" aria-hidden="true"></i>
                            </button>

                            <div class="flex items-center gap-1">
                                <a href="{{ route('cbt.admin.pengawas', ['schedule_id' => $s->id]) }}"
                                   class="{{ $ikonBiru }}" title="Monitor pengawas">
                                    <i class="bi bi-display" aria-hidden="true"></i>
                                    <span class="sr-only">Monitor pengawas</span>
                                </a>
                                @if($canManage)
                                    <button type="button" class="{{ $ikonBiru }}" @click="openEdit({{ $s->id }})" title="Ubah jadwal">
                                        <i class="bi bi-pencil-fill" aria-hidden="true"></i>
                                        <span class="sr-only">Ubah jadwal</span>
                                    </button>
                                    <button type="button" class="{{ $ikonMerah }}" @click="hapusJadwal({{ $s->id }}, @js($s->title))" title="Hapus jadwal">
                                        <i class="bi bi-trash-fill" aria-hidden="true"></i>
                                        <span class="sr-only">Hapus jadwal</span>
                                    </button>
                                    <input type="checkbox" value="{{ $s->id }}" x-model="terpilih"
                                           class="ml-1 h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                           aria-label="Pilih jadwal {{ $s->title }}">
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            @if ($schedules->hasPages())
                <div class="mb-4 flex justify-center">
                    {{ $schedules->withQueryString()->links() }}
                </div>
            @endif
        @endif
    @endif

    {{-- ── Modal detail jadwal ───────────────────────────────────────────── --}}
    <div x-show="detailOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1060] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="judulDetailJadwal"
         @keydown.escape.window="detailOpen = false" @click.self="detailOpen = false">
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
            <div class="flex items-center justify-between bg-primary px-4 py-3 text-white">
                <h3 class="card-title text-white" id="judulDetailJadwal">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>Detail Jadwal Penilaian
                </h3>
                <button type="button" @click="detailOpen = false"
                        class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <dl class="max-h-[70vh] divide-y divide-line overflow-y-auto px-4 text-xs">
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Jenis Ujian</dt>
                    <dd class="col-span-3 font-bold text-ink-strong" x-text="detail.jenis || '—'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Kode Bank Soal</dt>
                    <dd class="col-span-3 font-mono font-bold text-primary" x-text="detail.kode || '—'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Judul Ujian</dt>
                    <dd class="col-span-3 font-semibold text-ink-strong" x-text="detail.judul || '—'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Waktu Mulai</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.mulai || '—'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Waktu Selesai</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.sampai || '—'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Durasi</dt>
                    <dd class="col-span-3 font-bold text-ink-strong"><span x-text="detail.durasi || 0"></span> menit</dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Acak Soal</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.acakSoal || 'Tidak'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Acak Jawaban</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.acakOpsi || 'Tidak'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Hasil Tampil</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.hasilTampil || 'Tidak'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Gunakan Token</dt>
                    <dd class="col-span-3 text-ink-muted">
                        <span x-text="detail.tokenLabel || 'Tidak'"></span>
                        <code class="ml-1 rounded bg-surface-muted px-1.5 py-0.5 font-mono text-xs font-bold text-ink-strong"
                              x-show="detail.tokenValue" x-text="detail.tokenValue"></code>
                    </dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Hitung Pelanggaran</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.pelanggaran || 'Tidak'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Status</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.status || '—'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">KKM</dt>
                    <dd class="col-span-3 font-bold text-ink-strong" x-text="detail.kkm || '-'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Sudah Rekap Nilai</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.rekap || 'Belum'"></dd>
                </div>
                <div class="grid grid-cols-5 gap-3 py-2.5">
                    <dt class="col-span-2 text-ink-muted">Total Siswa Ujian</dt>
                    <dd class="col-span-3 font-bold text-primary"><span x-text="detail.total || 0"></span> siswa</dd>
                </div>
            </dl>
            <div class="flex justify-end border-t border-line bg-surface-muted px-4 py-2.5">
                <button type="button" @click="detailOpen = false" class="{{ $btnUtama }}">Tutup</button>
            </div>
        </div>
    </div>

    {{-- ── Modal buat / ubah jadwal ──────────────────────────────────────── --}}
    <div x-show="modalOpen" x-cloak x-transition.opacity
         class="fixed inset-0 z-[1070] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
         role="dialog" aria-modal="true" aria-labelledby="judulFormJadwal"
         @keydown.escape.window="modalOpen = false" @click.self="modalOpen = false">
        <div class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
            <div class="flex items-center justify-between bg-primary px-4 py-3 text-white">
                <h3 class="card-title text-white" id="judulFormJadwal">
                    <i class="bi" :class="editingId ? 'bi-pencil-square' : 'bi-calendar-plus'" aria-hidden="true"></i>
                    <span x-text="editingId ? 'Ubah Jadwal Ujian' : 'Buat Jadwal Ujian Baru'"></span>
                </h3>
                <button type="button" @click="modalOpen = false"
                        class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        aria-label="Tutup">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>

            <form @submit.prevent="simpan()" class="flex flex-1 flex-col overflow-hidden">
                <div class="grid grid-cols-12 gap-3 overflow-y-auto p-4">
                    <div class="col-span-12">
                        <label for="jadwal_title" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Nama Jadwal / Judul Ujian <span class="text-red-600">*</span></label>
                        <input type="text" id="jadwal_title" name="title" x-model="form.title" required
                               class="{{ $kendali }}" placeholder="Contoh: Asesmen Sumatif Tengah Semester Ganjil">
                    </div>
                    <div class="col-span-12">
                        <label for="jadwal_bank" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Pilih Bank Soal <span class="text-red-600">*</span></label>
                        <select id="jadwal_bank" name="question_bank_id" x-model="form.question_bank_id" required class="{{ $kendali }}">
                            <option value="">— Pilih Paket Soal —</option>
                            @foreach ($banks as $b)
                                <option value="{{ $b->id }}">{{ $b->code }} — {{ $b->name }} ({{ $b->subject?->name ?? '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_jenis" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Jenis Ujian</label>
                        <select id="jadwal_jenis" name="exam_type_id" x-model="form.exam_type_id" class="{{ $kendali }}">
                            <option value="">— Umum —</option>
                            @foreach ($examTypes as $jt)
                                <option value="{{ $jt->id }}">{{ $jt->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_tahun" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Tahun Pelajaran</label>
                        <select id="jadwal_tahun" name="academic_year_id" x-model="form.academic_year_id" class="{{ $kendali }}">
                            <option value="">— Pilih —</option>
                            @foreach ($academicYears as $th)
                                <option value="{{ $th->id }}">{{ $th->year ?? $th->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_semester" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Semester</label>
                        <select id="jadwal_semester" name="academic_semester_id" x-model="form.academic_semester_id" class="{{ $kendali }}">
                            <option value="">— Pilih —</option>
                            @foreach ($academicSemesters as $sm)
                                <option value="{{ $sm->id }}">{{ $sm->semester ?? '-' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_start" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Waktu Mulai <span class="text-red-600">*</span></label>
                        <input type="datetime-local" id="jadwal_start" name="start_time" x-model="form.start_time" required class="{{ $kendali }}">
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_end" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Waktu Selesai <span class="text-red-600">*</span></label>
                        <input type="datetime-local" id="jadwal_end" name="end_time" x-model="form.end_time" required class="{{ $kendali }}">
                    </div>
                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_duration" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Durasi (Menit) <span class="text-red-600">*</span></label>
                        <input type="number" id="jadwal_duration" name="duration_minutes" x-model="form.duration_minutes" required min="5" max="360" class="{{ $kendali }}">
                    </div>
                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_jamke" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Jam Ke-</label>
                        <input type="number" id="jadwal_jamke" name="jam_ke" x-model="form.jam_ke" min="1" max="24" class="{{ $kendali }}">
                    </div>
                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_kkm" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">KKM / SKB</label>
                        <input type="number" id="jadwal_kkm" name="kkm" x-model="form.kkm" min="0" max="100" step="0.01" class="{{ $kendali }}">
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_token" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Token Ujian</label>
                        <div class="flex items-stretch">
                            <input type="text" id="jadwal_token" name="token" x-model="form.token" maxlength="10"
                                   class="w-full rounded-l-lg border border-r-0 border-line bg-surface py-1.5 pl-2.5 pr-2.5 font-mono text-xs font-bold uppercase text-ink-strong shadow-xs transition placeholder:font-normal placeholder:normal-case focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                   placeholder="Otomatis jika kosong">
                            <button type="button" class="{{ $btnNetral }} shrink-0 rounded-l-none"
                                    @click="form.token = Math.random().toString(36).substring(2, 8).toUpperCase()"
                                    title="Buat token acak">
                                <i class="bi bi-shuffle" aria-hidden="true"></i>
                                <span class="sr-only">Buat token acak</span>
                            </button>
                        </div>
                    </div>
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_status" class="mb-1 block text-[0.7rem] font-bold text-ink-strong">Status</label>
                        <select id="jadwal_status" name="status" x-model="form.status" class="{{ $kendali }}">
                            <option value="draft">Draft</option>
                            <option value="active">Aktif</option>
                            <option value="closed">Ditutup</option>
                        </select>
                    </div>
                    <div class="col-span-12">
                        <fieldset class="rounded-xl border border-line bg-surface-muted p-3">
                            <legend class="px-1 text-[0.7rem] font-bold uppercase tracking-wide text-ink-muted">Pengaturan Ujian</legend>
                            <div class="space-y-2">
                                <label for="req_token" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                                    <input type="checkbox" id="req_token" x-model="form.require_token" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                    Wajibkan token untuk masuk ujian
                                </label>
                                <label for="rand_q" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                                    <input type="checkbox" id="rand_q" x-model="form.randomize_questions" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                    Acak urutan butir soal (acak per siswa)
                                </label>
                                <label for="rand_o" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                                    <input type="checkbox" id="rand_o" x-model="form.randomize_options" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                    Acak urutan opsi jawaban (A–E)
                                </label>
                                <label for="show_r" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                                    <input type="checkbox" id="show_r" x-model="form.show_results" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                    Tampilkan hasil nilai saat siswa selesai ujian
                                </label>
                                <label for="mon_p" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                                    <input type="checkbox" id="mon_p" x-model="form.monitor_pelanggaran" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                    Pantau dan catat pelanggaran siswa secara realtime
                                </label>
                                <p class="pl-6 text-[0.7rem] font-normal text-ink-muted">Catat pelanggaran (tingkat ringan/sedang/berat)</p>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line bg-surface-muted px-4 py-2.5">
                    <button type="button" @click="modalOpen = false" class="{{ $btnNetral }}">Batal</button>
                    <button type="submit" :disabled="loading" class="{{ $btnUtama }} disabled:cursor-not-allowed disabled:opacity-60">
                        <i class="bi" :class="loading ? 'bi-hourglass-split' : 'bi-save'" aria-hidden="true"></i>
                        <span x-text="loading ? 'Menyimpan…' : (editingId ? 'Simpan Perubahan' : 'Simpan Jadwal')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function jadwalManager() {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const rows = @json($schedulesRaw);
    const canManage = @json($canManage);
    const urlBulkHapus = '{{ route('cbt.schedules.bulk_delete') }}';
    const urlSimpan = '{{ route('cbt.schedules.store') }}';

    const emptyForm = () => ({
        title: '', question_bank_id: '', exam_type_id: '', academic_year_id: '', academic_semester_id: '',
        start_time: '', end_time: '', duration_minutes: 60, jam_ke: 1, kkm: null, token: '',
        status: 'draft', remedial_max_attempts: 0,
        require_token: true, randomize_questions: true, randomize_options: true, show_results: false,
        monitor_pelanggaran: true, auto_block_violations: false
    });

    const kirim = async (url, method, body) => {
        const opsi = {
            method: method,
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
        };
        if (body !== undefined) {
            opsi.headers['Content-Type'] = 'application/json';
            opsi.body = JSON.stringify(body);
        }
        const r = await fetch(url, opsi);
        const d = await r.json().catch(() => ({}));
        return { ok: r.ok, data: d };
    };

    return {
        modalOpen: false,
        detailOpen: false,
        loading: false,
        editingId: null,
        detail: {},
        form: emptyForm(),
        terpilih: [],

        buat() {
            this.editingId = null;
            this.form = emptyForm();
            this.modalOpen = true;
        },

        openEdit(id) {
            const baris = rows.find(r => r.form.id === id);
            if (!baris) {
                cbtToast('error', 'Data jadwal tidak ditemukan.');
                return;
            }
            this.editingId = id;
            this.form = Object.assign(emptyForm(), baris.form);
            this.modalOpen = true;
        },

        bukaDetail(id) {
            const baris = rows.find(r => r.form.id === id);
            this.detail = baris ? baris.tampil : {};
            this.detailOpen = true;
        },

        salinToken(token) {
            const sukses = () => cbtToast('success', 'Token ' + token + ' tersalin.');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(token).then(sukses).catch(() => {
                    this.salinTokenPaksa(token);
                    sukses();
                });
                return;
            }
            this.salinTokenPaksa(token);
            sukses();
        },

        salinTokenPaksa(token) {
            const ta = document.createElement('textarea');
            ta.value = token;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            document.body.removeChild(ta);
        },

        pilihSemua(centang) {
            this.terpilih = centang ? rows.map(r => String(r.form.id)) : [];
        },

        payload() {
            const p = Object.assign({}, this.form);
            delete p.id;
            ['exam_type_id', 'academic_year_id', 'academic_semester_id'].forEach(k => {
                if (p[k] === '' || p[k] === undefined) p[k] = null;
            });
            if (p.kkm === '' || p.kkm === undefined) p.kkm = null;
            return p;
        },

        async simpan() {
            if (!canManage) return;
            this.loading = true;
            const url = this.editingId ? '/cbt/schedules/' + this.editingId : urlSimpan;
            try {
                const hasil = await kirim(url, this.editingId ? 'PUT' : 'POST', this.payload());
                if (hasil.ok && hasil.data.success) {
                    cbtToast('success', hasil.data.message || 'Jadwal ujian tersimpan.');
                    window.setTimeout(() => location.reload(), 700);
                } else {
                    const galat = hasil.data.errors
                        ? Object.values(hasil.data.errors)[0][0]
                        : (hasil.data.message || 'Gagal menyimpan jadwal.');
                    cbtToast('error', galat);
                }
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            } finally {
                this.loading = false;
            }
        },

        async gantiStatus(id, status) {
            try {
                const hasil = await kirim('/cbt/schedules/' + id + '/toggle-status', 'POST', { status: status });
                if (hasil.ok && hasil.data.success) {
                    cbtToast('success', hasil.data.message || 'Status jadwal diperbarui.');
                    window.setTimeout(() => location.reload(), 700);
                } else {
                    cbtToast('error', hasil.data.message || 'Gagal mengubah status jadwal.');
                }
            } catch (e) {
                cbtToast('error', 'Gagal mengubah status jadwal.');
            }
        },

        async hapusJadwal(id, judul) {
            const lanjut = await cbtConfirm('Jadwal "' + judul + '" akan dihapus permanen.', {
                title: 'Hapus Jadwal Ujian?', okText: 'Ya, Hapus', icon: 'warning'
            });
            if (!lanjut) return;

            try {
                const hasil = await kirim('/cbt/schedules/' + id, 'DELETE');
                if (hasil.ok && hasil.data.success) {
                    cbtToast('success', hasil.data.message || 'Jadwal ujian dihapus.');
                    window.setTimeout(() => location.reload(), 700);
                } else {
                    cbtToast('error', hasil.data.message || 'Gagal menghapus jadwal.');
                }
            } catch (e) {
                cbtToast('error', 'Gagal menghapus jadwal.');
            }
        },

        async hapusTerpilih() {
            const ids = this.terpilih.slice();
            if (ids.length === 0) return;

            const lanjut = await cbtConfirm('Hapus ' + ids.length + ' jadwal terpilih? Jadwal akan dihapus permanen.', {
                title: 'Hapus Jadwal Terpilih', okText: 'Ya, Hapus Terpilih', icon: 'warning'
            });
            if (!lanjut) return;

            try {
                const hasil = await kirim(urlBulkHapus, 'POST', { ids: ids });
                if (hasil.ok && (hasil.data.success || hasil.data.status)) {
                    cbtToast('success', hasil.data.message || 'Jadwal terpilih dihapus.');
                    this.terpilih = [];
                    window.setTimeout(() => location.reload(), 700);
                } else {
                    cbtToast('error', hasil.data.message || 'Gagal menghapus massal.');
                }
            } catch (e) {
                cbtToast('error', 'Terjadi kesalahan jaringan.');
            }
        }
    };
}
</script>
@endpush
