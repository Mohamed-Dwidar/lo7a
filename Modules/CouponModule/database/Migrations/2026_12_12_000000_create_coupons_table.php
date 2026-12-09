<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Discount coupons of the orders. Soft deleted: usages (and later orders) point to them; a deleted code stays taken.
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            // always stored upper-case (matched case-insensitively); unique also among deleted coupons
            $table->string('code', 30)->unique();
            $table->text('notes')->nullable();   // admin only
            // percent: value % of the base (print + extras, no delivery), capped by max_discount; fixed: value, never more than the base
            $table->string('type', 10)->default('percent');   // percent | fixed
            $table->decimal('value', 10, 2);
            $table->decimal('max_discount', 10, 2)->nullable();   // percent only, null = no cap
            $table->decimal('min_order_amount', 10, 2)->nullable();   // null = any base
            $table->boolean('first_order_only')->default(false);
            $table->unsignedInteger('usage_limit')->nullable();   // total uses, null = unlimited
            $table->unsignedInteger('per_student_limit')->nullable()->default(1);   // null = unlimited
            $table->date('starts_at')->nullable();   // valid from the start of that day
            $table->date('expires_at')->nullable();   // valid until the end of that day
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};
