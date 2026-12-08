<?php

namespace Modules\StudentModule\app\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Modules\PickupPointModule\app\Services\PickupPointService;

// the fields shared by register and the profile form: mobile number, college (an active one)
trait StudentProfileRules
{
    // Egyptian mobile: 01 + 0/1/2/5 + 8 digits (spaces / dashes are dropped first)
    protected function normalizePhone(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => preg_replace('/[\s\-]/', '', (string) $this->input('phone'))]);
        }
    }

    // $studentId: the student being edited (his own number is allowed), null on register
    protected function profileRules(?int $studentId = null): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^01[0125][0-9]{8}$/', Rule::unique('students', 'phone')->ignore($studentId)],
            'pickup_point_id' => ['required', 'integer', Rule::in(app(PickupPointService::class)->activePointIds())],
        ];
    }

    protected function profileMessages(): array
    {
        return [
            'phone.regex' => __('messages.account.phone_invalid'),
            'phone.unique' => __('messages.account.phone_taken'),
            'pickup_point_id.in' => __('messages.account.college_invalid'),
        ];
    }
}
