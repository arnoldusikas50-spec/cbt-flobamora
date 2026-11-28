<?php

namespace App\Actions\User;

use App\Models\Teacher;
use App\Models\User;
use InvalidArgumentException;

/**
 * Perbarui identitas & biodata guru dari portal mandiri (port Guru::updateProfil).
 *
 * CI4 menulis `$this->request->getPost()` apa adanya ke master_guru, jadi guru bisa
 * menyisipkan kolom mana pun — termasuk api_key atau id_guru milik orang lain. Di sini
 * hanya kolom pada whitelist yang dibaca dan baris guru selalu milik user yang login.
 */
class PerbaruiProfilAction
{
    public function execute(User $user, ?Teacher $teacher, array $input): User|Teacher
    {
        if ($teacher !== null && $teacher->user_id !== $user->id) {
            throw new InvalidArgumentException('Data guru ini bukan milik akun Anda.');
        }

        $nama = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));

        if ($nama === '') {
            throw new InvalidArgumentException('Nama wajib diisi.');
        }

        $biodata = array_intersect_key($input, array_flip(User::FIELD_MANDIRI));
        $biodata['name'] = $nama;

        if ($email !== '') {
            $biodata['email'] = $email;
        } else {
            unset($biodata['email']);
        }

        if (array_key_exists('birth_date', $biodata) && empty($biodata['birth_date'])) {
            $biodata['birth_date'] = null;
        }

        $user->update($biodata);

        if ($teacher === null) {
            return $user->refresh();
        }

        $guru = array_intersect_key($input, array_flip(Teacher::FIELD_MANDIRI));

        // name/email ditulis ulang ke teachers supaya salinannya tidak mendahului users.
        $guru['name'] = $nama;
        $guru['email'] = $email !== '' ? $email : ($teacher->email ?: $user->email);

        if (array_key_exists('birth_date', $guru) && empty($guru['birth_date'])) {
            $guru['birth_date'] = null;
        }

        $teacher->update($guru);

        return $teacher->refresh();
    }
}
