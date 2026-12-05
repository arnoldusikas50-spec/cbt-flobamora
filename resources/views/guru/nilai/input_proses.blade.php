@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Input Nilai Formatif' }}@endsection
@section('page-title'){{ $judul ?? 'Input Nilai Formatif' }}@endsection
@section('page-icon', 'ri-edit-box-line')

@if($namaMapel && $namaKelas)
@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-600">{{ $namaKelas }}</span>
    <small class="text-slate-500">
        <i class="ri ri-calendar-2-line mr-1"></i>{{ $periode['tahun'] > 0 ? 'periode aktif' : 'periode belum dipilih (disimpan sebagai 0)' }}
    </small>
@endsection
@endif

@section('page-actions')
    <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500" id="btnSaveAll">
        <i class="ri ri-upload-cloud-2-line"></i> Simpan Semua
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('content')
<x-admin::card class="mb-4" padding="p-0">
    <div class="p-3">
        <div class="flex items-center gap-3">
            <div class="text-[1.75rem] text-primary-600">
                <i class="ri ri-lightbulb-fill"></i>
            </div>
            <div>
                <h6 class="mb-1 font-bold text-slate-800">Petunjuk Penilaian Formatif (Proses)</h6>
                <small class="text-slate-500">
                    Isikan nilai capaian setiap Tujuan Pembelajaran dengan rentang 0–100. Kosongkan kolom untuk
                    menghapus nilai yang tersimpan. Rerata dihitung ulang oleh server saat disimpan — angka yang
                    tampil di sini hanya panduan, bukan yang ditulis ke buku nilai.
                </small>
            </div>
        </div>
    </div>
</x-admin::card>

@if($listTp->isEmpty())
    <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm text-amber-800 shadow-xs dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
        <i class="ri ri-error-warning-fill text-amber-600 dark:text-amber-400"></i>
        <span>Belum ada Tujuan Pembelajaran pada mapel ini. Isi dulu di
        <a href="{{ route('cbt.guru.tujuan.index') }}" class="font-semibold underline">Tujuan Pembelajaran</a> supaya kolom nilai tersedia.</span>
    </div>
@endif

<x-admin::card padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
        <h6 class="font-bold text-slate-800">
            <i class="ri ri-table-line mr-2 text-primary-600"></i>Daftar Siswa Kelas {{ $namaKelas }}
        </h6>
        <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[0.7rem] font-semibold text-sky-700">{{ $siswa->count() }} Siswa</span>
    </div>
    @if($siswa->isEmpty())
        <div class="py-5 text-center text-slate-500">
            <i class="ri ri-group-line mb-2 block text-[2.5rem] text-slate-300"></i>
            Belum ada siswa terdaftar pada kelas ini.
        </div>
    @elseif($listTp->isEmpty())
        <div class="py-5 text-center text-slate-500">Tidak ada kolom nilai yang bisa diisi.</div>
    @else
        <form id="formNilaiProses">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="w-[45px] px-3 py-2.5 text-center font-bold">No.</th>
                            <th class="w-[120px] px-3 py-2.5 text-left font-bold">NISN</th>
                            <th class="min-w-[180px] px-3 py-2.5 text-left font-bold">Nama Siswa</th>
                            @foreach($listTp as $tp)
                                <th class="min-w-[90px] px-3 py-2.5 text-center font-bold" title="{{ $tp->deskripsi }}">
                                    <span class="inline-flex items-center rounded-full bg-primary-600 px-2 py-0.5 font-mono text-[0.7rem] font-semibold text-white">{{ $tp->kode }}</span>
                                </th>
                            @endforeach
                            <th class="w-[100px] px-3 py-2.5 text-center font-bold">Rerata</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($siswa as $idx => $s)
                            @php
                                $punya = collect($listTp)->map(fn ($tp) => $terisi->get($s->id.'_'.$tp->id))
                                    ->filter(fn ($row) => $row !== null);
                                $tampil = $punya->isEmpty() ? null : round((float) $punya->avg('nilai'), 2);
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-600">{{ $s->nisn ?? '-' }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-800">{{ $s->name }}</td>
                                @foreach($listTp as $tp)
                                    @php $row = $terisi->get($s->id.'_'.$tp->id); @endphp
                                    <td class="px-3 py-2.5 text-center">
                                        <input type="number" step="0.01" min="0" max="100"
                                            class="nilai-input mx-auto w-[70px] rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25"
                                            name="nilai[{{ $s->id }}][{{ $tp->id }}]"
                                            value="{{ $row === null ? '' : number_format((float) $row->nilai, 2, '.', '') }}"
                                            onchange="hitungRerata(this)">
                                    </td>
                                @endforeach
                                <td class="rerata-cell px-3 py-2.5 text-center font-bold text-emerald-600">
                                    {{ $tampil === null ? '-' : $tampil }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    @endif
</x-admin::card>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('btnSaveAll');
    if (!btn) return;

    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.innerHTML = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';

        fetch('{{ route('cbt.guru.nilai.save_proses') }}', {
            method: 'POST',
            body: new FormData(document.getElementById('formNilaiProses')),
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                if (!res.ok) throw res;
                return res.json();
            })
            .then(function (res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || res.pesan || 'Nilai formatif tersimpan.',
                    timer: 1600,
                    showConfirmButton: false
                });
            })
            .catch(function (xhr) {
                const fallback = 'Terjadi kesalahan sistem saat menyimpan nilai.';
                const msgPromise = (xhr && typeof xhr.json === 'function')
                    ? xhr.json().then(function (j) { return (j && j.message) || fallback; }).catch(function () { return fallback; })
                    : Promise.resolve(fallback);
                msgPromise.then(function (m) { Swal.fire('Gagal', m, 'error'); });
            })
            .finally(function () {
                btn.disabled = false;
                btn.innerHTML = '<i class="ri ri-upload-cloud-2-line mr-1"></i> Simpan Semua';
            });
    });
});

function hitungRerata(inputEl) {
    const row = inputEl.closest('tr');
    let total = 0;
    let count = 0;

    row.querySelectorAll('.nilai-input').forEach(function (el) {
        const val = parseFloat(el.value);
        if (!isNaN(val)) {
            total += val;
            count++;
        }
    });

    row.querySelector('.rerata-cell').textContent = count > 0 ? (total / count).toFixed(2) : '-';
}
</script>
@endpush
