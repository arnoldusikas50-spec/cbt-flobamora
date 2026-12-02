<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Sinyal real-time dari aksi pengawas/panitia menuju layar ujian siswa.
 *
 * Payload sengaja minimal: klien yang menerima sinyal langsung memanggil
 * endpoint otoritatif GET /cbt/attempts/{id}/status untuk menyinkronkan
 * sisa waktu, status blokir, paksa selesai, atau ulang ujian.
 */
class ProctorActionApplied implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $attemptId,
        public string $actionType,
    ) {}

    /**
     * Siarkan sinyal aksi pengawas secara aman; kegagalan Reverb tidak boleh
     * menggagalkan transaksi aksi pengawas.
     */
    public static function notify(int $attemptId, string $actionType): void
    {
        try {
            static::dispatch($attemptId, $actionType);
        } catch (\Throwable) {
            // Abaikan — polling 20 detik di sisi siswa tetap menjadi fallback.
        }
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel("exam.attempt.{$this->attemptId}")];
    }

    public function broadcastAs(): string
    {
        return 'proctor.action';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'attempt_id' => $this->attemptId,
            'action_type' => $this->actionType,
            'at' => now()->toIso8601String(),
        ];
    }
}
