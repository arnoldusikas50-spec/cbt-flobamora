<?php

use App\Models\ExamAttempt;
use App\Models\ExamOfficialReport;
use App\Models\ExamProctorAllocation;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\StudentExamAllocation;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ExamReportService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/**
 * Arsip laporan pelaksanaan ujian — port CI4 app/Controllers/Laporan.php.
 * Uji: RBAC di rute, angka kehadiran dihitung server, verifikasi hanya admin/panitia.
 */
beforeEach(function () {
    $this->hari = Carbon::today()->toDateString();

    $this->bank = QuestionBank::create([
        'code' => 'LAP-1',
        'name' => 'Bank Laporan',
        'is_active' => true,
    ]);

    $this->schedule = ExamSchedule::create([
        'question_bank_id' => $this->bank->id,
        'title' => 'Asesmen Harian',
        'start_time' => Carbon::today()->addHours(8),
        'end_time' => Carbon::today()->addHours(10),
        'duration_minutes' => 90,
        'token' => 'TOKENRAHASIA1',
        'status' => 'active',
    ]);

    $this->ruang = ExamRoom::create(['code' => 'LR1', 'name' => 'Lab Laporan', 'capacity' => 20]);
    $this->sesi = ExamSession::create(['code' => 'LS1', 'name' => 'Sesi Laporan', 'start_time' => '08:00:00', 'end_time' => '10:00:00']);

    $this->ruangDua = ExamRoom::create(['code' => 'LR2', 'name' => 'Lab Lain', 'capacity' => 20]);

    $this->anda = repSeat('ANDA PERTAMA');
    $this->budi = repSeat('BUDI KEDUA');
    $this->cici = repSeat('CICI KETIGA');

    $this->pengawas = repUser('pgwlap', 'pengawas', 'Pengawas Ruang');
    $this->pengawasLain = repUser('pgwlap2', 'pengawas', 'Pengawas Lain');
    $this->panitia = repUser('ptmlap', 'panitia', 'Panitia Arsip');
    $this->admin = repUser('admlap', 'admin', 'Admin Arsip');
    $this->guru = repUser('gurulap', 'guru', 'Guru Biasa');

    // Berita Acara hanya bisa diisi pengawas yang ditugaskan (ProctorScope) —
    // scope-nya ditautkan lewat record Teacher, sama seperti monitor ujian.
    foreach ([$this->pengawas, $this->pengawasLain] as $pgw) {
        $teacher = Teacher::create([
            'user_id' => $pgw->id,
            'nip' => 'NIP-'.Str::random(6),
            'name' => $pgw->name,
        ]);

        ExamProctorAllocation::create([
            'exam_schedule_id' => $this->schedule->id,
            'exam_room_id' => $this->ruang->id,
            'exam_session_id' => $this->sesi->id,
            'teacher_id' => $teacher->id,
        ]);
    }
});

// ── akses & visibilitas ───────────────────────────────────────────────────────

test('tamu dan siswa ditolak di seluruh rute arsip laporan', function () {
    $this->get(route('cbt.laporan.index'))->assertRedirect();
    $this->post(route('cbt.laporan.upload'), ['judul' => 'x'])->assertRedirect();

    $siswa = repUser('siswalap', 'siswa', 'Siswa Lima');
    $this->actingAs($siswa)->get(route('cbt.laporan.index'))->assertForbidden();
});

test('pengawas hanya melihat laporan miliknya sendiri', function () {
    repReport($this->pengawas, 'Laporan Milik Pengawas');
    repReport($this->pengawasLain, 'Laporan Milik Pengawas Lain');

    $this->actingAs($this->pengawas)
        ->get(route('cbt.laporan.index'))
        ->assertOk()
        ->assertSee('Laporan Milik Pengawas', false)
        ->assertDontSee('Laporan Milik Pengawas Lain', false);

    $this->actingAs($this->admin)
        ->get(route('cbt.laporan.index'))
        ->assertOk()
        ->assertSee('Laporan Milik Pengawas Lain', false);
});

test('melihat detail laporan milik orang lain ditolak', function () {
    $laporan = repReport($this->pengawasLain, 'Rahasa Pengawas Lain');

    $this->actingAs($this->pengawas)
        ->getJson(route('cbt.laporan.show', $laporan->id))
        ->assertForbidden();

    $this->actingAs($this->panitia)
        ->getJson(route('cbt.laporan.show', $laporan->id))
        ->assertOk()
        ->assertJsonPath('data.title', 'Rahasa Pengawas Lain');
});

// ── unggah lampiran ───────────────────────────────────────────────────────────

test('lampiran wajib pdf maksimal 5 mb', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.upload'), [
        'judul' => 'Tanpa Berkas',
        'document_type' => ExamOfficialReport::TYPE_LAPORAN_PELAKSANAAN,
    ])->assertSessionHasErrors('file_laporan');

    $this->actingAs($this->pengawas)->post(route('cbt.laporan.upload'), [
        'judul' => 'Bukan PDF',
        'document_type' => ExamOfficialReport::TYPE_LAPORAN_PELAKSANAAN,
        'file_laporan' => UploadedFile::fake()->create('rekap.xlsx', 100, 'application/vnd.ms-excel'),
    ])->assertSessionHasErrors('file_laporan');

    $this->actingAs($this->pengawas)->post(route('cbt.laporan.upload'), [
        'judul' => 'Kebesaran',
        'document_type' => ExamOfficialReport::TYPE_LAPORAN_PELAKSANAAN,
        'file_laporan' => UploadedFile::fake()->create('gedhe.pdf', 6000, 'application/pdf'),
    ])->assertSessionHasErrors('file_laporan');

    expect(ExamOfficialReport::count())->toBe(0);
});

test('berkas pdf tersimpan sebagai arsip berstatus penelaahan', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.upload'), [
        'judul' => 'Rekap Nilai Kelas',
        'keterangan' => 'Lampiran rapat panitia',
        'document_type' => ExamOfficialReport::TYPE_LAPORAN_PELAKSANAAN,
        'file_laporan' => UploadedFile::fake()->create('rekap.pdf', 120, 'application/pdf'),
    ])->assertOk()->assertJsonPath('success', true);

    $laporan = ExamOfficialReport::first();

    expect($laporan->document_type)->toBe(ExamOfficialReport::TYPE_LAPORAN_PELAKSANAAN)
        ->and($laporan->status)->toBe(ExamOfficialReport::STATUS_CHECKING)
        ->and($laporan->user_id)->toBe($this->pengawas->id)
        ->and($laporan->attachment_path)->toStartWith('uploads/laporan/');

    app(ExamReportService::class)->deleteAllFiles($laporan);
    $laporan->delete();
});

test('berita acara dan pakta tidak boleh dibuat lewat unggahan berkas', function () {
    foreach ([ExamOfficialReport::TYPE_BERITA_ACARA, ExamOfficialReport::TYPE_PAKTA_INTEGRITAS] as $jenis) {
        $this->actingAs($this->pengawas)->post(route('cbt.laporan.upload'), [
            'judul' => 'Bocor Lewat Upload',
            'document_type' => $jenis,
            'file_laporan' => UploadedFile::fake()->create('siasat.pdf', 50, 'application/pdf'),
        ])->assertStatus(422);
    }

    expect(ExamOfficialReport::count())->toBe(0);
});

// ── berita acara ──────────────────────────────────────────────────────────────

test('kaskade referensi memuat jadwal, ruang sesi, lalu peserta', function () {
    $this->actingAs($this->pengawas)
        ->getJson(route('cbt.laporan.referensi.jadwal', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Asesmen Harian');

    $this->actingAs($this->pengawas)
        ->getJson(route('cbt.laporan.referensi.ruang_sesi', ['scheduleId' => $this->schedule->id]))
        ->assertOk()
        ->assertJsonPath('data.0.room_name', 'Lab Laporan')
        ->assertJsonPath('data.0.session_name', 'Sesi Laporan');

    $this->actingAs($this->pengawas)
        ->getJson(route('cbt.laporan.referensi.roster', [
            'schedule_id' => $this->schedule->id,
            'room_id' => $this->ruang->id,
            'session_id' => $this->sesi->id,
        ]))
        ->assertOk()
        ->assertJsonPath('jml_seharusnya', 3)
        ->assertJsonPath('data.0.name', 'ANDA PERTAMA');
});

test('angka kehadiran berita acara dihitung dari data master, bukan kiriman klien', function () {
    $response = $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput([
        'absences' => [
            ['student_id' => $this->budi->id, 'reason' => 'Sakit'],
        ],
        // angka berikut sengaja salah; server tidak boleh memakainya
        'expected' => 999,
        'present' => 999,
    ]))->assertOk()->assertJsonPath('success', true);

    $laporan = ExamOfficialReport::first();

    expect($laporan->document_type)->toBe(ExamOfficialReport::TYPE_BERITA_ACARA)
        ->and($laporan->expected_count)->toBe(3)
        ->and($laporan->absent_count)->toBe(1)
        ->and($laporan->present_count)->toBe(2)
        ->and($laporan->exam_date?->toDateString())->toBe($this->hari)
        ->and($laporan->content['room'])->toBe('Lab Laporan')
        ->and($laporan->content['subject'])->toBe(null)
        ->and(collect($laporan->content['absences'])->pluck('name')->all())->toBe(['BUDI KEDUA'])
        ->and($response->json('data.status'))->toBe(ExamOfficialReport::STATUS_CHECKING);
});

test('peserta di luar ruang dan sesi tidak boleh diabsen', function () {
    $liar = repSeat('Peserta Lab Lain', $this->ruangDua);

    $this->actingAs($this->pengawas)->postJson(route('cbt.laporan.berita_acara.store'), repBaInput([
        'absences' => [['student_id' => $liar->id, 'reason' => 'Sakit']],
    ]))->assertStatus(422)->assertJsonPath('message', "Siswa #{$liar->id} tidak terdaftar pada ruang dan sesi tersebut.");

    expect(ExamOfficialReport::count())->toBe(0);
});

test('alasan tidak hadir wajib dari daftar yang tersedia', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput([
        'absences' => [['student_id' => $this->budi->id, 'reason' => 'Lupa Wake Up']],
    ]))->assertSessionHasErrors('absences.0.reason');
});

test('berita acara rangkap pada sesi dan tanggal yang sama ditolak', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput())->assertOk();

    $this->actingAs($this->pengawasLain)->post(route('cbt.laporan.berita_acara.store'), repBaInput([
        'proctor_name' => 'Pengawas Lain',
    ]))->assertStatus(422)->assertJsonPath('success', false);

    expect(ExamOfficialReport::count())->toBe(1);
});

test('berita acara dapat diubah selama belum disetujui', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput())->assertOk();
    $laporan = ExamOfficialReport::first();

    $this->actingAs($this->pengawas)->putJson(route('cbt.laporan.berita_acara.update', $laporan->id), repBaInput([
        'absences' => [
            ['student_id' => $this->budi->id, 'reason' => 'Sakit'],
            ['student_id' => $this->cici->id, 'reason' => 'Lainnya', 'note' => 'Antar adik ke sekolah'],
        ],
        'obstacles' => 'Listrik padam 10 menit',
    ]))->assertOk()->assertJsonPath('data.absent_count', 2);

    $laporan->refresh();

    expect($laporan->present_count)->toBe(1)
        ->and($laporan->content['obstacles'])->toBe('Listrik padam 10 menit')
        ->and(collect($laporan->content['absences'])->firstWhere('student_id', $this->cici->id)['note'])
        ->toBe('Antar adik ke sekolah');
});

// ── verifikasi ────────────────────────────────────────────────────────────────

test('hanya admin dan panitia yang dapat menyetujui atau mengembalikan laporan', function () {
    $laporan = repReport($this->pengawas, 'Laporan Pengawas');

    $this->actingAs($this->pengawas)->postJson(route('cbt.laporan.approve', $laporan->id))->assertForbidden();
    $this->actingAs($this->guru)->postJson(route('cbt.laporan.reject', $laporan->id), ['alasan' => 'x'])->assertForbidden();

    $this->actingAs($this->panitia)
        ->postJson(route('cbt.laporan.reject', $laporan->id), ['alasan' => 'Jumlah peserta tidak cocok dengan daftar hadir.'])
        ->assertOk()
        ->assertJsonPath('data.status', ExamOfficialReport::STATUS_CORRECTION);

    $laporan->refresh();

    expect($laporan->correction_reason)->toBe('Jumlah peserta tidak cocok dengan daftar hadir.')
        ->and($laporan->approved_at)->toBeNull();

    // Laporan berstatus perlu-perbaikan tidak bisa langsung disetujui —
    // harus diperbaiki dan kembali ke penelaahan dulu.
    $this->actingAs($this->panitia)->postJson(route('cbt.laporan.approve', $laporan->id))
        ->assertStatus(422);

    $laporan->update(['status' => ExamOfficialReport::STATUS_CHECKING, 'correction_reason' => null]);

    $this->actingAs($this->panitia)->postJson(route('cbt.laporan.approve', $laporan->id))->assertOk();

    $laporan->refresh();

    expect($laporan->status)->toBe(ExamOfficialReport::STATUS_APPROVED)
        ->and($laporan->approved_by)->toBe($this->panitia->id)
        ->and($laporan->correction_reason)->toBeNull();
});

test('pengembalian laporan wajib menyertakan alasan', function () {
    $laporan = repReport($this->pengawas, 'Laporan Tanpa Alasan');

    $this->actingAs($this->panitia)->postJson(route('cbt.laporan.reject', $laporan->id), ['alasan' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('alasan');

    expect($laporan->fresh()->status)->toBe(ExamOfficialReport::STATUS_CHECKING);
});

test('laporan terkunci setelah disetujui', function () {
    $laporan = repReport($this->pengawas, 'Laporan Sudah Approved', ExamOfficialReport::STATUS_APPROVED);

    $this->actingAs($this->pengawas)->delete(route('cbt.laporan.delete', $laporan->id))->assertForbidden();
    $this->actingAs($this->panitia)->delete(route('cbt.laporan.delete', $laporan->id))->assertForbidden();
    $this->actingAs($this->admin)->delete(route('cbt.laporan.delete', $laporan->id))->assertOk();

    expect(ExamOfficialReport::count())->toBe(0);
});

test('laporan milik sendiri boleh dihapus selama belum disetujui', function () {
    $laporan = repReport($this->pengawas, 'Laporan Akan Dihapus');

    $this->actingAs($this->pengawasLain)->delete(route('cbt.laporan.delete', $laporan->id))->assertForbidden();
    $this->actingAs($this->pengawas)->delete(route('cbt.laporan.delete', $laporan->id))->assertOk();

    expect(ExamOfficialReport::count())->toBe(0);
});

// ── pakta integritas ──────────────────────────────────────────────────────────

test('pakta integritas hanya satu per periode untuk setiap pengguna', function () {
    $isi = repPaktaInput('Pengawas Ruang');

    $this->actingAs($this->pengawas)->post(route('cbt.laporan.pakta.store'), $isi)
        ->assertOk()
        ->assertJsonPath('data.document_type', ExamOfficialReport::TYPE_PAKTA_INTEGRITAS);

    $this->actingAs($this->pengawas)->post(route('cbt.laporan.pakta.store'), $isi)
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    // pengguna lain tetap boleh membuat pakta sendiri
    $this->actingAs($this->pengawasLain)->post(route('cbt.laporan.pakta.store'), repPaktaInput('Pengawas Lain'))
        ->assertOk();

    expect(ExamOfficialReport::where('document_type', ExamOfficialReport::TYPE_PAKTA_INTEGRITAS)->count())->toBe(2);
});

test('pakta memakai nip guru bila tidak diisi', function () {
    $guru = Teacher::create(['user_id' => $this->guru->id, 'nip' => '198801012010', 'name' => 'Guru Biasa']);

    $this->actingAs($this->guru)->post(route('cbt.laporan.pakta.store'), repPaktaInput('Guru Biasa', nip: ''))
        ->assertOk();

    expect(ExamOfficialReport::first()->content['nip'])->toBe($guru->nip);
});

// ── laporan harian ───────────────────────────────────────────────────────────

test('laporan harian khusus admin dan panitia', function () {
    $this->actingAs($this->pengawas)->get(route('cbt.laporan.harian'))->assertForbidden();
    $this->actingAs($this->pengawas)->getJson(route('cbt.laporan.harian.data', ['tanggal' => $this->hari]))->assertForbidden();
    $this->actingAs($this->pengawas)->get(route('cbt.laporan.harian.cetak', ['tanggal' => $this->hari]))->assertForbidden();

    $this->actingAs($this->panitia)->get(route('cbt.laporan.harian'))
        ->assertOk()
        ->assertSee('Laporan Harian', false);
});

test('tanggal laporan harian wajib berpola yyyy-mm-dd', function () {
    $this->actingAs($this->admin)->getJson(route('cbt.laporan.harian.data', ['tanggal' => '29-10-2026']))
        ->assertStatus(422);
});

test('laporan harian merinci sesi dan kehadiran dari berita acara', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput([
        'absences' => [['student_id' => $this->budi->id, 'reason' => 'Sakit']],
        'obstacles' => 'Jaringan lambat di meja 5',
        'supervisors' => [['name' => 'Pengawas Ruang', 'nip' => 'NIP-1']],
    ]))->assertOk();

    $data = $this->actingAs($this->admin)
        ->getJson(route('cbt.laporan.harian.data', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertJsonPath('data.total.total_seharusnya', 3)
        ->assertJsonPath('data.total.total_hadir', 2)
        ->assertJsonPath('data.total.sesi_terisi', 1)
        ->json('data');

    expect($data['unit'][0]['room_name'])->toBe('Lab Laporan')
        ->and($data['unit'][0]['absent'])->toBe(1)
        ->and($data['absen_rinci'][0]['name'])->toBe('BUDI KEDUA')
        ->and($data['pengawas'][0]['nip'])->toBe('NIP-1')
        ->and($data['kendala'][0]['obstacles'])->toBe('Jaringan lambat di meja 5')
        ->and($data['catatan'])->toContain('lengkap');
});

test('laporan harian tidak membocorkan token jadwal', function () {
    $this->actingAs($this->admin)
        ->getJson(route('cbt.laporan.harian.data', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertSee('Asesmen Harian', false)
        ->assertDontSee('TOKENRAHASIA1', false);
});

test('cetak laporan harian menampilkan rekap sesi', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput())->assertOk();

    $this->actingAs($this->admin)
        ->get(route('cbt.laporan.harian.cetak', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertSee('Laporan Harian Pelaksanaan Ujian', false)
        ->assertSee('Lab Laporan', false)
        ->assertDontSee('TOKENRAHASIA1', false);
});

// ── cetak arsip ───────────────────────────────────────────────────────────────

test('berita acara tersimpan dapat dicetak apa adanya', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput([
        'absences' => [['student_id' => $this->cici->id, 'reason' => 'Ijin']],
        'proctor_name' => 'Pengawas Ruang',
    ]))->assertOk();

    $laporan = ExamOfficialReport::first();

    $this->actingAs($this->pengawas)
        ->get(route('cbt.laporan.cetak', $laporan->id))
        ->assertOk()
        ->assertSee('Berita Acara Pelaksanaan Ujian', false)
        ->assertSee('Lab Laporan', false)
        ->assertSee('CICI KETIGA', false)
        ->assertSee('Pengawas Ruang', false);

    // laporan milik orang lain tetap tertutup
    $this->actingAs($this->pengawasLain)->get(route('cbt.laporan.cetak', $laporan->id))->assertForbidden();
});

test('pakta integritas tersimpan dapat dicetak', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.pakta.store'), repPaktaInput('Pengawas Ruang'))
        ->assertOk();

    $laporan = ExamOfficialReport::first();

    $this->actingAs($this->pengawas)
        ->get(route('cbt.laporan.cetak', $laporan->id))
        ->assertOk()
        ->assertSee('Pakta Integritas', false)
        ->assertSee('Pengawas Ruang', false);
});

// ── integritas & otorisasi baru ───────────────────────────────────────────────

test('tanggal berita acara harus sama dengan tanggal pelaksanaan jadwal', function () {
    $this->actingAs($this->pengawas)->postJson(route('cbt.laporan.berita_acara.store'), repBaInput([
        'exam_date' => Carbon::today()->addDay()->toDateString(),
    ]))->assertStatus(422);

    expect(ExamOfficialReport::count())->toBe(0);
});

test('satu siswa tidak boleh tercatat absen lebih dari sekali', function () {
    $this->actingAs($this->pengawas)->postJson(route('cbt.laporan.berita_acara.store'), repBaInput([
        'absences' => [
            ['student_id' => $this->budi->id, 'reason' => 'Sakit'],
            ['student_id' => $this->budi->id, 'reason' => 'Ijin'],
        ],
    ]))->assertStatus(422)->assertJsonValidationErrors('absences.1.student_id');

    expect(ExamOfficialReport::count())->toBe(0);
});

test('satuan berita acara tidak bisa dipindah lewat ubah', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput())->assertOk();
    $laporan = ExamOfficialReport::first();

    $this->actingAs($this->pengawas)->putJson(route('cbt.laporan.berita_acara.update', $laporan->id), repBaInput([
        'exam_date' => Carbon::today()->addDays(2)->toDateString(),
    ]))->assertStatus(422);

    $this->actingAs($this->pengawas)->putJson(route('cbt.laporan.berita_acara.update', $laporan->id), repBaInput([
        'room_id' => $this->ruangDua->id,
    ]))->assertStatus(422);

    expect($laporan->fresh()->exam_date?->toDateString())->toBe($this->hari);
});

test('ubah berita acara yang disetujui admin mengembalikan status ke penelaahan', function () {
    $this->actingAs($this->pengawas)->post(route('cbt.laporan.berita_acara.store'), repBaInput())->assertOk();
    $laporan = ExamOfficialReport::first();

    $laporan->update([
        'status' => ExamOfficialReport::STATUS_APPROVED,
        'approved_by' => $this->panitia->id,
        'approved_at' => now(),
    ]);

    $this->actingAs($this->admin)->putJson(route('cbt.laporan.berita_acara.update', $laporan->id), repBaInput([
        'obstacles' => 'Koreksi setelah verifikasi',
    ]))->assertOk();

    $laporan->refresh();

    expect($laporan->status)->toBe(ExamOfficialReport::STATUS_CHECKING)
        ->and($laporan->approved_by)->toBeNull()
        ->and($laporan->approved_at)->toBeNull()
        ->and($laporan->correction_reason)->toBeNull()
        ->and($laporan->content['obstacles'])->toBe('Koreksi setelah verifikasi');
});

test('pengguna tanpa penugasan pengawas tidak bisa mengisi berita acara', function () {
    $this->actingAs($this->guru)->postJson(route('cbt.laporan.berita_acara.store'), repBaInput())
        ->assertForbidden();

    // Endpoint referensi ikut terscope: guru tanpa alokasi tidak melihat jadwalnya.
    $this->actingAs($this->guru)
        ->getJson(route('cbt.laporan.referensi.jadwal', ['tanggal' => $this->hari]))
        ->assertOk()
        ->assertJsonCount(0, 'data');

    expect(ExamOfficialReport::count())->toBe(0);
});

test('kolom mulai laporan harian hanya menghitung attempt yang benar-benar berjalan', function () {
    ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->budi->id,
        'exam_room_id' => $this->ruang->id,
        'exam_session_id' => $this->sesi->id,
        'status' => 'not_started',
        'started_at' => null,
        'allocated_duration_minutes' => 90,
    ]);

    ExamAttempt::create([
        'exam_schedule_id' => $this->schedule->id,
        'student_id' => $this->cici->id,
        'exam_room_id' => $this->ruang->id,
        'exam_session_id' => $this->sesi->id,
        'status' => 'completed',
        'started_at' => now(),
        'completed_at' => now(),
        'allocated_duration_minutes' => 90,
    ]);

    $data = $this->actingAs($this->admin)
        ->getJson(route('cbt.laporan.harian.data', ['tanggal' => $this->hari]))
        ->assertOk()
        ->json('data');

    expect($data['total']['total_mulai'])->toBe(1);
});

// ── helpers ───────────────────────────────────────────────────────────────────

function repUser(string $username, string $role, string $name): User
{
    return User::create([
        'name' => $name,
        'username' => $username,
        'email' => "{$username}@sekolah.sch.id",
        'password' => bcrypt('secret'),
        'role' => $role,
        'is_active' => true,
    ]);
}

function repSeat(string $name, ?ExamRoom $room = null): Student
{
    $test = test();

    $student = Student::create([
        'nis' => 'NIS-'.Str::random(5),
        'participant_number' => 'PES-'.Str::random(5),
        'name' => $name,
    ]);

    StudentExamAllocation::create([
        'student_id' => $student->id,
        'exam_room_id' => ($room ?? $test->ruang)->id,
        'exam_session_id' => $test->sesi->id,
        'seat_number' => 1,
    ]);

    return $student;
}

function repBaInput(array $overrides = []): array
{
    $test = test();

    return array_merge([
        'schedule_id' => $test->schedule->id,
        'room_id' => $test->ruang->id,
        'session_id' => $test->sesi->id,
        'exam_date' => $test->hari,
        'start_time' => '08:00',
        'end_time' => '09:30',
        'obstacles' => null,
        'solutions' => null,
        'supervisors' => [],
        'absences' => [],
    ], $overrides);
}

function repPaktaInput(string $nama, string $nip = '197001011990'): array
{
    return [
        'nama' => $nama,
        'nip' => $nip,
        'jabatan' => 'Pengawas Ruang',
        'instansi' => 'SMA Contoh',
        'tanggal_pelaksanaan' => test()->hari,
    ];
}

function repReport(User $user, string $judul, int $status = ExamOfficialReport::STATUS_CHECKING): ExamOfficialReport
{
    $test = test();

    return ExamOfficialReport::create([
        'exam_schedule_id' => $test->schedule->id,
        'exam_room_id' => $test->ruang->id,
        'exam_session_id' => $test->sesi->id,
        'user_id' => $user->id,
        'document_type' => ExamOfficialReport::TYPE_LAPORAN_PELAKSANAAN,
        'title' => $judul,
        'description' => 'Dibuat untuk uji arsip',
        'status' => $status,
        'exam_date' => $test->hari,
        'reported_at' => Carbon::now(),
    ]);
}
