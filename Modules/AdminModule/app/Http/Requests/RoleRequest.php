<?php

namespace Modules\AdminModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'not_in:super-admin',
                Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($this->route('id'))],
            'permissions' => 'nullable|array',
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ];
    }

    public function attributes(): array
    {
        return __('adminmodule::roles.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
