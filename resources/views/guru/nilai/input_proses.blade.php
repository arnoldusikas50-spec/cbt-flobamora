@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Input Nilai Formatif' }}@endsection
@section('page-title'){{ $judul ?? 'Input Nilai Formatif' }}@endsection
@section('page-icon', 'ri-edit-box-line')

@if($namaMapel && $namaKelas)
@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted">{{ $namaKelas }}</span>
    <small class="text-ink-muted">
        <i class="ri ri-calendar-2-line mr-1"></i>{{ $periode['tahun'] > 0 ? 'Periode aktif' : 'Periode belum dipilih' }}
    </small>
@endsection
@endif

@section('page-actions')
    <button type="button" id="btnOpenImport"
            class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 shadow-xs transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
        <i class="ri ri-file-upload-line"></i> Impor Excel
    </button>
    <a href="{{ route('cbt.guru.nilai.proses_excel', array_filter(['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected])) }}"
       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-xs transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
        <i class="ri ri-file-excel-2-line"></i> Unduh Excel
    </a>
    <button type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 disabled:opacity-60"
            id="btnSaveAll">
        <i class="ri ri-save-line"></i> Simpan Semua
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}"
       class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong shadow-xs transition hover:bg-surface-muted">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('content')
@php
    $kkmVal = (float) ($kkm ?? 75);
    $totalSel = $siswa->count() * $listTp->count();
    $terisiAwal = 0;
    $sumSemua = 0.0;
    $bawahKkm = 0;

    foreach ($siswa as $s) {
        $vals = [];
        foreach ($listTp as $tp) {
            $r = $terisi->get($s->id.'_'.$tp->id);
            if ($r !== null) {
                $terisiAwal++;
                $vals[] = (float) $r->nilai;
            }
        }
        if ($vals !== []) {
            $avg = array_sum($vals) / count($vals);
            $sumSemua += $avg;
            if ($avg < $kkmVal) {
                $bawahKkm++;
            }
        }
    }
    $persenIsi = $totalSel > 0 ? (int) round(($terisiAwal / $totalSel) * 100) : 0;
@endphp

<div class="space-y-4">
    {{-- ── Petunjuk & Keterangan Kode TP (Collapsible) ─────────────────────── --}}
    @if($listTp->isEmpty())
        <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm text-amber-800 shadow-xs dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
            <i class="ri ri-error-warning-fill mt-0.5 text-amber-600 dark:text-amber-400"></i>
            <span>Belum ada Tujuan Pembelajaran pada mapel ini. Isi dulu di
                <a href="{{ route('cbt.guru.tujuan.index') }}" class="font-semibold underline">Tujuan Pembelajaran</a> supaya kolom nilai tersedia.</span>
        </div>
    @else
        <details class="group overflow-hidden rounded-xl border border-line bg-surface shadow-xs">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-2.5 text-xs font-semibold text-ink-strong hover:bg-surface-muted/60">
                <span class="flex items-center gap-2">
                    <i class="ri ri-information-line text-primary"></i>
                    Keterangan Kode TP &amp; Pintasan Input Cepat
                    <span class="rounded-full bg-surface-muted px-2 py-0.5 font-mono text-[10px] text-ink-muted">{{ $listTp->count() }} TP</span>
                </span>
                <i class="ri ri-arrow-down-s-line text-ink-muted transition group-open:rotate-180"></i>
            </summary>
            <div class="border-t border-line bg-surface-muted/40 px-4 py-3 text-xs">
                <p class="mb-2.5 text-ink-muted">
                    Rentang nilai <strong>0–100</strong>. Kosongkan sel untuk menghapus nilai tersimpan. Gunakan
                    <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">Enter</kbd> /
                    <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">↓</kbd>
                    untuk pindah ke siswa berikutnya,
                    <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">↑</kbd> ke atas, dan
                    <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">Ctrl+S</kbd> untuk menyimpan.
                </p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($listTp as $tp)
                        <div class="rounded-lg border border-line bg-surface px-3 py-2">
                            <span class="inline-flex items-center rounded bg-primary-600 px-1.5 py-0.5 font-mono text-[10px] font-bold text-white">{{ $tp->kode }}</span>
                            <p class="mt-1 text-[11px] leading-snug text-ink-muted">{{ $tp->deskripsi }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </details>
    @endif

    {{-- ── Tabel Input Nilai ───────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted px-4 py-3">
            <div class="flex flex-wrap items-center gap-2">
                <h6 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                    <i class="ri ri-table-line text-primary"></i> Daftar Siswa Kelas {{ $namaKelas }}
                </h6>
                <span id="dirtyBadge" class="hidden items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    <i class="ri ri-error-warning-fill"></i> <span id="dirtyCount">0</span> perubahan belum disimpan
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($siswa->isNotEmpty())
                    <div class="relative">
                        <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                        <input type="search" id="cariSiswa" placeholder="Cari nama / NISN..."
                               class="w-48 rounded-lg border border-line-strong bg-surface py-1.5 pl-7 pr-2.5 text-xs text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                @endif
                <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                    {{ $siswa->count() }} Siswa
                </span>
            </div>
        </div>

        @if($siswa->isEmpty())
            <div class="py-12 text-center text-ink-muted">
                <i class="ri ri-group-line mb-2 block text-[2.5rem] opacity-40"></i>
                <p class="text-sm font-medium">Belum ada siswa terdaftar pada kelas ini.</p>
            </div>
        @elseif($listTp->isEmpty())
            <div class="py-10 text-center text-xs text-ink-muted">Tidak ada kolom nilai yang bisa diisi.</div>
        @else
            <form id="formNilaiProses">
                @csrf
                <input type="hidden" name="mapel" value="{{ $subject_id }}">
                <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                <div class="max-h-[70vh] overflow-auto">
                    <table class="w-full border-collapse text-xs" id="tabelNilaiProses">
                        <thead class="sticky top-0 z-20 bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted shadow-xs">
                            <tr class="border-b border-line">
                                <th class="sticky left-0 z-30 w-[44px] bg-surface-muted px-2 py-2.5 text-center font-bold">No</th>
                                <th class="sticky left-[44px] z-30 min-w-[190px] bg-surface-muted px-3 py-2.5 text-left font-bold shadow-[2px_0_0_0_rgba(148,163,184,0.18)]">Nama Siswa / NISN</th>
                                @foreach($listTp as $tp)
                                    <th class="min-w-[88px] px-2 py-2.5 text-center font-bold" title="{{ $tp->deskripsi }}">
                                        <span class="inline-flex items-center rounded-md bg-primary-600 px-2 py-0.5 font-mono text-[10px] font-bold text-white">{{ $tp->kode }}</span>
                                    </th>
                                @endforeach
                                <th class="w-[92px] bg-emerald-50/80 px-3 py-2.5 text-center font-bold text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">Rerata</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($siswa as $idx => $s)
                                @php
                                    $punya = collect($listTp)->map(fn ($tp) => $terisi->get($s->id.'_'.$tp->id))
                                        ->filter(fn ($row) => $row !== null);
                                    $tampil = $punya->isEmpty() ? null : round((float) $punya->avg('nilai'), 2);
                                @endphp
                                <tr class="siswa-row transition hover:bg-surface-muted/60"
                                    data-search="{{ mb_strtolower($s->name.' '.($s->nisn ?? '')) }}"
                                    data-row-index="{{ $idx }}">
                                    <td class="sticky left-0 z-10 bg-surface px-2 py-2 text-center font-mono font-bold text-ink-muted">{{ $idx + 1 }}</td>
                                    <td class="sticky left-[44px] z-10 bg-surface px-3 py-2 shadow-[2px_0_0_0_rgba(148,163,184,0.18)]">
                                        <div class="font-semibold text-ink-strong">{{ $s->name }}</div>
                                        <div class="font-mono text-[10px] text-ink-muted">{{ $s->nisn ?? '—' }}</div>
                                    </td>
                                    @foreach($listTp as $colIdx => $tp)
                                        @php
                                            $row = $terisi->get($s->id.'_'.$tp->id);
                                            $valStr = $row === null ? '' : rtrim(rtrim(number_format((float) $row->nilai, 2, '.', ''), '0'), '.');
                                            $isLow = $row !== null && (float) $row->nilai < $kkmVal;
                                        @endphp
                                        <td class="px-2 py-1.5 text-center">
                                            <input type="number" step="0.01" min="0" max="100"
                                                   data-col="{{ $colIdx }}"
                                                   data-row="{{ $idx }}"
                                                   data-initial="{{ $valStr }}"
                                                   class="nilai-input mx-auto w-[72px] rounded-lg border px-2 py-1.5 text-center font-mono text-xs font-bold shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 {{ $isLow ? 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-300' : 'border-line-strong bg-surface text-ink-strong' }}"
                                                   name="nilai[{{ $s->id }}][{{ $tp->id }}]"
                                                   value="{{ $valStr }}"
                                                   placeholder="—">
                                        </td>
                                    @endforeach
                                    <td class="rerata-cell bg-emerald-50/40 px-3 py-2 text-center font-mono text-xs font-extrabold dark:bg-emerald-950/15 {{ $tampil !== null && $tampil < $kkmVal ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ $tampil === null ? '—' : number_format($tampil, 2, '.', '') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        @endif
    </x-admin::card>
</div>

{{-- ── Modal Impor Excel ───────────────────────────────────────────────────── --}}
<div id="modalImportProses" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-start justify-between border-b border-line bg-surface-muted px-5 py-3.5">
            <div>
                <h4 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                    <i class="ri ri-file-excel-2-line text-emerald-600"></i> Impor Nilai dari Excel
                </h4>
                <p class="mt-0.5 text-xs text-ink-muted">{{ $namaMapel }} · {{ $namaKelas }}</p>
            </div>
            <button type="button" id="btnCloseImport" class="rounded-lg p-1 text-ink-muted transition hover:bg-surface hover:text-ink-strong" aria-label="Tutup">
                <i class="ri ri-close-line text-base"></i>
            </button>
        </div>
        <form id="formImportProses" class="space-y-4 p-5">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            <input type="hidden" name="id_guru" value="{{ $idGuruSelected }}">

            <div class="rounded-xl border border-line bg-surface-muted/60 p-3 text-xs leading-relaxed text-ink-muted">
                <p class="font-semibold text-ink-strong">Panduan:</p>
                <ol class="mt-1 list-decimal space-y-0.5 pl-4">
                    <li>Klik <strong>Unduh Excel</strong> untuk mendapatkan template resmi.</li>
                    <li>Isi nilai <strong>0–100</strong> pada kolom Kode TP (jangan ubah baris header 11).</li>
                    <li>Unggah kembali file tersebut. Sel kosong <strong>tidak</strong> menghapus nilai lama.</li>
                </ol>
            </div>

            <div>
                <label for="fileImportProses" class="mb-1 block text-xs font-semibold text-ink-strong">Pilih File Excel (.xlsx / .xls)</label>
                <input type="file" id="fileImportProses" name="file" accept=".xlsx,.xls" required
                       class="block w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs text-ink-strong file:mr-3 file:rounded-md file:border-0 file:bg-primary/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/20">
            </div>

            <div class="flex justify-end gap-2 border-t border-line pt-3">
                <button type="button" id="btnCancelImport"
                        class="rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong transition hover:bg-surface-muted">
                    Batal
                </button>
                <button type="submit" id="btnSubmitImport"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-primary-dark disabled:opacity-60">
                    <i class="ri ri-upload-2-line"></i> Unggah &amp; Impor
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const KKM = {{ $kkmVal }};
    const btn = document.getElementById('btnSaveAll');
    const form = document.getElementById('formNilaiProses');
    const searchInput = document.getElementById('cariSiswa');
    const dirtyBadge = document.getElementById('dirtyBadge');
    const dirtyCountEl = document.getElementById('dirtyCount');
    const inputs = Array.prototype.slice.call(document.querySelectorAll('.nilai-input'));
    const totalSel = inputs.length;

    function notify(type, msg) {
        if (typeof window.cbtToast === 'function') {
            window.cbtToast(type, msg);
        } else if (window.Swal) {
            Swal.fire({
                icon: type,
                title: type === 'success' ? 'Berhasil' : 'Gagal',
                text: msg,
                timer: type === 'success' ? 1600 : undefined,
                showConfirmButton: type !== 'success'
            });
        }
    }

    function updateInputStyle(el) {
        const raw = el.value.trim();
        const val = parseFloat(raw);
        const dirty = raw !== (el.dataset.initial || '');
        const low = raw !== '' && !isNaN(val) && val < KKM;

        el.classList.toggle('ring-1', dirty);
        el.classList.toggle('ring-sky-400', dirty);
        el.classList.toggle('bg-sky-50/70', dirty && !low);
        el.classList.toggle('border-rose-300', low);
        el.classList.toggle('bg-rose-50', low);
        el.classList.toggle('text-rose-700', low);
        el.classList.toggle('border-line-strong', !low);
        el.classList.toggle('bg-surface', !low && !dirty);
        el.classList.toggle('text-ink-strong', !low);
    }

    function hitungSemua() {
        let filled = 0;
        let dirtyCount = 0;
        let sumAvg = 0;
        let countAvg = 0;
        let belowKkm = 0;

        document.querySelectorAll('.siswa-row').forEach(function (tr) {
            let rowTotal = 0;
            let rowCount = 0;

            tr.querySelectorAll('.nilai-input').forEach(function (el) {
                const raw = el.value.trim();
                if (raw !== (el.dataset.initial || '')) dirtyCount++;
                const val = parseFloat(raw);
                if (raw !== '' && !isNaN(val)) {
                    filled++;
                    rowTotal += val;
                    rowCount++;
                }
            });

            const cell = tr.querySelector('.rerata-cell');
            if (cell) {
                if (rowCount > 0) {
                    const avg = rowTotal / rowCount;
                    cell.textContent = avg.toFixed(2);
                    cell.classList.toggle('text-rose-600', avg < KKM);
                    cell.classList.toggle('text-emerald-600', avg >= KKM);
                    sumAvg += avg;
                    countAvg++;
                    if (avg < KKM) belowKkm++;
                } else {
                    cell.textContent = '—';
                    cell.classList.remove('text-rose-600');
                    cell.classList.add('text-emerald-600');
                }
            }
        });

        const pct = totalSel > 0 ? Math.round((filled / totalSel) * 100) : 0;
        const elTerisi = document.getElementById('statTerisi');
        const elPersen = document.getElementById('statPersen');
        const elBar = document.getElementById('statBar');
        const elAvg = document.getElementById('statRerataKelas');
        const elBelow = document.getElementById('statBawahKkm');

        if (elTerisi) elTerisi.textContent = filled + ' / ' + totalSel;
        if (elPersen) elPersen.textContent = pct + '%';
        if (elBar) elBar.style.width = pct + '%';
        if (elAvg) elAvg.textContent = countAvg > 0 ? (sumAvg / countAvg).toFixed(2) : '—';
        if (elBelow) {
            elBelow.textContent = String(belowKkm);
            elBelow.classList.toggle('text-rose-600', belowKkm > 0);
            elBelow.classList.toggle('text-emerald-600', belowKkm === 0);
        }

        if (dirtyBadge && dirtyCountEl) {
            dirtyCountEl.textContent = String(dirtyCount);
            dirtyBadge.classList.toggle('hidden', dirtyCount === 0);
            dirtyBadge.classList.toggle('inline-flex', dirtyCount > 0);
        }
    }

    inputs.forEach(function (el) {
        el.addEventListener('input', function () {
            updateInputStyle(el);
            hitungSemua();
        });

        // Navigasi ala Excel: Enter / Panah Bawah / Panah Atas
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const delta = e.key === 'ArrowUp' ? -1 : 1;
                const targetRow = Number(el.dataset.row) + delta;
                const col = el.dataset.col;
                const next = document.querySelector('.nilai-input[data-row="' + targetRow + '"][data-col="' + col + '"]');
                if (next) {
                    next.focus();
                    next.select();
                }
            }
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.siswa-row').forEach(function (tr) {
                const hay = tr.dataset.search || '';
                tr.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        });
    }

    function simpanSemua() {
        if (!btn || !form || btn.disabled) return;
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';

        fetch('{{ route('cbt.guru.nilai.save_proses') }}', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                if (!res.ok) throw res;
                return res.json();
            })
            .then(function (res) {
                inputs.forEach(function (el) {
                    el.dataset.initial = el.value.trim();
                    updateInputStyle(el);
                });
                hitungSemua();
                notify('success', res.message || res.pesan || 'Nilai formatif tersimpan.');
            })
            .catch(function (xhr) {
                const fallback = 'Terjadi kesalahan sistem saat menyimpan nilai.';
                const msgPromise = (xhr && typeof xhr.json === 'function')
                    ? xhr.json().then(function (j) { return (j && j.message) || fallback; }).catch(function () { return fallback; })
                    : Promise.resolve(fallback);
                msgPromise.then(function (m) { notify('error', m); });
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="ri ri-save-line"></i> Simpan Semua';
            });
    }

    if (btn) btn.addEventListener('click', simpanSemua);

    // ── Modal Impor Excel ─────────────────────────────────────────────────
    const modalImport = document.getElementById('modalImportProses');
    const btnOpenImport = document.getElementById('btnOpenImport');
    const btnCloseImport = document.getElementById('btnCloseImport');
    const btnCancelImport = document.getElementById('btnCancelImport');
    const formImport = document.getElementById('formImportProses');
    const btnSubmitImport = document.getElementById('btnSubmitImport');

    function toggleImport(show) {
        if (!modalImport) return;
        modalImport.classList.toggle('hidden', !show);
        modalImport.classList.toggle('flex', show);
    }

    if (btnOpenImport) btnOpenImport.addEventListener('click', function () { toggleImport(true); });
    if (btnCloseImport) btnCloseImport.addEventListener('click', function () { toggleImport(false); });
    if (btnCancelImport) btnCancelImport.addEventListener('click', function () { toggleImport(false); });
    if (modalImport) {
        modalImport.addEventListener('click', function (e) {
            if (e.target === modalImport) toggleImport(false);
        });
    }

    if (formImport) {
        formImport.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!btnSubmitImport || btnSubmitImport.disabled) return;

            btnSubmitImport.disabled = true;
            btnSubmitImport.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Mengimpor...';

            fetch('{{ route('cbt.guru.nilai.proses_import') }}', {
                method: 'POST',
                body: new FormData(formImport),
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            })
                .then(function (res) {
                    return res.json().then(function (d) {
                        if (!res.ok) throw new Error(d.message || 'Gagal mengimpor file Excel.');
                        return d;
                    });
                })
                .then(function (d) {
                    toggleImport(false);
                    notify('success', d.message || 'Nilai berhasil diimpor.');
                    setTimeout(function () { window.location.reload(); }, 900);
                })
                .catch(function (err) {
                    notify('error', err.message || 'Gagal mengimpor file Excel.');
                })
                .finally(function () {
                    btnSubmitImport.disabled = false;
                    btnSubmitImport.innerHTML = '<i class="ri ri-upload-2-line"></i> Unggah &amp; Impor';
                });
        });
    }

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            simpanSemua();
        }
    });

    window.addEventListener('beforeunload', function (e) {
        const hasDirty = inputs.some(function (el) { return el.value.trim() !== (el.dataset.initial || ''); });
        if (hasDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    hitungSemua();
});
</script>
@endpush
