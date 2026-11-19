<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParticipantNumberController extends Controller
{
    /**
     * Tampilkan halaman generator nomor peserta ujian.
     */
    public function index(Request $request): View|JsonResponse
    {
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $selectedClassId = $request->input('classroom_id', $classrooms->first()?->id);

        $students = $selectedClassId
            ? Student::where('classroom_id', $selectedClassId)->orderBy('name')->paginate(30)->withQueryString()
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

        return view('cbt.admin.exam.nomor_peserta', compact('classrooms', 'selectedClassId', 'students'));
    }

    /**
     * Generate nomor peserta ujian massal berdasarkan template format.
     */
    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'prefix' => 'required|string|max:20', // e.g. 24-01-0045
            'start_number' => 'required|integer|min:1',
            'digit_length' => 'required|integer|min:2|max:6',
            'overwrite' => 'nullable|boolean',
        ]);

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $query = Student::where('classroom_id', $classroom->id)->orderBy('name');

        if (! $request->boolean('overwrite')) {
            $query->whereNull('participant_number');
        }

        $students = $query->get();
        $currentNumber = (int) $validated['start_number'];
        $digitLength = (int) $validated['digit_length'];
        $prefix = trim($validated['prefix']);

        $count = 0;
        foreach ($students as $student) {
            $formattedSeq = str_pad((string) $currentNumber, $digitLength, '0', STR_PAD_LEFT);
            $newNumber = "{$prefix}-{$formattedSeq}";

            // Pastikan unik jika sudah pernah digunakan
            if (Student::where('participant_number', $newNumber)->where('id', '!=', $student->id)->exists()) {
                $newNumber = "{$prefix}-{$formattedSeq}-{$student->id}";
            }

            $student->update([
                'participant_number' => $newNumber,
            ]);

            $currentNumber++;
            $count++;
        }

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

        $validated = $request->validate([
            'participant_number' => 'required|string|max:50|unique:students,participant_number,'.$student->id,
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
