<?php

namespace Tests\Feature;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CbtDataGuruInteractiveTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected AcademicYear $year;

    protected AcademicSemester $semester;

    protected Classroom $classroom;

    protected Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Admin Guru Test',
            'username' => 'adminguru',
            'email' => 'adminguru@sekolah.sch.id',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->year = AcademicYear::create([
            'year' => '2025/2026',
            'name' => 'TP 2025/2026',
            'is_active' => true,
        ]);

        $this->semester = AcademicSemester::create([
            'academic_year_id' => $this->year->id,
            'semester' => '1',
            'is_active' => true,
        ]);

        $this->classroom = Classroom::create([
            'level' => '10',
            'major' => 'RPL',
            'name' => 'X-RPL-1',
        ]);

        $this->subject = Subject::create([
            'code' => 'MTK',
            'name' => 'Matematika Wajib',
            'short_name' => 'MTK',
        ]);

        $this->actingAs($this->adminUser);
    }

    public function test_index_renders_and_passes_ci4_view_variables(): void
    {
        Teacher::create([
            'name' => 'Guru Penguji 1',
            'nip' => '198001012005011001',
            'email' => 'guru1@sekolah.sch.id',
            'is_active' => true,
        ]);

        $response = $this->get(route('cbt.admin.master.guru.index'));

        $response->assertOk();
        $response->assertSee('Direktori Data Guru &amp; GTK', false);
        $response->assertSee('Daftar Tenaga Pendidik');
        $response->assertSee('GURU PENGUJI 1');
        $response->assertSee('198001012005011001');
        $response->assertSee('guruSearch');
        $response->assertSee('modalDetailGuru');
    }

    public function test_index_filters_by_search_query(): void
    {
        Teacher::create(['name' => 'Ahmad Dahlan', 'nip' => '11111']);
        Teacher::create(['name' => 'Budi Utomo', 'nip' => '22222']);

        $response = $this->get(route('cbt.admin.master.guru.index', ['search' => 'Ahmad']));
        $response->assertOk();
        $response->assertSee('AHMAD DAHLAN');
        $response->assertDontSee('BUDI UTOMO');
    }

    public function test_index_json_list_returns_ci4_structure(): void
    {
        Teacher::create([
            'name' => 'Sri Wahyuni, S.Pd.',
            'nip' => '198502022010012005',
            'email' => 'sri@sekolah.sch.id',
            'is_active' => true,
            'assignments' => [
                'mapel_kelas' => [
                    [
                        'id_mapel' => $this->subject->id,
                        'nama_mapel' => $this->subject->name,
                        'kelas' => ['X-RPL-1'],
                    ],
                ],
            ],
        ]);

        $response = $this->getJson(route('cbt.admin.master.guru.list', ['page' => 1, 'limit' => 10]));

        $response->assertOk();
        $response->assertJsonStructure([
            'status',
            'data' => [
                'gurus' => [
                    '*' => [
                        'id_guru',
                        'nip',
                        'nama_guru',
                        'email',
                        'foto',
                        'active',
                        'mapels',
                    ],
                ],
                'pagination' => [
                    'total',
                    'total_pages',
                    'offset',
                    'from',
                    'to',
                    'page',
                    'limit',
                ],
            ],
        ]);
        $response->assertJsonPath('status', true);
        $this->assertEquals('SRI WAHYUNI, S.PD.', $response->json('data.gurus.0.nama_guru'));
        $response->assertJsonPath('data.gurus.0.mapels.0.nama_kelas.0', 'X-RPL-1');
    }

    public function test_assignment_class_names_are_shown_in_list_and_detail(): void
    {
        $teacher = Teacher::create([
            'name' => 'Guru Penugasan',
            'nip' => '198001012005011009',
            'assignments' => [
                'mapel_kelas' => [
                    [
                        'id_mapel' => $this->subject->id,
                        'nama_mapel' => $this->subject->name,
                        'kelas' => [$this->classroom->name],
                        'kelas_id' => [$this->classroom->id],
                    ],
                ],
            ],
        ]);

        $list = $this->getJson(route('cbt.admin.master.guru.list'));
        $list->assertOk();
        $list->assertJsonPath('data.gurus.0.mapels.0.nama_kelas.0', $this->classroom->name);
        $list->assertJsonPath('data.gurus.0.mapels.0.kelas_id.0', $this->classroom->id);

        $show = $this->getJson(route('cbt.admin.master.guru.show', $teacher->id));
        $show->assertOk();
        $show->assertJsonPath('data.mapels.0.nama_kelas.0', $this->classroom->name);

        $this->get(route('cbt.admin.master.guru.index'))
            ->assertOk()
            ->assertSee($this->classroom->name);
    }

    public function test_show_detail_json_returns_complete_profile(): void
    {
        $teacher = Teacher::create([
            'name' => 'Hasan Basri, M.Ag.',
            'nip' => '197903032003121002',
            'nuptk' => '1234567890123456',
            'nik' => '3201010101010001',
            'email' => 'hasan@sekolah.sch.id',
            'phone' => '08123456789',
            'classroom_id' => $this->classroom->id,
            'level' => '4', // Wali Kelas
            'is_active' => true,
        ]);

        $response = $this->getJson(route('cbt.admin.master.guru.show', $teacher->id));

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('data.nama_guru', 'HASAN BASRI, M.AG.');
        $response->assertJsonPath('data.nuptk', '1234567890123456');
        $response->assertJsonPath('data.nama_kelas', 'X-RPL-1');
        $response->assertJsonPath('data.level', 'Wali Kelas');
    }

    public function test_add_view_renders_successfully(): void
    {
        $response = $this->get(route('cbt.admin.master.guru.create'));

        $response->assertOk();
        $response->assertSee('Registrasi &amp; Import Data Guru', false);
        $response->assertSee('Tambah Manual');
        $response->assertSee('Import Excel');
        $response->assertSee('formManual');
    }

    public function test_store_creates_teacher_and_portal_user(): void
    {
        $payload = [
            'nama_guru' => 'Dewi Sartika, S.Pd.',
            'nip' => '199004042015022003',
            'email' => 'dewi@sekolah.sch.id',
            'no_hp' => '08987654321',
            'username' => 'dewisartika',
            'password' => 'secret123',
            'level' => '1',
        ];

        $response = $this->post(route('cbt.admin.master.guru.store'), $payload);

        $response->assertRedirect(route('cbt.admin.master.guru.index'));

        $this->assertDatabaseHas('teachers', [
            'name' => 'DEWI SARTIKA, S.PD.',
            'nip' => '199004042015022003',
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'dewisartika',
            'role' => 'guru',
        ]);
    }

    public function test_edit_view_renders_successfully(): void
    {
        $teacher = Teacher::create([
            'name' => 'Ki Hajar Dewantara',
            'nip' => '197005051995031001',
        ]);

        $response = $this->get(route('cbt.admin.master.guru.edit', $teacher->id));

        $response->assertOk();
        $response->assertSee('Edit Profil Guru');
        $response->assertSee('KI HAJAR DEWANTARA');
        $response->assertSee('sig-canvas');
        $response->assertSee('Akun &amp; Login', false);
    }

    public function test_update_teacher_and_syncs_user(): void
    {
        $user = User::create([
            'name' => 'Slamet Riyadi',
            'username' => 'slamet',
            'email' => 'slamet@sekolah.sch.id',
            'password' => bcrypt('oldpassword'),
            'role' => 'guru',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'name' => 'Slamet Riyadi',
            'nip' => '198206062008011004',
            'email' => 'slamet@sekolah.sch.id',
        ]);

        $payload = [
            'nama_guru' => 'Dr. Slamet Riyadi, M.Pd.',
            'nip' => '198206062008011004',
            'email' => 'slamet.mpd@sekolah.sch.id',
            'username' => 'slamet_dr',
        ];

        $response = $this->put(route('cbt.admin.master.guru.update', $teacher->id), $payload);

        $response->assertRedirect(route('cbt.admin.master.guru.index'));

        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'name' => 'DR. SLAMET RIYADI, M.PD.',
            'email' => 'slamet.mpd@sekolah.sch.id',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'username' => 'slamet_dr',
            'name' => 'DR. SLAMET RIYADI, M.PD.',
        ]);
    }

    public function test_edit_mapel_view_and_save_assignment(): void
    {
        $teacher = Teacher::create([
            'name' => 'Kartini, S.Pd.',
            'nip' => '198807072011012006',
        ]);

        // 1. Render edit mapel view
        $viewRes = $this->get(route('cbt.admin.master.guru.edit_mapel', $teacher->id));
        $viewRes->assertOk();
        $viewRes->assertSee('Penugasan Guru');
        $viewRes->assertSee('KARTINI, S.PD.');

        // 2. Save assignment
        $assignRes = $this->postJson(route('cbt.admin.master.guru.save_mapel', $teacher->id), [
            'id_guru' => $teacher->id,
            'level' => '4', // Wali Kelas
            'kelas_wali' => $this->classroom->id,
            'mapel' => [$this->subject->id],
            'nama_mapel'.$this->subject->id => $this->subject->name,
            'kelasmapel'.$this->subject->id => [$this->classroom->name],
            'ekstra' => ['1'], // Pramuka
            'nama_ekstra1' => 'Pramuka',
            'kelasekstra1' => [$this->classroom->name],
        ]);

        $assignRes->assertOk();
        $assignRes->assertJsonPath('status', true);

        $teacher->refresh();
        $this->assertEquals('4', $teacher->level);
        $this->assertEquals($this->classroom->id, $teacher->classroom_id);
        $this->assertNotEmpty($teacher->mapels);
        $this->assertEquals('Matematika Wajib', $teacher->mapels[0]['nama_mapel']);
        $this->assertNotEmpty($teacher->ekstras);
        $this->assertEquals('Pramuka', $teacher->ekstras[0]['nama_ekstra']);
    }

    public function test_detail_view_shows_bank_soal_impact(): void
    {
        $teacher = Teacher::create([
            'name' => 'Guru Kreatif Bank',
            'nip' => '199108082016011007',
        ]);

        QuestionBank::create([
            'code' => 'BANK-001',
            'name' => 'Bank Soal Ujian Tengah Semester',
            'subject_id' => $this->subject->id,
            'teacher_id' => $teacher->id,
            'status' => 'draft',
        ]);

        $response = $this->get(route('cbt.admin.master.guru.detail', $teacher->id));

        $response->assertOk();
        $response->assertSee('Integritas Data Guru');
        $response->assertSee('GURU KREATIF BANK');
        $response->assertSee('1 Bank Soal');
        $response->assertSee('font-bold text-red-700!', false);
        $this->assertSame(3, substr_count($response->getContent(), 'text-red-700!'));
    }

    public function test_destroy_blocks_when_linked_to_bank_soal_without_force(): void
    {
        $teacher = Teacher::create([
            'name' => 'Guru Terikat',
            'nip' => '199209092017011008',
        ]);

        QuestionBank::create([
            'code' => 'BANK-002',
            'name' => 'Bank Soal Terikat',
            'subject_id' => $this->subject->id,
            'teacher_id' => $teacher->id,
            'status' => 'draft',
        ]);

        $response = $this->postJson('/dataguru/delete', [
            'id_guru' => $teacher->id,
            'force' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('status', false);
        $response->assertJsonPath('count', 1);

        // Delete with force=1
        $forceRes = $this->postJson('/dataguru/delete', [
            'id_guru' => $teacher->id,
            'force' => 1,
        ]);
        $forceRes->assertOk();
        $forceRes->assertJsonPath('status', true);
        $this->assertSoftDeleted('teachers', ['id' => $teacher->id]);
    }

    public function test_bulk_destroy_deletes_selected_teachers(): void
    {
        $t1 = Teacher::create(['name' => 'Guru Bulk 1']);
        $t2 = Teacher::create(['name' => 'Guru Bulk 2']);

        $response = $this->postJson(route('cbt.admin.master.guru.bulk_destroy'), [
            'ids' => [$t1->id, $t2->id],
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('total', 2);

        $this->assertSoftDeleted('teachers', ['id' => $t1->id]);
        $this->assertSoftDeleted('teachers', ['id' => $t2->id]);
    }

    public function test_download_template_and_download_data(): void
    {
        Teacher::create(['name' => 'Guru Export Test', 'nip' => '12345']);

        // Template download
        $templateRes = $this->get(route('cbt.admin.master.guru.template'));
        $templateRes->assertOk();
        $templateRes->assertHeader('Content-Disposition', 'attachment; filename="format_import_guru.csv"');

        // Download data JSON
        $dataRes = $this->getJson(route('cbt.admin.master.guru.download_data'));
        $dataRes->assertOk();
        $dataRes->assertJsonPath('status', true);
        $this->assertNotEmpty($dataRes->json('guru'));
    }

    public function test_import_batch_teachers(): void
    {
        $batch = [
            [
                '2' => 'Guru Impor A',
                '3' => '199501012020011001',
                '4' => 'GIA',
                '5' => 'guruimpor_a',
                '6' => 'pass123',
            ],
            [
                '2' => 'Guru Impor B',
                '3' => '199602022021022002',
                '4' => 'GIB',
                '5' => 'guruimpor_b',
                '6' => 'pass123',
            ],
        ];

        $response = $this->postJson(route('cbt.admin.master.guru.import'), [
            'guru' => $batch,
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', true);
        $response->assertJsonPath('total', 2);

        $this->assertDatabaseHas('teachers', ['name' => 'GURU IMPOR A', 'code' => 'GIA']);
        $this->assertDatabaseHas('teachers', ['name' => 'GURU IMPOR B', 'code' => 'GIB']);
        $this->assertDatabaseHas('users', ['username' => 'guruimpor_a', 'role' => 'guru']);
    }

    public function test_assignment_view_preserves_selected_classes_with_alpine(): void
    {
        $teacher = Teacher::create([
            'name' => 'Guru Pemetaan',
            'level' => '4',
            'classroom_id' => $this->classroom->id,
            'assignments' => [
                'mapel_kelas' => [[
                    'id_mapel' => $this->subject->id,
                    'nama_mapel' => $this->subject->name,
                    'kelas' => [$this->classroom->name],
                ]],
                'ekstra_kelas' => [[
                    'id_ekstra' => '1',
                    'nama_ekstra' => 'Pramuka',
                    'kelas' => [$this->classroom->name],
                ]],
            ],
        ]);

        $response = $this->get(route('cbt.admin.master.guru.edit_mapel', $teacher->id));
        $response->assertOk()->assertSee('x-data="penugasanGuru(', false);
        $html = $response->getContent();
        foreach ([
            'mapel_'.$this->subject->id,
            'ekstra_1',
            'km_'.$this->subject->id.'_'.$this->classroom->id,
            'ke_1_'.$this->classroom->id,
        ] as $id) {
            $this->assertMatchesRegularExpression('/id="'.preg_quote($id, '/').'"[^>]*\bchecked\b/', $html);
        }
        $response->assertSee('name="kelasmapel'.$this->subject->id.'[]"', false)
            ->assertSee('name="kelasekstra1[]"', false)
            ->assertSee('mapelClasses['.$this->subject->id.'] = []', false)
            ->assertSee('ekstraClasses[1] = []', false)
            ->assertDontSee('form-check-input', false)
            ->assertDontSee('d-none', false);
    }

    public function test_assignment_view_handles_empty_master_data_and_unset_period(): void
    {
        $teacher = Teacher::create(['name' => 'Guru Tanpa Penugasan']);
        $this->classroom->delete();
        $this->subject->delete();
        $this->year->update(['is_active' => false]);
        $this->semester->update(['is_active' => false]);

        $this->get(route('cbt.admin.master.guru.edit_mapel', $teacher->id))
            ->assertOk()
            ->assertSee('Belum ditetapkan')
            ->assertSee('Belum ada mata pelajaran.')
            ->assertSee('Belum ada kelas / rombel.')
            ->assertSee(':disabled="classes.length === 0"', false);
    }

    public function test_legacy_ci4_routes_serve_dataguru(): void
    {
        $teacher = Teacher::create(['name' => 'Guru Legacy Test', 'nip' => '999999']);

        // /dataguru
        $this->get('/dataguru')->assertOk()->assertSee('Direktori Data Guru');

        // /dataguru/list
        $this->getJson('/dataguru/list')->assertOk()->assertJsonPath('status', true);

        // /dataguru/add
        $this->get('/dataguru/add')->assertOk()->assertSee('Registrasi &amp; Import Data Guru', false);

        // /dataguru/edit/{id}
        $this->get("/dataguru/edit/{$teacher->id}")->assertOk()->assertSee('GURU LEGACY TEST');

        // /dataguru/editmapel/{id}
        $this->get("/dataguru/editmapel/{$teacher->id}")->assertOk()->assertSee('Penugasan Guru');

        // /dataguru/detail/{id}
        $this->get("/dataguru/detail/{$teacher->id}")->assertOk()->assertSee('Integritas Data Guru');
    }
}
