@extends('layouts.cbt_admin')

@section('title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Template Rubrik
@endsection
@section('page-title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Template Rubrik
@endsection
@section('page-icon', 'ri-grid-line')
@section('page-subtitle', 'Rancang kriteria penilaian, pembobotan, dan tingkatan skor rubrik')

@section('page-actions')
    <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.praktik.templates.index') }}">
        Kembali ke Daftar
    </x-admin::button>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1.5 block text-xs font-semibold text-ink-muted';

    $initialItems = [];
    if ($isEdit && !empty($template->items)) {
        foreach ($template->items as $idx => $item) {
            $levels = json_decode($item->level_detail ?: '[]', true);
            $initialItems[] = [
                'uid' => 'k-' . ($idx + 1),
                'kode' => (string) ($item->kode_kriteria ?? ''),
                'nama' => (string) ($item->nama_kriteria ?? ''),
                'bobot' => (float) ($item->bobot_persen ?? 0),
                'deskripsi' => (string) ($item->deskripsi ?? ''),
                'invalid' => false,
                'levels' => collect(is_array($levels) ? $levels : [])->values()->map(fn ($lvl, $lIdx) => [
                    'uid' => 'l-' . ($idx + 1) . '-' . ($lIdx + 1),
                    'nilai_min' => $lvl['nilai_min'] ?? 0,
                    'nilai_max' => $lvl['nilai_max'] ?? 100,
                    'nama_level' => (string) ($lvl['nama_level'] ?? ''),
                ])->all(),
            ];
        }
    }

    $configForm = [
        'isEdit' => (bool) $isEdit,
        'actionUrl' => $isEdit ? route('cbt.praktik.templates.update', $template->id) : route('cbt.praktik.templates.store'),
        'indexUrl' => route('cbt.praktik.templates.index'),
        'aiUrl' => route('cbt.praktik.templates.generate_ai'),
        'csrfToken' => csrf_token(),
        'nama_template' => $isEdit ? (string) ($template->nama_template ?? '') : '',
        'deskripsi' => $isEdit ? (string) ($template->deskripsi ?? '') : '',
        'jenis_praktik' => $isEdit ? (string) ($template->jenis_praktik ?? 'semua') : 'semua',
        'mapel_id' => $isEdit ? (string) ($template->mapel_id ?? '') : '',
        'created_by' => $isEdit ? (string) ($template->created_by ?? ($user?->id ?? '')) : (string) ($user?->id ?? ''),
        'is_public' => $isEdit ? (bool) $template->is_public : false,
        'items' => $initialItems,
    ];
@endphp

<div class="fade-in-up" x-data="rubricTemplateForm(@js($configForm))">
    <form @submit.prevent="submitForm()">
        <div class="grid grid-cols-12 gap-5 sm:gap-6">

            {{-- Kolom Kiri: Info Utama --}}
            <div class="col-span-12 lg:col-span-4 space-y-5">
                <x-admin::card title="Info Utama" icon="ri ri-information-line" padding="p-4">
                    <div class="space-y-3.5">
                        <div>
                            <label for="nama_template" class="{{ $lbl }}">Nama Template <span class="text-rose-600">*</span></label>
                            <input id="nama_template" type="text" x-model="form.nama_template" class="{{ $inp }}"
                                   placeholder="Misal: Rubrik Praktik Pemrograman Web" required>
                        </div>
                        <div>
                            <label for="deskripsi" class="{{ $lbl }}">Deskripsi</label>
                            <textarea id="deskripsi" x-model="form.deskripsi" class="{{ $inp }}" rows="2"
                                      placeholder="Jelaskan penggunaan rubrik ini"></textarea>
                        </div>
                        <div>
                            <label for="jenis_praktik" class="{{ $lbl }}">Jenis Praktik</label>
                            <select id="jenis_praktik" x-model="form.jenis_praktik" class="{{ $inp }} cursor-pointer">
                                <option value="semua">Semua Jenis</option>
                                <option value="coding">Coding</option>
                                <option value="simulasi">Simulasi</option>
                                <option value="hands_on">Hands-on</option>
                                <option value="upload_file">Upload File</option>
                            </select>
                        </div>
                        <div>
                            <label for="mapel_id" class="{{ $lbl }}">Mata Pelajaran</label>
                            <select id="mapel_id" x-model="form.mapel_id" x-ref="mapelSelect" class="{{ $inp }} cursor-pointer">
                                <option value="">— Umum / Semua Mapel —</option>
                                @foreach ($mapels as $idM => $namaM)
                                    <option value="{{ $idM }}">{{ $namaM }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($isAdmin)
                            <div>
                                <label for="created_by" class="{{ $lbl }} text-amber-600 dark:text-amber-400">Guru Pembuat (Akses Admin)</label>
                                <select id="created_by" x-model="form.created_by" class="{{ $inp }} cursor-pointer">
                                    <option value="{{ $user->id }}">Saya (Admin: {{ $user->name }})</option>
                                    @foreach ($gurus as $idG => $namaG)
                                        <option value="{{ $idG }}">{{ $namaG }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <span class="{{ $lbl }}">Aksesibilitas</span>
                            <label for="is_public" class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-line bg-surface-muted px-3 py-2.5 transition hover:border-primary-500/40">
                                <input class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary-600"
                                       type="checkbox" id="is_public" x-model="form.is_public">
                                <span class="text-xs font-semibold text-ink-strong">Jadikan Publik (Dapat dipakai guru lain)</span>
                            </label>
                        </div>
                    </div>
                </x-admin::card>

                <x-admin::card title="Panduan Cepat" icon="ri ri-lightbulb-line" padding="p-4">
                    <ul class="mb-0 grid list-none gap-2.5 pl-0 text-xs text-ink-muted">
                        <li class="flex items-start gap-2">
                            <i class="ri ri-checkbox-circle-line text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Buat minimal 1 <strong class="text-ink-strong">Kriteria</strong> penilaian.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="ri ri-checkbox-circle-line text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Pastikan total <strong class="text-ink-strong">Bobot</strong> tepat 100%.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="ri ri-checkbox-circle-line text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" aria-hidden="true"></i>
                            <span>Tentukan rentang <strong class="text-ink-strong">Level Skor</strong> untuk memandu penilaian.</span>
                        </li>
                    </ul>
                </x-admin::card>
            </div>

            {{-- Kolom Kanan: Kriteria & Pembobotan --}}
            <div class="col-span-12 lg:col-span-8">
                <x-admin::card title="Kriteria & Pembobotan" icon="ri ri-star-smile-line" padding="p-0" class="overflow-hidden">
                    <x-slot:actions>
                        <div class="flex flex-wrap gap-2">
                            <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" @click="addKriteria()">
                                Tambah Kriteria
                            </x-admin::button>
                            <x-admin::button variant="success" size="sm" icon="ri ri-magic-line" @click="openAiModal()">
                                AI Generate
                            </x-admin::button>
                        </div>
                    </x-slot:actions>

                    <div class="p-4 sm:p-5 space-y-5">
                        <template x-for="(item, itemIdx) in items" :key="item.uid">
                            <div class="relative rounded-2xl border bg-surface p-4 shadow-xs transition hover:border-primary-500/60"
                                 :class="item.invalid ? 'border-rose-500 ring-2 ring-rose-400/40' : 'border-line-strong'">

                                {{-- Nomor Urut Kriteria --}}
                                <div class="absolute -left-2.5 -top-2.5 z-[2] flex h-[26px] w-[26px] items-center justify-center rounded-lg bg-primary-600 text-xs font-bold text-white shadow-xs"
                                     x-text="itemIdx + 1"></div>

                                {{-- Header Kriteria --}}
                                <div class="mb-3.5 flex items-center justify-between border-b border-line pb-2.5">
                                    <h6 class="mb-0 flex items-center text-sm font-bold text-ink-strong">
                                        <i class="ri ri-price-tag-3-fill mr-1.5 text-primary-600 dark:text-primary-400" aria-hidden="true"></i>
                                        <span>Kriteria Penilaian</span>
                                    </h6>
                                    <button type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                            @click="removeKriteria(itemIdx)"
                                            title="Hapus Kriteria"
                                            aria-label="Hapus kriteria">
                                        <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                    </button>
                                </div>

                                {{-- Input Kriteria --}}
                                <div class="grid grid-cols-12 gap-3">
                                    <div class="col-span-12 md:col-span-2">
                                        <label class="{{ $lbl }}">Kode</label>
                                        <input type="text" x-model="item.kode" @input="item.invalid = false"
                                               class="{{ $inp }} font-mono" placeholder="K01">
                                    </div>
                                    <div class="col-span-12 md:col-span-7">
                                        <label class="{{ $lbl }}">Nama Kriteria</label>
                                        <input type="text" x-model="item.nama" @input="item.invalid = false"
                                               class="{{ $inp }}" placeholder="Misal: Kerapihan & Presisi">
                                    </div>
                                    <div class="col-span-12 md:col-span-3">
                                        <label class="{{ $lbl }}">Bobot (%)</label>
                                        <div class="flex items-stretch">
                                            <input type="number" x-model.number="item.bobot" min="0" max="100" step="1"
                                                   class="w-full rounded-l-lg border border-r-0 border-line-strong bg-surface px-3 py-2 text-sm font-bold font-mono text-primary-600 dark:text-primary-400 shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
                                            <span class="inline-flex items-center rounded-r-lg border border-line-strong bg-surface-muted px-2.5 text-xs font-bold text-ink-muted">%</span>
                                        </div>
                                    </div>
                                    <div class="col-span-12">
                                        <label class="{{ $lbl }}">Deskripsi / Indikator Penilaian</label>
                                        <textarea x-model="item.deskripsi" class="{{ $inp }}" rows="1"
                                                  placeholder="Detail kriteria penilaian"></textarea>
                                    </div>

                                    {{-- Tingkatan Skor --}}
                                    <div class="col-span-12 mt-1">
                                        <div class="mb-2 flex items-center justify-between px-1">
                                            <span class="text-[0.68rem] font-bold uppercase tracking-wider text-ink-muted">
                                                <i class="ri ri-bar-chart-line mr-1 text-primary-600 dark:text-primary-400" aria-hidden="true"></i>Tingkatan Skor
                                            </span>
                                            <button type="button"
                                                    @click="addLevel(itemIdx)"
                                                    class="inline-flex items-center gap-1 rounded-lg border border-primary-500/40 bg-surface px-2.5 py-1 text-xs font-semibold text-primary-600 dark:text-primary-400 shadow-xs transition hover:bg-primary-600 hover:text-white cursor-pointer">
                                                <i class="ri ri-add-line" aria-hidden="true"></i> Skor
                                            </button>
                                        </div>

                                        <div class="grid gap-2 rounded-xl border border-dashed border-line-strong bg-surface-muted p-3">
                                            <template x-for="(lvl, lvlIdx) in item.levels" :key="lvl.uid">
                                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 rounded-lg border border-line bg-surface p-2">
                                                    <div class="flex items-center gap-1.5 rounded-lg border border-line bg-surface-muted p-1">
                                                        <div class="flex items-center gap-1.5 rounded-md border border-line bg-surface px-2 py-1">
                                                            <label class="mb-0 text-[0.6rem] font-extrabold text-ink-muted">MIN</label>
                                                            <input type="number" x-model.number="lvl.nilai_min"
                                                                   class="w-11 border-0 bg-transparent text-center text-xs font-bold font-mono text-primary-600 dark:text-primary-400 outline-none"
                                                                   placeholder="0">
                                                        </div>
                                                        <div class="text-xs font-bold text-ink-muted">/</div>
                                                        <div class="flex items-center gap-1.5 rounded-md border border-line bg-surface px-2 py-1">
                                                            <label class="mb-0 text-[0.6rem] font-extrabold text-ink-muted">MAX</label>
                                                            <input type="number" x-model.number="lvl.nilai_max"
                                                                   class="w-11 border-0 bg-transparent text-center text-xs font-bold font-mono text-primary-600 dark:text-primary-400 outline-none"
                                                                   placeholder="100">
                                                        </div>
                                                    </div>
                                                    <div class="grow min-w-0">
                                                        <input type="text" x-model="lvl.nama_level"
                                                               class="w-full border-0 bg-transparent px-2 py-1 text-xs font-semibold text-ink-strong placeholder:text-ink-muted focus:outline-none focus:ring-0"
                                                               placeholder="Deskripsi tingkatan nilai...">
                                                    </div>
                                                    <button type="button"
                                                            @click="removeLevel(itemIdx, lvlIdx)"
                                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-rose-500 transition hover:bg-rose-500/10 hover:text-rose-600 cursor-pointer"
                                                            title="Hapus Level"
                                                            aria-label="Hapus level skor">
                                                        <i class="ri ri-delete-bin-line text-xs" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </template>
                                            <div x-show="item.levels.length === 0" class="py-2 text-center text-xs text-ink-muted">
                                                Belum ada tingkatan skor. Klik <strong>+ Skor</strong> untuk menambahkan.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- Empty State --}}
                        <div x-show="items.length === 0" x-cloak class="py-6">
                            <x-admin::empty-state icon="ri-book-open-line"
                                title="Belum Ada Kriteria"
                                text="Klik 'Tambah Kriteria' atau gunakan 'AI Generate' untuk merancang rubrik secara otomatis."
                                size="sm" />
                        </div>
                    </div>

                    {{-- Footer Total Bobot & Simpan --}}
                    <div class="border-t border-line bg-surface-muted px-4 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="inline-flex flex-wrap items-center gap-3 rounded-xl border border-line-strong bg-surface px-4 py-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-ink-muted">Total Bobot:</span>
                                <span class="text-xl font-bold font-mono"
                                      :class="totalBobot === 100 ? 'text-emerald-600 dark:text-emerald-400' : (totalBobot > 100 ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400')"
                                      x-text="totalBobot + '%'"></span>
                                <span class="rounded-full px-2 py-0.5 text-[0.68rem] font-semibold"
                                      :class="totalBobot === 100 ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : (totalBobot > 100 ? 'bg-rose-500/15 text-rose-700 dark:text-rose-400' : 'bg-amber-500/15 text-amber-700 dark:text-amber-400')"
                                      x-text="totalBobot === 100 ? 'Sesuai' : (totalBobot > 100 ? 'Lebih ' + (totalBobot - 100) + '%' : 'Kurang ' + (100 - totalBobot) + '%')"></span>
                            </div>

                            <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-save-line" x-bind:disabled="isSaving">
                                <span x-text="isSaving ? 'Menyimpan...' : 'Simpan Template'"></span>
                            </x-admin::button>
                        </div>
                    </div>
                </x-admin::card>
            </div>

        </div>
    </form>

    {{-- Modal AI Auto Generate Rubrik --}}
    <x-admin::modal id="modalAiGenerate" title="AI Auto Generate Rubrik" header-icon="ri ri-magic-line" size="modal-md" open="aiModalOpen" dismiss="aiModalOpen = false">
        <div class="space-y-3 p-1">
            <div>
                <label for="ai_topik" class="{{ $lbl }}">Topik / Deskripsi Praktik</label>
                <input id="ai_topik" type="text" x-model="aiTopik" class="{{ $inp }}"
                       placeholder="Contoh: Merakit Jaringan LAN"
                       @keydown.enter.prevent="runAiGenerate()">
            </div>
            <div class="flex items-start gap-2.5 rounded-xl border border-sky-200 bg-sky-50/70 px-3.5 py-2.5 text-xs text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-200">
                <i class="ri ri-information-fill mt-0.5 text-sky-600 dark:text-sky-400 shrink-0" aria-hidden="true"></i>
                <span>
                    AI akan menyusun kriteria standar kompetensi sesuai jenis praktik
                    (<strong x-text="form.jenis_praktik"></strong>) dengan total bobot pas 100%.
                </span>
            </div>
        </div>

        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" size="sm" @click="aiModalOpen = false" x-bind:disabled="aiLoading">Batal</x-admin::button>
            <x-admin::button type="button" variant="success" size="sm" icon="ri ri-magic-line" @click="runAiGenerate()" x-bind:disabled="aiLoading">
                <span x-text="aiLoading ? 'Menyusun...' : 'Generate Rubrik'"></span>
            </x-admin::button>
        </x-slot:footer>
    </x-admin::modal>
</div>
@endsection

@push('scripts')
<script>
function rubricTemplateForm(config) {
    let uidCounter = 100;
    const nextUid = (prefix) => `${prefix}-${++uidCounter}`;

    return {
        isEdit: config.isEdit,
        actionUrl: config.actionUrl,
        indexUrl: config.indexUrl,
        aiUrl: config.aiUrl,
        csrfToken: config.csrfToken,

        form: {
            nama_template: config.nama_template,
            deskripsi: config.deskripsi,
            jenis_praktik: config.jenis_praktik,
            mapel_id: config.mapel_id,
            created_by: config.created_by,
            is_public: config.is_public,
        },

        items: config.items || [],
        isSaving: false,

        aiModalOpen: false,
        aiTopik: '',
        aiLoading: false,

        get totalBobot() {
            return this.items.reduce((sum, item) => sum + (Number(item.bobot) || 0), 0);
        },

        addKriteria() {
            const nomor = this.items.length + 1;
            const kode = 'K' + (nomor < 10 ? '0' + nomor : nomor);

            this.items.push({
                uid: nextUid('k'),
                kode: kode,
                nama: '',
                bobot: 0,
                deskripsi: '',
                invalid: false,
                levels: [
                    { uid: nextUid('l'), nilai_min: 0, nilai_max: 69, nama_level: 'Cukup' },
                    { uid: nextUid('l'), nilai_min: 70, nilai_max: 85, nama_level: 'Baik' },
                    { uid: nextUid('l'), nilai_min: 86, nilai_max: 100, nama_level: 'Sangat Baik' },
                ],
            });
        },

        removeKriteria(idx) {
            this.items.splice(idx, 1);
        },

        addLevel(itemIdx) {
            if (!this.items[itemIdx]) return;
            this.items[itemIdx].levels.push({
                uid: nextUid('l'),
                nilai_min: 0,
                nilai_max: 100,
                nama_level: '',
            });
        },

        removeLevel(itemIdx, lvlIdx) {
            if (!this.items[itemIdx]) return;
            this.items[itemIdx].levels.splice(lvlIdx, 1);
        },

        openAiModal() {
            const select = this.$refs.mapelSelect;
            const selectedText = select && select.selectedIndex > 0
                ? select.options[select.selectedIndex].text
                : '';
            this.aiTopik = selectedText || 'Praktik Kejuruan';
            this.aiModalOpen = true;
        },

        async runAiGenerate() {
            const topik = (this.aiTopik || '').trim() || 'Praktik Kejuruan';
            this.aiLoading = true;

            try {
                const res = await fetch(this.aiUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        jenis_praktik: this.form.jenis_praktik,
                        topik: topik,
                    }),
                });
                const resp = await res.json();

                if (resp.status && resp.data) {
                    this.form.nama_template = resp.data.nama_template || this.form.nama_template;
                    this.form.deskripsi = resp.data.deskripsi || this.form.deskripsi;
                    this.items = (resp.data.items || []).map((item) => ({
                        uid: nextUid('k'),
                        kode: item.kode || '',
                        nama: item.nama || '',
                        bobot: Number(item.bobot) || 0,
                        deskripsi: item.deskripsi || '',
                        invalid: false,
                        levels: (item.levels || []).map((lvl) => ({
                            uid: nextUid('l'),
                            nilai_min: lvl.nilai_min ?? 0,
                            nilai_max: lvl.nilai_max ?? 100,
                            nama_level: lvl.nama_level || '',
                        })),
                    }));
                    this.aiModalOpen = false;
                    Swal.fire('Berhasil!', resp.message || 'Rubrik berhasil disusun.', 'success');
                } else {
                    Swal.fire('Gagal', resp.message || 'Tidak dapat membuat rubrik.', 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'Gagal memproses permintaan ke AI.', 'error');
            } finally {
                this.aiLoading = false;
            }
        },

        async submitForm() {
            let valid = true;
            this.items.forEach((item) => {
                if (!String(item.kode || '').trim() || !String(item.nama || '').trim()) {
                    item.invalid = true;
                    valid = false;
                } else {
                    item.invalid = false;
                }
            });

            if (!valid) {
                Swal.fire('Oops!', 'Mohon lengkapi seluruh kode dan nama kriteria.', 'warning');
                return;
            }

            if (this.items.length === 0) {
                Swal.fire('Oops!', 'Tambahkan minimal 1 kriteria penilaian.', 'warning');
                return;
            }

            if (this.totalBobot !== 100) {
                Swal.fire('Error Bobot', `Total bobot kriteria harus tepat 100%. Saat ini: ${this.totalBobot}%`, 'error');
                return;
            }

            this.isSaving = true;

            const payloadItems = this.items.map((item) => ({
                kode: String(item.kode).trim(),
                nama: String(item.nama).trim(),
                bobot: Number(item.bobot) || 0,
                deskripsi: item.deskripsi || '',
                levels: (item.levels || []).map((lvl, idx) => ({
                    level: idx + 1,
                    nilai_min: lvl.nilai_min,
                    nilai_max: lvl.nilai_max,
                    nama_level: lvl.nama_level || '',
                })),
            }));

            const body = new FormData();
            body.append('_token', this.csrfToken);
            if (this.isEdit) {
                body.append('_method', 'PUT');
            }
            body.append('nama_template', this.form.nama_template);
            body.append('deskripsi', this.form.deskripsi || '');
            body.append('jenis_praktik', this.form.jenis_praktik || 'semua');
            body.append('mapel_id', this.form.mapel_id || '');
            if (this.form.created_by) {
                body.append('created_by', this.form.created_by);
            }
            if (this.form.is_public) {
                body.append('is_public', '1');
            }
            body.append('items_raw', JSON.stringify(payloadItems));

            try {
                const res = await fetch(this.actionUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json',
                    },
                    body: body,
                });
                const data = await res.json().catch(() => ({}));

                if (res.ok && data.status) {
                    Swal.fire('Berhasil', data.message || 'Template berhasil disimpan.', 'success')
                        .then(() => { window.location.href = this.indexUrl; });
                } else {
                    Swal.fire('Gagal', data.message || 'Gagal menyimpan template.', 'error');
                }
            } catch (e) {
                Swal.fire('Error', 'Terjadi kesalahan sistem.', 'error');
            } finally {
                this.isSaving = false;
            }
        },
    };
}
</script>
@endpush
