<?php

use App\Models\Classroom;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * Kaskade pemilih peserta Kartu Peserta (port Cbtcetak::getKelas/getSiswaKelas/getSiswaRuang).
 *
 * Yang dijaga di sini adalah satu hal: tidak ada lagi dokumen resmi yang tercetak dari
 * `Student::limit(50)`. Setiap set peserta harus berasal dari penyaring yang tertulis di
 * URL, dan penyaring yang tidak dikenal harus menghasilkan kosong — bukan seluruh siswa.
 */

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Kaskade',
        'username' => 'adminkas',
        'email' => 'kaskade@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->actingAs($this->admin);

    $this->kelasA = Classroom::create(['level' => 12, 'name' => 'XII IPA 1']);
    $this->kelasB = Classroom::create(['level' => 11, 'name' => 'XI IPS 2']);
    $this->kelasKosong = Classroom::create(['level' => 10, 'name' => 'X Kosong']);

    $this->ruang1 = ExamRoom::create(['code' => 'R1', 'name' => 'Lab 1', 'capacity' => 20]);
    $this->ruang2 = ExamRoom::create(['code' => 'R2', 'name' => 'Lab 2', 'capacity' => 20]);
    $this->sesi1 = ExamSession::create(['code' => 'S1', 'name' => 'Sesi Pagi', 'start_time' => '07:30', 'end_time' => '09:00']);
    $this->sesi2 = ExamSession::create(['code' => 'S2', 'name' => 'Sesi Siang', 'start_time' => '13:00', 'end_time' => '14:30']);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-KAS-01',
        'name' => 'Bank Kaskade',
        'is_active' => true,
        'classrooms_scope' => [$this->kelasA->id],
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Ujian Kaskade',
        'start_time' => Carbon::now()->subMinutes(10),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 90,
        'status' => 'active',
    ]);

    $this->ana = kasSiswa('ANA WIBOWO', $this->kelasA->id, 'ana01', '1001', '0091001', 'P-001');
    $this->budi = kasSiswa('BUDI CAHYA', $this->kelasA->id, 'budi02', '1002', '0091002', 'P-002');
    $this->cici = kasSiswa('CICI HALIM', $this->kelasB->id, 'cici03', '1003', '0091003', 'P-003');

    kasAlokasi($this->ana, $this->ruang1, $this->sesi1, '01');
    kasAlokasi($this->cici, $this->ruang1, $this->sesi1, '02');
    // Budi punya dua alokasi; yang terakhir yang boleh ditampilkan pada kartu.
    kasAlokasi($this->budi, $this->ruang1, $this->sesi1, '03');
    kasAlokasi($this->budi, $this->ruang2, $this->sesi2, '11');
});

function kasSiswa(string $nama, int $kelasId, string $username, string $nis, string $nisn, string $nomor): Student
{
    $akun = User::create([
        'name' => $nama,
        'username' => $username,
        'email' => $username.'@siswa.sekolah.sch.id',
        'password' => bcrypt('rahasia-siswa'),
        'role' => 'siswa',
        'is_active' => true,
    ]);

    return Student::create([
        'user_id' => $akun->id,
        'classroom_id' => $kelasId,
        'name' => $nama,
        'nis' => $nis,
        'nisn' => $nisn,
        'participant_number' => $nomor,
    ]);
}

function kasAlokasi(Student $student, ExamRoom $ruang, ExamSession $sesi, string $meja): StudentExamAllocation
{
    return StudentExamAllocation::create([
        'student_id' => $student->id,
        'exam_room_id' => $ruang->id,
        'exam_session_id' => $sesi->id,
        'seat_number' => $meja,
    ]);
}

test('referensi kelas mematuhi cakupan bank soal jadwal', function () {
    $this->getJson(route('cbt.documents.referensi.kelas', ['scheduleId' => $this->schedule->id]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'XII IPA 1')
        ->assertJsonPath('data.0.students_count', 2);
});

test('referensi kelas tanpa jadwal tetap membuang kelas tanpa siswa', function () {
    $nama = $this->getJson(route('cbt.documents.referensi.kelas'))
        ->assertOk()
        ->json('data');

    expect(collect($nama)->pluck('name')->all())->toBe(['XI IPS 2', 'XII IPA 1']);
});

test('roster siswa per kelas memakai alokasi terbaru peserta', function () {
    $data = $this->getJson(route('cbt.documents.referensi.siswa', ['kelas_id' => $this->kelasA->id]))
        ->assertOk()
        ->json('data');

    expect(collect($data)->pluck('name')->all())->toBe(['ANA WIBOWO', 'BUDI CAHYA']);

    $budi = collect($data)->firstWhere('name', 'BUDI CAHYA');
    expect($budi)->toMatchArray([
        'participant_number' => 'P-002',
        'class_name' => 'XII IPA 1',
        'room_name' => 'Lab 2',
        'session_name' => 'Sesi Siang',
        'seat_number' => '11',
    ]);
});

test('roster siswa per ruang dan sesi hanya peserta yang benar-benar teralokasi di sana', function () {
    $this->getJson(route('cbt.documents.referensi.siswa', [
        'room_id' => $this->ruang1->id,
        'session_id' => $this->sesi1->id,
    ]))
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.name', 'ANA WIBOWO')
        ->assertJsonPath('data.1.name', 'BUDI CAHYA')
        ->assertJsonPath('data.2.name', 'CICI HALIM');

    $this->getJson(route('cbt.documents.referensi.siswa', [
        'room_id' => $this->ruang2->id,
        'session_id' => $this->sesi2->id,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'BUDI CAHYA');
});

test('roster siswa tanpa penyaring ditolak, bukan diisi seluruh siswa', function () {
    $this->getJson(route('cbt.documents.referensi.siswa'))
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Pilih kelas atau ruang & sesi terlebih dahulu.');
});

test('penyaring kelas atau ruang asing menghasilkan roster kosong', function () {
    foreach ([['kelas_id' => 9999], ['room_id' => 9999], ['session_id' => 9999]] as $filter) {
        $this->getJson(route('cbt.documents.referensi.siswa', $filter))
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
});

test('ruang dan sesi yang tidak berpasangan tidak memunculkan peserta', function () {
    // Budi hanya di Lab 2/Sesi Siang dan Lab 1/Sesi Pagi; pasangan silang ini tidak ada.
    $this->getJson(route('cbt.documents.referensi.siswa', [
        'room_id' => $this->ruang2->id,
        'session_id' => $this->sesi1->id,
    ]))
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('kartu peserta tercetak dari penyaring kelas beserta meja dan username', function () {
    $this->get(route('cbt.documents.kartu_peserta', ['kelas_id' => $this->kelasA->id]))
        ->assertOk()
        ->assertSee('ANA WIBOWO')
        ->assertSee('budi02')
        ->assertSee('Lab 2')
        ->assertSee('Sesi Siang')
        ->assertSee('strong>11</strong>', false)
        // Siswa di luar kelas tidak ikut masuk dokumen.
        ->assertDontSee('CICI HALIM')
        // CI4 mencetak password jelas; port ini tidak pernah melakukannya.
        ->assertDontSee('Password')
        ->assertDontSee('rahasia-siswa');
});

test('kartu peserta tercetak dari penyaring ruang dan sesi', function () {
    $this->get(route('cbt.documents.kartu_peserta', [
        'room_id' => $this->ruang2->id,
        'session_id' => $this->sesi2->id,
    ]))
        ->assertOk()
        ->assertSee('BUDI CAHYA')
        ->assertDontSee('ANA WIBOWO')
        ->assertDontSee('CICI HALIM');
});

test('kartu peserta menghormati daftar id peserta', function () {
    $this->get(route('cbt.documents.kartu_peserta', [
        'student_ids' => [$this->ana->id, $this->cici->id],
    ]))
        ->assertOk()
        ->assertSee('ANA WIBOWO')
        ->assertSee('CICI HALIM')
        ->assertDontSee('BUDI CAHYA');
});

test('kelas tanpa alokasi tetap dapat dicetak kartunya, tanpa ruang sesi dan meja', function () {
    // Di DB dev ada kelas yang siswanya belum pernah dialokasi; kartunya tetap dibutuhkan
    // untuk login CBT, jadi yang kosong hanya kolom penempatannya.
    $belum = Classroom::create(['level' => 12, 'name' => 'XII IPA 3']);
    kasSiswa('DARA BELUM ALOKASI', $belum->id, 'dara04', '1004', '0091004', 'P-004');

    $this->get(route('cbt.documents.kartu_peserta', ['kelas_id' => $belum->id]))
        ->assertOk()
        ->assertSee('DARA BELUM ALOKASI')
        ->assertSee('dara04')
        ->assertSee('Ruang / Sesi')
        ->assertDontSee('Lab 1')
        ->assertDontSee('Sesi Pagi');
});

test('kartu peserta tanpa penyaring tidak mencetak seorang pun', function () {
    $this->get(route('cbt.documents.kartu_peserta'))
        ->assertOk()
        ->assertSee('Pilih kelas atau ruang')
        ->assertSee(route('cbt.admin.cetak'), false)
        ->assertDontSee('ANA WIBOWO')
        ->assertDontSee('BUDI CAHYA')
        ->assertDontSee('CICI HALIM');
});

test('pusat cetak merakit URL kaskade dari nama rute', function () {
    $this->get(route('cbt.admin.cetak'))
        ->assertOk()
        ->assertSee('/cbt/documents/referensi/kelas?scheduleId=__JADWAL__', false)
        ->assertSee('/cbt/documents/referensi/siswa', false)
        // Butir kartu peserta harus benar-benar ditawarkan di hub, bukan hanya ada di meta.
        ->assertSee('Kartu Peserta Ujian')
        ->assertSee('/cbt/admin/cetak/kartu-peserta', false)
        // Roster tidak lagi ikut dimuat ke halaman hub.
        ->assertDontSee('ANA WIBOWO');
});

test('endpoint kaskade menutup akses tamu dan peran siswa', function () {
    // beforeEach sudah menyetakkan guard; tamu harus benar-benar tanpa sesi pengguna.
    $this->app['auth']->forgetGuards();

    foreach (['referensi.kelas', 'referensi.siswa', 'kartu_peserta'] as $rute) {
        $this->getJson(route('cbt.documents.'.$rute))
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    $siswa = User::where('username', 'ana01')->firstOrFail();
    $this->actingAs($siswa);

    foreach (['referensi.kelas', 'referensi.siswa', 'kartu_peserta'] as $rute) {
        $this->getJson(route('cbt.documents.'.$rute))
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }
});
