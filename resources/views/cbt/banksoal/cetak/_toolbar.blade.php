@php
    $embed = (bool) ($embed ?? false);
    $judulPreview = $judulPreview ?? 'Pratinjau Dokumen';
    $urlTabBaru = $urlTabBaru ?? url()->current();
    $orientasi = $orientasi ?? 'A4 Portrait';
    $aktifDoc = $aktifDoc ?? 'naskah';
    $jumlahButir = (int) ($jumlahButir ?? 0);
    $qBankId = $bank->id ?? null;
@endphp

@if (! $embed)
    <div class="preview-toolbar no-print">
        <div class="toolbar-left">
            <a href="{{ route('cbt.admin.bank_soal') }}" class="tb-btn tb-dark" title="Kembali ke Bank Soal">
                <span>&#8592;</span> Kembali
            </a>
            <button type="button" onclick="window.close()" class="tb-btn tb-danger" title="Tutup jendela">
                <span>&times;</span> Tutup
            </button>
            <div class="toolbar-title">
                <span class="pdf-badge">PDF</span>
                <span class="title-text">{{ $judulPreview }}</span>
            </div>
        </div>

        @if ($qBankId)
            <div class="toolbar-center">
                <a href="{{ route('cbt.question_banks.cetak_naskah', $qBankId) }}"
                   class="doc-pill {{ $aktifDoc === 'naskah' ? 'is-active' : '' }}">Naskah</a>
                <a href="{{ route('cbt.question_banks.cetak_kisi_kisi', $qBankId) }}"
                   class="doc-pill {{ $aktifDoc === 'kisi_kisi' ? 'is-active' : '' }}">Kisi-Kisi</a>
                <a href="{{ route('cbt.question_banks.cetak_kartu_soal', $qBankId) }}"
                   class="doc-pill {{ $aktifDoc === 'kartu_soal' ? 'is-active' : '' }}">Kartu Soal</a>
            </div>
        @endif

        <div class="toolbar-right">
            <span class="tb-meta">{{ $orientasi }}@if($jumlahButir > 0) &middot; {{ $jumlahButir }} Soal @endif</span>
            <div class="zoom-group" aria-label="Kontrol zoom pratinjau">
                <button type="button" class="zoom-btn" onclick="cbtPreviewZoom(-0.1)" title="Perkecil">&minus;</button>
                <span class="zoom-label" id="cbtZoomLabel">100%</span>
                <button type="button" class="zoom-btn" onclick="cbtPreviewZoom(0.1)" title="Perbesar">+</button>
                <button type="button" class="zoom-btn zoom-fit" onclick="cbtPreviewZoomReset()" title="Reset 100%">Fit</button>
            </div>
            <button type="button" onclick="window.print()" class="tb-btn tb-success">
                Cetak
            </button>
            <a href="{{ $urlTabBaru }}" target="_blank" rel="noopener" class="tb-btn tb-info">
                Tab Baru
            </a>
        </div>
    </div>
@endif

@vite(['resources/js/cbt/banksoal/cetak.js'])
