<?php

namespace Modules\StudentModule\app\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Password;
use Modules\StudentModule\app\Http\Requests\ForgotPasswordRequest;
use Modules\StudentModule\app\Http\Requests\LoginStudentRequest;
use Modules\StudentModule\app\Http\Requests\RegisterStudentRequest;
use Modules\StudentModule\app\Http\Requests\ResetPasswordRequest;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Services\AuthService;
use Modules\StudentModule\app\Services\StudentService;

// students: register / login / logout / forgot + reset password (admins log in at /admin/login, AdminModule)
class StudentAuthModuleController extends Controller
{
    private $authService;

    private $studentService;

    private $pickupPointService;

    public function __construct(AuthService $authService, StudentService $studentService, PickupPointService $pickupPointService)
    {
        $this->authService = $authService;
        $this->studentService = $studentService;
        $this->pickupPointService = $pickupPointService;
    }

    public function loginForm()
    {
        return view('studentmodule::auth.login');
    }

    public function login(LoginStudentRequest $request)
    {
        $data = $request->validated();
        $user = $this->studentService->findUserByPhone($data['phone']);
        $error = $this->authService->loginFound($request, $user, $data['password'], $request->boolean('remember'), Student::class);
        if ($error) {
            return back()->withErrors(['phone' => $error])->onlyInput('phone');
        }

        return redirect()->intended(route('account.dashboard'));
    }

    // ?ref=CODE fills the referral code
    public function registerForm(Request $request)
    {
        $referralCode = $this->studentService->normalizeReferralCode($request->query('ref'));

        $colleges = $this->pickupPointService->activePoints();

        return view('studentmodule::auth.register', compact('referralCode', 'colleges'));
    }

    public function register(RegisterStudentRequest $request)
    {
        $user = $this->studentService->register($request->validated());
        $this->authService->loginUser($user, $request);

        return redirect()->route('account.profile.show')->with('success', __('messages.auth.registered'));
    }

    public function logout(Request $request)
    {
        $this->authService->logout($request);

        return redirect()->route('login');
    }

    public function forgotForm()
    {
        return view('studentmodule::auth.forgot-password');
    }

    // the same answer whether the email exists or not
    public function sendResetLink(ForgotPasswordRequest $request)
    {
        $status = $this->authService->sendResetLink($request->validated('email'), Student::class);
        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors(['email' => __($status)])->onlyInput('email');
        }

        return back()->with('success', __('passwords.sent'));
    }

    public function resetForm(Request $request, string $token)
    {
        return view('studentmodule::auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(ResetPasswordRequest $request)
    {
        $status = $this->authService->resetPassword($request->validated());
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->onlyInput('email');
        }

        return redirect()->route('login')->with('success', __($status));
    }
}
