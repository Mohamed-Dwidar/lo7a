<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\CouponModule\app\Models\CouponUsage;
use Modules\CouponModule\app\Services\CouponService;
use Modules\OrderModule\app\Models\Order;
use Modules\OrderModule\app\Models\OrderFile;
use Modules\OrderModule\app\Models\OrderPayment;
use Modules\OrderModule\app\Models\OrderStatus;
use Modules\OrderModule\app\Models\OrderStatusLog;
use Modules\OrderModule\app\Services\OrderStatsService;
use Modules\PaperModule\app\Services\PaperPriceService;
use Modules\PaperModule\app\Services\PaperTypeService;
use Modules\ReferralModule\app\Models\ReferralReward;
use Modules\StudentModule\app\Models\Student;
use Modules\UserModule\app\Models\User;
use Tests\Concerns\CreatesAccounts;
use Tests\Concerns\MakesPdfs;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;
use ZipArchive;

class OrdersAdminTest extends TestCase
{
    use CreatesAccounts, MakesPdfs, PlacesOrders, RefreshDatabase {
        PlacesOrders::setUp as private setUpOrders;
    }

    private User $admin;

    protected function setUp(): void
    {
        $this->setUpOrders();
        $this->seedPermissions();
        $this->makeRole('orders-admin', ['orders']);
        $this->admin = $this->makeAdmin('orders-admin', ['name' => 'Orders Admin']);
    }

    /* ---------------- helpers ---------------- */

    // an order of $pages pages (10 / page in B&W)
    private function order(int $pages = 1, array $data = [], array $file = [], ?User $user = null): Order
    {
        return $this->placeOk($this->orderData([$this->uploadPdf($pages, $user)['uuid']], $data, $file), $user);
    }

    // an order whose only file could not be counted on the server ($pages = the browser's count)
    private function unverifiedOrder(int $pages, array $data = [], array $file = [], ?User $user = null): Order
    {
        $upload = $this->actingAs($user ?? $this->user)->postJson(route('account.orders.uploads.store'),
            ['file' => UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\n" . str_repeat('garbage ', 50)), 'pages' => $pages])->assertOk()->json();

        return $this->placeOk($this->orderData([$upload['uuid']], $data, $file), $user);
    }

    private function setStatus(Order $order, string $status, array $data = [])
    {
        return $this->actingAs($this->admin)->patchJson(route('admin.orders.status.update', $order->id), ['status' => $status] + $data);
    }

    private function pay(Order $order, bool $paid = true)
    {
        return $this->actingAs($this->admin)->patchJson(route('admin.orders.payment', $order->id), ['paid' => $paid])->assertOk();
    }

    private function fixPages(Order $order, int $pages, int $index = 0)
    {
        return $this->actingAs($this->admin)->putJson(route('admin.orders.files.pages.update', [$order->id, $order->files()->get()[$index]->id]), ['pages' => $pages]);
    }

    // the list's JSON
    private function listData(array $params = []): array
    {
        return $this->actingAs($this->admin)->getJson(route('admin.orders.data', $params + ['draw' => 1, 'start' => 0, 'length' => 50]))->assertOk()->json();
    }

    // the order ids in the list, in its order
    private function ids(array $params = []): array
    {
        return array_map(fn ($row) => (int) str_replace('row-', '', $row['DT_RowId']), $this->listData($params)['data']);
    }

    private function referrerOf(User $user): Student
    {
        return Student::findOrFail($this->student($user)->referred_by);
    }

    /* ---------------- permissions ---------------- */

    public function test_orders_need_the_permission_and_the_purge_the_super_admin(): void
    {
        $order = $this->order();
        $file = $order->files->first();
        $this->makeRole('coupons-admin', ['coupons']);
        $other = $this->makeAdmin('coupons-admin');

        foreach (['index' => [], 'data' => [], 'show' => [$order->id], 'zip' => [$order->id], 'status.edit' => [$order->id], 'files.download' => [$order->id, $file->id]] as $name => $params) {
            $this->actingAs($other)->get(route('admin.orders.' . $name, $params))->assertForbidden();
        }
        $this->actingAs($other)->patchJson(route('admin.orders.status.update', $order->id), ['status' => 'printing'])->assertForbidden();
        $this->actingAs($other)->patchJson(route('admin.orders.payment', $order->id), ['paid' => 1])->assertForbidden();
        $this->actingAs($this->user)->get(route('admin.orders.show', $order->id))->assertForbidden();   // a student never gets in
        $this->assertSame([OrderStatus::FILES_RECEIVED, 'unpaid'], [$order->fresh()->status, $order->fresh()->paymentState()]);

        $this->actingAs($this->admin)->get(route('admin.orders.index'))->assertOk()->assertSee(route('admin.orders.index'), false)->assertDontSee(route('admin.order_files.index'), false);
        $this->actingAs($this->admin)->get(route('admin.order_files.index'))->assertForbidden();
        $this->actingAs($this->admin)->deleteJson(route('admin.order_files.destroy'), ['days' => 1])->assertForbidden();
        $super = $this->makeAdmin();
        $this->actingAs($super)->get(route('admin.order_files.index'))->assertOk()->assertSee(route('admin.order_files.index'), false);
        $this->actingAs($super)->get(route('admin.orders.show', $order->id))->assertOk();
    }

    /* ---------------- list ---------------- */

    public function test_list_orders_by_the_soonest_delivery_and_counts_the_tabs(): void
    {
        $late = $this->order(1, ['delivery_date' => now()->addDays(5)->format('Y-m-d')]);
        $soon = $this->order(2, ['delivery_date' => now()->addDay()->format('Y-m-d')]);
        $middle = $this->order(3, ['delivery_date' => now()->addDays(3)->format('Y-m-d')], ['copies' => 2]);
        $this->setStatus($late, OrderStatus::PRINTING)->assertOk();

        $this->assertSame([$soon->id, $middle->id, $late->id], $this->ids());
        $this->assertSame([$late->id, $middle->id, $soon->id], $this->ids(['columns' => [['data' => 'delivery_html', 'name' => 'delivery_at', 'orderable' => 'true']], 'order' => [['column' => 0, 'dir' => 'desc']]]));

        $json = $this->listData();
        $this->assertSame(['orders-active' => 3, 'orders-today' => 0, 'orders-all' => 3, 'orders-files_received' => 2, 'orders-printing' => 1, 'orders-out_for_delivery' => 0, 'orders-delivered' => 0,
            'orders-not_collected' => 0, 'orders-cancelled' => 0], $json['counts']);
        $row = $json['data'][1];
        $this->assertStringContainsString($middle->code, $row['code_html']);
        $this->assertStringContainsString($this->student()->phone, $row['student_html']);
        $this->assertStringContainsString('6 boards', $row['boards_html']);
        $this->assertStringContainsString('Alex Engineering', $row['destination_html']);
        $this->assertStringContainsString('order-pay-status--pay_on_delivery', $row['payment_html']);
        $this->assertStringContainsString('order-status', $row['status_html']);
        $this->assertStringNotContainsString('order-review-flag', $row['code_html']);

        // a tab narrows the list, not the other tabs' counts
        $this->assertSame([$late->id], $this->ids(['status' => 'printing']));
        $this->assertSame(3, $this->listData(['status' => 'printing'])['counts']['orders-all']);
        $this->assertSame([], $this->ids(['status' => 'delivered']));
    }

    public function test_list_filters(): void
    {
        $glossy = app(PaperTypeService::class)->create(['name' => 'Glossy', 'is_active' => true]);
        app(PaperPriceService::class)->saveMatrix([$this->plain->id => [$this->a1->id => ['bw' => 10, 'color' => 15]], $glossy->id => [$this->a1->id => ['bw' => 20, 'color' => 30]]]);
        $sara = $this->makeStudent(['name' => 'Sara Adel', 'phone' => '01099998888']);

        $this->travelTo(now()->subDays(10));
        $old = $this->order(1, ['delivery_date' => now()->addDays(2)->format('Y-m-d')]);
        $this->travelBack();
        $address = $this->order(1, ['destination_type' => 'address', 'address' => ['zone_id' => $this->zone->id, 'street' => '12 Fawzy Moaz'], 'payment_method' => 'instapay'], [], $sara);
        $review = $this->unverifiedOrder(2, ['delivery_date' => now()->addDays(4)->format('Y-m-d')], ['paper_type_id' => $glossy->id]);
        $this->pay($address);

        $this->assertEqualsCanonicalizing([$old->id, $address->id, $review->id], $this->ids());
        $this->assertSame([$address->id], $this->ids(['search' => ['value' => 'Sara']]));
        $this->assertSame([$address->id], $this->ids(['search' => ['value' => '01099998888']]));
        $this->assertSame([$review->id], $this->ids(['search' => ['value' => $review->code]]));
        $this->assertSame([$old->id], $this->ids(['placed_to' => now()->subDays(5)->format('Y-m-d')]));
        $this->assertEqualsCanonicalizing([$address->id, $review->id], $this->ids(['placed_from' => now()->format('Y-m-d'), 'placed_to' => now()->format('Y-m-d')]));
        $this->assertSame([$review->id], $this->ids(['delivery_from' => now()->addDays(4)->format('Y-m-d'), 'delivery_to' => now()->addDays(4)->format('Y-m-d')]));
        $this->assertEqualsCanonicalizing([$old->id, $review->id], $this->ids(['pickup_point_id' => $this->college->id]));
        $this->assertSame([$address->id], $this->ids(['zone_id' => $this->zone->id]));
        $this->assertSame([$address->id], $this->ids(['payment_method' => 'instapay']));
        $this->assertSame([$address->id], $this->ids(['payment_status' => 'paid']));
        $this->assertSame([$review->id], $this->ids(['paper_type_id' => $glossy->id, 'paper_size_id' => $this->a1->id]));
        $this->assertCount(3, $this->ids(['paper_size_id' => $this->a1->id]));
        $this->assertSame([$review->id], $this->ids(['review' => 1]));
        $this->assertStringContainsString('order-review-flag', $this->listData(['review' => 1])['data'][0]['code_html']);
        $this->assertCount(3, $this->ids(['placed_from' => 'not-a-date', 'zone_id' => '']));   // junk is ignored

        // the tabs count what the other filters leave
        $this->assertSame(1, $this->listData(['zone_id' => $this->zone->id])['counts']['orders-all']);
        $this->actingAs($this->admin)->get(route('admin.orders.index', ['search' => '01099998888']))->assertOk()
            ->assertSee('data-initial="01099998888"', false)->assertSee('Glossy')->assertSee('Smouha')->assertSee('data-counter="orders-printing"', false);
    }

    /* ---------------- order page ---------------- */

    public function test_order_page_shows_everything_and_the_popups_open(): void
    {
        $order = $this->unverifiedOrder(2, ['order_extras' => [$this->folder->id], 'notes' => 'Ring twice'], ['extras' => [$this->mounting->id], 'copies' => 2]);
        $student = $this->student();

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))->assertOk()
            ->assertSee($order->code)->assertSee('scan.pdf')->assertSee('2 pages × 2 copies = 4 boards')->assertSee('Foam board')->assertSee('Folder')
            ->assertSee(__('orders.admin.unverified'))->assertSee(__('orders.admin.review_banner'))
            ->assertSee('tel:' . $student->phone, false)->assertSee('https://wa.me/2' . $student->phone, false)->assertSee($this->user->email)
            ->assertSee(e(route('admin.orders.index', ['search' => $student->phone])), false)
            ->assertSee('Ring twice')->assertSee(Str::dateTime($order->delivery_at))->assertSee(Str::money($order->total))
            ->assertSee('<span data-counter="printed">0</span> / 1', false)->assertSee(__('orders.admin.logs.placed'));

        foreach (['status.edit', 'cancel.edit', 'delivery.edit', 'notes.edit'] as $name) {
            $this->actingAs($this->admin)->get(route('admin.orders.' . $name, $order->id), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-ajax', false)->assertDontSee('<html', false);
            $this->actingAs($this->admin)->get(route('admin.orders.' . $name, $order->id))->assertOk()->assertSee('<html', false);
        }
        $this->actingAs($this->admin)->get(route('admin.orders.files.pages.edit', [$order->id, $order->files->first()->id]))->assertOk()->assertSee('value="2"', false);
        $this->actingAs($this->admin)->get(route('admin.orders.show', 999))->assertNotFound();
    }

    /* ---------------- status ---------------- */

    public function test_any_status_can_follow_any_other_and_every_change_is_logged(): void
    {
        $order = $this->order();
        $path = [OrderStatus::DELIVERED, OrderStatus::PRINTING, OrderStatus::CANCELLED, OrderStatus::OUT_FOR_DELIVERY, OrderStatus::NOT_COLLECTED, OrderStatus::FILES_RECEIVED];
        foreach ($path as $status) {
            $this->setStatus($order, $status, ['note' => 'to ' . $status])->assertOk()->assertJson(['redirect' => route('admin.orders.show', $order->id)]);
            $this->assertSame($status, $order->fresh()->status);
        }

        $logs = $order->statusLogs()->with(['fromStatus', 'toStatus'])->get();
        $this->assertSame([OrderStatus::FILES_RECEIVED, ...$path], $logs->map(fn ($log) => $log->toStatus->key)->all());
        $this->assertSame([null, OrderStatus::FILES_RECEIVED, ...array_slice($path, 0, -1)], $logs->map(fn ($log) => $log->fromStatus?->key)->all());
        $this->assertSame('to printing', $logs[2]->note);
        $this->assertSame($this->admin->id, $logs[2]->user_id);

        // the same status / an unknown one: refused, nothing logged
        $this->setStatus($order, OrderStatus::FILES_RECEIVED)->assertStatus(422)->assertJsonValidationErrors('status');
        $this->setStatus($order, 'lost')->assertStatus(422)->assertJsonValidationErrors('status');
        $this->assertSame(7, OrderStatusLog::count());
    }

    public function test_not_collected_goes_out_again_only_with_a_new_delivery_time(): void
    {
        $order = $this->order();
        $old = $order->delivery_at;
        $this->setStatus($order, OrderStatus::NOT_COLLECTED)->assertOk();
        $this->actingAs($this->admin)->get(route('admin.orders.status.edit', $order->id))->assertOk()->assertSee('name="delivery_date"', false)
            ->assertSeeInOrder(['<option value="not_collected"', 'selected', '>' . __('order_statuses.not_collected')], false);

        $this->setStatus($order, OrderStatus::OUT_FOR_DELIVERY)->assertStatus(422)->assertJsonValidationErrors('delivery_date');
        $this->setStatus($order, OrderStatus::OUT_FOR_DELIVERY, ['delivery_date' => $old->format('Y-m-d')])->assertStatus(422)->assertJsonValidationErrors('delivery_time');
        $this->setStatus($order, OrderStatus::OUT_FOR_DELIVERY, ['delivery_date' => $old->format('Y-m-d'), 'delivery_time' => $old->format('H:i')])
            ->assertStatus(422)->assertJsonValidationErrors('delivery_date');   // the old time is not a new one
        $this->assertSame(OrderStatus::NOT_COLLECTED, $order->fresh()->status);

        $new = now()->addDays(3)->setTime(17, 15, 0);
        $this->setStatus($order, OrderStatus::OUT_FOR_DELIVERY, ['delivery_date' => $new->format('Y-m-d'), 'delivery_time' => $new->format('H:i')])->assertOk();
        $order->refresh();
        $this->assertSame([OrderStatus::OUT_FOR_DELIVERY, $new->format('Y-m-d H:i')], [$order->status, $order->delivery_at->format('Y-m-d H:i')]);
        $this->assertStringContainsString(Str::dateTime($new), $order->statusLogs->last()->note);

        // any other change needs none
        $this->setStatus($order, OrderStatus::PRINTING)->assertOk();
        $this->setStatus($order, OrderStatus::OUT_FOR_DELIVERY)->assertOk();
    }

    /* ---------------- cancel / reopen ---------------- */

    public function test_cancel_needs_a_reason_and_frees_the_coupon_and_the_first_order(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        app(CouponService::class)->create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 15, 'is_active' => true]);
        $order = $this->order(5, ['coupon_code' => 'ONCE'], [], $user);
        $this->setStatus($order, OrderStatus::PRINTING)->assertOk();   // a student could not cancel it any more
        $this->assertSame(1, ReferralReward::count());

        $this->actingAs($this->admin)->patchJson(route('admin.orders.cancel.update', $order->id), [])->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->actingAs($this->admin)->patchJson(route('admin.orders.cancel.update', $order->id), ['reason' => 'File is damaged'])->assertOk();

        $order->refresh();
        $this->assertSame([OrderStatus::CANCELLED, $this->admin->id], [$order->status, $order->cancelled_by]);
        $this->assertSame('File is damaged', $order->statusLogs->last()->note);
        $this->assertSame(0, CouponUsage::count());
        $this->assertSame(0, ReferralReward::count());
        $this->assertNull($this->student($user)->first_order_id);
        $this->actingAs($this->admin)->patchJson(route('admin.orders.cancel.update', $order->id), ['reason' => 'Again'])->assertStatus(422);

        // the reason stays internal
        $this->actingAs($user)->get(route('account.orders.show', $order->id))->assertOk()->assertDontSee('File is damaged');
    }

    public function test_reopening_restores_the_coupon_use_without_checks_and_the_first_order(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        $coupon = app(CouponService::class)->create(['code' => 'ONCE', 'type' => 'percent', 'value' => 20, 'is_active' => true]);
        $order = $this->order(5, ['coupon_code' => 'ONCE'], [], $user);
        $this->setStatus($order, OrderStatus::CANCELLED)->assertOk();

        $coupon->update(['is_active' => false, 'expires_at' => now()->subMonth()]);
        $coupon->delete();
        $this->setStatus($order, OrderStatus::PRINTING)->assertOk();

        $order->refresh();
        $this->assertNull($order->cancelled_by);
        $this->assertEquals(10, (float) $order->discount_amount);
        $usage = CouponUsage::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals([$coupon->id, $this->student($user)->id, 50, 10], [$usage->coupon_id, $usage->student_id, (float) $usage->base_amount, (float) $usage->discount]);
        $this->assertSame($order->id, $this->student($user)->first_order_id);
        $this->assertSame([ReferralReward::STATUS_PENDING, 2.5], [ReferralReward::sole()->status, (float) ReferralReward::sole()->amount]);

        // between two open statuses nothing is stored twice
        $this->setStatus($order, OrderStatus::FILES_RECEIVED)->assertOk();
        $this->assertSame(1, CouponUsage::count());
        $this->assertSame(1, ReferralReward::count());
    }

    public function test_reopening_keeps_a_newer_first_order(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        $first = $this->order(5, [], [], $user);
        $this->setStatus($first, OrderStatus::CANCELLED)->assertOk();
        $second = $this->order(3, [], [], $user);
        $this->assertSame($second->id, $this->student($user)->first_order_id);

        $this->setStatus($first, OrderStatus::PRINTING)->assertOk();
        $this->assertSame($second->id, $this->student($user)->first_order_id);
        $this->assertSame($second->id, ReferralReward::sole()->order_id);
        $this->assertEquals(5, (float) $first->fresh()->discount_amount);   // its discount stays as stored
    }

    /* ---------------- referral approval ---------------- */

    public function test_delivered_and_paid_approves_the_reward_once_in_both_orders_of_events(): void
    {
        $this->enableReferrals();

        // delivered, then paid
        $a = $this->referee();
        $order = $this->order(10, [], [], $a);   // reward 5% of 100
        $this->setStatus($order, OrderStatus::DELIVERED)->assertOk();
        $this->assertSame(ReferralReward::STATUS_PENDING, ReferralReward::where('order_id', $order->id)->value('status'));
        $this->pay($order);
        $this->assertSame(ReferralReward::STATUS_APPROVED, ReferralReward::where('order_id', $order->id)->value('status'));
        $this->assertEquals(5, (float) $this->referrerOf($a)->balance);

        // paid, then delivered
        $b = $this->referee();
        $second = $this->order(10, [], [], $b);
        $this->pay($second);
        $this->assertEquals(0, (float) $this->referrerOf($b)->balance);
        $this->setStatus($second, OrderStatus::DELIVERED)->assertOk();
        $this->assertEquals(5, (float) $this->referrerOf($b)->balance);

        // leaving the state and coming back: never taken away, never added again
        $this->pay($second, false);
        $this->setStatus($second, OrderStatus::CANCELLED)->assertOk();
        $this->assertSame($second->id, $this->student($b)->first_order_id);
        $this->setStatus($second, OrderStatus::PRINTING)->assertOk();
        $this->pay($second);
        $this->setStatus($second, OrderStatus::DELIVERED)->assertOk();
        $this->pay($second);
        $this->assertSame(ReferralReward::STATUS_APPROVED, ReferralReward::where('order_id', $second->id)->value('status'));
        $this->assertEquals(5, (float) $this->referrerOf($b)->balance);
    }

    public function test_a_paid_order_reopened_straight_to_delivered_approves_its_new_reward(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        $order = $this->order(10, [], [], $user);
        $this->pay($order);
        $this->setStatus($order, OrderStatus::CANCELLED)->assertOk();
        $this->setStatus($order, OrderStatus::DELIVERED)->assertOk();
        $this->assertSame(ReferralReward::STATUS_APPROVED, ReferralReward::sole()->status);
        $this->assertEquals(5, (float) $this->referrerOf($user)->balance);
    }

    public function test_payment_changes_are_logged_as_notes(): void
    {
        $order = $this->order();
        $this->pay($order);
        $this->pay($order);   // already paid: nothing new
        $this->assertSame('paid', $order->fresh()->paymentState());
        $this->pay($order, false);

        $notes = $order->statusLogs()->get()->filter->isNote()->values();
        $this->assertCount(2, $notes);
        $this->assertSame([__('orders.admin.logs.paid', ['amount' => Str::money($order->total)]), $this->admin->id], [$notes[0]->note, $notes[0]->user_id]);
        $this->assertSame('unpaid', $order->fresh()->paymentState());
        $this->assertSame(OrderStatus::FILES_RECEIVED, $order->fresh()->status);
    }

    /* ---------------- page review ---------------- */

    public function test_placing_stores_the_discount_rule(): void
    {
        app(CouponService::class)->create(['code' => 'CAP', 'type' => 'percent', 'value' => 20, 'max_discount' => 15, 'is_active' => true, 'per_student_limit' => null]);
        $order = $this->order(10, ['coupon_code' => 'CAP']);
        $this->assertEquals(['percent', 20, 15, 15], [$order->discount_type, $order->discount_rate, $order->discount_max, $order->discount_amount]);

        $this->enableReferrals();
        $referral = $this->order(10, [], [], $this->referee());
        $this->assertEquals(['referral', 'percent', 10, null], [$referral->discount_source, $referral->discount_type, $referral->discount_rate, $referral->discount_max]);

        $none = $this->order();
        $this->assertSame([null, null, null], [$none->discount_type, $none->discount_rate, $none->discount_max]);

        // the student's quote does not carry the rule
        $quote = $this->actingAs($this->user)->postJson(route('account.orders.quote'), $this->orderData([$this->uploadPdf(1)['uuid']], ['coupon_code' => 'CAP']))->json();
        $this->assertArrayNotHasKey('discount_rule', $quote);
    }

    public function test_page_fix_recalculates_from_the_snapshots_with_a_capped_percent_coupon(): void
    {
        $coupon = app(CouponService::class)->create(['code' => 'CAP', 'type' => 'percent', 'value' => 20, 'max_discount' => 25, 'is_active' => true]);
        $order = $this->unverifiedOrder(2, ['coupon_code' => 'CAP', 'order_extras' => [$this->folder->id]], ['copies' => 2, 'extras' => [$this->mounting->id]]);
        // print 10 x 4 = 40, extras 5 x 4 + 12 = 32, base 72, discount 14.40, delivery 20 + 7 + 3
        $this->assertEquals([72, 14.4, 87.6], [(float) $order->base_amount, (float) $order->discount_amount, (float) $order->total]);

        // live data changes: never used
        $this->setPrices(99, 99);
        $this->mounting->update(['price' => 50, 'delivery_fee' => 50]);
        $coupon->update(['max_discount' => 1]);

        $this->fixPages($order, 0)->assertStatus(422)->assertJsonValidationErrors('pages');
        $this->fixPages($order, 6)->assertOk();

        $order = $order->fresh(['files.extras', 'orderExtras', 'statusLogs']);
        $file = $order->files->first();
        // 12 boards: print 120, file extra 60, order extra 12 = base 192; 20% = 38.40 -> cap 25
        $this->assertEquals([6, true, 120, 60, 180], [$file->pages, $file->pages_verified, (float) $file->print_total, (float) $file->extras_total, (float) $file->line_total]);
        $this->assertEquals([12, 60], [$file->extras->first()->quantity, (float) $file->extras->first()->total]);
        $this->assertEquals([120, 72, 192, 25, 30, 197], [(float) $order->print_subtotal, (float) $order->extras_subtotal, (float) $order->base_amount,
            (float) $order->discount_amount, (float) $order->delivery_total, (float) $order->total]);
        $this->assertFalse($order->needs_page_review);
        $usage = CouponUsage::where('order_id', $order->id)->firstOrFail();
        $this->assertEquals([192, 25], [(float) $usage->base_amount, (float) $usage->discount]);
        $note = $order->statusLogs->last()->note;
        $this->assertStringContainsString(Str::money(87.6), $note);
        $this->assertStringContainsString(Str::money(197), $note);

        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSee(Str::money(197))->assertSee('6 pages')->assertDontSee(__('orders.page_review'));

        // back under the cap
        $this->fixPages($order, 1)->assertOk();
        $this->assertEquals([42, 8.4], [(float) $order->fresh()->base_amount, (float) $order->fresh()->discount_amount]);   // 20 + 10 + 12
    }

    public function test_page_fix_caps_a_fixed_coupon_at_the_base_and_gives_it_back(): void
    {
        app(CouponService::class)->create(['code' => 'FIX', 'type' => 'fixed', 'value' => 35, 'is_active' => true]);
        $order = $this->unverifiedOrder(5, ['coupon_code' => 'FIX']);
        $this->assertEquals([35, 35], [(float) $order->discount_amount, (float) $order->total]);   // 50 - 35 + 20

        $this->fixPages($order, 2)->assertOk();
        $this->assertEquals([20, 20], [(float) $order->fresh()->discount_amount, (float) $order->fresh()->total]);
        $this->fixPages($order, 10)->assertOk();
        $this->assertEquals([35, 85], [(float) $order->fresh()->discount_amount, (float) $order->fresh()->total]);
        $this->assertEquals([100, 35], [(float) CouponUsage::sole()->base_amount, (float) CouponUsage::sole()->discount]);
    }

    public function test_page_fix_updates_the_referral_discount_and_only_a_pending_reward(): void
    {
        $this->enableReferrals();
        $user = $this->referee();
        $order = $this->unverifiedOrder(10, [], ['extras' => [$this->mounting->id]], $user);
        $this->assertEquals([150, 10], [(float) $order->base_amount, (float) $order->discount_amount]);   // 10% of the printing only

        $this->fixPages($order, 20)->assertOk();
        $this->assertEquals([300, 20], [(float) $order->fresh()->base_amount, (float) $order->fresh()->discount_amount]);
        $this->assertEquals([200, 10], [(float) ReferralReward::sole()->base_amount, (float) ReferralReward::sole()->amount]);

        $this->pay($order);
        $this->setStatus($order, OrderStatus::DELIVERED)->assertOk();
        $this->fixPages($order, 4)->assertOk();
        $this->assertEquals([ReferralReward::STATUS_APPROVED, 200, 10], [ReferralReward::sole()->status, (float) ReferralReward::sole()->base_amount, (float) ReferralReward::sole()->amount]);
        $this->assertEquals(10, (float) $this->referrerOf($user)->balance);
    }

    public function test_review_ends_when_every_file_is_verified_and_the_same_number_confirms(): void
    {
        $upload = fn () => $this->actingAs($this->user)->postJson(route('account.orders.uploads.store'),
            ['file' => UploadedFile::fake()->createWithContent('scan.pdf', "%PDF-1.4\n" . str_repeat('garbage ', 50)), 'pages' => 3])->json('uuid');
        $order = $this->placeOk($this->orderData([$upload(), $upload()]));
        $total = $order->total;

        $this->fixPages($order, 3, 0)->assertOk();
        $this->assertTrue($order->fresh()->needs_page_review);
        $this->fixPages($order, 3, 1)->assertOk();
        $this->assertFalse($order->fresh()->needs_page_review);
        $this->assertSame($total, $order->fresh()->total);
        $this->assertSame(3, OrderStatusLog::count());

        // a file of another order
        $other = $this->order();
        $this->actingAs($this->admin)->putJson(route('admin.orders.files.pages.update', [$order->id, $other->files->first()->id]), ['pages' => 9])->assertNotFound();
    }

    public function test_an_order_without_a_stored_rule_keeps_its_discount_and_the_backfill_finds_the_rules(): void
    {
        $coupon = app(CouponService::class)->create(['code' => 'CAP', 'type' => 'percent', 'value' => 20, 'max_discount' => 15, 'is_active' => true, 'per_student_limit' => null]);
        $this->enableReferrals();
        $capped = $this->unverifiedOrder(10, ['coupon_code' => 'CAP']);
        $referral = $this->order(10, [], [], $this->referee());
        $none = ['discount_type' => null, 'discount_rate' => null, 'discount_max' => null];
        DB::table('orders')->update($none);

        $migration = require base_path('Modules/OrderModule/database/Migrations/2026_12_17_000000_add_admin_columns_to_orders.php');
        $migration->backfill();
        $this->assertEquals(['percent', 20, 15], [$capped->fresh()->discount_type, $capped->fresh()->discount_rate, $capped->fresh()->discount_max]);
        $this->assertEquals(['percent', 10, null], [$referral->fresh()->discount_type, $referral->fresh()->discount_rate, $referral->fresh()->discount_max]);

        // the coupon changed since: its rule would give another amount, so none is stored and a page fix keeps the amount
        DB::table('orders')->update($none);
        $coupon->update(['max_discount' => 5]);
        $migration->backfill();
        $this->assertNull($capped->fresh()->discount_type);
        $this->fixPages($capped, 20)->assertOk();
        $this->assertEquals([200, 15], [(float) $capped->fresh()->base_amount, (float) $capped->fresh()->discount_amount]);
    }

    /* ---------------- files ---------------- */

    public function test_printed_switch_and_progress(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(1)['uuid'], $this->uploadPdf(2)['uuid']]));
        [$first, $second] = $order->files->all();
        $toggle = fn (OrderFile $file, int $printed) => $this->actingAs($this->admin)->patchJson(route('admin.orders.files.printed', [$order->id, $file->id]), ['printed' => $printed]);

        $json = $toggle($first, 1)->assertOk()->json();
        $this->assertSame(1, $json['counts']['printed']);
        $this->assertStringContainsString('Orders Admin', $json['counts']['printed-by-' . $first->id]);
        $this->assertNotNull($first->fresh()->printed_at);
        $this->assertSame($this->admin->id, $first->fresh()->printed_by);
        $this->assertSame(2, $toggle($second, 1)->json('counts.printed'));
        $this->assertSame(1, $toggle($first, 0)->json('counts.printed'));
        $this->assertSame([null, null], [$first->fresh()->printed_at, $first->fresh()->printed_by]);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))->assertSee('<span data-counter="printed">1</span> / 2', false);

        $toggle($this->order()->files->first(), 1)->assertNotFound();   // a file of another order
    }

    public function test_admin_downloads_a_file_and_the_zip_with_the_specs(): void
    {
        $order = $this->placeOk($this->orderData([$this->uploadPdf(2)['uuid'], $this->uploadPdf(3)['uuid']], ['order_extras' => [$this->folder->id]], ['copies' => 2, 'extras' => [$this->mounting->id]]));
        [$first, $second] = $order->files->all();
        $second->update(['original_name' => '../لوحة 1/plan.pdf']);

        $this->actingAs($this->admin)->get(route('admin.orders.files.download', [$order->id, $first->id]))->assertOk()->assertDownload('plan.pdf');

        $response = $this->actingAs($this->admin)->get(route('admin.orders.zip', $order->id))->assertOk()->assertDownload($order->code . '.zip');
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $names = array_map(fn ($i) => $zip->getNameIndex($i), range(0, $zip->numFiles - 1));
        $this->assertSame(['01-plan.pdf', '02-_لوحة 1_plan.pdf', 'specs.txt'], $names);
        $this->assertSame(Storage::disk('local')->get($first->path), $zip->getFromName('01-plan.pdf'));
        $specs = $zip->getFromName('specs.txt');
        $zip->close();
        foreach ([$order->code, Str::dateTime($order->delivery_at), 'Alex Engineering', 'Sara Adel', '01-plan.pdf', 'Plain', 'A1', 'B&W', 'Pages: 2', 'Pages: 3', 'Copies: 2', 'Boards: 6', 'Foam board', 'Folder'] as $text) {
            $this->assertStringContainsString($text, $specs);
        }

        $response->baseResponse->sendContent();   // the temporary ZIP goes once it is sent
        $this->assertFileDoesNotExist($path);
    }

    /* ---------------- delivery, notes ---------------- */

    public function test_admin_edits_the_delivery_without_a_lead_time(): void
    {
        $order = $this->order();
        $url = route('admin.orders.delivery.update', $order->id);
        $at = now()->addMinutes(10)->second(0);
        $data = ['delivery_date' => $at->format('Y-m-d'), 'delivery_time' => $at->format('H:i'), 'recipient_name' => 'Omar Hassan', 'recipient_phone' => '011 2345 6789'];

        $this->actingAs($this->admin)->putJson($url, ['recipient_phone' => '123'] + $data)->assertStatus(422)->assertJsonValidationErrors('recipient_phone');
        $this->actingAs($this->admin)->putJson($url, $data)->assertOk();
        $order->refresh();
        $this->assertSame([$at->format('Y-m-d H:i'), 'Omar Hassan', '01123456789'], [$order->delivery_at->format('Y-m-d H:i'), $order->recipient_name, $order->recipient_phone]);
        $this->assertStringContainsString('Omar Hassan', $order->statusLogs->last()->note);

        $this->actingAs($this->admin)->putJson($url, $data)->assertOk();   // nothing changed: nothing logged
        $this->assertSame(2, OrderStatusLog::count());
    }

    public function test_admin_notes_are_hidden_from_the_student(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin)->putJson(route('admin.orders.notes.update', $order->id), ['admin_notes' => 'Difficult customer'])->assertOk();
        $this->assertSame('Difficult customer', $order->fresh()->admin_notes);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))->assertSee('Difficult customer');

        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()->assertDontSee('Difficult customer');
        $this->actingAs($this->user)->get(route('account.orders.index'))->assertOk()->assertDontSee('Difficult customer');
        $this->assertArrayNotHasKey('admin_notes', $order->fresh()->toArray());
    }

    /* ---------------- file purge ---------------- */

    public function test_purge_removes_only_old_files_of_closed_orders_and_keeps_the_rows(): void
    {
        $super = $this->makeAdmin();
        $this->travelTo(now()->subDays(60));
        $orders = [];
        foreach ([OrderStatus::DELIVERED, OrderStatus::CANCELLED, OrderStatus::NOT_COLLECTED, OrderStatus::PRINTING] as $status) {
            $orders[$status] = $this->order();
            $this->setStatus($orders[$status], $status)->assertOk();
        }
        $recent = $this->order();
        $this->travelBack();
        $this->setStatus($recent, OrderStatus::DELIVERED)->assertOk();   // placed long ago, delivered today
        $this->pay($orders[OrderStatus::DELIVERED]);   // a note today is not a status change

        $size = fn (Order ...$list) => collect($list)->sum(fn ($order) => $order->files->sum('size_bytes'));
        $closed = [$orders[OrderStatus::DELIVERED], $orders[OrderStatus::CANCELLED], $orders[OrderStatus::NOT_COLLECTED]];
        $service = app(\Modules\OrderModule\app\Services\OrderFilePurgeService::class);
        $this->assertSame(['total' => $size($recent, ...$orders), 'files' => 3, 'size' => $size(...$closed), 'orders' => 3], $service->summary(30));
        $this->assertSame(0, $service->summary(90)['files']);
        $this->actingAs($super)->get(route('admin.order_files.index', ['days' => 30]))->assertOk()->assertSee('3 files in 3 orders')->assertSee(__('order_files.delete'));
        $this->actingAs($super)->get(route('admin.order_files.index', ['days' => 'x']))->assertOk();

        $this->actingAs($super)->deleteJson(route('admin.order_files.destroy'), ['days' => 0])->assertStatus(422);
        $this->actingAs($super)->deleteJson(route('admin.order_files.destroy'), ['days' => 30])->assertOk()
            ->assertJson(['message' => __('order_files.deleted', ['files' => '3 files', 'size' => Str::fileSize($size(...$closed))])]);

        foreach ($closed as $order) {
            $order->refresh();
            $file = $order->files->first();
            Storage::disk('local')->assertMissing($file->path);
            $this->assertNotNull($file->purged_at);
            $this->assertNotNull($order->files_purged_at);
            $this->assertSame($super->id, $order->statusLogs->last()->user_id);
            $this->assertTrue($order->statusLogs->last()->isNote());
        }
        foreach ([$orders[OrderStatus::PRINTING], $recent] as $order) {
            Storage::disk('local')->assertExists($order->files->first()->path);
            $this->assertNull($order->fresh()->files_purged_at);
        }
        $this->assertSame(5, OrderFile::count());
        $this->assertSame(['total' => $size($recent, $orders[OrderStatus::PRINTING]), 'files' => 0, 'size' => 0, 'orders' => 0], $service->summary(30));

        // "File removed" everywhere instead of the file
        $removed = __('orders.show.file_removed');
        $order = $closed[0];
        $file = $order->files->first();
        $page = route('admin.orders.show', $order->id);
        $this->actingAs($this->admin)->get($page)->assertOk()->assertSee($removed)->assertDontSee('href="' . route('admin.orders.files.download', [$order->id, $file->id]) . '"', false)->assertDontSee(route('admin.orders.zip', $order->id), false);
        $this->actingAs($this->admin)->get(route('admin.orders.files.download', [$order->id, $file->id]))->assertRedirect($page)->assertSessionHasErrors(['file' => $removed]);
        $this->actingAs($this->admin)->get(route('admin.orders.zip', $order->id))->assertRedirect($page)->assertSessionHasErrors(['file' => $removed]);
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()->assertSee($removed)->assertDontSee(route('account.orders.files.download', [$order->id, $file->id]), false);
        $this->actingAs($this->user)->get(route('account.orders.files.download', [$order->id, $file->id]))->assertRedirect(route('account.orders.show', $order->id))->assertSessionHasErrors(['file' => $removed]);
    }

    /* ---------------- texts ---------------- */

    public function test_english_and_arabic_have_the_same_order_keys(): void
    {
        $keys = fn (string $locale) => collect(['orders', 'order_files', 'ui'])
            ->flatMap(fn (string $file) => array_keys(\Illuminate\Support\Arr::dot([$file => require base_path("lang/{$locale}/{$file}.php")])))->all();
        $this->assertEqualsCanonicalizing($keys('en'), $keys('ar'));
    }

    public function test_order_page_shows_notes_cancel_and_the_address_in_order(): void
    {
        $order = $this->order(1, ['destination_type' => 'address', 'address' => ['zone_id' => $this->zone->id, 'street' => '12 Fawzy Moaz', 'building' => '4', 'floor' => '2', 'landmark' => 'Next to the pharmacy']]);
        $address = ['address-block__line">12 Fawzy Moaz, Building 4, Floor 2<', 'address-block__zone">' . $this->zone->name . '<', 'Next to the pharmacy'];

        // no notes: no bar, an "Add note" button
        $page = $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))->assertOk();
        $page->assertSeeInOrder($address, false)->assertSee(__('orders.admin.add_note'))->assertDontSee('order-note-bar', false)
            ->assertSee(route('admin.orders.cancel.edit', $order->id), false);

        $this->putJson(route('admin.orders.notes.update', $order->id), ['admin_notes' => 'Call before delivery'])->assertOk();
        $this->get(route('admin.orders.show', $order->id))->assertSeeInOrder(['order-note-bar', 'Call before delivery', 'order-columns'], false)
            ->assertDontSee(__('orders.admin.add_note'));

        // cancelled: no cancel button; the student page shows the same address and no notes
        $this->patchJson(route('admin.orders.cancel.update', $order->id), ['reason' => 'Asked by phone'])->assertOk();
        $this->get(route('admin.orders.show', $order->id))->assertDontSee(route('admin.orders.cancel.edit', $order->id), false);
        $this->actingAs($order->student->user)->get(route('account.orders.show', $order->id))->assertOk()
            ->assertSeeInOrder($address, false)->assertDontSee('Call before delivery');
    }

    /* ---------------- paid amount vs a changed total ---------------- */

    public function test_a_page_fix_up_after_the_payment_leaves_a_rest_to_pay(): void
    {
        app(\Modules\SettingModule\app\Services\SettingService::class)->set(['instapay_number' => '01111111111']);
        $order = $this->unverifiedOrder(1, ['payment_method' => 'instapay']);   // 10 + 20 delivery
        $this->assertSame([Order::PAYMENT_UNPAID, null], [$order->paymentState(), $order->paid_amount]);
        $this->pay($order);
        $paid = $order->fresh();
        $this->assertSame([Order::PAYMENT_PAID, '30.00', $this->admin->id], [$paid->paymentState(), $paid->paid_amount, $paid->paid_by]);
        $this->assertNotNull($paid->paid_at);

        $this->fixPages($order, 3)->assertOk();
        $due = $order->fresh();
        $this->assertSame([Order::PAYMENT_DUE, '30.00', '50.00', 20.0, false], [$due->paymentState(), $due->paid_amount, $due->total, $due->amountDue(), $due->isPaid()]);
        $label = __('orders.payment_amounts.due', ['paid' => "30.00\u{00A0}EGP", 'amount' => "20.00\u{00A0}EGP"]);
        $this->assertSame($label, $due->paymentLabel());
        $this->assertStringContainsString($label, $due->statusLogs->last()->note);

        // admin: the badge and "Mark as paid" again; student: the badge and how to pay the rest
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))->assertSee('order-pay-status--due', false)->assertSeeText($label)
            ->assertSee(__('orders.admin.mark_paid'))->assertDontSee(__('orders.admin.mark_unpaid'));
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertSee('order-pay-status--due', false)->assertSeeText($label)
            ->assertSee('data-pay-now', false)->assertSee(__('orders.show.pay_to_instapay', ['amount' => Str::money(20)]));
        $this->assertSame([[$order->id], [], [], []], array_map(fn ($state) => $this->ids(['payment_status' => $state]), ['due', 'paid', 'unpaid', 'refund']));

        // paid again: the whole total, logged
        $this->pay($order);
        $settled = $order->fresh();
        $this->assertSame([Order::PAYMENT_PAID, '50.00', 0.0], [$settled->paymentState(), $settled->paid_amount, $settled->amountDue()]);
        $this->assertStringContainsString(__('orders.admin.logs.paid_amount', ['from' => Str::money(30), 'to' => Str::money(50)]), $settled->statusLogs->last()->note);
        $logs = OrderStatusLog::count();
        $this->pay($order);   // nothing new to pay: no log
        $this->assertSame($logs, OrderStatusLog::count());

        $this->pay($order, false);
        $this->assertSame([null, null, null], [$order->fresh()->paid_amount, $order->fresh()->paid_at, $order->fresh()->paid_by]);
    }

    public function test_a_page_fix_down_after_the_payment_leaves_a_refund(): void
    {
        $order = $this->unverifiedOrder(3);
        $this->pay($order);
        $this->fixPages($order, 1)->assertOk();

        $refund = $order->fresh();
        $this->assertSame([Order::PAYMENT_REFUND, '50.00', '30.00', 0.0, true], [$refund->paymentState(), $refund->paid_amount, $refund->total, $refund->amountDue(), $refund->isPaid()]);
        $label = __('orders.payment_amounts.refund', ['paid' => "50.00\u{00A0}EGP", 'amount' => "20.00\u{00A0}EGP"]);
        $this->assertStringContainsString($label, $refund->statusLogs->last()->note);
        foreach ([[$this->admin, 'admin.orders.show'], [$this->user, 'account.orders.show']] as [$user, $route]) {
            $this->actingAs($user)->get(route($route, $order->id))->assertSee('order-pay-status--refund', false)->assertSeeText($label);
        }
        $this->assertSame([$order->id], $this->ids(['payment_status' => 'refund']));

        // an unpaid order, or the same total: nothing about the payment in the log
        $other = $this->unverifiedOrder(2);
        $this->fixPages($other, 4)->assertOk();
        $this->assertStringNotContainsString(__('orders.admin.logs.payment', ['state' => '']), $other->fresh()->statusLogs->last()->note);
    }

    public function test_the_reward_is_approved_only_when_fully_paid(): void
    {
        $this->enableReferrals();
        $status = fn (Order $order) => ReferralReward::where('order_id', $order->id)->value('status');

        // paid, then the total goes up, then delivered: approved once the rest is paid
        $order = $this->unverifiedOrder(5, [], [], $this->referee());
        $this->pay($order);
        $this->fixPages($order, 10)->assertOk();
        $this->setStatus($order, OrderStatus::DELIVERED)->assertOk();
        $this->assertSame(ReferralReward::STATUS_PENDING, $status($order));
        $this->pay($order);
        $this->assertSame(ReferralReward::STATUS_APPROVED, $status($order));

        // delivered with a rest to pay, then a page fix brings the total back: fully paid, approved
        $second = $this->unverifiedOrder(5, [], [], $this->referee());
        $this->pay($second);
        $this->fixPages($second, 10)->assertOk();
        $this->setStatus($second, OrderStatus::DELIVERED)->assertOk();
        $this->assertSame(ReferralReward::STATUS_PENDING, $status($second));
        $this->fixPages($second, 5)->assertOk();
        $this->assertSame([Order::PAYMENT_PAID, ReferralReward::STATUS_APPROVED], [$second->fresh()->paymentState(), $status($second)]);
    }

    public function test_mark_as_refunded_settles_a_refund_and_logs_it(): void
    {
        $order = $this->unverifiedOrder(3);   // 50
        $this->pay($order);
        $edit = route('admin.orders.refund.edit', $order->id);
        $refund = fn (float $amount, ?string $note = null) => $this->actingAs($this->admin)->patchJson(route('admin.orders.refund.update', $order->id), ['amount' => $amount, 'note' => $note]);

        // paid: no button, nothing to refund
        $this->get(route('admin.orders.show', $order->id))->assertDontSee($edit, false);
        $this->get($edit)->assertNotFound();
        $refund(0)->assertStatus(422);

        $this->fixPages($order, 1)->assertOk();   // 30
        $this->get(route('admin.orders.show', $order->id))->assertSee($edit, false)->assertSee(__('orders.admin.mark_refunded'));
        $this->get($edit)->assertOk()->assertSee(__('orders.admin.refund_confirm', ['amount' => Str::money(20)]));
        $refund(5)->assertStatus(422)->assertJsonValidationErrors('note');   // the amount changed since the popup was opened
        $this->assertSame(Order::PAYMENT_REFUND, $order->fresh()->paymentState());

        $refund(20, 'InstaPay back to student')->assertOk();
        $settled = $order->fresh();
        $this->assertSame([Order::PAYMENT_PAID, '30.00'], [$settled->paymentState(), $settled->paid_amount]);
        $log = $settled->statusLogs->last();
        $this->assertSame(['Refunded ' . Str::money(20) . "\nInstaPay back to student", $this->admin->id], [$log->note, $log->user_id]);
        $this->assertTrue($log->isNote());
        $refund(20)->assertStatus(422);   // once only
        $this->get(route('admin.orders.show', $order->id))->assertDontSee($edit, false)->assertSee('order-pay-status--paid', false);

        // the note is optional; a student can't do it
        $this->fixPages($order, 3)->assertOk();
        $this->pay($order);
        $this->fixPages($order, 2)->assertOk();
        $this->actingAs($this->user)->patchJson(route('admin.orders.refund.update', $order->id), ['amount' => 10])->assertForbidden();
        $refund(10)->assertOk();
        $this->assertSame('Refunded ' . Str::money(10), $order->fresh()->statusLogs->last()->note);
    }

    public function test_a_cancelled_paid_order_refunds_everything_and_reopens_unpaid(): void
    {
        $states = fn () => array_map(fn ($state) => $this->ids(['payment_status' => $state]), ['unpaid' => 'unpaid', 'paid' => 'paid', 'due' => 'due', 'refund' => 'refund']);
        $refund = fn (Order $order, float $amount, ?string $note = null) => $this->actingAs($this->admin)->patchJson(route('admin.orders.refund.update', $order->id), ['amount' => $amount, 'note' => $note]);
        $order = $this->order(3);   // 50
        $this->pay($order);
        $this->assertSame([Order::PAYMENT_PAID, 0.0], [$order->fresh()->paymentState(), $order->fresh()->refundAmount()]);

        $this->setStatus($order, OrderStatus::CANCELLED)->assertOk();
        $cancelled = $order->fresh();
        $this->assertSame([Order::PAYMENT_REFUND, '50.00', 50.0, 0.0], [$cancelled->paymentState(), $cancelled->paid_amount, $cancelled->refundAmount(), $cancelled->amountDue()]);
        $this->assertSame(['unpaid' => [], 'paid' => [], 'due' => [], 'refund' => [$order->id]], $states());
        $label = __('orders.payment_amounts.refund', ['paid' => "50.00\u{00A0}EGP", 'amount' => "50.00\u{00A0}EGP"]);
        $this->get(route('admin.orders.show', $order->id))->assertSeeText($label)->assertSee(route('admin.orders.refund.edit', $order->id), false);
        $this->get(route('admin.orders.refund.edit', $order->id))->assertOk()->assertSee(__('orders.admin.refund_confirm', ['amount' => Str::money(50)]));
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertSeeText($label);

        // reopened before the refund: still paid; cancelled again: the refund is back
        $this->setStatus($order, OrderStatus::PRINTING)->assertOk();
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->paymentState());
        $this->setStatus($order, OrderStatus::CANCELLED)->assertOk();

        $refund($order, 50, 'InstaPay back to student')->assertOk();
        $refunded = $order->fresh();
        $this->assertSame([Order::PAYMENT_UNPAID, null, null, null], [$refunded->paymentState(), $refunded->paid_amount, $refunded->paid_at, $refunded->paid_by]);
        $this->assertSame('Refunded ' . Str::money(50) . "\nInstaPay back to student", $refunded->statusLogs->last()->note);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order->id))->assertDontSee(route('admin.orders.refund.edit', $order->id), false);
        $refund($order, 50)->assertStatus(422);

        // reopened after the refund: unpaid, the normal flow again
        $this->setStatus($order, OrderStatus::FILES_RECEIVED)->assertOk();
        $this->assertSame([Order::PAYMENT_UNPAID, 50.0], [$order->fresh()->paymentState(), $order->fresh()->amountDue()]);
        $this->pay($order);
        $this->assertSame([Order::PAYMENT_PAID, '50.00'], [$order->fresh()->paymentState(), $order->fresh()->paid_amount]);

        // cancelled with a rest to pay: only what was paid goes back
        $due = $this->unverifiedOrder(1);   // 30
        $this->pay($due);
        $this->fixPages($due, 3)->assertOk();   // 50
        $this->assertSame(['unpaid' => [], 'paid' => [$order->id], 'due' => [$due->id], 'refund' => []], $states());
        $this->setStatus($due, OrderStatus::CANCELLED)->assertOk();
        $this->assertSame([Order::PAYMENT_REFUND, 30.0], [$due->fresh()->paymentState(), $due->fresh()->refundAmount()]);
        $this->assertSame(['unpaid' => [], 'paid' => [$order->id], 'due' => [], 'refund' => [$due->id]], $states());
        $refund($due, 30)->assertOk();
        $this->assertSame(['Refunded ' . Str::money(30), null], [$due->fresh()->statusLogs->last()->note, $due->fresh()->paid_amount]);
    }

    /* ---------------- payments ledger ---------------- */

    public function test_every_payment_and_refund_is_a_ledger_row_and_paid_amount_is_their_sum(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $order = $this->unverifiedOrder(1);   // 30
        $sum = fn () => round((float) OrderPayment::where('order_id', $order->id)->get()->sum(fn ($row) => $row->isRefund() ? -$row->amount : $row->amount), 2);
        // [type, amount, note] of the last row, and how many there are
        $last = function (int $count) use ($order, $sum) {
            $rows = $order->payments()->get();
            $this->assertCount($count, $rows);
            $this->assertSame((float) $order->fresh()->paid_amount, $sum());
            $this->assertSame([$this->admin->id, 'cash'], [$rows->last()->user_id, $rows->last()->method]);

            return [$rows->last()->type, $rows->last()->amount, $rows->last()->note];
        };

        $this->pay($order);
        $this->assertSame(['payment', '30.00', null], $last(1));
        $this->pay($order);   // paid already: no row
        $this->assertSame(['payment', '30.00', null], $last(1));

        $this->fixPages($order, 3)->assertOk();   // 50: only the rest is paid
        $this->pay($order);
        $this->assertSame(['payment', '20.00', null], $last(2));

        $this->fixPages($order, 2)->assertOk();   // 40
        $this->assertSame(['payment', '20.00', null], $last(2));   // a page fix moves no money
        $this->patchJson(route('admin.orders.refund.update', $order->id), ['amount' => 10, 'note' => 'InstaPay back'])->assertOk();
        $this->assertSame(['refund', '10.00', 'InstaPay back'], $last(3));

        // unpaid the next day: the day of the payments keeps its amount
        $stats = app(OrderStatsService::class);
        $day = now();
        $this->assertSame(40.0, $stats->perDay($day->copy()->startOfDay(), $day->copy()->endOfDay())[$day->format('Y-m-d')]['collected']);
        $this->travel(1)->days();
        $this->pay($order, false);
        $this->assertSame(['refund', '40.00', __('orders.admin.ledger.marked_unpaid')], $last(4));
        $this->assertNull($order->fresh()->paid_amount);
        $this->assertSame([40.0, -40.0], array_column($stats->perDay($day->copy()->startOfDay(), now()->endOfDay()), 'collected'));

        // a cancelled paid order gives everything back
        $this->pay($order);
        $this->setStatus($order, OrderStatus::CANCELLED)->assertOk();
        $this->patchJson(route('admin.orders.refund.update', $order->id), ['amount' => 40])->assertOk();
        $this->assertSame(['refund', '40.00', null], $last(6));

        $this->get(route('admin.orders.show', $order->id))->assertOk()->assertSee('order-ledger', false)->assertSee('InstaPay back')->assertSee('− ' . Str::money(10));
        $this->actingAs($this->user)->get(route('account.orders.show', $order->id))->assertOk()->assertDontSee('order-ledger', false);
    }

    public function test_the_migration_gives_every_paid_order_one_payment_row(): void
    {
        $this->makeOrderRows([901, 902, 903]);
        DB::table('orders')->where('id', 901)->update(['total' => 50, 'paid_amount' => 45, 'paid_at' => '2026-11-02 10:00:00', 'paid_by' => $this->admin->id, 'payment_method' => 'wallet']);
        DB::table('orders')->where('id', 902)->update(['paid_amount' => 20, 'updated_at' => '2026-11-03 10:00:00']);   // paid before paid_at existed

        $migration = require base_path('Modules/OrderModule/database/Migrations/2026_12_17_000003_create_order_payments_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame([
            [901, 'payment', '45.00', 'wallet', $this->admin->id, '2026-11-02 10:00:00'],
            [902, 'payment', '20.00', 'cash', null, '2026-11-03 10:00:00'],
        ], OrderPayment::orderBy('order_id')->get()->map(fn ($row) => [$row->order_id, $row->type, $row->amount, $row->method, $row->user_id, $row->created_at->format('Y-m-d H:i:s')])->all());
    }
}
