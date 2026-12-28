<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pratinjau: Kartu Soal - {{ $bank->name ?: $bank->code }}</title>
    @include('cbt.banksoal.cetak._styles')
    <style>
        @page { size: A4 portrait; margin: 14mm 15mm 16mm 15mm; }
        body { font-size: 9.5pt; }
        .sheet { width: 210mm; min-height: 297mm; padding: 13mm 15mm 15mm 15mm; }
        .doc-title { text-align: center; margin-bottom: 14px; }
        .doc-title h1 { margin: 0; font-size: 11.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        .doc-title .sub { font-size: 9.5pt; font-style: italic; color: #374151; margin-top: 2px; }
        .kartu-box {
            border: 1.5px solid #111; margin-bottom: 18px;
            break-inside: avoid; page-break-inside: avoid;
            background: #fff;
        }
        .kartu-head {
            text-align: center; border-bottom: 1.5px solid #111;
            padding: 7px 10px; background: #f3f4f6;
        }
        .kartu-head .title { font-size: 10.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        .kartu-head .subtitle { font-size: 8.8pt; font-weight: 700; color: #374151; margin-top: 1px; }
        .meta-grid { width: 100%; border-collapse: collapse; font-size: 9pt; }
        .meta-grid td { border: 1px solid #111; padding: 4px 7px; vertical-align: top; }
        .meta-grid .lbl { font-weight: 700; width: 21%; background: #f8fafc; }
        .meta-grid .val { width: 29%; }
        .rumusan { padding: 9px 11px; border-bottom: 1.5px solid #111; font-size: 9.5pt; }
        .rumusan-label { font-weight: 700; text-transform: uppercase; font-size: 8.8pt; margin-bottom: 6px; letter-spacing: .02em; }
        .q-stimulus {
            border-left: 2.5px solid #374151; padding: 5px 10px; margin: 0 0 6px;
            font-style: italic; background: #f8fafc;
        }
        .q-stimulus svg, .q-stimulus img, .rumusan img, .rumusan svg { max-width: 100%; height: auto; max-height: 220px; display: block; margin: 6px auto; }
        .q-stimulus table, .rumusan table { border-collapse: collapse; width: 100%; margin: 6px 0; font-style: normal; }
        .q-stimulus table th, .q-stimulus table td, .rumusan table th, .rumusan table td { border: 1px solid #374151; padding: 3px 6px; font-size: 8.8pt; }
        .q-opts { list-style: none; margin: 5px 0 0; padding-left: 14px; }
        .q-opts li { display: flex; gap: 6px; margin-bottom: 2.5px; }
        .q-opt-letter { font-weight: 700; min-width: 16px; flex-shrink: 0; }
        .kartu-foot { padding: 7px 11px; font-size: 9pt; background: #fafafa; }
        .kartu-foot-row { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 4px; flex-wrap: wrap; }
        .pembahasan-label { font-weight: 700; font-size: 8.5pt; color: #374151; margin-top: 2px; }
        .pembahasan-text { font-size: 8.5pt; color: #374151; }
    </style>
</head>
<body>
    @include('cbt.banksoal.cetak._toolbar', [
        'embed' => $embed,
        'judulPreview' => 'Pratinjau: Kartu Soal - ' . ($bank->name ?: $bank->code),
        'urlTabBaru' => route('cbt.question_banks.cetak_kartu_soal', $bank->id),
        'orientasi' => 'A4 Portrait',
        'aktifDoc' => 'kartu_soal',
        'jumlahButir' => count($rows),
    ])

    <div class="preview-stage" id="cbtPreviewStage">
        <div class="sheet">
            @include('cbt.banksoal.cetak._kop')

            <div class="doc-title">
                <h1>KARTU TELAAH SOAL ASESMEN (STANDAR AKREDITASI)</h1>
                <div class="sub">{{ $bank->name ?: $bank->code }} — Tahun Pelajaran {{ $periode }}</div>
            </div>

            @forelse ($rows as $row)
                @php
                    $q = $row['question'];
                    $stim = trim((string) ($q?->stimulus ?? ''));
                    $opsi = is_array($q?->options) ? $q->options : [];
                    $isBs = $q?->adalahBenarSalah() ?? false;
                    $pernyataanBs = $isBs ? $q->pernyataanBenarSalah() : [];
                    $kunciLabel = '—';
                    if ($q) {
                        if ($isBs && $pernyataanBs !== []) {
                            $kunciLabel = collect($pernyataanBs)
                                ->map(fn ($p) => $p['kode'] . '=' . ($p['kunci'] === 'B' ? 'Benar' : ($p['kunci'] === 'S' ? 'Salah' : '—')))
                                ->implode(', ');
                        } elseif ($row['tipe'] === 'jodohkan') {
                            $pas = $q->pasanganMenjodohkan();
                            $kunciLabel = collect($pas['left'] ?? [])
                                ->map(fn ($l, $i) => strip_tags($l) . ' → ' . strip_tags($pas['right'][$i] ?? ''))
                                ->implode('; ');
                        } else {
                            $kunciLabel = collect(\Illuminate\Support\Arr::flatten((array) ($q->answer_key ?? [])))
                                ->map(fn ($v) => trim(strip_tags((string) $v)))
                                ->filter()
                                ->implode(', ');
                        }
                    }
                @endphp
                <div class="kartu-box">
                    <div class="kartu-head">
                        <div class="title">KARTU SOAL NOMOR {{ $row['nomor_soal'] }} [{{ $bank->code }}]</div>
                        <div class="subtitle">Bentuk Soal: {{ $row['bentuk_label'] }} &bull; Bobot: {{ $row['bobot'] }}</div>
                    </div>
                    <table class="meta-grid">
                        <tr>
                            <td class="lbl">Mata Pelajaran</td>
                            <td class="val">{{ $bank->subject?->name ?? '—' }}</td>
                            <td class="lbl">Penyusun Soal</td>
                            <td class="val">{{ $bank->teacher?->name ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Kelas / Semester</td>
                            <td class="val">Kelas {{ $bank->level ?? 'Semua' }} / {{ $bank->academicSemester?->semester ?? '—' }}</td>
                            <td class="lbl">Tahun Pelajaran</td>
                            <td class="val">{{ $periode }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Capaian Pembelajaran (CP)</td>
                            <td colspan="3">{{ $row['cp'] }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Tujuan Pembelajaran (TP)</td>
                            <td colspan="3">{{ $row['tp'] }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Lingkup Materi</td>
                            <td class="val">{{ $row['lingkup_materi'] }}</td>
                            <td class="lbl">Level Kognitif</td>
                            <td class="val">{{ $row['level'] }}</td>
                        </tr>
                        <tr>
                            <td class="lbl">Indikator Soal</td>
                            <td colspan="3">{{ $row['indikator'] }}</td>
                        </tr>
                    </table>

                    <div class="rumusan">
                        <div class="rumusan-label">Rumusan Butir Soal:</div>
                        @if ($stim !== '')
                            <div class="q-stimulus">{!! $stim !!}</div>
                        @endif
                        <div>{!! $q?->content ?? '<p style="color:#6b7280;">Belum ada rumusan butir soal.</p>' !!}</div>

                        @if (in_array($row['tipe'], ['pg', 'pgk'], true) && ! empty($opsi))
                            <ul class="q-opts">
                                @foreach ($opsi as $huruf => $teksOpsi)
                                    @php
                                        $raw = is_scalar($teksOpsi) ? (string) $teksOpsi : '';
                                        $hasMedia = preg_match('/<(img|svg)\b/i', $raw) === 1;
                                    @endphp
                                    @if (trim(strip_tags($raw)) !== '' || $hasMedia)
                                        <li>
                                            <span class="q-opt-letter">{{ $huruf }}.</span>
                                            <div>{!! $raw !!}</div>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @elseif ($isBs && $pernyataanBs !== [])
                            <ul class="q-opts">
                                @foreach ($pernyataanBs as $p)
                                    <li>
                                        <span class="q-opt-letter">{{ $p['kode'] }}.</span>
                                        <div>{!! $p['teks'] !!}</div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="kartu-foot">
                        <div class="kartu-foot-row">
                            <div><strong>Kunci Jawaban:</strong> &nbsp; {{ $kunciLabel !== '' ? $kunciLabel : '—' }}</div>
                            <div><strong>Buku Sumber:</strong> &nbsp; Buku Siswa / Modul Kemdikbudristek</div>
                        </div>
                        @if ($row['pembahasan'] !== '')
                            <div class="pembahasan-label">Pedoman Penskoran / Pembahasan:</div>
                            <div class="pembahasan-text">{!! $row['pembahasan'] !!}</div>
                        @endif
                    </div>
                </div>
            @empty
                <p style="text-align:center; padding:48px 0; color:#6b7280; font-family:system-ui,sans-serif;">
                    Belum ada kartu soal pada bank soal ini.
                </p>
            @endforelse
        </div>
    </div>
</body>
</html>
