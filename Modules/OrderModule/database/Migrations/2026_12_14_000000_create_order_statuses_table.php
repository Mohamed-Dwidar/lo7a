<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\OrderModule\database\Seeders\OrderStatusesSeeder;

return new class extends Migration
{
    // The order statuses (fixed rows; code uses the keys, labels are in messages.order_statuses). No soft deletes.
    public function up(): void
    {
        Schema::create('order_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('color', 7);              // hex, e.g. #2563eb
            $table->string('icon', 50)->nullable();   // tabler icon name without "ti-"
            $table->unsignedTinyInteger('student_step')->nullable();   // 1–4 in the student's tracker; null = own message
            $table->boolean('is_final')->default(false);
            $table->timestamps();
        });

        // the rows are needed right away: the next migration converts orders.status to ids
        (new OrderStatusesSeeder)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('order_statuses');
    }
};
