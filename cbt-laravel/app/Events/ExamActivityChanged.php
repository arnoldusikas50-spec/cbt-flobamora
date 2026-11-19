<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Penyelarasan S5 (Reverb): sinyal aktivitas ujian untuk dashboard
 * pengawas/admin. Payload sengaja minimal — klien yang menerima sinyal
 * cukup memanggil ulang endpoint /live-stats yang sudah ada, sehingga
 * polling lama tetap menjadi fallback bila WebSocket putus.
 */
class ExamActivityChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $scheduleId,
        public string $kind, // answered|finished|started|violation
        public ?int $attemptId = null,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('cbt-monitoring')];
    }

    public function broadcastAs(): string
    {
        return 'exam.activity';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'schedule_id' => $this->scheduleId,
            'kind' => $this->kind,
            'attempt_id' => $this->attemptId,
            'at' => now()->toIso8601String(),
        ];
    }
}
