<?php

namespace Modules\PaperModule\app\Http\Controllers\Admin;

use App\Http\Requests\RowActiveRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\PaperModule\app\Http\Requests\PaperTypeReorderRequest;
use Modules\PaperModule\app\Http\Requests\PaperTypeRequest;
use Modules\PaperModule\app\Services\PaperTypeService;
use Yajra\DataTables\Facades\DataTables;

// can:pricing — the paper types list; create / edit open in the popup (ajax), the rest answers JSON (custom.js)
class PaperTypeAdminModuleController extends Controller
{
    private $paperTypeService;

    public function __construct(PaperTypeService $paperTypeService)
    {
        $this->paperTypeService = $paperTypeService;
    }

    public function index()
    {
        return view('papermodule::admin.paper-types.index');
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
        $query = $this->paperTypeService->listQuery();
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
            ->setRowId(fn ($paperType) => 'row-' . $paperType->id)
            ->addColumn('active_html', fn ($paperType) => view('layoutmodule::partials.row-toggle', [
                'url' => route('admin.paper_types.active', $paperType->id), 'row' => $paperType->id,
                'name' => 'is_active', 'checked' => $paperType->is_active,
            ])->render())
            ->addColumn('actions', fn ($paperType) => view('papermodule::admin.paper-types.partials.row-actions', compact('paperType'))->render())
            ->editColumn('name', fn ($paperType) => e($paperType->name))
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
        return view('papermodule::admin.paper-types.create');
    }

    public function store(PaperTypeRequest $request)
    {
        $this->paperTypeService->create($request->validated());

        return response()->json([
            'message' => __('messages.paper_types.created'),
            'reload' => true,
            'redirect' => route('admin.paper_types.index'),
        ]);
    }

    public function edit($id)
    {
        $paperType = $this->paperTypeService->findOne($id);
        return view('papermodule::admin.paper-types.edit', compact('paperType'));
    }

    public function update(PaperTypeRequest $request, $id)
    {
        $this->paperTypeService->update($id, $request->validated());

        return response()->json([
            'message' => __('messages.paper_types.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.paper_types.index'),
        ]);
    }

    // the switch of a list row
    public function active(RowActiveRequest $request, $id)
    {
        $paperType = $this->paperTypeService->setActive($id, (bool) $request->validated('is_active'));

        return response()->json([
            'message' => __($paperType->is_active ? 'messages.paper_types.activated' : 'messages.paper_types.deactivated'),
            'row' => $this->row($request, $id),
        ]);
    }

    // drag and drop in the list (datatables.js data-reorder)
    public function reorder(PaperTypeReorderRequest $request)
    {
        $this->paperTypeService->reorder($request->validated('ids'));

        return response()->json(['message' => __('messages.ui.reordered')]);
    }

    public function destroy($id)
    {
        if ($error = $this->paperTypeService->deleteOne($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.paper_types.deleted'),
            'row' => null,
            'redirect' => route('admin.paper_types.index'),
        ]);
    }
}
