<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // The order ids written by ReferralModule / CouponModule before the orders table existed now point to it.
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreign('first_order_id')->references('id')->on('orders')->nullOnDelete();
        });
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->restrictOnDelete();
        });
        Schema::table('coupon_usages', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('coupon_usages', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });
        Schema::table('referral_rewards', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['first_order_id']);
        });
    }
};
