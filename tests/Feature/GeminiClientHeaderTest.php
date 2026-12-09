<?php

use App\Services\GeminiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('mengirim kunci Gemini lewat header, bukan query string', function () {
    config(['ai.gemini.max_retries' => 1]);

    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => '{"materi_units":[]}']]],
                'finishReason' => 'STOP',
            ]],
            'usageMetadata' => ['totalTokenCount' => 5],
        ]),
    ]);

    $json = (new GeminiClient())->kirimJson('kunci-uji', 'halo');

    expect($json)->toBe(['materi_units' => []]);

    Http::assertSent(function ($request) {
        return ! str_contains($request->url(), 'key=')
            && $request->hasHeader('x-goog-api-key', 'kunci-uji')
            && str_contains($request->url(), ':generateContent');
    });
});
