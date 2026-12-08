<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class StudentAuthTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_login_dashboard_logout(): void
    {
        $this->makeStudent(['email' => 'st@example.com']);

        $this->post(route('login.store'), ['email' => 'st@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('login.store'), ['email' => 'st@example.com', 'password' => 'secret-123'])
            ->assertRedirect(route('account.dashboard'));
        $this->get(route('account.dashboard'))->assertOk()->assertSee('dir="ltr"', false);
        $this->post(route('account.logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_student_can_not_log_in(): void
    {
        $user = $this->makeStudent(['email' => 'off@example.com']);
        $user->userable->update(['status' => 'inactive']);

        $this->post(route('login.store'), ['email' => 'off@example.com', 'password' => 'secret-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $user = $this->makeStudent(['email' => 'forgot@example.com']);

        $this->post(route('password.email'), ['email' => 'forgot@example.com'])->assertSessionHas('success');
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token, 'email' => 'forgot@example.com', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));
    }

    public function test_reset_link_is_not_sent_to_admins(): void
    {
        Notification::fake();
        $this->seedPermissions();
        $admin = $this->makeAdmin('super-admin', ['email' => 'boss@example.com']);

        $this->post(route('password.email'), ['email' => 'boss@example.com'])->assertSessionHas('success');
        Notification::assertNothingSentTo($admin);
    }

    public function test_deleting_a_student_deletes_its_user(): void
    {
        $user = $this->makeStudent();
        Student::find($user->userable_id)->delete();

        $this->assertNull(User::find($user->id));
    }

    // data fix of users.userable_type after Student moved from UserModule to StudentModule
    public function test_student_class_move_migration(): void
    {
        $this->seedPermissions();
        $user = $this->makeStudent();
        $admin = $this->makeAdmin();
        $migration = require base_path('Modules/StudentModule/database/Migrations/2026_12_08_000001_move_student_class_to_student_module.php');

        $migration->down();
        $this->assertSame('Modules\UserModule\app\Models\Student', $user->fresh()->userable_type);

        $migration->up();
        $user = $user->fresh();
        $this->assertSame(Student::class, $user->userable_type);
        $this->assertInstanceOf(Student::class, $user->userable);
        $this->assertSame(\Modules\AdminModule\app\Models\Admin::class, $admin->fresh()->userable_type);
    }
}
