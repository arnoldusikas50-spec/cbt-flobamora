@extends('layouts.cbt_admin')

@section('title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Template Rubrik
@endsection
@section('page-title')
    {{ $isEdit ? 'Edit' : 'Buat' }} Template Rubrik
@endsection
@section('page-icon', 'bi-grid-3x3-gap')
@section('page-subtitle', 'Rancang kriteria penilaian, pembobotan, dan tingkatan skor rubrik')

@section('styles')
<style>
    .kriteria-card {
        border: 1px solid #e2e8f0; border-radius: 1rem; background: #fff;
        margin-bottom: 1.25rem; position: relative; box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        transition: all 0.2s ease;
    }
    .kriteria-card:hover {
        border-color: #6366f1; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.06);
    }
    .kriteria-number {
        position: absolute; left: -10px; top: -10px; width: 26px; height: 26px;
        background: #6366f1; color: #fff; border-radius: 8px;
        display: flex; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.85rem; z-index: 2;
    }
    .kriteria-header { border-bottom: 1px solid #f1f5f9; margin-bottom: 1rem; padding-bottom: 0.5rem; }
    .btn-remove-kriteria {
        width: 28px; height: 28px; border-radius: 6px; display: flex;
        align-items: center; justify-content: center; background: #fee2e2;
        color: #ef4444; border: none; font-size: 0.8rem;
    }
    .btn-remove-kriteria:hover { background: #ef4444; color: #fff; }
    .levels-container { padding: 0.75rem; background: #f8fafc; border-radius: 1rem; border: 1.5px dashed #cbd5e1; }
    .btn-add-level {
        background: #fff; border: 1.25px solid #6366f1; color: #6366f1;
        font-weight: 700; font-size: 0.75rem; padding: 0.35rem 0.75rem; border-radius: 0.5rem;
    }
    .btn-add-level:hover { background: #6366f1; color: #fff; }
    .level-item { border: 1px solid #e2e8f0; background: #fff; padding: 0.5rem !important; }
    .level-badge-input {
        background: #fff; border: 1.5px solid #e2e8f0; border-radius: 0.5rem;
        padding: 0.25rem 0.5rem; display: flex; align-items: center; gap: 0.4rem; min-width: 110px;
    }
    .level-badge-input label { font-size: 0.6rem; font-weight: 800; color: #94a3b8; margin-bottom: 0; }
    .level-badge-input input {
        border: none; background: transparent; text-align: center;
        font-weight: 700; color: #6366f1; width: 40px; outline: none; font-size: 0.85rem;
    }
    .total-bobot-container {
        background: #fff; padding: 0.5rem 1rem; border-radius: 0.75rem;
        display: inline-flex; align-items: center; gap: 0.75rem; border: 1.5px solid #e2e8f0;
    }
</style>
@endsection

@section('content')
@php
    $inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25';
    $lbl = 'mb-1.5 block text-[0.7rem] font-bold uppercase tracking-wider text-slate-500';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary-600 px-3 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnPrimarySm = $btnBase.' bg-primary-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500';
    $btnSuccessSm = $btnBase.' bg-emerald-600 px-2.5 py-1.5 text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500';
    $btnGhostSm = $btnBase.' border border-slate-300 bg-white px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 focus-visible:ring-slate-400';
@endphp

<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="mb-2 flex justify-end">
            <a href="{{ route('cbt.praktik.templates.index') }}" class="{{ $btnGhostSm }}">
                <i class="bi bi-arrow-left"></i> Kembali ke Daftar
            </a>
        </div>
    </div>
</div>

<form id="formTemplate" action="{{ $isEdit ? route('cbt.praktik.templates.update', $template->id) : route('cbt.praktik.templates.store') }}" method="POST">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-12 gap-6">
        {{-- Kolom Kiri: Info Utama --}}
        <div class="col-span-12 lg:col-span-4">
            <div class="cbt-card mb-4">
                <div class="cbt-card-header">
                    <h5 class="mb-0 flex items-center text-base font-bold text-primary-700"><i class="bi bi-info-circle mr-2"></i>Info Utama</h5>
                </div>
                <div class="cbt-card-body">
                    <div class="mb-3">
                        <label class="{{ $lbl }}">Nama Template <span class="text-red-600">*</span></label>
                        <input type="text" name="nama_template" class="{{ $inp }}" placeholder="Misal: Rubrik Praktik Pemrograman Web" value="{{ $isEdit ? $template->nama_template : '' }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="{{ $lbl }}">Deskripsi</label>
                        <textarea name="deskripsi" class="{{ $inp }}" rows="2" placeholder="Jelaskan penggunaan rubrik ini">{{ $isEdit ? $template->deskripsi : '' }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="{{ $lbl }}">Jenis Praktik</label>
                        <select name="jenis_praktik" class="{{ $inp }}">
                            <option value="semua" {{ $isEdit && $template->jenis_praktik == 'semua' ? 'selected' : '' }}>Semua Jenis</option>
                            <option value="coding" {{ $isEdit && $template->jenis_praktik == 'coding' ? 'selected' : '' }}>Coding</option>
                            <option value="simulasi" {{ $isEdit && $template->jenis_praktik == 'simulasi' ? 'selected' : '' }}>Simulasi</option>
                            <option value="hands_on" {{ $isEdit && $template->jenis_praktik == 'hands_on' ? 'selected' : '' }}>Hands-on</option>
                            <option value="upload_file" {{ $isEdit && $template->jenis_praktik == 'upload_file' ? 'selected' : '' }}>Upload File</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="{{ $lbl }}">Mata Pelajaran</label>
                        <select name="mapel_id" class="{{ $inp }}">
                            <option value="">— Umum / Semua Mapel —</option>
                            @foreach ($mapels as $idM => $namaM)
                                <option value="{{ $idM }}" {{ $isEdit && ($template->mapel_id == $idM) ? 'selected' : '' }}>{{ $namaM }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($isAdmin)
                    <div class="mb-3">
                        <label class="{{ $lbl }} text-amber-600">Guru Pembuat (Akses Admin)</label>
                        <select name="created_by" class="{{ $inp }}">
                            <option value="{{ $user->id }}">Saya (Admin: {{ $user->name }})</option>
                            @foreach ($gurus as $idG => $namaG)
                                <option value="{{ $idG }}" {{ $isEdit && ($template->created_by == $idG) ? 'selected' : '' }}>{{ $namaG }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="mb-0">
                        <label class="{{ $lbl }}">Aksesibilitas</label>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-2">
                            <div class="mb-0 flex items-center gap-2">
                                <input class="h-4 w-4 cursor-pointer rounded border-slate-300 accent-primary-600" type="checkbox" name="is_public" id="is_public" value="1" {{ $isEdit && $template->is_public ? 'checked' : '' }} style="cursor: pointer;">
                                <label class="cursor-pointer text-sm font-semibold text-slate-700" for="is_public" style="cursor: pointer;">Jadikan Publik (Dapat dipakai guru lain)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cbt-card border-l-4 border-sky-400">
                <div class="cbt-card-body">
                    <h6 class="mb-3 flex items-center text-sm font-bold text-sky-600"><i class="bi bi-lightbulb mr-2"></i>Panduan Cepat</h6>
                    <ul class="mb-0 grid list-none gap-2 pl-0 text-sm text-slate-500">
                        <li class="flex gap-2">
                            <i class="bi bi-check2-circle text-emerald-600"></i>
                            <span>Buat minimal 1 <strong>Kriteria</strong> penilaian.</span>
                        </li>
                        <li class="flex gap-2">
                            <i class="bi bi-check2-circle text-emerald-600"></i>
                            <span>Pastikan total <strong>Bobot</strong> pas 100%.</span>
                        </li>
                        <li class="flex gap-2">
                            <i class="bi bi-check2-circle text-emerald-600"></i>
                            <span>Tentukan rentang <strong>Level Skor</strong> untuk memandu penilaian.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Kriteria & Pembobotan --}}
        <div class="col-span-12 lg:col-span-8">
            <div class="cbt-card">
                <div class="cbt-card-header flex flex-wrap items-center justify-between gap-2">
                    <h5 class="mb-0 flex items-center text-base font-bold text-primary-700"><i class="bi bi-list-stars mr-2"></i>Kriteria &amp; Pembobotan</h5>
                    <div class="flex gap-2">
                        <button type="button" class="{{ $btnPrimarySm }}" onclick="addKriteria()">
                            <i class="bi bi-plus-lg"></i> Tambah Kriteria
                        </button>
                        <button type="button" class="{{ $btnSuccessSm }}" onclick="showAiGenerateModal()">
                            <i class="bi bi-magic"></i> AI Generate
                        </button>
                    </div>
                </div>
                <div class="cbt-card-body p-4">
                    <div id="rubricItemsContainer"></div>

                    <div id="emptyRubricState" class="py-5 text-center {{ $isEdit && !empty($template->items) ? 'hidden' : '' }}">
                        <div class="mb-3 inline-flex rounded-full bg-slate-100 p-4">
                            <i class="bi bi-journal-plus text-[2.5rem] text-slate-400 opacity-50"></i>
                        </div>
                        <h5 class="font-bold text-slate-500">Belum ada kriteria</h5>
                        <p class="text-sm text-slate-500">Klik 'Tambah Kriteria' atau gunakan 'AI Generate' untuk merancang rubrik secara otomatis.</p>
                    </div>
                </div>
                <div class="cbt-card-footer bg-slate-50 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="total-bobot-container">
                            <span class="text-sm font-bold uppercase text-slate-500">Total Bobot:</span>
                            <span class="mb-0 text-[1.5rem] font-bold" id="totalBobotBadge">0</span><span class="mb-0 text-[1.5rem] font-bold">%</span>
                        </div>
                        <button type="submit" class="{{ $btnPrimary }}" id="btnSaveTemplate">
                            <i class="bi bi-save mr-1"></i> Simpan Template
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Template JS Kriteria --}}
<template id="kriteriaTemplate">
    <div class="kriteria-card p-3" data-id="@{{id}}">
        <div class="kriteria-number"></div>
        <div class="kriteria-header flex items-center justify-between">
            <h6 class="mb-0 flex items-center text-sm font-bold text-primary-700"><i class="bi bi-tag-fill mr-1"></i>Kriteria Penilaian</h6>
            <button type="button" class="btn-remove-kriteria" onclick="removeKriteria('@{{id}}')" title="Hapus Kriteria">
                <i class="bi bi-trash-fill"></i>
            </button>
        </div>
        <div class="grid grid-cols-12 gap-2">
            <div class="col-span-12 md:col-span-2">
                <label class="{{ $lbl }}">Kode</label>
                <input type="text" class="{{ $inp }} kriteria-kode" value="@{{kode}}" placeholder="K01">
            </div>
            <div class="col-span-12 md:col-span-7">
                <label class="{{ $lbl }}">Nama Kriteria</label>
                <input type="text" class="{{ $inp }} kriteria-nama" value="@{{nama}}" placeholder="Misal: Kerapihan & Presisi">
            </div>
            <div class="col-span-12 md:col-span-3">
                <label class="{{ $lbl }}">Bobot (%)</label>
                <div class="flex items-stretch">
                    <input type="number" class="kriteria-bobot w-full rounded-l-lg border border-r-0 border-slate-300 bg-white px-3 py-2 text-sm font-bold text-primary-700 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/25" value="@{{bobot}}" min="1" max="100">
                    <span class="inline-flex items-center rounded-r-lg border border-slate-300 bg-white px-2 text-xs font-bold text-primary-700">%</span>
                </div>
            </div>
            <div class="col-span-12">
                <label class="{{ $lbl }}">Deskripsi / Indikator Penilaian</label>
                <textarea class="{{ $inp }} kriteria-deskripsi" rows="1" placeholder="Detail kriteria penilaian">@{{deskripsi}}</textarea>
            </div>
            <div class="col-span-12 mt-3">
                <div class="mb-2 flex items-center justify-between px-1">
                    <span class="text-sm font-bold uppercase text-slate-700" style="font-size: 0.65rem;">
                        <i class="bi bi-bar-chart-steps mr-1 text-primary-600"></i>Tingkatan Skor
                    </span>
                    <button type="button" class="btn-add-level shadow-sm" onclick="addLevel('@{{id}}')">
                        <i class="bi bi-plus-lg mr-1"></i> Skor
                    </button>
                </div>
                <div class="levels-container grid gap-2"></div>
            </div>
        </div>
    </div>
</template>

{{-- Template JS Level --}}
<template id="levelTemplate">
    <div class="level-item flex items-center gap-2" data-level="@{{num}}">
        <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 p-1">
            <div class="level-badge-input">
                <label>MIN</label>
                <input type="number" class="level-score-min" value="@{{min}}" placeholder="0">
            </div>
            <div class="text-sm font-bold text-slate-400">/</div>
            <div class="level-badge-input">
                <label>MAX</label>
                <input type="number" class="level-score-max" value="@{{max}}" placeholder="100">
            </div>
        </div>
        <div class="grow">
            <input type="text" class="level-label w-full border-0 bg-transparent px-2 py-1 text-sm font-semibold text-slate-700 focus:outline-none focus:ring-0" style="font-size: 0.85rem;" value="@{{label}}" placeholder="Deskripsi tingkatan nilai...">
        </div>
        <button type="button" class="p-1 text-red-600 transition hover:text-red-700" onclick="$(this).parent().remove()" title="Hapus Level">
            <i class="bi bi-trash3-fill" style="font-size: 0.9rem;"></i>
        </button>
    </div>
</template>
@endsection

@push('scripts')
<script>
let kriteriaCount = 0;

$(document).ready(function() {
    @if ($isEdit && !empty($template->items))
        @foreach ($template->items as $item)
            populateKriteria({
                kode: '{{ addslashes($item->kode_kriteria) }}',
                nama: '{{ addslashes($item->nama_kriteria) }}',
                bobot: '{{ $item->bobot_persen }}',
                deskripsi: '{{ addslashes($item->deskripsi ?? '') }}',
                levels: {!! $item->level_detail ?: '[]' !!}
            });
        @endforeach
    @endif

    updateTotalBobot();

    $(document).on('input', '.kriteria-bobot', function() {
        updateTotalBobot();
    });

    $('#formTemplate').submit(function(e) {
        e.preventDefault();

        let valid = true;
        let totalBobot = 0;
        let items = [];

        $('.kriteria-card').each(function() {
            let card = $(this);
            let item = {
                kode: card.find('.kriteria-kode').val(),
                nama: card.find('.kriteria-nama').val(),
                bobot: parseFloat(card.find('.kriteria-bobot').val()) || 0,
                deskripsi: card.find('.kriteria-deskripsi').val(),
                levels: []
            };

            if (!item.nama || !item.kode) {
                valid = false;
                card.addClass('border-danger');
                return false;
            }
            card.removeClass('border-danger');   // sudah lengkap → sorotan merah dilepas

            totalBobot += item.bobot;

            card.find('.level-item').each(function() {
                let lvl = $(this);
                item.levels.push({
                    level: lvl.index() + 1,
                    nilai_min: lvl.find('.level-score-min').val(),
                    nilai_max: lvl.find('.level-score-max').val(),
                    nama_level: lvl.find('.level-label').val()
                });
            });

            items.push(item);
        });

        if (!valid) {
            Swal.fire('Oops!', 'Mohon lengkapi seluruh kriteria dan kode.', 'warning');
            return;
        }

        if (totalBobot !== 100) {
            Swal.fire('Error Bobot', 'Total bobot kriteria harus tepat 100%. Saat ini: ' + totalBobot + '%', 'error');
            return;
        }

        if (items.length === 0) {
            Swal.fire('Oops!', 'Tambahkan minimal 1 kriteria penilaian.', 'warning');
            return;
        }

        $('#btnSaveTemplate').prop('disabled', true).html('<span class="mr-2 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyimpan...');

        let formData = new FormData(this);
        formData.append('items_raw', JSON.stringify(items));

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            success: function(res) {
                if (res.status) {
                    Swal.fire('Berhasil', res.message, 'success').then(() => {
                        window.location.href = "{{ route('cbt.praktik.templates.index') }}";
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan template', 'error');
                    $('#btnSaveTemplate').prop('disabled', false).html('<i class="bi bi-save mr-1"></i> Simpan Template');
                }
            },
            error: function(xhr) {
                let msg = 'Terjadi kesalahan sistem.';
                try {
                    let r = JSON.parse(xhr.responseText);
                    if (r.message) msg = r.message;
                } catch(e) {}
                Swal.fire('Error', msg, 'error');
                $('#btnSaveTemplate').prop('disabled', false).html('<i class="bi bi-save mr-1"></i> Simpan Template');
            }
        });
    });
});

function addKriteria() {
    kriteriaCount++;
    const id = 'k' + kriteriaCount;
    let templateHtml = document.getElementById('kriteriaTemplate').innerHTML;
    let html = templateHtml
                .replace(/@{{id}}/g, id)
                .replace('@{{kode}}', 'K' + (kriteriaCount < 10 ? '0' + kriteriaCount : kriteriaCount))
                .replace('@{{nama}}', '')
                .replace('@{{bobot}}', '0')
                .replace('@{{deskripsi}}', '');

    $('#rubricItemsContainer').append(html);
    $('#emptyRubricState').addClass('hidden');

    updateCriteriaNumbers();

    addLevel(id, 0, 69, 'Cukup');
    addLevel(id, 70, 85, 'Baik');
    addLevel(id, 86, 100, 'Sangat Baik');
}

function updateCriteriaNumbers() {
    $('.kriteria-card').each(function(index) {
        $(this).find('.kriteria-number').text(index + 1);
    });
}

function populateKriteria(data) {
    kriteriaCount++;
    const id = 'k' + kriteriaCount;
    let templateHtml = document.getElementById('kriteriaTemplate').innerHTML;
    let html = templateHtml
                .replace(/@{{id}}/g, id)
                .replace('@{{kode}}', data.kode)
                .replace('@{{nama}}', data.nama)
                .replace('@{{bobot}}', data.bobot)
                .replace('@{{deskripsi}}', data.deskripsi);

    $('#rubricItemsContainer').append(html);

    const container = $(`.kriteria-card[data-id="${id}"] .levels-container`);
    if (data.levels && data.levels.length > 0) {
        data.levels.forEach((lvl, i) => {
            let levelHtml = document.getElementById('levelTemplate').innerHTML;
            let lhtml = levelHtml
                .replace('@{{num}}', i + 1)
                .replace('@{{min}}', lvl.nilai_min)
                .replace('@{{max}}', lvl.nilai_max)
                .replace('@{{label}}', lvl.nama_level);
            container.append(lhtml);
        });
    }
    updateCriteriaNumbers();
}

function addLevel(id, min = '', max = '', label = '') {
    const container = $(`.kriteria-card[data-id="${id}"] .levels-container`);
    const num = container.find('.level-item').length + 1;
    let levelHtml = document.getElementById('levelTemplate').innerHTML;
    let html = levelHtml
                .replace('@{{num}}', num)
                .replace('@{{min}}', min)
                .replace('@{{max}}', max)
                .replace('@{{label}}', label);
    container.append(html);
}

function removeKriteria(id) {
    $(`.kriteria-card[data-id="${id}"]`).remove();
    if ($('#rubricItemsContainer .kriteria-card').length === 0) {
        $('#emptyRubricState').removeClass('hidden');
    }
    updateCriteriaNumbers();
    updateTotalBobot();
}

function updateTotalBobot() {
    let total = 0;
    $('.kriteria-bobot').each(function() {
        total += parseFloat($(this).val()) || 0;
    });

    const badge = $('#totalBobotBadge');
    badge.text(total);

    if (total === 100) {
        badge.parent().removeClass('text-red-600 text-amber-600').addClass('text-emerald-600');
    } else if (total > 100) {
        badge.parent().removeClass('text-emerald-600 text-amber-600').addClass('text-red-600');
    } else {
        badge.parent().removeClass('text-emerald-600 text-red-600').addClass('text-amber-600');
    }
}

function showAiGenerateModal() {
    const jenisPraktik = $('select[name="jenis_praktik"]').val();
    const mapelText = $('select[name="mapel_id"] option:selected').text();

    Swal.fire({
        title: '<i class="bi bi-magic text-emerald-600"></i> AI Auto Generate Rubrik',
        html: `
            <div class="text-left">
                <label class="mb-2 block text-sm text-slate-500">Topik / Deskripsi Praktik:</label>
                <input type="text" id="aiTopik" class="mb-2 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700" value="${mapelText !== '— Umum / Semua Mapel —' ? mapelText : 'Praktik Kejuruan'}" placeholder="Contoh: Merakit Jaringan LAN">
                <small class="block text-slate-500">
                    <i class="bi bi-info-circle mr-1"></i>
                    AI akan menyusun 4 kriteria standar kompetensi sesuai jenis praktik (${jenisPraktik}) dengan total bobot pas 100%.
                </small>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Generate Rubrik',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#059669',
        preConfirm: () => {
            return $('#aiTopik').val() || 'Praktik Kejuruan';
        }
    }).then((res) => {
        if (res.isConfirmed) {
            Swal.fire({
                title: 'Sedang membuat rubrik...',
                didOpen: () => Swal.showLoading()
            });

            $.post("{{ route('cbt.praktik.templates.generate_ai') }}", {
                _token: '{{ csrf_token() }}',
                jenis_praktik: jenisPraktik,
                topik: res.value
            }, function(resp) {
                if (resp.status && resp.data) {
                    $('#rubricItemsContainer').empty();
                    kriteriaCount = 0;

                    $('input[name="nama_template"]').val(resp.data.nama_template);
                    $('textarea[name="deskripsi"]').val(resp.data.deskripsi);

                    resp.data.items.forEach(item => {
                        populateKriteria(item);
                    });

                    updateTotalBobot();
                    $('#emptyRubricState').addClass('hidden');

                    Swal.fire('Berhasil!', resp.message, 'success');
                } else {
                    Swal.fire('Gagal', resp.message || 'Tidak dapat membuat rubrik', 'error');
                }
            }).fail(function() {
                Swal.fire('Error', 'Gagal memproses request ke AI', 'error');
            });
        }
    });
}
</script>
@endpush
