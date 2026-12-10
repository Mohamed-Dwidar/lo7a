<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\AdminModule\app\Models\Admin;
use Modules\UserModule\app\Models\User;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AdminScreensTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
    }

    public function test_pages_render(): void
    {
        $this->actingAs($this->super);
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));   // logged in already
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('assets/images/logo-h.png');
        $this->get(route('admin.admins.create'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-modal-size', false);
        $this->get(route('admin.admins.edit', $this->super->userable_id))->assertOk();
        $this->get(route('admin.roles.create'))->assertOk()->assertSee('name="permissions[]"', false);
    }

    public function test_guest_pages_render(): void
    {
        foreach (['admin.login', 'login', 'register', 'password.request'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('dir="ltr"', false)->assertSee('assets/images/favicon.png');
        }
        $this->get(route('password.reset', 'token'))->assertOk();
    }

    public function test_direction_follows_the_locale(): void
    {
        $this->get(route('login'))->assertSee('dir="ltr"', false)->assertDontSee('custom_rtl.css');

        app()->setLocale('ar');
        $this->get(route('login'))->assertSee('dir="rtl"', false)->assertSee('data-pc-direction="rtl"', false)
            ->assertSee('custom_rtl.css')->assertSee(__('messages.auth.login_title'));
    }

    public function test_admin_login_and_logout(): void
    {
        $this->makeAdmin('super-admin', ['email' => 'boss@example.com']);

        $this->post(route('admin.login.store'), ['email' => 'boss@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('admin.login.store'), ['email' => 'boss@example.com', 'password' => 'secret-123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admins_crud(): void
    {
        $this->actingAs($this->super);
        $this->makeRole('Supervisor', ['orders']);

        $this->postJson(route('admin.admins.store'), [
            'name' => 'New Admin', 'email' => 'new@example.com', 'phone' => '01055555555',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123', 'status' => 'active', 'role' => 'Supervisor',
        ])->assertOk()->assertJsonPath('reload', true);

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame(Admin::class, $user->userable_type);
        $this->assertTrue($user->hasRole('Supervisor'));

        $this->putJson(route('admin.admins.update', $user->userable_id), [
            'name' => 'Edited Admin', 'email' => 'new@example.com', 'status' => 'inactive', 'role' => 'Supervisor',
        ])->assertOk()->assertJsonPath('row.name', 'Edited Admin');
        $this->assertSame('inactive', $user->fresh()->userable->status);

        $this->postJson(route('admin.admins.store'), ['name' => '', 'email' => 'bad', 'role' => 'x', 'status' => 'x'])
            ->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'password', 'role', 'status']);

        // deleting the profile deletes its User
        $this->deleteJson(route('admin.admins.destroy', $user->userable_id))->assertOk()->assertJsonPath('row', null);
        $this->assertNull(User::find($user->id));
        $this->assertNull(Admin::find($user->userable_id));
    }

    public function test_admin_guards(): void
    {
        $this->actingAs($this->super);

        // himself
        $this->deleteJson(route('admin.admins.destroy', $this->super->userable_id))->assertStatus(422);
        $this->putJson(route('admin.admins.update', $this->super->userable_id), [
            'name' => 'x', 'email' => $this->super->email, 'status' => 'inactive', 'role' => 'super-admin',
        ])->assertStatus(422);

        // the last active super-admin can not lose the role
        $this->makeRole('Supervisor');
        $other = $this->makeAdmin('Supervisor');
        $this->actingAs($other)->get(route('admin.admins.index'))->assertForbidden();
        $this->assertSame(1, User::role('super-admin')->count());
    }

    public function test_roles_crud(): void
    {
        $this->actingAs($this->super);

        $this->postJson(route('admin.roles.store'), ['name' => 'Accountant', 'permissions' => ['orders', 'pricing']])->assertOk();
        $role = Role::findByName('Accountant', 'web');
        $this->assertEqualsCanonicalizing(['orders', 'pricing'], $role->permissions->pluck('name')->all());

        $this->putJson(route('admin.roles.update', $role->id), ['name' => 'Accountant', 'permissions' => ['coupons']])
            ->assertOk()->assertJsonPath('row.name', 'Accountant');
        $this->assertSame(['coupons'], $role->fresh()->permissions->pluck('name')->all());

        $this->postJson(route('admin.roles.store'), ['name' => 'x', 'permissions' => ['not-a-permission']])->assertStatus(422);
        $this->postJson(route('admin.roles.store'), ['name' => 'super-admin'])->assertStatus(422);

        // super-admin is fixed
        $super = Role::findByName('super-admin', 'web');
        $this->get(route('admin.roles.edit', $super->id))->assertForbidden();
        $this->putJson(route('admin.roles.update', $super->id), ['name' => 'abc'])->assertStatus(422);
        $this->deleteJson(route('admin.roles.destroy', $super->id))->assertStatus(422);

        // a role in use can not be deleted
        $this->makeAdmin('Accountant');
        $this->deleteJson(route('admin.roles.destroy', $role->id))->assertStatus(422);

        $this->getJson(route('admin.roles.data'))->assertOk()->assertJsonPath('recordsTotal', 2);
    }
}
