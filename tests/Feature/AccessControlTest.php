<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\AdminModule\app\Models\Admin;
use Modules\AdminModule\database\Seeders\PermissionsSeeder;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
    }

    // every /admin route except the login page, with {id} filled
    private function adminRoutes(): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (!Str::is(['admin', 'admin/*'], $uri) || $route->getName() === 'admin.login' || $route->getName() === 'admin.login.store') {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = [$method, '/' . preg_replace('/\{[^}]+\}/', '1', $uri)];
            }
        }

        return $routes;
    }

    public function test_every_admin_route_is_behind_the_admin_middleware(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (Str::is(['admin', 'admin/*'], $route->uri()) && !Str::startsWith($route->getName(), 'admin.login')) {
                $this->assertContains('admin', $route->gatherMiddleware(), $route->uri() . ' is not behind the admin middleware');
            }
        }
    }

    public function test_student_is_blocked_from_every_admin_route(): void
    {
        $student = $this->makeStudent();
        $routes = $this->adminRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as [$method, $uri]) {
            $this->actingAs($student)->call($method, $uri)->assertForbidden();
        }
    }

    public function test_guest_is_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/admins')->assertRedirect(route('admin.login'));
        $this->get('/account')->assertRedirect(route('login'));
    }

    public function test_student_can_not_log_in_at_the_admin_login(): void
    {
        $this->makeStudent(['email' => 'st@example.com']);

        $this->post(route('admin.login.store'), ['email' => 'st@example.com', 'password' => 'secret-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_not_log_in_at_the_students_login_and_is_blocked_from_account(): void
    {
        $admin = $this->makeAdmin('super-admin', ['email' => 'ad@example.com', 'phone' => '01222222222']);

        // the admin's number is not a student's number
        $this->post(route('login.store'), ['phone' => '01222222222', 'password' => 'secret-123'])->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->actingAs($admin)->get('/account')->assertForbidden();
    }

    public function test_register_can_not_create_an_admin(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Attempt',
            'email' => 'hacker@example.com',
            'phone' => '01011111111',
            'password' => 'secret-123',
            'password_confirmation' => 'secret-123',
            'pickup_point_id' => $this->makeCollege()->id,
            // none of these may be used
            'userable_type' => Admin::class,
            'userable_id' => 1,
            'role' => 'super-admin',
            'roles' => ['super-admin'],
            'status' => 'inactive',
        ]);
        $response->assertRedirect(route('account.profile.show'));

        $user = User::where('email', 'hacker@example.com')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            ['id', 'email', 'password', 'userable_type', 'userable_id', 'remember_token', 'created_at', 'updated_at'],
            \Illuminate\Support\Facades\Schema::getColumnListing('users')
        );
        $this->assertSame('Attempt', $user->userable->name);
        $this->assertSame(Student::class, $user->userable_type);
        $this->assertInstanceOf(Student::class, $user->userable);
        $this->assertSame('active', $user->userable->status);
        $this->assertCount(0, $user->roles);
        $this->assertSame(0, Admin::count());

        $this->actingAs($user->fresh())->get('/admin')->assertForbidden();
    }

    public function test_register_sets_a_referral_code_and_the_referrer(): void
    {
        $referrer = $this->makeStudent()->userable;
        $college = $this->makeCollege();
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{8}$/', $referrer->referral_code);

        // ?ref= on the page fills the field
        $this->get(route('register', ['ref' => strtolower($referrer->referral_code)]))
            ->assertOk()->assertSee($referrer->referral_code);

        $this->post(route('register.store'), [
            'name' => 'Invited', 'email' => 'invited@example.com', 'phone' => '01022222222',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123',
            'referral_code' => strtolower($referrer->referral_code),
            'pickup_point_id' => $college->id,
        ])->assertRedirect(route('account.profile.show'));

        $invited = User::where('email', 'invited@example.com')->firstOrFail()->userable;
        $this->assertSame($referrer->id, $invited->referred_by);
        $this->assertNotSame($referrer->referral_code, $invited->referral_code);

        $this->post('/account/logout');
        $this->post(route('register.store'), [
            'name' => 'Wrong', 'email' => 'wrong@example.com', 'phone' => '01033333333',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123', 'referral_code' => 'NOPE1234',
            'pickup_point_id' => $college->id,
        ])->assertSessionHasErrors('referral_code');
    }

    public function test_super_admin_bypasses_every_permission(): void
    {
        $super = $this->makeAdmin('super-admin');
        $this->assertCount(0, $super->getAllPermissions(), 'super-admin should pass by Gate::before, not by attached permissions');

        foreach (PermissionsSeeder::PERMISSIONS as $permission) {
            $this->assertTrue(Gate::forUser($super)->allows($permission), $permission);
        }
        $this->assertTrue(Gate::forUser($super)->allows('anything-not-seeded'));

        $this->actingAs($super)->get(route('admin.admins.index'))->assertOk();
        $this->actingAs($super)->get(route('admin.roles.index'))->assertOk();
        $this->actingAs($super)->getJson(route('admin.admins.data'))->assertOk()->assertJsonPath('recordsTotal', 1);
    }

    public function test_sub_admin_without_the_permission_is_blocked(): void
    {
        Route::middleware(['web', 'admin', 'can:orders'])->get('admin/test-orders', fn () => 'orders page');

        $this->makeRole('Editor', ['content']);
        $subAdmin = $this->makeAdmin('Editor');

        $this->assertFalse(Gate::forUser($subAdmin)->allows('orders'));
        $this->assertTrue(Gate::forUser($subAdmin)->allows('content'));

        $this->actingAs($subAdmin)->get('/admin')->assertOk();
        $this->actingAs($subAdmin)->get('/admin/test-orders')->assertForbidden();
        // admins / roles screens are super-admin only, whatever the permissions
        $this->actingAs($subAdmin)->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs($subAdmin)->get(route('admin.roles.index'))->assertForbidden();

        $super = $this->makeAdmin('super-admin');
        $this->actingAs($super)->get('/admin/test-orders')->assertOk()->assertSee('orders page');
    }

    public function test_inactive_admin_is_logged_out(): void
    {
        $admin = $this->makeAdmin('super-admin');
        $this->makeAdmin('super-admin');
        $admin->userable->update(['status' => 'inactive']);

        $this->actingAs($admin->fresh())->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
