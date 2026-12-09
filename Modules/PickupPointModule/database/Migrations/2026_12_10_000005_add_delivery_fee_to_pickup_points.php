<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // what delivery to this point costs the student (0 = free); set on the admin form
    public function up(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->decimal('delivery_fee', 10, 2)->default(0)->after('lng');
        });
    }

    public function down(): void
    {
        Schema::table('pickup_points', function (Blueprint $table) {
            $table->dropColumn('delivery_fee');
        });
    }
};
