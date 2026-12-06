<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Kurikulum\SebaranMateri;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\School;
use App\Models\Subject;
use App\Models\Teacher;
use App\Services\DocumentPdfService;
use App\Services\Kurikulum\SebaranGeneratorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * Manajemen Sebaran Materi & Alokasi Waktu Efektif (RPE & Program Semester).
 */
class SebaranMateriController extends Controller
{
    public function __construct(private SebaranGeneratorService $generator) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $bebas = $user->hasRole(['admin', 'panitia']);
        $guru = $bebas ? null : Teacher::where('user_id', $user->id)->first();

        $query = SebaranMateri::query()
            ->with(['subject:id,name,code', 'teacher:id,name'])
            ->withCount('modulAjar')
            ->orderByDesc('updated_at');

        if (! $bebas) {
            if ($guru) {
                $query->where('teacher_id', $guru->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $list = $query->paginate(20);
        $subjects = Subject::orderBy('name')->get(['id', 'name', 'code']);
        $teachers = $bebas ? Teacher::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();

        if ($request->wantsJson() || $request->boolean('json')) {
            return response()->json(['list' => $list]);
        }

        return view('guru.sebaran.index', compact('list', 'subjects', 'teachers', 'bebas'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'nama_dokumen' => 'required|string|max:255',
            'fase' => 'required|string|max:5',
            'tingkat' => 'required|string|max:20',
            'semester' => 'required|in:ganjil,genap',
            'jp_per_minggu' => 'required|integer|min:1|max:12',
            'total_minggu_semester' => 'required|integer|min:10|max:26',
            'minggu_tidak_efektif' => 'required|integer|min:0|max:10',
            'fokus_materi' => 'nullable|string|max:1000',
            'use_ai' => 'boolean',
        ]);

        $user = $request->user();
        $bebas = $user->hasRole(['admin', 'panitia']);
        if ($bebas) {
            $guru = ! empty($data['teacher_id'])
                ? Teacher::findOrFail((int) $data['teacher_id'])
                : (Teacher::where('user_id', $user->id)->first() ?? Teacher::first());
            abort_if(! $guru, 422, 'Data guru belum tersedia.');
        } else {
            $guru = Teacher::where('user_id', $user->id)->firstOrFail();
        }

        $subject = Subject::findOrFail($data['subject_id']);
        $tpList = TujuanPembelajaran::query()
            ->tp()
            ->milikGuru($guru->id)
            ->where('mapel_id', $subject->id)
            ->orderBy('urutan')
            ->get();

        $hasil = $this->generator->generate($subject, $user, [
            'fase' => $data['fase'],
            'tingkat' => $data['tingkat'],
            'semester' => $data['semester'],
            'jp_per_minggu' => $data['jp_per_minggu'],
            'total_minggu_semester' => $data['total_minggu_semester'],
            'minggu_tidak_efektif' => $data['minggu_tidak_efektif'],
            'fokus_materi' => $data['fokus_materi'] ?? '',
            'use_ai' => $data['use_ai'] ?? true,
        ], $tpList);

        $mggEfektif = max(1, $data['total_minggu_semester'] - $data['minggu_tidak_efektif']);
        $jpTotal = $data['total_minggu_semester'] * $data['jp_per_minggu'];
        $jpNonEfektif = $data['minggu_tidak_efektif'] * $data['jp_per_minggu'];
        $jpEfektif = $mggEfektif * $data['jp_per_minggu'];

        $kode = sprintf(
            'SEB-%s-%s-%04d',
            strtoupper(substr($subject->code ?: 'MPL', 0, 4)),
            date('Y'),
            (SebaranMateri::max('id') ?? 0) + 1
        );

        $sebaran = SebaranMateri::create([
            'kode_sebaran' => $kode,
            'nama_dokumen' => $data['nama_dokumen'],
            'teacher_id' => $guru->id,
            'subject_id' => $subject->id,
            'academic_year_id' => 0,
            'academic_semester_id' => $data['semester'] === 'genap' ? 2 : 1,
            'fase' => $data['fase'],
            'tingkat' => $data['tingkat'],
            'jp_per_minggu' => $data['jp_per_minggu'],
            'total_minggu_semester' => $data['total_minggu_semester'],
            'minggu_tidak_efektif' => $data['minggu_tidak_efektif'],
            'minggu_efektif' => $mggEfektif,
            'jp_total' => $jpTotal,
            'jp_tidak_efektif' => $jpNonEfektif,
            'jp_efektif' => $jpEfektif,
            'rpe_data' => $hasil['rpe_data'],
            'materi_units' => $hasil['materi_units'],
            'status' => 'draft',
            'ai_generated' => $hasil['ai_generated'],
        ]);

        return response()->json(['ok' => true, 'sebaran' => $sebaran], 201);
    }

    public function show(Request $request, SebaranMateri $sebaran)
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->load(['subject', 'teacher', 'modulAjar']);

        $tpTotal = TujuanPembelajaran::query()
            ->tp()
            ->milikGuru($sebaran->teacher_id)
            ->where('mapel_id', $sebaran->subject_id)
            ->count();

        $coveredIds = collect($sebaran->materi_units ?? [])
            ->flatMap(fn ($u) => (array) ($u['tp_ids'] ?? []))
            ->filter()
            ->unique()
            ->count();

        return view('guru.sebaran.detail', [
            'sebaran' => $sebaran,
            'rpeData' => (array) ($sebaran->rpe_data ?? []),
            'materiUnits' => (array) ($sebaran->materi_units ?? []),
            'tpTotal' => $tpTotal,
            'tpCovered' => $coveredIds,
        ]);
    }

    public function duplicate(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);
        $copy = $sebaran->replicate(['kode_sebaran', 'created_at', 'updated_at']);
        $copy->kode_sebaran = $sebaran->kode_sebaran.'-COPY-'.rand(10, 99);
        $copy->nama_dokumen = $sebaran->nama_dokumen.' (Salinan)';
        $copy->status = 'draft';
        $copy->save();

        return response()->json(['ok' => true, 'sebaran' => $copy], 201);
    }

    public function destroy(Request $request, SebaranMateri $sebaran): JsonResponse
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->delete();

        return response()->json(['ok' => true]);
    }

    public function exportPdf(Request $request, SebaranMateri $sebaran, DocumentPdfService $pdf)
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->load(['subject', 'teacher']);
        $sekolah = School::first();
        $appSetting = AppSetting::instance();

        $view = view('guru.sebaran.export_pdf', [
            'sebaran' => $sebaran,
            'rpeData' => (array) ($sebaran->rpe_data ?? []),
            'materiUnits' => (array) ($sebaran->materi_units ?? []),
            'namaSekolah' => $sekolah?->name ?: ($appSetting->namaSekolah() ?: '-'),
            'kepalaSekolah' => $sekolah?->headmaster_name ?: ($appSetting->headmaster_name ?: '-'),
            'nipKepala' => $sekolah?->headmaster_nip ?: ($appSetting->headmaster_nip ?: '-'),
            'kotaTtd' => $sekolah?->kota_tanda_tangan ?: ($appSetting->village ?: 'Nunuanah'),
        ]);

        $slug = Str::slug($sebaran->nama_dokumen) ?: 'sebaran-materi';

        return $pdf->download($view, "sebaran-{$slug}.pdf", 'portrait');
    }

    public function exportWord(Request $request, SebaranMateri $sebaran)
    {
        $this->authorizeView($request, $sebaran);
        $sebaran->load(['subject', 'teacher']);
        $sekolah = School::first();
        $appSetting = AppSetting::instance();
        $namaSekolah = $sekolah?->name ?: ($appSetting->namaSekolah() ?: '-');

        Settings::setOutputEscapingEnabled(true);
        $word = new PhpWord();
        $word->setDefaultFontName('Calibri');
        $word->setDefaultFontSize(10);
        $section = $word->addSection(['marginTop' => 1020, 'marginBottom' => 1020, 'marginLeft' => 1134, 'marginRight' => 1134]);

        $section->addText('SEBARAN MATERI & RINCIAN PEKAN EFEKTIF (RPE)', ['bold' => true, 'size' => 13, 'color' => '1E3A8A'], ['alignment' => Jc::CENTER]);
        $section->addText($sebaran->nama_dokumen, ['bold' => true, 'size' => 11, 'color' => '1E40AF'], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        $section->addText("Satuan Pendidikan : {$namaSekolah}");
        $section->addText('Mata Pelajaran    : '.($sebaran->subject?->name ?? '-'));
        $section->addText("Fase / Kelas      : Fase {$sebaran->fase} / {$sebaran->tingkat}");
        $section->addText("Jam Efektif       : {$sebaran->jp_efektif} JP ({$sebaran->minggu_efektif} Pekan x {$sebaran->jp_per_minggu} JP)");
        $section->addTextBreak(1);

        $section->addText('1. Rincian Pekan Efektif (RPE)', ['bold' => true, 'size' => 11, 'color' => '1E40AF']);
        $t1 = $section->addTable(['borderSize' => 6, 'borderColor' => '93C5FD', 'cellMargin' => 80]);
        $t1->addRow();
        foreach (['No', 'Bulan', 'Jml Minggu', 'Minggu Efektif', 'Keterangan Non-Efektif'] as $h) {
            $t1->addCell(1900, ['bgColor' => '2563EB'])->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
        }
        foreach ((array) ($sebaran->rpe_data ?? []) as $i => $r) {
            $t1->addRow();
            $t1->addCell(800)->addText((string) ($i + 1), ['size' => 9]);
            $t1->addCell(2000)->addText((string) ($r['bulan'] ?? '-'), ['bold' => true, 'size' => 9]);
            $t1->addCell(1600)->addText((string) ($r['total_minggu'] ?? 0), ['size' => 9]);
            $t1->addCell(1800)->addText((string) ($r['minggu_efektif'] ?? 0), ['bold' => true, 'size' => 9]);
            $t1->addCell(3300)->addText((string) ($r['kegiatan_non_efektif'] ?? '-'), ['size' => 9]);
        }

        $section->addTextBreak(1);
        $section->addText('2. Peta Distribusi Lingkup Materi & Alokasi Pertemuan', ['bold' => true, 'size' => 11, 'color' => '1E40AF']);
        $t2 = $section->addTable(['borderSize' => 6, 'borderColor' => '93C5FD', 'cellMargin' => 80]);
        $t2->addRow();
        foreach (['No', 'Unit Materi', 'Kesulitan', 'Alokasi JP', 'Pertemuan'] as $h) {
            $t2->addCell(1900, ['bgColor' => '2563EB'])->addText($h, ['bold' => true, 'color' => 'FFFFFF', 'size' => 9]);
        }
        foreach ((array) ($sebaran->materi_units ?? []) as $i => $u) {
            $t2->addRow();
            $t2->addCell(800)->addText((string) ($i + 1), ['size' => 9]);
            $t2->addCell(4000)->addText((string) ($u['nama_unit'] ?? '-'), ['bold' => true, 'size' => 9]);
            $t2->addCell(1500)->addText(ucfirst((string) ($u['tingkat_kesulitan'] ?? 'sedang')), ['size' => 9]);
            $t2->addCell(1600)->addText(($u['alokasi_jp'] ?? 0).' JP', ['size' => 9]);
            $t2->addCell(1600)->addText(($u['jumlah_pertemuan'] ?? 1).' Pertemuan', ['size' => 9]);
        }

        $path = storage_path("app/exports/sebaran-{$sebaran->id}.docx");
        @mkdir(dirname($path), 0775, true);
        IOFactory::createWriter($word, 'Word2007')->save($path);

        return response()->download($path, "sebaran-{$sebaran->kode_sebaran}.docx")->deleteFileAfterSend(true);
    }

    private function authorizeView(Request $request, SebaranMateri $sebaran): void
    {
        $user = $request->user();
        if ($user->hasRole(['admin', 'panitia'])) {
            return;
        }
        $guru = Teacher::where('user_id', $user->id)->first();
        abort_unless($guru && (int) $sebaran->teacher_id === (int) $guru->id, 403);
    }
}
