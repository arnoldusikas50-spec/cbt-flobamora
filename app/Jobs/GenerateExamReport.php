<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Document\ExcelExportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateExamReport implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public array $exportData,
        public int $userId,
    ) {}

    public function handle(): void
    {
        $user = User::find($this->userId);
        if (! $user) {
            Log::error('GenerateExamReport: User not found (id='.$this->userId.')');
            return;
        }

        $service = app(ExcelExportService::class);
        $result = $service->process([
            'user' => $user,
            'module' => $this->exportData['module'],
            'format' => $this->exportData['format'],
            'filters' => $this->exportData['filters'] ?? [],
        ]);

        if (! $result['success']) {
            Log::error('GenerateExamReport failed: '.json_encode($result['errors']));
        }
    }
}
