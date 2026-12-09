<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * orders.status -> order_status_id, order_status_logs.from_status / to_status -> from_status_id / to_status_id
     * (FKs to order_statuses, restrict on delete). Existing rows are converted by key; an unknown key stops the migration.
     */
    public function up(): void
    {
        $ids = DB::table('order_statuses')->pluck('id', 'key');

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('order_status_id')->nullable()->after('student_id')->constrained('order_statuses')->restrictOnDelete();
        });
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->foreignId('from_status_id')->nullable()->after('order_id')->constrained('order_statuses')->restrictOnDelete();
            $table->foreignId('to_status_id')->nullable()->after('from_status_id')->constrained('order_statuses')->restrictOnDelete();
        });

        foreach ($ids as $key => $id) {
            DB::table('orders')->where('status', $key)->update(['order_status_id' => $id]);
            DB::table('order_status_logs')->where('from_status', $key)->update(['from_status_id' => $id]);
            DB::table('order_status_logs')->where('to_status', $key)->update(['to_status_id' => $id]);
        }
        $unknown = DB::table('orders')->whereNull('order_status_id')->count()
            + DB::table('order_status_logs')->whereNull('to_status_id')->count()
            + DB::table('order_status_logs')->whereNotNull('from_status')->whereNull('from_status_id')->count();
        if ($unknown > 0) {
            throw new RuntimeException("{$unknown} order / log rows have a status key that is not in order_statuses.");
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('order_status_id')->nullable(false)->change();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->foreignId('to_status_id')->nullable(false)->change();
        });
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->dropColumn(['from_status', 'to_status']);
        });
    }

    public function down(): void
    {
        $keys = DB::table('order_statuses')->pluck('key', 'id');

        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 30)->nullable()->after('student_id');
        });
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('from_status', 30)->nullable()->after('order_id');
            $table->string('to_status', 30)->nullable()->after('from_status');
        });

        foreach ($keys as $id => $key) {
            DB::table('orders')->where('order_status_id', $id)->update(['status' => $key]);
            DB::table('order_status_logs')->where('from_status_id', $id)->update(['from_status' => $key]);
            DB::table('order_status_logs')->where('to_status_id', $id)->update(['to_status' => $key]);
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 30)->nullable(false)->change();
            $table->index('status');
            $table->dropConstrainedForeignId('order_status_id');
        });
        Schema::table('order_status_logs', function (Blueprint $table) {
            $table->string('to_status', 30)->nullable(false)->change();
            $table->dropConstrainedForeignId('from_status_id');
            $table->dropConstrainedForeignId('to_status_id');
        });
    }
};
