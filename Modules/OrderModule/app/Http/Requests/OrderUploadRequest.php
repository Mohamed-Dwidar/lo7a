<?php

namespace Modules\OrderModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\SettingModule\app\Services\SettingService;

// one file of the New order screen: PDF / JPG / PNG up to the setting max_file_size_mb; pages = the browser's count (PDF)
class OrderUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) app(SettingService::class)->get('max_file_size_mb') * 1024;

        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'mimetypes:application/pdf,image/jpeg,image/png', 'max:' . $maxKb],
            'pages' => ['nullable', 'integer', 'min:1', 'max:' . (int) config('ordermodule.pdf.max_pages', 2000)],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => __('messages.orders.upload.type'),
            'file.mimetypes' => __('messages.orders.upload.type'),
            'file.max' => __('messages.orders.upload.size', ['max' => app(SettingService::class)->get('max_file_size_mb')]),
            'file.uploaded' => __('messages.orders.upload.size', ['max' => app(SettingService::class)->get('max_file_size_mb')]),
        ];
    }

    public function attributes(): array
    {
        return ['file' => __('messages.orders.attributes.file'), 'pages' => __('messages.orders.attributes.pages')];
    }
}
