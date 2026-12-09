<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // data only: referee_discount_percent / referrer_reward_percent -> *_type = percent + *_value (the old keys are removed)
    const PAIRS = [
        'referee_discount_percent' => 'referee_discount',
        'referrer_reward_percent' => 'referrer_reward',
    ];

    public function up(): void
    {
        foreach (self::PAIRS as $old => $prefix) {
            $value = DB::table('settings')->where('key', $old)->value('value');
            if ($value !== null && ! DB::table('settings')->where('key', $prefix . '_value')->exists()) {
                $this->put($prefix . '_type', 'percent', 'string');
                $this->put($prefix . '_value', $value, 'number');
            }
            DB::table('settings')->where('key', $old)->delete();
        }
        Cache::forget('settingmodule.settings');
    }

    // back to the percent keys: a fixed amount can not be a percent, so it becomes 0
    public function down(): void
    {
        foreach (self::PAIRS as $old => $prefix) {
            $type = DB::table('settings')->where('key', $prefix . '_type')->value('value');
            $value = DB::table('settings')->where('key', $prefix . '_value')->value('value');
            if ($type !== null || $value !== null) {
                $this->put($old, $type === 'fixed' ? '0' : (string) ($value ?? '0'), 'number');
            }
            DB::table('settings')->whereIn('key', [$prefix . '_type', $prefix . '_value'])->delete();
        }
        Cache::forget('settingmodule.settings');
    }

    private function put(string $key, string $value, string $type): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'type' => $type, 'updated_at' => now(), 'created_at' => now()]);
    }
};
