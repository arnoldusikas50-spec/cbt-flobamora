<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Penyedia AI untuk penilaian esai (FR-SC-05)
    |--------------------------------------------------------------------------
    */

    'provider' => env('AI_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Gemini (Google Generative AI)
    |--------------------------------------------------------------------------
    | Kunci API disimpan di .env sebagai AI_GEMINI_API_KEY dan
    | jangan pernah commit ke repo. Model default gemini-3.5-flash-lite.
    */

    'gemini' => [
        'api_key' => env('AI_GEMINI_API_KEY'),
        'model' => env('AI_GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'image_model' => env('AI_GEMINI_IMAGE_MODEL', 'imagen-3.0-generate-002'),
        'base_uri' => env('AI_GEMINI_BASE_URI', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('AI_GEMINI_TIMEOUT', 30),
        'max_retries' => (int) env('AI_GEMINI_MAX_RETRIES', 3),
        'retry_base_delay' => (int) env('AI_GEMINI_RETRY_BASE_DELAY', 2), // detik
    ],

    /*
    |--------------------------------------------------------------------------
    | Ambang nilai lulus default untuk esai (dipakai jika guru belum menetapkan)
    |--------------------------------------------------------------------------
    */

    'passing_grade' => (float) env('AI_PASSING_GRADE', 75.0),

];
