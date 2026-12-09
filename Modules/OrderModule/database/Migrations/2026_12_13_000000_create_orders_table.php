<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A student's order. A money record: no soft deletes, never deleted (cancelled instead).
    // Every price, name and address is a snapshot taken when the order was placed: old orders never read live prices.
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // "LO-" + (1000 + id), set right after the insert (same transaction)
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->string('payment_method', 20);
            $table->string('payment_status', 20)->default('unpaid');

            // destination: pickup_point | address (snapshots)
            $table->string('destination_type', 20);
            $table->foreignId('pickup_point_id')->nullable()->constrained('pickup_points')->restrictOnDelete();
            $table->string('pickup_point_name')->nullable();
            $table->foreignId('zone_id')->nullable()->constrained('zones')->restrictOnDelete();
            $table->string('zone_name')->nullable();
            $table->string('street')->nullable();
            $table->string('building', 100)->nullable();
            $table->string('floor', 50)->nullable();
            $table->string('apartment', 50)->nullable();
            $table->string('landmark')->nullable();
            $table->string('label', 100)->nullable();
            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->dateTime('delivery_at')->index();
            $table->text('notes')->nullable();

            // totals: base = print + extras; total = base - discount + delivery
            $table->decimal('print_subtotal', 10, 2)->default(0);
            $table->decimal('extras_subtotal', 10, 2)->default(0);
            $table->decimal('base_amount', 10, 2)->default(0);
            $table->string('discount_source', 20)->nullable();   // coupon | referral | null
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->restrictOnDelete();
            $table->string('coupon_code', 30)->nullable();
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('destination_fee', 10, 2)->default(0);
            $table->decimal('extras_delivery_fee', 10, 2)->default(0);
            $table->decimal('delivery_total', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);

            // a file's page count could not be checked on the server (the browser count was used): the admin checks it
            $table->boolean('needs_page_review')->default(false)->index();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
