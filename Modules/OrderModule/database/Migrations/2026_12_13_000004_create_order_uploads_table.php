<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A file uploaded on the New order screen, before the order exists (temporary). order_id is set when an order takes it;
    // uploads still without an order after 24h are deleted (row + file) by orders:clean-uploads. No soft deletes.
    public function up(): void
    {
        Schema::create('order_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('original_name');
            $table->string('path');   // private disk: order_uploads/{student_id}/…
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('pages');
            $table->boolean('pages_verified')->default(false);
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_uploads');
    }
};
