<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// admin: the "Printed" switch of a file
class OrderPrintedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['printed' => ['required', 'boolean']];
    }
}
