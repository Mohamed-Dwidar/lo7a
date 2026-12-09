<?php

namespace Modules\SettingModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SettingModule\app\Services\SettingService;

// the settings screen (PUT): only the visible keys are validated (and so kept by validated()); hidden features never are
class SettingRequest extends FormRequest
{
    public function rules(): array
    {
        return array_map(fn ($definition) => $definition['rules'], app(SettingService::class)->visibleDefinitions());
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
