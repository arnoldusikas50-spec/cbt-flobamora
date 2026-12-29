<?php

namespace App\Http\Requests\QuestionBank;

use App\Models\CapaianPembelajaran;
use App\Models\Kartusoal;
use App\Models\QuestionBank;
use App\Rules\PeriodeSelaras;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreQuestionBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Bank soal mengikuti peta (mapel, jenis ujian, periode) kartu soal yang diikat,
     * seperti CI4 Cbtbanksoal::saveBank yang memakai scope aktif saat menyimpan.
     */
    public function prepareForValidation(): void
    {
        $code = trim((string) $this->input('code'));
        if ($code !== '' && trim((string) $this->input('name')) === '') {
            $this->merge(['name' => $code]);
        }

        $kartu = $this->linkedKartu();
        $sumber = $kartu ?: $this->bankTersimpan();

        if (! $sumber) {
            return;
        }

        $kolom = ['academic_year_id' => $sumber->academic_year_id, 'academic_semester_id' => $sumber->academic_semester_id];

        if ($kartu) {
            $kolom['subject_id'] = $kartu->subject_id;
            $kolom['exam_type_id'] = $kartu->exam_type_id;
        }

        $inherited = [];

        foreach ($kolom as $field => $value) {
            if ($value && ! $this->input($field)) {
                $inherited[$field] = $value;
            }
        }

        if ($inherited !== []) {
            $this->merge($inherited);
        }
    }

    /** Update parsial bisa mengirim hanya sebelah kolom periode, jadi pasangan diperiksa terhadap nilai yang benar-benar akan tersimpan. */
    private function bankTersimpan(): ?QuestionBank
    {
        $id = $this->route('id') ?? $this->route('question_bank') ?? $this->input('id');

        return $id ? QuestionBank::find($id) : null;
    }

    /**
     * Bank yang sudah tertaut kartu soal tetap tunduk pada peta kartu itu, bahkan
     * ketika request tidak mengirim `kartu_soal_id`. Tanpa pemeriksaan ini, update
     * parsial (mapel/jenis ujian/periode) dapat mengubah peta bank lepas dari kartu
     * yang masih tertaut. Dilewati bila `kartu_soal_id` memang dikirim — termasuk
     * null untuk melepas tautan — karena itu ditangani blok validasi tautan.
     */
    private function validasiPetaTerhadapKartuTersimpan(Validator $validator, bool $isStaff): void
    {
        if (array_key_exists('kartu_soal_id', $this->all())) {
            return;
        }

        $bank = $this->bankTersimpan();
        $kartu = $bank?->kartuSoal;

        if (! $kartu) {
            return;
        }

        $menyentuhPeta = collect(['subject_id', 'exam_type_id', 'academic_year_id', 'academic_semester_id'])
            ->contains(fn (string $field) => $this->exists($field));

        if (! $menyentuhPeta) {
            return;
        }

        $pesan = [
            'subject_id' => 'Mapel bank soal harus sama dengan mapel Kartu Soal yang tertaut.',
            'exam_type_id' => 'Jenis ujian bank soal harus sama dengan jenis ujian Kartu Soal yang tertaut.',
            'academic_year_id' => 'Tahun pelajaran bank soal harus sama dengan Kartu Soal yang tertaut.',
            'academic_semester_id' => 'Semester bank soal harus sama dengan Kartu Soal yang tertaut.',
        ];

        foreach ($pesan as $field => $message) {
            if (! $kartu->{$field}) {
                continue;
            }

            // Nilai efektif = input bila dikirim, kalau tidak nilai bank tersimpan.
            $efektif = $this->exists($field) ? (int) $this->input($field) : (int) $bank->{$field};

            if ($efektif !== (int) $kartu->{$field}) {
                $validator->errors()->add($field, $message);
            }
        }

        // Guru tetap harus bisa memakai kartu yang tertaut: kartu harus miliknya dan
        // mapelnya masih punya TP yang boleh dipakai dirinya.
        if (! $isStaff && $this->user()?->hasRole('guru')) {
            $user = $this->user();

            if ((int) $kartu->created_by !== (int) $user?->id) {
                $validator->errors()->add('kartu_soal_id', 'Kartu Soal tertaut bukan milik Anda. Lepaskan tautan atau hubungi pemilik kartu.');
            }

            if ($kartu->subject_id) {
                $mapelBank = (int) ($this->exists('subject_id') ? $this->input('subject_id') : $bank->subject_id);
                $tahunBank = (int) ($this->exists('academic_year_id') ? $this->input('academic_year_id') : $bank->academic_year_id);
                $semesterBank = (int) ($this->exists('academic_semester_id') ? $this->input('academic_semester_id') : $bank->academic_semester_id);

                $hasTujuan = CapaianPembelajaran::query()
                    ->cocokUntuk($mapelBank ?: null, $tahunBank ?: null, $semesterBank ?: null)
                    ->dipakaiOleh($user?->teacher?->id)
                    ->exists();

                if (! $hasTujuan) {
                    $validator->errors()->add(
                        'subject_id',
                        'Mapel ini belum memiliki Tujuan Pembelajaran yang cocok untuk Anda. Lengkapi alur: Tujuan Pembelajaran → Kartu Soal → Bank Soal.'
                    );
                }
            }
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->user();
            $isStaff = (bool) $user?->hasRole(['admin', 'panitia']);

            // Guru hanya boleh memilih mapel yang diampukan; admin/panitia bebas.
            // Divalidasi setelah prepareForValidation sehingga mapel yang diwarisi
            // dari kartu soal ikut diperiksa — dan tetap berlaku tanpa kartu soal.
            if ($user?->hasRole('guru') && ! $isStaff) {
                $subjectId = (int) $this->input('subject_id');

                if ($subjectId > 0 && ! in_array($subjectId, $user->teacher?->mapelDiampuIds() ?? [], true)) {
                    $validator->errors()->add('subject_id', 'Anda hanya dapat memilih mata pelajaran yang diampukan.');
                }
            }

            $kartu = $this->linkedKartu();

            if (! $kartu) {
                $this->validasiPetaTerhadapKartuTersimpan($validator, $isStaff);

                return;
            }

            if (! $isStaff && $user?->hasRole('guru') && (int) $kartu->created_by !== (int) $user->id) {
                $validator->errors()->add('kartu_soal_id', 'Kartu Soal bukan milik Anda.');
            }

            if ($kartu->status !== 'approved') {
                $validator->errors()->add(
                    'kartu_soal_id',
                    'Kartu Soal belum disetujui. Bank soal hanya dapat diikat ke Kartu Soal berstatus Approved.'
                );
            }

            if ($kartu->items()->count() === 0) {
                $validator->errors()->add('kartu_soal_id', 'Kartu Soal belum memiliki item rencana soal.');
            }

            foreach ([
                'subject_id' => 'Mapel pada Kartu Soal harus sama dengan mapel bank soal.',
                'exam_type_id' => 'Jenis ujian pada Kartu Soal harus sama dengan jenis ujian bank soal.',
                'academic_year_id' => 'Tahun pelajaran Kartu Soal harus sama dengan bank soal.',
                'academic_semester_id' => 'Semester Kartu Soal harus sama dengan bank soal.',
            ] as $field => $message) {
                if ($kartu->{$field} && (int) $this->input($field) !== (int) $kartu->{$field}) {
                    $validator->errors()->add($field, $message);
                }
            }

            if (! $isStaff && $kartu->subject_id) {
                // Bukan sekadar "ada TP di mapel ini": harus TP aktif pada periode kartu
                // dan boleh dipakai guru ini, supaya bank tidak menunjuk peta yang salah.
                $hasTujuan = CapaianPembelajaran::query()
                    ->cocokUntuk(
                        (int) $kartu->subject_id,
                        $kartu->academic_year_id ?: null,
                        $kartu->academic_semester_id ?: null
                    )
                    ->dipakaiOleh($user?->teacher?->id)
                    ->exists();

                if (! $hasTujuan) {
                    $validator->errors()->add(
                        'subject_id',
                        'Mapel ini belum memiliki Tujuan Pembelajaran. Lengkapi alur: Tujuan Pembelajaran → Kartu Soal → Bank Soal.'
                    );
                }
            }
        });

        $validator->after(function (Validator $validator) {
            $bank = $this->bankTersimpan();

            if (! $bank) {
                return;
            }

            $user = $this->user();
            $isStaff = (bool) $user?->hasRole(['admin', 'panitia']);

            // Konteks TP butir = mapel/periode/pemilik bank. Ini berlaku juga saat
            // tautan kartu dilepas eksplisit (kartu_soal_id null) dan untuk bank
            // mandiri: mengubah konteks tanpa merekonsiliasi butir yang sudah ada
            // meninggalkan TP yang tidak lagi sah pada bank.
            $efektif = [
                'subject_id' => $this->exists('subject_id') ? (int) $this->input('subject_id') : (int) $bank->subject_id,
                'academic_year_id' => $this->exists('academic_year_id') ? (int) $this->input('academic_year_id') : (int) $bank->academic_year_id,
                'academic_semester_id' => $this->exists('academic_semester_id') ? (int) $this->input('academic_semester_id') : (int) $bank->academic_semester_id,
                // Guru tidak pernah bisa memindahkan banknya (controller membuang
                // teacher_id untuk non-staff), jadi guru selalu memakai pemilik tersimpan.
                'teacher_id' => $isStaff && $this->exists('teacher_id')
                    ? (int) $this->input('teacher_id')
                    : (int) $bank->teacher_id,
                'level' => $this->exists('level') ? trim((string) $this->input('level')) : trim((string) $bank->level),
            ];

            $petaBerubah = (int) $efektif['subject_id'] !== (int) $bank->subject_id
                || (int) $efektif['academic_year_id'] !== (int) $bank->academic_year_id
                || (int) $efektif['academic_semester_id'] !== (int) $bank->academic_semester_id;
            $pemilikBerubah = (int) $efektif['teacher_id'] !== (int) $bank->teacher_id;
            $levelBerubah = $efektif['level'] !== trim((string) $bank->level);

            if (! $petaBerubah && ! $pemilikBerubah && ! $levelBerubah) {
                return;
            }

            $tujuanIds = $bank->questions()
                ->whereNotNull('tujuan_pembelajaran_id')
                ->pluck('tujuan_pembelajaran_id')
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values();

            if ($tujuanIds->isEmpty()) {
                return;
            }

            $tujuanSah = CapaianPembelajaran::query()
                ->cocokUntuk(
                    $efektif['subject_id'] ?: null,
                    $efektif['academic_year_id'] ?: null,
                    $efektif['academic_semester_id'] ?: null
                )
                ->dipakaiOleh($efektif['teacher_id'] ?: null)
                ->whereIn('id', $tujuanIds->all())
                ->get(['id', 'tingkat', 'fase']);

            // Tingkat kelas adalah bagian konteks yang sama (tujuanValidForBank):
            // TP yang cocok mapel/periode tetapi bertingkat lain tetap tidak sah.
            $sah = $tujuanSah
                ->filter(fn (CapaianPembelajaran $tp) => $efektif['level'] === ''
                    || CapaianPembelajaran::cocokUntukKelas($tp->tingkat, $tp->fase, $efektif['level']))
                ->count();

            if ($sah !== $tujuanIds->count()) {
                $validator->errors()->add(
                    $petaBerubah ? 'subject_id' : ($pemilikBerubah ? 'teacher_id' : 'level'),
                    'Mapel/periode/pemilik/level bank tidak dapat diubah karena ada butir yang memakai Tujuan Pembelajaran di luar konteks baru. Perbarui atau lepaskan TP butir tersebut terlebih dahulu.'
                );
            }
        });
    }

    private function linkedKartu(): ?Kartusoal
    {
        $kartuId = (int) $this->input('kartu_soal_id');

        return $kartuId > 0 ? Kartusoal::find($kartuId) : null;
    }

    public function rules(): array
    {
        $bankId = $this->route('id') ?? $this->route('question_bank') ?? $this->input('id');

        return [
            'code' => ['required', 'string', 'max:100', 'unique:question_banks,code,'.$bankId],
            'name' => ['nullable', 'string', 'max:255'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'academic_semester_id' => ['nullable', 'integer', 'exists:academic_semesters,id', new PeriodeSelaras],
            'exam_type_id' => ['nullable', 'integer', 'exists:exam_types,id'],
            'kartu_soal_id' => ['nullable', 'integer', 'exists:cbt_kartu_soal,id'],
            'level' => ['nullable', 'string', 'max:20'],
            'subtes_code' => ['nullable', 'string', 'max:50'],
            'kategori_bank' => ['nullable', 'string', 'in:reguler,survei_karakter,sulingjar'],
            'soal_agama' => ['nullable', 'string', 'max:50'],
            'kkm' => ['nullable', 'integer', 'min:0', 'max:100'],
            'classrooms_scope' => ['nullable', 'array'],
            'total_questions' => ['nullable', 'integer', 'min:0'],
            'total_displayed' => ['nullable', 'integer', 'min:0'],
            'weight_pg' => ['nullable', 'integer', 'min:0', 'max:100'],
            'options_count' => ['nullable', 'integer', 'min:3', 'max:5'],
            'quota_config' => ['nullable', 'array'],
            'status_soal' => ['nullable', 'integer', 'in:0,1'],
        ];
    }
}
