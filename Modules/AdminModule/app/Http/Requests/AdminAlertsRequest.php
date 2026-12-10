<?php

namespace Modules\AdminModule\app\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// the logged in admin's new-order alerts (admin.account.alerts); a switch sends only its own one
class AdminAlertsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'alert_sound' => 'required_without:alert_desktop|boolean',
            'alert_desktop' => 'required_without:alert_sound|boolean',
        ];
    }

    public function authorize(): bool
    {
        return true;
    }
}
