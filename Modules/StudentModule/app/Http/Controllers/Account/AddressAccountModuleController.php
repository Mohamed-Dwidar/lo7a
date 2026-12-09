<?php

namespace Modules\StudentModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentModule\app\Http\Requests\AddressRequest;
use Modules\StudentModule\app\Services\StudentAddressService;
use Modules\ZoneModule\app\Services\ZoneService;

// the logged in student's default delivery address (/account/address)
class AddressAccountModuleController extends Controller
{
    private $addressService;

    private $zoneService;

    public function __construct(StudentAddressService $addressService, ZoneService $zoneService)
    {
        $this->addressService = $addressService;
        $this->zoneService = $zoneService;
    }

    public function edit(Request $request)
    {
        $address = $this->addressService->defaultFor($request->user()->userable);

        // the active zones, [id => name]
        $zones = $this->zoneService->activeZones()->pluck('name', 'id')->all();

        return view('studentmodule::account.address', compact('address', 'zones'));
    }

    public function update(AddressRequest $request)
    {
        $this->addressService->saveDefault($request->user()->userable, $request->validated());

        return redirect()->route('account.profile.show')->with('success', __('messages.account.address_saved'));
    }
}
