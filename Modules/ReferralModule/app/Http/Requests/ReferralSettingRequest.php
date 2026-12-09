<?php

namespace Modules\ReferralModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SettingModule\app\Services\SettingService;

// the referral settings screen (PUT): only the keys of the 'referrals' page are validated (and so kept by validated());
// a value whose type is percent is at most 100
class ReferralSettingRequest extends FormRequest
{
    public function rules(): array
    {
        $rules = array_map(fn ($definition) => $definition['rules'], app(SettingService::class)->visibleDefinitions('referrals'));
        foreach (['referee_discount' => 'referee_discount_value', 'referrer_reward' => 'referrer_reward_value'] as $prefix => $valueKey) {
            if (isset($rules[$valueKey]) && $this->input($prefix . '_type') === 'percent') {
                $rules[$valueKey] .= '|max:100';
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return __('messages.settings.keys');
    }

    public function authorize(): bool
    {
        return true;
    }
}
