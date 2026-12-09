<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // money paid to a referrer (his whole balance at that time). A money log: not soft deleted, never edited.
    public function up(): void
    {
        Schema::create('referral_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            // cash | instapay | wallet
            $table->string('method', 20);
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            // the admin's login; kept as null if that login is removed
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_payouts');
    }
};
