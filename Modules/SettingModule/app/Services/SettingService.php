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

    /**
     * key => type, group (the screen section), default, rules (screen validation), feature (hidden while disabled),
     * page (the screen that edits it: 'site' (default) = admin.settings.edit, 'referrals' = admin.referrals.settings.edit),
     * nullable (an empty value is stored as null and get() returns null), money (a price / amount: currency addon on the screen), unit (another addon: messages.ui.units.*),
     * options (a select: [value], labels messages.settings.options.*), unit_from (the addon follows that percent | fixed select: % or EGP),
     * show_if (the field shows only while that condition holds: data-show-if, e.g. 'referee_discount_type=percent'),
     * col (the field box: col-md-6 for a pair, col-md-4 for a triple; default col-12, see 01-overview "Forms").
     */
    const DEFINITIONS = [
        'zone_delivery_fee' => ['type' => 'number', 'group' => 'delivery', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'money' => true],
        // the delivery time a student picks must be at least this many hours from now (OrderModule)
        'min_lead_hours' => ['type' => 'number', 'group' => 'delivery', 'default' => 3, 'rules' => 'required|integer|min:0|max:720', 'unit' => 'hours'],
        'max_file_size_mb' => ['type' => 'number', 'group' => 'uploads', 'default' => 50, 'rules' => 'required|integer|min:1|max:2048', 'unit' => 'mb'],
        'whatsapp_number' => ['type' => 'string', 'group' => 'contact', 'default' => '', 'rules' => 'nullable|string|max:30'],
        'instapay_number' => ['type' => 'string', 'group' => 'payment', 'default' => '', 'rules' => 'nullable|string|max:100', 'col' => 'col-md-6'],
        'instapay_name' => ['type' => 'string', 'group' => 'payment', 'default' => '', 'rules' => 'nullable|string|max:255', 'col' => 'col-md-6'],
        'wallet_number' => ['type' => 'string', 'group' => 'payment', 'default' => '', 'rules' => 'nullable|string|max:30'],
        // hidden features
        'min_order_enabled' => ['type' => 'boolean', 'group' => 'order_limits', 'default' => false, 'rules' => 'required|boolean', 'feature' => 'order_limits', 'col' => 'col-md-6'],
        'min_order_amount' => ['type' => 'number', 'group' => 'order_limits', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'feature' => 'order_limits', 'money' => true, 'col' => 'col-md-6'],
        'free_delivery_enabled' => ['type' => 'boolean', 'group' => 'order_limits', 'default' => false, 'rules' => 'required|boolean', 'feature' => 'order_limits', 'col' => 'col-md-6'],
        'free_delivery_threshold' => ['type' => 'number', 'group' => 'order_limits', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'feature' => 'order_limits', 'money' => true, 'col' => 'col-md-6'],
        // referral program (ReferralModule page, can:referrals)
        'referrals_enabled' => ['type' => 'boolean', 'group' => 'referral_program', 'default' => false, 'rules' => 'required|boolean', 'page' => 'referrals'],
        // *_type: percent | fixed; *_value: a percent (max 100, checked by ReferralSettingRequest) or an amount
        'referee_discount_type' => ['type' => 'string', 'group' => 'referee', 'default' => 'percent', 'rules' => 'required|in:percent,fixed', 'page' => 'referrals', 'options' => ['percent', 'fixed'], 'col' => 'col-md-4'],
        'referee_discount_value' => ['type' => 'number', 'group' => 'referee', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'page' => 'referrals', 'unit_from' => 'referee_discount_type', 'col' => 'col-md-4'],
        'referee_discount_max' => ['type' => 'number', 'group' => 'referee', 'default' => null, 'rules' => 'nullable|numeric|min:0|max:99999999.99', 'page' => 'referrals', 'nullable' => true, 'money' => true, 'show_if' => 'referee_discount_type=percent', 'col' => 'col-md-4'],
        'referrer_reward_type' => ['type' => 'string', 'group' => 'referrer', 'default' => 'percent', 'rules' => 'required|in:percent,fixed', 'page' => 'referrals', 'options' => ['percent', 'fixed'], 'col' => 'col-md-4'],
        'referrer_reward_value' => ['type' => 'number', 'group' => 'referrer', 'default' => 0, 'rules' => 'required|numeric|min:0|max:99999999.99', 'page' => 'referrals', 'unit_from' => 'referrer_reward_type', 'col' => 'col-md-4'],
        'referrer_min_order_amount' => ['type' => 'number', 'group' => 'referrer', 'default' => null, 'rules' => 'nullable|numeric|min:0|max:99999999.99', 'page' => 'referrals', 'nullable' => true, 'money' => true, 'col' => 'col-md-4'],
        'balance_usable_on_orders' => ['type' => 'boolean', 'group' => 'referral_balance', 'default' => false, 'rules' => 'required|boolean', 'page' => 'referrals'],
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

    // [key => definition] of the settings shown on that page's screen (hidden features left out while disabled)
    public function visibleDefinitions(string $page = 'site'): array
    {
        return array_filter(self::DEFINITIONS, fn ($definition) => ($definition['page'] ?? 'site') === $page
            && (empty($definition['feature']) || $this->featureEnabled($definition['feature'])));
    }

    // [group => [key => definition]] for that page's screen, in DEFINITIONS order
    public function groups(string $page = 'site'): array
    {
        $groups = [];
        foreach ($this->visibleDefinitions($page) as $key => $definition) {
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
                $this->settingRepository->put($key, $this->store($value, self::DEFINITIONS[$key]), self::DEFINITIONS[$key]['type']);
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
                $this->settingRepository->put($key, $this->store($definition['default'], $definition), $definition['type']);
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

    // the DB value; null for an empty nullable setting
    private function store($value, array $definition): ?string
    {
        if (! empty($definition['nullable']) && ($value === null || $value === '')) {
            return null;
        }

        return match ($definition['type']) {
            'boolean' => $value ? '1' : '0',
            'number' => (string) ($value + 0),
            default => (string) ($value ?? ''),
        };
    }
}
