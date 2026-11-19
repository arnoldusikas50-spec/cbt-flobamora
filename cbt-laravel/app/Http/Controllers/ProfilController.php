<?php

namespace App\Http\Controllers;

use App\Actions\User\GantiKredensialAction;
use App\Actions\User\HapusDokumenProfilAction;
use App\Actions\User\PerbaruiProfilAction;
use App\Actions\User\SimpanFotoProfilAction;
use App\Actions\User\SimpanKunciGeminiAction;
use App\Actions\User\SimpanTandaTanganAction;
use App\Actions\User\UnggahDokumenProfilAction;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ProfilBerkasService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Portal mandiri (port CI4 Controllers\Guru + Frontend\Profile).
 *
 * CI4 mempunyai dua halaman profil yang saling tidak terhubung: `Guru` untuk guru dan
 * `Frontend\Profile` untuk siswa. Keduanya menulis hasil POST mentah ke tabel master, dan
 * `Guru::saveApiKey` menjalankan ALTER TABLE saat halaman dibuka. Port ini memakai satu
 * kendali dengan tiga aturan tetap: hanya kolom whitelisted yang boleh ditulis, berkas
 * hanya boleh berada di bawah folder milik pengguna itu sendiri, dan kunci API tidak pernah
 * dikirim kembali ke browser.
 */
class ProfilController extends Controller
{
    public function __construct(
        private readonly PerbaruiProfilAction $profil,
        private readonly GantiKredensialAction $kredensial,
        private readonly SimpanFotoProfilAction $foto,
        private readonly SimpanTandaTanganAction $tandaTangan,
        private readonly UnggahDokumenProfilAction $dokumen,
        private readonly HapusDokumenProfilAction $hapusDokumen,
        private readonly SimpanKunciGeminiAction $kunci,
        private readonly ProfilBerkasService $berkas
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $guru = $this->biodata($user);

        return view('cbt.profil.index', [
            'user' => $user,
            'guru' => $guru,
            'foto' => $this->berkas->url($guru?->photo),
            'tandaTangan' => $this->berkas->url($guru?->signature),
            'dokumen' => (array) ($guru?->documents ?? []),
            'kunciSamaran' => $this->kunci->samaran($guru?->gemini_api_key),
            'batas' => $this->batas(),
        ]);
    }

    public function identitas(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        $input = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:25'],
            'gender' => ['nullable', 'in:L,P'],
            'religion' => ['nullable', 'string', 'max:30'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->jalankan(
            fn () => $this->profil->execute($user, $this->baris($user), $input),
            'Profil berhasil diperbarui.'
        );
    }

    public function akun(Request $request): RedirectResponse
    {
        $user = $this->hakAkses($request);

        $input = $request->validate([
            'username' => ['nullable', 'string', 'min:3', 'max:50'],
            'current_password' => ['required', 'string'],
            'new_password' => ['nullable', 'string', 'min:'.(int) config('cbt.security.password_min_length'), 'max:100'],
        ]);

        return $this->jalankan(
            fn () => $this->kredensial->execute($user, $input, $request->ip()),
            'Kredensial akun berhasil diperbarui.'
        );
    }

    public function unggahFoto(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        // Ekstensi dan isi diperiksa ProfilBerkasService (dengan pesan yang lebih rinci);
        // max: di sini memakai angka config yang sama agar unggahan raksasa berhenti lebih awal.
        $request->validate(['berkas' => ['required', 'file', 'max:'.(int) (config('cbt.profile.photo_max_size') / 1024)]]);

        return $this->jalankan(
            fn () => $this->foto->execute($user, $this->baris($user), $request->file('berkas')),
            'Foto profil tersimpan.'
        );
    }

    public function hapusFoto(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        return $this->jalankan(
            fn () => $this->foto->execute($user, $this->baris($user), null),
            'Foto profil dihapus.'
        );
    }

    public function tandaTangan(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        $input = $request->validate([
            'data_uri' => ['nullable', 'string', 'max:2000000'],
        ]);

        return $this->jalankan(
            fn () => $this->tandaTangan->execute($user, $this->baris($user), $input['data_uri'] ?? null),
            ($input['data_uri'] ?? '') === '' ? 'Tanda tangan dihapus.' : 'Tanda tangan tersimpan.'
        );
    }

    public function unggahDokumen(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        $input = $request->validate([
            'kelompok' => ['required', 'in:'.implode(',', UnggahDokumenProfilAction::KELOMPOK)],
            'berkas' => ['required', 'file', 'max:'.(int) (config('cbt.profile.document_max_size') / 1024)],
        ]);

        return $this->jalankan(
            fn () => $this->dokumen->execute($user, $this->baris($user), $input['kelompok'], $request->file('berkas')),
            'Dokumen berhasil diunggah.'
        );
    }

    public function hapusDokumen(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        $input = $request->validate(['path' => ['required', 'string', 'max:500']]);

        return $this->jalankan(
            fn () => $this->hapusDokumen->execute($user, $this->baris($user), $input['path']),
            'Dokumen dihapus.'
        );
    }

    public function kunciGemini(Request $request): RedirectResponse
    {
        $user = $this->hanyaGuru($request);

        $input = $request->validate([
            'api_key' => ['nullable', 'string', 'max:400'],
            'uji' => ['nullable', 'boolean'],
        ]);

        $kunci = trim((string) ($input['api_key'] ?? ''));

        if ($kunci === '') {
            return $this->jalankan(
                fn () => $this->kunci->execute($user, $this->baris($user), null),
                'Kunci API dihapus — kembali memakai kunci sistem.'
            );
        }

        return $this->jalankan(
            fn () => $this->kunci->execute($user, $this->baris($user), $kunci, (bool) ($input['uji'] ?? false)),
            'Kunci API Gemini tersimpan.'
        );
    }

    /**
     * @param  callable():mixed  $aksi
     */
    private function jalankan(callable $aksi, string $pesan): RedirectResponse
    {
        try {
            $aksi();
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return back()->with('success', $pesan);
    }

    /**
     * Baris master_guru milik user; dibuat atas nama user yang sedang login saja,
     * sehingga id guru orang lain tidak pernah bisa menjadi target tulisan.
     */
    private function baris(User $user): Teacher
    {
        return $this->biodata($user) ?? Teacher::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    /**
     * Hanya guru yang punya baris biodata master; admin/panitia/pengawas hanya mengurus akun.
     */
    private function biodata(User $user): ?Teacher
    {
        return $user->role === 'guru' ? $user->teacher : null;
    }

    private function hakAkses(Request $request): User
    {
        $user = $request->user();

        abort_unless($user !== null, 403, 'Harus login.');

        return $user;
    }

    /**
     * Titik tulis biodata: tolak peran lain sebelum baris teachers dibuat, supaya akun
     * admin tidak muncul sebagai guru baru di daftar Data Guru.
     */
    private function hanyaGuru(Request $request): User
    {
        $user = $this->hakAkses($request);

        abort_unless($user->role === 'guru', 403, 'Hanya guru yang dapat mengisi biodata master.');

        return $user;
    }

    /**
     * @return array<string, array{extensions: array<int, string>, max_kb: int}>
     */
    private function batas(): array
    {
        return [
            'foto' => [
                'extensions' => (array) config('cbt.profile.photo_extensions'),
                'max_kb' => (int) (config('cbt.profile.photo_max_size') / 1024),
            ],
            'dokumen' => [
                'extensions' => (array) config('cbt.profile.document_extensions'),
                'max_kb' => (int) (config('cbt.profile.document_max_size') / 1024),
                'maks' => (int) config('cbt.profile.document_max_per_folder'),
            ],
            'kelompok' => UnggahDokumenProfilAction::KELOMPOK,
            'password_min' => (int) config('cbt.security.password_min_length'),
        ];
    }
}
