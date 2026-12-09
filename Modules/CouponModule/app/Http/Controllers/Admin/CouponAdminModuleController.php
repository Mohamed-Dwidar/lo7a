<?php

namespace Modules\CouponModule\app\Http\Controllers\Admin;

use App\Http\Requests\RowActiveRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\CouponModule\app\Http\Requests\CouponRequest;
use Modules\CouponModule\app\Models\Coupon;
use Modules\CouponModule\app\Services\CouponService;
use Yajra\DataTables\Facades\DataTables;

// can:coupons — the coupons list, a coupon page (uses), create / edit in the popup (ajax), row toggle, delete (soft)
class CouponAdminModuleController extends Controller
{
    private $couponService;

    public function __construct(CouponService $couponService)
    {
        $this->couponService = $couponService;
    }

    public function index()
    {
        return view('couponmodule::admin.coupons.index');
    }

    // DataTables server side
    public function data(Request $request)
    {
        return $this->table([
            'search' => $request->input('search.value'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
        ])->toJson();
    }

    // the list columns, for data() and for one row after a change (row())
    private function table(array $filters, $id = null)
    {
        $query = $this->couponService->listQuery();
        if ($id) {
            $query->where('coupons.id', $id);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $type = (string) ($filters['type'] ?? '');

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search, $status, $type) {
                if ($search !== '') {
                    $query->where(function ($query) use ($search) {
                        $query->where('code', 'like', "%{$search}%")->orWhere('notes', 'like', "%{$search}%");
                    });
                }
                if (in_array($status, Coupon::STATUSES, true)) {
                    $this->couponService->filterStatus($query, $status);
                }
                if (in_array($type, Coupon::TYPES, true)) {
                    $query->where('type', $type);
                }
            })
            ->setRowId(fn ($coupon) => 'row-' . $coupon->id)
            ->orderColumn('usages_count', 'usages_count $1')
            ->addColumn('code_html', fn ($coupon) => '<a href="' . route('admin.coupons.show', $coupon->id) . '" class="fw-semibold" dir="ltr">' . e($coupon->code) . '</a>'
                . ($coupon->first_order_only ? ' <span class="badge bg-light-secondary">' . e(__('messages.coupons.first_order_badge')) . '</span>' : ''))
            ->addColumn('discount_text', fn ($coupon) => e($this->couponService->discountText($coupon)))
            ->addColumn('uses_text', fn ($coupon) => e($this->couponService->usesText($coupon)))
            ->addColumn('dates_text', fn ($coupon) => e($this->couponService->datesText($coupon)))
            ->addColumn('status_html', fn ($coupon) => view('couponmodule::admin.coupons.partials.status', ['status' => $this->couponService->status($coupon)])->render())
            ->addColumn('active_html', fn ($coupon) => view('layoutmodule::partials.row-toggle', [
                'url' => route('admin.coupons.active', $coupon->id), 'row' => $coupon->id,
                'name' => 'is_active', 'checked' => $coupon->is_active,
            ])->render())
            ->addColumn('actions', fn ($coupon) => view('couponmodule::admin.coupons.partials.row-actions', compact('coupon'))->render())
            ->rawColumns(['code_html', 'status_html', 'active_html', 'actions'])
            ->only(['DT_RowId', 'code_html', 'discount_text', 'uses_text', 'dates_text', 'status_html', 'active_html', 'actions']);
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function show($id)
    {
        $coupon = $this->couponService->findWithTotals($id);
        $usages = $this->couponService->usagesOf($coupon);
        $status = $this->couponService->status($coupon);
        $discountText = $this->couponService->discountText($coupon);
        $usesText = $this->couponService->usesText($coupon);
        $datesText = $this->couponService->datesText($coupon);

        return view('couponmodule::admin.coupons.show', compact('coupon', 'usages', 'status', 'discountText', 'usesText', 'datesText'));
    }

    public function create()
    {
        return view('couponmodule::admin.coupons.create', ['locked' => []]);
    }

    public function store(CouponRequest $request)
    {
        $this->couponService->create($request->validated());

        return response()->json([
            'message' => __('messages.coupons.created'),
            'reload' => true,
            'redirect' => route('admin.coupons.index'),
        ]);
    }

    public function edit($id)
    {
        $coupon = $this->couponService->findOne($id);
        $locked = $this->couponService->lockedFields($coupon->id);
        $discountText = $this->couponService->discountText($coupon);

        return view('couponmodule::admin.coupons.edit', compact('coupon', 'locked', 'discountText'));
    }

    public function update(CouponRequest $request, $id)
    {
        $this->couponService->update($id, $request->validated());

        return response()->json([
            'message' => __('messages.coupons.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.coupons.show', $id),   // from the coupon page (no list): it reloads
        ]);
    }

    // the switch of a list row
    public function active(RowActiveRequest $request, $id)
    {
        $coupon = $this->couponService->setActive($id, (bool) $request->validated('is_active'));

        return response()->json([
            'message' => __($coupon->is_active ? 'messages.coupons.activated' : 'messages.coupons.deactivated'),
            'row' => $this->row($request, $id),
        ]);
    }

    public function destroy($id)
    {
        $this->couponService->deleteOne($id);

        return response()->json([
            'message' => __('messages.coupons.deleted'),
            'row' => null,
            'redirect' => route('admin.coupons.index'),
        ]);
    }
}
