<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->after('email');
            $table->string('gender', 1)->nullable()->after('phone');
            $table->string('religion', 30)->nullable()->after('gender');
            $table->string('birth_place', 100)->nullable()->after('religion');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->text('address')->nullable()->after('birth_date');
            $table->string('photo', 255)->nullable()->after('address');
            $table->string('signature', 255)->nullable()->after('photo');
            $table->json('documents')->nullable()->after('signature');
            $table->text('gemini_api_key')->nullable()->after('documents');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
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
