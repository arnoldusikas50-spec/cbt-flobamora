@extends('layouts.cbt_admin')
@section('title', 'Penugasan Guru & Mapping Mata Pelajaran')
@section('page-title', 'Penugasan Guru')
@section('page-icon', 'bi-briefcase-fill')
@section('page-subtitle', 'Manajemen jabatan fungsional dan mapping mata pelajaran & rombel')

{{-- Remah lebih pendek dari page-title: roti panjang "Penugasan Guru" mengulang
     judul h3 tepat di baris berikutnya. --}}
@section('breadcrumbs')
    <li class="breadcrumb-item active">Penugasan Mapel</li>
@endsection

@section('content')

        <div class="alert alert-info border-0 rounded-3 p-3 mb-4 shadow-sm d-flex align-items-center gap-2">
            <i class="bi bi-info-circle-fill fs-5 text-primary"></i>
            <div class="small">
                Tentukan jabatan utama dan mata pelajaran yang diampu oleh <b>{{ $guru->name }}</b> pada Tahun Pelajaran <b>{{ $activeTp->year ?? '2025/2026' }}</b> (Semester {{ $activeSmt->semester ?? 'Ganjil' }}).
            </div>
        </div>

        <form id="formPenugasan" action="{{ route('cbt.admin.master.guru.save_mapel', $guru->id) }}" method="POST">
            @csrf
            <input type="hidden" name="id_guru" value="{{ $guru->id }}">

            <div class="card pas-card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3">
                            <i class="bi bi-person-badge fs-5"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">Konfigurasi Tugas &amp; Jabatan</h6>
                            <span class="small text-muted">Pilih jabatan fungsional dan beban mengajar</span>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('cbt.admin.master.guru.index') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-3 shadow-sm">
                            <i class="bi bi-save me-1"></i> Simpan Penugasan
                        </button>
                    </div>
                </div>

                <div class="card-body p-4">
                    <div class="row g-4">
                        <!-- Left Pillar: Jabatan & Selection -->
                        <div class="col-lg-5">
                            <div class="p-3 bg-light rounded-3 border mb-4">
                                <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-star-fill text-warning me-2"></i>Jabatan Utama</h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Pilih Jabatan</label>
                                    <select class="form-select" name="level" id="levelSelector">
                                        @foreach ($levels as $lId => $lName)
                                            <option value="{{ $lId }}" {{ $guru->level == $lId ? 'selected' : '' }}>{{ $lName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div id="div-wali" class="{{ $guru->level == '4' ? '' : 'd-none' }}">
                                    <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Penugasan Wali Kelas</label>
                                    <select class="form-select" name="kelas_wali" id="kelas_wali">
                                        <option value="">-- Pilih Rombel --</option>
                                        @foreach ($kelass as $k)
                                            <option value="{{ $k->id }}" {{ $guru->classroom_id == $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-folder-fill text-primary me-2"></i>Beban Mengajar</h6>
                                
                                <div class="mb-4">
                                    <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Pilihan Mata Pelajaran</label>
                                    <div class="bg-white p-3 border rounded-3" style="max-height: 220px; overflow-y: auto;">
                                        @php
                                            $assignedMapelIds = array_column($guru->mapels, 'id_mapel');
                                        @endphp
                                        @foreach ($mapels as $m)
                                            <div class="form-check mb-2">
                                                <input class="form-check-input mapel-checkbox" type="checkbox" name="mapel[]" value="{{ $m->id }}" id="mapel_{{ $m->id }}" data-nama="{{ $m->name }}" {{ in_array($m->id, $assignedMapelIds) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold text-dark" for="mapel_{{ $m->id }}">
                                                    {{ $m->name }} <span class="text-muted fw-normal">({{ $m->code }})</span>
                                                </label>
                                                <input type="hidden" name="nama_mapel{{ $m->id }}" value="{{ $m->name }}">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="mb-0">
                                    <label class="form-label small fw-bold text-muted text-uppercase tracking-wider">Kegiatan Ekstrakurikuler</label>
                                    <div class="bg-white p-3 border rounded-3" style="max-height: 180px; overflow-y: auto;">
                                        @php
                                            $assignedEkstraIds = array_column($guru->ekstras, 'id_ekstra');
                                        @endphp
                                        @foreach ($ekskul as $exId => $exName)
                                            <div class="form-check mb-2">
                                                <input class="form-check-input ekstra-checkbox" type="checkbox" name="ekstra[]" value="{{ $exId }}" id="ekstra_{{ $exId }}" data-nama="{{ $exName }}" {{ in_array($exId, $assignedEkstraIds) ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold text-dark" for="ekstra_{{ $exId }}">
                                                    {{ $exName }}
                                                </label>
                                                <input type="hidden" name="nama_ekstra{{ $exId }}" value="{{ $exName }}">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Pillar: Mapping Rows -->
                        <div class="col-lg-7">
                            <div class="card border-0 bg-light p-4 h-100 rounded-3">
                                <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-grid-3x3-gap-fill text-info me-2"></i>Pemetaan Kelas &amp; Rombel</h6>
                                
                                <div id="mapping-container">
                                    <div id="mapping-empty" class="text-center py-5 {{ (!empty($assignedMapelIds) || !empty($assignedEkstraIds)) ? 'd-none' : '' }}">
                                        <i class="bi bi-diagram-3 text-muted display-4 d-block mb-2"></i>
                                        <p class="text-muted small">Pilih mata pelajaran atau ekstrakurikuler di sebelah kiri untuk membuka pemetaan kelas.</p>
                                    </div>

                                    <div id="mapel-cards-container">
                                        <!-- Dinamis dirender JS atau server -->
                                        @foreach ($mapels as $m)
                                            @php
                                                $isAssigned = in_array($m->id, $assignedMapelIds);
                                                $activeClasses = [];
                                                if ($isAssigned) {
                                                    foreach ($guru->mapels as $gm) {
                                                        if (($gm['id_mapel'] ?? 0) == $m->id) {
                                                            $activeClasses = $gm['kelas'] ?? [];
                                                            break;
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <div class="card border-0 shadow-sm rounded-3 mb-3 mapel-card {{ $isAssigned ? '' : 'd-none' }}" id="card-mapel-{{ $m->id }}">
                                                <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center">
                                                    <div class="fw-bold text-dark small">
                                                        <i class="bi bi-book-fill text-primary me-1"></i> {{ $m->name }}
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 select-all-classes" data-target="kelasmapel{{ $m->id }}">Pilih Semua</button>
                                                </div>
                                                <div class="card-body p-3">
                                                    <div class="row g-2">
                                                        @foreach ($kelass as $k)
                                                            <div class="col-4 col-md-3">
                                                                <div class="form-check">
                                                                    <input class="form-check-input kelasmapel{{ $m->id }}" type="checkbox" name="kelasmapel{{ $m->id }}[]" value="{{ $k->name }}" id="km_{{ $m->id }}_{{ $k->id }}" {{ in_array($k->name, $activeClasses) ? 'checked' : '' }}>
                                                                    <label class="form-check-label small text-dark" for="km_{{ $m->id }}_{{ $k->id }}">{{ $k->name }}</label>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div id="ekstra-cards-container">
                                        @foreach ($ekskul as $exId => $exName)
                                            @php
                                                $isAssigned = in_array($exId, $assignedEkstraIds);
                                                $activeClasses = [];
                                                if ($isAssigned) {
                                                    foreach ($guru->ekstras as $ge) {
                                                        if (($ge['id_ekstra'] ?? 0) == $exId) {
                                                            $activeClasses = $ge['kelas'] ?? [];
                                                            break;
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <div class="card border-0 shadow-sm rounded-3 mb-3 ekstra-card {{ $isAssigned ? '' : 'd-none' }}" id="card-ekstra-{{ $exId }}">
                                                <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center">
                                                    <div class="fw-bold text-dark small">
                                                        <i class="bi bi-award-fill text-warning me-1"></i> Ekstrakurikuler: {{ $exName }}
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 select-all-classes" data-target="kelasekstra{{ $exId }}">Pilih Semua</button>
                                                </div>
                                                <div class="card-body p-3">
                                                    <div class="row g-2">
                                                        @foreach ($kelass as $k)
                                                            <div class="col-4 col-md-3">
                                                                <div class="form-check">
                                                                    <input class="form-check-input kelasekstra{{ $exId }}" type="checkbox" name="kelasekstra{{ $exId }}[]" value="{{ $k->name }}" id="ke_{{ $exId }}_{{ $k->id }}" {{ in_array($k->name, $activeClasses) ? 'checked' : '' }}>
                                                                    <label class="form-check-label small text-dark" for="ke_{{ $exId }}_{{ $k->id }}">{{ $k->name }}</label>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        $('#levelSelector').on('change', function () {
            if ($(this).val() == '4') {
                $('#div-wali').removeClass('d-none');
            } else {
                $('#div-wali').addClass('d-none');
            }
        });

        $('.mapel-checkbox').on('change', function () {
            const mapelId = $(this).val();
            if ($(this).is(':checked')) {
                $(`#card-mapel-${mapelId}`).removeClass('d-none');
            } else {
                $(`#card-mapel-${mapelId}`).addClass('d-none');
                $(`.kelasmapel${mapelId}`).prop('checked', false);
            }
            checkEmptyState();
        });

        $('.ekstra-checkbox').on('change', function () {
            const ekstraId = $(this).val();
            if ($(this).is(':checked')) {
                $(`#card-ekstra-${ekstraId}`).removeClass('d-none');
            } else {
                $(`#card-ekstra-${ekstraId}`).addClass('d-none');
                $(`.kelasekstra${ekstraId}`).prop('checked', false);
            }
            checkEmptyState();
        });

        $(document).on('click', '.select-all-classes', function () {
            const targetClass = $(this).data('target');
            const inputs = $(`.${targetClass}`);
            const allChecked = inputs.filter(':checked').length === inputs.length;
            inputs.prop('checked', !allChecked);
            $(this).text(allChecked ? 'Pilih Semua' : 'Batal Semua');
        });

        function checkEmptyState() {
            const hasChecked = $('.mapel-checkbox:checked').length > 0 || $('.ekstra-checkbox:checked').length > 0;
            if (hasChecked) {
                $('#mapping-empty').addClass('d-none');
            } else {
                $('#mapping-empty').removeClass('d-none');
            }
        }

        $('#formPenugasan').on('submit', function (e) {
            e.preventDefault();
            const form = $(this);

            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function (res) {
                    if (res.status) {
                        Swal.fire('Berhasil!', res.message || 'Penugasan guru berhasil disimpan.', 'success').then(() => {
                            window.location.href = '{{ route('cbt.admin.master.guru.index') }}';
                        });
                    } else {
                        Swal.fire('Gagal!', res.message || 'Gagal menyimpan penugasan.', 'error');
                    }
                },
                error: function () {
                    Swal.fire('Error!', 'Terjadi kesalahan sistem saat menyimpan penugasan.', 'error');
                }
            });
        });
    });
</script>
@endpush
