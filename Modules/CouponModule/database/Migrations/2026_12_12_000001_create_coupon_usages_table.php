<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // One row per order that used a coupon (counts toward the limits). A money log: no soft deletes;
    // the row of a cancelled order is deleted, which frees the use.
    public function up(): void
    {
        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            // the order (no FK until the orders table exists)
            $table->unsignedBigInteger('order_id')->nullable()->unique();
            // print + extras subtotal of the order (no delivery) and the discount it got
            $table->decimal('base_amount', 10, 2);
            $table->decimal('discount', 10, 2);
            $table->timestamps();

            $table->index(['coupon_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_usages');
    }
};
