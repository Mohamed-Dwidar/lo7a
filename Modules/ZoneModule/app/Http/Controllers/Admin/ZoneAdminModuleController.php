<?php

namespace Modules\ZoneModule\app\Http\Controllers\Admin;

use App\Http\Requests\RowActiveRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\SettingModule\app\Services\SettingService;
use Modules\ZoneModule\app\Http\Requests\ZoneReorderRequest;
use Modules\ZoneModule\app\Http\Requests\ZoneRequest;
use Modules\ZoneModule\app\Services\ZoneService;
use Yajra\DataTables\Facades\DataTables;

// can:zones — the zones list; create / edit open in the popup (ajax), the rest answers JSON (custom.js).
// delivery_fee is never shown nor returned here.
class ZoneAdminModuleController extends Controller
{
    private $zoneService;

    private $settingService;

    public function __construct(ZoneService $zoneService, SettingService $settingService)
    {
        $this->zoneService = $zoneService;
        $this->settingService = $settingService;
    }

    public function index()
    {
        return view('zonemodule::admin.zones.index');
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
        $query = $this->zoneService->listQuery();
        if ($id) {
            $query->where('id', $id);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $table = DataTables::eloquent($query);
        if (! empty($filters['sorted'])) {
            $table->order(fn ($query) => $query->orderBy('sort_order')->orderBy('name'));
        }

        return $table
            ->filter(function ($query) use ($search, $status) {
                if ($search !== '') {
                    $query->where('name', 'like', "%{$search}%");
                }
                if ($status !== '') {
                    $query->where('is_active', $status === 'active');
                }
            })
            ->setRowId(fn ($zone) => 'row-' . $zone->id)
            ->addColumn('active_html', fn ($zone) => view('layoutmodule::partials.row-toggle', [
                'url' => route('admin.zones.active', $zone->id), 'row' => $zone->id,
                'name' => 'is_active', 'checked' => $zone->is_active,
            ])->render())
            ->addColumn('actions', fn ($zone) => view('zonemodule::admin.zones.partials.row-actions', compact('zone'))->render())
            ->editColumn('name', fn ($zone) => e($zone->name))
            ->rawColumns(['active_html', 'actions'])
            ->only(['DT_RowId', 'name', 'active_html', 'actions']);
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function create()
    {
        return view('zonemodule::admin.zones.create');
    }

    public function store(ZoneRequest $request)
    {
        $this->zoneService->create($request->validated(), (float) $this->settingService->get('zone_delivery_fee'));

        return response()->json([
            'message' => __('messages.zones.created'),
            'reload' => true,
            'redirect' => route('admin.zones.index'),
        ]);
    }

    public function edit($id)
    {
        $zone = $this->zoneService->findOne($id);
        return view('zonemodule::admin.zones.edit', compact('zone'));
    }

    public function update(ZoneRequest $request, $id)
    {
        $this->zoneService->update($id, $request->validated());

        return response()->json([
            'message' => __('messages.zones.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.zones.index'),
        ]);
    }

    // the switch of a list row
    public function active(RowActiveRequest $request, $id)
    {
        $zone = $this->zoneService->setActive($id, (bool) $request->validated('is_active'));

        return response()->json([
            'message' => __($zone->is_active ? 'messages.zones.activated' : 'messages.zones.deactivated'),
            'row' => $this->row($request, $id),
        ]);
    }

    // drag and drop in the list (datatables.js data-reorder)
    public function reorder(ZoneReorderRequest $request)
    {
        $this->zoneService->reorder($request->validated('ids'));

        return response()->json(['message' => __('messages.ui.reordered')]);
    }

    public function destroy($id)
    {
        if ($error = $this->zoneService->deleteOne($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.zones.deleted'),
            'row' => null,
            'redirect' => route('admin.zones.index'),
        ]);
    }
}
