@extends('layouts.cbt_admin')
@section('title', 'Pembersihan Data (Cleanup)')
@section('page-title', 'Pusat Pembersihan & Reset Data')
@section('page-icon', 'bi-database-dash')
@section('page-subtitle', 'Kosongkan riwayat ujian, jawaban siswa, jadwal, atau bank soal untuk persiapan periode baru')

@section('content')
<div x-data="{ modalOpen:false, activeScope:'', activeScopeName:'' }">

{{-- ── Warning banner ─────────────────────────────────────────────────────────── --}}
<div class="flex items-start gap-2 mb-5 p-3.5 rounded-xl border border-amber-200 bg-amber-50 dark:bg-amber-950/30 dark:border-amber-800">
    <i class="bi bi-exclamation-triangle-fill text-amber-600 dark:text-amber-400 shrink-0 mt-0.5"></i>
    <div>
        <strong class="block mb-1 text-amber-800 dark:text-amber-300 font-semibold text-xs">Pemberitahuan Proteksi Sistem</strong>
        <span class="text-xs text-amber-700 dark:text-amber-400">Data master krusial (Akun Pengguna, Data Guru, Data Siswa, Kelas/Rombel, Jurusan, dan Pengaturan Aplikasi)
        <strong class="text-amber-800 dark:text-amber-300">dilindungi secara permanen</strong> dan tidak akan pernah terhapus melalui fitur ini.
        Disarankan melakukan <a href="{{ route('cbt.admin.backup.index') }}" class="font-bold underline text-amber-600 dark:text-amber-400 hover:text-amber-700">Backup Database</a> terlebih dahulu.</span>
    </div>
</div>

{{-- ── Scope cards grid ────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
    @foreach ($scopes as $key => $scope)
        <x-admin::card class="h-full flex flex-col">
            <div class="flex items-center justify-between mb-3">
                <h4 class="card-title flex items-center gap-2 mb-0">
                    <i class="bi bi-trash3 text-red-500"></i>
                    <span class="text-sm font-bold text-slate-800 dark:text-slate-100">{{ $scope['name'] }}</span>
                </h4>
                <x-admin::badge :variant="$scope['total_records'] > 0 ? 'warning' : 'secondary'" size="xs">{{ number_format($scope['total_records']) }} data</x-admin::badge>
            </div>

            <p class="text-slate-500 text-xs leading-relaxed mb-3">{{ $scope['description'] }}</p>

            {{-- ── Table breakdown --}}
            <div class="rounded-xl p-3 mb-3 border border-line bg-slate-50/60 dark:bg-slate-850/60">
                <span class="font-bold text-slate-600 dark:text-slate-400 block mb-2 text-[0.68rem] uppercase tracking-wider">Tabel Terkait:</span>
                @foreach ($scope['tables'] as $tbl => $cnt)
                    <div class="flex justify-between items-center py-1 text-xs">
                        <span class="font-mono text-slate-700 dark:text-slate-300">{{ $tbl }}</span>
                        <span class="font-semibold {{ $cnt > 0 ? 'text-slate-900 dark:text-slate-100' : 'text-slate-400' }}">{{ number_format($cnt) }} baris</span>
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
    @endforeach
</div>

{{-- ── Password confirmation modal ────────────────────────────────────────── --}}
<div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm" @keydown.escape.window="modalOpen=false">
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
