<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // a reward is a percent of the first order printing or a fixed amount: percent -> rate (wide enough for an amount) + type
    public function up(): void
    {
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->renameColumn('percent', 'rate');
        });
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->decimal('rate', 10, 2)->change();
            // percent | fixed (existing rows were percents)
            $table->string('type', 10)->default('percent')->after('base_amount');
        });
    }

    public function down(): void
    {
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->dropColumn('type');
        });
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->decimal('rate', 5, 2)->change();
        });
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->renameColumn('rate', 'percent');
        });
    }
};
