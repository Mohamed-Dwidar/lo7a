<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

// account.password.update: the current password must be right
class UpdatePasswordRequest extends FormRequest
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
        return __('messages.account.password_attributes');
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => __('messages.account.current_password_wrong'),
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
