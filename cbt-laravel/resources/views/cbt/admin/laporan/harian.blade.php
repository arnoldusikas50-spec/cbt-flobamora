@extends('layouts.cbt_admin')

@section('title', 'Laporan Harian Pelaksanaan Ujian')
@section('page-title', 'Laporan Harian')
@section('page-icon', 'bi-calendar-day')
@section('page-subtitle', 'Rekap kehadiran, kendala, dan pengawas per sesi pada satu tanggal')

@section('content')
<div x-data="laporanHarian('{{ $tanggal }}')" x-init="muat()">

    <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
        <div class="flex items-end gap-2">
            <div>
                <label class="form-label mb-1" for="harian_tanggal">Tanggal laporan</label>
                <input type="date" id="harian_tanggal" class="form-control form-control-sm" x-model="tanggal"
                       @change="muat()">
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary inline-flex items-center gap-1" @click="muat()">
                <i class="bi bi-arrow-clockwise"></i> Muat ulang
            </button>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-500" x-text="judulTanggal"></span>
            <a class="btn btn-sm btn-primary inline-flex items-center gap-1" :href="cetakUrl" target="_blank" rel="noopener">
                <i class="bi bi-printer"></i> Cetak laporan
            </a>
        </div>
    </div>

    <div x-show="loading" class="cbt-card mb-3">
        <div class="cbt-card-body text-center py-4 text-slate-500 small">
            <span class="spinner-border spinner-border-sm me-2"></span> Menyusun laporan…
        </div>
    </div>

    <div x-show="!loading && error" class="cbt-card mb-3 border-danger">
        <div class="cbt-card-body py-3 text-danger small" x-text="error"></div>
    </div>

    <template x-if="data">
        <div>
            {{-- ── Ringkasan ───────────────────────────────────────────────── --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-4">
                <div class="cbt-card">
                    <div class="cbt-card-body py-3">
                        <div class="text-xs text-slate-500">Seharusnya hadir</div>
                        <div class="fs-4 fw-bold" x-text="data.total.total_seharusnya"></div>
                        <div class="text-xs text-slate-400">sistem: <span x-text="data.total.total_sistem"></span> peserta</div>
                    </div>
                </div>
                <div class="cbt-card">
                    <div class="cbt-card-body py-3">
                        <div class="text-xs text-slate-500">Hadir</div>
                        <div class="fs-4 fw-bold text-success" x-text="data.total.total_hadir"></div>
                        <div class="text-xs text-slate-400" x-text="persentase"></div>
                    </div>
                </div>
                <div class="cbt-card">
                    <div class="cbt-card-body py-3">
                        <div class="text-xs text-slate-500">Tidak hadir</div>
                        <div class="fs-4 fw-bold text-danger" x-text="data.total.total_tidak_hadir"></div>
                        <div class="text-xs text-slate-400"><span x-text="data.total.total_mulai"></span> mulai ujian</div>
                    </div>
                </div>
                <div class="cbt-card">
                    <div class="cbt-card-body py-3">
                        <div class="text-xs text-slate-500">Sesi terisi Berita Acara</div>
                        <div class="fs-4 fw-bold" x-text="`${data.total.sesi_terisi}/${data.total.sesi_terisi + data.total.sesi_kosong}`"></div>
                        <div class="text-xs text-warning" x-show="data.total.sesi_kosong > 0"
                             x-text="`${data.total.sesi_kosong} sesi belum dilaporkan`"></div>
                    </div>
                </div>
                <div class="cbt-card">
                    <div class="cbt-card-body py-3">
                        <div class="text-xs text-slate-500">Rentang waktu</div>
                        <div class="fs-6 fw-bold" x-text="`${data.rentang_waktu.jam_mulai || '-'} – ${data.rentang_waktu.jam_selesai || '-'}`"></div>
                        <div class="text-xs text-slate-400" x-text="(data.rentang_waktu.jenis_ujian || []).join(', ') || '-'"></div>
                    </div>
                </div>
            </div>

            <div class="alert alert-light border small mb-4">
                <i class="bi bi-Journals me-1"></i> <span x-text="data.catatan"></span>
                <span class="text-danger fw-semibold" x-show="data.total.selisih !== 0"
                      x-text="` Selisih hadir+tidak hadir terhadap jumlah seharusnya: ${data.total.selisih}.`"></span>
            </div>

            {{-- ── Peta per mata pelajaran ─────────────────────────────────── --}}
            <div class="cbt-card mb-4">
                <div class="cbt-card-header">
                    <h4 class="card-title"><i class="bi bi-book"></i> Rekap per Mata Pelajaran</h4>
                </div>
                <div class="cbt-card-body p-0">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Mata Pelajaran</th>
                                <th class="text-center">Terdaftar</th>
                                <th class="text-center">Seharusnya</th>
                                <th class="text-center">Hadir</th>
                                <th class="text-center">Tidak Hadir</th>
                                <th class="text-center pe-4">Sesi dilaporkan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="m in data.per_mapel" :key="m.subject">
                                <tr>
                                    <td class="ps-4" x-text="m.subject"></td>
                                    <td class="text-center" x-text="m.peserta"></td>
                                    <td class="text-center" x-text="m.seharusnya"></td>
                                    <td class="text-center text-success fw-semibold" x-text="m.hadir"></td>
                                    <td class="text-center text-danger" x-text="m.tidak_hadir"></td>
                                    <td class="text-center pe-4" x-text="`${m.jml_terisi}/${m.jml_sesi}`"></td>
                                </tr>
                            </template>
                            <tr x-show="data.per_mapel.length === 0">
                                <td colspan="6" class="text-center text-slate-500 small py-3">Tidak ada jadwal ujian pada tanggal ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Rinci per sesi ──────────────────────────────────────────── --}}
            <div class="cbt-card mb-4">
                <div class="cbt-card-header">
                    <h4 class="card-title"><i class="bi bi-person-workspace"></i> Rinci per Sesi (ruang &amp; sesi)</h4>
                </div>
                <div class="cbt-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Mata Pelajaran</th>
                                    <th>Ruang / Sesi</th>
                                    <th class="text-center">Waktu</th>
                                    <th class="text-center">Seharusnya</th>
                                    <th class="text-center">Hadir</th>
                                    <th class="text-center">Absen</th>
                                    <th class="text-center">Mulai</th>
                                    <th class="pe-4">Berita Acara</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="u in data.unit" :key="`${u.schedule_id}-${u.room_id}-${u.session_id}`">
                                    <tr>
                                        <td class="ps-4 small">
                                            <span x-text="u.subject"></span>
                                            <div class="text-xs text-slate-400" x-text="(u.kelas || []).join(', ')"></div>
                                        </td>
                                        <td class="small" x-text="`${u.room_name} / ${u.session_name}`"></td>
                                        <td class="text-center small" x-text="`${u.jam_mulai || '-'} – ${u.jam_selesai || '-'}`"></td>
                                        <td class="text-center" x-text="u.expected"></td>
                                        <td class="text-center text-success" x-text="u.present"></td>
                                        <td class="text-center text-danger" x-text="u.absent"></td>
                                        <td class="text-center" x-text="u.started"></td>
                                        <td class="pe-4">
                                            <template x-if="u.ada_berita_acara">
                                                <span class="badge"
                                                      :class="u.lengkap ? 'text-bg-success' : 'text-bg-warning'"
                                                      x-text="u.lengkap ? 'lengkap' : 'perlu dicek'"></span>
                                            </template>
                                            <template x-if="!u.ada_berita_acara">
                                                <a class="badge text-bg-secondary" :href="arsipUrl" title="Isikan Berita Acara untuk sesi ini">
                                                    belum diisi
                                                </a>
                                            </template>
                                            <span class="text-xs text-danger ms-1" x-show="u.selisih !== 0"
                                                  x-text="`selisih ${u.selisih}`"></span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="data.unit.length === 0">
                                    <td colspan="8" class="text-center text-slate-500 small py-3">
                                        Belum ada sesi teralokasi pada tanggal ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- ── Siswa tidak hadir ───────────────────────────────────────── --}}
            <div class="cbt-card mb-4">
                <div class="cbt-card-header">
                    <h4 class="card-title">
                        <i class="bi bi-person-x"></i> Peserta Tidak Hadir
                        (<span x-text="data.absen_rinci.length"></span>)
                    </h4>
                </div>
                <div class="cbt-card-body p-0">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">No. Peserta</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Alasan</th>
                                <th class="pe-4">Mata Pelajaran / Ruang / Sesi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(a, i) in data.absen_rinci" :key="i">
                                <tr>
                                    <td class="ps-4 small" x-text="a.participant_number || a.student_id"></td>
                                    <td class="small" x-text="a.name"></td>
                                    <td class="small" x-text="a.class_name || '-'"></td>
                                    <td class="small">
                                        <span class="badge text-bg-light" x-text="a.reason"></span>
                                        <span class="text-xs text-slate-500" x-text="a.note ? ' — ' + a.note : ''"></span>
                                    </td>
                                    <td class="pe-4 small" x-text="`${a.subject} / ${a.room_name} / ${a.session_name}`"></td>
                                </tr>
                            </template>
                            <tr x-show="data.absen_rinci.length === 0">
                                <td colspan="5" class="text-center text-success small py-3">Seluruh peserta tercatat hadir.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Pengawas & kendala ──────────────────────────────────────── --}}
            <div class="grid grid-cols-12 gap-4 mb-4">
                <div class="cbt-card col-span-12 lg:col-span-6">
                    <div class="cbt-card-header">
                        <h4 class="card-title"><i class="bi bi-shield-check"></i> Pengawas Bertugas</h4>
                    </div>
                    <div class="cbt-card-body p-0">
                        <table class="table table-sm mb-0">
                            <tbody>
                                <template x-for="(p, i) in data.pengawas" :key="i">
                                    <tr>
                                        <td class="ps-4 small">
                                            <span x-text="p.name"></span>
                                            <span class="text-xs text-slate-400" x-text="p.nip ? ' · ' + p.nip : ''"></span>
                                        </td>
                                        <td class="pe-4 text-end small text-slate-500"
                                            x-text="`${p.subject} · ${p.room_name} / ${p.session_name}`"></td>
                                    </tr>
                                </template>
                                <tr x-show="data.pengawas.length === 0">
                                    <td colspan="2" class="text-center text-slate-500 small py-3">Belum ada data pengawas.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="cbt-card col-span-12 lg:col-span-6">
                    <div class="cbt-card-header">
                        <h4 class="card-title"><i class="bi bi-exclamation-triangle"></i> Kendala &amp; Tindak Lanjut</h4>
                    </div>
                    <div class="cbt-card-body">
                        <template x-if="data.kendala.length === 0">
                            <div class="text-success small">Tidak ada kendala dilaporkan.</div>
                        </template>
                        <template x-for="(k, i) in data.kendala" :key="i">
                            <div class="border-start border-3 border-danger ps-2 mb-3">
                                <div class="small fw-semibold" x-text="`${k.subject} · ${k.room_name} / ${k.session_name}`"></div>
                                <div class="small" x-text="k.obstacles"></div>
                                <div class="text-xs text-slate-500" x-show="k.solutions" x-text="'Tindak lanjut: ' + k.solutions"></div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ── Berita Acara di luar jadwal + lampiran ──────────────────── --}}
            <div class="cbt-card mb-4" x-show="data.berita_acara_luar_jadwal.length > 0">
                <div class="cbt-card-header">
                    <h4 class="card-title"><i class="bi bi-file-earmark-x"></i> Berita Acara Tidak Cocok dengan Jadwal Hari Ini</h4>
                </div>
                <div class="cbt-card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <template x-for="b in data.berita_acara_luar_jadwal" :key="b.report_id">
                                <tr>
                                    <td class="ps-4 small" x-text="b.title"></td>
                                    <td class="small" x-text="`${b.room_name || '-'} / ${b.session_name || '-'}`"></td>
                                    <td class="text-end pe-4 small" x-text="`${b.present}/${b.expected}`"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="cbt-card" x-show="(data.lampiran_foto || []).length > 0">
                <div class="cbt-card-header">
                    <h4 class="card-title"><i class="bi bi-images"></i> Dokumentasi</h4>
                </div>
                <div class="cbt-card-body">
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(foto, i) in data.lampiran_foto" :key="i">
                            <img :src="fotoUrl(foto)" loading="lazy" alt="Dokumentasi pelaksanaan ujian"
                                 style="height:96px;width:128px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;">
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>

</div>
@endsection

@push('scripts')
<script>
function laporanHarian(tanggalAwal) {
    return {
        tanggal: tanggalAwal,
        data: null,
        loading: false,
        error: '',
        arsipUrl: '{{ route('cbt.laporan.index') }}',

        get judulTanggal() {
            return this.data ? this.data.tanggal_indonesia : '';
        },

        get cetakUrl() {
            return `{{ route('cbt.laporan.harian.cetak') }}?tanggal=${this.tanggal}`;
        },

        get persentase() {
            const p = this.data?.total?.persentase_hadir;
            return p === null || p === undefined ? 'persentase belum tersedia' : `${p}% kehadiran`;
        },

        fotoUrl(foto) {
            return `{{ asset('') }}${foto}`;
        },

        async muat() {
            this.loading = true;
            this.error = '';
            try {
                const r = await fetch(`{{ route('cbt.laporan.harian.data') }}?tanggal=${this.tanggal}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const d = await r.json();
                if (r.ok && d.success) {
                    this.data = d.data;
                } else {
                    this.error = d.message || 'Laporan gagal disusun.';
                }
            } catch (e) {
                this.error = 'Terjadi kesalahan jaringan saat memuat laporan.';
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endpush
