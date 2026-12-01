<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\CapaianPembelajaran;
use App\Models\ExamSchedule;
use App\Models\Kartusoal;
use App\Models\NilaiGuru;
use App\Models\Praktik;
use App\Models\QuestionBank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicYearController extends Controller
{
    /**
     * Tampilkan data Tahun Pelajaran dan Semester.
     */
    public function index(): View
    {
        $academicYears = AcademicYear::with('semesters')->latest('year')->get();
        $activeYear = AcademicYear::where('is_active', true)->first();
        $activeSemester = AcademicSemester::where('is_active', true)->with('academicYear')->first();

        return view('cbt.admin.master.tahun', compact('academicYears', 'activeYear', 'activeSemester'));
    }

    /**
     * Download template impor Excel (.xlsx) tahun pelajaran.
     */
    public function downloadTemplate(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return app(\App\Services\Document\OfficeExportService::class)->xlsx(
            ['Tahun Pelajaran', 'Nama Tahun'],
            [
                ['2025/2026', 'TP 2025/2026'],
            ],
            'format_import_tahun.xlsx',
            'Template Import Tahun Pelajaran'
        );
    }

    /**
     * Impor massal tahun pelajaran dari .xlsx/.xls/.csv.
     * Setiap tahun baru otomatis dibuatkan 2 semester (Ganjil & Genap)
     * seperti store() biasa.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file_tahun' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = app(\App\Services\TabularFileParser::class)->rows($request->file('file_tahun'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Berkas tidak dapat dibaca: '.$e->getMessage());
        }

        array_shift($rows);
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $cols) {
            $cols = array_values($cols);
            $year = trim((string) ($cols[0] ?? ''));
            $name = trim((string) ($cols[1] ?? ''));

            if ($year === '') {
                $skipped++;
                continue;
            }

            if (! AcademicYear::where('year', $year)->exists()) {
                $academicYear = AcademicYear::create([
                    'year' => $year,
                    'name' => $name !== '' ? $name : 'Tahun Pelajaran '.$year,
                    'is_active' => false,
                ]);

                AcademicSemester::create([
                    'academic_year_id' => $academicYear->id,
                    'semester' => 'ganjil',
                    'is_active' => false,
                ]);
                AcademicSemester::create([
                    'academic_year_id' => $academicYear->id,
                    'semester' => 'genap',
                    'is_active' => false,
                ]);

                $imported++;
            }
        }

        return redirect()->route('cbt.admin.master.tahun.index')
            ->with('success', "Berhasil mengimpor {$imported} tahun pelajaran".($skipped > 0 ? ", {$skipped} baris dilewati" : '.'));
    }

    /**
     * Simpan Tahun Pelajaran baru beserta 2 semester standar (Ganjil & Genap).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'string', 'max:20', 'unique:academic_years,year'],
            'name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'year.required' => 'Format tahun pelajaran wajib diisi (contoh: 2026/2027).',
            'year.unique' => 'Tahun pelajaran ini sudah terdaftar.',
        ]);

        $yearName = ($validated['name'] ?? '') ?: 'Tahun Pelajaran '.$validated['year'];

        $academicYear = AcademicYear::create([
            'year' => trim($validated['year']),
            'name' => trim($yearName),
            'is_active' => false,
        ]);

        // Buat otomatis 2 semester standar: Ganjil & Genap
        AcademicSemester::create([
            'academic_year_id' => $academicYear->id,
            'semester' => 'ganjil',
            'is_active' => false,
        ]);

        AcademicSemester::create([
            'academic_year_id' => $academicYear->id,
            'semester' => 'genap',
            'is_active' => false,
        ]);

        // Opsi "Tetapkan sebagai Tahun Pelajaran Aktif" pada form — aktifkan
        // tahun baru beserta semester ganjilnya supat bendera is_active ditaburi
        // seluruh modul dengan pasangannya (semester aktif mengikuti tahun).
        if ($request->boolean('is_active')) {
            return $this->setActive($academicYear);
        }

        return redirect()->route('cbt.admin.master.tahun.index')
            ->with('success', "Tahun pelajaran {$academicYear->year} beserta Semester Ganjil & Genap berhasil ditambahkan.");
    }

    /**
     * Perbarui data Tahun Pelajaran.
     */
    public function update(Request $request, AcademicYear $tahun): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'string', 'max:20', 'unique:academic_years,year,'.$tahun->id],
            'name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'year.required' => 'Format tahun pelajaran wajib diisi.',
            'year.unique' => 'Tahun pelajaran ini sudah digunakan.',
        ]);

        $tahun->update([
            'year' => trim($validated['year']),
            'name' => trim($validated['name'] ?: 'Tahun Pelajaran '.$validated['year']),
        ]);

        // Opsi "Tetapkan sebagai Tahun Pelajaran Aktif" pada form saat edit —
        // sama konsepnya: aktifkan tahun beserta semester ganjilnya.
        if ($request->boolean('is_active')) {
            return $this->setActive($tahun);
        }

        return redirect()->route('cbt.admin.master.tahun.index')
            ->with('success', "Tahun pelajaran {$tahun->year} berhasil diperbarui.");
    }

    /**
     * Tetapkan Tahun Pelajaran sebagai aktif.
     */
    public function setActive(AcademicYear $tahun): RedirectResponse
    {
        AcademicYear::query()->update(['is_active' => false]);
        $tahun->update(['is_active' => true]);

        // Pastikan semester ganjil pada tahun ini menjadi aktif jika belum ada semester aktif
        $semester = $tahun->semesters()->where('semester', 'ganjil')->first();
        if ($semester) {
            AcademicSemester::query()->update(['is_active' => false]);
            $semester->update(['is_active' => true]);
        }

        // Sinkronkan ke AppSetting
        $setting = AppSetting::instance();
        $setting->update([
            'academic_year_id' => $tahun->id,
            'academic_semester_id' => $semester?->id,
        ]);

        return redirect()->route('cbt.admin.master.tahun.index')
            ->with('success', "Tahun pelajaran {$tahun->year} sekarang aktif.");
    }

    /**
     * Tetapkan Semester sebagai aktif.
     */
    public function setSemesterActive(AcademicSemester $semester): RedirectResponse
    {
        // 1. Nonaktifkan semester lain
        AcademicSemester::query()->update(['is_active' => false]);
        $semester->update(['is_active' => true]);

        // 2. Pastikan tahun pelajarannya juga aktif
        AcademicYear::query()->update(['is_active' => false]);
        $semester->academicYear()->update(['is_active' => true]);

        // 3. Sinkronkan ke AppSetting
        $setting = AppSetting::instance();
        $setting->update([
            'academic_year_id' => $semester->academic_year_id,
            'academic_semester_id' => $semester->id,
        ]);

        $smtName = ucfirst($semester->semester);
        $tpName = $semester->academicYear->year;

        return redirect()->route('cbt.admin.master.tahun.index')
            ->with('success', "Semester {$smtName} ({$tpName}) sekarang aktif.");
    }

    /**
     * Hapus Tahun Pelajaran.
     */
    public function destroy(AcademicYear $tahun): RedirectResponse
    {
        if ($tahun->is_active) {
            return back()->with('error', 'Tahun pelajaran yang sedang aktif tidak dapat dihapus.');
        }

        $year = $tahun->year;
        $semesterIds = $tahun->semesters()->pluck('id')->all();

        // Dibaca pada DUA kolom periode: baris bisa menunjuk semester tahun ini sambil
        // menyimpan kolom tahun kosong, dan FK SET NULL membuang penunjuknya tanpa suara.
        // withTrashed karena baris soft-delete masih ada di tabel dan FK-nya masih berlaku.
        foreach ([
            'Jadwal Ujian' => ExamSchedule::withTrashed(),
            'Bank Soal' => QuestionBank::withTrashed(),
            'Kartu Soal' => Kartusoal::withTrashed(),
            'Ujian Praktik' => Praktik::withTrashed(),
            'Pengaturan Aplikasi' => AppSetting::query(),
        ] as $label => $query) {
            $dipakai = (clone $query)->where('academic_year_id', $tahun->id)->exists()
                || (clone $query)->whereIn('academic_semester_id', $semesterIds)->exists();

            if ($dipakai) {
                return back()->with('error', "Tahun pelajaran {$year} tidak dapat dihapus karena masih digunakan pada data {$label}.");
            }
        }

        // Kolom periode di buku nilai dan TP memakai 0-sentinel tanpa FK: penghapusan
        // meninggalkan penunjuk yatim yang juga membuka duplikat pada indeks unik ledger.
        $jumlahNilai = NilaiGuru::where('academic_year_id', $tahun->id)
            ->orWhereIn('academic_semester_id', $semesterIds)->count();
        $jumlahCp = CapaianPembelajaran::where('academic_year_id', $tahun->id)
            ->orWhereIn('academic_semester_id', $semesterIds)->count();

        if ($jumlahNilai > 0 || $jumlahCp > 0) {
            return back()->with('error', "Tahun pelajaran {$year} tidak dapat dihapus karena masih dipakai {$jumlahNilai} baris buku nilai guru dan {$jumlahCp} capaian pembelajaran.");
        }

        $tahun->semesters()->delete();
        $tahun->delete();

        return redirect()->route('cbt.admin.master.tahun.index')
            ->with('success', "Tahun pelajaran {$year} beserta data semesternya berhasil dihapus.");
    }
}
