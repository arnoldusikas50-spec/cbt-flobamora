<?php

use App\Actions\Exam\SelesaiUjianAction;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\AdminCbtController;
use App\Http\Controllers\AiGradingController;
use App\Http\Controllers\AkunSiswaController;
use App\Http\Controllers\AppSettingController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CbtCetakController;
use App\Http\Controllers\CbtStatusController;
use App\Http\Controllers\DapodikController;
use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\DataCleanupController;
use App\Http\Controllers\Document\DocumentPrintController;
use App\Http\Controllers\Exam\AlokasiWaktuController;
use App\Http\Controllers\Exam\ExamRoomController;
use App\Http\Controllers\Exam\ExamSessionController;
use App\Http\Controllers\Exam\ExamTypeController;
use App\Http\Controllers\Exam\ParticipantNumberController;
use App\Http\Controllers\Exam\ProctorAllocationController;
use App\Http\Controllers\Exam\StudentAllocationController;
use App\Http\Controllers\ExamGradeController;
use App\Http\Controllers\ExamReportController;
use App\Http\Controllers\ExamScheduleController;
use App\Http\Controllers\Guru\AtpPageController;
use App\Http\Controllers\Guru\KurikulumPipelineController;
use App\Http\Controllers\Guru\NilaiController as GuruNilaiController;
use App\Http\Controllers\Guru\ModulAjarController;
use App\Http\Controllers\Guru\ModulMasterController;
use App\Http\Controllers\Guru\SebaranMateriController;
use App\Http\Controllers\Guru\TujuanAtpController;
use App\Http\Controllers\Guru\TujuanApprovalController;
use App\Http\Controllers\Guru\TujuanCrudController;
use App\Http\Controllers\Guru\TujuanAiController;
use App\Http\Controllers\Guru\TujuanImportExportController;
use App\Http\Controllers\Guru\TujuanIndexController;
use App\Http\Controllers\Guru\TujuanVersiController;
use App\Http\Controllers\KartusoalController;
use App\Http\Controllers\Master\AcademicYearController;
use App\Http\Controllers\Master\ClassroomController;
use App\Http\Controllers\Master\MajorController;
use App\Http\Controllers\Master\StudentController;
use App\Http\Controllers\Master\SubjectController;
use App\Http\Controllers\Master\TeacherController;
use App\Http\Controllers\PanduanController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PraktikAuditController;
use App\Http\Controllers\PraktikController;
use App\Http\Controllers\PraktikHasilController;
use App\Http\Controllers\PraktikRubrikController;
use App\Http\Controllers\PraktikSiswaController;
use App\Http\Controllers\PraktikTemplateController;
use App\Http\Controllers\ProctorController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\QualityDashboardController;
use App\Http\Controllers\QuestionBankAiController;
use App\Http\Controllers\QuestionBankController;
use App\Http\Controllers\QuestionBankImportController;
use App\Http\Controllers\QuestionBankQuestionController;
use App\Http\Controllers\StudentExamController;
use App\Http\Controllers\User\UserAdminController;
use App\Http\Controllers\User\UserGuruController;
use App\Http\Controllers\User\UserPanitiaController;
use App\Http\Controllers\User\UserSiswaController;
use App\Support\StaffRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CBT Student Exam Delivery Routes
|--------------------------------------------------------------------------
| Clean RESTful routes replacing legacy duplicate aliases (resolving T2).
*/

Route::prefix('cbt')->name('cbt.')->group(function () {
    // 0. Admin & Teacher Management Web Views (Protected by Auth & RBAC)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])
        ->group(function () {
            // Beranda admin kanonik kini /dashboard (routes/web.php, nama route
            // `cbt.admin.dashboard`). URL lama ini hanya mengalihkan; cbt.role
            // tetap menolak siswa dengan 403 sebelum dialihkan.
            Route::get('/', fn () => redirect()->route('cbt.admin.dashboard'));
            Route::get('/dashboard', fn () => redirect()->route('cbt.admin.dashboard'));
            Route::get('/bank-soal', [AdminCbtController::class, 'bankSoal'])->name('bank_soal');
            Route::get('/jadwal', [AdminCbtController::class, 'jadwal'])->name('jadwal');
            Route::middleware('cbt.role:admin,panitia')->group(function () {
                Route::get('/jadwal/tambah', [AdminCbtController::class, 'jadwalCreate'])->name('jadwal.create');
                Route::get('/jadwal/{id}/ubah', [AdminCbtController::class, 'jadwalEdit'])->name('jadwal.edit')->whereNumber('id');
            });
            Route::get('/pengawas', [AdminCbtController::class, 'pengawas'])->name('pengawas');
            Route::get('/nilai', [AdminCbtController::class, 'nilai'])->name('nilai');
            // Koreksi jawaban peserta: halaman sendiri, bukan modal di rekap nilai.
            Route::get('/nilai/{id}/koreksi/{attempt}', [AdminCbtController::class, 'nilaiKoreksi'])
                ->whereNumber('id')->whereNumber('attempt')->name('nilai.koreksi');
            // Laporan profil Survei Karakter & Sulingjar terintegrasi jadwal reguler.
            // Dibatasi admin, panitia, dan guru (guru hanya jadwal milik banknya sendiri).
            Route::get('/jadwal/{id}/laporan-survei', [\App\Http\Controllers\SurveiLaporanController::class, 'show'])
                ->whereNumber('id')
                ->middleware('cbt.role:admin,panitia,guru')
                ->name('jadwal.laporan_survei');

            // Modul Kepanitiaan & SK Panitia Ujian (Admin & Panitia)
            Route::prefix('kepanitiaan')
                ->name('kepanitiaan.')
                ->middleware('cbt.role:admin,panitia')
                ->group(function () {
                    Route::get('/', [\App\Http\Controllers\KepanitiaanController::class, 'index'])->name('index');
                    Route::post('/', [\App\Http\Controllers\KepanitiaanController::class, 'store'])->name('store');
                    Route::get('/{id}', [\App\Http\Controllers\KepanitiaanController::class, 'show'])->whereNumber('id')->name('show');
                    Route::put('/{id}', [\App\Http\Controllers\KepanitiaanController::class, 'updateSk'])->whereNumber('id')->name('update');
                    Route::delete('/{id}', [\App\Http\Controllers\KepanitiaanController::class, 'destroy'])->whereNumber('id')->name('destroy');
                    Route::post('/{id}/ai-generate', [\App\Http\Controllers\KepanitiaanController::class, 'generateAi'])->whereNumber('id')->name('ai.generate');
                    Route::get('/{id}/preview', [\App\Http\Controllers\KepanitiaanController::class, 'preview'])->whereNumber('id')->name('preview');
                    Route::get('/{id}/pdf', [\App\Http\Controllers\KepanitiaanController::class, 'downloadPdf'])->whereNumber('id')->name('pdf');

                    Route::post('/{id}/anggota', [\App\Http\Controllers\KepanitiaanController::class, 'storeAnggota'])->whereNumber('id')->name('anggota.store');
                    Route::post('/{id}/anggota/import-teachers', [\App\Http\Controllers\KepanitiaanController::class, 'importAnggotaFromTeachers'])->whereNumber('id')->name('anggota.import');
                    Route::delete('/{id}/anggota/{anggotaId}', [\App\Http\Controllers\KepanitiaanController::class, 'deleteAnggota'])->whereNumber(['id', 'anggotaId'])->name('anggota.destroy');

                    Route::post('/{id}/susunan', [\App\Http\Controllers\KepanitiaanController::class, 'saveSusunan'])->whereNumber('id')->name('susunan.save');
                    Route::post('/{id}/susunan/apply-ai', [\App\Http\Controllers\KepanitiaanController::class, 'applySusunanAi'])->whereNumber('id')->name('susunan.apply_ai');
                    Route::post('/{id}/susunan/apply-anggota-ai', [\App\Http\Controllers\KepanitiaanController::class, 'applyPembagianAnggotaAi'])->whereNumber('id')->name('susunan.apply_anggota_ai');
                    Route::delete('/{id}/susunan/{susunanId}', [\App\Http\Controllers\KepanitiaanController::class, 'deleteSusunan'])->whereNumber(['id', 'susunanId'])->name('susunan.destroy');

                    Route::post('/{id}/pengawas', [\App\Http\Controllers\KepanitiaanController::class, 'storePengawas'])->whereNumber('id')->name('pengawas.store');
                    Route::post('/{id}/pengawas/sync-anggota', [\App\Http\Controllers\KepanitiaanController::class, 'syncPengawasFromAnggota'])->whereNumber('id')->name('pengawas.sync');
                    Route::post('/{id}/pengawas/sync-akun', [\App\Http\Controllers\KepanitiaanController::class, 'syncAkunPengawas'])->whereNumber('id')->name('pengawas.sync_akun');
                    Route::post('/{id}/pengawas/apply-ai', [\App\Http\Controllers\KepanitiaanController::class, 'applyPembagianPengawasAi'])->whereNumber('id')->name('pengawas.apply_ai');
                    Route::delete('/{id}/pengawas/{pengawasId}', [\App\Http\Controllers\KepanitiaanController::class, 'deletePengawas'])->whereNumber(['id', 'pengawasId'])->name('pengawas.destroy');
                });
            Route::get('/cetak', [AdminCbtController::class, 'cetak'])->name('cetak');

            // Sub-modul Cetak Interaktif CBT (Port CI4 cbtcetak UI/UX)
            Route::prefix('cetak')->name('cetak.')->group(function () {
                Route::get('/kartu-peserta', [CbtCetakController::class, 'kartuPeserta'])->name('kartu_peserta');
                Route::get('/kartu-meja', [CbtCetakController::class, 'kartuMeja'])->name('kartu_meja');
                Route::get('/absen-peserta', [CbtCetakController::class, 'absenPeserta'])->name('absen_peserta');
                Route::get('/berita-acara', [CbtCetakController::class, 'beritaAcara'])->name('berita_acara');
                Route::get('/pakta-integritas', [CbtCetakController::class, 'paktaIntegritas'])->name('pakta_integritas');
                Route::get('/peserta-ujian/{mode?}', [CbtCetakController::class, 'pesertaUjian'])->name('peserta_ujian');
                Route::get('/kartu-pengawas', [CbtCetakController::class, 'kartuPengawas'])->name('kartu_pengawas');
                Route::get('/pengawas', [CbtCetakController::class, 'pengawas'])->name('pengawas');

                // AJAX data endpoints
                Route::get('/siswa-data', [CbtCetakController::class, 'getSiswaData'])->name('siswa_data');
                Route::get('/absen-data', [CbtCetakController::class, 'getAbsenData'])->name('absen_data');
                Route::get('/berita-data', [CbtCetakController::class, 'getBeritaData'])->name('berita_data');
                Route::get('/pengawas-data', [CbtCetakController::class, 'getPengawasData'])->name('pengawas_data');
                Route::get('/jadwal-pengawas', [CbtCetakController::class, 'getJadwalPengawas'])->name('jadwal_pengawas');
                Route::post('/save-kop', [CbtCetakController::class, 'saveKop'])->name('save_kop');
            });

            // Master Data Routes (Guru, Siswa, Jurusan, Mapel, Kelas, Tahun)
            // CI4: datatahun/datamapel/datakelas/datasiswa/dataguru/datajurusan = auth:admin,panitia.
            Route::prefix('master')->name('master.')->middleware('cbt.role:admin,panitia')->group(function () {
                Route::get('guru/list', [TeacherController::class, 'list'])->name('guru.list');
                Route::get('guru/data', [TeacherController::class, 'data'])->name('guru.data');
                Route::get('guru/template', [TeacherController::class, 'downloadTemplate'])->name('guru.template');
                Route::get('guru/download-data', [TeacherController::class, 'downloadData'])->name('guru.download_data');
                Route::post('guru/import', [TeacherController::class, 'import'])->name('guru.import');
                Route::post('guru/bulk-destroy', [TeacherController::class, 'bulkDestroy'])->name('guru.bulk_destroy');
                Route::get('guru/{id}/detail', [TeacherController::class, 'detail'])->name('guru.detail');
                Route::get('guru/{id}/edit-mapel', [TeacherController::class, 'editMapel'])->name('guru.edit_mapel');
                Route::post('guru/{id}/save-mapel', [TeacherController::class, 'saveMapel'])->name('guru.save_mapel');
                Route::post('guru/save-mapel', [TeacherController::class, 'saveMapel'])->name('guru.save_mapel_alt');
                Route::post('guru/{id}/force-delete', [TeacherController::class, 'forceDelete'])->name('guru.force_delete');
                Route::post('guru/{id}/upload-foto', [TeacherController::class, 'uploadFoto'])->name('guru.upload_foto');
                Route::post('guru/{id}/delete-foto', [TeacherController::class, 'deleteFoto'])->name('guru.delete_foto');
                Route::post('guru/save-signature', [TeacherController::class, 'saveSignature'])->name('guru.save_signature');
                Route::post('guru/delete-signature', [TeacherController::class, 'deleteSignature'])->name('guru.delete_signature');
                Route::get('guru/assignment-source', [TeacherController::class, 'getAssignmentSource'])->name('guru.assignment_source');
                Route::resource('guru', TeacherController::class)->names('guru');
                Route::get('siswa/list', [StudentController::class, 'list'])->name('siswa.list');
                Route::get('siswa/template', [StudentController::class, 'downloadTemplate'])->name('siswa.template');
                Route::get('siswa/download-data/{id_kelas}', [StudentController::class, 'downloadData'])->name('siswa.download_data');
                Route::post('siswa/import', [StudentController::class, 'import'])->name('siswa.import');
                Route::post('siswa/bulk-action', [StudentController::class, 'delete'])->name('siswa.bulk_action');
                Route::post('siswa/{id}/upload-foto', [StudentController::class, 'uploadFile'])->name('siswa.upload_foto');
                Route::post('siswa/edit-login', [StudentController::class, 'editLogin'])->name('siswa.edit_login');
                Route::resource('siswa', StudentController::class)->names('siswa');
                Route::get('jurusan/template', [MajorController::class, 'downloadTemplate'])->name('jurusan.template');
                Route::post('jurusan/import', [MajorController::class, 'import'])->name('jurusan.import');
                Route::resource('jurusan', MajorController::class)->names('jurusan');
                Route::get('mapel/template', [SubjectController::class, 'downloadTemplate'])->name('mapel.template');
                Route::post('mapel/import', [SubjectController::class, 'import'])->name('mapel.import');
                Route::resource('mapel', SubjectController::class)->names('mapel');
                Route::post('kelas/bulk-destroy', [ClassroomController::class, 'bulkDestroy'])->name('kelas.bulk_destroy');
                Route::get('kelas/template', [ClassroomController::class, 'downloadTemplate'])->name('kelas.template');
                Route::post('kelas/import', [ClassroomController::class, 'import'])->name('kelas.import');
                Route::resource('kelas', ClassroomController::class)->names('kelas');
                Route::resource('tahun', AcademicYearController::class)->names('tahun');
                Route::post('/tahun/{tahun}/set-active', [AcademicYearController::class, 'setActive'])->name('tahun.set_active');
                Route::post('/semester/{semester}/set-active', [AcademicYearController::class, 'setSemesterActive'])->name('tahun.set_semester_active');
            });

            // Exam Administration & Organization Routes (Jenis, Ruang, Sesi, Alokasi, Pengawas, Nomor Peserta)
            // CI4: cbtjenis/cbtruang/cbtsesi/cbtsesisiswa/cbtalokasi/cbtpengawas/cbtnomorpeserta
            // semuanya auth:admin,panitia — guru dan pengawas tidak mengelola organisasi ujian.
            Route::prefix('exam')->name('exam.')->middleware('cbt.role:admin,panitia')->group(function () {
                Route::resource('jenis', ExamTypeController::class)->names('jenis');
                Route::resource('ruang', ExamRoomController::class)->names('ruang');
                Route::resource('sesi', ExamSessionController::class)->names('sesi');

                // Sesi & Ruang Siswa (Cbtsesisiswa)
                Route::get('/sesi-siswa', [StudentAllocationController::class, 'index'])->name('sesi_siswa.index');
                Route::post('/sesi-siswa', [StudentAllocationController::class, 'store'])->name('sesi_siswa.store');
                Route::post('/sesi-siswa/inline-save', [StudentAllocationController::class, 'inlineSave'])->name('sesi_siswa.inline_save');
                Route::post('/sesi-siswa/auto', [StudentAllocationController::class, 'autoAllocate'])->name('sesi_siswa.auto');
                Route::delete('/sesi-siswa/{id}', [StudentAllocationController::class, 'destroy'])->name('sesi_siswa.destroy');

                // Pengawas Ruang (Cbtpengawas)
                Route::get('/pengawas-ruang', [ProctorAllocationController::class, 'index'])->name('pengawas_ruang.index');
                Route::post('/pengawas-ruang', [ProctorAllocationController::class, 'store'])->name('pengawas_ruang.store');
                Route::put('/pengawas-ruang/{id}', [ProctorAllocationController::class, 'update'])->name('pengawas_ruang.update');
                Route::delete('/pengawas-ruang/{id}', [ProctorAllocationController::class, 'destroy'])->name('pengawas_ruang.destroy');

                // Alokasi Waktu (jam ke per jadwal + perkiraan waktu per sesi) — port dari CI4 Cbtalokasi
                Route::get('/alokasi-waktu', [AlokasiWaktuController::class, 'index'])->name('alokasi.index');
                Route::post('/alokasi-waktu', [AlokasiWaktuController::class, 'save'])->name('alokasi.save');

                // Generator Nomor Peserta (Cbtnomorpeserta)
                Route::get('/nomor-peserta', [ParticipantNumberController::class, 'index'])->name('nomor_peserta.index');
                Route::post('/nomor-peserta/generate', [ParticipantNumberController::class, 'generate'])->name('nomor_peserta.generate');
                Route::put('/nomor-peserta/{id}', [ParticipantNumberController::class, 'update'])->name('nomor_peserta.update');
            });

            // Pengaturan Aplikasi & Profil Sekolah (Settings.php / Profilsekolah.php)
            // CI4 memberi profilsekolah ke admin,panitia tetapi seluruh Settings (termasuk
            // save/upload/test-telegram) khusus admin. Tambahan penting di port: ba_waktu dan
            // ba_aktif dibaca ulang oleh penjaga tenggat Berita Acara, jadi penulisannya
            // tidak boleh dibuka untuk guru.
            Route::prefix('setting')->name('setting.')->group(function () {
                Route::get('/', [AppSettingController::class, 'index'])
                    ->middleware('cbt.role:admin,panitia')->name('index');
                Route::post('/', [AppSettingController::class, 'update'])
                    ->middleware('cbt.role:admin')->name('update');
                Route::post('/upload', [AppSettingController::class, 'uploadAsset'])
                    ->middleware('cbt.role:admin')->name('upload');
                Route::post('/telegram/test', [AppSettingController::class, 'telegramTest'])
                    ->middleware('cbt.role:admin')->name('telegram_test');
                Route::post('/gemini/test', [AppSettingController::class, 'geminiTest'])
                    ->middleware('cbt.role:admin')->name('gemini_test');
            });

            // Database Backup & Restore (Dbmanager.php)
            Route::prefix('backup')->name('backup.')->middleware('cbt.role:admin')->group(function () {
                Route::get('/', [DatabaseBackupController::class, 'index'])->name('index');
                Route::post('/', [DatabaseBackupController::class, 'create'])->name('create');
                Route::get('/download/{filename}', [DatabaseBackupController::class, 'download'])->name('download');
                Route::delete('/{filename}', [DatabaseBackupController::class, 'destroy'])->name('destroy');
                Route::post('/restore', [DatabaseBackupController::class, 'restore'])->name('restore');
            });

            // Integrasi Dapodik (Dapodik.php / DapodikSyncService)
            Route::prefix('dapodik')->name('dapodik.')->middleware('cbt.role:admin,panitia')->group(function () {
                Route::get('/', [DapodikController::class, 'index'])->name('index');
                Route::post('/settings', [DapodikController::class, 'saveSettings'])->name('save_settings');
                Route::post('/test-connection', [DapodikController::class, 'testConnection'])->name('test_connection');
                Route::post('/sync', [DapodikController::class, 'sync'])->name('sync');
                Route::delete('/logs', [DapodikController::class, 'destroyLogs'])->name('logs.destroy')->middleware('cbt.role:admin');
            });

            // User Management (Admin, Guru, Siswa, Panitia/Pengawas)
            // CI4: useradmin/userguru/userpanitia/usersiswa = auth:admin,panitia. Jalur ini
            // bisa menyetel ulang kata sandi akun peserta, jadi guru dan pengawas keluar.
            Route::prefix('users')->name('users.')->middleware('cbt.role:admin,panitia')->group(function () {
                // Administrator (Useradmin.php)
                Route::get('/admin', [UserAdminController::class, 'index'])->name('admin.index');
                Route::post('/admin', [UserAdminController::class, 'store'])->name('admin.store');
                Route::put('/admin/{user}', [UserAdminController::class, 'update'])->name('admin.update');
                Route::post('/admin/{user}/toggle-status', [UserAdminController::class, 'toggleStatus'])->name('admin.toggle_status');
                Route::post('/admin/{user}/change-password', [UserAdminController::class, 'changePassword'])->name('admin.change_password');
                Route::delete('/admin/{user}', [UserAdminController::class, 'destroy'])->name('admin.destroy');

                // Guru (Userguru.php)
                Route::get('/guru', [UserGuruController::class, 'index'])->name('guru.index');
                Route::post('/guru/activate/{teacher}', [UserGuruController::class, 'activateTeacher'])->name('guru.activate');
                Route::post('/guru/{user}/toggle-status', [UserGuruController::class, 'toggleStatus'])->name('guru.toggle_status');
                Route::post('/guru/{user}/reset-login', [UserGuruController::class, 'resetLogin'])->name('guru.reset_login');
                Route::post('/guru/{user}/reset-password', [UserGuruController::class, 'resetPassword'])->name('guru.reset_password');
                Route::post('/guru/batch-activate', [UserGuruController::class, 'batchActivate'])->name('guru.batch_activate');

                // Siswa (Usersiswa.php)
                Route::get('/siswa', [UserSiswaController::class, 'index'])->name('siswa.index');
                Route::post('/siswa/activate/{student}', [UserSiswaController::class, 'activateStudent'])->name('siswa.activate');
                Route::post('/siswa/{user}/toggle-status', [UserSiswaController::class, 'toggleStatus'])->name('siswa.toggle_status');
                Route::post('/siswa/{user}/reset-login', [UserSiswaController::class, 'resetLogin'])->name('siswa.reset_login');
                Route::post('/siswa/{user}/reset-password', [UserSiswaController::class, 'resetPassword'])->name('siswa.reset_password');
                Route::post('/siswa/batch-activate', [UserSiswaController::class, 'batchActivate'])->name('siswa.batch_activate');
                Route::post('/siswa/batch-reset-login', [UserSiswaController::class, 'batchResetLogin'])->name('siswa.batch_reset_login');

                // Panitia & Pengawas (Userpanitia.php)
                Route::get('/panitia', [UserPanitiaController::class, 'index'])->name('panitia.index');
                Route::post('/panitia', [UserPanitiaController::class, 'store'])->name('panitia.store');
                Route::put('/panitia/{user}', [UserPanitiaController::class, 'update'])->name('panitia.update');
                Route::post('/panitia/{user}/toggle-status', [UserPanitiaController::class, 'toggleStatus'])->name('panitia.toggle_status');
                Route::post('/panitia/{user}/reset-login', [UserPanitiaController::class, 'resetLogin'])->name('panitia.reset_login');
                Route::post('/panitia/{user}/change-password', [UserPanitiaController::class, 'changePassword'])->name('panitia.change_password');
                Route::delete('/panitia/{user}', [UserPanitiaController::class, 'destroy'])->name('panitia.destroy');
            });

            // Legacy Route Aliases (CI4)
            Route::middleware('cbt.role:admin,panitia')->group(function () {
                Route::get('/datatahun', fn () => redirect()->route('cbt.admin.master.tahun.index'));
                Route::get('/useradmin', fn () => redirect()->route('cbt.admin.users.admin.index'));
                Route::get('/userguru', fn () => redirect()->route('cbt.admin.users.guru.index'));
                Route::get('/usersiswa', fn () => redirect()->route('cbt.admin.users.siswa.index'));
                Route::get('/userpanitia', fn () => redirect()->route('cbt.admin.users.panitia.index'));
            });

            // Pembersihan Data Ujian & Reset (Dbclear.php)
            Route::prefix('cleanup')->name('cleanup.')->middleware('cbt.role:admin')->group(function () {
                Route::get('/', [DataCleanupController::class, 'index'])->name('index');
                Route::post('/execute', [DataCleanupController::class, 'cleanup'])->name('execute');
            });

            // Log Aktivitas & Audit Trail (Datalogs.php)
            // CI4 membuka datalogs untuk admin,guru,panitia (menu "Log Aktivitas" guru ikut
            // dirender), tetapi penghapusan jejak tetap milik admin/panitia saja.
            Route::prefix('logs')->name('logs.')->group(function () {
                Route::middleware('cbt.role:admin,guru,panitia')->group(function () {
                    Route::get('/', [AuditLogController::class, 'index'])->name('index');
                    Route::get('/get-log', [AuditLogController::class, 'getLog'])->name('get_log');
                });
                Route::middleware('cbt.role:admin,panitia')->group(function () {
                    Route::post('/clear', [AuditLogController::class, 'clear'])->name('clear');
                    // Tanpa GET: {id} = 'all' men-truncate seluruh jejak, dan metode GET tidak
                    // melewati pemeriksaan CSRF, jadi gambar di halaman asing bisa memicunya.
                    Route::match(['POST', 'DELETE'], '/hapuslog/{id?}', [AuditLogController::class, 'hapusLog'])->name('hapus_log');
                    Route::delete('/{id}', [AuditLogController::class, 'destroy'])->name('destroy');
                });
            });
        });

    /*
    |--------------------------------------------------------------------------
    | Pengumuman — port CI4 Pengumuman Controller
    |--------------------------------------------------------------------------
    */
    Route::middleware(['auth'])->prefix('pengumuman')->name('pengumuman.')->group(function () {
        // ── Static routes MUST come before {id} wildcard ──────────────────────
        Route::get('/', [PengumumanController::class, 'index'])->name('index');
        Route::post('/', [PengumumanController::class, 'store'])->name('store');
        Route::get('/getComments', [PengumumanController::class, 'getComments'])->name('getComments');
        Route::get('/search-users', [PengumumanController::class, 'searchUsers'])->name('search_users');
        Route::post('/komentar', [PengumumanController::class, 'saveKomentar'])->name('komentar');
        Route::post('/balasan', [PengumumanController::class, 'saveBalasan'])->name('balasan');
        Route::post('/toggleLike', [PengumumanController::class, 'toggleLike'])->name('toggleLike');

        // ── Wildcard {id} routes LAST ─────────────────────────────────────────
        Route::get('/{id}', [PengumumanController::class, 'show'])->name('show')->where('id', '[0-9]+');
        Route::put('/{id}', [PengumumanController::class, 'update'])->name('update')->where('id', '[0-9]+');
        Route::delete('/{id}', [PengumumanController::class, 'destroy'])->name('destroy')->where('id', '[0-9]+');
    });

    // Status Siswa / Monitoring Ujian (port CI4 Cbtstatus, G20).
    // Dipakai sidebar ("Status Siswa", "Monitoring Ujian") & alias /cbtstatus. Ini layar
    // staf, jadi berada di luar grup delivery yang khusus siswa.
    Route::prefix('status')
        ->name('status.')
        ->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])
        ->group(function () {
            Route::get('/', [CbtStatusController::class, 'index'])->name('index');
            Route::get('/data', [CbtStatusController::class, 'getStatusSiswa'])->name('data');
            Route::get('/tgl-jadwal', [CbtStatusController::class, 'getTglJadwalUjian'])->name('tgl_jadwal');
            Route::get('/jadwal-kelas', [CbtStatusController::class, 'getJadwalKelas'])->name('jadwal_kelas');
            Route::post('/apply-action', [CbtStatusController::class, 'applyAction'])->name('apply_action');
            Route::post('/reset-login', [CbtStatusController::class, 'resetLogin'])->name('reset_login');
            Route::post('/reset-waktu', [CbtStatusController::class, 'resetWaktu'])->name('reset_waktu');
            Route::post('/reset-timer', [CbtStatusController::class, 'resetTimer'])->name('reset_timer');
            Route::get('/siswa-ujian', [CbtStatusController::class, 'getSiswaUjian'])->name('siswa_ujian');
            Route::get('/siswa-belum', [CbtStatusController::class, 'getSiswaBelumUjian'])->name('siswa_belum');
            Route::get('/live-stats', [CbtStatusController::class, 'getLiveStats'])->name('live_stats');
        });

    /*
    | 0b-6. Student Exam Delivery (FR-DL) — WAJIB login + satu-sesi (G14/G19)
    | Rute ini menyentuh data ujian pribadi; tamu (guest) ditolak dan hanya peran
    | siswa yang boleh masuk (CI4 menempatkan seluruh jalur ini di group cbtsiswa
    | dengan filter auth:siswa). Kepemilikan attempt tetap ditegakkan di controller.
    */
    Route::middleware(['auth', 'cbt.single_session', 'cbt.role:siswa'])->group(function () {
        // 0b. Student Web Views (Blade + Alpine.js UI)
        Route::get('/siswa', [StudentExamController::class, 'dashboard'])->name('siswa.dashboard');
        Route::get('/siswa/jadwal', [StudentExamController::class, 'jadwal'])->name('siswa.jadwal');
        Route::get('/siswa/nilai', [StudentExamController::class, 'nilai'])->name('siswa.nilai');
        Route::post('/konfirmasi/siapkan', [StudentExamController::class, 'prepareKonfirmasi'])->name('prepare_konfirmasi');
        Route::get('/konfirmasi', [StudentExamController::class, 'showActiveKonfirmasi'])->name('view_konfirmasi_aktif');
        Route::get('/konfirmasi/{scheduleId}', [StudentExamController::class, 'showKonfirmasi'])->name('view_konfirmasi');
        Route::get('/ujian', [StudentExamController::class, 'showActiveUjian'])->name('view_ujian_aktif');
        Route::get('/ujian/{attemptId}', [StudentExamController::class, 'showUjian'])->name('view_ujian');
        Route::get('/hasil', [StudentExamController::class, 'showActiveHasil'])->name('view_hasil_aktif');
        Route::get('/hasil/{attemptId}', [StudentExamController::class, 'showHasil'])->name('view_hasil');

        // 1. Start / Resume exam session (rate-limited — resume me-rotate seed & token)
        Route::middleware('throttle:30,1')->post('/start', [StudentExamController::class, 'start'])->name('start');

        // Tanda tangan digital — berkas private, disajikan lewat endpoint berwenang
        Route::get('/ttd/{attemptId}', [StudentExamController::class, 'tandaTangan'])->name('ttd_siswa')->whereNumber('attemptId');

        // 2. Fetch question (rate-limited to 120 requests/min)
        Route::middleware('throttle:120,1')->get(
            '/attempts/{attemptId}/questions/{questionId}',
            [StudentExamController::class, 'getQuestion']
        )->name('question');

        // 3. Save / Autosave answer (rate-limited to 60 requests/min, FR-DL-03)
        Route::middleware('throttle:60,1')->post(
            '/save-answer',
            [StudentExamController::class, 'saveAnswer']
        )->name('save_answer');

        // 3b. Batch autosave — flush antrean offline mengirim banyak jawaban
        // per request; tiap request dihitung satu hit throttle meski isinya banyak butir.
        Route::middleware('throttle:30,1')->post(
            '/save-answers-batch',
            [StudentExamController::class, 'saveAnswersBatch']
        )->name('save_answers_batch');

        // 4. Toggle doubtful flag (rate-limited to 30 requests/min)
        Route::middleware('throttle:30,1')->post(
            '/toggle-ragu',
            [StudentExamController::class, 'toggleRagu']
        )->name('toggle_ragu');

        // 5. Anti-cheat activity / violation logging (FR-DL-06)
        Route::middleware('throttle:60,1')->post(
            '/log-violation',
            [StudentExamController::class, 'logViolation']
        )->name('log_violation');

        // 5b. Leave screen audit event (port Frontend\Cbt::leavecbt — tanpa hitung pelanggaran)
        Route::middleware('throttle:60,1')->post(
            '/leavecbt',
            [StudentExamController::class, 'leavecbt']
        )->name('leavecbt');

        // 5c. Digital pakta-integrity signature (port Frontend\Cbt::saveSignature, FR-DL-07)
        Route::middleware('throttle:30,1')->post(
            '/save-signature',
            [StudentExamController::class, 'saveSignature']
        )->name('save_signature');

        // 5d. Attendance page untuk siswa (port Frontend\Cbt::absensi)
        Route::get('/absensi', [StudentExamController::class, 'absensi'])->name('absensi');

        /*
        | Alur Remedial (FR-EX-05) — port Frontend\Cbt::*Remedial
        */
        Route::prefix('remedial')->name('remedial.')->group(function () {
            Route::middleware('throttle:30,1')->post('/check', [StudentExamController::class, 'cekRemedial'])->name('check');
            Route::middleware('throttle:30,1')->post('/start', [StudentExamController::class, 'mulaiRemedial'])->name('start');
            Route::middleware('throttle:120,1')->post('/questions', [StudentExamController::class, 'getSoalRemedial'])->name('questions');
            Route::middleware('throttle:60,1')->post('/save-answer', [StudentExamController::class, 'saveJawabanRemedial'])->name('save_answer');
            Route::middleware('throttle:30,1')->post('/finish', [StudentExamController::class, 'selesaiRemedial'])->name('finish');
        });

        // 6. Finish / Submit exam (FR-DL-08)
        Route::middleware('throttle:30,1')->post(
            '/attempts/{attemptId}/finish',
            [StudentExamController::class, 'finish']
        )->name('finish');

        // 6a. Finish active section in multi-section schedule (Survei + Ujian Utama)
        Route::middleware('throttle:30,1')->post(
            '/attempts/{attemptId}/finish-section',
            [StudentExamController::class, 'finishSection']
        )->name('finish_section');

        // 6b. Polling status attempt — deteksi dini blokir/paksa-selesai/ulangi
        // dari sisi pengawas tanpa menunggu request tulis gagal.
        Route::middleware('throttle:60,1')->get(
            '/attempts/{attemptId}/status',
            [StudentExamController::class, 'attemptStatus']
        )->name('attempt_status');

        // 6c. Auto-blokir ketika siswa tidak kembali ke mode layar penuh dalam 15 detik.
        Route::middleware('throttle:20,1')->post(
            '/attempts/{attemptId}/fullscreen-timeout-block',
            [StudentExamController::class, 'fullscreenTimeoutBlock']
        )->name('fullscreen_timeout_block');
    });

    /*
    |--------------------------------------------------------------------------
    | Ujian Praktik sisi siswa (port Frontend\CbtPraktikSiswa, FR-PR-01)
    |--------------------------------------------------------------------------
    | Jalur tulis khusus peran siswa: mulai, draft, berkas, submit, jejak aktivitas.
    | Kepemilikan hasil ditegakkan di controller, bukan lewat parameter yang dipercaya.
    */
    Route::prefix('praktik-siswa')->name('praktik_siswa.')
        ->middleware(['auth', 'cbt.single_session', 'cbt.role:siswa'])
        ->group(function () {
            Route::get('/', [PraktikSiswaController::class, 'index'])->name('index');
            Route::get('/{praktikId}/konfirmasi', [PraktikSiswaController::class, 'konfirmasi'])->name('konfirmasi')->whereNumber('praktikId');
            Route::post('/mulai', [PraktikSiswaController::class, 'mulai'])->name('mulai');
            Route::get('/{praktikId}/mengerjakan', [PraktikSiswaController::class, 'ujian'])->name('ujian')->whereNumber('praktikId');
            Route::get('/{praktikId}/hasil', [PraktikSiswaController::class, 'hasil'])->name('hasil')->whereNumber('praktikId');
            Route::get('/{praktikId}/waktu', [PraktikSiswaController::class, 'waktu'])->name('waktu')->whereNumber('praktikId')->middleware('throttle:30,1');
            Route::post('/{praktikId}/submit', [PraktikSiswaController::class, 'submit'])->name('submit')->whereNumber('praktikId')->middleware('throttle:20,1');
            Route::post('/{praktikId}/auto-submit', [PraktikSiswaController::class, 'autoSubmit'])->name('auto_submit')->whereNumber('praktikId')->middleware('throttle:20,1');
            Route::post('/draft', [PraktikSiswaController::class, 'saveDraft'])->name('draft')->middleware('throttle:60,1');
            Route::post('/berkas', [PraktikSiswaController::class, 'unggahBerkas'])->name('berkas.store')->middleware('throttle:20,1');
            Route::delete('/berkas/{fileId}', [PraktikSiswaController::class, 'hapusBerkas'])->name('berkas.hapus')->whereNumber('fileId')->middleware('throttle:20,1');
            Route::post('/aktivitas', [PraktikSiswaController::class, 'aktivitas'])->name('aktivitas')->middleware('throttle:120,1');
        });

    /*
    |--------------------------------------------------------------------------
    | Portal Mandiri — profil, berkas, akun (port CI4 Controllers\Guru + Frontend\Profile)
    |--------------------------------------------------------------------------
    | Semua jalur menulis atas nama user yang login; id baris guru tidak pernah diterima
    | dari klien. Ganti kredensial dan kunci AI dipisah throttle karena CI4 menerima
    | POST-nya tanpa batas percobaan sama sekali.
    */
    Route::prefix('profil')->name('profil.')
        ->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])
        ->group(function () {
            Route::get('/', [ProfilController::class, 'index'])->name('index');
            Route::post('/identitas', [ProfilController::class, 'identitas'])->name('identitas')->middleware('throttle:20,1');
            Route::post('/akun', [ProfilController::class, 'akun'])->name('akun')->middleware('throttle:5,1');
            Route::post('/foto', [ProfilController::class, 'unggahFoto'])->name('foto.unggah')->middleware('throttle:10,1');
            Route::delete('/foto', [ProfilController::class, 'hapusFoto'])->name('foto.hapus')->middleware('throttle:10,1');
            Route::post('/tanda-tangan', [ProfilController::class, 'tandaTangan'])->name('tanda_tangan')->middleware('throttle:10,1');
            Route::post('/kunci-gemini', [ProfilController::class, 'kunciGemini'])->name('kunci_gemini')->middleware('throttle:5,1');
        });

    /*
    |--------------------------------------------------------------------------
    | Panduan teknis pengawas (port CI4 Controllers\Panduan::pengawas)
    |--------------------------------------------------------------------------
    */
    Route::get('panduan/pengawas', [PanduanController::class, 'pengawas'])
        ->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])
        ->name('panduan.pengawas');

    /*
    |--------------------------------------------------------------------------
    | Akun mandiri peserta (port CI4 Siswa::gantiPassword)
    |--------------------------------------------------------------------------
    */
    Route::prefix('siswa/akun')->name('akun_siswa.')
        ->middleware(['auth', 'cbt.single_session', 'cbt.role:siswa'])
        ->group(function () {
            Route::get('/', [AkunSiswaController::class, 'index'])->name('index');
            Route::post('/', [AkunSiswaController::class, 'update'])->name('update')->middleware('throttle:5,1');
            Route::post('/profile', [AkunSiswaController::class, 'updateProfile'])->name('update_profile')->middleware('throttle:10,1');
        });

    /*
    |--------------------------------------------------------------------------
    | Proctor Operational & Real-Time Monitoring Routes (FR-OP-01, FR-OP-02)
    |--------------------------------------------------------------------------
    */
    Route::prefix('proctor')->name('proctor.')
        ->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])
        ->group(function () {
            Route::get('/monitor/{scheduleId}', [ProctorController::class, 'getMonitorStatus'])->name('monitor');
            Route::get('/live-stats', [ProctorController::class, 'liveStats'])->name('live_stats');
            Route::post('/attempts/{attemptId}/reset-login', [ProctorController::class, 'resetLogin'])->name('reset_login');
            Route::post('/attempts/{attemptId}/add-time', [ProctorController::class, 'tambahWaktu'])->name('add_time');
            Route::post('/attempts/{attemptId}/reset-timer', [ProctorController::class, 'resetTimer'])->name('reset_timer');
            Route::post('/attempts/{attemptId}/unblock', [ProctorController::class, 'bukaKunci'])->name('unblock');
            Route::post('/attempts/{attemptId}/force-finish', [ProctorController::class, 'paksaSelesai'])->name('force_finish');
            Route::post('/attempts/{attemptId}/retake', [ProctorController::class, 'ulangUjian'])->name('retake');
        });

    /*
    |--------------------------------------------------------------------------
    | Exam Official Documents & Printing Routes (FR-OP-03)
    |--------------------------------------------------------------------------
    | Dokumen berisikan data pribadi peserta (nama, nomor, tanda tangan):
    | wajib sesi login & peran panitia/ujian.
    */
    Route::prefix('documents')->name('documents.')->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])->group(function () {
        Route::get('/kartu-peserta', [DocumentPrintController::class, 'printKartuPeserta'])->name('kartu_peserta');
        Route::get('/daftar-hadir/{scheduleId}', [DocumentPrintController::class, 'printDaftarHadir'])->name('daftar_hadir');
        Route::get('/berita-acara/{scheduleId}', [DocumentPrintController::class, 'printBeritaAcara'])->name('berita_acara');
        // Dokumen cetak lanjutan (port Cbtcetak, FR-OP-03)
        Route::get('/kartu-meja/{scheduleId}', [DocumentPrintController::class, 'printKartuMeja'])->name('kartu_meja');
        Route::get('/pakta-integritas/{scheduleId}', [DocumentPrintController::class, 'printPaktaIntegritas'])->name('pakta_integritas');
        Route::get('/kartu-pengawas/{scheduleId}', [DocumentPrintController::class, 'printKartuPengawas'])->name('kartu_pengawas');
        Route::get('/peserta-ujian/{scheduleId}', [DocumentPrintController::class, 'printPesertaUjian'])->name('peserta_ujian');
        // Padanan cetak interaktif tanpa jadwal: kartu meja per filter peserta,
        // pakta integritas pribadi, kartu pengawas terpilih, dan jadwal pengawas.
        Route::get('/kartu-meja-peserta', [DocumentPrintController::class, 'printKartuMejaPeserta'])->name('kartu_meja_peserta');
        Route::get('/pakta-diri', [DocumentPrintController::class, 'printPaktaDiri'])->name('pakta_diri');
        Route::get('/kartu-pengawas-pilih', [DocumentPrintController::class, 'printKartuPengawasPilih'])->name('kartu_pengawas_pilih');
        Route::get('/jadwal-pengawas', [DocumentPrintController::class, 'printJadwalPengawas'])->name('jadwal_pengawas');
        // Kaskade pemilih peserta untuk Kartu Peserta (port Cbtcetak::getKelas/getSiswaKelas/getSiswaRuang)
        Route::get('/referensi/kelas', [DocumentPrintController::class, 'referensiKelas'])->name('referensi.kelas');
        Route::get('/referensi/siswa', [DocumentPrintController::class, 'referensiSiswa'])->name('referensi.siswa');
    });

    /*
    |--------------------------------------------------------------------------
    | Arsip Laporan Pelaksanaan + Laporan Harian (port CI4 Controllers/Laporan.php)
    |--------------------------------------------------------------------------
    | Isian pengawas ruang (Berita Acara, Pakta Integritas, lampiran) diverifikasi
    | admin/panitia. Hak verifikasi ditegakkan di controller, bukan di menu.
    */
    Route::prefix('laporan')->name('laporan.')
        ->middleware(['auth', 'cbt.role:'.implode(',', StaffRole::STAFF_ROLES)])
        ->group(function () {
            Route::get('/', [ExamReportController::class, 'index'])->name('index');
            Route::get('/harian', [ExamReportController::class, 'harian'])->name('harian');
            Route::get('/harian/data', [ExamReportController::class, 'harianData'])->name('harian.data');
            Route::get('/harian/cetak', [ExamReportController::class, 'cetakHarian'])->name('harian.cetak');

            // Kaskade form Berita Acara: tanggal -> jadwal (mapel) -> ruang+sesi -> peserta
            Route::get('/referensi/jadwal', [ExamReportController::class, 'jadwalPadaTanggal'])->name('referensi.jadwal');
            Route::get('/referensi/ruang-sesi/{scheduleId}', [ExamReportController::class, 'ruangSesiPadaJadwal'])->name('referensi.ruang_sesi');
            Route::get('/referensi/roster', [ExamReportController::class, 'rosterSesi'])->name('referensi.roster');

            Route::post('/unggah', [ExamReportController::class, 'upload'])->name('upload');
            Route::post('/berita-acara', [ExamReportController::class, 'storeBeritaAcara'])->name('berita_acara.store');
            Route::put('/berita-acara/{id}', [ExamReportController::class, 'updateBeritaAcara'])->name('berita_acara.update');
            Route::post('/pakta-integritas', [ExamReportController::class, 'storePakta'])->name('pakta.store');
            Route::put('/pakta-integritas/{id}', [ExamReportController::class, 'updatePakta'])->name('pakta.update');

            Route::get('/{id}', [ExamReportController::class, 'show'])->name('show')->whereNumber('id');
            Route::get('/{id}/cetak', [ExamReportController::class, 'cetak'])->name('cetak')->whereNumber('id');
            Route::post('/{id}/setujui', [ExamReportController::class, 'approve'])->name('approve')->whereNumber('id');
            Route::post('/{id}/tolak', [ExamReportController::class, 'reject'])->name('reject')->whereNumber('id');
            Route::delete('/{id}', [ExamReportController::class, 'delete'])->name('delete')->whereNumber('id');
        });

    /*
    |--------------------------------------------------------------------------
    | Question Bank Management (Cbtbanksoal.php / FR-QB)
    |--------------------------------------------------------------------------
    */
    Route::prefix('question-banks')->name('question_banks.')
        ->middleware(['auth', 'cbt.role:admin,guru,panitia'])
        ->group(function () {
            Route::get('/', [QuestionBankController::class, 'index'])->name('index');
            Route::get('/create', [QuestionBankController::class, 'createView'])->name('create');
            Route::post('/', [QuestionBankController::class, 'store'])->name('store');
            // CI4 membuka pembersihan berkas untuk guru juga, padahal folder gambar soal dipakai
            // bersama: guru lain bisa membuang berkas milik guru yang sedang mengunggah tapi
            // belum menyimpan butirnya. Pembersihan satu disk bersama dikhususkan bagi
            // admin/panitia; guru tetap bisa menghapus gambarnya sendiri dari editor butir.
            Route::get('/cleanup', [QuestionBankQuestionController::class, 'cleanupView'])->name('cleanup')
                ->middleware('cbt.role:admin,panitia');
            Route::post('/cleanup/do', [QuestionBankQuestionController::class, 'cleanupDo'])->name('cleanup.do')
                ->middleware('cbt.role:admin,panitia');
            Route::post('/bulk-delete', [QuestionBankController::class, 'bulkDelete'])->name('bulk_delete');
            Route::post('/restore', [QuestionBankController::class, 'restoreBackup'])->name('restore_backup');
            Route::post('/save-soal-ajax', [QuestionBankQuestionController::class, 'saveSoalAjax'])->name('save_soal_ajax')
                ->middleware('throttle:120,1');
            Route::post('/save-survei-soal-ajax', [QuestionBankQuestionController::class, 'saveSurveiSoalAjax'])->name('save_survei_soal_ajax')
                ->middleware('throttle:120,1');
            Route::post('/upload-image', [QuestionBankQuestionController::class, 'uploadImage'])->name('upload_image')
                ->middleware('throttle:30,1');
            Route::post('/upload-remote-image', [QuestionBankQuestionController::class, 'uploadRemoteImage'])->name('upload_remote_image')
                ->middleware('throttle:15,1');

            Route::get('/{id}', [QuestionBankController::class, 'show'])->name('show');
            Route::get('/{id}/detail', [QuestionBankController::class, 'detailView'])->name('detail');
            Route::get('/{id}/detail-json', [QuestionBankController::class, 'getDetailJson'])->name('detail_json');
            Route::get('/api-check-sync/{id}', [QuestionBankController::class, 'checkSyncStatus'])->name('check_sync');
            Route::post('/api-sync-kartu', [QuestionBankController::class, 'syncKartu'])->name('sync_kartu');
            Route::post('/reorder-questions', [QuestionBankController::class, 'reorderQuestions'])->name('reorder_questions');
            Route::post('/soal-tampil', [QuestionBankController::class, 'saveTampilkan'])->name('save_tampilkan');
            Route::post('/generate-ai', [QuestionBankAiController::class, 'generateAi'])->name('generate_ai')
                ->middleware('throttle:15,1');
            Route::post('/generate-survei-ai', [QuestionBankAiController::class, 'generateSurveiAi'])->name('generate_survei_ai')
                ->middleware('throttle:20,1');
            Route::post('/save-survei-ai', [QuestionBankAiController::class, 'saveSurveiAi'])->name('save_survei_ai')
                ->middleware('throttle:60,1');
            Route::post('/save-ai-generated', [QuestionBankAiController::class, 'saveAiGenerated'])->name('save_ai_generated')
                ->middleware('throttle:30,1');
            Route::post('/generate-similar-ai', [QuestionBankAiController::class, 'generateSimilarAi'])->name('generate_similar_ai')
                ->middleware('throttle:15,1');
            Route::get('/{id}/edit', [QuestionBankController::class, 'editView'])->name('edit');
            Route::get('/{id}/editor', [QuestionBankController::class, 'editorView'])->name('editor');
            Route::get('/{id}/buatsoal', [QuestionBankController::class, 'editorView'])->name('buatsoal');
            Route::get('/{id}/export-backup', [QuestionBankController::class, 'exportBackup'])->name('export_backup');
            Route::get('/{id}/cetak-naskah', [QuestionBankController::class, 'cetakNaskah'])->name('cetak_naskah');
            Route::get('/{id}/cetak-kisi-kisi', [QuestionBankController::class, 'cetakKisiKisi'])->name('cetak_kisi_kisi');
            Route::get('/{id}/cetak-kartu-soal', [QuestionBankController::class, 'cetakKartuSoal'])->name('cetak_kartu_soal');
            Route::put('/{id}', [QuestionBankController::class, 'update'])->name('update');
            Route::delete('/{id}', [QuestionBankController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/copy', [QuestionBankController::class, 'copyBank'])->name('copy');
            Route::post('/questions', [QuestionBankQuestionController::class, 'storeQuestion'])->name('questions.store');
            Route::delete('/questions/{id}', [QuestionBankQuestionController::class, 'deleteQuestion'])->name('questions.destroy');

            // Impor soal dari Word (.docx) — port Cbtbanksoal::import / uploadSoal (FR-QB-03)
            Route::get('/{bankId}/import', [QuestionBankImportController::class, 'importView'])
                ->middleware(['auth', 'cbt.role:admin,guru,panitia'])
                ->name('questions.import');
            Route::post('/generate-from-kartu-item', [QuestionBankAiController::class, 'generateFromKartuItem'])->name('generate_from_kartu_item')
                ->middleware('throttle:15,1');
            Route::post('/generate-from-kartu', [QuestionBankAiController::class, 'generateFromKartu'])->name('generate_from_kartu')
                ->middleware('throttle:15,1');
            Route::post('/paraphrase-question', [QuestionBankAiController::class, 'paraphraseQuestion'])->name('paraphrase_question')
                ->middleware('throttle:15,1');
            Route::post('/improve-distractors', [QuestionBankAiController::class, 'improveDistractors'])->name('improve_distractors')
                ->middleware('throttle:15,1');
            Route::post('/validate-question', [QuestionBankAiController::class, 'validateQuestion'])->name('validate_question')
                ->middleware('throttle:15,1');
            Route::post('/{bankId}/questions/import', [QuestionBankImportController::class, 'importQuestions'])
                ->middleware(['auth', 'cbt.role:admin,guru,panitia', 'throttle:20,1'])
                ->name('questions.import_store');
        });

    /*
    |--------------------------------------------------------------------------
    | Quality Dashboard & Analisis Butir (CbtQualityDashboard.php / FR-AN-01, FR-AN-02, FR-QB-05)
    |--------------------------------------------------------------------------
    | Analisis tingkat kesukaran, daya beda, deteksi duplikasi, dan capaian pembelajaran.
    |
    | CI4 menutup seluruh `cbt-quality` untuk admin,panitia. Port ini menambahkan lingkup
    | kepemilikan pada jalur baca (`QuestionBank::dapatDilihat`), jadi guru boleh melihat
    | ringkasan dan duplikasi bank miliknya sendiri — jalur itu tetap dibuka untuk guru,
    | sementara analitik lintas jadwal dan pemeliharaan massal mengikuti CI4.
    */
    Route::prefix('quality')->name('quality.')->group(function () {
        Route::middleware('cbt.role:admin,guru,panitia')->group(function () {
            Route::get('/', [QualityDashboardController::class, 'summary'])->name('index');
            Route::get('/summary', [QualityDashboardController::class, 'summary'])->name('summary');
            Route::get('/duplikasi', [QualityDashboardController::class, 'duplikasi'])->name('duplikasi');
            Route::post('/rehash-bank/{bankId}', [QualityDashboardController::class, 'rehashBank'])->name('rehash_bank');
        });

        Route::middleware('cbt.role:admin,panitia')->group(function () {
            Route::get('/item-analysis/{scheduleId}', [QualityDashboardController::class, 'itemAnalysis'])->name('item_analysis');
            Route::get('/dif-analysis/{scheduleId}', [QualityDashboardController::class, 'difAnalysis'])->name('dif_analysis');
            Route::get('/rasch-calibration/{scheduleId}', [QualityDashboardController::class, 'raschCalibration'])->name('rasch_calibration');
            Route::get('/irt-calibration/{scheduleId}', [QualityDashboardController::class, 'irtCalibration'])->name('irt_calibration');
            Route::post('/calibrate-bank/{scheduleId}', [QualityDashboardController::class, 'calibrateBank'])->name('calibrate_bank');
            Route::get('/export-item-analysis/{scheduleId}', [QualityDashboardController::class, 'exportItemAnalysis'])->name('export_item_analysis');
            Route::get('/national-report', [QualityDashboardController::class, 'nationalReport'])->name('national_report');
            Route::post('/generate-report', [QualityDashboardController::class, 'generateReport'])->name('generate_report');
            Route::post('/bank-report', [QualityDashboardController::class, 'generateBankReport'])->name('bank_report');
            Route::post('/suggest-revision', [QualityDashboardController::class, 'suggestRevision'])->name('suggest_revision');
            Route::post('/rehash-missing', [QualityDashboardController::class, 'rehashMissing'])->name('rehash_missing');

            // Capaian Pembelajaran (CP) CRUD
            Route::get('/capaian-pembelajaran', [QualityDashboardController::class, 'capaianPembelajaran'])->name('capaian.index');
            Route::post('/capaian-pembelajaran', [QualityDashboardController::class, 'simpanCapaian'])->name('capaian.store');
            Route::delete('/capaian-pembelajaran/{id}', [QualityDashboardController::class, 'hapusCapaian'])->name('capaian.destroy');
            Route::get('/capaian-pembelajaran/generate-kode', [QualityDashboardController::class, 'kodeCapaianBerikutnya'])->name('capaian.kode');
            Route::get('/capaian-pembelajaran/export', [QualityDashboardController::class, 'eksporCapaian'])->name('capaian.export');
            Route::get('/capaian-pembelajaran/template', [QualityDashboardController::class, 'templateCapaian'])->name('capaian.template');
            Route::post('/capaian-pembelajaran/import', [QualityDashboardController::class, 'imporCapaian'])->name('capaian.import');
            Route::post('/capaian-pembelajaran/generate-ai', [QualityDashboardController::class, 'generateCapaianAi'])->name('capaian.generate_ai')->middleware('throttle:10,1');
            Route::post('/capaian-pembelajaran/simpan-ai', [QualityDashboardController::class, 'simpanCapaianAi'])->name('capaian.store_ai');
            Route::post('/capaian-pembelajaran/bulk-delete', [QualityDashboardController::class, 'hapusCapaianMassal'])->name('capaian.bulk_delete');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Aktivasi Siswa Massal (Cbtactivate.php / FR-G13)
    |--------------------------------------------------------------------------
    | Aktivasi / nonaktifkan akun siswa per ID atau per ruang+sesi.
    | Siswa yang belum punak akun User akan didaftarkan otomatis.
    */
    Route::prefix('activation')->name('activation.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/siswa', [ActivationController::class, 'siswaRuang'])->name('siswa_ruang');
        Route::post('/activate', [ActivationController::class, 'activate'])->name('activate');
        Route::post('/session', [ActivationController::class, 'activateSession'])->name('session');
    });

    /*
    |--------------------------------------------------------------------------
    | Kartu Soal / Kisi-kisi (Cbtkartusoal.php / FR-QB-07)
    |--------------------------------------------------------------------------
    | Paket soal/kisi-kisi dengan alur persetujuan (draft → submit → approve/revisi)
    | dan audit trail perubahan.
    */
    Route::prefix('kartu-soal')->name('kartu_soal.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [KartusoalController::class, 'index'])->name('index');
        Route::get('/create', [KartusoalController::class, 'create'])->name('create');
        Route::post('/', [KartusoalController::class, 'store'])->name('store');
        Route::get('/{id}', [KartusoalController::class, 'show'])->name('show');
        Route::get('/{id}/detail', [KartusoalController::class, 'show'])->name('detail');
        Route::get('/{id}/edit', [KartusoalController::class, 'edit'])->name('edit');
        Route::put('/{id}', [KartusoalController::class, 'update'])->name('update');
        Route::delete('/{id}', [KartusoalController::class, 'destroy'])->name('destroy');

        Route::post('/{id}/items', [KartusoalController::class, 'addItem'])->name('items.store');
        Route::put('/{id}/items/{itemId}', [KartusoalController::class, 'updateItem'])->name('items.update');
        Route::delete('/{id}/items/{itemId}', [KartusoalController::class, 'removeItem'])->name('items.destroy');
        Route::post('/{id}/items/bulk-delete', [KartusoalController::class, 'bulkRemoveItems'])->name('items.bulk_delete');
        Route::post('/{id}/items/reorder', [KartusoalController::class, 'reorder'])->name('items.reorder');
        Route::post('/{id}/items/auto-reorder', [KartusoalController::class, 'autoReorder'])->name('items.auto_reorder');
        Route::post('/{id}/items/{itemId}/clone', [KartusoalController::class, 'cloneItem'])->name('items.clone');

        Route::post('/{id}/duplicate', [KartusoalController::class, 'duplicate'])->name('duplicate');

        Route::post('/{id}/submit', [KartusoalController::class, 'submitForApproval'])->name('submit');
        Route::post('/{id}/approve', [KartusoalController::class, 'approve'])->name('approve');
        Route::post('/{id}/cancel-approval', [KartusoalController::class, 'cancelApproval'])->name('cancel_approval');
        Route::post('/{id}/return-for-revision', [KartusoalController::class, 'returnForRevision'])->name('return_revision');
        Route::post('/{id}/reject', [KartusoalController::class, 'reject'])->name('reject');
        Route::get('/{id}/workflow-check', [KartusoalController::class, 'workflowCheck'])->name('workflow_check');

        Route::get('/{id}/print-pdf', [KartusoalController::class, 'printPdf'])->name('print_pdf');
        Route::get('/{id}/print-pdf-paket/{bank}', [KartusoalController::class, 'printPdfPaket'])->where('bank', '[0-9]+')->name('print_pdf_paket');
        Route::get('/{id}/download-pdf', [KartusoalController::class, 'downloadPdf'])->name('download_pdf');
        Route::get('/{id}/download-pdf-paket/{bank}', [KartusoalController::class, 'downloadPdfPaket'])->where('bank', '[0-9]+')->name('download_pdf_paket');
        Route::get('/{id}/download-word', [KartusoalController::class, 'downloadWord'])->name('download_word');
        Route::post('/{id}/generate-bank', [KartusoalController::class, 'generateBank'])->name('generate_bank');
        Route::post('/{id}/generate-items-from-tp', [KartusoalController::class, 'generateItemsFromTp'])->middleware('throttle:10,1')->name('generate_items_from_tp');
        Route::post('/{id}/generate-indikator-from-tp', [KartusoalController::class, 'generateIndikatorFromTp'])->middleware('throttle:10,1')->name('generate_indikator_from_tp');
        Route::post('/{id}/validate-coverage', [KartusoalController::class, 'validateCoverage'])->middleware('throttle:20,1')->name('validate_coverage');
        Route::post('/{id}/suggest-improvement', [KartusoalController::class, 'suggestImprovement'])->middleware('throttle:10,1')->name('suggest_improvement');
        Route::post('/bulk-delete', [KartusoalController::class, 'bulkDestroy'])->name('bulk_delete');
        Route::post('/delete', [KartusoalController::class, 'destroy'])->name('delete');
    });

    /*
    |--------------------------------------------------------------------------
    | Ujian Praktik (Cbtpraktik.php / FR-PR-01, FR-PR-02)
    |--------------------------------------------------------------------------
    | Rubrik, multi-penilai, observasi, portofolio, P5, remedial, laporan naratif.
    */
    Route::prefix('praktik')->name('praktik.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [PraktikController::class, 'index'])->name('index');
        Route::post('/', [PraktikController::class, 'store'])->name('store');
        Route::get('/references', [PraktikController::class, 'references'])->name('references');

        // Template rubrik (CI4 cbtpraktik/templates) — letakkan sebelum /{id}
        Route::prefix('templates')->name('templates.')->group(function () {
            Route::get('/', [PraktikTemplateController::class, 'index'])->name('index');
            Route::get('/create', [PraktikTemplateController::class, 'create'])->name('create');
            Route::post('/', [PraktikTemplateController::class, 'store'])->name('store');
            Route::get('/{id}', [PraktikTemplateController::class, 'show'])->name('show')->whereNumber('id');
            Route::get('/{id}/edit', [PraktikTemplateController::class, 'edit'])->name('edit')->whereNumber('id');
            Route::put('/{id}', [PraktikTemplateController::class, 'update'])->name('update')->whereNumber('id');
            Route::delete('/{id}', [PraktikTemplateController::class, 'destroy'])->name('destroy')->whereNumber('id');
            Route::post('/generate-ai', [PraktikTemplateController::class, 'generateAi'])->name('generate_ai');
        });

        Route::get('/{id}', [PraktikController::class, 'show'])->name('show')->whereNumber('id');
        Route::put('/{id}', [PraktikController::class, 'update'])->name('update')->whereNumber('id');
        Route::delete('/{id}', [PraktikController::class, 'destroy'])->name('destroy')->whereNumber('id');
        Route::post('/{id}/activate', [PraktikController::class, 'activate'])->name('activate')->whereNumber('id');
        Route::get('/{id}/monitor', [PraktikController::class, 'monitor'])->name('monitor')->whereNumber('id');
        Route::get('/{id}/monitor-data', [PraktikController::class, 'getMonitorData'])->name('monitor_data')->whereNumber('id');

        // Rubrik penilaian
        Route::get('/{id}/rubriks', [PraktikRubrikController::class, 'index'])->name('rubriks.index');
        Route::post('/{id}/rubriks', [PraktikRubrikController::class, 'store'])->name('rubriks.store');
        Route::put('/rubriks/{rubrikId}', [PraktikRubrikController::class, 'update'])->name('rubriks.update');
        Route::delete('/rubriks/{rubrikId}', [PraktikRubrikController::class, 'destroy'])->name('rubriks.destroy');

        // Level rubrik
        Route::post('/rubriks/{rubrikId}/levels', [PraktikRubrikController::class, 'storeLevel'])->name('rubriks.levels.store');
        Route::put('/levels/{levelId}', [PraktikRubrikController::class, 'updateLevel'])->name('rubriks.levels.update');
        Route::delete('/levels/{levelId}', [PraktikRubrikController::class, 'destroyLevel'])->name('rubriks.levels.destroy');

        // Hasil & penilaian (FR-PR-02)
        Route::get('/{id}/hasil', [PraktikHasilController::class, 'hasilIndex'])->name('hasil.index');
        Route::get('/{id}/hasil/export', [PraktikHasilController::class, 'eksporCsv'])->name('hasil.export')->whereNumber('id');
        Route::get('/{id}/hasil/cetak', [PraktikHasilController::class, 'cetak'])->name('hasil.cetak')->whereNumber('id');
        Route::get('/hasil/{hasilId}', [PraktikHasilController::class, 'showHasil'])->name('hasil.show');
        Route::post('/hasil/{hasilId}/nilai', [PraktikHasilController::class, 'nilai'])->name('hasil.nilai');
        Route::post('/hasil/{hasilId}/assessor', [PraktikHasilController::class, 'assessor'])->name('hasil.assessor');

        // Audit trail nilai (CI4 getAuditTrail/getAuditTrailPraktik/getAnomalousChanges)
        Route::get('/{id}/audit', [PraktikAuditController::class, 'index'])->name('audit.index')->whereNumber('id');
        Route::get('/{id}/audit/anomali', [PraktikAuditController::class, 'anomali'])->name('audit.anomali')->whereNumber('id');
        Route::get('/hasil/{hasilId}/audit', [PraktikAuditController::class, 'hasilAudit'])->name('audit.hasil')->whereNumber('hasilId');
    });
    // Jadwal ujian: guru/panitia boleh membaca, hanya admin & panitia yang mengelola.
    Route::prefix('schedules')->name('schedules.')
        ->middleware(['auth', 'cbt.role:admin,guru,panitia'])
        ->group(function () {
            Route::get('/', [ExamScheduleController::class, 'index'])->name('index');
            Route::get('/{id}', [ExamScheduleController::class, 'show'])->name('show');
        });

    Route::prefix('schedules')->name('schedules.')
        ->middleware(['auth', 'cbt.role:admin,panitia'])
        ->group(function () {
            Route::post('/', [ExamScheduleController::class, 'store'])->name('store');
            Route::post('/bulk-delete', [ExamScheduleController::class, 'bulkDestroy'])->name('bulk_delete');
            Route::post('/aktifkan-jadwal', [ExamScheduleController::class, 'aktifkanJadwal'])->name('aktifkan_jadwal');
            Route::put('/{id}', [ExamScheduleController::class, 'update'])->name('update');
            Route::delete('/{id}', [ExamScheduleController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/toggle-status', [ExamScheduleController::class, 'toggleStatus'])->name('toggle_status');
            Route::post('/{id}/generate-token', [ExamScheduleController::class, 'generateToken'])->name('generate_token');
        });

    /*
    |--------------------------------------------------------------------------
    | Tujuan Pembelajaran (Guru\Tujuan.php / Kurikulum Merdeka)
    |--------------------------------------------------------------------------
    */
    Route::prefix('learning-objectives')->name('guru.tujuan.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [TujuanIndexController::class, 'index'])->name('index');

        // Berkas & daftar: URI statis didaftarkan lebih dulu agar tidak tertangkap /{id}.
        Route::get('template', [TujuanImportExportController::class, 'template'])->name('template');
        Route::get('export', [TujuanImportExportController::class, 'ekspor'])->name('export');
        Route::get('export-pdf', [TujuanImportExportController::class, 'exportPdf'])->name('export_pdf');
        Route::get('alut-export', [TujuanImportExportController::class, 'alutExport'])->name('alut_export');
        Route::get('next-kode', [TujuanIndexController::class, 'nextKode'])->name('next_kode');
        Route::get('cp-opsi', [TujuanIndexController::class, 'cpOpsi'])->name('cp_opsi');
        Route::post('import', [TujuanImportExportController::class, 'imporBerkas'])->name('import')->middleware('throttle:6,1');
        Route::post('batch', [TujuanCrudController::class, 'batchStore'])->name('batch')->middleware('throttle:10,1');
        Route::post('bulk-delete', [TujuanCrudController::class, 'bulkDestroy'])->name('bulk_destroy')->middleware('throttle:20,1');
        Route::post('bulk-toggle', [TujuanApprovalController::class, 'bulkToggleStatus'])->name('bulk_toggle')->middleware('throttle:20,1');
        Route::post('copy-from', [TujuanCrudController::class, 'salinSemester'])->name('copy_from')->middleware('throttle:10,1');
        Route::post('kktp', [TujuanAiController::class, 'generateKktp'])->name('kktp')->middleware('throttle:10,1');
        Route::post('generate-tp', [TujuanAiController::class, 'generateTpFromCp'])->name('generate_tp')->middleware('throttle:10,1');
        Route::post('regenerate-tp', [TujuanAiController::class, 'regenerateTp'])->name('regenerate_tp')->middleware('throttle:10,1');
        Route::post('alut', [TujuanAiController::class, 'generateAlut'])->name('alut')->middleware('throttle:10,1');
        Route::post('alut-apply', [TujuanAiController::class, 'applyAlut'])->name('alut_apply')->middleware('throttle:20,1');
        Route::get('atp-riwayat', [TujuanAtpController::class, 'atpRiwayat'])->name('atp_riwayat');
        Route::post('atp-riwayat/{versi}/terapkan', [TujuanAtpController::class, 'terapkanVersiAtp'])->whereNumber('versi')->name('atp_terapkan_versi');

        Route::post('/', [TujuanCrudController::class, 'store'])->name('store')->middleware('throttle:30,1');
        Route::put('{id}', [TujuanCrudController::class, 'update'])->whereNumber('id')->name('update')->middleware('throttle:30,1');
        Route::delete('{id}', [TujuanCrudController::class, 'destroy'])->whereNumber('id')->name('destroy')->middleware('throttle:30,1');
        Route::post('{id}/duplicate', [TujuanCrudController::class, 'duplicate'])->whereNumber('id')->name('duplicate')->middleware('throttle:20,1');
        Route::post('{id}/toggle', [TujuanApprovalController::class, 'toggleStatus'])->whereNumber('id')->name('toggle')->middleware('throttle:30,1');
        Route::post('{id}/approve', [TujuanApprovalController::class, 'approve'])->whereNumber('id')->name('approve')->middleware('throttle:30,1');
        Route::post('{id}/reject', [TujuanApprovalController::class, 'reject'])->whereNumber('id')->name('reject')->middleware('throttle:30,1');
        Route::get('{id}/versi', [TujuanVersiController::class, 'index'])->whereNumber('id')->name('versi')->middleware('throttle:60,1');
        Route::post('{id}/versi/{versi}/pulihkan', [TujuanVersiController::class, 'pulihkan'])->whereNumber(['id', 'versi'])->name('versi_pulihkan')->middleware('throttle:20,1');
    });

    // CI4 legacy alias for guru/tujuan
    Route::prefix('guru/tujuan')->name('guru.tujuan.legacy.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [TujuanIndexController::class, 'index']);
        Route::get('template', [TujuanImportExportController::class, 'template']);
        Route::get('download_template', [TujuanImportExportController::class, 'template']);
        Route::get('export', [TujuanImportExportController::class, 'exportPdf']);
        Route::get('export_excel', [TujuanImportExportController::class, 'ekspor']);
        Route::get('get_next_kode', [TujuanIndexController::class, 'nextKode']);
        Route::get('cp_opsi', [TujuanIndexController::class, 'cpOpsi']);
        Route::post('create', [TujuanCrudController::class, 'store']);
        Route::post('delete', [TujuanCrudController::class, 'destroy']);
        Route::post('toggleStatus', [TujuanApprovalController::class, 'toggleStatus']);
        Route::post('bulkToggleStatus', [TujuanApprovalController::class, 'bulkToggleStatus']);
        Route::post('duplicate', [TujuanCrudController::class, 'duplicate']);
        Route::post('copy_from', [TujuanCrudController::class, 'salinSemester']);
        Route::post('import_excel', [TujuanImportExportController::class, 'imporBerkas']);
    });

    /*
    |--------------------------------------------------------------------------
    | Pengelolaan Nilai Kurikulum Merdeka (Guru\Nilai.php)
    |--------------------------------------------------------------------------
    | Aksi tulis di-throttle karena CI4 membiarkan satu guru mengirim ulang seluruh
    | matriks kelas berkali-kali lewat tombol "Simpan Semua".
    */
    Route::prefix('guru/nilai')->name('guru.nilai.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [GuruNilaiController::class, 'index'])->name('index');
        Route::get('/proses', [GuruNilaiController::class, 'inputProses'])->name('proses');
        Route::get('/proses/excel', [GuruNilaiController::class, 'prosesExcel'])->name('proses_excel');
        Route::post('/proses/import', [GuruNilaiController::class, 'importProsesExcel'])->name('proses_import')->middleware('throttle:15,1');
        Route::post('/saveProses', [GuruNilaiController::class, 'saveProses'])->name('save_proses')->middleware('throttle:30,1');
        Route::get('/sts', [GuruNilaiController::class, 'inputSts'])->name('sts');
        Route::get('/sts/excel', [GuruNilaiController::class, 'stsExcel'])->name('sts_excel');
        Route::post('/sts/import', [GuruNilaiController::class, 'importStsExcel'])->name('sts_import')->middleware('throttle:15,1');
        Route::post('/saveSts', [GuruNilaiController::class, 'saveSts'])->name('save_sts')->middleware('throttle:30,1');
        Route::get('/akhir', [GuruNilaiController::class, 'inputAkhir'])->name('akhir');
        Route::get('/akhir/erapor', [GuruNilaiController::class, 'akhirEraporExcel'])->name('akhir_erapor');
        Route::post('/akhir/import', [GuruNilaiController::class, 'importAkhirExcel'])->name('akhir_import')->middleware('throttle:15,1');
        Route::post('/saveBobot', [GuruNilaiController::class, 'saveBobot'])->name('save_bobot')->middleware('throttle:30,1');
        Route::post('/saveAkhir', [GuruNilaiController::class, 'saveAkhir'])->name('save_akhir')->middleware('throttle:30,1');
        Route::get('/jadwal-cbt', [GuruNilaiController::class, 'jadwalCbt'])->name('jadwal_cbt');
        Route::post('/impor-cbt', [GuruNilaiController::class, 'imporCbt'])->name('impor_cbt')->middleware('throttle:10,1');
        Route::get('/rekap', [GuruNilaiController::class, 'rekap'])->name('rekap');
        Route::get('/rekap/csv', [GuruNilaiController::class, 'rekapCsv'])->name('rekap_csv');
    });

    /*
    |--------------------------------------------------------------------------
    | Grades, Essay Correction & Recalculation (Cbtnilai.php / FR-SC)
    |--------------------------------------------------------------------------
    */
    Route::prefix('grades')->name('grades.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        // Rute tetap wajib didaftarkan sebelum /{scheduleId}, dan scheduleId
        // dibatasi angka supaya segmen seperti "rekap" tidak pernah dibaca sebagai id.
        Route::get('/rekap/export', [ExamGradeController::class, 'exportRekap'])->name('rekap_export');
        Route::get('/{scheduleId}', [ExamGradeController::class, 'index'])->whereNumber('scheduleId')->name('index');
        Route::get('/attempts/{attemptId}/answers', [ExamGradeController::class, 'showStudentAnswers'])->whereNumber('attemptId')->name('student_answers');
        Route::post('/answers/{answerId}/koreksi-esai', [ExamGradeController::class, 'koreksiEsai'])->whereNumber('answerId')->name('koreksi_esai');
        Route::post('/answers/{answerId}/koreksi-jawaban', [ExamGradeController::class, 'koreksiJawaban'])->whereNumber('answerId')->name('koreksi_jawaban');
        Route::post('/{scheduleId}/recalculate', [ExamGradeController::class, 'recalculateSchedule'])->whereNumber('scheduleId')->name('recalculate');
        Route::get('/{scheduleId}/export-csv', [ExamGradeController::class, 'exportCsv'])->whereNumber('scheduleId')->name('export_csv');

        // Penilaian esai berbantuan AI (FR-SC-05 / FR-SC-06)
        Route::post('/answers/{answerId}/ai-grade', [AiGradingController::class, 'grade'])->name('ai_grade');
        Route::post('/answers/{answerId}/ai-accept', [AiGradingController::class, 'accept'])->name('ai_accept');
        Route::get('/answers/{answerId}/ai-history', [AiGradingController::class, 'history'])->name('ai_history');

        // Batch pengaturan nilai (port CI4 Cbtnilai::simpanNilaiInput, save_katrol, mark_all) — FR-G8
        Route::post('/{scheduleId}/batch-score', [ExamGradeController::class, 'batchScore'])->whereNumber('scheduleId')->name('batch_score');
        Route::post('/{scheduleId}/batch-violations', [ExamGradeController::class, 'batchViolations'])->whereNumber('scheduleId')->name('batch_violations');
        Route::post('/{scheduleId}/batch-mark', [ExamGradeController::class, 'batchMark'])->whereNumber('scheduleId')->name('batch_mark');
        Route::post('/{scheduleId}/katrol', [ExamGradeController::class, 'katrol'])->whereNumber('scheduleId')->name('katrol');
    });

    /*
    |--------------------------------------------------------------------------
    | Modul Ajar / RPM Terpadu (Bagian III)
    |--------------------------------------------------------------------------
    */
    Route::prefix('modul-ajar')->name('guru.modul_ajar.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [ModulAjarController::class, 'index'])->name('index');
        Route::get('/generator', [ModulAjarController::class, 'generator'])->name('generator');
        Route::post('/', [ModulAjarController::class, 'store'])->name('store');
        Route::get('/master', [ModulMasterController::class, 'index'])->name('master.index');
        Route::post('/master/sekolah', [ModulMasterController::class, 'updateSekolah'])->name('master.sekolah');
        Route::post('/master/referensi', [ModulMasterController::class, 'storeReferensi'])->name('master.referensi.store');
        Route::post('/master/referensi/{referensi}/verify', [ModulMasterController::class, 'verifyReferensi'])->name('master.referensi.verify');
        Route::get('/rekap-pengesahan', [ModulMasterController::class, 'rekapPengesahan'])->name('rekap_pengesahan');
        Route::get('/{modul}', [ModulAjarController::class, 'show'])->name('show');
        Route::delete('/{modul}', [ModulAjarController::class, 'destroy'])->name('destroy');
        Route::post('/{modul}/rencana-alokasi', [ModulAjarController::class, 'rencanaAlokasi'])->name('rencana_alokasi');
        Route::post('/{modul}/rekomendasi-model', [ModulAjarController::class, 'rekomendasiModel'])->name('rekomendasi_model');
        Route::post('/{modul}/ganti-model', [ModulAjarController::class, 'gantiModel'])->name('ganti_model');
        Route::get('/{modul}/status', [ModulAjarController::class, 'status'])->name('status');
        Route::get('/{modul}/canvas', [ModulAjarController::class, 'canvas'])->name('canvas');
        Route::post('/{modul}/generate', [ModulAjarController::class, 'generate'])->name('generate')->middleware('throttle:6,1');
        Route::put('/kegiatan/{kegiatan}', [ModulAjarController::class, 'updateKegiatan'])->name('kegiatan.update');
        Route::post('/kegiatan/{kegiatan}/generate-ai', [ModulAjarController::class, 'generateKegiatanAi'])->name('kegiatan.generate_ai')->middleware('throttle:15,1');
        Route::get('/{modul}/validasi', [ModulAjarController::class, 'validasi'])->name('validasi');
        Route::post('/{modul}/finalisasi', [ModulAjarController::class, 'finalisasi'])->name('finalisasi');
        Route::post('/{modul}/cetak', [ModulAjarController::class, 'cetak'])->name('cetak');
        Route::post('/{modul}/revisi', [ModulAjarController::class, 'revisi'])->name('revisi');
        Route::post('/{modul}/pengesahan/scan', [ModulAjarController::class, 'unggahScan'])->name('pengesahan.scan');
        Route::get('/{modul}/export/docx', [ModulAjarController::class, 'exportDocx'])->name('export_docx');
        Route::get('/{modul}/export/pdf', [ModulAjarController::class, 'exportPdf'])->name('export_pdf');
        Route::post('/{modul}/rakit-asesmen', [ModulAjarController::class, 'rakitAsesmen'])->name('rakit_asesmen');
        Route::get('/{modul}/remedial-cbt', [ModulAjarController::class, 'analisisRemedialCbt'])->name('remedial_cbt');
        Route::post('/indikator/generate/{tp}', [ModulAjarController::class, 'generateIndikatorTp'])->name('indikator.generate')->middleware('throttle:10,1');
        Route::post('/indikator/{indikator}/approve', [ModulAjarController::class, 'approveIndikator'])->name('indikator.approve');
        Route::post('/kartu-item/{item}/telaah-ai', [ModulAjarController::class, 'telaahKartuItem'])->name('kartu_item.telaah_ai')->middleware('throttle:10,1');
        Route::get('/ketercapaian-tp/{schedule}', [ModulAjarController::class, 'ketercapaianTp'])->name('ketercapaian_tp');
    });

    /*
    |--------------------------------------------------------------------------
    | Sebaran Materi & Rincian Pekan Efektif (RPE / Promes)
    |--------------------------------------------------------------------------
    */
    Route::prefix('sebaran')->name('guru.sebaran.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [SebaranMateriController::class, 'index'])->name('index');
        Route::post('/', [SebaranMateriController::class, 'store'])->name('store')->middleware('throttle:10,1');
        Route::get('/preflight', [SebaranMateriController::class, 'preflight'])->name('preflight');
        Route::get('/{sebaran}', [SebaranMateriController::class, 'show'])->name('show');
        Route::put('/{sebaran}', [SebaranMateriController::class, 'update'])->name('update')->middleware('throttle:30,1');
        Route::post('/{sebaran}/duplicate', [SebaranMateriController::class, 'duplicate'])->name('duplicate');
        Route::post('/{sebaran}/regenerate', [SebaranMateriController::class, 'regenerate'])->name('regenerate')->middleware('throttle:6,1');
        Route::get('/{sebaran}/versi', [SebaranMateriController::class, 'versi'])->name('versi');
        Route::post('/{sebaran}/versi/{versi}/pulihkan', [SebaranMateriController::class, 'pulihkanVersi'])
            ->whereNumber('versi')->name('versi_pulihkan')->middleware('throttle:20,1');
        Route::delete('/{sebaran}', [SebaranMateriController::class, 'destroy'])->name('destroy');
        Route::get('/{sebaran}/export/word', [SebaranMateriController::class, 'exportWord'])->name('export_word');
        Route::get('/{sebaran}/export/pdf', [SebaranMateriController::class, 'exportPdf'])->name('export_pdf');
    });

    /*
    |--------------------------------------------------------------------------
    | Alur Tujuan Pembelajaran (ATP) Terdedikasi
    |--------------------------------------------------------------------------
    */
    Route::get('atp', [AtpPageController::class, 'index'])
        ->name('guru.atp.index')
        ->middleware(['auth', 'cbt.role:admin,guru,panitia']);

    /*
    |--------------------------------------------------------------------------
    | Alur Kurikulum: CP → TP → ATP → Sebaran Materi per mapel/kelas/tahun/semester
    |--------------------------------------------------------------------------
    */
    Route::prefix('kurikulum')->name('guru.kurikulum.')->middleware(['auth', 'cbt.role:admin,guru,panitia'])->group(function () {
        Route::get('/', [KurikulumPipelineController::class, 'index'])->name('index');
        Route::post('/studio/generate-tp', [KurikulumPipelineController::class, 'studioGenerateTp'])->name('studio.generate_tp')->middleware('throttle:10,1');
        Route::post('/studio/simpan-tp', [KurikulumPipelineController::class, 'studioSimpanTp'])->name('studio.simpan_tp')->middleware('throttle:20,1');
        Route::post('/studio/susun-atp', [KurikulumPipelineController::class, 'studioSusunAtp'])->name('studio.susun_atp')->middleware('throttle:10,1');
        Route::post('/studio/generate-kktp', [KurikulumPipelineController::class, 'studioGenerateKktp'])->name('studio.generate_kktp')->middleware('throttle:10,1');
        Route::post('/studio/simpan-kktp', [KurikulumPipelineController::class, 'studioSimpanKktp'])->name('studio.simpan_kktp')->middleware('throttle:20,1');
        Route::post('/studio/generate-pengalaman', [KurikulumPipelineController::class, 'studioGeneratePengalaman'])->name('studio.generate_pengalaman')->middleware('throttle:10,1');
        Route::post('/studio/simpan-pengalaman', [KurikulumPipelineController::class, 'studioSimpanPengalaman'])->name('studio.simpan_pengalaman')->middleware('throttle:20,1');
        Route::post('/studio/generate-sebaran', [KurikulumPipelineController::class, 'studioGenerateSebaran'])->name('studio.generate_sebaran')->middleware('throttle:10,1');
        Route::post('/studio/generate-modul', [KurikulumPipelineController::class, 'studioGenerateModul'])->name('studio.generate_modul')->middleware('throttle:6,1');
        Route::match(['get', 'post'], '/studio/export-excel', [KurikulumPipelineController::class, 'studioExportExcel'])->name('studio.export_excel');
    });

    /*
    |--------------------------------------------------------------------------
    | Backward Compatibility Aliases for Legacy Clients (Transitional)
    |--------------------------------------------------------------------------
    | Alias ini memanggil StudentExamController, jadi perannya sama dengan rute
    | delivery di atas: hanya siswa. Tanpa cbt.role, guru atau panitia yang tahu
    | URL-nya bisa mengirim jawaban atas nama attempt siswa (IDOR) selama
    | penjaga kepemilikan di controller belum pernah diuji lewat jalur ini.
    */
    Route::middleware(['auth', 'cbt.single_session', 'cbt.role:siswa'])->group(function () {
        Route::post('/validasi', [StudentExamController::class, 'start']);
        Route::post('/save_jawaban', [StudentExamController::class, 'saveAnswer']);
        Route::post('/toggle_ragu', [StudentExamController::class, 'toggleRagu']);
        Route::post('/selesai_ujian', function (Request $request, StudentExamController $controller, SelesaiUjianAction $action) {
            return $controller->finish($request, (int) $request->input('id_cbt_siswa', $request->input('attempt_id')), $action);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Manajemen Dokumen (Import & Export)
    |--------------------------------------------------------------------------
    */
    Route::prefix('documents')->name('documents.')->middleware(['web'])->group(function () {
        Route::get('/', [App\Http\Controllers\Document\DocumentController::class, 'index'])->name('index');
        Route::post('/import', [App\Http\Controllers\Document\DocumentController::class, 'import'])->name('import');
        Route::post('/export', [App\Http\Controllers\Document\DocumentController::class, 'export'])->name('export');
        Route::get('/export/{export}/download', [App\Http\Controllers\Document\DocumentController::class, 'download'])->name('download');
        Route::get('/import/{import}', [App\Http\Controllers\Document\DocumentController::class, 'showImport'])->name('import_detail');
        Route::get('/templates/download/{template}', [App\Http\Controllers\Document\DocumentController::class, 'downloadTemplate'])->name('templates.download');
        Route::post('/templates/upload', [App\Http\Controllers\Document\DocumentController::class, 'uploadTemplate'])->name('templates.upload');
        Route::post('/templates/generate', [App\Http\Controllers\Document\DocumentController::class, 'generateFromTemplate'])->name('templates.generate');
        // Download import format templates (CSV/Excel)
        Route::get('/templates/import/{module}', [App\Http\Controllers\Document\DocumentController::class, 'downloadImportTemplate'])->name('templates.import');
    });
});
