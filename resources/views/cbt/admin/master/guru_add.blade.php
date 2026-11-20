@extends('layouts.cbt_admin')
@section('title', 'Registrasi & Import Data Guru')
@section('page-title', 'Registrasi & Import Data Guru')
@section('page-icon', 'bi-person-plus-fill')
@section('page-subtitle', 'Tambahkan data guru secara manual atau unggah berkas Excel/CSV')

{{-- Remah lebih pendek dari page-title: roti panjang "Registrasi & Import Data
     Guru" mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">Tambah Guru</li>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $inpMono = $inp.' font-mono';
    // px-3 sengaja diganti: utilitas .px-3 Bootstrap di backend.css memakai
    // !important dan menimpa pl-9 sehingga ikon menabrak teks.
    $inpIcon = str_replace('px-3', 'pl-9 pr-3', $inp);
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-4 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-4 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnSoft = $btnBase.' border border-primary-500/40 bg-white px-2.5 py-2 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500';
    $btnSuccess = $btnBase.' bg-emerald-600 px-4 py-1.5 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $tabBase = 'inline-flex items-center gap-1 border-b-2 px-3 py-2 text-xs font-bold transition focus:outline-none focus-visible:ring-2';
    $tabOn = 'border-primary-600 text-primary-700 focus-visible:ring-primary-500';
    $tabOff = 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-700 focus-visible:ring-slate-400';
    $iconWrap = 'pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400';
@endphp

<div class="cbt-card mb-4" x-data="{ tab: 'manual' }">
    <div class="border-b border-slate-200 px-4">
        <div class="flex flex-wrap items-center gap-1" id="guruTabs" role="tablist">
            <button class="{{ $tabBase }} -mb-px" :class="tab === 'manual' ? '{{ $tabOn }}' : '{{ $tabOff }}'" @click="tab = 'manual'" id="manual-tab" type="button">
                <i class="bi bi-pencil-square"></i> Tambah Manual
            </button>
            <button class="{{ $tabBase }} -mb-px" :class="tab === 'import' ? '{{ $tabOn }}' : '{{ $tabOff }}'" @click="tab = 'import'" id="import-tab" type="button">
                <i class="bi bi-file-earmark-excel"></i> Import Excel / CSV
            </button>
        </div>
    </div>

    <div class="p-4">
        <div id="guruTabsContent">
            <!-- Tab Manual -->
            <div x-show="tab === 'manual'" id="manual" role="tabpanel">
                <form id="formManual" action="{{ route('cbt.admin.master.guru.store') }}" method="POST" autocomplete="off">
                    @csrf
                    <div class="cbt-alert cbt-alert-info mb-4" role="alert">
                        <i class="bi bi-info-circle-fill text-lg text-primary-600"></i>
                        <div class="text-sm">Data guru yang ditambahkan akan otomatis dibuatkan akun login dengan peran <b>Guru</b> jika username dan password diisi.</div>
                    </div>

                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Nama Lengkap &amp; Gelar <span class="text-red-600">*</span></label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-person-badge"></i></span>
                                <input type="text" class="{{ $inpIcon }}" name="nama_guru" required placeholder="Contoh: Drs. Hendro Wibowo, M.Pd.">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">NIP / NUPTK</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-hash"></i></span>
                                <input type="text" class="{{ $inpIcon }} font-mono" name="nip" placeholder="Nomor Induk Pegawai (Opsional)">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $lbl }}">Kode Guru / Inisial</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-tag"></i></span>
                                <input type="text" class="{{ $inpIcon }}" name="kode_guru" placeholder="Contoh: HW / G01">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $lbl }}">Username Login</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-person-fill"></i></span>
                                <input type="text" class="{{ $inpIcon }} font-mono" name="username" placeholder="Username untuk portal guru">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="{{ $lbl }}">Password Login</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-key-fill"></i></span>
                                <input type="password" class="{{ $inpIcon }} font-mono" name="password" placeholder="Password akun guru">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Email</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-envelope-fill"></i></span>
                                <input type="email" class="{{ $inpIcon }}" name="email" placeholder="guru@sekolah.sch.id">
                            </div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="{{ $lbl }}">Nomor Telepon / WhatsApp</label>
                            <div class="relative">
                                <span class="{{ $iconWrap }}"><i class="bi bi-telephone-fill"></i></span>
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

                    <div class="mt-4 flex justify-end gap-2 border-t border-slate-200 pt-3">
                        <a href="{{ route('cbt.admin.master.guru.index') }}" class="{{ $btnGhost }}">
                            <i class="bi bi-arrow-left"></i> Batal
                        </a>
                        <button type="submit" class="{{ $btnPrimary }}">
                            <i class="bi bi-save"></i> Simpan Data Guru
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tab Import Excel -->
            <div x-show="tab === 'import'" id="import" role="tabpanel">
                <div class="grid grid-cols-12 gap-4">
                    <div class="col-span-12 lg:col-span-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <h6 class="mb-3 flex items-center font-bold text-slate-800"><i class="bi bi-info-circle-fill mr-2 text-primary-600"></i>Petunjuk Impor Massal</h6>
                            <ol class="mb-4 list-decimal space-y-2 pl-3 text-sm text-slate-500">
                                <li>Gunakan format file CSV / Excel yang disediakan oleh sistem.</li>
                                <li>Pastikan kolom <b>Nama Lengkap</b> terisi dengan benar.</li>
                                <li>Kolom <b>Username</b> dan <b>Password</b> opsional, namun disarankan agar akun guru otomatis aktif.</li>
                                <li>NIP bersifat unik, jangan ada baris ganda pada file yang diunggah.</li>
                            </ol>

                            <div class="mb-3 grid">
                                <a href="{{ route('cbt.admin.master.guru.template') }}" class="{{ $btnSoft }}">
                                    <i class="bi bi-file-earmark-arrow-down"></i> Unduh Format Template CSV
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-span-12 lg:col-span-7">
                        <form id="formImport" action="{{ route('cbt.admin.master.guru.import') }}" method="POST">
                            @csrf
                            <div class="rounded-xl border border-slate-200 bg-white p-4">
                                <label class="{{ $lbl }} mb-2">Unggah File CSV / Excel Guru</label>
                                <input type="file" id="fileImportGuru" class="{{ $inp }} mb-3" accept=".csv, .xlsx, .xls">

                                <div class="cbt-alert cbt-alert-warning mb-3" role="alert">
                                    <i class="bi bi-lightning-charge-fill text-lg text-amber-500"></i>
                                    <div class="text-sm">File akan diproses di peramban dan dipratinjau pada tabel di bawah sebelum disimpan ke database.</div>
                                </div>

                                <div id="previewContainer" class="hidden">
                                    <h6 class="mb-2 text-sm font-bold text-slate-800">Pratinjau Data Guru (<span id="previewCount">0</span> baris)</h6>
                                    <div class="mb-3 overflow-auto rounded-xl border border-slate-200" style="max-height: 250px;">
                                        <table class="w-full border-collapse text-sm" id="previewTable">
                                            <thead class="sticky top-0 z-10 bg-slate-50">
                                                <tr class="text-xs text-slate-500">
                                                    <th class="px-3 py-2 text-left font-semibold">#</th>
                                                    <th class="px-3 py-2 text-left font-semibold">Nama Guru</th>
                                                    <th class="px-3 py-2 text-left font-semibold">NIP</th>
                                                    <th class="px-3 py-2 text-left font-semibold">Kode</th>
                                                    <th class="px-3 py-2 text-left font-semibold">Username</th>
                                                </tr>
                                            </thead>
                                            <tbody id="previewBody"></tbody>
                                        </table>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="submit" class="{{ $btnSuccess }}" id="btnSubmitImport">
                                            <i class="bi bi-cloud-arrow-up-fill"></i> Impor Sekarang ke Database
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    $('#fileImportGuru').on('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function (evt) {
            const text = evt.target.result;
            const lines = text.split(/\r\n|\n/);
            const previewRows = [];
            let hiddenInputs = '';

            for (let i = 1; i < lines.length; i++) {
                const line = lines[i].trim();
                if (!line) continue;
                const cols = line.split(/,(?=(?:(?:[^"]*"){2})*[^"]*$)/);
                if (cols.length >= 3) {
                    const nama = (cols[2] || '').replace(/"/g, '').trim();
                    const nip = (cols[3] || '').replace(/"/g, '').trim();
                    const kode = (cols[4] || '').replace(/"/g, '').trim();
                    const username = (cols[5] || '').replace(/"/g, '').trim();
                    const password = (cols[6] || '').replace(/"/g, '').trim();

                    if (nama) {
                        previewRows.push({ nama, nip, kode, username, password });
                        const idx = previewRows.length - 1;
                        hiddenInputs += `
                            <input type="hidden" name="guru[${idx}][2]" value="${nama}">
                            <input type="hidden" name="guru[${idx}][3]" value="${nip}">
                            <input type="hidden" name="guru[${idx}][4]" value="${kode}">
                            <input type="hidden" name="guru[${idx}][5]" value="${username}">
                            <input type="hidden" name="guru[${idx}][6]" value="${password}">
                        `;
                    }
                }
            }

            if (previewRows.length > 0) {
                let tbody = '';
                previewRows.forEach((r, idx) => {
                    tbody += `
                        <tr>
                            <td class="px-3 py-2">${idx + 1}</td>
                            <td class="px-3 py-2 font-semibold text-slate-800">${r.nama}</td>
                            <td class="px-3 py-2 font-mono text-slate-500">${r.nip || '-'}</td>
                            <td class="px-3 py-2">${r.kode || '-'}</td>
                            <td class="px-3 py-2 font-mono">${r.username || '-'}</td>
                        </tr>
                    `;
                });
                $('#previewBody').html(tbody);
                $('#previewCount').text(previewRows.length);
                $('#formImport').find('.import-hidden-fields').remove();
                $('#formImport').append(`<div class="import-hidden-fields">${hiddenInputs}</div>`);
                $('#previewContainer').removeClass('hidden');
            } else {
                Swal.fire('Format Tidak Sesuai', 'Pastikan berkas CSV memuat kolom data sesuai format template.', 'warning');
            }
        };
        reader.readAsText(file);
    });
</script>
@endpush
