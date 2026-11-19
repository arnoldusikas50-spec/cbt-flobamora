@extends('layouts.cbt_admin')
@section('title', 'Integrasi Dapodik')
@section('page-title', 'Integrasi Web Service Dapodik')
@section('page-icon', 'bi-cloud-arrow-down-fill')
@section('page-subtitle', 'Koneksi dan sinkronisasi data master dari aplikasi Dapodik')

@section('content')
<div x-data="{ testing:false, testResult:null }">


{{-- ── Status badge ───────────────────────────────────────────────────────────── --}}
<div class="flex justify-end mb-3">
    <span class="cbt-badge {{ $setting->is_active ? 'cbt-badge-success' : 'cbt-badge-secondary' }}">
        <span class="inline-block rounded-full me-1"
              style="width:7px;height:7px;background:{{ $setting->is_active ? '#15803d' : '#94a3b8' }};"></span>
        {{ $setting->is_active ? 'Integrasi Aktif' : 'Integrasi Nonaktif' }}
    </span>
</div>

{{-- ── Stat cards ──────────────────────────────────────────────────────────────── --}}
<div class="grid grid-cols-12 gap-4 mb-3">
    @foreach ([
        ['label'=>'Guru (GTK)',       'val'=>$stats['guru_dapo'].' / '.$stats['total_guru'],  'color'=>'#1d4ed8','bg'=>'#dbeafe','icon'=>'bi-person-workspace'],
        ['label'=>'Peserta Didik',    'val'=>$stats['siswa_dapo'].' / '.$stats['total_siswa'],'color'=>'#15803d','bg'=>'#dcfce7','icon'=>'bi-people-fill'],
        ['label'=>'Rombel & Kelas',   'val'=>$stats['kelas_dapo'].' / '.$stats['total_kelas'],'color'=>'#a16207','bg'=>'#fef9c3','icon'=>'bi-diagram-3-fill'],
        ['label'=>'Mata Pelajaran',  'val'=>$stats['mapel_dapo'].' / '.$stats['total_mapel'], 'color'=>'#7c3aed','bg'=>'#ede9fe','icon'=>'bi-book-fill'],
    ] as $s)
    <div class="col-span-6 md:col-span-3">
        <div class="cbt-card p-3 h-full">
            <div class="flex items-center justify-between mb-2">
                <span class="text-slate-500 font-semibold" style="font-size:.68rem;text-transform:uppercase;letter-spacing:.04em;">{{ $s['label'] }}</span>
                <div class="rounded flex items-center justify-center"
                     style="width:28px;height:28px;background:{{ $s['bg'] }};color:{{ $s['color'] }};font-size:.85rem;">
                    <i class="bi {{ $s['icon'] }}"></i>
                </div>
            </div>
            <div class="font-black" style="font-size:1.1rem;color:{{ $s['color'] }};">{{ $s['val'] }}</div>
            <p class="text-slate-400 mb-0" style="font-size:.68rem;">Tersinkronisasi ID Dapodik</p>
        </div>
    </div>
    @endforeach
</div>

<div class="grid grid-cols-12 gap-6">
    {{-- ── Config form (2/3) ────────────────────────────────────────────────────── --}}
    <div class="col-span-12 lg:col-span-8">
        <div class="cbt-card border-primary h-full">
            <div class="cbt-card-header">
                <h4 class="card-title">
                    <i class="bi bi-sliders"></i> Konfigurasi Server Web Service
                    @if ($setting->last_sync_at)
                        <span class="text-slate-400 ms-2" style="font-size:.72rem;">Sinkron terakhir: {{ $setting->last_sync_at->format('d/m/Y H:i') }}</span>
                    @endif
                </h4>
            </div>
            <div class="cbt-card-body">
                <form method="POST" action="{{ route('cbt.admin.dapodik.save_settings') }}">
                    @csrf
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12">
                            <label for="server_url" class="form-label">URL Server Web Service Dapodik <span class="text-danger">*</span></label>
                            <input type="url" id="server_url" name="server_url" value="{{ old('server_url', $setting->server_url) }}"
                                   required class="form-control font-mono" placeholder="http://localhost:5774">
                            <div class="form-text">Contoh lokal: <code>http://localhost:5774</code> atau IP server dapodik sekolah.</div>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label for="npsn" class="form-label">NPSN Sekolah <span class="text-danger">*</span></label>
                            <input type="text" id="npsn" name="npsn" value="{{ old('npsn', $setting->npsn) }}" required class="form-control font-mono">
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label for="semester_id" class="form-label">Semester ID <span class="text-danger">*</span></label>
                            <input id="semester_id" type="text" name="semester_id" value="{{ old('semester_id', $setting->semester_id) }}" required class="form-control font-mono">
                        </div>
                        <div class="col-span-12">
                            <label for="secret_token" class="form-label">Token Web Service (Secret Key)</label>
                            <input type="password" id="secret_token" name="secret_token" value="" autocomplete="new-password"
                                   placeholder="{{ $setting->secret_token ? 'Token tersimpan — kosongkan bila tidak diubah' : 'Token dari menu Web Service aplikasi Dapodik' }}"
                                   class="form-control font-mono">
                            <div class="form-text">Token tidak pernah ditampilkan kembali. Isi hanya bila ingin mengganti token.</div>
                        </div>
                        <div class="col-span-12">
                            <div class="flex flex-wrap gap-4">
                                <div class="form-check">
                                    <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked':'' }} class="form-check-input" id="dapodik_active">
                                    <label class="form-check-label" for="dapodik_active" style="font-size:.82rem;">Aktifkan Modul Integrasi</label>
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" name="auto_sync" value="1" {{ $setting->auto_sync ? 'checked':'' }} class="form-check-input" id="dapodik_autosync">
                                    <label class="form-check-label" for="dapodik_autosync" style="font-size:.82rem;">Sinkronisasi Otomatis</label>
                                </div>
                            </div>
                        </div>

                        {{-- Test connection feedback --}}
                        <div class="col-span-12" x-show="testResult" x-cloak>
                            <div class="cbt-alert" :class="testResult && testResult.status ? 'cbt-alert-success' : 'cbt-alert-danger'">
                                <i class="bi shrink-0" :class="testResult && testResult.status ? 'bi-check-circle-fill' : 'bi-x-circle-fill'"></i>
                                <span>
                                    <strong x-text="testResult && testResult.status ? 'Tes Koneksi Berhasil' : 'Tes Koneksi Gagal'"></strong>
                                    — <span x-text="testResult ? testResult.message : ''"></span>
                                </span>
                            </div>
                        </div>

                        <div class="col-span-12 flex justify-between items-center pt-3 border-t">
                            <button type="button" @click="testConnection()" :disabled="testing"
                                    class="btn btn-sm btn-outline-secondary inline-flex items-center gap-1">
                                <i class="bi bi-broadcast"></i>
                                <span x-text="testing ? 'Menguji…' : 'Uji Koneksi Dapodik'"></span>
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm inline-flex items-center gap-1">
                                <i class="bi bi-save"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ── Sync action (1/3) ────────────────────────────────────────────────────── --}}
    <div class="col-span-12 lg:col-span-4">
        <div class="cbt-card border-primary h-full">
            <div class="cbt-card-header">
                <h4 class="card-title"><i class="bi bi-arrow-repeat"></i> Tindakan Sinkronisasi</h4>
            </div>
            <div class="cbt-card-body">
                <p class="text-slate-500 mb-3" style="font-size:.78rem;line-height:1.5;">
                    Tarik data terbaru dari server Dapodik langsung ke database CBT. Data yang sudah ada akan diperbarui jika terdapat perubahan.
                </p>
                <div class="flex flex-col gap-2">
                    @foreach ([
                        ['entity'=>'all',             'label'=>'Tarik Semua Data (Full Sync)', 'icon'=>'bi-cloud-download-fill', 'primary'=>true],
                        ['entity'=>'gtk',              'label'=>'Sinkron Data GTK (Guru)',      'icon'=>'bi-person-workspace',   'primary'=>false],
                        ['entity'=>'pesertaDidik',    'label'=>'Sinkron Peserta Didik (Siswa)', 'icon'=>'bi-people',              'primary'=>false],
                        ['entity'=>'rombonganBelajar','label'=>'Sinkron Rombel & Kelas',       'icon'=>'bi-diagram-3',           'primary'=>false],
                        ['entity'=>'mapel',            'label'=>'Sinkron Mata Pelajaran',       'icon'=>'bi-book',                'primary'=>false],
                    ] as $sync)
                    <form method="POST" action="{{ route('cbt.admin.dapodik.sync') }}">
                        @csrf
                        <input type="hidden" name="entity" value="{{ $sync['entity'] }}">
                        <button type="submit"
                                class="btn w-full flex items-center justify-between px-3 py-2 {{ $sync['primary'] ? 'btn-primary' : 'btn-outline-secondary' }}"
                                style="font-size:.78rem;font-weight:600;">
                            <span class="inline-flex items-center gap-2">
                                <i class="bi {{ $sync['icon'] }}"></i> {{ $sync['label'] }}
                            </span>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </button>
                    </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Sync log history ──────────────────────────────────────────────────────────── --}}
<div class="cbt-card mt-4 border-primary">
    <div class="cbt-card-header">
        <h4 class="card-title"><i class="bi bi-clock-history"></i> Riwayat Log Sinkronisasi</h4>
        <span class="text-slate-500" style="font-size:.75rem;">20 catatan terakhir</span>
    </div>
    <div class="cbt-card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="width:16%">Waktu</th>
                        <th style="width:14%">Entitas</th>
                        <th style="width:10%">Metode</th>
                        <th class="text-center" style="width:10%">Status</th>
                        <th class="text-center" style="width:10%">Diproses</th>
                        <th class="pe-4">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $l)
                        <tr>
                            <td class="ps-4 text-slate-500 font-mono" style="font-size:.75rem;white-space:nowrap;">{{ $l->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="font-bold text-slate-800 uppercase" style="font-size:.78rem;">{{ $l->entity }}</td>
                            <td class="text-slate-600 uppercase" style="font-size:.72rem;">{{ $l->method }}</td>
                            <td class="text-center">
                                <span class="cbt-badge {{ $l->status === 'sukses' ? 'cbt-badge-success' : 'cbt-badge-danger' }}">
                                    {{ $l->status }}
                                </span>
                            </td>
                            <td class="text-center font-mono font-semibold text-slate-700">{{ $l->processed_count }}</td>
                            <td class="pe-4 text-slate-600 overflow-hidden text-ellipsis whitespace-nowrap" style="max-width:200px;font-size:.78rem;">{{ $l->note }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">
                            <div class="empty-state"><i class="bi bi-clock-history"></i><p>Belum ada catatan riwayat sinkronisasi.</p></div>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

</div>{{-- /x-data --}}

@push('scripts')
<script>
async function testConnection() {
    this.testing = true;
    this.testResult = null;
    try {
        const r = await fetch('{{ route("cbt.admin.dapodik.test_connection") }}', {
            method: 'POST',
            headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': CSRF_HASH },
            body: JSON.stringify({
                server_url: document.getElementById('server_url').value,
                npsn: document.getElementById('npsn').value,
                secret_token: document.getElementById('secret_token').value
            })
        });
        this.testResult = await r.json();
    } catch(e) {
        this.testResult = { status:false, message: 'Gagal terhubung ke gateway integrasi: '+e.message };
    } finally { this.testing = false; }
}
</script>
@endpush
@endsection
