<?php

namespace Modules\PickupPointModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\PickupPointModule\app\Http\Requests\PickupPointActiveRequest;
use Modules\PickupPointModule\app\Http\Requests\PickupPointReorderRequest;
use Modules\PickupPointModule\app\Http\Requests\PickupPointRequest;
use Modules\PickupPointModule\app\Services\PickupPointService;
use Yajra\DataTables\Facades\DataTables;

// can:pickup_points — the pickup points list; create / edit open in the popup (ajax), the rest answers JSON (custom.js)
class PickupPointAdminModuleController extends Controller
{
    private $pickupPointService;

    public function __construct(PickupPointService $pickupPointService)
    {
        $this->pickupPointService = $pickupPointService;
    }

    public function index()
    {
        return view('pickuppointmodule::admin.pickup-points.index');
    }

    // DataTables server side
    public function data(Request $request)
    {
        return $this->table([
            'search' => $request->input('search.value'),
            'status' => $request->input('status'),
            // no column order (DataTables 2 sends [[column, ""]] after the 3rd header click): the sort order, then the name
            'sorted' => ! collect((array) $request->input('order', []))->contains(fn ($item) => in_array($item['dir'] ?? '', ['asc', 'desc'], true)),
        ])->toJson();
    }

    // the list columns, for data() and for one row after a change (row())
    private function table(array $filters, $id = null)
    {
        $query = $this->pickupPointService->listQuery();
        if ($id) {
            $query->where('id', $id);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $table = DataTables::eloquent($query);
        if (! empty($filters['sorted'])) {
            // replaces the column order of the request (yajra reads a missing direction as desc)
            $table->order(fn ($query) => $query->orderBy('sort_order')->orderBy('name'));
        }

        return $table
            ->filter(function ($query) use ($search, $status) {
                if ($search !== '') {
                    $query->where(function ($query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('address', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%");
                    });
                }
                if ($status !== '') {
                    $query->where('is_active', $status === 'active');
                }
            })
            ->setRowId(fn ($point) => 'row-' . $point->id)
            ->addColumn('active_html', fn ($point) => view('layoutmodule::partials.row-toggle', [
                'url' => route('admin.pickup_points.active', $point->id), 'row' => $point->id,
                'name' => 'is_active', 'checked' => $point->is_active,
            ])->render())
            ->addColumn('actions', fn ($point) => view('pickuppointmodule::admin.pickup-points.partials.row-actions', compact('point'))->render())
            ->editColumn('name', fn ($point) => e($point->name))
            ->editColumn('address', fn ($point) => e($point->address))
            ->editColumn('delivery_fee', fn ($point) => e(Str::money($point->delivery_fee)))
            ->editColumn('notes', fn ($point) => e(Str::limit((string) $point->notes, 80)))
            ->rawColumns(['active_html', 'actions'])
            ->only(['DT_RowId', 'name', 'address', 'delivery_fee', 'notes', 'active_html', 'actions']);
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function create()
    {
        return view('pickuppointmodule::admin.pickup-points.create');
    }

    public function store(PickupPointRequest $request)
    {
        $this->pickupPointService->create($request->validated());

        return response()->json([
            'message' => __('messages.pickup_points.created'),
            'reload' => true,
            'redirect' => route('admin.pickup_points.index'),
        ]);
    }

    public function edit($id)
    {
        $point = $this->pickupPointService->findOne($id);
        return view('pickuppointmodule::admin.pickup-points.edit', compact('point'));
    }

    public function update(PickupPointRequest $request, $id)
    {
        $this->pickupPointService->update($id, $request->validated());

        return response()->json([
            'message' => __('messages.pickup_points.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.pickup_points.index'),
        ]);
    }

    // the switch of a list row
    public function active(PickupPointActiveRequest $request, $id)
    {
        $point = $this->pickupPointService->setActive($id, (bool) $request->validated('is_active'));

        return response()->json([
            'message' => __($point->is_active ? 'messages.pickup_points.activated' : 'messages.pickup_points.deactivated'),
            'row' => $this->row($request, $id),
        ]);
    }

    // drag and drop in the list (datatables.js data-reorder)
    public function reorder(PickupPointReorderRequest $request)
    {
        $this->pickupPointService->reorder($request->validated('ids'));

        return response()->json(['message' => __('messages.pickup_points.reordered')]);
    }

    public function destroy($id)
    {
        if ($error = $this->pickupPointService->deleteOne($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.pickup_points.deleted'),
            'row' => null,
            'redirect' => route('admin.pickup_points.index'),
        ]);
    }
}
