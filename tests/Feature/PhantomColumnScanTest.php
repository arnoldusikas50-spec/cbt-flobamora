<?php

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AppSetting;
use App\Models\Classroom;
use App\Models\ExamActivityLog;
use App\Models\ExamResult;
use App\Models\ExamRoom;
use App\Models\ExamSchedule;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\Kartusoal;
use App\Models\KartusoalItem;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/**
 * Penjaga kelas cacat "kolom bayangan": view yang membaca `$kartu->title` atau
 * `$kartu->tingkat` tidak melempar apa pun — Eloquent mengembalikan null, `?? ''`
 * membuat prefill tampak wajar, dan fitur hilang diam-diam. Sudah terjadi empat kali
 * (`title` vs `judul`, `tingkat` vs `level`, `$sch->name` vs `title`,
 * `$setting->logo_kiri` vs `logo_left`), jadi pindaian statis ini dijadikan test.
 *
 * Hanya variabel yang tipenya pasti per folder/berkas yang diperiksa.
 */
$pemetaan = [
    'kartusoal' => ['$kartu' => Kartusoal::class, '$item' => KartusoalItem::class, '$it' => KartusoalItem::class],
    'banksoal' => ['$bank' => QuestionBank::class, '$soal' => Question::class, '$q' => Question::class],
];

/**
 * Layar turunan ujian (daftar bank, jadwal, monitor, rekap nilai, cetak).
 * Per-berkas, bukan per-folder: variabel yang sama bisa berarti model berbeda —
 * `$s` adalah Subject di bank_soal tetapi ExamSchedule di jadwal.
 */
$pemetaanBerkas = [
    'cbt/admin/dashboard.blade.php' => [
        '$log' => ExamActivityLog::class,
        '$post' => Announcement::class,
        '$schedule' => ExamSchedule::class,
    ],
    'cbt/admin/bank_soal.blade.php' => [
        '$bank' => QuestionBank::class,
        '$b' => QuestionBank::class,
        '$s' => Subject::class,
        '$t' => Teacher::class,
        '$cls' => Classroom::class,
        '$setting' => AppSetting::class,
    ],
    'cbt/admin/jadwal.blade.php' => [
        '$s' => ExamSchedule::class,
        '$b' => QuestionBank::class,
        '$jt' => ExamType::class,
        '$sm' => AcademicSemester::class,
        '$th' => AcademicYear::class,
    ],
    'cbt/admin/nilai.blade.php' => [
        '$res' => ExamResult::class,
        '$sch' => ExamSchedule::class,
        '$selectedSchedule' => ExamSchedule::class,
    ],
    'cbt/admin/pengawas.blade.php' => [
        '$sch' => ExamSchedule::class,
        '$selectedSchedule' => ExamSchedule::class,
        '$r' => ExamRoom::class,
        '$ss' => ExamSession::class,
    ],
    'cbt/admin/cetak.blade.php' => ['$sch' => ExamSchedule::class],
    // Layout admin tidak lagi membaca properti $setting langsung (favicon diambil lewat
    // AppSetting::instance()->urlBerkas()), jadi hanya sidebar yang perlu dipindai.
    'partials/sidebar.blade.php' => ['$aplikasi' => AppSetting::class],
];

/**
 * Atribut yang dipasang runtime — bukan kolom, tapi memang sah dibaca view.
 * Tiap entri butuh alasan; kalau tidak ada alasannya, itu kolom bayangan.
 */
$dinamis = [
    // AdminCbtController::nilai() memecah skor per bentuk soal dari exam_answers.
    ExamResult::class => ['breakdown'],
    // StudentExamController memasang attempt berjalan pada jadwal.
    ExamSchedule::class => ['current_attempt'],
];

/** Kolom nyata + accessor + relasi/metode model — semuanya sah dibaca dari view. */
function propertiDiperbolehkan(string $modelClass): array
{
    $model = new $modelClass;
    $boleh = Schema::getColumnListing($model->getTable());

    foreach (get_class_methods($model) as $metode) {
        $boleh[] = $metode;
    }

    foreach ($model->getMutatedAttributes() as $accessor) {
        $boleh[] = $accessor;
    }

    foreach ($model->getCasts() as $kolom => $cast) {
        if (in_array($cast, ['array', 'json', 'object'], true) || str_starts_with($cast, 'datetime')) {
            $boleh[] = $kolom;
        }
    }

    return array_unique($boleh);
}

/**
 * Kembalikan "berkas $variabel->properti" untuk setiap properti yang bukan
 * kolom/accessor/metode model. Nama berakhiran _count diizinkan: withCount().
 *
 * @param  array<string, class-string>  $variabel
 * @param  array<class-string, array<string>>  $dinamis
 */
function cariPropertiHantu(string $label, string $isi, array $variabel, array $dinamis): array
{
    static $daftar = [];
    $cacat = [];

    foreach ($variabel as $nama => $modelClass) {
        $daftar[$modelClass] ??= propertiDiperbolehkan($modelClass);

        preg_match_all('/'.preg_quote($nama, '/').'->([a-z][a-z0-9_]*)/i', $isi, $cocok);

        foreach (array_unique($cocok[1]) as $properti) {
            $sah = in_array($properti, $daftar[$modelClass], true)
                || str_ends_with($properti, '_count')
                || in_array($properti, $dinamis[$modelClass] ?? [], true);

            if (! $sah) {
                $cacat[] = $label.' '.$nama.'->'.$properti;
            }
        }
    }

    return $cacat;
}

it('tidak membaca kolom yang tidak ada pada model di layar bank soal dan kartu soal', function () use ($pemetaan) {
    $cacat = [];

    foreach ($pemetaan as $folder => $variabel) {
        foreach (glob(resource_path('views/cbt/'.$folder.'/*.blade.php')) as $berkas) {
            $cacat = array_merge(
                $cacat,
                cariPropertiHantu(basename($berkas), (string) file_get_contents($berkas), $variabel, [])
            );
        }
    }

    expect($cacat)->toBe([], 'View membaca properti yang bukan kolom/accessor/relasi model: '.implode(', ', $cacat));
});

it('tidak membaca kolom yang tidak ada pada model di layar turunan ujian', function () use ($pemetaanBerkas, $dinamis) {
    $cacat = [];

    foreach ($pemetaanBerkas as $relatif => $variabel) {
        $berkas = resource_path('views/'.$relatif);

        if (! file_exists($berkas)) {
            // Peta basi: view dihapus atau diganti nama tanpa memberi tahu pindaian.
            $cacat[] = $relatif.' BERKAS-TIDAK-ADA';

            continue;
        }

        $cacat = array_merge(
            $cacat,
            cariPropertiHantu($relatif, (string) file_get_contents($berkas), $variabel, $dinamis)
        );
    }

    expect($cacat)->toBe([], 'View membaca properti yang bukan kolom/accessor/relasi model: '.implode(', ', $cacat));
});

it('memakai nama field yang sama dengan yang dibaca controller kartu soal', function () {
    $form = file_get_contents(resource_path('views/cbt/kartusoal/form.blade.php'));

    // Select harus mengirim "level" (kolom nyata), dan jQuery pembuat judul otomatis
    // harus menunjuk id yang sama — dulu keduanya memakai "tingkat".
    expect($form)->toContain('name="level"')
        ->toContain('#level')
        ->not->toContain('name="tingkat"')
        ->not->toContain('#tingkat');

    $kontroller = file_get_contents(app_path('Http/Controllers/KartusoalController.php'));
    expect($kontroller)->toContain("\$request->input('level')");
});
