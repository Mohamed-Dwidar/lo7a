<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\StudentModule\app\Http\Requests\Concerns\StudentProfileRules;

// students log in with their mobile number (spaces / dashes are dropped, like on register)
class LoginStudentRequest extends FormRequest
{
    use StudentProfileRules;

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
    }

    public function rules(): array
    {
        return [
            'phone' => 'required|string|max:30',
            'password' => 'required|string',
        ];
    }

    public function attributes(): array
    {
        return __('messages.auth.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
