<?php

use App\Http\Controllers\AdminCbtController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CbtStatusController;
use App\Http\Controllers\ExamScheduleController;
use App\Http\Controllers\KartusoalController;
use App\Http\Controllers\Master\StudentController;
use App\Http\Controllers\Master\TeacherController;
use App\Http\Controllers\QualityDashboardController;
use App\Http\Controllers\QuestionBankAiController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\StudentExamController;
use App\Support\StaffRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes (Web & API v1)
|--------------------------------------------------------------------------
*/

// Root redirect
Route::get('/', function (\Illuminate\Http\Request $request) {
    if (Auth::check()) {
        $user = Auth::user();
        if (StaffRole::isStaff($user)) {
            return redirect()->route('cbt.admin.dashboard');
        }

        return redirect()->to('/cbt/siswa');
    }

    return redirect()->to(\App\Support\AuthRedirect::guestUrl($request));
});

// Web Authentication (Terpisah Siswa & Admin/Staf)
Route::get('/login', [AuthController::class, 'showStudentLogin'])->name('login');
Route::get('/login/siswa', [AuthController::class, 'showStudentLogin'])->name('login.student');
Route::get('/auth', [AuthController::class, 'showAdminLogin'])->name('login.admin');
Route::get('/admin/auth', fn () => redirect()->route('login.admin'));
Route::get('/admin/login', fn () => redirect()->route('login.admin'));
Route::post('/login', [AuthController::class, 'login']);
Route::post('/auth', [AuthController::class, 'loginStaff'])->name('login.staff');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// REST API v1 Authentication (FR-API-01)
Route::prefix('api/v1/auth')->name('api.v1.auth.')->group(function () {
    Route::post('/login', [AuthApiController::class, 'login'])->name('login');
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('logout');
    Route::get('/me', [AuthApiController::class, 'me'])->name('me');
});

// Load CBT core & administrative routes
require __DIR__.'/cbt.php';

// Legacy CI4 Global URL Compatibility
Route::middleware('auth')->group(function () {
    Route::get('/pengumuman', fn () => redirect()->route('cbt.pengumuman.index'));
    Route::get('/cbtpengumuman', fn () => redirect()->route('cbt.pengumuman.index'));
    Route::get('/guru/tujuan', fn () => redirect()->route('cbt.guru.tujuan.index'));
    Route::get('/guru/tujuan/export', fn () => redirect()->route('cbt.guru.tujuan.export_pdf'));
    Route::get('/guru/tujuan/export_excel', fn () => redirect()->route('cbt.guru.tujuan.export'));
    Route::get('/guru/tujuan/download_template', fn () => redirect()->route('cbt.guru.tujuan.template'));
    // Beranda staf kanonik kini dilayani langsung di /dashboard (nama route
    // `cbt.admin.dashboard`). Siswa yang membuka URL ini tetap diarahkan ke
    // portalnya — paritas alias CI4 `/dashboard`. Peran di luar staf admin
    // ditolak 403, setara middleware cbt.role pada grup /cbt/admin.
    Route::get('/dashboard', function (AdminCbtController $controller) {
        $user = Auth::user();
        if ($user?->hasRole('siswa')) {
            return redirect()->route('cbt.siswa.dashboard');
        }
        abort_unless(StaffRole::isStaff($user), 403);

        return $controller->dashboard(request());
    })->name('cbt.admin.dashboard');

    // Shortcut / Alias KPI & Quality Dashboard
    Route::get('/kpi', fn () => redirect()->route('cbt.quality.summary'))->name('kpi');
    Route::get('/dashboard/kpi', fn () => redirect()->route('cbt.quality.summary'));
    Route::get('/cbt/kpi', fn () => redirect()->route('cbt.quality.summary'));
    Route::get('/cbt', fn () => redirect()->route('cbt.siswa.dashboard'));
    Route::get('/cbtsiswa', fn () => redirect()->route('cbt.siswa.dashboard'));
    Route::get('/cbtsiswa/cbt', fn () => redirect()->route('cbt.siswa.dashboard'));
    Route::get('/siswa/profil', fn () => redirect()->route('cbt.akun_siswa.index'));
    Route::get('/cbt/siswa/profil', fn () => redirect()->route('cbt.akun_siswa.index'));
    Route::get('/cbtbanksoal', fn () => redirect()->route('cbt.admin.bank_soal'));
    Route::get('/cbtbanksoal/addBank', fn () => redirect()->route('cbt.question_banks.create'));
    Route::get('/cbtbanksoal/editBank/{id}', fn ($id) => redirect()->route('cbt.question_banks.edit', ['id' => $id]));
    Route::get('/cbtbanksoal/detail/{id}', fn ($id) => redirect()->route('cbt.question_banks.detail', ['id' => $id]));
    // Alias bank soal yang membaca/menulis materi (CI4 cbtbanksoal = auth:admin,guru,panitia).
    // Tanpa cbt.role di sini, siswa yang tahu URL-nya bisa melewati seluruh penjaga peran.
    Route::middleware('cbt.role:admin,guru,panitia')->group(function () {
        // Batas laju disamakan dengan rute kanonik supaya alias lama tidak menjadi jalan pintas.
        Route::post('/cbtbanksoal/generate_ai', [QuestionBankAiController::class, 'generateAi'])
            ->middleware('throttle:15,1');
        Route::post('/cbtbanksoal/save_ai_generated', [QuestionBankAiController::class, 'saveAiGenerated'])
            ->middleware('throttle:30,1');
        Route::post('/cbtbanksoal/generate_similar_ai', [QuestionBankAiController::class, 'generateSimilarAi'])
            ->middleware('throttle:15,1');
        Route::get('/cbtbanksoal/api-check-sync/{id}', [QuestionBankController::class, 'checkSyncStatus']);
        Route::post('/cbtbanksoal/api-sync-kartu', [QuestionBankController::class, 'syncKartu']);
    });
    Route::get('/cbtbanksoal/buatsoal/{id}', fn ($id) => redirect()->route('cbt.question_banks.editor', ['id' => $id]));
    Route::get('/cbtbanksoal/import/{id}', fn ($id) => redirect()->route('cbt.question_banks.questions.import', ['bankId' => $id]));
    Route::get('/cbtbanksoal/cleanup_images', fn () => redirect()->route('cbt.question_banks.cleanup'));
    // URL warisan CI4 untuk endpoint satu ini tetap dilayani. Tanpa parameter ia
    // dialihkan ke rute kanonik; dengan parameter (mis. ?mode=1) tetap dirender
    // supaya tautan lama berparameter tidak ikut terputus.
    Route::get('/cbtjadwal', function (Request $request, AdminCbtController $controller) {
        if ($request->query->count() === 0) {
            return redirect()->route('cbt.admin.jadwal');
        }

        return $controller->jadwal($request);
    });
    Route::get('/cbtjadwal/add/{id?}', function ($id = null) {
        return $id
            ? redirect()->route('cbt.admin.jadwal.edit', ['id' => $id])
            : redirect()->route('cbt.admin.jadwal.create');
    });
    Route::middleware('cbt.role:admin,panitia')->group(function () {
        Route::post('/cbtjadwal/aktifkan_jadwal', [ExamScheduleController::class, 'aktifkanJadwal'])->name('cbtjadwal.aktifkan');
        Route::match(['POST', 'DELETE'], '/cbtjadwal/deleteJadwal', [ExamScheduleController::class, 'destroy'])->name('cbtjadwal.delete');
        Route::post('/cbtjadwal/deleteAllJadwal', [ExamScheduleController::class, 'bulkDestroy'])->name('cbtjadwal.delete_all');
    });
    Route::get('/cbtpengawas', fn () => redirect()->route('cbt.admin.pengawas.index'));
    Route::get('/cbtnilai', fn () => redirect()->route('cbt.admin.nilai'));
    Route::get('/cbtcetak', fn () => redirect()->route('cbt.admin.cetak'));
    Route::get('/cbtstatus', fn () => redirect()->route('cbt.status.index'));
    Route::middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])->group(function () {
        Route::get('/cbtstatus/gettgljadwalujian', [CbtStatusController::class, 'getTglJadwalUjian']);
        Route::get('/cbtstatus/getstatussiswa', [CbtStatusController::class, 'getStatusSiswa']);
        Route::post('/cbtstatus/resettimer', [CbtStatusController::class, 'resetTimer']);
        Route::post('/cbtstatus/applyaction', [CbtStatusController::class, 'applyAction']);
        Route::get('/cbtstatus/live_stats', [CbtStatusController::class, 'getLiveStats']);
        Route::post('/cbtstatus/resetlogin', [CbtStatusController::class, 'resetLogin']);
        Route::post('/cbtstatus/resetwaktu', [CbtStatusController::class, 'resetWaktu']);
    });
    Route::get('/cbtkartusoal', fn () => redirect()->route('cbt.kartu_soal.index'));
    Route::get('/cbtkartusoal/create', fn () => redirect()->route('cbt.kartu_soal.create'));
    Route::get('/cbtkartusoal/edit/{id}', fn ($id) => redirect()->route('cbt.kartu_soal.edit', ['id' => $id]));
    Route::get('/cbtkartusoal/detail/{id}', fn ($id) => redirect()->route('cbt.kartu_soal.show', ['id' => $id, 'view' => 'html']));
    Route::get('/cbtkartusoal/printPdf/{id}', fn ($id) => redirect()->route('cbt.kartu_soal.print_pdf', ['id' => $id]));
    Route::get('/cbtkartusoal/printPdfPaket/{id}/{bank}', fn ($id, $bank) => redirect()->route('cbt.kartu_soal.print_pdf_paket', ['id' => $id, 'bank' => $bank]));
    Route::middleware('cbt.role:admin,guru,panitia')->group(function () {
        Route::post('/cbtkartusoal/delete', [KartusoalController::class, 'destroy'])->name('cbtkartusoal.delete');
        Route::post('/cbtkartusoal/bulk-delete', [KartusoalController::class, 'bulkDestroy'])->name('cbtkartusoal.bulk_delete');
        Route::post('/cbtkartusoal/generateBankFromKartu', [KartusoalController::class, 'generateBankFromKartu'])->name('cbtkartusoal.generate_bank_from_kartu');
        Route::post('/cbtkartusoal/generate_bank/{id}', [KartusoalController::class, 'generateBank']);
    });
    // CI4 cbt-quality = auth:admin,panitia; analisis butir memuat jawaban per peserta.
    Route::middleware('cbt.role:admin,panitia')
        ->get('/cbt-quality/item-analysis/{id}', [QualityDashboardController::class, 'itemAnalysis']);
    Route::get('/cbtanalysis', fn () => redirect()->route('cbt.quality.summary', ['view' => 'html']));
    Route::get('/cbtanalisis', fn () => redirect()->route('cbt.quality.summary', ['view' => 'html']));
    Route::get('/cbtcetak/kartupeserta', fn () => redirect()->route('cbt.documents.kartu_peserta'));
    Route::get('/cbtcetak/kartumeja', fn () => redirect()->route('cbt.admin.cetak'));
    Route::get('/cbtcetak/absenpeserta', fn () => redirect()->route('cbt.admin.cetak'));
    Route::get('/cbtcetak/beritaacara', fn () => redirect()->route('cbt.admin.cetak'));
    Route::get('/cbtcetak/pesertaujian', fn () => redirect()->route('cbt.admin.cetak'));
    Route::get('/cbtcetak/paktaintegritas', fn () => redirect()->route('cbt.admin.cetak'));
    Route::get('/cbtcetak/pengawas', fn () => redirect()->route('cbt.admin.cetak'));

    // CI4 Remedial Client Endpoints — delegate ke StudentExamController, jadi siswanya
    Route::middleware('cbt.role:siswa')->group(function () {
        Route::post('/cbt/cekRemedial', [StudentExamController::class, 'cekRemedial']);
        Route::post('/cbt/mulaiRemedial', [StudentExamController::class, 'mulaiRemedial']);
        Route::post('/cbt/getSoalRemedial', [StudentExamController::class, 'getSoalRemedial']);
        Route::post('/cbt/saveJawabanRemedial', [StudentExamController::class, 'saveJawabanRemedial']);
        Route::post('/cbt/selesaiRemedial', [StudentExamController::class, 'selesaiRemedial']);
    });
    Route::get('/cbtpraktik/monitor/{id}', fn ($id) => redirect()->route('cbt.praktik.monitor', ['id' => $id]));
    Route::get('/cbtsiswa/praktik', fn () => redirect()->route('cbt.praktik_siswa.index'));
    Route::get('/cbtpraktik/templates', fn () => redirect()->route('cbt.praktik.templates.index'));
    Route::get('/cbtpraktik', fn () => redirect()->route('cbt.praktik.index'));
    Route::get('/cbtjenis', fn () => redirect()->route('cbt.admin.exam.jenis.index'));
    Route::get('/cbtsesi', fn () => redirect()->route('cbt.admin.exam.sesi.index'));
    Route::get('/cbtruang', fn () => redirect()->route('cbt.admin.exam.ruang.index'));
    Route::get('/cbtnomorpeserta', fn () => redirect()->route('cbt.admin.exam.nomor_peserta.index'));
    Route::get('/cbtsesisiswa', fn () => redirect()->route('cbt.admin.exam.sesi_siswa.index'));
    Route::get('/cbtactivate', fn () => redirect()->route('cbt.activate.index'));

    // Alias CI4 untuk modul Data Guru (/dataguru)
    Route::middleware('cbt.role:admin,panitia')->group(function () {
        Route::get('/dataguru', [TeacherController::class, 'index']);
        Route::get('/dataguru/list', [TeacherController::class, 'list']);
        Route::get('/dataguru/data', [TeacherController::class, 'data']);
        Route::get('/dataguru/add', [TeacherController::class, 'create']);
        Route::post('/dataguru/create', [TeacherController::class, 'store']);
        Route::get('/dataguru/edit/{id}', [TeacherController::class, 'edit']);
        Route::post('/dataguru/save', function (\Illuminate\Http\Request $request) {
            $id = $request->input('id_guru') ?? $request->input('id');
            return app(TeacherController::class)->update($request, (int) $id);
        });
        Route::get('/dataguru/detail/{id}', [TeacherController::class, 'detail']);
        Route::get('/dataguru/editmapel/{id}', [TeacherController::class, 'editMapel']);
        Route::get('/dataguru/editjabatan/{id}', [TeacherController::class, 'editMapel']);
        Route::post('/dataguru/saveJabatan', [TeacherController::class, 'saveMapel']);
        Route::get('/dataguru/getAssignmentSource', [TeacherController::class, 'getAssignmentSource']);
        Route::post('/dataguru/delete', function (\Illuminate\Http\Request $request) {
            $id = (int) $request->input('id_guru');
            return app(TeacherController::class)->destroy($request, $id);
        });
        Route::post('/dataguru/forcedelete', [TeacherController::class, 'forceDelete']);
        Route::post('/dataguru/hapus_semua', [TeacherController::class, 'bulkDestroy']);
        Route::post('/dataguru/do_import', [TeacherController::class, 'import']);
        Route::get('/dataguru/downloadTemplate', [TeacherController::class, 'downloadTemplate']);
        Route::get('/dataguru/downloadData', [TeacherController::class, 'downloadData']);
        Route::post('/dataguru/save_signature', [TeacherController::class, 'saveSignature']);
        Route::post('/dataguru/delete_ttd', [TeacherController::class, 'deleteSignature']);
    });
    // Alias CI4 untuk modul Data Siswa (/datasiswa)
    Route::middleware('cbt.role:admin,panitia')->group(function () {
        Route::get('/datasiswa', [StudentController::class, 'index']);
        Route::post('/datasiswa/list', [StudentController::class, 'list']);
        Route::get('/datasiswa/list', [StudentController::class, 'list']);
        Route::get('/datasiswa/add', [StudentController::class, 'create']);
        Route::post('/datasiswa/create', [StudentController::class, 'store']);
        Route::get('/datasiswa/edit/{id}', [StudentController::class, 'edit']);
        Route::post('/datasiswa/updateData', function (\Illuminate\Http\Request $request) {
            $id = $request->input('id_siswa') ?? $request->input('id');
            return app(StudentController::class)->update($request, (int) $id);
        });
        Route::post('/datasiswa/delete', [StudentController::class, 'delete']);
        Route::post('/datasiswa/do_import', [StudentController::class, 'import']);
        Route::get('/datasiswa/downloadTemplate', [StudentController::class, 'downloadTemplate']);
        Route::get('/datasiswa/downloadData/{id_kelas}', [StudentController::class, 'downloadData']);
        Route::post('/datasiswa/uploadFile/{id_siswa}', [StudentController::class, 'uploadFile']);
        Route::post('/datasiswa/editLogin', [StudentController::class, 'editLogin']);
    });
    Route::get('/datakelas', fn () => redirect()->route('cbt.admin.master.kelas.index'));
    Route::get('/datajurusan', fn () => redirect()->route('cbt.admin.master.jurusan.index'));
    Route::get('/datamapel', fn () => redirect()->route('cbt.admin.master.mapel.index'));
    Route::get('/datalogs', fn () => redirect()->route('cbt.admin.logs.index'));
    // Alias CI4: getlog dibaca admin,guru,panitia (sama seperti grup cbt di atas),
    // hapuslog adalah jejak audit sehingga hanya admin/panitia. GET sengaja TIDAK dilayani:
    // metode itu tidak melewati pemeriksaan CSRF, jadi <img src="/datalogs/hapuslog/all">
    // dari halaman asing bisa truncate jejak audit selama admin masih login.
    Route::middleware('cbt.role:admin,guru,panitia')
        ->get('/datalogs/getlog', [AuditLogController::class, 'getLog']);
    Route::middleware('cbt.role:admin,panitia')
        ->match(['POST', 'DELETE'], '/datalogs/hapuslog/{id?}', [AuditLogController::class, 'hapusLog']);
    Route::get('/settings', fn () => redirect()->route('cbt.admin.setting.index'));
    Route::get('/dbmanager', fn () => redirect()->route('cbt.admin.backup.index'));
    Route::get('/dbclear', fn () => redirect()->route('cbt.admin.cleanup.index'));
});

// REST API v1 CBT (Exam Browser / klien eksternal) — path kompatibel CI4: /cbt/api/*
// Daftarkan di web.php (bukan routes/api.php) agar URI tidak terpasang prefix /api
// dari withRouting(api:). Karena ikut grup web, rute ini wajar menuntut token CSRF —
// pengecualiannya terdaftar di bootstrap/app.php (`validateCsrfTokens(except:)`), dan
// `tests/Feature/CsrfBlindSpotTest.php` menjaga keduanya tetap benar.
require __DIR__.'/api.php';
