<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\ReferralModule\app\Models\ReferralPayout;
use Modules\ReferralModule\app\Models\ReferralReward;
use Modules\ReferralModule\app\Services\ReferralService;
use Modules\SettingModule\app\Services\SettingService;
use Modules\SettingModule\database\Seeders\SettingModuleDatabaseSeeder;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class ReferralsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->super = $this->makeAdmin('super-admin');
        $this->makeOrderRows([1, 2, 3, 10, 11, 20, 21, 22, 30, 31, 40, 41, 50, 60, 61, 62, 501, 502]);   // the order ids the hooks are called with
    }

    private function service(): ReferralService
    {
        return app(ReferralService::class);
    }

    // the program on, with these values (others: 10% referee, no cap, 5% referrer, no minimum)
    private function enable(array $values = []): void
    {
        app(SettingService::class)->set($values + [
            'referrals_enabled' => true,
            'referee_discount_type' => 'percent',
            'referee_discount_value' => 10,
            'referee_discount_max' => null,
            'referrer_reward_type' => 'percent',
            'referrer_reward_value' => 5,
            'referrer_min_order_amount' => null,
        ]);
    }

    // [referrer, referee] students
    private function pair(): array
    {
        $referrer = $this->makeStudent(['name' => 'Omar Hassan'])->userable;
        $referee = $this->makeStudent(['name' => 'Sara Adel', 'referral_code' => $referrer->referral_code])->userable;

        return [$referrer, $referee];
    }

    public function test_defaults_are_seeded_disabled(): void
    {
        $this->seed(SettingModuleDatabaseSeeder::class);
        $settings = $this->service()->settings();

        $this->assertFalse($settings['enabled']);
        $this->assertNull($settings['referee_discount_max']);
        $this->assertNull($settings['referrer_min_order_amount']);
        $this->assertFalse($settings['balance_usable_on_orders']);

        [, $referee] = $this->pair();
        $this->assertSame(0.0, $this->service()->refereeDiscount($referee, 1000, false));
    }

    public function test_referee_discount_percent_with_and_without_cap(): void
    {
        [$referrer, $referee] = $this->pair();
        $this->enable(['referee_discount_value' => 15]);

        $this->assertSame(150.0, $this->service()->refereeDiscount($referee, 1000, false));

        $this->enable(['referee_discount_value' => 15, 'referee_discount_max' => 100]);
        $this->assertSame(100.0, $this->service()->refereeDiscount($referee, 1000, false));
        $this->assertSame(30.0, $this->service()->refereeDiscount($referee, 200, false));   // under the cap

        // no referrer: no discount
        $this->assertSame(0.0, $this->service()->refereeDiscount($referrer, 1000, false));
    }

    public function test_no_referee_discount_with_a_coupon_or_on_a_later_order(): void
    {
        [, $referee] = $this->pair();
        $this->enable();

        $this->assertSame(0.0, $this->service()->refereeDiscount($referee, 1000, true));
        $this->assertSame(100.0, $this->service()->refereeDiscount($referee, 1000, false));

        $this->service()->registerFirstOrder($referee, 501, 1000);
        $this->assertSame(0.0, $this->service()->refereeDiscount($referee->fresh(), 1000, false));
        $this->assertSame(0.0, $this->service()->refereeDiscount($referee, 1000, false));

        // a second order never makes a second reward
        $this->assertNull($this->service()->registerFirstOrder($referee, 502, 5000));
        $this->assertSame(1, ReferralReward::count());
    }

    public function test_fixed_referee_discount_never_exceeds_the_subtotal(): void
    {
        [, $referee] = $this->pair();
        $this->enable(['referee_discount_type' => 'fixed', 'referee_discount_value' => 75, 'referee_discount_max' => 20]);

        $this->assertSame(75.0, $this->service()->refereeDiscount($referee, 1000, false));   // the max is for percents only
        $this->assertSame(60.0, $this->service()->refereeDiscount($referee, 60, false));     // capped at the subtotal
        $this->assertSame(0.0, $this->service()->refereeDiscount($referee, 1000, true));     // not with a coupon
    }

    public function test_fixed_and_percent_rewards(): void
    {
        $this->enable(['referrer_reward_type' => 'fixed', 'referrer_reward_value' => 40, 'referrer_min_order_amount' => 300]);
        [, $below] = $this->pair();
        $this->assertNull($this->service()->registerFirstOrder($below, 60, 250));   // the minimum applies to fixed too

        [$referrer, $referee] = $this->pair();
        $reward = $this->service()->registerFirstOrder($referee, 61, 900)->fresh();
        $this->assertSame('fixed', $reward->type);
        $this->assertSame('40.00', $reward->rate);
        $this->assertSame('40.00', $reward->amount);
        $this->assertSame('900.00', $reward->base_amount);

        $this->enable(['referrer_reward_type' => 'percent', 'referrer_reward_value' => 12.5]);
        [, $other] = $this->pair();
        $reward = $this->service()->registerFirstOrder($other, 62, 800)->fresh();
        $this->assertSame('percent', $reward->type);
        $this->assertSame('12.50', $reward->rate);
        $this->assertSame('100.00', $reward->amount);

        // the student page shows "12.5%" / "Fixed amount" / "40.00 EGP"
        $this->actingAs($referrer->user)->get(route('account.referrals.index'))->assertOk()->assertSee(__('messages.referrals.rate_fixed'))
            ->assertSee(__('messages.referrals.how.referrer', ['amount' => '12.5%']));
        $this->enable(['referrer_reward_type' => 'fixed', 'referrer_reward_value' => 40, 'referrer_min_order_amount' => 300,
            'referee_discount_type' => 'fixed', 'referee_discount_value' => 25]);
        $this->get(route('account.referrals.index'))
            ->assertSee(e(__('messages.referrals.how.referrer_fixed_min', ['amount' => '40.00 EGP', 'min' => '300.00 EGP'])), false)
            ->assertSee(e(__('messages.referrals.how.referee', ['amount' => '25.00 EGP'])), false);
    }

    public function test_old_percent_settings_are_migrated(): void
    {
        DB::table('settings')->insert([
            ['key' => 'referee_discount_percent', 'value' => '15', 'type' => 'number'],
            ['key' => 'referrer_reward_percent', 'value' => '7.5', 'type' => 'number'],
        ]);
        $migration = require base_path('Modules/ReferralModule/database/Migrations/2026_12_11_000003_move_referral_percent_settings_to_type_value.php');
        $migration->up();

        $settings = $this->service()->settings();
        $this->assertSame('percent', $settings['referee_discount_type']);
        $this->assertSame(15.0, $settings['referee_discount_value']);
        $this->assertSame('percent', $settings['referrer_reward_type']);
        $this->assertSame(7.5, $settings['referrer_reward_value']);
        $this->assertFalse(DB::table('settings')->whereIn('key', ['referee_discount_percent', 'referrer_reward_percent'])->exists());

        $migration->down();
        $this->assertSame('15', DB::table('settings')->where('key', 'referee_discount_percent')->value('value'));
        $this->assertFalse(DB::table('settings')->where('key', 'referee_discount_value')->exists());
    }

    public function test_reward_only_when_the_minimum_is_reached(): void
    {
        $this->enable(['referrer_reward_value' => 10, 'referrer_min_order_amount' => 300]);

        [, $below] = $this->pair();
        $this->assertNull($this->service()->registerFirstOrder($below, 1, 299.99));
        $this->assertSame(1, $below->fresh()->first_order_id);   // still its first order
        $this->assertSame(0, ReferralReward::count());

        [$referrer, $reached] = $this->pair();
        $reward = $this->service()->registerFirstOrder($reached, 2, 300);
        $this->assertNotNull($reward);
        $this->assertSame(ReferralReward::STATUS_PENDING, $reward->status);
        $this->assertSame($referrer->id, $reward->referrer_id);
        $this->assertSame('300.00', $reward->fresh()->base_amount);
        $this->assertSame('30.00', $reward->fresh()->amount);

        // program off: no reward
        $this->enable(['referrals_enabled' => false]);
        [, $off] = $this->pair();
        $this->assertNull($this->service()->registerFirstOrder($off, 3, 1000));
    }

    public function test_approve_adds_to_the_balance_and_cancel_does_not(): void
    {
        $this->enable(['referrer_reward_value' => 10]);
        [$referrer, $referee] = $this->pair();
        [$other, $otherReferee] = $this->pair();

        $this->service()->registerFirstOrder($referee, 10, 400);
        $this->service()->registerFirstOrder($otherReferee, 11, 600);
        $this->assertSame('0.00', $referrer->fresh()->balance);

        $this->assertNotNull($this->service()->approveForOrder(10));
        $this->assertSame('40.00', $referrer->fresh()->balance);
        $this->assertNull($this->service()->approveForOrder(10));   // only once
        $this->assertSame('40.00', $referrer->fresh()->balance);

        $this->assertTrue($this->service()->cancelForOrder(11));
        $this->assertFalse(ReferralReward::where('order_id', 11)->exists());   // deleted, not marked cancelled
        $this->assertSame('0.00', $other->fresh()->balance);
        $this->assertNull($this->service()->approveForOrder(11));   // nothing left to approve

        // an approved reward is never touched, and its order stays the first one
        $this->assertFalse($this->service()->cancelForOrder(10));
        $this->assertSame(ReferralReward::STATUS_APPROVED, ReferralReward::where('order_id', 10)->value('status'));
        $this->assertSame(10, $referee->fresh()->first_order_id);
        $this->assertSame('40.00', $referrer->fresh()->balance);

        // an unknown order: nothing happens
        $this->assertFalse($this->service()->cancelForOrder(999));
    }

    public function test_a_cancelled_first_order_does_not_count(): void
    {
        $this->enable(['referrer_reward_value' => 10, 'referrer_min_order_amount' => 300]);
        [$referrer, $referee] = $this->pair();

        $this->service()->registerFirstOrder($referee, 40, 500);
        $this->assertSame(0.0, $this->service()->refereeDiscount($referee->fresh(), 1000, false));

        // cancelled: no first order any more, the pending reward is gone
        $this->assertTrue($this->service()->cancelForOrder(40));
        $referee->refresh();
        $this->assertNull($referee->first_order_id);
        $this->assertSame(0, ReferralReward::count());

        // the next order is the first one again: discount + a new pending reward (the referee slot is free)
        $this->assertSame(100.0, $this->service()->refereeDiscount($referee, 1000, false));
        $reward = $this->service()->registerFirstOrder($referee, 41, 800);
        $this->assertNotNull($reward);
        $this->assertSame(ReferralReward::STATUS_PENDING, $reward->status);
        $this->assertSame(41, $reward->order_id);
        $this->assertSame('80.00', $reward->fresh()->amount);
        $this->assertSame(41, $referee->fresh()->first_order_id);
        $this->assertSame(1, ReferralReward::where('referee_id', $referee->id)->count());

        // a cancelled first order without a reward (below the minimum) also frees the first order
        [, $small] = $this->pair();
        $this->service()->registerFirstOrder($small, 50, 100);
        $this->assertTrue($this->service()->cancelForOrder(50));
        $this->assertNull($small->fresh()->first_order_id);

        $this->service()->approveForOrder(41);
        $this->assertSame('80.00', $referrer->fresh()->balance);
    }

    public function test_payout_resets_the_balance_and_marks_rewards_paid(): void
    {
        $this->enable(['referrer_reward_value' => 10]);
        [$referrer, $referee] = $this->pair();
        $second = $this->makeStudent(['referral_code' => $referrer->referral_code])->userable;
        $third = $this->makeStudent(['referral_code' => $referrer->referral_code])->userable;

        $this->service()->registerFirstOrder($referee, 20, 400);
        $this->service()->registerFirstOrder($second, 21, 250);
        $this->service()->registerFirstOrder($third, 22, 1000);   // stays pending
        $this->service()->approveForOrder(20);
        $this->service()->approveForOrder(21);
        $this->assertSame('65.00', $referrer->fresh()->balance);

        $this->actingAs($this->super);
        $this->get(route('admin.referrals.payout.create', $referrer->id), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('65.00 EGP');
        $this->postJson(route('admin.referrals.payout.store', $referrer->id), ['method' => 'bitcoin'])->assertStatus(422)->assertJsonValidationErrors('method');
        $this->postJson(route('admin.referrals.payout.store', $referrer->id), ['method' => 'instapay', 'reference' => 'TX-1', 'notes' => 'December', 'amount' => 1])
            ->assertOk()->assertJsonPath('redirect', route('admin.referrals.show', $referrer->id));

        $payout = ReferralPayout::firstOrFail();
        $this->assertSame('65.00', $payout->amount);   // the balance, not the sent amount
        $this->assertSame('instapay', $payout->method);
        $this->assertSame($this->super->id, $payout->paid_by);
        $this->assertSame('0.00', $referrer->fresh()->balance);
        $this->assertSame(2, ReferralReward::where('status', 'paid')->where('payout_id', $payout->id)->count());
        $this->assertSame(ReferralReward::STATUS_PENDING, ReferralReward::where('order_id', 22)->value('status'));

        // lists and the detail page
        $this->getJson(route('admin.referrals.data'))->assertOk()->assertJsonPath('data.0.referrals_count', 3)
            ->assertJsonPath('data.0.approved_text', '65.00 EGP')->assertJsonPath('data.0.paid_text', '65.00 EGP')->assertJsonPath('data.0.balance_text', '0.00 EGP');
        $this->getJson(route('admin.referrals.data', ['balance' => 'yes']))->assertJsonPath('recordsFiltered', 0);
        $this->getJson(route('admin.referrals.payouts.data'))->assertOk()->assertJsonPath('data.0.reference', 'TX-1')
            ->assertJsonPath('data.0.method_text', 'InstaPay')->assertJsonPath('data.0.paid_by_name', 'Test Admin');
        $this->get(route('admin.referrals.show', $referrer->id))->assertOk()->assertSee('Sara Adel')->assertSee('TX-1')->assertSee('December');
        $this->get(route('admin.referrals.index'))->assertOk();
        $this->get(route('admin.referrals.payouts.index'))->assertOk();
    }

    public function test_payout_refused_at_zero(): void
    {
        [$referrer] = $this->pair();

        $this->assertNull($this->service()->payout($referrer, 'cash', null, null, $this->super));
        $this->actingAs($this->super)->postJson(route('admin.referrals.payout.store', $referrer->id), ['method' => 'cash'])
            ->assertStatus(422)->assertJsonPath('message', __('messages.referrals.nothing_to_pay'));
        $this->assertSame(0, ReferralPayout::count());
    }

    public function test_phone_is_unique_on_register(): void
    {
        $college = $this->makeCollege();
        $this->makeStudent(['phone' => '01222222222']);

        $this->post(route('register.store'), ['name' => 'Copy', 'email' => 'copy@example.com', 'phone' => '0122 222 2222',
            'password' => 'secret-123', 'password_confirmation' => 'secret-123', 'pickup_point_id' => $college->id])
            ->assertSessionHasErrors(['phone' => __('messages.account.phone_taken')]);
        $this->assertSame(1, Student::where('phone', '01222222222')->count());

        // the DB refuses it too (unique index students.phone)
        $this->expectException(QueryException::class);
        $this->makeStudent(['phone' => '01222222222']);
    }

    public function test_settings_access_super_admin_and_referrals_only(): void
    {
        $this->makeRole('Referrals', ['referrals']);
        $this->makeRole('Others', ['orders', 'students', 'pricing', 'coupons', 'ratings', 'content', 'admins', 'pickup_points', 'zones']);
        $referralsAdmin = $this->makeAdmin('Referrals');
        $otherAdmin = $this->makeAdmin('Others');

        $data = ['referrals_enabled' => 1, 'referee_discount_type' => 'percent', 'referrer_reward_type' => 'percent', 'referee_discount_value' => 12.5, 'referee_discount_max' => '', 'referrer_reward_value' => 7,
            'referrer_min_order_amount' => 250, 'balance_usable_on_orders' => 0];

        foreach ([$this->super, $referralsAdmin] as $admin) {
            $this->actingAs($admin)->get(route('admin.referrals.settings.edit'))->assertOk()
                ->assertSee('name="referee_discount_max"', false)->assertDontSee('name="zone_delivery_fee"', false);
            $this->actingAs($admin)->putJson(route('admin.referrals.settings.update'), $data + ['zone_delivery_fee' => 99])->assertOk();
            $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee(route('admin.referrals.settings.edit'));
        }
        $settings = $this->service()->settings();
        $this->assertTrue($settings['enabled']);
        $this->assertSame(12.5, $settings['referee_discount_value']);
        $this->assertSame('percent', $settings['referee_discount_type']);
        $this->assertNull($settings['referee_discount_max']);          // empty = no cap
        $this->assertSame(250.0, $settings['referrer_min_order_amount']);
        $this->assertSame(0, app(SettingService::class)->get('zone_delivery_fee'));   // other pages' keys are ignored

        $this->actingAs($this->super)->putJson(route('admin.referrals.settings.update'), ['referee_discount_value' => 120] + $data)
            ->assertStatus(422)->assertJsonValidationErrors('referee_discount_value');
        // above 100 is fine for a fixed amount
        $this->actingAs($this->super)->putJson(route('admin.referrals.settings.update'), ['referee_discount_type' => 'fixed', 'referee_discount_value' => 120] + $data)->assertOk();
        $this->actingAs($this->super)->putJson(route('admin.referrals.settings.update'), ['referee_discount_type' => 'other'] + $data)
            ->assertStatus(422)->assertJsonValidationErrors('referee_discount_type');

        // number inputs are narrow, with their unit (percent / currency)
        $this->actingAs($this->super)->get(route('admin.referrals.settings.edit'))
            ->assertSee('<div class="field-number input-group">', false)
            ->assertSee('<span class="input-group-text" data-show-if="referee_discount_type=percent">%</span>', false)
            ->assertSee('<span class="input-group-text">EGP</span>', false)
            ->assertSee('<select name="referee_discount_type"', false)
            ->assertSee('data-show-if="referee_discount_type=percent"', false)       // max discount + the % addon
            ->assertSee('<span class="input-group-text" data-show-if="referrer_reward_type=fixed">EGP</span>', false)
            ->assertSee('>Fixed amount</option>', false)->assertDontSee('Fixed Amount');

        // the site settings page does not show them
        $this->actingAs($this->super)->get(route('admin.settings.edit'))->assertDontSee('name="referrals_enabled"', false);

        $this->actingAs($otherAdmin)->get(route('admin.referrals.settings.edit'))->assertForbidden();
        $this->actingAs($otherAdmin)->putJson(route('admin.referrals.settings.update'), $data)->assertForbidden();
        $this->actingAs($otherAdmin)->get(route('admin.referrals.index'))->assertForbidden();
        $this->actingAs($otherAdmin)->get(route('admin.dashboard'))->assertDontSee(route('admin.referrals.settings.edit'));
        $this->actingAs($this->makeStudent())->get(route('admin.referrals.settings.edit'))->assertForbidden();
    }

    public function test_student_sees_only_his_own_referrals(): void
    {
        $this->enable(['referrer_reward_value' => 10, 'referee_discount_max' => 50]);
        $referrerUser = $this->makeStudent(['name' => 'Omar Hassan']);
        $referrer = $referrerUser->userable;
        $mine = $this->makeStudent(['name' => 'Sara Adel', 'referral_code' => $referrer->referral_code])->userable;
        $this->makeStudent(['name' => 'Mona Khaled', 'referral_code' => $referrer->referral_code]);

        $otherReferrer = $this->makeStudent(['name' => 'Karim Fathy'])->userable;
        $notMine = $this->makeStudent(['name' => 'Yasmin Nabil', 'referral_code' => $otherReferrer->referral_code])->userable;

        $this->service()->registerFirstOrder($mine, 30, 500);
        $this->service()->approveForOrder(30);
        $this->service()->registerFirstOrder($notMine, 31, 900);
        $this->service()->approveForOrder(31);

        $this->actingAs($referrerUser)->get(route('account.referrals.index'))->assertOk()
            ->assertSee($referrer->referral_code)
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('Sara')->assertDontSee('Sara Adel')             // first name only
            ->assertSee('Mona')
            ->assertSee(__('messages.referrals.referee_statuses.rewarded'))
            ->assertSee(__('messages.referrals.referee_statuses.registered'))
            ->assertSee('50.00 EGP')                                     // his balance + the cap in the texts
            ->assertDontSee('Yasmin')->assertDontSee('90.00 EGP')->assertDontSee($otherReferrer->referral_code);

        // the account menu links to it; admin pages stay closed
        $this->get(route('account.profile.show'))->assertSee(route('account.referrals.index'));
        $this->get(route('admin.referrals.show', $otherReferrer->id))->assertForbidden();
        $this->get(route('admin.referrals.index'))->assertForbidden();
    }
}
