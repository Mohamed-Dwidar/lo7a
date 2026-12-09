<?php

namespace Modules\ReferralModule\app\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\ReferralModule\app\Http\Requests\ReferralSettingRequest;
use Modules\SettingModule\app\Services\SettingService;

// can:referrals — the referral settings (SettingService page 'referrals'), saved by ajax
class ReferralSettingAdminModuleController extends Controller
{
    private $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    public function edit()
    {
        $groups = $this->settingService->groups('referrals');
        $values = [];
        foreach ($groups as $definitions) {
            foreach (array_keys($definitions) as $key) {
                $values[$key] = $this->settingService->get($key);
            }
        }

        return view('referralmodule::admin.settings.edit', compact('groups', 'values'));
    }

    public function update(ReferralSettingRequest $request)
    {
        $this->settingService->set($request->validated());

        return response()->json(['message' => __('messages.settings.saved')]);
    }
}
