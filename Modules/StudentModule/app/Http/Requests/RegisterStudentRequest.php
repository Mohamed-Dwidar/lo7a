<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Modules\StudentModule\app\Services\StudentService;

// Only these fields are used (validated()); userable_type / userable_id are never read from the request.
class RegisterStudentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'referral_code' => app(StudentService::class)->normalizeReferralCode($this->input('referral_code', $this->query('ref'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email:rfc,filter|max:255|unique:users,email',
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9\s\-]{8,20}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'referral_code' => 'nullable|string|max:20|exists:students,referral_code',
        ];
    }

    public function attributes(): array
    {
        return __('studentmodule::auth.attributes');
    }

    public function messages(): array
    {
        return [
            'referral_code.exists' => __('studentmodule::auth.referral_invalid'),
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
