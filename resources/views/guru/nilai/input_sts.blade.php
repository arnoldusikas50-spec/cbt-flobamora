@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Input Nilai STS' }}@endsection
@section('page-title'){{ $judul ?? 'Input Nilai STS' }}@endsection
@section('page-icon', 'ri-calendar-check-fill')

@if($namaMapel && $namaKelas)
@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-600">{{ $namaKelas }}</span>
    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700">KKM {{ $kkm }}</span>
@endsection
@endif

@section('page-actions')
    <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400" id="btnImportCbt">
        <i class="ri ri-flashlight-fill"></i> Ambil Nilai Ujian CBT
    </button>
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
        <div class="grid grid-cols-12 items-start gap-3 md:items-end">
            <div class="col-span-12 md:col-span-5">
                <label class="mb-1 block text-sm font-bold text-slate-700" for="pilihJadwal">Jadwal ujian sumber nilai</label>
                <select class="h-[34px] w-full rounded-lg border border-slate-300 bg-white px-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" id="pilihJadwal">
                    @forelse($jadwal as $j)
                        <option value="{{ $j['id'] }}">
                            {{ $j['judul'] }} — {{ $j['mulai'] ?? 'tanpa tanggal' }} ({{ $j['hasil'] }} hasil)
                        </option>
                    @empty
                        <option value="">Tidak ada jadwal CBT milik Anda pada mapel/kelas ini</option>
                    @endforelse
                </select>
            </div>
            <div class="col-span-12 md:col-span-3">
                <label for="timpaManual" class="flex cursor-pointer items-start gap-2 text-sm text-slate-700">
                    <input class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500" type="checkbox" value="1" id="timpaManual">
                    <span>Timpa nilai yang sudah saya isi manual</span>
                </label>
            </div>
            <div class="col-span-12 text-sm text-slate-500 md:col-span-4">
                Nilai yang ditarik adalah <b class="text-slate-700">final_score</b> hasil ujian CBT pada jadwal terpilih. Baris hasil
                tarikan ditandai sumber CBT; nilai ketikan guru tidak ditimpa kecuali kotak di atas dicentang.
            </div>
        </div>
    </div>
</x-admin::card>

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
    @else
        <form id="formNilaiSts">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="w-[45px] px-3 py-2.5 text-center font-bold">No.</th>
                            <th class="w-[140px] px-3 py-2.5 text-left font-bold">NISN</th>
                            <th class="px-3 py-2.5 text-left font-bold">Nama Siswa</th>
                            <th class="w-[130px] px-3 py-2.5 text-center font-bold">Nilai CBT</th>
                            <th class="w-[150px] px-3 py-2.5 text-center font-bold">Nilai STS (Final)</th>
                            <th class="w-[130px] px-3 py-2.5 text-center font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($siswa as $idx => $s)
                            @php
                                $row = $terisi->get($s->id);
                                $darCbt = $cbt->get($s->id);
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-600">{{ $s->nisn ?? '-' }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-800">{{ $s->name }}</td>
                                <td class="px-3 py-2.5 text-center font-mono {{ $darCbt === null ? 'text-slate-400' : 'text-slate-700' }}">
                                    @if($darCbt === null)
                                        <span title="Belum ada hasil ujian CBT untuk siswa ini">—</span>
                                    @else
                                        {{ number_format((float) $darCbt['nilai'], 2, ',', '.') }}
                                        @if($row?->sumber === 'cbt')
                                            <i class="ri ri-check-double-line ml-1 text-emerald-600" title="Nilai STS ini hasil tarikan CBT"></i>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <input type="number" step="0.01" min="0" max="100"
                                        class="nilai-input mx-auto w-[80px] rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25"
                                        name="nilai_sts[{{ $s->id }}]"
                                        value="{{ $row === null ? '' : number_format((float) $row->nilai, 2, '.', '') }}"
                                        onchange="hitungStatus(this)">
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="status-badge inline-flex items-center rounded-full border border-slate-300 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-600">Belum diisi</span>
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
    const kkm = {{ (int) $kkm }};
    const STATUS_BASE = 'status-badge inline-flex items-center rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold ';
    const STATUS_TONES = {
        belum: STATUS_BASE + 'border-slate-300 bg-slate-100 text-slate-600',
        tuntas: STATUS_BASE + 'border-emerald-300 bg-emerald-50 text-emerald-700',
        gagal: STATUS_BASE + 'border-red-300 bg-red-50 text-red-700'
    };
    const SPINNER = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    window.hitungStatus = function (inputEl) {
        const row = inputEl.closest('tr');
        const val = parseFloat(inputEl.value);
        const badge = row.querySelector('.status-badge');

        if (isNaN(val)) {
            badge.textContent = 'Belum diisi';
            badge.className = STATUS_TONES.belum;
        } else if (val >= kkm) {
            badge.textContent = 'Tuntas';
            badge.className = STATUS_TONES.tuntas;
        } else {
            badge.textContent = 'Belum Tuntas';
            badge.className = STATUS_TONES.gagal;
        }
    };

    document.querySelectorAll('.nilai-input').forEach(function (el) { hitungStatus(el); });

    function postJson(url, data, then) {
        const body = data instanceof FormData ? data : new URLSearchParams(data);
        fetch(url, {
            method: 'POST',
            body: body,
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    then(res.ok, json);
                });
            })
            .catch(function () { then(false, {}); });
    }

    const btnSave = document.getElementById('btnSaveAll');
    btnSave.addEventListener('click', function () {
        btnSave.disabled = true;
        btnSave.innerHTML = SPINNER;

        postJson('{{ route('cbt.guru.nilai.save_sts') }}', new FormData(document.getElementById('formNilaiSts')), function (ok, res) {
            Swal.fire(ok ? 'success' : 'error', ok ? 'Berhasil' : 'Gagal',
                res.message || res.pesan || (ok ? 'Nilai STS tersimpan.' : 'Gagal menyimpan.'));
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="ri ri-upload-cloud-2-line mr-1"></i> Simpan Semua';
        });
    });

    document.getElementById('btnImportCbt').addEventListener('click', function () {
        const jadwalId = document.getElementById('pilihJadwal').value;

        if (!jadwalId) {
            Swal.fire('Tidak ada sumber', 'Belum ada jadwal ujian CBT Anda pada mapel dan kelas ini.', 'info');
            return;
        }

        Swal.fire({
            title: 'Tarik Nilai dari CBT?',
            text: 'Nilai STS siswa kelas ini akan diambil dari hasil ujian pada jadwal terpilih.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Tarik Nilai',
            cancelButtonText: 'Batal'
        }).then(function (res) {
            if (!res.isConfirmed) return;

            postJson('{{ route('cbt.guru.nilai.impor_cbt') }}', {
                mapel: '{{ $subject_id }}',
                kelas: '{{ $classroom_id }}',
                jenis: 'sts',
                jadwal: jadwalId,
                timpa: document.getElementById('timpaManual').checked ? 1 : 0
            }, function (ok, hasil) {
                if (!ok) {
                    Swal.fire('Gagal', hasil.message || 'Nilai CBT tidak dapat diambil.', 'error');
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: hasil.message || hasil.pesan || 'Nilai CBT tersinkron.',
                    timer: 1600,
                    showConfirmButton: false
                }).then(function () { window.location.reload(); });
            });
        });
    });
});
</script>
@endpush
