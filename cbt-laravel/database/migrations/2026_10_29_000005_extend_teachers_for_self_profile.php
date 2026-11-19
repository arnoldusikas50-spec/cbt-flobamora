<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom yang dibutuhkan portal mandiri (port CI4 Controllers\Guru + Frontend\Profile).
 *
 * Tabel teachers di port ini sengaja ramping karena hanya dipakai sebagai identitas
 * pencarian (user_id, nip, name, email, phone). CI4 menyimpan seluruh biodata, foto,
 * tanda tangan, dokumen, dan kunci Gemini per guru di master_guru — tanpa kolom itu
 * halaman "Profile Saya" di sidebar tidak pernah punya tujuan dan kueri avatar di
 * AuditLogController menyeleksi kolom `photo` yang tidak ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('gender', 10)->nullable()->after('phone');
            $table->string('religion', 30)->nullable()->after('gender');
            $table->string('birth_place', 100)->nullable()->after('religion');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->text('address')->nullable()->after('birth_date');

            // Foto & tanda tangan disimpan sebagai path relatif di bawah uploads/profil;
            // nama file selalu dibuat server sehingga tidak bisa dipakai menulis sembarang.
            $table->string('photo')->nullable()->after('address');
            $table->string('signature')->nullable()->after('photo');

            // Peta kunci tetap (ktp, kk, sertifikat) → daftar path berkas.
            $table->json('documents')->nullable()->after('signature');

            // CI4 menyimpan kunci Gemini apa adanya di kolom TEXT. Dibungkus Encrypter.
            $table->text('gemini_api_key')->nullable()->after('documents');
        });
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->dropColumn([
                'gender',
                'religion',
                'birth_place',
                'birth_date',
                'address',
                'photo',
                'signature',
                'documents',
                'gemini_api_key',
            ]);
        });
    }
};
