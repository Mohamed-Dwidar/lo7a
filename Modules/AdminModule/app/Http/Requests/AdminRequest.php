<?php

namespace Modules\AdminModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\AdminModule\app\Services\AdminService;
use Modules\UserModule\app\Contracts\Userable;

// create (POST) / update (PUT {id}); the password is required only on create
class AdminRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = $this->route('id') ? app(AdminService::class)->findOne($this->route('id'))->user?->id : null;

        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email:rfc,filter', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'password' => [$this->route('id') ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'status' => ['required', Rule::in(Userable::STATUSES)],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
    }

    public function attributes(): array
    {
        return __('adminmodule::admins.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
