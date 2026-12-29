@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Rekap Nilai Akhir Rapor' }}@endsection
@section('page-title'){{ $judul ?? 'Rekap Nilai Akhir Rapor' }}@endsection
@section('page-icon', 'ri-calculator-fill')

@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted">{{ $namaKelas }}</span>
    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">KKM {{ $kkm }}</span>
@endsection

@section('page-actions')
    <a href="{{ route('cbt.guru.nilai.akhir_erapor', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
       class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-xs transition hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">
        <i class="ri ri-file-excel-2-line"></i> Excel e-Rapor
    </a>
    <button type="button" id="btnSaveAll"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 disabled:opacity-60">
        <i class="ri ri-save-line"></i> Simpan Akhir
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}"
       class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink-strong shadow-xs transition hover:bg-surface-muted">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('content')
@php
    $predikatBase = 'inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold';
    $predikatTones = [
        'primary' => $predikatBase.' border-primary-300 bg-primary-50 text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300',
        'success' => $predikatBase.' border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        'warning' => $predikatBase.' border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        'danger' => $predikatBase.' border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
        'secondary' => $predikatBase.' border-line bg-surface-muted text-ink-muted',
    ];
    $totalBobotAwal = (int) ($bobot['proses'] + $bobot['sts'] + $bobot['sas'] + $bobot['praktik']);
@endphp

<div class="space-y-4">
    {{-- ── Pembobotan & Sumber SAS CBT (Collapsible) ───────────────────────── --}}
    <details class="group overflow-hidden rounded-xl border border-line bg-surface shadow-xs" open>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-2.5 text-xs font-semibold text-ink-strong hover:bg-surface-muted/60">
            <span class="flex flex-wrap items-center gap-2">
                <i class="ri ri-equalizer-line text-primary"></i>
                Pembobotan Nilai Akhir &amp; Sumber SAS CBT
                <span id="badgeTotalBobot"
                      class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $totalBobotAwal === 100 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' }}">
                    Total: {{ $totalBobotAwal }}%
                </span>
            </span>
            <i class="ri ri-arrow-down-s-line text-ink-muted transition group-open:rotate-180"></i>
        </summary>
        <div class="space-y-3 border-t border-line bg-surface-muted/40 p-4">
            <form id="formBobot">
                @csrf
                <input type="hidden" name="mapel" value="{{ $subject_id }}">
                <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                <div class="grid grid-cols-2 items-end gap-3 lg:grid-cols-12">
                    @foreach(['proses' => 'Sumatif LM (TP)', 'sts' => 'STS', 'sas' => 'SAS', 'praktik' => 'Praktik'] as $key => $label)
                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold text-ink-muted" for="bobot{{ $key }}">{{ $label }}</label>
                            <div class="flex h-[34px] items-center overflow-hidden rounded-lg border border-line-strong bg-surface shadow-xs focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
                                <input type="number" min="0" max="100" step="5"
                                       class="w-full border-0 bg-transparent px-2 text-center font-mono text-xs font-bold text-ink-strong focus:outline-none"
                                       id="bobot{{ $key }}" name="bobot[{{ $key }}]" value="{{ $bobot[$key] }}">
                                <span class="flex h-full items-center border-l border-line bg-surface-muted px-2.5 text-xs text-ink-muted">%</span>
                            </div>
                        </div>
                    @endforeach
                    <div class="col-span-2 flex items-center gap-2.5 lg:col-span-4">
                        <button type="button" id="btnSaveBobot"
                                class="inline-flex h-[34px] shrink-0 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-bold text-white shadow-xs transition hover:bg-primary-dark disabled:opacity-50">
                            <i class="ri ri-save-line"></i> Simpan Bobot
                        </button>
                        <span class="text-[11px] leading-tight text-ink-muted">
                            Total wajib <strong class="text-ink-strong">100%</strong> sebagai dasar hitung.
                        </span>
                    </div>
                </div>
            </form>

            <div class="border-t border-line pt-3">
                <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-amber-100 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                            <i class="ri ri-flashlight-fill text-[11px]"></i>
                        </span>
                        <span class="text-xs font-bold text-ink-strong">Ambil Nilai Ujian SAS dari CBT</span>
                        <span class="inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/40 dark:text-indigo-300">
                            <i class="ri ri-shield-check-line text-[11px]"></i> Khusus Ujian SAS
                        </span>
                    </div>
                    <div id="jadwalSasStatusBadge" class="hidden items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"></div>
                </div>

                @if(empty($jadwal))
                    <div class="flex items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50/70 px-3.5 py-2.5 text-xs text-amber-900 dark:border-amber-800/70 dark:bg-amber-950/30 dark:text-amber-200">
                        <i class="ri ri-information-line mt-0.5 shrink-0 text-sm text-amber-600 dark:text-amber-400"></i>
                        <div>
                            <p class="font-semibold">Belum ada jadwal ujian CBT berjenis SAS untuk mapel &amp; kelas ini.</p>
                            <p class="mt-0.5 text-[11px] text-amber-800/80 dark:text-amber-300/80">
                                Pastikan jadwal ujian sudah dibuat dengan jenis ujian <strong>SAS</strong> pada periode aktif. Nilai SAS tetap bisa diisi manual atau diimpor dari Excel.
                            </p>
                        </div>
                    </div>
                @else
                    @php $sumberAktif = $sumberNilai ?? 'katrol'; @endphp
                    <div class="grid grid-cols-12 items-end gap-3">
                        <div class="col-span-12 lg:col-span-5">
                            <label class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted" for="pilihJadwalSas">
                                Jadwal Ujian SAS
                            </label>
                            <select id="pilihJadwalSas"
                                    class="h-[38px] w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                @foreach($jadwal as $j)
                                    <option value="{{ $j['id'] }}"
                                            data-hasil="{{ $j['hasil'] }}"
                                            data-sudah-koreksi="{{ $j['sudah_koreksi'] ?? $j['hasil'] }}"
                                            data-belum-koreksi="{{ $j['belum_koreksi'] ?? 0 }}">
                                        {{ $j['judul'] }} — {{ $j['mulai'] ? \Illuminate\Support\Carbon::parse($j['mulai'])->format('d M Y, H:i') : 'tanpa tanggal' }} ({{ $j['sudah_koreksi'] ?? $j['hasil'] }}/{{ $j['hasil'] }} dikoreksi)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-span-12 sm:col-span-7 lg:col-span-4">
                            <span class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-ink-muted">
                                Jenis Nilai yang Ditarik
                            </span>
                            <input type="hidden" id="sumberNilaiSas" value="{{ $sumberAktif }}">
                            <div class="grid h-[38px] grid-cols-2 rounded-lg border border-line-strong bg-surface-muted p-0.5" role="radiogroup" aria-label="Jenis nilai SAS yang ditarik">
                                <button type="button"
                                        data-sumber-sas-opt="katrol"
                                        role="radio"
                                        aria-checked="{{ $sumberAktif === 'katrol' ? 'true' : 'false' }}"
                                        class="sumber-sas-toggle flex items-center justify-center gap-1 rounded-md px-2 text-xs font-semibold transition {{ $sumberAktif === 'katrol' ? 'bg-surface text-primary shadow-xs ring-1 ring-line' : 'text-ink-muted hover:text-ink-strong' }}">
                                    <i class="ri ri-bar-chart-line text-[13px]"></i> Nilai Katrol
                                </button>
                                <button type="button"
                                        data-sumber-sas-opt="asli"
                                        role="radio"
                                        aria-checked="{{ $sumberAktif === 'asli' ? 'true' : 'false' }}"
                                        class="sumber-sas-toggle flex items-center justify-center gap-1 rounded-md px-2 text-xs font-semibold transition {{ $sumberAktif === 'asli' ? 'bg-surface text-primary shadow-xs ring-1 ring-line' : 'text-ink-muted hover:text-ink-strong' }}">
                                    <i class="ri ri-file-list-3-line text-[13px]"></i> Nilai Asli
                                </button>
                            </div>
                        </div>

                        <div class="col-span-12 sm:col-span-5 lg:col-span-3">
                            <button type="button" id="btnImportCbt"
                                    class="inline-flex h-[38px] w-full items-center justify-center gap-1.5 rounded-lg bg-amber-500 px-4 text-xs font-bold text-white shadow-xs transition hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400">
                                <i class="ri ri-download-cloud-2-line text-sm"></i> Tarik Nilai CBT
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-ink-muted">
                        <label for="timpaManualSas" class="inline-flex cursor-pointer items-center gap-2 font-medium text-ink-strong select-none">
                            <input id="timpaManualSas" type="checkbox" value="1"
                                   class="h-3.5 w-3.5 rounded border-line-strong text-primary focus:ring-primary">
                            <span>Timpa nilai SAS yang sudah diisi manual</span>
                        </label>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="inline-flex items-center gap-1">
                                <i class="ri ri-check-line text-emerald-600"></i> Hanya hasil yang <strong class="text-ink-strong">sudah dikoreksi</strong> yang ditarik
                            </span>
                            <span class="hidden text-line-strong sm:inline">|</span>
                            <span>
                                Pintasan: <kbd class="rounded border border-line bg-surface-muted px-1 py-0.5 font-mono text-[10px]">Enter</kbd>/<kbd class="rounded border border-line bg-surface-muted px-1 py-0.5 font-mono text-[10px]">↓</kbd>/<kbd class="rounded border border-line bg-surface-muted px-1 py-0.5 font-mono text-[10px]">↑</kbd> &middot; <kbd class="rounded border border-line bg-surface-muted px-1 py-0.5 font-mono text-[10px]">Ctrl+S</kbd>
                            </span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </details>

    {{-- ── Tabel Kalkulasi Nilai Akhir ─────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted px-4 py-3">
            <div class="flex flex-wrap items-center gap-2">
                <h6 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                    <i class="ri ri-table-line text-primary"></i> Kalkulasi Nilai Siswa Kelas {{ $namaKelas }}
                </h6>
                <span id="dirtyBadge" class="hidden items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                    <i class="ri ri-error-warning-fill"></i> <span id="dirtyCount">0</span> perubahan belum disimpan
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnOpenImport"
                        class="inline-flex items-center gap-1 rounded-lg border border-sky-300 bg-sky-50 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-100 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-300">
                    <i class="ri ri-file-upload-line"></i> Impor SAS
                </button>
                <a href="{{ route('cbt.guru.nilai.rekap_csv', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
                   class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-[11px] font-semibold text-ink-strong transition hover:bg-surface-muted">
                    <i class="ri ri-file-excel-2-line text-emerald-600"></i> Excel Rekap
                </a>
                <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
                   class="inline-flex items-center gap-1 rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-[11px] font-semibold text-ink-strong transition hover:bg-surface-muted">
                    <i class="ri ri-printer-line text-primary"></i> Cetak
                </a>
                @if($siswa->isNotEmpty())
                    <div class="relative">
                        <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted"></i>
                        <input type="search" id="cariSiswa" placeholder="Cari nama / NISN..."
                               class="w-44 rounded-lg border border-line-strong bg-surface py-1.5 pl-7 pr-2.5 text-xs text-ink-strong focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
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
            <form id="formNilaiAkhir">
                @csrf
                <input type="hidden" name="mapel" value="{{ $subject_id }}">
                <input type="hidden" name="kelas" value="{{ $classroom_id }}">
                @foreach(['proses', 'sts', 'sas', 'praktik'] as $key)
                    <input type="hidden" name="bobot[{{ $key }}]" value="{{ $bobot[$key] }}" data-bobot-hidden>
                @endforeach
                <div class="max-h-[70vh] overflow-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="sticky top-0 z-20 bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted shadow-xs">
                            <tr class="border-b border-line">
                                <th class="sticky left-0 z-30 w-[44px] bg-surface-muted px-2 py-2.5 text-center font-bold">No</th>
                                <th class="sticky left-[44px] z-30 min-w-[200px] bg-surface-muted px-3 py-2.5 text-left font-bold shadow-[2px_0_0_0_rgba(148,163,184,0.18)]">Nama Siswa / NISN</th>
                                <th class="w-[100px] px-3 py-2.5 text-center font-bold">Sumatif LM</th>
                                <th class="w-[88px] px-3 py-2.5 text-center font-bold">STS</th>
                                <th class="w-[110px] px-3 py-2.5 text-center font-bold">SAS (Ujian)</th>
                                <th class="w-[88px] px-3 py-2.5 text-center font-bold">Praktik</th>
                                <th class="w-[128px] bg-emerald-50/80 px-3 py-2.5 text-center font-bold text-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300">Nilai Akhir (e-Rapor)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach($siswa as $idx => $s)
                                @php
                                    $r = $rekap->get($s->id);
                                    $sasStr = $r['komponen']['sas'] === null ? '' : rtrim(rtrim(number_format((float) $r['komponen']['sas'], 2, '.', ''), '0'), '.');
                                    $predikatTone = $predikatTones[$r['predikat']['warna'] ?? 'secondary'] ?? $predikatTones['secondary'];
                                @endphp
                                <tr class="siswa-row transition hover:bg-surface-muted/60"
                                    data-search="{{ mb_strtolower($s->name.' '.($s->nisn ?? '')) }}">
                                    <td class="sticky left-0 z-10 bg-surface px-2 py-2 text-center font-mono font-bold text-ink-muted">{{ $idx + 1 }}</td>
                                    <td class="sticky left-[44px] z-10 bg-surface px-3 py-2 shadow-[2px_0_0_0_rgba(148,163,184,0.18)]">
                                        <div class="font-semibold text-ink-strong">{{ $s->name }}</div>
                                        <div class="font-mono text-[10px] text-ink-muted">{{ $s->nisn ?? '—' }}</div>
                                    </td>
                                    <td class="val-proses px-3 py-2 text-center font-mono text-ink-muted">{{ $r['komponen']['proses'] ?? '—' }}</td>
                                    <td class="val-sts px-3 py-2 text-center font-mono text-ink-muted">{{ $r['komponen']['sts'] ?? '—' }}</td>
                                    <td class="px-3 py-1.5 text-center">
                                        <input type="number" step="0.01" min="0" max="100"
                                               data-row="{{ $idx }}"
                                               data-initial="{{ $sasStr }}"
                                               class="val-sas mx-auto w-[80px] rounded-lg border border-line-strong bg-surface px-2 py-1.5 text-center font-mono text-xs font-bold text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                               name="nilai_sas[{{ $s->id }}]"
                                               value="{{ $sasStr }}"
                                               placeholder="—">
                                    </td>
                                    <td class="val-praktik px-3 py-2 text-center font-mono text-ink-muted">{{ $r['komponen']['praktik'] ?? '—' }}</td>
                                    <td class="cell-na bg-emerald-50/40 px-3 py-2 text-center font-mono text-sm font-extrabold text-emerald-600 dark:bg-emerald-950/15 dark:text-emerald-400"
                                        title="{{ $r['nilai_akhir'] === null ? '' : 'Asli: '.number_format((float) $r['nilai_akhir'], 2, '.', '') }}">
                                        {{ $r['nilai_rapor'] ?? '—' }}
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

{{-- ── Modal Impor SAS dari Excel ──────────────────────────────────────────── --}}
<div id="modalImportAkhir" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl">
        <div class="flex items-start justify-between border-b border-line bg-surface-muted px-5 py-3.5">
            <div>
                <h4 class="m-0 flex items-center gap-2 text-sm font-bold text-ink-strong">
                    <i class="ri ri-file-excel-2-line text-emerald-600"></i> Impor Nilai SAS dari Excel
                </h4>
                <p class="mt-0.5 text-xs text-ink-muted">{{ $namaMapel }} · {{ $namaKelas }}</p>
            </div>
            <button type="button" id="btnCloseImport" class="rounded-lg p-1 text-ink-muted transition hover:bg-surface hover:text-ink-strong" aria-label="Tutup">
                <i class="ri ri-close-line text-base"></i>
            </button>
        </div>
        <form id="formImportAkhir" class="space-y-4 p-5">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            <input type="hidden" name="id_guru" value="{{ $idGuruSelected }}">

            <div class="rounded-xl border border-line bg-surface-muted/60 p-3 text-xs leading-relaxed text-ink-muted">
                <p class="font-semibold text-ink-strong">Panduan:</p>
                <ol class="mt-1 list-decimal space-y-0.5 pl-4">
                    <li>Klik <strong>Unduh Excel</strong> untuk mendapatkan template rekap.</li>
                    <li>Isi nilai <strong>0–100</strong> pada kolom <strong>Nilai SAS</strong>.</li>
                    <li>Unggah kembali file tersebut. Nilai Rapor &amp; Predikat dihitung ulang otomatis; sel kosong tidak menghapus nilai lama.</li>
                </ol>
            </div>

            <div>
                <label for="fileImportAkhir" class="mb-1 block text-xs font-semibold text-ink-strong">Pilih File Excel (.xlsx / .xls)</label>
                <input type="file" id="fileImportAkhir" name="file" accept=".xlsx,.xls" required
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
    const PREDIKAT_BASE = 'cell-predikat inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold ';
    const PREDIKAT_TONES = {
        primary: PREDIKAT_BASE + 'border-primary-300 bg-primary-50 text-primary-700 dark:border-primary-800 dark:bg-primary-950/40 dark:text-primary-300',
        success: PREDIKAT_BASE + 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300',
        warning: PREDIKAT_BASE + 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300',
        danger: PREDIKAT_BASE + 'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300',
        secondary: PREDIKAT_BASE + 'border-line bg-surface-muted text-ink-muted'
    };
    const SPINNER = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const inputs = Array.prototype.slice.call(document.querySelectorAll('.val-sas'));
    const bobotInputs = Array.prototype.slice.call(document.querySelectorAll('#formBobot input[type="number"]'));
    const dirtyBadge = document.getElementById('dirtyBadge');
    const dirtyCountEl = document.getElementById('dirtyCount');
    const badgeTotalBobot = document.getElementById('badgeTotalBobot');
    const btnSaveBobot = document.getElementById('btnSaveBobot');
    const searchInput = document.getElementById('cariSiswa');
    const btnSave = document.getElementById('btnSaveAll');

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

    function bobot() {
        const ambil = function (key) {
            const el = document.querySelector('#formBobot input[name="bobot[' + key + ']"]');
            return el ? (parseFloat(el.value) || 0) : 0;
        };
        return { proses: ambil('proses'), sts: ambil('sts'), sas: ambil('sas'), praktik: ambil('praktik') };
    }

    function updateBobotBadge() {
        const b = bobot();
        const total = b.proses + b.sts + b.sas + b.praktik;
        if (btnSaveBobot) btnSaveBobot.disabled = (total !== 100);
        if (!badgeTotalBobot) return;
        badgeTotalBobot.textContent = 'Total: ' + total + '%';
        badgeTotalBobot.classList.toggle('bg-emerald-100', total === 100);
        badgeTotalBobot.classList.toggle('text-emerald-700', total === 100);
        badgeTotalBobot.classList.toggle('bg-rose-100', total !== 100);
        badgeTotalBobot.classList.toggle('text-rose-700', total !== 100);
    }

    function angkaSel(teks) {
        const bersih = teks.trim();
        if (bersih === '—' || bersih === '' || bersih === '-') return null;
        const v = parseFloat(bersih.replace(',', '.'));
        return isNaN(v) ? null : v;
    }

    function hitungNA(el) {
        const row = el.closest('tr');
        const b = bobot();
        const raw = el.value.trim();
        const sasVal = parseFloat(raw);
        const dirty = raw !== (el.dataset.initial || '');
        const low = raw !== '' && !isNaN(sasVal) && sasVal < KKM;

        el.classList.toggle('ring-1', dirty);
        el.classList.toggle('ring-sky-400', dirty);
        el.classList.toggle('bg-sky-50/70', dirty && !low);
        el.classList.toggle('border-rose-300', low);
        el.classList.toggle('bg-rose-50', low);
        el.classList.toggle('text-rose-700', low);
        el.classList.toggle('border-line-strong', !low);
        el.classList.toggle('bg-surface', !low && !dirty);
        el.classList.toggle('text-ink-strong', !low);

        const nilai = {
            proses: angkaSel(row.querySelector('.val-proses').textContent),
            sts: angkaSel(row.querySelector('.val-sts').textContent),
            sas: sasVal,
            praktik: angkaSel(row.querySelector('.val-praktik').textContent)
        };

        let total = 0, pakai = 0;
        Object.keys(nilai).forEach(function (k) {
            const v = nilai[k];
            if (v === null || v === undefined || isNaN(v) || b[k] <= 0) return;
            total += v * b[k];
            pakai += b[k];
        });

        const na = pakai > 0 ? Math.round((total / pakai) * 100) / 100 : null;
        const bulat = na === null ? null : Math.round(na);
        const cellNa = row.querySelector('.cell-na');
        if (cellNa) {
            cellNa.textContent = bulat === null ? '—' : String(bulat);
            cellNa.title = na === null ? '' : 'Asli: ' + na.toFixed(2);
            cellNa.classList.toggle('text-rose-600', bulat !== null && bulat < KKM);
            cellNa.classList.toggle('text-emerald-600', bulat === null || bulat >= KKM);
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
        hitungNA(el);
        el.addEventListener('input', function () {
            hitungNA(el);
            updateDirty();
        });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const targetRow = Number(el.dataset.row) + (e.key === 'ArrowUp' ? -1 : 1);
                const next = document.querySelector('.val-sas[data-row="' + targetRow + '"]');
                if (next) {
                    next.focus();
                    next.select();
                }
            }
        });
    });

    bobotInputs.forEach(function (el) {
        el.addEventListener('input', function () {
            updateBobotBadge();
            inputs.forEach(hitungNA);
        });
    });
    updateBobotBadge();

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('.siswa-row').forEach(function (tr) {
                tr.classList.toggle('hidden', q !== '' && !(tr.dataset.search || '').includes(q));
            });
        });
    }

    function simpanSemua() {
        const form = document.getElementById('formNilaiAkhir');
        if (!btnSave || !form || btnSave.disabled) return;

        const b = bobot();
        const totalBobot = b.proses + b.sts + b.sas + b.praktik;
        if (totalBobot !== 100) {
            notify('error', 'Total bobot harus 100%, sekarang ' + totalBobot + '%.');
            return;
        }

        document.querySelectorAll('input[data-bobot-hidden]').forEach(function (input) {
            const kunci = input.name.replace(/^bobot\[/, '').replace(/\]$/, '');
            input.value = b[kunci] ?? 0;
        });

        btnSave.disabled = true;
        btnSave.innerHTML = SPINNER;

        fetch('{{ route('cbt.guru.nilai.save_akhir') }}', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    if (!res.ok) throw json;
                    return json;
                });
            })
            .then(function (res) {
                inputs.forEach(function (el) {
                    el.dataset.initial = el.value.trim();
                    hitungNA(el);
                });
                updateDirty();
                notify('success', res.message || res.pesan || 'Nilai akhir tersimpan.');
            })
            .catch(function (xhr) {
                notify('error', (xhr && xhr.message) || 'Terjadi kesalahan sistem saat menyimpan nilai akhir.');
            })
            .finally(function () {
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="ri ri-save-line"></i> Simpan Akhir';
            });
    }

    if (btnSave) btnSave.addEventListener('click', simpanSemua);

    if (btnSaveBobot) {
        btnSaveBobot.addEventListener('click', function () {
            const b = bobot();
            const totalBobot = b.proses + b.sts + b.sas + b.praktik;
            if (totalBobot !== 100) {
                notify('error', 'Total pembobotan harus 100%, saat ini ' + totalBobot + '%.');
                return;
            }
            const formBobot = document.getElementById('formBobot');
            if (!formBobot || btnSaveBobot.disabled) return;

            btnSaveBobot.disabled = true;
            btnSaveBobot.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';

            fetch('{{ route('cbt.guru.nilai.save_bobot') }}', {
                method: 'POST',
                body: new FormData(formBobot),
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                credentials: 'same-origin',
            })
                .then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (d) {
                        if (!r.ok) throw new Error(d.message || 'Gagal menyimpan pembobotan.');
                        return d;
                    });
                })
                .then(function (d) {
                    document.querySelectorAll('input[data-bobot-hidden]').forEach(function (input) {
                        const kunci = input.name.replace(/^bobot\[/, '').replace(/\]$/, '');
                        input.value = b[kunci] ?? 0;
                    });
                    notify('success', d.message || 'Pembobotan tersimpan.');
                })
                .catch(function (err) {
                    notify('error', err.message || 'Gagal menyimpan pembobotan.');
                })
                .finally(function () {
                    btnSaveBobot.innerHTML = '<i class="ri ri-save-line"></i> Simpan Bobot';
                    updateBobotBadge();
                });
        });
    }

    // Tarik Nilai SAS dari CBT (khusus jadwal SAS)
    const jadwalSasEl = document.getElementById('pilihJadwalSas');
    const sumberNilaiSasEl = document.getElementById('sumberNilaiSas');
    const jadwalSasStatusBadge = document.getElementById('jadwalSasStatusBadge');
    const sumberSasToggles = document.querySelectorAll('.sumber-sas-toggle');
    const SAS_TOGGLE_ACTIVE = ['bg-surface', 'text-primary', 'shadow-xs', 'ring-1', 'ring-line'];
    const SAS_TOGGLE_IDLE = ['text-ink-muted', 'hover:text-ink-strong'];

    function segarkanStatusJadwalSas() {
        if (!jadwalSasEl || !jadwalSasStatusBadge) return;
        const opt = jadwalSasEl.options[jadwalSasEl.selectedIndex];
        if (!opt || !opt.value) {
            jadwalSasStatusBadge.classList.add('hidden');
            jadwalSasStatusBadge.classList.remove('inline-flex');
            return;
        }
        const total = Number(opt.dataset.hasil || 0);
        const sudah = Number(opt.dataset.sudahKoreksi || 0);
        const belum = Number(opt.dataset.belumKoreksi || 0);

        jadwalSasStatusBadge.classList.remove('hidden', 'border-amber-300', 'bg-amber-50', 'text-amber-800', 'border-emerald-300', 'bg-emerald-50', 'text-emerald-700', 'border-line', 'bg-surface', 'text-ink-muted');
        jadwalSasStatusBadge.classList.add('inline-flex');

        if (total === 0) {
            jadwalSasStatusBadge.classList.add('border-line', 'bg-surface', 'text-ink-muted');
            jadwalSasStatusBadge.innerHTML = '<i class="ri ri-time-line"></i> Belum ada hasil';
        } else if (belum > 0) {
            jadwalSasStatusBadge.classList.add('border-amber-300', 'bg-amber-50', 'text-amber-800');
            jadwalSasStatusBadge.innerHTML = '<i class="ri ri-error-warning-line"></i> ' + sudah + '/' + total + ' dikoreksi (' + belum + ' menunggu)';
        } else {
            jadwalSasStatusBadge.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
            jadwalSasStatusBadge.innerHTML = '<i class="ri ri-checkbox-circle-line"></i> ' + sudah + '/' + total + ' siap ditarik';
        }
    }

    function segarkanToggleSumberSas() {
        const mode = sumberNilaiSasEl ? sumberNilaiSasEl.value : 'katrol';
        sumberSasToggles.forEach(function (btn) {
            const active = btn.dataset.sumberSasOpt === mode;
            btn.setAttribute('aria-checked', active ? 'true' : 'false');
            SAS_TOGGLE_ACTIVE.forEach(function (c) { btn.classList.toggle(c, active); });
            SAS_TOGGLE_IDLE.forEach(function (c) { btn.classList.toggle(c, !active); });
        });
    }

    sumberSasToggles.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!sumberNilaiSasEl) return;
            sumberNilaiSasEl.value = btn.dataset.sumberSasOpt;
            segarkanToggleSumberSas();
        });
    });

    if (jadwalSasEl) {
        jadwalSasEl.addEventListener('change', segarkanStatusJadwalSas);
        segarkanStatusJadwalSas();
    }
    segarkanToggleSumberSas();

    const btnImportCbt = document.getElementById('btnImportCbt');
    if (btnImportCbt) {
        btnImportCbt.addEventListener('click', function () {
            const jadwalId = jadwalSasEl ? jadwalSasEl.value : '';
            if (!jadwalId) {
                notify('info', 'Belum ada jadwal ujian CBT berjenis SAS pada mapel dan kelas ini.');
                return;
            }
            const opt = jadwalSasEl.options[jadwalSasEl.selectedIndex];
            const sudahKoreksi = opt ? Number(opt.dataset.sudahKoreksi || 0) : 0;
            const totalHasil = opt ? Number(opt.dataset.hasil || 0) : 0;
            if (totalHasil > 0 && sudahKoreksi === 0) {
                notify('info', 'Belum ada hasil ujian pada jadwal ini yang selesai dikoreksi. Selesaikan koreksi terlebih dahulu.');
                return;
            }
            const sumberNilai = sumberNilaiSasEl ? sumberNilaiSasEl.value : 'katrol';
            const labelSumber = sumberNilai === 'asli' ? 'Nilai Asli (nilai murni)' : 'Nilai Katrol (nilai akhir)';
            Swal.fire({
                title: 'Tarik Nilai SAS dari CBT?',
                text: 'Akan menarik ' + labelSumber + ' dari hasil ujian SAS yang sudah selesai dikoreksi (' + sudahKoreksi + '/' + totalHasil + ' siswa siap).',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tarik Nilai',
                cancelButtonText: 'Batal'
            }).then(function (res) {
                if (!res.isConfirmed) return;
                const timpa = document.getElementById('timpaManualSas')?.checked ? 1 : 0;
                btnImportCbt.disabled = true;
                fetch('{{ route('cbt.guru.nilai.impor_cbt') }}', {
                    method: 'POST',
                    body: new URLSearchParams({
                        mapel: '{{ $subject_id }}',
                        kelas: '{{ $classroom_id }}',
                        jenis: 'sas',
                        jadwal: jadwalId,
                        sumber_nilai: sumberNilai,
                        timpa: timpa
                    }),
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    credentials: 'same-origin',
                })
                    .then(function (r) {
                        return r.json().catch(function () { return {}; }).then(function (d) {
                            if (!r.ok) throw new Error(d.message || 'Nilai CBT tidak dapat diambil.');
                            return d;
                        });
                    })
                    .then(function (d) {
                        notify('success', d.message || d.pesan || 'Nilai SAS dari CBT tersinkron.');
                        setTimeout(function () { window.location.reload(); }, 900);
                    })
                    .catch(function (err) {
                        notify('error', err.message || 'Nilai CBT tidak dapat diambil.');
                    })
                    .finally(function () {
                        btnImportCbt.disabled = false;
                    });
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

    // Modal Impor SAS dari Excel
    const modalImport = document.getElementById('modalImportAkhir');
    const btnOpenImport = document.getElementById('btnOpenImport');
    const btnCloseImport = document.getElementById('btnCloseImport');
    const btnCancelImport = document.getElementById('btnCancelImport');
    const formImport = document.getElementById('formImportAkhir');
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

            fetch('{{ route('cbt.guru.nilai.akhir_import') }}', {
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
                    notify('success', d.message || 'Nilai SAS berhasil diimpor.');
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
