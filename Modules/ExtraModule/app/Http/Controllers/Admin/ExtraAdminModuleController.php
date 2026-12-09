<?php

namespace Modules\ExtraModule\app\Http\Controllers\Admin;

use App\Http\Requests\RowActiveRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\ExtraModule\app\Http\Requests\ExtraReorderRequest;
use Modules\ExtraModule\app\Http\Requests\ExtraRequest;
use Modules\ExtraModule\app\Services\ExtraService;
use Yajra\DataTables\Facades\DataTables;

// can:pricing — the extras list, edit (price / active), row toggle, reorder. create / store / destroy: role:super-admin (routes).
class ExtraAdminModuleController extends Controller
{
    private $extraService;

    public function __construct(ExtraService $extraService)
    {
        $this->extraService = $extraService;
    }

    public function index(Request $request)
    {
        $canEditAll = $this->extraService->canEditAll($request->user());

        return view('extramodule::admin.extras.index', compact('canEditAll'));
    }

    // DataTables server side
    public function data(Request $request)
    {
        return $this->table([
            'search' => $request->input('search.value'),
            'status' => $request->input('status'),
            'applies_to' => $request->input('applies_to'),
            'sorted' => ! collect((array) $request->input('order', []))->contains(fn ($item) => in_array($item['dir'] ?? '', ['asc', 'desc'], true)),
        ], $request)->toJson();
    }

    // the list columns, for data() and for one row after a change (row())
    private function table(array $filters, Request $request, $id = null)
    {
        $query = $this->extraService->listQuery();
        if ($id) {
            $query->where('id', $id);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $appliesTo = (string) ($filters['applies_to'] ?? '');
        $canEditAll = $this->extraService->canEditAll($request->user());
        $table = DataTables::eloquent($query);
        if (! empty($filters['sorted'])) {
            $table->order(fn ($query) => $query->orderBy('sort_order')->orderBy('name'));
        }

        return $table
            ->filter(function ($query) use ($search, $status, $appliesTo) {
                if ($search !== '') {
                    $query->where('name', 'like', "%{$search}%");
                }
                if ($status !== '') {
                    $query->where('is_active', $status === 'active');
                }
                if ($appliesTo !== '') {
                    $query->where('applies_to', $appliesTo);
                }
            })
            ->setRowId(fn ($extra) => 'row-' . $extra->id)
            ->addColumn('active_html', fn ($extra) => view('layoutmodule::partials.row-toggle', [
                'url' => route('admin.extras.active', $extra->id), 'row' => $extra->id,
                'name' => 'is_active', 'checked' => $extra->is_active,
            ])->render())
            ->addColumn('actions', fn ($extra) => view('extramodule::admin.extras.partials.row-actions', ['extra' => $extra, 'canEditAll' => $canEditAll])->render())
            ->editColumn('name', fn ($extra) => e($extra->name))
            ->editColumn('applies_to', fn ($extra) => e(__('messages.extras.applies_to.' . $extra->applies_to)))
            ->editColumn('price', fn ($extra) => e(__('messages.extras.price_per.' . $extra->applies_to, ['price' => Str::money($extra->price)])))   // "40.00 EGP per file"
            ->editColumn('delivery_fee', fn ($extra) => e(Str::money($extra->delivery_fee)))
            ->rawColumns(['active_html', 'actions'])
            ->only(['DT_RowId', 'name', 'applies_to', 'price', 'delivery_fee', 'active_html', 'actions']);
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $request, $id)->toArray()['data'][0] ?? null;
    }

    public function create()
    {
        return view('extramodule::admin.extras.create', ['canEditAll' => true]);
    }

    public function store(ExtraRequest $request)
    {
        $this->extraService->create($request->validated(), $request->user());

        return response()->json([
            'message' => __('messages.extras.created'),
            'reload' => true,
            'redirect' => route('admin.extras.index'),
        ]);
    }

    public function edit(Request $request, $id)
    {
        $extra = $this->extraService->findOne($id);
        $canEditAll = $this->extraService->canEditAll($request->user());

        return view('extramodule::admin.extras.edit', compact('extra', 'canEditAll'));
    }

    public function update(ExtraRequest $request, $id)
    {
        $this->extraService->update($id, $request->validated(), $request->user());

        return response()->json([
            'message' => __('messages.extras.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.extras.index'),
        ]);
    }

    // the switch of a list row
    public function active(RowActiveRequest $request, $id)
    {
        $extra = $this->extraService->setActive($id, (bool) $request->validated('is_active'));

        return response()->json([
            'message' => __($extra->is_active ? 'messages.extras.activated' : 'messages.extras.deactivated'),
            'row' => $this->row($request, $id),
        ]);
    }

    // drag and drop in the list (datatables.js data-reorder)
    public function reorder(ExtraReorderRequest $request)
    {
        $this->extraService->reorder($request->validated('ids'));

        return response()->json(['message' => __('messages.ui.reordered')]);
    }

    public function destroy(Request $request, $id)
    {
        $this->extraService->deleteOne($id, $request->user());

        return response()->json([
            'message' => __('messages.extras.deleted'),
            'row' => null,
            'redirect' => route('admin.extras.index'),
        ]);
    }
}
