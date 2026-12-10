<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// super-admin: delete the files of closed orders older than N days
class OrderPurgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['days' => ['required', 'integer', 'min:1', 'max:3650']];
    }

    public function attributes(): array
    {
        return ['days' => __('messages.order_files.days')];
    }
}
