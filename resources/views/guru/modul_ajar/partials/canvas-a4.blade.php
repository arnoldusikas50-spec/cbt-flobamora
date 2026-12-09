@php
    $bagian = (array) ($modul->bagian ?? []);
    $ident = (array) ($bagian['identifikasi'] ?? []);
    $desain = (array) ($bagian['desain'] ?? []);
    $refleksi = (array) ($bagian['refleksi'] ?? []);
    $glosarium = (array) ($bagian['glosarium'] ?? []);

    $lampDiagnostik = $modul->lampiran->firstWhere('jenis', 'diagnostik')?->isi ?? [];
    $lampRubrik = $modul->lampiran->firstWhere('jenis', 'rubrik')?->isi ?? [];
    $lampSoal = $modul->lampiran->firstWhere('jenis', 'soal_sumatif')?->isi ?? [];
    $lampMedia = $modul->lampiran->firstWhere('jenis', 'media')?->isi ?? [];

    $kar = (array) ($ident['karakteristik'] ?? []);
    $dimensi = (array) ($ident['dimensi'] ?? []);

    $appSetting = \App\Models\AppSetting::instance();
    $namaSekolah = $sekolah?->name ?: ($appSetting->namaSekolah() ?: '-');
    $kepalaSekolah = $sekolah?->headmaster_name ?: ($appSetting->headmaster_name ?: '.........................');
    $nipKepala = $sekolah?->headmaster_nip ?: ($appSetting->headmaster_nip ?: '.........................');
    $kotaTtd = $sekolah?->kota_tanda_tangan ?: ($appSetting->village ?: 'Nunuanah');
    $tahunPelajaran = $modul->academic_year_id ?: '2026/2027';

    $thStyle = 'border: 1px solid #1d4ed8; background-color: #2563eb; color: #ffffff; padding: 6px 10px; text-align: left; font-weight: 700;';
    $tdStyle = 'border: 1px solid #93c5fd; padding: 6px 10px; vertical-align: top;';
    $tdLabelStyle = 'border: 1px solid #93c5fd; background-color: #eff6ff; color: #1e3a8a; padding: 6px 10px; font-weight: 700; vertical-align: top;';
    $h4Style = 'color: #1e40af; font-size: 11pt; font-weight: 700; text-transform: uppercase; margin: 16px 0 8px 0; padding-bottom: 4px; border-bottom: 2px solid #1e40af;';
@endphp

<div class="rounded-xl border border-slate-200 bg-slate-100 p-6 overflow-auto"
     style="min-height: 75vh; background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 16px 16px;">

    @if(empty($kar) && $modul->pertemuan->isEmpty())
        <div class="mx-auto mb-4 flex items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs text-amber-900 print:hidden" style="max-width: 210mm;">
            <span><i class="ri-information-line mr-1"></i> Konten modul ini masih kosong (Draft). Klik <strong>Edit Modul &rarr; Generate AI Lengkap</strong> untuk mengisi otomatis.</span>
            <button type="button" @click="mode = 'edit'" class="shrink-0 rounded-md bg-amber-600 px-3 py-1 font-semibold text-white hover:bg-amber-700 cursor-pointer">
                Buka Editor
            </button>
        </div>
    @endif

    <div class="flex justify-center">
        <div id="a4-preview-canvas"
             class="relative bg-white text-slate-800 shadow-xl border border-slate-200"
             style="width: 210mm; min-height: 297mm; padding: 18mm 20mm; box-sizing: border-box; font-family: 'Segoe UI', Calibri, Arial, sans-serif; font-size: 10pt; line-height: 1.45;"
             :style="'width: 210mm; min-height: 297mm; padding: 18mm 20mm; box-sizing: border-box; font-family: \'Segoe UI\', Calibri, Arial, sans-serif; font-size: 10pt; line-height: 1.45; transform: scale(' + zoom + '); transform-origin: top center;'">

            @if(!in_array($modul->status, ['final', 'dicetak', 'disahkan'], true))
                <div style="text-align: right; font-size: 8pt; font-weight: 700; letter-spacing: 0.05em; color: #e11d48; margin-bottom: 6px;">
                    DRAFT - BELUM DISAHKAN
                </div>
            @endif

            {{-- Header Dokumen --}}
            <div style="text-align: center; padding-bottom: 6px; margin-bottom: 14px;">
                <div style="font-size: 14pt; font-weight: 800; color: #1e3a8a; letter-spacing: 0.03em;">MODUL AJAR</div>
                <div style="font-size: 11pt; font-weight: 700; color: #1e40af; margin-top: 2px;">{{ strtoupper($modul->subject?->name ?? '-') }} &ndash; FASE {{ $modul->fase ?: 'E' }}</div>
                <div style="font-size: 10.5pt; font-weight: 700; color: #0f172a; margin-top: 4px;">Topik : {{ $modul->judul }}</div>
                <div style="font-size: 9.5pt; font-style: italic; color: #475569; margin-top: 2px;">Disusun dengan Pendekatan Understanding by Design (UbD)</div>
            </div>

            {{-- A. IDENTITAS MODUL AJAR --}}
            <h4 id="bagian-identitas" style="{{ $h4Style }}">A. IDENTITAS MODUL AJAR</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                <tbody>
                    <tr>
                        <td style="{{ $tdLabelStyle }} width: 20%;">Satuan Pendidikan</td>
                        <td style="{{ $tdStyle }} width: 30%;">{{ $namaSekolah }}</td>
                        <td style="{{ $tdLabelStyle }} width: 20%;">Tahun Pelajaran</td>
                        <td style="{{ $tdStyle }} width: 30%;">{{ $tahunPelajaran }}</td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Mata Pelajaran</td>
                        <td style="{{ $tdStyle }}">{{ $modul->subject?->name ?? '-' }}</td>
                        <td style="{{ $tdLabelStyle }}">Fase / Kelas</td>
                        <td style="{{ $tdStyle }}">Fase {{ $modul->fase ?: '-' }} / {{ $modul->classroom?->name ?: ($modul->tingkat ?: '-') }}</td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Materi / Topik</td>
                        <td style="{{ $tdStyle }} font-weight: 600;">{{ $modul->kode_topik ? $modul->kode_topik.' ' : '' }}{{ $modul->judul }}</td>
                        <td style="{{ $tdLabelStyle }}">Alokasi Waktu</td>
                        <td style="{{ $tdStyle }}">{{ $identitasAlokasi }}</td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Guru Pengampu</td>
                        <td style="{{ $tdStyle }}">{{ $modul->teacher?->name ?? '-' }}</td>
                        <td style="{{ $tdLabelStyle }}">Model Pembelajaran</td>
                        <td style="{{ $tdStyle }}">{{ $modul->modelPembelajaran?->nama ?? '-' }}</td>
                    </tr>
                </tbody>
            </table>

            {{-- B. IDENTIFIKASI --}}
            <h4 style="{{ $h4Style }}">B. IDENTIFIKASI</h4>
            <div style="font-weight: 700; font-size: 9.5pt; color: #1e3a8a; margin-bottom: 6px;">1. Karakteristik Murid dan Materi Pelajaran</div>
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 12px;">
                <thead>
                    <tr>
                        <th style="{{ $thStyle }} width: 25%;">Aspek</th>
                        <th style="{{ $thStyle }}">Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Pengetahuan Awal</td><td style="{{ $tdStyle }}">{{ $kar['pengetahuan_awal'] ?? '-' }}</td></tr>
                    <tr><td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Karakteristik</td><td style="{{ $tdStyle }}">{{ $kar['karakteristik_murid'] ?? '-' }}</td></tr>
                    <tr><td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Tingkat Kesulitan</td><td style="{{ $tdStyle }}">{{ $kar['tingkat_kesulitan'] ?? '-' }}</td></tr>
                    <tr><td style="{{ $tdStyle }} font-weight: 600; background-color: #f8fafc;">Struktur Materi</td><td style="{{ $tdStyle }}">{{ $kar['struktur_materi'] ?? '-' }}</td></tr>
                </tbody>
            </table>

            <div style="font-weight: 700; font-size: 9.5pt; color: #1e3a8a; margin-bottom: 6px;">2. Dimensi Profil Lulusan yang Relevan</div>
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                <thead>
                    <tr>
                        <th style="{{ $thStyle }} width: 22%;">Dimensi</th>
                        <th style="{{ $thStyle }} width: 32%;">Indikator Pemilihan</th>
                        <th style="{{ $thStyle }}">Alasan Pemilihan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dimensi as $d)
                        <tr>
                            <td style="{{ $tdStyle }} font-weight: 600;">{{ $d['dimensi'] ?? '' }}</td>
                            <td style="{{ $tdStyle }}">{{ $d['indikator_pemilihan'] ?? '' }}</td>
                            <td style="{{ $tdStyle }}">{{ $d['alasan'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="{{ $tdStyle }} font-style: italic; color: #64748b;">Belum ada dimensi profil.</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{-- C. DESAIN PEMBELAJARAN --}}
            <h4 id="bagian-desain" style="{{ $h4Style }}">C. DESAIN PEMBELAJARAN</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                <tbody>
                    <tr>
                        <td style="{{ $tdLabelStyle }} width: 25%;">Capaian Pembelajaran</td>
                        <td style="{{ $tdStyle }}">
                            @php $cpList = $modul->modulTp->map(fn($m) => $m->tujuanPembelajaran?->cp)->filter()->unique('id'); @endphp
                            @forelse($cpList as $cp)
                                <div style="margin-bottom: 4px;"><strong>{{ $cp->kode_cp ?: 'CP' }}:</strong> {{ strip_tags((string) $cp->deskripsi) }}</div>
                                @if($cp->sumber_regulasi)
                                    <div style="font-style: italic; font-size: 8.5pt; color: #475569;">(Mengacu pada {{ $cp->sumber_regulasi }})</div>
                                @endif
                            @empty
                                Sesuai Capaian Pembelajaran Fase {{ $modul->fase ?: '-' }} Mata Pelajaran {{ $modul->subject?->name ?? '-' }}.
                            @endforelse
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Lintas Disiplin Ilmu</td>
                        <td style="{{ $tdStyle }}">
                            @forelse((array) ($desain['lintas_disiplin'] ?? []) as $ld)
                                <div><strong>{{ $ld['mapel'] ?? '' }}</strong> &ndash; {{ $ld['keterkaitan'] ?? '' }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Tujuan Pembelajaran</td>
                        <td style="{{ $tdStyle }}">
                            <ol style="margin: 0; padding-left: 18px;">
                                @foreach($modul->modulTp as $item)
                                    <li>{{ $item->tujuanPembelajaran?->deskripsi }}</li>
                                @endforeach
                            </ol>
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Topik Pembelajaran</td>
                        <td style="{{ $tdStyle }}">
                            @forelse($modul->pertemuan as $p)
                                <div><strong>Pertemuan {{ $p->nomor }} ({{ $p->jp }} JP):</strong> {{ $p->judul }}</div>
                                @if($p->catatan_antar_pertemuan)
                                    <div style="font-style: italic; font-size: 8.5pt; color: #475569; margin-bottom: 3px;">({{ $p->catatan_antar_pertemuan }})</div>
                                @endif
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Praktik Pedagogis</td>
                        <td style="{{ $tdStyle }}">
                            <div>Model <strong>{{ $modul->modelPembelajaran?->nama }}</strong> dengan sintaks:
                                {{ collect((array) ($modul->modelPembelajaran?->sintaks ?? []))->map(fn($s) => "({$s['urutan']}) {$s['nama']}")->implode(', ') }}.
                            </div>
                            @if(!empty($desain['alasan_pemilihan_model']))
                                <div style="margin-top: 4px;"><strong>Alasan pemilihan:</strong> {{ $desain['alasan_pemilihan_model'] }}</div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Kemitraan Pembelajaran</td>
                        <td style="{{ $tdStyle }}">
                            @forelse((array) ($desain['kemitraan'] ?? []) as $km)
                                <div><strong>{{ $km['mitra'] ?? '' }}</strong> &ndash; {{ $km['peran'] ?? '' }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Lingkungan Pembelajaran</td>
                        <td style="{{ $tdStyle }}">
                            @if(!empty($desain['lingkungan']))
                                <div><strong>Fisik:</strong> {{ $desain['lingkungan']['fisik'] ?? '-' }}</div>
                                <div><strong>Virtual:</strong> {{ $desain['lingkungan']['virtual'] ?? '-' }}</div>
                                <div><strong>Budaya:</strong> {{ $desain['lingkungan']['budaya'] ?? '-' }}</div>
                            @else
                                {{ $sekolah?->lingkungan_belajar ?? '-' }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Pemanfaatan Digital</td>
                        <td style="{{ $tdStyle }}">
                            @forelse((array) ($desain['pemanfaatan_digital'] ?? []) as $pd)
                                <div>&bull; {{ $pd }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                    </tr>
                    <tr>
                        <td style="{{ $tdLabelStyle }}">Integrasi Potensi Lokal</td>
                        <td style="{{ $tdStyle }}">
                            @if(!empty($desain['integrasi_potensi_lokal']))
                                @php $ipl = $desain['integrasi_potensi_lokal']; @endphp
                                <div>{{ implode('; ', (array) ($ipl['fenomena_contoh'] ?? [])) }}</div>
                                @if(!empty($ipl['potensi_sosial'])) <div><strong>Potensi Sosial:</strong> {{ $ipl['potensi_sosial'] }}</div> @endif
                                @if(!empty($ipl['potensi_kelembagaan'])) <div><strong>Potensi Kelembagaan:</strong> {{ $ipl['potensi_kelembagaan'] }}</div> @endif
                                @if(!empty($ipl['konteks_nasional'])) <div><strong>Konteks Nasional:</strong> {{ $ipl['konteks_nasional'] }}</div> @endif
                            @else
                                {{ $sekolah?->potensi_lokal ?? '-' }}
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- D. PENGALAMAN BELAJAR --}}
            <h4 id="bagian-pengalaman" style="{{ $h4Style }}">D. PENGALAMAN BELAJAR</h4>
            <p style="font-size: 9.5pt; font-style: italic; color: #475569; margin: 0 0 8px 0;">
                Pengalaman belajar dirancang berdasarkan prinsip <strong>Mindful</strong>, <strong>Meaningful</strong>, dan <strong>Joyful</strong> dengan model {{ $modul->modelPembelajaran?->nama }}.
            </p>

            @forelse($modul->pertemuan as $p)
                <div style="background-color: #1e3a8a; color: #ffffff; padding: 6px 10px; font-weight: 700; font-size: 9.5pt; display: flex; justify-content: space-between; margin-top: 10px;">
                    <span>PERTEMUAN {{ $p->nomor }}: {{ strtoupper($p->judul) }}</span>
                    <span style="font-style: italic; font-weight: 400;">(Alokasi: {{ $p->jp * ($modul->menit_per_jp ?: 45) }} Menit)</span>
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 10px;">
                    <thead>
                        <tr>
                            <th style="{{ $thStyle }} width: 20%;">Tahap</th>
                            <th style="{{ $thStyle }}">Kegiatan</th>
                            <th style="{{ $thStyle }} width: 12%; text-align: center;">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($p->kegiatan as $k)
                            @php
                                $isi = (array) $k->isi;
                                $bgStage = match($k->jenis) {
                                    'inti' => '#ecfdf5',
                                    'selingan' => '#fffbeb',
                                    default => '#eff6ff',
                                };
                                $colorStage = match($k->jenis) {
                                    'inti' => '#047857',
                                    'selingan' => '#b45309',
                                    default => '#1e40af',
                                };
                            @endphp
                            <tr>
                                <td style="{{ $tdStyle }} background-color: {{ $bgStage }};">
                                    <div style="font-weight: 700; color: {{ $colorStage }};">{{ $k->jenis === 'inti' ? 'Kegiatan Inti' : ucfirst($k->jenis) }}</div>
                                    <div style="font-size: 8.5pt; color: {{ $colorStage }};">{{ $k->tahap }}</div>
                                </td>
                                <td style="{{ $tdStyle }}">
                                    @if($k->jenis === 'inti')
                                        <div style="font-weight: 700; color: #047857; margin-bottom: 3px;">{{ $k->tahap }}</div>
                                        <div><strong>Aktivitas Guru:</strong></div>
                                        <ul style="margin: 2px 0 4px 0; padding-left: 16px;">
                                            @foreach((array) ($isi['aktivitas_guru'] ?? []) as $ag)<li>{{ $ag }}</li>@endforeach
                                        </ul>
                                        <div><strong>Aktivitas Murid:</strong></div>
                                        <ul style="margin: 2px 0 4px 0; padding-left: 16px;">
                                            @foreach((array) ($isi['aktivitas_murid'] ?? []) as $am)<li>{{ $am }}</li>@endforeach
                                        </ul>
                                        @if(!empty($isi['pertanyaan_pemandu']))<div><strong>Pertanyaan Pemandu:</strong> &ldquo;{{ $isi['pertanyaan_pemandu'] }}&rdquo;</div>@endif
                                        @if(!empty($isi['produk']))<div><strong>Produk/Output:</strong> {{ $isi['produk'] }}</div>@endif
                                        @if(!empty($isi['strategi_diferensiasi']))<div><strong>Strategi Diferensiasi:</strong> {{ $isi['strategi_diferensiasi'] }}</div>@endif
                                        @if(!empty($isi['aktivitas_refleksi']))<div><strong>Aktivitas Refleksi:</strong> {{ $isi['aktivitas_refleksi'] }}</div>@endif
                                    @elseif($k->jenis === 'selingan')
                                        <div style="font-weight: 700;">{{ $isi['nama'] ?? 'Ice Breaking' }}</div>
                                        <div>{{ $isi['deskripsi'] ?? '' }}</div>
                                    @else
                                        <ul style="margin: 0; padding-left: 16px;">
                                            @foreach((array) ($isi['butir'] ?? []) as $b)<li>{{ $b }}</li>@endforeach
                                        </ul>
                                        @if(!empty($isi['pertanyaan_pemantik']))
                                            <div style="margin-top: 3px;"><strong>Pertanyaan pemantik:</strong> &ldquo;{{ $isi['pertanyaan_pemantik'] }}&rdquo;</div>
                                        @endif
                                    @endif
                                </td>
                                <td style="{{ $tdStyle }} text-align: center; font-weight: 600;">{{ $k->menit }} menit</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($p->catatan_antar_pertemuan)
                    <p style="font-size: 9pt; font-style: italic; color: #475569; margin: 0 0 10px 0;"><strong>Catatan:</strong> {{ $p->catatan_antar_pertemuan }}</p>
                @endif
            @empty
                <p style="font-size: 9.5pt; font-style: italic; color: #64748b;">Belum ada rancangan pertemuan.</p>
            @endforelse

            {{-- E. ASESMEN PEMBELAJARAN --}}
            <h4 id="bagian-asesmen" style="{{ $h4Style }}">E. ASESMEN PEMBELAJARAN</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                <thead>
                    <tr>
                        <th style="{{ $thStyle }} width: 25%;">Jenis Asesmen</th>
                        <th style="{{ $thStyle }} width: 25%;">Teknik</th>
                        <th style="{{ $thStyle }}">Instrumen</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td style="{{ $tdStyle }} font-weight: 600;">Asesmen Awal (Diagnostik)</td><td style="{{ $tdStyle }}">Tanya jawab lisan</td><td style="{{ $tdStyle }}">Soal pemantik lisan (lihat Lampiran 1.a).</td></tr>
                    <tr><td style="{{ $tdStyle }} font-weight: 600;">Asesmen Proses (Formatif)</td><td style="{{ $tdStyle }}">Observasi &amp; diskusi kelompok</td><td style="{{ $tdStyle }}">Rubrik penilaian sikap, pengetahuan, dan keterampilan skala 1-4 (lihat Lampiran 1.b).</td></tr>
                    <tr><td style="{{ $tdStyle }} font-weight: 600;">Asesmen Produk/Proyek</td><td style="{{ $tdStyle }}">Penilaian laporan &amp; presentasi</td><td style="{{ $tdStyle }}">Rubrik penilaian produk proyek (lihat Lampiran 1.b).</td></tr>
                    <tr><td style="{{ $tdStyle }} font-weight: 600;">Asesmen Akhir (Sumatif)</td><td style="{{ $tdStyle }}">Tes tertulis / CBT</td><td style="{{ $tdStyle }}">Butir soal terintegrasi Bank Soal &amp; kisi-kisi (lihat Lampiran 1.c).</td></tr>
                </tbody>
            </table>

            {{-- F. REFLEKSI --}}
            <h4 id="bagian-refleksi" style="{{ $h4Style }}">F. REFLEKSI GURU DAN PESERTA DIDIK</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                <thead>
                    <tr>
                        <th style="{{ $thStyle }} width: 50%;">Refleksi Guru</th>
                        <th style="{{ $thStyle }} width: 50%;">Refleksi Peserta Didik (Murid)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="{{ $tdStyle }}">
                            <ol style="margin: 0; padding-left: 16px;">
                                @forelse((array) ($refleksi['guru'] ?? []) as $rg)<li>{{ $rg }}</li>@empty<li>-</li>@endforelse
                            </ol>
                        </td>
                        <td style="{{ $tdStyle }}">
                            <ol style="margin: 0; padding-left: 16px;">
                                @forelse((array) ($refleksi['murid'] ?? []) as $rm)<li>{{ $rm }}</li>@empty<li>-</li>@endforelse
                            </ol>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- G. GLOSARIUM --}}
            @if(!empty($glosarium))
                <h4 id="bagian-glosarium" style="{{ $h4Style }}">G. GLOSARIUM</h4>
                <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 14px;">
                    <thead><tr><th style="{{ $thStyle }} width: 25%;">Istilah</th><th style="{{ $thStyle }}">Penjelasan</th></tr></thead>
                    <tbody>
                        @foreach($glosarium as $g)
                            <tr><td style="{{ $tdStyle }} font-weight: 600;">{{ $g['istilah'] ?? '' }}</td><td style="{{ $tdStyle }}">{{ $g['definisi'] ?? '' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            {{-- H. DAFTAR PUSTAKA --}}
            <h4 id="bagian-pustaka" style="{{ $h4Style }}">H. DAFTAR PUSTAKA</h4>
            <ul style="margin: 0 0 18px 0; padding-left: 18px; font-size: 9.5pt;">
                @forelse($referensi as $r)
                    <li style="margin-bottom: 3px;">{{ $r->sitasi }}</li>
                @empty
                    <li style="font-style: italic; color: #64748b;">Belum ada referensi terverifikasi.</li>
                @endforelse
            </ul>

            {{-- TANDA TANGAN BASAH --}}
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-bottom: 18px;">
                <tbody>
                    <tr>
                        <td style="border: 1px solid #cbd5e1; padding: 12px; width: 50%; vertical-align: top;">
                            <div>Mengetahui,</div>
                            <div>Kepala {{ $namaSekolah }}</div>
                            <div style="height: 52px;"></div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $kepalaSekolah }}</div>
                            <div>NIP. {{ $nipKepala }}</div>
                        </td>
                        <td style="border: 1px solid #cbd5e1; padding: 12px; width: 50%; vertical-align: top;">
                            <div>{{ $kotaTtd }}, {{ now()->translatedFormat('d F Y') }}</div>
                            <div>Guru Mata Pelajaran {{ $modul->subject?->name ?? '' }}</div>
                            <div style="height: 52px;"></div>
                            <div style="font-weight: 700; text-decoration: underline;">{{ $modul->teacher?->name ?? '.........................' }}</div>
                            <div>NIP. {{ $modul->teacher?->nip ?? '.........................' }}</div>
                        </td>
                    </tr>
                </tbody>
            </table>

            {{-- LAMPIRAN 1 - 5 LENGKAP --}}
            @include('guru.modul_ajar.partials.lampiran-lengkap')

            <div style="margin-top: 16px; border-top: 1px solid #e2e8f0; padding-top: 6px; text-align: right; font-size: 8.5pt; color: #94a3b8;">
                {{ $modul->kode_dokumen ?: "DRAFT-MA-{$modul->id}" }} | Versi {{ $modul->versi }}
            </div>
        </div>
    </div>
</div>
