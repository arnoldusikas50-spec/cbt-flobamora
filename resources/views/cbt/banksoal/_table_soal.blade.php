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
                <th class="w-[140px] text-center">Kunci Jawaban</th>
                <th class="w-[100px] text-center">Bobot / Bloom</th>
                <th class="w-[90px] pr-3 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="draggable-tbody divide-y divide-line dark:divide-slate-800" data-bank-id="{{ $bankId }}">
            @forelse($soals as $s)
            @php
                $opsi = is_array($s->options) ? $s->options : [];

                // Pasangan menjodohkan dibaca lewat model: butir impor lama hanya punya
                // matriks jawaban, tanpa opsi left/right.
                $pasangan = $s->question_type === \App\Enums\QuestionType::MATCHING
                    ? $s->pasanganMenjodohkan()
                    : ['left' => [], 'right' => []];

                $pasanganKiri = array_values(array_filter(
                    $pasangan['left'],
                    fn ($v) => $isiTeks($v) !== ''
                ));
                $pasanganKanan = array_values(array_filter(
                    $pasangan['right'],
                    fn ($v) => $isiTeks($v) !== ''
                ));
                $isJodoh = $pasanganKiri !== [] || $pasanganKanan !== [];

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

                    {{-- Question Content --}}
                    <div class="prose prose-sm dark:prose-invert mb-2 max-w-none leading-relaxed text-slate-800 dark:text-slate-200 [&_img]:my-1.5 [&_img]:inline-block [&_img]:max-h-[380px] [&_img]:max-w-full [&_img]:rounded-md [&_img]:object-contain">
                        {!! $s->content !!}
                    </div>

                    {{-- Opsi: pasangan kiri-kanan untuk menjodohkan --}}
                    @if($isJodoh)
                        <div class="mt-2">
                            <span class="mb-1 block text-[0.7rem] font-bold text-slate-500">
                                <i class="ri ri-shuffle-line text-primary"></i> Pasangan Menjodohkan:
                            </span>
                            <div class="matching-pair-list grid grid-cols-1 gap-2 lg:grid-cols-2">
                                @for($i = 0; $i < max(count($pasanganKiri), count($pasanganKanan)); $i++)
                                    <div class="flex items-start gap-2 py-0.5">
                                        <span class="inline-flex shrink-0 items-center justify-center rounded-md border border-slate-300 bg-slate-200 px-1.5 text-[0.7rem] font-bold text-slate-700">{{ $i + 1 }}</span>
                                        <div class="flex-1 text-slate-700">
                                            <div>{!! $isiTeks($pasanganKiri[$i] ?? '') !== '' ? e($isiTeks($pasanganKiri[$i])) : '<span class="text-slate-400 italic">(kiri kosong)</span>' !!}</div>
                                            @if($isiTeks($pasanganKanan[$i] ?? '') !== '')
                                                <div class="mt-0.5 text-slate-500">
                                                    <i class="ri ri-arrow-left-right-line text-primary"></i>
                                                    <strong class="text-slate-700">{{ $hurufKanan[$i] ?? '?' }}.</strong>
                                                    {{ $isiTeks($pasanganKanan[$i]) }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endfor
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
                            @endphp
                            <li class="flex items-start gap-1.5 text-[0.85rem] {{ $isCorrect ? 'option-correct rounded-md border border-emerald-300 bg-emerald-100 px-2 py-1' : '' }}">
                                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[0.72rem] font-bold {{ $isCorrect ? 'border-emerald-700 bg-emerald-500 text-white' : 'border-slate-300 bg-slate-50 text-slate-500' }}">{{ $key }}</span>
                                <div class="flex-1 text-slate-700">
                                    @if($isNesting)
                                        {{ $teksOpsi !== '' ? $teksOpsi : '(opsi kosong)' }}
                                    @else
                                        {!! $teksOpsi !!}
                                    @endif
                                    @if($isCorrect)
                                        <x-admin::badge variant="success" class="ml-1 px-1 py-0 text-[0.65rem] font-bold">Kunci Benar</x-admin::badge>
                                    @endif
                                </div>
                            </li>
                            @endforeach
                        </ul>
                    @endif
                </td>

                {{-- Kunci Jawaban Column --}}
                <td class="pt-3 text-center align-top">
                    @if($isJodoh)
                        <x-admin::badge variant="info" class="text-xs font-bold" title="Kunci menjodohkan = pasangan kiri-kanan di atas">
                            {{ count($pasanganKiri) }} pasangan
                        </x-admin::badge>
                    @elseif($isBenarSalah)
                        @php
                            $belum = collect($pernyataanBs)->whereNull('kunci');
                            $belumDitandai = $belum->pluck('kode')->implode(', ');
                        @endphp
                        <x-admin::badge variant="info" class="text-xs font-bold"
                              title="{{ $belumDitandai !== '' ? 'Belum ditandai: '.$belumDitandai : 'Semua pernyataan ditandai' }}">
                            {{ count($pernyataanBs) - $belum->count() }}/{{ count($pernyataanBs) }} ditandai
                        </x-admin::badge>
                        @if($belumDitandai !== '')
                            <div class="mt-1 text-[0.68rem] text-rose-600">Belum: {{ $belumDitandai }}</div>
                        @endif
                    @elseif($kunciList->isEmpty())
                        <span class="text-slate-400 text-xs italic">-</span>
                    @else
                        @foreach($kunciList as $kunciTeks)
                            @if(strlen($kunciTeks) <= 3)
                                <x-admin::badge variant="success" class="mb-1 px-2.5 font-mono text-xs font-bold">{{ $kunciTeks }}</x-admin::badge>
                            @else
                                <div class="mb-1 text-[0.72rem] font-semibold leading-snug text-slate-700" title="{{ $kunciTeks }}">
                                    {{ Str::limit($kunciTeks, 60, '…') }}
                                </div>
                            @endif
                        @endforeach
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
                <td colspan="6" class="py-8 text-center text-slate-400">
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
