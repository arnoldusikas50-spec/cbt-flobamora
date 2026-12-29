<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function wmUser(string $username, string $role): User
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

function wmTeacher(User $user, string $nip): Teacher
{
    return Teacher::create([
        'user_id' => $user->id,
        'nip' => $nip,
        'name' => $user->name,
        'email' => $user->email,
        'is_active' => true,
    ]);
}

beforeEach(function () {
    $this->adminOwner = wmUser('wmadminowner', 'admin');
    $this->adminReviewer = wmUser('wmadminreviewer', 'admin');
    $this->panitia = wmUser('wmpanitia', 'panitia');
    $this->guruOwner = wmUser('wmguruowner', 'guru');
    $this->guruPengampu = wmUser('wmgurupengampu', 'guru');
    $this->guruLain = wmUser('wmgurulain', 'guru');

    $this->teacherUtama = wmTeacher($this->guruOwner, '199300000001');
    $this->teacherKedua = wmTeacher($this->guruPengampu, '199300000002');
    wmTeacher($this->guruLain, '199300000003');

    $this->year = AcademicYear::create(['year' => 2026, 'name' => '2026/2027', 'is_active' => true]);
    $this->semester = AcademicSemester::create([
        'academic_year_id' => $this->year->id,
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $this->users = [
        'admin_penyusun' => $this->adminOwner,
        'admin_peninjau' => $this->adminReviewer,
        'panitia_peninjau' => $this->panitia,
        'guru_penyusun' => $this->guruOwner,
        'guru_pengampu' => $this->guruPengampu,
        'guru_lain' => $this->guruLain,
    ];

    // Pemilik kartu per peran yang diuji (siapa yang login terhadap kartu tersebut).
    $this->kepemilikan = [
        'admin_penyusun' => [$this->adminOwner->id, $this->teacherUtama->id],
        'admin_peninjau' => [$this->adminOwner->id, $this->teacherUtama->id],
        'panitia_peninjau' => [$this->adminOwner->id, $this->teacherUtama->id],
        'guru_penyusun' => [$this->guruOwner->id, $this->teacherUtama->id],
        'guru_pengampu' => [$this->adminOwner->id, $this->teacherKedua->id],
        'guru_lain' => [$this->adminOwner->id, $this->teacherUtama->id],
    ];
});

test('matriks izin status x peran x aksi mengikuti aturan siklus hidup kartu soal', function () {
    $statuses = ['draft', 'revision', 'rejected', 'submitted', 'approved'];
    $actions = ['update', 'delete', 'submit', 'approve', 'revise', 'reject', 'cancel_approval'];
    $mutable = ['draft', 'revision', 'rejected'];

    foreach ($statuses as $status) {
        foreach ($this->users as $roleKey => $user) {
            foreach ($actions as $action) {
                [$createdBy, $teacherId] = $this->kepemilikan[$roleKey];

                $kartu = Kartusoal::create([
                    'judul' => 'Kartu Matrix',
                    'created_by' => $createdBy,
                    'updated_by' => $createdBy,
                    'teacher_id' => $teacherId,
                    'academic_year_id' => $this->year->id,
                    'academic_semester_id' => $this->semester->id,
                    'status' => $status,
                    'submitted_at' => $status === 'submitted' ? now() : null,
                    'approved_at' => $status === 'approved' ? now() : null,
                ]);
                KartusoalItem::create([
                    'kartu_soal_id' => $kartu->id,
                    'question_type' => 'pg',
                    'nomor' => 1,
                    'butir_soal' => 'Butir matrix',
                    'indikator_soal' => 'Indikator matrix',
                ]);

                $manager = $roleKey !== 'guru_lain';
                $peninjau = in_array($roleKey, ['admin_penyusun', 'admin_peninjau', 'panitia_peninjau'], true);
                $penyusun = in_array($roleKey, ['admin_penyusun', 'guru_penyusun', 'guru_pengampu'], true);
                $isMutable = in_array($status, $mutable, true);

                $expected = match ($action) {
                    'update', 'delete', 'submit' => $manager ? ($isMutable ? 200 : 422) : 403,
                    'approve', 'reject' => ! $peninjau
                        ? 403
                        : ($status !== 'submitted' ? 422 : ($penyusun ? 403 : 200)),
                    'revise' => ! $peninjau ? 403 : ($status !== 'submitted' ? 422 : 200),
                    'cancel_approval' => ! $peninjau
                        ? 403
                        : (in_array($status, ['submitted', 'approved'], true) ? 200 : 422),
                };

                $case = "{$status} | {$roleKey} | {$action}";
                $req = $this->actingAs($user);

                $response = match ($action) {
                    'update' => $req->putJson(route('cbt.kartu_soal.update', ['id' => $kartu->id]), ['judul' => 'Judul Matrix Baru']),
                    'delete' => $req->deleteJson(route('cbt.kartu_soal.destroy', ['id' => $kartu->id])),
                    'submit' => $req->postJson(route('cbt.kartu_soal.submit', ['id' => $kartu->id])),
                    'approve' => $req->postJson(route('cbt.kartu_soal.approve', ['id' => $kartu->id]), ['catatan' => 'Layak']),
                    'revise' => $req->postJson(route('cbt.kartu_soal.return_revision', ['id' => $kartu->id]), ['catatan' => 'Perbaiki']),
                    'reject' => $req->postJson(route('cbt.kartu_soal.reject', ['id' => $kartu->id]), ['catatan' => 'Tidak layak']),
                    'cancel_approval' => $req->postJson(route('cbt.kartu_soal.cancel_approval', ['id' => $kartu->id])),
                };

                expect($response->getStatusCode())->toBe($expected, "Status HTTP salah untuk kasus: {$case}");

                $fresh = Kartusoal::withTrashed()->find($kartu->id);
                expect($fresh)->not->toBeNull("Kasus {$case}: record kartu hilang.");

                if ($action === 'delete') {
                    expect($fresh->trashed())->toBe($expected === 200, "Kasus {$case}: status terhapus tidak sesuai.");

                    continue;
                }

                expect($fresh->trashed())->toBeFalse("Kasus {$case} tidak boleh menghapus kartu.");

                if ($action === 'update') {
                    expect($fresh->judul)->toBe($expected === 200 ? 'Judul Matrix Baru' : 'Kartu Matrix', "Judul salah untuk kasus: {$case}");
                } else {
                    $expectedStatus = match (true) {
                        $expected !== 200 => $status,
                        $action === 'submit' => 'submitted',
                        $action === 'approve' => 'approved',
                        $action === 'revise' => 'revision',
                        $action === 'reject' => 'rejected',
                        $action === 'cancel_approval' => 'draft',
                    };
                    expect($fresh->status)->toBe($expectedStatus, "Status kartu salah untuk kasus: {$case}");
                }
            }
        }
    }
});
