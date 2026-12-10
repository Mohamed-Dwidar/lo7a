<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The money of an order, one row per movement: payment (in) or refund (out), amount always positive. orders.paid_amount = the
 * payments minus the refunds. A money log: no soft deletes, never edited.
 * Orders already paid get one payment row of their paid_amount (at paid_at, or updated_at when it isn't known).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('type', 10);   // payment | refund
            $table->decimal('amount', 10, 2);
            $table->string('method', 20);
            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });

        DB::table('order_payments')->insertUsing(
            ['order_id', 'type', 'amount', 'method', 'user_id', 'created_at'],
            DB::table('orders')->where('paid_amount', '>', 0)->orderBy('id')
                ->selectRaw("id, 'payment', paid_amount, payment_method, paid_by, coalesce(paid_at, updated_at)"),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};
