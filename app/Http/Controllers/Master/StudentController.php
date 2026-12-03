<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    /**
     * Tampilkan halaman direktori data siswa.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        if ($search === 'null' || $search === 'undefined') {
            $search = '';
        }
        $classId = $request->input('classroom_id') ?? $request->input('kelas');
        $filter = $request->input('filter', '0');
        $dapodik = $request->input('dapodik', 'all');
        $limit = (int) $request->input('limit', 15);

        $query = Student::with(['classroom', 'user'])->latest('id');

        if (! empty($classId)) {
            $query->where('classroom_id', $classId);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('participant_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        // Filter status akademik
        if ($filter === '1') {
            $query->where('status', '1'); // Aktif
        } elseif ($filter === '2') {
            $query->where('status', '!=', '1'); // Lulus/Pindah/Keluar
        }

        // Filter Dapodik
        if ($dapodik === 'synced') {
            $query->whereNotNull('dapodik_id')->where('dapodik_id', '!=', '');
        } elseif ($dapodik === 'local') {
            $query->where(function ($q) {
                $q->whereNull('dapodik_id')->orWhere('dapodik_id', '');
            });
        }

        $students = $query->paginate($limit)->withQueryString();

        // Statistik agregat
        $totalAll = Student::count();
        $totalAktif = Student::where('status', '1')->count();
        $totalDapo = Student::whereNotNull('dapodik_id')->where('dapodik_id', '!=', '')->count();
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();

        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        if ($request->wantsJson() || $request->ajax()) {
            return $this->formatJsonList($students, $totalAll, $totalAktif, $totalDapo, $limit, $search, $filter);
        }

        return view('cbt.admin.master.siswa', [
            'students' => $students,
            'classrooms' => $classrooms,
            'classId' => $classId,
            'search' => $search,
            'filter' => $filter,
            'dapodik' => $dapodik,
            'totalAll' => $totalAll,
            'totalAktif' => $totalAktif,
            'totalDapo' => $totalDapo,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * AJAX pagination endpoint (CI4 /datasiswa/list parity).
     */
    public function list(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        if ($search === 'null' || $search === 'undefined') {
            $search = '';
        }
        $classId = $request->input('kelas') ?? $request->input('classroom_id');
        $filter = $request->input('filter', '0');
        $dapodik = $request->input('dapodik', 'all');
        $page = max(1, (int) $request->input('page', 1));
        $limit = max(1, (int) $request->input('limit', 15));

        $query = Student::with(['classroom', 'user'])->latest('id');

        if (! empty($classId)) {
            $query->where('classroom_id', $classId);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('participant_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($filter === '1') {
            $query->where('status', '1');
        } elseif ($filter === '2') {
            $query->where('status', '!=', '1');
        }

        if ($dapodik === 'synced') {
            $query->whereNotNull('dapodik_id')->where('dapodik_id', '!=', '');
        } elseif ($dapodik === 'local') {
            $query->where(function ($q) {
                $q->whereNull('dapodik_id')->orWhere('dapodik_id', '');
            });
        }

        $students = $query->paginate($limit, ['*'], 'page', $page)->withQueryString();

        $totalAll = Student::count();
        $totalAktif = Student::where('status', '1')->count();
        $totalDapo = Student::whereNotNull('dapodik_id')->where('dapodik_id', '!=', '')->count();

        return $this->formatJsonList($students, $totalAll, $totalAktif, $totalDapo, $limit, $search, $filter);
    }

    /**
     * Halaman Tambah & Impor Siswa (CI4 /datasiswa/add parity).
     */
    public function create(Request $request): View
    {
        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $classId = $request->input('classroom_id');
        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        return view('cbt.admin.master.siswa_add', [
            'classrooms' => $classrooms,
            'classId' => $classId,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Simpan data siswa baru (CI4 /datasiswa/create parity).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // Support CI4 nama_siswa & Laravel name
        $name = $request->input('nama_siswa') ?? $request->input('name');
        $name = is_string($name) ? mb_strtoupper(trim($name)) : $name;
        $nis = $request->input('nis');
        $nisn = $request->input('nisn');
        $username = $request->input('username') ?? ($nisn ?: $nis);
        $password = $request->input('password') ?? 'password123';
        $classroomId = $request->input('classroom_id') ?? $request->input('kelas_awal');

        if (empty($name) || empty($nis)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'insert' => false,
                    'status' => false,
                    'text' => 'Nama siswa dan NIS wajib diisi.',
                ], 422);
            }

            return back()->withErrors(['name' => 'Nama siswa dan NIS wajib diisi.'])->withInput();
        }

        // Cek keunikan NIS, termasuk siswa yang sudah di-soft-delete: baris itu
        // masih menempati indeks unik students.nis, jadi NIS-nya dipulihkan
        // (bukan ditolak atau dibuat ulang sebagai baris baru).
        $existingNis = Student::withTrashed()->where('nis', $nis)->first();
        if ($existingNis !== null && ! $existingNis->trashed()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'insert' => false,
                    'status' => false,
                    'text' => 'NIS sudah digunakan oleh siswa lain.',
                ], 422);
            }

            return back()->withErrors(['nis' => 'NIS sudah digunakan oleh siswa lain.'])->withInput();
        }

        // Nomor Peserta
        $participantNumber = $request->input('participant_number');
        if (empty($participantNumber)) {
            $participantNumber = 'PES-'.$nis;
        }

        // Nomor peserta juga unik dan baris ter-soft-delete tetap menempatinya.
        // Tolak dengan pesan jelas sebelum INSERT/restore menyentuh indeks unik.
        $participantConflict = Student::identityConflictMessage(
            'participant_number',
            $participantNumber,
            $existingNis?->id,
        );

        if ($participantConflict !== null) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['insert' => false, 'status' => false, 'text' => $participantConflict], 422);
            }

            return back()->withErrors(['participant_number' => $participantConflict])->withInput();
        }

        // Daftarkan akun login siswa jika diperlukan
        $userId = null;
        if (! empty($username) || $request->boolean('create_user', true)) {
            $existingUser = User::where('username', $username)->first();
            if (! $existingUser) {
                $user = User::create([
                    'name' => $name,
                    'username' => $username,
                    'email' => "{$username}@siswa.sch.id",
                    'password' => Hash::make($password),
                    'role' => 'siswa',
                    'is_active' => true,
                ]);
                $userId = $user->id;
            } else {
                $userId = $existingUser->id;
            }
        }

        // Baris terhapus dipakai ulang dan dipulihkan, bukan dibuat baris baru.
        $restored = $existingNis !== null;

        $student = $existingNis ?? new Student;
        $student->fill([
            'user_id' => $userId,
            'classroom_id' => is_numeric($classroomId) ? $classroomId : null,
            'name' => $name,
            'nis' => $nis,
            'nisn' => $nisn,
            'nik' => $request->input('nik'),
            'participant_number' => $participantNumber,
            'gender' => $request->input('jenis_kelamin') ?? $request->input('gender', 'L'),
            'religion' => $request->input('agama') ?? $request->input('religion', 'Islam'),
            'birth_place' => $request->input('tempat_lahir') ?? $request->input('birth_place'),
            'birth_date' => $request->input('tanggal_lahir') ?? $request->input('birth_date'),
            'address' => $request->input('alamat') ?? $request->input('address'),
            'phone' => $request->input('hp') ?? $request->input('phone'),
            'initial_class' => $request->input('kelas_awal'),
            'entry_year' => $request->input('tahun_masuk'),
            'status' => $request->input('status', '1'),
            'is_active' => true,
        ]);

        $student->saveOrRestore();

        $message = $restored ? 'Siswa berhasil dipulihkan' : 'Siswa berhasil ditambahkan';

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'insert' => true,
                'status' => true,
                'success' => true,
                'text' => $message,
                'message' => $message,
                'data' => $student,
            ], $restored ? 200 : 201);
        }

        return redirect()->route('cbt.admin.master.siswa.index')
            ->with('success', $restored ? 'Data siswa berhasil dipulihkan.' : 'Data siswa berhasil disimpan.');
    }

    /**
     * Tampilkan detail JSON profil siswa (CI4 modal detail parity).
     */
    public function show(int $id): JsonResponse
    {
        $student = Student::with(['classroom', 'user'])->findOrFail($id);

        return response()->json([
            'status' => true,
            'success' => true,
            'data' => [
                'id_siswa' => $student->id,
                'id' => $student->id,
                'nama' => $student->name,
                'name' => $student->name,
                'nis' => $student->nis,
                'nisn' => $student->nisn ?? '',
                'nik' => $student->nik ?? '',
                'participant_number' => $student->participant_number ?? '',
                'nama_kelas' => $student->classroom?->name ?? ($student->initial_class ?? ''),
                'classroom_id' => $student->classroom_id,
                'jenis_kelamin' => $student->gender,
                'agama' => $student->religion ?? '',
                'tempat_lahir' => $student->birth_place ?? '',
                'tanggal_lahir' => $student->birth_date?->format('Y-m-d') ?? '',
                'alamat' => $student->address ?? '',
                'hp' => $student->phone ?? '',
                'status' => $student->status,
                'active' => ($student->user?->is_active ?? true) ? '1' : '0',
                'foto' => $student->photo ? asset($student->photo) : asset('assets/img/siswa_sm.png'),
                'dapo_id' => $student->dapodik_id,
                'nama_ayah' => $student->father_name ?? '',
                'nama_ibu' => $student->mother_name ?? '',
                'username' => $student->user?->username ?? $student->nis,
            ],
        ]);
    }

    /**
     * Halaman Edit Siswa (CI4 /datasiswa/edit/{id} parity).
     */
    public function edit(int $id): View|RedirectResponse
    {
        $student = Student::with(['classroom', 'user'])->find($id);

        if (! $student) {
            return redirect()->route('cbt.admin.master.siswa.index')->with('error', 'Siswa tidak ditemukan.');
        }

        $classrooms = Classroom::orderBy('level')->orderBy('name')->get();
        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        return view('cbt.admin.master.siswa_edit', [
            'siswa' => $student,
            'classrooms' => $classrooms,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Perbarui data siswa (CI4 /datasiswa/updateData parity).
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $student = Student::with('user')->findOrFail($id);

        // Kasus 1: Hapus Foto Profil (CI4 updateData photo delete)
        if ($request->has('foto') && ! $request->has('nama') && ! $request->has('name')) {
            if ($student->photo && Storage::disk('public')->exists(str_replace('storage/', '', $student->photo))) {
                Storage::disk('public')->delete(str_replace('storage/', '', $student->photo));
            }
            $student->photo = null;
            $student->save();

            return response()->json([
                'insert' => true,
                'status' => true,
                'text' => 'Foto profil berhasil dihapus',
            ]);
        }

        // Kasus 2: Update Password Siswa (CI4 updateData password)
        if ($request->has('password') && ! $request->has('nama') && ! $request->has('name')) {
            $newPass = $request->input('password');
            if (strlen($newPass) < 6) {
                return response()->json(['insert' => false, 'status' => false, 'text' => 'Password minimal 6 karakter.'], 422);
            }
            if ($student->user) {
                $student->user->update(['password' => Hash::make($newPass)]);
            }

            return response()->json(['insert' => true, 'status' => true, 'text' => 'Password berhasil diperbarui']);
        }

        // Kasus 3: Update Data Lengkap Siswa
        $name = $request->input('nama') ?? $request->input('nama_siswa') ?? $request->input('name') ?? $student->name;
        $name = is_string($name) ? mb_strtoupper(trim($name)) : $name;
        $nis = $request->input('nis') ?? $student->nis;
        $nisn = $request->input('nisn') ?? $student->nisn;
        $classroomId = $request->input('classroom_id') ?? $request->input('kelas_awal') ?? $student->classroom_id;

        // Validasi keunikan NIS, termasuk baris yang sudah di-soft-delete: NIS
        // mereka masih menempati indeks unik. Baris terhapus tidak dipulihkan
        // otomatis di sini karena itu akan menggabungkan dua siswa berbeda,
        // jadi tolak dengan pesan yang jelas alih-alih error SQL.
        $nisConflict = $nis !== $student->nis
            ? Student::identityConflictMessage('nis', $nis, $student->id)
            : null;

        if ($nisConflict !== null) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['insert' => false, 'status' => false, 'text' => $nisConflict], 422);
            }

            return back()->withErrors(['nis' => $nisConflict])->withInput();
        }

        // Nomor peserta juga unik dan tetap ditempati baris ter-soft-delete;
        // tanpa pemeriksaan ini update lolos lalu gagal sebagai error SQL.
        $participantConflict = $request->has('participant_number')
            ? Student::identityConflictMessage('participant_number', $request->input('participant_number'), $student->id)
            : null;

        if ($participantConflict !== null) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['insert' => false, 'status' => false, 'text' => $participantConflict], 422);
            }

            return back()->withErrors(['participant_number' => $participantConflict])->withInput();
        }

        $updatePayload = [
            'name' => $name,
            'nis' => $nis,
            'nisn' => $nisn,
            'nik' => $request->input('nik') ?? $student->nik,
            'gender' => $request->input('jenis_kelamin') ?? $request->input('gender') ?? $student->gender,
            'religion' => $request->input('agama') ?? $request->input('religion') ?? $student->religion,
            'birth_place' => $request->input('tempat_lahir') ?? $request->input('birth_place') ?? $student->birth_place,
            'birth_date' => $request->input('tanggal_lahir') ?? $request->input('birth_date') ?? $student->birth_date,
            'address' => $request->input('alamat') ?? $request->input('address') ?? $student->address,
            'rt' => $request->input('rt') ?? $student->rt,
            'rw' => $request->input('rw') ?? $student->rw,
            'village' => $request->input('kelurahan') ?? $student->village,
            'district' => $request->input('kecamatan') ?? $student->district,
            'city' => $request->input('kabupaten') ?? $student->city,
            'province' => $request->input('provinsi') ?? $student->province,
            'postal_code' => $request->input('kode_pos') ?? $student->postal_code,
            'phone' => $request->input('hp') ?? $request->input('phone') ?? $student->phone,
            'initial_class' => $request->input('kelas_awal') ?? $student->initial_class,
            'entry_year' => $request->input('tahun_masuk') ?? $student->entry_year,
            'previous_school' => $request->input('sekolah_asal') ?? $student->previous_school,
            'status' => $request->input('status') ?? $student->status,
            'family_status' => $request->input('status_keluarga') ?? $student->family_status,
            'child_order' => $request->input('anak_ke') ?? $student->child_order,
            'father_name' => $request->input('nama_ayah') ?? $student->father_name,
            'father_job' => $request->input('pekerjaan_ayah') ?? $student->father_job,
            'father_phone' => $request->input('nohp_ayah') ?? $student->father_phone,
            'father_address' => $request->input('alamat_ayah') ?? $student->father_address,
            'mother_name' => $request->input('nama_ibu') ?? $student->mother_name,
            'mother_job' => $request->input('pekerjaan_ibu') ?? $student->mother_job,
            'mother_phone' => $request->input('nohp_ibu') ?? $student->mother_phone,
            'mother_address' => $request->input('alamat_ibu') ?? $student->mother_address,
            'guardian_name' => $request->input('nama_wali') ?? $student->guardian_name,
            'guardian_job' => $request->input('pekerjaan_wali') ?? $student->guardian_job,
            'guardian_phone' => $request->input('nohp_wali') ?? $student->guardian_phone,
            'guardian_address' => $request->input('alamat_wali') ?? $student->guardian_address,
        ];

        if (is_numeric($classroomId)) {
            $updatePayload['classroom_id'] = $classroomId;
        }

        if ($request->has('participant_number')) {
            $updatePayload['participant_number'] = $request->input('participant_number');
        }

        $student->update($updatePayload);

        // Sinkronisasi ke akun portal User
        if ($student->user) {
            $userUpdate = ['name' => $name];
            if (! empty($nis)) {
                $userUpdate['username'] = $nis;
            }
            if ($request->filled('password')) {
                $userUpdate['password'] = Hash::make($request->input('password'));
            }
            $student->user->update($userUpdate);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'insert' => true,
                'status' => true,
                'success' => true,
                'text' => 'Siswa berhasil diperbaharui',
                'message' => 'Data siswa berhasil diperbarui.',
                'data' => $student,
            ]);
        }

        return redirect()->route('cbt.admin.master.siswa.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Hapus data siswa tunggal.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $student = Student::findOrFail($id);
        $student->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Data siswa berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.master.siswa.index')->with('success', 'Data siswa berhasil dihapus.');
    }

    /**
     * Aksi massal siswa: Pindah, Keluar, Hapus (CI4 /datasiswa/delete parity).
     */
    public function delete(Request $request): JsonResponse
    {
        $checked = $request->input('checked', []);
        $aksi = $request->input('aksi', 'hapus');

        if (empty($checked) || ! is_array($checked)) {
            return response()->json(['status' => false, 'message' => 'Tidak ada siswa yang dipilih.'], 422);
        }

        if ($aksi === 'pindah') {
            Student::whereIn('id', $checked)->update(['status' => '3']); // 3 = Pindah
        } elseif ($aksi === 'keluar') {
            Student::whereIn('id', $checked)->update(['status' => '4']); // 4 = Keluar
        } elseif ($aksi === 'hapus') {
            Student::whereIn('id', $checked)->delete();
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Siswa berhasil '.($aksi === 'hapus' ? 'dihapus' : 'diupdate'),
            'total' => count($checked),
        ]);
    }

    /**
     * Impor massal data siswa (CI4 /datasiswa/do_import parity).
     */
    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'file_siswa' => ['sometimes', 'file', 'max:10240'],
        ]);

        $classId = (int) $request->input('classroom_id');

        \Illuminate\Support\Facades\Log::debug('Import start', [
            'classroom_id' => $classId,
            'hasFile' => $request->hasFile('file_siswa'),
            'hasSiswaInput' => $request->input('siswa') !== null,
            'fileExtension' => $request->hasFile('file_siswa') ? $request->file('file_siswa')->getClientOriginalExtension() : null,
        ]);
        $isJson = $request->wantsJson() || $request->ajax();

        if ($request->hasFile('file_siswa')) {
            // Jalur berkas (form impor di UI): .csv / .xls / .xlsx.
            $request->validate([
                'file_siswa' => ['required', 'file', 'max:10240', 'mimes:csv,xls,xlsx'],
            ]);

            $file = $request->file('file_siswa');
            $ext = strtolower($file->getClientOriginalExtension());

            try {
                $rows = match ($ext) {
                    'csv' => $this->parseCsv($file),
                    'xlsx' => $this->parseXlsx($file),
                    'xls' => $this->parseXls($file),
                    default => throw new \InvalidArgumentException('Ekstensi berkas tidak didukung.'),
                };
            } catch (\Throwable $e) {
                if ($isJson) {
                    return response()->json([
                        'status' => false,
                        'success' => false,
                        'message' => 'Gagal membaca berkas: '.$e->getMessage(),
                    ], 422);
                }

                return back()->withInput()->with('error', 'Gagal membaca berkas: '.$e->getMessage());
            }

            if (empty($rows)) {
                if ($isJson) {
                    return response()->json([
                        'status' => false,
                        'message' => 'Berkas tidak mengandung baris data siswa.',
                    ], 422);
                }

                return back()->withInput()->with('error', 'Berkas tidak mengandung baris data siswa.');
            }

            // Baris pertama dianggap header hanya jika mengandung nama kolom yang
            // dikenal. Jika berkas dimulai langsung dengan data (tanpa header),
            // semua baris diproses sebagai data dan pemetaan pakai posisi fallback.
            $header = $rows[0] ?? [];
            $lowerHeader = array_map(fn ($h) => trim(strtolower((string) $h)), $header);
            $knownHeaderKeys = ['nama', 'nama lengkap', 'nama siswa', 'nis', 'nisn', 'username', 'password', 'kata sandi', 'jenis kelamin', 'jk', 'id siswa (opsional)'];
            $isHeaderRow = count(array_intersect($lowerHeader, $knownHeaderKeys)) > 0;

            if ($isHeaderRow) {
                $dataRows = array_slice($rows, 1);
            } else {
                $dataRows = $rows;
                $header = [];
            }
        } else {
            // Jalur legacy (JSON): array siswa dikirim langsung, kompatibel dengan
            // pengiriman lama sebelum dukungan unggah berkas ditambahkan.
            $inputSiswa = $request->input('siswa', []);

            if (! is_array($inputSiswa) || $inputSiswa === []) {
                $message = 'Tidak ada data siswa untuk diimpor.';
                if ($isJson) {
                    return response()->json([
                        'status' => false,
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }

                return back()->with('error', $message);
            }

            $header = [];
            $dataRows = [];
            foreach ($inputSiswa as $item) {
                $dataRows[] = [
                    null, // No
                    null, // ID Siswa (Opsional)
                    $item['nama'] ?? $item['name'] ?? null,
                    $item['nis'] ?? null,
                    $item['nisn'] ?? null,
                    $item['username'] ?? null,
                    $item['password'] ?? null,
                    $item['jenis_kelamin'] ?? null,
                ];
            }
        }

        // Kolom tanpa judul (termasuk sel kosong yang ditambahkan parseXlsx agar
        // semua baris selebar lembar kerja) tidak boleh berisi data: itu tanda
        // header dan baris tidak sejajar, sehingga posisi kolom bergeser.
        // Berkas tanpa header (pemetaan posisional) tidak terkena pemeriksaan ini.
        $headerColumns = $header === [] ? null : count($header);
        $unheadedColumns = [];
        foreach ($header as $idx => $label) {
            if (trim((string) $label) === '') {
                $unheadedColumns[] = (int) $idx;
            }
        }

        $cols = $this->resolveSiswaColumns($header);

        \Illuminate\Support\Facades\Log::debug('Student import columns', [
            'header' => $header,
            'cols' => $cols,
            'dataRowsCount' => count($dataRows),
            'firstRow' => $dataRows[0] ?? [],
        ]);

        $imported = 0;
        $skipped = 0;
        $misaligned = 0;
        $participantConflicts = 0;
        \Illuminate\Support\Facades\Log::debug('Students before import:', Student::all()->pluck('nis', 'participant_number')->toArray());
        foreach ($dataRows as $rowIndex => $row) {
            // Tolak baris yang kolomnya tidak sejajar dengan header alih-alih
            // menyimpannya bergeser (nama berisi nomor urut, NIS berisi nama,
            // kelas berisi jenis kelamin).
            $rowMisaligned = false;
            if ($headerColumns !== null) {
                foreach ($unheadedColumns as $idx) {
                    if (trim((string) ($row[$idx] ?? '')) !== '') {
                        $rowMisaligned = true;
                        break;
                    }
                }

                if (! $rowMisaligned && count($row) > $headerColumns) {
                    foreach (array_slice($row, $headerColumns) as $cell) {
                        if (trim((string) $cell) !== '') {
                            $rowMisaligned = true;
                            break;
                        }
                    }
                }
            }

            if ($rowMisaligned) {
                $skipped++;
                $misaligned++;

                continue;
            }

            $nama = trim((string) (self::cell($row, $cols['nama']) ?? ''));
            $nis = trim((string) (self::cell($row, $cols['nis']) ?? ''));
            $nisn = trim((string) (self::cell($row, $cols['nisn']) ?? ''));
            $username = trim((string) (self::cell($row, $cols['username']) ?? ($nis ?: uniqid())));
            $password = trim((string) (self::cell($row, $cols['password']) ?? 'password123'));
            $gender = trim((string) (self::cell($row, $cols['jenis_kelamin']) ?? 'L'));
            $gender = in_array(strtoupper($gender), ['L', 'P'], true) ? strtoupper($gender) : 'L';

            // Kelas tujuan: bawaan dari formulir (classroom_id tervalidasi di
            // atas), ditimpa nama kelas per baris bila baris menyebutkannya.
            // (Sebelumnya variabel selalu dimulai null sehingga classroom_id
            // dari formulir tidak pernah dipakai — siswa impor kehilangan kelas.)
            $rowClassId = $classId > 0 ? $classId : null;
            $className = trim((string) (self::cell($row, $cols['kelas']) ?? ''));
            if ($className !== '') {
                $classroom = Classroom::where('name', $className)->first();
                if ($classroom) {
                    $rowClassId = $classroom->id;
                }
            }

            if ($nama === '' || $nis === '') {
                $skipped++;

                continue;
            }

            // NIS milik siswa yang sudah di-soft-delete tetap menempati indeks
            // unik, jadi cari juga baris terhapus lalu pulihkan saat diimpor ulang
            // (bukan membuat baris baru yang akan ditolak indeks).
            $student = Student::withTrashed()->firstOrNew(['nis' => $nis]);

            // Nomor peserta otomatis 'PES-<nis>' unik, termasuk terhadap baris
            // ter-soft-delete, dan bisa saja sudah dipasang manual ke siswa lain.
            // Lewati barisnya dengan pesan yang bisa ditindaklanjuti (seperti jalur
            // tambah manual) alih-alih menggagalkan seluruh impor sebagai error SQL.
            // Dicek sebelum akun login dibuat supaya tidak ada akun tanpa siswa.
            $participantNumber = 'PES-'.$nis;
            $participantConflict = Student::identityConflictMessage('participant_number', $participantNumber, $student->id);

            if ($participantConflict !== null) {
                $skipped++;
                $participantConflicts++;

                continue;
            }

            $userId = null;
            if ($username !== '') {
                $user = User::where('username', $username)->first();
                if (! $user) {
                    $user = User::create([
                        'name' => $nama,
                        'username' => $username,
                        'email' => "{$username}@siswa.sch.id",
                        'password' => Hash::make($password),
                        'role' => 'siswa',
                        'is_active' => true,
                    ]);
                }
                $userId = $user->id;
            }

            $student->fill([
                'user_id' => $userId,
                'classroom_id' => $rowClassId,
                'name' => $nama,
                'nisn' => $nisn !== '' ? $nisn : null,
                'gender' => $gender,
                'participant_number' => $participantNumber,
                'status' => '1',
                'is_active' => true,
            ]);
            $student->saveOrRestore();

            $imported++;
        }

        $misalignedNote = $misaligned > 0
            ? " {$misaligned} baris ditolak karena jumlah kolomnya tidak sesuai header (periksa kolom tanpa judul seperti \"No\")."
            : '';

        $conflictNote = $participantConflicts > 0
            ? " {$participantConflicts} baris dilewati karena nomor peserta otomatisnya (PES-<nis>) sudah dipakai siswa lain."
            : '';

        if ($imported > 0) {
            $flashKey = 'success';
            $message = "Berhasil mengimpor {$imported} data siswa".($skipped > 0 ? ", {$skipped} baris dilewati" : '').'.'.$misalignedNote.$conflictNote;
        } elseif (! empty($dataRows)) {
            $flashKey = 'warning';
            $message = ($misaligned > 0 || $participantConflicts > 0)
                ? 'Tidak ada data siswa yang diimpor.'.$misalignedNote.$conflictNote
                : 'Tidak ada data siswa yang diimpor (semua baris dilewati karena nama atau NIS kosong).';
        } else {
            $flashKey = 'info';
            $message = 'Berkas tidak mengandung baris data siswa.';
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => $imported > 0,
                'success' => $imported > 0,
                'total' => $imported,
                'skipped' => $skipped,
                'message' => $message,
            ], $imported > 0 ? 200 : 422);
        }

        return redirect(route('cbt.admin.master.siswa.create').'?tab=import')
            ->with($flashKey, $message);
    }

    /**
     * Hitung indeks posisi kolom untuk setiap data siswa dari header berkas.
     * Nama kolom dicocokkan case-insensitif; bila header tidak lengkap/dikenali,
     * pakai posisi urutan sesuai template unduhan sistem.
     *
     * @return array{nama: int, nis: int, nisn: int, username: int, password: int, jenis_kelamin: int}
     */
    private function resolveSiswaColumns(array $header): array
    {
        $lower = array_map(fn ($h) => trim(strtolower((string) $h)), $header);

        // Pencarian nama kolom secara fleksibel dengan kata utuh (word boundary),
        // mencegah salah tangkap mis. 'nama lengkap siswa' tidak dicocokkan dengan 'nis'
        // karena 'niswa' mengandung 'nis' sebagai substring.
        $find = function (array $needles, int $fallback) use ($lower): int {
            foreach ($needles as $needle) {
                foreach ($lower as $idx => $h) {
                    // Exact match first
                    if ($h === $needle) {
                        return (int) $idx;
                    }
                    // Word boundary match: needle harus menjadi kata utuh dalam header
                    if (preg_match('/\b' . preg_quote($needle, '/') . '\b/i', $h)) {
                        return (int) $idx;
                    }
                }
            }

            return $fallback;
        };

        return [
            'nisn' => $find(['nisn'], 4),
            'nis' => $find(['nis'], 3),
            'nama' => $find(['nama'], 2),
            'username' => $find(['username', 'user'], 5),
            'password' => $find(['password', 'kata sandi'], 6),
            'kelas' => $find(['kelas'], 7),
            'jenis_kelamin' => $find(['jk', 'jenis kelamin', 'jenis_kelamin'], 7),
        ];
    }

    /**
     * Ambil satu sel dari baris (list terurut posisi) aman terhadap indeks yang melebihi.
     */
    private static function cell(array $row, int $index): mixed
    {
        return $row[$index] ?? null;
    }

    /**
     * @return list<list<mixed>> Baris pertama adalah header, sisanya adalah data.
     */
    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_values($row);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<mixed>> Baris pertama adalah header, sisanya adalah data.
     */
    private function parseXlsx(UploadedFile $file): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            throw new \InvalidArgumentException('Berkas XLSX tidak dapat dibuka.');
        }

        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $sst = simplexml_load_string($this->stripXmlNs($zip->getFromName('xl/sharedStrings.xml')));
            foreach ($sst->si as $si) {
                $sharedStrings[] = (string) ($si->t ?? $si);
            }
        }

        if ($zip->locateName('xl/worksheets/sheet1.xml') === false) {
            throw new \InvalidArgumentException('Lembar kerja (sheet1) tidak ditemukan dalam berkas XLSX.');
        }

        $sheet = simplexml_load_string($this->stripXmlNs($zip->getFromName('xl/worksheets/sheet1.xml')));
        $rawRows = [];

        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r']; // contoh: A1
                $col = $this->columnLetterToIndex(substr($ref, 0, strspn($ref, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ')));
                $cells[$col] = $this->xlsxCellValue($c, $sharedStrings);
            }

            $rawRows[] = $cells; // kunci tetap indeks kolom asli (sel kosong dipertahankan)
        }

        $zip->close();

        if (empty($rawRows)) {
            return [];
        }

        // Sel kosong yang dihilangkan berkas (atau yang tidak pernah ditulis) diisi
        // null agar urutan kolom selalu sinkron dengan header pada setiap baris.
        $maxCols = 0;
        foreach ($rawRows as $cells) {
            if ($cells !== []) {
                $maxCols = max($maxCols, max(array_keys($cells)) + 1);
            }
        }

        $out = [];
        foreach ($rawRows as $cells) {
            $dense = [];
            for ($i = 0; $i < $maxCols; $i++) {
                $dense[$i] = $cells[$i] ?? null;
            }
            $out[] = $dense;
        }

        return $out;
    }

    /**
     * Hilangkan deklarasi namespace XML supaya SimpleXML bisa menavigasi elemen
     * dengan nama polos (tanpa memikirkan prefix/default namespace OOXML).
     */
    private function stripXmlNs(string $xml): string
    {
        return preg_replace('/\sxmlns(:\w+)?="[^"]*"/', '', $xml);
    }

    /**
     * @param  \SimpleXMLElement  $c
     * @param  list<string>  $sharedStrings
     */
    private function xlsxCellValue($c, array $sharedStrings): string
    {
        $t = (string) ($c['t'] ?? '');
        $v = (string) ($c->v ?? '');

        if ($t === 's') {
            return $sharedStrings[(int) $v] ?? '';
        }

        if ($t === 'inlineStr') {
            return (string) ($c->is->t ?? '');
        }

        return $v; // angka, tanggal (angka seri), boolean, rumus hasil
    }

    private function columnLetterToIndex(string $letter): int
    {
        $index = 0;
        for ($i = 0; $i < strlen($letter); $i++) {
            $index = $index * 26 + (ord($letter[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseXls(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());

        // Tanda tangan berkas OLE2 biner asli (BIFF). Tidak dapat diparsir
        // tanpa pustaka pihak ketiga; minta petugas simpan ulang sebagai .xlsx.
        if (substr($content, 0, 8) === "\xD0\xCF\x11\xE0\x1A\xE1\x00\x00") {
            throw new \InvalidArgumentException(
                'File .xls biner asli tidak dapat diparsir. Silakan buka berkas di Microsoft Excel / LibreOffice, lalu simpan ulang sebagai .xlsx (atau gunakan .csv).'
            );
        }

        // Banyak ekspor lama dengan ekstensi .xls justru berisi tabel HTML.
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        $dom->loadHTML(mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8'));
        $tables = $dom->getElementsByTagName('table');

        if ($tables->length === 0) {
            return $this->parseCsvContent($content);
        }

        $rows = [];
        $header = null;
        foreach ($tables->item(0)->getElementsByTagName('tr') as $tr) {
            $values = [];
            foreach ($tr->childNodes as $cell) {
                if (! in_array($cell->nodeName, ['th', 'td'], true)) {
                    continue;
                }
                $values[] = trim($cell->nodeValue);
            }

            if ($values === []) {
                continue;
            }

            if ($header === null) {
                $header = $values;

                continue;
            }

            $rows[] = array_combine($header, array_pad($values, count($header), null)) ?: $values;
        }

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parseCsvContent(string $content): array
    {
        $rows = [];
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header, $row) ?: $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Download format template impor Excel (.xlsx) siswa.
     */
    public function downloadTemplate(?int $id_kelas = null)
    {
        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            ['No', 'ID Siswa (Opsional)', 'Nama Lengkap Siswa', 'NIS', 'NISN', 'Username', 'Password', 'Jenis Kelamin (L/P)'],
            [
                ['1', '', 'Achmad Rifai', '2025001', '0081234567', '2025001', 'siswa123', 'L'],
                ['2', '', 'Bella Ananda Putri', '2025002', '0081234568', '2025002', 'siswa123', 'P'],
            ],
            'format_import_siswa.xlsx',
            'Template Import Siswa'
        );
    }

    /**
     * Unduh seluruh data siswa per kelas dalam format JSON (CI4 /datasiswa/downloadData parity).
     */
    public function downloadData(int $id_kelas): JsonResponse
    {
        $students = Student::with('classroom')->where('classroom_id', $id_kelas)->orderBy('name')->get();
        $list = [];

        foreach ($students as $index => $s) {
            $list[] = [
                'no' => $index + 1,
                'id_siswa' => $s->id,
                'nama' => $s->name,
                'nis' => $s->nis,
                'nisn' => $s->nisn ?? '',
                'jenis_kelamin' => $s->gender,
                'foto' => $s->photo ? asset($s->photo) : asset('assets/img/siswa_sm.png'),
                'username' => $s->user?->username ?? $s->nis,
                'password' => '',
                'nama_kelas' => $s->classroom?->name ?? '',
            ];
        }

        return response()->json([
            'status' => true,
            'siswa' => $list,
        ]);
    }

    /**
     * Upload foto profil siswa (CI4 /datasiswa/uploadFile parity).
     */
    public function uploadFile(Request $request, int $id_siswa): JsonResponse
    {
        $student = Student::findOrFail($id_siswa);

        if (! $request->hasFile('foto') || ! $request->file('foto')->isValid()) {
            return response()->json(['status' => false, 'message' => 'File foto tidak valid.'], 422);
        }

        $file = $request->file('foto');
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'siswa_'.$student->id.'_'.time().'.'.$ext;
        $path = $file->storeAs('uploads/foto_siswa', $filename, 'public');

        $student->photo = 'storage/'.$path;
        $student->save();

        return response()->json([
            'status' => true,
            'success' => true,
            'src' => asset('storage/'.$path),
            'message' => 'Foto siswa berhasil diperbarui',
        ]);
    }

    /**
     * Ganti kata sandi siswa (CI4 /datasiswa/editLogin parity).
     */
    public function editLogin(Request $request): JsonResponse
    {
        $idSiswa = (int) $request->input('id_siswa');
        $password = $request->input('password');

        if (empty($password)) {
            return response()->json(['status' => false, 'message' => 'Password tidak boleh kosong.'], 422);
        }

        $student = Student::with('user')->find($idSiswa);
        if (! $student) {
            return response()->json(['status' => false, 'message' => 'Siswa tidak ditemukan.'], 404);
        }

        if ($student->user) {
            $student->user->update(['password' => Hash::make($password)]);
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Password berhasil diperbarui',
        ]);
    }

    /**
     * Helper pembantu format JSON list siswa.
     */
    protected function formatJsonList($students, int $totalAll, int $totalAktif, int $totalDapo, int $limit, ?string $search, string $filter): JsonResponse
    {
        $lists = [];
        $statusLabels = [
            '1' => ['status' => 'Aktif', 'color' => 'success'],
            '2' => ['status' => 'Lulus', 'color' => 'primary'],
            '3' => ['status' => 'Pindah', 'color' => 'warning'],
            '4' => ['status' => 'Keluar', 'color' => 'danger'],
        ];

        foreach ($students as $s) {
            $lists[] = [
                'id_siswa' => $s->id,
                'id' => $s->id,
                'nama' => $s->name,
                'name' => $s->name,
                'nis' => $s->nis,
                'nisn' => $s->nisn ?? '',
                'nik' => $s->nik ?? '',
                'participant_number' => $s->participant_number ?? '',
                'nama_kelas' => $s->classroom?->name ?? ($s->initial_class ?? ''),
                'classroom_id' => $s->classroom_id,
                'jenis_kelamin' => $s->gender,
                'agama' => $s->religion ?? '',
                'tempat_lahir' => $s->birth_place ?? '',
                'tanggal_lahir' => $s->birth_date?->format('Y-m-d') ?? '',
                'alamat' => $s->address ?? '',
                'hp' => $s->phone ?? '',
                'status' => $s->status ?? '1',
                'active' => ($s->user?->is_active ?? true) ? '1' : '0',
                'foto' => $s->photo ? asset($s->photo) : asset('assets/img/siswa_sm.png'),
                'dapo_id' => $s->dapodik_id,
                'username' => $s->user?->username ?? $s->nis,
                'nama_ayah' => $s->father_name ?? '',
                'nama_ibu' => $s->mother_name ?? '',
            ];
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'lists' => $lists,
            'total' => $students->total(),
            'total_all' => $totalAll,
            'dapo_total' => $totalDapo,
            'aktif_total' => $totalAktif,
            'pages' => $students->lastPage(),
            'page' => $students->currentPage(),
            'search' => $search,
            'perpage' => $limit,
            'filter' => $filter,
        ]);
    }
}
