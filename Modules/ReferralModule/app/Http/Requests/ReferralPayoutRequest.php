<?php

namespace Modules\ReferralModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\ReferralModule\app\Services\ReferralService;

// a payout (POST): the amount is never sent, it is the student's whole balance
class ReferralPayoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'method' => ['required', Rule::in(ReferralService::PAYOUT_METHODS)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return __('messages.referrals.payout_attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
