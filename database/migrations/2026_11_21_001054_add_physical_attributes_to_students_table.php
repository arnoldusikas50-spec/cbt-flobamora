<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->integer('total_siblings')->nullable()->after('child_order');
            $table->decimal('weight', 5, 2)->nullable()->after('total_siblings');
            $table->decimal('height', 5, 2)->nullable()->after('weight');
            $table->integer('distance_to_school')->nullable()->after('height');
            $table->integer('travel_time')->nullable()->after('distance_to_school');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['total_siblings', 'weight', 'height', 'distance_to_school', 'travel_time']);
        });
    }
};
