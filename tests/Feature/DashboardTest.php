<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\OrderModule\app\Services\OrderStatsService;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

// the admin home and the poll of the new-order alerts: money sums and permissions
class DashboardTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        Carbon::setTestNow('2026-12-10 12:00:00');
        $this->makeOrderRows(range(1, 8));
    }

    private function set(int $id, array $data, ?string $status = null): void
    {
        $status && $data['order_status_id'] = DB::table('order_statuses')->where('key', $status)->value('id');
        DB::table('orders')->where('id', $id)->update($data);
    }

    private function card($response, string $group, string $key): mixed
    {
        return collect($response->viewData($group))->firstWhere('key', $key)['value'] ?? null;
    }

    private function money(int $id, string $type, float $amount, string $at): void
    {
        DB::table('order_payments')->insert(['order_id' => $id, 'type' => $type, 'amount' => $amount, 'method' => 'cash', 'created_at' => $at]);
    }

    public function test_collected_is_payments_minus_refunds_by_their_own_day(): void
    {
        $this->money(1, 'payment', 100, '2026-12-10 00:00:00');
        $this->money(2, 'payment', 70, '2026-12-10 23:59:59');
        $this->money(3, 'refund', 19.50, '2026-12-10 10:00:00');   // paid on the 9th: that day keeps its 30
        $this->money(3, 'payment', 30, '2026-12-09 23:59:59');
        $this->money(4, 'payment', 20, '2026-12-04 00:00:00');     // the first of the last 7 days
        $this->money(5, 'payment', 10, '2026-12-03 23:59:59');     // the day before
        $this->money(6, 'payment', 5, '2026-11-30 12:00:00');      // last month, inside the 30 days
        $this->set(7, ['total' => 900, 'paid_amount' => 900, 'paid_at' => '2026-12-10 09:00:00']);   // the order's columns don't count
        $this->set(1, ['created_at' => '2026-10-01 10:00:00']);

        $admin = $this->makeAdmin();
        foreach (['' => 150.50, 'today' => 150.50, 'wrong' => 150.50, 'week' => 200.50, 'month' => 210.50, 'days30' => 215.50] as $period => $collected) {
            $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => $period]))->assertOk();
            $this->assertSame(Str::money($collected), $this->card($response, 'periodCards', 'collected'), "period [{$period}]");
        }

        $response = $this->get(route('admin.dashboard', ['period' => 'week']));
        $this->assertCount(7, $response->viewData('days'));
        $this->assertSame(['orders' => 7, 'collected' => 150.5], $response->viewData('days')['2026-12-10']);
        $this->assertSame(['orders' => 0, 'collected' => 0.0], $response->viewData('days')['2026-12-05']);
        $this->assertSame(30.0, $response->viewData('days')['2026-12-09']['collected']);
    }

    public function test_now_amounts_follow_the_payment_states(): void
    {
        $this->set(1, ['total' => 100]);                                                  // active, unpaid: expected
        $this->set(2, ['total' => 60], 'printing');                                       // expected
        $this->set(3, ['total' => 80, 'paid_amount' => 50]);                              // 30 due
        $this->set(4, ['total' => 40, 'paid_amount' => 65], 'delivered');                 // 25 to refund
        $this->set(5, ['total' => 70, 'paid_amount' => 70], 'cancelled');                 // all of it to refund
        $this->set(6, ['total' => 90, 'paid_amount' => 20], 'cancelled');                 // 20 to refund, nothing due
        $this->set(7, ['total' => 500], 'cancelled');                                     // nothing
        $this->set(8, ['total' => 15, 'paid_amount' => 15, 'delivery_at' => '2026-12-10 11:59:00', 'needs_page_review' => true]);   // paid, late
        $this->makeOrderRows([9, 10, 11]);
        $this->set(9, ['total' => 200], 'delivered');                                     // delivered, never paid: 200 due
        $this->set(10, ['total' => 90, 'paid_amount' => 80], 'delivered');                // 10 due
        $this->set(11, ['total' => 300], 'not_collected');                                // neither expected nor due
        DB::table('orders')->where('id', '<>', 8)->update(['delivery_at' => '2026-12-11 12:00:00']);

        $this->assertSame(['active' => 4, 'late' => 1, 'next12h' => 0, 'review' => 1, 'expected' => 160.0, 'due' => 240.0, 'refund' => 115.0], app(OrderStatsService::class)->now());
        $this->actingAs($this->makeAdmin())->get(route('admin.dashboard'))->assertOk()->assertSee(Str::money(115));

        // the orders list's "Due" filter is the same rule
        $rows = $this->getJson(route('admin.orders.data', ['payment_status' => 'due', 'draw' => 1, 'start' => 0, 'length' => 50]))->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(['row-3', 'row-9', 'row-10'], array_column($rows, 'DT_RowId'));
    }

    public function test_each_section_needs_its_permission(): void
    {
        DB::table('students')->limit(1)->update(['balance' => 77]);
        $keys = fn ($response) => [array_column($response->viewData('periodCards'), 'key'), array_column(array_merge(...array_values($response->viewData('nowCards'))), 'key')];
        $orderCards = ['active', 'late', 'next12h', 'expected', 'due', 'refund'];
        $expected = [
            'orders' => [['placed', 'collected'], $orderCards],
            'students' => [['students'], []],
            'referrals' => [[], ['referrals']],
            'coupons' => [[], []],
        ];

        foreach ($expected as $permission => $cards) {
            $this->makeRole($permission . '-admin', [$permission]);
            $response = $this->actingAs($this->makeAdmin($permission . '-admin'))->get(route('admin.dashboard', ['period' => 'week']))->assertOk();
            $this->assertSame($cards, $keys($response), $permission);
            if ($permission === 'orders') {
                $response->assertSee('LO-1001')->assertSee('data-dashboard-chart', false)->assertSee('order-alerts.js', false)->assertDontSee(Str::money(77));
            } else {
                // no orders, no money of orders, no alerts script
                $response->assertDontSee('LO-1001')->assertDontSee('data-dashboard-chart', false)->assertDontSee('order-alerts.js', false)->assertDontSee(route('admin.orders.poll'), false);
                $this->assertSame([null, []], [$response->viewData('days'), $response->viewData('lists')]);
            }
        }

        $super = $this->actingAs($this->makeAdmin())->get(route('admin.dashboard'))->assertOk()->assertSee(Str::money(77));
        $this->assertSame([['placed', 'collected', 'students'], [...$orderCards, 'referrals']], $keys($super));
    }

    public function test_poll_needs_the_orders_permission_and_answers_only_newer_orders(): void
    {
        $this->makeRole('students-admin', ['students']);
        $this->getJson(route('admin.orders.poll'))->assertUnauthorized();
        $this->actingAs($this->makeStudent())->getJson(route('admin.orders.poll'))->assertForbidden();
        $this->actingAs($this->makeAdmin('students-admin'))->getJson(route('admin.orders.poll', ['after' => 0]))->assertForbidden();

        $this->makeRole('orders-admin', ['orders']);
        $this->actingAs($this->makeAdmin('orders-admin'));
        $this->set(8, ['total' => 120.5]);
        $this->set(1, [], 'printing');

        $this->getJson(route('admin.orders.poll', ['after' => 7]))->assertOk()->assertExactJson([
            'latest' => [['id' => 8, 'code' => 'LO-1008', 'student' => 'Order Placeholder', 'total' => Str::money(120.5), 'url' => route('admin.orders.show', 8)]],
            'files_received_count' => 7,
            'last_id' => 8,
        ]);
        $this->getJson(route('admin.orders.poll', ['after' => 8]))->assertOk()->assertJson(['latest' => [], 'last_id' => 8]);
        // a browser that never polled starts from the newest order, without old ones
        $this->getJson(route('admin.orders.poll'))->assertOk()->assertJson(['latest' => [], 'last_id' => 8]);
    }
}
