@extends('layouts.cbt_admin')

@section('title', 'Manajemen Jadwal Ujian')
@section('page-title', 'Manajemen Jadwal Ujian')
@section('page-icon', 'ri-calendar-2-line')
@section('page-subtitle')
    <i class="ri ri-calendar-event-line me-1"></i>{{ $tp_active->year ?? '-' }} &mdash; Semester {{ $smt_active->semester ?? '-' }} &bull; Atur periode, token, aktivasi jadwal, dan pantau durasi pengerjaan
@endsection

@section('content')
@php
    $canManage = (bool) ($canManage ?? false);
    $mode      = (string) ($mode ?? '1');
    $type      = (string) ($type ?? '0');
    $filterId  = $filter_id ?? null;
    $now       = now();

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

    // Data untuk modal detail & seleksi massal di Alpine.
    $schedulesRaw = collect($schedules->items())->map(function ($s) use ($nadaJadwal) {
        $bank   = $s->questionBank;
        $status = $nadaJadwal($s);

        return [
            'id'     => $s->id,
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
                <i class="ri ri-information-fill text-info-500" aria-hidden="true"></i>
                <span>Anda hanya dapat melihat jadwal. Penambahan, perubahan, dan penghapusan jadwal hanya untuk admin dan panitia.</span>
            </div>
        </x-admin::card>
    @endunless

    {{-- ── Legenda kode warna & bar aksi ─────────────────────────────────── --}}
    <x-admin::card title="Jadwal Penilaian" icon="ri ri-calendar-2-line" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-refresh-line" @click="location.reload()">
                Reload
            </x-admin::button>
            @if($canManage)
                <x-admin::button id="btnBuatJadwal" variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.admin.jadwal.create') }}">
                    Tambah Jadwal
                </x-admin::button>
            @endif
            <div class="inline-flex overflow-hidden rounded-lg border border-line shadow-xs" role="group" aria-label="Pilihan mode tampilan">
                <a href="{{ request()->fullUrlWithQuery(['mode' => '1']) }}"
                   class="inline-flex items-center px-2.5 py-1.5 text-xs no-underline transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary {{ $mode == '1' ? 'bg-primary text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted' }}"
                   title="Tampilan tabel (daftar)" aria-current="{{ $mode == '1' ? 'true' : 'false' }}">
                    <i class="ri ri-list-unordered" aria-hidden="true"></i>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['mode' => '2']) }}"
                   class="inline-flex items-center border-l border-line px-2.5 py-1.5 text-xs no-underline transition focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary {{ $mode == '2' ? 'bg-primary text-white' : 'bg-surface text-ink-muted hover:bg-surface-muted' }}"
                   title="Tampilan kartu (grid)" aria-current="{{ $mode == '2' ? 'true' : 'false' }}">
                    <i class="ri ri-grid-fill" aria-hidden="true"></i>
                </a>
            </div>
        </x-slot:actions>

        <div class="bg-surface-muted/50 p-4">
            <p class="mb-2.5 flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-ink-muted">
                <i class="ri ri-palette-fill text-primary" aria-hidden="true"></i>Kode Warna Jadwal
            </p>
            <ul class="grid grid-cols-1 gap-x-6 gap-y-1.5 text-xs sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($legenda as $kunci)
                    <li class="flex items-center gap-2">
                        <i class="ri ri-checkbox-blank-fill {{ $nada[$kunci]['dot'] }}" aria-hidden="true"></i>
                        <span class="font-semibold text-ink">{{ $nada[$kunci]['nama'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </x-admin::card>

    {{-- ── Bilah filter & aksi massal ────────────────────────────────────── --}}
    <x-admin::card class="mb-5" padding="p-4">
        <div x-data="{ jenis: '{{ $type }}' }">
            <form method="GET" action="{{ route('cbt.admin.jadwal') }}" class="flex flex-wrap items-end justify-between gap-3">
                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="flex flex-wrap items-end gap-2.5">
                    <div class="w-full sm:w-44">
                        <label for="filterType" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Jenis filter</label>
                        <select name="type" id="filterType" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" x-model="jenis"
                                @change="jenis === '0' && $el.form.submit()">
                            <option value="0">— Semua Jadwal —</option>
                            <option value="1">Guru Penyusun</option>
                            <option value="2">Mata Pelajaran</option>
                            <option value="3">Tingkat / Level</option>
                        </select>
                    </div>

                    {{-- Sub-pilihan dinamis: hanya yang relevan yang aktif & terkirim --}}
                    <div class="w-full sm:w-48" x-show="jenis === '1'" x-cloak>
                        <label for="filterGuru" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Guru penyusun</label>
                        <select name="id" id="filterGuru" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" :disabled="jenis !== '1'" @change="$el.form.submit()">
                            <option value="">— Pilih Guru —</option>
                            @foreach($gurus ?? [] as $g)
                                <option value="{{ $g->id }}" {{ $type == '1' && $filterId == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-48" x-show="jenis === '2'" x-cloak>
                        <label for="filterMapel" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Mata pelajaran</label>
                        <select name="id" id="filterMapel" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" :disabled="jenis !== '2'" @change="$el.form.submit()">
                            <option value="">— Pilih Mata Pelajaran —</option>
                            @foreach($mapels ?? [] as $m)
                                <option value="{{ $m->id }}" {{ $type == '2' && $filterId == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-40" x-show="jenis === '3'" x-cloak>
                        <label for="filterLevel" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Tingkat</label>
                        <select name="id" id="filterLevel" class="w-full rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary" :disabled="jenis !== '3'" @change="$el.form.submit()">
                            <option value="">— Pilih Tingkat —</option>
                            @foreach($levels ?? ['10', '11', '12'] as $lvl)
                                <option value="{{ $lvl }}" {{ $type == '3' && $filterId == $lvl ? 'selected' : '' }}>Kelas {{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-64">
                        <label for="filterQ" class="mb-1 block text-[0.7rem] font-semibold text-ink-muted">Pencarian</label>
                        <div class="flex items-stretch">
                            <span class="inline-flex items-center rounded-l-lg border border-r-0 border-line bg-surface-muted px-2.5 text-ink-muted">
                                <i class="ri ri-search-line" aria-hidden="true"></i>
                            </span>
                            <input type="text" name="q" id="filterQ" value="{{ $search ?? '' }}"
                                   class="w-full rounded-r-lg border border-line bg-surface py-1.5 pl-2.5 pr-2.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                   placeholder="Cari nama ujian / token...">
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-filter-3-line">Terapkan</x-admin::button>
                        @if(($type ?? '0') !== '0' || !empty($search))
                            <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.jadwal', ['mode' => $mode]) }}">Reset</x-admin::button>
                        @endif
                    </div>
                </div>

                @if($canManage)
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink-muted">
                            <input type="checkbox" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                   :checked="terpilih.length > 0 && terpilih.length === {{ $schedules->count() }}"
                                   @change="pilihSemua($event.target.checked)">
                            Pilih semua
                        </label>
                        <x-admin::button type="button" variant="danger" size="sm" icon="ri ri-delete-bin-fill"
                            @click="hapusTerpilih()" x-bind:disabled="terpilih.length === 0">
                            Hapus Terpilih <span x-show="terpilih.length > 0" x-cloak>(<span x-text="terpilih.length"></span>)</span>
                        </x-admin::button>
                    </div>
                @endif
            </form>
        </div>
    </x-admin::card>

    @if($mode == '1')
        {{-- ── Mode 1: tabel ─────────────────────────────────────────────── --}}
        <x-admin::card title="Jadwal Ujian" icon="ri ri-calendar-2-line" class="mb-5" padding="p-0">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted/60 text-left text-[0.7rem] uppercase tracking-wide text-ink-muted">
                            <th scope="col" class="w-12 whitespace-nowrap px-3 py-2.5 text-center font-bold">No.</th>
                            <th scope="col" class="px-3 py-2.5 font-bold">Bank Soal &amp; Jadwal</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-2.5 font-bold">Mata Pelajaran</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-center font-bold">Kelas Target</th>
                            <th scope="col" class="w-16 whitespace-nowrap px-3 py-2.5 text-center font-bold">KKM</th>
                            <th scope="col" class="w-24 whitespace-nowrap px-3 py-2.5 text-center font-bold">Token</th>
                            <th scope="col" class="w-36 whitespace-nowrap px-3 py-2.5 text-center font-bold">Status &amp; Alokasi</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-center font-bold">Aksi</th>
                            @if($canManage)
                                <th scope="col" class="w-10 px-3 py-2.5 text-center font-bold">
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
                                <td class="px-3 py-2.5">
                                    <div class="mb-0.5 flex flex-wrap items-center gap-1.5">
                                        <i class="ri ri-checkbox-blank-fill {{ $nada[$status['nada']]['dot'] }}" aria-hidden="true"
                                           title="{{ $status['teks'] }}"></i>
                                        <span class="font-mono font-bold text-ink-strong">{{ $bank?->code ?? 'PTS2026' }}</span>
                                        @if($s->examType?->name)
                                            <span class="rounded bg-surface-muted px-1.5 py-0.5 text-[0.65rem] font-semibold text-ink-muted">{{ $s->examType->name }}</span>
                                        @endif
                                    </div>
                                    @if($s->title && mb_strtolower(trim($s->title)) !== mb_strtolower(trim((string) ($bank?->subject?->name ?? ''))))
                                        <div class="max-w-[280px] truncate text-xs font-semibold text-ink-muted" title="{{ $s->title }}">
                                            {{ $s->title }}
                                        </div>
                                    @endif
                                    <div class="whitespace-nowrap text-[0.7rem] text-ink-muted">
                                        <i class="ri ri-calendar-event-line me-1" aria-hidden="true"></i>{{ $s->start_time?->format('d/m/Y H:i') }} s.d. {{ $s->end_time?->format('d/m/Y H:i') }}
                                        <span class="mx-1">&bull;</span>{{ $s->duration_minutes }} mnt
                                        <span class="mx-1">&bull;</span>Jam ke-{{ (int) $s->jam_ke }}
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <x-admin::badge variant="primary" class="whitespace-nowrap">
                                        <i class="ri ri-book-line" aria-hidden="true"></i>{{ $bank?->subject?->name ?? $s->title ?? '—' }}
                                    </x-admin::badge>
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <x-admin::badge variant="warning" class="whitespace-nowrap">
                                        <i class="ri ri-building-line" aria-hidden="true"></i>{{ $bank?->level ? 'Kelas '.$bank->level : 'Umum' }}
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
                                    <div class="flex flex-col items-center gap-1">
                                        <x-admin::badge :variant="$statusActive ? 'success' : 'danger'">
                                            {{ $statusActive ? 'Aktif' : 'Non Aktif' }}
                                        </x-admin::badge>
                                        <x-admin::badge :variant="$alokasi ? 'info' : 'secondary'">
                                            {{ $alokasi ? 'Sudah Alokasi' : 'Belum Alokasi' }}
                                        </x-admin::badge>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-3 py-2.5">
                                    <div class="btn-action-group flex flex-nowrap items-center justify-center gap-1">
                                        @if($canManage)
                                            <button type="button" class="btn-action btn-action-status"
                                                    @click="gantiStatus({{ $s->id }}, '{{ $statusActive ? 'closed' : 'active' }}')"
                                                    title="{{ $statusActive ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}">
                                                <i class="ri ri-shut-down-line" aria-hidden="true"></i>
                                                <span class="sr-only">{{ $statusActive ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}</span>
                                            </button>
                                        @endif
                                        <button type="button" class="btn-action btn-action-magic"
                                                @click="bukaDetail({{ $s->id }})" title="Detail jadwal">
                                            <i class="ri ri-eye-fill" aria-hidden="true"></i>
                                            <span class="sr-only">Detail jadwal</span>
                                        </button>
                                        <a href="{{ route('cbt.admin.pengawas', ['schedule_id' => $s->id]) }}"
                                           class="btn-action btn-action-view" title="Monitor pengawas realtime">
                                            <i class="ri ri-computer-line" aria-hidden="true"></i>
                                            <span class="sr-only">Monitor pengawas</span>
                                        </a>
                                        @if($canManage)
                                            <a href="{{ route('cbt.admin.jadwal.edit', $s->id) }}" class="btn-action btn-action-edit" title="Ubah jadwal">
                                                <i class="ri ri-edit-fill" aria-hidden="true"></i>
                                                <span class="sr-only">Ubah jadwal</span>
                                            </a>
                                            <button type="button" class="btn-action btn-action-delete"
                                                    @click="hapusJadwal({{ $s->id }}, @js($s->title))" title="Hapus jadwal">
                                                <i class="ri ri-delete-bin-fill" aria-hidden="true"></i>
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
                                            <i class="ri ri-calendar-close-line text-3xl text-slate-400" aria-hidden="true"></i>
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
            <x-admin::empty-state icon="ri ri-calendar-close-line" title="Belum Ada Jadwal Ujian" text="Klik tombol &ldquo;Tambah Jadwal&rdquo; di atas untuk membuat jadwal ujian baru." size="sm" />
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
                            <p class="mb-3 text-xs text-ink-muted"><i class="ri ri-book-line me-1" aria-hidden="true"></i>{{ $bank?->subject?->name ?? '—' }}</p>

                            <div class="mb-2 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-line pt-2 text-[0.72rem] text-ink-muted">
                                <span><i class="ri ri-list-ordered me-1" aria-hidden="true"></i>{{ $totalSoal }} Soal</span>
                                <span>KKM: <b class="text-ink-strong">{{ $s->kkm !== null ? (float) $s->kkm : '-' }}</b></span>
                                <span><i class="ri ri-building-line me-1" aria-hidden="true"></i>{{ $bank?->level ? 'Kelas '.$bank->level : 'Umum' }}</span>
                                <span><i class="ri ri-time-line me-1" aria-hidden="true"></i>{{ $s->duration_minutes }} mnt</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin::badge :variant="$alokasi ? 'info' : 'secondary'">
                                    {{ $alokasi ? 'Sudah Alokasi' : 'Belum Alokasi' }}
                                </x-admin::badge>
                                <x-admin::badge :variant="$nada[$status['nada']]['badge']">{{ $status['teks'] }}</x-admin::badge>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t border-line bg-surface-muted px-4 py-2.5">
                            <x-admin::button type="button" variant="secondary" size="sm" @click="bukaDetail({{ $s->id }})">
                                Detail <i class="ri ri-arrow-right-circle-line" aria-hidden="true"></i>
                            </x-admin::button>

                            <div class="btn-action-group">
                                <a href="{{ route('cbt.admin.pengawas', ['schedule_id' => $s->id]) }}"
                                   class="btn-action btn-action-view" title="Monitor pengawas">
                                    <i class="ri ri-computer-line" aria-hidden="true"></i>
                                    <span class="sr-only">Monitor pengawas</span>
                                </a>
                                @if($canManage)
                                    <a href="{{ route('cbt.admin.jadwal.edit', $s->id) }}" class="btn-action btn-action-edit" title="Ubah jadwal">
                                        <i class="ri ri-edit-fill" aria-hidden="true"></i>
                                        <span class="sr-only">Ubah jadwal</span>
                                    </a>
                                    <button type="button" class="btn-action btn-action-delete" @click="hapusJadwal({{ $s->id }}, @js($s->title))" title="Hapus jadwal">
                                        <i class="ri ri-delete-bin-fill" aria-hidden="true"></i>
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
         class="fixed inset-0 z-[1060] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         role="dialog" aria-modal="true" aria-labelledby="judulDetailJadwal"
         @keydown.escape.window="detailOpen = false" @click.self="detailOpen = false">
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl"
             x-show="detailOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2">
            <div class="flex items-center justify-between bg-primary px-4 py-3 text-white">
                <h3 class="flex items-center gap-2 text-sm font-bold text-white" id="judulDetailJadwal">
                    <i class="ri ri-information-line" aria-hidden="true"></i>Detail Jadwal Penilaian
                </h3>
                <button type="button" @click="detailOpen = false"
                        class="rounded-lg p-1 text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        aria-label="Tutup">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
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
                <x-admin::button type="button" variant="primary" size="sm" @click="detailOpen = false">Tutup</x-admin::button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function jadwalManager() {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const rows = @json($schedulesRaw);
    const urlBulkHapus = '{{ route('cbt.schedules.bulk_delete') }}';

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
        detailOpen: false,
        detail: {},
        terpilih: [],

        bukaDetail(id) {
            const baris = rows.find(r => r.id === id);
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
            this.terpilih = centang ? rows.map(r => String(r.id)) : [];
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
