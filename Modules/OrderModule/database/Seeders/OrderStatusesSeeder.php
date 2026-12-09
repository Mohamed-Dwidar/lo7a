<?php

namespace Modules\OrderModule\database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The order statuses (also run by the migration that creates the table, so every database has them).
 * Adds missing keys only: a status already there keeps its own color / icon.
 */
class OrderStatusesSeeder extends Seeder
{
    const STATUSES = [
        ['key' => 'files_received', 'sort_order' => 1, 'color' => '#2563eb', 'icon' => 'file-check', 'student_step' => 1, 'is_final' => false],
        ['key' => 'printing', 'sort_order' => 2, 'color' => '#c2410c', 'icon' => 'printer', 'student_step' => 2, 'is_final' => false],
        ['key' => 'out_for_delivery', 'sort_order' => 3, 'color' => '#7c3aed', 'icon' => 'truck-delivery', 'student_step' => 3, 'is_final' => false],
        ['key' => 'delivered', 'sort_order' => 4, 'color' => '#16a34a', 'icon' => 'circle-check', 'student_step' => 4, 'is_final' => true],
        ['key' => 'not_collected', 'sort_order' => 5, 'color' => '#d97706', 'icon' => 'alert-triangle', 'student_step' => null, 'is_final' => true],
        ['key' => 'cancelled', 'sort_order' => 6, 'color' => '#dc2626', 'icon' => 'circle-x', 'student_step' => null, 'is_final' => true],
    ];

    public function run(): void
    {
        $existing = DB::table('order_statuses')->pluck('key')->all();
        foreach (self::STATUSES as $status) {
            if (! in_array($status['key'], $existing, true)) {
                DB::table('order_statuses')->insert($status + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
