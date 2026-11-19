@extends('layouts.cbt_admin')
@section('title', 'Edit Profil Guru')
@section('page-title', 'Edit Profil Guru')
@section('page-icon', 'bi-person-gear')
@section('page-subtitle', 'Kelola informasi personal, data biodata, dokumen, dan akses akun')

{{-- Remah lebih pendek dari page-title: roti panjang "Edit Profil Guru"
     mengulang judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">Edit Guru</li>
@endsection

@section('content')

        <div class="row g-4">
            <!-- Sidebar Profile -->
            <div class="col-xl-4 col-md-5">
                <div class="card pas-card text-center p-4 border-0 shadow-sm mb-4">
                    <div class="avatar-upload-wrapper mb-3 mx-auto position-relative" style="width: 140px;">
                        @php
                            $foto = $guru->photo ? asset($guru->photo) : asset('assets/img/guru.png');
                        @endphp
                        <img id="foto-guru" src="{{ $foto }}" class="avatar-preview rounded-circle shadow-sm" alt="Avatar" onerror="this.src='/assets/img/guru.png'" style="width: 130px; height: 130px; object-fit: cover; border: 4px solid #f1f5f9;">
                    </div>
                    
                    <h5 class="fw-bold mb-1 text-dark" id="display-nama">{{ $guru->name }}</h5>
                    <p class="text-muted small mb-2"><i class="bi bi-hash"></i> NIP: {{ $guru->nip ?: '-' }}</p>
                    
                    <div class="d-flex justify-content-center gap-1 mb-3">
                        <span class="badge bg-primary bg-opacity-10 text-primary border px-3 py-1.5 rounded-pill">
                            {{ \App\Http\Controllers\Master\TeacherController::JABATAN_LEVELS[$guru->level] ?? ($guru->level ?: 'Guru Mata Pelajaran') }}
                        </span>
                        @if ($guru->classroom)
                            <span class="badge bg-info bg-opacity-10 text-info border px-3 py-1.5 rounded-pill">
                                Wali {{ $guru->classroom->name }}
                            </span>
                        @endif
                    </div>

                    <!-- Signature Box -->
                    <div class="border-top pt-3 text-start">
                        <label class="form-label small fw-bold text-muted text-uppercase tracking-wider mb-2">Tanda Tangan Digital</label>
                        <div class="signature-container p-2 border rounded-3 bg-light text-center mb-2">
                            <canvas id="sig-canvas" height="150" style="width: 100%; border: 1px dashed #cbd5e1; border-radius: 8px; background: #fff; cursor: crosshair;"></canvas>
                            @if ($guru->signature)
                                <div class="mt-2 text-center" id="saved-sig-preview">
                                    <span class="text-muted small d-block mb-1">Tanda tangan saat ini:</span>
                                    <img src="{{ asset($guru->signature) }}" alt="TTD" style="max-height: 50px;">
                                </div>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between gap-1">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-clear-sig">
                                <i class="bi bi-eraser me-1"></i> Bersihkan
                            </button>
                            <button type="button" class="btn btn-primary btn-sm fw-bold" id="btn-save-sig">
                                <i class="bi bi-check2-circle me-1"></i> Simpan TTD
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Edit Form -->
            <div class="col-xl-8 col-md-7">
                <div class="card pas-card border-0 shadow-sm mb-4" x-data="{ tab: 'profil' }">
                    <div class="card-header bg-white border-0 p-0">
                        <ul class="nav nav-tabs nav-tabs-premium px-4" id="editTabs" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link" :class="{ 'active': tab === 'profil' }" @click="tab = 'profil'" id="tab-profil-btn" type="button">
                                    <i class="bi bi-person-lines-fill me-1"></i> Data Pribadi
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" :class="{ 'active': tab === 'akun' }" @click="tab = 'akun'" id="tab-akun-btn" type="button">
                                    <i class="bi bi-shield-lock-fill me-1"></i> Akun &amp; Login
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" :class="{ 'active': tab === 'alamat' }" @click="tab = 'alamat'" id="tab-alamat-btn" type="button">
                                    <i class="bi bi-geo-alt-fill me-1"></i> Alamat &amp; Domisili
                                </button>
                            </li>
                        </ul>
                    </div>

                    <form id="formEditGuru" action="{{ route('cbt.admin.master.guru.update', $guru->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="id_guru" value="{{ $guru->id }}">

                        <div class="card-body p-4">
                            <div class="tab-content" id="editTabsContent">
                                <!-- Tab 1: Data Pribadi -->
                                <div class="tab-pane fade" :class="{ 'show active': tab === 'profil' }" x-show="tab === 'profil'" id="tab-profil" role="tabpanel">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="nama_guru" value="{{ $guru->name }}" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">NIP / NUPTK</label>
                                            <input type="text" class="form-control font-monospace" name="nip" value="{{ $guru->nip }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">NUPTK</label>
                                            <input type="text" class="form-control font-monospace" name="nuptk" value="{{ $guru->nuptk }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Kode Guru</label>
                                            <input type="text" class="form-control" name="kode_guru" value="{{ $guru->code }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Email</label>
                                            <input type="email" class="form-control" name="email" value="{{ $guru->email ?? ($guru->user?->email ?? '') }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">No. Handphone / WA</label>
                                            <input type="text" class="form-control font-monospace" name="no_hp" value="{{ $guru->phone }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Jenis Kelamin</label>
                                            <select class="form-select" name="jenis_kelamin">
                                                <option value="">-- Pilih --</option>
                                                <option value="L" {{ ($guru->gender == 'L' || $guru->gender == 'Laki-laki') ? 'selected' : '' }}>Laki-laki</option>
                                                <option value="P" {{ ($guru->gender == 'P' || $guru->gender == 'Perempuan') ? 'selected' : '' }}>Perempuan</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Agama</label>
                                            <select class="form-select" name="agama">
                                                <option value="">-- Pilih --</option>
                                                @foreach (['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'] as $agm)
                                                    <option value="{{ $agm }}" {{ $guru->religion == $agm ? 'selected' : '' }}>{{ $agm }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Jabatan Fungsional</label>
                                            <select class="form-select" name="level">
                                                @foreach ($levels as $lId => $lName)
                                                    <option value="{{ $lId }}" {{ $guru->level == $lId ? 'selected' : '' }}>{{ $lName }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Wali Kelas</label>
                                            <select class="form-select" name="kelas_wali">
                                                <option value="">-- Bukan Wali Kelas --</option>
                                                @foreach ($kelass as $k)
                                                    <option value="{{ $k->id }}" {{ $guru->classroom_id == $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tab 2: Akun & Login -->
                                <div class="tab-pane fade" :class="{ 'show active': tab === 'akun' }" x-show="tab === 'akun'" id="tab-akun" role="tabpanel">
                                    <div class="alert alert-info border-0 rounded-3 small mb-3">
                                        <i class="bi bi-info-circle-fill me-1"></i> Kelola username dan password akun portal untuk guru ini.
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Username</label>
                                            <input type="text" class="form-control font-monospace" name="username" value="{{ $guru->user?->username ?? '' }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Password Baru</label>
                                            <input type="password" class="form-control font-monospace" name="password" placeholder="Kosongkan jika tidak diganti">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Status Akun</label>
                                            <select class="form-select" name="is_active">
                                                <option value="1" {{ ($guru->is_active ?? true) ? 'selected' : '' }}>Aktif</option>
                                                <option value="0" {{ !($guru->is_active ?? true) ? 'selected' : '' }}>Nonaktif</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tab 3: Alamat & Domisili -->
                                <div class="tab-pane fade" :class="{ 'show active': tab === 'alamat' }" x-show="tab === 'alamat'" id="tab-alamat" role="tabpanel">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">NIK / No. KTP</label>
                                            <input type="text" class="form-control font-monospace" name="nik" value="{{ $guru->nik }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Tempat Lahir</label>
                                            <input type="text" class="form-control" name="tempat_lahir" value="{{ $guru->birth_place }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Tanggal Lahir</label>
                                            <input type="date" class="form-control" name="tgl_lahir" value="{{ $guru->birth_date ? $guru->birth_date->format('Y-m-d') : '' }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Kode Pos</label>
                                            <input type="text" class="form-control font-monospace" name="kode_pos" value="{{ $guru->postal_code }}">
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Alamat Jalan / Tempat Tinggal</label>
                                            <textarea class="form-control" name="alamat_jalan" rows="2">{{ $guru->address }}</textarea>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Kecamatan</label>
                                            <input type="text" class="form-control" name="kecamatan" value="{{ $guru->district }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Kabupaten / Kota</label>
                                            <input type="text" class="form-control" name="kabupaten" value="{{ $guru->city }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Provinsi</label>
                                            <input type="text" class="form-control" name="provinsi" value="{{ $guru->province }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                                <a href="{{ route('cbt.admin.master.guru.index') }}" class="btn btn-outline-secondary px-3">
                                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Guru
                                </a>
                                <button type="submit" class="btn btn-primary px-4 fw-bold">
                                    <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

@endsection

@push('scripts')
<script>
    // Signature Pad simple implementation
    const canvas = document.getElementById('sig-canvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        let isDrawing = false;
        let lastX = 0, lastY = 0;

        function resizeCanvas() {
            const rect = canvas.getBoundingClientRect();
            canvas.width = rect.width;
            canvas.height = 150;
            ctx.lineWidth = 2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#000000';
        }
        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        canvas.addEventListener('mousedown', (e) => {
            isDrawing = true;
            [lastX, lastY] = [e.offsetX, e.offsetY];
        });
        canvas.addEventListener('mousemove', (e) => {
            if (!isDrawing) return;
            ctx.beginPath();
            ctx.moveTo(lastX, lastY);
            ctx.lineTo(e.offsetX, e.offsetY);
            ctx.stroke();
            [lastX, lastY] = [e.offsetX, e.offsetY];
        });
        canvas.addEventListener('mouseup', () => isDrawing = false);
        canvas.addEventListener('mouseout', () => isDrawing = false);

        $('#btn-clear-sig').on('click', function () {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        });

        $('#btn-save-sig').on('click', function () {
            const dataUrl = canvas.toDataURL('image/png');
            $.ajax({
                url: '{{ route('cbt.admin.master.guru.save_signature') }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    id_guru: {{ $guru->id }},
                    image: dataUrl
                },
                dataType: 'json',
                success: function (res) {
                    if (res.status) {
                        Swal.fire('Berhasil!', res.message || 'Tanda tangan digital berhasil disimpan.', 'success');
                    } else {
                        Swal.fire('Gagal!', res.message || 'Gagal menyimpan tanda tangan.', 'error');
                    }
                },
                error: function () {
                    Swal.fire('Error!', 'Terjadi kesalahan sistem.', 'error');
                }
            });
        });
    }
</script>
@endpush
