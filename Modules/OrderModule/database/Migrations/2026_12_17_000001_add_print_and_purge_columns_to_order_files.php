<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // printed_at / printed_by: the admin's "Printed" switch of a file; purged_at: the file was removed from the disk (the row stays)
    public function up(): void
    {
        Schema::table('order_files', function (Blueprint $table) {
            $table->timestamp('printed_at')->nullable()->after('line_total');
            $table->foreignId('printed_by')->nullable()->after('printed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('purged_at')->nullable()->after('printed_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('order_files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('printed_by');
            $table->dropIndex(['purged_at']);
            $table->dropColumn(['printed_at', 'purged_at']);
        });
    }
};
