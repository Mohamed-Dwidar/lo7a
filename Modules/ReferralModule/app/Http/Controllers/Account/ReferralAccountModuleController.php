<?php

namespace Modules\ReferralModule\app\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\ReferralModule\app\Services\ReferralService;

// the logged in student's referrals (/account/referrals): his own code, referees, rewards and payouts only
class ReferralAccountModuleController extends Controller
{
    private $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    public function index(Request $request)
    {
        $student = $request->user()->userable;
        $settings = $this->referralService->settings();
        $referred = $this->referralService->referredStudents($student);
        $rewards = $this->referralService->rewardsOf($student);
        $payouts = $this->referralService->payoutsOf($student);

        return view('referralmodule::account.index', compact('student', 'settings', 'referred', 'rewards', 'payouts'));
    }
}
