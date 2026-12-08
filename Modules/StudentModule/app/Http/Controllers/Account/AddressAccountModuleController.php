<?php

namespace Modules\StudentModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentModule\app\Http\Requests\AddressRequest;
use Modules\StudentModule\app\Services\StudentAddressService;

// the logged in student's default delivery address (/account/address)
class AddressAccountModuleController extends Controller
{
    private $addressService;

    public function __construct(StudentAddressService $addressService)
    {
        $this->addressService = $addressService;
    }

    public function edit(Request $request)
    {
        $address = $this->addressService->defaultFor($request->user()->userable);

        return view('studentmodule::account.address', compact('address'));
    }

    public function update(AddressRequest $request)
    {
        $this->addressService->saveDefault($request->user()->userable, $request->validated());

        return redirect()->route('account.profile.show')->with('success', __('messages.account.address_saved'));
    }
}
