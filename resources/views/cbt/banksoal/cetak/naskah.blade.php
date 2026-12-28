<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pratinjau: Naskah Soal - {{ $bank->name ?: $bank->code }}</title>
    @include('cbt.banksoal.cetak._styles')
    <style>
        @page { size: A4 portrait; margin: 15mm 16mm 18mm 16mm; }
        body { font-size: 11pt; }
        .sheet { width: 210mm; min-height: 297mm; padding: 14mm 16mm 18mm 16mm; }
        .doc-title { text-align: center; margin-bottom: 10px; }
        .doc-title h1 { margin: 0; font-size: 12.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
        .doc-title .sub { font-size: 10.5pt; font-weight: 700; margin-top: 2px; }
        .doc-title .kode { font-family: "Courier New", monospace; font-size: 9.5pt; font-weight: 700; margin-top: 2px; color: #1f2937; }
        .meta-table { width: 100%; border-collapse: collapse; border-top: 1px solid #111; border-bottom: 1px solid #111; margin: 8px 0 12px; font-size: 10pt; }
        .meta-table td { padding: 3px 6px; vertical-align: top; }
        .meta-label { width: 18%; font-weight: 700; white-space: nowrap; }
        .meta-colon { width: 2%; }
        .meta-val { width: 30%; }
        .petunjuk-box {
            border: 1px dashed #374151; background: #fafafa;
            padding: 8px 12px; margin: 10px 0 14px; font-size: 9.5pt; border-radius: 2px;
        }
        .petunjuk-box strong { display: block; margin-bottom: 4px; text-transform: uppercase; font-size: 9.5pt; }
        .petunjuk-box ol { margin: 0; padding-left: 18px; }
        .petunjuk-box li { margin-bottom: 1.5px; }
        .section-heading {
            font-size: 10.5pt; font-weight: 700; text-transform: uppercase;
            border-bottom: 1.5px solid #111; padding-bottom: 3px; margin: 16px 0 10px;
            page-break-after: avoid;
        }
        .q-item { display: flex; gap: 10px; margin-bottom: 13px; break-inside: avoid; page-break-inside: avoid; }
        .q-num { width: 24px; flex-shrink: 0; font-weight: 700; text-align: right; }
        .q-body { flex: 1; min-width: 0; }
        .q-stimulus {
            border-left: 2.5px solid #374151; padding: 5px 10px; margin: 0 0 6px;
            font-style: italic; background: #f8fafc;
        }
        .q-stimulus svg, .q-stimulus img, .q-content img, .q-content svg { max-width: 100%; height: auto; display: block; margin: 6px auto; }
        .q-stimulus table, .q-content table { border-collapse: collapse; width: 100%; margin: 6px 0; font-style: normal; }
        .q-stimulus table th, .q-stimulus table td, .q-content table th, .q-content table td { border: 1px solid #374151; padding: 4px 6px; font-size: 9.5pt; }
        .q-content p { margin: 0 0 5px; }
        .q-opts { list-style: none; margin: 4px 0 0; padding-left: 16px; }
        .q-opts li { display: flex; gap: 6px; margin-bottom: 3px; align-items: flex-start; }
        .q-opt-letter { font-weight: 700; min-width: 18px; flex-shrink: 0; }
        .bs-table, .match-table { width: 100%; border-collapse: collapse; margin-top: 6px; font-size: 9.5pt; }
        .bs-table th, .bs-table td, .match-table th, .match-table td { border: 1px solid #374151; padding: 4px 8px; }
        .bs-table th, .match-table th { background: #f3f4f6; font-weight: 700; text-align: center; }
        .essay-lines { margin-top: 8px; }
        .essay-line { border-bottom: 1px dotted #9ca3af; height: 22px; }
        .closing { text-align: center; font-weight: 700; font-style: italic; margin-top: 24px; font-size: 10.5pt; letter-spacing: .02em; }
    </style>
</head>
<body>
    @include('cbt.banksoal.cetak._toolbar', [
        'embed' => $embed,
        'judulPreview' => 'Pratinjau: Naskah Soal - ' . ($bank->name ?: $bank->code),
        'urlTabBaru' => route('cbt.question_banks.cetak_naskah', $bank->id),
        'orientasi' => 'A4 Portrait',
        'aktifDoc' => 'naskah',
        'jumlahButir' => $questions->count(),
    ])

    <div class="preview-stage" id="cbtPreviewStage">
        <div class="sheet">
            @include('cbt.banksoal.cetak._kop')

            <div class="doc-title">
                <h1>NASKAH SOAL {{ $bank->examType?->code ?: ($bank->examType?->name ?: 'UJIAN') }}</h1>
                <div class="sub">TAHUN AJARAN {{ $periode }}</div>
                <div class="kode">[ KODE NASKAH: {{ $bank->code }} ]</div>
            </div>

            <table class="meta-table">
                <tr>
                    <td class="meta-label">Mata Pelajaran</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $bank->subject?->name ?? '—' }}</td>
                    <td class="meta-label">Hari, Tanggal</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $tanggalUjian }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Tingkat / Kelas</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">Kelas {{ $bank->level ?? 'Semua' }}</td>
                    <td class="meta-label">Alokasi Waktu</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $durasiMenit }} Menit</td>
                </tr>
                <tr>
                    <td class="meta-label">Program / Jurusan</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $bank->jurusan ?: 'Semua Program' }}</td>
                    <td class="meta-label">Guru Pengampu</td>
                    <td class="meta-colon">:</td>
                    <td class="meta-val">{{ $bank->teacher?->name ?? '—' }}</td>
                </tr>
            </table>

            <div class="petunjuk-box">
                <strong>Petunjuk Umum:</strong>
                <ol>
                    <li>Periksa dan bacalah lembar soal dengan teliti sebelum Anda menjawabnya.</li>
                    <li>Tuliskan identitas Anda (Nama, Kelas, Nomor Peserta) pada lembar jawaban yang tersedia.</li>
                    <li>Laporkan kepada pengawas ujian jika terdapat tulisan yang kurang jelas, rusak, atau jumlah soal kurang.</li>
                    <li>Dahulukan menjawab soal-soal yang Anda anggap mudah.</li>
                    <li>Periksalah kembali seluruh pekerjaan Anda sebelum diserahkan kepada pengawas ujian.</li>
                </ol>
            </div>

            @php
                $bagianList = [
                    'pg' => ['judul' => 'PILIHAN GANDA (PILIHLAH SALAH SATU JAWABAN YANG PALING TEPAT!)'],
                    'pgk' => ['judul' => 'PILIHAN GANDA KOMPLEKS (PILIH LEBIH DARI SATU ATAU TENTUKAN BENAR / SALAH!)'],
                    'jodohkan' => ['judul' => 'MENJODOHKAN (PASANGKAN PERNYATAAN DENGAN JAWABAN YANG TEPAT!)'],
                    'isian' => ['judul' => 'ISIAN SINGKAT (JAWABLAH DENGAN SINGKAT DAN TEPAT!)'],
                    'esai' => ['judul' => 'URAIAN (JAWABLAH PERTANYAAN BERIKUT DENGAN JELAS DAN LENGKAP!)'],
                ];
                $hurufBagian = ['A', 'B', 'C', 'D', 'E'];
                $idxBagian = 0;
                $noCetak = 1;
            @endphp

            @foreach ($bagianList as $key => $info)
                @php $list = $grouped[$key] ?? collect(); @endphp
                @if ($list->isNotEmpty())
                    <div class="section-heading">{{ $hurufBagian[$idxBagian++] ?? '' }}. {{ $info['judul'] }}</div>

                    @foreach ($list as $q)
                        @php
                            $stim = trim((string) ($q->stimulus ?? ''));
                            $opsi = is_array($q->options) ? $q->options : [];
                            $isBs = $q->adalahBenarSalah();
                            $pernyataanBs = $isBs ? $q->pernyataanBenarSalah() : [];
                            $pasangan = $key === 'jodohkan' ? $q->pasanganMenjodohkan() : ['left' => [], 'right' => []];
                        @endphp
                        <div class="q-item">
                            <div class="q-num">{{ $noCetak++ }}.</div>
                            <div class="q-body">
                                @if ($stim !== '')
                                    <div class="q-stimulus">{!! $stim !!}</div>
                                @endif
                                <div class="q-content">{!! $q->content !!}</div>

                                @if ($key === 'pg' || ($key === 'pgk' && ! $isBs))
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
                                    <table class="bs-table">
                                        <thead>
                                            <tr>
                                                <th style="width:8%">No</th>
                                                <th>Pernyataan</th>
                                                <th style="width:14%">Benar</th>
                                                <th style="width:14%">Salah</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($pernyataanBs as $p)
                                                <tr>
                                                    <td style="text-align:center">{{ $p['kode'] }}</td>
                                                    <td>{!! $p['teks'] !!}</td>
                                                    <td style="text-align:center">&#9744;</td>
                                                    <td style="text-align:center">&#9744;</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @elseif ($key === 'jodohkan' && ! empty($pasangan['left']))
                                    <table class="match-table">
                                        <thead>
                                            <tr>
                                                <th style="width:8%">No</th>
                                                <th style="width:46%">Premis / Pernyataan</th>
                                                <th style="width:46%">Pilihan Pasangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach (range(0, max(count($pasangan['left']), count($pasangan['right'])) - 1) as $pi)
                                                <tr>
                                                    <td style="text-align:center">{{ $pi + 1 }}</td>
                                                    <td>{!! $pasangan['left'][$pi] ?? '' !!}</td>
                                                    <td>{!! $pasangan['right'][$pi] ?? '' !!}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @elseif ($key === 'isian')
                                    <div style="margin-top:6px; font-style:italic; color:#374151;">Jawaban: ................................................................</div>
                                @elseif ($key === 'esai')
                                    <div class="essay-lines">
                                        <div class="essay-line"></div>
                                        <div class="essay-line"></div>
                                        <div class="essay-line"></div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif
            @endforeach

            @if ($questions->isEmpty())
                <p style="text-align:center; padding:48px 0; color:#6b7280; font-family:system-ui,sans-serif;">
                    Belum ada butir soal pada bank soal ini.
                </p>
            @else
                <div class="closing">--=== Selamat Mengerjakan &amp; Semoga Sukses ===--</div>
            @endif
        </div>
    </div>
</body>
</html>
