@extends('layouts.cbt_admin')

@php
    $anggotaMap = $sk->anggota->keyBy('id');
    $susunanInti = $sk->susunan->where('kelompok', 'inti')->values();
    $susunanKoordinator = $sk->susunan->where('kelompok', 'koordinator')->values();
    $diktumList = is_array($sk->diktum) && $sk->diktum !== []
        ? $sk->diktum
        : \App\Support\SkPanitiaTemplate::diktumDefault($sk->judul_sk, $sk->sumber_anggaran ?: 'BOSP');
@endphp

@section('title')Kelola SK — {{ $sk->judul_sk }}@endsection
@section('page-title', 'Kelola SK Kepanitiaan')
@section('page-icon', 'ri-team-line')
@section('page-subtitle'){{ $sk->judul_sk }} &bull; Nomor: {{ $sk->nomor_sk ?: '(Belum diisi)' }}@endsection

@section('content')
<div class="fade-in-up space-y-4" x-data="kepanitiaanPage()">
    <div x-show="aiError" x-cloak class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700" x-text="aiError"></div>
    {{-- Toolbar Atas --}}
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 shadow-xs">
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ([
                ['key' => 'sk', 'label' => '1. Naskah SK', 'icon' => 'ri-file-text-line'],
                ['key' => 'anggota', 'label' => '2. Panitia (Lamp. I)', 'icon' => 'ri-group-line', 'count' => $sk->anggota->count()],
                ['key' => 'susunan', 'label' => '3. Susunan & Uraian (Lamp. II)', 'icon' => 'ri-organization-chart', 'count' => $sk->susunan->count()],
                ['key' => 'pengawas', 'label' => '4. Pengawas (Lamp. III)', 'icon' => 'ri-user-search-line', 'count' => $sk->pengawas->count()],
                ['key' => 'preview', 'label' => '5. Live Preview', 'icon' => 'ri-eye-line'],
            ] as $t)
                <button type="button" @click="tab = '{{ $t['key'] }}'"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-bold transition"
                        :style="tab === '{{ $t['key'] }}' ? 'background-color:#2563eb; border-color:#2563eb; color:#ffffff;' : ''"
                        :class="tab === '{{ $t['key'] }}' ? 'shadow-xs' : 'border-line-strong bg-surface text-ink-strong hover:bg-surface-muted'">
                    <i class="{{ $t['icon'] }}"></i>
                    <span>{{ $t['label'] }}</span>
                    @if(isset($t['count']))
                        <span class="rounded-full px-1.5 py-0.5 font-mono text-[10px]"
                              :style="tab === '{{ $t['key'] }}' ? 'background-color:rgba(255,255,255,0.22);color:#fff;' : 'background-color:#f1f5f9;color:#334155;'">
                            {{ $t['count'] }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('cbt.admin.kepanitiaan.pdf', $sk->id) }}"
               style="background-color: #059669;"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg px-3.5 text-xs font-bold text-white shadow-xs transition hover:opacity-90 no-underline">
                <i class="ri-file-pdf-2-line text-sm"></i> Download PDF SK
            </a>
            <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.admin.kepanitiaan.index') }}">
                Daftar SK
            </x-admin::button>
        </div>
    </div>

    {{-- ══ TAB 1: NASKAH SK ══ --}}
    <div x-show="tab === 'sk'" x-cloak>
        <x-admin::card title="Pengaturan Naskah SK Kepala Sekolah" icon="ri ri-file-edit-line">
            <form method="POST" action="{{ route('cbt.admin.kepanitiaan.update', $sk->id) }}" @submit="if (window.tinymce) tinymce.triggerSave();" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-12 gap-3">
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Judul Kegiatan / SK <span class="text-rose-600">*</span></label>
                        <input type="text" name="judul_sk" value="{{ old('judul_sk', $sk->judul_sk) }}" required
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Nomor SK</label>
                        <input type="text" name="nomor_sk" value="{{ old('nomor_sk', $sk->nomor_sk) }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 font-mono text-xs text-ink-strong">
                    </div>
                    <div class="col-span-6 md:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Singkatan</label>
                        <input type="text" name="singkatan_kegiatan" value="{{ old('singkatan_kegiatan', $sk->singkatan_kegiatan) }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 font-mono text-xs uppercase text-ink-strong">
                    </div>

                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Tahun Pelajaran</label>
                        <select name="academic_year_id" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            @foreach ($academicYears as $ay)
                                <option value="{{ $ay->id }}" {{ (int) $sk->academic_year_id === (int) $ay->id ? 'selected' : '' }}>{{ $ay->year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Semester</label>
                        <select name="academic_semester_id" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            @foreach ($academicSemesters as $as)
                                <option value="{{ $as->id }}" {{ (int) $sk->academic_semester_id === (int) $as->id ? 'selected' : '' }}>{{ $as->semester }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Status SK</label>
                        <select name="status" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            <option value="draft" {{ $sk->status === 'draft' ? 'selected' : '' }}>Draft</option>
                            <option value="ditetapkan" {{ $sk->status === 'ditetapkan' ? 'selected' : '' }}>Ditetapkan</option>
                            <option value="arsip" {{ $sk->status === 'arsip' ? 'selected' : '' }}>Arsip</option>
                        </select>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Tanggal Ditetapkan</label>
                        <input type="date" name="tanggal_ditetapkan" value="{{ $sk->tanggal_ditetapkan?->format('Y-m-d') }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Sumber Anggaran</label>
                        <input type="text" name="sumber_anggaran" value="{{ old('sumber_anggaran', $sk->sumber_anggaran) }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>

                    <div class="col-span-12">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Menimbang (1 poin per baris atau gunakan daftar huruf a, b, c)</label>
                            <button type="button" @click="aiGenerate('menimbang')" :disabled="aiBusy.menimbang"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.menimbang ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.menimbang ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        @php
                            $menimbangInit = is_array($sk->menimbang) && count($sk->menimbang) > 1
                                ? '<ol type="a">'.implode('', array_map(fn($x) => '<li>'.e($x).'</li>', $sk->menimbang)).'</ol>'
                                : (string) (($sk->menimbang[0] ?? ''));
                        @endphp
                        <textarea id="sk-menimbang-editor" name="menimbang_text" rows="5" class="js-tinymce-sk w-full rounded-lg border border-line-strong bg-surface p-3 text-xs leading-relaxed text-ink-strong">{{ $menimbangInit }}</textarea>
                    </div>

                    <div class="col-span-12">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Mengingat (1 dasar hukum per baris atau gunakan daftar angka 1, 2, 3...)</label>
                            <button type="button" @click="aiGenerate('mengingat')" :disabled="aiBusy.mengingat"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.mengingat ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.mengingat ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        @php
                            $mengingatInit = is_array($sk->mengingat) && count($sk->mengingat) > 1
                                ? '<ol>'.implode('', array_map(fn($x) => '<li>'.e($x).'</li>', $sk->mengingat)).'</ol>'
                                : (string) (($sk->mengingat[0] ?? ''));
                        @endphp
                        <textarea id="sk-mengingat-editor" name="mengingat_text" rows="8" class="js-tinymce-sk w-full rounded-lg border border-line-strong bg-surface p-3 text-xs leading-relaxed text-ink-strong">{{ $mengingatInit }}</textarea>
                    </div>

                    <div class="col-span-12 md:col-span-6">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Memperhatikan</label>
                            <button type="button" @click="aiGenerate('memperhatikan')" :disabled="aiBusy.memperhatikan"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.memperhatikan ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.memperhatikan ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        <textarea id="sk-memperhatikan-editor" name="memperhatikan" rows="3" class="js-tinymce-sk-sm w-full rounded-lg border border-line-strong bg-surface p-3 text-xs text-ink-strong">{{ $sk->memperhatikan }}</textarea>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Menetapkan</label>
                            <button type="button" @click="aiGenerate('menetapkan')" :disabled="aiBusy.menetapkan"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.menetapkan ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.menetapkan ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        <textarea id="sk-menetapkan-editor" name="menetapkan" rows="3" class="js-tinymce-sk-sm w-full rounded-lg border border-line-strong bg-surface p-3 text-xs text-ink-strong">{{ $sk->menetapkan }}</textarea>
                    </div>

                    <div class="col-span-12">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Diktum Keputusan (Pertama s.d. Kelima)</label>
                            <button type="button" @click="aiGenerate('diktum')" :disabled="aiBusy.diktum"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.diktum ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.diktum ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        <div class="space-y-2">
                            <template x-for="(dik, idx) in diktumList" :key="idx">
                                <div class="flex items-start gap-2.5">
                                    <input type="text" name="diktum_labels[]" x-model="dik.label"
                                           style="width: 140px;"
                                           class="h-9 shrink-0 rounded-lg border border-line-strong bg-surface px-3 text-xs font-bold text-ink-strong">
                                    <textarea name="diktum_teks[]" rows="2" x-model="dik.teks"
                                              class="flex-1 rounded-lg border border-line-strong bg-surface px-3 py-2 text-xs leading-relaxed text-ink-strong"></textarea>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="col-span-12 border-t border-line pt-3">
                        <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-ink-muted">Penandatangan SK</h4>
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Tempat Ditetapkan</label>
                        <input type="text" name="tempat_ditetapkan" value="{{ $sk->tempat_ditetapkan }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Jabatan</label>
                        <input type="text" name="jabatan_penandatangan" value="{{ $sk->jabatan_penandatangan }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Nama Kepala Sekolah</label>
                        <input type="text" name="nama_penandatangan" value="{{ $sk->nama_penandatangan }}"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div class="col-span-6 md:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Pangkat / NIP</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <input type="text" name="pangkat_penandatangan" value="{{ $sk->pangkat_penandatangan }}" placeholder="Penata Tk.I"
                                   class="h-9 rounded-lg border border-line-strong bg-surface px-2 text-xs text-ink-strong">
                            <input type="text" name="nip_penandatangan" value="{{ $sk->nip_penandatangan }}" placeholder="NIP"
                                   class="h-9 rounded-lg border border-line-strong bg-surface px-2 font-mono text-xs text-ink-strong">
                        </div>
                    </div>
                </div>

                <div class="flex justify-end border-t border-line pt-4">
                    <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-save-3-line">
                        Simpan Naskah SK
                    </x-admin::button>
                </div>
            </form>
        </x-admin::card>
    </div>

    {{-- ══ TAB 2: LAMPIRAN I — ANGGOTA PANITIA ══ --}}
    <div x-show="tab === 'anggota'" x-cloak class="grid grid-cols-12 gap-4">
        <div class="col-span-12 space-y-4 lg:col-span-4">
            <x-admin::card title="Tambah Anggota Manual" icon="ri ri-user-add-line">
                <form method="POST" action="{{ route('cbt.admin.kepanitiaan.anggota.store', $sk->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Pilih dari Data Guru (Opsional)</label>
                        <select name="teacher_id" @change="isiDariGuru($event, 'anggota')"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            <option value="">— Input Manual / Pegawai TU —</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-nip="{{ $t->nip ?: ($t->nuptk ?: '-') }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Nama Lengkap &amp; Gelar <span class="text-rose-600">*</span></label>
                        <input type="text" name="nama" x-model="anggotaForm.nama" required class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">NIP / NIPPPK / NUPTK</label>
                        <input type="text" name="nip_nuptk" x-model="anggotaForm.nip_nuptk" placeholder="-" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 font-mono text-xs text-ink-strong">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ink-strong">Jabatan Kedinasan</label>
                            <input type="text" name="jabatan_kedinasan" placeholder="Guru Ekonomi / TU" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-ink-strong">KET (Status)</label>
                            <select name="status_kepegawaian" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2 text-xs text-ink-strong">
                                <option value="PNS">PNS</option>
                                <option value="PPPK">PPPK</option>
                                <option value="Honor">Honor</option>
                                <option value="GTT">GTT</option>
                                <option value="PTT">PTT</option>
                            </select>
                        </div>
                    </div>
                    <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-add-line" class="w-full justify-center">
                        Tambah ke Lampiran I
                    </x-admin::button>
                </form>
            </x-admin::card>

            <x-admin::card title="Impor Cepat dari Data Guru" icon="ri ri-download-2-line">
                <form method="POST" action="{{ route('cbt.admin.kepanitiaan.anggota.import', $sk->id) }}" class="space-y-3">
                    @csrf
                    <div class="max-h-52 space-y-1.5 overflow-y-auto rounded-lg border border-line p-2.5 text-xs">
                        @foreach ($teachers as $t)
                            <label class="flex cursor-pointer items-center gap-2 rounded px-1.5 py-1 hover:bg-surface-muted">
                                <input type="checkbox" name="teacher_ids[]" value="{{ $t->id }}" class="rounded accent-primary-600">
                                <span class="truncate">{{ $t->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-user-received-line" class="w-full justify-center">
                        Impor Guru Terpilih
                    </x-admin::button>
                </form>
            </x-admin::card>
        </div>

        <div class="col-span-12 lg:col-span-8">
            <x-admin::card title="Daftar Panitia (Lampiran I SK)" icon="ri ri-group-line" padding="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-line bg-surface-muted text-left text-[11px] uppercase tracking-wider text-ink-muted">
                                <th class="w-12 px-3 py-2.5 text-center">No</th>
                                <th class="px-3 py-2.5">Nama Panitia</th>
                                <th class="px-3 py-2.5">NIP/NIPPPK/NUPTK</th>
                                <th class="px-3 py-2.5">Jabatan Kedinasan</th>
                                <th class="px-3 py-2.5 text-center">KET</th>
                                <th class="w-16 px-3 py-2.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($sk->anggota as $idx => $a)
                                <tr class="hover:bg-surface-muted/40">
                                    <td class="px-3 py-2.5 text-center font-mono font-bold">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2.5 font-semibold text-ink-strong">{{ $a->nama }}</td>
                                    <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $a->nip_nuptk ?: '-' }}</td>
                                    <td class="px-3 py-2.5">{{ $a->jabatan_kedinasan ?: '-' }}</td>
                                    <td class="px-3 py-2.5 text-center">
                                        <span class="rounded bg-surface-muted px-2 py-0.5 text-[10px] font-bold">{{ $a->status_kepegawaian }}</span>
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <form method="POST" action="{{ route('cbt.admin.kepanitiaan.anggota.destroy', [$sk->id, $a->id]) }}"
                                              onsubmit="return confirm('Hapus anggota ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded p-1 text-rose-600 hover:bg-rose-50"><i class="ri-delete-bin-line"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-8 text-center text-ink-muted">Belum ada anggota panitia.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin::card>
        </div>
    </div>

    {{-- ══ TAB 3: LAMPIRAN II — SUSUNAN PANITIA & URAIAN TUGAS ══ --}}
    <div x-show="tab === 'susunan'" x-cloak class="grid grid-cols-12 gap-4">
        <div class="col-span-12">
            <x-admin::card title="Generate Susunan Panitia dengan AI" icon="ri ri-sparkling-line">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="m-0 text-xs text-ink-muted">AI menyusun jabatan Panitia Inti dan Koordinator beserta uraian tugasnya. Periksa hasilnya sebelum diterapkan.</p>
                    <button type="button" @click="generateSusunanAi()" :disabled="susunanAiBusy"
                            class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3 text-xs font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                        <i :class="susunanAiBusy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                        <span x-text="susunanAiBusy ? 'Menyusun...' : 'Generate Susunan & Uraian (AI)'"></span>
                    </button>
                </div>
                <div x-show="susunanAiError" x-cloak class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700" x-text="susunanAiError"></div>
                <div x-show="susunanAiPreview.length > 0" x-cloak class="mt-3 space-y-3">
                    <div class="max-h-72 space-y-2 overflow-y-auto rounded-lg border border-line p-2.5">
                        <template x-for="(item, idx) in susunanAiPreview" :key="idx">
                            <div class="rounded-lg border border-line bg-surface-muted/40 p-2.5 text-xs">
                                <div>
                                    <span class="font-mono font-bold text-primary-700" x-text="(item.kode || (idx + 1)) + '.'"></span>
                                    <strong class="text-ink-strong" x-text="item.tugas_kepanitiaan"></strong>
                                    <span class="ml-1 rounded bg-surface-muted px-1.5 py-0.5 text-[10px] font-bold uppercase" x-text="item.kelompok"></span>
                                </div>
                                <ul class="mt-1 list-disc pl-5 text-[11px] text-ink-muted">
                                    <template x-for="(u, ui) in (item.uraian_tugas || [])" :key="ui"><li x-text="u"></li></template>
                                </ul>
                            </div>
                        </template>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('cbt.admin.kepanitiaan.susunan.apply_ai', $sk->id) }}"
                              onsubmit="return confirm('Ganti seluruh susunan panitia yang ada dengan hasil AI?');">
                            @csrf
                            <input type="hidden" name="mode" value="replace">
                            <input type="hidden" name="items" :value="JSON.stringify(susunanAiPreview)">
                            <button type="submit" class="h-9 rounded-lg bg-rose-600 px-3 text-xs font-bold text-white hover:opacity-90">Ganti Semua Susunan</button>
                        </form>
                        <form method="POST" action="{{ route('cbt.admin.kepanitiaan.susunan.apply_ai', $sk->id) }}">
                            @csrf
                            <input type="hidden" name="mode" value="append">
                            <input type="hidden" name="items" :value="JSON.stringify(susunanAiPreview)">
                            <button type="submit" style="background-color:#2563eb;" class="h-9 rounded-lg px-3 text-xs font-bold text-white hover:opacity-90">Tambahkan yang Belum Ada</button>
                        </form>
                    </div>
                </div>

                <div class="mt-4 border-t border-line pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="m-0 text-xs text-ink-muted">Saran pembagian anggota panitia ke tiap jabatan berdasarkan daftar anggota (Lampiran I). Saran tidak disimpan sampai Anda menekan Terima.</p>
                        <button type="button" @click="generatePembagianAnggota()" :disabled="pembagianBusy"
                                class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3 text-xs font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                            <i :class="pembagianBusy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                            <span x-text="pembagianBusy ? 'Menyusun...' : 'Saran Pembagian Anggota (AI)'"></span>
                        </button>
                    </div>
                    <div x-show="pembagianError" x-cloak class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700" x-text="pembagianError"></div>
                    <div x-show="pembagianPreview.length > 0" x-cloak class="mt-3 space-y-3">
                        <div class="space-y-2 rounded-lg border border-line p-2.5">
                            <template x-for="(item, idx) in pembagianPreview" :key="idx">
                                <div class="flex items-start justify-between gap-2 rounded-lg border border-line bg-surface-muted/40 p-2.5 text-xs">
                                    <div class="min-w-0">
                                        <div>
                                            <span class="font-mono font-bold text-primary-700" x-text="(susunanInfo[item.susunan_id]?.kode || (idx + 1)) + '.'"></span>
                                            <strong class="text-ink-strong" x-text="susunanInfo[item.susunan_id]?.tugas || ('Jabatan #' + item.susunan_id)"></strong>
                                        </div>
                                        <div class="mt-1 text-[11px] font-semibold text-emerald-700" x-text="(item.anggota_ids || []).map(id => anggotaNames[id] || ('#' + id)).join(', ')"></div>
                                        <div class="mt-1 text-[11px] italic text-ink-muted" x-show="item.alasan" x-text="item.alasan"></div>
                                    </div>
                                    <form method="POST" :action="applyAnggotaUrl" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="items" :value="JSON.stringify([item])">
                                        <button type="submit" style="background-color:#059669;" class="h-8 rounded-lg px-2.5 text-[11px] font-bold text-white hover:opacity-90">Terima</button>
                                    </form>
                                </div>
                            </template>
                        </div>
                        <form method="POST" :action="applyAnggotaUrl">
                            @csrf
                            <input type="hidden" name="items" :value="JSON.stringify(pembagianPreview)">
                            <button type="submit" style="background-color:#2563eb;" class="h-9 rounded-lg px-3 text-xs font-bold text-white hover:opacity-90">Terima Semua Saran</button>
                        </form>
                    </div>
                </div>
            </x-admin::card>
        </div>

        <div class="col-span-12 lg:col-span-5">
            <x-admin::card icon="ri ri-organization-chart">
                <x-slot:title>
                    <span x-text="susunanForm.susunan_id > 0 ? 'Edit Jabatan & Uraian Tugas' : 'Tambah Jabatan Panitia'"></span>
                </x-slot:title>
                <form method="POST" action="{{ route('cbt.admin.kepanitiaan.susunan.save', $sk->id) }}" @submit="if (window.tinymce) tinymce.triggerSave();" class="space-y-3">
                    @csrf
                    <input type="hidden" name="susunan_id" :value="susunanForm.susunan_id">
                    <div class="grid grid-cols-12 gap-2">
                        <div class="col-span-6">
                            <label class="mb-1 block text-xs font-semibold text-ink-strong">Kelompok</label>
                            <select name="kelompok" x-model="susunanForm.kelompok" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                                <option value="inti">Panitia Inti (1, 2, ...)</option>
                                <option value="koordinator">Koordinator (A, B, ...)</option>
                            </select>
                        </div>
                        <div class="col-span-3">
                            <label class="mb-1 block text-xs font-semibold text-ink-strong">Kode</label>
                            <input type="text" name="kode" x-model="susunanForm.kode" placeholder="1 / A" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2 text-center font-mono text-xs text-ink-strong">
                        </div>
                        <div class="col-span-3">
                            <label class="mb-1 block text-xs font-semibold text-ink-strong">Urut</label>
                            <input type="number" min="1" name="urutan" x-model="susunanForm.urutan" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2 text-center font-mono text-xs text-ink-strong">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Tugas Kepanitiaan / Jabatan <span class="text-rose-600">*</span></label>
                        <input type="text" name="tugas_kepanitiaan" x-model="susunanForm.tugas_kepanitiaan" required placeholder="Mis. Ketua Panitia / Proktor"
                               class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Pilih Nama Anggota (dari Lampiran I)</label>
                        <div class="max-h-40 space-y-1 overflow-y-auto rounded-lg border border-line p-2 text-xs">
                            @forelse ($sk->anggota as $a)
                                <label class="flex cursor-pointer items-center gap-2 rounded px-1.5 py-1 hover:bg-surface-muted">
                                    <input type="checkbox" name="anggota_ids[]" value="{{ $a->id }}"
                                           :checked="susunanForm.anggota_ids.includes({{ $a->id }})"
                                           @change="toggleAnggotaSusunan({{ $a->id }}, $event.target.checked)"
                                           class="rounded accent-primary-600">
                                    <span class="truncate">{{ $a->nama }}</span>
                                </label>
                            @empty
                                <p class="text-[11px] text-ink-muted">Tambahkan anggota di Tab <strong>2. Panitia (Lamp. I)</strong> terlebih dahulu.</p>
                            @endforelse
                        </div>
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Uraian Tugas</label>
                            <button type="button" @click="aiGenerate('uraian_tugas')" :disabled="aiBusy.uraian_tugas"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.uraian_tugas ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.uraian_tugas ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        <textarea id="susunan-uraian-editor" name="uraian_text" x-model="susunanForm.uraian_text" rows="6"
                                  class="js-tinymce-sk-sm w-full rounded-lg border border-line-strong bg-surface p-2.5 text-xs leading-relaxed text-ink-strong"></textarea>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="resetSusunan()" class="h-9 flex-1 rounded-lg border border-line-strong bg-surface text-xs font-bold text-ink-strong hover:bg-surface-muted">Reset</button>
                        <button type="submit" style="background-color:#2563eb;" class="h-9 flex-1 rounded-lg text-xs font-bold text-white hover:opacity-90">Simpan Jabatan</button>
                    </div>
                </form>
            </x-admin::card>
        </div>

        <div class="col-span-12 space-y-4 lg:col-span-7">
            @foreach ([['title' => 'Panitia Inti', 'list' => $susunanInti], ['title' => 'Koordinator Pelaksanaan', 'list' => $susunanKoordinator]] as $grp)
                <x-admin::card :title="$grp['title']" icon="ri ri-list-check-2" padding="p-0">
                    <div class="divide-y divide-line">
                        @forelse ($grp['list'] as $s)
                            @php
                                $namaList = collect((array) ($s->anggota_ids ?? []))
                                    ->map(fn ($aid) => $anggotaMap->get((int) $aid)?->nama)
                                    ->filter()
                                    ->values()
                                    ->all();
                            @endphp
                            <div class="p-3.5 text-xs hover:bg-surface-muted/40">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-mono font-bold text-primary-700">{{ $s->kode ?: $s->urutan }}.</span>
                                        <strong class="text-ink-strong">{{ $s->tugas_kepanitiaan }}</strong>
                                        <div class="mt-1 text-[11px] font-medium text-emerald-700">
                                            {{ $namaList !== [] ? implode(', ', $namaList) : '(Belum ada anggota dipilih)' }}
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 gap-1">
                                        <button type="button"
                                                @click="editSusunan(@js([
                                                    'susunan_id' => $s->id,
                                                    'kelompok' => $s->kelompok,
                                                    'kode' => (string) $s->kode,
                                                    'tugas_kepanitiaan' => $s->tugas_kepanitiaan,
                                                    'anggota_ids' => array_map('intval', (array) ($s->anggota_ids ?? [])),
                                                    'uraian_text' => count((array) ($s->uraian_tugas ?? [])) > 1
                                                        ? '<ul>'.implode('', array_map(fn($u) => '<li>'.e($u).'</li>', (array) $s->uraian_tugas)).'</ul>'
                                                        : (string) (($s->uraian_tugas[0] ?? '')),
                                                    'urutan' => (int) $s->urutan,
                                                ]))"
                                                class="rounded border border-primary-200 bg-primary-50 px-2 py-1 text-[10px] font-bold text-primary-700">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('cbt.admin.kepanitiaan.susunan.destroy', [$sk->id, $s->id]) }}"
                                              onsubmit="return confirm('Hapus jabatan ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded border border-rose-200 bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-600">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                                @if(!empty($s->uraian_tugas))
                                    @if(count((array) $s->uraian_tugas) === 1 && str_contains((string) $s->uraian_tugas[0], '<'))
                                        <div class="prose prose-xs mt-2 max-w-none text-[11px] text-ink-muted">{!! $s->uraian_tugas[0] !!}</div>
                                    @else
                                        <ul class="mt-2 list-disc space-y-0.5 pl-5 text-[11px] text-ink-muted">
                                            @foreach((array) $s->uraian_tugas as $u)
                                                <li>{!! $u !!}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                @endif
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-ink-muted">Belum ada data {{ strtolower($grp['title']) }}.</div>
                        @endforelse
                    </div>
                </x-admin::card>
            @endforeach
        </div>
    </div>

    {{-- ══ TAB 4: LAMPIRAN III — PENGAWAS RUANG UJIAN ══ --}}
    <div x-show="tab === 'pengawas'" x-cloak class="grid grid-cols-12 gap-4">
        <div class="col-span-12 space-y-4 lg:col-span-4">
            <x-admin::card title="Tambah Pengawas" icon="ri ri-user-search-line">
                <form method="POST" action="{{ route('cbt.admin.kepanitiaan.pengawas.store', $sk->id) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Pilih dari Data Guru (Opsional)</label>
                        <select name="teacher_id" @change="isiDariGuru($event, 'pengawas')"
                                class="h-9 w-full rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink-strong">
                            <option value="">— Input Manual —</option>
                            @foreach ($teachers as $t)
                                <option value="{{ $t->id }}" data-name="{{ $t->name }}" data-nip="{{ $t->nip ?: ($t->nuptk ?: '-') }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">Nama Pengawas <span class="text-rose-600">*</span></label>
                        <input type="text" name="nama" x-model="pengawasForm.nama" required class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-ink-strong">NIP / NIPPPK / NUPTK</label>
                        <input type="text" name="nip_nuptk" x-model="pengawasForm.nip_nuptk" placeholder="-" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 font-mono text-xs text-ink-strong">
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-ink-strong">Keterangan</label>
                            <button type="button" @click="aiGenerate('keterangan_pengawas')" :disabled="aiBusy.keterangan_pengawas"
                                    class="inline-flex h-7 shrink-0 items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 text-[11px] font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                                <i :class="aiBusy.keterangan_pengawas ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                                <span x-text="aiBusy.keterangan_pengawas ? 'Menyusun...' : 'Generate AI'"></span>
                            </button>
                        </div>
                        <input type="text" name="keterangan" x-model="pengawasForm.keterangan" class="h-9 w-full rounded-lg border border-line-strong bg-surface px-3 text-xs text-ink-strong">
                    </div>
                    <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-add-line" class="w-full justify-center">
                        Tambah Pengawas
                    </x-admin::button>
                </form>
            </x-admin::card>

            <form method="POST" action="{{ route('cbt.admin.kepanitiaan.pengawas.sync', $sk->id) }}">
                @csrf
                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-refresh-line" class="w-full justify-center">
                    Salin Semua dari Anggota Panitia
                </x-admin::button>
            </form>

            <form method="POST" action="{{ route('cbt.admin.kepanitiaan.pengawas.sync_akun', $sk->id) }}">
                @csrf
                <x-admin::button type="submit" variant="secondary" size="sm" icon="ri ri-shield-user-line" class="w-full justify-center">
                    Sinkronkan Akun Pengawas
                </x-admin::button>
            </form>

            <div class="rounded-lg border border-sky-200 bg-sky-50/70 p-3 text-[11px] leading-relaxed text-sky-900">
                <div class="font-semibold flex items-center gap-1.5 mb-1">
                    <i class="ri-information-line"></i> Integrasi Akun Pengawas
                </div>
                <p class="m-0">
                    Setiap pengawas otomatis dibuatkan akun login dengan peran <strong>pengawas</strong>
                    (password default: <code class="font-mono font-bold">pengawas123</code>).
                    Peran akun guru yang sudah ada tidak diubah.
                </p>
                <a href="{{ route('cbt.admin.users.panitia.index', ['role' => 'pengawas']) }}"
                   class="mt-2 inline-flex items-center gap-1 font-semibold text-sky-700 hover:underline">
                    Kelola di User Panitia &amp; Pengawas <i class="ri-arrow-right-line"></i>
                </a>
            </div>
        </div>

        <div class="col-span-12 space-y-4 lg:col-span-8">
            <x-admin::card title="Saran Pembagian Ruang Pengawas (AI)" icon="ri ri-sparkling-line">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="m-0 text-xs text-ink-muted">AI menyarankan isian keterangan/pembagian ruang untuk daftar pengawas di Lampiran III. Saran tidak disimpan sampai Anda menekan Terima.</p>
                    <button type="button" @click="generatePembagianPengawas()" :disabled="pengawasAiBusy"
                            class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3 text-xs font-bold text-violet-700 hover:bg-violet-100 disabled:opacity-50">
                        <i :class="pengawasAiBusy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-line'"></i>
                        <span x-text="pengawasAiBusy ? 'Menyusun...' : 'Saran Pembagian Ruang (AI)'"></span>
                    </button>
                </div>
                <div x-show="pengawasAiError" x-cloak class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700" x-text="pengawasAiError"></div>
                <div x-show="pengawasAiPreview.length > 0" x-cloak class="mt-3 space-y-3">
                    <div class="space-y-2 rounded-lg border border-line p-2.5">
                        <template x-for="(item, idx) in pengawasAiPreview" :key="idx">
                            <div class="flex items-start justify-between gap-2 rounded-lg border border-line bg-surface-muted/40 p-2.5 text-xs">
                                <div class="min-w-0">
                                    <strong class="text-ink-strong" x-text="pengawasNames[item.pengawas_id] || ('Pengawas #' + item.pengawas_id)"></strong>
                                    <div class="mt-1 text-[11px] font-semibold text-emerald-700" x-text="item.keterangan"></div>
                                </div>
                                <form method="POST" :action="applyPengawasUrl" class="shrink-0">
                                    @csrf
                                    <input type="hidden" name="items" :value="JSON.stringify([item])">
                                    <button type="submit" style="background-color:#059669;" class="h-8 rounded-lg px-2.5 text-[11px] font-bold text-white hover:opacity-90">Terima</button>
                                </form>
                            </div>
                        </template>
                    </div>
                    <form method="POST" :action="applyPengawasUrl">
                        @csrf
                        <input type="hidden" name="items" :value="JSON.stringify(pengawasAiPreview)">
                        <button type="submit" style="background-color:#2563eb;" class="h-9 rounded-lg px-3 text-xs font-bold text-white hover:opacity-90">Terima Semua Saran</button>
                    </form>
                </div>
            </x-admin::card>

            <x-admin::card title="Daftar Pengawas Ujian (Lampiran III SK)" icon="ri ri-id-card-line" padding="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-line bg-surface-muted text-left text-[11px] uppercase tracking-wider text-ink-muted">
                                <th class="w-12 px-3 py-2.5 text-center">No</th>
                                <th class="px-3 py-2.5">Nama Pengawas</th>
                                <th class="px-3 py-2.5">NIP/NIPPPK/NUPTK</th>
                                <th class="px-3 py-2.5">Akun Login</th>
                                <th class="px-3 py-2.5">Keterangan</th>
                                <th class="w-16 px-3 py-2.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @forelse ($sk->pengawas as $idx => $p)
                                <tr class="hover:bg-surface-muted/40">
                                    <td class="px-3 py-2.5 text-center font-mono font-bold">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2.5 font-semibold text-ink-strong">{{ $p->nama }}</td>
                                    <td class="px-3 py-2.5 font-mono text-ink-muted">{{ $p->nip_nuptk ?: '-' }}</td>
                                    <td class="px-3 py-2.5">
                                        @if ($p->user && $p->user->role === 'pengawas')
                                            <a href="{{ route('cbt.admin.users.panitia.index', ['role' => 'pengawas', 'search' => $p->user->username]) }}"
                                               class="inline-flex items-center gap-1 rounded-md bg-sky-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-sky-700 hover:bg-sky-100"
                                               title="Lihat akun di manajemen Panitia & Pengawas">
                                                <span class="size-1.5 rounded-full {{ $p->user->is_active ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                                {{ $p->user->username }}
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">
                                                <i class="ri-error-warning-line"></i> Belum ada akun
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5">{{ $p->keterangan }}</td>
                                    <td class="px-3 py-2.5 text-center">
                                        <form method="POST" action="{{ route('cbt.admin.kepanitiaan.pengawas.destroy', [$sk->id, $p->id]) }}"
                                              onsubmit="return confirm('Hapus pengawas ini dari daftar SK? (Akun login pengawas tetap dipertahankan)');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded p-1 text-rose-600 hover:bg-rose-50"><i class="ri-delete-bin-line"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-8 text-center text-ink-muted">Belum ada daftar pengawas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin::card>
        </div>
    </div>

    {{-- ══ TAB 5: LIVE PREVIEW A4 & CETAK ══ --}}
    <div x-show="tab === 'preview'" x-cloak>
        <x-admin::card title="Pratinjau Cetak SK Kepanitiaan (A4 — Bookman Old Style)" icon="ri ri-printer-line" padding="p-0">
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="$refs.skPreviewFrame.src = previewUrl + '?t=' + Date.now()"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 text-xs font-semibold text-ink-strong hover:bg-surface-muted">
                        <i class="ri-refresh-line"></i> Refresh
                    </button>
                    <button type="button" @click="$refs.skPreviewFrame.contentWindow.focus(); $refs.skPreviewFrame.contentWindow.print()"
                            style="background-color: #2563eb;"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-bold text-white hover:opacity-90">
                        <i class="ri-printer-line"></i> Cetak
                    </button>
                    <a href="{{ route('cbt.admin.kepanitiaan.preview', $sk->id) }}" target="_blank" rel="noopener"
                       class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-3 text-xs font-semibold text-ink-strong hover:bg-surface-muted no-underline">
                        <i class="ri-external-link-line"></i> Tab Baru
                    </a>
                    <a href="{{ route('cbt.admin.kepanitiaan.pdf', $sk->id) }}"
                       style="background-color: #059669;"
                       class="inline-flex h-8 items-center gap-1.5 rounded-lg px-3 text-xs font-bold text-white hover:opacity-90 no-underline">
                        <i class="ri-file-pdf-2-line"></i> Download PDF
                    </a>
                </div>
            </x-slot:actions>

            <div class="bg-slate-200/80 p-3 sm:p-4">
                <iframe x-ref="skPreviewFrame"
                        src="{{ route('cbt.admin.kepanitiaan.preview', $sk->id) }}"
                        title="Live Preview SK Kepanitiaan"
                        class="w-full rounded-lg border border-slate-300 bg-white shadow-sm"
                        style="height: 82vh;"></iframe>
            </div>
        </x-admin::card>
    </div>
</div>

<script>
function kepanitiaanPage() {
    return {
        tab: @json($activeTab),
        previewUrl: @json(route('cbt.admin.kepanitiaan.preview', $sk->id)),
        aiUrl: @json(route('cbt.admin.kepanitiaan.ai.generate', $sk->id)),
        aiToken: @json(csrf_token()),
        aiBusy: { menimbang: false, mengingat: false, memperhatikan: false, menetapkan: false, diktum: false, uraian_tugas: false, keterangan_pengawas: false },
        pengawasAiBusy: false,
        pengawasAiError: '',
        pengawasAiPreview: [],
        applyPengawasUrl: @json(route('cbt.admin.kepanitiaan.pengawas.apply_ai', $sk->id)),
        pengawasNames: @json($sk->pengawas->pluck('nama', 'id')),
        susunanAiBusy: false,
        susunanAiError: '',
        susunanAiPreview: [],
        pembagianBusy: false,
        pembagianError: '',
        pembagianPreview: [],
        applyAnggotaUrl: @json(route('cbt.admin.kepanitiaan.susunan.apply_anggota_ai', $sk->id)),
        anggotaNames: @json($sk->anggota->pluck('nama', 'id')),
        susunanInfo: @json($sk->susunan->mapWithKeys(fn ($s) => [$s->id => ['kode' => (string) ($s->kode ?? ''), 'tugas' => (string) $s->tugas_kepanitiaan, 'kelompok' => (string) $s->kelompok]])),
        aiError: '',
        diktumList: @json($diktumList),
        anggotaForm: { nama: '', nip_nuptk: '' },
        pengawasForm: { nama: '', nip_nuptk: '', keterangan: 'Pengawas Ruang Ujian' },
        susunanForm: {
            susunan_id: 0,
            kelompok: 'inti',
            kode: '',
            tugas_kepanitiaan: '',
            anggota_ids: [],
            uraian_text: '',
            urutan: {{ (int) ($sk->susunan->count() + 1) }},
        },
        isiDariGuru(ev, target) {
            const opt = ev.target.selectedOptions[0];
            if (!opt || !opt.value) return;
            const data = { nama: opt.dataset.name || '', nip_nuptk: opt.dataset.nip || '-' };
            if (target === 'anggota') this.anggotaForm = data;
            else this.pengawasForm = { ...this.pengawasForm, ...data };
        },
        editSusunan(data) {
            this.susunanForm = { ...data };
            if (window.tinymce) {
                const ed = tinymce.get('susunan-uraian-editor');
                if (ed) ed.setContent(data.uraian_text || '');
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        resetSusunan() {
            this.susunanForm = {
                susunan_id: 0,
                kelompok: 'inti',
                kode: '',
                tugas_kepanitiaan: '',
                anggota_ids: [],
                uraian_text: '',
                urutan: {{ (int) ($sk->susunan->count() + 1) }},
            };
            if (window.tinymce) {
                const ed = tinymce.get('susunan-uraian-editor');
                if (ed) ed.setContent('');
            }
        },
        toggleAnggotaSusunan(id, checked) {
            if (checked && !this.susunanForm.anggota_ids.includes(id)) {
                this.susunanForm.anggota_ids.push(id);
            } else if (!checked) {
                this.susunanForm.anggota_ids = this.susunanForm.anggota_ids.filter(v => v !== id);
            }
        },
        async aiGenerate(bagian) {
            this.aiError = '';
            if (bagian === 'uraian_tugas' && !this.susunanForm.tugas_kepanitiaan.trim()) {
                this.aiError = 'Isi Tugas Kepanitiaan / Jabatan terlebih dahulu sebelum generate uraian tugas.';
                return;
            }
            if (window.tinymce) tinymce.triggerSave();
            this.aiBusy = { ...this.aiBusy, [bagian]: true };
            try {
                const konteks = {
                    judul_sk: document.querySelector('[name=judul_sk]')?.value || '',
                    singkatan: document.querySelector('[name=singkatan_kegiatan]')?.value || '',
                    sumber_anggaran: document.querySelector('[name=sumber_anggaran]')?.value || '',
                    tahun_pelajaran: (() => {
                        const sel = document.querySelector('[name=academic_year_id]');
                        return sel && sel.selectedOptions[0] ? sel.selectedOptions[0].textContent.trim() : '';
                    })(),
                    nama_pengawas: this.pengawasForm.nama || '',
                    tugas_kepanitiaan: this.susunanForm.tugas_kepanitiaan || '',
                    kelompok: this.susunanForm.kelompok || 'inti',
                    kode: this.susunanForm.kode || '',
                };
                const res = await fetch(this.aiUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.aiToken,
                    },
                    body: JSON.stringify({ bagian, konteks }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal generate dengan AI.');
                }
                this.terapkanAi(bagian, json.data || {});
            } catch (e) {
                this.aiError = e.message || 'Gagal menghubungi layanan AI.';
            } finally {
                this.aiBusy = { ...this.aiBusy, [bagian]: false };
            }
        },
        async generateSusunanAi() {
            this.susunanAiError = '';
            if (window.tinymce) tinymce.triggerSave();
            this.susunanAiBusy = true;
            try {
                const konteks = {
                    judul_sk: document.querySelector('[name=judul_sk]')?.value || '',
                    singkatan: document.querySelector('[name=singkatan_kegiatan]')?.value || '',
                    sumber_anggaran: document.querySelector('[name=sumber_anggaran]')?.value || '',
                    tahun_pelajaran: (() => {
                        const sel = document.querySelector('[name=academic_year_id]');
                        return sel && sel.selectedOptions[0] ? sel.selectedOptions[0].textContent.trim() : '';
                    })(),
                };
                const res = await fetch(this.aiUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.aiToken,
                    },
                    body: JSON.stringify({ bagian: 'susunan', konteks }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal generate susunan dengan AI.');
                }
                const items = Array.isArray(json.data?.items) ? json.data.items : [];
                if (items.length === 0) {
                    throw new Error('AI tidak mengembalikan susunan yang valid.');
                }
                this.susunanAiPreview = items;
            } catch (e) {
                this.susunanAiError = e.message || 'Gagal menghubungi layanan AI.';
            } finally {
                this.susunanAiBusy = false;
            }
        },
        async generatePembagianAnggota() {
            this.pembagianError = '';
            if (window.tinymce) tinymce.triggerSave();
            this.pembagianBusy = true;
            try {
                const konteks = {
                    judul_sk: document.querySelector('[name=judul_sk]')?.value || '',
                    singkatan: document.querySelector('[name=singkatan_kegiatan]')?.value || '',
                    sumber_anggaran: document.querySelector('[name=sumber_anggaran]')?.value || '',
                    tahun_pelajaran: (() => {
                        const sel = document.querySelector('[name=academic_year_id]');
                        return sel && sel.selectedOptions[0] ? sel.selectedOptions[0].textContent.trim() : '';
                    })(),
                };
                const res = await fetch(this.aiUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.aiToken,
                    },
                    body: JSON.stringify({ bagian: 'pembagian_anggota', konteks }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal generate saran pembagian anggota.');
                }
                const items = (Array.isArray(json.data?.items) ? json.data.items : [])
                    .filter(it => this.susunanInfo[it.susunan_id])
                    .map(it => ({
                        ...it,
                        anggota_ids: (it.anggota_ids || []).filter(id => this.anggotaNames[id]),
                    }))
                    .filter(it => it.anggota_ids.length > 0);
                if (items.length === 0) {
                    throw new Error('AI tidak mengembalikan saran pembagian anggota yang valid. Pastikan daftar anggota dan susunan panitia sudah terisi.');
                }
                this.pembagianPreview = items;
            } catch (e) {
                this.pembagianError = e.message || 'Gagal menghubungi layanan AI.';
            } finally {
                this.pembagianBusy = false;
            }
        },
        async generatePembagianPengawas() {
            this.pengawasAiError = '';
            this.pengawasAiBusy = true;
            try {
                const konteks = {
                    judul_sk: document.querySelector('[name=judul_sk]')?.value || '',
                    singkatan: document.querySelector('[name=singkatan_kegiatan]')?.value || '',
                    sumber_anggaran: document.querySelector('[name=sumber_anggaran]')?.value || '',
                    tahun_pelajaran: (() => {
                        const sel = document.querySelector('[name=academic_year_id]');
                        return sel && sel.selectedOptions[0] ? sel.selectedOptions[0].textContent.trim() : '';
                    })(),
                };
                const res = await fetch(this.aiUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.aiToken,
                    },
                    body: JSON.stringify({ bagian: 'pembagian_pengawas', konteks }),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.success) {
                    throw new Error(json.message || 'Gagal generate saran pembagian pengawas.');
                }
                const items = (Array.isArray(json.data?.items) ? json.data.items : [])
                    .filter(it => this.pengawasNames[it.pengawas_id] && it.keterangan);
                if (items.length === 0) {
                    throw new Error('AI tidak mengembalikan saran pembagian pengawas yang valid. Pastikan daftar pengawas sudah terisi.');
                }
                this.pengawasAiPreview = items;
            } catch (e) {
                this.pengawasAiError = e.message || 'Gagal menghubungi layanan AI.';
            } finally {
                this.pengawasAiBusy = false;
            }
        },
        terapkanAi(bagian, data) {
            const esc = (s) => String(s ?? '').replace(/[&<>\"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '\"': '&quot;' }[c]));
            const list = Array.isArray(data.items) ? data.items : [];
            if (bagian === 'menimbang') {
                this.setEditor('sk-menimbang-editor', '<ol type="a">' + list.map(x => '<li>' + esc(x) + '</li>').join('') + '</ol>');
            } else if (bagian === 'mengingat') {
                this.setEditor('sk-mengingat-editor', '<ol>' + list.map(x => '<li>' + esc(x) + '</li>').join('') + '</ol>');
            } else if (bagian === 'memperhatikan') {
                this.setEditor('sk-memperhatikan-editor', esc(data.teks || ''));
            } else if (bagian === 'menetapkan') {
                this.setEditor('sk-menetapkan-editor', esc(data.teks || ''));
            } else if (bagian === 'keterangan_pengawas') {
                this.pengawasForm.keterangan = data.teks || '';
            } else if (bagian === 'diktum') {
                this.diktumList = Array.isArray(data.diktum) ? data.diktum : [];
            } else if (bagian === 'uraian_tugas') {
                const html = '<ul>' + list.map(x => '<li>' + esc(x) + '</li>').join('') + '</ul>';
                this.susunanForm.uraian_text = html;
                this.setEditor('susunan-uraian-editor', html);
            }
        },
        setEditor(id, html) {
            const ed = window.tinymce ? tinymce.get(id) : null;
            if (ed) {
                ed.setContent(html || '');
                ed.save();
                const el = ed.getElement();
                if (el) el.dispatchEvent(new Event('input', { bubbles: true }));
            } else {
                const el = document.getElementById(id);
                if (el) {
                    el.value = html || '';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
        }
    };
}
</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/plugins/tinymce/tinymce.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (!window.tinymce) return;

    const baseOpts = {
        menubar: false,
        branding: false,
        promotion: false,
        license_key: 'gpl',
        plugins: 'lists link table',
        toolbar: 'undo redo | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist | outdent indent | removeformat',
        content_css: '{{ asset('assets/app/css/google-fonts.css') }}',
        content_style: "body { font-family: 'Manrope', 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; font-size: 13px; line-height: 1.5; color: #1e293b; } ol, ul { padding-left: 1.4rem; margin: 0.25rem 0; } p { margin: 0.2rem 0; }",
        setup: function (editor) {
            editor.on('change keyup blur', function () {
                editor.save();
                const el = editor.getElement();
                if (el) el.dispatchEvent(new Event('input', { bubbles: true }));
            });
        }
    };

    tinymce.init({ ...baseOpts, selector: '.js-tinymce-sk', min_height: 190 });
    tinymce.init({ ...baseOpts, selector: '.js-tinymce-sk-sm', min_height: 130 });
});
</script>
@endpush
