@extends('layouts.cbt_admin')

@section('title', 'Laporan Harian Pelaksanaan Ujian')
@section('page-title', 'Laporan Harian')
@section('page-icon', 'ri-calendar-line')
@section('page-subtitle', 'Rekap kehadiran, kendala, dan pengawas per sesi pada satu tanggal')

@section('content')
<div x-data="laporanHarian('{{ $tanggal }}', @js($tanggalTersedia ?? []))" x-init="muat()" class="space-y-4">

    {{-- ── Toolbar ──────────────────────────────────────────────────────────── --}}
    <x-admin::card padding="p-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-ink-muted" for="harian_tanggal">Tanggal Laporan</label>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="geserHari(-1)" title="Hari sebelumnya"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line bg-surface text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong">
                            <i class="ri ri-arrow-left-s-line"></i>
                        </button>
                        <input type="date" id="harian_tanggal"
                               class="w-[155px] rounded-lg border border-line-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink-strong shadow-xs transition focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20"
                               x-model="tanggal" @change="muat()">
                        <button type="button" @click="geserHari(1)" title="Hari berikutnya"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line bg-surface text-ink-muted transition hover:bg-surface-muted hover:text-ink-strong">
                            <i class="ri ri-arrow-right-s-line"></i>
                        </button>
                    </div>
                </div>
                <x-admin::button type="button" variant="secondary" size="sm" @click="keHariIni()">
                    Hari Ini
                </x-admin::button>
                <x-admin::button type="button" variant="outline" size="sm" icon="ri ri-refresh-line" @click="muat()" x-bind:disabled="loading">
                    Muat Ulang
                </x-admin::button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface-muted px-2.5 py-1.5 text-xs font-semibold text-ink-strong"
                      x-show="judulTanggal" x-text="judulTanggal"></span>
                <a :href="cetakUrl" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700 no-underline">
                    <i class="ri ri-printer-fill"></i> Cetak Laporan
                </a>
            </div>
        </div>

        <template x-if="tanggalTersedia.length > 0">
            <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-line pt-3">
                <span class="text-[11px] font-semibold text-ink-muted mr-1">Tanggal ada jadwal:</span>
                <template x-for="tgl in tanggalTersedia" :key="tgl">
                    <button type="button" @click="pilihTanggal(tgl)"
                            :class="tanggal === tgl ? 'border-primary-500 bg-primary-600 text-white' : 'border-line bg-surface-muted text-ink hover:bg-surface'"
                            class="cursor-pointer rounded-md border px-2 py-0.5 font-mono text-[11px] font-semibold transition"
                            x-text="tgl"></button>
                </template>
            </div>
        </template>
    </x-admin::card>

    <x-admin::card x-show="loading" padding="p-6">
        <div class="flex items-center justify-center gap-2 text-xs text-ink-muted">
            <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-primary-600 border-t-transparent"></span>
            <span>Menyusun laporan harian…</span>
        </div>
    </x-admin::card>

    <x-admin::card x-show="!loading && error" class="border-rose-200 dark:border-rose-900/50" padding="p-4">
        <div class="flex items-center gap-2 text-xs font-medium text-rose-600 dark:text-rose-400">
            <i class="ri ri-error-warning-fill"></i>
            <span x-text="error"></span>
        </div>
    </x-admin::card>

    <template x-if="!loading && data">
        <div class="space-y-4">
            {{-- ── Ringkasan ───────────────────────────────────────────────── --}}
            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <x-admin::card padding="p-3.5">
                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Seharusnya Hadir</span>
                        <i class="ri ri-group-line text-primary-500"></i>
                    </div>
                    <div class="mt-1 text-2xl font-bold text-ink-strong" x-text="data.total.total_seharusnya"></div>
                    <div class="mt-0.5 text-[11px] text-ink-muted">Alokasi sistem: <span class="font-semibold" x-text="data.total.total_sistem"></span> peserta</div>
                </x-admin::card>

                <x-admin::card padding="p-3.5">
                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Hadir</span>
                        <i class="ri ri-checkbox-circle-line text-emerald-500"></i>
                    </div>
                    <div class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400" x-text="data.total.total_hadir"></div>
                    <div class="mt-0.5 text-[11px] text-ink-muted" x-text="persentase"></div>
                </x-admin::card>

                <x-admin::card padding="p-3.5">
                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Tidak Hadir</span>
                        <i class="ri ri-user-unfollow-line text-rose-500"></i>
                    </div>
                    <div class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400" x-text="data.total.total_tidak_hadir"></div>
                    <div class="mt-0.5 text-[11px] text-ink-muted"><span class="font-semibold" x-text="data.total.total_mulai"></span> mulai di CBT</div>
                </x-admin::card>

                <x-admin::card padding="p-3.5">
                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Berita Acara</span>
                        <i class="ri ri-file-check-line text-sky-500"></i>
                    </div>
                    <div class="mt-1 text-2xl font-bold text-ink-strong" x-text="`${data.total.sesi_terisi}/${data.total.sesi_terisi + data.total.sesi_kosong}`"></div>
                    <div class="mt-0.5 text-[11px]"
                         :class="data.total.sesi_kosong > 0 ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-emerald-600 dark:text-emerald-400'"
                         x-text="data.total.sesi_kosong > 0 ? `${data.total.sesi_kosong} sesi belum diisi` : 'Semua sesi terisi'"></div>
                </x-admin::card>

                <x-admin::card padding="p-3.5" class="col-span-2 md:col-span-1">
                    <div class="flex items-center justify-between text-xs text-ink-muted">
                        <span>Rentang Waktu</span>
                        <i class="ri ri-time-line text-amber-500"></i>
                    </div>
                    <div class="mt-1 text-base font-bold font-mono text-ink-strong" x-text="`${data.rentang_waktu.jam_mulai || '-'} – ${data.rentang_waktu.jam_selesai || '-'}`"></div>
                    <div class="mt-0.5 truncate text-[11px] text-ink-muted" x-text="(data.rentang_waktu.jenis_ujian || []).join(', ') || 'Belum ada jenis ujian'"></div>
                </x-admin::card>
            </div>

            <div class="flex flex-wrap items-center gap-2 rounded-xl border px-4 py-3 text-xs"
                 :class="data.total.selisih !== 0 || data.total.sesi_kosong > 0
                    ? 'border-amber-200 bg-amber-50/70 text-amber-900 dark:border-amber-900/40 dark:bg-amber-950/30 dark:text-amber-200'
                    : 'border-emerald-200 bg-emerald-50/70 text-emerald-900 dark:border-emerald-900/40 dark:bg-emerald-950/30 dark:text-emerald-200'">
                <i class="ri ri-book-2-line"></i>
                <span x-text="data.catatan"></span>
                <span class="font-semibold text-rose-600 dark:text-rose-400" x-show="data.total.selisih !== 0"
                      x-text="` Selisih hadir + tidak hadir terhadap seharusnya: ${data.total.selisih}.`"></span>
            </div>

            {{-- ── Rekap per Mata Pelajaran ────────────────────────────────── --}}
            <x-admin::card title="Rekap per Mata Pelajaran" icon="ri ri-book-line" padding="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                            <tr>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">Mata Pelajaran</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Terdaftar</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Seharusnya</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Hadir</th>
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Tidak Hadir</th>
                                <th scope="col" class="px-4 py-2.5 text-center font-semibold">Sesi Dilaporkan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="m in data.per_mapel" :key="m.subject">
                                <tr class="align-middle transition hover:bg-surface-muted">
                                    <td class="px-4 py-2.5 font-semibold text-ink-strong" x-text="m.subject"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="m.peserta"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="m.seharusnya"></td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-emerald-600 dark:text-emerald-400" x-text="m.hadir"></td>
                                    <td class="px-3 py-2.5 text-center text-rose-600 dark:text-rose-400" x-text="m.tidak_hadir"></td>
                                    <td class="px-4 py-2.5 text-center">
                                        <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold"
                                              :class="m.jml_terisi === m.jml_sesi ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-amber-300 bg-amber-50 text-amber-700'"
                                              x-text="`${m.jml_terisi}/${m.jml_sesi}`"></span>
                                    </td>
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
            <x-admin::card title="Rinci per Sesi (Ruang & Sesi)" icon="ri ri-user-line" padding="p-0">
                <x-slot:actions>
                    <div class="inline-flex rounded-lg border border-line bg-surface-muted p-0.5 text-[11px] font-semibold">
                        <button type="button" @click="filterStatus = 'semua'"
                                :class="filterStatus === 'semua' ? 'bg-surface text-ink-strong shadow-2xs' : 'text-ink-muted'"
                                class="cursor-pointer rounded-md px-2 py-1 transition">Semua <span class="text-ink-muted" x-text="hitungFilter.semua"></span></button>
                        <button type="button" @click="filterStatus = 'belum'"
                                :class="filterStatus === 'belum' ? 'bg-surface text-ink-strong shadow-2xs' : 'text-ink-muted'"
                                class="cursor-pointer rounded-md px-2 py-1 transition">Belum Diisi <span class="text-ink-muted" x-text="hitungFilter.belum"></span></button>
                        <button type="button" @click="filterStatus = 'cek'"
                                :class="filterStatus === 'cek' ? 'bg-surface text-ink-strong shadow-2xs' : 'text-ink-muted'"
                                class="cursor-pointer rounded-md px-2 py-1 transition">Perlu Dicek <span class="text-ink-muted" x-text="hitungFilter.cek"></span></button>
                        <button type="button" @click="filterStatus = 'revisi'"
                                :class="filterStatus === 'revisi' ? 'bg-surface text-ink-strong shadow-2xs' : 'text-ink-muted'"
                                class="cursor-pointer rounded-md px-2 py-1 transition">Perlu Perbaikan <span class="text-ink-muted" x-text="hitungFilter.revisi"></span></button>
                        <button type="button" @click="filterStatus = 'lengkap'"
                                :class="filterStatus === 'lengkap' ? 'bg-surface text-ink-strong shadow-2xs' : 'text-ink-muted'"
                                class="cursor-pointer rounded-md px-2 py-1 transition">Lengkap <span class="text-ink-muted" x-text="hitungFilter.lengkap"></span></button>
                    </div>
                </x-slot:actions>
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
                                <th scope="col" class="px-3 py-2.5 text-center font-semibold">Mulai CBT</th>
                                <th scope="col" class="px-4 py-2.5 text-left font-semibold">Berita Acara</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            <template x-for="u in unitTersaring" :key="`${u.schedule_id}-${u.room_id}-${u.session_id}`">
                                <tr class="align-middle transition hover:bg-surface-muted">
                                    <td class="px-4 py-2.5">
                                        <span class="font-semibold text-ink-strong" x-text="u.subject"></span>
                                        <div class="text-[0.7rem] text-ink-muted" x-text="(u.kelas || []).join(', ')"></div>
                                    </td>
                                    <td class="px-3 py-2.5 text-ink" x-text="`${u.room_name} / ${u.session_name}`"></td>
                                    <td class="px-3 py-2.5 text-center font-mono text-ink-muted" x-text="`${u.jam_mulai || '-'} – ${u.jam_selesai || '-'}`"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="u.expected"></td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-emerald-600 dark:text-emerald-400" x-text="u.present"></td>
                                    <td class="px-3 py-2.5 text-center text-rose-600 dark:text-rose-400" x-text="u.absent"></td>
                                    <td class="px-3 py-2.5 text-center text-ink" x-text="u.started"></td>
                                    <td class="px-4 py-2.5">
                                        <template x-if="u.ada_berita_acara">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[0.7rem] font-semibold"
                                                      :class="u.lengkap
                                                          ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                                          : 'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300'"
                                                      x-text="(u.lengkap ? 'Lengkap' : 'Perlu dicek') + ' · ' + statusLabel(u.status_report)"></span>
                                                <a class="inline-flex items-center gap-1 rounded-md border border-line bg-surface-muted px-1.5 py-0.5 text-[0.7rem] font-semibold text-ink-muted no-underline transition hover:bg-surface hover:text-primary-600"
                                                   :href="cetakLaporanUrl(u.report_id)" target="_blank" rel="noopener"
                                                   title="Cetak Berita Acara">
                                                    <i class="ri ri-printer-line"></i>
                                                </a>
                                            </div>
                                        </template>
                                        <template x-if="!u.ada_berita_acara">
                                            <a class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-muted px-2 py-0.5 text-[0.7rem] font-semibold text-ink-muted no-underline transition hover:bg-surface hover:text-primary-600"
                                               :href="isiBeritaAcaraUrl(u)" title="Isikan Berita Acara untuk sesi ini">
                                                <i class="ri ri-add-circle-line"></i> Belum diisi
                                            </a>
                                        </template>
                                        <span class="ml-1 text-xs text-rose-600 dark:text-rose-400" x-show="u.ada_berita_acara && u.selisih !== 0"
                                              x-text="`selisih ${u.selisih}`"></span>
                                        <span class="ml-1 text-xs text-amber-600 dark:text-amber-400" x-show="u.ada_berita_acara && u.selisih_sistem !== 0"
                                              x-bind:title="`Alokasi siswa berubah setelah Berita Acara diisi (selisih ${u.selisih_sistem})`"
                                              x-text="`alokasi ${u.selisih_sistem > 0 ? '+' : ''}${u.selisih_sistem}`"></span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="unitTersaring.length === 0">
                                <td colspan="8" class="py-6 text-center text-xs text-ink-muted">
                                    Tidak ada sesi yang sesuai filter pada tanggal ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </x-admin::card>

            {{-- ── Peserta Tidak Hadir ─────────────────────────────────────── --}}
            <x-admin::card padding="p-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface-muted/40 px-4 py-3">
                    <h4 class="flex items-center gap-2 text-sm font-bold text-ink-strong">
                        <i class="ri ri-user-unfollow-line text-primary"></i> Peserta Tidak Hadir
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
            <div class="grid grid-cols-12 gap-4">
                <x-admin::card title="Pengawas Bertugas" icon="ri ri-shield-check-line" class="col-span-12 lg:col-span-6" padding="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-xs">
                            <thead class="border-b border-line bg-surface-muted text-[0.68rem] uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th scope="col" class="px-4 py-2 text-left font-semibold">Pengawas</th>
                                    <th scope="col" class="px-4 py-2 text-right font-semibold">Penugasan</th>
                                </tr>
                            </thead>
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

                <x-admin::card title="Kendala & Tindak Lanjut" icon="ri ri-error-warning-line" class="col-span-12 lg:col-span-6" padding="p-0">
                    <div class="p-4">
                        <template x-if="data.kendala.length === 0">
                            <div class="text-xs text-emerald-600 dark:text-emerald-400">Tidak ada kendala dilaporkan.</div>
                        </template>
                        <template x-for="(k, i) in data.kendala" :key="i">
                            <div class="mb-3 border-l-2 border-rose-400 pl-3 last:mb-0">
                                <div class="text-xs font-semibold text-ink-strong" x-text="`${k.subject} · ${k.room_name} / ${k.session_name}`"></div>
                                <div class="text-xs text-ink" x-text="k.obstacles"></div>
                                <div class="text-xs text-ink-muted" x-show="k.solutions" x-text="'Tindak lanjut: ' + k.solutions"></div>
                            </div>
                        </template>
                    </div>
                </x-admin::card>
            </div>

            {{-- ── Berita Acara di luar jadwal + lampiran ──────────────────── --}}
            <x-admin::card title="Berita Acara Tidak Cocok dengan Jadwal Hari Ini" icon="ri ri-file-close-line" x-show="data.berita_acara_luar_jadwal.length > 0" padding="p-0">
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

            <x-admin::card title="Dokumentasi" icon="ri ri-gallery-line" x-show="(data.lampiran_foto || []).length > 0" padding="p-0">
                <div class="flex flex-wrap gap-2 p-4">
                    <template x-for="(foto, i) in data.lampiran_foto" :key="i">
                        <a :href="fotoUrl(foto)" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg border border-line shadow-xs transition hover:opacity-90">
                            <img :src="fotoUrl(foto)" loading="lazy" alt="Dokumentasi pelaksanaan ujian"
                                 class="h-24 w-32 object-cover">
                        </a>
                    </template>
                </div>
            </x-admin::card>
        </div>
    </template>

</div>
@endsection

@push('scripts')
<script>
function laporanHarian(tanggalAwal, tanggalTersedia = []) {
    return {
        tanggal: tanggalAwal,
        tanggalTersedia: tanggalTersedia,
        filterStatus: 'semua',
        data: null,
        loading: false,
        error: '',
        arsipUrl: '{{ route('cbt.laporan.index') }}',
        cetakBase: '{{ route('cbt.laporan.cetak', '__ID__') }}',

        statusLaporan: { 0: 'Penelaahan', 1: 'Disetujui', 2: 'Perlu Perbaikan' },

        statusLabel(status) {
            return this.statusLaporan[status] ?? 'Penelaahan';
        },

        cetakLaporanUrl(id) {
            return this.cetakBase.replace('__ID__', id);
        },

        isiBeritaAcaraUrl(u) {
            const params = new URLSearchParams({
                ba: '1',
                tanggal: this.tanggal,
                schedule_id: u.schedule_id,
                room_id: u.room_id,
                session_id: u.session_id,
            });
            return `${this.arsipUrl}?${params.toString()}`;
        },

        get judulTanggal() {
            return this.data ? this.data.tanggal_indonesia : '';
        },

        get cetakUrl() {
            return `{{ route('cbt.laporan.harian.cetak') }}?tanggal=${this.tanggal}`;
        },

        get persentase() {
            const p = this.data?.total?.persentase_hadir;
            return p === null || p === undefined ? 'Persentase belum tersedia' : `${p}% kehadiran`;
        },

        get hitungFilter() {
            const units = this.data?.unit || [];
            return {
                semua: units.length,
                belum: units.filter(u => !u.ada_berita_acara).length,
                cek: units.filter(u => u.ada_berita_acara && !u.lengkap).length,
                revisi: units.filter(u => u.status_report === 2).length,
                lengkap: units.filter(u => u.ada_berita_acara && u.lengkap).length,
            };
        },

        get unitTersaring() {
            const units = this.data?.unit || [];
            if (this.filterStatus === 'belum') return units.filter(u => !u.ada_berita_acara);
            if (this.filterStatus === 'cek') return units.filter(u => u.ada_berita_acara && !u.lengkap);
            if (this.filterStatus === 'revisi') return units.filter(u => u.status_report === 2);
            if (this.filterStatus === 'lengkap') return units.filter(u => u.ada_berita_acara && u.lengkap);
            return units;
        },

        fotoUrl(foto) {
            return `{{ asset('') }}${foto}`;
        },

        pilihTanggal(tgl) {
            this.tanggal = tgl;
            this.muat();
        },

        keHariIni() {
            const now = new Date();
            const y = now.getFullYear();
            const m = String(now.getMonth() + 1).padStart(2, '0');
            const d = String(now.getDate()).padStart(2, '0');
            this.tanggal = `${y}-${m}-${d}`;
            this.muat();
        },

        geserHari(delta) {
            const dt = new Date(`${this.tanggal}T00:00:00`);
            if (Number.isNaN(dt.getTime())) return;
            dt.setDate(dt.getDate() + delta);
            const y = dt.getFullYear();
            const m = String(dt.getMonth() + 1).padStart(2, '0');
            const d = String(dt.getDate()).padStart(2, '0');
            this.tanggal = `${y}-${m}-${d}`;
            this.muat();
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
