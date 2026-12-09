<?php

namespace Modules\CouponModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\CouponModule\app\Models\Coupon;
use Modules\CouponModule\app\Services\CouponService;

// create (POST) / update (PUT {id}). Once the coupon has uses, code / type / value are not validated nor kept.
class CouponRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => app(CouponService::class)->normalizeCode($this->input('code'))]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('id');
        $locked = app(CouponService::class)->lockedFields($id);
        // a locked coupon keeps its type: the value / max discount rules follow the saved one
        $type = in_array('type', $locked, true) ? app(CouponService::class)->findOne($id)->type : $this->input('type');
        $money = 'max:99999999.99';

        $rules = [
            // a deleted coupon's code stays taken (its uses point to it)
            'code' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($id)],
            'type' => ['required', Rule::in(Coupon::TYPES)],
            'value' => ['required', 'numeric', 'min:0.01', $type === Coupon::TYPE_PERCENT ? 'max:100' : $money],
            'max_discount' => $type === Coupon::TYPE_PERCENT ? ['nullable', 'numeric', 'min:0.01', $money] : ['exclude'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', $money],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'per_student_limit' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'starts_at' => ['nullable', 'date_format:Y-m-d'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'first_order_only' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];

        return array_diff_key($rules, array_flip($locked));
    }

    public function messages(): array
    {
        return ['code.regex' => __('messages.coupons.code_format')];
    }

    public function attributes(): array
    {
        return __('messages.coupons.attributes');
    }

    public function authorize(): bool
    {
        return true;
    }
}
