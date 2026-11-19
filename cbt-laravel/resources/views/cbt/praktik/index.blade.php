@extends('layouts.cbt_admin')

@section('title', 'Manajemen Ujian Praktik')
@section('page-title', 'Manajemen Ujian Praktik')
@section('page-icon', 'bi-laptop')

@section('styles')
<link rel="stylesheet" href="{{ asset('assets/plugins/sweetalert2/sweetalert2.min.css') }}">
<style>
    .status-badge-draft { background: #64748b; color: white; }
    .status-badge-aktif { background: #16a34a; color: white; }
    .status-badge-selesai { background: #0284c7; color: white; }
</style>
@endsection

@section('content')
<!-- Header & Quick Actions -->
<div class="card card-outline card-primary shadow-sm rounded-xl mb-3 border border-slate-200">
    <div class="card-body py-2 px-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="badge bg-primary text-white py-1 px-2.5 rounded-full text-xs">
                    <i class="bi bi-info-circle me-1"></i> Ujian Praktik:
                </span>
                <span class="text-xs text-slate-600">Penilaian berbasis rubrik kompetensi, multi-penilai, dan observasi langsung.</span>
            </div>
            <div class="flex items-center gap-2 ms-auto">
                <button type="button" onclick="location.reload()" class="btn btn-warning btn-sm rounded-lg shadow-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Reload
                </button>
                <button type="button" class="btn btn-primary btn-sm rounded-lg shadow-sm" @click="$store.modals.open = '#modalTambahPraktik'">
                    <i class="bi bi-plus-lg me-1"></i> Buat Praktik Baru
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Card Filter & Tabel Utama Ujian Praktik -->
<div class="card card-primary card-outline shadow-sm rounded-xl mb-4 border border-slate-200">
    <div class="card-header bg-white border-b border-slate-100 py-3 px-4 flex flex-wrap items-center justify-between gap-2">
        <h5 class="card-title font-bold text-primary mb-0 flex items-center gap-2" style="font-size: 1.05rem;">
            <i class="bi bi-laptop"></i>
            <span>Daftar Ujian Praktik</span>
        </h5>

        <form method="GET" action="{{ route('cbt.praktik.index') }}" class="flex gap-2 flex-wrap items-center">
            <div class="input-group input-group-sm" style="width: 220px;">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari judul praktik...">
            </div>
            <select name="status" class="form-select form-select-sm" style="width: 130px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary rounded-lg px-2">Filter</button>
            @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('cbt.praktik.index') }}" class="btn btn-sm btn-outline-secondary rounded-lg px-2" title="Reset">
                    <i class="bi bi-x-circle"></i>
                </a>
            @endif
        </form>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover table-sm align-middle mb-0">
                <thead class="bg-light text-slate-700 uppercase font-semibold" style="font-size: 0.75rem;">
                    <tr>
                        <th style="width: 45px" class="text-center">No.</th>
                        <th>Judul & Mata Pelajaran</th>
                        <th style="width: 140px" class="text-center">Kelas Target</th>
                        <th style="width: 160px">Penyusun / Guru</th>
                        <th style="width: 110px" class="text-center">Status</th>
                        <th style="width: 180px" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($praktiks as $index => $p)
                        @php
                            $badgeClass = match($p->status) {
                                'aktif' => 'status-badge-aktif',
                                'selesai' => 'status-badge-selesai',
                                default => 'status-badge-draft'
                            };
                            $badgeLabel = match($p->status) {
                                'aktif' => 'Aktif Berjalan',
                                'selesai' => 'Selesai',
                                default => 'Draft'
                            };
                        @endphp
                        <tr>
                            <td class="text-center font-bold text-slate-500">{{ $praktiks->firstItem() + $index }}</td>
                            <td>
                                <div class="font-bold text-slate-800 text-sm mb-0.5">{{ $p->judul }}</div>
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 me-1 text-xs">
                                    <i class="bi bi-journal-bookmark me-1"></i>{{ $p->mapel->name ?? '-' }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($p->kelas)
                                    <span class="badge bg-secondary">{{ $p->kelas->name }}</span>
                                @else
                                    <span class="text-muted text-xs">Semua Kelas</span>
                                @endif
                            </td>
                            <td>
                                <span class="text-xs font-bold text-slate-700">
                                    <i class="bi bi-person me-1"></i>{{ $p->creator->name ?? 'Admin' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $badgeClass }} py-1 px-2.5 rounded-full text-xs">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm" role="group">
                                    @if($p->status === 'draft')
                                        <button type="button" class="btn btn-success btn-sm" onclick="aktivasiPraktik({{ $p->id }})" title="Aktifkan Ujian Praktik">
                                            <i class="bi bi-play-circle me-1"></i> Aktifkan
                                        </button>
                                    @endif
                                    <a href="{{ route('cbt.praktik.monitor', $p->id) }}" class="btn btn-outline-primary btn-sm" title="Live Monitor Ujian Praktik">
                                        <i class="bi bi-display"></i> Monitor
                                    </a>
                                    <a href="{{ route('cbt.praktik.hasil.index', ['id' => $p->id, 'view' => 'html']) }}" class="btn btn-info btn-sm text-white" title="Hasil & Penilaian Siswa">
                                        <i class="bi bi-clipboard2-check"></i> Nilai
                                    </a>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="hapusPraktik({{ $p->id }}, '{{ addslashes($p->judul) }}')" title="Hapus Praktik">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-slate-400 py-4">
                                <i class="bi bi-laptop text-[2.5rem] block mb-1 text-slate-300"></i>
                                Belum ada ujian praktik yang terdaftar. Klik "Buat Praktik Baru" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($praktiks->hasPages())
        <div class="card-footer bg-white border-t border-slate-100 py-2">
            <div class="float-end">
                {{ $praktiks->links() }}
            </div>
        </div>
        @endif
    </div>
</div>

<!-- Modal Buat Ujian Praktik Baru -->
<div class="modal" id="modalTambahPraktik" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalTambahPraktik'" x-cloak x-transition.opacity :class="$store.modals.open === '#modalTambahPraktik' ? 'show' : ''" @click.self="$store.modals.hide()" tabindex="-1" aria-labelledby="modalTambahPraktikLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTambahPraktikLabel"><i class="bi bi-plus-lg me-1"></i> Buat Ujian Praktik Baru</h5>
                <button type="button" class="btn-close btn-close-white" @click="$store.modals.hide()" aria-label="Close"></button>
            </div>
            <form id="formTambahPraktik">
                @csrf
                <div class="modal-body">
                    <div class="grid grid-cols-12 gap-x-4">
                        <div class="md:col-span-8 mb-3">
                            <label class="form-label font-bold text-sm">Judul Ujian Praktik <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control form-control-sm" placeholder="Contoh: Ujian Praktik Fisika Listrik Dinamis" required>
                        </div>
                        <div class="md:col-span-4 mb-3">
                            <label class="form-label font-bold text-sm">Jenis Praktik</label>
                            <select name="jenis" class="form-select form-select-sm">
                                <option value="observasi">Observasi Langsung</option>
                                <option value="portofolio">Portofolio / Karya</option>
                                <option value="p5">Projek P5</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-12 gap-x-4">
                        <div class="md:col-span-6 mb-3">
                            <label class="form-label font-bold text-sm">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="mapel_id" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                @foreach($subjects ?? [] as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-6 mb-3">
                            <label class="form-label font-bold text-sm">Kelas Sasaran</label>
                            <select name="kelas_id" class="form-select form-select-sm">
                                <option value="">Semua Kelas</option>
                                @foreach($classrooms ?? [] as $cls)
                                    <option value="{{ $cls->id }}">{{ $cls->name }} (Kelas {{ $cls->level }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-bold text-sm">Deskripsi / Petunjuk Praktik</label>
                        <textarea name="deskripsi" class="form-control form-control-sm" rows="3" placeholder="Tuliskan petunjuk teknis atau kriteria kelulusan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" id="btnSubmitPraktik" class="btn btn-primary btn-sm">
                        <i class="bi bi-save me-1"></i> Simpan Ujian Praktik
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
    document.getElementById('formTambahPraktik').addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitPraktik');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

        const formData = new FormData(this);

        fetch(`{{ route('cbt.praktik.store') }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Ujian Praktik';

            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: data.message || 'Ujian Praktik berhasil dibuat.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => location.reload());
            } else {
                Swal.fire('Validasi Gagal', data.message || 'Gagal menyimpan ujian praktik.', 'error');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Ujian Praktik';
            Swal.fire('Kesalahan', 'Terjadi kesalahan jaringan.', 'error');
        });
    });

    function aktivasiPraktik(id) {
        Swal.fire({
            title: 'Aktifkan Ujian Praktik?',
            text: 'Setelah aktif, siswa dapat dinilai menggunakan rubrik penilaian yang ditentukan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Aktifkan',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            fetch(`{{ url('cbt/praktik') }}/${id}/activate`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Aktif', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            })
            .catch(() => Swal.fire('Kesalahan', 'Terjadi kesalahan sistem.', 'error'));
        });
    }

    function hapusPraktik(id, judul) {
        Swal.fire({
            title: 'Hapus Praktik?',
            text: `Yakin ingin menghapus ujian praktik '${judul}'? Seluruh data rubrik dan penilaian terkait akan ikut terhapus.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (!result.isConfirmed) return;

            fetch(`{{ url('cbt/praktik') }}/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire('Terhapus', data.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', data.message, 'error');
                }
            })
            .catch(() => Swal.fire('Kesalahan', 'Terjadi kesalahan sistem.', 'error'));
        });
    }
</script>
@endpush
