<?php

namespace Modules\PaperModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\PaperModule\app\Services\PaperPriceService;

// the price matrix (PUT): prices[typeId][sizeId][bw|color], empty = not available
class PaperPriceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'prices' => 'nullable|array',
            'prices.*' => 'array',
            'prices.*.*' => 'array',
            'prices.*.*.bw' => 'nullable|numeric|min:0|max:99999999.99',
            'prices.*.*.color' => 'nullable|numeric|min:0|max:99999999.99',
        ];
    }

    // "Glossy A1 (Black & white)" instead of prices.3.2.bw
    public function attributes(): array
    {
        $matrix = app(PaperPriceService::class)->matrix();
        $attributes = [];
        foreach ($matrix['types'] as $type) {
            foreach ($matrix['sizes'] as $size) {
                foreach (['bw', 'color'] as $option) {
                    $attributes["prices.{$type->id}.{$size->id}.{$option}"] = __('messages.paper_prices.cell', [
                        'type' => $type->name, 'size' => $size->name, 'option' => __('messages.paper_prices.' . $option),
                    ]);
                }
            }
        }

        return $attributes;
    }

    public function authorize(): bool
    {
        return true;
    }
}
