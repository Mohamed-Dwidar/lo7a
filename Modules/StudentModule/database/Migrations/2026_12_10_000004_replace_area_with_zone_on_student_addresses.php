<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The free-text area becomes a delivery zone (ZoneModule, runs after create_zones_table).
    // Nullable in the DB: existing addresses have no zone until the student saves the address again (the form requires it).
    public function up(): void
    {
        Schema::table('student_addresses', function (Blueprint $table) {
            $table->foreignId('zone_id')->nullable()->after('label')->constrained('zones')->restrictOnDelete();
        });

        Schema::table('student_addresses', function (Blueprint $table) {
            $table->dropColumn('area');
        });
    }

    public function down(): void
    {
        Schema::table('student_addresses', function (Blueprint $table) {
            $table->string('area')->default('')->after('label');
        });

        Schema::table('student_addresses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('zone_id');
        });
    }
};
