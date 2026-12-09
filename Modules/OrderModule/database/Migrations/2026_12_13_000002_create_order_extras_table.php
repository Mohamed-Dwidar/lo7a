<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A paid extra used by an order: on a file (order_file_id, quantity = pages x copies) or on the whole order
    // (order_file_id null, quantity 1). Snapshot of name / price / applies_to / delivery_fee. No soft deletes.
    public function up(): void
    {
        Schema::create('order_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_file_id')->nullable()->constrained('order_files')->cascadeOnDelete();
            $table->foreignId('extra_id')->nullable()->constrained('extras')->nullOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->string('applies_to', 10);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->unsignedInteger('quantity');
            $table->decimal('total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_extras');
    }
};
