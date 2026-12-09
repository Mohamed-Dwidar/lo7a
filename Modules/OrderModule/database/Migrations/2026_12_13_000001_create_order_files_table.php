<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // One uploaded file of an order with its print specs and a snapshot of its prices. No soft deletes (child of orders).
    public function up(): void
    {
        Schema::create('order_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path');   // private disk: orders/{order_id}/…
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('pages');
            $table->boolean('pages_verified')->default(false);
            $table->foreignId('paper_type_id')->nullable()->constrained('paper_types')->nullOnDelete();
            $table->string('paper_type_name');
            $table->foreignId('paper_size_id')->nullable()->constrained('paper_sizes')->nullOnDelete();
            $table->string('paper_size_name', 50);
            $table->string('color_mode', 10);   // bw | color
            $table->unsignedInteger('copies');
            $table->decimal('unit_price', 10, 2);   // per page (= per board)
            $table->decimal('print_total', 10, 2);   // unit_price x pages x copies
            $table->decimal('extras_total', 10, 2)->default(0);
            $table->decimal('line_total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_files');
    }
};
