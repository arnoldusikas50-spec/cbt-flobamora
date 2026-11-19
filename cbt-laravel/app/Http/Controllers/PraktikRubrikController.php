<?php

namespace App\Http\Controllers;

use App\Http\Requests\Praktik\StoreRubrikLevelRequest;
use App\Http\Requests\Praktik\StoreRubrikRequest;
use App\Http\Requests\Praktik\UpdateRubrikLevelRequest;
use App\Http\Requests\Praktik\UpdateRubrikRequest;
use App\Models\Praktik;
use App\Models\PraktikRubrik;
use App\Models\PraktikRubrikLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PraktikRubrikController extends Controller
{
    /* ------------------------------------------------------------------
     | Rubrik CRUD (FR-PR-01)
     ------------------------------------------------------------------ */

    public function index(int $praktikId): JsonResponse
    {
        $praktik = Praktik::findOrFail($praktikId);

        $rubriks = $praktik->rubriks()->with('levels')->orderBy('urutan')->get();

        return response()->json([
            'success' => true,
            'data' => $rubriks,
        ]);
    }

    public function store(StoreRubrikRequest $request, int $praktikId): JsonResponse
    {
        $praktik = Praktik::findOrFail($praktikId);

        $data = $request->validated();
        $data['praktik_id'] = $praktikId;
        $data['urutan'] = $data['urutan'] ?? ($praktik->rubriks()->max('urutan') ?? 0) + 1;

        $rubrik = PraktikRubrik::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Rubrik penilaian berhasil ditambahkan.',
            'data' => $rubrik->load('levels'),
        ], 201);
    }

    public function update(UpdateRubrikRequest $request, int $rubrikId): JsonResponse
    {
        $rubrik = PraktikRubrik::findOrFail($rubrikId);

        $rubrik->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Rubrik berhasil diperbarui.',
            'data' => $rubrik->fresh()->load('levels'),
        ]);
    }

    public function destroy(int $rubrikId): JsonResponse
    {
        $rubrik = PraktikRubrik::findOrFail($rubrikId);
        $rubrik->delete();

        return response()->json([
            'success' => true,
            'message' => 'Rubrik berhasil dihapus.',
        ]);
    }

    /* ------------------------------------------------------------------
     | Rubrik Level CRUD
     ------------------------------------------------------------------ */

    public function storeLevel(StoreRubrikLevelRequest $request, int $rubrikId): JsonResponse
    {
        $rubrik = PraktikRubrik::findOrFail($rubrikId);

        $data = $request->validated();
        $data['rubrik_id'] = $rubrikId;

        $level = PraktikRubrikLevel::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Level rubrik berhasil ditambahkan.',
            'data' => $level,
        ], 201);
    }

    public function updateLevel(UpdateRubrikLevelRequest $request, int $levelId): JsonResponse
    {
        $level = PraktikRubrikLevel::findOrFail($levelId);

        $level->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Level rubrik berhasil diperbarui.',
            'data' => $level->fresh(),
        ]);
    }

    public function destroyLevel(int $levelId): JsonResponse
    {
        $level = PraktikRubrikLevel::findOrFail($levelId);
        $level->delete();

        return response()->json([
            'success' => true,
            'message' => 'Level rubrik berhasil dihapus.',
        ]);
    }
}
