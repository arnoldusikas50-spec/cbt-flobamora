@extends('layouts.cbt_admin')
@section('title', 'Rekap Nilai')
@section('page-title', 'Rekap Nilai & Koreksi Esai')
@section('page-icon', 'ri-file-text-line')
@section('page-subtitle', 'Hasil ujian peserta, penilaian manual esai, dan ekspor lembar nilai')

@section('content')
<div x-data="gradeManager({{ $selectedSchedule?->id ?? 'null' }})">

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <form method="GET" action="{{ route('cbt.admin.nilai') }}" class="flex items-center gap-2.5">
        <label for="schedule_id" class="text-xs font-semibold text-slate-600 dark:text-slate-300 whitespace-nowrap">Pilih Jadwal:</label>
        <select id="schedule_id" name="schedule_id" onchange="this.form.submit()" class="rounded-lg border border-line bg-surface px-3 py-1.5 text-sm text-ink focus:border-primary focus:ring-1 focus:ring-primary min-w-[220px]">
            @forelse ($schedules as $sch)
                <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>{{ $sch->title }}</option>
            @empty
                <option value="">— Tidak ada jadwal —</option>
            @endforelse
        </select>
    </form>

    @if ($selectedSchedule)
    <div class="flex items-center gap-2">
        <x-admin::button variant="outline" size="sm" icon="ri ri-refresh-line" @click="recalculate()" x-bind:disabled="calculating"><span x-text="calculating ? 'Menghitung…' : 'Hitung Ulang Nilai'"></span></x-admin::button>
        <x-admin::button variant="success" size="sm" icon="ri ri-file-excel-2-line" href="{{ route('cbt.grades.export_csv', $selectedSchedule->id) }}">Ekspor Excel</x-admin::button>
    </div>
    @endif
</div>

@if (! $selectedSchedule)
    <x-admin::card padding="p-0">
        <div class="empty-state py-12 text-center">
            <i class="ri ri-file-text-line text-4xl text-slate-300 mb-2 block"></i>
            <p class="text-sm text-slate-500">Pilih jadwal ujian di atas untuk meninjau rekapitulasi nilai peserta.</p>
        </div>
    </x-admin::card>
@else
    @php
        $count    = $results->count();
        $avgScore = $count > 0 ? round($results->avg('final_score'), 1) : 0;
        $maxScore = $count > 0 ? round($results->max('final_score'), 1) : 0;
        $minScore = $count > 0 ? round($results->min('final_score'), 1) : 0;
        // Ambang lulus mengikuti KKM jadwal (fallback bank soal), bukan 75 tetap.
        $kkm      = $selectedSchedule->kkmEfektif();
    @endphp

    {{-- ── Stat cards ──────────────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        <x-admin::stat-card
            label="Peserta Terdata"
            :value="$count"
            icon="ri-group-fill"
            tone="#1d4ed8"
            soft="#dbeafe"
        />
        <x-admin::stat-card
            label="Rata-Rata Nilai"
            :value="$avgScore"
            icon="ri-line-chart-line"
            tone="#7c3aed"
            soft="#ede9fe"
        />
        <x-admin::stat-card
            label="Nilai Tertinggi"
            :value="$maxScore"
            icon="ri-trophy-fill"
            tone="#15803d"
            soft="#dcfce7"
        />
        <x-admin::stat-card
            label="Nilai Terendah"
            :value="$minScore"
            icon="ri-line-chart-line"
            tone="#a16207"
            soft="#fef9c3"
        />
    </div>

    {{-- ── Grade table ──────────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0">
        <div class="flex items-center justify-between border-b border-line px-5 py-3.5">
            <div class="flex items-center gap-2">
                <i class="ri ri-file-text-line text-primary"></i>
                <h4 class="font-semibold text-sm text-ink">Daftar Hasil Nilai Siswa</h4>
            </div>
            <span class="text-xs text-slate-500 bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-full">KKM: <strong class="text-slate-700 dark:text-slate-300">{{ $kkm }}</strong></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <th class="ps-5 py-3 w-1/4">Nama Peserta</th>
                        <th class="px-4 py-3 w-28">NIS</th>
                        <th class="px-4 py-3 text-center w-28">PG / Objektif</th>
                        <th class="px-4 py-3 text-center w-24">Esai</th>
                        <th class="px-4 py-3 text-center w-28">Nilai Akhir</th>
                        <th class="px-4 py-3 text-center w-28">Status</th>
                        <th class="pe-5 py-3 text-center w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($results as $res)
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="ps-5 py-3 font-semibold text-slate-800 dark:text-slate-200">
                                {{ $res->student?->name ?? 'Peserta #'.$res->student_id }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $res->student?->nis ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ round($res->breakdown['multiple_choice_score'] ?? $res->final_score, 1) }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-semibold text-slate-700 dark:text-slate-300">
                                {{ round($res->breakdown['essay_score'] ?? 0, 1) }}
                            </td>
                            <td class="px-4 py-3 text-center font-mono font-bold text-sm {{ $res->final_score >= $kkm ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ round($res->final_score, 1) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($res->final_score >= $kkm)
                                    <x-admin::badge variant="success"><i class="ri ri-checkbox-circle-fill"></i> LULUS</x-admin::badge>
                                @else
                                    <x-admin::badge variant="danger"><i class="ri ri-close-circle-fill"></i> REMIDI</x-admin::badge>
                                @endif
                            </td>
                            <td class="pe-5 py-3 text-center">
                                <button @click="openEssayModal({{ $res->exam_attempt_id }}, '{{ addslashes($res->student?->name ?? 'Peserta') }}')"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium text-primary border border-primary/30 hover:bg-primary/10 transition-colors">
                                    <i class="ri ri-edit-box-line"></i> Jawaban Siswa
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center">
                                <i class="ri ri-file-text-line text-3xl text-slate-300 mb-2 block"></i>
                                <p class="text-sm text-slate-500">Belum ada hasil nilai untuk jadwal ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (method_exists($results, 'links') && $results->hasPages())
            <div class="border-t border-line px-5 py-3.5">{{ $results->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Essay correction modal ───────────────────────────────────────────── --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.away="modalOpen=false" class="w-full max-w-2xl max-h-[90vh] flex flex-col bg-surface border border-line rounded-xl shadow-xl overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-line bg-surface">
                <div>
                    <h4 class="font-semibold text-sm text-ink flex items-center gap-2">
                        <i class="ri ri-edit-box-line text-primary"></i> Jawaban Siswa
                    </h4>
                    <p class="text-xs text-slate-500 mt-0.5">Siswa: <strong x-text="currentStudentName" class="text-primary font-semibold"></strong></p>
                </div>
                <button type="button" @click="modalOpen=false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors" aria-label="Tutup">
                    <i class="ri ri-close-line text-sm"></i>
                </button>
            </div>
            <div class="p-5 overflow-y-auto space-y-4">

                <div x-show="loadingAnswers" class="py-8 text-center text-slate-500">
                    <i class="ri ri-timer-flash-line text-2xl animate-spin inline-block mb-2"></i>
                    <p class="text-xs">Memuat jawaban siswa…</p>
                </div>

                <div x-show="!loadingAnswers" class="space-y-4">
                    <template x-for="(ans, idx) in jodohAnswers" :key="'jd-'+ans.answer_id">
                        <div class="border border-line rounded-lg overflow-hidden bg-surface">
                            <div class="flex items-center justify-between border-b border-line px-4 py-2.5 bg-slate-50/50 dark:bg-slate-850/50">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300"
                                      x-text="'Soal Menjodohkan No. ' + (ans.question_number ?? (idx+1))"></span>
                                <x-admin::badge variant="secondary" class="font-mono text-xs"
                                      x-text="ans.menjodohkan.total_benar + '/' + ans.menjodohkan.total + ' baris benar'"></x-admin::badge>
                            </div>
                            <div class="p-4 space-y-3">
                                <div class="prose prose-sm p-2.5 rounded-lg text-xs leading-relaxed text-slate-800 dark:text-slate-200 bg-slate-50 dark:bg-slate-850 border border-line" x-html="ans.question_content"></div>
                                <table class="w-full text-xs border-collapse">
                                    <thead>
                                        <tr class="text-slate-500 text-left border-b border-line">
                                            <th class="py-1.5 px-2 w-1/3">Pernyataan</th>
                                            <th class="py-1.5 px-2 w-1/3">Jawaban Siswa</th>
                                            <th class="py-1.5 px-2 w-1/3">Kunci</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        <template x-for="baris in ans.menjodohkan.rows" :key="'jd-'+ans.answer_id+'-'+baris.no">
                                            <tr>
                                                <td class="py-1.5 px-2" x-text="baris.no + '. ' + baris.text"></td>
                                                <td class="py-1.5 px-2">
                                                    <span class="font-semibold" :class="baris.benar ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                                          x-text="gabung(baris.dipilih) || '(kosong)'"></span>
                                                </td>
                                                <td class="py-1.5 px-2 text-slate-600 dark:text-slate-400" x-text="gabung(baris.kunci) || '—'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <template x-for="(ans, idx) in pgkkAnswers" :key="'pk-'+ans.answer_id">
                        <div class="border border-line rounded-lg overflow-hidden bg-surface">
                            <div class="flex items-center justify-between border-b border-line px-4 py-2.5 bg-slate-50/50 dark:bg-slate-850/50">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300"
                                      x-text="'Soal Benar/Salah No. ' + (ans.question_number ?? (idx+1))"></span>
                                <x-admin::badge variant="secondary" class="font-mono text-xs"
                                      x-text="ans.pgkk.total_benar + '/' + ans.pgkk.total + ' pernyataan benar'"></x-admin::badge>
                            </div>
                            <div class="p-4 space-y-3">
                                <div class="prose prose-sm p-2.5 rounded-lg text-xs leading-relaxed text-slate-800 dark:text-slate-200 bg-slate-50 dark:bg-slate-850 border border-line" x-html="ans.question_content"></div>
                                <table class="w-full text-xs border-collapse">
                                    <thead>
                                        <tr class="text-slate-500 text-left border-b border-line">
                                            <th class="py-1.5 px-2 w-1/2">Pernyataan</th>
                                            <th class="py-1.5 px-2 w-1/4">Jawaban Siswa</th>
                                            <th class="py-1.5 px-2 w-1/4">Kunci</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        <template x-for="nyata in ans.pgkk.pernyataan" :key="'pk-'+ans.answer_id+'-'+nyata.kode">
                                            <tr>
                                                <td class="py-1.5 px-2" x-text="nyata.kode + '. ' + nyata.teks"></td>
                                                <td class="py-1.5 px-2">
                                                    <span class="font-semibold" :class="nyata.benar ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                                          x-text="labelBs(nyata.dinilai)"></span>
                                                </td>
                                                <td class="py-1.5 px-2 text-slate-600 dark:text-slate-400" x-text="nyata.kunci ? labelBs(nyata.kunci) : '—'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <template x-for="(ans, idx) in essayAnswers" :key="ans.answer_id">
                        <div class="border border-line rounded-lg overflow-hidden bg-surface">
                            <div class="flex items-center justify-between border-b border-line px-4 py-2.5 bg-slate-50/50 dark:bg-slate-850/50">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300"
                                      x-text="'Soal Esai No. ' + (ans.question_number ?? (idx+1))"></span>
                                <x-admin::badge variant="secondary" class="font-mono text-xs">Skor 0–100</x-admin::badge>
                            </div>
                            <div class="p-4 space-y-3">
                                <div class="prose prose-sm p-2.5 rounded-lg text-xs leading-relaxed text-slate-800 dark:text-slate-200 bg-slate-50 dark:bg-slate-850 border border-line" x-html="ans.question_content"></div>
                                <div>
                                    <p class="text-xs font-medium text-slate-500 mb-1">Jawaban Siswa:</p>
                                    <div class="p-2.5 rounded-lg text-xs leading-relaxed text-slate-900 dark:text-slate-100 bg-slate-50 dark:bg-slate-850 border border-line whitespace-pre-wrap" x-text="teksJawaban(ans.student_answer) || '(Tidak dijawab)'"></div>
                                </div>
                                <div class="flex items-center gap-3 pt-1">
                                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-300" :for="'essay-score-' + idx">Skor:</label>
                                    <input type="number" step="0.5" min="0" max="100"
                                           :id="'essay-score-' + idx"
                                           x-model="ans.skor_manual"
                                           class="rounded-lg border border-line bg-surface px-2.5 py-1 text-xs font-mono font-bold text-center text-primary focus:border-primary focus:ring-1 focus:ring-primary w-20">
                                    <button @click="saveEssayScore(ans.answer_id, ans.skor_manual)"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-medium bg-primary text-white hover:bg-primary-dark transition-colors">
                                        <i class="ri ri-save-line"></i> Simpan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                    <div x-show="essayAnswers.length===0" class="py-6 text-center text-slate-500">
                        <i class="ri ri-file-close-line text-2xl text-slate-400 mb-1 block"></i>
                        <p class="text-xs">Tidak ada soal esai yang memerlukan penilaian manual.</p>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 border-t border-line bg-slate-50 dark:bg-slate-850/50 flex justify-end">
                <button type="button" @click="modalOpen=false" class="px-3 py-1.5 rounded-lg text-xs font-medium border border-line hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">Tutup</button>
            </div>
        </div>
    </div>
@endif

</div>{{-- /x-data --}}

@push('scripts')
<script>
function gradeManager(scheduleId) {
    return {
        scheduleId,
        calculating: false,
        modalOpen: false,
        currentStudentName: '',
        loadingAnswers: false,
        essayAnswers: [],
        jodohAnswers: [],
        pgkkAnswers: [],

        async recalculate() {
            if (!this.scheduleId || !await window.cbtConfirm('Hitung ulang seluruh nilai peserta untuk jadwal ini?', { okText: 'Ya, hitung ulang' })) return;
            this.calculating = true;
            try {
                const r = await fetch(`/cbt/grades/${this.scheduleId}/recalculate`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_HASH, 'Accept': 'application/json' }
                });
                const d = await r.json();
                cbtToast('success', d.message || 'Perhitungan selesai.');
                setTimeout(() => location.reload(), 700);
            } catch(e) { cbtToast('error', 'Gagal: '+e.message); } finally { this.calculating = false; }
        },

        async openEssayModal(attemptId, studentName) {
            this.currentStudentName = studentName;
            this.modalOpen = true;
            this.loadingAnswers = true;
            this.essayAnswers = [];
            this.jodohAnswers = [];
            this.pgkkAnswers = [];
            try {
                const r = await fetch(`/cbt/grades/attempts/${attemptId}/answers`);
                if (r.ok) {
                    const d = await r.json();
                    // Skor esai tersimpan ternormalisasi (0–1); koreksi memakai skala 0–100.
                    this.essayAnswers = (d.answers || [])
                        .filter(a => a.question_type === 'esai')
                        .map(a => ({ ...a, skor_manual: a.score === null ? '' : Math.round(a.score * 100) }));
                    this.jodohAnswers = (d.answers || []).filter(a => a.menjodohkan);
                    this.pgkkAnswers = (d.answers || []).filter(a => a.pgkk);
                }
            } catch(e) { cbtToast('error', 'Gagal memuat jawaban: '+e.message); } finally { this.loadingAnswers = false; }
        },

        gabung(nilai) {
            return (Array.isArray(nilai) ? nilai : [nilai]).filter(n => n !== null && n !== '').join(', ');
        },

        // Nilai pgkk dinormalkan server ke 'B'/'S'; pernyataan tanpa kunci tampil jujur.
        labelBs(nilai) {
            if (nilai === 'B') return 'Benar';
            if (nilai === 'S') return 'Salah';
            return nilai ? String(nilai) : '(kosong)';
        },

        teksJawaban(jawaban) {
            if (jawaban === null || jawaban === undefined) return '';
            return Array.isArray(jawaban) ? jawaban.filter(j => j !== null && j !== '').join('\n') : String(jawaban);
        },

        async saveEssayScore(answerId, score) {
            const nilai = parseFloat(score);
            // Server membalas 422 untuk skor kosong/NaN; tolak di sini agar pesannya jelas.
            if (!Number.isFinite(nilai)) {
                cbtToast('error', 'Isi skor 0–100 lebih dahulu.');
                return;
            }
            try {
                const r = await fetch(`/cbt/grades/answers/${answerId}/koreksi-esai`, {
                    method: 'POST',
                    headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': CSRF_HASH, 'Accept':'application/json' },
                    body: JSON.stringify({ score: nilai })
                });
                const d = await r.json();
                if (!r.ok) {
                    cbtToast('error', d.message || 'Skor ditolak server.');
                    return;
                }
                cbtToast('success', d.message || 'Skor disimpan.');
            } catch(e) { cbtToast('error', 'Gagal: '+e.message); }
        }
    };
}
</script>
@endpush
@endsection
