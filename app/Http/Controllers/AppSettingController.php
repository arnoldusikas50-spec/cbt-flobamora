<?php

namespace App\Http\Controllers;

use App\Models\AcademicSemester;
use App\Models\AcademicYear;
use App\Models\AppSetting;
use App\Models\Teacher;
use App\Rules\PeriodeSelaras;
use App\Services\GeminiClient;
use App\Services\TelegramService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AppSettingController extends Controller
{
    /**
     * Display settings page.
     */
    public function index(): View
    {
        $setting = AppSetting::instance();
        $academicYears = AcademicYear::orderBy('year', 'desc')->get();
        $academicSemesters = AcademicSemester::with('academicYear')->get();

        // Operasi default kedua kolom periode: tahun yang tersimpan di setting,
        // atau tahun terbaru di daftar — dan semester ganjilnya (konvensi
        // pasangan aktif), supay kedua pilihan tertampil selaras saat admin
        // menyimpan tanpa mengubah keduanya.
        $periodeYear = $setting->academic_year_id ?: $academicYears->first()?->id;
        $periodeSemester = $setting->academic_semester_id
            ?: AcademicSemester::where('academic_year_id', $periodeYear)->where('semester', 'ganjil')->value('id');

        // Pejabat diambil dari master guru: Kepala Sekolah adalah guru
        // ber-level '5', proktor bisa guru mana pun. Dropdown diisi dari
        // sini supaya nama/NIP tidak diketik ulang dan bisa meleset.
        $kepalaSekolahs = Teacher::where('level', '5')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'nip']);
        $guruOptions = Teacher::where('is_active', true)->orderBy('name')->get(['id', 'name', 'nip']);

        return view('cbt.admin.setting.index', compact(
            'setting', 'academicYears', 'academicSemesters', 'periodeYear', 'periodeSemester',
            'kepalaSekolahs', 'guruOptions'
        ));
    }

    /**
     * Update settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $setting = AppSetting::instance();

        // Layar pengaturan bisa mengirim sebelah kolom periode saja, jadi pasangan
        // diperiksa terhadap nilai yang benar-benar akan tersimpan.
        foreach (['academic_year_id', 'academic_semester_id'] as $kolom) {
            if (! $request->has($kolom) && $setting->{$kolom}) {
                $request->merge([$kolom => $setting->{$kolom}]);
            }
        }

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:150'],
            'school_name' => ['required', 'string', 'max:150'],
            'school_code' => ['nullable', 'string', 'max:30'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'nss' => ['nullable', 'string', 'max:30'],
            'jenjang' => ['nullable', 'string', 'max:20'],
            'headmaster_name' => ['nullable', 'string', 'max:100'],
            'headmaster_nip' => ['nullable', 'string', 'max:40'],
            'proctor_name' => ['nullable', 'string', 'max:100'],
            'proctor_nip' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string'],
            'village' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:15'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
            'website' => ['nullable', 'string', 'max:150'],
            'telegram_bot_token' => ['sometimes', 'nullable', 'string', 'max:255'],
            'telegram_chat_id' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gemini_api_key' => ['sometimes', 'nullable', 'string', 'max:255'],
            'gemini_model' => ['sometimes', 'nullable', 'string', 'max:80'],
            'clear_gemini_api_key' => ['sometimes', 'boolean'],
            'maintenance_aktif' => ['sometimes', 'boolean'],
            'maintenance_pesan' => ['sometimes', 'nullable', 'string'],
            'maintenance_sampai' => ['sometimes', 'nullable', 'date'],
            'ba_aktif' => ['sometimes', 'nullable', 'integer', 'in:1,2'],
            'ba_waktu' => ['sometimes', 'nullable', 'date'],
            'academic_year_id' => ['nullable', 'exists:academic_years,id'],
            'academic_semester_id' => ['nullable', 'exists:academic_semesters,id', new PeriodeSelaras],
        ]);

        // Bendera is_active dibaca lintas modul sebagai "periode aktif", jadi tahun aktif
        // harus mengikuti tahun pemilik semester yang dipilih, bukan pilihan terpisah.
        if (! empty($validated['academic_semester_id'])) {
            $tahunSemester = AcademicSemester::tahunDariSemester($validated['academic_semester_id']);

            if ($tahunSemester !== null) {
                $validated['academic_year_id'] = $tahunSemester;
            }
        }

        if (! empty($validated['clear_gemini_api_key'])) {
            $validated['gemini_api_key'] = null;
        } elseif (array_key_exists('gemini_api_key', $validated) && trim((string) $validated['gemini_api_key']) === '') {
            unset($validated['gemini_api_key']);
        }
        unset($validated['clear_gemini_api_key']);

        $setting->update($validated);

        // Update active academic year & semester if specified
        if (! empty($validated['academic_year_id'])) {
            AcademicYear::query()->update(['is_active' => false]);
            AcademicYear::where('id', $validated['academic_year_id'])->update(['is_active' => true]);
        }

        if (! empty($validated['academic_semester_id'])) {
            AcademicSemester::query()->update(['is_active' => false]);
            AcademicSemester::where('id', $validated['academic_semester_id'])->update(['is_active' => true]);
        }

        return redirect()->back()->with('success', 'Pengaturan aplikasi dan data sekolah berhasil diperbarui.');
    }

    /**
     * Upload logo or asset file.
     */
    public function uploadAsset(Request $request): JsonResponse
    {
        $request->validate([
            'field' => ['required', 'in:'.implode(',', AppSetting::BERKAS)],
            'file' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $field = $request->input('field');
        $file = $request->file('file');

        $uploadDir = public_path('uploads/settings');
        if (! File::exists($uploadDir)) {
            File::makeDirectory($uploadDir, 0755, true);
        }

        // Ekstensi diambil dari isi berkas, bukan dari nama yang dikirim klien: aturan
        // `mimes` memeriksa isinya, jadi menyalin nama klien akan menyimpan berkas
        // ber-isi PNG/HTML poliglot sebagai .html di folder yang tersaji publik.
        $ekstensi = strtolower((string) $file->guessExtension());
        $filename = $field.'_'.time().'.'.($ekstensi !== '' ? $ekstensi : 'png');
        copy($file->getRealPath(), $uploadDir.DIRECTORY_SEPARATOR.$filename);

        $relativePath = 'uploads/settings/'.$filename;

        $setting = AppSetting::instance();
        $setting->update([$field => $relativePath]);

        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil diunggah.',
            'path' => asset($relativePath),
            'field' => $field,
        ]);
    }

    /**
     * Kirim pesan tes Telegram untuk memverifikasi konfigurasi bot.
     */
    public function telegramTest(Request $request, TelegramService $telegram): JsonResponse
    {
        $request->validate([
            'message' => ['sometimes', 'string', 'max:1000'],
        ]);

        $result = $telegram->send(
            $request->input('message', '<b>🔧 Tes Pesan Telegram</b>\n\nIntegrasi notifikasi Telegram CBT berhasil dihubungkan.')
        );

        return response()->json([
            'success' => $result['ok'],
            'message' => $result['message'],
            'data' => $result['data'] ?? null,
        ]);
    }

    /**
     * Uji koneksi API Gemini AI memakai kunci pada permintaan atau yang tersimpan.
     */
    public function geminiTest(Request $request, GeminiClient $gemini): JsonResponse
    {
        $request->validate([
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $setting = AppSetting::instance();
        $apiKey = trim((string) ($request->input('gemini_api_key') ?: $setting->gemini_api_key ?: config('ai.gemini.api_key', '')));

        if ($apiKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Kunci API Gemini belum diisi. Masukkan kunci API lalu coba lagi.',
            ], 422);
        }

        try {
            $hasil = $gemini->kirimJson($apiKey, 'Balas hanya dengan JSON objek {"status":"ok"} tanpa teks lain.', 64);
            $ok = ! empty($hasil);

            return response()->json([
                'success' => $ok,
                'message' => $ok
                    ? 'Koneksi API Gemini AI berhasil dan siap digunakan.'
                    : 'Gemini merespons, tetapi format jawaban tidak terbaca.',
            ], $ok ? 200 : 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Koneksi Gemini gagal: '.$e->getMessage(),
            ], 422);
        }
    }
}
