@extends('layouts.cbt_admin')

@section('title', 'Master Modul Ajar & Referensi')
@section('page-title', 'Master Profil Lokal & Referensi Pustaka')
@section('page-icon', 'ri-settings-4-line')

@section('content')
<div class="space-y-6" x-data="modulMaster()">
    <div class="flex items-center justify-between">
        <a href="{{ route('cbt.guru.modul_ajar.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary-600 hover:underline">
            <i class="ri-arrow-left-line"></i> Kembali ke Daftar Modul Ajar
        </a>
    </div>

    {{-- Profil Sekolah & Potensi Lokal --}}
    @if(auth()->user()->hasRole(['admin', 'panitia']))
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="mb-4 text-sm font-semibold text-slate-800">Profil Sekolah &amp; Konteks Lokal (Dipakai Ulang di Semua Modul)</h3>
        <form @submit.prevent="simpanSekolah" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Jenjang</label>
                    <select x-model="sekolah.jenjang" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        @foreach(['SD', 'SMP', 'SMA', 'SMK'] as $j)
                            <option value="{{ $j }}">{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Kota Tanda Tangan</label>
                    <input type="text" x-model="sekolah.kota_tanda_tangan" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Menit per JP</label>
                    <input type="number" x-model="sekolah.menit_per_jp" min="25" max="60" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Maks JP / Pertemuan</label>
                    <input type="number" x-model="sekolah.maks_jp_per_pertemuan" min="1" max="8" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Potensi Lokal (pasar, koperasi, budaya, alam)</label>
                    <textarea x-model="sekolah.potensi_lokal" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="mb-1 block font-medium text-slate-700">Lingkungan Belajar (fisik, virtual, budaya)</label>
                    <textarea x-model="sekolah.lingkungan_belajar" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                </div>
            </div>
            <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white hover:bg-primary-700 cursor-pointer">
                Simpan Profil Sekolah
            </button>
        </form>
    </div>
    @endif

    {{-- Referensi Terverifikasi --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="mb-4 text-sm font-semibold text-slate-800">Daftar Pustaka / Referensi Terverifikasi</h3>
        <form @submit.prevent="tambahReferensi" class="mb-4 grid grid-cols-1 gap-3 text-xs sm:grid-cols-4">
            <select x-model="refForm.subject_id" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Lintas Mapel (Umum)</option>
                @foreach($subjects as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
            <select x-model="refForm.jenis" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="regulasi">Regulasi / SK</option>
                <option value="buku">Buku Teks</option>
                <option value="panduan">Panduan</option>
                <option value="data">Data Resmi (BPS/dll)</option>
            </select>
            <input type="text" x-model="refForm.sitasi" required placeholder="Sitasi lengkap..." class="rounded-lg border border-slate-300 px-3 py-2 sm:col-span-2">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 font-semibold text-white hover:bg-slate-900 cursor-pointer">
                Tambah Referensi
            </button>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Jenis</th>
                        <th class="px-3 py-2">Mapel</th>
                        <th class="px-3 py-2">Sitasi</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($referensi as $r)
                    <tr>
                        <td class="px-3 py-2 uppercase">{{ $r->jenis }}</td>
                        <td class="px-3 py-2">{{ $r->subject?->name ?? 'Umum' }}</td>
                        <td class="px-3 py-2">{{ $r->sitasi }}</td>
                        <td class="px-3 py-2">
                            <span class="rounded px-2 py-0.5 text-[10px] font-semibold {{ $r->diverifikasi ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $r->diverifikasi ? 'Terverifikasi' : 'Menunggu' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    {{-- Rekap Status Pengesahan Lintas Guru (Admin / Waka / Panitia) --}}
    @if(auth()->user()->hasRole(['admin', 'panitia']))
    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm" x-init="muatRekap()">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-800">Rekap Status Pengesahan Modul Ajar</h3>
            <span class="text-xs text-slate-500" x-text="`Total: ${rekapRingkasan.total || 0} | Menunggu TTD: ${rekapRingkasan.menunggu_ttd || 0} | Disahkan: ${rekapRingkasan.disahkan || 0}`"></span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-left text-slate-600">
                    <tr>
                        <th class="px-3 py-2">Guru</th>
                        <th class="px-3 py-2">Mapel</th>
                        <th class="px-3 py-2">Judul Modul</th>
                        <th class="px-3 py-2">Kode / Versi</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="row in rekapDaftar" :key="row.id">
                        <tr>
                            <td class="px-3 py-2" x-text="row.teacher?.name || '-'"></td>
                            <td class="px-3 py-2" x-text="row.subject?.name || '-'"></td>
                            <td class="px-3 py-2" x-text="row.judul"></td>
                            <td class="px-3 py-2" x-text="(row.kode_dokumen || '-') + ' (v' + row.versi + ')'"></td>
                            <td class="px-3 py-2 uppercase font-semibold" x-text="row.status"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<script>
function modulMaster() {
    return {
        rekapRingkasan: {},
        rekapDaftar: [],
        async muatRekap() {
            const res = await fetch('{{ route("cbt.guru.modul_ajar.rekap_pengesahan") }}', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const d = await res.json();
            this.rekapRingkasan = d.ringkasan || {};
            this.rekapDaftar = d.daftar || [];
        },
        sekolah: {
            jenjang: @json($sekolah?->jenjang ?? 'SMA'),
            kota_tanda_tangan: @json($sekolah?->kota_tanda_tangan ?? ''),
            potensi_lokal: @json($sekolah?->potensi_lokal ?? ''),
            lingkungan_belajar: @json($sekolah?->lingkungan_belajar ?? ''),
            menit_per_jp: {{ (int) ($sekolah?->menit_per_jp ?? 45) }},
            maks_jp_per_pertemuan: {{ (int) ($sekolah?->maks_jp_per_pertemuan ?? 5) }},
        },
        refForm: { subject_id: '', jenis: 'buku', sitasi: '' },
        async simpanSekolah() {
            const res = await fetch('{{ route("cbt.guru.modul_ajar.master.sekolah") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify(this.sekolah)
            });
            const d = await res.json().catch(() => ({}));
            if (window.cbtAlert) {
                window.cbtAlert(res.ok ? 'Profil sekolah berhasil disimpan.' : (d.message || 'Gagal menyimpan'), {
                    title: res.ok ? 'Tersimpan' : 'Gagal',
                    icon: res.ok ? 'success' : 'error',
                });
            } else {
                alert(res.ok ? 'Profil sekolah berhasil disimpan.' : (d.message || 'Gagal menyimpan'));
            }
        },
        async tambahReferensi() {
            const res = await fetch('{{ route("cbt.guru.modul_ajar.master.referensi.store") }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ ...this.refForm, subject_id: this.refForm.subject_id || null })
            });
            if (res.ok) window.location.reload();
        }
    };
}
</script>
@endsection
