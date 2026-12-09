<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\OrderModule\app\Http\Requests\Concerns\OrderFormRules;

// the form state sent for the summary (account.orders.quote): everything optional, nothing is refused for missing specs
class OrderQuoteRequest extends FormRequest
{
    use OrderFormRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->pricingRules(false);
    }
}
