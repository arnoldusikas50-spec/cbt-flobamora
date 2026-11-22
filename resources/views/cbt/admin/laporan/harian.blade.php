@extends('layouts.cbt_admin')

@section('title', 'Laporan Harian Pelaksanaan Ujian')
@section('page-title', 'Laporan Harian')
@section('page-icon', 'bi-calendar-day')
@section('page-subtitle', 'Rekap kehadiran, kendala, dan pengawas per sesi pada satu tanggal')

@section('content')
@php
    $inpSm = 'rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $lbl = 'mb-1 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400';
    $btnBase = 'inline-flex items-center justify-center gap-1 rounded-lg text-xs font-semibold transition focus:outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-60';
    $btnPrimary = $btnBase.' bg-primary px-3 py-1.5 text-white shadow-xs hover:opacity-90 focus-visible:ring-primary';
    $btnSoft = $btnBase.' border border-primary/40 bg-surface px-3 py-1.5 text-primary hover:bg-primary/5 focus-visible:ring-primary';
    $badgePill = 'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold';
    $badgeOk = $badgePill.' border-emerald-300 bg-emerald-50 text-emerald-700';
    $badgeWarn = $badgePill.' border-amber-300 bg-amber-50 text-amber-700';
    $badgeNeutral = $badgePill.' border-slate-300 bg-slate-100 text-slate-600';
    $cardHead = 'flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3';
    $cardTitle = 'flex items-center gap-2 text-sm font-bold text-slate-800 dark:text-slate-100';
    $th = 'px-3 py-2.5 text-left font-semibold';
    $thC = 'px-3 py-2.5 text-center font-semibold';
    $emptyRow = 'py-3 text-center text-xs text-slate-500';
@endphp

<div x-data="laporanHarian('{{ $tanggal }}')" x-init="muat()">

    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
        <div class="flex items-end gap-2">
            <div>
                <label class="{{ $lbl }}" for="harian_tanggal">Tanggal laporan</label>
                <input type="date" id="harian_tanggal" class="{{ $inpSm }} w-[170px]" x-model="tanggal"
                       @change="muat()">
            </div>
            <button type="button" class="{{ $btnSoft }}" @click="muat()">
                <i class="bi bi-arrow-clockwise"></i> Muat ulang
            </button>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs text-slate-500" x-text="judulTanggal"></span>
            <a class="{{ $btnPrimary }}" :href="cetakUrl" target="_blank" rel="noopener">
                <i class="bi bi-printer"></i> Cetak laporan
            </a>
        </div>
    </div>

    <x-admin::card x-show="loading" class="mb-3" padding="p-0">
        <div class="px-4 py-4 text-center text-xs text-slate-500">
            <span class="mr-2 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyusun laporan…
        </div>
    </x-admin::card>

    <x-admin::card x-show="!loading && error" class="mb-3 border border-red-200" padding="p-0">
        <div class="px-4 py-3 text-xs text-red-600" x-text="error"></div>
    </x-admin::card>

    <template x-if="data">
        <div>
            {{-- ── Ringkasan ───────────────────────────────────────────────── --}}
            <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-5">
                <x-admin::card padding="p-0">
                    <div class="px-4 py-3">
                        <div class="text-xs text-slate-500">Seharusnya hadir</div>
                        <div class="text-2xl font-bold text-slate-800" x-text="data.total.total_seharusnya"></div>
                        <div class="text-xs text-slate-400">sistem: <span x-text="data.total.total_sistem"></span> peserta</div>
                    </div>
                </x-admin::card>
                <x-admin::card padding="p-0">
                    <div class="px-4 py-3">
                        <div class="text-xs text-slate-500">Hadir</div>
                        <div class="text-2xl font-bold text-emerald-600" x-text="data.total.total_hadir"></div>
                        <div class="text-xs text-slate-400" x-text="persentase"></div>
                    </div>
                </x-admin::card>
                <x-admin::card padding="p-0">
                    <div class="px-4 py-3">
                        <div class="text-xs text-slate-500">Tidak hadir</div>
                        <div class="text-2xl font-bold text-red-600" x-text="data.total.total_tidak_hadir"></div>
                        <div class="text-xs text-slate-400"><span x-text="data.total.total_mulai"></span> mulai ujian</div>
                    </div>
                </x-admin::card>
                <x-admin::card padding="p-0">
                    <div class="px-4 py-3">
                        <div class="text-xs text-slate-500">Sesi terisi Berita Acara</div>
                        <div class="text-2xl font-bold text-slate-800" x-text="`${data.total.sesi_terisi}/${data.total.sesi_terisi + data.total.sesi_kosong}`"></div>
                        <div class="text-xs text-amber-600" x-show="data.total.sesi_kosong > 0"
                             x-text="`${data.total.sesi_kosong} sesi belum dilaporkan`"></div>
                    </div>
                </x-admin::card>
                <x-admin::card padding="p-0">
                    <div class="px-4 py-3">
                        <div class="text-xs text-slate-500">Rentang waktu</div>
                        <div class="text-base font-bold text-slate-800" x-text="`${data.rentang_waktu.jam_mulai || '-'} – ${data.rentang_waktu.jam_selesai || '-'}`"></div>
                        <div class="text-xs text-slate-400" x-text="(data.rentang_waktu.jenis_ujian || []).join(', ') || '-'"></div>
                    </div>
                </x-admin::card>
            </div>

            <div class="mb-4 flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <i class="bi bi-journals text-slate-400"></i>
                <span x-text="data.catatan"></span>
                <span class="font-semibold text-red-600" x-show="data.total.selisih !== 0"
                      x-text="` Selisih hadir+tidak hadir terhadap jumlah seharusnya: ${data.total.selisih}.`"></span>
            </div>

            {{-- ── Peta per mata pelajaran ─────────────────────────────────── --}}
            <x-admin::card class="mb-4" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h4 class="{{ $cardTitle }}"><i class="bi bi-book text-primary-600"></i> Rekap per Mata Pelajaran</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="{{ $th }} px-4">Mata Pelajaran</th>
                                <th class="{{ $thC }}">Terdaftar</th>
                                <th class="{{ $thC }}">Seharusnya</th>
                                <th class="{{ $thC }}">Hadir</th>
                                <th class="{{ $thC }}">Tidak Hadir</th>
                                <th class="{{ $thC }} px-4">Sesi dilaporkan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="m in data.per_mapel" :key="m.subject">
                                <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-2.5" x-text="m.subject"></td>
                                    <td class="px-3 py-2.5 text-center" x-text="m.peserta"></td>
                                    <td class="px-3 py-2.5 text-center" x-text="m.seharusnya"></td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-emerald-600" x-text="m.hadir"></td>
                                    <td class="px-3 py-2.5 text-center text-red-600" x-text="m.tidak_hadir"></td>
                                    <td class="px-3 py-2.5 text-center" x-text="`${m.jml_terisi}/${m.jml_sesi}`"></td>
                                </tr>
                            </template>
                            <tr x-show="data.per_mapel.length === 0">
                                <td colspan="6" class="{{ $emptyRow }}">Tidak ada jadwal ujian pada tanggal ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Rinci per sesi ──────────────────────────────────────────── --}}
            <x-admin::card class="mb-4" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h4 class="{{ $cardTitle }}"><i class="bi bi-person-workspace text-primary-600"></i> Rinci per Sesi (ruang &amp; sesi)</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="{{ $th }} px-4">Mata Pelajaran</th>
                                <th class="{{ $th }}">Ruang / Sesi</th>
                                <th class="{{ $thC }}">Waktu</th>
                                <th class="{{ $thC }}">Seharusnya</th>
                                <th class="{{ $thC }}">Hadir</th>
                                <th class="{{ $thC }}">Absen</th>
                                <th class="{{ $thC }}">Mulai</th>
                                <th class="{{ $th }} px-4">Berita Acara</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="u in data.unit" :key="`${u.schedule_id}-${u.room_id}-${u.session_id}`">
                                <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-2.5 text-xs">
                                        <span x-text="u.subject"></span>
                                        <div class="text-xs text-slate-400" x-text="(u.kelas || []).join(', ')"></div>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs" x-text="`${u.room_name} / ${u.session_name}`"></td>
                                    <td class="px-3 py-2.5 text-center text-xs" x-text="`${u.jam_mulai || '-'} – ${u.jam_selesai || '-'}`"></td>
                                    <td class="px-3 py-2.5 text-center" x-text="u.expected"></td>
                                    <td class="px-3 py-2.5 text-center text-emerald-600" x-text="u.present"></td>
                                    <td class="px-3 py-2.5 text-center text-red-600" x-text="u.absent"></td>
                                    <td class="px-3 py-2.5 text-center" x-text="u.started"></td>
                                    <td class="px-4 py-2.5">
                                        <template x-if="u.ada_berita_acara">
                                            <span class="{{ $badgePill }}"
                                                  :class="u.lengkap ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-amber-300 bg-amber-50 text-amber-700'"
                                                  x-text="u.lengkap ? 'lengkap' : 'perlu dicek'"></span>
                                        </template>
                                        <template x-if="!u.ada_berita_acara">
                                            <a class="{{ $badgeNeutral }} no-underline hover:bg-slate-200" :href="arsipUrl" title="Isikan Berita Acara untuk sesi ini">
                                                belum diisi
                                            </a>
                                        </template>
                                        <span class="ml-1 text-xs text-red-600" x-show="u.selisih !== 0"
                                              x-text="`selisih ${u.selisih}`"></span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="data.unit.length === 0">
                                <td colspan="8" class="{{ $emptyRow }}">
                                    Belum ada sesi teralokasi pada tanggal ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Siswa tidak hadir ───────────────────────────────────────── --}}
            <x-admin::card class="mb-4" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h4 class="{{ $cardTitle }}">
                        <i class="bi bi-person-x text-primary-600"></i> Peserta Tidak Hadir
                        (<span x-text="data.absen_rinci.length"></span>)
                    </h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-[0.68rem] uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="{{ $th }} px-4">No. Peserta</th>
                                <th class="{{ $th }}">Nama</th>
                                <th class="{{ $th }}">Kelas</th>
                                <th class="{{ $th }}">Alasan</th>
                                <th class="{{ $th }} px-4">Mata Pelajaran / Ruang / Sesi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="(a, i) in data.absen_rinci" :key="i">
                                <tr class="align-middle transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-2.5 text-xs" x-text="a.participant_number || a.student_id"></td>
                                    <td class="px-3 py-2.5 text-xs" x-text="a.name"></td>
                                    <td class="px-3 py-2.5 text-xs" x-text="a.class_name || '-'"></td>
                                    <td class="px-3 py-2.5 text-xs">
                                        <span class="{{ $badgeNeutral }}" x-text="a.reason"></span>
                                        <span class="text-xs text-slate-500" x-text="a.note ? ' — ' + a.note : ''"></span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs" x-text="`${a.subject} / ${a.room_name} / ${a.session_name}`"></td>
                                </tr>
                            </template>
                            <tr x-show="data.absen_rinci.length === 0">
                                <td colspan="5" class="py-3 text-center text-xs text-emerald-600">Seluruh peserta tercatat hadir.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Pengawas & kendala ──────────────────────────────────────── --}}
            <div class="mb-4 grid grid-cols-12 gap-4">
                <x-admin::card class="col-span-12 lg:col-span-6" padding="p-0">
                    <div class="{{ $cardHead }}">
                        <h4 class="{{ $cardTitle }}"><i class="bi bi-shield-check text-primary-600"></i> Pengawas Bertugas</h4>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-sm">
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(p, i) in data.pengawas" :key="i">
                                    <tr class="align-middle">
                                        <td class="px-4 py-2.5 text-xs">
                                            <span x-text="p.name"></span>
                                            <span class="text-xs text-slate-400" x-text="p.nip ? ' · ' + p.nip : ''"></span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-xs text-slate-500"
                                            x-text="`${p.subject} · ${p.room_name} / ${p.session_name}`"></td>
                                    </tr>
                                </template>
                                <tr x-show="data.pengawas.length === 0">
                                    <td colspan="2" class="{{ $emptyRow }}">Belum ada data pengawas.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </x-admin::card>

                <x-admin::card class="col-span-12 lg:col-span-6" padding="p-0">
                    <div class="{{ $cardHead }}">
                        <h4 class="{{ $cardTitle }}"><i class="bi bi-exclamation-triangle text-primary-600"></i> Kendala &amp; Tindak Lanjut</h4>
                    </div>
                    <div class="p-4">
                        <template x-if="data.kendala.length === 0">
                            <div class="text-xs text-emerald-600">Tidak ada kendala dilaporkan.</div>
                        </template>
                        <template x-for="(k, i) in data.kendala" :key="i">
                            <div class="mb-3 border-l-2 border-red-400 pl-3">
                                <div class="text-xs font-semibold text-slate-800" x-text="`${k.subject} · ${k.room_name} / ${k.session_name}`"></div>
                                <div class="text-xs text-slate-600" x-text="k.obstacles"></div>
                                <div class="text-xs text-slate-500" x-show="k.solutions" x-text="'Tindak lanjut: ' + k.solutions"></div>
                            </div>
                        </template>
                    </div>
                </x-admin::card>
            </div>

            {{-- ── Berita Acara di luar jadwal + lampiran ──────────────────── --}}
            <x-admin::card class="mb-4" x-show="data.berita_acara_luar_jadwal.length > 0" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h4 class="{{ $cardTitle }}"><i class="bi bi-file-earmark-x text-primary-600"></i> Berita Acara Tidak Cocok dengan Jadwal Hari Ini</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="b in data.berita_acara_luar_jadwal" :key="b.report_id">
                                <tr class="align-middle">
                                    <td class="px-4 py-2.5 text-xs" x-text="b.title"></td>
                                    <td class="px-3 py-2.5 text-xs" x-text="`${b.room_name || '-'} / ${b.session_name || '-'}`"></td>
                                    <td class="px-4 py-2.5 text-right text-xs" x-text="`${b.present}/${b.expected}`"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            <x-admin::card x-show="(data.lampiran_foto || []).length > 0" padding="p-0">
                <div class="{{ $cardHead }}">
                    <h4 class="{{ $cardTitle }}"><i class="bi bi-images text-primary-600"></i> Dokumentasi</h4>
                </div>
                <div class="flex flex-wrap gap-2 p-4">
                    <template x-for="(foto, i) in data.lampiran_foto" :key="i">
                        <img :src="fotoUrl(foto)" loading="lazy" alt="Dokumentasi pelaksanaan ujian"
                             class="h-24 w-32 rounded-md border border-slate-200 object-cover">
                    </template>
                </div>
            </x-admin::card>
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
