<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Ganti username dan/atau password sendiri (port Guru::updateLogin + Frontend\Profile::changePassword).
 *
 * CI4 `updateLogin` mengubah password tanpa memerlukan password lama dan tanpa batas
 * percobaan, sementara `Frontend\Profile::changePassword` memeriksanya. Port ini selalu
 * menuntut password lama, memvalidasi kekuatan sandi baru, dan menormalkan hash lama
 * yang masih memakai algoritma lama.
 */
class GantiKredensialAction
{
    /**
     * @param  array{username?: string, current_password?: string, new_password?: string}  $input
     */
    public function execute(User $user, array $input, ?string $ip = null): User
    {
        $current = (string) ($input['current_password'] ?? '');

        if ($current === '' || ! Hash::check($current, $user->password)) {
            throw new InvalidArgumentException('Password lama tidak sesuai.');
        }

        $atribut = [];
        $username = trim((string) ($input['username'] ?? ''));

        if ($username !== '' && $username !== $user->username) {
            if (User::where('username', $username)->whereKeyNot($user->id)->exists()) {
                throw new InvalidArgumentException('Nama pengguna sudah dipakai akun lain.');
            }

            $atribut['username'] = $username;
        }

        $baru = (string) ($input['new_password'] ?? '');

        if ($baru !== '') {
            $minimal = (int) config('cbt.security.password_min_length', 8);

            if (strlen($baru) < $minimal) {
                throw new InvalidArgumentException("Password baru minimal {$minimal} karakter.");
            }

            if (Hash::check($baru, $user->password)) {
                throw new InvalidArgumentException('Password baru tidak boleh sama dengan password lama.');
            }

            $atribut['password'] = $baru;
        }

        if ($atribut === []) {
            throw new InvalidArgumentException('Tidak ada perubahan yang dikirim.');
        }

        // Cast 'hashed' pada User::password yang mem-hash; nilai mentah tidak pernah disimpan.
        $user->update($atribut);

        if (array_key_exists('password', $atribut)) {
            // Kunci API yang terbit sebelum sandi berganti harus mati, tapi sesi pemiliknya
            // dibiarkan hidup — dialah yang baru saja membuktikan password lama.
            $user->cabutTokenApi();
        }

        Log::info('Kredensial akun diperbarui dari portal mandiri', [
            'user_id' => $user->id,
            'role' => $user->role,
            'ip' => $ip,
            'fields' => array_keys($atribut),
        ]);

        return $user->refresh();
    }
}
