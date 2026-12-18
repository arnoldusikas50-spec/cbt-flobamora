@extends('layouts.cbt_admin')

@section('title', 'Sebaran Materi & RPE')
@section('page-title', 'Sebaran Materi & Alokasi Waktu Efektif')
@section('page-icon', 'ri-calendar-check-line')

@section('content')
<div class="space-y-5" x-data="sebaranIndex()">
    @php
        $sebaranAlurQuery = array_filter([
            'mapel_id' => request('mapel_id') ?: null,
            'tingkat' => request('tingkat') ?: null,
            'fase' => request('fase') ?: null,
        ]);
    @endphp
    <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm">
        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-2 text-xs">
            <span class="font-bold uppercase tracking-wider text-slate-400"><i class="ri-flow-chart mr-1"></i>Alur Kurikulum</span>
            @if(auth()->user()?->hasRole(['admin', 'panitia']))
                <a href="{{ route('cbt.quality.capaian.index', array_filter(['mapel_id' => request('mapel_id'), 'fase' => request('fase')])) }}"
                   class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700">1. Master CP</a>
                <i class="ri-arrow-right-s-line text-slate-400"></i>
            @endif
            <a href="{{ route('cbt.guru.tujuan.index', array_filter(['mapel_id' => request('mapel_id'), 'tingkat' => request('tingkat')])) }}"
               class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700">2. TP &amp; Dimensi</a>
            <i class="ri-arrow-right-s-line text-slate-400"></i>
            <a href="{{ route('cbt.guru.atp.index', array_filter(['mapel_id' => request('mapel_id'), 'tingkat' => request('tingkat')])) }}"
               class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700">3. ATP (80% JP)</a>
            <i class="ri-arrow-right-s-line text-slate-400"></i>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-primary-300 bg-primary-50 px-2.5 py-1 font-bold text-primary-700">
                <span class="h-2 w-2 rounded-full bg-primary-600"></span>4. Sebaran Materi (RPE)
            </span>
            <i class="ri-arrow-right-s-line text-slate-400"></i>
            <a href="{{ route('cbt.guru.modul_ajar.index', array_filter(['mapel_id' => request('mapel_id'), 'tingkat' => request('tingkat')])) }}"
               class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-semibold text-slate-700 hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700">5. Modul Ajar</a>
            <a href="{{ route('cbt.guru.kurikulum.index', $sebaranAlurQuery) }}" class="ml-auto font-semibold text-primary-600 hover:underline">Studio 6-Tab &rarr;</a>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div>
            <h2 class="text-base font-bold text-slate-800">Daftar Dokumen Sebaran Materi (RPE &amp; Promes)</h2>
            <p class="text-xs text-slate-500">Pemetaan pekan efektif semester dan alokasi JP proporsional per unit materi. TP diambil dari dokumen ATP/ALUT (Tujuan Pembelajaran) yang sudah disetujui.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('cbt.guru.sebaran.index') }}" class="flex items-center gap-1.5">
                @if($statusFilter ?? false)
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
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

    {{-- Tab status: antrean "Diajukan" untuk admin/panitia, filter cepat untuk guru --}}
    @php
        $tabStatus = [
            '' => ['label' => 'Semua', 'icon' => 'ri-list-check-2', 'total' => $totalDokumen ?? 0],
            'draft' => ['label' => 'Draf', 'icon' => 'ri-draft-line', 'total' => $statusCounts['draft'] ?? 0],
            'diajukan' => ['label' => 'Diajukan', 'icon' => 'ri-send-plane-line', 'total' => $statusCounts['diajukan'] ?? 0],
            'ditolak' => ['label' => 'Ditolak', 'icon' => 'ri-close-circle-line', 'total' => $statusCounts['ditolak'] ?? 0],
            'disetujui' => ['label' => 'Disetujui', 'icon' => 'ri-checkbox-circle-line', 'total' => $statusCounts['disetujui'] ?? 0],
        ];
    @endphp
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach($tabStatus as $key => $tab)
            @php $aktif = ($statusFilter ?? '') === $key; @endphp
            <a href="{{ route('cbt.guru.sebaran.index', array_filter(['q' => ($search ?? '') ?: null, 'status' => $key ?: null])) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-semibold transition
                      {{ $aktif ? 'border-primary-600 bg-primary-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                <i class="{{ $tab['icon'] }}"></i> {{ $tab['label'] }}
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $aktif ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tab['total'] }}</span>
            </a>
        @endforeach
    </div>

    @if($bebas && ($statusFilter ?? '') === 'diajukan')
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
            <i class="ri-information-line"></i>
            <strong>Antrean persetujuan.</strong> Buka dokumen untuk memeriksa cakupan TP, lalu setujui atau tolak dengan alasan revisi.
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-[860px] w-full divide-y divide-slate-200 text-xs">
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
                                    $nadaStatus = $item->toneStatus();
                                @endphp
                                <span class="rounded border px-2 py-0.5 font-semibold {{ $nadaStatus }}">
                                    <i class="{{ $item->iconStatus() }} mr-0.5"></i>{{ $item->labelStatus() }}
                                </span>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-slate-600">Semester {{ $item->labelSemester() }}</span>
                                @if($item->ai_generated)
                                    <span class="rounded bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 border border-emerald-200"><i class="ri-sparkling-line"></i> AI</span>
                                @endif
                                @if((int) ($item->modul_ajar_count ?? 0) > 0)
                                    <span class="rounded bg-sky-50 px-2 py-0.5 font-semibold text-sky-700 border border-sky-200" title="Dipakai sebagai sumber Modul Ajar">
                                        <i class="ri-links-line"></i> {{ $item->modul_ajar_count }} Modul
                                    </span>
                                @endif
                                @if(($item->meta['jp_selisih'] ?? null) !== null && (int) $item->meta['jp_selisih'] !== 0)
                                    <span class="rounded bg-amber-50 px-2 py-0.5 font-semibold text-amber-700 border border-amber-200" title="JP sebaran berbeda dari JP ATP">
                                        <i class="ri-scales-3-line"></i> JP belum selaras ATP
                                    </span>
                                @endif
                            </div>
                            @if($item->status === 'ditolak' && !empty($item->meta['catatan_revisi']))
                                <div class="mt-1.5 flex items-start gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[11px] text-rose-700">
                                    <i class="ri-error-warning-line mt-0.5 shrink-0"></i>
                                    <span><strong>Revisi:</strong> {{ \Illuminate\Support\Str::limit($item->meta['catatan_revisi'], 120) }}</span>
                                </div>
                            @endif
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
                                <a href="{{ route('cbt.guru.sebaran.show', $item) }}" title="Detail Sebaran" aria-label="Lihat detail {{ $item->nama_dokumen }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100">
                                    <i class="ri-eye-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.sebaran.export_word', $item) }}" title="Unduh Word" aria-label="Unduh Word {{ $item->nama_dokumen }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100">
                                    <i class="ri-file-word-2-line"></i>
                                </a>
                                <a href="{{ route('cbt.guru.sebaran.export_pdf', $item) }}" title="Unduh PDF" aria-label="Unduh PDF {{ $item->nama_dokumen }}"
                                   class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100">
                                    <i class="ri-printer-line"></i>
                                </a>
                                @php
                                    $jumlahModul = (int) ($item->modul_ajar_count ?? 0);
                                    $bisaHapus = $jumlahModul === 0
                                        && ($bebas || in_array((string) $item->status, ['draft', 'ditolak'], true));
                                @endphp
                                @if($bisaHapus)
                                <button type="button" @click="hapus({{ $item->id }}, @json($item->nama_dokumen), @json($item->status))" title="Hapus dokumen" aria-label="Hapus {{ $item->nama_dokumen }}"
                                        class="flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100 cursor-pointer">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                                @elseif($jumlahModul > 0)
                                <span title="Tidak bisa dihapus: masih menjadi sumber {{ $jumlahModul }} Modul Ajar"
                                      class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-400">
                                    <i class="ri-lock-2-line"></i>
                                </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">
                        @if($statusFilter ?? false)
                            Tidak ada dokumen berstatus <strong>{{ $tabStatus[$statusFilter]['label'] ?? $statusFilter }}</strong>@if($search ?? false) untuk pencarian “{{ $search }}”@endif.
                            <a href="{{ route('cbt.guru.sebaran.index') }}" class="font-semibold text-primary-600 hover:underline">Tampilkan semua</a>
                        @else
                            Belum ada dokumen Sebaran Materi. Klik <strong>Buat Sebaran Materi Baru</strong>.
                        @endif
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($list->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $list->links() }}</div>
        @endif
    </div>

    {{-- Modal Buat Sebaran --}}
    <div x-show="openModal" x-cloak role="dialog" aria-modal="true" aria-labelledby="modal-sebaran-title"
         @keydown.escape.window="openModal = false" x-focus-trap
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl space-y-4 text-xs" @click.away="openModal = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 id="modal-sebaran-title" class="text-sm font-bold text-slate-800">Buat &amp; Generate Sebaran Materi (RPE)</h3>
                <button type="button" @click="openModal = false" aria-label="Tutup dialog" class="text-slate-400 hover:text-slate-600"><i class="ri-close-line text-lg"></i></button>
            </div>
            <form @submit.prevent="simpan" class="space-y-3">
                @if($bebas)
                <div>
                    <label class="mb-1 block font-semibold text-slate-700">Guru Pengampu</label>
                    <select x-model="form.teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2" :class="errors.teacher_id ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                        <option value="">-- Pilih guru pengampu --</option>
                        @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.teacher_id" x-text="errors.teacher_id"></p>
                </div>
                @endif
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Mata Pelajaran *</label>
                        <select x-model="form.subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2" :class="errors.subject_id ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach
                        </select>
                        <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.subject_id" x-text="errors.subject_id"></p>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Nama Dokumen *</label>
                        <input type="text" x-model="form.nama_dokumen" required placeholder="Sebaran Materi Ekonomi Kelas X" class="w-full rounded-lg border border-slate-300 px-3 py-2" :class="errors.nama_dokumen ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                        <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.nama_dokumen" x-text="errors.nama_dokumen"></p>
                    </div>
                    <div>
                        <label class="mb-1 block font-semibold text-slate-700">Fase &amp; Kelas</label>
                        <div class="grid grid-cols-2 gap-2">
                            <select x-model="form.fase" class="rounded-lg border border-slate-300 px-2 py-2">
                                @foreach(['A','B','C','D','E','F'] as $f)<option value="{{ $f }}">Fase {{ $f }}</option>@endforeach
                            </select>
                            <input type="text" x-model="form.tingkat" placeholder="10" class="rounded-lg border border-slate-300 px-2 py-2" :class="errors.tingkat ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                        </div>
                        <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.tingkat" x-text="errors.tingkat"></p>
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
                        <input type="number" x-model.number="form.jp_per_minggu" min="1" max="12" class="w-full rounded-lg border border-slate-300 px-3 py-2" :class="errors.jp_per_minggu ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                        <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.jp_per_minggu" x-text="errors.jp_per_minggu"></p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Total Pekan</label>
                            <input type="number" x-model.number="form.total_minggu_semester" min="10" max="26" class="w-full rounded-lg border border-slate-300 px-2 py-2" :class="errors.total_minggu_semester ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                            <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.total_minggu_semester" x-text="errors.total_minggu_semester"></p>
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-700">Non-Efektif</label>
                            <input type="number" x-model.number="form.minggu_tidak_efektif" min="0" max="10" class="w-full rounded-lg border border-slate-300 px-2 py-2" :class="errors.minggu_tidak_efektif ? 'border-rose-400 ring-1 ring-rose-200' : ''">
                            <p class="mt-1 text-[11px] font-medium text-rose-600" x-show="errors.minggu_tidak_efektif" x-text="errors.minggu_tidak_efektif"></p>
                        </div>
                    </div>
                </div>

                {{-- Advisory Kuota 80% JP Alokasi vs 20% Cadangan Asesmen --}}
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 px-3 py-2 text-[11px] text-indigo-900">
                    <span class="font-semibold"><i class="ri-scales-3-line mr-1"></i>Estimasi Beban Efektif:</span>
                    <strong x-text="jpEfektifEstimasi() + ' JP Efektif'"></strong>
                    (<span x-text="mingguEfektifEstimasi()"></span> pekan) &mdash;
                    Rekomendasi materi (80%): <strong class="text-indigo-700" x-text="Math.round(jpEfektifEstimasi() * 0.8) + ' JP'"></strong>,
                    cadangan asesmen/remedial (20%): <strong x-text="(jpEfektifEstimasi() - Math.round(jpEfektifEstimasi() * 0.8)) + ' JP'"></strong>.
                </div>

                {{-- Preflight: tampilkan jumlah TP resmi sebelum generate --}}
                <div class="rounded-xl border px-3 py-2.5 text-[11px]"
                     :class="preflight.siap === false ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-slate-200 bg-slate-50 text-slate-600'">
                    <template x-if="preflight.loading">
                        <span><i class="ri-loader-4-line animate-spin"></i> Memeriksa TP resmi untuk mapel, kelas, dan semester ini...</span>
                    </template>
                    <template x-if="!preflight.loading && preflight.tp_total !== null">
                        <span class="flex items-start gap-1.5">
                            <i :class="preflight.siap ? 'ri-checkbox-circle-line text-emerald-600' : 'ri-error-warning-line text-amber-600'" class="mt-0.5"></i>
                            <span>
                                <strong x-text="preflight.tp_total + ' TP siap dipakai'"></strong>
                                <template x-if="preflight.jp_atp > 0"><span x-text="' · ' + preflight.jp_atp + ' JP dari ATP'"></span></template>
                                <span class="block text-[10px] opacity-80" x-text="preflight.pesan"></span>
                            </span>
                        </span>
                    </template>
                    <template x-if="!preflight.loading && preflight.tp_total === null">
                        <span><i class="ri-information-line"></i> Pilih mapel dan kelas untuk melihat TP yang akan dipakai.</span>
                    </template>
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
        errors: {},
        preflight: { loading: false, tp_total: null, jp_atp: 0, siap: null, pesan: '' },
        form: {
            teacher_id: '', subject_id: '', nama_dokumen: '', fase: 'E', tingkat: '10',
            semester: 'ganjil', jp_per_minggu: 4, total_minggu_semester: 18, minggu_tidak_efektif: 2,
            fokus_materi: '', use_ai: true
        },
        init() {
            const urlParams = new URLSearchParams(window.location.search);
            const mapelParam = urlParams.get('mapel_id');
            const tingkatParam = urlParams.get('tingkat');
            const faseParam = urlParams.get('fase');
            const smtParam = urlParams.get('semester');
            if (mapelParam) this.form.subject_id = mapelParam;
            if (tingkatParam) this.form.tingkat = tingkatParam;
            if (faseParam) this.form.fase = faseParam.toUpperCase();
            if (smtParam && ['ganjil', 'genap'].includes(smtParam.toLowerCase())) {
                this.form.semester = smtParam.toLowerCase();
            }

            // Periksa TP setiap parameter yang menentukan scope berubah, supaya
            // pengguna melihat peringatan sebelum menekan "Simpan & Generate".
            ['subject_id', 'teacher_id', 'fase', 'tingkat', 'semester'].forEach((field) => {
                this.$watch('form.' + field, () => this.cekPreflight());
            });

            if (urlParams.get('open') === '1') {
                this.openModal = true;
                this.cekPreflight();
            } else if (this.form.subject_id) {
                this.cekPreflight();
            }
        },
        mingguEfektifEstimasi() {
            return Math.max(1, (Number(this.form.total_minggu_semester) || 0) - (Number(this.form.minggu_tidak_efektif) || 0));
        },
        jpEfektifEstimasi() {
            return this.mingguEfektifEstimasi() * Math.max(1, Number(this.form.jp_per_minggu) || 0);
        },
        notify(type, title, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, title, message } }));
        },
        async cekPreflight() {
            if (!this.form.subject_id) {
                this.preflight = { loading: false, tp_total: null, jp_atp: 0, siap: null, pesan: '' };
                return;
            }

            this.preflight.loading = true;
            try {
                const params = new URLSearchParams({
                    subject_id: this.form.subject_id,
                    teacher_id: this.form.teacher_id || '',
                    fase: this.form.fase,
                    tingkat: this.form.tingkat,
                    semester: this.form.semester,
                });
                const res = await fetch(`{{ route("cbt.guru.sebaran.preflight") }}?` + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const d = await res.json();
                this.preflight = {
                    loading: false,
                    tp_total: d.tp_total ?? null,
                    jp_atp: d.jp_atp ?? 0,
                    siap: d.siap ?? null,
                    pesan: d.pesan || ''
                };
            } catch (e) {
                this.preflight = { loading: false, tp_total: null, jp_atp: 0, siap: null, pesan: 'Gagal memeriksa TP. Coba lagi.' };
            }
        },
        validasi() {
            const e = {};
            if (!this.form.subject_id) e.subject_id = 'Pilih mata pelajaran.';
            if (!String(this.form.nama_dokumen || '').trim()) e.nama_dokumen = 'Nama dokumen wajib diisi.';
            if (!String(this.form.tingkat || '').trim()) e.tingkat = 'Kelas wajib diisi.';
            if (!this.form.jp_per_minggu || this.form.jp_per_minggu < 1) e.jp_per_minggu = 'Minimal 1 JP per pekan.';
            if (!this.form.total_minggu_semester || this.form.total_minggu_semester < 10) e.total_minggu_semester = 'Minimal 10 pekan.';
            if ((this.form.minggu_tidak_efektif || 0) >= (this.form.total_minggu_semester || 0)) e.minggu_tidak_efektif = 'Harus lebih kecil dari total pekan.';
            @if($bebas)
            if (!this.form.teacher_id) e.teacher_id = 'Pilih guru pengampu.';
            @endif
            this.errors = e;
            return Object.keys(e).length === 0;
        },
        async simpan() {
            if (!this.validasi()) {
                this.notify('error', 'Lengkapi form', 'Periksa kembali field yang ditandai merah.');
                return;
            }

            this.busy = true;
            this.errors = {};
            try {
                const res = await fetch('{{ route("cbt.guru.sebaran.store") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify(this.form)
                });
                const d = await res.json().catch(() => ({}));
                if (!res.ok) {
                    if (d.errors) {
                        this.errors = Object.fromEntries(
                            Object.entries(d.errors).map(([key, value]) => [key, Array.isArray(value) ? value[0] : value])
                        );
                        this.notify('error', 'Validasi gagal', d.message || 'Periksa field bertanda merah.');
                        return;
                    }
                    throw new Error(d.message || 'Gagal membuat sebaran');
                }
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
