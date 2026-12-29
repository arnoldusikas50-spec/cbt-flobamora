@extends('layouts.cbt_admin')
@section('title', 'Mata Pelajaran')
@section('page-title', 'Manajemen Mata Pelajaran')
@section('page-icon', 'ri-book-line')
@section('page-subtitle', 'Kelola daftar mata pelajaran, kode mapel, dan singkatan')

@section('page-actions')
<div class="flex flex-wrap items-center gap-2">
    <x-admin::button variant="outline" size="sm" icon="ri ri-file-excel-2-line"
        @click="window.dispatchEvent(new CustomEvent('mapel-toggle-import'))">
        Impor Excel
    </x-admin::button>
    <x-admin::button variant="primary" size="sm" icon="ri ri-add-line"
        @click="window.dispatchEvent(new CustomEvent('mapel-open-create'))">
        Tambah Mapel
    </x-admin::button>
</div>
@endsection

@section('content')
<div class="space-y-4" x-data="mapelPage()"
     @mapel-open-create.window="openCreate()"
     @mapel-toggle-import.window="importOpen = !importOpen">

    {{-- ── Panel Impor Excel (Collapsible) ──────────────────────────────────── --}}
    <div x-show="importOpen" x-cloak x-transition>
        <x-admin::card title="Impor Mata Pelajaran" icon="ri ri-file-excel-2-line" padding="p-4">
            <x-slot:actions>
                <button type="button" @click="importOpen = false"
                        class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong"
                        aria-label="Tutup panel impor">
                    <i class="ri ri-close-line" aria-hidden="true"></i>
                </button>
            </x-slot:actions>

            <form method="POST" action="{{ route('cbt.admin.master.mapel.import') }}" enctype="multipart/form-data"
                  class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="min-w-0 flex-1">
                    <label for="file_mapel" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Berkas Excel / CSV <span class="font-normal">(.xlsx / .xls / .csv)</span>
                    </label>
                    <input type="file" id="file_mapel" name="file_mapel" accept=".csv,.xls,.xlsx" required
                           class="w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary/10 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/15 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                        href="{{ route('cbt.admin.master.mapel.template') }}">Template Excel</x-admin::button>
                    <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
                </div>
            </form>
            <p class="mt-2.5 mb-0 flex items-center gap-1.5 text-[11px] text-ink-muted">
                <i class="ri ri-information-line text-primary" aria-hidden="true"></i>
                <span>Kolom wajib: <strong class="text-ink-strong">Kode Mapel</strong>, <strong class="text-ink-strong">Nama Mata Pelajaran</strong>, <strong class="text-ink-strong">Singkatan</strong>. Kode yang sudah ada akan diperbarui otomatis.</span>
            </p>
        </x-admin::card>
    </div>

    {{-- ── Daftar Mata Pelajaran ────────────────────────────────────────────── --}}
    <x-admin::card padding="p-0" class="overflow-hidden">
        {{-- Bilah Pencarian & Info --}}
        <div class="flex flex-col gap-3 border-b border-line bg-surface-muted/60 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <i class="ri ri-book-line text-primary" aria-hidden="true"></i>
                <h6 class="m-0 text-sm font-bold text-ink-strong">Daftar Mata Pelajaran</h6>
                <x-admin::badge variant="secondary">{{ number_format($subjects->total()) }} mapel</x-admin::badge>
            </div>

            <form method="GET" action="{{ route('cbt.admin.master.mapel.index') }}" class="flex w-full items-center gap-2 sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <label for="search_mapel" class="sr-only">Cari mata pelajaran</label>
                    <i class="ri ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-ink-muted" aria-hidden="true"></i>
                    <input type="search" id="search_mapel" name="search" value="{{ $search ?? '' }}"
                           placeholder="Cari kode, nama, atau singkatan…"
                           class="h-[34px] w-full rounded-lg border border-line-strong bg-surface pl-8 pr-3 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-search-line">Cari</x-admin::button>
                @if (!empty($search))
                    <a href="{{ route('cbt.admin.master.mapel.index') }}"
                       class="inline-flex h-[34px] items-center gap-1 rounded-lg border border-line bg-surface px-2.5 text-xs font-semibold text-ink-muted no-underline transition hover:text-ink-strong"
                       title="Reset pencarian">
                        <i class="ri ri-close-line" aria-hidden="true"></i> Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-3 py-2.5 text-center font-semibold">No</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-left font-semibold">Kode Mapel</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Mata Pelajaran</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Singkatan</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-center font-semibold">Bank Soal</th>
                        <th scope="col" class="w-28 px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($subjects as $s)
                        @php
                            $jumlahBank = (int) ($s->question_banks_count ?? 0);
                        @endphp
                        <tr class="transition hover:bg-surface-muted/60">
                            <td class="px-3 py-2.5 text-center font-mono text-xs text-ink-muted">
                                {{ ($subjects->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="px-4 py-2.5">
                                <code class="inline-flex items-center rounded-md border border-primary/20 bg-primary/10 px-2 py-0.5 font-mono text-xs font-bold text-primary">{{ $s->code }}</code>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $s->name }}</td>
                            <td class="px-4 py-2.5 text-center">
                                @if (!empty($s->short_name))
                                    <span class="inline-flex items-center rounded-md bg-surface-muted px-2 py-0.5 font-mono text-xs font-semibold text-ink-strong border border-line">{{ $s->short_name }}</span>
                                @else
                                    <span class="text-xs text-ink-muted">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge :variant="$jumlahBank > 0 ? 'info' : 'secondary'">
                                    {{ number_format($jumlahBank) }} bank
                                </x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-line-strong bg-surface text-[0.82rem] text-ink-muted transition hover:border-primary/40 hover:bg-primary/10 hover:text-primary active:scale-95"
                                            title="Edit {{ $s->name }}"
                                            aria-label="Edit {{ $s->name }}"
                                            @click="openEdit(@js([
                                                'id' => $s->id,
                                                'code' => $s->code,
                                                'name' => $s->name,
                                                'short_name' => $s->short_name ?? '',
                                            ]))">
                                        <i class="ri ri-edit-line" aria-hidden="true"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.mapel.destroy', $s->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus mata pelajaran &quot;{{ addslashes($s->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[0.82rem] text-rose-600 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white active:scale-95 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-400 dark:hover:bg-rose-600 dark:hover:text-white"
                                                title="Hapus {{ $s->name }}"
                                                aria-label="Hapus {{ $s->name }}">
                                            <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <x-admin::empty-state icon="ri-book-line" :message="!empty($search) ? 'Tidak ada mata pelajaran yang cocok dengan pencarian.' : 'Belum ada data mata pelajaran.'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subjects->hasPages() || $subjects->total() > 0)
            <div class="flex flex-col items-center justify-between gap-2 border-t border-line bg-surface-muted/40 px-4 py-2.5 text-xs text-ink-muted sm:flex-row">
                <span>
                    Menampilkan <strong class="font-mono text-ink-strong">{{ $subjects->firstItem() ?? 0 }}&ndash;{{ $subjects->lastItem() ?? 0 }}</strong>
                    dari <strong class="font-mono text-ink-strong">{{ number_format($subjects->total()) }}</strong> mata pelajaran
                </span>
                @if ($subjects->hasPages())
                    <div>{{ $subjects->links() }}</div>
                @endif
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Mapel ────────────────────────────────────────── --}}
    <x-admin::modal id="modalMapel" title="Tambah Mata Pelajaran" headerIcon="ri-book-line" size="modal-lg" open="modalOpen" dismiss="modalOpen = false">
        <form id="formEditMapel" method="POST" action="{{ route('cbt.admin.master.mapel.store') }}">
            @csrf
            <input type="hidden" name="_method" id="mapel_method" value="POST">
            <input type="hidden" id="edit_mapel_id" name="id">

            <div class="grid grid-cols-1 gap-4 p-1 md:grid-cols-2">
                <div>
                    <label for="edit_mapel_code" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Kode Mata Pelajaran <span class="text-rose-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_code" name="code"
                        x-model="subjectCode" class="font-mono uppercase" placeholder="mis. MTK" required />
                </div>
                <div>
                    <label for="edit_mapel_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Mata Pelajaran <span class="text-rose-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_name" name="name"
                        x-model="subjectName" @input="onNameInput()"
                        placeholder="mis. Matematika" required />
                </div>
                <div class="md:col-span-2">
                    <label for="edit_mapel_short_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Singkatan <span class="font-normal text-ink-muted">(otomatis dari nama mapel, dapat diubah)</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <div class="flex-1">
                            <x-admin::form-input id="edit_mapel_short_name" name="short_name"
                                x-model="shortName" @input="shortNameTouched = shortName.trim() !== ''"
                                class="font-mono uppercase" placeholder="mis. MTK" maxlength="50" />
                        </div>
                        <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-magic-line"
                            class="shrink-0"
                            @click="generateShortName(true)" title="Generate singkatan otomatis dari nama mapel">
                            Auto
                        </x-admin::button>
                    </div>
                </div>
            </div>
        </form>

        <x-slot:footer>
            <x-admin::button type="button" variant="secondary" @click="modalOpen = false">Batal</x-admin::button>
            <x-admin::button type="submit" form="formEditMapel" variant="primary" icon="ri ri-save-line">Simpan</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>

</div>
@endsection

@push('scripts')
<script>
function mapelPage() {
    const KAMUS_SINGKAT = {
        matematika: 'MTK',
        fisika: 'FIS',
        kimia: 'KIM',
        biologi: 'BIO',
        sejarah: 'SEJ',
        geografi: 'GEO',
        ekonomi: 'EKO',
        sosiologi: 'SOS',
        informatika: 'INF',
        antropologi: 'ANT',
        akuntansi: 'AKT',
        kewirausahaan: 'KWU',
        penjasorkes: 'PJOK',
        olahraga: 'PJOK',
    };
    const KATA_ABAI = new Set(['dan', 'serta', 'atau', 'yang', 'di', 'ke', 'dari', 'pada', 'untuk', 'the', 'and', 'of']);

    function buatSingkatan(nama) {
        const bersih = String(nama || '')
            .replace(/\([^)]*\)/g, ' ')
            .replace(/[^a-zA-Z0-9\s]/g, ' ')
            .trim()
            .replace(/\s+/g, ' ');
        if (!bersih) return '';

        const kataSemua = bersih.split(' ');
        if (kataSemua.length === 1) {
            const kunci = kataSemua[0].toLowerCase();
            if (KAMUS_SINGKAT[kunci]) return KAMUS_SINGKAT[kunci];
            return kataSemua[0].slice(0, 3).toUpperCase();
        }

        if (kataSemua.length === 2 && kataSemua[0].toLowerCase() === 'bahasa') {
            return ('B' + kataSemua[1].slice(0, 2)).toUpperCase();
        }

        const kataInti = kataSemua.filter(k => !KATA_ABAI.has(k.toLowerCase()));
        const sumber = kataInti.length > 0 ? kataInti : kataSemua;
        return sumber.map(k => k.charAt(0)).join('').toUpperCase().slice(0, 8);
    }

    return {
        modalOpen: false,
        importOpen: false,
        subjectCode: '',
        subjectName: '',
        shortName: '',
        shortNameTouched: false,

        onNameInput() {
            if (!this.shortNameTouched) {
                this.shortName = buatSingkatan(this.subjectName);
            }
        },

        generateShortName(force = false) {
            const hasil = buatSingkatan(this.subjectName);
            if (force || !this.shortNameTouched) {
                this.shortName = hasil;
                this.shortNameTouched = false;
            }
        },

        openCreate() {
            const form  = document.getElementById('formEditMapel');
            form.reset();
            form.action = @js(route('cbt.admin.master.mapel.store'));
            document.getElementById('mapel_method').value      = 'POST';
            document.getElementById('edit_mapel_id').value     = '';
            this.subjectCode = '';
            this.subjectName = '';
            this.shortName = '';
            this.shortNameTouched = false;
            const titleEl = document.getElementById('modalMapel-title');
            if (titleEl) titleEl.textContent = 'Tambah Mata Pelajaran';
            this.modalOpen = true;
        },

        openEdit(data) {
            const form  = document.getElementById('formEditMapel');
            form.reset();
            form.action = @js(route('cbt.admin.master.mapel.update', '__ID__')).replace('__ID__', data.id);
            document.getElementById('mapel_method').value          = 'PUT';
            document.getElementById('edit_mapel_id').value         = data.id;
            this.subjectCode = data.code || '';
            this.subjectName = data.name || '';
            this.shortName = data.short_name || '';
            this.shortNameTouched = Boolean(this.shortName.trim());
            const titleEl = document.getElementById('modalMapel-title');
            if (titleEl) titleEl.textContent = 'Edit Mata Pelajaran';
            this.modalOpen = true;
        },
    };
}
</script>
@endpush
