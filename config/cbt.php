<?php

return [
    // Satu sumber versi untuk sidebar, footer, dan halaman login.
    'version' => env('CBT_VERSION', '4.2.0'),

    /*
    |--------------------------------------------------------------------------
    | CBT Security Settings
    |--------------------------------------------------------------------------
    */
    'security' => [
        'enable_session_fingerprint' => env('CBT_SESSION_FINGERPRINT', true),
        'single_session_per_student' => env('CBT_SINGLE_SESSION', true),
        'enable_row_locking' => env('CBT_ROW_LOCKING', true),

        // Ambang kunci-otomatis. Hanya berlaku bila jadwal mengaktifkan
        // auto_block_violations; CI4 tidak punya kunci otomatis sama sekali.
        'max_violations' => env('CBT_MAX_VIOLATIONS', 5),

        // blur dan visibilitychange menyala beruntun untuk satu perpindahan jendela — hitung sekali.
        'violation_dedupe_seconds' => env('CBT_VIOLATION_DEDUPE_SECONDS', 3),

        // CI4 membolehkan sandi 6 karakter di Frontend\Profile::changePassword; dinaikkan
        // ke 8 karena akun guru punya akses nilai dan dokumen cetak.
        'password_min_length' => env('CBT_PASSWORD_MIN_LENGTH', 8),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Client (request keluar)
    |--------------------------------------------------------------------------
    | PHP di Windows sering tidak mengisi curl.cainfo/openssl.cafile, sehingga
    | Guzzle menolak sertifikat publik dengan cURL error 60. Bundle Mozilla ini
    | menjaga verifikasi TLS tetap aktif; arahkan CBT_CA_BUNDLE ke CA internal
    | bila server sekolah memakai sertifikat privat.
    */
    'http' => [
        'ca_bundle' => env('CBT_CA_BUNDLE', resource_path('certs/cacert.pem')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Caching TTLs (in seconds)
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => env('CBT_CACHE_ENABLED', true),
        'default_ttl' => env('CBT_CACHE_TTL', 3600),
        'soal_ttl' => env('CBT_CACHE_SOAL_TTL', 7200),
        'jawaban_ttl' => env('CBT_CACHE_JAWABAN_TTL', 1800),
        'nilai_ttl' => env('CBT_CACHE_NILAI_TTL', 3600),
        'token_ttl' => env('CBT_CACHE_TOKEN_TTL', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting (Redis-backed requests per minute)
    |--------------------------------------------------------------------------
    */
    'rate_limit' => [
        'save_jawaban' => env('CBT_RATE_LIMIT_SAVE', 60),
        'ragu_ragu' => env('CBT_RATE_LIMIT_RAGU', 30),
        'get_soal' => env('CBT_RATE_LIMIT_GET_SOAL', 120),
        'api_general' => env('CBT_RATE_LIMIT_API', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Offline Capability Settings (PWA & Client Storage)
    |--------------------------------------------------------------------------
    */
    'offline' => [
        'enable_service_worker' => env('CBT_SERVICE_WORKER', true),
        'enable_indexed_db' => env('CBT_INDEXED_DB', true),
        'sync_interval_ms' => env('CBT_SYNC_INTERVAL_MS', 30000),
        'max_sync_retries' => env('CBT_MAX_SYNC_RETRIES', 3),
        'sync_retry_delay_ms' => env('CBT_SYNC_RETRY_DELAY_MS', 5000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Session & Room Allocation Rules (FR-EX)
    |--------------------------------------------------------------------------
    */
    'allocation' => [
        'enforce_session_window' => env('CBT_ENFORCE_SESSION_WINDOW', false),
        'require_allocation' => env('CBT_REQUIRE_ALLOCATION', false),
        'tolerance_minutes_before' => env('CBT_SESSION_TOLERANCE_BEFORE', 15),
        'tolerance_minutes_after' => env('CBT_SESSION_TOLERANCE_AFTER', 15),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scoring & Evaluation
    |--------------------------------------------------------------------------
    */
    'scoring' => [
        'nilai_min' => 0.0,
        'nilai_max' => 100.0,
        'enable_weighted' => true,
        'recalculate_batch_size' => env('CBT_RECALCULATE_BATCH', 50),
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Trail
    |--------------------------------------------------------------------------
    */
    'audit' => [
        'enabled' => env('CBT_AUDIT_ENABLED', true),
        'retention_days' => env('CBT_AUDIT_RETENTION_DAYS', 365),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ujian Praktik (FR-PR-01/02)
    |--------------------------------------------------------------------------
    | batasan_file per praktik boleh mempersempit daftar ini, tidak melebarkannya:
    | nilai dari kolom tidak pernah dipercaya mentah tanpa dipotong oleh whitelist.
    */
    'praktik' => [
        'upload_dir' => 'uploads/praktik',
        'max_file_size' => env('CBT_PRAKTIK_MAX_SIZE', 10485760),
        'max_files_per_submission' => env('CBT_PRAKTIK_MAX_FILES', 10),
        'max_total_size' => env('CBT_PRAKTIK_MAX_TOTAL', 52428800),
        'extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'webp', 'mp4'],
        'bahasa_pemrograman' => ['php', 'javascript', 'python', 'java', 'c', 'cpp', 'pascal', 'sql', 'html', 'css', 'other'],

        // Deteksi plagiasi dibatasi: CI4 membandingkan seluruh jawaban kelas secara
        // sinkron saat submit (O(n) similar_text) — mudah dibuat macet oleh kelas besar.
        'plagiasi_min_karakter' => env('CBT_PRAKTIK_PLAGIASI_MIN_CHARS', 40),
        'plagiasi_banding' => env('CBT_PRAKTIK_PLAGIASI_COMPARE', 25),
    ],

    /*
    |--------------------------------------------------------------------------
    | Portal mandiri (profil, tanda tangan, dokumen guru)
    |--------------------------------------------------------------------------
    | CI4 mengizinkan `deleteDokumen` menghapus path mana pun yang dikirim lewat
    | GET/POST. Di sini segmen path selalu dari primary key user dan berkas hanya
    | boleh berada di bawah folder profil; jenis serta ukuran diperiksa server.
    */
    'profile' => [
        'upload_dir' => 'uploads/profil',
        'photo_max_size' => env('CBT_PROFILE_PHOTO_MAX_SIZE', 2097152),
        'photo_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'signature_max_bytes' => env('CBT_PROFILE_SIGNATURE_MAX_BYTES', 524288),
        'document_max_size' => env('CBT_PROFILE_DOCUMENT_MAX_SIZE', 5242880),
        'document_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
        'document_max_per_folder' => env('CBT_PROFILE_DOCUMENT_MAX_FILES', 10),

        // Kunci API Gemini diuji ke layanan hanya bila pengguna memintanya; tanpa
        // koneksi, kunci tetap diterima selama formatnya masuk akal.
        'api_key_min_length' => env('CBT_PROFILE_API_KEY_MIN_LENGTH', 20),
        'api_key_test_timeout' => env('CBT_PROFILE_API_KEY_TEST_TIMEOUT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Aset butir soal (gambar & audio pada layar bank soal)
    |--------------------------------------------------------------------------
    | CI4 dan port lama menyimpan apa pun yang dikirim ke uploadImage() apa adanya —
    | termasuk .html/.svg yang kemudian bisa slain antar-peran lewat layar editor.
    | Jenis dan ukuran ditetapkan server dari ISI berkas, dan nama file dibuat server.
    */
    'banksoal' => [
        'image_max_size' => env('CBT_BANKSOAL_IMAGE_MAX', 2097152),
        'image_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'audio_max_size' => env('CBT_BANKSOAL_AUDIO_MAX', 5242880),
        'audio_extensions' => ['mp3', 'wav', 'ogg', 'm4a', 'aac'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Buku nilai guru (port CI4 Controllers/Guru/Nilai.php)
    |--------------------------------------------------------------------------
    | CI4 memakai ambang lulus tetap 75 di ledger rapor tanpa sumber tunggal; nilai KKM
    | bank soal dipakai bila ada, angka ini hanya jaring pengaman bila bank belum diisi.
    */
    'nilai' => [
        'kkm' => env('CBT_NILAI_KKM', 75),
    ],

    /*
    |--------------------------------------------------------------------------
    | Impor berkas (Tujuan Pembelajaran)
    |--------------------------------------------------------------------------
    | CI4 memuat seluruh lembar xlsx ke memori lalu insertBatch tanpa batas. Berkas CSV
    | dibatasi jumlah barisnya supaya satu unggahan tidak mengunci halaman guru.
    */
    'import' => [
        'max_tp_rows' => env('CBT_IMPORT_TP_MAX_ROWS', 500),
        'max_upload_bytes' => env('CBT_IMPORT_TP_MAX_BYTES', 1048576),
    ],
];
