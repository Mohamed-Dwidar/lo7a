<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // the student's first order (set once by ReferralService::registerFirstOrder()): decides "first order" for the referee
    // discount and the referral reward. No FK until the orders table exists.
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->unsignedBigInteger('first_order_id')->nullable()->unique()->after('balance');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['first_order_id']);
            $table->dropColumn('first_order_id');
        });
    }
};
