<?php

use App\Models\Kurikulum\ModelPembelajaran;
use App\Models\Kurikulum\ModulAjar;
use App\Models\Kurikulum\ModulTemplate;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\GeminiClient;
use App\Services\Kurikulum\ModulAjarGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Bila satu bagian lampiran gagal, bagian lain tetap dibuat dan kegagalannya
 * dilaporkan di akhir.
 */
test('bagian lampiran yang gagal tidak menghentikan bagian lain', function () {
    config(['ai.gemini.api_key' => 'test-gemini-key']);

    School::create(['name' => 'SMAN Uji', 'jenjang' => 'SMA', 'menit_per_jp' => 45, 'maks_jp_per_pertemuan' => 5]);
    $subject = Subject::create(['code' => 'IPA', 'name' => 'IPA', 'short_name' => 'IPA', 'kktp' => 75]);
    $model = ModelPembelajaran::create([
        'kode' => 'pbl',
        'nama' => 'Problem Based Learning',
        'sintaks' => [['urutan' => 1, 'nama' => 'Orientasi', 'pengalaman' => ['memahami'], 'bobot_waktu' => 100]],
        'diverifikasi' => true,
    ]);
    $template = ModulTemplate::create([
        'kode' => 'ma-klasik',
        'nama' => 'Modul Ajar Klasik',
        'struktur' => ['bagian' => [['kunci' => 'lamp_materi', 'judul' => 'Lampiran Materi', 'sumber' => 'ai']]],
        'aktif' => true,
    ]);

    $user = User::create([
        'name' => 'Guru Uji',
        'username' => 'guruuji',
        'email' => 'guruuji@test.id',
        'password' => bcrypt('x'),
        'role' => 'guru',
        'is_active' => true,
    ]);
    $teacher = Teacher::create(['user_id' => $user->id, 'name' => 'Guru Uji']);

    $tp = TujuanPembelajaran::create([
        'teacher_id' => $teacher->id,
        'mapel_id' => $subject->id,
        'kode' => 'IPA-10-01',
        'deskripsi' => 'Menganalisis unsur cuaca dan iklim.',
        'jp' => 2,
        'status' => 'approved',
        'is_active' => true,
    ]);

    $modul = ModulAjar::create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'model_pembelajaran_id' => $model->id,
        'modul_template_id' => $template->id,
        'judul' => 'Cuaca dan Iklim',
        'fase' => 'E',
        'tingkat' => '10',
        'kktp' => 75,
        'status' => 'draft',
    ]);
    $modul->modulTp()->create(['tujuan_pembelajaran_id' => $tp->id, 'urutan' => 1, 'jp_atp' => 2]);

    // LKPD selalu gagal; bagian lain menjawab dengan skema yang sah.
    app()->instance(GeminiClient::class, new class extends GeminiClient
    {
        public function kirimJson(string $apiKey, string $prompt, int $maxOutputTokens = 1024, ?string $systemInstruction = null): array
        {
            $this->lastModel = 'gemini-test';
            $this->lastUsage = ['promptTokenCount' => 10, 'candidatesTokenCount' => 20, 'totalTokenCount' => 30];

            if (str_contains($prompt, '"lkpd"')) {
                throw new RuntimeException('Gemini gagal untuk LKPD.');
            }

            if (str_contains($prompt, '"media"')) {
                return ['media' => [['jenis' => 'digital', 'nama' => 'Slide pemantik', 'fungsi' => 'Pemantik', 'tahap_kegiatan' => 'Kegiatan Awal']]];
            }

            if (str_contains($prompt, '"refleksi"')) {
                return [
                    'refleksi' => [
                        'guru' => ['a', 'b', 'c', 'd', 'e'],
                        'murid' => ['a', 'b', 'c', 'd', 'e'],
                    ],
                    'glosarium' => [['istilah' => 'Iklim', 'definisi' => 'Rata-rata cuaca jangka panjang.']],
                ];
            }

            return ['bagian' => [['judul' => 'Unsur Cuaca', 'paragraf' => ['Cuaca adalah keadaan atmosfer harian.']]]];
        }
    });

    $hasil = app(ModulAjarGenerator::class)->generateLampiranPelengkap($modul, $user);

    expect($hasil['gagal'])->toHaveKey('LKPD')
        ->and($hasil['gagal']['LKPD'])->toContain('Gemini gagal untuk LKPD.')
        ->and($hasil['berhasil'])->toContain('Materi Ajar')
        ->and($hasil['berhasil'])->toContain('Media Pembelajaran')
        ->and($hasil['berhasil'])->toContain('Refleksi & Glosarium');

    $jenis = $modul->lampiran()->pluck('jenis')->all();

    expect($jenis)->toContain('materi')
        ->and($jenis)->toContain('media')
        ->and($jenis)->not->toContain('lkpd');

    $bagian = $modul->fresh()->bagian;

    expect($bagian['refleksi']['guru'])->toHaveCount(5)
        ->and($bagian['glosarium'])->toHaveCount(1);
});
