@extends('layouts.cbt_admin')

@section('title', 'Deteksi Duplikasi Soal')
@section('page-title', 'Deteksi Duplikasi Soal')
@section('page-icon', 'ri-file-copy-line')
@section('page-subtitle', 'Audit & Temukan Butir Soal Identik Lintas Bank Menggunakan Fingerprint Hash')

@section('page-actions')
    <a href="{{ route('cbt.quality.summary', ['view' => 'html']) }}"
        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400">
        <i class="ri ri-arrow-left-line"></i>Dashboard
    </a>
    <button type="button" id="btn-rehash-missing"
        class="inline-flex items-center gap-1 rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 shadow-sm transition hover:bg-amber-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 disabled:cursor-not-allowed disabled:opacity-60">
        <span id="spin-rehash" class="mr-1 hidden inline-block h-3 w-3 animate-spin rounded-full border-2 border-amber-500/40 border-t-amber-600 align-[-2px]"></span>
        <i class="ri ri-hashtag"></i>Rehash Semua Soal
    </button>
@endsection

@section('content')
@php
    $pillDanger = 'inline-flex items-center rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-[0.7rem] font-semibold text-red-700';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-3 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnOutlinePrimary = $btnBase.' border border-primary-300 bg-primary-50 px-3 py-1.5 text-primary-700 shadow-sm hover:bg-primary-100 focus-visible:ring-primary-500';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600';
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $spinner = 'mr-1 hidden inline-block h-3 w-3 animate-spin rounded-full border-2 border-white border-t-transparent align-[-2px]';
@endphp

<x-admin::card class="mb-4" padding="p-0">
    <div class="{{ $cardHead }}">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <i class="ri ri-building-line text-primary-600"></i>Rehash per Bank Soal
        </h6>
    </div>
    <div class="px-4 py-3">
        <div class="grid grid-cols-12 items-end gap-3">
            <div class="col-span-12 md:col-span-5">
                <label class="{{ $lbl }}" for="select-bank-rehash">Pilih Bank Soal</label>
                <select id="select-bank-rehash" class="{{ $inp }}">
                    <option value="">— Pilih bank soal —</option>
                    @foreach($banks as $b)
                    <option value="{{ $b->id }}">
                        [{{ $b->code }}] {{ $b->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-span-12 md:col-span-3">
                <button type="button" id="btn-rehash-bank" class="{{ $btnPrimary }}">
                    <span id="spin-rehash-bank" class="{{ $spinner }}"></span>
                    <i class="ri ri-refresh-line"></i>Rehash Bank Ini
                </button>
            </div>
        </div>
    </div>
</x-admin::card>

<x-admin::card padding="p-0">
    <div class="{{ $cardHead }}">
        <h6 class="flex items-center gap-2 text-sm font-bold text-slate-800">
            <i class="ri ri-file-copy-line text-red-500"></i>Soal Duplikat Lintas Bank
        </h6>
        <button type="button" id="btn-load-laporan" class="{{ $btnOutlinePrimary }}">
            <span id="spin-laporan" class="mr-1 hidden inline-block h-3 w-3 animate-spin rounded-full border-2 border-primary-300 border-t-primary-600 align-[-2px]"></span>
            <i class="ri ri-search-line"></i>Muat Laporan
        </button>
    </div>
    <div id="hasil-laporan">
        <div class="px-4 py-10 text-center text-slate-500">
            <i class="ri ri-search-line mb-2 block text-[1.75rem] text-slate-300"></i>
            Klik <strong>Muat Laporan</strong> untuk mencari duplikasi butir soal antar bank.
        </div>
    </div>
</x-admin::card>

<x-admin::card class="mt-4" padding="p-0">
    <div class="px-4 py-3 text-[0.875em] text-slate-600">
        <strong>Cara Kerja Deteksi Duplikasi:</strong>
        Sistem menggunakan algoritma <em>bag-of-words fingerprint</em> (MD5) — teks soal dinormalisasi
        (strip tag HTML, lowercase, hapus stopword, urutkan kata) lalu dibuat nilai hash.
        Soal dengan hash identik dikelompokkan sebagai potensi duplikasi.
        <br><strong>Keterbatasan:</strong> Parafrase dengan kosakata berbeda tidak terdeteksi otomatis.
    </div>
</x-admin::card>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const byId = function (id) { return document.getElementById(id); };

    function apiPost(url) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
                return { ok: res.ok, json: json };
            });
        });
    }

    function esc(s) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(s || ''));
        return d.innerHTML;
    }

    // --- Rehash semua ---
    byId('btn-rehash-missing').addEventListener('click', function () {
        Swal.fire({
            icon: 'question',
            title: 'Rehash Soal?',
            text: 'Sistem akan menghitung fingerprint hash untuk butir soal.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Jalankan',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            byId('spin-rehash').classList.remove('hidden');
            const btn = byId('btn-rehash-missing');
            btn.disabled = true;

            apiPost('{{ route('cbt.quality.rehash_missing') }}').then(function (res) {
                Swal.fire({ icon: res.json.success ? 'success' : 'warning', text: res.json.message });
            }).catch(function () {
                Swal.fire({ icon: 'error', text: 'Terjadi kesalahan jaringan.' });
            }).finally(function () {
                byId('spin-rehash').classList.add('hidden');
                btn.disabled = false;
            });
        });
    });

    // --- Rehash per bank ---
    byId('btn-rehash-bank').addEventListener('click', function () {
        var bankId = byId('select-bank-rehash').value;
        if (!bankId) {
            Swal.fire({ icon: 'warning', text: 'Pilih bank soal terlebih dahulu.' });
            return;
        }

        byId('spin-rehash-bank').classList.remove('hidden');
        const btn = byId('btn-rehash-bank');
        btn.disabled = true;

        apiPost('{{ url('cbt/quality/rehash-bank') }}/' + encodeURIComponent(bankId)).then(function (res) {
            Swal.fire({ icon: res.json.success ? 'success' : 'warning', text: res.json.message });
        }).catch(function () {
            Swal.fire({ icon: 'error', text: 'Terjadi kesalahan sistem.' });
        }).finally(function () {
            byId('spin-rehash-bank').classList.add('hidden');
            btn.disabled = false;
        });
    });

    // --- Muat laporan duplikasi ---
    byId('btn-load-laporan').addEventListener('click', function () {
        byId('spin-laporan').classList.remove('hidden');
        const btn = byId('btn-load-laporan');
        btn.disabled = true;

        fetch('{{ route('cbt.quality.duplikasi') }}', {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        })
            .then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (json) {
                    return { ok: res.ok, json: json };
                });
            })
            .then(function (res) {
                const body = res.json;
                const hasil = byId('hasil-laporan');
                if (!body.success) {
                    hasil.innerHTML = '<div class="px-4 py-3 text-sm font-semibold text-red-600">Gagal: ' + (body.message || 'Error') + '</div>';
                    return;
                }
                var groups = body.data.groups ?? [];
                if (groups.length === 0) {
                    hasil.innerHTML =
                        '<div class="px-4 py-10 text-center text-emerald-600">' +
                        '<i class="ri ri-checkbox-circle-line mb-2 block text-[1.75rem]"></i>' +
                        '<strong>Tidak ditemukan duplikasi butir soal lintas bank!</strong></div>';
                    return;
                }

                var html = '<div class="mx-4 mt-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">'
                    + '<i class="ri ri-error-warning-line mr-1"></i>'
                    + '<strong>' + groups.length + ' kelompok butir duplikat</strong> (' + body.data.duplicate_questions + ' soal) ditemukan. '
                    + 'Tinjau bank soal terkait untuk memastikan integritas bank soal.'
                    + '</div>';

                html += '<div class="overflow-x-auto"><table class="mt-3 w-full border-collapse text-sm">'
                    + '<thead class="bg-slate-50 text-[0.68rem] uppercase tracking-wider text-slate-500"><tr>'
                    + '<th class="w-[40px] px-4 py-2.5 text-left font-bold">#</th>'
                    + '<th class="px-4 py-2.5 text-left font-bold">Bank Terkait</th>'
                    + '<th class="w-[100px] px-4 py-2.5 text-center font-bold">Jml Soal</th>'
                    + '<th class="px-4 py-2.5 text-left font-bold">Cuplikan Butir Soal</th>'
                    + '</tr></thead><tbody class="divide-y divide-slate-100">';

                groups.forEach(function (group, idx) {
                    var bankNames = [];
                    group.forEach(function (item) {
                        var bText = '[' + (item.bank_code || '-') + '] No. ' + (item.number || '-');
                        if (!bankNames.includes(bText)) bankNames.push(bText);
                    });

                    var preview = group[0]?.content_preview || '-';

                    html += '<tr class="hover:bg-slate-50/70">'
                        + '<td class="px-4 py-2.5 text-[0.875em] text-slate-500">' + (idx + 1) + '</td>'
                        + '<td class="px-4 py-2.5 text-[0.875em] font-semibold text-primary-600">' + esc(bankNames.join(', ')) + '</td>'
                        + '<td class="px-4 py-2.5 text-center"><span class="{{ $pillDanger }}">' + group.length + ' butir</span></td>'
                        + '<td class="max-w-[320px] truncate px-4 py-2.5 text-[0.875em] text-slate-500">'
                        +   esc(preview) + '</td>'
                        + '</tr>';
                });
                html += '</tbody></table></div>';
                hasil.innerHTML = html;
            })
            .catch(function () {
                byId('hasil-laporan').innerHTML = '<div class="px-4 py-3 text-sm font-semibold text-red-600">Terjadi kesalahan jaringan saat memuat laporan.</div>';
            })
            .finally(function () {
                byId('spin-laporan').classList.add('hidden');
                btn.disabled = false;
            });
    });
});
</script>
@endpush
