<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // the referrer's reward for the referee's first order (one per referee). A money log: not soft deleted (status says it all).
    public function up(): void
    {
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('referee_id')->unique()->constrained('students')->restrictOnDelete();
            // the referee's first order (no FK until the orders table exists)
            $table->unsignedBigInteger('order_id')->nullable()->unique();
            // the first order's print subtotal (before the referee discount, no delivery)
            $table->decimal('base_amount', 10, 2);
            $table->decimal('percent', 5, 2);
            $table->decimal('amount', 10, 2);
            // pending | approved | paid | cancelled
            $table->string('status', 20)->default('pending');
            $table->foreignId('payout_id')->nullable()->constrained('referral_payouts')->nullOnDelete();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_rewards');
    }
};
