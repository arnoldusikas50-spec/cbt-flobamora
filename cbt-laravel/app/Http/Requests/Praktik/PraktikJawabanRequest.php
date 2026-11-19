<?php

namespace App\Http\Requests\Praktik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Jawaban siswa pada ujian praktik — dipakai jalur simpan draft dan submit.
 *
 * Kolom yang boleh ditulis dibatasi di aksi, aturan ini hanya menjaga isinya masuk akal.
 * CI4 menerima teks tanpa batas panjang sehingga satu submisi bisa memenuhi tabel.
 */
class PraktikJawabanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'praktik_id' => ['required', 'integer', 'exists:cbt_praktik,id'],
            'hasil_id' => ['required', 'integer', 'exists:cbt_praktik_hasil,id'],
            'jawaban_teks' => ['nullable', 'string', 'max:50000'],
            'kode_jawaban' => ['nullable', 'string', 'max:100000'],
            'url_simulasi' => ['nullable', 'url:http,https', 'max:500'],
            'catatan_siswa' => ['nullable', 'string', 'max:5000'],
            'bahasa_pemrograman' => ['nullable', 'string', Rule::in(config('cbt.praktik.bahasa_pemrograman', []))],
        ];
    }

    /**
     * Hanya kolom yang benar-benar dikirim yang diteruskan ke aksi — key yang tidak ada
     * jangan sampai menimpa jawaban yang sudah tersimpan dengan null.
     *
     * @return array<string, mixed>
     */
    public function jawaban(): array
    {
        return $this->only(['jawaban_teks', 'kode_jawaban', 'url_simulasi', 'catatan_siswa', 'bahasa_pemrograman']);
    }

    public function messages(): array
    {
        return [
            'url_simulasi.url' => 'Tautan simulasi harus berupa alamat http/https.',
            'bahasa_pemrograman.in' => 'Bahasa pemrograman tidak ada dalam daftar yang diizinkan.',
        ];
    }
}
