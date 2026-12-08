<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Where students pick up their printed boards (e.g. a college). Managed by admins.
    // Runs before students (students.pickup_point_id has a foreign key to it).
    public function up(): void
    {
        Schema::create('pickup_points', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            // admin notes (opening hours, who to ask ...)
            $table->text('notes')->nullable();
            // for maps later
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            // an inactive point is never shown to students
            $table->boolean('is_active')->default(true)->index();
            // set by drag and drop in the admin list
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_points');
    }
};
