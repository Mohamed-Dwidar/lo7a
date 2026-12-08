<?php

namespace Modules\AdminModule\app\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AdminModule\app\Http\Requests\AdminRequest;
use Modules\AdminModule\app\Services\AdminService;
use Modules\AdminModule\app\Services\RoleService;
use Modules\UserModule\app\Contracts\Userable;
use Yajra\DataTables\Facades\DataTables;

// super-admin: the admins list; create / edit open in the popup (ajax), store / update / destroy answer JSON (custom.js)
class AdminAdminModuleController extends Controller
{
    private $adminService;

    private $roleService;

    public function __construct(AdminService $adminService, RoleService $roleService)
    {
        $this->adminService = $adminService;
        $this->roleService = $roleService;
    }

    public function index()
    {
        $statuses = $this->statusOptions();

        return view('adminmodule::admin.admins.index', compact('statuses'));
    }

    // DataTables server side
    public function data(Request $request)
    {
        return $this->table(['search' => $request->input('search.value'), 'status' => $request->input('status')])->toJson();
    }

    // the list columns, for data() and for one row after a change (row())
    private function table(array $filters, $id = null)
    {
        $query = $this->adminService->listQuery();
        if ($id) {
            $query->where('admins.id', $id);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search, $status) {
                if ($search !== '') {
                    $query->where(function ($query) use ($search) {
                        $query->where('admins.name', 'like', "%{$search}%")
                            ->orWhere('users.email', 'like', "%{$search}%")
                            ->orWhere('admins.phone', 'like', "%{$search}%");
                    });
                }
                if ($status !== '') {
                    $query->where('admins.status', $status);
                }
            })
            ->setRowId(fn ($admin) => 'row-' . $admin->id)
            ->orderColumn('name', 'admins.name $1')
            ->orderColumn('email', 'users.email $1')
            ->orderColumn('created_at', 'admins.created_at $1')
            ->addColumn('role', fn ($admin) => e(collect($admin->user?->roles)->map(fn ($role) => $this->roleService->label($role->name))->implode(__('messages.ui.list_separator'))))
            ->addColumn('status_html', fn ($admin) => view('layoutmodule::partials.status-badge', ['status' => $admin->status])->render())
            ->addColumn('created', fn ($admin) => $admin->created_at?->format('Y-m-d'))
            ->addColumn('actions', fn ($admin) => view('adminmodule::admin.admins.partials.row-actions', compact('admin'))->render())
            ->editColumn('name', fn ($admin) => e($admin->name))
            ->editColumn('email', fn ($admin) => e($admin->email))
            ->editColumn('phone', fn ($admin) => e($admin->phone))
            ->rawColumns(['status_html', 'actions'])
            ->only(['DT_RowId', 'name', 'email', 'phone', 'role', 'status_html', 'created', 'actions']);
    }

    // the updated row with the list filters (list[...]), null when it does not match them any more
    private function row(Request $request, $id)
    {
        return $this->table((array) $request->input('list', []), $id)->toArray()['data'][0] ?? null;
    }

    public function create()
    {
        return view('adminmodule::admin.admins.create', $this->formData());
    }

    public function store(AdminRequest $request)
    {
        $this->adminService->create($request->validated());

        return response()->json([
            'message' => __('messages.admins.created'),
            'reload' => true,
            'redirect' => route('admin.admins.index'),
        ]);
    }

    public function edit($id)
    {
        $admin = $this->adminService->findOne($id);

        return view('adminmodule::admin.admins.edit', $this->formData() + compact('admin'));
    }

    public function update(AdminRequest $request, $id)
    {
        if ($error = $this->adminService->update($id, $request->validated(), $request->user())) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.admins.updated'),
            'row' => $this->row($request, $id),
            'redirect' => route('admin.admins.index'),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if ($error = $this->adminService->deleteOne($id, $request->user())) {
            return response()->json(['message' => $error], 422);
        }

        return response()->json([
            'message' => __('messages.admins.deleted'),
            'row' => null,
            'redirect' => route('admin.admins.index'),
        ]);
    }

    private function formData(): array
    {
        return ['roles' => $this->roleService->options(), 'statuses' => $this->statusOptions()];
    }

    private function statusOptions(): array
    {
        return array_combine(Userable::STATUSES, array_map(fn ($status) => __('messages.ui.status.' . $status), Userable::STATUSES));
    }
}
