<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Document\ExcelImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessExcelImport implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public array $importData,
        public int $userId,
    ) {}

    public function handle(): void
    {
        $user = User::find($this->userId);
        if (! $user) {
            Log::error('ProcessExcelImport: User not found (id='.$this->userId.')');
            return;
        }

        $service = app(ExcelImportService::class);
        $result = $service->process([
            'user' => $user,
            'module' => $this->importData['module'],
            'file' => $this->importData['file'],
        ]);

        if (! $result['success']) {
            Log::error('ProcessExcelImport failed: '.json_encode($result['errors']));
        }
    }
}
