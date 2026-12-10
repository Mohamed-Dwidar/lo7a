<?php

namespace Modules\StudentModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\StudentModule\app\Http\Requests\Concerns\StudentProfileRules;
use Modules\StudentModule\app\Services\StudentAdminService;
use Modules\StudentModule\app\Services\StudentService;

// admin.students.store / update: the rules of the student's own profile; the friend's code only when adding
class StudentAdminRequest extends FormRequest
{
    use StudentProfileRules;

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
        if (! $this->route('id')) {
            $this->merge(['referral_code' => app(StudentService::class)->normalizeReferralCode($this->input('referral_code'))]);
        }
    }

    public function rules(): array
    {
        $student = $this->route('id') ? app(StudentAdminService::class)->findOne($this->route('id')) : null;
        $rules = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email:rfc,filter', 'max:255', Rule::unique('users', 'email')->ignore($student?->user->id)],
        ] + $this->profileRules($student?->id);

        return $student ? $rules : $rules + ['referral_code' => 'nullable|string|max:20|exists:students,referral_code'];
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
