<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Document Management — Default Storage Disks
    |--------------------------------------------------------------------------
    |
    | Disks used for temporary import files and generated export files.
    */
    'disks' => [
        'imports' => 'local',
        'exports' => 'local',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Import Modules
    |--------------------------------------------------------------------------
    |
    | Modules that support Excel/CSV import. Keys are module slugs used in
    * the document_imports table.
    */
    'import_modules' => [
        'siswa'      => 'Data Siswa',
        'guru'       => 'Data Guru',
        'kelas'      => 'Data Kelas',
        'mapel'      => 'Data Mapel',
        'bank_soal'  => 'Bank Soal',
        'nilai'      => 'Nilai',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Export Modules
    |--------------------------------------------------------------------------
    |
    | Modules that support Excel/Word/PDF export.
    */
    'export_modules' => [
        'siswa'         => 'Data Siswa',
        'hasil_ujian'   => 'Hasil Ujian',
        'rekap_nilai'   => 'Rekap Nilai',
        'analisis_soal' => 'Analisis Butir Soal',
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Export Formats
    |--------------------------------------------------------------------------
    */
    'export_formats' => ['xlsx', 'docx', 'pdf'],

    /*
    |--------------------------------------------------------------------------
    | File Size Limits (in kilobytes)
    |--------------------------------------------------------------------------
    */
    'max_import_size' => 10240, // 10 MB

    /*
    |--------------------------------------------------------------------------
    | Queue / Background Processing
    |--------------------------------------------------------------------------
    |
    | When true, large imports and exports are dispatched to queue jobs
    | instead of running inline.
    */
    'use_queue' => false,

    /*
    |--------------------------------------------------------------------------
    | Temporary File Retention (hours)
    |--------------------------------------------------------------------------
    |
    | Generated export files older than this will be cleaned up.
    */
    'export_retention_hours' => 24,

    /*
    |--------------------------------------------------------------------------
    | Document Templates Directory
    |--------------------------------------------------------------------------
    */
    'template_path' => resource_path('document-templates'),

];
