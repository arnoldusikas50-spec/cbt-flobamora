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
@php
    $inpSm = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnWarn = $btnBase.' bg-amber-500 px-2.5 py-1.5 text-white shadow-sm hover:bg-amber-600 focus-visible:ring-amber-400';
    $btnGhost = $btnBase.' border border-slate-300 bg-white px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
    $btnSoft = $btnBase.' border border-primary-500/40 bg-white px-2.5 py-1.5 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $rowBase = 'inline-flex items-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $rowSuccess = $rowBase.' bg-emerald-600 px-2 py-1 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $rowSoft = $rowBase.' border border-primary-500/40 bg-white px-2 py-1 text-primary-600 hover:bg-primary-50 focus-visible:ring-primary-500';
    $rowSky = $rowBase.' bg-sky-600 px-2 py-1 text-white shadow-sm hover:bg-sky-700 focus-visible:ring-sky-500';
    $rowDanger = $rowBase.' border border-red-300 bg-white px-2 py-1 text-red-600 hover:bg-red-600 hover:text-white focus-visible:ring-red-400';
    $modalOverlay = 'fixed inset-0 z-[1055] flex items-start justify-center overflow-y-auto bg-slate-900/55 p-4 backdrop-blur-sm sm:items-center';
    $modalPanel = 'w-full overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl';
    $modalClose = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white/80 transition hover:bg-white/20 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60';
    $modalFoot = 'flex flex-wrap items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/70 px-4 py-3';
@endphp

<!-- Header & Quick Actions -->
<x-admin::card class="mb-3" padding="p-0">
    <div class="px-3 py-2">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full bg-primary-600 px-2.5 py-1 text-xs font-semibold text-white">
                    <i class="bi bi-info-circle"></i> Ujian Praktik:
                </span>
                <span class="text-xs text-slate-600">Penilaian berbasis rubrik kompetensi, multi-penilai, dan observasi langsung.</span>
            </div>
            <div class="ml-auto flex items-center gap-2">
                <button type="button" onclick="location.reload()" class="{{ $btnWarn }}">
                    <i class="bi bi-arrow-repeat"></i> Reload
                </button>
                <button type="button" class="{{ $btnPrimary }}" @click="$store.modals.open = '#modalTambahPraktik'">
                    <i class="bi bi-plus-lg"></i> Buat Praktik Baru
                </button>
            </div>
        </div>
    </div>
</x-admin::card>

<!-- Card Filter & Tabel Utama Ujian Praktik -->
<x-admin::card class="mb-4" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3 font-semibold">
        <h5 class="flex items-center gap-2 text-base font-bold text-primary-700">
            <i class="bi bi-laptop"></i>
            <span>Daftar Ujian Praktik</span>
        </h5>

        <form method="GET" action="{{ route('cbt.praktik.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="relative" style="width: 220px;">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-slate-400"><i class="bi bi-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" class="{{ $inpSm }} pl-8" placeholder="Cari judul praktik...">
            </div>
            <select name="status" class="{{ $inpSm }} w-[130px]" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
            <button type="submit" class="{{ $btnSoft }}">Filter</button>
            @if(request()->anyFilled(['search', 'status']))
                <a href="{{ route('cbt.praktik.index') }}" class="{{ $btnGhost }}" title="Reset">
                    <i class="bi bi-x-circle"></i>
                </a>
            @endif
        </form>
    </div>

    <div class="p-0">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-600">
                    <tr>
                        <th style="width: 45px" class="px-3 py-2 text-center font-semibold">No.</th>
                        <th class="px-3 py-2 text-left font-semibold">Judul &amp; Mata Pelajaran</th>
                        <th style="width: 140px" class="px-3 py-2 text-center font-semibold">Kelas Target</th>
                        <th style="width: 160px" class="px-3 py-2 text-left font-semibold">Penyusun / Guru</th>
                        <th style="width: 110px" class="px-3 py-2 text-center font-semibold">Status</th>
                        <th style="width: 180px" class="px-3 py-2 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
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
                        <tr class="align-middle transition hover:bg-slate-50/70">
                            <td class="px-3 py-2 text-center font-bold text-slate-500">{{ $praktiks->firstItem() + $index }}</td>
                            <td class="px-3 py-2">
                                <div class="mb-0.5 text-sm font-bold text-slate-800">{{ $p->judul }}</div>
                                <span class="{{ $badgePill }} mr-1 border-primary-500/30 bg-primary-50 text-primary-700">
                                    <i class="bi bi-journal-bookmark"></i>{{ $p->mapel->name ?? '-' }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center">
                                @if($p->kelas)
                                    <span class="{{ $badgePill }} border-slate-300 bg-slate-100 text-slate-600">{{ $p->kelas->name }}</span>
                                @else
                                    <span class="text-xs text-slate-500">Semua Kelas</span>
                                @endif
                            </td>
                            <td class="px-3 py-2">
                                <span class="text-xs font-bold text-slate-700">
                                    <i class="bi bi-person"></i>{{ $p->creator->name ?? 'Admin' }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <span class="{{ $badgeClass }} inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-center">
                                <div class="inline-flex items-center gap-1" role="group">
                                    @if($p->status === 'draft')
                                        <button type="button" class="{{ $rowSuccess }}" onclick="aktivasiPraktik({{ $p->id }})" title="Aktifkan Ujian Praktik">
                                            <i class="bi bi-play-circle"></i> Aktifkan
                                        </button>
                                    @endif
                                    <a href="{{ route('cbt.praktik.monitor', $p->id) }}" class="{{ $rowSoft }}" title="Live Monitor Ujian Praktik">
                                        <i class="bi bi-display"></i> Monitor
                                    </a>
                                    <a href="{{ route('cbt.praktik.hasil.index', ['id' => $p->id, 'view' => 'html']) }}" class="{{ $rowSky }}" title="Hasil & Penilaian Siswa">
                                        <i class="bi bi-clipboard2-check"></i> Nilai
                                    </a>
                                    <button type="button" class="{{ $rowDanger }}" onclick="hapusPraktik({{ $p->id }}, '{{ addslashes($p->judul) }}')" title="Hapus Praktik">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-4 text-center text-slate-400">
                                <i class="bi bi-laptop mb-1 block text-[2.5rem] text-slate-300"></i>
                                Belum ada ujian praktik yang terdaftar. Klik "Buat Praktik Baru" untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($praktiks->hasPages())
        <div class="flex justify-end border-t border-slate-100 bg-white px-4 py-2">
            {{ $praktiks->links() }}
        </div>
        @endif
    </div>
</x-admin::card>

<!-- Modal Buat Ujian Praktik Baru -->
<div id="modalTambahPraktik" role="dialog" aria-modal="true" x-show="$store.modals.open === '#modalTambahPraktik'" x-cloak x-transition.opacity class="{{ $modalOverlay }}" @click.self="$store.modals.hide()" tabindex="-1" aria-labelledby="modalTambahPraktikLabel">
    <div class="{{ $modalPanel }} my-8 max-w-[760px]">
        <div class="flex items-start justify-between gap-3 bg-primary-600 px-4 py-3 text-white">
            <h5 class="flex items-center gap-2 text-sm font-bold text-white" id="modalTambahPraktikLabel"><i class="bi bi-plus-lg"></i> Buat Ujian Praktik Baru</h5>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="formTambahPraktik">
            @csrf
            <div class="p-4">
                <div class="grid grid-cols-12 gap-x-4">
                    <div class="col-span-12 mb-3 md:col-span-8">
                        <label class="{{ $lbl }}">Judul Ujian Praktik <span class="text-red-600">*</span></label>
                        <input type="text" name="judul" class="{{ $inpSm }}" placeholder="Contoh: Ujian Praktik Fisika Listrik Dinamis" required>
                    </div>
                    <div class="col-span-12 mb-3 md:col-span-4">
                        <label class="{{ $lbl }}">Jenis Praktik</label>
                        <select name="jenis" class="{{ $inpSm }}">
                            <option value="observasi">Observasi Langsung</option>
                            <option value="portofolio">Portofolio / Karya</option>
                            <option value="p5">Projek P5</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-x-4">
                    <div class="col-span-12 mb-3 md:col-span-6">
                        <label class="{{ $lbl }}">Mata Pelajaran <span class="text-red-600">*</span></label>
                        <select name="mapel_id" class="{{ $inpSm }}" required>
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach($subjects ?? [] as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-12 mb-3 md:col-span-6">
                        <label class="{{ $lbl }}">Kelas Sasaran</label>
                        <select name="kelas_id" class="{{ $inpSm }}">
                            <option value="">Semua Kelas</option>
                            @foreach($classrooms ?? [] as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }} (Kelas {{ $cls->level }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="{{ $lbl }}">Deskripsi / Petunjuk Praktik</label>
                    <textarea name="deskripsi" class="{{ $inpSm }}" rows="3" placeholder="Tuliskan petunjuk teknis atau kriteria kelulusan..."></textarea>
                </div>
            </div>
            <div class="{{ $modalFoot }}">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                <button type="submit" id="btnSubmitPraktik" class="{{ $btnPrimary }}">
                    <i class="bi bi-save"></i> Simpan Ujian Praktik
                </button>
            </div>
        </form>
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
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyimpan...';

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
            btn.innerHTML = '<i class="bi bi-save"></i> Simpan Ujian Praktik';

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
            btn.innerHTML = '<i class="bi bi-save"></i> Simpan Ujian Praktik';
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
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ status: 'aktif' })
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
