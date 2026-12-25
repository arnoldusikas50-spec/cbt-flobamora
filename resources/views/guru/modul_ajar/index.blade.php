@extends('layouts.cbt_admin')

@section('title', 'Modul Ajar / RPM')
@section('page-title', 'Modul Ajar / RPM Terpadu')
@section('page-icon', 'ri-book-open-line')

@section('content')
<div class="space-y-5" x-data="modulAjarIndex()">
    {{-- Alur Kurikulum --}}
    <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm">
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-2 text-xs">
            <span class="font-bold uppercase tracking-wider text-slate-400"><i class="ri-flow-chart mr-1"></i>Alur Kurikulum</span>
            @if(auth()->user()?->hasRole(['admin', 'panitia']))
                <a href="{{ route('cbt.quality.capaian.index') }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50">1. Master CP</a>
                <i class="ri-arrow-right-s-line text-slate-400"></i>
            @endif
            <a href="{{ route('cbt.guru.tujuan.index') }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50">2. TP &amp; Dimensi</a>
            <i class="ri-arrow-right-s-line text-slate-400"></i>
            <a href="{{ route('cbt.guru.atp.index') }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50">3. ATP (80% JP)</a>
            <i class="ri-arrow-right-s-line text-slate-400"></i>
            <a href="{{ route('cbt.guru.sebaran.index') }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50">4. Sebaran Materi</a>
            <i class="ri-arrow-right-s-line text-slate-400"></i>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-300 bg-primary-50 px-2.5 py-1 font-bold text-primary-700">
                <span class="h-2 w-2 rounded-full bg-primary-600"></span>5. Modul Ajar
            </span>
            <a href="{{ route('cbt.guru.kurikulum.index') }}" class="ml-auto font-semibold text-primary-600 hover:underline">Studio Kurikulum &rarr;</a>
        </div>
    </div>

    {{-- Header & Tombol Aksi --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <h2 class="text-base font-bold text-slate-800">Daftar Modul Ajar &amp; RPM</h2>
            <p class="text-xs text-slate-500">Terhubung langsung ke Tujuan Pembelajaran (ATP), Bank Soal, dan CBT.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cbt.guru.modul_ajar.master.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                <i class="ri-settings-4-line"></i> Master &amp; Referensi
            </a>
            <a href="{{ route('cbt.guru.modul_ajar.generator', request()->only('subject_id')) }}"
               class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-700 transition">
                <i class="ri-add-line"></i> Buat Modul Ajar Baru
            </a>
        </div>
    </div>

    {{-- Tabel Daftar Modul (UI/UX Modern sesuai Referensi) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50/80 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5 w-12 text-center">NO</th>
                        <th class="px-4 py-3.5">INFORMASI MODUL AJAR</th>
                        <th class="px-4 py-3.5">MATA PELAJARAN &amp; KELAS</th>
                        <th class="px-4 py-3.5">GURU / TIM PENGAMPU</th>
                        <th class="px-4 py-3.5">STATUS</th>
                        <th class="px-4 py-3.5 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($moduls as $idx => $m)
                    @php
                        $guruNama = $m->teacher?->name ?? 'Guru';
                        $inisial = collect(explode(' ', trim($guruNama)))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
                        $kodeTpUtama = $m->kode_topik ?: ($m->modulTp->first()?->tujuanPembelajaran?->kode ?? 'TP');
                        $jmlPertemuan = $m->pertemuan->count();
                        $totalJp = (int) ($m->pertemuan->sum('jp') ?: $m->total_jp);
                        $statusBadge = match($m->status) {
                            'disahkan' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'ri-checkbox-circle-line', 'Disahkan'],
                            'dicetak' => ['bg-blue-50 text-blue-700 border-blue-200', 'ri-printer-line', 'Menunggu TTD'],
                            'final' => ['bg-indigo-50 text-indigo-700 border-indigo-200', 'ri-lock-line', 'Final'],
                            'review' => ['bg-sky-50 text-sky-700 border-sky-200', 'ri-eye-line', 'Review'],
                            'failed' => ['bg-rose-50 text-rose-700 border-rose-200', 'ri-error-warning-line', 'Gagal'],
                            default => ['bg-amber-50 text-amber-700 border-amber-200', 'ri-pencil-line', ucfirst($m->status)],
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-4 py-4 text-center font-semibold text-slate-400">
                            {{ ($moduls->firstItem() ?? 1) + $idx }}
                        </td>
                        <td class="px-4 py-4 max-w-md">
                            <a href="{{ route('cbt.guru.modul_ajar.show', $m) }}"
                               class="text-sm font-bold text-slate-800 hover:text-primary-600 hover:underline leading-snug block">
                                {{ $m->judul }}
                            </a>
                            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">
                                    <i class="ri-checkbox-blank-circle-fill text-[7px]"></i> {{ $kodeTpUtama }}
                                </span>
                                @if($m->kode_dokumen)
                                    <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-medium text-slate-600">
                                        <i class="ri-barcode-line"></i> {{ $m->kode_dokumen }}
                                    </span>
                                @endif
                                @if($m->sebaran)
                                    <a href="{{ route('cbt.guru.sebaran.show', $m->sebaran) }}"
                                       title="Dibuat dari {{ $m->sebaran->nama_dokumen }}"
                                       class="inline-flex items-center gap-1 rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 font-semibold text-sky-700 hover:bg-sky-100">
                                        <i class="ri-links-line"></i> Dari Sebaran {{ $m->sebaran->kode_sebaran }}
                                    </a>
                                @endif
                                <span class="inline-flex items-center gap-1 rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 font-semibold text-indigo-700">
                                    <i class="ri-shield-check-line"></i> {{ strtoupper($m->template?->kode ?? 'PM-UBD') }}
                                </span>
                                @if($jmlPertemuan > 0 || $totalJp > 0)
                                    <span class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-medium text-slate-600">
                                        <i class="ri-calendar-event-line"></i> {{ $jmlPertemuan > 0 ? "{$jmlPertemuan} Pertemuan ({$totalJp} JP)" : "{$totalJp} JP" }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1 text-slate-400 ml-1">
                                    <i class="ri-time-line"></i> {{ $m->updated_at?->format('d/m/Y') }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-4 space-y-1.5">
                            <div>
                                <span class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">
                                    <i class="ri-book-2-line"></i> {{ $m->subject?->name ?? '-' }}
                                </span>
                            </div>
                            <div>
                                <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-medium text-amber-800">
                                    <i class="ri-building-2-line"></i> {{ $m->classroom?->name ?: ($m->tingkat ?: 'Kelas X') }} (Fase {{ $m->fase ?: 'E' }})
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-700 border border-slate-200">
                                    {{ $inisial ?: 'GR' }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800 leading-tight">{{ $guruNama }}</div>
                                    <div class="text-[11px] text-slate-400">Guru Pengampu</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-semibold {{ $statusBadge[0] }}">
                                <i class="{{ $statusBadge[1] }}"></i> {{ $statusBadge[2] }}
                            </span>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('cbt.guru.modul_ajar.show', $m) }}" title="Pratinjau A4" aria-label="Pratinjau {{ $m->judul }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition">
                                    <i class="ri-eye-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.modul_ajar.show', ['modul' => $m, 'mode' => 'edit']) }}" title="Edit Modul" aria-label="Edit {{ $m->judul }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                                    <i class="ri-edit-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.modul_ajar.export_docx', $m) }}" title="Unduh Word (.docx)" aria-label="Unduh Word {{ $m->judul }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                                    <i class="ri-file-word-2-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.modul_ajar.export_pdf', $m) }}" title="Unduh PDF" aria-label="Unduh PDF {{ $m->judul }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">
                                    <i class="ri-printer-line"></i>
                                </a>
                                @if(!in_array($m->status, ['dicetak', 'disahkan'], true))
                                <button type="button" @click="hapusModul({{ $m->id }})" title="Hapus Modul" aria-label="Hapus {{ $m->judul }}"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 transition cursor-pointer">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                            Belum ada Modul Ajar. Klik <strong>Generator RPM</strong> atau <strong>Buat Modul Ajar Baru</strong> untuk memulai.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($moduls->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">
                {{ $moduls->links() }}
            </div>
        @endif
    </div>


</div>

<script>
function modulAjarIndex() {
    return {
        async hapusModul(id) {
            const pesan = 'Hapus modul ajar ini? Tindakan ini tidak dapat dibatalkan.';
            const setuju = window.cbtConfirm
                ? await window.cbtConfirm(pesan, { title: 'Hapus modul?', okText: 'Ya, hapus', icon: 'warning' })
                : confirm(pesan);
            if (!setuju) return;

            const res = await fetch(`{{ url('/cbt/modul-ajar') }}/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const d = await res.json().catch(() => ({}));
            if (!res.ok) {
                const galat = d.message || 'Gagal menghapus modul';
                if (window.cbtAlert) {
                    window.cbtAlert(galat, { title: 'Gagal', icon: 'error' });
                } else {
                    alert(galat);
                }
                return;
            }
            if (window.cbtToast) window.cbtToast('success', 'Modul ajar dihapus.', 'Terhapus');
            window.location.reload();
        }
    };
}
</script>
@endsection
