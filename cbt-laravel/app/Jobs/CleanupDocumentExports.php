<?php

namespace App\Jobs;

use App\Models\ExportHistory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Log;

class CleanupDocumentExports implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $retentionHours = 24,
    ) {}

    public function handle(): void
    {
        $cutoff = now()->subHours($this->retentionHours);

        $exports = ExportHistory::where('created_at', '<', $cutoff)
            ->whereNotNull('file_path')
            ->get();

        foreach ($exports as $export) {
            if ($export->file_path && Storage::disk('local')->exists($export->file_path)) {
                Storage::disk('local')->delete($export->file_path);
            }

            $export->update(['file_path' => null, 'status' => 'expired']);
        }

        Log::info('CleanupDocumentExports: cleaned {count} exports', ['count' => $exports->count()]);
    }
}
