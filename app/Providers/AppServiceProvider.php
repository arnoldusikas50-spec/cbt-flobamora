<?php

namespace App\Providers;

use App\Models\ExamAnswer;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\QuestionBank;
use App\Models\Kurikulum\TujuanPembelajaran;
use App\Models\User;
use App\Policies\ExamResultPolicy;
use App\Policies\ExamSchedulePolicy;
use App\Policies\QuestionBankPolicy;
use App\Policies\TujuanPolicy;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $helpers = app_path('helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');
        CarbonImmutable::setLocale('id');
        // PHP Windows tanpa curl.cainfo membuat request HTTPS keluar gagal dengan
        // cURL error 60. Pakai bundle CA proyek agar verifikasi TLS tetap aktif.
        $caBundle = (string) config('cbt.http.ca_bundle');

        if ($caBundle !== '' && is_file($caBundle)) {
            Http::globalOptions(['verify' => $caBundle]);
        }

        // Tanpa ini ->links() memakai view bawaan framework: label Inggris
        // ("« Previous" / "Next »"), palet gray/blue, dan teks "Showing ... results"
        // di layar yang seluruh lainnya memakai kosakata rumah.
        Paginator::defaultView('pagination::cbt');

        // Seluruh layar admin memakai komponen anonim <x-admin::...> dari
        // resources/views/components/admin; tanpa registrasi namespace ini
        // Blade melempar "Unable to locate ... component [admin::stat-card]".
        Blade::anonymousComponentNamespace('components/admin', 'admin');

        // TujuanPolicy dipanggil langsung oleh controller TP; pendaftaran ini
        // untuk jalur Gate::authorize di masa depan.
        Gate::policy(TujuanPembelajaran::class, TujuanPolicy::class);
        Gate::policy(QuestionBank::class, QuestionBankPolicy::class);
        Gate::policy(ExamSchedule::class, ExamSchedulePolicy::class);
        Gate::policy(ExamResult::class, ExamResultPolicy::class);

        Gate::define('grade-essay', function (?User $user, ExamAnswer $answer): bool {
            if (! $user) {
                return false;
            }

            if ($user->hasRole(['admin', 'panitia'])) {
                return true;
            }

            // Guru hanya boleh menilai essay pada bank soal miliknya sendiri
            if ($user->hasRole('guru') && $user->teacher) {
                $bank = $answer->question->questionBank;

                return $bank && $bank->teacher_id === $user->teacher->id;
            }

            return false;
        });
    }
}
