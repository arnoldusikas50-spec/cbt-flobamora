<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    /**
     * Standard functional teacher levels (Jabatan Guru CI4 parity)
     */
    public const JABATAN_LEVELS = [
        '1' => 'Guru Mata Pelajaran',
        '2' => 'Guru BK',
        '3' => 'Guru Pembimbing Khusus',
        '4' => 'Wali Kelas',
        '5' => 'Kepala Sekolah',
        '6' => 'Wakil Kepala Sekolah',
        '7' => 'Tenaga Pendidik / Staf',
    ];

    /**
     * Kolom yang disaring daftar guru. index() dan list() dulunya punya daftar
     * sendiri (5 kolom vs 3 kolom) jadi hasil pencarian email/nuptk hilang begitu
     * user mengetik satu huruf. Satu daftar, satu sumber kebenaran.
     */
    public const PENCARIAN_KOLOM = ['name', 'nip', 'email', 'code', 'nuptk'];

    /** Ukuran halaman daftar guru; klien tidak mengirim `limit`, jadi angka ini yang dipakai kedua jalur. */
    public const PER_PAGE = 15;

    /**
     * Standard extracurricular activities
     */
    public const EKSKUL_LIST = [
        '1' => 'Pramuka',
        '2' => 'Palang Merah Remaja (PMR)',
        '3' => 'Paskibra',
        '4' => 'Kerohanian Islam (Rohis)',
        '5' => 'Futsal / Sepakbola',
        '6' => 'Bola Basket',
        '7' => 'Seni Musik / Band',
        '8' => 'Seni Tari',
        '9' => 'English Club',
        '10' => 'Klub Komputer & Robotik',
    ];

    /**
     * Tampilkan halaman daftar guru.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = $request->input('search');
        $dapodik = $request->input('dapodik', 'all');

        $teachers = $this->paginateTeachers($request);

        // Data statistik untuk ringkasan UI
        $totalGuru = Teacher::count();
        $guruAktif = Teacher::where('is_active', true)->count();
        $guruDapodik = Teacher::whereNotNull('dapodik_id')->where('dapodik_id', '!=', '')->count();
        $totalMapel = Subject::count();

        // Kelas & Mapel map
        $kelass = Classroom::orderBy('level')->orderBy('name')->get();
        $mapels = Subject::orderBy('name')->get();

        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        // Jika request membutuhkan JSON (AJAX list)
        if ($request->wantsJson() || $request->ajax() || $request->has('page_ajax')) {
            return $this->formatJsonList($teachers);
        }

        return view('cbt.admin.master.guru', [
            'teachers' => $teachers,
            'search' => $search,
            'dapodik' => $dapodik,
            'totalGuru' => $totalGuru,
            'guruAktif' => $guruAktif,
            'guruDapodik' => $guruDapodik,
            'totalMapel' => $totalMapel,
            'kelass' => $kelass,
            'namaKelas' => $kelass->pluck('name', 'id')->all(),
            'mapels' => $mapels,
            'levels' => self::JABATAN_LEVELS,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Query dasar daftar guru. Satu-satunya tempat predikat pencarian dan
     * penyaring dapodik ditulis, supaya paint pertama (Blade) dan paint AJAX
     * (list) menghitung populasi yang sama.
     */
    private function daftarGuruQuery(Request $request): Builder
    {
        $search = $request->input('search');
        $dapodik = $request->input('dapodik', 'all');

        // Kepala Sekolah (level '5') selalu urutan pertama, sisanya terbaru di atas.
        $query = Teacher::with(['user', 'classroom'])
            ->orderByRaw("case when level = ? then 0 else 1 end", ['5'])
            ->latest('id');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                foreach (self::PENCARIAN_KOLOM as $kolom) {
                    $q->orWhere($kolom, 'like', "%{$search}%");
                }
            });
        }

        if ($dapodik === 'synced') {
            $query->whereNotNull('dapodik_id')->where('dapodik_id', '!=', '');
        } elseif ($dapodik === 'local') {
            $query->where(function ($q) {
                $q->whereNull('dapodik_id')->orWhere('dapodik_id', '');
            });
        }

        return $query;
    }

    /**
     * Paginasi daftar guru untuk kedua jalur. `?page` yang jatuh di luar
     * rentang dipotong ke halaman terakhir terisi, bukan dibiarkan kosong:
     * halaman kosong akan membuat nomor baris dan pager Blade saling bertentangan.
     */
    private function paginateTeachers(Request $request): LengthAwarePaginator
    {
        $limit = max(1, (int) $request->input('limit', self::PER_PAGE));
        $page = max(1, (int) $request->input('page', 1));

        $teachers = $this->daftarGuruQuery($request)->paginate($limit, ['*'], 'page', $page)->withQueryString();

        $lastFilled = max(1, $teachers->lastPage());
        if ($page > $lastFilled) {
            $teachers = $this->daftarGuruQuery($request)->paginate($limit, ['*'], 'page', $lastFilled)->withQueryString();
        }

        return $teachers;
    }

    /**
     * AJAX pagination endpoint (CI4 /dataguru/list parity).
     */
    public function list(Request $request): JsonResponse
    {
        return $this->formatJsonList($this->paginateTeachers($request));
    }

    /**
     * Data format untuk DataTables (CI4 /dataguru/data parity).
     */
    public function data(Request $request): JsonResponse
    {
        $search = $request->input('search.value');
        $query = Teacher::with(['user', 'classroom'])->latest('id');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $records = $query->get();
        $data = [];

        foreach ($records as $index => $t) {
            $data[] = [
                'no' => $index + 1,
                'id_guru' => $t->id,
                'nama_guru' => $t->name,
                'nip' => $t->nip ?? '—',
                'email' => $t->email ?? '—',
                'active' => $t->is_active ? '1' : '0',
                'status' => $t->is_active ? 'Aktif' : 'Nonaktif',
                'username' => $t->user?->username ?? '—',
            ];
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => count($data),
            'recordsFiltered' => count($data),
            'data' => $data,
        ]);
    }

    /**
     * Halaman Tambah & Impor Guru (CI4 /dataguru/add parity).
     */
    public function create(): View
    {
        $kelass = Classroom::orderBy('level')->orderBy('name')->get();
        $mapels = Subject::orderBy('name')->get();
        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        return view('cbt.admin.master.guru_add', [
            'kelass' => $kelass,
            'mapels' => $mapels,
            'levels' => self::JABATAN_LEVELS,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Simpan data guru baru.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        // Support both CI4 nama_guru & Laravel name
        $name = $request->input('nama_guru') ?? $request->input('name');
        $name = is_string($name) ? mb_strtoupper(trim($name)) : $name;
        $nip = $request->input('nip');
        $username = $request->input('username');
        $password = $request->input('password');

        if (empty($name)) {
            if ($request->wantsJson()) {
                return response()->json(['status' => false, 'message' => 'Nama guru wajib diisi.'], 422);
            }

            return back()->withErrors(['name' => 'Nama guru wajib diisi.'])->withInput();
        }

        // Cek keunikan NIP jika ada
        if (! empty($nip)) {
            $existingNip = Teacher::where('nip', $nip)->first();
            if ($existingNip) {
                if ($request->wantsJson()) {
                    return response()->json(['status' => false, 'message' => 'NIP sudah digunakan.'], 422);
                }

                return back()->withErrors(['nip' => 'NIP sudah digunakan.'])->withInput();
            }
        }

        // Cek keunikan username jika dibuat akun
        $userId = null;
        if (! empty($username) || ! empty($request->input('create_user'))) {
            $username = ! empty($username) ? trim($username) : (! empty($nip) ? $nip : Str::slug($name, '_'));
            $userPassword = ! empty($password) ? $password : 'password123';
            $email = $request->input('email') ?? "{$username}@sekolah.sch.id";

            $existingUser = User::where('username', $username)->first();
            if ($existingUser) {
                if ($request->wantsJson()) {
                    return response()->json(['status' => false, 'message' => 'Username akun sudah digunakan.'], 422);
                }

                return back()->withErrors(['username' => 'Username akun sudah digunakan.'])->withInput();
            }

            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make($userPassword),
                'role' => 'guru',
                'is_active' => true,
            ]);
            $userId = $user->id;
        }

        $teacher = Teacher::create([
            'user_id' => $userId,
            'nip' => $nip,
            'name' => $name,
            'code' => $request->input('kode_guru') ?? $request->input('code'),
            'nuptk' => $request->input('nuptk'),
            'nik' => $request->input('nik') ?? $request->input('no_ktp'),
            'email' => $request->input('email'),
            'phone' => $request->input('no_hp') ?? $request->input('phone'),
            'gender' => $request->input('jenis_kelamin') ?? $request->input('gender'),
            'religion' => $request->input('agama') ?? $request->input('religion'),
            'birth_place' => $request->input('tempat_lahir') ?? $request->input('birth_place'),
            'birth_date' => $request->input('tgl_lahir') ?? $request->input('birth_date'),
            'address' => $request->input('alamat_jalan') ?? $request->input('address'),
            'district' => $request->input('kecamatan') ?? $request->input('district'),
            'city' => $request->input('kabupaten') ?? $request->input('city'),
            'province' => $request->input('provinsi') ?? $request->input('province'),
            'postal_code' => $request->input('kode_pos') ?? $request->input('postal_code'),
            'level' => $request->input('level') ?? '1',
            'classroom_id' => $request->input('kelas_wali') ?? $request->input('classroom_id'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Data guru berhasil ditambahkan.',
                'data' => $teacher,
            ], 201);
        }

        return redirect()->route('cbt.admin.master.guru.index')->with('success', 'Data guru berhasil disimpan.');
    }

    /**
     * Tampilkan data spesifik guru (JSON detail).
     */
    public function show(int $id): JsonResponse
    {
        $teacher = Teacher::with(['user', 'classroom'])->findOrFail($id);
        $namaKelas = Classroom::pluck('name', 'id')->all();

        return response()->json([
            'status' => true,
            'success' => true,
            'data' => [
                'id_guru' => $teacher->id,
                'id' => $teacher->id,
                'nip' => $teacher->nip ?? '',
                'nuptk' => $teacher->nuptk ?? '',
                'nik' => $teacher->nik ?? '',
                'no_ktp' => $teacher->nik ?? '',
                'nama_guru' => $teacher->name,
                'name' => $teacher->name,
                'email' => $teacher->email ?? ($teacher->user?->email ?? ''),
                'username' => $teacher->user?->username ?? '',
                'no_hp' => $teacher->phone ?? '',
                'phone' => $teacher->phone ?? '',
                'foto' => $teacher->photo ? asset($teacher->photo) : asset('assets/img/guru.png'),
                'active' => $teacher->is_active ? '1' : '0',
                'status' => $teacher->is_active ? 'Aktif' : 'Nonaktif',
                'dapo_id' => $teacher->dapodik_id,
                'ptk_id' => $teacher->dapodik_id,
                'level' => self::JABATAN_LEVELS[$teacher->level] ?? ($teacher->level ?? 'Guru Mata Pelajaran'),
                'nama_kelas' => $teacher->classroom?->name ?? '',
                'mapels' => $teacher->mapelsLengkap($namaKelas),
                'ekstras' => $teacher->ekstras,
                'gender' => $teacher->gender ?? '',
                'religion' => $teacher->religion ?? '',
                'birth_place' => $teacher->birth_place ?? '',
                'birth_date' => $teacher->birth_date?->format('Y-m-d') ?? '',
                'address' => $teacher->address ?? '',
                'district' => $teacher->district ?? '',
                'city' => $teacher->city ?? '',
                'province' => $teacher->province ?? '',
                'postal_code' => $teacher->postal_code ?? '',
            ],
        ]);
    }

    /**
     * Halaman Edit Guru (CI4 /dataguru/edit/{id} parity).
     */
    public function edit(int $id): View|RedirectResponse
    {
        $teacher = Teacher::with(['user', 'classroom'])->find($id);

        if (! $teacher) {
            return redirect()->route('cbt.admin.master.guru.index')->with('error', 'Guru tidak ditemukan.');
        }

        $kelass = Classroom::orderBy('level')->orderBy('name')->get();
        $mapels = Subject::orderBy('name')->get();
        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        return view('cbt.admin.master.guru_edit', [
            'guru' => $teacher,
            'kelass' => $kelass,
            'mapels' => $mapels,
            'levels' => self::JABATAN_LEVELS,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Perbarui data guru (CI4 /dataguru/save parity).
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $teacher = Teacher::with('user')->findOrFail($id);

        $name = $request->input('nama_guru') ?? $request->input('name') ?? $teacher->name;
        $name = is_string($name) ? mb_strtoupper(trim($name)) : $name;
        $nip = $request->input('nip') ?? $teacher->nip;
        $email = $request->input('email') ?? $teacher->email;
        $phone = $request->input('no_hp') ?? $request->input('phone') ?? $teacher->phone;

        // Validasi keunikan NIP jika berubah
        if (! empty($nip) && $nip !== $teacher->nip) {
            $existingNip = Teacher::where('nip', $nip)->where('id', '!=', $id)->first();
            if ($existingNip) {
                if ($request->wantsJson()) {
                    return response()->json(['status' => false, 'message' => 'NIP sudah dipakai oleh guru lain.'], 422);
                }

                return back()->withErrors(['nip' => 'NIP sudah dipakai oleh guru lain.'])->withInput();
            }
        }

        $updateData = [
            'name' => $name,
            'nip' => $nip,
            'email' => $email,
            'phone' => $phone,
            'code' => $request->input('kode_guru') ?? $request->input('code') ?? $teacher->code,
            'nuptk' => $request->input('nuptk') ?? $teacher->nuptk,
            'nik' => $request->input('nik') ?? $request->input('no_ktp') ?? $teacher->nik,
            'gender' => $request->input('jenis_kelamin') ?? $request->input('gender') ?? $teacher->gender,
            'religion' => $request->input('agama') ?? $request->input('religion') ?? $teacher->religion,
            'birth_place' => $request->input('tempat_lahir') ?? $request->input('birth_place') ?? $teacher->birth_place,
            'birth_date' => $request->input('tgl_lahir') ?? $request->input('birth_date') ?? $teacher->birth_date,
            'address' => $request->input('alamat_jalan') ?? $request->input('address') ?? $teacher->address,
            'district' => $request->input('kecamatan') ?? $request->input('district') ?? $teacher->district,
            'city' => $request->input('kabupaten') ?? $request->input('city') ?? $teacher->city,
            'province' => $request->input('provinsi') ?? $request->input('province') ?? $teacher->province,
            'postal_code' => $request->input('kode_pos') ?? $request->input('postal_code') ?? $teacher->postal_code,
        ];

        if ($request->has('level')) {
            $updateData['level'] = $request->input('level');
        }
        if ($request->has('kelas_wali') || $request->has('classroom_id')) {
            $updateData['classroom_id'] = $request->input('kelas_wali') ?? $request->input('classroom_id');
        }
        if ($request->has('is_active')) {
            $updateData['is_active'] = $request->boolean('is_active');
        }

        $teacher->update($updateData);

        // Sinkronisasi ke tabel users
        if ($teacher->user) {
            $userUpdate = ['name' => $name];
            if (! empty($email)) {
                $userUpdate['email'] = $email;
            }
            if (! empty($request->input('username'))) {
                $userUpdate['username'] = trim($request->input('username'));
            }
            if (! empty($request->input('password')) || ! empty($request->input('new'))) {
                $userUpdate['password'] = Hash::make($request->input('password') ?? $request->input('new'));
            }
            $teacher->user->update($userUpdate);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Data guru berhasil diperbarui.',
                'data' => $teacher,
            ]);
        }

        return redirect()->route('cbt.admin.master.guru.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Halaman Detail & Integritas Penghapusan Guru (CI4 /dataguru/detail/{id} parity).
     */
    public function detail(int $id): View|RedirectResponse
    {
        $teacher = Teacher::with(['user', 'classroom'])->find($id);

        if (! $teacher) {
            return redirect()->route('cbt.admin.master.guru.index')->with('error', 'Guru tidak ditemukan.');
        }

        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        // Hitung relasi data sistem
        $bankCount = QuestionBank::where('teacher_id', $id)->count();
        $nilaiCount = $teacher->nilaiGuru()->count();

        return view('cbt.admin.master.guru_detail', [
            'guru' => $teacher,
            'namaKelas' => Classroom::pluck('name', 'id')->all(),
            'bankCount' => $bankCount,
            'nilaiCount' => $nilaiCount,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Halaman Penugasan Mapel & Kelas / Jabatan Guru (CI4 /dataguru/editmapel/{id} parity).
     */
    public function editMapel(int $id): View|RedirectResponse
    {
        $teacher = Teacher::with(['user', 'classroom'])->find($id);

        if (! $teacher) {
            return redirect()->route('cbt.admin.master.guru.index')->with('error', 'Guru tidak ditemukan.');
        }

        $kelass = Classroom::orderBy('level')->orderBy('name')->get();
        $mapels = Subject::orderBy('name')->get();
        $activeTp = AcademicYear::where('is_active', true)->first();
        $activeSmt = AcademicSemester::where('is_active', true)->first();

        return view('cbt.admin.master.guru_editmapel', [
            'guru' => $teacher,
            'kelass' => $kelass,
            'mapels' => $mapels,
            'levels' => self::JABATAN_LEVELS,
            'ekskul' => self::EKSKUL_LIST,
            'activeTp' => $activeTp,
            'activeSmt' => $activeSmt,
        ]);
    }

    /**
     * Simpan Penugasan Mapel & Kelas (CI4 /dataguru/saveJabatan parity).
     */
    public function saveMapel(Request $request, ?int $id = null): JsonResponse
    {
        $guruId = $id ?? (int) $request->input('id_guru');
        $teacher = Teacher::findOrFail($guruId);

        $idLevel = $request->input('level');
        $kelasWali = $request->input('kelas_wali');

        // Jika guru ditugaskan sebagai Wali Kelas (level = '4')
        if ($idLevel === '4' && ! empty($kelasWali)) {
            // Lepas wali kelas dari guru lain untuk kelas ini agar tidak duplikat
            Teacher::where('classroom_id', $kelasWali)
                ->where('id', '!=', $guruId)
                ->update(['classroom_id' => null]);
            $teacher->classroom_id = $kelasWali;
        } else {
            $teacher->classroom_id = $kelasWali ?: null;
        }

        $teacher->level = $idLevel ?: '1';

        // Susun mapel_kelas
        $mapels = [];
        $postedMapels = $request->input('mapel', []);
        if (is_array($postedMapels)) {
            foreach ($postedMapels as $mapelId) {
                $namaMapel = $request->input('nama_mapel'.$mapelId);
                if (empty($namaMapel)) {
                    $mObj = Subject::find($mapelId);
                    $namaMapel = $mObj ? $mObj->name : "Mapel #{$mapelId}";
                }
                $kelasmapel = $request->input('kelasmapel'.$mapelId, []);
                $selectedKelas = [];
                if (is_array($kelasmapel)) {
                    foreach ($kelasmapel as $kls) {
                        $selectedKelas[] = ['kelas' => $kls];
                    }
                }
                $mapels[] = [
                    'id_mapel' => $mapelId,
                    'nama_mapel' => $namaMapel,
                    'kelas_mapel' => $selectedKelas,
                    'kelas' => array_column($selectedKelas, 'kelas'),
                ];
            }
        }

        // Susun ekstra_kelas
        $ekstras = [];
        $postedEkstras = $request->input('ekstra', []);
        if (is_array($postedEkstras)) {
            foreach ($postedEkstras as $exId) {
                $namaEkstra = $request->input('nama_ekstra'.$exId);
                if (empty($namaEkstra) && isset(self::EKSKUL_LIST[$exId])) {
                    $namaEkstra = self::EKSKUL_LIST[$exId];
                }
                $kelasekstra = $request->input('kelasekstra'.$exId, []);
                $selectedKelas = [];
                if (is_array($kelasekstra)) {
                    foreach ($kelasekstra as $kls) {
                        $selectedKelas[] = ['kelas' => $kls];
                    }
                }
                $ekstras[] = [
                    'id_ekstra' => $exId,
                    'nama_ekstra' => $namaEkstra,
                    'kelas_ekstra' => $selectedKelas,
                    'kelas' => array_column($selectedKelas, 'kelas'),
                ];
            }
        }

        $teacher->assignments = [
            'mapel_kelas' => $mapels,
            'ekstra_kelas' => $ekstras,
        ];
        $teacher->save();

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => 'Penugasan guru berhasil disimpan.',
        ]);
    }

    /**
     * AJAX salin penugasan dari periode lain (CI4 /dataguru/getAssignmentSource parity).
     */
    public function getAssignmentSource(Request $request): JsonResponse
    {
        $idGuru = (int) $request->input('id_guru');
        $teacher = Teacher::find($idGuru);

        if (! $teacher) {
            return response()->json([
                'status' => false,
                'message' => 'Guru tidak ditemukan.',
            ], 404);
        }

        $assignments = $teacher->assignments ?? [];

        return response()->json([
            'status' => true,
            'data' => [
                'id_guru' => $idGuru,
                'id_level' => $teacher->level ?? '1',
                'id_kelas' => $teacher->classroom_id,
                'mapel_kelas' => $assignments['mapel_kelas'] ?? [],
                'ekstra_kelas' => $assignments['ekstra_kelas'] ?? [],
            ],
        ]);
    }

    /**
     * Hapus data guru tunggal (CI4 /dataguru/delete parity).
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);

        // Periksa apakah memiliki bank soal aktif
        $linkedCount = QuestionBank::where('teacher_id', $id)->count();
        $isForce = $request->boolean('force') || $request->input('force') == '1';

        // `force` di sini hanya melepas bank soal lalu soft delete; buku nilai tetap hidup
        // sambil menunjuk guru yang dibuang, jadi ledger menolak jalur ini meski dipaksa.
        $nilaiCount = $teacher->nilaiGuru()->count();

        if ($nilaiCount > 0) {
            $msg = "Guru masih memiliki {$nilaiCount} baris buku nilai guru, sehingga data guru tidak dapat dihapus.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'success' => false,
                    'count' => $nilaiCount,
                    'message' => $msg,
                ], 422);
            }

            return back()->with('error', $msg);
        }

        if ($linkedCount > 0 && ! $isForce) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'success' => false,
                    'count' => $linkedCount,
                    'message' => "Guru memiliki {$linkedCount} bank soal terkait. Gunakan penghapusan permanen dari menu detail.",
                ], 422);
            }

            return back()->with('error', "Guru memiliki {$linkedCount} bank soal terkait.");
        }

        // Hapus atau lepaskan relasi
        if ($isForce) {
            QuestionBank::where('teacher_id', $id)->update(['teacher_id' => null]);
        }

        $teacher->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Data guru berhasil dihapus.',
            ]);
        }

        return redirect()->route('cbt.admin.master.guru.index')->with('success', 'Data guru berhasil dihapus.');
    }

    /**
     * Force delete data guru dari halaman detail.
     */
    public function forceDelete(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        $teacherId = $id ?? (int) $request->input('id_guru');
        $teacher = Teacher::findOrFail($teacherId);

        // nilai_guru.teacher_id CASCADE: forceDelete benar-benar membuang buku nilai,
        // sesuatu yang tidak pernah dilakukan CI4 deleteGuruLinked().
        $nilaiCount = $teacher->nilaiGuru()->count();

        if ($nilaiCount > 0) {
            $msg = "Guru masih memiliki {$nilaiCount} baris buku nilai guru. Penghapusan permanen akan membuang seluruh nilai tersebut, sehingga dibatalkan.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'success' => false,
                    'count' => $nilaiCount,
                    'message' => $msg,
                ], 422);
            }

            return back()->with('error', $msg);
        }

        QuestionBank::where('teacher_id', $teacherId)->update(['teacher_id' => null]);
        $teacher->forceDelete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'success' => true,
                'message' => 'Guru dan relasi terkait berhasil dihapus permanen.',
            ]);
        }

        return redirect()->route('cbt.admin.master.guru.index')->with('success', 'Guru berhasil dihapus permanen.');
    }

    /**
     * Hapus massal guru (CI4 /dataguru/hapus_semua parity).
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (empty($ids) || ! is_array($ids)) {
            return response()->json([
                'status' => false,
                'message' => 'Tidak ada data guru yang dipilih.',
            ], 422);
        }

        $deleted = 0;
        $tertahan = 0;
        foreach ($ids as $id) {
            $t = Teacher::find($id);
            if ($t) {
                if ($t->nilaiGuru()->exists()) {
                    $tertahan++;

                    continue;
                }
                $t->delete();
                $deleted++;
            }
        }

        $pesan = "Sebanyak {$deleted} data guru berhasil dihapus.";
        if ($tertahan > 0) {
            $pesan .= " Sebanyak {$tertahan} guru dilewati karena masih memiliki baris buku nilai guru.";
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'message' => $pesan,
            'total' => $deleted,
            'tertahan' => $tertahan,
        ]);
    }

    /**
     * Impor massal data guru dari array / Excel (CI4 /dataguru/do_import parity).
     */
    public function import(Request $request): JsonResponse|RedirectResponse
    {
        $inputGurus = $request->input('guru', []);

        // Jalur berkas langsung (.csv/.xlsx/.xls): baris diparse di server
        // lewat TabularFileParser; kolom mengikuti format template (baris 1 header).
        if ($request->hasFile('file_guru')) {
            $request->validate([
                'file_guru' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xlsx,xls'],
            ]);

            try {
                $rows = app(\App\Services\TabularFileParser::class)->rows($request->file('file_guru'));
            } catch (\Throwable $e) {
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['status' => false, 'message' => 'Berkas tidak dapat dibaca: '.$e->getMessage()], 422);
                }

                return back()->with('error', 'Berkas tidak dapat dibaca: '.$e->getMessage());
            }

            array_shift($rows); // header
            $inputGurus = [];
            foreach ($rows as $cols) {
                $cols = array_values($cols);
                if (count($cols) < 3) {
                    continue;
                }
                $nama = trim((string) ($cols[2] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $inputGurus[] = [
                    '2' => $nama,
                    '3' => trim((string) ($cols[3] ?? '')),
                    '4' => trim((string) ($cols[4] ?? '')),
                    '5' => trim((string) ($cols[5] ?? '')),
                    '6' => trim((string) ($cols[6] ?? '')),
                ];
            }
        }

        if (empty($inputGurus) || ! is_array($inputGurus)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'Tidak ada data guru untuk diimpor.'], 422);
            }

            return back()->with('error', 'Tidak ada data guru untuk diimpor.');
        }

        $imported = 0;
        foreach ($inputGurus as $item) {
            // CI4 import indexing:
            // 2: Nama Guru, 3: NIP, 4: Kode Guru, 5: Username, 6: Password
            $nama = mb_strtoupper(trim((string) ($item['2'] ?? ($item['name'] ?? ''))));
            if (empty($nama)) {
                continue;
            }

            $nip = trim($item['3'] ?? ($item['nip'] ?? ''));
            $kode = trim($item['4'] ?? ($item['code'] ?? ''));
            $username = trim($item['5'] ?? ($item['username'] ?? ''));
            $password = trim($item['6'] ?? ($item['password'] ?? ''));

            $userId = null;
            if (! empty($username)) {
                $user = User::where('username', $username)->first();
                if (! $user) {
                    $user = User::create([
                        'name' => $nama,
                        'username' => $username,
                        'email' => "{$username}@sekolah.sch.id",
                        'password' => Hash::make(! empty($password) ? $password : 'password123'),
                        'role' => 'guru',
                        'is_active' => true,
                    ]);
                }
                $userId = $user->id;
            }

            Teacher::create([
                'user_id' => $userId,
                'name' => $nama,
                'nip' => ! empty($nip) ? $nip : null,
                'code' => ! empty($kode) ? $kode : null,
                'is_active' => true,
            ]);

            $imported++;
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'success' => true,
                'total' => $imported,
                'message' => "Berhasil mengimpor {$imported} data guru.",
            ]);
        }

        return redirect()->route('cbt.admin.master.guru.index')->with('success', "Berhasil mengimpor {$imported} data guru.");
    }

    /**
     * Download format template impor Excel (.xlsx) guru.
     */
    public function downloadTemplate()
    {
        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            ['No', 'ID Guru (Opsional)', 'Nama Lengkap Guru', 'NIP / NUPTK', 'Kode Guru', 'Username', 'Password'],
            [
                ['1', '', 'Drs. Hendro Wibowo, M.Pd.', '197505122000031002', 'HW', 'hendro75', 'guru123'],
                ['2', '', 'Siti Aminah, S.Pd.', '198203152008012015', 'SA', 'sitiaminah', 'guru123'],
            ],
            'format_import_guru.xlsx',
            'Template Import Guru'
        );
    }

    /**
     * Unduh seluruh data guru dalam format JSON / CSV untuk update massal.
     */
    public function downloadData(): JsonResponse
    {
        $gurus = Teacher::orderBy('name')->get();
        $list = [];

        foreach ($gurus as $index => $g) {
            $list[] = [
                'no' => $index + 1,
                'id_guru' => $g->id,
                'nama_guru' => $g->name,
                'nip' => $g->nip ?? '',
                'jenis_kelamin' => $g->gender ?? '',
                'foto' => $g->photo ? asset($g->photo) : asset('assets/img/guru.png'),
                'username' => $g->user?->username ?? '',
                'password' => '',
            ];
        }

        return response()->json([
            'status' => true,
            'guru' => $list,
        ]);
    }

    /**
     * Unggah / ganti foto profil guru.
     */
    public function uploadFoto(Request $request, int $id): JsonResponse
    {
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto.required' => 'Pilih file foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($teacher->photo && str_starts_with($teacher->photo, 'storage/')) {
            $oldPath = str_replace('storage/', '', $teacher->photo);
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $file = $request->file('foto');
        $filename = 'guru_'.$teacher->id.'_'.time().'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs('uploads/foto_guru', $filename, 'public');

        $teacher->photo = 'storage/'.$path;
        $teacher->save();

        return response()->json([
            'status' => true,
            'success' => true,
            'src' => asset($teacher->photo),
            'message' => 'Foto guru berhasil diperbarui.',
        ]);
    }

    /**
     * Hapus foto profil guru.
     */
    public function deleteFoto(int $id): JsonResponse
    {
        $teacher = Teacher::findOrFail($id);

        if ($teacher->photo && str_starts_with($teacher->photo, 'storage/')) {
            $oldPath = str_replace('storage/', '', $teacher->photo);
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $teacher->photo = null;
        $teacher->save();

        return response()->json([
            'status' => true,
            'success' => true,
            'src' => asset('assets/img/guru.png'),
            'message' => 'Foto guru berhasil dihapus.',
        ]);
    }

    /**
     * Simpan tanda tangan digital guru (CI4 /dataguru/save_signature parity).
     */
    public function saveSignature(Request $request): JsonResponse
    {
        $guruId = (int) $request->input('id_guru');
        $image = $request->input('image');

        if (empty($guruId) || empty($image)) {
            return response()->json(['status' => false, 'message' => 'Data tanda tangan tidak lengkap.'], 422);
        }

        $teacher = Teacher::find($guruId);
        if (! $teacher) {
            return response()->json(['status' => false, 'message' => 'Guru tidak ditemukan.'], 404);
        }

        if (! preg_match('/^data:image\/(png|jpeg|jpg);base64,/', $image)) {
            return response()->json(['status' => false, 'message' => 'Format gambar tanda tangan tidak valid.'], 422);
        }

        $cleanData = preg_replace('#^data:image/\w+;base64,#i', '', $image);
        $binary = base64_decode($cleanData);

        $filename = 'ttd_'.$guruId.'_'.time().'.png';
        $path = 'uploads/signatures/'.$filename;

        Storage::disk('public')->put($path, $binary);
        $teacher->signature = 'storage/'.$path;
        $teacher->save();

        return response()->json([
            'status' => true,
            'success' => true,
            'src' => asset('storage/'.$path),
            'message' => 'Tanda tangan digital berhasil disimpan.',
        ]);
    }

    /**
     * Hapus tanda tangan digital guru.
     */
    public function deleteSignature(Request $request): JsonResponse
    {
        $guruId = (int) $request->input('id_guru');
        $teacher = Teacher::find($guruId);

        if ($teacher && ! empty($teacher->signature)) {
            $relPath = str_replace('storage/', '', $teacher->signature);
            Storage::disk('public')->delete($relPath);
            $teacher->signature = null;
            $teacher->save();

            return response()->json(['status' => true, 'message' => 'Tanda tangan berhasil dihapus.']);
        }

        return response()->json(['status' => false, 'message' => 'Tanda tangan tidak ditemukan.'], 404);
    }

    /**
     * Helper pembantu format JSON list guru.
     */
    protected function formatJsonList(LengthAwarePaginator $teachers): JsonResponse
    {
        $gurus = [];
        $namaKelas = Classroom::pluck('name', 'id')->all();

        foreach ($teachers as $t) {
            $gurus[] = [
                'id_guru' => $t->id,
                'id' => $t->id,
                'nip' => $t->nip ?? '',
                'nuptk' => $t->nuptk ?? '',
                'no_ktp' => $t->nik ?? '',
                'nama_guru' => $t->name,
                'name' => $t->name,
                'email' => $t->email ?? ($t->user?->email ?? ''),
                'username' => $t->user?->username ?? '',
                'no_hp' => $t->phone ?? '',
                'phone' => $t->phone ?? '',
                'foto' => $t->photo ? asset($t->photo) : asset('assets/img/guru.png'),
                'active' => $t->is_active ? '1' : '0',
                'status' => $t->is_active ? 'Aktif' : 'Nonaktif',
                'dapo_id' => $t->dapodik_id,
                'ptk_id' => $t->dapodik_id,
                'level' => self::JABATAN_LEVELS[$t->level] ?? ($t->level ?? 'Guru Mata Pelajaran'),
                'nama_kelas' => $t->classroom?->name ?? '',
                'mapels' => $t->mapelsLengkap($namaKelas),
                'ekstras' => $t->ekstras,
            ];
        }

        return response()->json([
            'status' => true,
            'success' => true,
            'data' => [
                'gurus' => $gurus,
                'pagination' => [
                    'total' => $teachers->total(),
                    'total_pages' => $teachers->lastPage(),
                    'offset' => ($teachers->currentPage() - 1) * $teachers->perPage(),
                    'from' => $teachers->firstItem() ?? 0,
                    'to' => $teachers->lastItem() ?? 0,
                    'page' => $teachers->currentPage(),
                    'limit' => $teachers->perPage(),
                ],
            ],
        ]);
    }
}
