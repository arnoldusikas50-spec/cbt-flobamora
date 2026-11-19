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

        <div class="card pas-card border-0 shadow-sm mb-4" x-data="{ tab: 'manual' }">
            <div class="pas-card__header p-0">
                <ul class="nav nav-tabs nav-tabs-premium px-4" id="guruTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link" :class="{ 'active': tab === 'manual' }" @click="tab = 'manual'" id="manual-tab" type="button">
                            <i class="bi bi-pencil-square me-2"></i>Tambah Manual
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" :class="{ 'active': tab === 'import' }" @click="tab = 'import'" id="import-tab" type="button">
                            <i class="bi bi-file-earmark-excel me-2"></i>Import Excel / CSV
                        </button>
                    </li>
                </ul>
            </div>

            <div class="card-body p-4">
                <div class="tab-content" id="guruTabsContent">
                    <!-- Tab Manual -->
                    <div class="tab-pane fade" :class="{ 'show active': tab === 'manual' }" x-show="tab === 'manual'" id="manual" role="tabpanel">
                        <form id="formManual" action="{{ route('cbt.admin.master.guru.store') }}" method="POST" autocomplete="off">
                            @csrf
                            <div class="alert-premium mb-4">
                                <i class="bi bi-info-circle-fill fs-5 text-primary"></i>
                                <div class="small">Data guru yang ditambahkan akan otomatis dibuatkan akun login dengan peran <b>Guru</b> jika username dan password diisi.</div>
                            </div>
                            
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-person-badge"></i></span>
                                        <input type="text" class="form-control" name="nama_guru" required placeholder="Contoh: Drs. Hendro Wibowo, M.Pd.">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">NIP / NUPTK</label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-hash"></i></span>
                                        <input type="text" class="form-control font-monospace" name="nip" placeholder="Nomor Induk Pegawai (Opsional)">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Kode Guru / Inisial</label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-tag"></i></span>
                                        <input type="text" class="form-control" name="kode_guru" placeholder="Contoh: HW / G01">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Username Login</label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-person-fill"></i></span>
                                        <input type="text" class="form-control font-monospace" name="username" placeholder="Username untuk portal guru">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Password Login</label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-key-fill"></i></span>
                                        <input type="password" class="form-control font-monospace" name="password" placeholder="Password akun guru">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Email</label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-envelope-fill"></i></span>
                                        <input type="email" class="form-control" name="email" placeholder="guru@sekolah.sch.id">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Nomor Telepon / WhatsApp</label>
                                    <div class="premium-input-group">
                                        <span class="p-group-icon"><i class="bi bi-telephone-fill"></i></span>
                                        <input type="text" class="form-control font-monospace" name="no_hp" placeholder="08xxxxxxxxxx">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Jabatan Fungsional</label>
                                    <select class="form-select" name="level">
                                        @foreach ($levels as $lId => $lName)
                                            <option value="{{ $lId }}">{{ $lName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold small text-muted text-uppercase tracking-wider mb-2">Penugasan Wali Kelas (Jika Ada)</label>
                                    <select class="form-select" name="kelas_wali">
                                        <option value="">-- Bukan Wali Kelas --</option>
                                        @foreach ($kelass as $k)
                                            <option value="{{ $k->id }}">{{ $k->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                                <a href="{{ route('cbt.admin.master.guru.index') }}" class="btn btn-outline-secondary px-4">
                                    <i class="bi bi-arrow-left me-1"></i> Batal
                                </a>
                                <button type="submit" class="btn btn-primary px-4 fw-bold">
                                    <i class="bi bi-save me-1"></i> Simpan Data Guru
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Tab Import Excel -->
                    <div class="tab-pane fade" :class="{ 'show active': tab === 'import' }" x-show="tab === 'import'" id="import" role="tabpanel">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="p-4 bg-light rounded-3 border">
                                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-info-circle-fill text-primary me-2"></i>Petunjuk Impor Massal</h6>
                                    <ol class="small text-muted ps-3 mb-4">
                                        <li class="mb-2">Gunakan format file CSV / Excel yang disediakan oleh sistem.</li>
                                        <li class="mb-2">Pastikan kolom <b>Nama Lengkap</b> terisi dengan benar.</li>
                                        <li class="mb-2">Kolom <b>Username</b> dan <b>Password</b> opsional, namun disarankan agar akun guru otomatis aktif.</li>
                                        <li class="mb-2">NIP bersifat unik, jangan ada baris ganda pada file yang diunggah.</li>
                                    </ol>

                                    <div class="d-grid mb-3">
                                        <a href="{{ route('cbt.admin.master.guru.template') }}" class="btn btn-outline-primary btn-sm fw-bold py-2">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Format Template CSV
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-7">
                                <form id="formImport" action="{{ route('cbt.admin.master.guru.import') }}" method="POST">
                                    @csrf
                                    <div class="p-4 bg-white rounded-3 border">
                                        <label class="form-label fw-bold text-dark mb-2">Unggah File CSV / Excel Guru</label>
                                        <input type="file" id="fileImportGuru" class="form-control mb-3" accept=".csv, .xlsx, .xls">

                                        <div class="alert-premium mb-3">
                                            <i class="bi bi-lightning-charge-fill fs-5 text-warning"></i>
                                            <div class="small">File akan diproses di peramban dan dipratinjau pada tabel di bawah sebelum disimpan ke database.</div>
                                        </div>

                                        <div id="previewContainer" class="d-none">
                                            <h6 class="fw-bold small text-dark mb-2">Pratinjau Data Guru (<span id="previewCount">0</span> baris)</h6>
                                            <div class="table-responsive border rounded-3 mb-3" style="max-height: 250px;">
                                                <table class="table table-sm table-hover align-middle mb-0" id="previewTable">
                                                    <thead class="bg-light sticky-top">
                                                        <tr class="small text-muted">
                                                            <th>#</th>
                                                            <th>Nama Guru</th>
                                                            <th>NIP</th>
                                                            <th>Kode</th>
                                                            <th>Username</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="previewBody"></tbody>
                                                </table>
                                            </div>
                                            <div class="d-flex justify-content-end">
                                                <button type="submit" class="btn btn-success fw-bold px-4" id="btnSubmitImport">
                                                    <i class="bi bi-cloud-arrow-up-fill me-1"></i> Impor Sekarang ke Database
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
                            <td>${idx + 1}</td>
                            <td class="fw-semibold text-dark">${r.nama}</td>
                            <td class="font-monospace text-muted">${r.nip || '-'}</td>
                            <td>${r.kode || '-'}</td>
                            <td class="font-monospace">${r.username || '-'}</td>
                        </tr>
                    `;
                });
                $('#previewBody').html(tbody);
                $('#previewCount').text(previewRows.length);
                $('#formImport').find('.import-hidden-fields').remove();
                $('#formImport').append(`<div class="import-hidden-fields">${hiddenInputs}</div>`);
                $('#previewContainer').removeClass('d-none');
            } else {
                Swal.fire('Format Tidak Sesuai', 'Pastikan berkas CSV memuat kolom data sesuai format template.', 'warning');
            }
        };
        reader.readAsText(file);
    });
</script>
@endpush
