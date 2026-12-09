@extends('layouts.cbt_admin')

@section('title')
{{ $modul->judul }}
@endsection
@section('page-title')
{{ $modul->judul }}
@endsection
@section('page-icon', 'ri-book-open-line')

@section('styles')
<style>
@media print {
    body * { visibility: hidden !important; }
    #a4-preview-canvas, #a4-preview-canvas * { visibility: visible !important; }
    #a4-preview-canvas {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 210mm !important;
        margin: 0 !important;
        padding: 15mm 20mm !important;
        box-shadow: none !important;
        border: none !important;
    }
    @page { size: A4 portrait; margin: 0; }
}
</style>
@endsection

@section('content')
@php
    $isLocked = in_array($modul->status, ['final', 'dicetak', 'disahkan'], true);
    $pengesahanAktif = $modul->pengesahan->firstWhere('versi', $modul->versi);
    $stepMap = ['draft' => 1, 'generating' => 1, 'failed' => 1, 'review' => 1, 'final' => 2, 'dicetak' => 3, 'disahkan' => 4];
    $currentStep = $stepMap[$modul->status] ?? 1;
@endphp

<div class="space-y-4" x-data="modulAjarShow()">
    {{-- Toolbar Sticky Pratinjau & Editor --}}
    <div class="sticky top-2 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
        <div class="flex items-start gap-3 min-w-0">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 border border-blue-100">
                <i class="ri-file-list-3-line text-lg"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                    <a href="{{ route('cbt.admin.dashboard') }}" class="text-blue-600 hover:underline">DASHBOARD</a>
                    <span class="mx-1">/</span>
                    <a href="{{ route('cbt.guru.modul_ajar.index') }}" class="text-blue-600 hover:underline">MODUL AJAR</a>
                    <span class="mx-1">/</span>
                    <span x-text="mode === 'preview' ? 'PRATINJAU KERTAS A4' : 'EDITOR MODUL'"></span>
                </div>
                <h2 class="truncate text-sm font-bold text-slate-800 max-w-md">{{ $modul->judul }}</h2>
                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                        <i class="ri-pencil-line text-[10px]"></i> {{ strtoupper($modul->status) }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 font-medium text-blue-700">
                        <i class="ri-shield-check-line text-[10px]"></i> {{ strtoupper($modul->template?->kode ?? 'PM-UBD') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-800">
                        <i class="ri-time-line text-[10px]"></i> {{ $identitasAlokasi }}
                    </span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <div x-show="mode === 'preview'" class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 px-1 py-0.5">
                <button type="button" @click="zoom = Math.max(0.5, +(zoom - 0.1).toFixed(1))" class="px-2 py-1 text-slate-600 hover:text-slate-900 cursor-pointer">&minus;</button>
                <span class="px-2 font-semibold text-slate-700" x-text="Math.round(zoom * 100) + '%'"></span>
                <button type="button" @click="zoom = Math.min(1.5, +(zoom + 0.1).toFixed(1))" class="px-2 py-1 text-slate-600 hover:text-slate-900 cursor-pointer">+</button>
                <button type="button" @click="zoom = 1" class="border-l border-slate-200 px-2 py-1 font-medium text-slate-600 hover:text-slate-900 cursor-pointer">Fit</button>
            </div>

            <button type="button" @click="mode = 'preview'; $nextTick(() => window.print())"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                <i class="ri-printer-line"></i> Cetak
            </button>
            <a href="{{ route('cbt.guru.modul_ajar.export_pdf', $modul) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 font-medium text-rose-700 hover:bg-rose-100">
                <i class="ri-file-pdf-line"></i> PDF
            </a>
            <a href="{{ route('cbt.guru.modul_ajar.export_docx', $modul) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-medium text-blue-700 hover:bg-blue-100">
                <i class="ri-file-word-2-line"></i> Word
            </a>
            <button type="button" @click="mode = (mode === 'preview' ? 'edit' : 'preview')"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-1.5 font-semibold text-white shadow-sm hover:bg-blue-700 cursor-pointer">
                <i :class="mode === 'preview' ? 'ri-edit-box-line' : 'ri-eye-line'"></i>
                <span x-text="mode === 'preview' ? 'Edit Modul' : 'Pratinjau A4'"></span>
            </button>
            <a href="{{ route('cbt.guru.modul_ajar.index') }}"
               class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50" title="Kembali">
                <i class="ri-arrow-left-line"></i>
            </a>
        </div>
    </div>

    {{-- Mode Pratinjau Kertas A4 --}}
    <div x-show="mode === 'preview'">
        @include('guru.modul_ajar.partials.canvas-a4')
    </div>

    {{-- Mode Editor Modul --}}
    <div x-show="mode === 'edit'" x-cloak class="space-y-5">
        {{-- Stepper Alur Hidup Dokumen --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 text-xs">
                @foreach([
                    [1, '1. Susun & Generate', 'Draft / Review'],
                    [2, '2. Validasi & Finalisasi', 'Kunci versi v'.$modul->versi],
                    [3, '3. Cetak & TTD Basah', 'Menunggu tanda tangan'],
                    [4, '4. Disahkan', 'Scan arsip terunggah'],
                ] as [$sNum, $sTitle, $sSub])
                    <div class="flex items-center gap-2.5 rounded-xl border p-2.5 {{ $currentStep >= $sNum ? 'border-blue-200 bg-blue-50/70 text-blue-900' : 'border-slate-200 bg-slate-50 text-slate-400' }}">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $currentStep > $sNum ? 'bg-emerald-600 text-white' : ($currentStep === $sNum ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                            @if($currentStep > $sNum)<i class="ri-check-line"></i>@else{{ $sNum }}@endif
                        </div>
                        <div class="min-w-0">
                            <div class="font-bold truncate">{{ $sTitle }}</div>
                            <div class="text-[10px] opacity-80 truncate">{{ $sSub }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($isLocked)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-900">
                    <span><i class="ri-lock-2-line mr-1"></i> Dokumen berstatus <strong>{{ strtoupper($modul->status) }}</strong> dan terkunci. Untuk mengubah isi, buat versi revisi baru.</span>
                    <button type="button" @click="modalRevisi = true"
                            class="rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700 cursor-pointer">
                        <i class="ri-git-branch-line"></i> Buat Revisi (v{{ $modul->versi + 1 }})
                    </button>
                </div>
            @endif
        </div>

        {{-- Panel Kontrol & Konfigurasi --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5 text-xs text-slate-600">
                    <div>Mata Pelajaran: <strong class="text-slate-800">{{ $modul->subject?->name }}</strong> &bull; Alokasi: <strong class="text-slate-800">{{ $identitasAlokasi }}</strong></div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span>Model: <strong class="text-slate-800">{{ $modul->modelPembelajaran?->nama }}</strong></span>
                        @if(!$isLocked)
                        <select x-model="modelBaruId" class="rounded-lg border border-slate-300 px-2.5 py-1 text-[11px]">
                            @foreach($models as $mOpt)
                                <option value="{{ $mOpt->id }}">{{ $mOpt->nama }}</option>
                            @endforeach
                        </select>
                        <button type="button" @click="gantiModel()" class="rounded-lg border border-slate-300 px-2.5 py-1 text-[11px] font-medium hover:bg-slate-50 cursor-pointer">
                            Ganti Model
                        </button>
                        @endif
                    </div>
                    @if($modul->kode_dokumen)
                        <div class="text-slate-400">Kode Dokumen: <strong>{{ $modul->kode_dokumen }}</strong> (v{{ $modul->versi }})</div>
                    @endif
                </div>

                @if(!$isLocked)
                <div class="space-y-2">
                    <div class="flex flex-wrap gap-2 text-xs">
                        <button type="button" @click="jalankan('{{ route('cbt.guru.modul_ajar.rencana_alokasi', $modul) }}', 'POST', 'Alokasi unit materi dihitung ulang.')"
                                class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                            <i class="ri-time-line"></i> Hitung Alokasi Unit
                        </button>
                        <button type="button" @click="generateAi()" :disabled="busy"
                                class="rounded-lg bg-primary-600 px-3.5 py-2 font-semibold text-white hover:bg-primary-700 disabled:opacity-50 cursor-pointer">
                            <i :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                            <span x-text="busy ? aiStepText : 'Generate AI Lengkap'"></span>
                        </button>
                        <button type="button" @click="isiTemplateInstan()" :disabled="busy"
                                class="rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-2 font-medium text-indigo-700 hover:bg-indigo-100 disabled:opacity-50 cursor-pointer">
                            <i class="ri-magic-line"></i> Isi Template (Tanpa AI)
                        </button>
                        <button type="button" @click="cekValidasi()"
                                class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 font-medium text-amber-800 hover:bg-amber-100 cursor-pointer">
                            <i class="ri-shield-check-line"></i> Validasi
                        </button>
                        <button type="button" @click="jalankan('{{ route('cbt.guru.modul_ajar.finalisasi', $modul) }}', 'POST', 'Modul berhasil difinalisasi!')"
                                class="rounded-lg bg-emerald-600 px-3.5 py-2 font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                            <i class="ri-lock-line"></i> Finalisasi
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="font-semibold text-slate-400 mr-1">Generate AI per Tahap:</span>
                        @foreach([
                            ['unit_materi', '1. Unit Materi'],
                            ['identifikasi', '2. Identifikasi'],
                            ['desain', '3. Desain'],
                            ['pengalaman', '4. Pengalaman'],
                            ['asesmen', '5. Asesmen'],
                            ['lampiran', '6. Lampiran'],
                        ] as [$tKey, $tLabel])
                            <button type="button" @click="generateTahap('{{ $tKey }}', '{{ $tLabel }}')" :disabled="busy"
                                    class="rounded-md border border-slate-200 bg-slate-50 px-2 py-1 font-medium text-slate-600 hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 disabled:opacity-50 cursor-pointer">
                                <i class="ri-sparkling-line text-[10px]"></i> {{ $tLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        {{-- TP yang Dicakup --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-3 text-sm font-bold text-slate-800">Tujuan Pembelajaran (TP) yang Dicakup</h3>
            <ul class="space-y-2 text-xs text-slate-700">
                @foreach($modul->modulTp as $item)
                    <li class="flex items-start gap-2.5 rounded-lg border border-slate-100 bg-slate-50/70 p-2.5">
                        <span class="rounded bg-blue-100 px-2 py-0.5 font-bold text-blue-800 shrink-0">{{ $item->tujuanPembelajaran?->kode }}</span>
                        <span>{{ $item->tujuanPembelajaran?->deskripsi }} <em class="text-slate-400">({{ $item->jp_atp }} JP)</em></span>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Pengalaman Belajar per Pertemuan --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-3 text-sm font-bold text-slate-800">Rencana Pertemuan &amp; Langkah Kegiatan</h3>
            @forelse($modul->pertemuan as $p)
                <div class="mb-4 rounded-xl border border-slate-200 overflow-hidden last:mb-0">
                    <div class="flex items-center justify-between bg-slate-50 px-4 py-2.5 border-b border-slate-200">
                        <h4 class="text-xs font-bold text-slate-800">Pertemuan {{ $p->nomor }}: {{ $p->judul }} ({{ $p->jp }} JP &bull; {{ $p->jp * ($modul->menit_per_jp ?: 45) }} Menit)</h4>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50/50 text-left text-slate-500">
                                <tr>
                                    <th class="px-3 py-2 w-24">Urutan</th>
                                    <th class="px-3 py-2">Tahap &amp; Pengalaman</th>
                                    <th class="px-3 py-2 w-20 text-center">Menit</th>
                                    <th class="px-3 py-2 w-24">Status</th>
                                    @if(!$isLocked)<th class="px-3 py-2 w-20 text-right">Aksi</th>@endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($p->kegiatan as $k)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="px-3 py-2.5 font-medium text-slate-600">{{ $k->urutan }} ({{ $k->jenis }})</td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-semibold text-slate-800">{{ $k->tahap }}</div>
                                            @if($k->pengalaman)
                                                <span class="inline-block mt-0.5 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-medium text-indigo-700">{{ $k->pengalaman }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-semibold">{{ $k->menit }} mnt</td>
                                        <td class="px-3 py-2.5">
                                            @if($k->usang)
                                                <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700">Usang</span>
                                            @elseif($k->disetujui)
                                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Disetujui</span>
                                            @else
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">Draft</span>
                                            @endif
                                        </td>
                                        @if(!$isLocked)
                                        <td class="px-3 py-2.5 text-right">
                                            <button type="button" @click="bukaEditorKegiatan({{ $k->id }}, '{{ $k->jenis }}', @js($k->tahap), @js($k->isi), {{ $k->disetujui ? 'true' : 'false' }})"
                                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-[11px] font-medium hover:bg-slate-100 cursor-pointer">
                                                Edit
                                            </button>
                                        </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400">Belum ada pertemuan. Klik <strong>Hitung Alokasi Unit</strong>, <strong>Isi Template</strong>, atau <strong>Generate AI Lengkap</strong>.</p>
            @endforelse
        </div>

        {{-- Rakit Asesmen Bank Soal & Analisis Remedial CBT --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Asesmen Sumatif (Bank Soal) &amp; Remedial CBT</h3>
                    <p class="text-[11px] text-slate-500">Tarik butir soal aktif dari Bank Soal dan analisis ketuntasan siswa terhadap KKTP ({{ $modul->kktp ?: 75 }}).</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @if(!$isLocked)
                    <button type="button" @click="rakitAsesmen()"
                            class="rounded-lg bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-700 cursor-pointer">
                        <i class="ri-file-list-3-line"></i> Rakit Asesmen dari Bank Soal
                    </button>
                    @endif
                    <button type="button" @click="muatRemedialCbt()"
                            class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                        <i class="ri-bar-chart-2-line"></i> Muat Analisis Remedial CBT
                    </button>
                </div>
            </div>
            <div x-show="remedialRows.length > 0" class="mt-3 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left text-slate-600">
                        <tr>
                            <th class="px-3 py-2">Nama Murid</th>
                            <th class="px-3 py-2">Nilai</th>
                            <th class="px-3 py-2">Kategori</th>
                            <th class="px-3 py-2">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="row in remedialRows" :key="row.student_id">
                            <tr>
                                <td class="px-3 py-2" x-text="row.nama_murid"></td>
                                <td class="px-3 py-2" x-text="row.nilai"></td>
                                <td class="px-3 py-2 uppercase font-semibold" x-text="row.kategori"></td>
                                <td class="px-3 py-2" x-text="row.bentuk_pelaksanaan"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pengesahan Tanda Tangan Basah --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Pengesahan (Tanda Tangan Basah)</h3>
                    <p class="text-[11px] text-slate-500">Siklus: Finalisasi &rarr; Kunci &amp; Tandai Dicetak &rarr; Tanda Tangan di Kertas &rarr; Unggah Scan.</p>
                </div>
                @if($modul->status === 'final')
                <button type="button" @click="jalankan('{{ route('cbt.guru.modul_ajar.cetak', $modul) }}', 'POST', 'Dokumen dikunci untuk pencetakan & menunggu tanda tangan basah.')"
                        class="rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 cursor-pointer">
                    <i class="ri-printer-line"></i> Kunci &amp; Tandai Dicetak
                </button>
                @endif
            </div>

            @if(in_array($modul->status, ['dicetak', 'disahkan'], true))
                <form action="{{ route('cbt.guru.modul_ajar.pengesahan.scan', $modul) }}" method="POST" enctype="multipart/form-data"
                      class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-4">
                    @csrf
                    <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <input type="date" name="tanggal_pengesahan" required value="{{ date('Y-m-d') }}" class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <input type="text" name="nama_pengesah" required placeholder="Nama Kepala Sekolah"
                           value="{{ $sekolah?->headmaster_name ?: \App\Models\AppSetting::instance()->headmaster_name }}"
                           class="rounded-lg border border-slate-300 px-2.5 py-1.5">
                    <button type="submit" class="rounded-lg bg-slate-800 px-3 py-1.5 font-semibold text-white hover:bg-slate-900 cursor-pointer">
                        Unggah Scan Pengesahan
                    </button>
                </form>
                @if($pengesahanAktif?->file_scan_path)
                    <div class="mt-3 text-xs text-emerald-700 font-medium">
                        <i class="ri-checkbox-circle-fill"></i> Scan disahkan oleh <strong>{{ $pengesahanAktif->nama_pengesah }}</strong> pada {{ $pengesahanAktif->tanggal_pengesahan?->format('d/m/Y') }}.
                    </div>
                @endif
            @else
                <p class="text-xs text-slate-400">Finalisasi dan klik <strong>Kunci &amp; Tandai Dicetak</strong> untuk mengaktifkan unggah scan tanda tangan basah.</p>
            @endif
        </div>
    </div>

    {{-- Modal Editor Kegiatan (Ramah Guru + Mode JSON) --}}
    <div x-show="editorKegiatan.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-2xl rounded-2xl bg-white p-5 shadow-xl space-y-3 text-xs" @click.away="editorKegiatan.open = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                <h4 class="text-sm font-bold text-slate-800" x-text="'Edit Kegiatan: ' + editorKegiatan.tahap"></h4>
                <div class="flex items-center gap-2">
                    <button type="button" @click="generateKegiatanAi()" :disabled="editorKegiatan.aiBusy"
                            class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-50 cursor-pointer">
                        <i :class="editorKegiatan.aiBusy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                        <span x-text="editorKegiatan.aiBusy ? 'Menyusun AI...' : 'Generate AI Tahap Ini'"></span>
                    </button>
                    <button type="button" @click="editorKegiatan.jsonMode = !editorKegiatan.jsonMode" class="text-[11px] font-semibold text-slate-500 hover:underline cursor-pointer" x-text="editorKegiatan.jsonMode ? 'Mode Form' : 'Mode JSON'"></button>
                </div>
            </div>

            <div x-show="!editorKegiatan.jsonMode" class="space-y-3 max-h-[60vh] overflow-y-auto pr-1">
                <template x-if="editorKegiatan.jenis === 'inti'">
                    <div class="space-y-2.5">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Aktivitas Guru (1 poin per baris)</label>
                            <textarea x-model="editorKegiatan.aktivitasGuru" rows="3" class="w-full rounded-lg border border-slate-300 p-2"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Aktivitas Murid (1 poin per baris)</label>
                            <textarea x-model="editorKegiatan.aktivitasMurid" rows="3" class="w-full rounded-lg border border-slate-300 p-2"></textarea>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block font-semibold text-slate-700">Pertanyaan Pemandu</label>
                                <input type="text" x-model="editorKegiatan.pertanyaanPemandu" class="w-full rounded-lg border border-slate-300 p-2">
                            </div>
                            <div>
                                <label class="mb-1 block font-semibold text-slate-700">Produk / Output</label>
                                <input type="text" x-model="editorKegiatan.produk" class="w-full rounded-lg border border-slate-300 p-2">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Strategi Diferensiasi</label>
                            <input type="text" x-model="editorKegiatan.diferensiasi" class="w-full rounded-lg border border-slate-300 p-2">
                        </div>
                    </div>
                </template>
                <template x-if="editorKegiatan.jenis === 'selingan'">
                    <div class="space-y-2.5">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Nama Ice Breaking / Selingan</label>
                            <input type="text" x-model="editorKegiatan.selinganNama" class="w-full rounded-lg border border-slate-300 p-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Deskripsi</label>
                            <textarea x-model="editorKegiatan.selinganDeskripsi" rows="3" class="w-full rounded-lg border border-slate-300 p-2"></textarea>
                        </div>
                    </div>
                </template>
                <template x-if="editorKegiatan.jenis === 'awal' || editorKegiatan.jenis === 'penutup'">
                    <div class="space-y-2.5">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Butir Kegiatan (1 poin per baris)</label>
                            <textarea x-model="editorKegiatan.butirText" rows="4" class="w-full rounded-lg border border-slate-300 p-2"></textarea>
                        </div>
                        <div x-show="editorKegiatan.jenis === 'awal'">
                            <label class="mb-1 block font-semibold text-slate-700">Pertanyaan Pemantik</label>
                            <input type="text" x-model="editorKegiatan.pemantik" class="w-full rounded-lg border border-slate-300 p-2">
                        </div>
                    </div>
                </template>
            </div>

            <div x-show="editorKegiatan.jsonMode">
                <textarea x-model="editorKegiatan.jsonText" rows="10" class="w-full rounded-lg border border-slate-300 p-2.5 font-mono text-[11px]"></textarea>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-700 pt-1">
                <input type="checkbox" x-model="editorKegiatan.disetujui" class="rounded border-slate-300">
                Setujui langkah kegiatan ini
            </label>

            <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" @click="editorKegiatan.open = false" class="rounded-lg border border-slate-300 px-3.5 py-1.5 font-medium text-slate-600 cursor-pointer">Batal</button>
                <button type="button" @click="simpanKegiatan()" class="rounded-lg bg-primary-600 px-4 py-1.5 font-semibold text-white hover:bg-primary-700 cursor-pointer">Simpan Perubahan</button>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Revisi --}}
    <div x-show="modalRevisi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl space-y-3 text-xs" @click.away="modalRevisi = false">
            <h4 class="text-sm font-bold text-slate-800">Buat Versi Revisi (v{{ $modul->versi + 1 }})?</h4>
            <p class="text-slate-600">Versi lama tetap tersimpan sebagai arsip. Salinan baru akan berstatus <strong>Draft</strong> dan siap disunting kembali.</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="modalRevisi = false" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-600 cursor-pointer">Batal</button>
                <button type="button" @click="buatRevisi()" class="rounded-lg bg-amber-600 px-4 py-1.5 font-semibold text-white hover:bg-amber-700 cursor-pointer">Ya, Buat Revisi</button>
            </div>
        </div>
    </div>
</div>

<script>
function modulAjarShow() {
    return {
        busy: {{ $modul->status === 'generating' ? 'true' : 'false' }},
        aiStepText: 'Memproses AI...',
        mode: '{{ request('mode') === 'edit' ? 'edit' : 'preview' }}',
        zoom: 1,
        modalRevisi: false,
        modelBaruId: '{{ $modul->model_pembelajaran_id }}',
        remedialRows: [],
        editorKegiatan: {
            open: false, jsonMode: false, aiBusy: false, id: null, jenis: 'inti', tahap: '', rawIsi: {}, disetujui: false,
            jsonText: '', aktivitasGuru: '', aktivitasMurid: '', pertanyaanPemandu: '', produk: '', diferensiasi: '',
            selinganNama: '', selinganDeskripsi: '', butirText: '', pemantik: ''
        },
        notify(type, title, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, title, message } }));
        },
        bukaEditorKegiatan(id, jenis, tahap, isi, disetujui) {
            const d = isi || {};
            this.editorKegiatan = {
                open: true,
                jsonMode: false,
                aiBusy: false,
                id,
                jenis,
                tahap: tahap || jenis,
                rawIsi: d,
                disetujui: !!disetujui,
                jsonText: JSON.stringify(d, null, 2),
                aktivitasGuru: (d.aktivitas_guru || []).join('\n'),
                aktivitasMurid: (d.aktivitas_murid || []).join('\n'),
                pertanyaanPemandu: d.pertanyaan_pemandu || '',
                produk: d.produk || '',
                diferensiasi: d.strategi_diferensiasi || '',
                selinganNama: d.nama || '',
                selinganDeskripsi: d.deskripsi || '',
                butirText: (d.butir || []).join('\n'),
                pemantik: d.pertanyaan_pemantik || '',
            };
        },
        async generateKegiatanAi() {
            const e = this.editorKegiatan;
            e.aiBusy = true;
            try {
                const res = await fetch(`{{ url('/cbt/modul-ajar/kegiatan') }}/${e.id}/generate-ai`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal generate AI kegiatan');
                this.bukaEditorKegiatan(e.id, e.jenis, e.tahap, data.isi, e.disetujui);
                this.notify('success', 'AI Selesai', 'Isi kegiatan berhasil diperbarui oleh AI.');
            } catch (err) {
                this.notify('error', 'Gagal Generate AI', err.message);
            } finally {
                this.editorKegiatan.aiBusy = false;
            }
        },
        async generateTahap(tahap, label) {
            this.busy = true;
            this.aiStepText = `Memproses ${label}...`;
            try {
                const res = await fetch('{{ route("cbt.guru.modul_ajar.generate", $modul) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ tahap })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal memproses tahap');
                this.notify('success', 'Tahap Selesai', `${label} berhasil digenerate oleh AI.`);
                setTimeout(() => window.location.href = '{{ route("cbt.guru.modul_ajar.show", ["modul" => $modul, "mode" => "edit"]) }}', 600);
            } catch (err) {
                this.busy = false;
                this.notify('error', 'Gagal', err.message);
            }
        },
        async simpanKegiatan() {
            let isiParsed;
            const e = this.editorKegiatan;
            if (e.jsonMode) {
                try {
                    isiParsed = JSON.parse(e.jsonText);
                } catch (err) {
                    this.notify('error', 'Format Salah', 'Format JSON tidak valid.');
                    return;
                }
            } else if (e.jenis === 'inti') {
                isiParsed = {
                    ...e.rawIsi,
                    aktivitas_guru: e.aktivitasGuru.split('\n').map(s => s.trim()).filter(Boolean),
                    aktivitas_murid: e.aktivitasMurid.split('\n').map(s => s.trim()).filter(Boolean),
                    pertanyaan_pemandu: e.pertanyaanPemandu,
                    produk: e.produk,
                    strategi_diferensiasi: e.diferensiasi,
                };
            } else if (e.jenis === 'selingan') {
                isiParsed = { ...e.rawIsi, nama: e.selinganNama, deskripsi: e.selinganDeskripsi };
            } else {
                isiParsed = {
                    ...e.rawIsi,
                    butir: e.butirText.split('\n').map(s => s.trim()).filter(Boolean),
                    pertanyaan_pemantik: e.pemantik,
                };
            }

            const res = await fetch('{{ url("/cbt/modul-ajar/kegiatan") }}/' + e.id, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ isi: isiParsed, disetujui: e.disetujui })
            });
            const d = await res.json();
            if (!res.ok) {
                this.notify('error', 'Gagal Menyimpan', d.message || 'Gagal menyimpan kegiatan.');
                return;
            }
            window.location.href = '{{ route("cbt.guru.modul_ajar.show", ["modul" => $modul, "mode" => "edit"]) }}';
        },
        async gantiModel() {
            const res = await fetch('{{ route("cbt.guru.modul_ajar.ganti_model", $modul) }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ model_pembelajaran_id: this.modelBaruId })
            });
            const d = await res.json();
            if (!res.ok) {
                this.notify('error', 'Gagal', d.message || 'Gagal mengganti model');
                return;
            }
            window.location.href = '{{ route("cbt.guru.modul_ajar.show", ["modul" => $modul, "mode" => "edit"]) }}';
        },
        async rakitAsesmen() {
            const komposisi = @json($modul->modulTp->map(fn($m) => ['tp_id' => $m->tujuan_pembelajaran_id, 'jumlah' => 2])->values());
            const res = await fetch('{{ route("cbt.guru.modul_ajar.rakit_asesmen", $modul) }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ komposisi })
            });
            const d = await res.json();
            if (!res.ok) {
                this.notify('error', 'Gagal Merakit', d.message || 'Gagal merakit asesmen');
                return;
            }
            this.notify('success', 'Asesmen Dirakit', `${d.terpilih_count} soal sumatif, ${d.remedial_count} remedial, ${d.pengayaan_count} pengayaan.`);
        },
        async muatRemedialCbt() {
            const res = await fetch('{{ route("cbt.guru.modul_ajar.remedial_cbt", $modul) }}', { headers: { 'Accept': 'application/json' } });
            const d = await res.json();
            this.remedialRows = d.analisis || [];
            if (this.remedialRows.length === 0) {
                this.notify('info', 'Belum Ada Data CBT', 'Belum ada hasil ujian CBT yang terhubung ke modul ini.');
            }
        },
        async buatRevisi() {
            this.modalRevisi = false;
            const res = await fetch('{{ route("cbt.guru.modul_ajar.revisi", $modul) }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const d = await res.json();
            if (!res.ok) {
                this.notify('error', 'Gagal Revisi', d.message || 'Gagal membuat versi revisi');
                return;
            }
            window.location.href = '{{ url("/cbt/modul-ajar") }}/' + d.modul.id + '?mode=edit';
        },
        async jalankan(url, method, okMsg = 'Berhasil.') {
            const res = await fetch(url, {
                method,
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const data = await res.json();
            if (!res.ok) {
                const msg = (data.masalah && data.masalah.join(' | ')) || data.message || 'Terjadi kesalahan';
                this.notify('error', 'Gagal', msg);
                return;
            }
            this.notify('success', 'Berhasil', okMsg);
            setTimeout(() => window.location.href = '{{ route("cbt.guru.modul_ajar.show", ["modul" => $modul, "mode" => "edit"]) }}', 700);
        },
        async generateAi() {
            this.busy = true;
            const tahapan = [
                ['unit_materi', '1/6: Unit Materi & Alokasi JP...'],
                ['identifikasi', '2/6: Identifikasi & Dimensi Profil...'],
                ['desain', '3/6: Desain Pembelajaran...'],
                ['pengalaman', '4/6: Pengalaman Belajar per Pertemuan...'],
                ['asesmen', '5/6: Asesmen & Rubrik...'],
                ['lampiran', '6/6: Materi, LKPD, Media, Refleksi...'],
            ];

            try {
                for (const [tahap, label] of tahapan) {
                    this.aiStepText = label;
                    const res = await fetch('{{ route("cbt.guru.modul_ajar.generate", $modul) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ tahap })
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        throw new Error(`Gagal pada tahap ${tahap}: ${data.message || 'Kesalahan server'}`);
                    }
                }
                this.notify('success', 'Generate Selesai', 'Seluruh komponen modul berhasil dibuat.');
                setTimeout(() => window.location.reload(), 600);
            } catch (e) {
                this.busy = false;
                this.aiStepText = 'Generate AI Lengkap';
                this.notify('error', 'Generate Gagal', e.message);
            }
        },
        async isiTemplateInstan() {
            this.busy = true;
            this.aiStepText = 'Mengisi template...';
            try {
                const res = await fetch('{{ route("cbt.guru.modul_ajar.generate", $modul) }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ tahap: 'template' })
                });
                const d = await res.json();
                if (!res.ok) throw new Error(d.message || 'Gagal mengisi template');
                this.notify('success', 'Template Terisi', 'Kerangka modul berhasil diisi.');
                setTimeout(() => window.location.reload(), 500);
            } catch (e) {
                this.busy = false;
                this.notify('error', 'Gagal', e.message);
            }
        },
        async cekValidasi() {
            const res = await fetch('{{ route("cbt.guru.modul_ajar.validasi", $modul) }}', { headers: { 'Accept': 'application/json' } });
            const d = await res.json();
            if (d.valid) {
                this.notify('success', 'Validasi Lolos', 'Modul valid dan siap difinalisasi.');
            } else {
                this.notify('warning', 'Temuan Validasi', d.masalah.join(' • '));
            }
        }
    };
}
</script>
@endsection
