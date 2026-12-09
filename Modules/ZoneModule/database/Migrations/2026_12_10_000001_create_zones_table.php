<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Delivery zones (areas of the city) a student address belongs to. Managed by admins (can:zones). Soft deleted.
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // never shown on a screen for now: every zone gets the setting zone_delivery_fee (SettingService -> ZoneService)
            $table->decimal('delivery_fee', 10, 2)->default(0);
            // an inactive zone is not offered on the address form
            $table->boolean('is_active')->default(true)->index();
            // set by drag and drop in the admin list
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
