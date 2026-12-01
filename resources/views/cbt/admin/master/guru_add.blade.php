@extends('layouts.cbt_admin')
@section('title', 'Registrasi & Import Data Guru')
@section('page-title', 'Registrasi & Import Data Guru')
@section('page-icon', 'ri-user-add-fill')
@section('page-subtitle', 'Tambahkan data guru secara manual atau unggah berkas Excel/CSV')

{{-- Remah lebih pendek dari page-title: roti panjang "Registrasi & Import Data
     Guru" mengulang judul h3 tepat di baris berikutnya. --}}

@section('content')
@php
    $inp = 'w-full rounded-lg border border-line bg-surface px-3 py-2 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $inpIcon = str_replace('px-3', 'pl-9 pr-3', $inp);
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
    $tabBase = 'inline-flex items-center gap-1 border-b-2 px-3 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-1';
    $tabOn = 'border-primary text-primary focus-visible:ring-primary';
    $tabOff = 'border-transparent text-ink-muted hover:border-line hover:text-ink-strong focus-visible:ring-primary';
    $iconWrap = 'pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-muted';
@endphp

<x-admin::card class="mb-5" x-data="{ tab: 'manual' }" padding="p-0">
    <div class="border-b border-line px-4">
        <div class="flex flex-wrap items-center gap-1" id="guruTabs" role="tablist">
            <button class="{{ $tabBase }} -mb-px" :class="tab === 'manual' ? '{{ $tabOn }}' : '{{ $tabOff }}'" @click="tab = 'manual'" id="manual-tab" type="button">
                <i class="ri ri-edit-box-line"></i> Tambah Manual
            </button>
            <button class="{{ $tabBase }} -mb-px" :class="tab === 'import' ? '{{ $tabOn }}' : '{{ $tabOff }}'" @click="tab = 'import'" id="import-tab" type="button">
                <i class="ri ri-file-excel-2-line"></i> Import Excel / CSV
            </button>
        </div>
    </div>

    <div class="p-4">
        <div id="guruTabsContent">
            <!-- Tab Manual -->
            <div x-show="tab === 'manual'" x-cloak id="manual" role="tabpanel">
                <form id="formManual" action="{{ route('cbt.admin.master.guru.store') }}" method="POST" autocomplete="off">
                    @csrf
                    <div class="mb-4 flex items-center gap-3 rounded-xl border border-primary/30 bg-primary/5 p-3 text-xs text-primary" role="alert">
                        <i class="ri ri-information-fill text-base"></i>
                        <div>Data guru yang ditambahkan akan otomatis dibuatkan akun login dengan peran <b>Guru</b> jika username dan password diisi.</div>
                    </div>

                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Nama Lengkap &amp; Gelar <span class="text-red-600">*</span></label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-id-card-line"></i></span>
                                <input type="text" class="{{ $inpIcon }}" name="nama_guru" required placeholder="Contoh: Drs. Hendro Wibowo, M.Pd.">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">NIP / NUPTK</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-hashtag"></i></span>
                                <input type="text" class="{{ $inpIcon }} font-mono" name="nip" placeholder="Nomor Induk Pegawai (Opsional)">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $lbl }}">Kode Guru / Inisial</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-price-tag-3-line"></i></span>
                                <input type="text" class="{{ $inpIcon }}" name="kode_guru" placeholder="Contoh: HW / G01">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $lbl }}">Username Login</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-user-fill"></i></span>
                                <input type="text" class="{{ $inpIcon }} font-mono" name="username" placeholder="Username untuk portal guru">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $lbl }}">Password Login</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-key-fill"></i></span>
                                <input type="password" class="{{ $inpIcon }} font-mono" name="password" placeholder="Password akun guru">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Email</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-mail-fill"></i></span>
                                <input type="email" class="{{ $inpIcon }}" name="email" placeholder="guru@sekolah.sch.id">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Nomor Telepon / WhatsApp</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="ri ri-phone-fill"></i></span>
                                <input type="text" class="{{ $inpIcon }} font-mono" name="no_hp" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Jabatan Fungsional</label>
                            <select class="{{ $inp }}" name="level">
                                @foreach ($levels as $lId => $lName)
                                    <option value="{{ $lId }}">{{ $lName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Penugasan Wali Kelas (Jika Ada)</label>
                            <select class="{{ $inp }}" name="kelas_wali">
                                <option value="">-- Bukan Wali Kelas --</option>
                                @foreach ($kelass as $k)
                                    <option value="{{ $k->id }}">{{ $k->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end gap-2 border-t border-line pt-3">
                        <x-admin::button variant="secondary" icon="ri ri-arrow-left-line" href="{{ route('cbt.admin.master.guru.index') }}">Batal</x-admin::button>
                        <x-admin::button type="submit" variant="primary" icon="ri ri-save-line">Simpan Data Guru</x-admin::button>
                    </div>
                </form>
            </div>

            <!-- Tab Import Excel -->
            <div x-show="tab === 'import'" x-cloak id="import" role="tabpanel" x-data="importGuru()">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 lg:col-span-5">
                        <div class="rounded-xl border border-line bg-slate-50/60 dark:bg-slate-850/60 p-4">
                            <h6 class="mb-3 flex items-center font-bold text-ink-strong text-xs"><i class="ri ri-information-fill mr-2 text-primary"></i>Petunjuk Impor Massal</h6>
                            <ol class="mb-4 list-decimal space-y-2 pl-3 text-xs text-slate-500">
                                <li>Gunakan format file CSV / Excel yang disediakan oleh sistem.</li>
                                <li>Pastikan kolom <b>Nama Lengkap</b> terisi dengan benar.</li>
                                <li>Kolom <b>Username</b> dan <b>Password</b> opsional, namun disarankan agar akun guru otomatis aktif.</li>
                                <li>NIP bersifat unik, jangan ada baris ganda pada file yang diunggah.</li>
                            </ol>

                            <div class="mb-3 grid">
                                <x-admin::button variant="outline" icon="ri ri-file-download-line" href="{{ route('cbt.admin.master.guru.template') }}">
                                    Unduh Format Template Excel
                                </x-admin::button>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-12 lg:col-span-7">
                        <form id="formImport" action="{{ route('cbt.admin.master.guru.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="rounded-xl border border-line bg-surface p-4">
                                <label class="{{ $lbl }} mb-2">Unggah File Excel / CSV Guru</label>
                                <input type="file" id="fileImportGuru" name="file_guru" class="{{ $inp }} mb-3" accept=".csv, .xlsx, .xls" @change="bacaBerkas($event)">

                                <div class="mb-3 flex items-center gap-3 rounded-xl border border-amber-200 dark:border-amber-900/40 bg-amber-50 dark:bg-amber-950/30 p-3 text-xs text-amber-700 dark:text-amber-400" role="alert">
                                    <i class="ri ri-flashlight-fill text-base text-amber-500"></i>
                                    <div>File akan diproses di peramban dan dipratinjau pada tabel di bawah sebelum disimpan ke database.</div>
                                </div>

                                <div id="previewContainer" x-show="baris.length > 0" x-cloak>
                                    <h6 class="mb-2 text-xs font-bold text-ink-strong">Pratinjau Data Guru (<span x-text="baris.length">0</span> baris)</h6>
                                    <div class="mb-3 overflow-auto rounded-xl border border-line" style="max-height: 250px;">
                                        <table class="w-full border-collapse text-xs" id="previewTable">
                                            <thead class="sticky top-0 z-10 border-b border-line bg-slate-50/80 dark:bg-slate-850/80">
                                                <tr class="text-xs font-semibold text-slate-500">
                                                    <th class="px-3 py-2 text-left">#</th>
                                                    <th class="px-3 py-2 text-left">Nama Guru</th>
                                                    <th class="px-3 py-2 text-left">NIP</th>
                                                    <th class="px-3 py-2 text-left">Kode</th>
                                                    <th class="px-3 py-2 text-left">Username</th>
                                                </tr>
                                            </thead>
                                            <tbody id="previewBody" class="divide-y divide-line">
                                                <template x-for="(r, idx) in baris" :key="idx">
                                                    <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                                        <td class="px-3 py-2" x-text="idx + 1"></td>
                                                        <td class="px-3 py-2 font-semibold text-ink-strong" x-text="r.nama"></td>
                                                        <td class="px-3 py-2 font-mono text-slate-400" x-text="r.nip || '-'"></td>
                                                        <td class="px-3 py-2 text-ink-strong" x-text="r.kode || '-'"></td>
                                                        <td class="px-3 py-2 font-mono text-ink-strong" x-text="r.username || '-'"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                    <template x-for="(r, idx) in baris" :key="'h-' + idx">
                                        <span>
                                            <input type="hidden" :name="`guru[${idx}][2]`" :value="r.nama">
                                            <input type="hidden" :name="`guru[${idx}][3]`" :value="r.nip">
                                            <input type="hidden" :name="`guru[${idx}][4]`" :value="r.kode">
                                            <input type="hidden" :name="`guru[${idx}][5]`" :value="r.username">
                                            <input type="hidden" :name="`guru[${idx}][6]`" :value="r.password">
                                        </span>
                                    </template>
                                    <div class="flex justify-end">
                                        <x-admin::button type="submit" variant="success" id="btnSubmitImport" icon="ri ri-upload-cloud-2-fill">
                                            Impor Sekarang ke Database
                                        </x-admin::button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-admin::card>

@endsection

@push('scripts')
<script>
    // Pratinjau impor guru: baca berkas di peramban, tampilkan tabel, dan siapkan
    // input tersembunyi `guru[idx][kolom]` supaya form POST mengirim baris apa adanya
    // tanpa bergantung pada manipulasi DOM ala jQuery.
    function importGuru() {
        return {
            baris: [],

            async bacaBerkas(e) {
                const file = e.target.files && e.target.files[0];
                this.baris = [];
                if (!file) return;

                if (/\.(xlsx|xls)$/i.test(file.name)) {
                    // Pratinjau hanya untuk CSV; .xlsx diproses langsung di server.
                    cbtToast('info', 'Berkas Excel akan diproses langsung di server saat formulir dikirim.', 'Pratinjau Dilewati');
                    return;
                }

                const teks = await file.text();
                const lines = teks.split(/\r\n|\n/);
                const hasil = [];

                for (let i = 1; i < lines.length; i++) {
                    const line = lines[i].trim();
                    if (!line) continue;
                    const cols = line.split(/,(?=(?:(?:[^"]*"){2})*[^"]*$)/);
                    if (cols.length < 3) continue;

                    const nama = (cols[2] || '').replace(/"/g, '').trim();
                    if (!nama) continue;

                    hasil.push({
                        nama,
                        nip: (cols[3] || '').replace(/"/g, '').trim(),
                        kode: (cols[4] || '').replace(/"/g, '').trim(),
                        username: (cols[5] || '').replace(/"/g, '').trim(),
                        password: (cols[6] || '').replace(/"/g, '').trim(),
                    });
                }

                if (hasil.length > 0) {
                    this.baris = hasil;
                } else {
                    cbtToast('warning', 'Pastikan berkas memuat kolom data sesuai format template.', 'Format Tidak Sesuai');
                }
            },
        };
    }
</script>
@endpush
