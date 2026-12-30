<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Survei - {{ $schedule->title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        h2 { font-size: 12px; margin: 16px 0 6px 0; color: #065f46; border-bottom: 1px solid #d1fae5; padding-bottom: 4px; }
        .meta { color: #64748b; font-size: 9px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; text-align: left; }
        .center { text-align: center; }
        .kpi { display: table; width: 100%; margin-bottom: 10px; }
        .kpi-cell { display: table-cell; width: 25%; border: 1px solid #cbd5e1; padding: 6px; background: #f8fafc; }
        .kpi-val { font-size: 13px; font-weight: bold; margin-top: 2px; }
        .note { font-size: 8.5px; color: #64748b; margin-top: 8px; }
    </style>
</head>
<body>
    <h1>Laporan Hasil Survei Karakter &amp; Sulingjar</h1>
    <div class="meta">
        {{ $app->namaSekolah() ?? 'Sekolah' }} &bull;
        Jadwal: <strong>{{ $schedule->title }}</strong> &bull;
        Cakupan: <strong>{{ $selectedClassroom ? $selectedClassroom->name : 'Semua Kelas / Sekolah' }}</strong> &bull;
        Dicetak: {{ now()->format('d/m/Y H:i') }}
    </div>

    @foreach ($laporan as $rep)
        <h2>{{ $rep['bank']['code'] }} — {{ $rep['bank']['label'] }}</h2>

        <div class="kpi">
            <div class="kpi-cell">
                <div>Responden</div>
                <div class="kpi-val">{{ $rep['total_responden'] }} / {{ $rep['total_peserta'] }}</div>
            </div>
            <div class="kpi-cell">
                <div>Partisipasi</div>
                <div class="kpi-val">{{ number_format($rep['partisipasi_persen'], 1) }}%</div>
            </div>
            <div class="kpi-cell">
                <div>Rata-rata Indeks</div>
                <div class="kpi-val">{{ $rep['total_responden'] > 0 ? number_format($rep['rata_keseluruhan'], 2) : '-' }} / 4.00</div>
            </div>
            <div class="kpi-cell">
                <div>Kategori Profil</div>
                <div class="kpi-val">{{ $rep['total_responden'] > 0 ? $rep['kategori_keseluruhan']['label'] : 'Belum Ada Data' }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 35%;">Dimensi / Aspek</th>
                    <th class="center" style="width: 12%;">Butir</th>
                    <th class="center" style="width: 15%;">Indeks (1–4)</th>
                    <th style="width: 38%;">Kategori Deskriptif</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rep['dimensi'] as $dim)
                    <tr>
                        <td>{{ $dim['nama'] }}</td>
                        <td class="center">{{ $dim['jumlah_butir'] }}</td>
                        <td class="center"><strong>{{ $dim['jumlah_jawaban'] > 0 ? number_format($dim['rata_rata'], 2) : '-' }}</strong></td>
                        <td>{{ $dim['jumlah_jawaban'] > 0 ? $dim['kategori']['label'] : 'Belum ada jawaban' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table style="margin-top: 10px;">
            <thead>
                <tr>
                    <th class="center" style="width: 6%;">No</th>
                    <th style="width: 22%;">Dimensi</th>
                    <th style="width: 38%;">Pernyataan</th>
                    <th class="center" style="width: 9%;">Indeks</th>
                    <th style="width: 25%;">Distribusi Jawaban</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rep['butir'] as $b)
                    <tr>
                        <td class="center">{{ $b['number'] }}</td>
                        <td>{{ $b['dimensi_label'] }} {{ $b['arah'] === 'negatif' ? '(Reverse)' : '' }}</td>
                        <td>{{ strip_tags($b['content']) }}</td>
                        <td class="center">
                            @if (!empty($b['is_ya_tidak']))
                                <strong>{{ $b['total_jawaban'] > 0 ? number_format($b['persen_ya'], 1) . '% Ya' : '-' }}</strong>
                            @else
                                <strong>{{ $b['total_jawaban'] > 0 ? number_format($b['rata_rata'], 2) : '-' }}</strong>
                            @endif
                        </td>
                        <td>
                            @foreach ($b['opsi'] as $op)
                                <div>{{ $op['label'] }}: {{ $op['persen'] }}% ({{ $op['jumlah'] }})</div>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <p class="note">
        Catatan: Hasil survei bersifat pemetaan reflektif dan evaluasi iklim lingkungan belajar, bukan penentuan nilai kelulusan atau KKM siswa.
    </p>
</body>
</html>
