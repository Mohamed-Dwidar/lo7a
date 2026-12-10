<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // New-order alerts of this admin (My account / header menu): what he wants, in every browser.
    // What a browser allows (sound, notification permission) stays in that browser.
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->boolean('alert_sound')->default(true)->after('status');
            $table->boolean('alert_desktop')->default(true)->after('alert_sound');
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn(['alert_sound', 'alert_desktop']);
        });
    }
};
