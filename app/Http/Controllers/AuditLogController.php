<?php

namespace App\Http\Controllers;

use App\Models\ExamActivityLog;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Tampilkan riwayat log aktivitas sistem dan audit trail ujian (CI4 Parity: Datalogs::index).
     */
    public function index(Request $request): View
    {
        $eventType = $request->query('event_type');
        $userGroup = $request->query('user_group'); // 1=admin, 2=guru, 3=siswa
        $search = $request->query('search');
        $date = $request->query('date');

        $query = ExamActivityLog::with(['student.classroom', 'examAttempt.examSchedule'])->latest('id');

        if ($eventType) {
            if ($eventType === 'auth') {
                $query->whereIn('event_type', ['LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT']);
            } elseif ($eventType === 'exam') {
                $query->whereIn('event_type', ['EXAM_STARTED', 'ANSWER_SAVED', 'EXAM_COMPLETED', 'EXAM_FINISHED']);
            } elseif ($eventType === 'proctor') {
                $query->whereIn('event_type', ['SESSION_RESET', 'EXTRA_TIME_ADDED', 'STUDENT_UNBLOCKED', 'FORCE_COMPLETED']);
            } elseif ($eventType === 'violation') {
                $query->where('event_type', 'VIOLATION_LOGGED');
            } else {
                $query->where('event_type', $eventType);
            }
        }

        if ($userGroup) {
            if ($userGroup === '3' || $userGroup === 'siswa') {
                $query->whereNotNull('student_id');
            } elseif ($userGroup === '2' || $userGroup === 'guru') {
                $query->whereNull('student_id')->where('payload->role', 'guru');
            } elseif ($userGroup === '1' || $userGroup === 'admin') {
                $query->whereNull('student_id')->where('payload->role', 'admin');
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('ip_address', 'like', "%{$search}%")
                    ->orWhere('event_type', 'like', "%{$search}%")
                    ->orWhere('payload', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%")
                            ->orWhere('participant_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($date) {
            $query->whereDate('occurred_at', $date);
        }

        $logs = $query->paginate(20)->withQueryString();

        $totalLogs = ExamActivityLog::count();
        $authLogs = ExamActivityLog::whereIn('event_type', ['LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT'])->count();
        $examLogs = ExamActivityLog::whereIn('event_type', ['EXAM_STARTED', 'ANSWER_SAVED', 'EXAM_COMPLETED', 'EXAM_FINISHED'])->count();
        $proctorLogs = ExamActivityLog::whereIn('event_type', ['SESSION_RESET', 'EXTRA_TIME_ADDED', 'STUDENT_UNBLOCKED', 'FORCE_COMPLETED'])->count();
        $violationLogs = ExamActivityLog::where('event_type', 'VIOLATION_LOGGED')->count();

        // User group counts (CI4 Datalogs parity)
        $siswaLogs = ExamActivityLog::whereNotNull('student_id')->count();
        $guruLogs = ExamActivityLog::whereNull('student_id')->where('payload->role', 'guru')->count();
        $adminLogs = ExamActivityLog::whereNull('student_id')->where('payload->role', 'admin')->count();

        $counts = [
            'total' => $totalLogs,
            'admin' => $adminLogs,
            'guru' => $guruLogs,
            'siswa' => $siswaLogs,
        ];

        return view('cbt.admin.logs.index', compact(
            'logs',
            'totalLogs',
            'authLogs',
            'examLogs',
            'proctorLogs',
            'violationLogs',
            'counts',
            'eventType',
            'userGroup',
            'search',
            'date'
        ));
    }

    /**
     * AJAX Endpoint for Dynamic / Infinite Scroll Log Fetching (CI4 Parity: Datalogs::getLog).
     */
    public function getLog(Request $request): JsonResponse
    {
        try {
            $page = (int) $request->input('page', 1);
            $limit = (int) $request->input('limit', 15);
            $search = trim((string) $request->input('search', ''));
            $filter = $request->input('filter', []); // array of '1', '2', '3'

            if (! is_array($filter)) {
                $filter = empty($filter) ? [] : explode(',', (string) $filter);
            }

            $query = ExamActivityLog::with(['student.classroom', 'examAttempt.examSchedule'])->latest('occurred_at');

            // Apply Group Filter (1=admin, 2=guru, 3=siswa)
            if (! empty($filter)) {
                $filter = array_map('strval', $filter);
                $query->where(function ($q) use ($filter) {
                    $hasCondition = false;

                    if (in_array('3', $filter, true)) {
                        $q->orWhereNotNull('student_id');
                        $hasCondition = true;
                    }
                    if (in_array('2', $filter, true)) {
                        $q->orWhere(function ($sq) {
                            $sq->whereNull('student_id')->where('payload->role', 'guru');
                        });
                        $hasCondition = true;
                    }
                    if (in_array('1', $filter, true)) {
                        $q->orWhere(function ($sq) {
                            $sq->whereNull('student_id')->where('payload->role', 'admin');
                        });
                        $hasCondition = true;
                    }

                    if (! $hasCondition) {
                        $q->whereRaw('1 = 0');
                    }
                });
            }

            // Apply Search Query
            if (! empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('ip_address', 'like', "%{$search}%")
                        ->orWhere('event_type', 'like', "%{$search}%")
                        ->orWhere('payload', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%")
                                ->orWhere('nis', 'like', "%{$search}%")
                                ->orWhere('participant_number', 'like', "%{$search}%");
                        });
                });
            }

            $total = (clone $query)->count();
            $rawLogs = $query->skip(($page - 1) * $limit)->take($limit)->get();

            // Transform into CI4 compatible JSON objects
            $logs = $rawLogs->map(function ($item) {
                $payload = is_array($item->payload) ? $item->payload : [];
                $student = $item->student;

                // Determine user role and name
                $role = 'admin';
                $groupId = '1';
                $firstName = 'Administrator';
                $lastName = '';
                $userId = $payload['user_id'] ?? null;

                if ($student) {
                    $role = 'siswa';
                    $groupId = '3';
                    $firstName = $student->name;
                    $lastName = '';
                    $userId = $student->id;
                } elseif (! empty($payload['role']) && $payload['role'] === 'guru') {
                    $role = 'guru';
                    $groupId = '2';
                    $firstName = $payload['name'] ?? ($payload['username'] ?? 'Guru Pengampu');
                    $lastName = '';
                } elseif (! empty($payload['username'])) {
                    $firstName = $payload['username'];
                }

                // Format friendly description
                $desc = match ($item->event_type) {
                    'LOGIN_SUCCESS' => 'Berhasil login ke aplikasi CBT',
                    'LOGIN_FAILED' => 'Gagal login ('.($payload['reason'] ?? 'Kredensial tidak valid').')',
                    'LOGOUT' => 'Keluar / Logout dari aplikasi CBT',
                    'EXAM_STARTED' => 'Mulai mengerjakan ujian: '.($item->examAttempt?->examSchedule?->title ?? 'Ujian CBT'),
                    'ANSWER_SAVED' => 'Menyimpan jawaban butir soal No. '.($payload['number'] ?? '—'),
                    'EXAM_COMPLETED', 'EXAM_FINISHED' => 'Menyelesaikan ujian: '.($item->examAttempt?->examSchedule?->title ?? 'Ujian CBT'),
                    'SESSION_RESET' => 'Reset sesi login oleh Pengawas / Proktor',
                    'EXTRA_TIME_ADDED' => 'Penambahan waktu pengerjaan ('.($payload['minutes'] ?? '15').' menit) oleh Proktor',
                    'STUDENT_UNBLOCKED' => 'Buka blokir ujian peserta oleh Proktor',
                    'FORCE_COMPLETED' => 'Paksa selesai ujian oleh Proktor',
                    'VIOLATION_LOGGED' => 'Pelanggaran integritas: '.($payload['reason'] ?? 'Pindah tab / layar ujian'),
                    default => ucfirst(str_replace('_', ' ', strtolower($item->event_type))),
                };

                // Map log type index to match CI4 colorBg palette
                $logTypeIndex = match ($item->event_type) {
                    'LOGIN_SUCCESS', 'EXAM_COMPLETED', 'EXAM_FINISHED' => 0, // success
                    'EXAM_STARTED', 'ANSWER_SAVED' => 3, // primary
                    'SESSION_RESET', 'EXTRA_TIME_ADDED' => 4, // warning
                    'LOGIN_FAILED', 'VIOLATION_LOGGED', 'FORCE_COMPLETED' => 5, // danger
                    default => 2, // secondary
                };

                return [
                    'id_log' => $item->id,
                    'id_user' => $userId,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'id_group' => $groupId,
                    'log_type' => $logTypeIndex,
                    'event_type' => $item->event_type,
                    'log_desc' => $desc,
                    'ip_address' => $item->ip_address ?? '127.0.0.1',
                    'log_time' => $item->occurred_at ? $item->occurred_at->format('Y-m-d H:i:s') : date('Y-m-d H:i:s'),
                    'payload' => $payload,
                ];
            });

            // Gather photo references for avatars
            $guruPhotos = Teacher::select('id', 'name', 'photo as foto')->get()->map(fn ($t) => [
                'id' => $t->id,
                'foto' => $t->foto ? asset($t->foto) : null,
            ]);

            $siswaPhotos = Student::select('id', 'name')->get()->map(fn ($s) => [
                'id' => $s->id,
                'foto' => null,
            ]);

            $adminPhotos = User::where('role', 'admin')
                ->select('id', 'name')->get()->map(fn ($u) => [
                    'id' => $u->id,
                    'foto' => null,
                ]);

            return response()->json([
                'success' => true,
                'logs' => $logs,
                'total' => $total,
                'guru' => $guruPhotos,
                'siswa' => $siswaPhotos,
                'admins' => $adminPhotos,
            ]);
        } catch (\Throwable $e) {
            report($e);

            // Pesan exception bisa memuat nama tabel/column; cukup kirim ke log.
            return response()->json([
                'status' => 'error',
                'message' => 'Log aktivitas gagal dimuat.',
            ], 500);
        }
    }

    /**
     * Delete Single or Bulk Logs (CI4 Parity: Datalogs::hapusLog).
     */
    public function hapusLog(?string $id, Request $request): JsonResponse
    {
        $this->gateKelola();

        try {
            if ($id === 'all') {
                ExamActivityLog::query()->truncate();

                return response()->json(true);
            }

            if ($id === 'selected') {
                $ids = $request->input('ids', []);
                if (! empty($ids) && is_array($ids)) {
                    ExamActivityLog::whereIn('id', $ids)->delete();

                    return response()->json(true);
                }

                return response()->json(false);
            }

            if ($id && is_numeric($id)) {
                $log = ExamActivityLog::find((int) $id);
                if ($log) {
                    $log->delete();

                    return response()->json(true);
                }
            }

            return response()->json(false);
        } catch (\Throwable $e) {
            return response()->json(false, 500);
        }
    }

    /**
     * Delete single log item via standard REST DELETE.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->gateKelola();

        $log = ExamActivityLog::findOrFail($id);
        $log->delete();

        return response()->json([
            'success' => true,
            'message' => 'Log aktivitas berhasil dihapus.',
        ]);
    }

    /**
     * Bersihkan log aktivitas lama berdasarkan hari / reset total.
     */
    public function clear(Request $request): RedirectResponse
    {
        $this->gateKelola();

        $days = (int) $request->input('days', 30);

        if ($days <= 0) {
            ExamActivityLog::query()->truncate();
            $message = 'Seluruh data log aktivitas berhasil dikosongkan secara total.';
        } else {
            $cutoff = Carbon::now()->subDays($days);
            $deleted = ExamActivityLog::where('occurred_at', '<', $cutoff)->delete();
            $message = "Log aktivitas yang lebih lama dari {$days} hari ({$deleted} rekaman) berhasil dibersihkan.";
        }

        return redirect()->route('cbt.admin.logs.index')->with('success', $message);
    }

    /**
     * Jejak audit hanya boleh dihapus admin/panitia. Penjaga ini sengaja digandakan dari
     * middleware rute karena CI4 juga menyediakan /datalogs/hapuslog sebagai alias global;
     * truncate tetap batal walau satu grup terlupa dipasang perannya.
     */
    private function gateKelola(): void
    {
        if (! auth()->user()?->hasRole(['admin', 'panitia'])) {
            abort(403, 'Hanya administrator atau panitia yang dapat menghapus jejak audit.');
        }
    }
}
