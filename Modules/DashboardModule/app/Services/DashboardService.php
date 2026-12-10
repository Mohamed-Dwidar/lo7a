<?php

namespace Modules\DashboardModule\app\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Modules\OrderModule\app\Services\OrderStatsService;
use Modules\ReferralModule\app\Services\ReferralService;
use Modules\StudentModule\app\Services\StudentAdminService;
use Modules\UserModule\app\Models\User;

/**
 * The admin home. Reads only through the services of the other modules, and only what the admin may see: orders and money =
 * 'orders', new students = 'students', referral balances = 'referrals' (super-admin passes them all, Gate::before).
 */
class DashboardService
{
    const PERIODS = ['today', 'week', 'days30', 'month'];

    const LIST_LIMIT = 10;

    public function __construct(
        private OrderStatsService $orderStats,
        private StudentAdminService $studentService,
        private ReferralService $referralService,
    ) {}

    /**
     * ['nowCards' => ['operations' => cards, 'money' => cards], 'period', 'periods', 'periodCards', 'days', 'lists'].
     * A card: ['key', 'value', 'icon', 'url' (the list with exactly what it counts; null = none), 'danger'?].
     * days = the charts (null without 'orders', and for today: one day is no chart); lists = [key => ['orders', 'count' (null = not counted), 'url']].
     */
    public function data(User $admin, ?string $period): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : self::PERIODS[0];
        [$from, $to] = $this->range($period);
        $dates = fn (string $name) => [$name . '_from' => $from->format('Y-m-d'), $name . '_to' => $to->format('Y-m-d')];
        $orders = fn (array $filters) => route('admin.orders.index', $filters);   // names and values of the list's filters form
        $periodCards = $nowCards = $lists = [];
        $days = null;

        if ($admin->can('orders')) {
            $days = $this->orderStats->perDay($from, $to);
            $now = $this->orderStats->now();
            $late = $orders(['status' => 'active', 'late' => 1]);
            $next12h = $orders(['status' => 'active', 'next12h' => 1]);
            $nowCards['operations'] = [
                ['key' => 'active', 'value' => $now['active'], 'icon' => 'ph-printer', 'url' => $orders(['status' => 'active'])],
                ['key' => 'late', 'value' => $now['late'], 'icon' => 'ph-warning-circle', 'url' => $late, 'danger' => $now['late'] > 0],
                ['key' => 'next12h', 'value' => $now['next12h'], 'icon' => 'ph-truck', 'url' => $next12h],
            ];
            $nowCards['money'] = [
                ['key' => 'expected', 'value' => Str::money($now['expected']), 'icon' => 'ph-hourglass', 'url' => $orders(['status' => 'active', 'payment_status' => 'unpaid'])],
                ['key' => 'due', 'value' => Str::money($now['due']), 'icon' => 'ph-receipt', 'url' => $orders(['status' => '', 'payment_status' => 'due'])],
                ['key' => 'refund', 'value' => Str::money($now['refund']), 'icon' => 'ph-arrow-u-up-left', 'url' => $orders(['status' => '', 'payment_status' => 'refund'])],
            ];
            $periodCards = [
                ['key' => 'placed', 'value' => array_sum(array_column($days, 'orders')), 'icon' => 'ph-package', 'url' => $orders(['status' => ''] + $dates('placed'))],
                // payments and refunds have no list of their own
                ['key' => 'collected', 'value' => Str::money(array_sum(array_column($days, 'collected'))), 'icon' => 'ph-money', 'url' => null],
            ];
            $lists = [
                'late' => ['orders' => $this->orderStats->late(self::LIST_LIMIT), 'count' => $now['late'], 'url' => $late],
                'next12h' => ['orders' => $this->orderStats->next12Hours(self::LIST_LIMIT), 'count' => $now['next12h'], 'url' => $next12h],
                'latest' => ['orders' => $this->orderStats->latest(self::LIST_LIMIT), 'count' => null, 'url' => $orders(['status' => ''])],
            ];
            if ($now['review'] > 0) {
                $review = ['orders' => $this->orderStats->needsReview(self::LIST_LIMIT), 'count' => $now['review'], 'url' => $orders(['status' => 'active', 'review' => 1])];
                $lists = array_slice($lists, 0, 2) + ['review' => $review] + $lists;   // before the latest orders
            }
        }
        if ($admin->can('referrals')) {
            $nowCards['money'][] = ['key' => 'referrals', 'value' => Str::money($this->referralService->balancesTotal()), 'icon' => 'ph-hand-coins', 'url' => route('admin.referrals.index', ['balance' => 'yes'])];
        }
        if ($admin->can('students')) {
            $periodCards[] = ['key' => 'students', 'value' => $this->studentService->countRegistered($from, $to), 'icon' => 'ph-student', 'url' => route('admin.students.index', $dates('registered'))];
        }
        $days = $period === 'today' ? null : $days;

        return ['period' => $period, 'periods' => self::PERIODS] + compact('periodCards', 'nowCards', 'days', 'lists');
    }

    // whole days, today included
    private function range(string $period): array
    {
        $from = match ($period) {
            'week' => Carbon::today()->subDays(6),
            'days30' => Carbon::today()->subDays(29),
            'month' => Carbon::today()->startOfMonth(),
            default => Carbon::today(),
        };

        return [$from, Carbon::today()->endOfDay()];
    }
}
