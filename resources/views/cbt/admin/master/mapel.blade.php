@extends('layouts.cbt_admin')
@section('title', 'Mata Pelajaran')
@section('page-title', 'Manajemen Mata Pelajaran')
@section('page-icon', 'ri-book-line')
@section('page-subtitle', 'Kelola daftar mata pelajaran dan kode mapel')

@section('page-actions')
<x-admin::button variant="primary" size="sm" icon="ri ri-book-open-line"
    @click="window.dispatchEvent(new CustomEvent('mapel-open-create'))">
    Tambah Mapel
</x-admin::button>
@endsection

@section('content')
<div x-data="mapelPage()" @mapel-open-create.window="openCreate()">

    {{-- ── Impor Excel ──────────────────────────────────────────────────────── --}}
    <x-admin::card title="Impor Mata Pelajaran" icon="ri ri-file-excel-2-line" class="mb-5">
        <form method="POST" action="{{ route('cbt.admin.master.mapel.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-56 flex-1">
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Berkas (.xlsx / .xls / .csv)</label>
                <input type="file" name="file_mapel" accept=".csv,.xls,.xlsx" required
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm shadow-sm file:mr-3 file:rounded-md file:border-0 file:bg-primary-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-primary-700">
            </div>
            <x-admin::button type="submit" variant="success" size="sm" icon="ri ri-upload-2-line">Impor</x-admin::button>
            <x-admin::button variant="outline" size="sm" icon="ri ri-file-download-line"
                href="{{ route('cbt.admin.master.mapel.template') }}">Template Excel</x-admin::button>
        </form>
        <p class="mt-2 text-xs text-slate-400">Kolom: Kode Mapel, Nama Mata Pelajaran, Singkatan. Kode yang sudah ada diperbarui.</p>
    </x-admin::card>

    {{-- ── Daftar Mata Pelajaran ─────────────────────────────────────────────── --}}
    <x-admin::card title="Daftar Mata Pelajaran" icon="ri ri-book-line" class="mb-5" padding="p-0">
        <x-slot:actions>
            <x-admin::badge variant="secondary">{{ $subjects->total() }} mapel</x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-[18%] px-4 py-2.5 text-left font-semibold">Kode Mapel</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Nama Mata Pelajaran</th>
                        <th scope="col" class="w-[15%] px-4 py-2.5 text-left font-semibold">Singkatan</th>
                        <th scope="col" class="w-[14%] px-4 py-2.5 text-center font-semibold">Bank Soal</th>
                        <th scope="col" class="w-[16%] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($subjects as $s)
                        <tr class="transition hover:bg-surface-muted">
                            <td class="px-4 py-2.5">
                                <code class="font-mono text-[0.85rem] font-bold text-primary">{{ $s->code }}</code>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-ink-strong">{{ $s->name }}</td>
                            <td class="px-4 py-2.5 text-ink-muted">{{ $s->short_name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <x-admin::badge variant="info">{{ $s->examSchedules?->count() ?? 0 }} butir</x-admin::badge>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#6d28d9_22%,transparent)] bg-[color-mix(in_srgb,#6d28d9_12%,transparent)] text-[#6d28d9] hover:border-[#6d28d9] hover:bg-[#6d28d9]"
                                            title="Edit"
                                            aria-label="Edit {{ $s->name }}"
                                            @click="openEdit(@js([
                                                'id' => $s->id,
                                                'code' => $s->code,
                                                'name' => $s->name,
                                                'short_name' => $s->short_name ?? '',
                                            ]))">
                                        <i class="ri ri-edit-line"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('cbt.admin.master.mapel.destroy', $s->id) }}"
                                          class="inline-flex"
                                          data-confirm="Hapus mata pelajaran &quot;{{ addslashes($s->name) }}&quot;?">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]" title="Hapus">
                                            <i class="ri ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-book-line" message="Belum ada data mata pelajaran." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($subjects->hasPages())
            <div class="flex justify-end border-t border-line px-4 py-2">
                {{ $subjects->links() }}
            </div>
        @endif
    </x-admin::card>

    {{-- ── Modal Tambah / Edit Mapel ────────────────────────────────────────── --}}
    <x-admin::modal id="modalMapel" title="Tambah Mata Pelajaran" headerIcon="ri-book-line" size="modal-lg" open="modalOpen" dismiss="modalOpen = false">
        <form id="formEditMapel" method="POST" action="{{ route('cbt.admin.master.mapel.store') }}">
            @csrf
            <input type="hidden" name="_method" id="mapel_method" value="POST">
            <input type="hidden" id="edit_mapel_id" name="id">

            <div class="grid grid-cols-1 gap-3 p-2 md:grid-cols-2">
                <div>
                    <label for="edit_mapel_code" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Kode Mata Pelajaran <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_code" name="code"
                        x-model="subjectCode" class="font-mono" placeholder="mis. MTK" required />
                </div>
                <div>
                    <label for="edit_mapel_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Nama Mata Pelajaran <span class="text-red-500">*</span>
                    </label>
                    <x-admin::form-input id="edit_mapel_name" name="name"
                        x-model="subjectName" @input="onNameInput()"
                        placeholder="mis. Matematika" required />
                </div>
                <div class="md:col-span-2">
                    <label for="edit_mapel_short_name" class="mb-1 block text-xs font-semibold text-ink-muted">
                        Singkatan <span class="text-ink-muted font-normal">(otomatis dari nama mapel, dapat diubah)</span>
                    </label>
                    <div class="flex items-stretch gap-2">
                        <div class="flex-1">
                            <x-admin::form-input id="edit_mapel_short_name" name="short_name"
                                x-model="shortName" @input="shortNameTouched = shortName.trim() !== ''"
                                class="font-mono uppercase" placeholder="mis. MTK" maxlength="50" />
                        </div>
                        <x-admin::button type="button" variant="secondary" size="sm" icon="ri ri-magic-line"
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
