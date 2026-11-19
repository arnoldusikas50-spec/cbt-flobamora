<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * TelegramService — pengirim notifikasi ke satu grup/channel Telegram.
 *
 * Port dari CI4 App\Services\TelegramService. Konfigurasi diambil dari
 * tabel `app_settings`:
 *   telegram_bot_token : token bot dari @BotFather
 *   telegram_chat_id   : id grup/channel tujuan
 *
 * Prinsip:
 *  - Notifikasi TIDAK boleh menggagalkan alur bisnis. Semua error ditangkap,
 *    hanya dicatat ke log, dan pemanggil tetap jalan.
 *  - Format HTML dipakai agar bisa link & tebal; bila Telegram menolak
 *    entitas HTML, pesan dikirim ulang sebagai teks biasa.
 */
class TelegramService
{
    protected string $token = '';

    protected string $chatId = '';

    // Timeout sengaja pendek supaya halaman tidak ikut menggantung.
    protected int $connectTimeout = 5;

    protected int $timeout = 8;

    public function __construct(?AppSetting $setting = null)
    {
        $setting = $setting ?? AppSetting::instance();

        $this->token = trim((string) ($setting->telegram_bot_token ?? ''));
        $this->chatId = trim((string) ($setting->telegram_chat_id ?? ''));
    }

    /**
     * True bila token + chat id sudah diisi.
     */
    public function isEnabled(): bool
    {
        return $this->token !== '' && $this->chatId !== '';
    }

    /**
     * Informasi bot (dipakai untuk tombol "Kirim Pesan Tes").
     *
     * @return array{ok: bool, message: string, data?: array}
     */
    public function getMe(): array
    {
        return $this->request('getMe');
    }

    /**
     * Kirim pesan ke grup tujuan.
     *
     * @param  string  $text  Isi pesan (mendukung HTML dasar Telegram).
     * @param  array  $opts  Opsi tambahan, mis. ['disable_notification' => true].
     * @return array{ok: bool, message: string}
     */
    public function send(string $text, array $opts = []): array
    {
        if (! $this->isEnabled()) {
            return [
                'ok' => false,
                'message' => 'Integrasi Telegram belum dikonfigurasi (token/chat id kosong).',
            ];
        }

        $payload = array_merge([
            'chat_id' => $this->chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ], $opts);

        $res = $this->request('sendMessage', $payload);

        if (! $res['ok'] && str_contains(strtolower($res['message']), 'parse entities')) {
            // Format HTML tidak valid → kirim ulang sebagai teks biasa.
            $res = $this->request('sendMessage', array_merge($payload, [
                'text' => html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5),
                'parse_mode' => '',
            ]));
        }

        return $res;
    }

    /**
     * Panggilan API Telegram. Selalu mengembalikan array, tidak pernah melempar error.
     *
     * @return array{ok: bool, message: string, data?: array}
     */
    protected function request(string $method, array $payload = []): array
    {
        if ($this->token === '') {
            return ['ok' => false, 'message' => 'Bot token belum diisi.'];
        }

        $url = 'https://api.telegram.org/bot'.$this->token.'/'.$method;

        try {
            $res = Http::timeout($this->timeout)
                ->connectTimeout($this->connectTimeout)
                ->post($url, $payload);

            $body = $res->body();
            $code = $res->status();

            if ($res->failed() || $body === '') {
                $message = 'Gagal menghubungi Telegram: HTTP '.$code;

                Log::warning('[Telegram] '.$method.': '.$message);

                return ['ok' => false, 'message' => $message];
            }

            $json = json_decode($body, true) ?? [];
            $ok = (bool) ($json['ok'] ?? false);
            $desc = (string) ($json['description'] ?? '');

            if ($ok) {
                $botName = (string) ($json['result']['username'] ?? '');

                return [
                    'ok' => true,
                    'message' => 'Berhasil dikirim',
                    'data' => ['bot' => $botName, 'chat_id' => $this->chatId],
                ];
            }

            $message = $desc !== '' ? $desc : 'Telegram menolak permintaan (HTTP '.$code.')';

            Log::error('[Telegram] '.$method.': '.$message.' — periksa Bot Token & Chat ID di Pengaturan → Notifikasi.');

            return ['ok' => false, 'message' => $message];
        } catch (\Throwable $e) {
            Log::error('[Telegram] '.$method.' exception: '.$e->getMessage());

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
