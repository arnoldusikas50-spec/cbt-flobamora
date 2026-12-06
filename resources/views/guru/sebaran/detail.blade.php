@extends('layouts.cbt_admin')

@section('title', $sebaran->nama_dokumen)
@section('page-title', $sebaran->nama_dokumen)
@section('page-icon', 'ri-calendar-check-line')

@section('content')
<div class="space-y-5" x-data="sebaranDetail()">
    {{-- Top Action & Metadata Card --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 font-semibold text-amber-800">
                        <i class="ri-pencil-line"></i> {{ ucfirst($sebaran->status) }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 font-bold text-indigo-700">
                        <i class="ri-barcode-line"></i> {{ $sebaran->kode_sebaran }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 font-semibold text-sky-700">
                        <i class="ri-pie-chart-line"></i> Semester {{ $sebaran->academic_semester_id === 2 ? 'Genap (II)' : 'Ganjil (I)' }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-book-2-line text-slate-400"></i> Mapel: <strong class="text-slate-900">{{ $sebaran->subject?->name ?? '-' }}</strong>
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-graduation-cap-line text-slate-400"></i> Kelas <strong class="text-slate-900">{{ $sebaran->tingkat }}</strong> (Fase {{ $sebaran->fase }})
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-user-line text-indigo-500"></i> Pengampu: <strong class="text-slate-900">{{ $sebaran->teacher?->name ?? '-' }}</strong>
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="ri-time-line text-emerald-600"></i> Beban: <strong class="text-slate-900">{{ $sebaran->jp_per_minggu }} JP/Pekan</strong> &middot; <strong class="text-emerald-700">{{ $sebaran->jp_efektif }} JP Efektif</strong> ({{ $sebaran->minggu_efektif }}/{{ $sebaran->total_minggu_semester }} Pekan)
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
                <a href="{{ route('cbt.guru.sebaran.export_word', $sebaran) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50/80 px-3.5 py-2 font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                    <i class="ri-file-word-2-line"></i> Unduh Word
                </a>
                <a href="{{ route('cbt.guru.sebaran.export_pdf', $sebaran) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <i class="ri-printer-line"></i> Cetak PDF
                </a>
                <button type="button" @click="duplikat()" :disabled="duplicating"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-amber-200 bg-amber-50/80 px-3.5 py-2 font-semibold text-amber-800 hover:bg-amber-100 disabled:opacity-60 transition cursor-pointer">
                    <i :class="duplicating ? 'ri-loader-4-line animate-spin' : 'ri-file-copy-line'"></i>
                    <span x-text="duplicating ? 'Menduplikat...' : 'Duplikat'"></span>
                </button>
                <a href="{{ route('cbt.guru.sebaran.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <i class="ri-arrow-left-line"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    {{-- SECTION 1: RINCIAN PEKAN EFEKTIF PER BULAN (RPE) --}}
    @if(!empty($rpeData))
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <button type="button" @click="showRpe = !showRpe"
                :class="showRpe ? 'border-b border-slate-100' : ''"
                class="w-full px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 hover:bg-slate-100/70 transition text-left cursor-pointer">
            <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="ri-calendar-check-line text-indigo-600"></i> Rincian Pekan Efektif per Bulan (RPE)
            </h4>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600 border border-slate-200">
                    Jam Kotor: <strong class="text-slate-800">{{ $sebaran->jp_total }} JP</strong>
                </span>
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 font-medium text-rose-700 border border-rose-200">
                    Non-Efektif: <strong>{{ $sebaran->minggu_tidak_efektif }} Pekan</strong> ({{ $sebaran->jp_tidak_efektif }} JP)
                </span>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700 border border-emerald-200">
                    Efektif: {{ $sebaran->minggu_efektif }} Pekan ({{ $sebaran->jp_efektif }} JP)
                </span>
                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-0.5 font-semibold text-slate-600 ml-1">
                    <span x-text="showRpe ? 'Sembunyikan' : 'Rincian'"></span>
                    <i class="ri-arrow-down-s-line transition-transform duration-200" :class="showRpe ? 'rotate-180' : ''"></i>
                </span>
            </div>
        </button>
        <div class="overflow-x-auto" x-show="showRpe" x-cloak>
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">No</th>
                        <th class="px-4 py-3">Nama Bulan</th>
                        <th class="px-4 py-3 text-center w-36">Jumlah Minggu</th>
                        <th class="px-4 py-3 text-center w-36">Minggu Efektif</th>
                        <th class="px-4 py-3">Keterangan Agenda / Non-Efektif</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($rpeData as $idx => $r)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-2.5 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $r['bulan'] ?? '-' }}</td>
                        <td class="px-4 py-2.5 text-center text-slate-600">{{ (int)($r['total_minggu'] ?? 0) }} Minggu</td>
                        <td class="px-4 py-2.5 text-center font-bold text-indigo-600 bg-indigo-50/30">{{ (int)($r['minggu_efektif'] ?? 0) }} Minggu</td>
                        <td class="px-4 py-2.5 text-slate-500">{{ $r['kegiatan_non_efektif'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50/80 border-t border-slate-200 font-bold text-slate-700">
                    <tr>
                        <td colspan="2" class="px-4 py-2.5 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Semester {{ $sebaran->academic_semester_id === 2 ? 'Genap' : 'Ganjil' }}</td>
                        <td class="px-4 py-2.5 text-center">{{ $sebaran->total_minggu_semester }} Minggu</td>
                        <td class="px-4 py-2.5 text-center text-emerald-700 bg-emerald-50/50">{{ $sebaran->minggu_efektif }} Minggu</td>
                        <td class="px-4 py-2.5 text-slate-500 font-medium">Total {{ $sebaran->jp_efektif }} JP Efektif Pembelajaran</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    {{-- SECTION 2: MATRIKS SEBARAN MATERI, TP & ALOKASI WAKTU --}}
    @php
        $totalAlokasiJp = collect($materiUnits)->sum(fn ($u) => (int) ($u['alokasi_jp'] ?? 0));
        $totalPertemuan = collect($materiUnits)->sum(fn ($u) => (int) ($u['jumlah_pertemuan'] ?? 0));
    @endphp
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100"><i class="ri-node-tree text-base"></i></span>
                <div>
                    <h4 class="text-sm font-bold text-slate-800">Peta Distribusi Lingkup Materi, Dekomposisi TP &amp; Alokasi Pertemuan</h4>
                    <p class="text-xs text-slate-500">Alokasi jam proporsional berbasis tingkat kesulitan kompetensi.</p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs">
                @if($tpTotal > 0)
                    @php $covPct = min(100, (int) round(($tpCovered / $tpTotal) * 100)); @endphp
                    <span class="rounded-full border px-3 py-1 font-bold {{ $covPct >= 80 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">
                        <i class="ri-focus-2-line"></i> Cakupan TP: {{ $tpCovered }}/{{ $tpTotal }} ({{ $covPct }}%)
                    </span>
                @endif
                <span class="rounded-full bg-indigo-600 px-3 py-1 font-bold text-white">
                    Total: {{ count($materiUnits) }} Unit Materi
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-3 text-center w-10">No</th>
                        <th class="px-4 py-3 w-64">Lingkup Materi / Unit</th>
                        <th class="px-3 py-3 text-center w-28">Kesulitan</th>
                        <th class="px-4 py-3">Tujuan Pembelajaran (TP)</th>
                        <th class="px-3 py-3 text-center w-24 whitespace-nowrap">Alokasi</th>
                        <th class="px-3 py-3 text-center w-32 whitespace-nowrap">Pertemuan</th>
                        <th class="px-4 py-3 text-center w-44 whitespace-nowrap">Aksi Hilir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($materiUnits as $idx => $unit)
                    @php
                        $diff = strtolower($unit['tingkat_kesulitan'] ?? 'sedang');
                        $diffClass = match($diff) {
                            'tinggi' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'rendah' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/60 align-top">
                        <td class="px-3 py-3.5 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-800 leading-snug">{{ $unit['nama_unit'] ?? '-' }}</div>
                            @if(!empty($unit['lingkup_materi']))
                                <div class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $unit['lingkup_materi'] }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {{ $diffClass }}">{{ ucfirst($diff) }}</span>
                        </td>
                        <td class="px-4 py-3.5 space-y-1.5">
                            @forelse((array)($unit['daftar_tp'] ?? []) as $tpItem)
                                <div class="text-[11px] text-slate-700 leading-relaxed flex items-start gap-1.5">
                                    <span class="shrink-0 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 border border-indigo-100">{{ $tpItem['kode'] ?? 'TP' }}</span>
                                    <span>{{ $tpItem['deskripsi'] ?? '' }}</span>
                                </div>
                            @empty
                                <span class="text-slate-400 italic">-</span>
                            @endforelse
                        </td>
                        <td class="px-3 py-3.5 text-center font-bold text-slate-800 whitespace-nowrap">{{ $unit['alokasi_jp'] ?? 0 }} JP</td>
                        <td class="px-3 py-3.5 text-center font-semibold text-indigo-700 whitespace-nowrap">{{ $unit['jumlah_pertemuan'] ?? 1 }} Pertemuan</td>
                        <td class="px-4 py-3.5 text-center whitespace-nowrap">
                            <a href="{{ route('cbt.guru.modul_ajar.generator', ['sebaran_id' => $sebaran->id, 'unit' => $idx]) }}"
                               class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-indigo-700 transition">
                                <i class="ri-sparkling-line"></i> Buat Modul Ajar
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada rincian unit materi.</td></tr>
                    @endforelse
                </tbody>
                @if(!empty($materiUnits))
                <tfoot class="bg-slate-50/80 border-t border-slate-200 font-bold text-slate-700">
                    <tr>
                        <td colspan="4" class="px-4 py-2.5 text-right uppercase tracking-wider text-[11px] text-slate-500">Total Alokasi Sebaran Materi</td>
                        <td class="px-3 py-2.5 text-center text-slate-900 whitespace-nowrap">{{ $totalAlokasiJp }} JP</td>
                        <td class="px-3 py-2.5 text-center text-indigo-700 whitespace-nowrap">{{ $totalPertemuan }} Pertemuan</td>
                        <td class="px-4 py-2.5"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>

<script>
function sebaranDetail() {
    return {
        showRpe: false,
        duplicating: false,
        notify(type, title, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, title, message } }));
        },
        async duplikat() {
            if (this.duplicating) return;
            this.duplicating = true;
            try {
                const res = await fetch('{{ route("cbt.guru.sebaran.duplicate", $sebaran) }}', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                });
                const d = await res.json();
                if (!res.ok) {
                    this.notify('error', 'Gagal', d.message || 'Gagal menduplikat');
                    return;
                }
                this.notify('success', 'Diduplikat', 'Salinan dokumen sebaran berhasil dibuat.');
                setTimeout(() => window.location.href = `{{ url('/cbt/sebaran') }}/${d.sebaran.id}`, 600);
            } catch (e) {
                this.notify('error', 'Kesalahan', 'Gagal menghubungi server.');
            } finally {
                this.duplicating = false;
            }
        }
    };
}
</script>
@endsection
