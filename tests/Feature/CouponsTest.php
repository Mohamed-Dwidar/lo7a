<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\CouponModule\app\Models\Coupon;
use Modules\CouponModule\app\Models\CouponUsage;
use Modules\CouponModule\app\Repositories\CouponRepository;
use Modules\CouponModule\app\Services\CouponService;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class CouponsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
        $this->makeOrderRows([1, 2, 3, 5, 6, 7, 9, 10, 11, 12, 20, 21, 50]);   // the order ids the hooks are called with
    }

    private function service(): CouponService
    {
        return app(CouponService::class);
    }

    // a coupon through the service (10% by default, no limits but 1 per student)
    private function coupon(array $data = []): Coupon
    {
        return $this->service()->create($data + ['code' => 'SAVE' . random_int(1000, 9999), 'type' => 'percent', 'value' => 10, 'is_active' => true]);
    }

    private function student(): Student
    {
        return $this->makeStudent()->userable;
    }

    // the form data of the admin popup
    private function formData(array $data = []): array
    {
        return $data + [
            'code' => 'summer10', 'type' => 'percent', 'value' => '10', 'max_discount' => '100', 'min_order_amount' => '',
            'usage_limit' => '', 'per_student_limit' => '1', 'starts_at' => '', 'expires_at' => '', 'notes' => 'Back to school',
            'first_order_only' => 0, 'is_active' => 1,
        ];
    }

    private function error(Student $student, string $code, float $base): ?string
    {
        return $this->service()->check($student, $code, $base)['error'];
    }

    public function test_percent_discount_with_and_without_cap(): void
    {
        $student = $this->student();
        $plain = $this->coupon(['code' => 'TEN', 'value' => 10]);
        $capped = $this->coupon(['code' => 'TENMAX', 'value' => 10, 'max_discount' => 30]);

        $result = $this->service()->check($student, 'TEN', 1000);
        $this->assertNull($result['error']);
        $this->assertSame($plain->id, $result['coupon']->id);
        $this->assertSame(100.0, $result['discount']);
        $this->assertSame(12.35, $this->service()->check($student, 'TEN', 123.45)['discount']);

        $this->assertSame(30.0, $this->service()->check($student, 'TENMAX', 1000)['discount']);   // capped
        $this->assertSame(20.0, $this->service()->check($student, 'TENMAX', 200)['discount']);    // under the cap
        $this->assertSame($capped->id, $this->service()->check($student, 'TENMAX', 200)['coupon']->id);
    }

    public function test_fixed_discount_never_exceeds_the_base(): void
    {
        $student = $this->student();
        $this->coupon(['code' => 'FIFTY', 'type' => 'fixed', 'value' => 50, 'max_discount' => 10]);

        $this->assertNull(Coupon::where('code', 'FIFTY')->value('max_discount'));   // max discount is for percent only
        $this->assertSame(50.0, $this->service()->check($student, 'FIFTY', 300)['discount']);
        $this->assertSame(35.5, $this->service()->check($student, 'FIFTY', 35.5)['discount']);
    }

    public function test_each_invalid_reason(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $student = $this->student();

        $this->assertSame(__('messages.coupons.errors.not_found'), $this->error($student, 'NOPE', 100));

        $deleted = $this->coupon(['code' => 'GONE']);
        $this->service()->deleteOne($deleted->id);
        $this->assertSame(__('messages.coupons.errors.not_found'), $this->error($student, 'GONE', 100));

        $this->coupon(['code' => 'OFF', 'is_active' => false]);
        $this->assertSame(__('messages.coupons.errors.inactive'), $this->error($student, 'OFF', 100));

        $this->coupon(['code' => 'LATER', 'starts_at' => '2026-12-16']);
        $this->assertSame(__('messages.coupons.errors.not_started', ['date' => '2026-12-16']), $this->error($student, 'LATER', 100));
        $this->coupon(['code' => 'TODAY', 'starts_at' => '2026-12-15']);
        $this->assertNull($this->error($student, 'TODAY', 100));

        $this->coupon(['code' => 'OLD', 'expires_at' => '2026-12-14']);
        $this->assertSame(__('messages.coupons.errors.expired', ['date' => '2026-12-14']), $this->error($student, 'OLD', 100));
        // valid until the end of its last day
        $this->coupon(['code' => 'LASTDAY', 'expires_at' => '2026-12-15']);
        $this->travelTo(now()->setTime(23, 59, 59));
        $this->assertNull($this->error($student, 'LASTDAY', 100));

        $usedUp = $this->coupon(['code' => 'ONCE', 'usage_limit' => 1, 'per_student_limit' => null]);
        $this->service()->redeem($this->student(), 'ONCE', 1, 100);
        $this->assertSame(__('messages.coupons.errors.used_up'), $this->error($student, 'ONCE', 100));
        $this->assertSame('used_up', $this->service()->status($usedUp));

        $this->coupon(['code' => 'MINE']);
        $this->service()->redeem($student, 'MINE', 2, 100);
        $this->assertSame(__('messages.coupons.errors.already_used'), $this->error($student, 'MINE', 100));

        $this->coupon(['code' => 'FIRST', 'first_order_only' => true]);
        DB::table('students')->where('id', $student->id)->update(['first_order_id' => 50]);
        $this->assertSame(__('messages.coupons.errors.first_order_only'), $this->error($student, 'FIRST', 100));

        $this->coupon(['code' => 'BIG', 'min_order_amount' => 250]);
        $this->assertSame(__('messages.coupons.errors.min_order', ['amount' => '250.00 EGP']), $this->error($student, 'BIG', 249.99));
        $this->assertNull($this->error($student, 'BIG', 250));
    }

    public function test_per_student_limit(): void
    {
        [$a, $b] = [$this->student(), $this->student()];
        $this->coupon(['code' => 'TWICE', 'per_student_limit' => 2]);
        $this->coupon(['code' => 'ALWAYS', 'per_student_limit' => null]);

        $this->assertSame(10.0, $this->service()->redeem($a, 'TWICE', 1, 100));
        $this->assertSame(20.0, $this->service()->redeem($a, 'TWICE', 2, 200));
        $this->assertSame(__('messages.coupons.errors.already_used'), $this->error($a, 'TWICE', 100));
        $this->assertNull($this->error($b, 'TWICE', 100));   // another student is not affected

        try {
            $this->service()->redeem($a, 'TWICE', 3, 100);
            $this->fail('A third use was stored.');
        } catch (ValidationException $e) {
            $this->assertSame(__('messages.coupons.errors.already_used'), $e->errors()['coupon'][0]);
        }

        foreach ([10, 11, 12] as $orderId) {
            $this->service()->redeem($a, 'ALWAYS', $orderId, 100);   // null = unlimited
        }
        $this->assertSame(5, CouponUsage::where('student_id', $a->id)->count());
    }

    public function test_usage_limit_is_rechecked_under_a_lock_when_redeeming(): void
    {
        [$a, $b] = [$this->student(), $this->student()];
        $coupon = $this->coupon(['code' => 'LAST', 'usage_limit' => 1]);

        // both order screens see the last use as free ...
        $this->assertNull($this->error($a, 'LAST', 100));
        $this->assertNull($this->error($b, 'LAST', 100));

        // ... the redeem reads the coupon row locked (SELECT ... FOR UPDATE on MySQL) and checks again
        $repository = \Mockery::mock(CouponRepository::class . '[findByCodeLocked]', [app()]);
        $repository->shouldReceive('findByCodeLocked')->twice()->with('LAST')->andReturnUsing(fn ($code) => Coupon::where('code', $code)->first());
        $this->app->instance(CouponRepository::class, $repository);

        $this->assertSame(10.0, $this->service()->redeem($a, 'last', 1, 100));
        try {
            $this->service()->redeem($b, 'LAST', 2, 100);
            $this->fail('The coupon was used above its limit.');
        } catch (ValidationException $e) {
            $this->assertSame(__('messages.coupons.errors.used_up'), $e->errors()['coupon'][0]);
        }
        $this->assertSame(1, CouponUsage::where('coupon_id', $coupon->id)->count());
        $this->assertSame([$a->id, 1, '100.00', '10.00'], CouponUsage::get(['student_id', 'order_id', 'base_amount', 'discount'])->map(fn ($u) => [$u->student_id, $u->order_id, $u->base_amount, $u->discount])->first());
    }

    public function test_redeem_twice_for_the_same_order_stores_one_use(): void
    {
        $student = $this->student();
        $this->coupon(['code' => 'SAME', 'per_student_limit' => 1]);

        $this->assertSame(15.0, $this->service()->redeem($student, 'SAME', 7, 150));
        $this->assertSame(15.0, $this->service()->redeem($student, 'SAME', 7, 150));
        $this->assertSame(1, CouponUsage::count());
    }

    public function test_cancelled_order_releases_its_use(): void
    {
        $student = $this->student();
        $coupon = $this->coupon(['code' => 'ONLY', 'usage_limit' => 1]);
        $this->service()->redeem($student, 'ONLY', 5, 100);
        $this->assertSame(__('messages.coupons.errors.used_up'), $this->error($this->student(), 'ONLY', 100));

        $this->assertTrue($this->service()->releaseForOrder(5));
        $this->assertFalse($this->service()->releaseForOrder(5));
        $this->assertSame(0, CouponUsage::where('coupon_id', $coupon->id)->count());
        $this->assertNull($this->error($student, 'ONLY', 100));   // free again, for him too
        $this->service()->redeem($student, 'ONLY', 6, 100);
        $this->assertSame(1, CouponUsage::count());
    }

    public function test_first_order_only(): void
    {
        $student = $this->student();
        $this->coupon(['code' => 'WELCOME', 'first_order_only' => true]);

        $this->assertNull($this->error($student, 'WELCOME', 100));   // no first order yet

        // the order being redeemed may already be marked as the first one (registerFirstOrder() ran before)
        DB::table('students')->where('id', $student->id)->update(['first_order_id' => 9]);
        $this->assertSame(10.0, $this->service()->redeem($student, 'WELCOME', 9, 100));

        // a later order is refused
        $other = $this->student();
        DB::table('students')->where('id', $other->id)->update(['first_order_id' => 20]);
        $this->expectException(ValidationException::class);
        $this->service()->redeem($other, 'WELCOME', 21, 100);
    }

    public function test_code_is_case_insensitive_and_unique(): void
    {
        $student = $this->student();
        $this->actingAs($this->super);

        $this->postJson(route('admin.coupons.store'), $this->formData(['code' => ' summer10 ']))->assertOk()->assertJsonPath('reload', true);
        $coupon = Coupon::sole();
        $this->assertSame('SUMMER10', $coupon->code);
        $this->assertSame(['percent', '10.00', '100.00', null, null, 1, 'Back to school'],
            [$coupon->type, $coupon->value, $coupon->max_discount, $coupon->min_order_amount, $coupon->usage_limit, $coupon->per_student_limit, $coupon->notes]);

        $this->assertSame($coupon->id, $this->service()->check($student, 'Summer10', 100)['coupon']->id);
        $this->assertNull($this->error($student, '  summer10', 100));

        $this->postJson(route('admin.coupons.store'), $this->formData(['code' => 'Summer10']))
            ->assertStatus(422)->assertJsonValidationErrors('code');
        $this->postJson(route('admin.coupons.store'), $this->formData(['code' => 'bad code!']))
            ->assertStatus(422)->assertJsonValidationErrors('code');

        // a deleted coupon's code stays taken
        $this->deleteJson(route('admin.coupons.destroy', $coupon->id))->assertOk()->assertJsonPath('row', null);
        $this->assertSoftDeleted('coupons', ['id' => $coupon->id]);
        $this->postJson(route('admin.coupons.store'), $this->formData(['code' => 'summer10']))
            ->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_form_validation(): void
    {
        $this->actingAs($this->super);
        $this->postJson(route('admin.coupons.store'), ['type' => 'gift', 'value' => -1, 'usage_limit' => 0])
            ->assertStatus(422)->assertJsonValidationErrors(['code', 'type', 'value', 'usage_limit', 'first_order_only', 'is_active']);
        $this->postJson(route('admin.coupons.store'), $this->formData(['value' => 120]))
            ->assertStatus(422)->assertJsonValidationErrors('value');   // a percent is at most 100
        $this->postJson(route('admin.coupons.store'), $this->formData(['starts_at' => '2026-12-20', 'expires_at' => '2026-12-10']))
            ->assertStatus(422)->assertJsonValidationErrors('expires_at');

        // a fixed amount above 100 is fine; its max discount is ignored
        $this->postJson(route('admin.coupons.store'), $this->formData(['type' => 'fixed', 'value' => 150, 'max_discount' => 'x']))->assertOk();
        $this->assertNull(Coupon::sole()->max_discount);
    }

    public function test_code_type_and_value_are_locked_after_the_first_use(): void
    {
        $this->actingAs($this->super);
        $coupon = $this->coupon(['code' => 'LOCKME', 'value' => 10, 'max_discount' => 50]);

        // no use yet: everything can change
        $this->get(route('admin.coupons.edit', $coupon->id))->assertOk()->assertSee('name="code"', false)->assertSee('name="type"', false);
        $this->putJson(route('admin.coupons.update', $coupon->id), $this->formData(['code' => 'LOCKED', 'value' => 15]))->assertOk();
        $this->assertSame(['LOCKED', '15.00'], [$coupon->fresh()->code, $coupon->fresh()->value]);

        $this->service()->redeem($this->student(), 'LOCKED', 1, 100);

        $this->get(route('admin.coupons.edit', $coupon->id))->assertOk()
            ->assertDontSee('name="code"', false)->assertDontSee('name="type"', false)->assertDontSee('name="value"', false)
            ->assertSee('name="max_discount"', false)->assertSee('LOCKED')->assertSee(__('messages.coupons.locked_hint'));

        $this->putJson(route('admin.coupons.update', $coupon->id), $this->formData([
            'code' => 'NEWCODE', 'type' => 'fixed', 'value' => 99, 'max_discount' => 40, 'usage_limit' => 500,
            'expires_at' => '2027-01-31', 'notes' => 'Extended', 'is_active' => 0,
        ]))->assertOk();
        $coupon->refresh();
        $this->assertSame(['LOCKED', 'percent', '15.00'], [$coupon->code, $coupon->type, $coupon->value]);   // kept
        $this->assertSame(['40.00', 500, '2027-01-31', 'Extended', false],
            [$coupon->max_discount, $coupon->usage_limit, $coupon->expires_at->format('Y-m-d'), $coupon->notes, $coupon->is_active]);

        // the service drops them too, even if they reach it
        $this->service()->update($coupon->id, ['code' => 'X1', 'type' => 'fixed', 'value' => 1]);
        $this->assertSame(['LOCKED', 'percent', '15.00'], [$coupon->fresh()->code, $coupon->fresh()->type, $coupon->fresh()->value]);
    }

    public function test_admin_list_page_and_toggle(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(9, 0));
        $student = $this->student();
        $active = $this->coupon(['code' => 'ACTIVE', 'value' => 10, 'max_discount' => 100, 'usage_limit' => 100, 'notes' => 'For Fine Arts']);
        $this->coupon(['code' => 'SOON', 'type' => 'fixed', 'value' => 50, 'starts_at' => '2026-12-20']);
        $this->coupon(['code' => 'PAST', 'expires_at' => '2026-12-01']);
        $this->coupon(['code' => 'FULL', 'usage_limit' => 1]);
        $this->coupon(['code' => 'PAUSED', 'is_active' => false]);
        $this->service()->redeem($student, 'FULL', 1, 100);
        $this->service()->redeem($student, 'ACTIVE', 2, 300);

        $this->actingAs($this->super);
        $this->get(route('admin.coupons.index'))->assertOk()->assertSee(route('admin.coupons.create'));
        $this->get(route('admin.dashboard'))->assertSee(route('admin.coupons.index'));

        $status = fn (string $filter) => collect($this->getJson(route('admin.coupons.data', ['status' => $filter]))->assertOk()->json('data'))
            ->map(fn ($row) => strip_tags(explode('</a>', $row['code_html'])[0]))->all();
        $this->assertSame(['ACTIVE'], $status('active'));
        $this->assertSame(['SOON'], $status('scheduled'));
        $this->assertSame(['PAST'], $status('expired'));
        $this->assertSame(['FULL'], $status('used_up'));
        $this->assertSame(['PAUSED'], $status('off'));

        $row = $this->getJson(route('admin.coupons.data', ['search' => ['value' => 'fine arts']]))->json('data.0');
        $this->assertSame(['10% (max 100.00 EGP)', '1 / 100', 'Any time'], [$row['discount_text'], $row['uses_text'], $row['dates_text']]);
        $this->assertStringContainsString(__('messages.coupons.statuses.active'), $row['status_html']);
        $soon = $this->getJson(route('admin.coupons.data', ['type' => 'fixed']))->assertJsonCount(1, 'data')->json('data.0');
        $this->assertSame(['50.00 EGP', '0 / ∞', 'From 2026-12-20'], [$soon['discount_text'], $soon['uses_text'], $soon['dates_text']]);

        // the coupon page: summary + uses
        $this->get(route('admin.coupons.show', $active->id))->assertOk()
            ->assertSee('30.00 EGP')->assertSee('300.00 EGP')->assertSee('#2')->assertSee($student->name)->assertSee('For Fine Arts');

        $this->patchJson(route('admin.coupons.active', $active->id), ['is_active' => 0])->assertOk()
            ->assertJsonPath('message', __('messages.coupons.deactivated'));
        $this->assertFalse($active->fresh()->is_active);
        $this->assertSame(__('messages.coupons.errors.inactive'), $this->error($this->student(), 'ACTIVE', 100));
    }

    public function test_access_needs_the_coupons_permission(): void
    {
        $this->makeRole('Coupons', ['coupons']);
        $this->makeRole('Others', ['orders', 'students', 'pricing', 'referrals', 'ratings', 'content', 'admins', 'pickup_points', 'zones']);
        $couponsAdmin = $this->makeAdmin('Coupons');
        $otherAdmin = $this->makeAdmin('Others');
        $coupon = $this->coupon(['code' => 'ACCESS']);

        $this->get(route('admin.coupons.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->makeStudent())->get(route('admin.coupons.index'))->assertForbidden();

        foreach ([$this->super, $couponsAdmin] as $admin) {
            $this->actingAs($admin)->get(route('admin.coupons.index'))->assertOk();
            $this->actingAs($admin)->get(route('admin.coupons.show', $coupon->id))->assertOk();
            $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee(route('admin.coupons.index'));
        }
        $this->actingAs($couponsAdmin)->postJson(route('admin.coupons.store'), $this->formData())->assertOk();

        $this->actingAs($otherAdmin)->get(route('admin.dashboard'))->assertOk()->assertDontSee(route('admin.coupons.index'));
        $this->actingAs($otherAdmin)->get(route('admin.coupons.index'))->assertForbidden();
        $this->actingAs($otherAdmin)->getJson(route('admin.coupons.data'))->assertForbidden();
        $this->actingAs($otherAdmin)->postJson(route('admin.coupons.store'), $this->formData(['code' => 'OTHER']))->assertForbidden();
        $this->actingAs($otherAdmin)->putJson(route('admin.coupons.update', $coupon->id), $this->formData())->assertForbidden();
        $this->actingAs($otherAdmin)->deleteJson(route('admin.coupons.destroy', $coupon->id))->assertForbidden();
        $this->assertNotSoftDeleted('coupons', ['id' => $coupon->id]);
    }
}
