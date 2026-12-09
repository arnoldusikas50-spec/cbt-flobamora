<!-- Modal Tambah TP Massal -->
<!-- Modal Generate TP AI (CP 046 / Kepka BSKAP 046/H/KR/2025) -->
<div id="modalAiTp" role="dialog" aria-modal="true" aria-labelledby="modalAiTpTitle" tabindex="-1"
     x-show="$store.modals.open === '#modalAiTp'" x-cloak x-transition.opacity
     @click.self="$store.modals.hide()" @keydown.escape.window="$store.modals.hide()"
     class="{{ $modalOverlay }}">
    <div id="modalAiTpPanel" class="{{ $modalPanel }} flex max-h-[90vh] max-w-xl flex-col transition-all duration-300">

        {{-- Header --}}
        <div class="{{ $modalHead }} shrink-0">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/10 text-primary-600">
                    <i class="ri ri-star-smile-line text-base" aria-hidden="true"></i>
                </div>
                <div>
                    <h5 class="{{ $modalTitle }}" id="modalAiTpTitle">Generator Tujuan Pembelajaran</h5>
                    <div class="mt-0.5 flex items-center gap-2">
                        <div class="flex items-center gap-1" aria-label="Langkah" role="list">
                            <span id="aiTpPill1" role="listitem"
                                  class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[0.65rem] font-bold ring-1 ring-inset transition-all duration-200 bg-primary-600 text-white ring-primary-600">1</span>
                            <span class="text-[0.6rem] text-slate-300" aria-hidden="true">&ndash;&ndash;</span>
                            <span id="aiTpPill2" role="listitem"
                                  class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[0.65rem] font-bold ring-1 ring-inset transition-all duration-200 bg-white text-slate-400 ring-slate-300">2</span>
                        </div>
                        <p id="aiTpSubtitle" class="text-[0.7rem] text-slate-500">Konfigurasi &mdash; pilih mapel &amp; fase</p>
                    </div>
                </div>
            </div>
            <button type="button" class="{{ $modalClose }}" @click="$store.modals.hide()" aria-label="Tutup">
                <i class="ri ri-close-line"></i>
            </button>
        </div>

        {{-- Scrollable body --}}
        <div class="min-h-0 flex-1 overflow-y-auto">


            <div id="aiTpStep1" class="{{ $modalBody }} space-y-4 text-xs">

                {{-- Bidang wajib --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="{{ $lbl }}" for="aiTpMapel">
                            Mata Pelajaran <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <select id="aiTpMapel" class="{{ $inp }}" onchange="onAiTpMapelChange()" aria-required="true">
                            <option value="">&mdash; Pilih Mapel &mdash;</option>
                            @foreach ($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpFase">
                            Fase CP 046 <span class="text-red-500" aria-hidden="true">*</span>
                        </label>
                        <select id="aiTpFase" class="{{ $inp }}" onchange="onAiTpFaseChange()" aria-required="true">
                            <option value="">&mdash; Pilih Fase &mdash;</option>
                            <option value="D">Fase D &mdash; Kls 7&ndash;9 (SMP/MTs)</option>
                            <option value="E">Fase E &mdash; Kls 10 (SMA/MA/SMK)</option>
                            <option value="F">Fase F &mdash; Kls 11&ndash;12 (SMA/MA/SMK)</option>
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpTingkat">
                            Tingkat Kelas
                            <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <select id="aiTpTingkat" class="{{ $inp }}" onchange="syncFaseDariTingkat(); onAiTpMapelChange();">
                            <option value="">Semua Tingkat</option>
                            @foreach ($tingkatList as $t)
                                <option value="{{ $t }}">Kelas {{ $tingkatLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}" for="aiTpJumlah">Jumlah TP <span class="font-normal text-slate-400">(otomatis = AI bebas menentukan)</span></label>
                        <select id="aiTpJumlah" class="{{ $inp }}">
                            <option value="" selected>Otomatis &mdash; AI menyusun sebanyak yang dibutuhkan</option>
                            @foreach ([3, 4, 5, 6, 8, 10, 12, 15, 20] as $jml)
                                <option value="{{ $jml }}">{{ $jml }} TP</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Panel CP master (muncul setelah mapel + fase dipilih) --}}
                <div id="aiTpCpPanel" class="hidden rounded-xl border border-emerald-200 bg-emerald-50/50">
                    <div class="flex items-center justify-between gap-2 border-b border-emerald-100 px-3.5 py-2">
                        <span class="text-[0.7rem] font-bold text-emerald-800">
                            <i class="ri ri-file-list-3-line mr-1"></i>Teks CP Resmi &mdash; acuan AI
                        </span>
                        <span class="text-[0.65rem] italic text-emerald-600">read-only</span>
                    </div>
                    <div id="aiTpCpPanelBody" class="max-h-44 overflow-y-auto px-3.5 py-2.5 text-[0.72rem] leading-relaxed text-slate-700"></div>
                </div>

                {{-- Opsi lanjutan --}}
                <details id="aiTpAdvanced" class="rounded-xl border border-slate-200 bg-slate-50/60">
                    <summary class="flex cursor-pointer select-none list-none items-center justify-between gap-2 px-3.5 py-2.5 font-semibold text-slate-600">
                        <span><i class="ri ri-settings-3-line mr-1.5 text-slate-400"></i>Opsi lanjutan &amp; teks CP khusus</span>
                        <i class="ri ri-arrow-down-s-line text-slate-400 transition-transform"></i>
                    </summary>
                    <div class="space-y-3 border-t border-slate-200 px-3.5 pb-3.5 pt-3">
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="{{ $lbl }}" for="aiTpSemester">Semester Tujuan</label>
                                <select id="aiTpSemester" class="{{ $inpSm }}">
                                    @foreach ($semesters as $s)
                                        <option value="{{ $s->id }}" {{ $s->is_active ? 'selected' : '' }}>
                                            {{ $s->semester }} ({{ $s->academicYear?->year ?? '' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $lbl }}" for="aiTpKodeCp">Kode CP</label>
                                <input type="text" id="aiTpKodeCp" class="{{ $inpSm }}" placeholder="mis. CP-046-E1">
                            </div>
                        </div>
                        <div id="aiTpMasterWrap" class="hidden">
                            <label class="{{ $lbl }}" for="aiTpMasterSelect">Pilih dari Master CP Sekolah</label>
                            <select id="aiTpMasterSelect" class="{{ $inpSm }}" onchange="applyMasterCpOpsi()">
                                <option value="">&mdash; Generate otomatis atau pilih master CP &mdash;</option>
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="aiTpElemen">Elemen CP</label>
                            <input type="text" id="aiTpElemen" class="{{ $inpSm }}" placeholder="Kosongkan &rarr; AI menentukan elemen dari CP 046">
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="aiTpCp">Teks CP / Topik Khusus</label>
                            <textarea id="aiTpCp" class="{{ $inpSm }}" rows="2"
                                      placeholder="Tempel bunyi CP tertentu atau topik khusus (opsional)&hellip;"></textarea>
                        </div>
                        <div>
                            <label class="{{ $lbl }}" for="aiTpCatatan">Catatan untuk AI</label>
                            <input type="text" id="aiTpCatatan" class="{{ $inpSm }}"
                                   placeholder="mis. fokus konteks lokal, siswa pemula&hellip;">
                        </div>
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                            <input type="checkbox" id="aiTpKktp" value="1" checked
                                   class="h-4 w-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                            <span>Sertakan saran KKTP otomatis</span>
                        </label>
                    </div>
                </details>

                {{-- Hint --}}
                <div class="flex items-start gap-2 rounded-xl border border-primary-100 bg-primary-50/60 px-3.5 py-2.5 text-[0.72rem] text-slate-600">
                    <i class="ri ri-information-line mt-px shrink-0 text-primary-500"></i>
                    <span>Pilih <strong>Mapel</strong> dan <strong>Fase</strong> &mdash; AI menyusun TP terukur (KKO C1&ndash;C6) sesuai <strong>CP 046</strong> sebanyak yang dibutuhkan. Tinjau, sunting, lalu <strong>pilih TP yang ingin disimpan</strong>.</span>
                </div>

                {{-- Badge dasar hukum CP 046 --}}
                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-3.5 py-2 text-[0.7rem] text-emerald-800">
                    <i class="ri ri-shield-check-line shrink-0 text-emerald-600"></i>
                    <span><strong>Dasar Hukum:</strong> Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 &mdash; setiap TP ditelusuri ke elemen CP resmi.</span>
                </div>
            </div>

            <div id="aiTpStep2" class="{{ $modalBody }} hidden space-y-3 text-xs">

                {{-- Toolbar atas --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="{{ $btnGhost }}" onclick="toggleAiTpAll()">
                            <i class="ri ri-checkbox-line"></i>
                            <span id="aiTpToggleAllText">Batal Pilih Semua</span>
                        </button>
                        <span id="aiTpSelectedBadge"
                              class="inline-flex items-center rounded-full bg-primary-50 px-2.5 py-0.5 text-[0.7rem] font-bold text-primary-700">
                            0 / 0 TP dipilih
                        </span>
                    </div>
                    <label class="flex cursor-pointer items-center gap-1.5 text-[0.72rem] text-slate-600">
                        <input type="checkbox" id="aiTpSkipDup" value="1" checked
                               class="h-3.5 w-3.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                        <span>Lewati duplikat (&gt;85% mirip)</span>
                    </label>
                </div>

                <p class="text-[0.68rem] text-slate-400">
                    <i class="ri ri-information-line mr-1"></i>Draf disusun AI dari teks CP resmi &mdash; periksa sebelum disimpan.
                </p>

                <div id="aiTpMetaPanel" class="hidden rounded-xl border border-sky-200 bg-sky-50/60 px-3.5 py-2.5 text-[0.72rem] text-sky-900"></div>

                {{-- Ringkasan distribusi HOTS & elemen CP --}}
                <div id="aiTpDistribusiPanel" class="hidden rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
                    <div class="mb-1.5 flex items-center gap-2 text-[0.68rem] font-semibold text-slate-600">
                        <i class="ri ri-bar-chart-grouped-line text-slate-400"></i>
                        <span>Ringkasan Distribusi TP</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-[0.7rem]">
                        <div id="aiTpHotsRingkasan" class="space-y-1"></div>
                        <div id="aiTpElemenRingkasan" class="space-y-1"></div>
                    </div>
                </div>

                <div id="aiTpCoveragePanel" class="hidden rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5">
                    <div class="mb-1.5 flex flex-wrap items-center gap-3 text-[0.68rem] font-semibold">
                        <span class="text-slate-600"><i class="ri ri-file-list-3-line mr-1"></i>Cakupan CP per bagian</span>
                        <span class="inline-flex items-center gap-1 text-emerald-700">
                            <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>tercakup TP
                        </span>
                        <span class="inline-flex items-center gap-1 text-amber-700">
                            <span class="inline-block h-2 w-2 rounded-full bg-amber-400"></span>belum tercakup
                        </span>
                    </div>
                    <div id="aiTpCoverageBody" class="max-h-40 overflow-y-auto text-[0.72rem] leading-relaxed text-slate-700"></div>
                </div>

                <div id="aiTpPreviewList" class="space-y-2.5"></div>
            </div>
        </div>

        {{-- Footer: langkah 1 dan 2 dalam container terpisah agar tidak ada "ghost button" --}}
        <div class="{{ $modalFoot }} shrink-0">
            {{-- Langkah 1: Batal | Generate --}}
            <div id="aiTpFootStep1" class="flex w-full flex-wrap items-center justify-between gap-2">
                <button type="button" class="{{ $btnGhost }}" @click="$store.modals.hide()">
                    <i class="ri ri-close-line"></i>Batal
                </button>
                <button type="button" id="btnAiTpGenerate"
                        class="{{ $btnBase }} bg-primary-600 px-5 py-1.5 font-bold text-white shadow-sm hover:bg-primary-700 focus-visible:ring-primary-500 disabled:opacity-60"
                        onclick="runGenerateTpAi()">
                    <i class="ri ri-star-smile-line"></i>Generate
                </button>
            </div>
            {{-- Langkah 2: Kembali | Simpan N TP --}}
            <div id="aiTpFootStep2" class="hidden w-full flex-wrap items-center justify-between gap-2">
                <button type="button" class="{{ $btnGhost }}" onclick="setAiTpStep(1)">
                    <i class="ri ri-arrow-left-line"></i>Kembali
                </button>
                <button type="button" id="btnAiTpSave"
                        class="{{ $btnBase }} bg-emerald-600 px-5 py-1.5 font-bold text-white shadow-sm hover:bg-emerald-700 focus-visible:ring-emerald-500 disabled:opacity-60"
                        onclick="saveAiTpSelected()" disabled>
                    <i class="ri ri-save-line"></i>Simpan TP Terpilih
                </button>
            </div>
        </div>
    </div>
</div>
