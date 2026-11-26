@extends('layouts.cbt_admin')

@section('title', 'Laporan Harian Pelaksanaan Ujian')
@section('page-title', 'Laporan Harian')
@section('page-icon', 'bi-calendar-day')
@section('page-subtitle', 'Rekap kehadiran, kendala, dan pengawas per sesi pada satu tanggal')

@section('content')
<div x-data="laporanHarian('{{ $tanggal }}')" x-init="muat()">

    {{-- ── Toolbar ──────────────────────────────────────────────────────────── --}}
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-2">
            <div>
                <label class="mb-1 block text-xs font-semibold text-ink-muted" for="harian_tanggal">Tanggal laporan</label>
                <input type="date" id="harian_tanggal"
                       class="w-[170px] rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                       x-model="tanggal" @change="muat()">
            </div>
            <x-admin::button type="button" variant="outline" size="sm" icon="bi bi-arrow-clockwise" @click="muat()">
                Muat ulang
            </x-admin::button>
        </div>
        <div class="flex items-center gap-2">
            <span class="text-xs text-ink-muted" x-text="judulTanggal"></span>
            <x-admin::button variant="primary" size="sm" icon="bi bi-printer" x-bind:href="cetakUrl" target="_blank" rel="noopener">
                Cetak laporan
            </x-admin::button>
        </div>
    </div>

    <x-admin::card x-show="loading" class="mb-4" padding="p-4">
        <div class="text-center text-xs text-ink-muted">
            <span class="mr-2 inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Menyusun laporan…
        </div>
    </x-admin::card>

    <x-admin::card x-show="!loading && error" class="mb-4 border-red-200 dark:border-red-900/50" padding="p-3">
        <div class="text-xs text-red-600 dark:text-red-400" x-text="error"></div>
    </x-admin::card>

    <template x-if="data">
        <div>
            {{-- ── Ringkasan ───────────────────────────────────────────────── --}}
            <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-5">
                <x-admin::card padding="p-3.5">
                    <div class="text-xs text-ink-muted">Seharusnya hadir</div>
                    <div class="mt-0.5 text-2xl font-bold text-ink-strong" x-text="data.total.total_seharusnya"></div>
                    <div class="text-xs text-ink-muted">sistem: <span x-text="data.total.total_sistem"></span> peserta</div>
                </x-admin::card>
                <x-admin::card padding="p-3.5">
                    <div class="text-xs text-ink-muted">Hadir</div>
                    <div class="mt-0.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400" x-text="data.total.total_hadir"></div>
                    <div class="text-xs text-ink-muted" x-text="persentase"></div>
                </x-admin::card>
                <x-admin::card padding="p-3.5">
                    <div class="text-xs text-ink-muted">Tidak hadir</div>
                    <div class="mt-0.5 text-2xl font-bold text-red-600 dark:text-red-400" x-text="data.total.total_tidak_hadir"></div>
                    <div class="text-xs text-ink-muted"><span x-text="data.total.total_mulai"></span> mulai ujian</div>
                </x-admin::card>
                <x-admin::card padding="p-3.5">
                    <div class="text-xs text-ink-muted">Sesi terisi Berita Acara</div>
                    <div class="mt-0.5 text-2xl font-bold text-ink-strong" x-text="`${data.total.sesi_terisi}/${data.total.sesi_terisi + data.total.sesi_kosong}`"></div>
                    <div class="text-xs text-amber-600 dark:text-amber-400" x-show="data.total.sesi_kosong > 0"
                         x-text="`${data.total.sesi_kosong} sesi belum dilaporkan`"></div>
                </x-admin::card>
                <x-admin::card padding="p-3.5">
                    <div class="text-xs text-ink-muted">Rentang waktu</div>
                    <div class="mt-0.5 text-base font-bold text-ink-strong" x-text="`${data.rentang_waktu.jam_mulai || '-'} – ${data.rentang_waktu.jam_selesai || '-'}`"></div>
                    <div class="text-xs text-ink-muted" x-text="(data.rentang_waktu.jenis_ujian || []).join(', ') || '-'"></div>
                </x-admin::card>
            </div>

            <div class="mb-4 flex flex-wrap items-center gap-1.5 rounded-xl border border-line bg-surface-muted px-4 py-3 text-xs text-ink">
                <i class="bi bi-journals text-ink-muted"></i>
                <span x-text="data.catatan"></span>
                <span class="font-semibold text-red-600 dark:text-red-400" x-show="data.total.selisih !== 0"
                      x-text="` Selisih hadir+tidak hadir terhadap jumlah seharusnya: ${data.total.selisih}.`"></span>
            </div>

            {{-- ── Rekap per Mata Pelajaran ────────────────────────────────── --}}
            <x-admin::card title="Rekap per Mata Pelajaran" icon="bi bi-book" class="mb-4" padding="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">Mata Pelajaran</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Terdaftar</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Seharusnya</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Hadir</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Tidak Hadir</th>
                                <th scope="col" class="px-4 py-2.5 text-center font-semibold">Sesi dilaporkan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="m in data.per_mapel" :key="m.subject">
                                <tr class="align-middle transition hover:bg-surface-muted">
                                    <td class="px-4 py-2.5 font-semibold text-ink-strong" x-text="m.subject"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="m.peserta"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="m.seharusnya"></td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-emerald-600 dark:text-emerald-400" x-text="m.hadir"></td>
                                    <td class="px-3 py-2.5 text-center text-red-600 dark:text-red-400" x-text="m.tidak_hadir"></td>
                                    <td class="px-4 py-2.5 text-center text-ink" x-text="`${m.jml_terisi}/${m.jml_sesi}`"></td>
                                </tr>
                            </template>
                            <tr x-show="data.per_mapel.length === 0">
                                <td colspan="6" class="py-6 text-center text-xs text-ink-muted">Tidak ada jadwal ujian pada tanggal ini.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Rinci per Sesi ──────────────────────────────────────────── --}}
            <x-admin::card title="Rinci per Sesi (ruang &amp; sesi)" icon="bi bi-person-workspace" class="mb-4" padding="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">Mata Pelajaran</th>
                                <th scope="col" class="px-3 py-2.5 text-left font-semibold">Ruang / Sesi</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Waktu</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Seharusnya</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Hadir</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Absen</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Mulai</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">Berita Acara</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="u in data.unit" :key="`${u.schedule_id}-${u.room_id}-${u.session_id}`">
                                <tr class="align-middle transition hover:bg-surface-muted">
                                    <td class="px-4 py-2.5">
                                        <span class="font-semibold text-ink-strong" x-text="u.subject"></span>
                                        <div class="text-[0.7rem] text-ink-muted" x-text="(u.kelas || []).join(', ')"></div>
                                    </td>
                                    <td class="px-3 py-2.5 text-ink" x-text="`${u.room_name} / ${u.session_name}`"></td>
                                    <td class="px-3 py-2.5 text-center font-mono text-ink-muted" x-text="`${u.jam_mulai || '-'} – ${u.jam_selesai || '-'}`"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="u.expected"></td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-emerald-600 dark:text-emerald-400" x-text="u.present"></td>
                                    <td class="px-3 py-2.5 text-center text-red-600 dark:text-red-400" x-text="u.absent"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="u.started"></td>
                                    <td class="px-4 py-2.5">
                                        <template x-if="u.ada_berita_acara">
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold"
                                                  :class="u.lengkap
                                                      ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                      : 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'"
                                                  x-text="u.lengkap ? 'lengkap' : 'perlu dicek'"></span>
                                        </template>
                                        <template x-if="!u.ada_berita_acara">
                                            <a class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted no-underline transition hover:bg-surface"
                                               :href="arsipUrl" title="Isikan Berita Acara untuk sesi ini">
                                                belum diisi
                                            </a>
                                        </template>
                                        <span class="ml-1 text-xs text-red-600 dark:text-red-400" x-show="u.selisih !== 0"
                                              x-text="`selisih ${u.selisih}`"></span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="data.unit.length === 0">
                                <td colspan="8" class="py-6 text-center text-xs text-ink-muted">
                                    Belum ada sesi teralokasi pada tanggal ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Peserta Tidak Hadir ─────────────────────────────────────── --}}
            <x-admin::card class="mb-4" padding="p-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/40 px-4 py-3">
                    <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                        <i class="bi bi-person-x text-primary"></i> Peserta Tidak Hadir
                        (<span x-text="data.absen_rinci.length"></span>)
                    </h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">No. Peserta</th>
                                <th scope="col" class="px-3 py-2.5 text-left font-semibold">Nama</th>
                                <th scope="col" class="px-3 py-2.5 text-left font-semibold">Kelas</th>
                                <th scope="col" class="px-3 py-2.5 text-left font-semibold">Alasan</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">Mata Pelajaran / Ruang / Sesi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="(a, i) in data.absen_rinci" :key="i">
                                <tr class="align-middle transition hover:bg-surface-muted">
                                    <td class="px-4 py-2.5 font-mono text-ink-muted" x-text="a.participant_number || a.student_id"></td>
                                    <td class="px-3 py-2.5 font-semibold text-ink-strong" x-text="a.name"></td>
                                    <td class="px-3 py-2.5 text-ink" x-text="a.class_name || '-'"></td>
                                    <td class="px-3 py-2.5">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink" x-text="a.reason"></span>
                                        <span class="text-xs text-ink-muted" x-text="a.note ? ' — ' + a.note : ''"></span>
                                    </td>
                                    <td class="px-4 py-2.5 text-ink" x-text="`${a.subject} / ${a.room_name} / ${a.session_name}`"></td>
                                </tr>
                            </template>
                            <tr x-show="data.absen_rinci.length === 0">
                                <td colspan="5" class="py-5 text-center text-xs text-emerald-600 dark:text-emerald-400">Seluruh peserta tercatat hadir.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Pengawas & Kendala ──────────────────────────────────────── --}}
            <div class="mb-4 grid grid-cols-12 gap-4">
                <x-admin::card title="Pengawas Bertugas" icon="bi bi-shield-check" class="col-span-12 lg:col-span-6" padding="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-xs">
                            <tbody class="divide-y divide-line">
                                <template x-for="(p, i) in data.pengawas" :key="i">
                                    <tr class="align-middle transition hover:bg-surface-muted">
                                        <td class="px-4 py-2.5">
                                            <span class="font-semibold text-ink-strong" x-text="p.name"></span>
                                            <span class="text-ink-muted" x-text="p.nip ? ' · ' + p.nip : ''"></span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right text-ink-muted"
                                            x-text="`${p.subject} · ${p.room_name} / ${p.session_name}`"></td>
                                    </tr>
                                </template>
                                <tr x-show="data.pengawas.length === 0">
                                    <td colspan="2" class="py-5 text-center text-xs text-ink-muted">Belum ada data pengawas.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </x-admin::card>

                <x-admin::card title="Kendala &amp; Tindak Lanjut" icon="bi bi-exclamation-triangle" class="col-span-12 lg:col-span-6" padding="p-0">
                    <div class="p-4">
                        <template x-if="data.kendala.length === 0">
                            <div class="text-xs text-emerald-600 dark:text-emerald-400">Tidak ada kendala dilaporkan.</div>
                        </template>
                        <template x-for="(k, i) in data.kendala" :key="i">
                            <div class="mb-3 border-l-2 border-red-400 pl-3">
                                <div class="text-xs font-semibold text-ink-strong" x-text="`${k.subject} · ${k.room_name} / ${k.session_name}`"></div>
                                <div class="text-xs text-ink" x-text="k.obstacles"></div>
                                <div class="text-xs text-ink-muted" x-show="k.solutions" x-text="'Tindak lanjut: ' + k.solutions"></div>
                            </div>
                        </template>
                    </div>
                </x-admin::card>
            </div>

            {{-- ── Berita Acara di luar jadwal + lampiran ──────────────────── --}}
            <x-admin::card title="Berita Acara Tidak Cocok dengan Jadwal Hari Ini" icon="bi bi-file-earmark-x" class="mb-4" x-show="data.berita_acara_luar_jadwal.length > 0" padding="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <tbody class="divide-y divide-line">
                            <template x-for="b in data.berita_acara_luar_jadwal" :key="b.report_id">
                                <tr class="align-middle transition hover:bg-surface-muted">
                                    <td class="px-4 py-2.5 font-semibold text-ink-strong" x-text="b.title"></td>
                                    <td class="px-3 py-2.5 text-ink" x-text="`${b.room_name || '-'} / ${b.session_name || '-'}`"></td>
                                    <td class="px-4 py-2.5 text-right font-mono text-ink" x-text="`${b.present}/${b.expected}`"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            <x-admin::card title="Dokumentasi" icon="bi bi-images" x-show="(data.lampiran_foto || []).length > 0" padding="p-0">
                <div class="flex flex-wrap gap-2 p-4">
                    <template x-for="(foto, i) in data.lampiran_foto" :key="i">
                        <img :src="fotoUrl(foto)" loading="lazy" alt="Dokumentasi pelaksanaan ujian"
                             class="h-24 w-32 rounded-lg border border-line object-cover shadow-xs">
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
