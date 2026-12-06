<!-- Modal Manual Form (Tambah / Edit TP) -->
<div id="modalTp" role="dialog" aria-modal="true" aria-labelledby="modalTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalTp'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div class="{{ $modalPanel }} max-w-3xl">
        <form id="formTp" action="{{ route('cbt.guru.tujuan.store') }}" method="post">
            @csrf
            <div class="{{ $modalHead }}">
                <h5 class="{{ $modalTitle }} tp-modal-title" id="modalTitle">Tambah Tujuan Pembelajaran</h5>
                <button type="button" data-tp-close class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup"><i class="ri ri-close-line"></i></button>
            </div>
            <div class="max-h-[75vh] overflow-y-auto {{ $modalBody }}">
                <input type="hidden" name="id_tujuan" id="id_tujuan">
                <input type="hidden" name="id_guru" value="{{ $idGuruSelected ?: '' }}">

                <!-- Informasi Dasar -->
                <div class="mb-3 rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2 text-emerald-800">
                    <p class="text-xs"><i class="ri ri-lightbulb-line mr-1"></i><strong>TP terukur + pembelajaran mendalam:</strong> awali dengan kata kerja operasional (mis. <em>menganalisis, menjelaskan, menerapkan</em>), tulis konten/materi yang jelas, dan pastikan bermakna bagi peserta didik &mdash; <strong>berkesadaran, bermakna, menggembirakan</strong>.</p>
                </div>

                <div class="mb-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $lbl }}">Mata Pelajaran <span class="text-red-600">*</span></label>
                        <select name="mapel_id" id="id_mapel" class="{{ $inp }}" required>
                            <option value="">&mdash; Pilih Mapel &mdash;</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Kelas</label>
                        <select name="tingkat" id="tingkat" class="{{ $inp }}" onchange="autoGenerateNextKode()">
                            <option value="">&mdash; Umum &mdash;</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}" {{ $t == '10' ? 'selected' : '' }}>Kelas {{ $tingkatLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Semester</label>
                        <select name="academic_semester_id" id="id_smt" class="{{ $inp }}">
                            <option value="">&mdash; Pilih &mdash;</option>
                            @foreach ($semesters as $s)
                                <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                    {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <div class="mb-1 flex items-center justify-between">
                            <label class="{{ $lbl }} mb-0">Kode TP</label>
                            <button type="button" class="text-[0.72rem] font-semibold text-primary-600 hover:underline" onclick="autoGenerateNextKode()"><i class="ri ri-magic-line mr-1"></i>Auto Kode</button>
                        </div>
                        <input type="text" name="kode" id="kode" class="{{ $inp }}" placeholder="Contoh: 10.1">
                    </div>
                </div>

                <!-- Inti: Rumusan TP -->
                <div class="mb-1">
                    <div class="mb-1 flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-800" for="tujuan">Rumusan Tujuan Pembelajaran (TP) <span class="text-red-600">*</span></label>
                        <button type="button" class="text-[0.72rem] font-semibold text-primary-600 hover:underline" onclick="fillContohTp()" title="Isi dengan contoh rumusan">Lihat contoh</button>
                    </div>
                    <textarea name="deskripsi" id="tujuan" class="{{ $inp }}" rows="3"
                        placeholder="Contoh: Menganalisis struktur teks eksplanasi dan menentukan hubungan kausalitas antar paragraf melalui diskusi kelompok" required oninput="hintKkoTp()"></textarea>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <div class="text-xs text-slate-500" id="tujuan-hint">Tips: KKO + materi jelas + dapat diamati/diukur.</div>
                        <small class="shrink-0 text-slate-500"><span id="tujuan-count">0</span> karakter</small>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-1">
                        <small class="mr-1 text-slate-500">Awalan cepat:</small>
                        @foreach (['Menganalisis', 'Menjelaskan', 'Menerapkan', 'Mengidentifikasi', 'Menilai', 'Merancang'] as $kko)
                            <button type="button" class="kko-pick rounded-full border border-primary-500/40 bg-white font-semibold text-primary-600 transition hover:bg-primary-50" onclick="pickKko('{{ $kko }}')">{{ $kko }}</button>
                        @endforeach
                    </div>
                </div>

                <!-- Opsi lanjutan -->
                <details class="mt-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-500">Opsi lanjutan (Fase, CP, materi, KKTP &mdash; opsional)</summary>
                    <div class="grid grid-cols-1 gap-3 py-3 sm:grid-cols-2">
                        <input type="hidden" name="fase" id="fase" value="E">
                        <div>
                            <label class="{{ $lbl }}">Kode CP Acuan</label>
                            <input type="text" name="kode_cp" id="kode_cp" class="{{ $inp }}" placeholder="Opsional">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Elemen CP</label>
                            <input type="text" name="elemen_cp" id="elemen_cp" class="{{ $inp }}" placeholder="Opsional">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Level Kognitif</label>
                            <select name="level_kognitif" id="level_kognitif" class="{{ $inp }}">
                                <option value="">Otomatis dari KKO</option>
                                @foreach ($levels as $lv)
                                    <option value="{{ $lv }}">{{ $lv }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Materi Pokok</label>
                            <input type="text" name="materi_pokok" id="materi_pokok" class="{{ $inp }}" placeholder="Opsional: topik/materi yang diajarkan">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lbl }}">TP Sikap (opsional)</label>
                            <textarea name="tp_sikap" id="tp_sikap" class="{{ $inp }}" rows="1" placeholder="Opsional"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $lbl }}">TP Keterampilan (opsional)</label>
                            <textarea name="tp_keterampilan" id="tp_keterampilan" class="{{ $inp }}" rows="1" placeholder="Opsional"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <div class="mb-1 flex items-center justify-between">
                                <label class="{{ $lbl }} mb-0">KKTP (opsional)</label>
                                <button type="button" class="inline-flex items-center gap-1 rounded-full border border-sky-300 bg-white px-2.5 py-0.5 text-[0.72rem] font-semibold text-sky-700 transition hover:bg-sky-50" onclick="generateKktpAi(this)">
                                    <i class="ri ri-star-smile-line"></i>Susun dengan AI
                                </button>
                            </div>
                            <textarea name="kriteria_ketercapaian" id="kriteria_ketercapaian" class="{{ $inp }}" rows="2" placeholder="Opsional"></textarea>
                        </div>
                    </div>
                </details>

                <!-- Riwayat Versi (hanya mode edit; diisi muatRiwayatVersi) -->
                <details id="tpVersiWrap" class="mt-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2" style="display:none">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-500"><i class="ri ri-history-line mr-1"></i>Riwayat Versi</summary>
                    <div id="tpVersiList" class="py-2 text-xs text-slate-600">Memuat…</div>
                </details>
            </div>
            <div class="{{ $modalFoot }} justify-between">
                <small class="hidden text-slate-500 sm:block"><kbd class="rounded border border-slate-300 bg-white px-1 font-mono text-[0.65rem]">Ctrl</kbd> + <kbd class="rounded border border-slate-300 bg-white px-1 font-mono text-[0.65rem]">Enter</kbd> untuk simpan</small>
                <div class="ml-auto flex gap-2">
                    <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">Batal</button>
                    <button type="submit" class="{{ $btnBase }} bg-primary-600 px-4 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500" id="btn-save-tp">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>
