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
        // Aturan "nama hanya bila beda dari kode" hidup di model; JS cukup membaca
        // penandanya supaya tidak ada dua salinan aturan label.
        'nama_beda'       => $b->namaBedaDariKode(),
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

    $surveyBanksList = ($surveyBanks ?? collect())->map(fn ($b) => [
        'id'              => (string) $b->id,
        'code'            => (string) $b->code,
        'name'            => (string) $b->name,
        'label'           => $b->labelTampil(),
        'kategori_bank'   => (string) $b->kategori_bank,
        'kategori_label'  => \App\Support\SurveiDimensi::labelKategori($b->kategori_bank),
        'questions_count' => (int) ($b->questions_count ?? 0),
    ])->values();

    $initialSurveySections = ($schedule?->sections ?? collect())->map(fn ($s) => [
        'question_bank_id'    => (string) $s->question_bank_id,
        'urutan'              => (int) $s->urutan > 1 ? 2 : 0,
        'duration_minutes'    => (int) $s->duration_minutes,
        'randomize_questions' => (bool) $s->randomize_questions,
        'wajib_selesai'       => (bool) $s->wajib_selesai,
    ])->values();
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
            {{-- Pesan galat ringkas --}}
            <div class="px-5 pt-4" x-show="errorMsg" x-cloak>
                <div class="flex items-start gap-2.5 rounded-lg border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-700 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                    <i class="ri ri-error-warning-fill mt-0.5 shrink-0 text-sm" aria-hidden="true"></i>
                    <span x-text="errorMsg"></span>
                </div>
            </div>

            {{-- Seksi 1: Informasi Utama & Bank Soal --}}
            <section class="p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary/10 text-xs font-bold text-primary">1</span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Informasi Utama &amp; Bank Soal</h3>
                        <p class="text-[0.7rem] text-ink-muted">Pilih mata pelajaran, bank soal, jenis ujian, dan status publikasi jadwal.</p>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_mapel" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Nama Mapel <span class="text-rose-600">*</span>
                        </label>
                        <select id="jadwal_mapel" name="subject_id" x-model="selectedSubjectId" @change="onSubjectChange()" required
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="">— Pilih Mata Pelajaran —</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="title" :value="form.title">
                    </div>

                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_bank" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Pilih Bank Soal <span class="text-rose-600">*</span>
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
                                    class="flex h-9 w-full items-center gap-2 rounded-lg border border-line-strong bg-surface px-3 text-left text-xs text-ink-strong shadow-xs transition hover:border-primary/50 focus:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20 disabled:cursor-not-allowed disabled:bg-surface-muted disabled:opacity-75"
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
                                        <span class="min-w-0 truncate text-ink-muted" x-show="bankDipilih.nama_beda" x-text="bankDipilih.name"></span>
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
                                                ? 'bg-primary/10 text-primary dark:text-primary-300'
                                                : (bankNavigasi && bankAktif === i ? 'bg-surface-muted text-ink-strong' : 'text-ink-strong hover:bg-surface-muted')"
                                            :aria-selected="String(form.question_bank_id) === String(b.id)"
                                            @mouseenter="bankAktif = i; bankNavigasi = false"
                                            @click="form.question_bank_id = String(b.id); bankOpen = false">
                                        <i class="ri ri-check-line w-3.5 shrink-0" aria-hidden="true"
                                           x-show="String(form.question_bank_id) === String(b.id)"></i>
                                        <span class="shrink-0 font-mono font-semibold" x-text="b.code"></span>
                                        <span class="min-w-0 truncate text-ink-muted" x-show="b.nama_beda" x-text="b.name"></span>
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

                        <p class="mt-1.5 text-[0.7rem] text-amber-600 dark:text-amber-400" x-show="selectedSubjectId && filteredBanks.length === 0" x-cloak>
                            <i class="ri ri-information-line mr-0.5"></i> Belum ada bank soal untuk mata pelajaran terpilih.
                        </p>
                        <p class="mt-1.5 text-[0.7rem] text-amber-600 dark:text-amber-400" x-show="bankDipilih && bankDipilih.scheduled_count > 0" x-cloak>
                            <i class="ri ri-calendar-check-line mr-0.5"></i> Bank soal ini sudah dipakai di
                            <span class="font-semibold" x-text="bankDipilih?.scheduled_count"></span> jadwal lain.
                        </p>
                    </div>

                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_jenis" class="mb-1.5 block text-xs font-semibold text-ink-strong">Jenis Ujian</label>
                        <select id="jadwal_jenis" name="exam_type_id" x-model="form.exam_type_id"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="">— Umum —</option>
                            @foreach ($examTypes as $jt)
                                <option value="{{ $jt->id }}">{{ $jt->name }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="academic_year_id" x-model="form.academic_year_id">
                        <input type="hidden" name="academic_semester_id" x-model="form.academic_semester_id">
                    </div>

                    <div class="col-span-12 sm:col-span-6">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="jadwal_status" class="block text-xs font-semibold text-ink-strong">Status</label>
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.65rem] font-semibold"
                                  :class="{
                                      'bg-amber-50 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-800': form.status === 'draft',
                                      'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-800': form.status === 'active',
                                      'bg-surface-muted text-ink-muted ring-1 ring-line': form.status === 'closed',
                                  }">
                                <span class="h-1.5 w-1.5 rounded-full"
                                      :class="{
                                          'bg-amber-500': form.status === 'draft',
                                          'bg-emerald-500': form.status === 'active',
                                          'bg-ink-muted': form.status === 'closed',
                                      }"></span>
                                <span x-text="form.status === 'active' ? 'Aktif' : (form.status === 'closed' ? 'Ditutup' : 'Draft')"></span>
                            </span>
                        </div>
                        <select id="jadwal_status" name="status" x-model="form.status"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            <option value="draft">Draft</option>
                            <option value="active">Aktif</option>
                            <option value="closed">Ditutup</option>
                        </select>
                    </div>
                </div>
            </section>

            {{-- Seksi 2: Jadwal & Durasi --}}
            <section class="p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary/10 text-xs font-bold text-primary">2</span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Jadwal &amp; Durasi</h3>
                        <p class="text-[0.7rem] text-ink-muted">
                            Rentang tanggal pelaksanaan mengikuti Pengaturan Sesi:
                            <span class="font-semibold text-ink-strong">{{ substr($rentangSesi['mulai'], 0, 5) }} – {{ substr($rentangSesi['selesai'], 0, 5) }}</span>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_start" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Tanggal Mulai <span class="text-rose-600">*</span>
                        </label>
                        <input type="date" id="jadwal_start" name="start_time" x-model="form.start_time" required
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_end" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Tanggal Selesai <span class="text-rose-600">*</span>
                        </label>
                        <input type="date" id="jadwal_end" name="end_time" x-model="form.end_time" required
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_duration" class="mb-1.5 block text-xs font-semibold text-ink-strong">
                            Durasi (Menit) <span class="text-rose-600">*</span>
                        </label>
                        <input type="number" id="jadwal_duration" name="duration_minutes" x-model="form.duration_minutes" required min="5" max="360"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_min_duration" class="mb-1.5 block text-xs font-semibold text-ink-strong">Durasi Minimal (Menit)</label>
                        <input type="number" id="jadwal_min_duration" name="min_answer_minutes" x-model="form.min_answer_minutes" min="0" max="360"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <p class="mt-1 text-[0.68rem] text-ink-muted">Batas minimal sebelum siswa boleh selesai.</p>
                    </div>

                    <div class="col-span-12 sm:col-span-4">
                        <label for="jadwal_jamke" class="mb-1.5 block text-xs font-semibold text-ink-strong">Jam Ke-</label>
                        <input type="number" id="jadwal_jamke" name="jam_ke" x-model="form.jam_ke" min="1" max="24"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                </div>
            </section>

            {{-- Seksi 3: KKM & Token Ujian --}}
            <section class="p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary/10 text-xs font-bold text-primary">3</span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">KKM &amp; Token Ujian</h3>
                        <p class="text-[0.7rem] text-ink-muted">Tentukan standar ketuntasan dan kode token akses ujian.</p>
                    </div>
                </div>

                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_kkm" class="mb-1.5 block text-xs font-semibold text-ink-strong">KKM / SKB</label>
                        <input type="number" id="jadwal_kkm" name="kkm" x-model="form.kkm" min="0" max="100" step="0.01"
                               placeholder="Contoh: 75"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="col-span-12 sm:col-span-6">
                        <label for="jadwal_token" class="mb-1.5 block text-xs font-semibold text-ink-strong">Token Ujian</label>
                        <div class="flex items-stretch">
                            <input type="text" id="jadwal_token" name="token" x-model="form.token" maxlength="10"
                                   class="h-9 w-full rounded-l-lg border border-r-0 border-line-strong bg-surface pl-3 pr-2.5 font-mono text-xs font-bold uppercase tracking-widest text-ink-strong shadow-xs transition placeholder:font-sans placeholder:font-normal placeholder:normal-case placeholder:tracking-normal focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                   placeholder="Otomatis jika kosong">
                            <button type="button"
                                    class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-r-lg border border-line-strong bg-surface-muted px-3 text-xs font-semibold text-ink-strong shadow-xs transition hover:bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
                                    @click="form.token = Math.random().toString(36).substring(2, 8).toUpperCase()"
                                    title="Buat token acak">
                                <i class="ri ri-shuffle-line" aria-hidden="true"></i>
                                <span>Acak</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Seksi 4: Pengaturan Ujian --}}
            <section class="p-5">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex h-6 w-6 items-center justify-center rounded-md bg-primary/10 text-xs font-bold text-primary">4</span>
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Pengaturan Ujian</h3>
                        <p class="text-[0.7rem] text-ink-muted">Konfigurasi keamanan, pengacakan soal, dan tampilan hasil siswa.</p>
                    </div>
                </div>

                <fieldset>
                    <legend class="sr-only">Pengaturan Ujian</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label for="req_token"
                               class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                               :class="form.require_token ? 'border-primary/40 bg-primary/5' : 'border-line bg-surface hover:border-line-strong'">
                            <input type="checkbox" id="req_token" x-model="form.require_token" class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary">
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-strong">Wajibkan token masuk ujian</span>
                                <span class="mt-0.5 block text-[0.68rem] text-ink-muted">Siswa harus memasukkan token aktif untuk mulai mengerjakan.</span>
                            </span>
                        </label>

                        <label for="rand_q"
                               class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                               :class="form.randomize_questions ? 'border-primary/40 bg-primary/5' : 'border-line bg-surface hover:border-line-strong'">
                            <input type="checkbox" id="rand_q" x-model="form.randomize_questions" class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary">
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-strong">Acak urutan butir soal</span>
                                <span class="mt-0.5 block text-[0.68rem] text-ink-muted">Setiap siswa mendapatkan urutan nomor soal yang berbeda.</span>
                            </span>
                        </label>

                        <label for="rand_o"
                               class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                               :class="form.randomize_options ? 'border-primary/40 bg-primary/5' : 'border-line bg-surface hover:border-line-strong'">
                            <input type="checkbox" id="rand_o" x-model="form.randomize_options" class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary">
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-strong">Acak urutan opsi jawaban (A–E)</span>
                                <span class="mt-0.5 block text-[0.68rem] text-ink-muted">Pilihan ganda diacak untuk mengurangi potensi menyontek.</span>
                            </span>
                        </label>

                        <label for="show_r"
                               class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition"
                               :class="form.show_results ? 'border-primary/40 bg-primary/5' : 'border-line bg-surface hover:border-line-strong'">
                            <input type="checkbox" id="show_r" x-model="form.show_results" class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary">
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-strong">Tampilkan hasil setelah selesai</span>
                                <span class="mt-0.5 block text-[0.68rem] text-ink-muted">Nilai langsung ditampilkan begitu siswa menyelesaikan ujian.</span>
                            </span>
                        </label>

                        <label for="mon_p"
                               class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition sm:col-span-2"
                               :class="form.monitor_pelanggaran ? 'border-primary/40 bg-primary/5' : 'border-line bg-surface hover:border-line-strong'">
                            <input type="checkbox" id="mon_p" x-model="form.monitor_pelanggaran" class="mt-0.5 h-4 w-4 shrink-0 cursor-pointer rounded border-line-strong accent-primary">
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold text-ink-strong">Pantau &amp; catat pelanggaran secara realtime</span>
                                <span class="mt-0.5 block text-[0.68rem] text-ink-muted">Mencatat aktivitas mencurigakan siswa (tingkat ringan, sedang, atau berat) ke log pengawas.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>
            </section>

            {{-- Seksi 4: Integrasi Survei Karakter / Sulingjar (Opsional) --}}
            <section class="p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="flex h-6 w-6 items-center justify-center rounded-md bg-emerald-500/10 text-xs font-bold text-emerald-600">4</span>
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wide text-ink-strong">Integrasi Survei Karakter / Sulingjar (Opsional)</h3>
                            <p class="text-[0.7rem] text-ink-muted">Gabungkan instrumen survei ke jadwal ini dengan <strong>durasi/timer terpisah</strong>. Skor survei tidak memengaruhi nilai ujian utama.</p>
                        </div>
                    </div>
                    <button type="button" @click="tambahSurvei()"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                        <i class="ri ri-add-line"></i> Tambah Survei
                    </button>
                </div>

                <template x-if="surveySections.length === 0">
                    <div class="rounded-xl border border-dashed border-line-strong bg-surface-muted/40 px-4 py-4 text-center text-xs text-ink-muted">
                        Belum ada survei terintegrasi. Jadwal ini hanya menjalankan ujian utama
                        (<strong class="text-ink-strong" x-text="(Number(form.duration_minutes) || 0) + ' menit'"></strong>).
                    </div>
                </template>

                <div class="space-y-3" x-show="surveySections.length > 0" x-cloak>
                    <template x-for="(sec, idx) in surveySections" :key="idx">
                        <div class="grid grid-cols-12 items-end gap-3 rounded-xl border border-line bg-surface p-3.5 shadow-xs">
                            <div class="col-span-12 md:col-span-5">
                                <label class="mb-1 block text-[11px] font-semibold text-ink-strong">Bank Soal Survei</label>
                                <select x-model="sec.question_bank_id"
                                        class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                                    <option value="">— Pilih Bank Survei —</option>
                                    <template x-for="sb in surveyBanks" :key="sb.id">
                                        <option :value="sb.id" x-text="sb.label + ' (' + sb.kategori_label + ' • ' + sb.questions_count + ' butir)'"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="col-span-6 md:col-span-3">
                                <label class="mb-1 block text-[11px] font-semibold text-ink-strong">Urutan Pengerjaan</label>
                                <select x-model.number="sec.urutan"
                                        class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                                    <option value="0">Sebelum Ujian Utama</option>
                                    <option value="2">Setelah Ujian Utama</option>
                                </select>
                            </div>
                            <div class="col-span-4 md:col-span-2">
                                <label class="mb-1 block text-[11px] font-semibold text-ink-strong">Durasi (menit)</label>
                                <input type="number" min="1" max="180" x-model.number="sec.duration_minutes"
                                       class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs font-bold font-mono text-ink-strong">
                            </div>
                            <div class="col-span-2 md:col-span-2 flex items-center justify-end gap-2">
                                <label class="inline-flex cursor-pointer items-center gap-1.5 text-[11px] font-medium text-ink-muted" title="Acak urutan pernyataan (opsi skala tetap berurutan)">
                                    <input type="checkbox" x-model="sec.randomize_questions" class="h-3.5 w-3.5 rounded border-line-strong accent-emerald-600">
                                    <span>Acak</span>
                                </label>
                                <button type="button" @click="hapusSurvei(idx)"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"
                                        title="Hapus survei dari jadwal">
                                    <i class="ri ri-delete-bin-line text-sm"></i>
                                </button>
                            </div>
                        </div>
                    </template>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-emerald-50 px-3.5 py-2.5 text-xs text-emerald-800 ring-1 ring-emerald-200">
                        <span>
                            <i class="ri ri-time-line me-1"></i>
                            Total Estimasi Waktu:
                            <strong x-text="totalEstimasiMenit + ' menit'"></strong>
                            <span class="text-emerald-700/80" x-text="'(Ujian Utama ' + (Number(form.duration_minutes) || 0) + 'm + Survei ' + totalSurveiMenit + 'm)'"></span>
                        </span>
                        <span class="text-[11px] text-emerald-700">Masing-masing bagian memiliki timer terpisah.</span>
                    </div>
                </div>
            </section>

            {{-- Footer Aksi --}}
            <div class="flex flex-col-reverse items-stretch justify-between gap-2 bg-surface-muted/60 px-5 py-3.5 sm:flex-row sm:items-center">
                <p class="text-[0.7rem] text-ink-muted">
                    Kolom bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi.
                </p>
                <div class="flex items-center justify-end gap-2">
                    <x-admin::button variant="secondary" size="sm" href="{{ route('cbt.admin.jadwal') }}">Batal</x-admin::button>
                    <x-admin::button type="submit" variant="primary" size="sm" x-bind:disabled="loading">
                        <i class="ri" :class="loading ? 'ri-timer-flash-line' : 'ri-save-line'" aria-hidden="true"></i>
                        <span x-text="loading ? 'Menyimpan…' : (@json($isEdit) ? 'Simpan Perubahan' : 'Simpan Jadwal')"></span>
                    </x-admin::button>
                </div>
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
    const allSurveyBanks = @json($surveyBanksList);

    return {
        loading: false,
        errorMsg: '',
        selectedSubjectId: @json($initialSubjectId),
        form: @json($dataForm),
        surveyBanks: allSurveyBanks,
        surveySections: @json($initialSurveySections),

        get totalSurveiMenit() {
            return this.surveySections
                .filter(s => s.question_bank_id)
                .reduce((sum, s) => sum + (Number(s.duration_minutes) || 0), 0);
        },

        get totalEstimasiMenit() {
            return (Number(this.form.duration_minutes) || 0) + this.totalSurveiMenit;
        },

        tambahSurvei() {
            this.surveySections.push({
                question_bank_id: '',
                urutan: 0,
                duration_minutes: 20,
                randomize_questions: false,
                wajib_selesai: true,
            });
        },

        hapusSurvei(idx) {
            this.surveySections.splice(idx, 1);
        },

        get filteredBanks() {
            if (!this.selectedSubjectId) return [];
            return allBanks.filter(b => String(b.subject_id) === String(this.selectedSubjectId));
        },

        get bankDipilih() {
            return this.filteredBanks.find(b => String(b.id) === String(this.form.question_bank_id)) || null;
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
            p.survey_sections = this.surveySections
                .filter(s => s.question_bank_id)
                .map(s => ({
                    question_bank_id: Number(s.question_bank_id),
                    urutan: Number(s.urutan) || 0,
                    duration_minutes: Math.max(1, Number(s.duration_minutes) || 20),
                    randomize_questions: Boolean(s.randomize_questions),
                    wajib_selesai: Boolean(s.wajib_selesai ?? true),
                }));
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
