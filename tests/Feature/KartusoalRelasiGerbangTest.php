<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Gerbang relasi Tujuan Pembelajaran → Kartu Soal → Bank Soal.
 *
 * Empat celah yang dikunci di sini:
 * 1. Guru lain bisa membuka show/edit/cetak/workflow kartu soal lewat id.
 * 2. generate item dari TP tidak memeriksa mapel/periode/status/pemilik TP.
 * 3. Mengubah mapel/periode kartu meninggalkan TP butir yang tidak lagi cocok.
 * 4. generate dari item kartu membaca item milik guru lain dan TP di luar bank.
 */

function gerbangUser(string $username, string $role): User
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

beforeEach(function () {
    $this->admin = gerbangUser('gateadmin', 'admin');
    $this->guru = gerbangUser('gateguru', 'guru');
    $this->guruLain = gerbangUser('gateguru2', 'guru');

    $this->teacher = Teacher::create(['user_id' => $this->guru->id, 'nip' => '333', 'name' => 'Guru Gerbang']);
    $this->teacherLain = Teacher::create(['user_id' => $this->guruLain->id, 'nip' => '444', 'name' => 'Guru Gerbang Dua']);

    $this->mtk = Subject::create(['code' => 'GATE-MTK', 'name' => 'Matematika']);
    $this->fis = Subject::create(['code' => 'GATE-FIS', 'name' => 'Fisika']);

    $this->tahun = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->tahun->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->tp = CapaianPembelajaran::create([
        'kode' => 'GATE-TP-1',
        'deskripsi' => 'TP milik guru pada mapel Matematika',
        'mapel_id' => $this->mtk->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);

    $this->kartu = Kartusoal::create([
        'judul' => 'Kartu Gerbang',
        'subject_id' => $this->mtk->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'created_by' => $this->guru->id,
        'updated_by' => $this->guru->id,
        'status' => 'draft',
    ]);

    $this->item = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 1,
        'butir_soal' => 'Butir gerbang',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ]);
});

/* ------------------------------------------------------------------
 | 1. Isolasi baca kartu soal
 ------------------------------------------------------------------ */

test('guru lain ditolak pada show, edit, cetak, dan workflow kartu soal', function () {
    $this->actingAs($this->guruLain)->getJson(route('cbt.kartu_soal.show', ['id' => $this->kartu->id]))->assertStatus(403);
    $this->actingAs($this->guruLain)->get(route('cbt.kartu_soal.edit', ['id' => $this->kartu->id]))->assertStatus(403);
    $this->actingAs($this->guruLain)->get(route('cbt.kartu_soal.detail', ['id' => $this->kartu->id, 'view' => 'html']))->assertStatus(403);
    $this->actingAs($this->guruLain)->get(route('cbt.kartu_soal.print_pdf', ['id' => $this->kartu->id]))->assertStatus(403);
    $this->actingAs($this->guruLain)->get(route('cbt.kartu_soal.download_pdf', ['id' => $this->kartu->id]))->assertStatus(403);
    $this->actingAs($this->guruLain)->get(route('cbt.kartu_soal.download_word', ['id' => $this->kartu->id]))->assertStatus(403);
    $this->actingAs($this->guruLain)->getJson(route('cbt.kartu_soal.workflow_check', ['id' => $this->kartu->id]))->assertStatus(403);
});

test('pemilik kartu dan admin tetap dapat membuka show dan edit', function () {
    $this->actingAs($this->guru)->getJson(route('cbt.kartu_soal.show', ['id' => $this->kartu->id]))->assertStatus(200);
    $this->actingAs($this->guru)->get(route('cbt.kartu_soal.edit', ['id' => $this->kartu->id]))->assertStatus(200);
    $this->actingAs($this->admin)->getJson(route('cbt.kartu_soal.show', ['id' => $this->kartu->id]))->assertStatus(200);
});

/* ------------------------------------------------------------------
 | 2. Gerbang TP pada generate item AI
 ------------------------------------------------------------------ */

test('generate item dari TP menolak TP beda mapel, TP guru lain, dan TP nonaktif', function () {
    $tpMapelLain = CapaianPembelajaran::create([
        'kode' => 'GATE-TP-FIS',
        'deskripsi' => 'TP mapel Fisika',
        'mapel_id' => $this->fis->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $tpGuruLain = CapaianPembelajaran::create([
        'kode' => 'GATE-TP-LAIN',
        'deskripsi' => 'TP guru lain pada mapel yang sama',
        'mapel_id' => $this->mtk->id,
        'teacher_id' => $this->teacherLain->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $tpNonaktif = CapaianPembelajaran::create([
        'kode' => 'GATE-TP-OFF',
        'deskripsi' => 'TP nonaktif',
        'mapel_id' => $this->mtk->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => false,
    ]);

    foreach ([$tpMapelLain, $tpGuruLain, $tpNonaktif] as $tp) {
        $this->actingAs($this->guru)
            ->postJson(route('cbt.kartu_soal.generate_items_from_tp', ['id' => $this->kartu->id]), [
                'tp_ids' => [$tp->id],
                'jumlah' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(1);
});

test('generate item dari TP menerima TP yang sah untuk kartu', function () {
    $this->actingAs($this->guru)
        ->postJson(route('cbt.kartu_soal.generate_items_from_tp', ['id' => $this->kartu->id]), [
            'tp_ids' => [$this->tp->id],
            'jumlah' => 1,
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('created', 1);

    $itemBaru = KartusoalItem::where('kartu_soal_id', $this->kartu->id)->orderByDesc('nomor')->firstOrFail();
    expect((int) $itemBaru->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);
});

/* ------------------------------------------------------------------
 | 3. Perubahan mapel/periode kartu
 ------------------------------------------------------------------ */

test('mapel kartu tidak dapat diubah bila TP butir tidak cocok dengan mapel baru', function () {
    $this->actingAs($this->admin)->putJson(route('cbt.kartu_soal.update', ['id' => $this->kartu->id]), [
        'judul' => 'Kartu Gerbang',
        'subject_id' => $this->fis->id,
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect((int) $this->kartu->fresh()->subject_id)->toBe((int) $this->mtk->id)
        ->and((int) $this->item->fresh()->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);
});

test('periode kartu tidak dapat diubah bila TP butir milik periode lain', function () {
    $tahunLain = AcademicYear::create(['year' => 2027, 'name' => '2027/2028', 'is_active' => false]);
    $semesterLain = AcademicSemester::create([
        'academic_year_id' => $tahunLain->id,
        'semester' => 'Genap',
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)->putJson(route('cbt.kartu_soal.update', ['id' => $this->kartu->id]), [
        'judul' => 'Kartu Gerbang',
        'academic_year_id' => $tahunLain->id,
        'academic_semester_id' => $semesterLain->id,
    ])->assertStatus(422);

    expect((int) $this->kartu->fresh()->academic_year_id)->toBe((int) $this->tahun->id);
});

test('mapel kartu tetap dapat diubah bila butir tidak membawa TP', function () {
    $this->item->update(['tujuan_pembelajaran_id' => null]);

    $this->actingAs($this->admin)->putJson(route('cbt.kartu_soal.update', ['id' => $this->kartu->id]), [
        'judul' => 'Kartu Gerbang',
        'subject_id' => $this->fis->id,
    ])->assertStatus(200);

    expect((int) $this->kartu->fresh()->subject_id)->toBe((int) $this->fis->id);
});

/* ------------------------------------------------------------------
 | 4. Generate dari item kartu
 ------------------------------------------------------------------ */

test('generate dari item kartu menolak item milik guru lain', function () {
    $bankGuruLain = QuestionBank::create([
        'code' => 'GATE-BANK-2',
        'name' => 'Bank Guru Dua',
        'teacher_id' => $this->teacherLain->id,
        'subject_id' => $this->mtk->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->guruLain)
        ->postJson(route('cbt.question_banks.generate_from_kartu_item'), [
            'bank_id' => $bankGuruLain->id,
            'item_id' => $this->item->id,
        ])
        ->assertStatus(403);

    expect($bankGuruLain->questions()->count())->toBe(0);
});

test('generate dari item kartu menolak TP yang tidak cocok dengan bank tujuan', function () {
    $bank = QuestionBank::create([
        'code' => 'GATE-BANK-1',
        'name' => 'Bank Guru Satu',
        'teacher_id' => $this->teacher->id,
        'subject_id' => $this->mtk->id,
        'is_active' => true,
    ]);
    $tpFis = CapaianPembelajaran::create([
        'kode' => 'GATE-TP-FIS-2',
        'deskripsi' => 'TP Fisika pada butir',
        'mapel_id' => $this->fis->id,
        'teacher_id' => $this->teacher->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);
    $itemFis = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 2,
        'butir_soal' => 'Butir bertujuan Fisika',
        'tujuan_pembelajaran_id' => $tpFis->id,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.generate_from_kartu_item'), [
            'bank_id' => $bank->id,
            'item_id' => $itemFis->id,
        ])
        ->assertStatus(422);

    expect($bank->questions()->count())->toBe(0);
});

test('generate dari item kartu milik sendiri menyalin isi dan TP', function () {
    $bank = QuestionBank::create([
        'code' => 'GATE-BANK-OK',
        'name' => 'Bank Guru Satu',
        'teacher_id' => $this->teacher->id,
        'subject_id' => $this->mtk->id,
        'academic_year_id' => $this->tahun->id,
        'academic_semester_id' => $this->semester->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.generate_from_kartu_item'), [
            'bank_id' => $bank->id,
            'item_id' => $this->item->id,
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $question = $bank->questions()->firstOrFail();
    expect($question->content)->toBe('Butir gerbang')
        ->and((int) $question->tujuan_pembelajaran_id)->toBe((int) $this->tp->id);
});

test('generate dari item kartu menolak kunci AI yang tidak cocok dengan opsi', function () {
    config(['ai.gemini.api_key' => 'kunci-uji']);
    Http::fake([
        '*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode([
                    'soal' => 'Berapa hasil 1/2 + 1/4?',
                    'opsi_a' => '1/2',
                    'opsi_b' => '2/4',
                    'opsi_c' => '3/4',
                    'opsi_d' => '1',
                    'opsi_e' => '',
                    'jawaban' => 'E',
                ])]]],
            ]],
        ]),
    ]);

    $bank = QuestionBank::create([
        'code' => 'GATE-BANK-AI',
        'name' => 'Bank Generate AI',
        'teacher_id' => $this->teacher->id,
        'subject_id' => $this->mtk->id,
        'is_active' => true,
    ]);
    $itemAi = KartusoalItem::create([
        'kartu_soal_id' => $this->kartu->id,
        'question_type' => 'pg',
        'nomor' => 5,
        'materi' => 'Pecahan senilai',
    ]);

    $this->actingAs($this->guru)
        ->postJson(route('cbt.question_banks.generate_from_kartu_item'), [
            'bank_id' => $bank->id,
            'item_id' => $itemAi->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($bank->questions()->count())->toBe(0);
});

/* ------------------------------------------------------------------
 | 5. TP yang sudah dipakai tidak boleh dipindah peta
 ------------------------------------------------------------------ */

test('TP yang sudah dipakai kartu tidak dapat dipindah mapel atau semester', function () {
    $this->actingAs($this->admin)->putJson(route('cbt.guru.tujuan.update', ['id' => $this->tp->id]), [
        'id_guru' => $this->teacher->id,
        'mapel_id' => $this->fis->id,
        'kode' => $this->tp->kode,
        'deskripsi' => 'TP milik guru pada mapel Matematika',
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect((int) $this->tp->fresh()->mapel_id)->toBe((int) $this->mtk->id);

    $tahunLain = AcademicYear::create(['year' => 2027, 'name' => '2027/2028', 'is_active' => false]);
    $semesterLain = AcademicSemester::create([
        'academic_year_id' => $tahunLain->id,
        'semester' => 'Genap',
        'is_active' => false,
    ]);

    $this->actingAs($this->admin)->putJson(route('cbt.guru.tujuan.update', ['id' => $this->tp->id]), [
        'id_guru' => $this->teacher->id,
        'mapel_id' => $this->mtk->id,
        'academic_semester_id' => $semesterLain->id,
        'kode' => $this->tp->kode,
        'deskripsi' => 'TP milik guru pada mapel Matematika',
    ])->assertStatus(422);

    expect((int) $this->tp->fresh()->academic_semester_id)->toBe((int) $this->semester->id);

    // Perubahan isi yang tidak memindah peta tetap diizinkan.
    $this->actingAs($this->admin)->putJson(route('cbt.guru.tujuan.update', ['id' => $this->tp->id]), [
        'id_guru' => $this->teacher->id,
        'mapel_id' => $this->mtk->id,
        'academic_semester_id' => $this->semester->id,
        'kode' => $this->tp->kode,
        'deskripsi' => 'Rumusan TP yang diperbaiki tanpa memindah peta',
    ])->assertStatus(200);

    expect($this->tp->fresh()->deskripsi)->toBe('Rumusan TP yang diperbaiki tanpa memindah peta');
});

test('TP yang belum dipakai tetap dapat dipindah mapel', function () {
    $this->item->update(['tujuan_pembelajaran_id' => null]);

    $this->actingAs($this->admin)->putJson(route('cbt.guru.tujuan.update', ['id' => $this->tp->id]), [
        'id_guru' => $this->teacher->id,
        'mapel_id' => $this->fis->id,
        'kode' => $this->tp->kode,
        'deskripsi' => 'TP bebas yang boleh dipindah mapel',
    ])->assertStatus(200);

    expect((int) $this->tp->fresh()->mapel_id)->toBe((int) $this->fis->id);
});

/* ------------------------------------------------------------------
 | 6. Kepemilikan bank hasil generate
 ------------------------------------------------------------------ */

test('bank hasil generate menjadi milik guru pembuat kartu, bukan teacher_id kartu', function () {
    $this->kartu->update(['teacher_id' => $this->teacherLain->id, 'status' => 'approved']);

    $response = $this->actingAs($this->guru)->postJson(
        route('cbt.kartu_soal.generate_bank', ['id' => $this->kartu->id]),
        ['bank_kode' => 'GATE-GEN-OWNER']
    )->assertStatus(200);

    $bank = QuestionBank::findOrFail($response->json('bank_id'));

    expect((int) $bank->teacher_id)->toBe((int) $this->teacher->id);

    $this->actingAs($this->guru)->getJson(route('cbt.question_banks.show', ['id' => $bank->id]))->assertStatus(200);
});

test('guru tidak dapat memindahkan penanggung jawab kartu ke guru lain', function () {
    $this->actingAs($this->guru)->putJson(route('cbt.kartu_soal.update', ['id' => $this->kartu->id]), [
        'judul' => 'Kartu Gerbang',
        'teacher_id' => $this->teacherLain->id,
    ])->assertStatus(200);

    expect((int) $this->kartu->fresh()->teacher_id)->toBe((int) $this->teacher->id);
});

test('admin tetap dapat menetapkan penanggung jawab kartu', function () {
    $this->actingAs($this->admin)->putJson(route('cbt.kartu_soal.update', ['id' => $this->kartu->id]), [
        'judul' => 'Kartu Gerbang',
        'teacher_id' => $this->teacherLain->id,
    ])->assertStatus(200);

    expect((int) $this->kartu->fresh()->teacher_id)->toBe((int) $this->teacherLain->id);
});

test('TP berstatus draft tidak dapat dipasang ke butir kartu soal', function () {
    $this->tp->update(['status' => 'draft']);

    $this->actingAs($this->guru)->postJson(route('cbt.kartu_soal.items.store', ['id' => $this->kartu->id]), [
        'nomor' => 2,
        'butir_soal' => 'Butir memakai TP draft',
        'tujuan_pembelajaran_id' => $this->tp->id,
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect(KartusoalItem::where('kartu_soal_id', $this->kartu->id)->count())->toBe(1);
});
