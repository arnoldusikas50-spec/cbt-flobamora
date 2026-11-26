@extends('layouts.cbt_admin')

@php
    $isEdit = $schedule !== null;
    $judulHalaman = $isEdit ? 'Ubah Jadwal Ujian' : 'Tambah Jadwal Ujian';

    $dataForm = [
        'title'                 => $schedule?->title ?? '',
        'question_bank_id'      => $schedule?->question_bank_id ? (string) $schedule->question_bank_id : '',
        'exam_type_id'          => $schedule?->exam_type_id ? (string) $schedule->exam_type_id : '',
        'academic_year_id'      => (string) ($schedule?->academic_year_id ?? $tp_active?->id ?? ''),
        'academic_semester_id'  => (string) ($schedule?->academic_semester_id ?? $smt_active?->id ?? ''),
        'start_time'            => $schedule?->start_time?->format('Y-m-d\TH:i') ?? '',
        'end_time'              => $schedule?->end_time?->format('Y-m-d\TH:i') ?? '',
        'duration_minutes'      => (int) ($schedule?->duration_minutes ?? 60),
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
@section('page-icon', $isEdit ? 'bi-pencil-square' : 'bi-calendar-plus')
@section('page-subtitle')
    <i class="bi bi-calendar-event me-1"></i>{{ $tp_active->year ?? '-' }} &mdash; Semester {{ $smt_active->semester ?? '-' }} &bull;
    {{ $isEdit ? 'Perbarui detail pelaksanaan, waktu, token, dan pengaturan ujian' : 'Buat jadwal penyelenggaraan ujian baru' }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('cbt.admin.jadwal') }}">Jadwal Ujian</a></li>
    <li class="breadcrumb-item active">{{ $isEdit ? 'Ubah Jadwal' : 'Tambah Jadwal' }}</li>
@endsection

@section('content')
<div class="fade-in-up" x-data="jadwalFormPage()">

    <x-admin::card :title="$judulHalaman" :icon="$isEdit ? 'bi bi-pencil-square' : 'bi bi-calendar-plus'" padding="p-0">
        <x-slot:actions>
            <x-admin::button variant="secondary" size="sm" icon="bi bi-arrow-left" href="{{ route('cbt.admin.jadwal') }}">
                Kembali ke Daftar
            </x-admin::button>
        </x-slot:actions>

        <form @submit.prevent="simpan()" class="divide-y divide-line">
            <div class="grid grid-cols-12 gap-4 p-5">
                {{-- Pesan galat ringkas --}}
                <div class="col-span-12" x-show="errorMsg" x-cloak>
                    <div class="flex items-start gap-2 rounded-lg border border-red-300 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                        <i class="bi bi-exclamation-triangle-fill mt-0.5 shrink-0" aria-hidden="true"></i>
                        <span x-text="errorMsg"></span>
                    </div>
                </div>

                {{-- Judul & Bank Soal --}}
                <div class="col-span-12">
                    <label for="jadwal_title" class="mb-1 block text-xs font-bold text-ink-strong">
                        Nama Jadwal / Judul Ujian <span class="text-red-600">*</span>
                    </label>
                    <input type="text" id="jadwal_title" name="title" x-model="form.title" required
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                           placeholder="Contoh: Asesmen Sumatif Tengah Semester Ganjil">
                </div>

                <div class="col-span-12">
                    <label for="jadwal_bank" class="mb-1 block text-xs font-bold text-ink-strong">
                        Pilih Bank Soal <span class="text-red-600">*</span>
                    </label>
                    <select id="jadwal_bank" name="question_bank_id" x-model="form.question_bank_id" required
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Pilih Paket Soal —</option>
                        @foreach ($banks as $b)
                            <option value="{{ $b->id }}">{{ $b->code }} — {{ $b->name }} ({{ $b->subject?->name ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Jenis Ujian, Tahun Pelajaran, Semester --}}
                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_jenis" class="mb-1 block text-xs font-bold text-ink-strong">Jenis Ujian</label>
                    <select id="jadwal_jenis" name="exam_type_id" x-model="form.exam_type_id"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Umum —</option>
                        @foreach ($examTypes as $jt)
                            <option value="{{ $jt->id }}">{{ $jt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_tahun" class="mb-1 block text-xs font-bold text-ink-strong">Tahun Pelajaran</label>
                    <select id="jadwal_tahun" name="academic_year_id" x-model="form.academic_year_id"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Pilih —</option>
                        @foreach ($academicYears as $th)
                            <option value="{{ $th->id }}">{{ $th->year ?? $th->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_semester" class="mb-1 block text-xs font-bold text-ink-strong">Semester</label>
                    <select id="jadwal_semester" name="academic_semester_id" x-model="form.academic_semester_id"
                            class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                        <option value="">— Pilih —</option>
                        @foreach ($academicSemesters as $sm)
                            <option value="{{ $sm->id }}">{{ $sm->semester ?? '-' }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Waktu Mulai & Selesai --}}
                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_start" class="mb-1 block text-xs font-bold text-ink-strong">
                        Waktu Mulai <span class="text-red-600">*</span>
                    </label>
                    <input type="datetime-local" id="jadwal_start" name="start_time" x-model="form.start_time" required
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div class="col-span-12 sm:col-span-6">
                    <label for="jadwal_end" class="mb-1 block text-xs font-bold text-ink-strong">
                        Waktu Selesai <span class="text-red-600">*</span>
                    </label>
                    <input type="datetime-local" id="jadwal_end" name="end_time" x-model="form.end_time" required
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                {{-- Durasi, Jam Ke-, KKM --}}
                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_duration" class="mb-1 block text-xs font-bold text-ink-strong">
                        Durasi (Menit) <span class="text-red-600">*</span>
                    </label>
                    <input type="number" id="jadwal_duration" name="duration_minutes" x-model="form.duration_minutes" required min="5" max="360"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_jamke" class="mb-1 block text-xs font-bold text-ink-strong">Jam Ke-</label>
                    <input type="number" id="jadwal_jamke" name="jam_ke" x-model="form.jam_ke" min="1" max="24"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                <div class="col-span-12 sm:col-span-4">
                    <label for="jadwal_kkm" class="mb-1 block text-xs font-bold text-ink-strong">KKM / SKB</label>
                    <input type="number" id="jadwal_kkm" name="kkm" x-model="form.kkm" min="0" max="100" step="0.01"
                           class="w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
                </div>

                {{-- Token & Status --}}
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
                            <i class="bi bi-shuffle" aria-hidden="true"></i>
                            <span class="sr-only">Buat token acak</span>
                        </button>
                    </div>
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
                    <i class="bi" :class="loading ? 'bi-hourglass-split' : 'bi-save'" aria-hidden="true"></i>
                    <span x-text="loading ? 'Menyimpan…' : (@json($isEdit) ? 'Simpan Perubahan' : 'Simpan Jadwal')"></span>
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

    return {
        loading: false,
        errorMsg: '',
        form: @json($dataForm),

        payload() {
            const p = Object.assign({}, this.form);
            ['exam_type_id', 'academic_year_id', 'academic_semester_id'].forEach(k => {
                if (p[k] === '' || p[k] === undefined) p[k] = null;
            });
            if (p.kkm === '' || p.kkm === undefined) p.kkm = null;
            return p;
        },

        async simpan() {
            this.loading = true;
            this.errorMsg = '';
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
