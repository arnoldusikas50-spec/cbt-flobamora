@extends('layouts.cbt_admin')

@section('title', 'Modul Ajar AI Generator')
@section('page-title', 'Modul Ajar (RPM) Generator')
@section('page-icon', 'ri-sparkling-2-line')

@section('content')
<div class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-stretch" x-data="studioRpmGenerator()">
    {{-- PANEL KIRI: FORM KONFIGURASI --}}
    <div class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm space-y-3 text-xs">

        @if(!empty($sebaranPrefill))
        <div class="rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 flex items-start justify-between gap-2">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 flex items-center gap-1">
                    <i class="ri-links-line"></i> Terhubung dari Sebaran Materi ({{ $sebaranPrefill['kode_sebaran'] }})
                </div>
                <div class="font-semibold text-slate-800 mt-0.5">
                    Unit {{ $sebaranPrefill['unit_index'] + 1 }}: {{ $sebaranPrefill['nama_unit'] }}
                </div>
                <div class="text-[10px] text-slate-600 mt-0.5">
                    {{ count($sebaranPrefill['tp_ids']) }} TP &middot; {{ $sebaranPrefill['alokasi_teks'] }}
                </div>
                @if(!empty($sebaranPrefill['tp_tidak_ditemukan']))
                <div class="mt-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] text-amber-800">
                    <i class="ri-alert-line"></i> TP sumber unit ini tidak lagi aktif/disetujui. Pilih TP pengganti secara manual.
                </div>
                @endif
            </div>
            <a href="{{ route('cbt.guru.sebaran.show', $sebaranPrefill['sebaran_id']) }}"
               class="shrink-0 rounded-lg border border-indigo-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-indigo-700 hover:bg-indigo-100">
                Lihat Sebaran
            </a>
        </div>
        @endif

        @if($bebas)
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
            <label class="mb-1.5 block text-[10px] font-bold uppercase tracking-wider text-slate-500">
                <i class="ri-user-star-line mr-1 text-indigo-600"></i> Guru Mata Pelajaran
            </label>
            <select x-model="form.teacher_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-slate-700 focus:border-indigo-500 focus:outline-none">
                <option value="">-- Otomatis dari TP terpilih --</option>
                @foreach($teachers as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        </div>
        @endif

        {{-- Langkah 1 --}}
        <div class="flex items-center gap-2 text-xs font-bold text-slate-800">
            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[10px] text-white">1</span>
            <span>Tentukan Materi &amp; Sasaran</span>
        </div>

        {{-- Bank TP Resmi (Auto-Isi & Multi-Pilih) --}}
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">
                    <i class="ri-flashlight-line"></i> Bank TP Resmi (<span x-text="form.tp_ids.length"></span> Dipilih)
                </span>
                <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">1-Klik Auto-Isi</span>
            </div>
            <div class="relative">
                <i class="ri-search-line pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-emerald-600" aria-hidden="true"></i>
                <input type="search" x-model="cariTp" placeholder="Cari kode atau isi TP..."
                       aria-label="Cari TP di bank TP"
                       class="w-full rounded-lg border border-emerald-200 bg-white py-1.5 pl-7 pr-2 text-[11px] text-slate-700 focus:border-emerald-500 focus:outline-none">
            </div>
            <div class="max-h-36 space-y-1 overflow-y-auto rounded-lg border border-emerald-200 bg-white p-2">
                @forelse($tpList as $tp)
                    <label data-tp-cari="{{ mb_strtolower(trim(($tp->kode ?? '').' '.($tp->deskripsi ?? ''))) }}"
                           x-show="(!cariTp || $el.dataset.tpCari.includes(cariTp.toLowerCase())) && (!form.teacher_id || String(form.teacher_id) === '{{ $tp->teacher_id }}') && (!form.subject_id || String(form.subject_id) === '{{ $tp->mapel_id }}')"
                           class="flex items-start gap-2 cursor-pointer rounded p-1.5 hover:bg-emerald-50/70 transition">
                        <input type="checkbox" value="{{ $tp->id }}" x-model="form.tp_ids"
                               @change="autoIsiDariTp('{{ $tp->id }}', $event.target.checked)"
                               class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-[11px] leading-snug text-slate-700">
                            <strong class="text-indigo-700">{{ $tp->kode }}</strong> &mdash; {{ \Illuminate\Support\Str::limit($tp->deskripsi, 75) }}
                        </span>
                    </label>
                @empty
                    <div class="py-2 text-center text-[11px] text-slate-400">Belum ada data TP di database.</div>
                @endforelse
            </div>
        </div>

        <div class="space-y-3">
            <div>
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Mata Pelajaran *</label>
                <select x-model="form.subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-700 focus:border-indigo-500 focus:outline-none">
                    <option value="">-- Pilih Mapel --</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold uppercase text-slate-600">Topik / Materi Pokok *</label>
                <input type="text" x-model="form.judul" required placeholder="Contoh: Konsep kelangkaan dan kebutuhan ekonomi"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-700 focus:border-indigo-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="mb-1 block text-[10px] font-bold uppercase text-slate-600">Kelas</label>
                    <input type="text" x-model="form.tingkat" placeholder="10" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                </div>
                <div>
                    <label class="mb-1 block text-[10px] font-bold uppercase text-slate-600">Fase</label>
                    <select x-model="form.fase" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        @foreach(['A','B','C','D','E','F'] as $f)
                            <option value="{{ $f }}">Fase {{ $f }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[10px] font-bold uppercase text-slate-600">Blok JP</label>
                    <input type="text" x-model="blokInput" placeholder="2,2" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                </div>
            </div>
        </div>

        {{-- Langkah 2: Pilih Format Dokumen --}}
        <div class="flex items-center gap-2 text-xs font-bold text-slate-800 pt-1">
            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-[10px] text-white">2</span>
            <span>Pilih Format Dokumen</span>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <button type="button" @click="formatDokumen = 'paket'"
                    :class="formatDokumen === 'paket' ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600' : 'border-slate-200 hover:bg-slate-50'"
                    class="rounded-xl border p-3 text-left transition cursor-pointer">
                <div class="flex items-center justify-between mb-1">
                    <i class="ri-stack-line text-indigo-600"></i>
                    <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-[9px] font-semibold text-indigo-700">Rekomendasi</span>
                </div>
                <div class="font-bold text-slate-800">RPM Lengkap Lampiran</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Modul Ajar + Bahan Ajar + LKPD + Instrumen Penilaian</div>
            </button>

            <button type="button" @click="formatDokumen = 'rpm'"
                    :class="formatDokumen === 'rpm' ? 'border-indigo-600 bg-indigo-50/70 ring-1 ring-indigo-600' : 'border-slate-200 hover:bg-slate-50'"
                    class="rounded-xl border p-3 text-left transition cursor-pointer">
                <div class="flex items-center justify-between mb-1">
                    <i class="ri-file-text-line text-slate-600"></i>
                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold text-slate-600">Khusus RPM</span>
                </div>
                <div class="font-bold text-slate-800">Modul Ajar Saja</div>
                <div class="text-[10px] text-slate-500 mt-0.5">Hanya skenario &amp; langkah kegiatan pembelajaran</div>
            </button>
        </div>

        {{-- Pengaturan Lanjutan --}}
        <div class="rounded-xl border border-slate-200 overflow-hidden">
            <button type="button" @click="showAdvanced = !showAdvanced"
                    class="flex w-full items-center justify-between px-3 py-2.5 font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                <span><i class="ri-equalizer-line mr-1 text-indigo-600"></i> Pengaturan Lanjutan &amp; Kustomisasi (Opsional)</span>
                <i :class="showAdvanced ? 'ri-arrow-up-s-line' : 'ri-arrow-down-s-line'"></i>
            </button>
            <div x-show="showAdvanced" x-cloak class="border-t border-slate-100 p-3.5 space-y-3 bg-white">
                <div>
                    <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Standar Regulasi Modul Ajar</label>
                    <select x-model="kustom.standar" @change="sinkronTemplateDariStandar()" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-medium text-slate-700">
                        <option value="2026">Versi Baru (Pembelajaran Mendalam / Permendikdasmen No. 1 Tahun 2026)</option>
                        <option value="2022">Versi Kurikulum Merdeka Klasik (2022 / P5)</option>
                    </select>
                    <p class="mt-1 text-[10px] text-slate-400">Standar 2026 berfokus pada Pembelajaran Mendalam (Mindful, Meaningful, Joyful).</p>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Model Pembelajaran</label>
                        <select x-model="form.model_pembelajaran_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2">
                            @foreach($models as $mod)
                                <option value="{{ $mod->id }}">{{ $mod->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Alokasi Waktu</label>
                        <input type="text" x-model="kustom.alokasi_teks" placeholder="2 JP (2 x 45 Menit)" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Karakteristik Siswa</label>
                    <select @change="tambahKarakteristik($event.target.value); $event.target.value = ''" class="mb-2 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-slate-600">
                        <option value="">+ Tambah Karakteristik Cepat</option>
                        <option value="Gaya belajar visual dan kinestetik, menyukai permainan">Gaya belajar visual dan kinestetik, menyukai permainan</option>
                        <option value="Kemampuan literasi beragam, memerlukan scaffolding bertahap">Kemampuan literasi beragam, memerlukan scaffolding bertahap</option>
                        <option value="Aktif dalam diskusi kelompok dan eksplorasi studi kasus nyata">Aktif dalam diskusi kelompok dan eksplorasi studi kasus nyata</option>
                    </select>
                    <textarea x-model="kustom.karakteristik" rows="2" placeholder="Gaya belajar visual dan kinestetik, menyukai permainan"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Potensi Lokal</label>
                        <input type="text" x-model="kustom.potensi_lokal" placeholder="Kearifan lokal setempat..." class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Lintas Disiplin</label>
                        <input type="text" x-model="kustom.lintas_disiplin" placeholder="Contoh: Matematika & Bahasa" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Pemanfaatan Digital</label>
                        <input type="text" x-model="kustom.digital" placeholder="Quizizz, Canva, Video YouTube" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500">Kemitraan Belajar</label>
                        <input type="text" x-model="kustom.kemitraan" placeholder="Orang Tua / Komunitas Sekitar" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </div>
                </div>

                <div x-show="formatDokumen === 'paket'" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2.5">
                    <div class="text-[11px] font-bold text-indigo-700"><i class="ri-box-3-line mr-1"></i> Detail Komponen Paket Terpadu</div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Jenis Asesmen &amp; Rubrik</label>
                        <select x-model="kustom.jenis_asesmen" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <option value="Asesmen Formatif & Kinerja (Proses Belajar, Observasi & Rubrik 4-Level)">Asesmen Formatif &amp; Kinerja (Proses Belajar, Observasi &amp; Rubrik 4-Level)</option>
                            <option value="Asesmen Sumatif Tertulis (PG, PGK, Uraian HOTS)">Asesmen Sumatif Tertulis (PG, PGK, Uraian HOTS)</option>
                            <option value="Asesmen Proyek & Portofolio">Asesmen Proyek &amp; Portofolio</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Jenis Bahan Ajar Siswa</label>
                        <select x-model="kustom.jenis_bahan_ajar" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <option value="Handout Ringkas, Infografis Konsep & Studi Kasus Riil">Handout Ringkas, Infografis Konsep &amp; Studi Kasus Riil</option>
                            <option value="Modul Bacaan Terstruktur & Rangkuman Esensial">Modul Bacaan Terstruktur &amp; Rangkuman Esensial</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Model Aktivitas LKPD</label>
                        <select x-model="kustom.model_lkpd" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            <option value="Problem-Based Activity (Kasus Kontekstual & Solusi Terbimbing)">Problem-Based Activity (Kasus Kontekstual &amp; Solusi Terbimbing)</option>
                            <option value="Project-Based Activity (Perencanaan, Jadwal & Produk Nyata)">Project-Based Activity (Perencanaan, Jadwal &amp; Produk Nyata)</option>
                            <option value="Discovery / Inquiry Worksheet (Eksplorasi Data & Simpulan)">Discovery / Inquiry Worksheet (Eksplorasi Data &amp; Simpulan)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Template Dokumen</label>
                        <select x-model="form.modul_template_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase text-slate-500">Mode Generasi</label>
                        <select x-model="modeGenerate" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-semibold">
                            <option value="ai">AI Gemini (Konten Kaya)</option>
                            <option value="template">Template Instan (Tanpa AI)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <button type="button" @click="mulaiGenerate()" :disabled="busy"
                class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 font-bold text-white shadow-md hover:bg-indigo-700 disabled:opacity-60 transition cursor-pointer">
            <i :class="busy ? 'ri-loader-4-line animate-spin' : 'ri-sparkling-fill'"></i>
            <span x-text="busy ? progressText : (formatDokumen === 'paket' ? 'Generate Lengkap' : 'Generate Modul Ajar Saja')"></span>
        </button>
    </div>

    {{-- PANEL KANAN: PRATINJAU DOKUMEN LANGSUNG --}}
    <div class="lg:col-span-7 flex flex-col rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden" style="min-height: 740px;">
        {{-- Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-4 py-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach([
                    ['paket', 'Semua', 'ri-stack-line'],
                    ['identitas', 'Identitas', 'ri-file-list-3-line'],
                    ['desain', 'Desain', 'ri-draft-line'],
                    ['pengalaman', 'Pengalaman', 'ri-route-line'],
                    ['asesmen', 'Asesmen', 'ri-checkbox-multiple-line'],
                    ['materi', 'Bahan Ajar', 'ri-book-2-line'],
                    ['lkpd', 'LKPD', 'ri-edit-2-line'],
                    ['media', 'Media', 'ri-computer-line'],
                    ['refleksi', 'Refleksi', 'ri-quill-pen-line'],
                ] as [$tk, $tl, $ti])
                    <button type="button" @click="pilihTab('{{ $tk }}')"
                            :class="activeTab === '{{ $tk }}' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-semibold transition cursor-pointer">
                        <i class="{{ $ti }}"></i> {{ $tl }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Action Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5 text-xs bg-white">
            <div class="flex flex-wrap items-center gap-2">
                <a :href="generatedId ? `{{ url('/cbt/modul-ajar') }}/${generatedId}` : '#'"
                   :class="generatedId ? 'bg-indigo-600 text-white hover:bg-indigo-700' : 'bg-slate-100 text-slate-400 pointer-events-none'"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-semibold transition">
                    <i class="ri-external-link-line"></i> Pratinjau A4 Penuh
                </a>
                <a :href="generatedId ? `{{ url('/cbt/modul-ajar') }}/${generatedId}/export/docx` : '#'"
                   :class="generatedId ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'bg-slate-100 text-slate-400 pointer-events-none'"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-semibold transition">
                    <i class="ri-file-word-2-line"></i> Unduh Word (.docx)
                </a>
                <a :href="generatedId ? `{{ url('/cbt/modul-ajar') }}/${generatedId}/export/pdf` : '#'"
                   :class="generatedId ? 'border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border border-slate-200 bg-slate-50 text-slate-400 pointer-events-none'"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 font-semibold transition">
                    <i class="ri-file-pdf-line"></i> Unduh PDF
                </a>
            </div>
            <span class="text-[11px] font-medium text-slate-400" x-text="progressText"></span>
        </div>

        {{-- Lampiran Gagal --}}
        <template x-if="lampiranGagal.length">
            <div class="border-b border-amber-200 bg-amber-50 px-4 py-2.5 text-xs">
                <div class="flex items-start gap-2">
                    <i class="ri-error-warning-line mt-0.5 text-amber-600"></i>
                    <div class="flex-1">
                        <div class="font-bold text-amber-900">Sebagian lampiran gagal dibuat</div>
                        <p class="mt-0.5 text-amber-800">Dokumen lain tetap tersimpan. Buat ulang bagian ini saat AI sudah siap.</p>
                        <ul class="mt-1.5 space-y-1">
                            <template x-for="g in lampiranGagal" :key="g.label">
                                <li class="rounded-lg border border-amber-200 bg-white px-2.5 py-1.5">
                                    <span class="font-semibold text-amber-900" x-text="g.label"></span>
                                    <span class="text-slate-500" x-text="g.pesan ? ` — ${g.pesan}` : ''"></span>
                                </li>
                            </template>
                        </ul>
                        <button type="button" @click="buatUlangLampiran()" :disabled="busy || retryingLampiran"
                                class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 font-semibold text-white hover:bg-amber-700 disabled:opacity-60 transition cursor-pointer">
                            <i :class="retryingLampiran ? 'ri-loader-4-line animate-spin' : 'ri-refresh-line'"></i>
                            <span x-text="retryingLampiran ? 'Membuat ulang lampiran...' : 'Buat ulang lampiran'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Preview Body + AI Loader --}}
        <div class="relative flex-1 flex flex-col bg-slate-100/70 p-4 overflow-auto" style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 16px 16px;">
            {{-- Loader AI Overlay --}}
            <div x-show="busy" x-cloak class="flex-1 flex flex-col items-center justify-center rounded-xl border border-indigo-100 bg-white/95 p-8 text-center shadow-sm" style="min-height: 540px;">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100">
                    <i class="ri-sparkling-2-fill text-2xl animate-pulse"></i>
                </div>
                <div class="text-sm font-bold text-slate-800" x-text="progressText"></div>
                <p class="mt-1 text-xs text-slate-500">Mohon tunggu, AI sedang menyusun perangkat pembelajaran terstruktur...</p>

                {{-- Progress Bar --}}
                <div class="mt-4 h-2 w-full max-w-md overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-indigo-600 transition-all duration-300" :style="`width: ${progressPercent}%`"></div>
                </div>

                {{-- Step Checklist --}}
                <div class="mt-5 w-full max-w-md space-y-2 text-left text-xs">
                    <template x-for="st in stepItems" :key="st.key">
                        <div class="flex items-center justify-between rounded-lg border px-3 py-2"
                             :class="st.status === 'done' ? 'border-emerald-200 bg-emerald-50/70 text-emerald-800' : (st.status === 'active' ? 'border-indigo-300 bg-indigo-50 text-indigo-800 font-semibold' : 'border-slate-200 bg-slate-50 text-slate-400')">
                            <span x-text="st.label"></span>
                            <i class="ri" :class="st.status === 'done' ? 'ri-checkbox-circle-fill text-emerald-600' : (st.status === 'active' ? 'ri-loader-4-line animate-spin text-indigo-600' : 'ri-time-line')"></i>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Empty State --}}
            <template x-if="!busy && !generatedId">
                <div class="flex-1 flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-white text-center p-8" style="min-height: 540px;">
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                        <i class="ri-file-text-line text-2xl"></i>
                    </div>
                    <div class="text-sm font-semibold text-slate-600">Pratinjau Dokumen</div>
                    <p class="mt-1 text-xs text-slate-400">Dokumen yang digenerate akan tampil di sini.</p>
                </div>
            </template>

            {{-- Generated Result: kanvas A4 nyata dari partial dokumen yang sama --}}
            <template x-if="!busy && generatedId">
                <div class="flex-1 overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <iframe x-ref="canvas" :src="canvasUrl" @load="scrollTab()"
                            title="Pratinjau dokumen A4"
                            class="w-full border-0 bg-white"
                            style="height: calc(100vh - 230px); min-height: 560px;"></iframe>
                </div>
            </template>
        </div>
    </div>
</div>

<script>
function studioRpmGenerator() {
    const tpCatalog = @json($tpList->keyBy('id'));
    const sebaranPrefill = @json($sebaranPrefill ?? null);
    return {
        busy: false,
        showAdvanced: false,
        cariTp: '',
        activeTab: 'paket',
        formatDokumen: 'paket',
        modeGenerate: 'ai',
        blokInput: sebaranPrefill?.blok_input || '2,2',
        progressText: 'Siap generate.',
        progressPercent: 0,
        stepItems: [],
        generatedId: null,
        generatedModul: null,
        lampiranGagal: [],
        retryingLampiran: false,
        canvasUrl: 'about:blank',
        anchorTab: {
            identitas: 'bagian-identitas',
            desain: 'bagian-desain',
            pengalaman: 'bagian-pengalaman',
            asesmen: 'lampiran-1',
            materi: 'lampiran-2',
            lkpd: 'lampiran-3',
            media: 'lampiran-5',
            refleksi: 'bagian-refleksi',
        },
        form: {
            sebaran_id: sebaranPrefill?.sebaran_id || null,
            teacher_id: sebaranPrefill?.teacher_id || '',
            subject_id: sebaranPrefill?.subject_id || '{{ request('subject_id', '') }}',
            academic_year_id: sebaranPrefill?.academic_year_id || null,
            academic_semester_id: sebaranPrefill?.academic_semester_id || null,
            judul: sebaranPrefill?.judul || '',
            tingkat: sebaranPrefill?.tingkat || '10',
            fase: sebaranPrefill?.fase || 'E',
            model_pembelajaran_id: '{{ $models->first()?->id }}',
            modul_template_id: '{{ $templates->first()?->id }}',
            konteks_tambahan: '',
            tp_ids: Array.isArray(sebaranPrefill?.tp_ids) ? sebaranPrefill.tp_ids : [],
        },
        kustom: {
            standar: '2026',
            alokasi_teks: sebaranPrefill?.alokasi_teks || '2 JP (2 x 45 Menit)',
            karakteristik: 'Gaya belajar visual dan kinestetik, menyukai permainan',
            potensi_lokal: '',
            lintas_disiplin: '',
            digital: 'Quizizz, Canva, Video YouTube',
            kemitraan: 'Orang Tua / Komunitas Sekitar',
            jenis_asesmen: 'Asesmen Formatif & Kinerja (Proses Belajar, Observasi & Rubrik 4-Level)',
            jenis_bahan_ajar: 'Handout Ringkas, Infografis Konsep & Studi Kasus Riil',
            model_lkpd: 'Problem-Based Activity (Kasus Kontekstual & Solusi Terbimbing)',
        },
        init() {
            if (sebaranPrefill) {
                this.$nextTick(() => {
                    this.notify('info', 'Data Sebaran Terisi', `Unit "${sebaranPrefill.nama_unit}" otomatis dimuat ke form generator.`);
                });
            }
        },
        tambahKarakteristik(teks) {
            if (!teks) return;
            this.kustom.karakteristik = this.kustom.karakteristik ? `${this.kustom.karakteristik}; ${teks}` : teks;
        },
        sinkronTemplateDariStandar() {
            const templates = @json($templates->pluck('id', 'kode'));
            if (this.kustom.standar === '2022' && templates['ma-klasik']) {
                this.form.modul_template_id = String(templates['ma-klasik']);
            } else if (templates['pm-ubd']) {
                this.form.modul_template_id = String(templates['pm-ubd']);
            }
        },
        notify(type, title, message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { type, title, message } }));
        },
        autoIsiDariTp(tpId, checked) {
            if (!checked) return;
            const tp = tpCatalog[tpId];
            if (!tp) return;
            if (!this.form.teacher_id && tp.teacher_id) this.form.teacher_id = String(tp.teacher_id);
            if (!this.form.subject_id && tp.mapel_id) this.form.subject_id = String(tp.mapel_id);
            if (tp.tingkat && (!this.form.tingkat || this.form.tingkat === '10')) this.form.tingkat = String(tp.tingkat);
            if (tp.fase && (!this.form.fase || this.form.fase === 'E')) this.form.fase = String(tp.fase);
            if (!this.form.judul) {
                this.form.judul = tp.materi_pokok || tp.deskripsi.slice(0, 80);
            }
        },
        canvasBuat() {
            if (!this.generatedId) return 'about:blank';
            return `{{ url('/cbt/modul-ajar') }}/${this.generatedId}/canvas?v=${Date.now()}`;
        },
        pilihTab(tab) {
            this.activeTab = tab;
            this.$nextTick(() => this.scrollTab());
        },
        scrollTab() {
            const frame = this.$refs.canvas;
            if (!frame || !frame.contentWindow) return;

            // Tab "Semua" kembali ke awal dokumen.
            if (this.activeTab === 'paket') {
                frame.contentWindow.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            const anchor = this.anchorTab[this.activeTab];
            if (!anchor || !frame.contentDocument) return;
            const el = frame.contentDocument.getElementById(anchor);
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        async buatUlangLampiran() {
            if (!this.generatedId || this.retryingLampiran) return;
            this.retryingLampiran = true;
            this.progressText = 'Membuat ulang lampiran...';
            try {
                const res = await fetch(`{{ url('/cbt/modul-ajar') }}/${this.generatedId}/generate`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ tahap: 'lampiran' })
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Kesalahan server');

                const gagal = data.lampiran_gagal || {};
                this.lampiranGagal = Object.keys(gagal).map(label => ({ label, pesan: gagal[label] }));
                this.generatedModul = data.modul;
                this.canvasUrl = this.canvasBuat();

                if (this.lampiranGagal.length) {
                    this.progressText = 'Lampiran dibuat ulang. Sebagian masih gagal.';
                    this.notify('warning', 'Sebagian Lampiran Gagal', `${this.lampiranGagal.map(g => g.label).join(', ')} masih gagal dibuat. Coba lagi.`);
                } else {
                    this.progressText = 'Semua lampiran berhasil dibuat ulang.';
                    this.notify('success', 'Lampiran Lengkap', 'Semua bagian lampiran berhasil dibuat.');
                }
            } catch (e) {
                this.progressText = 'Buat ulang lampiran gagal.';
                this.notify('error', 'Buat Ulang Gagal', e.message);
            } finally {
                this.retryingLampiran = false;
            }
        },
        async mulaiGenerate() {
            if (!this.form.subject_id || !this.form.judul) {
                this.notify('warning', 'Data Belum Lengkap', 'Lengkapi Mata Pelajaran dan Topik terlebih dahulu.');
                return;
            }
            if (this.form.tp_ids.length === 0) {
                this.notify('warning', 'TP Belum Dipilih', 'Pilih minimal satu TP pada bagian Bank TP Resmi.');
                return;
            }

            this.busy = true;
            this.lampiranGagal = [];
            this.progressPercent = 5;
            const blok = this.blokInput.split(',').map(v => parseInt(v.trim(), 10)).filter(v => v > 0);

            const tahapan = this.modeGenerate === 'template'
                ? [['template', 'Mengisi template instan tanpa AI...']]
                : (this.formatDokumen === 'rpm'
                    ? [
                        ['unit_materi', '1/4: Unit Materi & Alokasi JP'],
                        ['identifikasi', '2/4: Identifikasi Murid & Profil'],
                        ['desain', '3/4: Desain Pembelajaran'],
                        ['pengalaman', '4/4: Pengalaman Belajar per Pertemuan'],
                    ]
                    : [
                        ['unit_materi', '1/6: Unit Materi & Alokasi JP'],
                        ['identifikasi', '2/6: Identifikasi Murid & Profil'],
                        ['desain', '3/6: Desain Pembelajaran'],
                        ['pengalaman', '4/6: Pengalaman Belajar per Pertemuan'],
                        ['asesmen', '5/6: Asesmen & Rubrik Skala 1–4'],
                        ['lampiran', '6/6: Materi Ajar, LKPD, Media & Refleksi'],
                    ]);

            this.stepItems = tahapan.map(([key, label]) => ({ key, label, status: 'pending' }));

            try {
                this.form.konteks_tambahan = [
                    `Standar: ${this.kustom.standar === '2026' ? 'Pembelajaran Mendalam 2026' : 'Kurikulum Merdeka Klasik 2022'}`,
                    this.kustom.karakteristik ? `Karakteristik siswa: ${this.kustom.karakteristik}` : '',
                    this.kustom.potensi_lokal ? `Potensi lokal: ${this.kustom.potensi_lokal}` : '',
                    this.kustom.lintas_disiplin ? `Lintas disiplin: ${this.kustom.lintas_disiplin}` : '',
                    this.kustom.digital ? `Digital: ${this.kustom.digital}` : '',
                    this.kustom.kemitraan ? `Kemitraan: ${this.kustom.kemitraan}` : '',
                    `Asesmen: ${this.kustom.jenis_asesmen}; Bahan ajar: ${this.kustom.jenis_bahan_ajar}; LKPD: ${this.kustom.model_lkpd}`,
                ].filter(Boolean).join(' | ');

                this.progressText = 'Menyimpan kerangka modul...';
                const createRes = await fetch('{{ route("cbt.guru.modul_ajar.store") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ ...this.form, blok_jadwal: blok.length ? blok : [2] })
                });
                const created = await createRes.json();
                if (!createRes.ok) throw new Error(created.message || 'Gagal membuat kerangka modul');
                this.generatedId = created.modul.id;
                this.canvasUrl = this.canvasBuat();

                let lastData = null;
                for (let i = 0; i < tahapan.length; i++) {
                    const [tahap, label] = tahapan[i];
                    this.stepItems[i].status = 'active';
                    this.progressText = label;
                    this.progressPercent = Math.round(((i + 0.5) / tahapan.length) * 100);

                    const genRes = await fetch(`{{ url('/cbt/modul-ajar') }}/${this.generatedId}/generate`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ tahap })
                    });
                    const genData = await genRes.json();
                    if (!genRes.ok) throw new Error(`Gagal pada tahap ${tahap}: ${genData.message || 'Kesalahan server'}`);

                    const gagal = genData.lampiran_gagal || {};
                    Object.keys(gagal).forEach(label => {
                        this.lampiranGagal.push({ label, pesan: gagal[label] });
                    });

                    this.stepItems[i].status = 'done';
                    this.progressPercent = Math.round(((i + 1) / tahapan.length) * 100);
                    lastData = genData.modul;
                    this.canvasUrl = this.canvasBuat();
                }

                this.generatedModul = lastData;
                this.progressText = 'Selesai! Modul siap dicetak & diunduh.';
                if (this.lampiranGagal.length) {
                    this.notify('warning', 'Sebagian Lampiran Gagal', `${this.lampiranGagal.map(g => g.label).join(', ')} gagal dibuat. Buat ulang bagian ini.`);
                } else {
                    this.notify('success', 'Generate Berhasil', 'Perangkat pembelajaran berhasil disusun.');
                }
            } catch (e) {
                this.progressText = 'Proses dihentikan.';
                this.notify('error', 'Generate Gagal', e.message);
            } finally {
                this.busy = false;
            }
        }
    };
}
</script>
@endsection
