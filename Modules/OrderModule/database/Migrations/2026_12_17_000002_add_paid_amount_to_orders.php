<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the student really paid: paid_amount (null = not paid), paid_at, paid_by. The payment state is derived from paid_amount and
 * total (Order::paymentState()), so the stored payment_status goes away.
 * Orders already paid get paid_amount = total; when and by whom wasn't a column (their log has it), so paid_at / paid_by stay null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('paid_amount', 10, 2)->nullable()->after('total');
            $table->timestamp('paid_at')->nullable()->after('paid_amount');
            $table->foreignId('paid_by')->nullable()->after('paid_at')->constrained('users')->nullOnDelete();
        });
        DB::table('orders')->where('payment_status', 'paid')->update(['paid_amount' => DB::raw('total')]);
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('payment_status'));
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->string('payment_status', 20)->default('unpaid')->after('payment_method'));
        DB::table('orders')->whereNotNull('paid_amount')->update(['payment_status' => 'paid']);
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('paid_by');
            $table->dropColumn(['paid_amount', 'paid_at']);
        });
    }
};
