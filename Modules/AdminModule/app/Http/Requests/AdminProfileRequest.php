<?php

namespace Modules\AdminModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// the logged in admin's own profile (admin.account.profile); a new email needs his current password
class AdminProfileRequest extends FormRequest
{
    public function rules(): array
    {
        $emailChanged = $this->input('email') !== $this->user()->email;

        return [
            'name' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'email' => ['required', 'email:rfc,filter', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'email_password' => $emailChanged ? ['required', 'string', 'current_password:web'] : ['nullable'],
        ];
    }

    public function attributes(): array
    {
        return ['email_password' => __('admin_account.attributes.current_password')] + __('admins.attributes');
    }

    public function messages(): array
    {
        return [
            'email_password.required' => __('admin_account.email_password_required'),
            'email_password.current_password' => __('admin_account.current_password_wrong'),
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
