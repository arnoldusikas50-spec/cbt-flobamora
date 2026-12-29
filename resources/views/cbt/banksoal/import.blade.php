@extends('layouts.cbt_admin')

@section('title', 'Import Bank Soal')
@section('page-title', 'Import Bank Soal')
@section('page-icon', 'ri-upload-cloud-2-line')
@section('page-subtitle', 'Unggah naskah soal Word (.docx) dan pratinjau hasil pembacaan sebelum disimpan ke bank soal')

@section('page-actions')
    <x-admin::button variant="secondary" size="sm" icon="ri ri-arrow-left-line" href="{{ route('cbt.admin.bank_soal') }}">
        Kembali ke Daftar Bank
    </x-admin::button>
@endsection

@section('content')
<div class="fade-in-up space-y-5">

<x-admin::card class="mb-5 overflow-hidden" padding="p-0">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-surface px-4 py-3.5">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary-500/15 font-bold text-primary-600 dark:text-primary-400">
                <i class="ri ri-file-word-2-line text-lg" aria-hidden="true"></i>
            </div>
            <div>
                <h5 class="mb-0 text-sm sm:text-base font-bold text-ink-strong">
                    Upload Soal: <span class="text-primary-600 dark:text-primary-400">{{ $bank->name }}</span>
                </h5>
                <span class="text-xs text-ink-muted">
                    Kode: <strong class="font-mono text-ink-strong">{{ $bank->code }}</strong> · Tingkat: Kelas {{ $bank->level ?? '-' }} · Total Soal Saat Ini: <strong class="text-ink-strong">{{ $bank->total_questions }}</strong> Butir
                </span>
            </div>
        </div>
        <x-admin::badge variant="primary" class="font-mono">{{ $bank->code }}</x-admin::badge>
    </div>

    <div class="p-4 sm:p-5">
        <!-- Baris Kontrol Import: Download Template, Pilih File, dan Upload DB -->
        <div class="mb-4 grid grid-cols-12 items-center gap-3">
            <div class="col-span-12 md:col-span-4">
                <x-admin::button variant="success" size="md" icon="ri ri-download-line"
                    href="{{ asset('assets/format/format_soal_akm.docx') }}"
                    download="Template_Soal_{{ $bank->code }}.docx"
                    class="w-full h-[38px]">
                    Download Template Word
                </x-admin::button>
            </div>
            <div class="col-span-12 md:col-span-5">
                <form id="formPreviewWord" class="m-0">
                    <div class="flex h-[38px] w-full items-center gap-2 rounded-lg border border-line-strong bg-surface px-2.5 text-xs text-ink shadow-xs transition hover:border-primary-500/60 focus-within:ring-2 focus-within:ring-primary-500/20">
                        <i class="ri ri-file-word-2-line text-primary-600 dark:text-primary-400 text-base shrink-0" aria-hidden="true"></i>
                        <input type="file" name="upload_file" id="upload-word" accept=".docx" aria-label="Pilih file Word (.docx)"
                               class="w-full min-w-0 cursor-pointer text-xs text-ink-muted file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-primary-600 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-primary-700 focus:outline-none">
                    </div>
                </form>
            </div>
            <div class="col-span-12 md:col-span-3">
                <x-admin::button type="button" variant="primary" size="md" icon="ri ri-upload-cloud-2-fill" id="btnUploadDb" disabled class="w-full h-[38px]">
                    <span id="btnUploadDbLabel">Upload Ke Database</span>
                </x-admin::button>
            </div>
        </div>

        <label class="mb-4 inline-flex cursor-pointer items-center gap-2 rounded-lg border border-line bg-surface-muted px-3 py-2 text-xs font-medium text-ink-strong transition hover:border-primary-500/40" for="replaceExisting">
            <input type="checkbox" id="replaceExisting" value="1"
                   class="h-4 w-4 cursor-pointer rounded border-line-strong accent-primary-600">
            <span>Gantikan (replace) seluruh butir soal yang sudah ada di bank ini</span>
        </label>

        <!-- Wadah Preview File Word yang Diparse Mammoth JS -->
        <div id="file-preview" class="relative mt-1 min-h-[380px] max-h-[650px] overflow-y-auto rounded-xl border border-dashed border-line-strong bg-surface-muted/50 p-4 text-ink [&>table]:my-3 [&>table]:w-full [&>table]:border-collapse [&>table]:bg-surface [&>table]:text-[0.82rem] [&_th]:border [&_th]:border-line-strong [&_th]:bg-surface-muted [&_th]:px-2.5 [&_th]:py-1.5 [&_th]:text-ink-strong [&_td]:border [&_td]:border-line-strong [&_td]:px-2.5 [&_td]:py-1.5 [&_td]:align-top [&_img]:my-1.5 [&_img]:inline-block [&_img]:h-auto [&_img]:max-h-[250px] [&_img]:max-w-full [&_img]:rounded-md">
            <div class="flex flex-col items-center justify-center py-14 text-ink-muted" id="preview-placeholder">
                <i class="ri ri-file-text-line text-5xl mb-2 opacity-30" aria-hidden="true"></i>
                <p class="mb-0 font-semibold text-sm text-ink-strong">Belum ada file yang dipilih untuk dipreview.</p>
                <small class="text-xs text-ink-muted mt-0.5">Pilih file .docx pada formulir di atas untuk melihat pratinjau soal.</small>
            </div>
        </div>
    </div>
</x-admin::card>
</div>
@endsection

@push('scripts')
{{-- SweetAlert2 sudah dimuat layout admin; jszip + mammoth dari aset lokal karena
     jaringan sekolah tidak selalu punya akses CDN. --}}
<script src="{{ asset('assets/plugins/jszip/jszip.min.js') }}"></script>
<script src="{{ asset('assets/app/js/mammoth.browser.min.js') }}"></script>

{{-- Konfigurasi server untuk modul JS impor bank soal (resources/js/cbt/banksoal/). --}}
<script id="cbt-import-config" type="application/json">
{!! json_encode([
    'bankId' => (int) $bank->id,
    'importUrl' => route('cbt.question_banks.questions.import_store', $bank->id),
    'backUrl' => route('cbt.admin.bank_soal'),
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
@vite(['resources/js/cbt/banksoal/import.js'])
@endpush
