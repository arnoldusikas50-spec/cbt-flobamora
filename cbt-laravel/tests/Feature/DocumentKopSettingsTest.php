<?php

use App\Models\AppSetting;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File as FilePalsu;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/**
 * Paritas G12b/G23: kop surat dan penanda tangan dokumen cetak diambil dari
 * Pengaturan Aplikasi + penugasan pengawas. CI4 menyimpan kop pada tiga tabel
 * (cbt_kop_absensi/berita/kartu) yang halaman penyimpanannya hanya stub, sehingga
 * nama sekolah yang tercetak selama ini berasal dari parameter URL.
 */
beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Admin Kop',
        'username' => 'adminkop',
        'email' => 'kop@sekolah.sch.id',
        'password' => bcrypt('password123'),
        'role' => 'admin',
        'is_active' => true,
    ]);
    $this->actingAs($this->admin);

    AppSetting::instance()->update([
        'school_name' => 'SMA Harapan Bangsa',
        'npsn' => '1234567',
        'address' => 'Jl. Merdeka 1',
        'city' => 'Amfoang Timur',
        'headmaster_name' => 'Eni Adriana, S.Pd',
        'headmaster_nip' => '197904082008012028',
        'proctor_name' => 'Randy Pratama, S.Kom',
        'proctor_nip' => '198810052015041001',
    ]);

    $this->bank = QuestionBank::create([
        'code' => 'BANK-KOP-01',
        'name' => 'IPA Terpadu',
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Asesmen Sumatif',
        'start_time' => Carbon::now()->subMinutes(20),
        'end_time' => Carbon::now()->addHour(),
        'duration_minutes' => 90,
        'status' => 'active',
    ]);

    $this->room = ExamRoom::create(['code' => 'R10', 'name' => 'Ruan Lab 3', 'capacity' => 20]);
    $this->session = ExamSession::create([
        'code' => 'SP1',
        'name' => 'Sesi Pagi',
        'start_time' => '07:30',
        'end_time' => '09:00',
    ]);

    $this->student = Student::create([
        'nis' => '6001',
        'participant_number' => 'PESERTA-K-01',
        'name' => 'Nadia Putri',
    ]);

    StudentExamAllocation::create([
        'student_id' => $this->student->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'seat_number' => 4,
    ]);
});

function kopGuru(array $override = []): Teacher
{
    return Teacher::create(array_merge([
        'nip' => '197902032005012005',
        'name' => 'Agus Salim, S.Pd.',
        'email' => 'agus-'.uniqid().'@sekolah.sch.id',
    ], $override));
}

test('kop dokumen resmi memakai identitas sekolah dari pengaturan dan mengabaikan parameter URL', function () {
    $response = $this->get(route('cbt.documents.daftar_hadir', [
        'scheduleId' => $this->schedule->id,
        'school_name' => 'SMA Palsu Dari URL',
        'npsn' => '0000000',
    ]));

    $response->assertStatus(200)
        ->assertSee('SMA Harapan Bangsa')
        ->assertSee('NPSN 1234567')
        ->assertSee('Jl. Merdeka 1')
        ->assertSee('DAFTAR HADIR PESERTA UJIAN')
        ->assertSee('Asesmen Sumatif')
        ->assertDontSee('SMA Palsu Dari URL');
});

test('kartu memakai kop ringkas tanpa baris alamat', function () {
    $this->get(route('cbt.documents.kartu_meja', ['scheduleId' => $this->schedule->id]))
        ->assertStatus(200)
        ->assertSee('SMA Harapan Bangsa')
        ->assertSee('NPSN 1234567')
        ->assertDontSee('Jl. Merdeka 1');
});

test('gambar kop hanya dirender bila berkasnya benar-benar ada', function () {
    $setting = AppSetting::instance();
    $relatif = 'uploads/settings/kop-uji-'.uniqid().'.png';
    $absolut = public_path($relatif);

    // Path tersimpan tetapi filenya belum ada: jangan render gambar rusak.
    $setting->update(['school_header' => $relatif]);
    $this->get(route('cbt.documents.daftar_hadir', ['scheduleId' => $this->schedule->id]))
        ->assertStatus(200)
        ->assertDontSee('Kop sekolah')
        ->assertSee('SMA Harapan Bangsa');

    File::makeDirectory(dirname($absolut), 0755, true, true);
    File::put($absolut, 'kop');

    try {
        $this->get(route('cbt.documents.daftar_hadir', ['scheduleId' => $this->schedule->id]))
            ->assertStatus(200)
            ->assertSee($relatif);
    } finally {
        File::delete($absolut);
        $setting->update(['school_header' => null]);
    }
});

test('kolom pengawas terisi dari penugasan ruang pada jadwal', function () {
    $guru = kopGuru();
    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->schedule->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'teacher_id' => $guru->id,
    ]);

    $this->get(route('cbt.documents.daftar_hadir', [
        'scheduleId' => $this->schedule->id,
        'room_id' => $this->room->id,
        'session_id' => $this->session->id,
    ]))
        ->assertStatus(200)
        ->assertSee('AGUS SALIM, S.PD.')
        ->assertSee('197902032005012005')
        ->assertDontSee('RANDY PRATAMA');
});

test('berita acara tanpa penugasan jatuh ke proktor pengaturan, dengan override tetap boleh', function () {
    $tanpaOverride = $this->get(route('cbt.documents.berita_acara', ['scheduleId' => $this->schedule->id]));
    $tanpaOverride->assertStatus(200)
        ->assertSee('Randy Pratama, S.Kom')
        ->assertSee('198810052015041001')
        ->assertSee('Eni Adriana, S.Pd')
        ->assertSee('Amfoang Timur');

    $this->get(route('cbt.documents.berita_acara', [
        'scheduleId' => $this->schedule->id,
        'proctor_name' => 'Drs. Supriyadi, M.Pd.',
        'supervisor_nip' => '197501012000031001',
    ]))
        ->assertStatus(200)
        ->assertSee('Drs. Supriyadi, M.Pd.')
        ->assertSee('197501012000031001')
        // Nama Kepala Sekolah tetap dari pengaturan, bukan ikut tertimpa.
        ->assertSee('Eni Adriana, S.Pd');
});

test('koordinator yang ditimpa lewat URL tidak membawa NIP proktor', function () {
    $this->get(route('cbt.documents.pakta_integritas', [
        'scheduleId' => $this->schedule->id,
        'koordinator_name' => 'Dra. Wahyuni, M.Pd.',
    ]))
        ->assertStatus(200)
        ->assertSee('Dra. Wahyuni, M.Pd.')
        ->assertDontSee('198810052015041001');

    $this->get(route('cbt.documents.peserta_ujian', ['scheduleId' => $this->schedule->id]))
        ->assertStatus(200)
        ->assertSee('Randy Pratama, S.Kom')
        ->assertSee('NIP. 198810052015041001');
});

test('pakta integritas memakai tanggal pelaksanaan, bukan tanggal browser', function () {
    $jadwalLampau = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Asesmen Susulan',
        'start_time' => Carbon::now()->subDays(3),
        'end_time' => Carbon::now()->subDays(3)->addHour(),
        'duration_minutes' => 90,
        'status' => 'completed',
    ]);

    $tanggal = $jadwalLampau->start_time->translatedFormat('d F Y');

    $this->get(route('cbt.documents.pakta_integritas', ['scheduleId' => $jadwalLampau->id]))
        ->assertStatus(200)
        ->assertSee('PAKTA INTEGRITAS PESERTA UJIAN')
        ->assertSee($tanggal)
        ->assertDontSee(Carbon::now()->translatedFormat('d F Y'));
});

test('kartu pengawas mencetak NIP penugasan tanpa kop dari URL', function () {
    $guru = kopGuru(['nip' => '198001012010011001', 'name' => 'Budi Otomo, M.Pd.']);
    ExamProctorAllocation::create([
        'exam_schedule_id' => $this->schedule->id,
        'exam_room_id' => $this->room->id,
        'exam_session_id' => $this->session->id,
        'teacher_id' => $guru->id,
    ]);

    $this->get(route('cbt.documents.kartu_pengawas', [
        'scheduleId' => $this->schedule->id,
        'school_name' => 'SMA Palsu',
    ]))
        ->assertStatus(200)
        ->assertSee('KARTU PENGAWAS RUANG')
        ->assertSee('BUDI OTOMO, M.PD.')
        ->assertSee('198001012010011001')
        ->assertSee('SMA Harapan Bangsa')
        ->assertDontSee('SMA Palsu');
});

test('pusat cetak merakit URL dokumen dari nama rute', function () {
    $this->get(route('cbt.admin.cetak'))
        ->assertStatus(200)
        ->assertSee('/cbt/documents/kartu-meja/__JADWAL__', false)
        ->assertSee('/cbt/documents/peserta-ujian/__JADWAL__', false)
        ->assertSee('/cbt/laporan/referensi/ruang-sesi/__JADWAL__', false)
        ->assertSee(route('cbt.admin.setting.index'), false)
        // Tidak ada lagi URL dokumen yang dirakit sebagai teks bebas.
        ->assertDontSee("'/cbt/documents/kartu-meja/' + selectedSchedule");
});

test('alias legacy halaman cetak tidak lagi melempar route tidak ditemukan', function () {
    foreach (['/cbtcetak', '/cbtcetak/kartumeja', '/cbtcetak/absenpeserta', '/cbtcetak/beritaacara',
        '/cbtcetak/pesertaujian', '/cbtcetak/paktaintegritas', '/cbtcetak/pengawas'] as $alamat) {
        $this->get($alamat)
            ->assertStatus(302)
            ->assertRedirect(route('cbt.admin.cetak'));
    }
});

test('unggah berkas pengaturan hanya menerima kolom berkas yang dikenal', function () {
    $this->postJson(route('cbt.admin.setting.upload'), [
        'field' => 'school_name',
        'file' => FilePalsu::create('kop.png', 2048),
    ])->assertStatus(422)->assertJsonValidationErrors('field');
});
