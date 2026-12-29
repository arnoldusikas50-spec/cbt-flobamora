<?php

namespace App\Http\Controllers;

use App\Http\Requests\Exam\StoreExamScheduleRequest;
use App\Models\ExamSchedule;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExamScheduleController extends Controller
{
    /**
     * List exam schedules with filter & search.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ExamSchedule::with(['questionBank'])
            ->withCount(['attempts', 'results']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('title', 'like', "%{$search}%");
        }

        $schedules = $query->latest()->paginate($request->input('per_page', 15))->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $schedules,
        ]);
    }

    /**
     * Store new Exam Schedule (FR-EX-01).
     */
    public function store(StoreExamScheduleRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $surveySections = $validated['survey_sections'] ?? null;
        unset($validated['survey_sections']);

        if (empty($validated['token']) && ($validated['require_token'] ?? true)) {
            $validated['token'] = strtoupper(Str::random(6));
        }

        $schedule = ExamSchedule::create($validated);

        if (is_array($surveySections)) {
            $this->syncSurveySections($schedule, $surveySections);
        }

        $schedule->load('sections.questionBank');

        return response()->json([
            'success' => true,
            'message' => 'Jadwal ujian berhasil dibuat.',
            'data' => $schedule,
        ], 201);
    }

    /**
     * Show single schedule detail.
     */
    public function show(int $id): JsonResponse
    {
        $schedule = ExamSchedule::with(['questionBank.questions', 'sections.questionBank'])
            ->withCount(['attempts', 'results'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $schedule,
        ]);
    }

    /**
     * Update schedule.
     */
    public function update(StoreExamScheduleRequest $request, int $id): JsonResponse
    {
        $schedule = ExamSchedule::findOrFail($id);
        $validated = $request->validated();
        $hasSurveyPayload = array_key_exists('survey_sections', $validated);
        $surveySections = $validated['survey_sections'] ?? [];
        unset($validated['survey_sections']);

        $schedule->update($validated);

        if ($hasSurveyPayload && is_array($surveySections)) {
            $this->syncSurveySections($schedule, $surveySections);
        }

        $schedule->load('sections.questionBank');

        return response()->json([
            'success' => true,
            'message' => 'Jadwal ujian berhasil diperbarui.',
            'data' => $schedule,
        ]);
    }

    /**
     * Sinkronkan daftar bagian survei (Karakter / Sulingjar) yang menempel pada jadwal reguler.
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    private function syncSurveySections(ExamSchedule $schedule, array $sections): void
    {
        $keptIds = [];
        foreach ($sections as $idx => $sec) {
            $bankId = (int) ($sec['question_bank_id'] ?? 0);
            if ($bankId <= 0) {
                continue;
            }
            $urutan = isset($sec['urutan']) ? (int) $sec['urutan'] : 0;
            // Normalisasi urutan: 0 = sebelum ujian utama, 2+ = sesudah ujian utama.
            if ($urutan === 1) {
                $urutan = 0;
            }

            $record = $schedule->sections()->updateOrCreate(
                ['question_bank_id' => $bankId],
                [
                    'urutan' => $urutan,
                    'duration_minutes' => max(1, (int) ($sec['duration_minutes'] ?? 20)),
                    'randomize_questions' => (bool) ($sec['randomize_questions'] ?? false),
                    'wajib_selesai' => (bool) ($sec['wajib_selesai'] ?? true),
                    'is_active' => true,
                ]
            );
            $keptIds[] = $record->id;
        }

        $schedule->sections()
            ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }

    /**
     * Delete schedule (soft delete).
     */
    public function destroy(Request $request = null, int $id = 0): JsonResponse
    {
        $resolvedId = $id ?: (int) ($request?->input('id_jadwal') ?: $request?->input('id', 0));
        $schedule = ExamSchedule::findOrFail($resolvedId);

        if ($schedule->attempts()->where('status', 'in_progress')->exists()) {
            return response()->json([
                'success' => false,
                'status' => false,
                'message' => 'Tidak dapat menghapus jadwal karena ada siswa yang sedang aktif ujian.',
            ], 422);
        }

        $schedule->delete();

        return response()->json([
            'success' => true,
            'status' => true,
            'message' => 'Jadwal ujian berhasil dihapus.',
        ]);
    }

    /**
     * Bulk delete schedules (paritas CI4 Cbtjadwal::deleteAllJadwal).
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $checked = $request->input('checked', $request->input('ids', []));
        if (is_string($checked)) {
            $checked = json_decode($checked, true) ?: [];
        }
        $checked = (array) $checked;

        if (empty($checked)) {
            return response()->json([
                'success' => false,
                'status' => false,
                'message' => 'Tidak ada data dipilih.',
            ], 422);
        }

        $schedules = ExamSchedule::whereIn('id', $checked)->get();
        $deleted = 0;
        $skipped = 0;

        foreach ($schedules as $s) {
            if ($s->attempts()->where('status', 'in_progress')->exists()) {
                $skipped++;
                continue;
            }
            $s->delete();
            $deleted++;
        }

        return response()->json([
            'success' => true,
            'status' => true,
            'message' => "{$deleted} jadwal berhasil dihapus." . ($skipped > 0 ? " ({$skipped} dilewati karena sedang berjalan)" : ''),
            'data' => [
                'deleted' => $deleted,
                'skipped' => $skipped,
            ],
        ]);
    }

    /**
     * Toggle status (active, draft, closed) (FR-EX-02).
     */
    public function toggleStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:draft,active,closed'],
        ]);

        $schedule = ExamSchedule::findOrFail($id);
        $schedule->status = $request->input('status');
        $schedule->save();

        return response()->json([
            'success' => true,
            'status' => true,
            'message' => "Status jadwal berhasil diubah ke {$schedule->status}.",
            'data' => [
                'id' => $schedule->id,
                'status' => $schedule->status,
            ],
        ]);
    }

    /**
     * Toggle aktif / nonaktif jadwal via AJAX (paritas CI4 Cbtjadwal::aktifkan_jadwal).
     */
    public function aktifkanJadwal(Request $request): JsonResponse
    {
        $id = (int) ($request->input('id_jadwal') ?: $request->input('id', 0));
        $method = $request->input('method');

        $schedule = ExamSchedule::findOrFail($id);

        if ($method !== null) {
            // method 1 -> nonaktifkan ('closed' / 'draft'), method 0 -> aktifkan ('active')
            $newStatus = ((string) $method === '1' || $method === 1) ? 'closed' : 'active';
        } else {
            $newStatus = $schedule->status === 'active' ? 'closed' : 'active';
        }

        $schedule->status = $newStatus;
        $schedule->save();

        return response()->json([
            'success' => true,
            'status' => true,
            'message' => "Status jadwal berhasil diubah ke {$newStatus}.",
            'data' => [
                'id' => $schedule->id,
                'status' => $schedule->status,
            ],
        ]);
    }

    /**
     * Generate or rotate exam token (FR-EX-02 / Cbttoken.php).
     */
    public function generateToken(Request $request, int $id): JsonResponse
    {
        $schedule = ExamSchedule::findOrFail($id);

        $newToken = strtoupper(Str::random(6));
        $validityMinutes = $request->input('validity_minutes', 120);

        $schedule->token = $newToken;
        $schedule->token_expires_at = Carbon::now()->addMinutes((int) $validityMinutes);
        $schedule->save();

        return response()->json([
            'success' => true,
            'message' => 'Token ujian baru berhasil dibuat.',
            'data' => [
                'schedule_id' => $schedule->id,
                'token' => $schedule->token,
                'expires_at' => $schedule->token_expires_at->toIso8601String(),
            ],
        ]);
    }
}
