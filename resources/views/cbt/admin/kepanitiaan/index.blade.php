@extends('layouts.cbt_admin')

@section('title', 'SK Kepanitiaan Ujian')
@section('page-title', 'Kepanitiaan & SK Panitia Ujian')
@section('page-icon', 'ri-team-line')
@section('page-subtitle', 'Kelola SK Kepala Sekolah, daftar panitia, susunan & uraian tugas, pengawas ruang, dan cetak PDF resmi')

@section('content')
<div class="fade-in-up space-y-5" x-data="{ openCreate: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-ink-muted">
            Tahun Pelajaran Aktif: <strong class="text-ink-strong">{{ $tpActive?->year ?? '-' }}</strong>
            &bull; Semester: <strong class="text-ink-strong">{{ $smtActive?->semester ?? '-' }}</strong>
        </div>
        <button type="button" @click="openCreate = true"
                style="background-color: #059669;"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-bold text-white shadow-xs transition hover:opacity-90">
            <i class="ri-add-line text-sm"></i> Buat SK Panitia Baru
        </button>
    </div>

    <x-admin::card title="Daftar SK Kepanitiaan" icon="ri ri-file-list-3-line" padding="p-0">
        @if ($items->isEmpty())
            <div class="p-10 text-center text-sm text-ink-muted">
                <i class="ri-team-line mb-2 block text-4xl text-ink-muted/40"></i>
                Belum ada SK Kepanitiaan. Klik <strong>Buat SK Panitia Baru</strong> untuk memulai dari template resmi.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-line bg-surface-muted text-left text-[11px] uppercase tracking-wider text-ink-muted">
                            <th class="px-4 py-2.5">Nomor &amp; Judul SK</th>
                            <th class="px-3 py-2.5">Periode / Jenis</th>
                            <th class="px-3 py-2.5 text-center">Anggota</th>
                            <th class="px-3 py-2.5 text-center">Jabatan</th>
                            <th class="px-3 py-2.5 text-center">Pengawas</th>
                            <th class="px-3 py-2.5 text-center">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($items as $item)
                            <tr class="hover:bg-surface-muted/40">
                                <td class="px-4 py-3">
                                    <a href="{{ route('cbt.admin.kepanitiaan.show', $item->id) }}" class="font-bold text-primary-700 hover:underline">
                                        {{ $item->judul_sk }}
                                    </a>
                                    <div class="mt-0.5 font-mono text-[11px] text-ink-muted">
                                        Nomor: {{ $item->nomor_sk ?: '(Belum diisi)' }}
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-ink-strong">
                                    <div>{{ $item->academicYear?->year ?? '-' }} {{ $item->academicSemester?->semester ? '— '.$item->academicSemester->semester : '' }}</div>
                                    <div class="text-[11px] text-ink-muted">{{ $item->examType?->name ?? $item->singkatan_kegiatan }}</div>
                                </td>
                                <td class="px-3 py-3 text-center font-mono font-bold text-ink-strong">{{ $item->anggota_count }}</td>
                                <td class="px-3 py-3 text-center font-mono font-bold text-ink-strong">{{ $item->susunan_count }}</td>
                                <td class="px-3 py-3 text-center font-mono font-bold text-ink-strong">{{ $item->pengawas_count }}</td>
                                <td class="px-3 py-3 text-center">
                                    <x-admin::badge :variant="$item->status === 'ditetapkan' ? 'success' : ($item->status === 'arsip' ? 'secondary' : 'warning')" size="xs">
                                        {{ ucfirst($item->status) }}
                                    </x-admin::badge>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('cbt.admin.kepanitiaan.show', $item->id) }}"
                                           class="inline-flex h-8 items-center gap-1 rounded-lg border border-primary-200 bg-primary-50 px-2.5 text-[11px] font-bold text-primary-700 hover:bg-primary-100 no-underline">
                                            <i class="ri-edit-line"></i> Kelola
                                        </a>
                                        <a href="{{ route('cbt.admin.kepanitiaan.pdf', $item->id) }}"
                                           class="inline-flex h-8 items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100 no-underline">
                                            <i class="ri-file-pdf-2-line"></i> PDF
                                        </a>
                                        <form method="POST" action="{{ route('cbt.admin.kepanitiaan.destroy', $item->id) }}" class="inline"
                                              onsubmit="return confirm('Hapus SK Kepanitiaan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100" title="Hapus SK">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $items->links() }}</div>
        @endif
    </x-admin::card>

    {{-- Modal Buat SK Panitia Baru --}}
    <div x-show="openCreate" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
         @keydown.escape.window="openCreate = false">
        <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-line bg-surface shadow-2xl" @click.away="openCreate = false">
            <div class="flex items-center justify-between border-b border-line px-5 py-3.5" style="background-color: #059669; color: #fff;">
                <h3 class="text-sm font-bold text-white">Buat SK Kepanitiaan Baru</h3>
                <button type="button" @click="openCreate = false" class="rounded p-1 text-white/80 hover:text-white"><i class="ri-close-line text-xl"></i></button>
            </div>
            <form method="POST" action="{{ route('cbt.admin.kepanitiaan.store') }}" class="space-y-4 p-5">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-semibold text-ink-strong">Judul / Nama Kegiatan SK <span class="text-rose-600">*</span></label>
                    <input type="text" name="judul_sk" required placeholder="Contoh: Panitia Sumatif Akhir Semester (SAS)"
                           class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Nomor SK</label>
                        <input type="text" name="nomor_sk" placeholder="423.7/158/SMAN2.AT/XI/2026"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 font-mono text-xs text-ink-strong">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Singkatan Kegiatan</label>
                        <input type="text" name="singkatan_kegiatan" value="SAS-BK"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 font-mono text-xs uppercase text-ink-strong">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Tahun Pelajaran</label>
                        <select name="academic_year_id" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            @foreach ($academicYears as $ay)
                                <option value="{{ $ay->id }}" {{ $tpActive?->id === $ay->id ? 'selected' : '' }}>{{ $ay->year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Semester</label>
                        <select name="academic_semester_id" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            @foreach ($academicSemesters as $as)
                                <option value="{{ $as->id }}" {{ $smtActive?->id === $as->id ? 'selected' : '' }}>{{ $as->semester }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Tanggal SK</label>
                        <input type="date" name="tanggal_ditetapkan" value="{{ now()->toDateString() }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-ink-strong">Jenis Ujian (Opsional)</label>
                    <select name="exam_type_id" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                        <option value="">— Pilih Jenis Ujian —</option>
                        @foreach ($examTypes as $et)
                            <option value="{{ $et->id }}">{{ $et->optionLabel() }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="rounded-lg bg-emerald-50 px-3 py-2 text-[11px] text-emerald-800">
                    <i class="ri-information-line"></i> Sistem otomatis mengisi template <strong>Menimbang, Mengingat, Diktum,</strong> serta <strong>Susunan Panitia &amp; Uraian Tugas</strong> (Inti + Koordinator) yang dapat Anda sesuaikan setelah dibuat.
                </p>
                <div class="flex justify-end gap-2 border-t border-line pt-3">
                    <x-admin::button variant="secondary" size="sm" @click="openCreate = false">Batal</x-admin::button>
                    <button type="submit" style="background-color: #059669;" class="inline-flex h-9 items-center gap-1.5 rounded-lg px-4 text-xs font-bold text-white hover:opacity-90">
                        <i class="ri-save-3-line"></i> Buat &amp; Lanjutkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
