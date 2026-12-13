@extends('layouts.cbt_admin')

@php
    $isEdit = $schedule !== null;
    $judulHalaman = $isEdit ? 'Ubah Jadwal Ujian' : 'Tambah Jadwal Ujian';

    $initialSubjectId = $schedule?->questionBank?->subject_id
        ? (string) $schedule->questionBank->subject_id
        : (string) ($subjects->firstWhere('name', $schedule?->title)?->id ?? '');

    $subjectsList = $subjects->map(fn ($s) => [
        'id'   => (string) $s->id,
        'name' => (string) $s->name,
    ])->values();

    $banksList = $banks->map(fn ($b) => [
        'id'              => (string) $b->id,
        'code'            => (string) $b->code,
        'name'            => (string) $b->name,
        'subject_id'      => $b->subject_id ? (string) $b->subject_id : '',
        'level'           => (string) ($b->level ?? ''),
        'scheduled_count' => (int) ($b->scheduled_count ?? 0),
    ])->values();

    $dataForm = [
        'title'                 => $schedule?->title ?? '',
        'question_bank_id'      => $schedule?->question_bank_id ? (string) $schedule->question_bank_id : '',
        'exam_type_id'          => $schedule?->exam_type_id ? (string) $schedule->exam_type_id : '',
        'academic_year_id'      => (string) ($tp_active?->id ?? $schedule?->academic_year_id ?? ''),
        'academic_semester_id'  => (string) ($smt_active?->id ?? $schedule?->academic_semester_id ?? ''),
        'start_time'            => $schedule?->start_time?->format('Y-m-d') ?? '',
        'end_time'              => $schedule?->end_time?->format('Y-m-d') ?? '',
        'duration_minutes'      => (int) ($schedule?->duration_minutes ?? 60),
        'min_answer_minutes'    => $schedule?->min_answer_minutes !== null ? (int) $schedule->min_answer_minutes : 0,
        'jam_ke'                => (int) ($schedule?->jam_ke ?? 1),
        'kkm'                   => $schedule?->kkm !== null ? (float) $schedule->kkm : null,
        'token'                 => $schedule?->token ?? '',
        'status'                => $schedule?->status ?? 'draft',
        'remedial_max_attempts' => (int) ($schedule?->remedial_max_attempts ?? 0),
        'require_token'         => $schedule ? (bool) $schedule->require_token : true,
        'randomize_questions'   => $schedule ? (bool) $schedule->randomize_questions : true,
        'randomize_options'     => $schedule ? (bool) $schedule->randomize_options : true,
        'show_results'          => $schedule ? (bool) $schedule->show_results : false,
        'monitor_pelanggaran'   => $schedule ? (bool) $schedule->monitor_pelanggaran : true,
        'auto_block_violations' => $schedule ? (bool) $schedule->auto_block_violations : false,
    ];
@endphp

@section('title'){{ $judulHalaman }}@endsection
@section('page-title'){{ $judulHalaman }}@endsection
@section('page-icon', $isEdit ? 'ri-edit-box-line' : 'ri-calendar-todo-line')
@section('page-subtitle')
    <i class="ri ri-calendar-event-line me-1"></i>{{ $tp_active->year ?? '-' }} &mdash; Semester {{ $smt_active->semester ?? '-' }} &bull;
    {{ $isEdit ? 'Perbarui detail pelaksanaan, waktu, token, dan pengaturan ujian' : 'Buat jadwal penyelenggaraan ujian baru' }}
@endsection

@section('content')
<div class="fade-in-up" x-data="jadwalFormPage()">

    <x-admin::card :title="$judulHalaman" :icon="$isEdit ? 'ri ri-edit-box-line' : 'ri ri-calendar-todo-line'" padding="p-0">
        <x-slot:actions>
            <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.admin.jadwal') }}">
                Kembali ke Daftar
            </x-admin::button>
        </x-slot:actions>

        <form @submit.prevent="simpan()" class="divide-y divide-line">
            <div class="grid grid-cols-12 gap-4 p-5">
                {{-- Pesan galat ringkas --}}
                <div class="col-span-12" x-show="errorMsg" x-cloak>
                    <div class="flex items-start gap-2 rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                        <i class="ri ri-error-warning-fill mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span x-text="errorMsg"></span>
                    </div>
                </div>

                {{-- Baris 1: Nama Mapel & Pilih Bank Soal --}}
                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_mapel" class="mb-1 block text-xs font-bold text-ink-strong">
                        Nama Mapel <span class="text-red-600">*</span>
                    </label>
                    <select id="jadwal_mapel" name="subject_id" x-model="selectedSubjectId" @change="onSubjectChange()" required
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Pilih Mata Pelajaran —</option>
                        @foreach ($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="title" :value="form.title">
                </div>

                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_bank" class="mb-1 block text-xs font-bold text-ink-strong">
                        Pilih Bank Soal <span class="text-red-600">*</span>
                    </label>

                    {{-- Pemilih bank soal: bukan <select> native karena tiap bank perlu
                         badge "Sudah dijadwalkan" dan nama yang sama dengan kode tidak
                         diulang. Nilai tetap dikirim lewat input hidden. --}}
                    <div class="relative" x-data="{
                            bankOpen: false,
                            bankAktif: 0,
                            bankNavigasi: false,
                            bukaBank() {
                                if (!this.selectedSubjectId || this.filteredBanks.length === 0) return;
                                this.bankOpen = true;
                                this.bankNavigasi = false;
                                const idx = this.filteredBanks.findIndex(b => String(b.id) === String(this.form.question_bank_id));
                                this.bankAktif = idx >= 0 ? idx : 0;
                            },
                            geserBank(arah) {
                                if (!this.bankOpen) { this.bukaBank(); return; }
                                const total = this.filteredBanks.length;
                                this.bankAktif = (this.bankAktif + arah + total) % total;
                                this.bankNavigasi = true;
                            },
                            pilihBankAktif() {
                                if (!this.bankOpen) { this.bukaBank(); return; }
                                const b = this.filteredBanks[this.bankAktif];
                                if (b) { this.form.question_bank_id = String(b.id); this.bankOpen = false; }
                            }
                        }">
                        <input type="hidden" name="question_bank_id" :value="form.question_bank_id">

                        <button type="button" id="jadwal_bank"
                                class="flex w-full items-center gap-2 rounded-lg border border-line bg-surface px-3 py-2 text-left text-xs text-ink-strong shadow-xs transition hover:border-line-strong focus:border-primary focus:outline-none focus-visible:ring-1 focus-visible:ring-primary disabled:cursor-not-allowed disabled:bg-surface-muted disabled:opacity-75"
                                :disabled="!selectedSubjectId || filteredBanks.length === 0"
                                :aria-expanded="bankOpen"
                                aria-haspopup="listbox"
                                @click="bankOpen ? bankOpen = false : bukaBank()"
                                @click.outside="bankOpen = false"
                                @keydown.escape="bankOpen = false"
                                @keydown.arrow-down.prevent="geserBank(1)"
                                @keydown.arrow-up.prevent="geserBank(-1)"
                                @keydown.enter.prevent="pilihBankAktif()"
                                @keydown.space.prevent="bukaBank()">
                            <template x-if="!bankDipilih">
                                <span class="min-w-0 flex-1 truncate text-ink-muted"
                                      x-text="!selectedSubjectId ? '— Pilih Nama Mapel terlebih dahulu —' : (filteredBanks.length === 0 ? '— Belum ada bank soal untuk mapel ini —' : '— Pilih bank soal —')"></span>
                            </template>
                            <template x-if="bankDipilih">
                                <span class="flex min-w-0 flex-1 items-center gap-2">
                                    <span class="shrink-0 font-mono font-semibold" x-text="bankDipilih.code"></span>
                                    <span class="min-w-0 truncate text-ink-muted" x-show="namaBankBerbeda(bankDipilih)" x-text="bankDipilih.name"></span>
                                    <span class="ml-auto flex shrink-0 items-center gap-1.5">
                                        <span class="text-[0.68rem] font-medium text-ink-muted" x-show="bankDipilih.level" x-text="'Kelas ' + bankDipilih.level"></span>
                                        <x-admin::badge variant="warning" size="xs" x-show="bankDipilih.scheduled_count > 0">
                                            <i class="ri ri-calendar-check-line" aria-hidden="true"></i>
                                            <span x-text="bankDipilih.scheduled_count > 1 ? `Dijadwalkan ${bankDipilih.scheduled_count}×` : 'Sudah dijadwalkan'"></span>
                                        </x-admin::badge>
                                    </span>
                                </span>
                            </template>
                            <i class="ri ri-arrow-down-s-line shrink-0 text-ink-muted transition" :class="bankOpen && 'rotate-180'" aria-hidden="true"></i>
                        </button>

                        <div class="absolute z-30 mt-1 max-h-64 w-full overflow-y-auto rounded-xl border border-line-strong bg-surface p-1.5 shadow-pop"
                             x-show="bankOpen" x-cloak x-transition.opacity role="listbox" aria-label="Pilih Bank Soal">
                            <template x-for="(b, i) in filteredBanks" :key="b.id">
                                <button type="button" role="option"
                                        class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-xs transition"
                                        :class="String(form.question_bank_id) === String(b.id)
                                            ? 'bg-primary-500/10 text-primary-700'
                                            : (bankNavigasi && bankAktif === i ? 'bg-surface-muted text-ink-strong' : 'text-ink-strong hover:bg-surface-muted')"
                                        :aria-selected="String(form.question_bank_id) === String(b.id)"
                                        @mouseenter="bankAktif = i; bankNavigasi = false"
                                        @click="form.question_bank_id = String(b.id); bankOpen = false">
                                    <i class="ri ri-check-line w-3.5 shrink-0" aria-hidden="true"
                                       x-show="String(form.question_bank_id) === String(b.id)"></i>
                                    <span class="shrink-0 font-mono font-semibold" x-text="b.code"></span>
                                    <span class="min-w-0 truncate text-ink-muted" x-show="namaBankBerbeda(b)" x-text="b.name"></span>
                                    <span class="ml-auto flex shrink-0 items-center gap-1.5">
                                        <span class="text-[0.68rem] font-medium text-ink-muted" x-show="b.level" x-text="'Kelas ' + b.level"></span>
                                        <x-admin::badge variant="warning" size="xs" x-show="b.scheduled_count > 0">
                                            <i class="ri ri-calendar-check-line" aria-hidden="true"></i>
                                            <span x-text="b.scheduled_count > 1 ? `Dijadwalkan ${b.scheduled_count}×` : 'Sudah dijadwalkan'"></span>
                                        </x-admin::badge>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <p class="mt-1 text-[0.7rem] text-amber-600" x-show="selectedSubjectId && filteredBanks.length === 0" x-cloak>
                        <i class="ri ri-information-line mr-0.5"></i> Belum ada bank soal untuk mata pelajaran terpilih.
                    </p>
                    <p class="mt-1 text-[0.7rem] text-amber-600" x-show="bankDipilih && bankDipilih.scheduled_count > 0" x-cloak>
                        <i class="ri ri-calendar-check-line mr-0.5"></i> Bank soal ini sudah dipakai di
                        <span class="font-semibold" x-text="bankDipilih?.scheduled_count"></span> jadwal lain.
                    </p>
                </div>

                {{-- Baris 2: Jenis Ujian & Status (Tahun Pelajaran & Semester otomatis pakai periode aktif) --}}
                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_jenis" class="mb-1 block text-xs font-bold text-ink-strong">Jenis Ujian</label>
                    <select id="jadwal_jenis" name="exam_type_id" x-model="form.exam_type_id"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Umum —</option>
                        @foreach ($examTypes as $jt)
                            <option value="{{ $jt->id }}">{{ $jt->name }}</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="academic_year_id" x-model="form.academic_year_id">
                    <input type="hidden" name="academic_semester_id" x-model="form.academic_semester_id">
                </div>

                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_status" class="mb-1 block text-xs font-bold text-ink-strong">Status</label>
                    <select id="jadwal_status" name="status" x-model="form.status"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="draft">Draft</option>
                        <option value="active">Aktif</option>
                        <option value="closed">Ditutup</option>
                    </select>
                </div>

                {{-- Baris 3: Tanggal Mulai & Selesai (jam mengikuti Pengaturan Sesi) --}}
                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_start" class="mb-1 block text-xs font-bold text-ink-strong">
                        Tanggal Mulai <span class="text-red-600">*</span>
                    </label>
                    <input type="date" id="jadwal_start" name="start_time" x-model="form.start_time" required
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_end" class="mb-1 block text-xs font-bold text-ink-strong">
                        Tanggal Selesai <span class="text-red-600">*</span>
                    </label>
                    <input type="date" id="jadwal_end" name="end_time" x-model="form.end_time" required
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    <p class="mt-1 text-[0.7rem] text-ink-muted">
                        <i class="ri ri-time-line mr-0.5"></i>Jam pelaksanaan mengikuti Pengaturan Sesi:
                        <span class="font-semibold text-ink-strong">{{ substr($rentangSesi['mulai'], 0, 5) }} – {{ substr($rentangSesi['selesai'], 0, 5) }}</span>
                    </p>
                </div>

                {{-- Baris 4: Durasi, Durasi Minimal & Jam Ke- --}}
                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_duration" class="mb-1 block text-xs font-bold text-ink-strong">
                        Durasi (Menit) <span class="text-red-600">*</span>
                    </label>
                    <input type="number" id="jadwal_duration" name="duration_minutes" x-model="form.duration_minutes" required min="5" max="360"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_min_duration" class="mb-1 block text-xs font-bold text-ink-strong">Durasi Minimal (Menit)</label>
                    <input type="number" id="jadwal_min_duration" name="min_answer_minutes" x-model="form.min_answer_minutes" min="0" max="360"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                    <p class="mt-1 text-[0.7rem] text-ink-muted">Siswa belum bisa mengakhiri ujian sebelum waktu ini tercapai.</p>
                </div>

                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_jamke" class="mb-1 block text-xs font-bold text-ink-strong">Jam Ke-</label>
                    <input type="number" id="jadwal_jamke" name="jam_ke" x-model="form.jam_ke" min="1" max="24"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                {{-- Baris 5: KKM / SKB & Token Ujian --}}
                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_kkm" class="mb-1 block text-xs font-bold text-ink-strong">KKM / SKB</label>
                    <input type="number" id="jadwal_kkm" name="kkm" x-model="form.kkm" min="0" max="100" step="0.01"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_token" class="mb-1 block text-xs font-bold text-ink-strong">Token Ujian</label>
                    <div class="flex items-stretch">
                        <input type="text" id="jadwal_token" name="token" x-model="form.token" maxlength="10"
                               class="w-full rounded-l-lg border border-r-0 border-line bg-surface py-2 pl-3 pr-2.5 font-mono text-xs font-bold uppercase text-ink-strong shadow-xs transition placeholder:font-normal placeholder:normal-case focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                               placeholder="Otomatis jika kosong">
                        <button type="button"
                                class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-r-lg border border-line bg-surface px-3 py-2 text-xs font-semibold text-ink shadow-xs transition hover:bg-surface-muted focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                @click="form.token = Math.random().toString(36).substring(2, 8).toUpperCase()"
                                title="Buat token acak">
                            <i class="ri ri-shuffle-line" aria-hidden="true"></i>
                            <span class="sr-only">Buat token acak</span>
                        </button>
                    </div>
                </div>

                {{-- Pengaturan Ujian --}}
                <div class="col-span-12">
                    <fieldset class="rounded-xl border border-line bg-surface-muted p-4">
                        <legend class="px-1.5 text-xs font-bold uppercase tracking-wide text-ink-muted">Pengaturan Ujian</legend>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <label for="req_token" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                                <input type="checkbox" id="req_token" x-model="form.require_token" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                Wajibkan token untuk masuk ujian
                            </label>
                            <label for="rand_q" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                                <input type="checkbox" id="rand_q" x-model="form.randomize_questions" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                Acak urutan butir soal (acak per siswa)
                            </label>
                            <label for="rand_o" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                                <input type="checkbox" id="rand_o" x-model="form.randomize_options" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                Acak urutan opsi jawaban (A–E)
                            </label>
                            <label for="show_r" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                                <input type="checkbox" id="show_r" x-model="form.show_results" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                Tampilkan hasil nilai saat siswa selesai ujian
                            </label>
                            <div class="sm:col-span-2">
                                <label for="mon_p" class="flex cursor-pointer items-center gap-2 text-xs font-semibold text-ink">
                                    <input type="checkbox" id="mon_p" x-model="form.monitor_pelanggaran" class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary">
                                    Pantau dan catat pelanggaran siswa secara realtime
                                </label>
                                <p class="pl-6 text-[0.7rem] font-normal text-ink-muted">Catat pelanggaran (tingkat ringan/sedang/berat)</p>
                            </div>
                        </div>
                    </fieldset>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 bg-surface-muted px-5 py-3">
                <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.jadwal') }}">Batal</x-admin::button>
                <x-admin::button type="submit" variant="primary" size="sm" x-bind:disabled="loading">
                    <i class="ri" :class="loading ? 'ri-timer-flash-line' : 'ri-save-line'" aria-hidden="true"></i>
                    <span x-text="loading ? 'Menyimpan…' : (@json($isEdit) ? 'Simpan' : 'Simpan Jadwal')"></span>
                </x-admin::button>
            </div>
        </form>
    </x-admin::card>

</div>
@endsection

@push('scripts')
<script>
function jadwalFormPage() {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const isEdit = @json($isEdit);
    const submitUrl = @json($isEdit ? route('cbt.schedules.update', ['id' => $schedule->id]) : route('cbt.schedules.store'));
    const redirectUrl = @json(route('cbt.admin.jadwal'));
    const allSubjects = @json($subjectsList);
    const allBanks = @json($banksList);

    return {
        loading: false,
        errorMsg: '',
        selectedSubjectId: @json($initialSubjectId),
        form: @json($dataForm),

        get filteredBanks() {
            if (!this.selectedSubjectId) return [];
            return allBanks.filter(b => String(b.subject_id) === String(this.selectedSubjectId));
        },

        get bankDipilih() {
            return this.filteredBanks.find(b => String(b.id) === String(this.form.question_bank_id)) || null;
        },

        /**
         * Banyak bank menamai dirinya sama persis dengan kodenya, jadi nama hanya
         * ditampilkan saat benar-benar berbeda agar label tidak dobel.
         */
        namaBankBerbeda(bank) {
            const code = String(bank?.code ?? '').trim().toLowerCase();
            const name = String(bank?.name ?? '').trim().toLowerCase();
            return name !== '' && name !== code;
        },

        onSubjectChange() {
            const sub = allSubjects.find(s => String(s.id) === String(this.selectedSubjectId));
            this.form.title = sub ? sub.name : '';
            const stillValid = this.filteredBanks.some(b => String(b.id) === String(this.form.question_bank_id));
            if (!stillValid) {
                this.form.question_bank_id = '';
            }
        },

        payload() {
            const p = Object.assign({}, this.form);
            p.subject_id = this.selectedSubjectId ? Number(this.selectedSubjectId) : null;
            if (!p.title && this.selectedSubjectId) {
                const sub = allSubjects.find(s => String(s.id) === String(this.selectedSubjectId));
                if (sub) p.title = sub.name;
            }
            ['exam_type_id', 'academic_year_id', 'academic_semester_id'].forEach(k => {
                if (p[k] === '' || p[k] === undefined) p[k] = null;
            });
            if (p.kkm === '' || p.kkm === undefined) p.kkm = null;
            return p;
        },

        async simpan() {
            this.errorMsg = '';

            // Pemilih bank soal memakai input hidden, jadi kewajiban isi diperiksa di sini.
            if (!this.form.question_bank_id) {
                this.errorMsg = 'Silakan pilih bank soal terlebih dahulu.';
                cbtToast('error', this.errorMsg);
                return;
            }

            this.loading = true;
            try {
                const res = await fetch(submitUrl, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(this.payload()),
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    cbtToast('success', data.message || 'Jadwal ujian tersimpan.');
                    window.setTimeout(() => { window.location.href = redirectUrl; }, 500);
                } else {
                    const galat = data.errors
                        ? Object.values(data.errors)[0][0]
                        : (data.message || 'Gagal menyimpan jadwal.');
                    this.errorMsg = galat;
                    cbtToast('error', galat);
                }
            } catch (e) {
                this.errorMsg = 'Terjadi kesalahan jaringan.';
                cbtToast('error', this.errorMsg);
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endpush
