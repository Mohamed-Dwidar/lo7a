<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

// admin "My account": own profile, password and alert preferences
class AdminAccountTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
    }

    public function test_every_admin_opens_it_and_only_orders_admins_have_alerts(): void
    {
        $this->get(route('admin.account'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->makeStudent())->get(route('admin.account'))->assertForbidden();

        $this->makeRole('coupons-admin', ['coupons']);
        $admin = $this->makeAdmin('coupons-admin');
        $this->actingAs($admin)->get(route('admin.account'))->assertOk()
            ->assertDontSee('data-alert-switch', false)->assertDontSee('data-alerts-banner', false)->assertDontSee('order-alerts.js', false);
        $this->patchJson(route('admin.account.alerts'), ['alert_sound' => false])->assertForbidden();
        $this->assertTrue($admin->userable->fresh()->alert_sound);

        $this->makeRole('orders-admin', ['orders']);
        $this->actingAs($this->makeAdmin('orders-admin'))->get(route('admin.account'))->assertOk()
            ->assertSee('id="alert-sound-page"', false)->assertSee('id="alert-desktop-page"', false)->assertSee('data-alerts-banner', false);
    }

    public function test_profile_and_a_new_email_needs_the_current_password(): void
    {
        $admin = $this->makeAdmin('super-admin', ['email' => 'old@example.com']);
        $other = $this->makeAdmin('super-admin', ['email' => 'taken@example.com']);
        $this->actingAs($admin);
        $save = fn (array $data) => $this->putJson(route('admin.account.profile'), $data + ['name' => 'New Name', 'phone' => '01012345678', 'email' => 'new@example.com']);

        $save([])->assertJsonValidationErrors('email_password');
        $save(['email_password' => 'wrong-one'])->assertJsonValidationErrors('email_password');
        $save(['email' => 'taken@example.com', 'email_password' => 'secret-123'])->assertJsonValidationErrors('email');
        $this->assertSame('old@example.com', $admin->fresh()->email);
        $this->assertSame('Test Admin', $admin->userable->fresh()->name);

        // the same email: no password; the status and the role can't be sent
        $save(['email' => 'old@example.com', 'status' => 'inactive', 'role' => 'x'])->assertOk();
        $this->assertSame(['New Name', '01012345678', 'active'], array_values($admin->userable->fresh()->only(['name', 'phone', 'status'])));

        $save(['email_password' => 'secret-123'])->assertOk()->assertJson(['redirect' => route('admin.account')]);
        $this->assertSame('new@example.com', $admin->fresh()->email);
        $this->assertTrue(Hash::check('secret-123', $admin->fresh()->password));
        $this->assertSame('taken@example.com', $other->fresh()->email);
    }

    public function test_password_change(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);
        $save = fn (string $current, string $new, string $confirm) => $this->putJson(route('admin.account.password'),
            ['current_password' => $current, 'password' => $new, 'password_confirmation' => $confirm]);

        $save('wrong-one', 'new-secret-1', 'new-secret-1')->assertJsonValidationErrors('current_password');
        $save('secret-123', 'short', 'short')->assertJsonValidationErrors('password');
        $save('secret-123', 'new-secret-1', 'other-secret')->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check('secret-123', $admin->fresh()->password));

        $save('secret-123', 'new-secret-1', 'new-secret-1')->assertOk();
        $this->assertTrue(Hash::check('new-secret-1', $admin->fresh()->password));
    }

    public function test_alert_preferences_are_saved_one_by_one_for_this_admin(): void
    {
        $admin = $this->makeAdmin();
        $other = $this->makeAdmin();
        $prefs = fn ($user) => array_values($user->userable->fresh()->only(['alert_sound', 'alert_desktop']));
        $this->assertSame([true, true], $prefs($admin));

        $this->actingAs($admin)->get(route('admin.account'))->assertSee('data-alert-sound="1" data-alert-desktop="1"', false);
        $this->patchJson(route('admin.account.alerts'), ['alert_sound' => false])->assertOk();
        $this->assertSame([false, true], $prefs($admin));
        $this->patchJson(route('admin.account.alerts'), ['alert_desktop' => false])->assertOk();
        $this->patchJson(route('admin.account.alerts'), ['alert_sound' => true])->assertOk();
        $this->assertSame([true, false], $prefs($admin));
        $this->assertSame([true, true], $prefs($other));

        $this->patchJson(route('admin.account.alerts'), [])->assertUnprocessable();
        $this->patchJson(route('admin.account.alerts'), ['alert_sound' => 'loud'])->assertUnprocessable();

        $this->actingAs($admin->fresh())->get(route('admin.account'))->assertSee('data-alert-sound="1" data-alert-desktop="0"', false);
    }
}
