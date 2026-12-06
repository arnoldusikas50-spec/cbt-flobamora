@extends('layouts.cbt_admin')

@section('title', 'Modul Ajar / RPM')
@section('page-title', 'Modul Ajar / RPM Terpadu')
@section('page-icon', 'ri-book-open-line')

@section('content')
<div class="space-y-5" x-data="modulAjarIndex()">
    {{-- Header & Tombol Aksi --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <h2 class="text-base font-bold text-slate-800">Daftar Modul Ajar &amp; RPM</h2>
            <p class="text-xs text-slate-500">Terhubung langsung ke Tujuan Pembelajaran (ATP), Bank Soal, dan CBT.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('cbt.guru.modul_ajar.analisis_cp.export_docx') }}" method="GET" class="inline-flex items-center gap-1.5">
                <select name="subject_id" required class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700">
                    <option value="">-- Mapel Ekspor CP-ATP --</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                    <i class="ri-file-word-2-line text-blue-600"></i> DOCX CP-ATP
                </button>
            </form>
            <a href="{{ route('cbt.guru.modul_ajar.generator') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                <i class="ri-sparkling-2-line"></i> Generator RPM
            </a>
            <a href="{{ route('cbt.guru.modul_ajar.master.index') }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                <i class="ri-settings-4-line"></i> Master &amp; Referensi
            </a>
            <button type="button" @click="openModal = true"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-700 transition cursor-pointer">
                <i class="ri-add-line"></i> Buat Modul Ajar Baru
            </button>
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
                                <a href="{{ route('cbt.guru.modul_ajar.show', $m) }}" title="Pratinjau A4"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition">
                                    <i class="ri-eye-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.modul_ajar.show', ['modul' => $m, 'mode' => 'edit']) }}" title="Edit Modul"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                                    <i class="ri-edit-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.modul_ajar.export_docx', $m) }}" title="Unduh Word (.docx)"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                                    <i class="ri-file-word-2-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.modul_ajar.export_pdf', $m) }}" title="Unduh PDF"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 transition">
                                    <i class="ri-printer-line"></i>
                                </a>
                                @if(!in_array($m->status, ['dicetak', 'disahkan'], true))
                                <button type="button" @click="hapusModul({{ $m->id }})" title="Hapus Modul"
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

    {{-- Modal Buat Modul Ajar --}}
    <div x-show="openModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl" @click.away="openModal = false">
            <div class="mb-4 flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-semibold text-slate-800">Buat Modul Ajar / RPM Baru</h3>
                <button type="button" @click="openModal = false" class="text-slate-400 hover:text-slate-600"><i class="ri-close-line text-lg"></i></button>
            </div>

            <form @submit.prevent="simpanModul" class="space-y-4 text-xs">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Mata Pelajaran</label>
                        <select x-model="form.subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($subjects as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Judul / Topik Modul</label>
                        <input type="text" x-model="form.judul" required placeholder="Mis. Penelitian Fenomena Ekonomi"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Model Pembelajaran</label>
                        <select x-model="form.model_pembelajaran_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @foreach($models as $mod)
                                <option value="{{ $mod->id }}">{{ $mod->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Template Dokumen</label>
                        <select x-model="form.modul_template_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Blok Jadwal Mingguan (JP per sesi, pisah koma)</label>
                        <input type="text" x-model="blokInput" placeholder="2,3" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label class="mb-1 block font-medium text-slate-700">Konteks Tambahan (opsional)</label>
                        <input type="text" x-model="form.konteks_tambahan" placeholder="Karakteristik kelas / sarpras"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block font-medium text-slate-700">Pilih Tujuan Pembelajaran (TP) dari ATP</label>
                    <div class="max-h-40 space-y-1.5 overflow-y-auto rounded-lg border border-slate-200 p-2.5">
                        @forelse($tpList as $tp)
                            <label x-show="!form.subject_id || String(form.subject_id) === '{{ $tp->mapel_id }}'"
                                   class="flex items-start gap-2 rounded p-1 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" value="{{ $tp->id }}" x-model="form.tp_ids" class="mt-0.5 rounded border-slate-300">
                                <span><strong>{{ $tp->kode }}</strong> ({{ $tp->jp ?: 2 }} JP) &mdash; {{ $tp->deskripsi }}</span>
                            </label>
                        @empty
                            <p class="text-slate-400">Belum ada TP berstatus approved. Buat &amp; setujui TP di menu Tujuan Pembelajaran terlebih dahulu.</p>
                        @endforelse
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openModal = false" class="rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-600 hover:bg-slate-50">Batal</button>
                    <button type="submit" :disabled="saving" class="rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white hover:bg-primary-700 disabled:opacity-50">
                        <span x-show="!saving">Simpan Modul</span>
                        <span x-show="saving">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function modulAjarIndex() {
    return {
        openModal: false,
        saving: false,
        blokInput: '2,3',
        form: {
            subject_id: '{{ request('subject_id', '') }}',
            judul: '',
            model_pembelajaran_id: '{{ $models->first()?->id }}',
            modul_template_id: '{{ $templates->first()?->id }}',
            konteks_tambahan: '',
            tp_ids: [],
        },
        async simpanModul() {
            if (this.form.tp_ids.length === 0) {
                alert('Pilih minimal satu Tujuan Pembelajaran (TP).');
                return;
            }
            this.saving = true;
            const blok = this.blokInput.split(',').map(v => parseInt(v.trim(), 10)).filter(v => v > 0);
            try {
                const res = await fetch('{{ route("cbt.guru.modul_ajar.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ ...this.form, blok_jadwal: blok.length ? blok : [2] })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Gagal menyimpan modul');
                window.location.href = '{{ url("/cbt/modul-ajar") }}/' + data.modul.id;
            } catch (e) {
                alert(e.message);
            } finally {
                this.saving = false;
            }
        },
        async hapusModul(id) {
            if (!confirm('Hapus modul ajar ini?')) return;
            const res = await fetch(`{{ url('/cbt/modul-ajar') }}/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const d = await res.json();
            if (!res.ok) {
                alert(d.message || 'Gagal menghapus modul');
                return;
            }
            window.location.reload();
        }
    };
}
</script>
@endsection
