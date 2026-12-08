<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Student (users.userable_type = its class name): everything except the login (email / password, in users).
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            // active | inactive (an inactive student can not log in)
            $table->string('status', 20)->default('active')->index();
            $table->string('referral_code', 20)->unique();
            $table->foreignId('referred_by')->nullable()->constrained('students')->nullOnDelete();
            $table->decimal('balance', 10, 2)->default(0);
            // the student's college; deleting the point empties it
            $table->foreignId('pickup_point_id')->nullable()->constrained('pickup_points')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
