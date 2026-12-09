<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Paid extras of an order (foam board mounting ...). Soft deleted: later orders point to them.
    public function up(): void
    {
        Schema::create('extras', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // applies_to file: price x copies of that file; order: price once per order
            $table->decimal('price', 10, 2)->default(0);
            // added ONCE to the order's delivery fee when any line uses this extra
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->string('applies_to', 10)->default('file');   // file | order
            $table->boolean('is_active')->default(true)->index();
            // set by drag and drop in the admin list
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extras');
    }
};
