<?php

namespace Modules\ReferralModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\ReferralModule\app\Http\Requests\ReferralPayoutRequest;
use Modules\ReferralModule\app\Services\ReferralService;
use Yajra\DataTables\Facades\DataTables;

// can:referrals — the referrers list, one referrer's page and his payout (popup + confirm, ajax)
class ReferrerAdminModuleController extends Controller
{
    private $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    public function index()
    {
        return view('referralmodule::admin.referrers.index');
    }

    // DataTables server side
    public function data(Request $request)
    {
        $search = trim((string) $request->input('search.value'));
        $balance = (string) $request->input('balance');

        return DataTables::eloquent($this->referralService->referrersQuery())
            ->filter(function ($query) use ($search, $balance) {
                if ($search !== '') {
                    $query->where(function ($query) use ($search) {
                        $query->where('students.name', 'like', "%{$search}%")->orWhere('students.phone', 'like', "%{$search}%");
                    });
                }
                if ($balance === 'yes') {
                    $query->where('students.balance', '>', 0);
                }
            })
            ->setRowId(fn ($student) => 'row-' . $student->id)
            ->orderColumn('name', 'students.name $1')
            ->orderColumn('referrals_count', 'referrals_count $1')
            ->orderColumn('approved_total', 'approved_total $1')
            ->orderColumn('paid_total', 'paid_total $1')
            ->orderColumn('balance', 'students.balance $1')
            ->editColumn('name', fn ($student) => '<a href="' . route('admin.referrals.show', $student->id) . '">' . e($student->name) . '</a>'
                . ($student->trashed() ? ' <span class="badge bg-light-danger">' . e(__('messages.referrals.deleted')) . '</span>' : ''))
            ->editColumn('phone', fn ($student) => e($student->phone ?: '—'))
            ->addColumn('approved_text', fn ($student) => e(Str::money($student->approved_total)))
            ->addColumn('paid_text', fn ($student) => e(Str::money($student->paid_total)))
            ->addColumn('balance_text', fn ($student) => e(Str::money($student->balance)))
            ->addColumn('actions', fn ($student) => view('referralmodule::admin.referrers.partials.row-actions', compact('student'))->render())
            ->rawColumns(['name', 'actions'])
            ->only(['DT_RowId', 'name', 'phone', 'referrals_count', 'approved_text', 'paid_text', 'balance_text', 'actions'])
            ->toJson();
    }

    public function show($id)
    {
        $student = $this->referralService->findStudent($id);
        $referred = $this->referralService->referredStudents($student);
        $rewards = $this->referralService->rewardsOf($student);
        $payouts = $this->referralService->payoutsOf($student);

        return view('referralmodule::admin.referrers.show', compact('student', 'referred', 'rewards', 'payouts'));
    }

    public function payoutForm($id)
    {
        $student = $this->referralService->findStudent($id);
        $methods = ReferralService::PAYOUT_METHODS;

        return view('referralmodule::admin.referrers.payout', compact('student', 'methods'));
    }

    public function payout(ReferralPayoutRequest $request, $id)
    {
        $student = $this->referralService->findStudent($id);
        $data = $request->validated();
        $payout = $this->referralService->payout($student, $data['method'], $data['reference'] ?? null, $data['notes'] ?? null, $request->user());
        if (! $payout) {
            return response()->json(['message' => __('messages.referrals.nothing_to_pay')], 422);
        }

        return response()->json([
            'message' => __('messages.referrals.paid_out', ['amount' => Str::money($payout->amount)]),
            'reload' => true,   // from the referrers list: reload it; from the referrer page: go back to it
            'redirect' => route('admin.referrals.show', $student->id),
        ]);
    }
}
