@php
    /*
     * Bentuk data butir per tipe, seperti yang ditulis saveSoalAjax():
     * - Menjodohkan : options & answer_key = ['left' => [...], 'right' => [...]]
     * - PG / PGK    : options = ['A' => html, ...], answer_key = ['A', ...]
     * - PGKK        : options = ['A' => html, ...], answer_key = ['A' => 'B'|'S', ...]
     * - Isian / Esai: options = [], answer_key = ['teks']
     * Sebelumnya kolom kunci memakai implode() atas array bersarang, sehingga butir
     * menjodohkan tampil sebagai "Array, Array" dan opsi kirinya jadi blob JSON.
     *
     * Perhitungan bentuk butir ada di dalam baris (variabel $s baru tersedia di sana);
     * blok ini hanya menyediakan pembantu yang sama untuk semua baris.
     */
    $isiTeks = function (mixed $nilai): string {
        return trim(strip_tags((string) (is_array($nilai) ? json_encode($nilai) : $nilai)));
    };

    $hurufKanan = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    // Kelompok kuota tampil jenis ini (kolom `tampilkan` per butir). `kuota` dikirim
    // halaman detail; tanpa kuota target (=0) server menerima jumlah pilihan berapa pun.
    $jenis = (int) ($typeTab ?? 1);
    $target = (int) ($kuota['target'] ?? 0);
    $tampilSaatIni = (int) ($kuota['tampil'] ?? 0);
    $tersimpanJenis = (int) ($kuota['tersimpan'] ?? $soals->count());
    $terkunci = (bool) ($terkunci ?? false);
    $sudahSesuai = $target <= 0 || $tampilSaatIni === $target;
@endphp
<div class="overflow-x-auto">
    <table class="w-full border-collapse align-middle text-xs">
        <thead class="border-b border-line bg-slate-50/90 font-bold text-slate-700 dark:border-slate-700 dark:bg-slate-800/80 dark:text-slate-300">
            <tr>
                <th class="w-[70px] p-2.5 text-center">
                    <div class="mb-1 text-[0.65rem] uppercase tracking-wide text-slate-500 dark:text-slate-400">Ujian</div>
                    {{-- Kotak "tandai semua" milik satu jenis; handler Alpine memanggil fungsi global di detail.blade.php. --}}
                    <input type="checkbox"
                           class="h-4 w-4 cursor-pointer rounded border-line accent-primary-600 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-600"
                           id="tampil-all-{{ $jenis }}"
                           data-jenis="{{ $jenis }}"
                           @change="tandaiSemuaTampil({{ $jenis }}, $event.target.checked)"
                           {{ $terkunci ? 'disabled' : '' }}
                           title="Tandai / kosongkan seluruh butir {{ $typeTitle }} pada tab ini">
                </th>
                <th class="w-[45px] p-2.5 text-center">No.</th>
                <th>Konten Soal &amp; Opsi Jawaban</th>
                <th class="w-[100px] text-center">Bobot / Bloom</th>
                <th class="w-[90px] pr-3 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="draggable-tbody divide-y divide-line dark:divide-slate-800" data-bank-id="{{ $bankId }}">
            @forelse($soals as $s)
            @php
                $opsi = is_array($s->options) ? $s->options : [];

                // Pasangan menjodohkan dibaca lewat layanan KunciMenjodohkan melalui model
                // agar mendukung display_mode (line/table), match_type (one_to_one/one_to_many),
                // serta butir impor lama secara konsisten dengan tampilan siswa.
                $normalJodoh = $s->question_type === \App\Enums\QuestionType::MATCHING
                    ? $s->menjodohkan()
                    : null;

                $jodohKiri = $normalJodoh ? array_values((array) ($normalJodoh['kiri'] ?? [])) : [];
                $jodohKanan = $normalJodoh ? array_values((array) ($normalJodoh['kanan'] ?? [])) : [];
                $jodohKunci = $normalJodoh ? array_values((array) ($normalJodoh['kunci'] ?? [])) : [];
                $jodohMatchType = $normalJodoh['match_type'] ?? 'one_to_one';
                $jodohDisplayMode = $normalJodoh['display_mode'] ?? 'line';
                $isJodoh = $normalJodoh !== null && ($jodohKiri !== [] || $jodohKanan !== []);

                $jodohColors = ['#2563eb', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899'];
                $jodohTextToCode = [];
                $jodohCodeSet = [];
                foreach ($jodohKanan as $cIdx => $teksKanan) {
                    $kode = $hurufKanan[$cIdx] ?? (string) ($cIdx + 1);
                    $normText = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $teksKanan))));
                    if ($normText !== '' && !isset($jodohTextToCode[$normText])) {
                        $jodohTextToCode[$normText] = $kode;
                    }
                    $jodohCodeSet[$kode] = true;
                }

                $jodohKunciKode = [];
                $jodohUsedCodes = [];
                foreach ($jodohKiri as $rIdx => $teksKiri) {
                    $mapped = [];
                    foreach ((array) ($jodohKunci[$rIdx] ?? []) as $rawVal) {
                        $normVal = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $rawVal))));
                        $upperVal = strtoupper(trim(strip_tags((string) $rawVal)));
                        $resolved = $jodohTextToCode[$normVal] ?? (isset($jodohCodeSet[$upperVal]) ? $upperVal : null);
                        if ($resolved !== null && !in_array($resolved, $mapped, true)) {
                            $mapped[] = $resolved;
                            $jodohUsedCodes[$resolved] = true;
                        }
                    }
                    $jodohKunciKode[$rIdx] = $mapped;
                }

                // pgkk: kunci per pernyataan (huruf → 'B'|'S'), bukan daftar huruf kunci.
                // Nilai 'B' di sini berarti "Benar", jadi tidak boleh diaduk bersama huruf opsi.
                $isBenarSalah = $s->adalahBenarSalah();
                $pernyataanBs = $isBenarSalah ? $s->pernyataanBenarSalah() : [];

                $kunciList = $isBenarSalah
                    ? collect($pernyataanBs)->map(fn ($satu) => $satu['kunci'])->filter()->values()
                    : collect(\Illuminate\Support\Arr::flatten((array) ($s->answer_key ?? [])))
                        ->map(fn ($v) => trim(strip_tags((string) $v)))
                        ->filter(fn ($v) => $v !== '')
                        ->values();
            @endphp
            <tr class="draggable-row cursor-move transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/50" draggable="true" data-id="{{ $s->id }}" data-number="{{ $s->number }}">
                <td class="pt-3 text-center align-top">
                    {{--
                        Kotak centang Tailwind (sama dengan kotak "pilih semua" di kepala
                        kolom). Kelas `tampil-soal` dipertahankan sebagai hook JS;
                        QuestionBankUiUxTest menghitung kemunculan string kelas ini empat kali.
                    --}}
                    <input type="checkbox"
                           class="tampil-soal h-4 w-4 cursor-pointer rounded border-line accent-primary-600 focus:ring-2 focus:ring-primary-500/20 dark:border-slate-600"
                           data-jenis="{{ $jenis }}"
                           value="{{ $s->id }}"
                           @change="hitungTampilTerpilih({{ $jenis }})"
                           {{ $s->tampilkan ? 'checked' : '' }}
                           {{ $terkunci ? 'disabled' : '' }}
                           draggable="false"
                           title="Kirim butir No. {{ $s->number }} ke ujian">
                </td>
                <td class="pt-3 text-center align-top font-bold text-slate-500 dark:text-slate-400">
                    <span data-nomor-badge class="inline-flex items-center justify-center gap-1 rounded-lg border border-line bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700 shadow-2xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" title="Tahan dan geser untuk ubah urutan nomor">
                        <i class="ri ri-more-2-fill text-slate-400 dark:text-slate-500"></i>{{ $s->number }}
                    </span>
                </td>
                <td class="pb-3 pt-3 align-top">
                    {{-- Stimulus Audio if any --}}
                    @if(!empty($s->audio_file))
                        <div class="mb-2 inline-block rounded-lg border border-line bg-slate-100/80 p-2 dark:border-slate-700 dark:bg-slate-800/80">
                            <span class="mb-1 block text-[0.7rem] font-bold text-slate-600 dark:text-slate-300"><i class="ri ri-volume-up-fill text-primary-600 dark:text-primary-400"></i> Audio Stimulus:</span>
                            <audio controls class="h-7 w-64">
                                <source src="{{ asset($s->audio_file) }}" type="audio/mpeg">
                                Browser Anda tidak mendukung pemutar audio.
                            </audio>
                        </div>
                    @endif

                    {{-- Stimulus Teks / Stimulus Group --}}
                    @php
                        $hasOwnStimulus = trim(strip_tags((string) ($s->stimulus ?? ''))) !== '';
                        $hasParentStimulus = !$hasOwnStimulus && $s->parent && trim(strip_tags((string) ($s->parent->stimulus ?? ''))) !== '';
                    @endphp
                    @if($hasOwnStimulus)
                        <div class="mb-2 rounded-lg border border-slate-200 bg-slate-50/90 p-2.5 text-xs text-slate-700 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                            <span class="mb-1 inline-flex items-center gap-1 text-[0.68rem] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                <i class="ri ri-article-line text-primary-600 dark:text-primary-400"></i> Stimulus{{ $s->children()->exists() ? ' (Induk Grup)' : '' }}
                            </span>
                            <div class="prose prose-sm dark:prose-invert max-w-none">{!! $s->stimulus !!}</div>
                        </div>
                    @elseif($hasParentStimulus)
                        <div class="mb-2 rounded-lg border border-blue-200/80 bg-blue-50/60 p-2 text-xs text-blue-800 dark:border-blue-800/60 dark:bg-blue-950/30 dark:text-blue-300">
                            <span class="inline-flex items-center gap-1 text-[0.68rem] font-semibold">
                                <i class="ri ri-links-line"></i> Stimulus Group dari Soal No. {{ $s->parent->number }}
                            </span>
                        </div>
                    @endif

                    {{-- Question Content --}}
                    <div class="prose prose-sm dark:prose-invert mb-2 max-w-none leading-relaxed text-slate-800 dark:text-slate-200 [&_img]:my-1.5 [&_img]:inline-block [&_img]:max-h-[380px] [&_img]:max-w-full [&_img]:rounded-md [&_img]:object-contain">
                        {!! $s->content !!}
                    </div>

                    {{-- Opsi: tampilan menjodohkan sesuai tampilan siswa (Garis / Matriks Tabel) --}}
                    @if($isJodoh)
                        <div class="mt-2.5 rounded-xl border border-line bg-slate-50/60 p-3 dark:border-slate-700 dark:bg-slate-800/40"
                             x-data="{ viewMode: '{{ $jodohDisplayMode }}' }">
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[0.7rem] font-bold text-slate-600 dark:text-slate-300">
                                        <i class="ri ri-shuffle-line text-primary-600 dark:text-primary-400"></i>
                                        Tampilan Siswa:
                                    </span>
                                    <div class="inline-flex rounded-lg border border-line bg-surface p-0.5 shadow-2xs dark:border-slate-700 dark:bg-slate-800"
                                         role="group" aria-label="Pilih tampilan soal menjodohkan">
                                        <button type="button"
                                                @click="viewMode = 'line'; $nextTick(() => window.drawDetailMatchingLines && window.drawDetailMatchingLines())"
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-0.5 text-[0.68rem] font-semibold transition"
                                                :class="viewMode === 'line'
                                                    ? 'bg-primary-600 text-white shadow-2xs'
                                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'">
                                            <i class="ri ri-list-check-2"></i> List / Garis
                                        </button>
                                        <button type="button"
                                                @click="viewMode = 'table'"
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-0.5 text-[0.68rem] font-semibold transition"
                                                :class="viewMode === 'table'
                                                    ? 'bg-primary-600 text-white shadow-2xs'
                                                    : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'">
                                            <i class="ri ri-table-2"></i> Tabel
                                        </button>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2 py-0.5 text-[0.65rem] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <i class="ri {{ $jodohMatchType === 'one_to_many' ? 'ri-node-tree' : 'ri-arrow-right-line' }} text-primary-600 dark:text-primary-400"></i>
                                    {{ $jodohMatchType === 'one_to_many' ? '1 Pernyataan Multi Jawaban' : '1 Pernyataan 1 Jawaban' }}
                                </span>
                            </div>

                            {{-- Mode 1: List / Tarik Garis (SVG) --}}
                            <div x-show="viewMode === 'line'" class="detail-matching-line-box relative">
                                <svg class="detail-m-svg pointer-events-none absolute inset-0 h-full w-full overflow-visible" aria-hidden="true"></svg>
                                <div class="grid grid-cols-[1fr_52px_1fr] items-start gap-0 sm:grid-cols-[1fr_72px_1fr]">
                                    <div class="space-y-2">
                                        @foreach($jodohKiri as $rIdx => $teksKiri)
                                            @php
                                                $rowColor = $jodohColors[$rIdx % count($jodohColors)];
                                                $kunciRow = $jodohKunciKode[$rIdx] ?? [];
                                                $kunciStr = implode(',', $kunciRow);
                                            @endphp
                                            <div class="relative flex flex-col gap-1.5 rounded-xl border-2 bg-white px-2.5 py-2 shadow-2xs dark:bg-slate-900"
                                                 style="border-color: {{ $kunciRow !== [] ? $rowColor : '#cbd5e1' }}">
                                                <div class="flex items-center gap-2">
                                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-slate-100 text-[0.68rem] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                        {{ $rIdx + 1 }}
                                                    </span>
                                                    <div class="min-w-0 flex-1 text-xs leading-relaxed text-slate-800 dark:text-slate-200 [&>p]:m-0">
                                                        {!! trim(strip_tags((string) $teksKiri)) !== '' ? $teksKiri : '<span class="italic text-slate-400">(pernyataan kosong)</span>' !!}
                                                    </div>
                                                    <span class="detail-m-dot-l h-2.5 w-2.5 shrink-0 rounded-full"
                                                          data-row-idx="{{ $rIdx }}"
                                                          data-color="{{ $rowColor }}"
                                                          data-keys="{{ $kunciStr }}"
                                                          style="background: {{ $kunciRow !== [] ? $rowColor : '#cbd5e1' }}"></span>
                                                </div>
                                                {{-- Chip jawaban benar --}}
                                                @if($kunciRow !== [])
                                                    <div class="flex flex-wrap gap-1 pl-7">
                                                        @foreach($kunciRow as $kodeKunci)
                                                            @php
                                                                $cIdxK = array_search($kodeKunci, array_map(fn ($ci) => $hurufKanan[$ci] ?? (string)($ci+1), array_keys($jodohKanan)));
                                                                $teksKunciPasangan = $cIdxK !== false ? ($jodohKanan[$cIdxK] ?? '') : '';
                                                                $teksKunciPlain = trim(strip_tags((string) $teksKunciPasangan));
                                                            @endphp
                                                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[0.65rem] font-bold text-white"
                                                                  style="background: {{ $rowColor }}">
                                                                {{ $kodeKunci }}{{ $teksKunciPlain !== '' ? ': ' . \Illuminate\Support\Str::limit($teksKunciPlain, 30) : '' }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    <div aria-hidden="true"></div>

                                    <div class="space-y-2">
                                        @foreach($jodohKanan as $cIdx => $teksKanan)
                                            @php
                                                $kode = $hurufKanan[$cIdx] ?? (string) ($cIdx + 1);
                                                $isUsed = isset($jodohUsedCodes[$kode]);
                                                // Cari warna baris yang menghubungkan ke kode ini (untuk one_to_one)
                                                $dotColor = '#059669';
                                                if ($isUsed) {
                                                    foreach ($jodohKunciKode as $rk => $kArr2) {
                                                        if (in_array($kode, $kArr2, true)) {
                                                            $dotColor = $jodohColors[$rk % count($jodohColors)];
                                                            break;
                                                        }
                                                    }
                                                }
                                            @endphp
                                            <div class="flex items-center gap-2 rounded-xl border-2 px-2.5 py-2 shadow-2xs"
                                                 style="{{ $isUsed ? 'border-color:'.$dotColor.';background:'.($dotColor === '#059669' ? '#f0fdf4' : 'color-mix(in srgb,'.$dotColor.' 8%,white)') : 'border-color:#e2e8f0;background:white' }}"
                                                 data-opt-kode="{{ $kode }}">
                                                <span class="detail-m-dot-r h-2.5 w-2.5 shrink-0 rounded-full"
                                                      data-opt-kode="{{ $kode }}"
                                                      style="background: {{ $isUsed ? $dotColor : '#cbd5e1' }}"></span>
                                                <div class="min-w-0 flex-1 text-xs leading-relaxed text-slate-800 [&>p]:m-0">
                                                    {!! trim(strip_tags((string) $teksKanan)) !== '' ? $teksKanan : '<span class="italic text-slate-400">(pilihan kosong)</span>' !!}
                                                </div>
                                                <span class="ml-auto flex h-5 w-5 shrink-0 items-center justify-center rounded-md text-[0.68rem] font-bold"
                                                      style="{{ $isUsed ? 'background:'.$dotColor.';color:white;border-color:'.$dotColor : 'background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1' }}">
                                                    {{ $kode }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Mode 2: Matriks Tabel --}}
                            <div x-show="viewMode === 'table'" x-cloak
                                 class="overflow-x-auto rounded-xl border border-line bg-white dark:border-slate-700 dark:bg-slate-900">
                                <table class="w-full border-collapse text-xs">
                                    <thead>
                                        <tr class="border-b border-line bg-slate-50 dark:border-slate-700 dark:bg-slate-800/80">
                                            <th class="px-3 py-2 text-left text-[0.68rem] font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">Pernyataan</th>
                                            @foreach($jodohKanan as $cIdx => $teksKanan)
                                                @php $kode = $hurufKanan[$cIdx] ?? (string) ($cIdx + 1); @endphp
                                                <th class="min-w-[96px] px-2.5 py-2 text-center text-[0.72rem] font-bold text-slate-700 dark:text-slate-200">
                                                    <span class="mr-1 inline-block rounded bg-emerald-100 px-1.5 py-0.5 text-[0.65rem] font-bold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">{{ $kode }}</span>
                                                    <span class="[&>p]:inline [&>p]:m-0">{!! $teksKanan !!}</span>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200/80 dark:divide-slate-800">
                                        @foreach($jodohKiri as $rIdx => $teksKiri)
                                            @php
                                                $kunciRow = $jodohKunciKode[$rIdx] ?? [];
                                                $rowHasAnswer = $kunciRow !== [];
                                            @endphp
                                            <tr class="{{ $rowHasAnswer ? 'bg-emerald-50/40 dark:bg-emerald-950/10' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/40' }}">
                                                <td class="px-3 py-2 text-slate-800 dark:text-slate-200">
                                                    <div class="flex items-start gap-2">
                                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border {{ $rowHasAnswer ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200' }} text-[0.68rem] font-bold">
                                                            {{ $rIdx + 1 }}
                                                        </span>
                                                        <div class="leading-relaxed [&>p]:m-0">{!! $teksKiri !!}</div>
                                                    </div>
                                                </td>
                                                @foreach($jodohKanan as $cIdx => $teksKanan)
                                                    @php
                                                        $kode = $hurufKanan[$cIdx] ?? (string) ($cIdx + 1);
                                                        $checked = in_array($kode, $kunciRow, true);
                                                    @endphp
                                                    <td class="px-2.5 py-2 text-center {{ $checked ? 'bg-emerald-100/60 dark:bg-emerald-900/20' : '' }}">
                                                        @if($jodohMatchType === 'one_to_many')
                                                            <span class="inline-flex h-5 w-5 items-center justify-center rounded border-2 {{ $checked ? 'border-emerald-600 bg-emerald-500 text-white shadow-sm' : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-800' }}">
                                                                @if($checked)
                                                                    <i class="ri ri-check-line text-[0.7rem] leading-none"></i>
                                                                @endif
                                                            </span>
                                                        @else
                                                            <span class="inline-flex h-5 w-5 items-center justify-center rounded-full border-2 {{ $checked ? 'border-emerald-600 bg-emerald-500 shadow-sm' : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-800' }}">
                                                                @if($checked)
                                                                    <span class="h-2 w-2 rounded-full bg-white"></span>
                                                                @endif
                                                            </span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @elseif($pernyataanBs !== [])
                        <ul class="mt-2 list-none space-y-1.5 p-0">
                            @foreach($pernyataanBs as $satu)
                                <li class="flex items-start gap-1.5 text-[0.85rem]">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-slate-300 bg-slate-50 text-[0.72rem] font-bold text-slate-500">{{ $satu['kode'] }}</span>
                                    <div class="flex-1 text-slate-700">
                                        {!! $satu['teks'] !!}
                                        <x-admin::badge :variant="$satu['kunci'] === 'B' ? 'success' : ($satu['kunci'] === 'S' ? 'danger' : 'warning')" class="ml-1 px-1 py-0 text-[0.65rem] font-bold">
                                            {{ $satu['kunci'] === 'B' ? 'Benar' : ($satu['kunci'] === 'S' ? 'Salah' : 'Belum ditandai') }}
                                        </x-admin::badge>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @elseif(!empty($opsi))
                        <ul class="mt-2 list-none space-y-1.5 p-0">
                            @foreach($opsi as $key => $val)
                            @php
                                $kunciHuruf = collect($kunciList)->map(fn ($v) => strtoupper(trim((string) $v)));
                                $isCorrect = $kunciHuruf->contains(strtoupper((string) $key));
                                // Nilai bersarang tidak pernah boleh tampil sebagai JSON mentah.
                                $isNesting = is_array($val);
                                $teksOpsi = $isNesting
                                    ? implode(', ', collect(\Illuminate\Support\Arr::flatten($val))
                                        ->map(fn ($v) => trim(strip_tags((string) $v)))
                                        ->filter(fn ($v) => $v !== '')
                                        ->values()
                                        ->all())
                                    : (is_scalar($val) ? (string) $val : '');
                                // Jangan tampilkan opsi kosong (mis. opsi E yang sudah dihapus di editor).
                                $punyaMediaOpsi = ! $isNesting && preg_match('/<(img|svg|audio|video)\b/i', $teksOpsi) === 1;
                                if (trim(strip_tags($teksOpsi)) === '' && ! $punyaMediaOpsi) {
                                    continue;
                                }
                            @endphp
                            <li class="flex items-start gap-1.5 text-[0.85rem]">
                                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[0.72rem] font-bold border-slate-300 bg-slate-50 text-slate-500">{{ $key }}</span>
                                <div class="flex-1 text-slate-700">
                                    @if($isNesting)
                                        {{ $teksOpsi !== '' ? $teksOpsi : '(opsi kosong)' }}
                                    @else
                                        {!! $teksOpsi !!}
                                    @endif
                                </div>
                            </li>
                            @endforeach
                        </ul>

                        {{-- Ringkasan kunci jawaban PG / PGK inline --}}
                        @if(!$kunciList->isEmpty())
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <span class="text-[0.68rem] font-semibold text-slate-500 dark:text-slate-400">
                                    <i class="ri ri-key-2-line text-emerald-600"></i>
                                    Kunci:
                                </span>
                                @foreach($kunciList as $k)
                                    <x-admin::badge variant="success" class="px-2 py-0.5 font-mono text-xs font-bold">{{ strtoupper((string) $k) }}</x-admin::badge>
                                @endforeach
                            </div>
                        @endif
                    @else
                        {{-- Isian singkat / esai: tampilkan kunci teks langsung di konten --}}
                        @if(!$kunciList->isEmpty())
                            <div class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50/60 px-3 py-2 dark:border-emerald-800/60 dark:bg-emerald-950/20">
                                <span class="mb-1 block text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-400">
                                    <i class="ri ri-key-2-line"></i> Kunci Jawaban:
                                </span>
                                @foreach($kunciList as $k)
                                    <div class="text-xs leading-relaxed text-slate-700 dark:text-slate-200">{!! $k !!}</div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </td>

                {{-- Bobot & Bloom --}}
                <td class="pt-3 text-center align-top font-semibold text-slate-700">
                    <div>{{ $s->weight ?? 1.0 }}</div>
                    @if($s->bloom_level)
                        <x-admin::badge variant="info" class="mt-1 text-[0.65rem]">{{ strtoupper($s->bloom_level) }}</x-admin::badge>
                    @endif
                </td>

                {{-- Action Buttons --}}
                <td class="pt-3 pr-3 text-center align-top">
                    <div class="inline-flex items-center justify-center gap-1.5">
                        {{-- Tombol Edit ke Editor Soal nomor ini --}}
                        <a href="{{ route('cbt.question_banks.editor', ['id' => $bankId, 'no' => $s->number, 'tab' => $typeTab ?? '1']) }}"
                           class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-2 py-1 text-xs font-semibold text-white no-underline shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
                           title="Buka &amp; Edit Butir Soal Ini">
                            <i class="ri ri-edit-fill"></i>
                        </a>

                        {{-- Tombol Hapus --}}
                        <button type="button"
                                class="inline-flex items-center justify-center rounded-lg bg-rose-600 px-2 py-1 text-xs font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                                @click="hapusSoal({{ $s->id }})" title="Hapus Butir Soal">
                            <i class="ri ri-delete-bin-fill"></i>
                        </button>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="py-8 text-center text-slate-400">
                    <i class="ri ri-file-close-line mb-1 block text-3xl text-slate-300"></i>
                    Belum ada butir soal untuk kategori <strong>{{ $typeTitle }}</strong>.
                    <div class="mt-2">
                        <a href="{{ route('cbt.question_banks.editor', ['id' => $bankId, 'tab' => $typeTab ?? '1']) }}"
                           class="inline-flex items-center gap-1 rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white no-underline shadow-sm transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <i class="ri ri-add-line"></i> Tambah Soal {{ $typeTitle }}
                        </a>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- ── Bilah pilihan butir yang dikirim ke ujian (port cbt_soal.tampilkan) ─── --}}
<div class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-slate-50/90 px-4 py-3 dark:border-slate-800"
     id="tampil-bar-{{ $jenis }}">
    <div class="text-xs text-slate-600 dark:text-slate-300">
        <i class="ri ri-send-plane-line mr-1 text-primary-600 dark:text-primary-400"></i>
        <span id="tampil-count-{{ $jenis }}" class="font-bold text-slate-800 dark:text-slate-100">{{ $tampilSaatIni }}</span>
        dari {{ $tersimpanJenis }} butir
        <span id="tampil-status-{{ $jenis }}" class="{{ $target <= 0 ? 'text-slate-500 dark:text-slate-400' : ($sudahSesuai ? 'font-bold text-emerald-700 dark:text-emerald-400' : 'font-bold text-amber-700 dark:text-amber-400') }}">
            @if($target > 0)
                dikirim ke ujian — kuota {{ $target }}{{ $sudahSesuai ? ' terpenuhi' : ($tampilSaatIni < $target ? ', kurang '.($target - $tampilSaatIni) : ', lebih '.($tampilSaatIni - $target)) }}
            @else
                dikirim ke ujian
            @endif
        </span>
        <span class="text-slate-400 dark:text-slate-500">| butir tanpa tanda tetap tersimpan di bank dan tercetak di kartu soal, tapi tidak muncul di ujian.</span>
    </div>
    <button type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:opacity-60"
            @click="simpanTampil({{ $jenis }}, $event.currentTarget)"
            {{ $terkunci ? 'disabled' : '' }}
            title="{{ $terkunci ? 'Bank dipakai jadwal ujian aktif — pilihan butir dikunci server.' : 'Simpan butir yang dikirim ke ujian untuk jenis ini' }}">
        <i class="ri ri-save-line"></i> Simpan
    </button>
</div>
