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
    .input-premium {
        border-radius: 0.5rem; border: 1.5px solid #e2e8f0; padding: 0.5rem 0.75rem;
        font-size: 0.875rem; background-color: #f8fafc;
    }
    .input-premium:focus { background-color: #fff; border-color: #6366f1; outline: none; }
    .form-label-premium {
        font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em;
        font-weight: 700; color: #64748b; margin-bottom: 0.4rem; display: block;
    }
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
<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="flex justify-end mb-2">
            <a href="{{ route('cbt.praktik.templates.index') }}" class="btn btn-outline-secondary btn-sm inline-flex items-center gap-1">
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
        <div class="lg:col-span-4">
            <div class="cbt-card mb-4">
                <div class="cbt-card-header">
                    <h5 class="card-title mb-0"><i class="bi bi-info-circle text-primary me-2"></i>Info Utama</h5>
                </div>
                <div class="cbt-card-body">
                    <div class="mb-3">
                        <label class="form-label-premium">Nama Template <span class="text-danger">*</span></label>
                        <input type="text" name="nama_template" class="form-control input-premium" placeholder="Misal: Rubrik Praktik Pemrograman Web" value="{{ $isEdit ? $template->nama_template : '' }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-premium">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control input-premium" rows="2" placeholder="Jelaskan penggunaan rubrik ini">{{ $isEdit ? $template->deskripsi : '' }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-premium">Jenis Praktik</label>
                        <select name="jenis_praktik" class="form-select input-premium">
                            <option value="semua" {{ $isEdit && $template->jenis_praktik == 'semua' ? 'selected' : '' }}>Semua Jenis</option>
                            <option value="coding" {{ $isEdit && $template->jenis_praktik == 'coding' ? 'selected' : '' }}>Coding</option>
                            <option value="simulasi" {{ $isEdit && $template->jenis_praktik == 'simulasi' ? 'selected' : '' }}>Simulasi</option>
                            <option value="hands_on" {{ $isEdit && $template->jenis_praktik == 'hands_on' ? 'selected' : '' }}>Hands-on</option>
                            <option value="upload_file" {{ $isEdit && $template->jenis_praktik == 'upload_file' ? 'selected' : '' }}>Upload File</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label-premium">Mata Pelajaran</label>
                        <select name="mapel_id" class="form-select input-premium">
                            <option value="">— Umum / Semua Mapel —</option>
                            @foreach ($mapels as $idM => $namaM)
                                <option value="{{ $idM }}" {{ $isEdit && ($template->mapel_id == $idM) ? 'selected' : '' }}>{{ $namaM }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($isAdmin)
                    <div class="mb-3">
                        <label class="form-label-premium text-warning">Guru Pembuat (Akses Admin)</label>
                        <select name="created_by" class="form-select input-premium">
                            <option value="{{ $user->id }}">Saya (Admin: {{ $user->name }})</option>
                            @foreach ($gurus as $idG => $namaG)
                                <option value="{{ $idG }}" {{ $isEdit && ($template->created_by == $idG) ? 'selected' : '' }}>{{ $namaG }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    <div class="mb-0">
                        <label class="form-label-premium">Aksesibilitas</label>
                        <div class="p-2 bg-light rounded-xl border">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="is_public" id="is_public" value="1" {{ $isEdit && $template->is_public ? 'checked' : '' }} style="cursor: pointer;">
                                <label class="form-check-label font-semibold text-[0.875em]" for="is_public" style="cursor: pointer;">Jadikan Publik (Dapat dipakai guru lain)</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="cbt-card border-s border-4 border-info">
                <div class="cbt-card-body">
                    <h6 class="font-bold text-info mb-3"><i class="bi bi-lightbulb me-2"></i>Panduan Cepat</h6>
                    <ul class="list-none ps-0 mb-0 grid gap-2 text-[0.875em] text-muted">
                        <li class="flex gap-2">
                            <i class="bi bi-check2-circle text-success"></i>
                            <span>Buat minimal 1 <strong>Kriteria</strong> penilaian.</span>
                        </li>
                        <li class="flex gap-2">
                            <i class="bi bi-check2-circle text-success"></i>
                            <span>Pastikan total <strong>Bobot</strong> pas 100%.</span>
                        </li>
                        <li class="flex gap-2">
                            <i class="bi bi-check2-circle text-success"></i>
                            <span>Tentukan rentang <strong>Level Skor</strong> untuk memandu penilaian.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Kriteria & Pembobotan --}}
        <div class="lg:col-span-8">
            <div class="cbt-card">
                <div class="cbt-card-header flex justify-between items-center flex-wrap gap-2">
                    <h5 class="card-title mb-0"><i class="bi bi-list-stars text-primary me-2"></i>Kriteria & Pembobotan</h5>
                    <div class="flex gap-2">
                        <button type="button" class="btn btn-primary btn-sm inline-flex items-center gap-1 shadow-sm" onclick="addKriteria()">
                            <i class="bi bi-plus-lg"></i> Tambah Kriteria
                        </button>
                        <button type="button" class="btn btn-success btn-sm inline-flex items-center gap-1 shadow-sm" onclick="showAiGenerateModal()">
                            <i class="bi bi-magic"></i> AI Generate
                        </button>
                    </div>
                </div>
                <div class="cbt-card-body p-4">
                    <div id="rubricItemsContainer"></div>

                    <div id="emptyRubricState" class="text-center py-5 {{ $isEdit && !empty($template->items) ? ':hidden' : '' }}">
                        <div class="bg-light inline-flex p-4 rounded-full mb-3">
                            <i class="bi bi-journal-plus text-[2.5rem] text-muted opacity-50"></i>
                        </div>
                        <h5 class="font-bold text-muted">Belum ada kriteria</h5>
                        <p class="text-muted text-[0.875em]">Klik 'Tambah Kriteria' atau gunakan 'AI Generate' untuk merancang rubrik secara otomatis.</p>
                    </div>
                </div>
                <div class="cbt-card-footer bg-light p-3">
                    <div class="flex justify-between items-center flex-wrap gap-3">
                        <div class="total-bobot-container">
                            <span class="font-bold text-muted text-[0.875em] uppercase">Total Bobot:</span>
                            <span class="text-[1.5rem] font-bold mb-0" id="totalBobotBadge">0</span><span class="text-[1.5rem] font-bold mb-0">%</span>
                        </div>
                        <button type="submit" class="btn btn-primary px-4 shadow-sm" id="btnSaveTemplate">
                            <i class="bi bi-save me-1"></i> Simpan Template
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
        <div class="kriteria-header flex justify-between items-center">
            <h6 class="font-bold text-primary mb-0 text-[0.875em]"><i class="bi bi-tag-fill me-1"></i>Kriteria Penilaian</h6>
            <button type="button" class="btn-remove-kriteria" onclick="removeKriteria('@{{id}}')" title="Hapus Kriteria">
                <i class="bi bi-trash-fill"></i>
            </button>
        </div>
        <div class="grid grid-cols-12 gap-2">
            <div class="md:col-span-2">
                <label class="form-label-premium">Kode</label>
                <input type="text" class="form-control input-premium kriteria-kode" value="@{{kode}}" placeholder="K01">
            </div>
            <div class="md:col-span-7">
                <label class="form-label-premium">Nama Kriteria</label>
                <input type="text" class="form-control input-premium kriteria-nama" value="@{{nama}}" placeholder="Misal: Kerapihan & Presisi">
            </div>
            <div class="md:col-span-3">
                <label class="form-label-premium">Bobot (%)</label>
                <div class="input-group input-group-sm">
                    <input type="number" class="form-control input-premium kriteria-bobot font-bold text-primary" value="@{{bobot}}" min="1" max="100">
                    <span class="input-group-text bg-white border-s-0 px-2 font-bold text-primary">%</span>
                </div>
            </div>
            <div class="col-span-12">
                <label class="form-label-premium">Deskripsi / Indikator Penilaian</label>
                <textarea class="form-control input-premium kriteria-deskripsi" rows="1" placeholder="Detail kriteria penilaian">@{{deskripsi}}</textarea>
            </div>
            <div class="col-span-12 mt-3">
                <div class="flex justify-between items-center mb-2 px-1">
                    <span class="font-bold text-dark text-[0.875em] uppercase" style="font-size: 0.65rem;">
                        <i class="bi bi-bar-chart-steps text-primary me-1"></i>Tingkatan Skor
                    </span>
                    <button type="button" class="btn-add-level shadow-sm" onclick="addLevel('@{{id}}')">
                        <i class="bi bi-plus-lg me-1"></i> Skor
                    </button>
                </div>
                <div class="levels-container grid gap-2"></div>
            </div>
        </div>
    </div>
</template>

{{-- Template JS Level --}}
<template id="levelTemplate">
    <div class="level-item flex gap-2 items-center bg-white border rounded-xl" data-level="@{{num}}">
        <div class="flex items-center gap-1 bg-light p-1 rounded-lg border">
            <div class="level-badge-input">
                <label>MIN</label>
                <input type="number" class="level-score-min" value="@{{min}}" placeholder="0">
            </div>
            <div class="text-muted font-bold text-[0.875em]">/</div>
            <div class="level-badge-input">
                <label>MAX</label>
                <input type="number" class="level-score-max" value="@{{max}}" placeholder="100">
            </div>
        </div>
        <div class="grow">
            <input type="text" class="form-control level-label border-0 bg-transparent px-2 font-semibold text-dark" style="font-size: 0.85rem;" value="@{{label}}" placeholder="Deskripsi tingkatan nilai...">
        </div>
        <button type="button" class="btn btn-link text-danger p-1 me-1" onclick="$(this).parent().remove()" title="Hapus Level">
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

        $('#btnSaveTemplate').prop('disabled', true).html('<i class="spinner-border spinner-border-sm me-2"></i> Menyimpan...');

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
                    $('#btnSaveTemplate').prop('disabled', false).html('<i class="bi bi-save me-1"></i> Simpan Template');
                }
            },
            error: function(xhr) {
                let msg = 'Terjadi kesalahan sistem.';
                try {
                    let r = JSON.parse(xhr.responseText);
                    if (r.message) msg = r.message;
                } catch(e) {}
                Swal.fire('Error', msg, 'error');
                $('#btnSaveTemplate').prop('disabled', false).html('<i class="bi bi-save me-1"></i> Simpan Template');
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
        badge.parent().removeClass('text-danger text-warning').addClass('text-success');
    } else if (total > 100) {
        badge.parent().removeClass('text-success text-warning').addClass('text-danger');
    } else {
        badge.parent().removeClass('text-success text-danger').addClass('text-warning');
    }
}

function showAiGenerateModal() {
    const jenisPraktik = $('select[name="jenis_praktik"]').val();
    const mapelText = $('select[name="mapel_id"] option:selected').text();

    Swal.fire({
        title: '<i class="bi bi-magic text-success"></i> AI Auto Generate Rubrik',
        html: `
            <div class="text-start">
                <label class="form-label text-[0.875em] text-muted mb-2">Topik / Deskripsi Praktik:</label>
                <input type="text" id="aiTopik" class="form-control mb-2" value="${mapelText !== '— Umum / Semua Mapel —' ? mapelText : 'Praktik Kejuruan'}" placeholder="Contoh: Merakit Jaringan LAN">
                <small class="text-muted block">
                    <i class="bi bi-info-circle me-1"></i>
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
