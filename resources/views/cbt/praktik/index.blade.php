@extends('layouts.cbt_admin')

@section('title', 'Manajemen Ujian Praktik')
@section('page-title', 'Manajemen Ujian Praktik')
@section('page-icon', 'ri-computer-line')
@section('page-subtitle', 'Penilaian berbasis rubrik kompetensi, multi-penilai, dan observasi langsung')

@section('page-actions')
    <div class="flex flex-wrap items-center gap-2">
        <x-admin::button variant="secondary" size="sm" icon="ri ri-refresh-line" onclick="location.reload()">
            Reload
        </x-admin::button>
        <x-admin::button variant="primary" size="sm" icon="ri ri-add-line" @click="$store.modals.show('#modalTambahPraktik')">
            Buat Praktik Baru
        </x-admin::button>
    </div>
@endsection

@section('content')
@php
    $inpSm = 'w-full rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs text-ink-strong placeholder:text-ink-muted shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20';
    $lbl = 'mb-1 block text-xs font-semibold text-ink-muted';
@endphp

<div class="fade-in-up">

    {{-- ── Card Filter & Tabel Utama Ujian Praktik ─────────────────────────── --}}
    <x-admin::card title="Daftar Ujian Praktik" icon="ri ri-computer-line" class="mb-5 overflow-hidden" padding="p-0">
        <x-slot:actions>
            <form method="GET" action="{{ route('cbt.praktik.index') }}" class="flex flex-wrap items-center gap-2">
                <div class="relative w-full sm:w-56">
                    <i class="ri ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-ink-muted text-xs pointer-events-none" aria-hidden="true"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           class="{{ $inpSm }} h-[34px] pl-8"
                           placeholder="Cari judul praktik..."
                           aria-label="Cari judul praktik">
                </div>
                <select name="status"
                        class="h-[34px] w-auto min-w-[130px] rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong shadow-xs transition cursor-pointer focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                        onchange="this.form.submit()"
                        aria-label="Filter status">
                    <option value="">Semua Status</option>
                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="selesai" {{ request('status') == 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-filter-3-line">Filter</x-admin::button>
                @if(request()->anyFilled(['search', 'status']))
                    <x-admin::button variant="ghost" size="sm" icon="ri ri-close-circle-line" href="{{ route('cbt.praktik.index') }}" title="Reset Filter">
                        Reset
                    </x-admin::button>
                @endif
            </form>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-sm">
                <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-2.5 text-center font-semibold">No.</th>
                        <th scope="col" class="px-4 py-2.5 text-left font-semibold">Judul &amp; Mata Pelajaran</th>
                        <th scope="col" class="w-[150px] px-4 py-2.5 text-center font-semibold">Kelas Target</th>
                        <th scope="col" class="w-[180px] px-4 py-2.5 text-left font-semibold">Penyusun / Guru</th>
                        <th scope="col" class="w-[130px] px-4 py-2.5 text-center font-semibold">Status</th>
                        <th scope="col" class="w-[230px] px-4 py-2.5 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse($praktiks as $index => $p)
                        @php
                            $statusVariant = match($p->status) {
                                'aktif' => 'success',
                                'selesai' => 'info',
                                default => 'secondary'
                            };
                            $statusIcon = match($p->status) {
                                'aktif' => 'ri-play-circle-fill',
                                'selesai' => 'ri-checkbox-circle-fill',
                                default => 'ri-pause-circle-fill'
                            };
                            $badgeLabel = match($p->status) {
                                'aktif' => 'Aktif Berjalan',
                                'selesai' => 'Selesai',
                                default => 'Draft'
                            };
                        @endphp
                        <tr class="align-middle transition hover:bg-surface-muted">
                            <td class="px-4 py-3 text-center font-mono text-xs text-ink-muted">
                                #{{ str_pad($praktiks->firstItem() + $index, 2, '0', STR_PAD_LEFT) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="mb-1 font-semibold text-ink-strong">{{ $p->judul }}</div>
                                <x-admin::badge variant="primary" size="xs" icon="ri-bookmark-line">
                                    {{ $p->mapel->name ?? '-' }}
                                </x-admin::badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($p->kelas)
                                    <x-admin::badge variant="secondary">{{ $p->kelas->name }}</x-admin::badge>
                                @else
                                    <span class="text-xs text-ink-muted">Semua Kelas</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink">
                                    <i class="ri ri-user-line text-ink-muted" aria-hidden="true"></i>
                                    {{ $p->creator->name ?? 'Admin' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-admin::badge :variant="$statusVariant" :icon="$statusIcon">
                                    {{ $badgeLabel }}
                                </x-admin::badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5" role="group">
                                    @if($p->status === 'draft')
                                        <x-admin::button variant="success" size="xs" icon="ri ri-play-circle-line"
                                            onclick="aktivasiPraktik({{ $p->id }})" title="Aktifkan Ujian Praktik">
                                            Aktifkan
                                        </x-admin::button>
                                    @endif
                                    <x-admin::button variant="outline" size="xs" icon="ri ri-computer-line"
                                        href="{{ route('cbt.praktik.monitor', $p->id) }}" title="Live Monitor Ujian Praktik">
                                        Monitor
                                    </x-admin::button>
                                    <x-admin::button variant="info" size="xs" icon="ri ri-clipboard-line"
                                        href="{{ route('cbt.praktik.hasil.index', ['id' => $p->id, 'view' => 'html']) }}" title="Hasil & Penilaian Siswa">
                                        Nilai
                                    </x-admin::button>
                                    <button type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border text-[0.82rem] cursor-pointer no-underline transition duration-150 hover:-translate-y-px hover:text-white hover:shadow-[0_2px_6px_rgb(15_23_42_/_0.12)] active:scale-95 disabled:pointer-events-none disabled:opacity-40 border-[color-mix(in_srgb,#dc2626_22%,transparent)] bg-[color-mix(in_srgb,#dc2626_12%,transparent)] text-[#dc2626] hover:border-[#dc2626] hover:bg-[#dc2626]"
                                            onclick="hapusPraktik({{ $p->id }}, '{{ addslashes($p->judul) }}')"
                                            title="Hapus Praktik"
                                            aria-label="Hapus {{ $p->judul }}">
                                        <i class="ri ri-delete-bin-line" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <x-admin::empty-state icon="ri-computer-line"
                                    title="Belum Ada Ujian Praktik"
                                    text="Belum ada ujian praktik yang terdaftar. Klik 'Buat Praktik Baru' untuk memulai."
                                    size="sm" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($praktiks->hasPages())
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-muted px-4 py-3">
                <div class="text-xs font-semibold text-ink-muted">
                    Menampilkan <strong class="text-ink-strong">{{ $praktiks->firstItem() }}–{{ $praktiks->lastItem() }}</strong>
                    dari <strong class="text-ink-strong">{{ $praktiks->total() }}</strong> entri
                </div>
                <div>
                    {{ $praktiks->links() }}
                </div>
            </div>
        @endif
    </x-admin::card>

</div>

{{-- ── Modal Buat Ujian Praktik Baru ────────────────────────────────────────── --}}
<x-admin::modal id="modalTambahPraktik" title="Buat Ujian Praktik Baru" header-icon="ri ri-add-line" size="modal-lg">
    <form id="formTambahPraktik">
        @csrf
        <div class="grid grid-cols-1 gap-3.5 p-1 md:grid-cols-12">
            <div class="md:col-span-8">
                <label for="praktik_judul" class="{{ $lbl }}">Judul Ujian Praktik <span class="text-rose-600">*</span></label>
                <input id="praktik_judul" type="text" name="judul" class="{{ $inpSm }}" placeholder="Contoh: Ujian Praktik Fisika Listrik Dinamis" required>
            </div>
            <div class="md:col-span-4">
                <label for="praktik_jenis" class="{{ $lbl }}">Jenis Praktik</label>
                <select id="praktik_jenis" name="jenis" class="{{ $inpSm }} cursor-pointer">
                    <option value="observasi">Observasi Langsung</option>
                    <option value="portofolio">Portofolio / Karya</option>
                    <option value="p5">Projek P5</option>
                </select>
            </div>
            <div class="md:col-span-6">
                <label for="praktik_mapel" class="{{ $lbl }}">Mata Pelajaran <span class="text-rose-600">*</span></label>
                <select id="praktik_mapel" name="mapel_id" class="{{ $inpSm }} cursor-pointer" required>
                    <option value="">-- Pilih Mata Pelajaran --</option>
                    @foreach($subjects ?? [] as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-6">
                <label for="praktik_kelas" class="{{ $lbl }}">Kelas Sasaran</label>
                <select id="praktik_kelas" name="kelas_id" class="{{ $inpSm }} cursor-pointer">
                    <option value="">Semua Kelas</option>
                    @foreach($classrooms ?? [] as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }} (Kelas {{ $cls->level }})</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-12">
                <label for="praktik_deskripsi" class="{{ $lbl }}">Deskripsi / Petunjuk Praktik</label>
                <textarea id="praktik_deskripsi" name="deskripsi" class="{{ $inpSm }}" rows="3" placeholder="Tuliskan petunjuk teknis atau kriteria kelulusan..."></textarea>
            </div>
        </div>
    </form>

    <x-slot:footer>
        <x-admin::button type="button" variant="secondary" size="sm" @click="$store.modals.hide()">Batal</x-admin::button>
        <x-admin::button type="submit" form="formTambahPraktik" id="btnSubmitPraktik" variant="primary" size="sm" icon="ri ri-save-line">
            Simpan Ujian Praktik
        </x-admin::button>
    </x-slot:footer>
</x-admin::modal>
@endsection

@push('scripts')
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
            btn.innerHTML = '<i class="ri ri-save-line"></i> Simpan Ujian Praktik';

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
            btn.innerHTML = '<i class="ri ri-save-line"></i> Simpan Ujian Praktik';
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
