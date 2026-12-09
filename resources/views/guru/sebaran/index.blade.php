@extends('layouts.cbt_admin')

@section('title', 'Sebaran Materi & RPE')
@section('page-title', 'Sebaran Materi & Alokasi Waktu Efektif')
@section('page-icon', 'ri-calendar-check-line')

@section('content')
<div class="space-y-5" x-data="sebaranIndex()">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <h2 class="text-base font-bold text-slate-800">Daftar Dokumen Sebaran Materi (RPE &amp; Promes)</h2>
            <p class="text-xs text-slate-500">Pemetaan pekan efektif semester dan alokasi JP proporsional per unit materi. TP diambil dari dokumen ATP/ALUT (Tujuan Pembelajaran) yang sudah disetujui.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('cbt.guru.sebaran.index') }}" class="flex items-center gap-1.5">
                <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Cari dokumen / kode..."
                       class="w-44 rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-primary-500 focus:outline-none">
                <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    <i class="ri-search-line"></i>
                </button>
            </form>
            <button type="button" @click="openModal = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-700 cursor-pointer">
                <i class="ri-sparkling-line"></i> Buat Sebaran Materi Baru
            </button>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5 w-12 text-center">NO</th>
                        <th class="px-4 py-3.5">DOKUMEN SEBARAN</th>
                        <th class="px-4 py-3.5">MAPEL &amp; KELAS</th>
                        <th class="px-4 py-3.5">ALOKASI EFEKTIF</th>
                        <th class="px-4 py-3.5">PENGAMPU</th>
                        <th class="px-4 py-3.5 text-center">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($list as $idx => $item)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3.5 text-center font-semibold text-slate-400">{{ ($list->firstItem() ?? 1) + $idx }}</td>
                        <td class="px-4 py-3.5">
                            <a href="{{ route('cbt.guru.sebaran.show', $item) }}" class="text-sm font-bold text-slate-800 hover:text-primary-600 hover:underline">
                                {{ $item->nama_dokumen }}
                            </a>
                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                <span class="rounded bg-indigo-50 px-2 py-0.5 font-semibold text-indigo-700 border border-indigo-200">{{ $item->kode_sebaran }}</span>
                                @php
                                    $nadaStatus = match ((string) $item->status) {
                                        'disetujui' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        'diajukan' => 'border-sky-200 bg-sky-50 text-sky-700',
                                        'ditolak' => 'border-rose-200 bg-rose-50 text-rose-700',
                                        default => 'border-amber-200 bg-amber-50 text-amber-800',
                                    };
                                @endphp
                                <span class="rounded border px-2 py-0.5 font-semibold {{ $nadaStatus }}">{{ ucfirst((string) $item->status) }}</span>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">Semester {{ $item->labelSemester() }}</span>
                                @if($item->ai_generated)
                                    <span class="rounded bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 border border-emerald-200"><i class="ri-sparkling-line"></i> AI</span>
                                @endif
                                @if(($item->meta['jp_selisih'] ?? null) !== null && (int) $item->meta['jp_selisih'] !== 0)
                                    <span class="rounded bg-amber-50 px-2 py-0.5 font-semibold text-amber-700 border border-amber-200" title="JP sebaran berbeda dari JP ATP">
                                        <i class="ri-scales-3-line"></i> JP belum selaras ATP
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-blue-700">{{ $item->subject?->name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-500">Kelas {{ $item->tingkat }} &bull; Fase {{ $item->fase }}</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-emerald-700">{{ $item->jp_efektif }} JP Efektif</div>
                            <div class="text-[11px] text-slate-400">{{ $item->minggu_efektif }} pekan &times; {{ $item->jp_per_minggu }} JP</div>
                        </td>
                        <td class="px-4 py-3.5 font-medium text-slate-700">{{ $item->teacher?->name ?? '-' }}</td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('cbt.guru.sebaran.show', $item) }}" title="Detail Sebaran"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100">
                                    <i class="ri-eye-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.sebaran.export_word', $item) }}" title="Unduh Word"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100">
                                    <i class="ri-file-word-2-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.sebaran.export_pdf', $item) }}" title="Unduh PDF"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100">
                                    <i class="ri-printer-line"></i>
                                </a>
                                @php
                                    $bisaHapus = $bebas || in_array((string) $item->status, ['draft', 'ditolak'], true);
                                @endphp
                                @if($bisaHapus)
                                <button type="button" @click="hapus({{ $item->id }}, @json($item->nama_dokumen), @json($item->status))" title="Hapus dokumen"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada dokumen Sebaran Materi. Klik <strong>Buat Sebaran Materi Baru</strong>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($list->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $list->links() }}</div>
        @endif
    </div>

    {{-- Modal Buat Sebaran --}}
    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl space-y-4 text-xs" @click.away="openModal = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-800">Buat &amp; Generate Sebaran Materi (RPE)</h3>
                <button type="button" @click="openModal = false" class="text-slate-400 hover:text-slate-600"><i class="ri-close-line text-lg"></i></button>
            </div>
            <form @submit.prevent="simpan" class="space-y-3">
                @if($bebas)
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Guru Pengampu</label>
                    <select x-model="form.teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">-- Pilih guru pengampu --</option>
                        @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                    </select>
                </div>
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Mata Pelajaran *</label>
                        <select x-model="form.subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Nama Dokumen *</label>
                        <input type="text" x-model="form.nama_dokumen" required placeholder="Sebaran Materi Ekonomi Kelas X" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Fase &amp; Kelas</label>
                        <div class="grid grid-cols-2 gap-2">
                            <select x-model="form.fase" class="rounded-lg border border-slate-300 px-2 py-2">
                                @foreach(['A','B','C','D','E','F'] as $f)<option value="{{ $f }}">Fase {{ $f }}</option>@endforeach
                            </select>
                            <input type="text" x-model="form.tingkat" placeholder="10" class="rounded-lg border border-slate-300 px-2 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Semester</label>
                        <select x-model="form.semester" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="ganjil">Ganjil (I)</option>
                            <option value="genap">Genap (II)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">JP / Minggu</label>
                        <input type="number" x-model="form.jp_per_minggu" min="1" max="12" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Total Pekan</label>
                            <input type="number" x-model="form.total_minggu_semester" min="10" max="26" class="w-full rounded-lg border border-slate-300 px-2 py-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Non-Efektif</label>
                            <input type="number" x-model="form.minggu_tidak_efektif" min="0" max="10" class="w-full rounded-lg border border-slate-300 px-2 py-2">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Fokus Materi (opsional)</label>
                    <input type="text" x-model="form.fokus_materi" placeholder="Catatan fokus materi semester ini..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <label class="flex items-center gap-2 text-slate-700">
                    <input type="checkbox" x-model="form.use_ai" class="rounded border-slate-300">
                    Gunakan AI Gemini untuk memetakan unit materi (otomatis fallback jika offline)
                </label>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" @click="openModal = false" class="rounded-lg border border-slate-300 px-4 py-2">Batal</button>
                    <button type="submit" :disabled="busy" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white hover:bg-primary-700 disabled:opacity-50 cursor-pointer">
                        <i :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                        <span x-text="busy ? 'Menyusun Sebaran...' : 'Simpan & Generate'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function sebaranIndex() {
    return {
        openModal: false,
        busy: false,
        form: {
            teacher_id: '', subject_id: '', nama_dokumen: '', fase: 'E', tingkat: '10',
            semester: 'ganjil', jp_per_minggu: 4, total_minggu_semester: 18, minggu_tidak_efektif: 2,
            fokus_materi: '', use_ai: true
        },
        notify(type, title, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, title, message } }));
        },
        async simpan() {
            this.busy = true;
            try {
                const res = await fetch('{{ route("cbt.guru.sebaran.store") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(this.form)
                });
                const d = await res.json();
                if (!res.ok) throw new Error(d.message || 'Gagal membuat sebaran');
                window.location.href = `{{ url('/cbt/sebaran') }}/${d.sebaran.id}`;
            } catch (e) {
                this.notify('error', 'Gagal', e.message);
            } finally {
                this.busy = false;
            }
        },
        async hapus(id, nama, status) {
            const pesan = `Hapus dokumen "${nama}"? Tindakan ini tidak dapat dibatalkan.`;
            const setuju = window.cbtConfirm
                ? await window.cbtConfirm(pesan, {
                    title: status === 'disetujui' ? 'Hapus dokumen disetujui?' : 'Hapus dokumen?',
                    okText: 'Ya, hapus',
                    icon: 'warning',
                })
                : window.confirm(pesan);
            if (!setuju) return;

            const res = await fetch(`{{ url('/cbt/sebaran') }}/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });

            if (!res.ok) {
                const d = await res.json().catch(() => ({}));
                this.notify('error', 'Gagal', d.message || 'Dokumen gagal dihapus.');
                return;
            }

            this.notify('success', 'Terhapus', 'Dokumen sebaran dihapus.');
            setTimeout(() => window.location.reload(), 500);
        }
    };
}
</script>
@endsection
