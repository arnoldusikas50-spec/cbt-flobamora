@extends('layouts.cbt_admin')
@section('title', 'Alokasi Waktu')
@section('page-title', 'Alokasi Waktu Ujian')
@section('page-icon', 'bi-clock')
@section('page-subtitle', 'Tentukan slot jam tiap jadwal ujian dan lihat perkiraan waktu pelaksanaannya di setiap sesi')

@section('content')

@php
    $sessionsJson = $sessions->map(fn ($s) => [
        'id'    => $s->id,
        'code'  => $s->code,
        'name'  => $s->name,
        'start' => substr((string) $s->start_time, 0, 5),
        'end'   => substr((string) $s->end_time, 0, 5),
    ])->values();

    // ── Kosakata tombol & kendali — utility Tailwind apa adanya ─────────────
    // Bukan .btn/.form-control milik backend.css, supaya warna & bentuk tidak
    // bergantung pada stylesheet kompatibilitas Bootstrap.
    $btnUtama = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-xs transition no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 bg-primary text-white hover:opacity-90 focus-visible:ring-primary';
    $kendali  = 'rounded-lg border border-line bg-surface py-1.5 px-3 text-xs text-default shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    $selGrid  = 'border border-line px-2 py-2 align-middle';
@endphp

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('cbt.admin.exam.alokasi.index') }}" x-data
      class="mb-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <div class="flex items-center gap-2">
        <label for="tanggal" class="mb-0 block text-xs font-semibold whitespace-nowrap text-slate-600 dark:text-slate-400">Tanggal:</label>
        <select id="tanggal" name="tanggal" @change="$el.form.submit()" class="{{ $kendali }} w-[200px]">
            <option value="">— Semua Tanggal —</option>
            @foreach ($tanggalList as $tgl)
                <option value="{{ $tgl }}" {{ $tanggal === $tgl ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}
                </option>
            @endforeach
        </select>
    </div>

    <x-admin::badge variant="secondary" class="text-[0.75rem]">
        <i class="bi bi-clock mr-1"></i>{{ $sessions->count() }} sesi · {{ $groups->flatten(1)->count() }} jadwal
    </x-admin::badge>
</form>

{{-- session('success') tidak digambar di sini: layouts/cbt_admin sudah meng-include
     partials._flash untuk kunci yang sama, jadi blok ini hanya membuat pesan
     yang sama muncul dua kali. --}}

@if ($groups->isEmpty())
    <x-admin::card class="mb-5" padding="p-0">
        <div class="p-4">
            <div class="py-8 text-center text-slate-400">
                <i class="bi bi-clock-history text-3xl block mb-2"></i>
                <p class="text-sm">Belum ada jadwal ujian untuk dialokasikan waktunya.</p>
            </div>
        </div>
    </x-admin::card>
@elseif ($sessions->isEmpty())
    <x-admin::card class="mb-5" padding="p-0">
        <div class="p-4">
            <div class="py-8 text-center text-slate-400">
                <i class="bi bi-clock text-3xl block mb-2"></i>
                <p class="text-sm">Belum ada sesi ujian. Buat sesi dulu agar perkiraan waktu bisa dihitung.</p>
            </div>
        </div>
    </x-admin::card>
@else
<form method="POST" action="{{ route('cbt.admin.exam.alokasi.save') }}" id="form-alokasi" data-sessions="{{ $sessionsJson->toJson() }}">
    @csrf

    <x-admin::card padding="p-0" class="mb-5">
        <div class="flex items-center gap-2 border-b border-line px-4 py-3 font-semibold justify-between">
            <h4 class="text-sm font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2"><i class="bi bi-clock text-primary"></i> Perkiraan Waktu Pelaksanaan</h4>
            <x-admin::badge variant="info">Maks. slot: <span id="badge-max">{{ $maxJamKe }}</span></x-admin::badge>
        </div>
        <div class="p-0">

            <div class="overflow-x-auto">
                <table class="w-full border-collapse align-middle text-xs" id="tbl-alokasi">
                    <thead class="border-b border-line bg-slate-50/60 dark:bg-slate-850/60 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="{{ $selGrid }} w-[16%] text-center font-bold">Hari &amp; Tanggal</th>
                            <th class="{{ $selGrid }} w-[20%] text-center font-bold">Mapel / Ujian</th>
                            <th class="{{ $selGrid }} w-[14%] text-center font-bold">Kelas</th>
                            <th class="{{ $selGrid }} w-[8%] text-center font-bold">Jam ke</th>
                            @foreach ($sessions as $s)
                                <th class="{{ $selGrid }} text-center font-bold">
                                    {{ $s->code }}<br>
                                    <span class="font-mono text-[0.72rem] font-normal">
                                        {{ substr((string) $s->start_time, 0, 5) }}–{{ substr((string) $s->end_time, 0, 5) }}
                                    </span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($groups as $tgl => $rows)
                            @php $rowSpan = count($rows); @endphp
                            @foreach ($rows as $i => $row)
                                <tr data-id="{{ $row['schedule']->id }}" class="transition hover:bg-slate-50/60 dark:hover:bg-slate-800/40">
                                    @if ($i === 0)
                                        <td class="{{ $selGrid }} text-center font-bold text-slate-700 dark:text-slate-300" rowspan="{{ $rowSpan }}">
                                            {{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}
                                        </td>
                                    @endif
                                    <td class="{{ $selGrid }}">
                                        <span class="font-bold text-primary">{{ $row['mapel'] }}</span>
                                        <div class="text-[0.74rem] text-slate-500">{{ $row['bank'] }} · {{ $row['jenis'] }}</div>
                                    </td>
                                    <td class="{{ $selGrid }} text-center text-[0.8rem]">{{ $row['kelas'] }}</td>
                                    <td class="jam-ke {{ $selGrid }} text-center">
                                        <input class="input-jam mx-auto block w-16 rounded-lg border border-line bg-surface py-1 text-center text-xs font-semibold text-default shadow-xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                               type="number" min="1" max="24" step="1"
                                               name="jam_ke[{{ $row['schedule']->id }}]"
                                               value="{{ $row['jam_ke'] }}"
                                               aria-label="Jam ke- untuk {{ $row['mapel'] }}">
                                    </td>
                                    @foreach ($sessions as $s)
                                        <td class="sesi-cell {{ $selGrid }} text-center font-mono text-[0.78rem] text-slate-500"
                                            data-session="{{ $s->id }}">—</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>
        <div class="border-t border-line px-4 py-3">
            <div class="flex justify-end">
                <button type="submit" class="{{ $btnUtama }}">
                    <i class="bi bi-save" aria-hidden="true"></i> Simpan Alokasi
                </button>
            </div>
        </div>
    </x-admin::card>

</form>
@endif

@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('form-alokasi');
    if (!form) return;

    const sessions = JSON.parse(form.dataset.sessions || '[]');
    const toMinutes = (t) => {
        if (!t || typeof t !== 'string') return null;
        const p = t.split(':');
        if (p.length < 2) return null;
        const h = parseInt(p[0], 10), m = parseInt(p[1], 10);
        if (isNaN(h) || isNaN(m)) return null;
        return h * 60 + m;
    };
    const toTime = (mins) => {
        mins = Math.max(0, Math.round(mins));
        return String(Math.floor(mins / 60)).padStart(2, '0') + ':' + String(mins % 60).padStart(2, '0');
    };

    // Pemecah jendela sesi menjadi N slot — padanan hitungAlokasi() di CI4.
    function splitSession(s, maxJamKe) {
        const start = toMinutes(s.start), end = toMinutes(s.end);
        if (start === null || end === null || end <= start || maxJamKe <= 0) return [];
        const perSlot = (end - start) / maxJamKe;
        const out = [];
        for (let i = 1; i <= maxJamKe; i++) {
            out[i] = {
                start: toTime(start + (i - 1) * perSlot),
                end:   toTime(start + i * perSlot)
            };
        }
        return out;
    }

    function hitung() {
        const inputs = Array.from(document.querySelectorAll('.input-jam'));
        if (!inputs.length) return;

        const maxJamKe = Math.max(1, ...inputs.map(i => parseInt(i.value, 10) || 0));
        const badge = document.getElementById('badge-max');
        if (badge) badge.textContent = maxJamKe;

        const slotsBySession = {};
        sessions.forEach(s => { slotsBySession[s.id] = splitSession(s, maxJamKe); });

        document.querySelectorAll('#tbl-alokasi tbody tr').forEach(tr => {
            const jamKe = parseInt(tr.querySelector('.input-jam')?.value, 10) || 1;
            tr.querySelectorAll('.sesi-cell').forEach(td => {
                const slots = slotsBySession[td.dataset.session];
                const slot = slots && slots[jamKe];
                td.textContent = slot ? (slot.start + ' ~ ' + slot.end) : '—';
            });
        });
    }

    document.addEventListener('input', (e) => {
        if (e.target && e.target.classList.contains('input-jam')) {
            if (parseInt(e.target.value, 10) < 1) e.target.value = 1;
            hitung();
        }
    });

    hitung();
})();
</script>
@endpush
