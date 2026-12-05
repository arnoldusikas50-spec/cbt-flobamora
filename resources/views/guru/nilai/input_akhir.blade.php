@extends('layouts.cbt_admin')

@section('title'){{ $judul ?? 'Rekap Nilai Akhir Rapor' }}@endsection
@section('page-title'){{ $judul ?? 'Rekap Nilai Akhir Rapor' }}@endsection
@section('page-icon', 'ri-calculator-fill')

@section('page-meta')
    <span class="mr-1 inline-flex items-center rounded-full border border-primary-200 bg-primary-50 px-2 py-0.5 text-[0.7rem] font-semibold text-primary-700">{{ $namaMapel }}</span>
    <span class="mr-1 inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[0.7rem] font-semibold text-slate-600">{{ $namaKelas }}</span>
    <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[0.7rem] font-semibold text-amber-700">KKM {{ $kkm }}</span>
@endsection

@section('page-actions')
    <a href="{{ route('cbt.guru.nilai.rekap', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
        class="inline-flex items-center gap-1 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-700 shadow-sm transition hover:bg-primary-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
        <i class="ri ri-printer-line"></i> Cetak Rekap
    </a>
    <a href="{{ route('cbt.guru.nilai.rekap_csv', ['mapel' => $subject_id, 'kelas' => $classroom_id, 'id_guru' => $idGuruSelected]) }}"
        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
        <i class="ri ri-file-excel-2-line"></i> Unduh Excel (.xlsx)
    </a>
    <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500" id="btnSaveAll">
        <i class="ri ri-upload-cloud-2-line"></i> Simpan Akhir
    </button>
    <a href="{{ route('cbt.guru.nilai.index', ['id_guru' => $idGuruSelected]) }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
        <i class="ri ri-arrow-left-line"></i> Kembali
    </a>
@endsection

@section('hide-global-back', '1')

@section('content')
@php
    $predikatBase = 'inline-flex items-center rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $predikatTones = [
        'primary' => $predikatBase.' border-primary-300 bg-primary-50 text-primary-700',
        'success' => $predikatBase.' border-emerald-300 bg-emerald-50 text-emerald-700',
        'warning' => $predikatBase.' border-amber-300 bg-amber-50 text-amber-700',
        'danger' => $predikatBase.' border-red-300 bg-red-50 text-red-700',
        'secondary' => $predikatBase.' border-slate-300 bg-slate-100 text-slate-600',
    ];
    $numInput = 'mx-auto w-[70px] rounded-lg border border-slate-300 bg-white px-2 py-1 text-center text-sm font-semibold text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
@endphp

<x-admin::card class="mb-4" padding="p-0">
    <div class="p-3">
        <h6 class="mb-2 font-bold text-slate-800">
            <i class="ri ri-equalizer-line mr-1 text-primary-600"></i>Pembobotan Nilai Akhir
        </h6>
        <form id="formBobot">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            <div class="grid grid-cols-12 items-end gap-3">
                @foreach(['proses' => 'Formatif (TP)', 'sts' => 'STS', 'sas' => 'SAS', 'praktik' => 'Praktik'] as $key => $label)
                    <div class="col-span-12 md:col-span-3">
                        <label class="mb-1 block text-sm font-semibold text-slate-700" for="bobot{{ $key }}">{{ $label }}</label>
                        <div class="flex items-center overflow-hidden rounded-lg border border-slate-300 bg-white shadow-sm transition focus-within:border-primary-500 focus-within:ring-2 focus-within:ring-primary-500/25">
                            <input type="number" min="0" max="100" step="5"
                                class="w-[70px] border-0 bg-transparent px-2 py-1.5 text-center text-sm font-semibold text-slate-700 focus:outline-none"
                                id="bobot{{ $key }}" name="bobot[{{ $key }}]" value="{{ $bobot[$key] }}">
                            <span class="flex items-center border-l border-slate-200 bg-slate-50 px-2 py-1.5 text-sm text-slate-500">%</span>
                        </div>
                    </div>
                @endforeach
                <div class="col-span-12 md:col-span-3">
                    <small class="block text-slate-500">
                        Total harus 100. Komponen yang belum ada datanya tidak dihitung dan bobotnya
                        otomatis dibagi ulang — siswa tidak dihukum 0 hanya karena kelasnya tidak punya praktik.
                    </small>
                </div>
            </div>
        </form>
    </div>
</x-admin::card>

<x-admin::card padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3">
        <h6 class="font-bold text-slate-800">
            <i class="ri ri-table-line mr-2 text-primary-600"></i>Kalkulasi Nilai Siswa Kelas {{ $namaKelas }}
        </h6>
        <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[0.7rem] font-semibold text-sky-700">{{ $siswa->count() }} Siswa</span>
    </div>
    @if($siswa->isEmpty())
        <div class="py-5 text-center text-slate-500">
            <i class="ri ri-group-line mb-2 block text-[2.5rem] text-slate-300"></i>
            Belum ada siswa terdaftar pada kelas ini.
        </div>
    @else
        <form id="formNilaiAkhir">
            @csrf
            <input type="hidden" name="mapel" value="{{ $subject_id }}">
            <input type="hidden" name="kelas" value="{{ $classroom_id }}">
            @foreach(['proses', 'sts', 'sas', 'praktik'] as $key)
                <input type="hidden" name="bobot[{{ $key }}]" value="{{ $bobot[$key] }}" data-bobot-hidden>
            @endforeach
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-sm">
                    <thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="w-[45px] px-3 py-2.5 text-center font-bold">No.</th>
                            <th class="w-[130px] px-3 py-2.5 text-left font-bold">NISN</th>
                            <th class="px-3 py-2.5 text-left font-bold">Nama Siswa</th>
                            <th class="w-[100px] px-3 py-2.5 text-center font-bold">Formatif (TP)</th>
                            <th class="w-[90px] px-3 py-2.5 text-center font-bold">STS</th>
                            <th class="w-[110px] px-3 py-2.5 text-center font-bold">SAS (Ujian)</th>
                            <th class="w-[90px] px-3 py-2.5 text-center font-bold">Praktik</th>
                            <th class="w-[110px] px-3 py-2.5 text-center font-bold">Nilai Akhir (NA)</th>
                            <th class="w-[120px] px-3 py-2.5 text-center font-bold">Predikat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($siswa as $idx => $s)
                            @php
                                $r = $rekap->get($s->id);
                                $predikatTone = $predikatTones[$r['predikat']['warna'] ?? 'secondary'] ?? $predikatTones['secondary'];
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-3 py-2.5 text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-600">{{ $s->nisn ?? '-' }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-800">{{ $s->name }}</td>
                                <td class="val-proses px-3 py-2.5 text-center font-mono text-slate-600">{{ $r['komponen']['proses'] ?? '—' }}</td>
                                <td class="val-sts px-3 py-2.5 text-center font-mono text-slate-600">{{ $r['komponen']['sts'] ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <input type="number" step="0.01" min="0" max="100"
                                        class="val-sas {{ $numInput }}"
                                        name="nilai_sas[{{ $s->id }}]"
                                        value="{{ $r['komponen']['sas'] === null ? '' : number_format((float) $r['komponen']['sas'], 2, '.', '') }}"
                                        onchange="hitungNA(this)">
                                </td>
                                <td class="val-praktik px-3 py-2.5 text-center font-mono text-slate-600">{{ $r['komponen']['praktik'] ?? '—' }}</td>
                                <td class="cell-na px-3 py-2.5 text-center text-base font-bold text-emerald-600">
                                    {{ $r['nilai_akhir'] ?? '—' }}
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if($r['predikat'] === null)
                                        <span class="cell-predikat {{ $predikatTones['secondary'] }}">Belum lengkap</span>
                                    @else
                                        <span class="cell-predikat {{ $predikatTone }}">
                                            {{ $r['predikat']['huruf'] }} ({{ $r['predikat']['label'] }})
                                        </span>
                                    @endif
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
    const PREDIKAT_BASE = 'cell-predikat inline-flex items-center rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold ';
    const PREDIKAT_TONES = {
        primary: PREDIKAT_BASE + 'border-primary-300 bg-primary-50 text-primary-700',
        success: PREDIKAT_BASE + 'border-emerald-300 bg-emerald-50 text-emerald-700',
        warning: PREDIKAT_BASE + 'border-amber-300 bg-amber-50 text-amber-700',
        danger: PREDIKAT_BASE + 'border-red-300 bg-red-50 text-red-700',
        secondary: PREDIKAT_BASE + 'border-slate-300 bg-slate-100 text-slate-600'
    };
    const SPINNER = '<span class="mr-1 inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]"></span> Menyimpan...';
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    function bobot() {
        const ambil = function (key) {
            const el = document.querySelector('#formBobot input[name="bobot[' + key + ']"]');
            return el ? (parseFloat(el.value) || 0) : 0;
        };
        return { proses: ambil('proses'), sts: ambil('sts'), sas: ambil('sas'), praktik: ambil('praktik') };
    }

    function angkaSel(teks) {
        const bersih = teks.trim();
        if (bersih === '—' || bersih === '' || bersih === '-') return null;
        const v = parseFloat(bersih.replace(',', '.'));
        return isNaN(v) ? null : v;
    }

    window.hitungNA = function (el) {
        const row = el.closest('tr');
        const b = bobot();

        const nilai = {
            proses: angkaSel(row.querySelector('.val-proses').textContent),
            sts: angkaSel(row.querySelector('.val-sts').textContent),
            sas: parseFloat(el.value),
            praktik: angkaSel(row.querySelector('.val-praktik').textContent)
        };

        let total = 0, pakai = 0;
        Object.keys(nilai).forEach(function (k) {
            const v = nilai[k];
            if (v === null || v === undefined || isNaN(v) || b[k] <= 0) return;
            total += v * b[k];
            pakai += b[k];
        });

        const na = pakai > 0 ? Math.round((total / pakai) * 100) / 100 : null;
        row.querySelector('.cell-na').textContent = na === null ? '—' : na.toFixed(2);

        let label = 'Belum lengkap', warna = 'secondary';
        if (na !== null) {
            if (na >= 90) { label = 'A (Sangat Baik)'; warna = 'primary'; }
            else if (na >= 80) { label = 'B (Baik)'; warna = 'success'; }
            else if (na >= 70) { label = 'C (Cukup)'; warna = 'warning'; }
            else { label = 'D (Perlu Bimbingan)'; warna = 'danger'; }
        }
        const predikat = row.querySelector('.cell-predikat');
        predikat.textContent = label;
        predikat.className = PREDIKAT_TONES[warna] || 'cell-predikat';
    };

    const btnSave = document.getElementById('btnSaveAll');
    btnSave.addEventListener('click', function () {
        const b = bobot();
        const totalBobot = b.proses + b.sts + b.sas + b.praktik;

        if (totalBobot !== 100) {
            Swal.fire('Bobot tidak sah', 'Total bobot harus 100, sekarang ' + totalBobot + '.', 'error');
            return;
        }

        // Kartu bobot berada di luar tabel, jadi angkanya disalin ke input tersembunyi
        // dalam form sebelum dikirim — kalau tidak, server menerima nilai awal halaman.
        document.querySelectorAll('input[data-bobot-hidden]').forEach(function (input) {
            const kunci = input.name.replace(/^bobot\[/, '').replace(/\]$/, '');
            input.value = b[kunci] ?? 0;
        });

        btnSave.disabled = true;
        btnSave.innerHTML = SPINNER;

        fetch('{{ route('cbt.guru.nilai.save_akhir') }}', {
            method: 'POST',
            body: new FormData(document.getElementById('formNilaiAkhir')),
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    if (!res.ok) throw json;
                    return json;
                });
            })
            .then(function (res) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: res.message || res.pesan || 'Nilai akhir tersimpan.',
                    timer: 1600,
                    showConfirmButton: false
                });
            })
            .catch(function (xhr) {
                const fallback = 'Terjadi kesalahan sistem saat menyimpan nilai akhir.';
                const msg = (xhr && xhr.message) || fallback;
                Swal.fire('Gagal', msg, 'error');
            })
            .finally(function () {
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="ri ri-upload-cloud-2-line mr-1"></i> Simpan Akhir';
            });
    });

    document.querySelectorAll('.val-sas').forEach(function (el) { hitungNA(el); });
    document.querySelectorAll('#formBobot input').forEach(function (el) {
        el.addEventListener('change', function () {
            document.querySelectorAll('.val-sas').forEach(function (sas) { hitungNA(sas); });
        });
    });
});
</script>
@endpush
