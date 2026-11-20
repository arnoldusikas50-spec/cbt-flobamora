@extends('layouts.cbt_admin')

@section('title', 'Cleanup File Media Bank Soal')
@section('page-title', 'Cleanup File Media')
@section('page-icon', 'bi-trash3')
@section('page-subtitle', 'Pindai dan bersihkan file gambar dan audio yatim yang tidak terpakai di database soal')

@section('content')
<div class="fade-in-up" x-data>

    <x-admin::card class="mb-4 border-danger" padding="p-0">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold bg-slate-50 border-b py-3 px-4 flex flex-wrap items-center justify-between gap-3">
            <h5 class="font-bold text-slate-800 text-sm mb-0 flex items-center gap-2">
                <i class="bi bi-trash3 text-danger text-base"></i>
                Pembersihan File Media Yatim (Orphaned Files)
            </h5>
            <div class="flex items-center gap-2">
                <a href="{{ route('cbt.admin.bank_soal') }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 no-underline shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
                    <i class="bi bi-arrow-left"></i> Kembali ke Bank Soal
                </a>
            </div>
        </div>

        <div class="p-4 p-4 text-xs">
            {{-- Alert Peringatan --}}
            <div class="mb-4 flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 shadow-sm">
                <i class="bi bi-exclamation-triangle-fill mt-0.5 shrink-0 text-2xl text-amber-600"></i>
                <div>
                    <h6 class="mb-1 text-xs font-bold text-amber-900">Perhatian Penting!</h6>
                    <p class="mb-0 text-xs leading-relaxed text-amber-800">
                        Fitur ini memindai direktori penyimpanan gambar dan audio soal lalu mendeteksi file yang sudah tidak terikat pada isi butir, opsi, kisi-kisi kartu soal, maupun jawaban siswa di database.
                        Saat menghapus, server memindai ulang dan hanya membuang berkas yang masih berstatus yatim, jadi file yang baru saja dipakai tidak akan ikut terhapus.
                        File yang dihapus akan terhapus secara permanen dari server.
                    </p>
                </div>
            </div>

            {{-- Summary Stats Bar --}}
            <div class="flex flex-wrap items-center justify-between gap-4 p-3 bg-slate-50 rounded-lg border mb-4">
                <div class="flex gap-6">
                    <div class="border-s-4 border-amber-500 ps-3">
                        <span class="text-slate-500 text-[0.7rem] uppercase font-bold block">File Tidak Terpakai</span>
                        <h4 class="font-bold text-slate-800 text-base mb-0">{{ count($orphanedFiles ?? []) }} File</h4>
                    </div>
                    <div class="border-s-4 border-primary-500 ps-3">
                        <span class="text-slate-500 text-[0.7rem] uppercase font-bold block">Total Ukuran Penyimpanan</span>
                        <h4 class="font-bold text-primary-700 text-base mb-0">
                            {{ round(($totalOrphanSize ?? 0) / 1024, 2) }} KB
                        </h4>
                    </div>
                    <div class="border-s-4 border-emerald-500 ps-3">
                        <span class="text-slate-500 text-[0.7rem] uppercase font-bold block">Berkas Aktif Terpakai</span>
                        <h4 class="font-bold text-emerald-700 text-base mb-0">{{ $jumlahTerpakai ?? 0 }} Berkas</h4>
                    </div>
                </div>

                <div>
                    @if(count($orphanedFiles ?? []) > 0)
                        <button type="button" id="btnHapusSampah"
                                class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 disabled:opacity-60"
                                @click="hapusSemuaSampah()">
                            <i class="bi bi-trash-fill"></i> Hapus Semua File Yatim
                        </button>
                    @else
                        <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-500" disabled>
                            <i class="bi bi-check-circle me-1"></i> Tidak Ada File Sampah
                        </button>
                    @endif
                </div>
            </div>

            {{-- Table List Files --}}
            <div class="overflow-x-auto">
                <table class="w-full border-collapse align-middle text-xs">
                    <thead class="border-b border-slate-200 bg-slate-100 font-bold text-slate-700">
                        <tr>
                            <th class="w-[40px] p-2 text-center">No.</th>
                            <th>Nama Path File</th>
                            <th class="w-[120px]">Ukuran</th>
                            <th class="w-[160px]">Waktu Modifikasi</th>
                            <th class="w-[100px] text-center">Preview</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orphanedFiles ?? [] as $idx => $f)
                            @php
                                // Audio tidak punya pratinjau gambar; tampilkan tautan berikon supaya
                                // bukan ikon "gambar rusak" yang muncul di barisnya.
                                $isAudio = (bool) preg_match('#\.(mp3|wav|ogg|m4a|aac|weba|webm|flac)$#i', $f['path']);
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="text-center text-slate-500 font-semibold">{{ $idx + 1 }}</td>
                                <td class="font-mono text-[0.75rem] text-slate-800">{{ $f['path'] }}</td>
                                <td>{{ round($f['size'] / 1024, 2) }} KB</td>
                                <td class="text-slate-600">{{ $f['last_modified'] }}</td>
                                <td class="text-center">
                                    <a href="{{ $f['url'] }}" target="_blank" class="inline-block p-1 border rounded bg-white hover:border-primary-400">
                                        @if ($isAudio)
                                            <i class="bi bi-file-earmark-music text-lg text-slate-600"></i>
                                        @else
                                            <img src="{{ $f['url'] }}" class="h-8 max-w-[60px] object-contain" alt="Preview">
                                        @endif
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-8 text-slate-400">
                                    <i class="bi bi-shield-check text-4xl text-emerald-500 block mb-2"></i>
                                    <span class="font-semibold text-slate-600">Direktori Bersih!</span>
                                    <p class="text-[0.72rem] text-slate-400 mb-0">Semua file media yang tersimpan saat ini digunakan secara aktif dalam butir soal.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    </x-admin::card>

</div>
@endsection

@push('scripts')
<script>
    function hapusSemuaSampah() {
        const paths = @json(array_column($orphanedFiles ?? [], 'path'));
        if (paths.length === 0) return;

        const tombol = document.getElementById('btnHapusSampah');

        Swal.fire({
            title: `Hapus ${paths.length} File Media?`,
            text: 'File yang dihapus tidak dapat dipulihkan kembali.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus Sekarang',
            cancelButtonText: 'Batal'
        }).then(res => {
            if (res.isConfirmed) {
                if (tombol) { tombol.disabled = true; }
                Swal.fire({ title: 'Menghapus File...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

                fetch('{{ route('cbt.question_banks.cleanup.do') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ paths: paths })
                })
                .then(r => r.json().then(data => ({ ok: r.ok, data })))
                .then(({ ok, data }) => {
                    if (tombol) { tombol.disabled = false; }

                    if (!ok || !data.success) {
                        const pesan = data.message
                            || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal menghapus file.');
                        Swal.fire('Gagal', pesan, 'error');
                        return;
                    }

                    const sebagian = (data.ditolak || []).length > 0;
                    Swal.fire({
                        icon: sebagian ? 'warning' : 'success',
                        title: sebagian ? 'Sebagian Dihapus' : 'Pembersihan Selesai',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    })
                        .then(() => location.reload());
                })
                .catch(() => {
                    if (tombol) { tombol.disabled = false; }
                    Swal.fire('Error', 'Gagal berkomunikasi dengan server.', 'error');
                });
            }
        });
    }
</script>
@endpush
