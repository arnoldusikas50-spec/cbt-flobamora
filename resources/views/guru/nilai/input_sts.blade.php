@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Input Nilai STS' }}@endsection
@section('page-title'){{ $judul ?? 'Input Nilai STS' }}@endsection
@section('page-icon', 'ri-calendar-check-fill')

@if($namaMapel && $namaKelas)
@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted">{{ $namaKelas }}</span>
    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">KKM {{ $kkm }}</span>
@endsection
@endif

@section('page-actions')
    <button type="button" id="btnOpenImport"
            class="inline-flex items-center gap-1.5 rounded-lg border border-sky-300 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 shadow-xs transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
        <i class="ri ri-file-upload-line"></i> Impor Excel
    </button>
    <a href="{{ route('cbt.guru.nilai.sts_excel', array_filter(['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected])) }}"
       class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 shadow-xs transition hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
        <i class="ri ri-file-excel-2-line"></i> Unduh Excel
    </a>
    <button type="button" id="btnImportCbt"
            class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400">
        <i class="ri ri-flashlight-fill"></i> Ambil CBT
    </button>
    <button type="button" id="btnSaveAll"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 disabled:opacity-60">
        <i class="ri ri-save-line"></i> Simpan Semua
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}"
       class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong shadow-xs transition hover:bg-surface-muted">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('content')
<div class="space-y-4">
    {{-- ── Sumber Nilai CBT (Collapsible agar fokus ke tabel) ──────────────── --}}
    <details class="group overflow-hidden rounded-xl border border-line bg-surface shadow-xs" open>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-2.5 text-xs font-semibold text-ink-strong hover:bg-surface-muted/60">
            <span class="flex items-center gap-2">
                <i class="ri ri-flashlight-fill text-amber-500"></i>
                Sumber Nilai Ujian CBT &amp; Pintasan Input
            </span>
            <i class="ri ri-arrow-down-s-line text-ink-muted transition group-open:rotate-180"></i>
        </summary>
        <div class="border-t border-line bg-surface-muted/40 p-4">
            <div class="grid grid-cols-12 items-start gap-3 md:items-end">
                <div class="col-span-12 md:col-span-5">
                    <label class="mb-1 block text-xs font-bold text-ink-strong" for="pilihJadwal">Jadwal ujian sumber nilai</label>
                    <select id="pilihJadwal"
                            class="h-[36px] w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        @forelse($jadwal as $j)
                            <option value="{{ $j['id'] }}">
                                {{ $j['judul'] }} — {{ $j['mulai'] ?? 'tanpa tanggal' }} ({{ $j['hasil'] }} hasil)
                            </option>
                        @empty
                            <option value="">Tidak ada jadwal CBT milik Anda pada mapel/kelas ini</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-span-12 md:col-span-3">
                    <label for="timpaManual" class="flex cursor-pointer items-start gap-2 text-xs font-medium text-ink-strong">
                        <input id="timpaManual" type="checkbox" value="1"
                               class="mt-0.5 h-4 w-4 rounded border-line-strong text-primary focus:ring-primary">
                        <span>Timpa nilai yang sudah diisi manual</span>
                    </label>
                </div>
                <div class="col-span-12 text-[11px] leading-relaxed text-ink-muted md:col-span-4">
                    Nilai ditarik dari <strong class="text-ink-strong">final_score</strong> CBT. Gunakan
                    <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">Enter</kbd>/<kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">↓</kbd>/<kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">↑</kbd>
                    untuk berpindah siswa &amp; <kbd class="rounded border border-line bg-surface px-1 py-0.5 font-mono text-[10px]">Ctrl+S</kbd> untuk menyimpan.
                </div>
            </div>
        </div>
    </details>

    {{-- ── Tabel Nilai STS ─────────────────────────────────────────────────── --}}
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
        @else
            <form id="formNilaiSts">
                @csrf
                <input type="hidden" name="mapel" value="{{ $subject_id }}">
                <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                <div class="max-h-[70vh] overflow-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="sticky top-0 z-20 bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted shadow-xs">
                            <tr class="border-b border-line">
                                <th class="sticky left-0 z-30 w-[44px] bg-surface-muted px-2 py-2.5 text-center font-bold">No</th>
                                <th class="sticky left-[44px] z-30 min-w-[200px] bg-surface-muted px-3 py-2.5 text-left font-bold shadow-[2px_0_0_0_rgba(148,163,184,0.18)]">Nama Siswa / NISN</th>
                                <th class="w-[125px] px-3 py-2.5 text-center font-bold">Nilai CBT</th>
                                <th class="w-[140px] px-3 py-2.5 text-center font-bold">Nilai STS (Final)</th>
                                <th class="w-[130px] px-3 py-2.5 text-center font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($siswa as $idx => $s)
                                @php
                                    $row = $terisi->get($s->id);
                                    $darCbt = $cbt->get($s->id);
                                    $valStr = $row === null ? '' : rtrim(rtrim(number_format((float) $row->nilai, 2, '.', ''), '0'), '.');
                                @endphp
                                <tr class="siswa-row transition hover:bg-surface-muted/60"
                                    data-search="{{ mb_strtolower($s->name.' '.($s->nisn ?? '')) }}">
                                    <td class="sticky left-0 z-10 bg-surface px-2 py-2 text-center font-mono font-bold text-ink-muted">{{ $idx + 1 }}</td>
                                    <td class="sticky left-[44px] z-10 bg-surface px-3 py-2 shadow-[2px_0_0_0_rgba(148,163,184,0.18)]">
                                        <div class="font-semibold text-ink-strong">{{ $s->name }}</div>
                                        <div class="font-mono text-[10px] text-ink-muted">{{ $s->nisn ?? '—' }}</div>
                                    </td>
                                    <td class="px-3 py-2 text-center font-mono {{ $darCbt === null ? 'text-slate-400' : 'text-ink-strong' }}">
                                        @if($darCbt === null)
                                            <span title="Belum ada hasil ujian CBT untuk siswa ini">—</span>
                                        @else
                                            {{ number_format((float) $darCbt['nilai'], 2, '.', '') }}
                                            @if($row?->sumber === 'cbt')
                                                <i class="ri ri-check-double-line ml-1 text-emerald-600" title="Nilai STS ini hasil tarikan CBT"></i>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="px-3 py-1.5 text-center">
                                        <input type="number" step="0.01" min="0" max="100"
                                               data-row="{{ $idx }}"
                                               data-initial="{{ $valStr }}"
                                               class="nilai-input mx-auto w-[84px] rounded-lg border border-line-strong bg-surface px-2 py-1.5 text-center font-mono text-xs font-bold text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                               name="nilai_sts[{{ $s->id }}]"
                                               value="{{ $valStr }}"
                                               placeholder="—">
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <span class="status-badge inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[11px] font-semibold text-ink-muted">Belum diisi</span>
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
<div id="modalImportSts" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-start justify-between border-b border-line bg-surface-muted px-5 py-3.5">
            <div>
                <h4 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                    <i class="ri ri-file-excel-2-line text-emerald-600"></i> Impor Nilai STS dari Excel
                </h4>
                <p class="mt-0.5 text-xs text-ink-muted">{{ $namaMapel }} · {{ $namaKelas }}</p>
            </div>
            <button type="button" id="btnCloseImport" class="rounded-lg p-1 text-ink-muted transition hover:bg-surface hover:text-ink-strong" aria-label="Tutup">
                <i class="ri ri-close-line text-base"></i>
            </button>
        </div>
        <form id="formImportSts" class="space-y-4 p-5">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            <input type="hidden" name="id_guru" value="{{ $idGuruSelected }}">

            <div class="rounded-xl border border-line bg-surface-muted/60 p-3 text-xs leading-relaxed text-ink-muted">
                <p class="font-semibold text-ink-strong">Panduan:</p>
                <ol class="mt-1 list-decimal space-y-0.5 pl-4">
                    <li>Klik <strong>Unduh Excel</strong> untuk mendapatkan template resmi.</li>
                    <li>Isi nilai <strong>0–100</strong> pada kolom <strong>E (Nilai STS)</strong>.</li>
                    <li>Unggah kembali file tersebut. Sel kosong <strong>tidak</strong> menghapus nilai lama.</li>
                </ol>
            </div>

            <div>
                <label for="fileImportSts" class="mb-1 block text-xs font-semibold text-ink-strong">Pilih File Excel (.xlsx / .xls)</label>
                <input type="file" id="fileImportSts" name="file" accept=".xlsx,.xls" required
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
    const KKM = {{ (float) $kkm }};
    const STATUS_BASE = 'status-badge inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold ';
    const STATUS_TONES = {
        belum: STATUS_BASE + 'border-line bg-surface-muted text-ink-muted',
        tuntas: STATUS_BASE + 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        gagal: STATUS_BASE + 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300'
    };
    const SPINNER = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const inputs = Array.prototype.slice.call(document.querySelectorAll('.nilai-input'));
    const dirtyBadge = document.getElementById('dirtyBadge');
    const dirtyCountEl = document.getElementById('dirtyCount');
    const searchInput = document.getElementById('cariSiswa');
    const btnSave = document.getElementById('btnSaveAll');

    function notify(type, msg) {
        if (typeof window.cbtToast === 'function') {
            window.cbtToast(type, msg);
        } else if (window.Swal) {
            Swal.fire({
                icon: type,
                title: type === 'success' ? 'Berhasil' : (type === 'info' ? 'Info' : 'Gagal'),
                text: msg,
                timer: type === 'success' ? 1600 : undefined,
                showConfirmButton: type !== 'success'
            });
        }
    }

    function updateStatus(el) {
        const tr = el.closest('tr');
        const raw = el.value.trim();
        const val = parseFloat(raw);
        const dirty = raw !== (el.dataset.initial || '');
        const low = raw !== '' && !isNaN(val) && val < KKM;
        const badge = tr ? tr.querySelector('.status-badge') : null;

        el.classList.toggle('ring-1', dirty);
        el.classList.toggle('ring-sky-400', dirty);
        el.classList.toggle('bg-sky-50/70', dirty && !low);
        el.classList.toggle('border-rose-300', low);
        el.classList.toggle('bg-rose-50', low);
        el.classList.toggle('text-rose-700', low);
        el.classList.toggle('border-line-strong', !low);
        el.classList.toggle('bg-surface', !low && !dirty);
        el.classList.toggle('text-ink-strong', !low);

        if (badge) {
            if (raw === '' || isNaN(val)) {
                badge.textContent = 'Belum diisi';
                badge.className = STATUS_TONES.belum;
            } else if (val >= KKM) {
                badge.textContent = 'Tuntas';
                badge.className = STATUS_TONES.tuntas;
            } else {
                badge.textContent = 'Belum Tuntas';
                badge.className = STATUS_TONES.gagal;
            }
        }
    }

    function updateDirty() {
        const count = inputs.filter(function (el) { return el.value.trim() !== (el.dataset.initial || ''); }).length;
        if (dirtyBadge && dirtyCountEl) {
            dirtyCountEl.textContent = String(count);
            dirtyBadge.classList.toggle('hidden', count === 0);
            dirtyBadge.classList.toggle('inline-flex', count > 0);
        }
    }

    inputs.forEach(function (el) {
        updateStatus(el);
        el.addEventListener('input', function () {
            updateStatus(el);
            updateDirty();
        });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const targetRow = Number(el.dataset.row) + (e.key === 'ArrowUp' ? -1 : 1);
                const next = document.querySelector('.nilai-input[data-row="' + targetRow + '"]');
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
                tr.classList.toggle('hidden', q !== '' && !(tr.dataset.search || '').includes(q));
            });
        });
    }

    function postJson(url, data, then) {
        const body = data instanceof FormData ? data : new URLSearchParams(data);
        fetch(url, {
            method: 'POST',
            body: body,
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    then(res.ok, json);
                });
            })
            .catch(function () { then(false, {}); });
    }

    function simpanSemua() {
        const form = document.getElementById('formNilaiSts');
        if (!btnSave || !form || btnSave.disabled) return;
        btnSave.disabled = true;
        btnSave.innerHTML = SPINNER;

        postJson('{{ route('cbt.guru.nilai.save_sts') }}', new FormData(form), function (ok, res) {
            if (ok) {
                inputs.forEach(function (el) {
                    el.dataset.initial = el.value.trim();
                    updateStatus(el);
                });
                updateDirty();
            }
            notify(ok ? 'success' : 'error', res.message || res.pesan || (ok ? 'Nilai STS tersimpan.' : 'Gagal menyimpan.'));
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="ri ri-save-line"></i> Simpan Semua';
        });
    }

    if (btnSave) btnSave.addEventListener('click', simpanSemua);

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

    // Tarik dari CBT
    const btnImportCbt = document.getElementById('btnImportCbt');
    if (btnImportCbt) {
        btnImportCbt.addEventListener('click', function () {
            const jadwalId = document.getElementById('pilihJadwal').value;
            if (!jadwalId) {
                notify('info', 'Belum ada jadwal ujian CBT Anda pada mapel dan kelas ini.');
                return;
            }
            Swal.fire({
                title: 'Tarik Nilai dari CBT?',
                text: 'Nilai STS siswa kelas ini akan diambil dari hasil ujian pada jadwal terpilih.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tarik Nilai',
                cancelButtonText: 'Batal'
            }).then(function (res) {
                if (!res.isConfirmed) return;
                postJson('{{ route('cbt.guru.nilai.impor_cbt') }}', {
                    mapel: '{{ $subject_id }}',
                    kelas: '{{ $classroom_id }}',
                    jenis: 'sts',
                    jadwal: jadwalId,
                    timpa: document.getElementById('timpaManual').checked ? 1 : 0
                }, function (ok, hasil) {
                    if (!ok) {
                        notify('error', hasil.message || 'Nilai CBT tidak dapat diambil.');
                        return;
                    }
                    notify('success', hasil.message || hasil.pesan || 'Nilai CBT tersinkron.');
                    setTimeout(function () { window.location.reload(); }, 900);
                });
            });
        });
    }

    // Modal Impor Excel
    const modalImport = document.getElementById('modalImportSts');
    const btnOpenImport = document.getElementById('btnOpenImport');
    const btnCloseImport = document.getElementById('btnCloseImport');
    const btnCancelImport = document.getElementById('btnCancelImport');
    const formImport = document.getElementById('formImportSts');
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

            fetch('{{ route('cbt.guru.nilai.sts_import') }}', {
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
                    notify('success', d.message || 'Nilai STS berhasil diimpor.');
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
});
</script>
@endpush
