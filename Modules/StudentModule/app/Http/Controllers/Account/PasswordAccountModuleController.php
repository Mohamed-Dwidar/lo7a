<?php

namespace Modules\StudentModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentModule\app\Http\Requests\UpdatePasswordRequest;
use Modules\StudentModule\app\Services\StudentService;

// the logged in student changes his password (/account/password)
class PasswordAccountModuleController extends Controller
{
    private $studentService;

    public function __construct(StudentService $studentService)
    {
        $this->studentService = $studentService;
    }

    public function edit()
    {
        return view('studentmodule::account.password');
    }

    public function update(UpdatePasswordRequest $request)
    {
        $this->studentService->changePassword($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('account.password.edit')->with('success', __('messages.account.password_saved'));
    }
}
