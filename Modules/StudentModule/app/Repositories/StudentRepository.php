<?php

namespace Modules\StudentModule\app\Repositories;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\StudentModule\app\Models\Student;
use Prettus\Repository\Eloquent\BaseRepository;

class StudentRepository extends BaseRepository
{
    public function model()
    {
        return Student::class;
    }

    public function findByReferralCode(?string $code): ?Student
    {
        return $code ? Student::where('referral_code', $code)->first() : null;
    }

    public function findByPhone(string $phone): ?Student
    {
        return Student::where('phone', $phone)->first();
    }

    public function referralCodeExists(string $code): bool
    {
        return Student::where('referral_code', $code)->exists();
    }

    /* ---------------- admin ----------------
     * orders, coupon_usages and the referral tables are read through the tables: their modules depend on this one, not the
     * other way round.
     */

    // the admin list: with the login email, the college and the order numbers (every order counts, cancelled ones too)
    public function adminListQuery()
    {
        $orders = fn () => DB::table('orders')->whereColumn('orders.student_id', 'students.id');

        return Student::query()
            ->join('users', function ($join) {
                $join->on('users.userable_id', '=', 'students.id')->where('users.userable_type', Student::class);
            })
            ->leftJoin('pickup_points', 'pickup_points.id', '=', 'students.pickup_point_id')
            ->select('students.*', 'users.email', 'pickup_points.name as college_name')
            ->selectSub($orders()->selectRaw('count(*)'), 'orders_count')
            ->selectSub($orders()->selectRaw('coalesce(sum(paid_amount), 0)'), 'paid_total')
            ->selectSub($orders()->selectRaw('max(created_at)'), 'last_order_at');
    }

    /**
     * The filters of the admin list on adminListQuery() (empty ones are skipped): search (name, phone, email), pickup_point_id,
     * status, orders (yes / no), balance (yes), registered_from / registered_to (Carbon days, both included).
     */
    public function applyAdminFilters($query, array $filters)
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('students.name', 'like', "%{$search}%")
                    ->orWhere('students.phone', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }
        foreach (['pickup_point_id', 'status'] as $column) {
            if (! empty($filters[$column])) {
                $query->where('students.' . $column, $filters[$column]);
            }
        }
        $orders = fn ($orders) => $orders->from('orders')->whereColumn('orders.student_id', 'students.id');
        match ($filters['orders'] ?? null) {
            'yes' => $query->whereExists($orders),
            'no' => $query->whereNotExists($orders),
            default => null,
        };
        if (($filters['balance'] ?? null) === 'yes') {
            $query->where('students.balance', '>', 0);
        }
        if (($filters['registered_from'] ?? null) instanceof Carbon) {
            $query->where('students.created_at', '>=', $filters['registered_from']->copy()->startOfDay());
        }
        if (($filters['registered_to'] ?? null) instanceof Carbon) {
            $query->where('students.created_at', '<=', $filters['registered_to']->copy()->endOfDay());
        }

        return $query;
    }

    public function findOrFail($id): Student
    {
        return Student::with(['user', 'pickupPoint', 'referrer'])->findOrFail($id);
    }

    // the student row locked until the transaction ends
    public function findLocked($id): Student
    {
        return Student::lockForUpdate()->findOrFail($id);
    }

    // students who signed up between the two moments (deleted ones left out, as in the list)
    public function countRegistered(Carbon $from, Carbon $to): int
    {
        return Student::whereBetween('created_at', [$from, $to])->count();
    }

    public function save(Student $student): bool
    {
        return $student->save();
    }

    /**
     * The money of the student's orders: ['orders', 'paid', 'due', 'refund']. due / refund = the sums of Order::amountDue() /
     * refundAmount() in SQL, except that a cancelled order is never due.
     */
    public function orderTotals(int $studentId): array
    {
        $row = DB::table('orders')->join('order_statuses', 'order_statuses.id', '=', 'orders.order_status_id')
            ->where('orders.student_id', $studentId)
            ->selectRaw('count(*) as orders_count, coalesce(sum(orders.paid_amount), 0) as paid')
            ->selectRaw("coalesce(sum(case when order_statuses.key <> 'cancelled' and orders.total > coalesce(orders.paid_amount, 0)
                then orders.total - coalesce(orders.paid_amount, 0) else 0 end), 0) as due")
            ->selectRaw("coalesce(sum(case when order_statuses.key = 'cancelled' then coalesce(orders.paid_amount, 0)
                when orders.paid_amount > orders.total then orders.paid_amount - orders.total else 0 end), 0) as refund")
            ->first();

        return ['orders' => (int) $row->orders_count, 'paid' => round((float) $row->paid, 2), 'due' => round((float) $row->due, 2), 'refund' => round((float) $row->refund, 2)];
    }

    // any order, referral reward (as the code owner or the new student), payout or coupon use: the student can't be deleted
    public function hasRecords(int $studentId): bool
    {
        return DB::table('orders')->where('student_id', $studentId)->exists()
            || DB::table('referral_rewards')->where('referrer_id', $studentId)->orWhere('referee_id', $studentId)->exists()
            || DB::table('referral_payouts')->where('student_id', $studentId)->exists()
            || DB::table('coupon_usages')->where('student_id', $studentId)->exists();
    }

    // the students who signed up with this one's code (deleted ones left out), newest first
    public function referrals(Student $student): Collection
    {
        return $student->referrals()->latest('id')->get(['id', 'name', 'created_at']);
    }

    // newest first: coupon_id, code, coupon_deleted_at, order_id, order_code, discount, created_at
    public function couponUses(int $studentId): Collection
    {
        return DB::table('coupon_usages')
            ->join('coupons', 'coupons.id', '=', 'coupon_usages.coupon_id')
            ->leftJoin('orders', 'orders.id', '=', 'coupon_usages.order_id')
            ->where('coupon_usages.student_id', $studentId)
            ->latest('coupon_usages.id')
            ->get(['coupon_usages.coupon_id', 'coupons.code', 'coupons.deleted_at as coupon_deleted_at', 'coupon_usages.order_id',
                'orders.code as order_code', 'coupon_usages.discount', 'coupon_usages.created_at']);
    }
}
