    @if (!empty($cakupanCp) && $cakupanCp['total'] > 0)
    <!-- Cakupan CP 046 dihitung server dari relasi TP → CP, bukan dari kutipan AI -->
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1.5 border-b border-slate-200 bg-slate-50/60 px-4 py-2.5" id="tp-cakupan-cp" role="group" aria-label="Ketercakupan Capaian Pembelajaran">
        <span class="inline-flex items-center gap-1 whitespace-nowrap text-[0.7rem] font-semibold uppercase tracking-wide text-slate-500">
            <i class="ri ri-focus-3-line text-primary-600" aria-hidden="true"></i>Cakupan CP 046
        </span>

        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[0.7rem] font-bold {{ $cakupanCp['persen'] >= 70 ? 'border-emerald-300 bg-emerald-50 text-emerald-700' : 'border-amber-300 bg-amber-50 text-amber-700' }}">
            {{ $cakupanCp['tercakup'] }}/{{ $cakupanCp['total'] }} CP ({{ $cakupanCp['persen'] }}%)
        </span>

        <span class="h-2 w-24 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ (int) round($cakupanCp['persen']) }}" aria-label="{{ $cakupanCp['persen'] }}% CP tercakup">
            <span class="block h-full rounded-full {{ $cakupanCp['persen'] >= 70 ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ min(100, max(0, (float) $cakupanCp['persen'])) }}%"></span>
        </span>

        <span class="hidden h-4 w-px bg-slate-300 sm:block" aria-hidden="true"></span>

        @foreach (array_slice($cakupanCp['baris'], 0, 24) as $barisCp)
            @php
                $judulCp = $barisCp['tercakup']
                    ? 'Dicakup oleh TP: '.implode(', ', $barisCp['oleh'])
                    : 'Belum ada TP yang mencakup CP ini';
            @endphp
            <span class="inline-flex max-w-[11rem] items-center rounded-full border px-2 py-0.5 text-[0.68rem] {{ $barisCp['tercakup'] ? 'border-emerald-200 bg-white text-emerald-700' : 'border-amber-200 bg-white text-amber-700' }}"
                  title="{{ $judulCp }}{{ $barisCp['elemen'] !== '' ? ' — '.$barisCp['elemen'] : '' }}">
                <i class="ri {{ $barisCp['tercakup'] ? 'ri-checkbox-circle-line' : 'ri-error-warning-line' }} mr-1 shrink-0" aria-hidden="true"></i>
                <span class="sr-only">{{ $barisCp['tercakup'] ? 'Sudah tercakup: ' : 'Belum tercakup: ' }}</span>
                <span class="shrink-0 font-mono font-semibold">{{ $barisCp['cp']->kode }}</span>
                @if ($barisCp['elemen'] !== '')
                    <span class="ml-1 min-w-0 truncate opacity-80">· {{ $barisCp['elemen'] }}</span>
                @endif
            </span>
        @endforeach

        @if (count($cakupanCp['baris']) > 24)
            <span class="text-[0.68rem] text-slate-500">+{{ count($cakupanCp['baris']) - 24 }} CP lain</span>
        @endif
    </div>
    @endif
