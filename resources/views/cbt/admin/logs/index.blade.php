@extends('layouts.cbt_admin')

@section('title', 'Log Aktivitas & Audit Trail')
@section('page-title', 'Log Aktivitas & Audit Trail')
@section('page-icon', 'bi-clock-history')
@section('page-subtitle', 'Rekam jejak otentikasi, aktivitas ujian siswa, penilaian, dan pelanggaran integritas')

@php
    // Hanya admin/panitia yang boleh menghapus jejak audit. Peran lain (guru) tetap
    // boleh membaca, jadi kolom centang dan tombol hapus harus hilang seluruhnya —
    // bukan sekadar dinonaktifkan.
    $bolehKelola = (bool) auth()->user()?->hasRole(['admin', 'panitia']);
    $jumlahKolom = $bolehKelola ? 6 : 5;
@endphp

@section('page-actions')
    @if($bolehKelola)
        <div class="inline-flex items-center gap-2">
            {{-- ── Hapus baris terpilih ── --}}
            <x-admin::button variant="danger" size="sm" icon="bi bi-trash-fill"
                             @click="$store.logManager.hapusTerpilih()"
                             x-show="$store.logManager.selectedIds.length > 0" x-cloak>
                Hapus (<span x-text="$store.logManager.selectedIds.length"></span>) Terpilih
            </x-admin::button>

            {{-- ── Kosongkan seluruh log ── --}}
            <x-admin::button variant="secondary" size="sm" icon="bi bi-trash3"
                             @click="$store.modals.show('#modalClearLogs')"
                             title="Kosongkan seluruh log aktivitas">
                Kosongkan Log
            </x-admin::button>
        </div>
    @endif
@endsection

@section('content')
<div>

{{-- ── Filter Toolbar ── --}}
<x-admin::card class="mb-4" padding="p-4">
    <form method="GET" action="{{ route('cbt.admin.logs.index') }}" class="flex flex-wrap items-center gap-2">

        {{-- ── Filter Peran ── --}}
        <div class="relative min-w-[150px]">
            <select name="user_group" aria-label="Filter peran pengguna"
                    class="h-[34px] w-full rounded-lg border border-line bg-surface py-1.5 pr-7 pl-2.5 text-xs text-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                <option value="">Semua Peran</option>
                <option value="1" {{ ($userGroup ?? '') === '1' ? 'selected':'' }}>Administrator &amp; Staf</option>
                <option value="2" {{ ($userGroup ?? '') === '2' ? 'selected':'' }}>Guru Pengampu</option>
                <option value="3" {{ ($userGroup ?? '') === '3' ? 'selected':'' }}>Siswa Peserta</option>
            </select>
        </div>

        {{-- ── Filter Kategori ── --}}
        <div class="relative min-w-[180px]">
            <select name="event_type" aria-label="Filter kategori aktivitas"
                    class="h-[34px] w-full rounded-lg border border-line bg-surface py-1.5 pr-7 pl-2.5 text-xs text-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                <option value="">Semua Kategori</option>
                <option value="auth"      {{ $eventType==='auth'      ? 'selected':'' }}>Otentikasi (Login / Logout)</option>
                <option value="exam"      {{ $eventType==='exam'      ? 'selected':'' }}>Aktivitas Ujian Peserta</option>
                <option value="nilai"     {{ $eventType==='nilai'     ? 'selected':'' }}>Penilaian &amp; Koreksi</option>
                <option value="violation" {{ $eventType==='violation' ? 'selected':'' }}>Pelanggaran Integritas</option>
            </select>
        </div>

        {{-- ── Filter Tanggal ── --}}
        <div class="relative">
            <input type="date" name="date" value="{{ $date }}" aria-label="Filter tanggal kejadian"
                   class="h-[34px] w-full rounded-lg border border-line bg-surface px-2.5 text-xs text-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
        </div>

        {{-- ── Input Pencarian ── --}}
        <div class="relative min-w-[190px] flex-1 sm:max-w-[300px]">
            <i class="bi bi-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
            <input type="text" name="search" value="{{ $search }}" aria-label="Cari log aktivitas"
                   placeholder="Cari nama, event, NIS, IP…"
                   class="h-[34px] w-full rounded-lg border border-line bg-surface pr-3 pl-9 text-xs text-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
        </div>

        <x-admin::button variant="primary" size="sm" icon="bi bi-funnel" type="submit" class="h-[34px] px-3.5">Filter</x-admin::button>

        @if ($search || $eventType || $date || ($userGroup ?? false))
            <x-admin::button variant="outline" size="sm" icon="bi bi-x-circle" href="{{ route('cbt.admin.logs.index') }}" class="h-[34px]" title="Reset filter">Reset</x-admin::button>
        @endif
    </form>
</x-admin::card>

{{-- ── Log Table ── --}}
<x-admin::card title="Daftar Rekaman Audit Trail" icon="bi bi-journal-text" padding="p-0" class="mb-5"
               :subtitle="'Menampilkan '.number_format($logs->count()).' dari '.number_format($logs->total()).' data'">
    <div class="overflow-x-auto">
        <table class="mb-0 w-full border-collapse text-xs">
            <thead>
                <tr class="border-b border-line bg-surface-muted text-[0.68rem] font-bold tracking-wider text-ink-muted uppercase">
                    @if($bolehKelola)
                        <th scope="col" class="w-11 py-3 pl-4 pr-2 text-center">
                            <input type="checkbox"
                                   :checked="$store.logManager.isAllSelected()"
                                   @change="$store.logManager.toggleSelectAll($event)"
                                   class="h-4 w-4 cursor-pointer rounded border-line-strong align-middle accent-primary-600" aria-label="Pilih semua baris">
                        </th>
                    @endif
                    <th scope="col" class="{{ $bolehKelola ? 'pl-2 pr-3' : 'pl-4 pr-3' }} py-3 min-w-[230px] text-left">Pengguna &amp; Peran</th>
                    <th scope="col" class="px-3 py-3 text-left">Aktivitas &amp; Keterangan</th>
                    <th scope="col" class="w-[13%] px-3 py-3 text-center">IP Address</th>
                    <th scope="col" class="w-[18%] px-3 py-3 text-center">Waktu Kejadian</th>
                    <th scope="col" class="w-[80px] pl-3 pr-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($logs as $log)
                    @php
                        $isStudent = ! empty($log->student_id);
                        // Baris otentikasi lama (logout / login gagal) belum menyimpan role;
                        // tanpa penanganan ini semuanya tampil sebagai ADMIN.
                        $role = $isStudent ? 'siswa' : strtolower((string) ($log->payload['role'] ?? ''));

                        $roleBadge = match($role) {
                            'siswa'    => ['info',      'SISWA'],
                            'guru'     => ['success',   'GURU'],
                            'panitia'  => ['primary',   'PANITIA'],
                            'pengawas' => ['secondary', 'PENGAWAS'],
                            'admin'    => ['warning',   'ADMIN'],
                            default    => ['secondary', 'SISTEM'],
                        };

                        $eventConfig = match($log->event_type) {
                            'LOGIN_SUCCESS'           => ['success',   'bi-box-arrow-in-right',  'Login Berhasil'],
                            'LOGIN_FAILED'            => ['danger',    'bi-shield-x',            'Login Gagal'],
                            'LOGOUT'                  => ['secondary', 'bi-box-arrow-right',     'Logout'],
                            'SIGNATURE_SAVED'         => ['info',      'bi-vector-pen',          'Tanda Tangan Disimpan'],
                            'LEAVE_CBT'                => ['warning',   'bi-door-open',           'Keluar Aplikasi CBT'],
                            'EXAM_AUTO_CLOSED'        => ['secondary', 'bi-alarm',               'Ujian Ditutup Otomatis'],
                            'REMEDIAL_STARTED'        => ['primary',   'bi-arrow-repeat',        'Remedial Dimulai'],
                            'REMEDIAL_ANSWER_SAVED'   => ['info',      'bi-check2-circle',       'Jawaban Remedial Disimpan'],
                            'REMEDIAL_FINISHED'       => ['success',   'bi-trophy',              'Remedial Selesai'],
                            'REMEDIAL_AUTO_CLOSED'    => ['secondary', 'bi-alarm',               'Remedial Ditutup Otomatis'],
                            'BATCH_GRADE_UPDATED'     => ['primary',   'bi-pencil-square',       'Nilai Massal Diperbarui'],
                            'BATCH_VIOLATION_UPDATED' => ['warning',   'bi-shield-exclamation',  'Pelanggaran Massal Diperbarui'],
                            'VIOLATION_LOGGED'        => ['danger',    'bi-exclamation-triangle','Pelanggaran Integritas'],
                            'window_blur'             => ['warning',   'bi-window',              'Pindah Jendela'],
                            'not_fullscreen'          => ['warning',   'bi-arrows-fullscreen',   'Keluar Layar Penuh'],
                            'screen_resize'           => ['warning',   'bi-arrows-angle-expand', 'Ubah Ukuran Layar'],
                            'fullscreen_exit'         => ['warning',   'bi-fullscreen-exit',     'Keluar Mode Layar Penuh'],
                            'copy_paste'              => ['warning',   'bi-clipboard-x',         'Salin / Tempel'],
                            'devtools_open'           => ['warning',   'bi-terminal',            'Developer Tools Dibuka'],
                            'tab_switch'              => ['danger',    'bi-arrows-move',         'Pindah Tab'],
                            'app_blur'                => ['danger',    'bi-app-indicator',       'Aplikasi Kehilangan Fokus'],
                            default                   => ['secondary', 'bi-dot', ucfirst(str_replace('_', ' ', strtolower((string) $log->event_type)))],
                        };

                        $userName = $log->student?->name
                            ?? ($log->payload['username'] ?? null)
                            ?? ($log->payload['name'] ?? null)
                            ?? (isset($log->payload['user_id']) ? 'Pengguna #'.$log->payload['user_id'] : 'Sistem Otentikasi');
                        $initial = strtoupper(mb_substr($userName, 0, 1));

                        $detail = [
                            'event'   => $eventConfig[2],
                            'kode'    => $log->event_type,
                            'pengguna'=> $userName,
                            'peran'   => $roleBadge[1],
                            'ip'      => $log->ip_address ?: '—',
                            'waktu'   => $log->occurred_at?->format('d/m/Y H:i:s') ?? '—',
                            'peserta' => $log->student ? $log->student->name.' ('.$log->student->nis.')' : null,
                            'kelas'   => $log->student?->classroom?->name,
                            'ujian'   => $log->examAttempt?->examSchedule?->title,
                            'payload' => $log->payload,
                        ];
                    @endphp
                    <tr class="transition-colors hover:bg-surface-muted/70">
                        @if($bolehKelola)
                            <td class="py-3 pl-4 pr-2 text-center align-middle">
                                <input type="checkbox" value="{{ $log->id }}"
                                       @change="$store.logManager.toggleItem({{ $log->id }}, $event)"
                                       :checked="$store.logManager.selectedIds.includes({{ $log->id }})"
                                       class="item-checkbox h-4 w-4 cursor-pointer rounded border-line-strong align-middle accent-primary-600"
                                       aria-label="Pilih baris log {{ $log->id }}">
                            </td>
                        @endif

                        {{-- Profil & Pengguna ── --}}
                        <td class="{{ $bolehKelola ? 'pl-2 pr-3' : 'pl-4 pr-3' }} py-3 align-middle">
                            <div class="flex items-center gap-3">
                                <div class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-600 text-[0.82rem] font-bold text-white shadow-xs ring-2 ring-surface">
                                    <span>{{ $initial }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="text-[0.82rem] leading-tight font-bold text-ink-strong">{{ $userName }}</span>
                                        <x-admin::badge variant="{{ $roleBadge[0] }}" size="xs">{{ $roleBadge[1] }}</x-admin::badge>
                                    </div>
                                    <div class="mt-0.5 text-[0.7rem] text-ink-muted">
                                        @if ($log->student)
                                            NIS: <span class="font-mono font-semibold text-ink">{{ $log->student->nis }}</span> · <span class="text-ink-muted">{{ $log->student->classroom?->name ?? '—' }}</span>
                                        @elseif (!empty($log->payload['user_id']))
                                            ID User: #{{ $log->payload['user_id'] }}
                                        @else
                                            Sistem Otentikasi
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        {{-- Aktivitas & Keterangan ── --}}
                        @php
                            $logDesc = $log->payload['description'] ?? $log->payload['reason'] ?? '';
                            $logKet  = data_get($log->payload, 'detail') ?? data_get($log->payload, 'keterangan') ?? '';
                        @endphp
                        <td class="px-3 py-3 align-middle">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin::badge :variant="$eventConfig[0]" size="xs" icon="bi {{ $eventConfig[1] }}">
                                    {{ $eventConfig[2] }}
                                </x-admin::badge>
                                @if (!empty($log->payload['number']))
                                    <span class="rounded border border-line-strong bg-surface-muted px-1.5 py-0.5 font-mono text-[0.62rem] text-ink-muted">
                                        {{ $log->payload['number'] }}
                                    </span>
                                @endif
                            </div>
                            @if ($logDesc !== '')
                                <p class="mt-1 mb-0 text-[0.75rem] text-ink">{{ $logDesc }}</p>
                            @endif
                            @if ($logKet !== '')
                                <div class="mt-0.5 font-mono text-[0.68rem] text-ink-muted">
                                    {{ $logKet }}
                                </div>
                            @endif
                        </td>

                        {{-- IP Address ── --}}
                        <td class="px-3 py-3 text-center align-middle">
                            <span class="font-mono text-ink-muted">{{ $log->ip_address ?? '—' }}</span>
                        </td>

                        {{-- Waktu ── --}}
                        <td class="px-3 py-3 text-center align-middle">
                            <span class="font-mono text-ink">{{ $log->occurred_at?->format('d/m/Y H:i:s') ?? '—' }}</span>
                        </td>

                        {{-- Aksi ── --}}
                        <td class="pl-3 pr-4 py-3 text-center align-middle">
                            <button type="button" @click="$store.logManager.bukaDetail(@js($detail))"
                                    class="btn-action btn-action-view"
                                    title="Lihat detail" aria-label="Lihat detail log {{ $log->id }}">
                                <i class="bi bi-eye-fill" aria-hidden="true"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $jumlahKolom }}">
                            <x-admin::empty-state icon="bi bi-journal-x" title="Tidak Ada Log Aktivitas" text="Tidak ada catatan aktivitas untuk filter yang dipilih." size="sm" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ── Pagination ── --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
        <div class="text-xs font-semibold text-slate-400">
            @if ($logs->total() === 0)
                Tidak ada entri
            @else
                Halaman <strong class="text-slate-600 dark:text-slate-300">{{ $logs->currentPage() }}</strong> dari <strong class="text-slate-600 dark:text-slate-300">{{ $logs->lastPage() }}</strong>
                &nbsp;&bull;&nbsp; <strong class="text-slate-600 dark:text-slate-300">{{ $logs->total() }}</strong> total entri
            @endif
        </div>
        <div>
            {{ $logs->links() }}
        </div>
    </div>
</x-admin::card>

{{-- ── Modal Detail ── --}}
<x-admin::modal id="modalDetailLog" title="Detail Rekaman Audit" subtitle="Keterangan lengkap satu baris log aktivitas" header-icon="bi bi-journal-text" size="modal-lg">
    <x-slot:body>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div>
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">Pengguna</div>
                <div class="text-sm font-semibold text-slate-800 dark:text-slate-100" x-text="$store.logManager.detail.pengguna"></div>
            </div>
            <div>
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">Peran</div>
                <div class="text-sm font-semibold text-slate-800 dark:text-slate-100" x-text="$store.logManager.detail.peran"></div>
            </div>
            <div>
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">Aktivitas</div>
                <div class="text-sm font-semibold text-slate-800 dark:text-slate-100" x-text="$store.logManager.detail.event"></div>
                <div class="font-mono text-[0.68rem] text-slate-400" x-text="$store.logManager.detail.kode"></div>
            </div>
            <div>
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">Waktu</div>
                <div class="font-mono text-sm text-slate-700 dark:text-slate-300" x-text="$store.logManager.detail.waktu"></div>
            </div>
            <div>
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">IP Address</div>
                <div class="font-mono text-sm text-slate-700 dark:text-slate-300" x-text="$store.logManager.detail.ip"></div>
            </div>
            <div x-show="$store.logManager.detail.peserta">
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">Peserta</div>
                <div class="text-sm font-semibold text-slate-800 dark:text-slate-100" x-text="$store.logManager.detail.peserta"></div>
                <div class="text-[0.68rem] text-slate-400" x-text="$store.logManager.detail.kelas"></div>
            </div>
            <div x-show="$store.logManager.detail.ujian">
                <div class="text-[0.68rem] font-semibold tracking-wider text-slate-400 uppercase">Jadwal Ujian</div>
                <div class="text-sm text-slate-700 dark:text-slate-300" x-text="$store.logManager.detail.ujian"></div>
            </div>
        </div>

        <div class="mt-4">
            <div class="mb-1 text-[0.68rem] font-bold tracking-wider text-slate-500 uppercase">Payload Mentah</div>
            <pre class="max-h-64 overflow-auto rounded-lg border border-line bg-surface-muted p-3 text-[0.7rem] leading-relaxed text-slate-700 dark:text-slate-300" x-text="JSON.stringify($store.logManager.detail.payload ?? {}, null, 2)"></pre>
        </div>
    </x-slot:body>
    <x-slot:footer>
        <x-admin::button variant="secondary" size="sm" @click="$store.modals.hide()">Tutup</x-admin::button>
    </x-slot:footer>
</x-admin::modal>

{{-- ── Modal Kosongkan Log ── --}}
<x-admin::modal id="modalClearLogs" title="Kosongkan Log Aktivitas" header-icon="bi bi-trash3">
    <x-slot:body>
        <div class="mb-3 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-rose-800 dark:border-rose-800/60 dark:bg-rose-950/40 dark:text-rose-200">
            <i class="bi bi-exclamation-triangle-fill mt-0.5 shrink-0 text-rose-600 dark:text-rose-400" aria-hidden="true"></i>
            <span class="text-xs leading-relaxed">
                Aksi ini <strong class="font-semibold">menghapus seluruh isi tabel audit trail</strong>, bukan hanya
                hasil filter yang tampil. Tindakan ini <strong class="font-semibold">tidak dapat dikembalikan</strong>.
            </span>
        </div>
        <label for="clear_password" class="mb-1 block text-xs font-semibold text-ink">Masukkan kata sandi konfirmasi</label>
        <input type="password" id="clear_password" name="clear_password" required autocomplete="current-password"
               placeholder="Kata sandi akun Anda"
               class="w-full rounded-lg border border-line-strong bg-surface py-1.5 pr-3 pl-3 text-xs text-ink-strong transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
    </x-slot:body>
    <x-slot:footer>
        <x-admin::button variant="outline" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
        <x-admin::button variant="danger" size="sm" icon="bi bi-trash3-fill" @click="$store.logManager.hapusSemuaLog()">Konfirmasi &amp; Hapus</x-admin::button>
    </x-slot:footer>
</x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
    // Store, bukan komponen x-data: tombol massal dirender di bar header layout,
    // di luar div konten, dan modal detail berada di luar pembungkus tabel.
    function daftarkanLogManager() {
        const token = () => document.querySelector('meta[name="csrf-token"]').content;

        // 422 dari validasi (mis. kata sandi salah) membawa pesan yang harus
        // ditampilkan apa adanya; sisanya pakai kalimat cadangan.
        const pesanGagal = async (res, cadangan) => {
            try {
                const isi = await res.json();
                if (isi && isi.errors && isi.errors.password) return isi.errors.password[0];
                if (isi && isi.message) return isi.message;
            } catch (e) { /* respons bukan JSON */ }
            return cadangan;
        };

        Alpine.store('logManager', {
            selectedIds: [],
            detail: {},

            toggleItem(id, ev) {
                if (ev.target.checked) {
                    if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
                } else {
                    this.selectedIds = this.selectedIds.filter((i) => i !== id);
                }
            },

            toggleSelectAll(ev) {
                this.selectedIds = ev.target.checked
                    ? Array.from(document.querySelectorAll('.item-checkbox')).map((cb) => Number(cb.value))
                    : [];
            },

            isAllSelected() {
                const total = document.querySelectorAll('.item-checkbox').length;
                return total > 0 && this.selectedIds.length === total;
            },

            bukaDetail(baris) {
                this.detail = baris;
                Alpine.store('modals').show('#modalDetailLog');
            },

            async hapusTerpilih() {
                if (!this.selectedIds.length) return;

                const tanya = 'Hapus ' + this.selectedIds.length + ' log terpilih? Tindakan ini tidak dapat dibatalkan.';
                const setuju = await window.cbtConfirm(tanya, { title: 'Hapus log terpilih', okText: 'Ya, hapus' });
                if (!setuju) return;

                const res = await fetch('{{ route('cbt.admin.logs.hapus_log', 'selected') }}', {
                    method: 'DELETE',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token(), 'Accept': 'application/json' },
                    body: JSON.stringify({ ids: this.selectedIds }),
                });

                if (res.ok) {
                    window.location.reload();
                    return;
                }

                window.cbtToast?.('error', await pesanGagal(res, 'Log terpilih gagal dihapus.'));
            },

            async hapusSemuaLog() {
                const pw = document.getElementById('clear_password');
                if (!pw || pw.value.trim() === '') {
                    pw?.focus();
                    window.cbtToast?.('warning', 'Kata sandi konfirmasi wajib diisi.');
                    return;
                }

                const res = await fetch('{{ route('cbt.admin.logs.clear') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token(), 'Accept': 'application/json' },
                    body: JSON.stringify({ days: 0, password: pw.value }),
                });

                if (res.ok) {
                    window.location.reload();
                    return;
                }

                window.cbtToast?.('error', await pesanGagal(res, 'Log aktivitas gagal dikosongkan.'));
            },
        });
    }

    if (window.Alpine) {
        daftarkanLogManager();
    } else {
        document.addEventListener('alpine:init', daftarkanLogManager);
    }
</script>
@endpush
