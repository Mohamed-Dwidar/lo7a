<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Paper types, paper sizes and the price of each (type, size) pair. Managed by admins (can:pricing).
    public function up(): void
    {
        // soft deleted: later orders point to them
        Schema::create('paper_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true)->index();
            // set by drag and drop in the admin list
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('paper_sizes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);   // A0 .. A4
            $table->unsignedSmallInteger('width_mm')->nullable();
            $table->unsignedSmallInteger('height_mm')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // the price matrix: a null price = that option (black & white / color) is not available for this pair;
        // no row = neither is available. Not soft deleted (child rows of the matrix, orders keep a snapshot).
        Schema::create('paper_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paper_type_id')->constrained('paper_types')->restrictOnDelete();
            $table->foreignId('paper_size_id')->constrained('paper_sizes')->restrictOnDelete();
            $table->decimal('price_bw', 10, 2)->nullable();
            $table->decimal('price_color', 10, 2)->nullable();
            $table->timestamps();

            $table->unique(['paper_type_id', 'paper_size_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_prices');
        Schema::dropIfExists('paper_sizes');
        Schema::dropIfExists('paper_types');
    }
};
