<?php

namespace Modules\ReferralModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\ReferralModule\app\Services\ReferralService;
use Yajra\DataTables\Facades\DataTables;

// can:referrals — the payouts log (read only)
class ReferralPayoutAdminModuleController extends Controller
{
    private $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    public function index()
    {
        $methods = ReferralService::PAYOUT_METHODS;

        return view('referralmodule::admin.payouts.index', compact('methods'));
    }

    // DataTables server side
    public function data(Request $request)
    {
        $search = trim((string) $request->input('search.value'));
        $method = (string) $request->input('method');

        return DataTables::eloquent($this->referralService->payoutsQuery())
            ->filter(function ($query) use ($search, $method) {
                if ($search !== '') {
                    $query->where(function ($query) use ($search) {
                        $query->where('students.name', 'like', "%{$search}%")
                            ->orWhere('students.phone', 'like', "%{$search}%")
                            ->orWhere('referral_payouts.reference', 'like', "%{$search}%");
                    });
                }
                if ($method !== '') {
                    $query->where('referral_payouts.method', $method);
                }
            })
            ->setRowId(fn ($payout) => 'row-' . $payout->id)
            ->orderColumn('paid_at', 'referral_payouts.paid_at $1, referral_payouts.id $1')
            ->orderColumn('student', 'students.name $1')
            ->orderColumn('amount', 'referral_payouts.amount $1')
            ->addColumn('date', fn ($payout) => $payout->paid_at?->format('Y-m-d H:i'))
            ->addColumn('student', fn ($payout) => '<a href="' . route('admin.referrals.show', $payout->student_id) . '">' . e($payout->student_name) . '</a>'
                . '<div class="small text-muted" dir="ltr">' . e($payout->student_phone) . '</div>')
            ->addColumn('amount_text', fn ($payout) => e(Str::money($payout->amount)))
            ->addColumn('method_text', fn ($payout) => e(__('messages.referrals.methods.' . $payout->method)))
            ->editColumn('reference', fn ($payout) => e($payout->reference ?: '—'))
            ->addColumn('paid_by_name', fn ($payout) => e($payout->paidBy?->displayName() ?? '—'))
            ->rawColumns(['student'])
            ->only(['DT_RowId', 'date', 'student', 'amount_text', 'method_text', 'reference', 'paid_by_name'])
            ->toJson();
    }
}
