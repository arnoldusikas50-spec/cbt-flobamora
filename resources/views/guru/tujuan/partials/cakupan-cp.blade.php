    @if (!empty($cakupanCp) && $cakupanCp['total'] > 0)
    <!-- Cakupan CP 046 dihitung server dari relasi TP → CP, bukan dari kutipan AI -->
    <div class="flex flex-wrap items-center gap-2 border-b bg-white px-3 py-2" id="tp-cakupan-cp">
        <small class="whitespace-nowrap font-semibold text-slate-500"><i class="ri ri-focus-3-line mr-1"></i>Cakupan CP 046:</small>
        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[0.7rem] font-bold {{ $cakupanCp['persen'] >= 70 ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-amber-300 bg-amber-50 text-amber-700' }}">
            {{ $cakupanCp['tercakup'] }}/{{ $cakupanCp['total'] }} CP ({{ $cakupanCp['persen'] }}%)
        </span>
        @foreach (array_slice($cakupanCp['baris'], 0, 24) as $barisCp)
            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[0.68rem] {{ $barisCp['tercakup'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700' }}"
                  title="{{ $barisCp['tercakup'] ? 'Dicakup oleh TP: '.implode(', ', $barisCp['oleh']) : 'Belum ada TP yang mencakup CP ini' }}">
                <i class="ri {{ $barisCp['tercakup'] ? 'ri-checkbox-circle-line' : 'ri-error-warning-line' }} mr-1"></i>
                {{ $barisCp['cp']->kode }}@php $elemenTampil = $barisCp['cp']->elemen->pluck('nama')->implode(', '); if ($elemenTampil === '') { $elemenTampil = (string) ($barisCp['cp']->elemen_cp ?? ''); } @endphp{{ $elemenTampil !== '' ? ' · '.$elemenTampil : '' }}
            </span>
        @endforeach
        @if (count($cakupanCp['baris']) > 24)
            <span class="text-[0.68rem] text-slate-500">+{{ count($cakupanCp['baris']) - 24 }} CP lain</span>
        @endif
    </div>
    @endif
