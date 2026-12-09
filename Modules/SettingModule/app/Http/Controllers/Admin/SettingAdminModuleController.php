<?php

namespace Modules\SettingModule\app\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Modules\SettingModule\app\Http\Requests\SettingRequest;
use Modules\SettingModule\app\Services\SettingService;

// role:super-admin — one settings page, grouped; saved by ajax
class SettingAdminModuleController extends Controller
{
    private $settingService;

    public function __construct(SettingService $settingService)
    {
        $this->settingService = $settingService;
    }

    public function edit()
    {
        $groups = $this->settingService->groups();
        $values = [];
        foreach ($groups as $definitions) {
            foreach (array_keys($definitions) as $key) {
                $values[$key] = $this->settingService->get($key);
            }
        }

        return view('settingmodule::admin.settings.edit', compact('groups', 'values'));
    }

    public function update(SettingRequest $request)
    {
        $this->settingService->set($request->validated());

        return response()->json(['message' => __('messages.settings.saved')]);
    }
}
