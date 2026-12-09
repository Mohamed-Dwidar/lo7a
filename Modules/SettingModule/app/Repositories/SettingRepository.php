<?php

namespace Modules\SettingModule\app\Repositories;

use Modules\SettingModule\app\Models\Setting;
use Prettus\Repository\Eloquent\BaseRepository;

class SettingRepository extends BaseRepository
{
    public function model()
    {
        return Setting::class;
    }

    // [key => value] of every row
    public function pairs(): array
    {
        return Setting::pluck('value', 'key')->all();
    }

    public function exists(string $key): bool
    {
        return Setting::where('key', $key)->exists();
    }

    public function put(string $key, ?string $value, string $type): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type]);
    }
}
