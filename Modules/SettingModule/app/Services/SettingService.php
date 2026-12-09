<?php

namespace Modules\SettingModule\app\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\SettingModule\app\Repositories\SettingRepository;
use Modules\ZoneModule\app\Services\ZoneService;

/**
 * Site settings: get() / set() with a cache that is cleared on save. The settings screen is super-admin only.
 *
 * Hidden features (feature => 'order_limits'): in the code + DB only. While config('settingmodule.features.order_limits')
 * is false they are never shown on the screen, never saved from it and never applied (minOrderAmount() /
 * freeDeliveryThreshold() return null). Free delivery, once enabled, removes ALL delivery fees of the order (the zone /
 * pickup point fee and the extras' delivery fees), not the extras' prices.
 */
class SettingService
{
    const CACHE_KEY = 'settingmodule.settings';

    // key => type, group (the screen section), default, rules (screen validation), feature (hidden while disabled)
    const DEFINITIONS = [
        'zone_delivery_fee' => ['type' => 'number', 'group' => 'delivery', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99'],
        'max_file_size_mb' => ['type' => 'number', 'group' => 'uploads', 'default' => 50, 'rules' => 'required|integer|min:1|max:2048'],
        'whatsapp_number' => ['type' => 'string', 'group' => 'contact', 'default' => '', 'rules' => 'nullable|string|max:30'],
        'instapay_number' => ['type' => 'string', 'group' => 'payment', 'default' => '', 'rules' => 'nullable|string|max:100'],
        'instapay_name' => ['type' => 'string', 'group' => 'payment', 'default' => '', 'rules' => 'nullable|string|max:255'],
        'wallet_number' => ['type' => 'string', 'group' => 'payment', 'default' => '', 'rules' => 'nullable|string|max:30'],
        // hidden features
        'min_order_enabled' => ['type' => 'boolean', 'group' => 'order_limits', 'default' => false, 'rules' => 'required|boolean', 'feature' => 'order_limits'],
        'min_order_amount' => ['type' => 'number', 'group' => 'order_limits', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'feature' => 'order_limits'],
        'free_delivery_enabled' => ['type' => 'boolean', 'group' => 'order_limits', 'default' => false, 'rules' => 'required|boolean', 'feature' => 'order_limits'],
        'free_delivery_threshold' => ['type' => 'number', 'group' => 'order_limits', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'feature' => 'order_limits'],
    ];

    private $settingRepository;

    private $zoneService;

    public function __construct(SettingRepository $settingRepository, ZoneService $zoneService)
    {
        $this->settingRepository = $settingRepository;
        $this->zoneService = $zoneService;
    }

    public function featureEnabled(string $feature): bool
    {
        return (bool) config('settingmodule.features.' . $feature, false);
    }

    // [key => definition] of the settings shown on the screen (hidden features left out while disabled)
    public function visibleDefinitions(): array
    {
        return array_filter(self::DEFINITIONS, fn ($definition) => empty($definition['feature']) || $this->featureEnabled($definition['feature']));
    }

    // [group => [key => definition]] for the screen, in DEFINITIONS order
    public function groups(): array
    {
        $groups = [];
        foreach ($this->visibleDefinitions() as $key => $definition) {
            $groups[$definition['group']][$key] = $definition;
        }

        return $groups;
    }

    // the value cast by its type (number => int / float, boolean => bool), or the default
    public function get(string $key)
    {
        $definition = self::DEFINITIONS[$key] ?? ['type' => 'string', 'default' => null];
        $all = $this->all();
        if (! array_key_exists($key, $all) || $all[$key] === null) {
            return $definition['default'];
        }

        return $this->cast($all[$key], $definition['type']);
    }

    // [key => raw value] of every saved setting (cached)
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => $this->settingRepository->pairs());
    }

    /**
     * Saves the given keys (unknown keys are ignored). When zone_delivery_fee changes, every zone gets it.
     * Called by the screen with the visible keys only.
     */
    public function set(array $values): void
    {
        $values = array_intersect_key($values, self::DEFINITIONS);
        $oldFee = $this->get('zone_delivery_fee');

        DB::transaction(function () use ($values, $oldFee) {
            foreach ($values as $key => $value) {
                $type = self::DEFINITIONS[$key]['type'];
                $this->settingRepository->put($key, $this->store($value, $type), $type);
            }

            if (array_key_exists('zone_delivery_fee', $values) && (float) $values['zone_delivery_fee'] !== (float) $oldFee) {
                $this->zoneService->syncDeliveryFee((float) $values['zone_delivery_fee']);
            }
        });

        Cache::forget(self::CACHE_KEY);
    }

    // seeds the missing keys with their defaults (existing values are kept)
    public function seedDefaults(): void
    {
        foreach (self::DEFINITIONS as $key => $definition) {
            if (! $this->settingRepository->exists($key)) {
                $this->settingRepository->put($key, $this->store($definition['default'], $definition['type']), $definition['type']);
            }
        }
        Cache::forget(self::CACHE_KEY);
    }

    // hidden feature (order phase): the minimum order amount, null while the feature or the setting is off
    public function minOrderAmount(): ?float
    {
        return $this->featureEnabled('order_limits') && $this->get('min_order_enabled') ? (float) $this->get('min_order_amount') : null;
    }

    // hidden feature (order phase): orders from this amount have NO delivery fee at all (base + extras), null while off
    public function freeDeliveryThreshold(): ?float
    {
        return $this->featureEnabled('order_limits') && $this->get('free_delivery_enabled') ? (float) $this->get('free_delivery_threshold') : null;
    }

    private function cast(?string $value, string $type)
    {
        return match ($type) {
            'boolean' => (bool) $value,
            'number' => is_numeric($value) ? $value + 0 : 0,
            default => (string) $value,
        };
    }

    private function store($value, string $type): string
    {
        return match ($type) {
            'boolean' => $value ? '1' : '0',
            'number' => (string) ($value + 0),
            default => (string) ($value ?? ''),
        };
    }
}
