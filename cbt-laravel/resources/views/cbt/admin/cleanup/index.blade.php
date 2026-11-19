@extends('layouts.cbt_admin')
@section('title', 'Pembersihan Data (Cleanup)')
@section('page-title', 'Pusat Pembersihan & Reset Data')
@section('page-icon', 'bi-database-dash')
@section('page-subtitle', 'Kosongkan riwayat ujian, jawaban siswa, jadwal, atau bank soal untuk persiapan periode baru')

@section('content')
<div x-data="{ modalOpen:false, activeScope:'', activeScopeName:'' }">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp


{{-- ── Warning banner ─────────────────────────────────────────────────────────── --}}
<div class="cbt-alert cbt-alert-warning mb-3 flex items-start gap-2">
    <i class="bi bi-exclamation-triangle-fill shrink-0 mt-1"></i>
    <div>
        <strong class="block mb-1">Pemberitahuan Proteksi Sistem</strong>
        Data master krusial (Akun Pengguna, Data Guru, Data Siswa, Kelas/Rombel, Jurusan, dan Pengaturan Aplikasi)
        <strong>dilindungi secara permanen</strong> dan tidak akan pernah terhapus melalui fitur ini.
        Disarankan melakukan <a href="{{ route('cbt.admin.backup.index') }}" class="font-bold underline">Backup Database</a> terlebih dahulu.
    </div>
</div>

{{-- ── Scope cards grid ────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-6">
    @foreach ($scopes as $key => $scope)
        <div class="col-span-12 md:col-span-6">
            <div class="cbt-card flex flex-col h-full">
                <div class="cbt-card-body flex flex-col grow">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="card-title flex items-center gap-2 mb-0">
                            <i class="bi bi-trash3" style="color:#ef4444;"></i>
                            <span style="font-size:.9rem;">{{ $scope['name'] }}</span>
                        </h4>
                        <span class="cbt-badge {{ $scope['total_records'] > 0 ? 'cbt-badge-warning' : 'cbt-badge-secondary' }}">
                            {{ number_format($scope['total_records']) }} data
                        </span>
                    </div>

                    <p class="text-slate-500 mb-3" style="font-size:.78rem;line-height:1.5;">
                        {{ $scope['description'] }}
                    </p>

                    {{-- Table breakdown --}}
                    <div class="rounded p-3 mb-3" style="background:#f8fafc;border:1px solid #e2e8f0;">
                        <span class="font-bold text-slate-600 block mb-2" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.05em;">
                            Tabel Terkait:
                        </span>
                        @foreach ($scope['tables'] as $tbl => $cnt)
                            <div class="flex justify-between items-center py-1" style="font-size:.72rem;">
                                <span class="font-mono text-slate-700">{{ $tbl }}</span>
                                <span class="font-semibold {{ $cnt > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ number_format($cnt) }} baris</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="cbt-card-footer flex justify-end">
                    <button type="button"
                            @click="activeScope='{{ $key }}'; activeScopeName='{{ $scope['name'] }}'; modalOpen=true"
                            {{ $scope['total_records'] === 0 ? 'disabled' : '' }}
                            class="btn btn-sm btn-outline-danger inline-flex items-center gap-1 {{ $scope['total_records'] === 0 ? 'opacity-50' : '' }}">
                        <i class="bi bi-trash3-fill"></i> Kosongkan Kategori Ini
                    </button>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- ── Password confirmation modal ────────────────────────────────────────── --}}
<div x-show="modalOpen" x-cloak style="{{ $overlayStyle }}">
    <div @click.away="modalOpen=false" class="cbt-card" style="width:100%;max-width:420px;">
        <div class="cbt-card-header" style="background:linear-gradient(135deg,#b91c1c,#dc2626);border-radius:var(--card-radius) var(--card-radius) 0 0;">
            <h4 class="card-title text-white">
                <i class="bi bi-shield-lock-fill"></i> Otorisasi Penghapusan Data
            </h4>
            <button type="button" @click="modalOpen=false" class="btn-close btn-close-white" aria-label="Tutup"></button>
        </div>
        <form method="POST" action="{{ route('cbt.admin.cleanup.execute') }}">
            @csrf
            <input type="hidden" name="scope" :value="activeScope">
            <div class="cbt-card-body">
                <div class="cbt-alert cbt-alert-danger mb-3">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>
                        Anda akan mengosongkan: <strong x-text="activeScopeName"></strong>.
                        Data yang telah dihapus <strong>tidak dapat dikembalikan</strong>.
                    </span>
                </div>
                <div>
                    <label for="password" class="form-label">Kata Sandi Administrator <span class="text-danger">*</span></label>
                    <input id="password" type="password" name="password" required
                           placeholder="Kata sandi akun login Anda"
                           class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" @click="modalOpen=false" class="btn btn-sm btn-outline-secondary">Batal</button>
                <button type="submit" class="btn btn-sm btn-danger inline-flex items-center gap-1">
                    <i class="bi bi-trash3-fill"></i> Konfirmasi & Hapus
                </button>
            </div>
        </form>
    </div>
</div>

</div>{{-- /x-data --}}
@endsection
