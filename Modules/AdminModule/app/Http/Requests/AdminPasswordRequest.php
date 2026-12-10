<?php

namespace Modules\AdminModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

// the logged in admin's new password (admin.account.password): the current one must be right
class AdminPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function attributes(): array
    {
        return __('admin_account.attributes');
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => __('admin_account.current_password_wrong'),
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
