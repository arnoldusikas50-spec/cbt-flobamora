<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParticipantNumberController extends Controller
{
    /**
     * Tampilkan halaman generator nomor peserta ujian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $selectedClassId = $request->input('classroom_id', $classrooms->first()?->id);
        $isAllClasses = $selectedClassId === 'all';
        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', '');

        $baseQuery = Student::query()
            ->when(! $isAllClasses && $selectedClassId, fn ($q) => $q->where('classroom_id', $selectedClassId));

        $hasTarget = $isAllClasses || (bool) $selectedClassId;
        $totalSiswa = $hasTarget ? (clone $baseQuery)->count() : 0;
        $sudahAda = $hasTarget
            ? (clone $baseQuery)->whereNotNull('participant_number')->where('participant_number', '!=', '')->count()
            : 0;
        $belumAda = max(0, $totalSiswa - $sudahAda);

        $students = $hasTarget
            ? (clone $baseQuery)
                ->with('classroom:id,name')
                ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('participant_number', 'like', "%{$search}%");
                }))
                ->when($status === 'tersedia', fn ($q) => $q->whereNotNull('participant_number')->where('participant_number', '!=', ''))
                ->when($status === 'kosong', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('participant_number')->orWhere('participant_number', '')))
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString()
            : collect();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'classrooms' => $classrooms,
                    'students' => $students,
                ],
            ]);
        }

        return view('cbt.admin.exam.nomor_peserta', compact(
            'classrooms',
            'selectedClassId',
            'students',
            'totalSiswa',
            'sudahAda',
            'belumAda',
            'search',
            'status'
        ));
    }

    /**
     * Generate nomor peserta ujian massal berdasarkan template format.
     */
    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'scope' => 'nullable|in:kelas,semua',
            'classroom_id' => 'required_unless:scope,semua|nullable|exists:classrooms,id',
            'prefix' => 'required|string|max:20',
            'start_number' => 'required|integer|min:1',
            'digit_length' => 'required|integer|min:2|max:6',
            'overwrite' => 'nullable|boolean',
        ]);

        $scope = $validated['scope'] ?? 'kelas';
        $overwrite = $request->boolean('overwrite');

        $query = Student::query()
            ->when($scope === 'kelas', fn ($q) => $q->where('classroom_id', $validated['classroom_id']))
            ->when(! $overwrite, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('participant_number')->orWhere('participant_number', '')));

        if ($scope === 'semua') {
            $query->leftJoin('classrooms', 'students.classroom_id', '=', 'classrooms.id')
                ->select('students.*')
                ->orderBy('classrooms.level')
                ->orderBy('classrooms.name')
                ->orderBy('students.name');
        } else {
            $query->orderBy('name');
        }

        $students = $query->get();

        if ($students->isEmpty()) {
            $msg = 'Tidak ada siswa tanpa nomor peserta pada target yang dipilih. Centang "Timpa nomor yang sudah ada" jika ingin menimpa ulang.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->with('warning', $msg);
        }

        $currentNumber = (int) $validated['start_number'];
        $digitLength = (int) $validated['digit_length'];
        $prefix = trim($validated['prefix']);

        $targetIds = $students->pluck('id')->all();
        $usedNumbers = Student::withTrashed()
            ->whereNotNull('participant_number')
            ->where('participant_number', '!=', '')
            ->whereNotIn('id', $targetIds)
            ->pluck('participant_number')
            ->flip()
            ->all();

        $count = DB::transaction(function () use ($students, $targetIds, $overwrite, &$currentNumber, $digitLength, $prefix, &$usedNumbers) {
            if ($overwrite) {
                Student::whereIn('id', $targetIds)->update(['participant_number' => null]);
            }

            $updated = 0;
            foreach ($students as $student) {
                do {
                    $formattedSeq = str_pad((string) $currentNumber, $digitLength, '0', STR_PAD_LEFT);
                    $newNumber = "{$prefix}-{$formattedSeq}";
                    $currentNumber++;
                } while (isset($usedNumbers[$newNumber]));

                $usedNumbers[$newNumber] = true;
                $student->update(['participant_number' => $newNumber]);
                $updated++;
            }

            return $updated;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Berhasil men-generate nomor peserta untuk {$count} siswa.",
            ]);
        }

        return redirect()->back()->with('success', "Berhasil men-generate nomor peserta untuk {$count} siswa.");
    }

    /**
     * Update manual nomor peserta perorangan.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $student = Student::findOrFail($id);

        $request->merge([
            'participant_number' => trim((string) $request->input('participant_number')),
        ]);

        $validated = $request->validate([
            'participant_number' => [
                'required',
                'string',
                'max:50',
                // Nomor peserta unik dan tetap ditempati baris ter-soft-delete.
                // Aturan `unique` biasa tidak melihat baris itu, sehingga lolos
                // validasi lalu gagal sebagai error SQL.
                function (string $attribute, mixed $value, \Closure $fail) use ($student) {
                    $conflict = Student::identityConflictMessage('participant_number', $value, $student->id);

                    if ($conflict !== null) {
                        $fail($conflict);
                    }
                },
            ],
        ], [
            'participant_number.required' => 'Nomor peserta wajib diisi.',
        ]);

        $student->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Nomor peserta berhasil diperbarui.',
            ]);
        }

        return redirect()->back()->with('success', 'Nomor peserta berhasil diperbarui.');
    }
}
