<?php

namespace Modules\StudentModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\StudentModule\app\Http\Requests\UpdateProfileRequest;
use Modules\StudentModule\app\Services\StudentAddressService;
use Modules\StudentModule\app\Services\StudentService;

// the logged in student's profile (/account/profile); every action works on his own record only
class StudentAccountModuleController extends Controller
{
    private $studentService;

    private $pickupPointService;

    private $addressService;

    public function __construct(StudentService $studentService, PickupPointService $pickupPointService, StudentAddressService $addressService)
    {
        $this->studentService = $studentService;
        $this->pickupPointService = $pickupPointService;
        $this->addressService = $addressService;
    }

    // /account: the profile until the orders module
    public function dashboard()
    {
        return redirect()->route('account.profile.show');
    }

    public function show(Request $request)
    {
        $student = $request->user()->userable->load('pickupPoint');
        $address = $this->addressService->defaultFor($student);

        return view('studentmodule::account.profile.show', compact('student', 'address'));
    }

    public function edit(Request $request)
    {
        $student = $request->user()->userable;
        $colleges = $this->pickupPointService->activePoints();

        return view('studentmodule::account.profile.edit', compact('student', 'colleges'));
    }

    public function update(UpdateProfileRequest $request)
    {
        $this->studentService->updateProfile($request->user()->userable, $request->validated());

        return redirect()->route('account.profile.show')->with('success', __('messages.account.profile_saved'));
    }
}
