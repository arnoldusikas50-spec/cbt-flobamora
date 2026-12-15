<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\ExamAttempt;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function jadwalUser(string $username, string $role): User
{
    return User::create([
        'name' => ucfirst($role).' '.$username,
        'username' => $username,
        'email' => $username.'@sekolah.sch.id',
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function jadwalBank(): QuestionBank
{
    return QuestionBank::create([
        'code' => 'JDW-BNK-01',
        'name' => 'Bank Soal Jadwal',
        'is_active' => true,
    ]);
}

function jadwalPayload(QuestionBank $bank, array $attrs = []): array
{
    return array_merge([
        'question_bank_id' => $bank->id,
        'title' => 'Asesmen Sumatif Akhir Semester',
        'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i:s'),
        'end_time' => Carbon::now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
        'duration_minutes' => 90,
    ], $attrs);
}

beforeEach(function () {
    $this->admin = jadwalUser('jdwadmin', 'admin');
    $this->panitia = jadwalUser('jdwpanitia', 'panitia');
    $this->guru = jadwalUser('jdwguru', 'guru');
    $this->bank = jadwalBank();
});

test('halaman jadwal dapat diakses guru tetapi hanya baca', function () {
    ExamSchedule::create(jadwalPayload($this->bank, ['token' => 'JDW12345']));

    $response = $this->actingAs($this->guru)->get(route('cbt.admin.jadwal'));

    $response->assertOk()
        ->assertSee('Manajemen Jadwal Ujian')
        ->assertSee('Asesmen Sumatif Akhir Semester')
        ->assertSee('Jadwal Ujian')
        ->assertSee('Anda hanya dapat melihat jadwal')
        ->assertDontSee('btnBuatJadwal', false)
        // Penanda tombol Ubah/Hapus dulu sebuah kelas btn-* yang tidak pernah dipakai
        // CSS maupun JS; handler-nya @click milik Alpine. Jadi @click-nya yang dibaca.
        ->assertDontSee('@click="hapusJadwal(', false);
});

test('halaman jadwal menampilkan kendali kelola untuk admin dan panitia', function (string $role) {
    $jadwal = ExamSchedule::create(jadwalPayload($this->bank));

    $user = $role === 'admin' ? $this->admin : $this->panitia;

    $this->actingAs($user)
        ->get(route('cbt.admin.jadwal'))
        ->assertOk()
        ->assertSee('btnBuatJadwal', false)
        // Tautan Ubah dulu ditandai kelas btn-action-edit; penandanya kini href
        // ke route edit, yang justru lebih langsung membuktikan kendalinya hidup.
        ->assertSee('href="'.route('cbt.admin.jadwal.edit', ['id' => $jadwal->id]).'"', false)
        ->assertSee('title="Ubah jadwal"', false)
        ->assertSee('@click="hapusJadwal(', false);
})->with(['admin', 'panitia']);

test('perluasan jadwal terhubung ke sidebar dan route legacy', function () {
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.jadwal'))
        ->assertOk()
        ->assertSee('href="'.route('cbt.admin.jadwal').'"', false);

    $this->actingAs($this->admin)
        ->get('/cbtjadwal')
        ->assertRedirect(route('cbt.admin.jadwal'));
});

test('guru ditolak saat mengelola jadwal ujian', function () {
    $schedule = ExamSchedule::create(jadwalPayload($this->bank));

    $this->actingAs($this->guru)->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank))
        ->assertForbidden();

    $this->actingAs($this->guru)->putJson(route('cbt.schedules.update', ['id' => $schedule->id]), jadwalPayload($this->bank))
        ->assertForbidden();

    $this->actingAs($this->guru)->deleteJson(route('cbt.schedules.destroy', ['id' => $schedule->id]))
        ->assertForbidden();

    $this->actingAs($this->guru)->postJson(route('cbt.schedules.toggle_status', ['id' => $schedule->id]), ['status' => 'active'])
        ->assertForbidden();

    $this->actingAs($this->guru)->postJson(route('cbt.schedules.generate_token', ['id' => $schedule->id]))
        ->assertForbidden();
});

test('panitia dapat membuat jadwal dan membaca detailnya', function () {
    $this->actingAs($this->panitia)
        ->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank, ['status' => 'draft']))
        ->assertStatus(201);

    expect(ExamSchedule::where('title', 'Asesmen Sumatif Akhir Semester')->exists())->toBeTrue();
});

test('field periode, jam ke, dan kkm tersimpan saat membuat jadwal', function () {
    $year = AcademicYear::create(['year' => '2026/2027', 'name' => '2026/2027', 'is_active' => true]);
    $semester = AcademicSemester::create(['academic_year_id' => $year->id, 'semester' => 'Ganjil', 'is_active' => true]);
    $jenis = ExamType::create(['code' => 'ATS', 'name' => 'Asesmen Tengah Semester', 'is_active' => true]);

    $response = $this->actingAs($this->admin)->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank, [
        'exam_type_id' => $jenis->id,
        'academic_year_id' => $year->id,
        'academic_semester_id' => $semester->id,
        'jam_ke' => 3,
        'kkm' => 78.5,
        'status' => 'active',
        'remedial_max_attempts' => 2,
    ]));

    $response->assertStatus(201);

    $schedule = ExamSchedule::firstWhere('title', 'Asesmen Sumatif Akhir Semester');
    expect((int) $schedule->exam_type_id)->toBe($jenis->id)
        ->and((int) $schedule->academic_year_id)->toBe($year->id)
        ->and((int) $schedule->academic_semester_id)->toBe($semester->id)
        ->and($schedule->jam_ke)->toBe(3)
        ->and((float) $schedule->kkm)->toBe(78.5)
        ->and($schedule->status)->toBe('active')
        ->and($schedule->remedial_max_attempts)->toBe(2);

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.jadwal'))
        ->assertOk()
        ->assertSee('Asesmen Tengah Semester')
        ->assertSee('Jam ke-3');
});

test('validasi jadwal menolak waktu dan durasi yang tidak masuk akal', function () {
    $this->actingAs($this->admin)->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank, [
        'start_time' => Carbon::now()->addDay()->format('Y-m-d H:i:s'),
        'end_time' => Carbon::now()->format('Y-m-d H:i:s'),
    ]))->assertStatus(422)->assertJsonValidationErrors('end_time');

    $this->actingAs($this->admin)->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank, [
        'duration_minutes' => 600,
    ]))->assertStatus(422)->assertJsonValidationErrors('duration_minutes');

    $this->actingAs($this->admin)->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank, [
        'jam_ke' => 99,
        'kkm' => 400,
    ]))->assertStatus(422)
        ->assertJsonValidationErrors(['jam_ke', 'kkm']);

    expect(ExamSchedule::count())->toBe(0);
});

test('jadwal dapat diubah dan dihapus oleh admin', function () {
    $schedule = ExamSchedule::create(jadwalPayload($this->bank, ['status' => 'draft']));

    $this->actingAs($this->admin)->putJson(route('cbt.schedules.update', ['id' => $schedule->id]), jadwalPayload($this->bank, [
        'title' => 'Judul Jadwal Revisi',
        'jam_ke' => 5,
        'kkm' => 80,
        'status' => 'active',
    ]))->assertStatus(200)->assertJson(['success' => true]);

    $schedule->refresh();
    expect($schedule->title)->toBe('Judul Jadwal Revisi')
        ->and($schedule->jam_ke)->toBe(5)
        ->and($schedule->status)->toBe('active');

    $this->actingAs($this->admin)
        ->deleteJson(route('cbt.schedules.destroy', ['id' => $schedule->id]))
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    expect(ExamSchedule::count())->toBe(0)
        ->and(ExamSchedule::withTrashed()->find($schedule->id))->not->toBeNull();
});

test('jadwal dengan peserta aktif tidak dapat dihapus', function () {
    $schedule = ExamSchedule::create(jadwalPayload($this->bank, ['status' => 'active']));
    $student = Student::create([
        'nis' => '19222',
        'participant_number' => 'PES-19222',
        'name' => 'Siswa Sedang Ujian',
    ]);
    ExamAttempt::create([
        'exam_schedule_id' => $schedule->id,
        'student_id' => $student->id,
        'started_at' => Carbon::now()->subMinutes(10),
        'allocated_duration_minutes' => 90,
        'status' => 'in_progress',
    ]);

    $this->actingAs($this->admin)
        ->deleteJson(route('cbt.schedules.destroy', ['id' => $schedule->id]))
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    expect(ExamSchedule::find($schedule->id))->not->toBeNull();
});

test('saklar pemantauan pelanggaran tersimpan dan kunci otomatis ikut mati', function () {
    $this->actingAs($this->panitia)->postJson(route('cbt.schedules.store'), jadwalPayload($this->bank, [
        'monitor_pelanggaran' => true,
        'auto_block_violations' => true,
    ]))->assertStatus(201);

    $jadwal = ExamSchedule::firstWhere('title', 'Asesmen Sumatif Akhir Semester');

    expect($jadwal->monitor_pelanggaran)->toBeTrue()
        ->and($jadwal->auto_block_violations)->toBeTrue();

    // Pemantauan dimatikan -> kunci otomatis tidak boleh hidup sendiri.
    $this->actingAs($this->panitia)->putJson(
        route('cbt.schedules.update', ['id' => $jadwal->id]),
        jadwalPayload($this->bank, [
            'monitor_pelanggaran' => false,
            'auto_block_violations' => true,
        ])
    )->assertOk();

    $jadwal->refresh();

    expect($jadwal->monitor_pelanggaran)->toBeFalse()
        ->and($jadwal->auto_block_violations)->toBeFalse();

    // Teks bantuan saklar ada di form buat/ubah jadwal, bukan di daftar index.
    $this->actingAs($this->panitia)
        ->get(route('cbt.admin.jadwal.create'))
        ->assertOk()
        ->assertSee('Catat pelanggaran (tingkat ringan/sedang/berat)', false);
});

test('pemilih bank soal menandai bank yang sudah dijadwalkan', function () {
    $terjadwal = ExamSchedule::create(jadwalPayload($this->bank));
    $bebas = QuestionBank::create(['code' => 'JDW-BNK-02', 'name' => 'Bank Soal Bebas', 'is_active' => true]);
    // Bank yang namanya sama dengan kode harus dikirim dengan nama_beda:false
    // supaya pemilih tidak mencetak nama itu dua kali.
    $kembar = QuestionBank::create(['code' => 'JDW-BNK-03', 'name' => 'JDW-BNK-03', 'is_active' => true]);

    $this->actingAs($this->admin)
        ->get(route('cbt.admin.jadwal.create'))
        ->assertOk()
        // Jumlah jadwal per bank ikut dikirim ke pemilih supaya badge bisa tampil.
        ->assertSee('"scheduled_count":1', false)
        ->assertSee('"scheduled_count":0', false)
        ->assertSee('"nama_beda":false', false)
        ->assertSee('"nama_beda":true', false)
        ->assertSee('Sudah dijadwalkan', false)
        // Label lama mengulang kode sebagai nama: `KODE — KODE (Mapel)`.
        ->assertDontSee('${b.code} — ${b.name}', false);

    // Saat mengubah jadwal, bank milik jadwal itu sendiri tidak dihitung.
    $this->actingAs($this->admin)
        ->get(route('cbt.admin.jadwal.edit', ['id' => $terjadwal->id]))
        ->assertOk()
        ->assertDontSee('"scheduled_count":1', false);

    expect($bebas->examSchedules()->count())->toBe(0)
        ->and($kembar->labelTampil())->toBe('JDW-BNK-03');
});
