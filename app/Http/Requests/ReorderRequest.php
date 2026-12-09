<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// drag and drop in an admin list (datatables.js data-reorder): the ids of the dragged page, in their new order.
// A subclass names its table.
abstract class ReorderRequest extends FormRequest
{
    protected string $table;

    public function rules(): array
    {
        return [
            'ids' => 'required|array|min:2|max:500',
            'ids.*' => 'required|integer|distinct|exists:' . $this->table . ',id',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
