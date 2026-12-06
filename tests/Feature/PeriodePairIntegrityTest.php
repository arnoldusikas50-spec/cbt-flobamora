<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\Classroom;
use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\Praktik;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\NilaiGuruService;
use App\Services\TujuanGuruService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/*
 | Pasangan tahun–semester adalah satu aturan, bukan sepuluh salinan.
 | Sebelum ronde ini hanya duplikasi kartu soal yang memeriksanya; jalur lain menulis
 | dua kolom itu berdampingan tanpa pemeriksaan, sebagian setelah jatuh-balik dari
 | pengaturan aplikasi atau baris yang sedang diubah. Kolom periode nullable dan
 | (di ledger/TP) tanpa FK, jadi database tidak akan menolak pasangan silang.
 */

function ppriUser(string $username, string $role): User
{
    return User::create([
        'name' => ucfirst($username),
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function ppriJadwalPayload(array $attrs = []): array
{
    return array_merge([
        'question_bank_id' => QuestionBank::query()->orderBy('id')->value('id'),
        'title' => 'Asesmen Paar Periode',
        'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i:s'),
        'end_time' => Carbon::now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
        'duration_minutes' => 90,
    ], $attrs);
}

function ppriKartu(array $attrs = []): Kartusoal
{
    return Kartusoal::create(array_merge([
        'judul' => 'Kisi-Kisi Pasangan Periode',
        'created_by' => User::query()->orderBy('id')->value('id'),
        'updated_by' => User::query()->orderBy('id')->value('id'),
        'status' => 'draft',
        'level' => '10',
    ], $attrs));
}

/** Jalur yang memvalidasi semester lewat aturan exists; kunci = berkas, nilai = token penjaga pasangan. */
function ppriJalur(): array
{
    return [
        'app/Http/Controllers/AppSettingController.php' => 'new PeriodeSelaras',
        'app/Http/Controllers/KartusoalController.php' => 'selarasDenganTahun',
        'app/Http/Controllers/QuestionBankController.php' => "new PeriodeSelaras('bank.academic_year_id')",
        'app/Http/Requests/Exam/StoreExamScheduleRequest.php' => 'new PeriodeSelaras',
        'app/Http/Requests/Praktik/StorePraktikRequest.php' => 'new PeriodeSelaras',
        'app/Http/Requests/Praktik/UpdatePraktikRequest.php' => 'new PeriodeSelaras',
        'app/Http/Requests/QuestionBank/StoreKartusoalRequest.php' => 'new PeriodeSelaras',
        'app/Http/Requests/QuestionBank/StoreQuestionBankRequest.php' => 'new PeriodeSelaras',
    ];
}

beforeEach(function () {
    Cache::clear();

    $this->admin = ppriUser('pasanganadmin', 'admin');
    $this->guru = ppriUser('pasanganguru', 'guru');

    $this->teacher = Teacher::create([
        'user_id' => $this->guru->id,
        'nip' => '197001012000011001',
        'name' => 'Guru Pasangan',
        'email' => 'pasanganguru@sekolah.sch.id',
    ]);

    $this->mapel = Subject::create(['code' => 'PSG', 'name' => 'Mapel Pasangan']);

    // Guru hanya boleh menulis TP untuk mapel yang diampukan.
    $this->teacher->update(['assignments' => [
        'mapel_kelas' => [
            ['id_mapel' => $this->mapel->id, 'nama_mapel' => $this->mapel->name, 'kelas' => [], 'kelas_id' => []],
        ],
        'ekstra_kelas' => [],
    ]]);

    $this->kelas = Classroom::create(['name' => 'X-PSG', 'level' => '10']);

    $this->tahun = AcademicYear::create(['year' => '2026/2027', 'name' => 'TA Aktif', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $this->tahunLain = AcademicYear::create(['year' => '2025/2026', 'name' => 'TA Lampau', 'is_active' => false]);
    $this->semesterLain = AcademicSemester::create([
        'academic_year_id' => $this->tahunLain->id,
        'semester' => 'ganjil',
        'is_active' => false,
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'PSG-01',
        'name' => 'Bank Pasangan',
        'is_active' => true,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $this->actingAs($this->admin);
});

/* ------------------------------------------------------------------
 | Satu sumber aturan
 ------------------------------------------------------------------ */

test('pasangan selaras diterima dan pasangan silang ditolak oleh satu pembantu', function () {
    expect(AcademicSemester::selarasDenganTahun($this->tahun->id, $this->semester->id))->toBeTrue()
        ->and(AcademicSemester::selarasDenganTahun($this->tahun->id, $this->semesterLain->id))->toBeFalse()
        ->and(AcademicSemester::selarasDenganTahun($this->tahunLain->id, $this->semester->id))->toBeFalse();
});

test('sebelah kolom kosong berarti belum dipilih, bukan pasangan yang bertentangan', function () {
    expect(AcademicSemester::selarasDenganTahun(null, $this->semester->id))->toBeTrue()
        ->and(AcademicSemester::selarasDenganTahun($this->tahun->id, null))->toBeTrue()
        ->and(AcademicSemester::selarasDenganTahun(0, 0))->toBeTrue()
        ->and(AcademicSemester::selarasDenganTahun('', ''))->toBeTrue();
});

test('tahun pemilik semester dibaca dari FK, termasuk untuk id yang tidak ada', function () {
    expect(AcademicSemester::tahunDariSemester($this->semesterLain->id))->toBe($this->tahunLain->id)
        ->and(AcademicSemester::tahunDariSemester(0))->toBeNull()
        ->and(AcademicSemester::tahunDariSemester(999999))->toBeNull()
        ->and(AcademicSemester::selarasDenganTahun($this->tahun->id, 999999))->toBeFalse();
});

test('periode aktif mengikuti tahun pemilik semester aktif, bukan bendera tahun yang menyimpang', function () {
    // Keadaan rusak yang bisa dihasilkan layar pengaturan sebelum ronde ini.
    $this->semesterLain->update(['is_active' => true]);
    $this->semester->update(['is_active' => false]);

    expect(AcademicYear::query()->where('is_active', true)->value('id'))->toBe($this->tahun->id)
        ->and(AcademicSemester::periodeAktif())->toBe(['tahun' => $this->tahunLain->id, 'semester' => $this->semesterLain->id])
        ->and((new NilaiGuruService)->periode())->toBe(AcademicSemester::periodeAktif())
        ->and((new TujuanGuruService)->periode())->toBe(AcademicSemester::periodeAktif());
});

test('tanpa semester aktif tahun aktif tetap terbaca dan periode kosong bernilai nol', function () {
    expect(AcademicSemester::periodeAktif())->toBe(['tahun' => $this->tahun->id, 'semester' => $this->semester->id]);

    AcademicSemester::query()->update(['is_active' => false]);
    expect(AcademicSemester::periodeAktif())->toBe(['tahun' => $this->tahun->id, 'semester' => 0]);

    AcademicYear::query()->update(['is_active' => false]);
    expect(AcademicSemester::periodeAktif())->toBe(['tahun' => 0, 'semester' => 0]);
});

/* ------------------------------------------------------------------
 | Jalur tulis lintas modul: pasangan silang ditolak
 ------------------------------------------------------------------ */

test('kartu soal baru menolak pasangan tahun dan semester yang bersilangan', function () {
    $this->postJson(route('cbt.kartu_soal.store'), [
        'judul' => 'Kartu Silang',
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['academic_semester_id'])
        ->assertJsonPath('errors.academic_semester_id.0', AcademicSemester::PESAN_TIDAK_SELARAS);

    expect(Kartusoal::where('judul', 'Kartu Silang')->exists())->toBeFalse();
});

test('kartu soal baru memeriksa pasangan setelah jatuh-balik dari pengaturan aplikasi', function () {
    // Hanya semester dikirim; tahun diambil dari pengaturan, jadi aturan harus melihat
    // nilai efektif yang benar-benar ditulis controller, bukan payload mentah.
    AppSetting::instance()->update([
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $this->postJson(route('cbt.kartu_soal.store'), [
        'judul' => 'Kartu Jatuh Balik',
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect(Kartusoal::where('judul', 'Kartu Jatuh Balik')->exists())->toBeFalse();
});

test('kartu soal hanya menerima pasangan yang benar-benar satu tahun', function () {
    $this->postJson(route('cbt.kartu_soal.store'), [
        'judul' => 'Kartu Selaras',
        'academic_year_id' => $this->tahunLain->id,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(201);

    $kartu = Kartusoal::where('judul', 'Kartu Selaras')->firstOrFail();
    expect((int) $kartu->academic_year_id)->toBe($this->tahunLain->id)
        ->and((int) $kartu->academic_semester_id)->toBe($this->semesterLain->id);
});

test('ubah kartu soal menolak tahun baru yang tidak memiliki semester tersimpan', function () {
    $kartu = ppriKartu([
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $this->putJson(route('cbt.kartu_soal.update', $kartu->id), [
        'judul' => $kartu->judul,
        'academic_year_id' => $this->tahunLain->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect((int) $kartu->fresh()->academic_year_id)->toBe($this->tahun->id);
});

test('duplikasi kartu soal tetap menolak pasangan silang dengan kalimat yang sama', function () {
    $kartu = ppriKartu(['subject_id' => $this->mapel->id]);

    $this->postJson(route('cbt.kartu_soal.duplicate', $kartu->id), [
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)
        ->assertJsonPath('message', AcademicSemester::PESAN_TIDAK_SELARAS);
});

test('bank soal baru menolak pasangan silang', function () {
    $this->postJson(route('cbt.question_banks.store'), [
        'code' => 'PSG-SILANG',
        'name' => 'Bank Silang',
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect(QuestionBank::where('code', 'PSG-SILANG')->exists())->toBeFalse();
});

test('ubah bank soal memeriksa semester terhadap tahun yang sudah tersimpan', function () {
    $this->putJson(route('cbt.question_banks.update', $this->bank->id), [
        'code' => $this->bank->code,
        'name' => $this->bank->name,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect((int) $this->bank->fresh()->academic_semester_id)->toBe($this->semester->id);
});

test('restore backup menolak pasangan periode silang pada header berkas', function () {
    $this->postJson(route('cbt.question_banks.restore_backup'), [
        'bank' => [
            'code' => 'PSG-RST',
            'name' => 'Bank Pulih Silang',
            'academic_year_id' => $this->tahun->id,
            'academic_semester_id' => $this->semesterLain->id,
        ],
        'questions' => [],
    ])->assertStatus(422)->assertJsonValidationErrors(['bank.academic_semester_id']);

    expect(QuestionBank::where('code', 'PSG-RST')->exists())->toBeFalse();
});

test('jadwal ujian baru menolak pasangan silang', function () {
    $this->postJson(route('cbt.schedules.store'), ppriJadwalPayload([
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semesterLain->id,
    ]))->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect(ExamSchedule::query()->count())->toBe(0);
});

test('ubah jadwal ujian memeriksa tahun baru terhadap semester tersimpan', function () {
    $jadwal = ExamSchedule::create(ppriJadwalPayload([
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]));

    $this->putJson(route('cbt.schedules.update', $jadwal->id), ppriJadwalPayload([
        'academic_year_id' => $this->tahunLain->id,
    ]))->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect((int) $jadwal->fresh()->academic_year_id)->toBe($this->tahun->id);
});

test('ujian praktik baru menolak pasangan silang', function () {
    $this->postJson(route('cbt.praktik.store'), [
        'judul' => 'Praktik Silang',
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect(Praktik::where('judul', 'Praktik Silang')->exists())->toBeFalse();
});

test('ubah ujian praktik memeriksa semester baru terhadap tahun tersimpan', function () {
    $praktik = Praktik::create([
        'judul' => 'Praktik Ubah',
        'mapel_id' => $this->mapel->id,
        'kelas_id' => $this->kelas->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'status' => 'draft',
        'created_by' => $this->admin->id,
        'updated_by' => $this->admin->id,
    ]);

    $this->putJson(route('cbt.praktik.update', $praktik->id), [
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertStatus(422)->assertJsonValidationErrors(['academic_semester_id']);

    expect((int) $praktik->fresh()->academic_semester_id)->toBe($this->semester->id);
});

/* ------------------------------------------------------------------
 | Akar periode aktif tidak boleh menjadi sumber pasangan silang
 ------------------------------------------------------------------ */

test('pengaturan aplikasi menolak semester yang bukan milik tahun tersimpan', function () {
    AppSetting::instance()->update([
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
    ]);

    $this->from(route('cbt.admin.setting.index'))
        ->post(route('cbt.admin.setting.update'), [
            'app_name' => 'CBT Sekolah',
            'school_name' => 'SMA Pasangan',
            'academic_semester_id' => $this->semesterLain->id,
        ])->assertRedirect(route('cbt.admin.setting.index'))
        ->assertSessionHasErrors('academic_semester_id');

    expect((int) AppSetting::instance()->academic_semester_id)->toBe($this->semester->id);
});

test('memilih semester pada pengaturan mengaktifkan tahun pemiliknya, bukan tahun terpisah', function () {
    $this->post(route('cbt.admin.setting.update'), [
        'app_name' => 'CBT Sekolah',
        'school_name' => 'SMA Pasangan',
        'academic_year_id' => $this->tahunLain->id,
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertRedirect();

    $setting = AppSetting::instance();

    expect((int) $setting->academic_year_id)->toBe($this->tahunLain->id)
        ->and((int) $setting->academic_semester_id)->toBe($this->semesterLain->id)
        ->and(AcademicSemester::periodeAktif())->toBe(['tahun' => $this->tahunLain->id, 'semester' => $this->semesterLain->id])
        ->and(AcademicYear::query()->where('is_active', true)->count())->toBe(1)
        ->and(AcademicSemester::query()->where('is_active', true)->count())->toBe(1);
});

test('pengaturan yang hanya mengirim semester menyelaraskan kolom tahunnya sendiri', function () {
    $this->post(route('cbt.admin.setting.update'), [
        'app_name' => 'CBT Sekolah',
        'school_name' => 'SMA Pasangan',
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertRedirect();

    expect((int) AppSetting::instance()->academic_year_id)->toBe($this->tahunLain->id)
        ->and(AcademicSemester::periodeAktif()['tahun'])->toBe($this->tahunLain->id);
});

/* ------------------------------------------------------------------
 | Tujuan Pembelajaran: tahun diturunkan dari semester yang dipilih
 ------------------------------------------------------------------ */

test('TP baru memakai tahun pemilik semester pilihan, bukan tahun aktif', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'tingkat' => 10,
        'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca',
        'academic_semester_id' => $this->semesterLain->id,
    ])->assertOk()->assertJson(['success' => true]);

    $tp = CapaianPembelajaran::query()->orderByDesc('id')->firstOrFail();

    expect((int) $tp->academic_semester_id)->toBe($this->semesterLain->id)
        ->and((int) $tp->academic_year_id)->toBe($this->tahunLain->id)
        ->and(AcademicSemester::selarasDenganTahun($tp->academic_year_id, $tp->academic_semester_id))->toBeTrue();
});

test('TP tanpa pilihan semester tetap memakai periode aktif yang selaras', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.store'), [
        'mapel_id' => $this->mapel->id,
        'deskripsi' => 'Menyusun laporan hasil percobaan secara berkelompok',
    ])->assertOk();

    $tp = CapaianPembelajaran::query()->orderByDesc('id')->firstOrFail();

    expect((int) $tp->academic_year_id)->toBe($this->tahun->id)
        ->and((int) $tp->academic_semester_id)->toBe($this->semester->id);
});

test('TP batch memakai tahun pemilik semester pilihan untuk setiap baris', function () {
    // Kontrak `data` sama dengan test batch lain (GuruTujuanTest): semester dipilih
    // lewat kolom academic_semester_id baris (baris pertama menentukan lingkup batch),
    // dan tahunnya diturunkan dari pemilik semester itu — bukan dari periode aktif.
    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.batch'), [
        'data' => [
            ['mapel_id' => $this->mapel->id, 'academic_semester_id' => $this->semesterLain->id, 'deskripsi' => 'Menganalisis struktur teks eksplanasi yang dibaca', 'tingkat' => 10],
            ['mapel_id' => $this->mapel->id, 'academic_semester_id' => $this->semesterLain->id, 'deskripsi' => 'Menyusun laporan hasil percobaan secara berkelompok', 'tingkat' => 10],
        ],
    ])->assertOk();

    $baris = CapaianPembelajaran::query()->where('academic_semester_id', $this->semesterLain->id)->get();

    expect($baris)->toHaveCount(2)
        ->and($baris->pluck('academic_year_id')->map(fn ($v) => (int) $v)->unique()->values()->all())->toBe([$this->tahunLain->id]);
});

test('salin TP lintas tahun menulis tahun semester tujuan, bukan tahun baris asal', function () {
    CapaianPembelajaran::create([
        'teacher_id' => $this->teacher->id,
        'mapel_id' => $this->mapel->id,
        'academic_year_id' => $this->tahunLain->id,
        'academic_semester_id' => $this->semesterLain->id,
        'tingkat' => '10',
        'fase' => 'E',
        'kode' => '10.1',
        'deskripsi' => 'Rumusan lama dari tahun pelajaran yang berbeda',
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)->postJson(route('cbt.guru.tujuan.copy_from'), [
        'mapel_id' => $this->mapel->id,
        'semester_asal' => $this->semesterLain->id,
    ])->assertOk()->assertJson(['success' => true, 'copied' => 1]);

    $baru = CapaianPembelajaran::query()->where('academic_semester_id', $this->semester->id)->firstOrFail();

    expect((int) $baru->academic_year_id)->toBe($this->tahun->id)
        ->and(AcademicSemester::selarasDenganTahun($baru->academic_year_id, $baru->academic_semester_id))->toBeTrue();
});

/* ------------------------------------------------------------------
 | Hapus tahun membaca dua kolom periode pada setiap konsumen
 ------------------------------------------------------------------ */

test('hapus tahun ditolak oleh konsumen yang hanya menunjuk semesternya', function () {
    $this->bank->update(['academic_year_id' => null, 'academic_semester_id' => $this->semesterLain->id]);

    $this->from(route('cbt.admin.master.tahun.index'))
        ->delete(route('cbt.admin.master.tahun.destroy', $this->tahunLain->id))
        ->assertRedirect(route('cbt.admin.master.tahun.index'))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahunLain->id))->not->toBeNull()
        ->and((int) $this->bank->fresh()->academic_semester_id)->toBe($this->semesterLain->id);
});

test('hapus tahun ditolak oleh kartu soal dan ujian praktik pada periode itu', function (string $konsumen) {
    if ($konsumen === 'kartu') {
        ppriKartu(['academic_semester_id' => $this->semesterLain->id]);
    } else {
        Praktik::create([
            'judul' => 'Praktik Penahan',
            'mapel_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
            'academic_semester_id' => $this->semesterLain->id,
            'status' => 'draft',
            'created_by' => $this->admin->id,
            'updated_by' => $this->admin->id,
        ]);
    }

    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahunLain->id))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahunLain->id))->not->toBeNull()
        ->and(AcademicSemester::find($this->semesterLain->id))->not->toBeNull();
})->with(['kartu', 'praktik']);

test('hapus tahun ditolak oleh bank yang sudah di-soft-delete karena FK-nya masih hidup', function () {
    $this->bank->update(['academic_year_id' => null, 'academic_semester_id' => $this->semesterLain->id]);
    $this->bank->delete();

    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahunLain->id))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahunLain->id))->not->toBeNull();
});

test('hapus tahun ditolak bila pengaturan aplikasi masih menunjuk periode itu', function () {
    AppSetting::instance()->update([
        'academic_year_id' => $this->tahunLain->id,
        'academic_semester_id' => $this->semesterLain->id,
    ]);

    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahunLain->id))
        ->assertSessionHas('error');

    expect(AcademicYear::find($this->tahunLain->id))->not->toBeNull()
        ->and((int) AppSetting::instance()->academic_year_id)->toBe($this->tahunLain->id);
});

test('tahun tanpa konsumen tetap terhapus beserta semesternya', function () {
    $this->delete(route('cbt.admin.master.tahun.destroy', $this->tahunLain->id))
        ->assertSessionHas('success');

    expect(AcademicYear::find($this->tahunLain->id))->toBeNull()
        ->and(AcademicSemester::find($this->semesterLain->id))->toBeNull();
});

/* ------------------------------------------------------------------
 | Penjaga sumber: inventaris dua arah, satu kalimat, tanpa kelas bayangan
 ------------------------------------------------------------------ */

test('setiap jalur yang memvalidasi semester terdaftar dan menyebut penjaga pasangan', function () {
    $ditemukan = [];

    foreach (File::allFiles(app_path()) as $berkas) {
        if ($berkas->getExtension() !== 'php') {
            continue;
        }

        $rel = str_replace('\\', '/', substr($berkas->getPathname(), strlen(base_path()) + 1));

        if (str_contains($berkas->getContents(), 'exists:academic_semesters,id')) {
            $ditemukan[$rel] = $berkas->getContents();
        }
    }

    // TP hanya mengirim semester; tahunnya diturunkan AksiTujuan dari FK semester,
    // jadi tidak ada pasangan untuk divalidasi di permukaan HTTP TP. Sejak fase 3
    // validasi itu hidup di Form Request, bukan lagi di controller.
    $dikecualikan = [
        "app/Http/Requests/Kurikulum/ApplyAlutRequest.php",
        "app/Http/Requests/Kurikulum/GenerateTpRequest.php",
        "app/Http/Requests/Kurikulum/SimpanTujuanRequest.php",
    ];
    $jalur = ppriJalur();

    expect(array_keys($ditemukan))->toEqualCanonicalizing(array_merge(array_keys($jalur), $dikecualikan));

    foreach ($jalur as $rel => $token) {
        expect(str_contains($ditemukan[$rel], $token))->toBeTrue("{$rel} kehilangan penjaga pasangan ({$token}).");
    }

    foreach (['app/Actions/Tujuan/AksiTujuan.php', 'app/Actions/Tujuan/SalinTujuanAction.php'] as $rel) {
        expect(str_contains(File::get(base_path($rel)), 'tahunDariSemester'))->toBeTrue("{$rel} tidak lagi menurunkan tahun dari semester.");
    }
});

test('kalimat penolakan pasangan hanya hidup di satu tempat', function () {
    $pemilik = [];

    foreach (File::allFiles(app_path()) as $berkas) {
        if ($berkas->getExtension() === 'php' && str_contains($berkas->getContents(), 'Semester tidak termasuk tahun ajaran yang dipilih.')) {
            $pemilik[] = str_replace('\\', '/', substr($berkas->getPathname(), strlen(base_path()) + 1));
        }
    }

    expect($pemilik)->toBe(['app/Models/AcademicSemester.php']);
});

test('tidak ada dua berkas aplikasi yang mendeklarasikan kelas dengan nama sama', function () {
    // StorePraktikRequest pernah memuat salinan kelas UpdatePraktikRequest yang persis
    // sama: fatal "cannot declare class" bergantung urutan autoload, bukan pada kode.
    $deklarasi = [];

    foreach (File::allFiles(app_path()) as $berkas) {
        if ($berkas->getExtension() !== 'php') {
            continue;
        }

        $isi = $berkas->getContents();
        $namespace = preg_match('/^namespace\s+([^;]+);/m', $isi, $ns) === 1 ? trim($ns[1]) : '';

        if (preg_match_all('/^(?:final\s+|abstract\s+)?class\s+(\w+)/m', $isi, $cocok) > 0) {
            foreach ($cocok[1] as $kelas) {
                $deklarasi[$namespace.'\\'.$kelas][] = str_replace('\\', '/', substr($berkas->getPathname(), strlen(base_path()) + 1));
            }
        }
    }

    $bentrok = array_filter($deklarasi, fn ($berkas) => count($berkas) > 1);

    expect($bentrok)->toBe([]);
});
