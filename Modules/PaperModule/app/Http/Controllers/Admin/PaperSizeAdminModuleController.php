<?php

namespace Modules\PaperModule\app\Http\Controllers\Admin;

use App\Http\Requests\RowActiveRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\PaperModule\app\Http\Requests\PaperSizeReorderRequest;
use Modules\PaperModule\app\Http\Requests\PaperSizeRequest;
use Modules\PaperModule\app\Services\PaperSizeService;
use Yajra\DataTables\Facades\DataTables;

// can:pricing — the paper sizes list; create / edit open in the popup (ajax), the rest answers JSON (custom.js)
class PaperSizeAdminModuleController extends Controller
{
    private $paperSizeService;

    public function __construct(PaperSizeService $paperSizeService)
    {
        $this->paperSizeService = $paperSizeService;
    }

    public function index()
    {
        return view('papermodule::admin.paper-sizes.index');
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
        $query = $this->paperSizeService->listQuery();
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
            ->setRowId(fn ($paperSize) => 'row-' . $paperSize->id)
            ->addColumn('active_html', fn ($paperSize) => view('layoutmodule::partials.row-toggle', [
                'url' => route('admin.paper_sizes.active', $paperSize->id), 'row' => $paperSize->id,
                'name' => 'is_active', 'checked' => $paperSize->is_active,
            ])->render())
            ->addColumn('actions', fn ($paperSize) => view('papermodule::admin.paper-sizes.partials.row-actions', compact('paperSize'))->render())
            ->addColumn('dimensions', fn ($paperSize) => e($paperSize->width_mm && $paperSize->height_mm
                ? __('messages.paper_sizes.dimensions_value', ['width' => $paperSize->width_mm, 'height' => $paperSize->height_mm]) : ''))
            ->editColumn('name', fn ($paperSize) => e($paperSize->name))
            ->rawColumns(['active_html', 'actions'])
            ->only(['DT_RowId', 'name', 'dimensions', 'active_html', 'actions']);
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function create()
    {
        return view('papermodule::admin.paper-sizes.create');
    }

    public function store(PaperSizeRequest $request)
    {
        $this->paperSizeService->create($request->validated());

        return response()->json([
            'message' => __('messages.paper_sizes.created'),
            'reload' => true,
            'redirect' => route('admin.paper_sizes.index'),
        ]);
    }

    public function edit($id)
    {
        $paperSize = $this->paperSizeService->findOne($id);
        return view('papermodule::admin.paper-sizes.edit', compact('paperSize'));
    }

    public function update(PaperSizeRequest $request, $id)
    {
        $this->paperSizeService->update($id, $request->validated());

        return response()->json([
            'message' => __('messages.paper_sizes.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.paper_sizes.index'),
        ]);
    }

    // the switch of a list row
    public function active(RowActiveRequest $request, $id)
    {
        $paperSize = $this->paperSizeService->setActive($id, (bool) $request->validated('is_active'));

        return response()->json([
            'message' => __($paperSize->is_active ? 'messages.paper_sizes.activated' : 'messages.paper_sizes.deactivated'),
            'row' => $this->row($request, $id),
        ]);
    }

    // drag and drop in the list (datatables.js data-reorder)
    public function reorder(PaperSizeReorderRequest $request)
    {
        $this->paperSizeService->reorder($request->validated('ids'));

        return response()->json(['message' => __('messages.ui.reordered')]);
    }

    public function destroy($id)
    {
        if ($error = $this->paperSizeService->deleteOne($id)) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.paper_sizes.deleted'),
            'row' => null,
            'redirect' => route('admin.paper_sizes.index'),
        ]);
    }
}
