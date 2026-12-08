<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Modules\StudentModule\app\Http\Requests\Concerns\StudentProfileRules;
use Modules\StudentModule\app\Services\StudentService;

// Only these fields are used (validated()); userable_type / userable_id are never read from the request.
class RegisterStudentRequest extends FormRequest
{
    use StudentProfileRules;

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
        $this->merge([
            'referral_code' => app(StudentService::class)->normalizeReferralCode($this->input('referral_code', $this->query('ref'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email:rfc,filter|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
            'referral_code' => 'nullable|string|max:20|exists:students,referral_code',
        ] + $this->profileRules();
    }

    public function attributes(): array
    {
        return __('messages.auth.attributes');
    }

    public function messages(): array
    {
        return [
            'referral_code.exists' => __('messages.auth.referral_invalid'),
        ] + $this->profileMessages();
    }

    public function authorize(): bool
    {
        return true;
    }
}
