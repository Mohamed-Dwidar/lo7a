<?php

namespace Modules\StudentModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

// the logged in student's area (/account)
class StudentAccountModuleController extends Controller
{
    // placeholder until the orders module
    public function dashboard(Request $request)
    {
        $student = $request->user()->userable;

        return view('studentmodule::account.dashboard', compact('student'));
    }
}
