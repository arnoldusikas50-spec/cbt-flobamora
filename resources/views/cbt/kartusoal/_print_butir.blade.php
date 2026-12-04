@php
    /** @var \App\Models\Question|null $soal */
    $soal = $soal ?? null;
    $pembahasan = $pembahasan ?? null;
    $tipe = $soal?->question_type?->value ?? 'pg';
    $opsi = is_array($soal?->options) ? $soal->options : [];
    $kunciRaw = $soal?->answer_key ?? [];
    $kunciArr = [];
    // Kunci matriks (menjodohkan) dan peta huruf (benar/salah) dirender per bentuknya;
    // hanya nilai skalar yang boleh dijadikan baris teks — (string) atas array melelehkan halaman.
    foreach (is_array($kunciRaw) ? array_values($kunciRaw) : [$kunciRaw] as $satuan) {
        if (is_array($satuan)) {
            continue;
        }
        $nilai = trim((string) $satuan);
        if ($nilai !== '') {
            $kunciArr[] = $nilai;
        }
    }
    // Hanya huruf opsi (A–E) yang dinaikkan; kunci isian berupa frasa harus tercetak apa adanya.
    $kunciTeks = implode(', ', array_map(
        fn ($nilai) => preg_match('/^[a-e]$/i', $nilai) === 1 ? strtoupper($nilai) : $nilai,
        $kunciArr
    ));
    $kunciMentah = implode("\n", $kunciArr);
    $kunciStyle = 'margin-top:12px; padding:4px 8px; background:#f0f9ff; border-left:3px solid #0ea5e9; font-size:10pt;';
@endphp

@if ($soal && trim(strip_tags((string) $soal->content)) !== '')
    @php
        $effectiveStimulus = trim(strip_tags((string) ($soal->stimulus ?: $soal->parent?->stimulus))) !== ''
            ? ($soal->stimulus ?: $soal->parent?->stimulus)
            : '';
    @endphp
    @if ($effectiveStimulus !== '')
        <div style="margin-bottom:8px; padding:6px 8px; background:#f8fafc; border-left:3px solid #64748b; font-size:10pt;">
            <strong>Stimulus{{ $soal->parent ? ' (Grup Soal No. ' . $soal->parent->number . ')' : '' }}:</strong>
            {!! $effectiveStimulus !!}
        </div>
    @endif
    @if (!empty($soal->audio_file))
        <div style="font-size:9pt; color:#555; margin-bottom:6px;">
            &#127911; Audio stimulus: <?= e(basename((string) $soal->audio_file)) ?>
        </div>
    @endif

    <div class="soal-content" style="line-height:1.6;">
        {!! $soal->content !!}
    </div>

    @if ($tipe === 'pgkk')
        @php $pernyataan = $soal->pernyataanBenarSalah(); @endphp
        @if ($pernyataan !== [])
            <table class="bordered-table" style="width:100%; margin-top:8px; font-size:9pt;">
                <tr>
                    <th width="8%" style="border:1px solid #000; padding:3px 6px; background:#e8e8e8;">No</th>
                    <th style="border:1px solid #000; padding:3px 6px; background:#e8e8e8;">Pernyataan</th>
                    <th width="18%" style="border:1px solid #000; padding:3px 6px; background:#e8e8e8;">Kunci</th>
                </tr>
                @foreach ($pernyataan as $satu)
                    <tr>
                        <td style="border:1px solid #000; padding:3px 6px; text-align:center;"><?= e($satu['kode']) ?></td>
                        <td style="border:1px solid #000; padding:3px 6px;">{!! $satu['teks'] !!}</td>
                        <td style="border:1px solid #000; padding:3px 6px; text-align:center; font-weight:bold;">
                            @if ($satu['kunci'] === null)
                                <em style="color:#999; font-weight:normal;">belum diisi</em>
                            @else
                                <?= $satu['kunci'] === 'B' ? 'Benar' : 'Salah' ?>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    @elseif (in_array($tipe, ['pg', 'pgk'], true) && $opsi !== [])
        <div style="margin-top:10px; margin-left:10px;">
            @foreach ($opsi as $optKey => $optVal)
                @php
                    $optStr = is_string($optVal) ? $optVal : (string) json_encode($optVal);
                    $optLabel = is_int($optKey) ? '—' : strtoupper((string) $optKey) . '.';
                @endphp
                @if (trim(strip_tags($optStr)) === '')
                    @continue
                @endif
                <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:3px; border:none;">
                    <tr>
                        <td width="25px" style="vertical-align:top; border:none;"><strong><?= e($optLabel) ?></strong></td>
                        <td style="vertical-align:top; border:none;">{!! $optStr !!}</td>
                    </tr>
                </table>
            @endforeach
        </div>
    @elseif ($tipe === 'jodohkan')
        {{-- Dibaca lewat layanan yang sama dengan editor & penilai: butir yang hanya punya
             matriks jawaban (impor lama) tetap tampil pasangannya. --}}
        @php $pasangan = $soal->pasanganMenjodohkan(); @endphp
        @if ($pasangan['left'] !== [] || $pasangan['right'] !== [])
            <table class="bordered-table" style="width:100%; margin-top:8px; font-size:9pt;">
                <tr>
                    <th style="border:1px solid #000; padding:3px 6px; background:#e8e8e8;">Pernyataan</th>
                    <th style="border:1px solid #000; padding:3px 6px; background:#e8e8e8;">Kunci Pasangan</th>
                </tr>
                @for ($ri = 0; $ri < max(count($pasangan['left']), count($pasangan['right'])); $ri++)
                    <tr>
                        <td style="border:1px solid #000; padding:3px 6px;"><?= e((string) ($pasangan['left'][$ri] ?? '')) ?></td>
                        <td style="border:1px solid #000; padding:3px 6px;"><?= e((string) ($pasangan['right'][$ri] ?? '')) ?></td>
                    </tr>
                @endfor
            </table>
        @endif
    @endif

    @if ($tipe === 'jodohkan')
        <div style="<?= $kunciStyle ?>"><strong>Kunci:</strong> pasangan tiap baris terlihat pada tabel di atas</div>
    @elseif ($tipe === 'pgkk')
        <div style="<?= $kunciStyle ?>"><strong>Kunci:</strong> tiap pernyataan terlihat pada kolom Kunci tabel di atas</div>
    @elseif ($tipe === 'esai')
        <div style="<?= $kunciStyle ?>">
            <strong>Rubrik / Kunci:</strong>
            {!! $kunciMentah !== '' ? nl2br(e($kunciMentah)) : '<em>Tidak ada</em>' !!}
        </div>
    @elseif ($kunciTeks !== '')
        <div style="<?= $kunciStyle ?>"><strong>Kunci Jawaban:</strong> <?= e($kunciTeks) ?></div>
    @else
        <div style="<?= $kunciStyle ?>"><strong>Kunci:</strong> <em>Tersimpan dalam sistem</em></div>
    @endif

    @if (!empty($pembahasan) && trim(strip_tags((string) $pembahasan)) !== '')
        <div style="margin-top:8px; padding:4px 8px; background:#f8fafc; border-left:3px solid #94a3b8; font-size:9.5pt;">
            <strong>Pembahasan:</strong>
            {!! $pembahasan !!}
        </div>
    @endif
@else
    <div style="padding:20px; text-align:center; color:#999; border:1px dashed #ddd; border-radius:4px; margin-top:10px;">
        <p style="font-style:italic; margin:0;">[ Ruang Butir Soal ]</p>
        <p style="font-size:9pt; margin:5px 0 0 0;"><em>Butir soal belum tersedia</em></p>
    </div>
@endif
