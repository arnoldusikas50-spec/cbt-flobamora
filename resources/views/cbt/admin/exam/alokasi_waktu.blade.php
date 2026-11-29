@extends('layouts.cbt_admin')
@section('title', 'Alokasi Waktu')
@section('page-title', 'Alokasi Waktu Ujian')
@section('page-icon', 'ri-time-line')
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
@endphp

{{-- ── Toolbar ──────────────────────────────────────────────────────────────── --}}
<form method="GET" action="{{ route('cbt.admin.exam.alokasi.index') }}" x-data
      class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
    <div class="flex items-center gap-2">
        <label for="tanggal" class="mb-0 block text-xs font-semibold whitespace-nowrap text-ink-muted">Tanggal:</label>
        <select id="tanggal" name="tanggal" @change="$el.form.submit()"
                class="w-[200px] rounded-lg border border-line bg-surface px-3 py-1.5 text-xs text-ink-strong shadow-xs transition focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary">
            <option value="">— Semua Tanggal —</option>
            @foreach ($tanggalList as $tgl)
                <option value="{{ $tgl }}" {{ $tanggal === $tgl ? 'selected' : '' }}>
                    {{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}
                </option>
            @endforeach
        </select>
    </div>

    <x-admin::badge variant="secondary" class="text-[0.75rem]">
        <i class="ri ri-time-line mr-1"></i>{{ $sessions->count() }} sesi · {{ $groups->flatten(1)->count() }} jadwal
    </x-admin::badge>
</form>

@if ($groups->isEmpty())
    <x-admin::card class="mb-5" padding="p-6">
        <x-admin::empty-state icon="ri-history-line" message="Belum ada jadwal ujian untuk dialokasikan waktunya." />
    </x-admin::card>
@elseif ($sessions->isEmpty())
    <x-admin::card class="mb-5" padding="p-6">
        <x-admin::empty-state icon="ri-time-line" message="Belum ada sesi ujian. Buat sesi dulu agar perkiraan waktu bisa dihitung." />
    </x-admin::card>
@else
<form method="POST" action="{{ route('cbt.admin.exam.alokasi.save') }}" id="form-alokasi" data-sessions="{{ $sessionsJson->toJson() }}">
    @csrf

    <x-admin::card title="Perkiraan Waktu Pelaksanaan" icon="ri ri-time-line" padding="p-0" class="mb-5">
        <x-slot:actions>
            <x-admin::badge variant="info">Maks. slot: <span id="badge-max">{{ $maxJamKe }}</span></x-admin::badge>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse align-middle text-xs" id="tbl-alokasi">
                <thead class="border-b border-line bg-surface-muted text-xs font-semibold text-ink-muted uppercase tracking-wider">
                    <tr>
                        <th scope="col" class="w-[16%] border border-line px-2 py-2.5 text-center font-bold">Hari &amp; Tanggal</th>
                        <th scope="col" class="w-[20%] border border-line px-2 py-2.5 text-center font-bold">Mapel / Ujian</th>
                        <th scope="col" class="w-[14%] border border-line px-2 py-2.5 text-center font-bold">Kelas</th>
                        <th scope="col" class="w-[8%] border border-line px-2 py-2.5 text-center font-bold">Jam ke</th>
                        @foreach ($sessions as $s)
                            <th scope="col" class="border border-line px-2 py-2.5 text-center font-bold">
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
                            <tr data-id="{{ $row['schedule']->id }}" class="transition hover:bg-surface-muted">
                                @if ($i === 0)
                                    <td class="border border-line px-2 py-2 text-center align-middle font-bold text-ink-strong" rowspan="{{ $rowSpan }}">
                                        {{ \Carbon\Carbon::parse($tgl)->translatedFormat('D, d M Y') }}
                                    </td>
                                @endif
                                <td class="border border-line px-2 py-2 align-middle">
                                    <span class="font-bold text-primary">{{ $row['mapel'] }}</span>
                                    <div class="text-[0.74rem] text-ink-muted">{{ $row['bank'] }} · {{ $row['jenis'] }}</div>
                                </td>
                                <td class="border border-line px-2 py-2 text-center align-middle text-[0.8rem] text-ink">{{ $row['kelas'] }}</td>
                                <td class="jam-ke border border-line px-2 py-2 text-center align-middle">
                                    <input class="input-jam mx-auto block w-16 rounded-lg border border-line bg-surface py-1 text-center text-xs font-semibold text-ink-strong shadow-xs focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                           type="number" min="1" max="24" step="1"
                                           name="jam_ke[{{ $row['schedule']->id }}]"
                                           value="{{ $row['jam_ke'] }}"
                                           aria-label="Jam ke- untuk {{ $row['mapel'] }}">
                                </td>
                                @foreach ($sessions as $s)
                                    <td class="sesi-cell border border-line px-2 py-2 text-center align-middle font-mono text-[0.78rem] text-ink-muted"
                                        data-session="{{ $s->id }}">—</td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end border-t border-line bg-surface-muted/40 px-4 py-3">
            <x-admin::button type="submit" variant="primary" size="sm" icon="ri ri-save-line">Simpan Alokasi</x-admin::button>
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
