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
    $type      = (string) ($type ?? '0');
    $filterId  = $filter_id ?? null;
    $now       = now();

    // ── Nada kode warna jadwal ──────────────────────────────────────────────
    // Satu sumber untuk legenda dan titik status di tabel supaya warna tidak
    // bisa drif antar-tampilan.
    $nada = [
        'slate'   => ['kotak' => 'bg-slate-400',   'nama' => 'Tidak aktif'],
        'primary' => ['kotak' => 'bg-primary-600', 'nama' => 'Sedang dilaksanakan / Aktif'],
        'sky'     => ['kotak' => 'bg-sky-500',     'nama' => 'Belum waktu jadwal'],
        'amber'   => ['kotak' => 'bg-amber-500',   'nama' => 'Belum ada Siswa Login'],
        'rose'    => ['kotak' => 'bg-rose-500',    'nama' => 'Selesai, belum rekap nilai'],
        'emerald' => ['kotak' => 'bg-emerald-500', 'nama' => 'Selesai, sudah rekap nilai'],
    ];
    $legenda = ['slate', 'primary', 'sky', 'amber', 'rose', 'emerald'];

    // Basis tombol aksi tabel — satu baris agar kelima tombol konsisten;
    // warna tint per aksi ditulis utuh pada tiap tombol di bawah.
    $aksiBase = 'inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] transition duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-95 disabled:pointer-events-none disabled:opacity-40';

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
                'durasiMin' => $s->min_answer_minutes !== null ? (int) $s->min_answer_minutes . ' menit' : 'Tanpa batas',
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

    {{-- ── Bilah filter & aksi massal ────────────────────────────────────── --}}
    <x-admin::card padding="p-4" class="mb-4">
        <div x-data="{ jenis: '{{ $type }}' }">
            <form method="GET" action="{{ route('cbt.admin.jadwal') }}" class="flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-wrap items-end gap-2">
                    <div class="w-full sm:w-44">
                        <label for="filterType" class="mb-1 block text-[11px] font-semibold text-ink-muted">Jenis filter</label>
                        <select name="type" id="filterType" class="h-[34px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" x-model="jenis"
                                @change="jenis === '0' && $el.form.submit()">
                            <option value="0">— Semua Jadwal —</option>
                            <option value="1">Guru Penyusun</option>
                            <option value="2">Mata Pelajaran</option>
                            <option value="3">Tingkat / Level</option>
                        </select>
                    </div>

                    {{-- Sub-pilihan dinamis: hanya yang relevan yang aktif & terkirim --}}
                    <div class="w-full sm:w-48" x-show="jenis === '1'" x-cloak>
                        <label for="filterGuru" class="mb-1 block text-[11px] font-semibold text-ink-muted">Guru penyusun</label>
                        <select name="id" id="filterGuru" class="h-[34px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" :disabled="jenis !== '1'" @change="$el.form.submit()">
                            <option value="">— Pilih Guru —</option>
                            @foreach($gurus ?? [] as $g)
                                <option value="{{ $g->id }}" {{ $type == '1' && $filterId == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-48" x-show="jenis === '2'" x-cloak>
                        <label for="filterMapel" class="mb-1 block text-[11px] font-semibold text-ink-muted">Mata pelajaran</label>
                        <select name="id" id="filterMapel" class="h-[34px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" :disabled="jenis !== '2'" @change="$el.form.submit()">
                            <option value="">— Pilih Mata Pelajaran —</option>
                            @foreach($mapels ?? [] as $m)
                                <option value="{{ $m->id }}" {{ $type == '2' && $filterId == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-40" x-show="jenis === '3'" x-cloak>
                        <label for="filterLevel" class="mb-1 block text-[11px] font-semibold text-ink-muted">Tingkat</label>
                        <select name="id" id="filterLevel" class="h-[34px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20" :disabled="jenis !== '3'" @change="$el.form.submit()">
                            <option value="">— Pilih Tingkat —</option>
                            @foreach($levels ?? ['10', '11', '12'] as $lvl)
                                <option value="{{ $lvl }}" {{ $type == '3' && $filterId == $lvl ? 'selected' : '' }}>Kelas {{ $lvl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="w-full sm:w-64">
                        <label for="filterQ" class="mb-1 block text-[11px] font-semibold text-ink-muted">Pencarian</label>
                        <div class="relative">
                            <i class="ri ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                            <input type="search" name="q" id="filterQ" value="{{ $search ?? '' }}"
                                   class="h-[34px] w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                   placeholder="Cari nama ujian / token...">
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-search-line" class="h-[34px]">Filter</x-admin::button>
                        @if(($type ?? '0') !== '0' || !empty($search))
                            <x-admin::button variant="outline" size="sm" icon="ri ri-close-line" href="{{ route('cbt.admin.jadwal') }}" class="h-[34px]">Reset</x-admin::button>
                        @endif
                    </div>
                </div>

                @if($canManage)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-admin::button type="button" variant="danger" size="sm" icon="ri ri-delete-bin-fill" class="h-[34px]"
                            x-show="terpilih.length > 0" x-cloak
                            @click="hapusTerpilih()">
                            Hapus Terpilih (<span x-text="terpilih.length"></span>)
                        </x-admin::button>
                    </div>
                @endif
            </form>
        </div>
    </x-admin::card>

    <x-admin::card title="Jadwal Ujian" subtitle="{{ $schedules->total() }} jadwal" icon="ri ri-calendar-2-line" class="mb-5" padding="p-0">
        <x-slot:actions>
            <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-refresh-line" @click="location.reload()">
                Reload
            </x-admin::button>
            @if($canManage)
                <x-admin::button id="btnBuatJadwal" variant="primary" size="sm" icon="ri ri-add-line" href="{{ route('cbt.admin.jadwal.create') }}">
                    Tambah Jadwal
                </x-admin::button>
            @endif
        </x-slot:actions>

        <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 border-b border-line bg-surface px-4 py-2.5 text-xs text-ink-muted">
            <span class="inline-flex items-center gap-1.5 font-bold uppercase tracking-wide">
                <i class="ri ri-palette-fill text-primary" aria-hidden="true"></i>Kode Warna Jadwal
            </span>
            @foreach ($legenda as $kunci)
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-[3px] {{ $nada[$kunci]['kotak'] }}" aria-hidden="true"></span>{{ $nada[$kunci]['nama'] }}
                </span>
            @endforeach
        </div>

        <div class="max-h-[68vh] overflow-auto">
                <table class="relative w-full min-w-[960px] border-collapse text-xs" aria-label="Daftar jadwal ujian">
                    <thead class="sticky top-0 z-10 shadow-xs">
                        <tr class="border-b border-line bg-surface-muted text-left text-[0.68rem] uppercase tracking-wider text-ink-muted">
                            @if($canManage)
                                <th scope="col" class="w-10 px-3 py-2.5 text-center font-bold">
                                    <input type="checkbox"
                                           class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                           :checked="terpilih.length > 0 && terpilih.length === {{ $schedules->count() }}"
                                           @change="pilihSemua($event.target.checked)"
                                           aria-label="Pilih semua jadwal">
                                </th>
                            @endif
                            <th scope="col" class="w-12 whitespace-nowrap px-3 py-2.5 text-center font-bold">No.</th>
                            <th scope="col" class="px-3 py-2.5 font-bold">Bank Soal &amp; Jadwal</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-2.5 font-bold">Mata Pelajaran</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-2.5 text-center font-bold">Kelas Target</th>
                            <th scope="col" class="w-16 whitespace-nowrap px-3 py-2.5 text-center font-bold">KKM</th>
                            <th scope="col" class="w-24 whitespace-nowrap px-3 py-2.5 text-center font-bold">Token</th>
                            <th scope="col" class="w-36 whitespace-nowrap px-3 py-2.5 text-center font-bold">Status &amp; Alokasi</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-2.5 text-right font-bold">Aksi</th>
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
                                $borderLeft = match ($status['nada']) {
                                    'primary' => 'border-l-primary-600',
                                    'sky' => 'border-l-sky-500',
                                    'amber' => 'border-l-amber-500',
                                    'rose' => 'border-l-rose-500',
                                    'emerald' => 'border-l-emerald-500',
                                    default => 'border-l-slate-300 dark:border-l-slate-600',
                                };
                            @endphp
                            <tr class="transition-colors hover:bg-surface-muted/60">
                                @if($canManage)
                                    <td class="border-l-2 {{ $borderLeft }} px-3 py-2.5 text-center">
                                        <input type="checkbox" value="{{ $s->id }}" x-model="terpilih"
                                               class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary"
                                               aria-label="Pilih jadwal {{ $s->title }}">
                                    </td>
                                @endif
                                <td class="{{ $canManage ? '' : 'border-l-2 '.$borderLeft }} px-3 py-2.5 text-center font-mono font-semibold text-ink-muted">#{{ str_pad($no++, 2, '0', STR_PAD_LEFT) }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="mb-1 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-block h-2.5 w-2.5 shrink-0 rounded-[3px] {{ $nada[$status['nada']]['kotak'] }}" aria-hidden="true"
                                           title="{{ $status['teks'] }}"></span>
                                        <span class="font-bold text-ink-strong">{{ $bank?->code ?? 'PTS2026' }}</span>
                                        @if($s->examType?->name)
                                            <span class="rounded-md bg-surface-muted px-1.5 py-0.5 text-[0.65rem] font-semibold text-ink-muted ring-1 ring-line ring-inset">{{ $s->examType->name }}</span>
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
                                        @if($s->sections->isNotEmpty())
                                            <span class="ms-1 inline-flex items-center gap-0.5 rounded-full bg-emerald-500/10 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-500/20 dark:text-emerald-300">
                                                <i class="ri ri-survey-line" aria-hidden="true"></i>+ Survei {{ $s->sections->sum('duration_minutes') }} mnt
                                            </span>
                                        @endif
                                        <span class="mx-1">&bull;</span>Jam ke-{{ (int) $s->jam_ke }}
                                    </div>
                                </td>
                                <td class="px-3 py-2.5">
                                    <span class="font-semibold text-ink-strong">{{ $bank?->subject?->name ?? $s->title ?? '—' }}</span>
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
                                                class="cursor-pointer rounded-full border border-primary-500/25 bg-primary-500/10 px-2.5 py-1 font-mono text-xs font-bold tracking-wide text-primary-700 transition select-all hover:bg-primary-500/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:text-primary-400">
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
                                <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        @if($canManage)
                                            <button type="button" class="{{ $aksiBase }} cursor-pointer border-teal-600/25 bg-teal-500/10 text-teal-700 hover:border-teal-600 hover:bg-teal-600 hover:text-white dark:text-teal-400"
                                                    @click="gantiStatus({{ $s->id }}, '{{ $statusActive ? 'closed' : 'active' }}')"
                                                    title="{{ $statusActive ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}">
                                                <i class="ri ri-shut-down-line" aria-hidden="true"></i>
                                                <span class="sr-only">{{ $statusActive ? 'Nonaktifkan jadwal' : 'Aktifkan jadwal' }}</span>
                                            </button>
                                        @endif
                                        <button type="button" class="{{ $aksiBase }} cursor-pointer border-primary-500/25 bg-primary-500/10 text-primary-700 hover:border-primary-600 hover:bg-primary-600 hover:text-white dark:text-primary-400"
                                                @click="bukaDetail({{ $s->id }})" title="Detail jadwal">
                                            <i class="ri ri-eye-fill" aria-hidden="true"></i>
                                            <span class="sr-only">Detail jadwal</span>
                                        </button>
                                        <a href="{{ route('cbt.admin.pengawas', ['schedule_id' => $s->id]) }}"
                                           class="{{ $aksiBase }} cursor-pointer no-underline border-sky-500/25 bg-sky-500/10 text-sky-700 hover:border-sky-600 hover:bg-sky-600 hover:text-white dark:text-sky-400" title="Monitor pengawas realtime">
                                            <i class="ri ri-computer-line" aria-hidden="true"></i>
                                            <span class="sr-only">Monitor pengawas</span>
                                        </a>
                                        @if($s->sections->isNotEmpty())
                                            <a href="{{ route('cbt.admin.jadwal.laporan_survei', $s->id) }}"
                                               class="{{ $aksiBase }} cursor-pointer no-underline border-emerald-500/25 bg-emerald-500/10 text-emerald-700 hover:border-emerald-600 hover:bg-emerald-600 hover:text-white dark:text-emerald-400" title="Laporan Survei Karakter / Sulingjar">
                                                <i class="ri ri-bar-chart-grouped-line" aria-hidden="true"></i>
                                                <span class="sr-only">Laporan Survei</span>
                                            </a>
                                        @endif
                                        @if($canManage)
                                            <a href="{{ route('cbt.admin.jadwal.edit', $s->id) }}" class="{{ $aksiBase }} cursor-pointer no-underline border-violet-500/25 bg-violet-500/10 text-violet-700 hover:border-violet-600 hover:bg-violet-600 hover:text-white dark:text-violet-400" title="Ubah jadwal">
                                                <i class="ri ri-edit-fill" aria-hidden="true"></i>
                                                <span class="sr-only">Ubah jadwal</span>
                                            </a>
                                            <button type="button" class="{{ $aksiBase }} cursor-pointer border-rose-500/25 bg-rose-500/10 text-rose-600 hover:border-rose-600 hover:bg-rose-600 hover:text-white dark:text-rose-400"
                                                    @click="hapusJadwal({{ $s->id }}, @js($s->title))" title="Hapus jadwal">
                                                <i class="ri ri-delete-bin-fill" aria-hidden="true"></i>
                                                <span class="sr-only">Hapus jadwal</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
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
                    <dt class="col-span-2 text-ink-muted">Durasi Minimal</dt>
                    <dd class="col-span-3 text-ink-muted" x-text="detail.durasiMin || 'Tanpa batas'"></dd>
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
