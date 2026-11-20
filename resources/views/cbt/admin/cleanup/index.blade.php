@extends('layouts.cbt_admin')
@section('title', 'Pembersihan Data (Cleanup)')
@section('page-title', 'Pusat Pembersihan & Reset Data')
@section('page-icon', 'bi-database-dash')
@section('page-subtitle', 'Kosongkan riwayat ujian, jawaban siswa, jadwal, atau bank soal untuk persiapan periode baru')

@section('content')
<div x-data="{ modalOpen:false, activeScope:'', activeScopeName:'' }">

@php $overlayStyle="position:fixed;inset:0;z-index:1055;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.55);backdrop-filter:blur(4px);"; @endphp

{{-- ── Warning banner ─────────────────────────────────────────────────────────── --}}
<div class="flex items-start gap-2 mb-3 p-3 rounded-lg border border-amber-200 bg-amber-50">
    <i class="bi bi-exclamation-triangle-fill text-amber-600 shrink-0 mt-0.5"></i>
    <div>
        <strong class="block mb-1 text-amber-800 font-semibold">Pemberitahuan Proteksi Sistem</strong>
        <span class="text-sm text-amber-700">Data master krusial (Akun Pengguna, Data Guru, Data Siswa, Kelas/Rombel, Jurusan, dan Pengaturan Aplikasi)
        <strong class="text-amber-800">dilindungi secara permanen</strong> dan tidak akan pernah terhapus melalui fitur ini.
        Disarankan melakukan <a href="{{ route('cbt.admin.backup.index') }}" class="font-bold underline text-amber-600 hover:text-amber-700">Backup Database</a> terlebih dahulu.</span>
    </div>
</div>

{{-- ── Scope cards grid ────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4">
    @foreach ($scopes as $key => $scope)
        <div class="col-span-12 md:col-span-6">
            <x-admin::card class="h-full flex flex-col" shadow>
                <div class="flex items-center justify-between mb-3">
                    <h4 class="card-title flex items-center gap-2 mb-0">
                        <i class="bi bi-trash3" style="color:#ef4444;"></i>
                        <span style="font-size:.9rem;">{{ $scope['name'] }}</span>
                    </h4>
                    <x-admin::badge :variant="$scope['total_records'] > 0 ? 'warning' : 'secondary'" size="xs">{{ number_format($scope['total_records']) }} data</x-admin::badge>
                </div>

                <p class="text-slate-500 mb-3 text-sm leading-relaxed">{{ $scope['description'] }}</p>

                {{-- ── Table breakdown --}}
                <div class="rounded-lg p-3 mb-3 border border-slate-200 bg-slate-50">
                    <span class="font-bold text-slate-600 block mb-2 text-[0.68rem] uppercase tracking-wider">Tabel Terkait:</span>
                    @foreach ($scope['tables'] as $tbl => $cnt)
                        <div class="flex justify-between items-center py-1 text-xs">
                            <span class="font-mono text-slate-700">{{ $tbl }}</span>
                            <span class="font-semibold {{ $cnt > 0 ? 'text-slate-900' : 'text-slate-400' }}">{{ number_format($cnt) }} baris</span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-auto pt-3 flex justify-end">
                    <x-admin::button
                        variant="outline"
                        size="sm"
                        icon="bi bi-trash3-fill"
                        :disabled="$scope['total_records'] === 0"
                        :class="$scope['total_records'] === 0 ? 'opacity-50 cursor-not-allowed' : ''"
                        @click="activeScope='{{ $key }}'; activeScopeName='{{ $scope['name'] }}'; modalOpen=true">
                        Kosongkan Kategori Ini
                    </x-admin::button>
                </div>
            </x-admin::card>
        </div>
    @endforeach
</div>

{{-- ── Password confirmation modal ────────────────────────────────────────── --}}
<div x-show="modalOpen" x-cloak style="{{ $overlayStyle }}" @keydown.escape.window="modalOpen=false">
    <x-admin::modal id="modalCleanup" title="Otorisasi Penghapusan Data" header-icon="bi bi-shield-lock-fill" open="modalOpen">
        <x-slot:body>
            <div class="mb-3 p-3 rounded-lg border border-red-200 bg-red-50">
                <i class="bi bi-exclamation-triangle-fill text-red-600 shrink-0 mt-0.5"></i>
                <span class="ml-1 text-sm text-red-700">
                    Anda akan mengosongkan: <strong x-text="activeScopeName" class="text-red-800 font-semibold"></strong>.
                    Data yang telah dihapus <strong class="text-red-800 font-semibold">tidak dapat dikembalikan</strong>.
                </span>
            </div>
            <x-admin::form-input name="password" type="password" label="Kata Sandi Administrator" required placeholder="Kata sandi akun login Anda" />
        </x-slot:body>
        <x-slot:footer>
            <x-admin::button variant="outline" size="sm" @click="modalOpen=false">Batal</x-admin::button>
            <x-admin::button variant="danger" size="sm" icon="bi bi-trash3-fill" type="submit" class="inline-flex items-center gap-1">Konfirmasi & Hapus</x-admin::button>
        </x-slot:footer>
    </x-admin::modal>
</div>

</div>{{-- /x-data --}}
@endsection
