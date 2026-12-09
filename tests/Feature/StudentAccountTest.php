<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\StudentModule\app\Models\StudentAddress;
use Modules\StudentModule\app\Services\StudentAddressService;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class StudentAccountTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private function registerData(array $data = []): array
    {
        return $data + [
            'name' => 'New Student', 'email' => 'new@example.com', 'phone' => '0101 234 5678',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123',
        ];
    }

    public function test_register_with_college(): void
    {
        $college = $this->makeCollege(['name' => 'Alex Engineering']);
        $this->makeCollege(['name' => 'Hidden College', 'is_active' => false]);

        // only active points are offered
        $this->get(route('register'))->assertOk()->assertSee('Alex Engineering')->assertDontSee('Hidden College');

        $this->post(route('register.store'), $this->registerData(['pickup_point_id' => $college->id]))
            ->assertRedirect(route('account.profile.show'));

        $student = User::where('email', 'new@example.com')->firstOrFail()->userable;
        $this->assertSame($college->id, $student->pickup_point_id);
        $this->assertSame('01012345678', $student->phone);

        $this->get(route('account.profile.show'))->assertOk()->assertSee('Alex Engineering')->assertSee($student->referral_code);
        $this->get(route('register'))->assertDontSee('academic_year');
    }

    public function test_register_rejects_inactive_points_and_bad_input(): void
    {
        $inactive = $this->makeCollege(['is_active' => false]);

        $this->post(route('register.store'), $this->registerData(['pickup_point_id' => $inactive->id]))->assertSessionHasErrors('pickup_point_id');
        $this->post(route('register.store'), $this->registerData([
            'pickup_point_id' => $this->makeCollege()->id, 'phone' => '0123',
        ]))->assertSessionHasErrors('phone');
        $this->post(route('register.store'), $this->registerData())->assertSessionHasErrors('pickup_point_id');

        $this->assertGuest();
        $this->assertNull(User::where('email', 'new@example.com')->first());
    }

    public function test_profile_pages_and_update(): void
    {
        $user = $this->makeStudent(['email' => 'me@example.com']);
        $college = $this->makeCollege();
        $this->actingAs($user);

        foreach (['account.profile.show', 'account.profile.edit', 'account.password.edit', 'account.address.edit'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('student-theme')->assertDontSee('pc-sidebar');
        }

        $this->put(route('account.profile.update'), [
            'name' => 'Renamed', 'email' => 'renamed@example.com', 'phone' => '01512345678',
            'pickup_point_id' => $college->id,
            'balance' => 1000, 'referral_code' => 'HACKED12', 'status' => 'inactive',
        ])->assertRedirect(route('account.profile.show'))->assertSessionHas('success');

        $student = $user->fresh()->userable;
        $this->assertSame('Renamed', $student->name);
        $this->assertSame('renamed@example.com', $user->fresh()->email);
        $this->assertSame('01512345678', $student->phone);
        $this->assertSame($college->id, $student->pickup_point_id);
        // not editable
        $this->assertSame('0.00', $student->balance);
        $this->assertNotSame('HACKED12', $student->referral_code);
        $this->assertSame('active', $student->status);
    }

    public function test_profile_email_and_mobile_must_be_unique_except_my_own(): void
    {
        $this->makeStudent(['email' => 'taken@example.com', 'phone' => '01555555555']);
        $user = $this->makeStudent(['email' => 'me@example.com']);
        $college = $this->makeCollege();
        $data = ['name' => 'Me', 'phone' => '01012345678', 'pickup_point_id' => $college->id];
        $this->actingAs($user);

        $this->put(route('account.profile.update'), $data + ['email' => 'taken@example.com'])->assertSessionHasErrors('email');
        $this->assertSame('me@example.com', $user->fresh()->email);

        // keeping my own email is fine
        $this->put(route('account.profile.update'), $data + ['email' => 'me@example.com'])->assertSessionHasNoErrors();

        // the mobile number is the student login: one student per number (my own is fine)
        $this->put(route('account.profile.update'), ['phone' => '0155 555 5555', 'email' => 'me@example.com'] + $data)
            ->assertSessionHasErrors(['phone' => __('messages.account.phone_taken')]);
        $this->put(route('account.profile.update'), $data + ['email' => 'me@example.com'])->assertSessionHasNoErrors();

        // an inactive college can not be chosen on the profile either
        $inactive = $this->makeCollege(['is_active' => false]);
        $this->put(route('account.profile.update'), ['pickup_point_id' => $inactive->id, 'email' => 'me@example.com'] + $data)
            ->assertSessionHasErrors('pickup_point_id');

        // register: a number that is already registered
        $this->post('/account/logout');
        $this->post(route('register.store'), ['name' => 'Copy', 'email' => 'copy@example.com', 'phone' => '01555555555',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123', 'pickup_point_id' => $college->id])
            ->assertSessionHasErrors(['phone' => __('messages.account.phone_taken')]);
    }

    public function test_password_change(): void
    {
        $user = $this->makeStudent();
        $this->actingAs($user);

        $this->put(route('account.password.update'), [
            'current_password' => 'wrong-one', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('secret-123', $user->fresh()->password));

        $this->put(route('account.password.update'), [
            'current_password' => 'secret-123', 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertSessionHasErrors('password');

        $this->put(route('account.password.update'), [
            'current_password' => 'secret-123', 'password' => 'new-secret-1', 'password_confirmation' => 'new-secret-1',
        ])->assertRedirect(route('account.password.edit'))->assertSessionHas('success');
        $this->assertTrue(Hash::check('new-secret-1', $user->fresh()->password));
    }

    public function test_address_create_then_update_keeps_one_default(): void
    {
        $user = $this->makeStudent();
        $student = $user->userable;
        $this->actingAs($user);

        $this->put(route('account.address.update'), ['zone_id' => $this->zoneId('Smouha'), 'street' => 'Victor Emmanuel St.', 'floor' => '3'])
            ->assertRedirect(route('account.profile.show'));
        $this->put(route('account.address.update'), ['zone_id' => $this->zoneId('Gleem'), 'street' => 'Abu Qir St.', 'landmark' => 'Near the mosque'])
            ->assertRedirect(route('account.profile.show'));

        $this->assertSame(1, StudentAddress::where('student_id', $student->id)->count());
        $address = StudentAddress::where('student_id', $student->id)->first();
        $this->assertTrue($address->is_default);
        $this->assertSame('Gleem', $address->zone->name);
        $this->assertNull($address->floor);

        // even with an extra (old) default row, saving leaves exactly one default
        $student->addresses()->create(['zone_id' => $this->zoneId('Old'), 'street' => 'Old St.', 'is_default' => true]);
        app(StudentAddressService::class)->saveDefault($student, ['zone_id' => $this->zoneId('Miami'), 'street' => 'Gamal Abdel Nasser St.']);
        $this->assertSame(1, $student->addresses()->where('is_default', true)->count());

        $this->put(route('account.address.update'), ['zone_id' => ''])->assertSessionHasErrors(['zone_id', 'street']);
    }

    public function test_a_student_only_touches_his_own_data(): void
    {
        $me = $this->makeStudent(['email' => 'me@example.com', 'name' => 'Me']);
        $other = $this->makeStudent(['email' => 'other@example.com', 'name' => 'Other']);
        $college = $this->makeCollege();
        app(StudentAddressService::class)->saveDefault($other->userable, ['zone_id' => $this->zoneId('Other area'), 'street' => 'Other St.']);

        $this->actingAs($me);
        $this->get(route('account.profile.show'))->assertSee('me@example.com')->assertDontSee('other@example.com');

        // ids in the request are ignored: everything is saved on the logged in student
        $this->put(route('account.profile.update'), [
            'name' => 'Me Edited', 'email' => 'me@example.com', 'phone' => '01012345678', 'pickup_point_id' => $college->id,
            'id' => $other->userable_id, 'student_id' => $other->userable_id, 'user_id' => $other->id,
        ])->assertRedirect();
        $this->put(route('account.address.update'), [
            'zone_id' => $this->zoneId('My area'), 'street' => 'My St.', 'student_id' => $other->userable_id, 'id' => $other->userable->addresses()->first()->id,
        ])->assertRedirect();

        $this->assertSame('Me Edited', $me->fresh()->userable->name);
        $this->assertSame('Other', $other->fresh()->userable->name);
        $this->assertSame('Other area', $other->userable->addresses()->first()->zone->name);
        $this->assertSame(1, $other->userable->addresses()->count());
        $this->assertSame('My area', $me->userable->addresses()->first()->zone->name);
        $this->get(route('account.address.edit'))->assertSee('My St.')->assertDontSee('Other St.');   // (every active zone is a choice of the select)
    }

    public function test_guests_and_admins_can_not_open_the_account_pages(): void
    {
        $this->seedPermissions();
        foreach (['account.profile.show', 'account.profile.edit', 'account.password.edit', 'account.address.edit'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
        $this->put(route('account.profile.update'), [])->assertRedirect(route('login'));

        $this->actingAs($this->makeAdmin())->get(route('account.profile.show'))->assertForbidden();
    }

    public function test_profile_shows_the_default_address(): void
    {
        $this->actingAs($user = $this->makeStudent());
        $this->get(route('account.profile.show'))->assertOk()->assertSee(__('messages.account.default_address'))
            ->assertSee(__('messages.account.no_address'))->assertSee(route('account.address.edit'));

        $student = $user->userable;
        $student->addresses()->create(['zone_id' => $this->zoneId('Old area'), 'street' => 'Old St.', 'is_default' => false]);
        $student->addresses()->create(['zone_id' => $this->zoneId('Smouha'), 'street' => 'Victor Emmanuel St.', 'floor' => '3', 'is_default' => true]);

        $this->get(route('account.profile.show'))->assertOk()->assertSee('Smouha')->assertSee('Victor Emmanuel St.')
            ->assertSee(__('messages.account.edit_address'))->assertDontSee('Old area')->assertDontSee(__('messages.account.no_address'))
            ->assertSee('Victor Emmanuel St., Floor 3')   // one written line, empty parts (building) left out
            ->assertDontSee('Building');

        // the address is reached from the profile only, not from the account menu
        $this->get(route('account.profile.edit'))->assertOk()->assertDontSee(route('account.address.edit'));
    }
}
