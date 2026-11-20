@extends('layouts.cbt_admin')
@section('title', 'Rekap Nilai')
@section('page-title', 'Rekap Nilai & Koreksi Esai')
@section('page-icon', 'bi-file-earmark-text')
@section('page-subtitle', 'Hasil ujian peserta, penilaian manual esai, dan ekspor lembar nilai')

@section('content')
<div x-data="gradeManager({{ $selectedSchedule?->id ?? 'null' }})">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-3">
    <form method="GET" action="{{ route('cbt.admin.nilai') }}" class="flex items-center gap-2">
        <label for="schedule_id" class="form-label mb-0 font-bold text-slate-700" style="font-size:.8rem;white-space:nowrap;">Pilih Jadwal:</label>
        <select id="schedule_id" name="schedule_id" onchange="this.form.submit()" class="form-select form-select-sm" style="min-width:220px;">
            @forelse ($schedules as $sch)
                <option value="{{ $sch->id }}" {{ $selectedSchedule?->id == $sch->id ? 'selected' : '' }}>{{ $sch->title }}</option>
            @empty
                <option value="">— Tidak ada jadwal —</option>
            @endforelse
        </select>
    </form>

    @if ($selectedSchedule)
    <div class="flex gap-2">
        <x-admin::button variant="outline" size="sm" icon="bi bi-arrow-repeat" @click="recalculate()" x-bind:disabled="calculating"><span x-text="calculating ? 'Menghitung…' : 'Hitung Ulang Nilai'"></span></x-admin::button>
        <x-admin::button variant="success" size="sm" icon="bi bi-download" href="{{ route('cbt.grades.export_csv', $selectedSchedule->id) }}">Ekspor CSV</x-admin::button>
    </div>
    @endif
</div>

@if (! $selectedSchedule)
    <x-admin::card padding="p-0">
        <div class="empty-state py-5">
            <i class="bi bi-file-earmark-text"></i>
            <p>Pilih jadwal ujian di atas untuk meninjau rekapitulasi nilai peserta.</p>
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
    <div class="grid grid-cols-12 gap-4 mb-3">
        <x-admin::stat-card
            label="Peserta Terdata"
            :value="$count"
            icon="bi-people-fill"
            tone="#1d4ed8"
            soft="#dbeafe"
        />
        <x-admin::stat-card
            label="Rata-Rata Nilai"
            :value="$avgScore"
            icon="bi-graph-up"
            tone="#7c3aed"
            soft="#ede9fe"
        />
        <x-admin::stat-card
            label="Nilai Tertinggi"
            :value="$maxScore"
            icon="bi-trophy-fill"
            tone="#15803d"
            soft="#dcfce7"
        />
        <x-admin::stat-card
            label="Nilai Terendah"
            :value="$minScore"
            icon="bi-graph-down"
            tone="#a16207"
            soft="#fef9c3"
        />
    </div>

    {{-- ── Grade table ──────────────────────────────────────────────────────── --}}
    <x-admin::card class="border-primary" padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold">
            <h4 class="card-title"><i class="bi bi-file-earmark-text"></i> Daftar Hasil Nilai Siswa</h4>
            <span class="text-slate-500" style="font-size:.8rem;">KKM: <strong class="text-slate-700">{{ $kkm }}</strong></span>
        </div>
        <div class="p-4 p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width:20%">Nama Peserta</th>
                            <th style="width:11%">NIS</th>
                            <th class="text-center" style="width:13%">PG / Objektif</th>
                            <th class="text-center" style="width:10%">Esai</th>
                            <th class="text-center" style="width:12%">Nilai Akhir</th>
                            <th class="text-center" style="width:12%">Status</th>
                            <th class="text-center pe-4" style="width:22%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($results as $res)
                            <tr>
                                <td class="ps-4 font-bold text-slate-800">
                                    {{ $res->student?->name ?? 'Peserta #'.$res->student_id }}
                                </td>
                                <td class="font-mono text-slate-500">{{ $res->student?->nis ?? '—' }}</td>
                                <td class="text-center font-mono font-semibold text-slate-700">
                                    {{ round($res->breakdown['multiple_choice_score'] ?? $res->final_score, 1) }}
                                </td>
                                <td class="text-center font-mono font-semibold text-slate-700">
                                    {{ round($res->breakdown['essay_score'] ?? 0, 1) }}
                                </td>
                                <td class="text-center font-mono font-black" style="font-size:.95rem;color:{{ $res->final_score >= $kkm ? '#15803d' : '#b91c1c' }};">
                                    {{ round($res->final_score, 1) }}
                                </td>
                                <td class="text-center">
                                    @if ($res->final_score >= $kkm)
                                        <x-admin::badge variant="success"><i class="bi bi-check-circle-fill"></i> LULUS</x-admin::badge>
                                    @else
                                        <x-admin::badge variant="danger"><i class="bi bi-x-circle-fill"></i> REMIDI</x-admin::badge>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    <button @click="openEssayModal({{ $res->exam_attempt_id }}, '{{ addslashes($res->student?->name ?? 'Peserta') }}')"
                                            class="btn btn-sm btn-outline-primary inline-flex items-center gap-1">
                                        <i class="bi bi-pencil-square"></i> Jawaban Siswa
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7">
                                <div class="empty-state"><i class="bi bi-file-earmark-text"></i><p>Belum ada hasil nilai untuk jadwal ini.</p></div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if (method_exists($results, 'links') && $results->hasPages())
            <div class="border-t border-line px-4 py-3">{{ $results->links() }}</div>
        @endif
    </x-admin::card>

    {{-- ── Essay correction modal ───────────────────────────────────────────── --}}
    <div x-show="modalOpen" x-cloak style="{{ $overlayStyle }}">
        <x-admin::card @click.away="modalOpen=false" padding="p-0" style="width:100%;max-width:680px;max-height:90vh;overflow-y:auto;">
            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold sticky-top bg-white">
                <div>
                    <h4 class="card-title"><i class="bi bi-pencil-square" style="color:var(--cbt-blue-light);"></i> Jawaban Siswa</h4>
                    <p class="text-slate-500 mb-0" style="font-size:.75rem;">Siswa: <strong x-text="currentStudentName" style="color:var(--cbt-blue-light);"></strong></p>
                </div>
                <button type="button" @click="modalOpen=false" class="btn-close" aria-label="Tutup"></button>
            </div>
            <div class="p-4">

                <div x-show="loadingAnswers" class="empty-state py-4">
                    <i class="bi bi-hourglass-split"></i><p>Memuat jawaban siswa…</p>
                </div>

                <div x-show="!loadingAnswers">
                    <template x-for="(ans, idx) in jodohAnswers" :key="'jd-'+ans.answer_id">
                        <x-admin::card class="mb-3" padding="p-0">
                            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold py-2">
                                <span class="font-bold text-slate-700" style="font-size:.82rem;"
                                      x-text="'Soal Menjodohkan No. ' + (ans.question_number ?? (idx+1))"></span>
                                <x-admin::badge variant="secondary" class="font-mono"
                                      x-text="ans.menjodohkan.total_benar + '/' + ans.menjodohkan.total + ' baris benar'"></x-admin::badge>
                            </div>
                            <div class="p-4">
                                <div class="prose prose-sm p-2 rounded mb-2 text-slate-800" style="background:#f8fafc;border:1px solid #e2e8f0;font-size:.82rem;line-height:1.6;" x-html="ans.question_content"></div>
                                <table class="w-full" style="font-size:.78rem;border-collapse:collapse;">
                                    <thead>
                                        <tr style="color:#64748b;text-align:left;">
                                            <th style="padding:4px 6px;width:34%;">Pernyataan</th>
                                            <th style="padding:4px 6px;width:33%;">Jawaban Siswa</th>
                                            <th style="padding:4px 6px;width:33%;">Kunci</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="baris in ans.menjodohkan.rows" :key="'jd-'+ans.answer_id+'-'+baris.no">
                                            <tr style="border-top:1px solid #e2e8f0;">
                                                <td style="padding:4px 6px;" x-text="baris.no + '. ' + baris.text"></td>
                                                <td style="padding:4px 6px;">
                                                    <span class="font-bold" :style="baris.benar ? 'color:#15803d;' : 'color:#b91c1c;'"
                                                          x-text="gabung(baris.dipilih) || '(kosong)'"></span>
                                                </td>
                                                <td style="padding:4px 6px;color:#334155;" x-text="gabung(baris.kunci) || '—'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </x-admin::card>
                    </template>

                    <template x-for="(ans, idx) in pgkkAnswers" :key="'pk-'+ans.answer_id">
                        <x-admin::card class="mb-3" padding="p-0">
                            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold py-2">
                                <span class="font-bold text-slate-700" style="font-size:.82rem;"
                                      x-text="'Soal Benar/Salah No. ' + (ans.question_number ?? (idx+1))"></span>
                                <x-admin::badge variant="secondary" class="font-mono"
                                      x-text="ans.pgkk.total_benar + '/' + ans.pgkk.total + ' pernyataan benar'"></x-admin::badge>
                            </div>
                            <div class="p-4">
                                <div class="prose prose-sm p-2 rounded mb-2 text-slate-800" style="background:#f8fafc;border:1px solid #e2e8f0;font-size:.82rem;line-height:1.6;" x-html="ans.question_content"></div>
                                <table class="w-full" style="font-size:.78rem;border-collapse:collapse;">
                                    <thead>
                                        <tr style="color:#64748b;text-align:left;">
                                            <th style="padding:4px 6px;width:52%;">Pernyataan</th>
                                            <th style="padding:4px 6px;width:24%;">Jawaban Siswa</th>
                                            <th style="padding:4px 6px;width:24%;">Kunci</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="nyata in ans.pgkk.pernyataan" :key="'pk-'+ans.answer_id+'-'+nyata.kode">
                                            <tr style="border-top:1px solid #e2e8f0;">
                                                <td style="padding:4px 6px;" x-text="nyata.kode + '. ' + nyata.teks"></td>
                                                <td style="padding:4px 6px;">
                                                    <span class="font-bold" :style="nyata.benar ? 'color:#15803d;' : 'color:#b91c1c;'"
                                                          x-text="labelBs(nyata.dinilai)"></span>
                                                </td>
                                                <td style="padding:4px 6px;color:#334155;" x-text="nyata.kunci ? labelBs(nyata.kunci) : '—'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </x-admin::card>
                    </template>

                    <template x-for="(ans, idx) in essayAnswers" :key="ans.answer_id">
                        <x-admin::card class="mb-3" padding="p-0">
                            <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold py-2">
                                <span class="font-bold text-slate-700" style="font-size:.82rem;"
                                      x-text="'Soal Esai No. ' + (ans.question_number ?? (idx+1))"></span>
                                <x-admin::badge variant="secondary" class="font-mono">Skor 0–100</x-admin::badge>
                            </div>
                            <div class="p-4">
                                <div class="prose prose-sm p-2 rounded mb-2 text-slate-800" style="background:#f8fafc;border:1px solid #e2e8f0;font-size:.82rem;line-height:1.6;" x-html="ans.question_content"></div>
                                <div class="mb-3">
                                    <p class="form-label mb-1" style="font-size:.72rem;">Jawaban Siswa:</p>
                                    <div class="p-2 rounded text-slate-900" style="background:#fff;border:1px solid #e2e8f0;font-size:.82rem;white-space:pre-wrap;" x-text="teksJawaban(ans.student_answer) || '(Tidak dijawab)'"></div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <label class="form-label mb-0 font-bold" :for="'essay-score-' + idx">Skor:</label>
                                    <input type="number" step="0.5" min="0" max="100"
                                           :id="'essay-score-' + idx"
                                           x-model="ans.skor_manual"
                                           class="form-control form-control-sm font-mono font-bold text-center"
                                           style="width:80px;color:var(--cbt-blue);">
                                    <button @click="saveEssayScore(ans.answer_id, ans.skor_manual)"
                                            class="btn btn-sm btn-primary inline-flex items-center gap-1">
                                        <i class="bi bi-save"></i> Simpan
                                    </button>
                                </div>
                            </div>
                        </x-admin::card>
                    </template>
                    <div x-show="essayAnswers.length===0" class="empty-state py-3">
                        <i class="bi bi-journal-x"></i><p>Tidak ada soal esai yang memerlukan penilaian manual.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="modalOpen=false" class="btn btn-sm btn-outline-secondary">Tutup</button>
            </div>
        </x-admin::card>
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
