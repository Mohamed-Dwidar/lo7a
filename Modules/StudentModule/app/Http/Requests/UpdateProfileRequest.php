<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\StudentModule\app\Http\Requests\Concerns\StudentProfileRules;

// the logged in student's profile (account.profile.update); the email (users) and the mobile number (students) are unique, except his own
class UpdateProfileRequest extends FormRequest
{
    use StudentProfileRules;

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email:rfc,filter', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
        ] + $this->profileRules($this->user()->userable_id);
    }

    public function attributes(): array
    {
        return __('messages.auth.attributes');
    }

    public function messages(): array
    {
        return $this->profileMessages();
    }

    public function authorize(): bool
    {
        return true;
    }
}
